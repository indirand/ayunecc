import sys
from sqlalchemy import create_engine, text

# 1. Create Auth Service Tables
sys.path.insert(0, r"c:\Users\Nanai\Downloads\ayu_koin (2)\ayu_koin\auth-service")
from database import engine as auth_engine, Base as auth_base
import models as auth_models
auth_base.metadata.create_all(bind=auth_engine)
print("Auth tables created.")

# Remove auth paths
sys.path.pop(0)
sys.modules.pop('database', None)
sys.modules.pop('models', None)

# 2. Create Coin Service Tables
sys.path.insert(0, r"c:\Users\Nanai\Downloads\ayu_koin (2)\ayu_koin\coin-service")
from database import engine as coin_engine, Base as coin_base
import models as coin_models
coin_base.metadata.create_all(bind=coin_engine)
print("Coin tables created.")

# Remove coin paths
sys.path.pop(0)
sys.modules.pop('database', None)
sys.modules.pop('models', None)

# 3. Create Reward Service Tables
sys.path.insert(0, r"c:\Users\Nanai\Downloads\ayu_koin (2)\ayu_koin\reward-service")
from database import engine as reward_engine, Base as reward_base
import models as reward_models
reward_base.metadata.create_all(bind=reward_engine)
print("Reward tables created.")

# Ensure all columns exist in the users table
with coin_engine.connect() as conn:
    res = conn.execute(text("SHOW COLUMNS FROM users"))
    cols = [row[0] for row in res]
    if 'ayu_koin' not in cols:
        conn.execute(text("ALTER TABLE users ADD COLUMN ayu_koin INT DEFAULT 0;"))
        print("Added column ayu_koin to users.")
    if 'created_at' not in cols:
        conn.execute(text("ALTER TABLE users ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP;"))
        print("Added column created_at to users.")
    if 'updated_at' not in cols:
        conn.execute(text("ALTER TABLE users ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;"))
        print("Added column updated_at to users.")
    
    # 4. Alter ak_misi_harian
    conn.execute(text("ALTER TABLE ak_misi_harian MODIFY tipe VARCHAR(50) NOT NULL;"))
    conn.commit()
print("Alter table ak_misi_harian column tipe completed.")
