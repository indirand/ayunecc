from sqlalchemy import Column, Integer, String, DateTime, Enum, BigInteger
from sqlalchemy.sql import func
from database import Base

class Wallet(Base):
    __tablename__ = "ayune_coins"
    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, unique=True, nullable=False)
    saldo = Column(Integer, default=0)
    total_masuk = Column(Integer, default=0)
    total_keluar = Column(Integer, default=0)
    created_at = Column(DateTime, default=func.now())
    updated_at = Column(DateTime, default=func.now(), onupdate=func.now())

class CoinHistory(Base):
    __tablename__ = "ayune_coin_histories"
    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, nullable=False)
    jumlah = Column(Integer, nullable=False)
    tipe = Column(Enum("masuk", "keluar"), nullable=False)
    sumber = Column(Enum("belanja", "daur_ulang", "penukaran", "bonus", "transfer", "topup", "misi_harian"), nullable=False)
    keterangan = Column(String(255), nullable=True)
    saldo_sebelum = Column(Integer, nullable=False)
    saldo_sesudah = Column(Integer, nullable=False)
    created_at = Column(DateTime, default=func.now())

class User(Base):
    __tablename__ = "users"
    id = Column(Integer, primary_key=True, index=True)
    name = Column(String(100))
    email = Column(String(100), unique=True)
    password = Column(String(255), nullable=True)
    role = Column(String(20), default="user")
    no_hp = Column(String(20), nullable=True)
    ayu_koin = Column(Integer, default=0)

class Pin(Base):
    __tablename__ = "ak_pins"
    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, unique=True, nullable=False)
    pin = Column(String(255), nullable=False)
    created_at = Column(DateTime, default=func.now())
    updated_at = Column(DateTime, default=func.now(), onupdate=func.now())

class Transfer(Base):
    __tablename__ = "ak_transfers"
    id = Column(Integer, primary_key=True, index=True)
    sender_id = Column(Integer, nullable=False)
    receiver_id = Column(Integer, nullable=False)
    jumlah_koin = Column(Integer, nullable=False)
    jumlah_rupiah = Column(Integer, nullable=False)
    keterangan = Column(String(255), nullable=True)
    status = Column(Enum("success", "failed"), default="success")
    created_at = Column(DateTime, default=func.now())

class TopupTransaction(Base):
    __tablename__ = "ak_topup_transactions"
    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, nullable=False)
    order_id = Column(String(100), unique=True, nullable=False)
    jumlah_rupiah = Column(Integer, nullable=False)
    koin_didapat = Column(Integer, nullable=False)
    status = Column(Enum("pending", "success", "failed", "expired"), default="pending")
    snap_token = Column(String(500), nullable=True)
    snap_url = Column(String(500), nullable=True)
    payment_type = Column(String(50), nullable=True)
    created_at = Column(DateTime, default=func.now())
    updated_at = Column(DateTime, default=func.now(), onupdate=func.now())

class MisiHarian(Base):
    __tablename__ = "ak_misi_harian"
    id = Column(Integer, primary_key=True, index=True)
    nama = Column(String(100), nullable=False)
    deskripsi = Column(String(255), nullable=True)
    koin_reward = Column(Integer, nullable=False)
    tipe = Column(String(50), nullable=False)
    target = Column(Integer, default=1)  # target berapa kali
    is_active = Column(Integer, default=1)
    target_email = Column(String(100), nullable=True)  # NULL = semua user, isi = user tertentu
    created_at = Column(DateTime, default=func.now())

class MisiProgress(Base):
    __tablename__ = "ak_misi_progress"
    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, nullable=False)
    misi_id = Column(Integer, nullable=False)
    progress = Column(Integer, default=0)
    selesai = Column(Integer, default=0)  # 0/1
    klaim = Column(Integer, default=0)    # 0/1
    tanggal = Column(String(10), nullable=False)  # YYYY-MM-DD
    created_at = Column(DateTime, default=func.now())
    updated_at = Column(DateTime, default=func.now(), onupdate=func.now())
