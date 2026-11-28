from sqlalchemy import create_engine, text

engine = create_engine("mysql+pymysql://root:@localhost:3306/ayune_0105")

try:
    with engine.connect() as conn:
        print("Dropping all tables...")
        conn.execute(text("SET FOREIGN_KEY_CHECKS = 0;"))
        res = conn.execute(text("SHOW TABLES"))
        tables = [row[0] for row in res]
        for table in tables:
            conn.execute(text(f"DROP TABLE IF EXISTS `{table}`"))
            print(f"Dropped {table}")
        conn.execute(text("SET FOREIGN_KEY_CHECKS = 1;"))
        conn.commit()
        print("Database reset successful!")
except Exception as e:
    print(f"Error resetting database: {e}")
