# Architecture — AI Notes API

## Overview

This backend follows a **thin controller + service layer** pattern suitable for assignment and production prototypes. It avoids over-engineering while keeping clear boundaries for future AI features.

## Request lifecycle

```mermaid
sequenceDiagram
    participant Client
    participant Routes
    participant Request as Form Request
    participant Controller
    participant Service as NoteService
    participant Model as Note (Eloquent)
    participant Resource as API Resource

    Client->>Routes: HTTP /api/notes
    Routes->>Request: Validate query/body
    Request->>Controller: Authorized + validated input
    Controller->>Service: Business operation
    Service->>Model: Query / persist
    Model-->>Service: Note(s)
    Service-->>Controller: Result
    Controller->>Resource: Transform output
    Resource-->>Client: JSON success envelope
```

## Layers

### 1. Routes (`routes/api.php`)

- API-only entry under `/api` prefix (configured in `bootstrap/app.php`).
- Explicit `{id}` routes avoid implicit model binding side effects.
- Global API rate limiting via `throttleApi()` middleware.

### 2. Form requests

| Class | Role |
|-------|------|
| `ListNotesRequest` | Validates `page`, `limit`, `search` |
| `StoreNoteRequest` | Validates create payload |
| `UpdateNoteRequest` | Validates update payload |
| `SemanticSearchRequest` | Validates semantic search `query` |

Failed validation returns the standard error envelope at **422**.

### 3. Controllers (`Http/Controllers/Api`)

- Inject `NoteService` via constructor.
- Use `ApiResponse` trait for consistent JSON.
- No direct database queries in controllers.

### 4. Services

**`NoteService`** — note CRUD, pagination, keyword search, AI orchestration:

- Calls `AiService` to sync embeddings on create/update (failures are logged; CRUD still succeeds).
- `generateAiSummary()` stores summary in `ai_summary` (skips if already set).
- `semanticSearch()` loads notes with embeddings and delegates ranking to `AiService`.

**`AiService`** — Google Gemini HTTP integration:

- `generateSummary()` via `GEMINI_SUMMARY_MODEL` (default `gemini-flash-latest`, with fallbacks)
- `generateEmbedding()` via `GEMINI_EMBEDDING_MODEL` (default `gemini-embedding-001`)
- `cosineSimilarity()` for vector comparison in PHP
- `semanticSearch()` ranks notes by similarity score

### 5. Models (`Models/Note`)

- `SoftDeletes` for safe deletion.
- Restricted `$fillable` for mass-assignment protection.
- `embedding` cast to `array` for JSON storage.

### 6. API resources

| Class | Purpose |
|-------|---------|
| `NoteResource` | Single note shape; hides raw embedding |
| `NoteCollection` | List + pagination meta |
| `SemanticSearchResource` | Note fields + `similarity_score` |

`JsonResource::withoutWrapping()` prevents Laravel's default `data` wrapper from conflicting with the custom envelope.

### 7. Cross-cutting concerns

| Concern | Location |
|---------|----------|
| JSON responses | `Traits/ApiResponse` |
| Pagination limits | `Helpers/ApiHelper` |
| Exceptions | `bootstrap/app.php` |
| Rate limiting | `AppServiceProvider` — `api` + `ai` limiters |
| Gemini config | `config/gemini.php` |
| AI errors | `AiServiceException` + `bootstrap/app.php` |

## Why no authentication yet?

The assignment scope focuses on API/database design and AI readiness. Auth can be added later via Laravel Sanctum without changing the service layer contract.

## AI architecture

```mermaid
sequenceDiagram
    participant Client
    participant NoteService
    participant AiService
    participant Gemini as Google Gemini API
    participant DB as MySQL

    NoteService->>AiService: generateEmbedding(title + content)
    AiService->>Gemini: embedContent (gemini-embedding-001)
    Gemini-->>AiService: vector
    AiService-->>NoteService: embedding array
    NoteService->>DB: save embedding JSON

    Client->>NoteService: POST /notes/search
    NoteService->>AiService: generateEmbedding(query)
    NoteService->>DB: fetch notes with embeddings
    NoteService->>AiService: cosineSimilarity per note
    AiService-->>Client: top ranked results
```

### Embedding workflow

1. On **create** or **update**, `NoteService` builds text from `title` + `content`.
2. `AiService` calls Gemini `embedContent` and returns a float vector.
3. Vector is stored in `embedding` via `forceFill()` (not mass-assignable from API).
4. If Gemini fails, the note is still saved; error is logged.

### Semantic search workflow

1. Client sends `POST /api/notes/search` with `{ "query": "..." }`.
2. Query embedding is generated via Gemini.
3. Notes with non-null `embedding` are loaded.
4. Cosine similarity is computed in PHP for each note.
5. Results below `GEMINI_MIN_SIMILARITY` are excluded.
6. Top `GEMINI_SEARCH_MAX_RESULTS` (default 10) are returned with `similarity_score`.

### Summary workflow

1. Client sends `POST /api/notes/{id}/summary`.
2. If `ai_summary` already exists, existing note is returned (no API call).
3. Otherwise Gemini `generateContent` produces a concise summary (max `GEMINI_SUMMARY_MAX_LENGTH`).
4. Summary is saved to `ai_summary` and returned via `NoteResource`.

## Future improvements

1. Queue jobs for async embedding/summary generation.
2. Vector database for large-scale semantic search.
3. Regenerate summary on content change (content hash tracking).
