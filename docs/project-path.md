# ReMat AI project path

This is the living map of the project: current features, web and AI-service flows, and how the two sides connect. Keep this file accurate whenever the project changes.

Last verified against the codebase: 2027-01-01. Architecture diagrams live in `docs/architecture.md`. The live marketplace can be loaded with the 500 labelled search-evaluation listings. Gemini search extraction keeps stated product type in material. Offline search evaluation uses the same 500-listing synthetic dataset and `php artisan search:evaluate`. Reports keep the top 10 ranked results per query.

## What this project is

ReMat AI is a materials marketplace. Businesses list surplus materials, post what they need, search listings by meaning, and generate cross-business matches.

- **Web (`web/`)**: Laravel + Inertia + React. Owns accounts, records, authorization, embedding persistence, search ranking, and matching.
- **AI service (`ai-service/`)**: Local FastAPI process, typically `http://127.0.0.1:8001`. Turns text into MiniLM embeddings. It does not store listings, run matching, or talk to the database.
- **Database**: PostgreSQL with pgvector. Listing and requirement embeddings are stored as `vector(384)`. Ranking uses the pgvector cosine distance operator `<=>`.
- **Architecture diagrams**: [architecture.md](architecture.md) shows system context, containers, search flow, and matching flow.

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

**Stored fields:** category, title, description, material name, properties JSON, quantity, unit, condition, price, currency, exchange flag, minimum order quantity, city, country, address, coordinates, availability dates, status (`active`, `reserved`, `completed`, `archived`), featured image, and gallery images. Defaults: currency `PKR`, country `PK`, status `active`.

**Flow**

1. Create at `/materials/create`. City, address, coordinates, country, and currency defaults come from the business profile. The form includes condition, minimum order, exchange, availability dates, material properties, one featured image, and up to 8 gallery images.
2. On save, Laravel stores uploaded photos on the public disk under `listings/{id}/`. `MaterialListingObserver` builds searchable text from title, material name, category, description, properties, and condition, then asks the AI service for an embedding and stores it on the listing. A queued job then extracts Gemini constraints if the listing text changed, and matches the active listing against other businesses’ active requirements.
3. The owner can list/filter by keyword, status, and category; view; edit; or archive. The listing list shows the featured image thumbnail. The listing page shows the featured image and gallery. Each listing row has a 3-dot actions menu with icons for **View**, **View matches (n)**, **Edit**, and **Archive**. **View matches (n)** opens `/matches?listing_id=...` and shows only that listing’s matches.
4. Listing detail, edit, and archive are owner-only. Other businesses see listings through search and matches. Public image URLs use `/storage/...` after `php artisan storage:link`.

If the embedding service is down during save, the listing still saves. Embedding is skipped and can be filled later.

Searchable listing text excludes quantity, unit, price, availability, and location. Those stay on the listing record.

Backfill command: `php artisan listings:embed` (`--force` regenerates even if the text hash is unchanged).

## 4. Material requirements

Businesses post demand at `/requirements`.

**Stored fields:** optional category, title, description, material name, required properties, quantity, unit, max price, acceptable conditions (`New`, `Like new`, `Good`, `Fair`, `Salvage`, `Mixed`), exchange flag, city, max distance, needed-by date, status (`active`, `fulfilled`, `cancelled`, `archived`), featured image, and gallery images.

**Flow**

1. Create / list / filter / view / edit, same owner-only pattern as listings. Create and edit accept one featured image and up to 8 gallery images, stored on the public disk under `requirements/{id}/`. The requirement list shows the featured image thumbnail. The requirement page shows the featured image and gallery. Each requirement row has a 3-dot actions menu with icons for **View**, **View matches (n)**, **Edit**, and **Cancel**. **View matches (n)** opens `/matches?requirement_id=...` and shows only that requirement’s matches.
2. Cancel is allowed only while the requirement is `active`.
3. On create or update, a queued job extracts Gemini constraints if the requirement text changed, embeds the requirement when needed, and matches it against other businesses’ active listings.

## 5. Semantic material search

Authenticated businesses search active listings at `/materials/search?q=...`.

**Flow**

