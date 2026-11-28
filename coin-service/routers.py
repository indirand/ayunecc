from fastapi import APIRouter, Depends, HTTPException, Header, Request
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
from typing import Optional
from sqlalchemy.orm import Session
from database import get_db
from models import Wallet, CoinHistory, User, Pin, Transfer, TopupTransaction, MisiHarian, MisiProgress
from schemas import TambahKoinRequest, KurangiKoinRequest, TransferRequest, TopupRequest, DaurUlangRequest, MisiHarianCreate, MisiHarianUpdate
from dotenv import load_dotenv
from datetime import date, datetime
import httpx, os, uuid, midtransclient
from passlib.context import CryptContext

load_dotenv()
pwd_context = CryptContext(schemes=["bcrypt"])


security = HTTPBearer()
router = APIRouter(prefix="/coins", tags=["Coins"])
AUTH_SERVICE_URL = os.getenv("AUTH_SERVICE_URL")
MIDTRANS_SERVER_KEY = os.getenv("MIDTRANS_SERVER_KEY")
MIDTRANS_CLIENT_KEY = os.getenv("MIDTRANS_CLIENT_KEY")
IS_PRODUCTION = os.getenv("MIDTRANS_IS_PRODUCTION", "False").lower() == "true"
INTERNAL_SECRET = os.getenv("INTERNAL_SECRET", "ayukoin_internal_2024")
NGROK_URL = os.getenv("NGROK_URL", "")  # contoh: https://xxxx-xx-xx.ngrok-free.app

# ── Midtrans clients ─────────────────────────────────────────────────────────
snap = midtransclient.Snap(
    is_production=IS_PRODUCTION,
    server_key=MIDTRANS_SERVER_KEY,
    client_key=MIDTRANS_CLIENT_KEY
)

core_api = midtransclient.CoreApi(
    is_production=IS_PRODUCTION,
    server_key=MIDTRANS_SERVER_KEY,
    client_key=MIDTRANS_CLIENT_KEY
)

# ── Auth helper ──────────────────────────────────────────────────────────────
def verify_token(credentials: HTTPAuthorizationCredentials = Depends(security)):
    token = credentials.credentials
    try:
        response = httpx.get(f"{AUTH_SERVICE_URL}/auth/verify", params={"token": token})
        if response.status_code != 200:
            raise HTTPException(status_code=401, detail="Token tidak valid")
        data = response.json()["data"]
        data["raw_token"] = token
        return data
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=503, detail="Auth service tidak bisa diakses")

