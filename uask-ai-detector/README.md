# UASK Multi-Model AI Detector (`$0` Free Companion Service)

Runs all **3 heavy PyTorch AI-detector models** side-by-side behind `POST /scan`:
- `desklib/ai-text-detector-v1.01` (Custom `DesklibAIDetectionModel` + sigmoid)
- `TrustSafeAI/RADAR-Vicuna-7B` (Adversarial anti-humanizer detector, `LABEL_0` = AI)
- `coai/roberta-ai-detector-v2` (Fast RoBERTa detector, `LABEL_1` = AI)

> **Colab GPU Error Fix (`No backend with GPU available`):**
> You do **NOT** need a T4 GPU! When Google Colab asks *"Would you like to use a runtime with no accelerator?"*, click **YES** (or choose **CPU** in `Runtime -> Change runtime type`). Standard free Colab **CPU has ~12.7 GB RAM**, which runs all 3 models (~3.6 GB total) reliably!
>
> **Easiest Zero-Copy-Error Method:** In Colab click **`File -> Upload notebook`** and upload **`UASK_3Model_Detector_Colab.ipynb`** directly from this folder (never copy markdown ```` ``` ```` lines into cells!).

---

## Option A: $0 Free 1-Click Google Colab Cell (No Credit Card, No Extra Uploads)

1. Open **Google Colab**: <https://colab.research.google.com/> -> **`File -> Upload notebook`** -> select **`UASK_3Model_Detector_Colab.ipynb`** (from `uask-ai-detector/`).
2. Click **`Runtime -> Change runtime type -> CPU`** (free `12.7 GB` RAM — zero GPU queue block! Or T4 GPU if available).
3. Click **`Runtime -> Run all`** (do NOT add ```` ```python ```` or ```` ``` ```` lines inside cells).

### Cell 1 — Write Server (`app.py`)
```python
%%writefile app.py
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from transformers import AutoConfig, AutoModel, AutoModelForSequenceClassification, AutoTokenizer, PreTrainedModel
import torch, torch.nn as nn

app = FastAPI(title="UASK Multi-Model AI Detector")
app.add_middleware(CORSMiddleware, allow_origins=["*"], allow_methods=["*"], allow_headers=["*"])
DEVICE = torch.device("cuda" if torch.cuda.is_available() else "cpu")

class DesklibAIDetectionModel(PreTrainedModel):
    config_class = AutoConfig
    def __init__(self, config):
        super().__init__(config)
        self.model = AutoModel.from_config(config)
        self.classifier = nn.Linear(config.hidden_size, 1)
        self.init_weights()
    def forward(self, input_ids, attention_mask=None, **kwargs):
        out = self.model(input_ids=input_ids, attention_mask=attention_mask, **kwargs).last_hidden_state
        mask = attention_mask.unsqueeze(-1).expand(out.size()).float()
        pooled = torch.sum(out * mask, 1) / torch.clamp(mask.sum(1), min=1e-9)
        return {"logits": self.classifier(pooled)}

d_tok = AutoTokenizer.from_pretrained("desklib/ai-text-detector-v1.01")
d_mod = DesklibAIDetectionModel.from_pretrained("desklib/ai-text-detector-v1.01").to(DEVICE).eval()
r_tok = AutoTokenizer.from_pretrained("TrustSafeAI/RADAR-Vicuna-7B")
r_mod = AutoModelForSequenceClassification.from_pretrained("TrustSafeAI/RADAR-Vicuna-7B").to(DEVICE).eval()
c_tok = AutoTokenizer.from_pretrained("coai/roberta-ai-detector-v2")
c_mod = AutoModelForSequenceClassification.from_pretrained("coai/roberta-ai-detector-v2").to(DEVICE).eval()

class ScanRequest(BaseModel):
    text: str

def chunks(t, n=320):
    w = t.split()
    return [" ".join(w[i:i+n]) for i in range(0, len(w), n)] or [t]

@app.get("/")
def health():
    return {"status": "ok", "device": str(DEVICE)}

@app.post("/scan")
def scan(req: ScanRequest):
    dp, rp, cp = [], [], []
    with torch.no_grad():
        for ch in chunks(req.text, 400)[:8]:
            e = d_tok(ch, padding=True, truncation=True, max_length=768, return_tensors="pt")
            dp.append(float(torch.sigmoid(d_mod(e["input_ids"].to(DEVICE), e["attention_mask"].to(DEVICE))["logits"]).view(-1)[0].item()))
        for ch in chunks(req.text, 300)[:8]:
            ri = r_tok(ch, padding=True, truncation=True, max_length=512, return_tensors="pt").to(DEVICE)
            rp.append(float(torch.softmax(r_mod(**ri).logits, dim=-1)[0][0].item()))
            ci = c_tok(ch, padding=True, truncation=True, max_length=512, return_tensors="pt").to(DEVICE)
            cp.append(float(torch.softmax(c_mod(**ci).logits, dim=-1)[0][1].item()))
    d, r, c = round(sum(dp)/len(dp)*100, 1), round(sum(rp)/len(rp)*100, 1), round(sum(cp)/len(cp)*100, 1)
    return {"desklib_ai_pct": d, "radar_humanized_ai_pct": r, "coai_ai_pct": c, "combined_ai_pct": round(d*0.40 + r*0.35 + c*0.25, 1)}
```

### Cell 2 — Install, Start Server & Get Free HTTPS `/scan` Link
```python
!pip install -q fastapi uvicorn transformers torch accelerate pydantic sentencepiece protobuf
!wget -q https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64 -O cloudflared && chmod +x cloudflared

import subprocess, time, re, urllib.request
uv_log = open("uvicorn.log", "w")
uv_proc = subprocess.Popen(["uvicorn", "app:app", "--host", "0.0.0.0", "--port", "8000"], stdout=uv_log, stderr=subprocess.STDOUT)

ready = False
for _ in range(200):
    if uv_proc.poll() is not None:
        print("Server exited early! Log:")
        print(open("uvicorn.log").read()[-2000:])
        break
    try:
        if urllib.request.urlopen("http://127.0.0.1:8000/", timeout=2).status == 200:
            ready = True
            break
    except Exception:
        time.sleep(3)

if ready:
    tun_log = open("tunnel.log", "w")
    subprocess.Popen(["./cloudflared", "tunnel", "--url", "http://127.0.0.1:8000"], stdout=tun_log, stderr=subprocess.STDOUT)
    for _ in range(30):
        txt = open("tunnel.log").read()
        m = re.search(r"https://[a-z0-9-]+\.trycloudflare\.com", txt)
        if m:
            print("\n✅ COPY THIS URL INTO WORDPRESS (Universal Kit -> AI & Detector APIs):")
            print(m.group(0) + "/scan")
            break
        time.sleep(1)
```

4. Copy the printed `https://xxxx.trycloudflare.com/scan` link into WordPress **`Universal Kit -> AI & Detector APIs`** -> **3-Model Detector API Endpoint** -> **Save API Settings**.
5. Keep that Colab tab open while running **Run 3-Model API Scan** inside **`Universal Kit -> AI Scanner`**.

---

## Option B: Local PC / VPS (Python or Docker)

```bash
pip install -r requirements.txt
uvicorn app:app --host 0.0.0.0 --port 8000
```

Or Docker:

```bash
docker build -t uask-detector .
docker run -p 8000:7860 uask-detector
```
