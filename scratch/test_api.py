import httpx
import os
import sys
from sqlalchemy import create_engine, text

COIN_SERVICE_URL = "http://localhost:8002"
REWARD_SERVICE_URL = "http://localhost:8004"
AUTH_SERVICE_URL = "http://localhost:8001"

DB_URL = "mysql+pymysql://root:@localhost:3306/ayune_0105"
engine = create_engine(DB_URL)

def setup_db_users():
    with engine.connect() as conn:
        conn.execute(text("DELETE FROM ak_claimed_rewards"))
        conn.execute(text("DELETE FROM ak_transfers"))
        conn.execute(text("DELETE FROM ayune_coin_histories"))
        conn.execute(text("DELETE FROM ayune_coins"))
        conn.execute(text("DELETE FROM users"))
        conn.commit()

try:
    setup_db_users()
except Exception as e:
    print(f"Db setup warning (could be foreign keys or tables): {e}")

print("1. Registering users...")
r1 = httpx.post(f"{AUTH_SERVICE_URL}/auth/register", json={
    "name": "User Satu",
    "email": "user1@example.com",
    "password": "password123",
    "no_hp": "081234567890"
}, timeout=30.0)
print("User 1 register:", r1.json())

r2 = httpx.post(f"{AUTH_SERVICE_URL}/auth/register", json={
    "name": "User Dua",
    "email": "user2@example.com",
    "password": "password123",
    "no_hp": "081234567891"
}, timeout=30.0)
print("User 2 register:", r2.json())

l1 = httpx.post(f"{AUTH_SERVICE_URL}/auth/login", json={
    "email": "user1@example.com",
    "password": "password123"
}, timeout=30.0)
token1 = l1.json()["data"]["access_token"]
headers1 = {"Authorization": f"Bearer {token1}"}

with engine.connect() as conn:
    conn.execute(text("UPDATE users SET role = 'admin' WHERE email = 'user2@example.com'"))
    conn.commit()

l2 = httpx.post(f"{AUTH_SERVICE_URL}/auth/login", json={
    "email": "user2@example.com",
    "password": "password123"
}, timeout=30.0)
token2 = l2.json()["data"]["access_token"]
headers2 = {"Authorization": f"Bearer {token2}"}

print("\n2. Testing transactions with password verification...")

print("\n[A] Topup:")
t_wrong = httpx.post(f"{COIN_SERVICE_URL}/coins/topup", json={
    "jumlah_rupiah": 20000,
    "password": "wrongpassword"
}, headers=headers1, timeout=30.0)
print("Topup wrong password status (expect 401):", t_wrong.status_code, t_wrong.json())

t_correct = httpx.post(f"{COIN_SERVICE_URL}/coins/topup", json={
    "jumlah_rupiah": 50000,
    "password": "password123"
}, headers=headers1, timeout=30.0)
print("Topup correct password status (expect 200):", t_correct.status_code, t_correct.json())

print("\n[B] Transfer:")
tr_wrong = httpx.post(f"{COIN_SERVICE_URL}/coins/transfer", json={
    "receiver_email": "user2@example.com",
    "jumlah_rupiah": 10000,
    "keterangan": "Uang jajan",
    "password": "wrongpassword"
}, headers=headers1, timeout=30.0)
print("Transfer wrong password status (expect 401):", tr_wrong.status_code, tr_wrong.json())

tr_correct = httpx.post(f"{COIN_SERVICE_URL}/coins/transfer", json={
    "receiver_email": "user2@example.com",
    "jumlah_rupiah": 10000,
    "keterangan": "Uang jajan",
    "password": "password123"
}, headers=headers1, timeout=30.0)
print("Transfer correct password status (expect 200):", tr_correct.status_code, tr_correct.json())

print("\n[C] Daur Ulang:")
d_wrong = httpx.post(f"{COIN_SERVICE_URL}/coins/daur-ulang", json={
    "jumlah_kemasan": 5,
    "nama_lokasi": "Dropbox Mal",
    "password": "wrongpassword"
}, headers=headers1, timeout=30.0)
print("Daur Ulang wrong password status (expect 401):", d_wrong.status_code, d_wrong.json())

d_correct = httpx.post(f"{COIN_SERVICE_URL}/coins/daur-ulang", json={
    "jumlah_kemasan": 5,
    "nama_lokasi": "Dropbox Mal",
    "password": "password123"
}, headers=headers1, timeout=30.0)
print("Daur Ulang correct password status (expect 200):", d_correct.status_code, d_correct.json())

