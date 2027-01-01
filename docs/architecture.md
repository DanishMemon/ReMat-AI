# ReMat AI architecture

This document is the architecture view of ReMat AI. Feature flows and routes stay in [project-path.md](project-path.md). Search and matching behaviour stay in [matching.md](matching.md).

Laravel owns accounts, records, ranking, constraint checks, and matching. FastAPI only turns text into MiniLM embeddings. Gemini only extracts constraint JSON. PostgreSQL with pgvector stores the records and 384-d vectors and ranks them with cosine distance.

## System context

Businesses and admins use the Laravel app. Laravel stores marketplace data, asks FastAPI for embeddings, asks Gemini to extract constraints, writes images to the public disk, and sends match emails through SMTP.

```mermaid
flowchart LR
  Business["Business user"] --> Laravel["Laravel web app"]
  Admin["Admin user"] --> Laravel
  Laravel --> Postgres["PostgreSQL + pgvector"]
  Laravel --> FastAPI["FastAPI MiniLM"]
  Laravel --> Gemini["Gemini API"]
  Laravel --> Disk["Public disk"]
  Laravel --> Smtp["SMTP"]
```

## Containers

The browser talks only to Laravel. The queue worker runs matching and match-email jobs. FastAPI does not store listings, run matching, or talk to the database.

```mermaid
flowchart TB
  subgraph client [Client]
    Browser["Browser / Inertia + React"]
  end

  subgraph web [web]
    Laravel["Laravel 13"]
    Queue["Queue worker"]
  end

  subgraph data [Data]
    Postgres["PostgreSQL + pgvector"]
    Disk["Public disk"]
  end

  subgraph ai [AI]
    FastAPI["FastAPI MiniLM :8001"]
    Gemini["Gemini flash-lite"]
  end

  Smtp["SMTP"]

  Browser -->|"HTTPS"| Laravel
  Laravel -->|"SQL + cosine rank"| Postgres
  Laravel -->|"images"| Disk
  Laravel -->|"GET /health, POST /embed"| FastAPI
  Laravel -->|"constraint JSON"| Gemini
  Laravel -->|"dispatch jobs"| Queue
  Queue --> Laravel
  Queue --> Smtp
```

| Container | Responsibility |
|---|---|
| Browser / Inertia + React | Marketplace UI for listings, requirements, search, and matches |
| Laravel | Auth, authorization, CRUD, embedding persistence, search ranking, constraint checks, matching |
| Queue worker | Automatic matching and new-match emails |
| PostgreSQL + pgvector | Users, listings, requirements, matches, and `vector(384)` embeddings |
| FastAPI MiniLM | `all-MiniLM-L6-v2` embeddings, L2-normalized, 384 dimensions |
| Gemini | Extract material, quantity, city, and price constraints as JSON |
| Public disk | Featured and gallery images |
| SMTP | One new-match email to each business on a pair |

## Search flow

Search ranks active listings by MiniLM similarity, then Laravel applies hard checks from Gemini JSON. If extraction fails, the page keeps the semantic list.

```mermaid
flowchart TD
  Query["Search query"] --> Health["Laravel checks FastAPI health"]
  Health --> EmbedQuery["POST /embed query text"]
  EmbedQuery --> Rank["pgvector ranks active listings"]
  Rank --> Extract["Gemini extracts constraints"]
  Extract --> Validate["Laravel validates JSON"]
  Validate --> Checks["Hard checks: material, quantity, city, price"]
  Checks --> Meeting["Matches meeting requirements"]
  Checks --> Other["Other relevant materials"]
  Extract -->|"extraction fails"| Fallback["Semantic list only"]
```

Quantity, unit, price, availability, and location stay on the listing record. Similarity ranks written meaning only. Other relevant materials keep listings whose similarity is greater than `MATCHING_SEARCH_OTHER_MIN_SIMILARITY`.

## Matching flow

Matching starts when a listing or requirement is saved, or when a business clicks Generate matches. It reuses stored embeddings and saved Gemini extraction when the record text is unchanged.

```mermaid
flowchart TD
  Save["Listing or requirement saved"] --> Job["Queue MatchMaterialRecord"]
  Manual["Generate matches"] --> Lock["Per-business lock"]
  Job --> Lock
  Lock --> Embed["Embed missing or stale records"]
  Embed --> Extract["Reuse or refresh saved extraction"]
  Extract --> Retrieve["Retrieve similar pairs across businesses"]
  Retrieve --> Rules["Drop own listings and inactive records"]
  Rules --> Constraints["Apply saved requirement constraints when extraction succeeded"]
  Constraints --> Store["Save suggested matches"]
  Store --> Mail["Email both businesses once"]
```

If extraction is missing or failed, matching continues with semantic retrieval plus the active and cross-business rules. A match is a suggestion, not a completed trade.
