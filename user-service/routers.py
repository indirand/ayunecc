from fastapi import APIRouter, Depends, HTTPException, Security
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
from sqlalchemy.orm import Session
from database import get_db
from models import User
from schemas import UpdateProfilRequest
from fastapi import APIRouter, Depends, HTTPException, Security, UploadFile, File
import shutil
import uuid
from dotenv import load_dotenv
import httpx
import os


load_dotenv()

router = APIRouter(prefix="/users", tags=["Users"])

AUTH_SERVICE_URL = os.getenv("AUTH_SERVICE_URL")
COIN_SERVICE_URL = os.getenv("COIN_SERVICE_URL")
INTERNAL_SECRET = os.getenv("INTERNAL_SECRET", "ayukoin_internal_2024")

security = HTTPBearer()

# verifikasi token ke auth service
def verify_token(
    credentials: HTTPAuthorizationCredentials = Security(security)
):
    token = credentials.credentials

    try:
        response = httpx.get(
            f"{AUTH_SERVICE_URL}/auth/verify",
            params={"token": token}
        )

        if response.status_code != 200:
            raise HTTPException(status_code=401, detail="Token tidak valid")

        data = response.json()["data"]
        data["raw_token"] = token
        return data

    except httpx.RequestError:
        raise HTTPException(
            status_code=503,
            detail="Auth service tidak bisa diakses"
        )

# helper level
def get_level(total_masuk: int):
    if total_masuk >= 10000:
        return "Platinum", 10000, total_masuk, 0
    elif total_masuk >= 5000:
        return "Gold", 5000, total_masuk, 10000
    elif total_masuk >= 1000:
        return "Silver", 1000, total_masuk, 5000
    else:
        return "Bronze", 0, total_masuk, 1000

# ambil profil user
@router.get("/profil")
def get_profil(
    db: Session = Depends(get_db),
    user=Depends(verify_token)
):
    user_id = int(user["id"])

    db_user = db.query(User).filter(User.id == user_id).first()

    if not db_user:
        raise HTTPException(
            status_code=404,
            detail="User tidak ditemukan"
        )

    # ambil data koin dari coin-service
    try:
        response = httpx.get(
            f"{COIN_SERVICE_URL}/coins/saldo/{user_id}",
            headers={
                "Authorization": f"Bearer {user['raw_token']}"
            }
        )

        coin_data = response.json().get("data", {})

        saldo = coin_data.get("saldo_koin", 0)
        total_masuk = coin_data.get("total_masuk", 0)
        level = coin_data.get("level", "Bronze")

    except:
        saldo = 0
        total_masuk = 0
        level = "Bronze"

    # progress level
    level_thresholds = {
        "Bronze": 1000,
        "Silver": 5000,
        "Gold": 10000,
        "Platinum": 10000
    }

    level_starts = {
        "Bronze": 0,
        "Silver": 1000,
        "Gold": 5000,
        "Platinum": 10000
    }

    next_threshold = level_thresholds[level]
    current_start = level_starts[level]

    if level == "Platinum":
        progress = 100
    elif (next_threshold - current_start) <= 0:
        progress = 0
    else:
        progress = int(
            (
                (total_masuk - current_start)
                / (next_threshold - current_start)
            ) * 100
        )

    return {
        "success": True,
        "message": "Profil berhasil diambil",
        "data": {
            "id": db_user.id,
            "name": db_user.name,
            "email": db_user.email,
            "no_hp": db_user.no_hp,
            "role": db_user.role,
            "foto_profil_url": f"http://10.246.248.200:8003/users/foto/{db_user.foto_profil}" if db_user.foto_profil else None,
            "saldo_koin": saldo,
            "level": level,
            "progress_level": progress
        }
    }

