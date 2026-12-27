# UASK three-model detector

The optional service runs separately from WordPress. The kit sends article text to your configured server. Only use endpoints you control. Scores are estimates and cannot establish authorship or predict AdSense review.

## Notebook trial

Open [Google Colab](https://colab.research.google.com/) and upload the included UASK_3Model_Detector_Colab.ipynb. Review both code cells before running. The first writes the service. The second installs dependencies, downloads Cloudflared, starts Uvicorn and creates a temporary public HTTPS tunnel. Paste the full generated URL, including its random path and /scan, into AI & Detector APIs. The path changes on each launch. It can appear in logs, so use test data only, keep the link private, clear it from WordPress afterwards and stop the runtime. Use a private authenticated proxy for production.

RAM, runtime availability and model download access vary. If startup fails, inspect uvicorn.log, confirm model access and try a larger runtime. No accelerator or cost guarantees apply.

## Local PC or private VPS

```bash
pip install -r requirements.txt
uvicorn app:app --host 127.0.0.1 --port 8000
```

Or Docker:

```bash
docker build -t uask-detector .
docker run -p 127.0.0.1:8000:7860 uask-detector
```

Use http://127.0.0.1:8000/scan when PHP and the service run on the same host. A remote WordPress site needs HTTPS and a service reachable from that server. Keep the raw port private, restrict access to your WordPress server and apply request size and rate limits on the proxy. The service alone has no account authentication. It processes one request per worker, returns HTTP 429 when busy and samples up to the first 1,800 words. Tokenizers can shorten individual chunks further.
