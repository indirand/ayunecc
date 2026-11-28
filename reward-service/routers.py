from fastapi import APIRouter, Depends, HTTPException, Header
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
from sqlalchemy.orm import Session
from database import get_db
from models import Reward, ClaimedReward, User, Pin
from dotenv import load_dotenv
import httpx, os
from pydantic import BaseModel
from typing import Optional
from sqlalchemy import or_
from passlib.context import CryptContext

load_dotenv()
pwd_context = CryptContext(schemes=["bcrypt"])

class ClaimRewardRequest(BaseModel):
    pin: str

class RewardCreate(BaseModel):
    nama: str
    deskripsi: Optional[str] = None
    harga_koin: int
    stok: int = 0
    kategori: str
    is_active: bool = True
    target_email: Optional[str] = None

class RewardUpdate(BaseModel):
    nama: Optional[str] = None
    deskripsi: Optional[str] = None
    harga_koin: Optional[int] = None
    stok: Optional[int] = None
    kategori: Optional[str] = None
    is_active: Optional[bool] = None
    target_email: Optional[str] = None

router = APIRouter(prefix="/rewards", tags=["Rewards"])
AUTH_SERVICE_URL = os.getenv("AUTH_SERVICE_URL")
COIN_SERVICE_URL = os.getenv("COIN_SERVICE_URL")

security = HTTPBearer()

def verify_token(
    credentials: HTTPAuthorizationCredentials = Depends(security)
):
    token = credentials.credentials

    try:
        response = httpx.get(
            f"{AUTH_SERVICE_URL}/auth/verify",
            params={"token": token}
        )

        if response.status_code != 200:
            raise HTTPException(
                status_code=401,
                detail="Token tidak valid"
            )

        data = response.json()["data"]
        data["raw_token"] = token

        return data

    except httpx.RequestError:
        raise HTTPException(
            status_code=503,
            detail="Auth service tidak bisa diakses"
        )

def to_rupiah(koin: int) -> str:
    return f"Rp {koin * 100:,}".replace(",", ".")

@router.get("")
def list_rewards(db: Session = Depends(get_db), user=Depends(verify_token)):
    user_email = user.get("email", "")
    rewards = db.query(Reward).filter(
        Reward.is_active == True,
        or_(Reward.target_email == None, Reward.target_email == user_email)
    ).all()
    
    # ambil saldo user
    try:
        res = httpx.get(f"{COIN_SERVICE_URL}/coins/saldo/{user['id']}", 
                       headers={"Authorization": f"Bearer {user.get('raw_token', '')}"})
        if res.status_code == 200:
            saldo = res.json().get("data", {}).get("saldo_koin", 0)
        else:
            print(f"[reward-service] coin-service saldo error {res.status_code}: {res.text}")
            saldo = 0
    except Exception as e:
        print(f"[reward-service] coin-service unreachable: {e}")
        saldo = 0

    return {
        "success": True,
        "data": [{
            "id": r.id,
            "nama": r.nama,
            "deskripsi": r.deskripsi,
            "harga_koin": r.harga_koin,
            "harga_rupiah": to_rupiah(r.harga_koin),
            "stok": r.stok,
            "kategori": r.kategori,
            "bisa_klaim": saldo >= r.harga_koin
        } for r in rewards]
    }

@router.get("/riwayat/{user_id}")
def riwayat_reward(user_id: int, db: Session = Depends(get_db), user=Depends(verify_token)):
    claimed = db.query(ClaimedReward, Reward).join(
        Reward, ClaimedReward.reward_id == Reward.id
    ).filter(ClaimedReward.user_id == user_id).order_by(
        ClaimedReward.claimed_at.desc()
    ).all()

    return {
        "success": True,
        "data": [{
            "id": c.id,
            "nama_reward": r.nama,
            "harga_koin": r.harga_koin,
            "harga_rupiah": to_rupiah(r.harga_koin),
            "status": c.status,
            "claimed_at": c.claimed_at
        } for c, r in claimed]
    }

@router.get("/{reward_id}")
def detail_reward(reward_id: int, db: Session = Depends(get_db), user=Depends(verify_token)):
    reward = db.query(Reward).filter(Reward.id == reward_id).first()
    if not reward:
        raise HTTPException(status_code=404, detail="Reward tidak ditemukan")
    return {
        "success": True,
        "data": {
            "id": reward.id,
            "nama": reward.nama,
            "deskripsi": reward.deskripsi,
            "harga_koin": reward.harga_koin,
            "harga_rupiah": to_rupiah(reward.harga_koin),
            "stok": reward.stok,
            "kategori": reward.kategori
        }
    }

