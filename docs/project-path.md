# ReMat AI project path

This is the living map of the project: current features, web and AI-service flows, and how the two sides connect. Keep this file accurate whenever the project changes.

Last verified against the codebase: 2026-12-28. Search result cards show two per row and include View Business, WhatsApp, and Email actions.

## What this project is

ReMat AI is a materials marketplace. Businesses list surplus materials, post what they need, search listings by meaning, and generate cross-business matches.

- **Web (`web/`)**: Laravel + Inertia + React. Owns accounts, records, authorization, embedding persistence, search ranking, and matching.
- **AI service (`ai-service/`)**: Local FastAPI process, typically `http://127.0.0.1:8001`. Turns text into MiniLM embeddings. It does not store listings, run matching, or talk to the database.
- **Database**: PostgreSQL with pgvector. Listing and requirement embeddings are stored as `vector(384)`. Ranking uses the pgvector cosine distance operator `<=>`.

```mermaid
flowchart LR
  Browser["Browser / Inertia UI"] --> Laravel["Laravel web app"]
  Laravel --> Postgres["PostgreSQL + pgvector"]
  Laravel -->|"GET /health, POST /embed"| FastAPI["FastAPI embedding service"]
  FastAPI --> MiniLM["all-MiniLM-L6-v2"]
```

## How the two services split work

Laravel talks to the AI service through `App\Support\EmbeddingClient`, using `config/matching.php`:

- `MATCHING_AI_URL` default `http://127.0.0.1:8001`
- `MATCHING_AI_TIMEOUT` default `120`
- `MATCHING_EMBEDDING_MODEL` default `sentence-transformers/all-MiniLM-L6-v2`
- `MATCHING_EMBEDDING_DIMENSIONS` default `384`
- `MATCHING_MIN_SIMILARITY` default `0.45`
- `MATCHING_SEARCH_LIMIT` default `100`
- `MATCHING_SEARCH_OTHER_MIN_SIMILARITY` default `0.25`
- `GEMINI_API_KEY` for search constraint extraction
- `GEMINI_MODEL` default `gemini-3.5-flash-lite`
- `GEMINI_TIMEOUT` default `20`

Laravel currently calls `GET /health` and `POST /embed`. Search and matching ranking happen in PostgreSQL after vectors are stored.

### AI service endpoints

| Endpoint | Role |
|---|---|
| `GET /health` | Confirms the model is loaded and returns 384 dimensions |
| `POST /embed` | Accepts 1–64 non-empty texts, max 8000 characters each, and returns L2-normalized vectors |
| `POST /similarity` | Computes cosine similarity for two 384-d vectors |

Startup loads the model and checks that it returns 384 dimensions. The first startup downloads the embedding model.

Run locally:

```
py -m pip install -r requirements.txt
py -m uvicorn app:app --host 127.0.0.1 --port 8001
```

Health check: `GET http://127.0.0.1:8001/health`

## 1. Public site, auth, and accounts

**Flow**

1. A visitor lands on `/` (Welcome).
2. They register or log in. Registration creates a user, assigns the `business` role, logs them in, and sends them to the dashboard.
3. Standard Breeze flows cover login, logout, password reset, email verification, and profile edit/password/delete.
4. The dashboard requires `auth` + `verified`. Marketplace pages also require a complete business profile (`business_name` and `city`). Incomplete profiles are redirected to `/business-profile`.

**Business profile** (`/business-profile`): name, type, description, phone, address, and a Pakistani city. This is the gate for listings, requirements, search, and matches. Authenticated businesses can open another business at `/businesses/{id}` to see the public profile details.

**User profile** (`/profile`): name, email, password, account deletion.

Roles: `business` and `admin` (Spatie Permission).

## 2. Business dashboard

After login, `/dashboard` shows:

- Active / total listings
- Active / total requirements
- Suggested / total presentable matches
- Setup steps if the business profile is incomplete

Authenticated navigation: Overview, Material Listings, Search Materials, Material Requirements, Matches, Business Profile.

## 3. Material listings

Businesses manage their own surplus stock at `/materials`.

