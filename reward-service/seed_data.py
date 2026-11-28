"""
Seed script untuk mengisi data reward dan tabel lainnya ke database.
Jalankan: python seed_data.py
"""
import pymysql
from dotenv import load_dotenv
import os

load_dotenv()

DB_HOST = os.getenv("DB_HOST", "localhost")
DB_PORT = int(os.getenv("DB_PORT", 3306))
DB_NAME = os.getenv("DB_NAME", "ayune_0105")
DB_USER = os.getenv("DB_USER", "root")
DB_PASSWORD = os.getenv("DB_PASSWORD", "")

def connect():
    return pymysql.connect(
        host=DB_HOST,
        port=DB_PORT,
        user=DB_USER,
        password=DB_PASSWORD,
        database=DB_NAME,
        charset='utf8mb4',
        cursorclass=pymysql.cursors.DictCursor
    )

def seed_rewards(cursor):
    """Seed data reward"""
    rewards = [
        # Voucher
        ("Voucher Belanja 10RB", "Voucher belanja senilai Rp 10.000 untuk pembelian produk apapun di AYU-NE", 100, 50, "voucher"),
        ("Voucher Belanja 25RB", "Voucher belanja senilai Rp 25.000 untuk pembelian produk apapun di AYU-NE", 250, 30, "voucher"),
        ("Voucher Belanja 50RB", "Voucher belanja senilai Rp 50.000 untuk pembelian produk premium AYU-NE", 500, 20, "voucher"),
        
        # Diskon
        ("Diskon 10% All Items", "Potongan diskon 10% untuk semua produk di AYU-NE, berlaku 7 hari", 80, 100, "diskon"),
        ("Diskon 25% Beauty", "Potongan diskon 25% untuk produk beauty, berlaku 3 hari", 200, 50, "diskon"),
        ("Diskon 50% Skincare", "Potongan diskon 50% untuk skincare tertentu, berlaku 1 hari", 400, 15, "diskon"),
        
        # Produk
        ("Tumbler Eco-Friendly", "Tumbler ramah lingkungan edisi AYU-NE, kapasitas 500ml", 300, 25, "produk"),
        ("Tote Bag AYU-NE", "Tote bag canvas eksklusif dengan logo AYU-NE", 200, 40, "produk"),
        ("Skincare Kit Mini", "Paket skincare mini berisi cleanser, toner, dan moisturizer", 800, 10, "produk"),
        ("Headset Wireless", "Headset bluetooth wireless, battery 20 jam", 1500, 5, "produk"),
        
        # Cashback
        ("Cashback 5% Next Order", "Cashback 5% dalam bentuk Ayu Koin untuk pembelian berikutnya", 50, 200, "cashback"),
        ("Cashback 10% Next Order", "Cashback 10% dalam bentuk Ayu Koin untuk pembelian berikutnya", 100, 100, "cashback"),
        ("Cashback 20% Next Order", "Cashback 20% dalam bentuk Ayu Koin untuk pembelian berikutnya, max 500 koin", 200, 50, "cashback"),
    ]
    
    # Cek apakah sudah ada data
    cursor.execute("SELECT COUNT(*) as cnt FROM ak_rewards")
    result = cursor.fetchone()
    if result['cnt'] > 0:
        print(f"  ⚠️  Rewards sudah ada ({result['cnt']} records), skip...")
        return
    
    for nama, deskripsi, harga_koin, stok, kategori in rewards:
        cursor.execute(
            """INSERT INTO ak_rewards (nama, deskripsi, harga_koin, stok, kategori, is_active) 
               VALUES (%s, %s, %s, %s, %s, 1)""",
            (nama, deskripsi, harga_koin, stok, kategori)
        )
    print(f"  ✅ {len(rewards)} rewards berhasil di-seed!")

def main():
    print("=" * 50)
    print("  AyuKoin Database Seeder")
    print("=" * 50)
    print(f"\n📦 Database: {DB_NAME}")
    print(f"🖥️  Host: {DB_HOST}:{DB_PORT}\n")
    
    try:
        conn = connect()
        cursor = conn.cursor()
        
        print("🎁 Seeding Rewards...")
        seed_rewards(cursor)
        
        conn.commit()
        cursor.close()
        conn.close()
        
        print("\n✅ Seeding selesai!")
        print("=" * 50)
        
    except pymysql.err.ProgrammingError as e:
        if "doesn't exist" in str(e):
            print(f"\n❌ Tabel belum ada! Jalankan service dulu agar tabel dibuat otomatis.")
            print("   Caranya: uvicorn main:app --port 8004 (reward-service)")
        else:
            raise e
    except Exception as e:
        print(f"\n❌ Error: {e}")
        raise

if __name__ == "__main__":
    main()