1. User types a natural-language query, for example “two hundred kilos of cotton under four hundred rupees per kilogram”.
2. Laravel checks AI health. If the service is down, the page shows an error and existing data is left alone.
3. Laravel backfills missing or stale embeddings for active listings.
4. The query is sent to `POST /embed`.
5. PostgreSQL ranks **active** listings by cosine similarity and returns up to `MATCHING_SEARCH_LIMIT` (default 100).
6. Laravel sends the same query to Gemini `gemini-3.5-flash-lite` using `GEMINI_API_KEY`. Temporary Gemini errors are retried. The model only extracts structured constraints. It does not rank or compare listings. When the query names a product type, extracted material keeps that type, so `cotton fabric` is not reduced to `cotton`.
7. Laravel validates the JSON and checks only hard material, quantity, city, and price against listing fields. Unit, condition, and currency are not used to reject a ranked listing. Quantity matches when the listing amount is greater than or equal to the stated quantity. Price matches when the listing unit price is less than or equal to the stated price, including phrases such as “less than 400” or “around 400”. City matching succeeds when the listing city appears in the extracted location, so `Multan PK` still matches Multan. Preferences stay informational. Material matching treats simple plurals as the same word, so “paper rolls” can match a listing titled “Kraft paper roll surplus”. Every extracted material word must appear on the listing, so cotton yarn does not meet `cotton fabric`.
8. The UI shows **Matches meeting requirements** and **Other relevant materials**, both still ordered by semantic similarity. **Other relevant materials** only includes listings whose similarity is greater than `MATCHING_SEARCH_OTHER_MIN_SIMILARITY` (default `0.25`). Each section shows 10 listings per page. If extraction fails, the page keeps the original semantic list, also 10 per page.

Quantity, unit, price, availability, and location are displayed from the listing record. The similarity score ranks text meaning only.

Search includes all active listings, including the searcher’s own. Own listings stay visible and are labeled with a **Your listing** badge. Result cards show two per row on wider screens and display the listing featured image, or a placeholder when none is stored. Each card has **View Business**, **WhatsApp**, and **Email** actions. WhatsApp uses the seller phone. Email uses the seller account email. Listing CRUD pages remain owner-only.

## 6. Match generation and review

Matching runs automatically in a queued job when a listing or requirement is created, updated, or activated. A business can also click **Generate matches** on `/matches`. The request is throttled to 5 per minute. Both paths reuse stored MiniLM embeddings and saved Gemini extraction JSON. Gemini is called only when a record has no current successful extraction, or when a previous extraction failed and is being retried.

**Flow**

1. Laravel takes a per-business lock so two runs cannot overlap.
2. It checks AI health. If the service is down, existing matches stay unchanged.
3. It embeds any active listings/requirements whose stored vector is missing or stale, calling `POST /embed` in batches of 32.
4. It reuses saved extracted constraints when the record text hash is unchanged. Missing or failed extractions are retried with Gemini and saved on the listing or requirement.
5. For each of the business’s **active requirements**, it retrieves other businesses’ **active listings** whose cosine similarity is at least `MATCHING_MIN_SIMILARITY` (default `0.45`). There is no fixed top-K cap.
6. For each of the business’s **active listings**, it does the reverse: retrieve other businesses’ **active requirements**.
7. Hard rules then drop a pair if it is the same business, or if either side is not active. If the requirement has a successful saved extraction, hard material, quantity, city, and price constraints are also checked against the listing record. City matching succeeds when the listing city appears in the extracted location, so `Multan PK` still matches Multan.
8. Surviving pairs are stored as `suggested` matches. The ranking score is the retrieval similarity.
9. When a genuinely new match is created, both businesses are emailed once. The email uses the dashboard cream, moss, and sand styling, shows the listing and requirement, and links to the match page. Later runs do not send that new-match email again.
10. Suggested matches can be updated on later runs. Existing accepted or rejected records stay stored if they were saved earlier.
11. The Matches page shows two tables: matches for your requirements, and matches for your listings. Status can be filtered (`suggested`, `accepted`, `rejected`, `expired`). `listing_id` or `requirement_id` limits the page to matches for that one owned record. Each match row has a 3-dot actions menu with a **View** option.

If automatic matching fails, the listing or requirement save still succeeds.

**Review flow**

1. Open a match at `/matches/{id}`. Either the listing owner or the requirement owner can view it.
2. The page shows both records, their featured images when present, retrieval similarity, final score, and an explanation of why the pair was ranked.
3. The match page shows **View Business**, **WhatsApp**, and **Email** for the other business on the pair. WhatsApp uses that business phone. Email uses that business account email.
4. Either participant can save feedback: `relevant`, `irrelevant`, or `contacted`, plus an optional comment. Feedback is stored for evaluation. It does not change the match and does not retrain MiniLM.

**When a suggestion stops being shown**

Suggested matches below the cutoff stay in the database but are hidden. If a listing is `completed` or `archived`, or a requirement is `fulfilled`, `cancelled`, or `archived`, remaining suggestions are kept but are no longer actionable.

A match is a suggestion. Contacting the other business happens through View Business, WhatsApp, or Email. It does not reserve stock, complete a listing, fulfill a requirement, or open a transaction or chat.

Optional generation filters (`listing_id`, `requirement_id`) exist on the API. The Matches UI currently generates for the whole business.

Match statuses: `suggested`, `accepted`, `rejected`, `expired`. Unique pair: one match per listing + requirement.

## 7. Admin

Admins with the `admin` role can open `/admin` and see platform counts: users, businesses, categories, active listings, active requirements, and matches. That dashboard is read-only.

## 8. Supporting data and ops

