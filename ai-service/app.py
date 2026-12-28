from __future__ import annotations

import os
from contextlib import asynccontextmanager
from functools import lru_cache
from typing import Any

import numpy as np
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field
from sentence_transformers import SentenceTransformer

MODEL_NAME = os.getenv(
    "MATCHING_EMBEDDING_MODEL",
    "sentence-transformers/all-MiniLM-L6-v2",
)
EXPECTED_DIMENSIONS = int(os.getenv("MATCHING_EMBEDDING_DIMENSIONS", "384"))
MAX_TEXTS = 64
MAX_TEXT_LENGTH = 8000


@lru_cache(maxsize=1)
def get_embedding_model() -> SentenceTransformer:
    return SentenceTransformer(MODEL_NAME)


def embedding_dimension(model: SentenceTransformer | None = None) -> int:
    loaded = model or get_embedding_model()
    return int(loaded.get_sentence_embedding_dimension() or 0)


def validate_embedding_model() -> int:
    dimensions = embedding_dimension()

    if dimensions != EXPECTED_DIMENSIONS:
        raise RuntimeError(
            f"Embedding model {MODEL_NAME} returned {dimensions} dimensions; "
            f"expected {EXPECTED_DIMENSIONS}."
        )

    return dimensions


@asynccontextmanager
async def lifespan(_app: FastAPI):
    validate_embedding_model()
    yield


app = FastAPI(
    title="ReMat AI Embedding Service",
    version="3.0.0",
    lifespan=lifespan,
)


class EmbedRequest(BaseModel):
    texts: list[str] = Field(min_length=1, max_length=MAX_TEXTS)


class SimilarityRequest(BaseModel):
    left: list[float]
    right: list[float]


def normalize_texts(texts: list[str]) -> list[str]:
    cleaned: list[str] = []

    for index, text in enumerate(texts):
        value = text.strip()

        if value == "":
            raise HTTPException(
                status_code=422,
                detail=f"Text at index {index} must be non-empty.",
            )

        if len(value) > MAX_TEXT_LENGTH:
            raise HTTPException(
                status_code=422,
                detail=(
                    f"Text at index {index} exceeds the maximum length of "
                    f"{MAX_TEXT_LENGTH} characters."
                ),
            )

        cleaned.append(value)

    return cleaned


def encode_texts(texts: list[str]) -> np.ndarray:
    model = get_embedding_model()
    vectors = model.encode(texts, convert_to_numpy=True, normalize_embeddings=True)
    vectors = np.asarray(vectors, dtype=np.float32)

    if vectors.ndim != 2 or vectors.shape[0] != len(texts) or vectors.shape[1] != EXPECTED_DIMENSIONS:
        raise HTTPException(
            status_code=500,
            detail="The embedding model returned an unexpected vector size.",
        )

    norms = np.linalg.norm(vectors, axis=1, keepdims=True)
    vectors = vectors / np.maximum(norms, 1e-12)
    return vectors.astype(np.float32)


@app.get("/health")
def health() -> dict[str, Any]:
    try:
        dimensions = validate_embedding_model()
    except RuntimeError as exception:
        raise HTTPException(status_code=500, detail=str(exception)) from exception

    return {
        "status": "ok",
        "model": MODEL_NAME,
        "dimensions": dimensions,
    }


@app.post("/embed")
def embed(payload: EmbedRequest) -> dict[str, Any]:
    texts = normalize_texts(payload.texts)
    vectors = encode_texts(texts)

    return {
        "model": MODEL_NAME,
        "dimensions": int(vectors.shape[1]),
        "embeddings": vectors.tolist(),
    }


@app.post("/similarity")
def similarity(payload: SimilarityRequest) -> dict[str, float]:
    if len(payload.left) != EXPECTED_DIMENSIONS or len(payload.right) != EXPECTED_DIMENSIONS:
        raise HTTPException(
            status_code=422,
            detail="Embedding dimensions do not match the configured model.",
        )

    left = np.asarray(payload.left, dtype=np.float32)
    right = np.asarray(payload.right, dtype=np.float32)
    left = left / max(float(np.linalg.norm(left)), 1e-12)
    right = right / max(float(np.linalg.norm(right)), 1e-12)
    cosine = float(np.clip(np.dot(left, right), -1.0, 1.0))

    return {
        "cosine_similarity": cosine,
        "normalized_similarity": max(0.0, min(1.0, cosine)),
    }
