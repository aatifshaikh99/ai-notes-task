# AI Notes Management — Laravel 11 REST API

Production-style Laravel 11 API backend for an AI-powered notes system. Focus: API design, database design, security, clean architecture, and AI integration readiness.

**Authentication is intentionally not implemented** in this phase.

---

## Requirements

| Tool | Version |
|------|---------|
| PHP | 8.2+ |
| Composer | 2.x |
| MySQL | 8.0+ (recommended) |
| Laravel | 11.x |

---

## Installation

### 1. Install dependencies

```bash
cd backend
composer install
```

### 2. Environment setup

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` for MySQL:

```env
APP_NAME="AI Notes API"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ai_notes
DB_USERNAME=root
DB_PASSWORD=

API_RATE_LIMIT=60
AI_RATE_LIMIT=20

GEMINI_API_KEY=your_gemini_api_key_here
GEMINI_SUMMARY_MODEL=gemini-2.0-flash
GEMINI_EMBEDDING_MODEL=text-embedding-004
GEMINI_TIMEOUT=30
GEMINI_SUMMARY_MAX_LENGTH=500
GEMINI_MIN_SIMILARITY=0.3
GEMINI_SEARCH_MAX_RESULTS=10
```

Get a Gemini API key from [Google AI Studio](https://aistudio.google.com/apikey).

Create the database:

```sql
CREATE DATABASE ai_notes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Run migrations

```bash
php artisan migrate
```

### 4. Start the server

```bash
php artisan serve
```

Health check: `GET http://127.0.0.1:8000/up`

---

## Database schema

### Table: `notes`

| Column | Type | Description |
|--------|------|-------------|
| `id` | BIGINT UNSIGNED | Primary key |
| `title` | VARCHAR(255) | Required note title (indexed) |
| `content` | LONGTEXT | Required note body |
| `ai_summary` | LONGTEXT NULL | Reserved for AI-generated summary |
| `embedding` | JSON NULL | Reserved for vector embeddings (semantic search) |
| `created_at` | TIMESTAMP | Created timestamp (indexed) |
| `updated_at` | TIMESTAMP | Updated timestamp |
| `deleted_at` | TIMESTAMP NULL | Soft delete |

**Design notes**

- `title` and `created_at` indexes support listing and keyword search performance.
- `embedding` as JSON keeps the schema flexible for future AI providers.
- `ai_summary` and `embedding` are **not** mass-assignable; only the service/AI layer should set them later.
- Soft deletes preserve data for recovery and audit trails.

---

## API routes

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/notes` | Paginated list + search |
| `GET` | `/api/notes/{id}` | Single note |
| `POST` | `/api/notes` | Create note |
| `PUT` | `/api/notes/{id}` | Update note |
| `DELETE` | `/api/notes/{id}` | Soft delete note |
| `POST` | `/api/notes/{id}/summary` | Generate AI summary (Gemini) |
| `POST` | `/api/notes/search` | Semantic search by meaning |

AI endpoints use stricter rate limiting (`AI_RATE_LIMIT`, default 20/min).

---

## Google Gemini setup

| Setting | Model | Purpose |
|---------|-------|---------|
| `GEMINI_SUMMARY_MODEL` | `gemini-flash-latest` | Concise note summaries (primary) |
| `GEMINI_SUMMARY_MODEL_FALLBACKS` | `gemini-2.5-flash-lite,gemini-2.0-flash` | Used if primary hits quota/404 |
| `GEMINI_EMBEDDING_MODEL` | `gemini-embedding-001` | Vector embeddings (`text-embedding-004` is deprecated on v1beta) |

The `AiService` uses Laravel HTTP Client with timeout, structured logging on failures, and never exposes the API key in responses.

### Embedding workflow (automatic)

When a note is **created** or **updated**:

1. `NoteService` sends `title + content` to Gemini `embedContent`.
2. The returned vector is stored in the `embedding` JSON column.
3. If Gemini fails, the note is still saved and the error is logged.

**Backfill embeddings** for notes created before a model fix:

```bash
php artisan config:clear
php artisan notes:sync-embeddings
```

### Troubleshooting AI errors

| Symptom | Cause | Fix |
|---------|-------|-----|
| `No notes have embeddings` | Old notes or wrong embedding model | Set `GEMINI_EMBEDDING_MODEL=gemini-embedding-001`, run `notes:sync-embeddings` |
| `rate limit` / `quota exceeded` on summary | `gemini-2.0-flash` free tier quota exhausted | Use `GEMINI_SUMMARY_MODEL=gemini-flash-latest` (fallbacks are automatic) |
| `model not found` for embedding | `text-embedding-004` removed from API | Use `gemini-embedding-001` |

After changing `.env`, always run `php artisan config:clear`.

### Semantic search

`POST /api/notes/search` compares the query embedding against stored note embeddings using **cosine similarity** in PHP. Notes without embeddings are excluded. Results include `similarity_score` (raw vectors are never returned).

Configurable via `.env`:

- `GEMINI_MIN_SIMILARITY` — minimum score (default `0.3`)
- `GEMINI_SEARCH_MAX_RESULTS` — max results (default `10`)

---

## Response format

### Success

```json
{
  "success": true,
  "message": "Note created successfully",
  "data": {}
}
```

### Error

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {}
}
```

