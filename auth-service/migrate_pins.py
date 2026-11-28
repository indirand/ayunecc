"""
Migrasi: Buat tabel ak_pins untuk PIN transaksi
Jalankan: python migrate_pins.py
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

cursor.execute("""
    SELECT COUNT(*) FROM information_schema.tables 
    WHERE table_schema = %s AND table_name = 'ak_pins'
""", (os.getenv("DB_NAME", "ayune_0105"),))

if cursor.fetchone()[0] == 0:
    cursor.execute("""
        CREATE TABLE ak_pins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNIQUE NOT NULL,
            pin VARCHAR(255) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    """)
    conn.commit()
    print("✅ Tabel ak_pins berhasil dibuat")
else:
    print("ℹ️  Tabel ak_pins sudah ada, skip.")

cursor.close()
conn.close()
