# ReMat AI semantic material search

This document describes listing embeddings and natural-language search.

## Architecture

- Laravel owns listings, authorization, embedding persistence, and search.
- A local FastAPI service generates sentence embeddings with `sentence-transformers/all-MiniLM-L6-v2`.
- Embeddings are stored on `material_listings` in PostgreSQL `vector(384)` columns through pgvector.
- Cosine similarity is computed with the pgvector `<=>` operator.

## Listing embeddings

Searchable listing text is built from the title, material name, category, description, properties, and condition. Quantity, unit, price, availability, and location stay on the listing record. They are not treated as facts guaranteed by embedding similarity.

Embeddings are generated when a listing is created, regenerated when searchable fields change, and can be backfilled with:

```
php artisan listings:embed
```

## Search

Authenticated businesses can search active listings at `/materials/search?q=...`.

1. The query is embedded with the same MiniLM model.
2. Stored listing vectors are ranked by cosine similarity.
3. Archived, reserved, and completed listings are excluded.
4. One OpenRouter `particle-ai/particle-1:free` request extracts explicit constraints such as quantity, unit, price, condition, and location. Laravel validates that JSON. The model does not compare listings.
5. Laravel checks hard constraints against the listing record. Preferences such as “preferably cheaper” do not remove listings.
6. The page shows **Matches meeting requirements** and **Other relevant materials**. Both sections keep semantic ranking. Relevant listings stay visible when a constraint differs or is unknown.
7. If OpenRouter is unavailable, rate-limited, or returns invalid JSON, search falls back to the semantic ranking only.

The OpenRouter key is read from `OPENROUTER_API_KEY`. Quantity, unit, price, availability, and location still come from the listing record.

## Matching

Match generation reuses the same stored embeddings to retrieve similar records across businesses. A match score is the retrieval similarity. This is not a verified transaction, and it does not guarantee quantity, unit, price, availability, or location.

Retrieval is ranked by cosine similarity and stops at `MATCHING_MIN_SIMILARITY` (default `0.45`). There is no fixed top-K cap. Only active listings and active requirements participate in a new matching run. Suggested matches below the cutoff stay suggested in the database, but they are not shown as results. Accepted and rejected decisions are preserved. If a listing is completed or archived, or a requirement is fulfilled, cancelled, or archived, its remaining suggestions are kept in the database but are no longer shown as actionable.

## Assumptions and limitations

- Embedding similarity is a ranking estimate, not a verified material fact.
- The model can still rank a weak listing above a better one.
- Feedback on matches is stored for evaluation. The embedding model does not learn from feedback.