# update profil
@router.put("/profil")
def update_profil(
    req: UpdateProfilRequest,
    db: Session = Depends(get_db),
    user=Depends(verify_token)
):
    user_id = int(user["id"])

    db_user = db.query(User).filter(User.id == user_id).first()

    if not db_user:
        raise HTTPException(
            status_code=404,
            detail="User tidak ditemukan"
        )

    if req.name:
        db_user.name = req.name

    if req.no_hp:
        db_user.no_hp = req.no_hp

    db.commit()
    db.refresh(db_user)

    # ✨ Cek profil lengkap → trigger misi profil_lengkap
    if db_user.name and db_user.no_hp:
        try:
            httpx.post(
                f"{COIN_SERVICE_URL}/coins/misi/trigger",
                json={"user_id": user_id, "tipe": "profil_lengkap"},
                headers={"X-Internal-Secret": INTERNAL_SECRET},
                timeout=5
            )
        except Exception:
            pass  # Jangan block update profil kalau coin-service mati

    return {
        "success": True,
        "message": "Profil berhasil diupdate",
        "data": {
            "id": db_user.id,
            "name": db_user.name,
            "email": db_user.email,
            "no_hp": db_user.no_hp
        }
    }

# detail level
@router.get("/level/{user_id}")
def get_level_detail(
    user_id: int,
    db: Session = Depends(get_db),
    user=Depends(verify_token)
):
    try:
        response = httpx.get(
            f"{COIN_SERVICE_URL}/coins/saldo/{user_id}",
            headers={
                "Authorization": f"Bearer {user['raw_token']}"
            }
        )

        coin_data = response.json().get("data", {})

        total_masuk = coin_data.get("total_masuk", 0)
        level = coin_data.get("level", "Bronze")

    except:
        total_masuk = 0
        level = "Bronze"

    level_info = {
        "Bronze": {
            "min": 0,
            "max": 999,
            "next": "Silver",
            "next_min": 1000
        },
        "Silver": {
            "min": 1000,
            "max": 4999,
            "next": "Gold",
            "next_min": 5000
        },
        "Gold": {
            "min": 5000,
            "max": 9999,
            "next": "Platinum",
            "next_min": 10000
        },
        "Platinum": {
            "min": 10000,
            "max": None,
            "next": None,
            "next_min": None
        },
    }

    info = level_info[level]

    sisa = (
        info["next_min"] - total_masuk
    ) if info["next_min"] else 0

    return {
        "success": True,
        "data": {
            "level": level,
            "total_masuk": total_masuk,
            "sisa_koin_ke_level_berikutnya": sisa,
            "level_berikutnya": info["next"]
        }
    }

import os as os_module

UPLOAD_DIR = "uploads/profil"
os_module.makedirs(UPLOAD_DIR, exist_ok=True)

@router.post("/profil/foto")
def upload_foto_profil(
    foto: UploadFile = File(...),
    db: Session = Depends(get_db),
    user=Depends(verify_token)
):
    user_id = int(user["id"])
    db_user = db.query(User).filter(User.id == user_id).first()
    if not db_user:
        raise HTTPException(status_code=404, detail="User tidak ditemukan")

    ext = foto.filename.split(".")[-1]
    filename = f"{uuid.uuid4().hex}.{ext}"
    filepath = f"{UPLOAD_DIR}/{filename}"

    with open(filepath, "wb") as buffer:
        shutil.copyfileobj(foto.file, buffer)

    db_user.foto_profil = filename
    db.commit()
    db.refresh(db_user)

    foto_url = f"http://10.246.248.200:8003/users/foto/{filename}"

    return {
        "success": True,
        "message": "Foto profil berhasil diupdate",
        "data": {"foto_profil_url": foto_url}
    }

@router.get("/foto/{filename}")
def get_foto(filename: str):
    from fastapi.responses import FileResponse
    filepath = f"{UPLOAD_DIR}/{filename}"
    if not os_module.path.exists(filepath):
        raise HTTPException(status_code=404, detail="Foto tidak ditemukan")
    return FileResponse(filepath)