**Stored fields:** category, title, description, material name, properties JSON, quantity, unit, condition, price, currency, exchange flag, minimum order quantity, city, country, address, coordinates, availability dates, and status (`active`, `reserved`, `completed`, `archived`). Defaults: currency `PKR`, country `PK`, status `active`.

**Flow**

1. Create at `/materials/create`. City/address defaults come from the business profile.
2. On save, `MaterialListingObserver` builds searchable text from title, material name, category, description, properties, and condition, then asks the AI service for an embedding and stores it on the listing.
3. The owner can list/filter by keyword, status, and category; view; edit; or archive.
4. Listing detail, edit, and archive are owner-only. Other businesses see listings through search and matches.

If the embedding service is down during save, the listing still saves. Embedding is skipped and can be filled later.

Searchable listing text excludes quantity, unit, price, availability, and location. Those stay on the listing record.

Backfill command: `php artisan listings:embed` (`--force` regenerates even if the text hash is unchanged).

## 4. Material requirements

Businesses post demand at `/requirements`.

**Stored fields:** optional category, title, description, material name, required properties, quantity, unit, max price, acceptable conditions (`New`, `Like new`, `Good`, `Fair`, `Salvage`, `Mixed`), exchange flag, city, max distance, needed-by date, and status (`active`, `fulfilled`, `cancelled`, `archived`).

**Flow**

1. Create / list / filter / view / edit, same owner-only pattern as listings.
2. Cancel is allowed only while the requirement is `active`.
3. Requirements are not embedded on create/update. Their vectors are generated later, during a matching run.

## 5. Semantic material search

Authenticated businesses search active listings at `/materials/search?q=...`.

**Flow**

1. User types a natural-language query, for example “two hundred kilos of cotton under four hundred rupees per kilogram”.
2. Laravel checks AI health. If the service is down, the page shows an error and existing data is left alone.
3. Laravel backfills missing or stale embeddings for active listings.
4. The query is sent to `POST /embed`.
5. PostgreSQL ranks **active** listings by cosine similarity and returns up to `MATCHING_SEARCH_LIMIT` (default 100).
6. Laravel sends the same query to Gemini `gemini-3.5-flash-lite` using `GEMINI_API_KEY`. Temporary Gemini errors are retried. The model only extracts structured constraints. It does not rank or compare listings.
7. Laravel validates the JSON and checks hard constraints against listing fields. Preferences stay informational. A stated max price without “total” is compared with the listing unit price.
8. The UI shows **Matches meeting requirements** and **Other relevant materials**, both still ordered by semantic similarity. **Other relevant materials** only includes listings whose similarity is greater than `MATCHING_SEARCH_OTHER_MIN_SIMILARITY` (default `0.25`). Each section shows 10 listings per page. If extraction fails, the page keeps the original semantic list, also 10 per page.

Quantity, unit, price, availability, and location are displayed from the listing record. The similarity score ranks text meaning only.

Search includes all active listings, including the searcher’s own. Own listings stay visible and are labeled with a **Your listing** badge. Result cards show two per row on wider screens. Each card has **View Business**, **WhatsApp**, and **Email** actions. WhatsApp uses the seller phone. Email uses the seller account email. Listing CRUD pages remain owner-only.

## 6. Match generation and review

A business clicks **Generate matches** on `/matches`. The request is throttled to 5 per minute.

**Flow**

1. Laravel takes a per-business lock so two runs cannot overlap.
2. It checks AI health. If the service is down, existing matches stay unchanged.
3. It embeds any active listings/requirements whose stored vector is missing or stale, calling `POST /embed` in batches of 32.
4. For each of the business’s **active requirements**, it retrieves other businesses’ **active listings** whose cosine similarity is at least `MATCHING_MIN_SIMILARITY` (default `0.45`). There is no fixed top-K cap.
5. For each of the business’s **active listings**, it does the reverse: retrieve other businesses’ **active requirements**.
6. Hard rules then drop a pair if it is the same business, or if either side is not active.
7. Surviving pairs are stored as `suggested` matches. The ranking score is the retrieval similarity.
8. Accepted and rejected decisions are preserved on later runs. Suggested matches can be updated.
9. The Matches page shows two tables: matches for your requirements, and matches for your listings. Status can be filtered (`suggested`, `accepted`, `rejected`, `expired`).

