from fastapi import APIRouter, Depends, HTTPException
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
from sqlalchemy.orm import Session
from database import get_db
from models import User, Pin
from schemas import RegisterRequest, LoginRequest, UserResponse
from passlib.context import CryptContext
from jose import jwt, JWTError
from datetime import datetime, timedelta
from dotenv import load_dotenv
import os
import httpx

load_dotenv()

router = APIRouter(prefix="/auth", tags=["Auth"])
pwd_context = CryptContext(schemes=["bcrypt"], deprecated="auto", bcrypt__rounds=12, truncate_error=False)
security = HTTPBearer()

SECRET_KEY = os.getenv("SECRET_KEY")
ALGORITHM = os.getenv("ALGORITHM")
EXPIRE_HOURS = int(os.getenv("ACCESS_TOKEN_EXPIRE_HOURS"))
COIN_SERVICE_URL = os.getenv("COIN_SERVICE_URL", "http://localhost:8002")
INTERNAL_SECRET = os.getenv("INTERNAL_SECRET", "ayukoin_internal_2024")

def buat_token(data: dict):
    expire = datetime.utcnow() + timedelta(hours=EXPIRE_HOURS)
    data.update({"exp": expire})
    return jwt.encode(data, SECRET_KEY, algorithm=ALGORITHM)

@router.post("/register")
def register(req: RegisterRequest, db: Session = Depends(get_db)):
    # cek email sudah ada belum
    existing = db.query(User).filter(User.email == req.email).first()
    if existing:
        raise HTTPException(status_code=400, detail="Email sudah terdaftar")
    
    # validasi PIN (opsional — admin tidak perlu PIN)
    if req.pin:
        if len(req.pin) != 6 or not req.pin.isdigit():
            raise HTTPException(status_code=400, detail="PIN harus 6 digit angka")
    
    # hash password
    hashed = pwd_context.hash(req.password)
    
    # simpan user baru
    user = User(
        name=req.name,
        email=req.email,
        password=hashed,
        no_hp=req.no_hp
    )
    db.add(user)
    db.commit()
    db.refresh(user)
    
    # simpan PIN transaksi (jika diisi)
    if req.pin:
        hashed_pin = pwd_context.hash(req.pin)
        pin_record = Pin(user_id=user.id, pin=hashed_pin)
        db.add(pin_record)
        db.commit()
    
    return {"success": True, "message": "Register berhasil", "data": {"id": user.id, "name": user.name, "email": user.email}}

@router.post("/login")
def login(req: LoginRequest, db: Session = Depends(get_db)):
    # cari user
    user = db.query(User).filter(User.email == req.email).first()
    if not user:
        raise HTTPException(status_code=401, detail="Email atau password salah")
    
    # cek password
    if not pwd_context.verify(req.password, user.password):
        raise HTTPException(status_code=401, detail="Email atau password salah")
    
    # buat token
    token = buat_token({"sub": str(user.id), "email": user.email, "role": user.role})
    
    # ✨ Trigger misi login harian
    try:
        httpx.post(
            f"{COIN_SERVICE_URL}/coins/misi/trigger",
            json={"user_id": user.id, "tipe": "login"},
            headers={"X-Internal-Secret": INTERNAL_SECRET},
            timeout=5
        )
    except Exception:
        pass  # Jangan block login kalau coin-service mati
    
    return {
        "success": True,
        "message": "Login berhasil",
        "data": {
            "access_token": token,
            "user": {"id": user.id, "name": user.name, "email": user.email, "role": user.role}
        }
    }

@router.get("/verify")
def verify_token(token: str, db: Session = Depends(get_db)):
    try:
        payload = jwt.decode(token, SECRET_KEY, algorithms=[ALGORITHM])
        user_id = int(payload.get("sub"))
        user = db.query(User).filter(User.id == user_id).first()
        if not user:
            raise HTTPException(status_code=401, detail="User tidak ditemukan")
        return {"success": True, "data": {"id": user.id, "email": user.email, "role": user.role}}
    except JWTError:
        raise HTTPException(status_code=401, detail="Token tidak valid")