- **Categories** are seeded as a parent/child catalog (textiles, plastics, metals, and similar).
- **Sample listings** can be seeded for local/demo data. `MaterialListingSeeder` keeps the original demo sellers and listings.
- **Evaluation catalog:** `php artisan db:seed --class=EvaluationCatalogSeeder` adds five businesses in Multan, Gujranwala, Peshawar, Hyderabad, and Quetta, with 100 listings and 50 requirements. Existing users, listings, and requirements are left in place. Re-running the seeder does not duplicate those records. Each new listing and requirement gets a featured image; some also get gallery images. After seeding, run `php artisan listings:embed` so search and matching can rank the new listings.
- **Search evaluation marketplace:** `php artisan db:seed --class=SearchEvaluationMarketplaceSeeder` replaces marketplace listings, requirements, matches, and non-admin users with the 500 labelled listings from `web/app/Support/SearchEvaluationDataset.php`. Admin users are kept. Ten city sellers are created (`seller.<city>.surplus@remat.example`, password `password` locally). Each listing is assigned to the seller for its city, embedded with MiniLM, and stored as an active marketplace record. The seeder does not create requirements. `php artisan search:evaluate` still hides marketplace listings inside a rolled-back transaction and inserts its own evaluation copies.
- **Matching evaluation:** `php artisan matching:evaluate` builds isolated cotton-vs-steel records, runs matching, and prints Precision@1 / Precision@3. Records roll back unless `--keep` is passed.
- **Search evaluation:** `php artisan search:evaluate` loads the labelled dataset in `web/app/Support/SearchEvaluationDataset.php` (500 listings across textiles, plastics, metals, paper, wood, leather, and rubber, plus 30 queries), hides marketplace listings for the duration of a rolled-back transaction, runs the existing search pipeline, and writes `docs/evaluation/search-evaluation-results.json`, `search-evaluation-results.csv`, and `search-evaluation-report.md`. Labels are assigned from listing fields with reviewable rules, not from search scores. Strict Precision@5 counts only label `2`. Inclusive Precision@5 counts labels `1` and `2`. If fewer than five results are returned, precision divides by the actual number returned. Empty queries are `n/a` and excluded from the macro-average. Reports keep only the top 10 ranked results per query. Usability testing is not claimed; see `docs/evaluation/usability-checklist.md`.
- **Architecture:** `docs/architecture.md` holds the system context, container, search, and matching diagrams.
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
  W->>W: Queue extraction and matching

  B->>W: Search "cotton fabric"
  W->>AI: Embed query
  W->>DB: Rank active listings by cosine similarity
  W-->>B: Ranked listing records

  B->>W: Generate matches
  W->>AI: Embed any stale listing/requirement text
  W->>DB: Retrieve similar pairs across businesses
  W->>DB: Save suggested matches
  B->>W: Contact the other business or leave feedback
```

A typical business path is: register → complete profile → list surplus and/or post a requirement → search the marketplace → generate matches → open View matches for one listing or requirement → review a pair → contact the other business and optionally leave feedback.

## Current ranking limits

Search and matching rank written text with MiniLM + pgvector. Matching also reuses saved Gemini extraction when it is available. If extraction is missing or failed, matching falls back to semantic retrieval plus the active/cross-business rules. A match is not a completed trade. The live match score is retrieval similarity. The embedding model does not learn from match feedback.

## Key files

| Area | Path |
|---|---|
| Web routes | `web/routes/web.php`, `web/routes/auth.php` |
| Business profiles | `web/app/Http/Controllers/BusinessProfileController.php` |
| Listings | `web/app/Http/Controllers/MaterialListingController.php` |
| Requirements | `web/app/Http/Controllers/MaterialRequirementController.php` |
| Matches | `web/app/Http/Controllers/MaterialMatchController.php` |
| Match generation | `web/app/Support/MatchGenerator.php` |
| Automatic matching jobs | `web/app/Jobs/MatchMaterialRecord.php`, `web/app/Jobs/SendNewMatchEmails.php` |
| Search | `web/app/Support/ListingSearch.php` |
| Search evaluation | `web/app/Console/Commands/EvaluateSearchCommand.php`, `web/app/Support/SearchEvaluationDataset.php`, `web/app/Support/SearchEvaluationMetrics.php` |
| Search constraint extraction | `web/app/Support/SearchConstraintExtractor.php`, `web/app/Support/SearchConstraintMatcher.php` |
| Listing and requirement images | `web/app/Support/MaterialImageStore.php` |
| Embeddings client | `web/app/Support/EmbeddingClient.php` |
| Listing embed observer | `web/app/Observers/MaterialListingObserver.php` |
| Requirement match observer | `web/app/Observers/MaterialRequirementObserver.php` |
| Matching config | `web/config/matching.php` |
| AI service | `ai-service/app.py` |
| Search/matching notes | `docs/matching.md` |
| Architecture diagrams | `docs/architecture.md` |
| This project path | `docs/project-path.md` |