print("\n[D] Claim Reward:")
rewards_res = httpx.get(f"{REWARD_SERVICE_URL}/rewards", headers=headers1, timeout=30.0)
rewards_list = rewards_res.json()["data"]
reward_id = rewards_list[0]["id"]
reward_nama = rewards_list[0]["nama"]
print(f"Claiming reward: {reward_nama} (ID: {reward_id})")

c_wrong = httpx.post(f"{REWARD_SERVICE_URL}/rewards/{reward_id}/claim", json={
    "password": "wrongpassword"
}, headers=headers1, timeout=30.0)
print("Claim wrong password status (expect 401):", c_wrong.status_code, c_wrong.json())

c_correct = httpx.post(f"{REWARD_SERVICE_URL}/rewards/{reward_id}/claim", json={
    "password": "password123"
}, headers=headers1, timeout=30.0)
print("Claim correct password status (expect 200):", c_correct.status_code, c_correct.json())

print("\n3. Testing Admin MisiHarian CRUD...")
m_get_user = httpx.get(f"{COIN_SERVICE_URL}/coins/admin/misi", headers=headers1, timeout=30.0)
print("GET admin/misi by user (expect 403):", m_get_user.status_code, m_get_user.json())

m_get_admin = httpx.get(f"{COIN_SERVICE_URL}/coins/admin/misi", headers=headers2, timeout=30.0)
print("GET admin/misi by admin (expect 200):", m_get_admin.status_code, len(m_get_admin.json()["data"]))

m_post_admin = httpx.post(f"{COIN_SERVICE_URL}/coins/admin/misi", json={
    "nama": "Misi Uji Coba",
    "deskripsi": "Deskripsi uji coba admin",
    "koin_reward": 15,
    "tipe": "custom_tipe",
    "target": 2,
    "is_active": 1
}, headers=headers2, timeout=30.0)
print("POST admin/misi by admin (expect 200):", m_post_admin.status_code, m_post_admin.json())
misi_id = m_post_admin.json()["data"]["id"]

m_put_admin = httpx.put(f"{COIN_SERVICE_URL}/coins/admin/misi/{misi_id}", json={
    "nama": "Misi Uji Coba Update",
    "koin_reward": 20
}, headers=headers2, timeout=30.0)
print("PUT admin/misi by admin (expect 200):", m_put_admin.status_code, m_put_admin.json())

m_del_admin = httpx.delete(f"{COIN_SERVICE_URL}/coins/admin/misi/{misi_id}", headers=headers2, timeout=30.0)
print("DELETE admin/misi by admin (expect 200):", m_del_admin.status_code, m_del_admin.json())

print("\n4. Testing Admin Reward CRUD...")
r_get_user = httpx.get(f"{REWARD_SERVICE_URL}/rewards/admin/reward", headers=headers1, timeout=30.0)
print("GET admin/reward by user (expect 403):", r_get_user.status_code, r_get_user.json())

r_get_admin = httpx.get(f"{REWARD_SERVICE_URL}/rewards/admin/reward", headers=headers2, timeout=30.0)
print("GET admin/reward by admin (expect 200):", r_get_admin.status_code, len(r_get_admin.json()["data"]))

r_post_admin = httpx.post(f"{REWARD_SERVICE_URL}/rewards/admin/reward", json={
    "nama": "Voucher Kopi Premium",
    "deskripsi": "Kopi gratis senilai Rp 30.000",
    "harga_koin": 150,
    "stok": 10,
    "kategori": "voucher",
    "is_active": True
}, headers=headers2, timeout=30.0)
print("POST admin/reward by admin (expect 200):", r_post_admin.status_code, r_post_admin.json())
reward_id = r_post_admin.json()["data"]["id"]

r_put_admin = httpx.put(f"{REWARD_SERVICE_URL}/rewards/admin/reward/{reward_id}", json={
    "nama": "Voucher Kopi Premium Update",
    "stok": 15
}, headers=headers2, timeout=30.0)
print("PUT admin/reward by admin (expect 200):", r_put_admin.status_code, r_put_admin.json())

r_del_admin = httpx.delete(f"{REWARD_SERVICE_URL}/rewards/admin/reward/{reward_id}", headers=headers2, timeout=30.0)
print("DELETE admin/reward by admin (expect 200):", r_del_admin.status_code, r_del_admin.json())

print("\n--- ALL TESTS COMPLETED ---")