@router.post("/{reward_id}/claim")
def claim_reward(reward_id: int, req: ClaimRewardRequest, db: Session = Depends(get_db), user=Depends(verify_token)):
    user_id = user["id"]

    # Verify PIN
    pin_record = db.query(Pin).filter(Pin.user_id == user_id).first()
    if not pin_record or not pwd_context.verify(req.pin, pin_record.pin):
        raise HTTPException(status_code=401, detail="PIN salah")

    reward = db.query(Reward).filter(Reward.id == reward_id).first()
    if not reward:
        raise HTTPException(status_code=404, detail="Reward tidak ditemukan")
    if reward.stok <= 0:
        raise HTTPException(status_code=400, detail="Stok reward habis")

    # kurangi koin via coin service
    try:
        res = httpx.post(
            f"{COIN_SERVICE_URL}/coins/kurangi",
            json={
                "user_id": user["id"],
                "jumlah": reward.harga_koin,
                "keterangan": f"Klaim reward: {reward.nama}"
            },
            headers={
                "Authorization": f"Bearer {user.get('raw_token', '')}"
            }
        )

        print(res.status_code)
        print(res.text)

        if res.status_code != 200:
            raise HTTPException(
                status_code=400,
                detail="Saldo tidak cukup"
            )

    except Exception as e:
        print(e)
        raise HTTPException(
            status_code=503,
            detail="Coin service tidak bisa diakses"
        )

    # kurangi stok
    reward.stok -= 1

    # catat
    db.add(ClaimedReward(user_id=user["id"], reward_id=reward_id))
    db.commit()

    return {
        "success": True,
        "message": f"Reward {reward.nama} berhasil diklaim!",
        "data": {"reward": reward.nama, "harga_koin": reward.harga_koin}
    }

# ── ADMIN REWARD CRUD ─────────────────────────────────────────────────────────
@router.get("/admin/reward")
def get_all_rewards_admin(db: Session = Depends(get_db), user=Depends(verify_token)):
    if user.get("role") != "admin":
        raise HTTPException(status_code=403, detail="Forbidden: Hanya admin yang dapat mengakses")
    rewards = db.query(Reward).all()
    return {"success": True, "data": rewards}

@router.post("/admin/reward")
def create_reward_admin(req: RewardCreate, db: Session = Depends(get_db), user=Depends(verify_token)):
    if user.get("role") != "admin":
        raise HTTPException(status_code=403, detail="Forbidden: Hanya admin yang dapat mengakses")
    # Verifikasi email jika target_email diisi
    if req.target_email:
        target_user = db.query(User).filter(User.email == req.target_email).first()
        if not target_user:
            raise HTTPException(status_code=404, detail=f"User dengan email '{req.target_email}' tidak ditemukan")
    reward = Reward(
        nama=req.nama,
        deskripsi=req.deskripsi,
        harga_koin=req.harga_koin,
        stok=req.stok,
        kategori=req.kategori,
        is_active=req.is_active,
        target_email=req.target_email if req.target_email else None
    )
    db.add(reward)
    db.commit()
    db.refresh(reward)
    return {"success": True, "message": "Reward berhasil dibuat", "data": reward}

@router.put("/admin/reward/{id}")
def update_reward_admin(id: int, req: RewardUpdate, db: Session = Depends(get_db), user=Depends(verify_token)):
    if user.get("role") != "admin":
        raise HTTPException(status_code=403, detail="Forbidden: Hanya admin yang dapat mengakses")
    reward = db.query(Reward).filter(Reward.id == id).first()
    if not reward:
        raise HTTPException(status_code=404, detail="Reward tidak ditemukan")
    # Verifikasi email jika target_email diisi
    if req.target_email is not None:
        if req.target_email:  # non-empty string
            target_user = db.query(User).filter(User.email == req.target_email).first()
            if not target_user:
                raise HTTPException(status_code=404, detail=f"User dengan email '{req.target_email}' tidak ditemukan")
            reward.target_email = req.target_email
        else:  # empty string means reset to all users
            reward.target_email = None
    if req.nama is not None: reward.nama = req.nama
    if req.deskripsi is not None: reward.deskripsi = req.deskripsi
    if req.harga_koin is not None: reward.harga_koin = req.harga_koin
    if req.stok is not None: reward.stok = req.stok
    if req.kategori is not None: reward.kategori = req.kategori
    if req.is_active is not None: reward.is_active = req.is_active
    db.commit()
    db.refresh(reward)
    return {"success": True, "message": "Reward berhasil diupdate", "data": reward}

@router.delete("/admin/reward/{id}")
def delete_reward_admin(id: int, db: Session = Depends(get_db), user=Depends(verify_token)):
    if user.get("role") != "admin":
        raise HTTPException(status_code=403, detail="Forbidden: Hanya admin yang dapat mengakses")
    reward = db.query(Reward).filter(Reward.id == id).first()
    if not reward:
        raise HTTPException(status_code=404, detail="Reward tidak ditemukan")
    db.delete(reward)
    db.commit()
    return {"success": True, "message": "Reward berhasil dihapus"}