# ── Helpers ──────────────────────────────────────────────────────────────────
def hitung_koin(jumlah_belanja: int, total_masuk: int) -> int:
    koin = max(5, jumlah_belanja // 10000)
    if total_masuk >= 10000: koin = int(koin * 2.5)
    elif total_masuk >= 5000: koin = int(koin * 2.0)
    elif total_masuk >= 1000: koin = int(koin * 1.5)
    return koin

def get_or_create_wallet(user_id: int, db: Session):
    wallet = db.query(Wallet).filter(Wallet.user_id == user_id).first()
    if not wallet:
        wallet = Wallet(user_id=user_id)
        db.add(wallet)
        db.commit()
        db.refresh(wallet)
    return wallet

def to_rupiah(koin: int) -> str:
    return f"Rp {koin * 100:,}".replace(",", ".")

def sync_ayu_koin(user_id: int, saldo: int, db: Session):
    user_data = db.query(User).filter(User.id == user_id).first()
    if user_data:
        user_data.ayu_koin = saldo

def update_misi_progress(user_id: int, tipe: str, db: Session):
    """Update progress misi harian setelah aktivitas tertentu"""
    today = date.today().isoformat()
    misis = db.query(MisiHarian).filter(
        MisiHarian.tipe == tipe,
        MisiHarian.is_active == 1
    ).all()
    for misi in misis:
        progress = db.query(MisiProgress).filter(
            MisiProgress.user_id == user_id,
            MisiProgress.misi_id == misi.id,
            MisiProgress.tanggal == today
        ).first()
        if not progress:
            progress = MisiProgress(
                user_id=user_id,
                misi_id=misi.id,
                progress=0,
                selesai=0,
                klaim=0,
                tanggal=today
            )
            db.add(progress)
        if not progress.selesai:
            progress.progress = min(progress.progress + 1, misi.target)
            if progress.progress >= misi.target:
                progress.selesai = 1
    db.commit()

from sqlalchemy import or_

# ── MISI HARIAN ENDPOINTS ────────────────────────────────────────────────────
@router.get("/misi")
def get_misi_harian(db: Session = Depends(get_db), user=Depends(verify_token)):
    user_id = user["id"]
    user_email = user.get("email", "")
    today = date.today().isoformat()
    misis = db.query(MisiHarian).filter(
        MisiHarian.is_active == 1,
        or_(MisiHarian.target_email == None, MisiHarian.target_email == user_email)
    ).all()
    result = []
    for misi in misis:
        progress = db.query(MisiProgress).filter(
            MisiProgress.user_id == user_id,
            MisiProgress.misi_id == misi.id,
            MisiProgress.tanggal == today
        ).first()
        result.append({
            "id": misi.id,
            "nama": misi.nama,
            "deskripsi": misi.deskripsi,
            "koin_reward": misi.koin_reward,
            "tipe": misi.tipe,
            "target": misi.target,
            "progress": progress.progress if progress else 0,
            "selesai": bool(progress.selesai) if progress else False,
            "sudah_klaim": bool(progress.klaim) if progress else False,
        })
    total_selesai = sum(1 for r in result if r["selesai"])
    total_klaim = sum(1 for r in result if r["sudah_klaim"])
    return {
        "success": True,
        "data": {
            "misi": result,
            "tanggal": today,
            "total_selesai": total_selesai,
            "total_klaim": total_klaim,
            "total_misi": len(result)
        }
    }

@router.post("/misi/trigger")
def trigger_misi(req: dict, request: Request, db: Session = Depends(get_db)):
    """Internal endpoint - dipanggil dari auth-service/user-service untuk trigger misi"""
    secret = request.headers.get("X-Internal-Secret")
    if secret != INTERNAL_SECRET:
        raise HTTPException(status_code=403, detail="Unauthorized")

    user_id = req.get("user_id")
    tipe = req.get("tipe")

    if not user_id or not tipe:
        raise HTTPException(status_code=400, detail="user_id dan tipe wajib diisi")

    update_misi_progress(user_id, tipe, db)
    return {"success": True, "message": f"Misi {tipe} berhasil di-trigger untuk user {user_id}"}

@router.post("/misi/{misi_id}/klaim")
def klaim_misi(misi_id: int, db: Session = Depends(get_db), user=Depends(verify_token)):
    user_id = user["id"]
    today = date.today().isoformat()
    misi = db.query(MisiHarian).filter(MisiHarian.id == misi_id, MisiHarian.is_active == 1).first()
    if not misi:
        raise HTTPException(status_code=404, detail="Misi tidak ditemukan")
    progress = db.query(MisiProgress).filter(
        MisiProgress.user_id == user_id,
        MisiProgress.misi_id == misi_id,
        MisiProgress.tanggal == today
    ).first()
    if not progress or not progress.selesai:
        raise HTTPException(status_code=400, detail="Misi belum selesai")
    if progress.klaim:
        raise HTTPException(status_code=400, detail="Reward misi sudah diklaim hari ini")

    # Berikan koin reward
    wallet = get_or_create_wallet(user_id, db)
    saldo_sebelum = wallet.saldo
    wallet.saldo += misi.koin_reward
    wallet.total_masuk += misi.koin_reward
    sync_ayu_koin(user_id, wallet.saldo, db)

    db.add(CoinHistory(
        user_id=user_id,
        jumlah=misi.koin_reward,
        tipe="masuk",
        sumber="misi_harian",
        keterangan=f"Reward misi: {misi.nama}",
        saldo_sebelum=saldo_sebelum,
        saldo_sesudah=wallet.saldo
    ))
    progress.klaim = 1
    db.commit()

    return {
        "success": True,
        "message": f"Selamat! Kamu dapat {misi.koin_reward} koin dari misi '{misi.nama}'!",
        "data": {
            "koin_didapat": misi.koin_reward,
            "saldo_sekarang": wallet.saldo
        }
    }

# ── TOPUP MIDTRANS ───────────────────────────────────────────────────────────
@router.post("/topup/create")
def create_topup(req: dict, db: Session = Depends(get_db), user=Depends(verify_token)):
    user_id = user["id"]
    jumlah_rupiah = req.get("jumlah_rupiah", 0)

    if jumlah_rupiah < 10000:
        raise HTTPException(status_code=400, detail="Minimal top up Rp 10.000")
    if jumlah_rupiah % 100 != 0:
        raise HTTPException(status_code=400, detail="Jumlah harus kelipatan Rp 100")

    koin_didapat = jumlah_rupiah // 100
    order_id = f"AYUKOIN-TOPUP-{user_id}-{uuid.uuid4().hex[:8].upper()}"

    # Ambil nama user
    user_data = db.query(User).filter(User.id == user_id).first()
    nama = user_data.name if user_data else "User"
    email = user["email"]

    # Buat transaksi Midtrans Snap
    param = {
        "transaction_details": {
            "order_id": order_id,
            "gross_amount": jumlah_rupiah
        },
        "item_details": [{
            "id": "AYUKOIN",
            "price": jumlah_rupiah,
            "quantity": 1,
            "name": f"Top Up {koin_didapat} Koin AYU-NE"
        }],
        "customer_details": {
            "first_name": nama,
            "email": email,
        },
        "callbacks": {
            "finish": "ayukoin://topup/finish"
        }
    }

    try:
        transaction = snap.create_transaction(param)
        snap_token = transaction.get("token")
        snap_url = transaction.get("redirect_url")
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Midtrans error: {str(e)}")

    # Simpan ke DB sebagai pending
    topup_tx = TopupTransaction(
        user_id=user_id,
        order_id=order_id,
        jumlah_rupiah=jumlah_rupiah,
        koin_didapat=koin_didapat,
        status="pending",
        snap_token=snap_token,
        snap_url=snap_url
    )
    db.add(topup_tx)
    db.commit()

    return {
        "success": True,
        "data": {
            "order_id": order_id,
            "snap_token": snap_token,
            "snap_url": snap_url,
            "jumlah_rupiah": jumlah_rupiah,
            "koin_didapat": koin_didapat
        }
    }

@router.post("/topup/callback")
async def midtrans_callback(request: Request, db: Session = Depends(get_db)):
    """Endpoint yang dipanggil Midtrans setelah pembayaran"""
    body = await request.json()

    order_id = body.get("order_id")
    transaction_status = body.get("transaction_status")
    fraud_status = body.get("fraud_status")
    payment_type = body.get("payment_type")

    topup_tx = db.query(TopupTransaction).filter(
        TopupTransaction.order_id == order_id
    ).first()
    if not topup_tx:
        return {"status": "ok"}  # Abaikan kalau tidak ditemukan

    # Midtrans status logic
    if transaction_status == "capture":
        status_baru = "success" if fraud_status == "accept" else "failed"
    elif transaction_status == "settlement":
        status_baru = "success"
    elif transaction_status in ("cancel", "deny", "expire"):
        status_baru = "failed" if transaction_status != "expire" else "expired"
    else:
        return {"status": "ok"}

    topup_tx.status = status_baru
    topup_tx.payment_type = payment_type

    # Kalau sukses, tambah koin
    if status_baru == "success" and topup_tx.koin_didapat > 0:
        wallet = get_or_create_wallet(topup_tx.user_id, db)
        saldo_sebelum = wallet.saldo
        wallet.saldo += topup_tx.koin_didapat
        wallet.total_masuk += topup_tx.koin_didapat
        sync_ayu_koin(topup_tx.user_id, wallet.saldo, db)

        db.add(CoinHistory(
            user_id=topup_tx.user_id,
            jumlah=topup_tx.koin_didapat,
            tipe="masuk",
            sumber="topup",
            keterangan=f"Top Up via {payment_type} ({order_id})",
            saldo_sebelum=saldo_sebelum,
            saldo_sesudah=wallet.saldo
        ))

        # Update misi topup
        update_misi_progress(topup_tx.user_id, "topup", db)

        # Set koin_didapat = 0 supaya tidak double credit kalau callback duplikat
        topup_tx.koin_didapat = 0

    db.commit()
    return {"status": "ok"}

@router.get("/topup/status/{order_id}")
def cek_status_topup(order_id: str, db: Session = Depends(get_db), user=Depends(verify_token)):
    """Frontend polling status setelah user bayar — aktif cek ke Midtrans jika masih pending"""
    tx = db.query(TopupTransaction).filter(
        TopupTransaction.order_id == order_id,
        TopupTransaction.user_id == user["id"]
    ).first()
    if not tx:
        raise HTTPException(status_code=404, detail="Transaksi tidak ditemukan")

    # Kalau masih pending, cek langsung ke Midtrans API
    if tx.status == "pending":
        try:
            midtrans_res = core_api.transactions.status(order_id)
            transaction_status = midtrans_res.get("transaction_status")
            fraud_status = midtrans_res.get("fraud_status", "accept")
            payment_type = midtrans_res.get("payment_type")

            if transaction_status == "capture":
                status_baru = "success" if fraud_status == "accept" else "failed"
            elif transaction_status == "settlement":
                status_baru = "success"
            elif transaction_status in ("cancel", "deny"):
                status_baru = "failed"
            elif transaction_status == "expire":
                status_baru = "expired"
            else:
                status_baru = None  # pending atau status lain, skip

            if status_baru and status_baru != "pending":
                tx.status = status_baru
                tx.payment_type = payment_type

                # Kalau sukses, tambah koin
                if status_baru == "success" and tx.koin_didapat > 0:
                    wallet = get_or_create_wallet(tx.user_id, db)
                    saldo_sebelum = wallet.saldo
                    wallet.saldo += tx.koin_didapat
                    wallet.total_masuk += tx.koin_didapat
                    sync_ayu_koin(tx.user_id, wallet.saldo, db)

                    db.add(CoinHistory(
                        user_id=tx.user_id,
                        jumlah=tx.koin_didapat,
                        tipe="masuk",
                        sumber="topup",
                        keterangan=f"Top Up via {payment_type} ({order_id})",
                        saldo_sebelum=saldo_sebelum,
                        saldo_sesudah=wallet.saldo
                    ))

                    # Update misi topup
                    update_misi_progress(tx.user_id, "topup", db)

                    # Set koin_didapat = 0 supaya tidak double credit
                    tx.koin_didapat = 0

                db.commit()
        except Exception as e:
            print(f"[topup-status] Midtrans check error: {e}")
            pass  # Midtrans belum ada update, tetap pending

    return {
        "success": True,
        "data": {
            "order_id": tx.order_id,
            "status": tx.status,
            "jumlah_rupiah": tx.jumlah_rupiah,
            "koin_didapat": tx.koin_didapat if tx.status != "success" else tx.jumlah_rupiah // 100,
            "payment_type": tx.payment_type,
            "created_at": tx.created_at
        }
    }

# ── TOPUP LANGSUNG (fallback tanpa Midtrans) ─────────────────────────────────
@router.post("/topup")
def topup(req: TopupRequest, db: Session = Depends(get_db), user=Depends(verify_token)):
    user_id = user["id"]

    # Verify password
    user_db = db.query(User).filter(User.id == user_id).first()
    if not user_db or not pwd_context.verify(req.password, user_db.password):
        raise HTTPException(status_code=401, detail="Password salah")

    jumlah_rupiah = req.jumlah_rupiah
    if jumlah_rupiah < 10000:
        raise HTTPException(status_code=400, detail="Minimal top up Rp 10.000")
    if jumlah_rupiah % 100 != 0:
        raise HTTPException(status_code=400, detail="Jumlah harus kelipatan Rp 100")

    koin_didapat = jumlah_rupiah // 100
    wallet = get_or_create_wallet(user_id, db)
    saldo_sebelum = wallet.saldo
    wallet.saldo += koin_didapat
    wallet.total_masuk += koin_didapat
    sync_ayu_koin(user_id, wallet.saldo, db)

    db.add(CoinHistory(
        user_id=user_id, jumlah=koin_didapat, tipe="masuk", sumber="topup",
        keterangan=f"Top up {to_rupiah(koin_didapat)}",
        saldo_sebelum=saldo_sebelum, saldo_sesudah=wallet.saldo
    ))
    db.commit()
    update_misi_progress(user_id, "topup", db)

    return {
        "success": True,
        "message": f"Top up {to_rupiah(koin_didapat)} berhasil!",
        "data": {"koin_didapat": koin_didapat, "saldo_sekarang": wallet.saldo}
    }

@router.post("/verify-pin")
def verify_pin_endpoint(req: dict, db: Session = Depends(get_db), user=Depends(verify_token)):
    pin_record = db.query(Pin).filter(Pin.user_id == user["id"]).first()
    if not pin_record or not pwd_context.verify(req.get("pin", ""), pin_record.pin):
        raise HTTPException(status_code=401, detail="PIN salah")
    return {"success": True, "message": "PIN valid"}

# ── TRANSFER ─────────────────────────────────────────────────────────────────
@router.post("/transfer")
def transfer(req: TransferRequest, db: Session = Depends(get_db), user=Depends(verify_token)):
    sender_id = user["id"]

    # Verify PIN
    pin_record = db.query(Pin).filter(Pin.user_id == sender_id).first()
    if not pin_record or not pwd_context.verify(req.pin, pin_record.pin):
        raise HTTPException(status_code=401, detail="PIN salah")

    receiver_email = req.receiver_email
    jumlah_rupiah = req.jumlah_rupiah
    keterangan = req.keterangan

    if jumlah_rupiah < 1000:
        raise HTTPException(status_code=400, detail="Minimal transfer Rp 1.000")

    jumlah_koin = jumlah_rupiah // 100
    receiver = db.query(User).filter(User.email == receiver_email).first()
    if not receiver:
        raise HTTPException(status_code=404, detail="Penerima tidak ditemukan")
    if receiver.id == sender_id:
        raise HTTPException(status_code=400, detail="Tidak bisa transfer ke diri sendiri")

    sender_wallet = get_or_create_wallet(sender_id, db)
    if sender_wallet.saldo < jumlah_koin:
        raise HTTPException(status_code=400, detail=f"Saldo tidak cukup. Saldo kamu: {sender_wallet.saldo} koin")

    receiver_wallet = get_or_create_wallet(receiver.id, db)

    saldo_sender_before = sender_wallet.saldo
    sender_wallet.saldo -= jumlah_koin
    sender_wallet.total_keluar += jumlah_koin

    saldo_receiver_before = receiver_wallet.saldo
    receiver_wallet.saldo += jumlah_koin
    receiver_wallet.total_masuk += jumlah_koin

    sync_ayu_koin(sender_id, sender_wallet.saldo, db)
    sync_ayu_koin(receiver.id, receiver_wallet.saldo, db)

    db.add(CoinHistory(
        user_id=sender_id, jumlah=jumlah_koin, tipe="keluar", sumber="transfer",
        keterangan=f"Transfer ke {receiver.name}: {keterangan}",
        saldo_sebelum=saldo_sender_before, saldo_sesudah=sender_wallet.saldo
    ))
    db.add(CoinHistory(
        user_id=receiver.id, jumlah=jumlah_koin, tipe="masuk", sumber="transfer",
        keterangan=f"Transfer dari {user['email']}: {keterangan}",
        saldo_sebelum=saldo_receiver_before, saldo_sesudah=receiver_wallet.saldo
    ))
    db.add(Transfer(
        sender_id=sender_id, receiver_id=receiver.id,
        jumlah_koin=jumlah_koin, jumlah_rupiah=jumlah_rupiah, keterangan=keterangan
    ))
    db.commit()
    update_misi_progress(sender_id, "transfer", db)

    return {
        "success": True,
        "message": f"Transfer {jumlah_koin} koin ke {receiver.name} berhasil!",
        "data": {"jumlah_koin": jumlah_koin, "saldo_sekarang": sender_wallet.saldo}
    }

# ── SALDO ─────────────────────────────────────────────────────────────────────
@router.get("/saldo/{user_id}")
def get_saldo(user_id: int, db: Session = Depends(get_db), user=Depends(verify_token)):
    wallet = get_or_create_wallet(user_id, db)
    if wallet.total_masuk >= 10000: level = "Platinum"
    elif wallet.total_masuk >= 5000: level = "Gold"
    elif wallet.total_masuk >= 1000: level = "Silver"
    else: level = "Bronze"
    return {
        "success": True,
        "data": {
            "user_id": user_id,
            "saldo_koin": wallet.saldo,
            "total_masuk": wallet.total_masuk,
            "total_keluar": wallet.total_keluar,
            "level": level
        }
    }

# ── RIWAYAT ───────────────────────────────────────────────────────────────────
@router.get("/riwayat/{user_id}")
def get_riwayat(user_id: int, page: int = 1, limit: int = 10, db: Session = Depends(get_db), user=Depends(verify_token)):
    offset = (page - 1) * limit
    histories = db.query(CoinHistory).filter(
        CoinHistory.user_id == user_id
    ).order_by(CoinHistory.created_at.desc()).offset(offset).limit(limit).all()
    return {
        "success": True,
        "data": {
            "page": page, "limit": limit,
            "riwayat": [{
                "id": h.id, "jumlah": h.jumlah, "tipe": h.tipe,
                "sumber": h.sumber, "keterangan": h.keterangan,
                "saldo_sebelum": h.saldo_sebelum, "saldo_sesudah": h.saldo_sesudah,
                "created_at": h.created_at
            } for h in histories]
        }
    }

# ── TAMBAH KOIN (dari monolith belanja) ──────────────────────────────────────
@router.post("/tambah")
def tambah_koin(req: TambahKoinRequest, db: Session = Depends(get_db), user=Depends(verify_token)):
    wallet = get_or_create_wallet(req.user_id, db)
    koin_didapat = hitung_koin(req.jumlah_belanja, wallet.total_masuk)
    if koin_didapat <= 0:
        raise HTTPException(status_code=400, detail="Jumlah belanja terlalu kecil")
    saldo_sebelum = wallet.saldo
    wallet.saldo += koin_didapat
    wallet.total_masuk += koin_didapat
    sync_ayu_koin(req.user_id, wallet.saldo, db)
    db.add(CoinHistory(
        user_id=req.user_id, jumlah=koin_didapat, tipe="masuk",
        sumber=req.sumber, keterangan=req.keterangan,
        saldo_sebelum=saldo_sebelum, saldo_sesudah=wallet.saldo
    ))
    db.commit()
    update_misi_progress(req.user_id, "belanja", db)
    return {"success": True, "message": f"Berhasil menambah {koin_didapat} koin", "data": {"koin_didapat": koin_didapat, "saldo_sekarang": wallet.saldo}}

# ── KURANGI KOIN (reward claim) ───────────────────────────────────────────────
@router.post("/kurangi")
def kurangi_koin(req: KurangiKoinRequest, db: Session = Depends(get_db), user=Depends(verify_token)):
    user_id = user["id"]
    wallet = get_or_create_wallet(user_id, db)
    if wallet.saldo < req.jumlah:
        raise HTTPException(status_code=400, detail="Saldo koin tidak cukup")
    saldo_sebelum = wallet.saldo
    wallet.saldo -= req.jumlah
    wallet.total_keluar += req.jumlah
    sync_ayu_koin(user_id, wallet.saldo, db)
    db.add(CoinHistory(
        user_id=user_id, jumlah=req.jumlah, tipe="keluar", sumber="penukaran",
        keterangan=req.keterangan, saldo_sebelum=saldo_sebelum, saldo_sesudah=wallet.saldo
    ))
    db.commit()
    return {"success": True, "message": f"Berhasil mengurangi {req.jumlah} koin", "data": {"saldo_sekarang": wallet.saldo}}

# ── WEBHOOK dari Monolith ──────────────────────────────────────────────────────
@router.post("/webhook/sync")
def webhook_sync(req: dict, db: Session = Depends(get_db)):
    if req.get("secret") != "ayukoin_secret_2024":
        raise HTTPException(status_code=403, detail="Unauthorized")
    user_id = req.get("user_id")
    jumlah = req.get("jumlah")
    sumber = req.get("sumber", "belanja")
    keterangan = req.get("keterangan", "")
    wallet = get_or_create_wallet(user_id, db)
    saldo_sebelum = wallet.saldo
    wallet.saldo += jumlah
    wallet.total_masuk += jumlah
    sync_ayu_koin(user_id, wallet.saldo, db)
    db.add(CoinHistory(
        user_id=user_id, jumlah=jumlah, tipe="masuk",
        sumber=sumber, keterangan=keterangan,
        saldo_sebelum=saldo_sebelum, saldo_sesudah=wallet.saldo
    ))
    update_misi_progress(user_id, sumber, db)
    db.commit()
    return {"success": True, "message": "Sync berhasil"}

# ── DAUR ULANG ────────────────────────────────────────────────────────────────
@router.post("/daur-ulang")
def daur_ulang(req: DaurUlangRequest, db: Session = Depends(get_db), user=Depends(verify_token)):
    user_id = user["id"]

    # Verify password
    user_db = db.query(User).filter(User.id == user_id).first()
    if not user_db or not pwd_context.verify(req.password, user_db.password):
        raise HTTPException(status_code=401, detail="Password salah")

    jumlah_kemasan = req.jumlah_kemasan
    nama_lokasi = req.nama_lokasi
    if jumlah_kemasan <= 0:
        raise HTTPException(status_code=400, detail="Jumlah kemasan harus lebih dari 0")
    koin_didapat = jumlah_kemasan * 10
    wallet = get_or_create_wallet(user_id, db)
    saldo_sebelum = wallet.saldo
    wallet.saldo += koin_didapat
    wallet.total_masuk += koin_didapat
    sync_ayu_koin(user_id, wallet.saldo, db)
    db.add(CoinHistory(
        user_id=user_id, jumlah=koin_didapat, tipe="masuk", sumber="daur_ulang",
        keterangan=f"Daur ulang {jumlah_kemasan} kemasan di {nama_lokasi}",
        saldo_sebelum=saldo_sebelum, saldo_sesudah=wallet.saldo
    ))
    db.commit()
    return {"success": True, "message": f"Berhasil dapat {koin_didapat} koin dari daur ulang!", "data": {"koin_didapat": koin_didapat, "saldo_sekarang": wallet.saldo}}

# ── TRANSFER RIWAYAT ──────────────────────────────────────────────────────────
@router.get("/transfer/riwayat/{user_id}")
def riwayat_transfer(user_id: int, db: Session = Depends(get_db), user=Depends(verify_token)):
    transfers = db.query(Transfer).filter(
        (Transfer.sender_id == user_id) | (Transfer.receiver_id == user_id)
    ).order_by(Transfer.created_at.desc()).limit(20).all()
    result = []
    for t in transfers:
        tipe = "keluar" if t.sender_id == user_id else "masuk"
        other_id = t.receiver_id if tipe == "keluar" else t.sender_id
        other = db.query(User).filter(User.id == other_id).first()
        result.append({
            "id": t.id, "tipe": tipe, "jumlah_koin": t.jumlah_koin,
            "jumlah_rupiah": t.jumlah_rupiah,
            "nama_lawan": other.name if other else "Unknown",
            "keterangan": t.keterangan, "created_at": t.created_at
        })
    return {"success": True, "data": result}

# ── ADMIN MISI HARIAN CRUD ─────────────────────────────────────────────────────
@router.get("/admin/misi")
def get_all_misi_admin(db: Session = Depends(get_db), user=Depends(verify_token)):
    if user.get("role") != "admin":
        raise HTTPException(status_code=403, detail="Forbidden: Hanya admin yang dapat mengakses")
    misis = db.query(MisiHarian).all()
    return {"success": True, "data": misis}

@router.post("/admin/misi")
def create_misi_admin(req: MisiHarianCreate, db: Session = Depends(get_db), user=Depends(verify_token)):
    if user.get("role") != "admin":
        raise HTTPException(status_code=403, detail="Forbidden: Hanya admin yang dapat mengakses")
    # Verifikasi email jika target_email diisi
    if req.target_email:
        target_user = db.query(User).filter(User.email == req.target_email).first()
        if not target_user:
            raise HTTPException(status_code=404, detail=f"User dengan email '{req.target_email}' tidak ditemukan")
    misi = MisiHarian(
        nama=req.nama,
        deskripsi=req.deskripsi,
        koin_reward=req.koin_reward,
        tipe=req.tipe,
        target=req.target,
        is_active=req.is_active,
        target_email=req.target_email if req.target_email else None
    )
    db.add(misi)
    db.commit()
    db.refresh(misi)
    return {"success": True, "message": "Misi berhasil dibuat", "data": misi}

@router.put("/admin/misi/{id}")
def update_misi_admin(id: int, req: MisiHarianUpdate, db: Session = Depends(get_db), user=Depends(verify_token)):
    if user.get("role") != "admin":
        raise HTTPException(status_code=403, detail="Forbidden: Hanya admin yang dapat mengakses")
    misi = db.query(MisiHarian).filter(MisiHarian.id == id).first()
    if not misi:
        raise HTTPException(status_code=404, detail="Misi tidak ditemukan")
    # Verifikasi email jika target_email diisi
    if req.target_email is not None:
        if req.target_email:  # non-empty string
            target_user = db.query(User).filter(User.email == req.target_email).first()
            if not target_user:
                raise HTTPException(status_code=404, detail=f"User dengan email '{req.target_email}' tidak ditemukan")
            misi.target_email = req.target_email
        else:  # empty string means reset to all users
            misi.target_email = None
    if req.nama is not None: misi.nama = req.nama
    if req.deskripsi is not None: misi.deskripsi = req.deskripsi
    if req.koin_reward is not None: misi.koin_reward = req.koin_reward
    if req.tipe is not None: misi.tipe = req.tipe
    if req.target is not None: misi.target = req.target
    if req.is_active is not None: misi.is_active = req.is_active
    db.commit()
    db.refresh(misi)
    return {"success": True, "message": "Misi berhasil diupdate", "data": misi}

@router.delete("/admin/misi/{id}")
def delete_misi_admin(id: int, db: Session = Depends(get_db), user=Depends(verify_token)):
    if user.get("role") != "admin":
        raise HTTPException(status_code=403, detail="Forbidden: Hanya admin yang dapat mengakses")
    misi = db.query(MisiHarian).filter(MisiHarian.id == id).first()
    if not misi:
        raise HTTPException(status_code=404, detail="Misi tidak ditemukan")
    db.delete(misi)
    db.commit()
    return {"success": True, "message": "Misi berhasil dihapus"}
