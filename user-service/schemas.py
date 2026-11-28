from pydantic import BaseModel
from typing import Optional

class UpdateProfilRequest(BaseModel):
    name: Optional[str] = None
    no_hp: Optional[str] = None