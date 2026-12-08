from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from transformers import AutoConfig, AutoModel, AutoModelForSequenceClassification, AutoTokenizer, PreTrainedModel
import torch
import torch.nn as nn

app = FastAPI(title="UASK Multi-Model AI Detector")
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

DEVICE = torch.device("cuda" if torch.cuda.is_available() else "cpu")


class DesklibAIDetectionModel(PreTrainedModel):
    config_class = AutoConfig

    def __init__(self, config):
        super().__init__(config)
        self.model = AutoModel.from_config(config)
        self.classifier = nn.Linear(config.hidden_size, 1)
        self.init_weights()

    def forward(self, input_ids, attention_mask=None, **kwargs):
        outputs = self.model(input_ids=input_ids, attention_mask=attention_mask, **kwargs)
        last_hidden = outputs.last_hidden_state
        mask_exp = attention_mask.unsqueeze(-1).expand(last_hidden.size()).float()
        pooled = torch.sum(last_hidden * mask_exp, 1) / torch.clamp(mask_exp.sum(1), min=1e-9)
        return {"logits": self.classifier(pooled)}


MODELS = {
    "desklib": "desklib/ai-text-detector-v1.01",
    "radar": "TrustSafeAI/RADAR-Vicuna-7B",
    "coai": "coai/roberta-ai-detector-v2",
}

d_tok = AutoTokenizer.from_pretrained(MODELS["desklib"])
d_mod = DesklibAIDetectionModel.from_pretrained(MODELS["desklib"]).to(DEVICE).eval()

r_tok = AutoTokenizer.from_pretrained(MODELS["radar"])
r_mod = AutoModelForSequenceClassification.from_pretrained(MODELS["radar"]).to(DEVICE).eval()

c_tok = AutoTokenizer.from_pretrained(MODELS["coai"])
c_mod = AutoModelForSequenceClassification.from_pretrained(MODELS["coai"]).to(DEVICE).eval()


class ScanRequest(BaseModel):
    text: str


def chunk_words(text: str, size: int = 320):
    words = text.split()
    return [" ".join(words[i : i + size]) for i in range(0, len(words), size)] or [text]


def score_desklib(text: str) -> float:
    chunks = chunk_words(text, 400)[:6]
    with torch.no_grad():
        enc = d_tok(chunks, padding=True, truncation=True, max_length=768, return_tensors="pt")
        out = d_mod(enc["input_ids"].to(DEVICE), enc["attention_mask"].to(DEVICE))
        probs = torch.sigmoid(out["logits"]).view(-1).tolist()
    return round((sum(probs) / len(probs)) * 100.0, 1)


def score_seq_clf(tok, mod, text: str, ai_index: int) -> float:
    # Per model cards: TrustSafeAI/RADAR-Vicuna-7B uses index 0 (LABEL_0 = AI);
    # coai/roberta-ai-detector-v2 uses index 1 (LABEL_1 = AI).
    chunks = chunk_words(text, 300)[:6]
    with torch.no_grad():
        inp = tok(chunks, padding=True, truncation=True, max_length=512, return_tensors="pt").to(DEVICE)
        logits = mod(**inp).logits
        sm = torch.softmax(logits, dim=-1)[:, ai_index].tolist()
    return round((sum(sm) / len(sm)) * 100.0, 1)


@app.get("/")
def health():
    return {"status": "ok", "device": str(DEVICE), "models": list(MODELS.values())}


@app.post("/scan")
def scan(req: ScanRequest):
    d = score_desklib(req.text)
    r = score_seq_clf(r_tok, r_mod, req.text, ai_index=0)
    c = score_seq_clf(c_tok, c_mod, req.text, ai_index=1)
    return {
        "desklib_ai_pct": d,
        "radar_humanized_ai_pct": r,
        "coai_ai_pct": c,
        "combined_ai_pct": round((d * 0.40) + (r * 0.35) + (c * 0.25), 1),
    }
