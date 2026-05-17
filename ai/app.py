import os
import re
import json
import logging
from typing import Optional, Tuple
from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from google import genai
from dotenv import load_dotenv

# ── Setup ─────────────────────────────────────────────────────────────────────
load_dotenv()
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

app = FastAPI(title="INES Complaint Classifier (Hybrid)", version="4.2.0")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

# ── Gemini Configuration ──────────────────────────────────────────────────────
api_key = os.getenv("GEMINI_API_KEY")
client = None

if not api_key:
    logger.error("GEMINI_API_KEY not found in environment.")
else:
    try:
        client = genai.Client(api_key=api_key)
        logger.info("[OK] Gemini client initialized.")
    except Exception as e:
        logger.error(f"Failed to initialize Gemini client: {e}")

CATEGORIES = [
    "Finance",
    "Academics and Research",
    "Hostel and Restaurant",
    "Facilities and Maintenance",
    "ICT",
    "Library"
]

URGENCIES = ["critical", "high", "medium", "low"]

# ── Fallback Rules ────────────────────────────────────────────────────────────
# These keywords help categorize if Gemini is unavailable
FALLBACK_KEYWORDS = {
    "Finance": ["fee", "payment", "tuition", "refund", "bank", "money", "scholarship", "financial"],
    "Academics and Research": ["professor", "course", "exam", "grade", "research", "thesis", "study", "lecture", "assignment"],
    "Hostel and Restaurant": ["hostel", "dorm", "room", "food", "cafeteria", "canteen", "lunch", "dinner", "breakfast", "bed"],
    "ICT": ["internet", "wifi", "computer", "lab", "software", "portal", "login", "network", "system", "it "],
    "Library": ["book", "journal", "reading", "library", "librarian", "shelf", "borrow", "catalog"]
}

URGENCY_KEYWORDS = {
    "critical": ["suicide", "death", "violence", "threat", "fire", "emergency", "assault", "hospital"],
    "high": ["urgent", "immediately", "broken", "not working", "stolen", "lost", "missing", "failed"],
    "low": ["suggestion", "feedback", "inquiry", "question", "wondering", "maybe"]
}

def fallback_classify(text: str) -> Tuple[str, str, str]:
    """Simple keyword-based classification for reliability."""
    t = text.lower()
    
    # Category fallback
    detected_cat = "Academics and Research" # Default
    for cat, keywords in FALLBACK_KEYWORDS.items():
        if any(kw in t for kw in keywords):
            detected_cat = cat
            break
            
    # Urgency fallback
    detected_urg = "medium" # Default
    for urg, keywords in URGENCY_KEYWORDS.items():
        if any(kw in t for kw in keywords):
            detected_urg = urg
            break
            
    return detected_cat, detected_urg, "Fallback (Keyword Match)"

# ── AI Prompt ─────────────────────────────────────────────────────────────────
SYSTEM_PROMPT = f"""
You are an expert complaint classifier for a university system. 
Analyze the user's complaint and classify it into exactly one Category and one Urgency level.

Valid Categories: {', '.join(CATEGORIES)}
Valid Urgency levels: {', '.join(URGENCIES)}

Guidelines:
- 'critical': Life-threatening, safety risk, or severe immediate crisis.
- 'high': Urgent issues affecting many students or preventing essential activities.
- 'medium': Standard issues that need attention but aren't urgent.
- 'low': Suggestions, general inquiries, or minor feedback.

You MUST respond with a valid JSON object only.
"""

# ── Request / Response Schemas ────────────────────────────────────────────────
class PredictRequest(BaseModel):
    text: str

class PredictResponse(BaseModel):
    category:   str
    urgency:    str
    confidence: float
    reason:     Optional[str] = None
    provider:   str = "Gemini"

# ── Routes ────────────────────────────────────────────────────────────────────
@app.get("/")
def root():
    return {"status": "running", "provider": "Hybrid (Gemini + Local)", "version": "4.2.0"}

@app.post("/predict", response_model=PredictResponse)
async def predict(payload: PredictRequest):
    text = payload.text.strip()
    if not text:
        raise HTTPException(status_code=400, detail="Text cannot be empty.")

    # 1. Try Gemini (Primary)
    if client:
        try:
            # Trying gemini-pro-latest as it often has different quota pools
            response = client.models.generate_content(
                model="gemini-pro-latest",
                contents=f"{SYSTEM_PROMPT}\n\nComplaint Text: \"{text}\"\n\nJSON Response:"
            )
            
            raw_content = response.text.strip()
            json_match = re.search(r'\{.*\}', raw_content, re.DOTALL)
            
            if json_match:
                data = json.loads(json_match.group(0))
                
                # Validation
                final_cat = data.get("category") if data.get("category") in CATEGORIES else "Academics and Research"
                final_urg = data.get("urgency") if data.get("urgency") in URGENCIES else "medium"
                
                return PredictResponse(
                    category=final_cat,
                    urgency=final_urg,
                    confidence=float(data.get("confidence", 0.0)),
                    reason=data.get("reason"),
                    provider="Gemini (pro-latest)"
                )
        except Exception as e:
            logger.warning(f"Gemini Prediction Failed: {e}. Switching to fallback.")

    # 2. Fallback (Secondary)
    cat, urg, reason = fallback_classify(text)
    return PredictResponse(
        category=cat,
        urgency=urg,
        confidence=0.5, # Lower confidence for keyword match
        reason=f"{reason} - (Gemini API was unavailable: {api_key[:8]}...)",
        provider="Local Fallback"
    )

if __name__ == '__main__':
    import uvicorn
    uvicorn.run("app:app", host="0.0.0.0", port=5000, reload=True)
