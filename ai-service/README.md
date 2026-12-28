# ReMat AI embedding service

This service generates sentence embeddings for semantic material search.

- Model: `sentence-transformers/all-MiniLM-L6-v2`
- Dimensions: 384
- Vectors are L2-normalized

## Setup

```
py -m pip install -r requirements.txt
py -m uvicorn app:app --host 127.0.0.1 --port 8001
```

Health check: `GET http://127.0.0.1:8001/health`

`POST /embed` accepts `{ "texts": ["..."] }` and returns normalized embeddings.

The first startup downloads the embedding model.