---

## API examples

### List notes (pagination + search)

```http
GET /api/notes?page=1&limit=10&search=laravel
```

**Response (200)**

```json
{
  "success": true,
  "message": "Notes retrieved successfully",
  "data": {
    "notes": [
      {
        "id": 1,
        "title": "Laravel API Design",
        "content": "Full content here...",
        "ai_summary": null,
        "has_embedding": false,
        "created_at": "2026-05-22T12:00:00.000000Z",
        "updated_at": "2026-05-22T12:00:00.000000Z"
      }
    ],
    "pagination": {
      "current_page": 1,
      "per_page": 10,
      "total": 1,
      "last_page": 1
    }
  }
}
```

### Create note

```http
POST /api/notes
Content-Type: application/json

{
  "title": "My First Note",
  "content": "This is the note body."
}
```

**Response (201)**

```json
{
  "success": true,
  "message": "Note created successfully",
  "data": {
    "id": 1,
    "title": "My First Note",
    "content": "This is the note body.",
    "ai_summary": null,
    "has_embedding": false,
    "created_at": "2026-05-22T12:00:00.000000Z",
    "updated_at": "2026-05-22T12:00:00.000000Z"
  }
}
```

### Validation error

```http
POST /api/notes
Content-Type: application/json

{ "content": "Missing title" }
```

**Response (422)**

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "title": ["The note title is required."]
  }
}
```

### Update note

```http
PUT /api/notes/1
Content-Type: application/json

{
  "title": "Updated Title",
  "content": "Updated content."
}
```

### Delete note

```http
DELETE /api/notes/1
```

**Response (200)**

```json
{
  "success": true,
  "message": "Note deleted successfully"
}
```

### Generate AI summary

```http
POST /api/notes/1/summary
```

**Response (200)**

```json
{
  "success": true,
  "message": "AI summary generated successfully",
  "data": {
    "id": 1,
    "title": "Laravel Notes",
    "content": "Full note content...",
    "ai_summary": "Short AI generated summary...",
    "has_embedding": true,
    "created_at": "2026-05-22T12:00:00.000000Z",
    "updated_at": "2026-05-22T12:00:00.000000Z"
  }
}
```

If a summary already exists, the API returns `"message": "AI summary already exists"` without calling Gemini again.

### Semantic search

```http
POST /api/notes/search
Content-Type: application/json

{
  "query": "laravel pagination"
}
```

**Response (200)**

```json
{
  "success": true,
  "message": "Semantic search completed successfully",
  "data": {
    "query": "laravel pagination",
    "results": [
      {
        "id": 1,
        "title": "Laravel Pagination Guide",
        "content": "...",
        "ai_summary": null,
        "has_embedding": true,
        "similarity_score": 0.8724,
        "created_at": "2026-05-22T12:00:00.000000Z",
        "updated_at": "2026-05-22T12:00:00.000000Z"
      }
    ]
  }
}
```

---

## Architecture

```
Request → Routes (api.php)
       → Form Request (validation)
       → Controller (thin)
       → NoteService (business logic)
       → Eloquent Note Model
       → API Resource (response shaping)
       → ApiResponse trait (consistent JSON)
```

### Folder structure

```
app/
├── Http/
│   ├── Controllers/Api/NoteController.php
│   ├── Requests/StoreNoteRequest.php
│   ├── Requests/UpdateNoteRequest.php
│   ├── Requests/ListNotesRequest.php
│   └── Resources/NoteResource.php
│   └── Resources/NoteCollection.php
├── Models/Note.php
├── Services/NoteService.php
├── Services/AiService.php
├── Traits/ApiResponse.php
└── Helpers/ApiHelper.php
```

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for more detail.

For assignment submission (AI tools, prompts, validation), see the repo root [docs/AI_USAGE.md](../docs/AI_USAGE.md) and [README.md](../README.md).

---

## Docker

Run the full stack (Laravel + MySQL + React) from the **repository root**:

```bash
docker-compose up --build
```

| Service | Container | URL |
|---------|-----------|-----|
| `app` | Laravel API (PHP 8.2) | http://127.0.0.1:8000 |
| `mysql` | MySQL 8 | `localhost:3306` |
| `frontend` | React Vite dev server | http://localhost:5173 |

### What each container does

- **app** — Installs Composer deps, runs migrations, generates Swagger docs, starts `php artisan serve`.
- **mysql** — Database `ai_notes` with persistent volume `mysql_data`.
- **frontend** — Runs `npm run dev` with hot reload; `VITE_API_BASE_URL` points to the host-mapped API.

### Common Docker commands

```bash
# Start (build images if needed)
docker-compose up --build

# Run migrations manually
docker-compose exec app php artisan migrate

