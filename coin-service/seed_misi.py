from database import SessionLocal, engine, Base
from models import MisiHarian

Base.metadata.create_all(bind=engine)
db = SessionLocal()

# Hapus semua misi lama
db.query(MisiHarian).delete()

misi_list = [
    MisiHarian(
        nama="Login Harian",
        deskripsi="Buka aplikasi AyuKoin setiap hari",
        koin_reward=10,
        tipe="login",
        target=1
    ),
    MisiHarian(
        nama="Lakukan Top Up",
        deskripsi="Top up saldo koin minimal sekali hari ini",
        koin_reward=50,
        tipe="topup",
        target=1
    ),
    MisiHarian(
        nama="Transfer Koin",
        deskripsi="Transfer koin ke teman minimal sekali",
        koin_reward=30,
        tipe="transfer",
        target=1
    ),
    MisiHarian(
        nama="Belanja di AYU-NE",
        deskripsi="Lakukan transaksi belanja di marketplace AYU-NE",
        koin_reward=100,
        tipe="belanja",
        target=1
    ),
    MisiHarian(
        nama="Lengkapi Profil",
        deskripsi="Pastikan nama dan nomor HP sudah terisi di profil",
        koin_reward=25,
        tipe="profil_lengkap",
        target=1
    ),
]

for m in misi_list:
    db.add(m)

db.commit()
print(f"✅ {len(misi_list)} misi harian berhasil ditambahkan!")
db.close()
