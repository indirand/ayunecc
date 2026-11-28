from sqlalchemy import Column, Integer, String, Text, Boolean, DateTime, Enum
from sqlalchemy.sql import func
from database import Base

class Reward(Base):
    __tablename__ = "ak_rewards"
    id = Column(Integer, primary_key=True)
    nama = Column(String(100))
    deskripsi = Column(Text)
    harga_koin = Column(Integer)
    stok = Column(Integer, default=0)
    kategori = Column(Enum("voucher", "diskon", "produk", "cashback"))
    is_active = Column(Boolean, default=True)
    target_email = Column(String(100), nullable=True)  # NULL = semua user, isi = user tertentu
    created_at = Column(DateTime, default=func.now())

class ClaimedReward(Base):
    __tablename__ = "ak_claimed_rewards"
    id = Column(Integer, primary_key=True)
    user_id = Column(Integer)
    reward_id = Column(Integer)
    status = Column(Enum("pending", "success", "failed"), default="success")
    claimed_at = Column(DateTime, default=func.now())

class User(Base):
    __tablename__ = "users"
    id = Column(Integer, primary_key=True, index=True)
    email = Column(String(100), nullable=True)
    password = Column(String(255), nullable=True)

class Pin(Base):
    __tablename__ = "ak_pins"
    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, unique=True, nullable=False)
    pin = Column(String(255), nullable=False)
    created_at = Column(DateTime, default=func.now())
    updated_at = Column(DateTime, default=func.now(), onupdate=func.now())