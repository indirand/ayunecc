from pydantic import BaseModel
from typing import Optional
from datetime import datetime

class TambahKoinRequest(BaseModel):
    user_id: int
    jumlah_belanja: int
    sumber: str
    keterangan: Optional[str] = None

class KurangiKoinRequest(BaseModel):
    user_id: int
    jumlah: int
    keterangan: Optional[str] = None

class WalletResponse(BaseModel):
    id: int
    user_id: int
    saldo: int
    total_masuk: int
    total_keluar: int

    class Config:
        from_attributes = True

class HistoryResponse(BaseModel):
    id: int
    user_id: int
    jumlah: int
    tipe: str
    sumber: str
    keterangan: Optional[str]
    saldo_sebelum: int
    saldo_sesudah: int
    created_at: datetime

    class Config:
        from_attributes = True

class TransferRequest(BaseModel):
    receiver_email: str
    jumlah_rupiah: int
    keterangan: Optional[str] = "Transfer Ayu Koin"
    pin: str

class TopupRequest(BaseModel):
    jumlah_rupiah: int
    password: str

class DaurUlangRequest(BaseModel):
    jumlah_kemasan: int
    nama_lokasi: Optional[str] = "drop box"
    password: str

class MisiHarianCreate(BaseModel):
    nama: str
    deskripsi: Optional[str] = None
    koin_reward: int
    tipe: str
    target: int = 1
    is_active: Optional[int] = 1
    target_email: Optional[str] = None

class MisiHarianUpdate(BaseModel):
    nama: Optional[str] = None
    deskripsi: Optional[str] = None
    koin_reward: Optional[int] = None
    tipe: Optional[str] = None
    target: Optional[int] = None
    is_active: Optional[int] = None
    target_email: Optional[str] = None