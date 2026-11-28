from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from database import engine, Base
from routers import router

# buat semua tabel otomatis
Base.metadata.create_all(bind=engine)

app = FastAPI(title="Ayu Koin - Auth Service")

# CORS supaya React Native bisa akses
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

app.include_router(router)

@app.get("/")
def root():
    return {"message": "Auth Service Ayu Koin jalan! 🪙"}