# Dependency untuk endpoint yang butuh auth via Bearer header
def get_current_user(
    credentials: HTTPAuthorizationCredentials = Depends(security),
    db: Session = Depends(get_db)
):
    token = credentials.credentials
    try:
        payload = jwt.decode(token, SECRET_KEY, algorithms=[ALGORITHM])
        user_id = int(payload.get("sub"))
        user = db.query(User).filter(User.id == user_id).first()
        if not user:
            raise HTTPException(status_code=401, detail="User tidak ditemukan")
        return {"id": user.id, "email": user.email, "role": user.role}
    except JWTError:
        raise HTTPException(status_code=401, detail="Token tidak valid")

@router.post("/pin/buat")
def buat_pin(req: dict, db: Session = Depends(get_db), user=Depends(get_current_user)):
    pin = str(req.get("pin"))
    konfirmasi = str(req.get("konfirmasi_pin"))
    
    if len(pin) != 6 or not pin.isdigit():
        raise HTTPException(status_code=400, detail="PIN harus 6 digit angka")
    if pin != konfirmasi:
        raise HTTPException(status_code=400, detail="PIN tidak cocok")
    
    existing = db.query(Pin).filter(Pin.user_id == user["id"]).first()
    if existing:
        raise HTTPException(status_code=400, detail="PIN sudah dibuat, gunakan ubah PIN")
    
    hashed_pin = pwd_context.hash(pin)
    new_pin = Pin(user_id=user["id"], pin=hashed_pin)
    db.add(new_pin)
    db.commit()
    
    return {"success": True, "message": "PIN berhasil dibuat"}

@router.post("/pin/verifikasi")
def verifikasi_pin(req: dict, db: Session = Depends(get_db), user=Depends(get_current_user)):
    pin = str(req.get("pin"))
    db_pin = db.query(Pin).filter(Pin.user_id == user["id"]).first()
    
    if not db_pin:
        raise HTTPException(status_code=400, detail="PIN belum dibuat")
    if not pwd_context.verify(pin, db_pin.pin):
        raise HTTPException(status_code=400, detail="PIN salah")
    
    pin_token = buat_token({"sub": str(user["id"]), "type": "pin"})
    return {"success": True, "data": {"pin_token": pin_token}}

@router.put("/pin/ubah")
def ubah_pin(req: dict, db: Session = Depends(get_db), user=Depends(get_current_user)):
    pin_lama = str(req.get("pin_lama"))
    pin_baru = str(req.get("pin_baru"))
    konfirmasi = str(req.get("konfirmasi_pin_baru"))
    
    db_pin = db.query(Pin).filter(Pin.user_id == user["id"]).first()
    if not db_pin or not pwd_context.verify(pin_lama, db_pin.pin):
        raise HTTPException(status_code=400, detail="PIN lama salah")
    if pin_baru != konfirmasi:
        raise HTTPException(status_code=400, detail="PIN baru tidak cocok")
    
    db_pin.pin = pwd_context.hash(pin_baru)
    db.commit()
    return {"success": True, "message": "PIN berhasil diubah"}

@router.post("/pin/reset")
def reset_pin_with_password(req: dict, db: Session = Depends(get_db)):
    """Ubah/buat PIN dengan verifikasi email + password (tanpa perlu PIN lama)"""
    email = req.get("email", "")
    password = req.get("password", "")
    pin_baru = str(req.get("pin_baru", ""))
    konfirmasi = str(req.get("konfirmasi_pin_baru", ""))
    
    # Verifikasi email + password
    user = db.query(User).filter(User.email == email).first()
    if not user or not pwd_context.verify(password, user.password):
        raise HTTPException(status_code=401, detail="Email atau password salah")
    
    # Validasi PIN baru
    if len(pin_baru) != 6 or not pin_baru.isdigit():
        raise HTTPException(status_code=400, detail="PIN harus 6 digit angka")
    if pin_baru != konfirmasi:
        raise HTTPException(status_code=400, detail="PIN baru dan konfirmasi tidak cocok")
    
    hashed_pin = pwd_context.hash(pin_baru)
    
    # Update atau buat PIN
    existing_pin = db.query(Pin).filter(Pin.user_id == user.id).first()
    if existing_pin:
        existing_pin.pin = hashed_pin
    else:
        db.add(Pin(user_id=user.id, pin=hashed_pin))
    
    db.commit()
    return {"success": True, "message": "PIN berhasil diubah"}