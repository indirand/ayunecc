"""
Migrasi: Tambah kolom target_email di tabel ak_misi_harian
Jalankan: python migrate_target_email.py
"""
import pymysql
from dotenv import load_dotenv
import os

load_dotenv()

conn = pymysql.connect(
    host=os.getenv("DB_HOST", "localhost"),
    port=int(os.getenv("DB_PORT", 3306)),
    user=os.getenv("DB_USER", "root"),
    password=os.getenv("DB_PASSWORD", ""),
    database=os.getenv("DB_NAME", "ayune_0105"),
)

cursor = conn.cursor()

# Cek apakah kolom sudah ada
cursor.execute("""
    SELECT COUNT(*) FROM information_schema.columns 
    WHERE table_schema = %s AND table_name = 'ak_misi_harian' AND column_name = 'target_email'
""", (os.getenv("DB_NAME", "ayune_0105"),))

if cursor.fetchone()[0] == 0:
    cursor.execute("ALTER TABLE ak_misi_harian ADD COLUMN target_email VARCHAR(100) NULL DEFAULT NULL AFTER is_active")
    conn.commit()
    print("✅ Kolom target_email berhasil ditambahkan ke ak_misi_harian")
else:
    print("ℹ️  Kolom target_email sudah ada, skip.")

cursor.close()
conn.close()
