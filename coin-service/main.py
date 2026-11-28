from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.security import HTTPBearer
from database import engine, Base
from routers import router

Base.metadata.create_all(bind=engine)

security = HTTPBearer()

app = FastAPI(title="Ayu Koin - Coin Service")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

app.include_router(router)

@app.get("/")
def root():
    return {"message": "Coin Service Ayu Koin jalan! 🪙"}