# Regenerate Swagger docs
docker-compose exec app php artisan l5-swagger:generate

# Sync embeddings
docker-compose exec app php artisan notes:sync-embeddings

# Run tests inside the app container
docker-compose exec app php artisan test

# Stop and remove containers
docker-compose down
```

### Environment

`docker-compose.yml` sets `DB_HOST=mysql` and MySQL credentials for the `app` service. Copy `backend/.env.example` to `backend/.env` and set `GEMINI_API_KEY` before starting.

For **local (non-Docker)** development, use `DB_HOST=127.0.0.1` and your local MySQL user/password in `.env`.

### Troubleshooting Docker

| Issue | Fix |
|-------|-----|
| Database connection refused on first start | Wait for MySQL healthcheck; entrypoint retries migrations automatically |
| Frontend cannot reach API | Ensure `VITE_API_BASE_URL=http://127.0.0.1:8000/api` (browser uses host port, not Docker service name) |
| CORS errors | Set `CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173` in `backend/.env` (default in `.env.example`) |
| Vendor folder issues on Windows | Named volume `vendor_data` isolates container `vendor` from the host |

---

## Swagger / OpenAPI

Interactive API documentation powered by [darkaonline/l5-swagger](https://github.com/DarkaOnLine/L5-Swagger) and OpenAPI 3 annotations.

**URL:** http://127.0.0.1:8000/api/documentation

### Generate documentation

After changing annotations in `app/Http/Controllers/Api/NoteController.php`, `app/OpenApi/`, or Form Requests:

```bash
php artisan l5-swagger:generate
```

Docker:

```bash
docker-compose exec app php artisan l5-swagger:generate
```

### Documented endpoints

All seven API routes are documented with request/response schemas, validation examples, pagination parameters, and error responses. No authentication schemes (auth not implemented).

| Annotation location | Purpose |
|---------------------|---------|
| `app/OpenApi/OpenApiSpec.php` | API info, server, tags |
| `app/OpenApi/Schemas.php` | Reusable JSON schemas |
| `app/Http/Controllers/Api/NoteController.php` | Path operations |
| `app/Http/Requests/*` | Request body / query validation docs |

Generated spec: `storage/api-docs/api-docs.json`.

---

## Security

| Measure | Implementation |
|---------|----------------|
| SQL injection | Eloquent ORM + parameterized queries |
| Mass assignment | `$fillable` limited to `title`, `content` |
| Input validation | Form Requests with custom messages |
| Rate limiting | `API_RATE_LIMIT` + `AI_RATE_LIMIT` per IP |
| AI API key | Stored in `GEMINI_API_KEY` only |
| Soft deletes | Prevents accidental hard data loss |
| Sanitized API output | Raw `embedding` vectors not exposed (`has_embedding` flag) |
| Error handling | JSON errors without leaking internals (when `APP_DEBUG=false`) |

---

## Error handling

| Scenario | HTTP | Message |
|----------|------|---------|
| Validation failed | 422 | Validation failed + `errors` |
| Note not found | 404 | Note not found |
| Rate limit exceeded | 429 | Too many requests... |
| Database error | 500 | A database error occurred... |
| Server error | 500 | An unexpected server error occurred. |
| AI service error | 502/503/504 | AI-specific message from `AiServiceException` |
| AI rate limit | 429 | AI service rate limit exceeded |

---

## Testing

```bash
php artisan test
```

Or run groups separately:

```bash
php artisan test --filter=NoteApiTest
php artisan test --filter=NoteAiApiTest
php artisan test --filter=AiServiceTest
```

Tests use SQLite in-memory (see `phpunit.xml`). For manual testing with curl:

```bash
curl -X POST http://127.0.0.1:8000/api/notes \
  -H "Content-Type: application/json" \
  -d "{\"title\":\"Test\",\"content\":\"Body\"}"

curl http://127.0.0.1:8000/api/notes?page=1&limit=10
```

---

## Postman

Import: [postman/AI_Notes_API.postman_collection.json](postman/AI_Notes_API.postman_collection.json)

Set collection variable `base_url` to `http://127.0.0.1:8000`.

---

## Environment variables

| Variable | Default | Description |
|----------|---------|-------------|
| `DB_*` | — | MySQL connection |
| `API_RATE_LIMIT` | `60` | Max API requests per minute per IP |
| `AI_RATE_LIMIT` | `20` | Max AI endpoint requests per minute per IP |
| `GEMINI_API_KEY` | — | Google Gemini API key |
| `GEMINI_MIN_SIMILARITY` | `0.3` | Semantic search threshold |
| `GEMINI_SEARCH_MAX_RESULTS` | `10` | Max semantic search results |
| `CORS_ALLOWED_ORIGINS` | `*` | Comma-separated allowed origins |
| `L5_SWAGGER_GENERATE_ALWAYS` | `false` | Regenerate OpenAPI on every request (dev only) |
| `L5_SWAGGER_CONST_HOST` | `http://127.0.0.1:8000` | Server URL in generated docs |

---

## License

Assignment / educational use.