**Review flow**

1. Open a match at `/matches/{id}`. Either the listing owner or the requirement owner can view it.
2. The page shows both records, retrieval similarity, final score, and an explanation of why the pair was ranked.
3. Either participant can **Accept** or **Reject** while the match is still actionable.
4. Either participant can save feedback: `relevant`, `irrelevant`, or `contacted`, plus an optional comment. Feedback is stored for evaluation. It does not change the decision and does not retrain MiniLM.

**When a suggestion stops being shown**

Suggested matches below the cutoff stay in the database but are hidden. If a listing is `completed` or `archived`, or a requirement is `fulfilled`, `cancelled`, or `archived`, remaining suggestions are kept but are no longer actionable.

Accepting a match records a decision. It does not reserve stock, complete a listing, fulfill a requirement, or open a transaction or chat.

Optional generation filters (`listing_id`, `requirement_id`) exist on the API. The Matches UI currently generates for the whole business.

Match statuses: `suggested`, `accepted`, `rejected`, `expired`. Unique pair: one match per listing + requirement.

## 7. Admin

Admins with the `admin` role can open `/admin` and see platform counts: users, businesses, categories, active listings, active requirements, and matches. That dashboard is read-only.

## 8. Supporting data and ops

- **Categories** are seeded as a parent/child catalog (textiles, plastics, metals, and similar).
- **Sample listings** can be seeded for local/demo data.
- **Evaluation:** `php artisan matching:evaluate` builds isolated cotton-vs-steel records, runs matching, and prints Precision@1 / Precision@3. Records roll back unless `--keep` is passed.
- **Git:** agent instruction files (`AGENTS.md`, `CLAUDE.md`, `.cursor/`, `.codex/`) are ignored and stay local.

## End-to-end marketplace flow

```mermaid
sequenceDiagram
  participant B as Business user
  participant W as Laravel web
  participant DB as PostgreSQL
  participant AI as FastAPI MiniLM

  B->>W: Register, complete business profile
  B->>W: Create listing or requirement
  W->>AI: Embed listing text on save
  AI-->>W: 384-d vector
  W->>DB: Store listing + embedding

  B->>W: Search "cotton fabric"
  W->>AI: Embed query
  W->>DB: Rank active listings by cosine similarity
  W-->>B: Ranked listing records

  B->>W: Generate matches
  W->>AI: Embed any stale listing/requirement text
  W->>DB: Retrieve similar pairs across businesses
  W->>DB: Save suggested matches
  B->>W: Accept, reject, or leave feedback
```

A typical business path is: register → complete profile → list surplus and/or post a requirement → search the marketplace → generate matches → review a pair → accept/reject and optionally leave feedback.

## Current ranking limits

Search and matching rank written text with MiniLM + pgvector. They do not verify quantity, unit, price, location, or availability, and they do not complete a trade. Location, price, and distance fields are stored on the records and shown in the UI. The live match score is retrieval similarity. The embedding model does not learn from match feedback.

## Key files

| Area | Path |
|---|---|
| Web routes | `web/routes/web.php`, `web/routes/auth.php` |
| Business profiles | `web/app/Http/Controllers/BusinessProfileController.php` |
| Listings | `web/app/Http/Controllers/MaterialListingController.php` |
| Requirements | `web/app/Http/Controllers/MaterialRequirementController.php` |
| Matches | `web/app/Http/Controllers/MaterialMatchController.php` |
| Match generation | `web/app/Support/MatchGenerator.php` |
| Search | `web/app/Support/ListingSearch.php` |
| Search constraint extraction | `web/app/Support/SearchConstraintExtractor.php`, `web/app/Support/SearchConstraintMatcher.php` |
| Embeddings client | `web/app/Support/EmbeddingClient.php` |
| Listing embed observer | `web/app/Observers/MaterialListingObserver.php` |
| Matching config | `web/config/matching.php` |
| AI service | `ai-service/app.py` |
| Search/matching notes | `docs/matching.md` |
| This project path | `docs/project-path.md` |
