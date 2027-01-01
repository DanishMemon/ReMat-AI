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
4. Gemini `gemini-3.5-flash-lite` extracts explicit constraints such as material, quantity, price, and location. Temporary Gemini errors are retried. Laravel validates that JSON. The model does not compare listings. It must not invent missing values. When the query names a product type, material keeps that type, so `cotton fabric` stays `cotton fabric` rather than only `cotton`. Packaging words such as rolls, sheets, or bags stay out of material. Price phrases such as “less than 400” or “around 400” become a max price of 400.
5. Laravel checks only hard material, quantity, city, and price against the listing record. Unit is not compared. Quantity matches when the listing amount is at least the stated quantity. Price matches when the listing unit price is less than or equal to the stated price. City matching succeeds when the listing city appears in the extracted location, so `Multan PK` still matches a Multan listing. Preferences such as “preferably cheaper” do not remove listings. Material matching treats simple plurals as the same word, so “paper rolls” can match “Kraft paper roll surplus”. A listing must contain every extracted material word, so cotton yarn does not meet a `cotton fabric` requirement.
6. The page shows **Matches meeting requirements** and **Other relevant materials**. Both sections keep semantic ranking. Relevant listings stay visible when a constraint differs or is unknown, except **Other relevant materials** only includes listings whose similarity is greater than `MATCHING_SEARCH_OTHER_MIN_SIMILARITY` (default `0.25`). The searcher’s own listings stay in the results and are labeled **Your listing**. Each section shows 10 listings per page, two cards per row on wider screens. Each card shows the listing featured image, or a placeholder when none is stored, plus **View Business**, **WhatsApp**, and **Email** actions. Search retrieves up to `MATCHING_SEARCH_LIMIT` listings, default 100.
7. If Gemini is unavailable, rate-limited, or returns invalid JSON, search falls back to the semantic ranking only.

The Gemini key is read from `GEMINI_API_KEY`. Quantity, unit, price, availability, and location still come from the listing record.

## Matching

Match generation reuses the same stored embeddings to retrieve similar records across businesses. A match score is the retrieval similarity. This is not a verified transaction, and it does not guarantee quantity, unit, price, availability, or location.

Gemini extraction for a listing or requirement is saved on that record and reused while the relevant text is unchanged. Generate Matches does not call Gemini again for a current successful extraction. Failed extractions can be retried on a later matching run. If extraction is unavailable, matching continues with semantic retrieval and the existing active/cross-business rules.

Matching starts automatically in a queued job after a listing or requirement is created, updated, or activated. The Generate Matches button remains available and refreshes the same stored matches. A new match emails both businesses once. The email uses the dashboard cream, moss, and sand styling and links to the match page.

Retrieval is ranked by cosine similarity and stops at `MATCHING_MIN_SIMILARITY` (default `0.45`). There is no fixed top-K cap. Only active listings and active requirements participate in a new matching run. Suggested matches below the cutoff stay suggested in the database, but they are not shown as results. If a listing is completed or archived, or a requirement is fulfilled, cancelled, or archived, its remaining suggestions are kept in the database but are no longer shown as actionable.

Listing and requirement tables include **View matches (n)** in a 3-dot actions menu. That opens the Matches page filtered to that one record. Opening a match shows **View Business**, **WhatsApp**, and **Email** for the other business.

## Assumptions and limitations

- Embedding similarity is a ranking estimate, not a verified material fact.
- The model can still rank a weak listing above a better one.
- Feedback on matches is stored for evaluation. The embedding model does not learn from feedback.
- Offline search evaluation is available with `php artisan search:evaluate`. It does not change ranking, thresholds, or section behaviour.
