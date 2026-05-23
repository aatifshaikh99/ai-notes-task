# AI-Powered Notes Management System

Assignment implementation: **Laravel 11 REST API** + **React frontend** with keyword search, **semantic AI search** (embeddings), and **AI-generated note summaries** (Google Gemini).

## 🚀 Demo

[**🎥 Watch the Video Demo Here**](https://www.loom.com/share/b643f817cfce46cf951b1853a31ec420)

### Screenshots

![Dashboard](./screenshots/dashboard.png)

<details>
<summary><b>View more screenshots (Semantic Search, AI Summary)</b></summary>

![Semantic Search](./screenshots/semantic-search.png)
![Note AI Summary](./screenshots/note-view.png)
![Create Note](./screenshots/create-note.png)

</details>

## Assignment compliance

| Requirement | Status | Notes |
|-------------|--------|-------|
| Laravel backend | Done | Laravel 11, MySQL |
| Notes CRUD APIs | Done | Create, read, update, delete, list |
| Validation + HTTP codes + JSON | Done | Form Requests, 201/200/404/422/429/5xx |
| Pagination `?page=1&limit=10` | Done | `GET /api/notes` |
| Semantic search (AI) | Done | `POST /api/notes/search` — Gemini embeddings + cosine similarity |
| AI summary endpoint | Done | `POST /api/notes/{id}/summary` |
| AI-generated frontend | Done | React + Vite + Tailwind (built with Cursor) |
| SQL injection prevention | Done | Eloquent ORM |
| API validation | Done | Form Requests |
| Rate limiting | Done | `API_RATE_LIMIT`, `AI_RATE_LIMIT` |
| README (setup, API, schema, architecture) | Done | This file + `backend/README.md` |
| AI usage explanation | Done | [docs/AI_USAGE.md](docs/AI_USAGE.md) |
| AI tools & prompts documented | Done | [docs/AI_USAGE.md](docs/AI_USAGE.md) |

### Bonus points

| Bonus | Status | Recommendation |
|-------|--------|----------------|
| Unit / feature tests | **Done** | 20 tests passing — strong submission signal |
| Clean architecture | **Done** | Service layer, resources, thin controllers |
| Docker setup | **Done** | `docker-compose up --build` from repo root |
| Swagger / OpenAPI | **Done** | http://127.0.0.1:8000/api/documentation |
| Redis usage | Not implemented | Not required; Laravel default config only — low ROI for this scope |

## Project structure

```
ai-notes-task/
├── docker-compose.yml    # Full stack: app + mysql + frontend
├── backend/              # Laravel 11 API
├── frontend/             # React + Vite UI
├── docs/
│   └── AI_USAGE.md       # AI tools, prompts, validation (mandatory submission)
└── PHP_AI_Notes_App_Assignment.pdf
```

## Quick start (Docker — recommended)

**Prerequisites:** [Docker Desktop](https://www.docker.com/products/docker-desktop/), [Gemini API key](https://aistudio.google.com/apikey)

```bash
cp backend/.env.example backend/.env
# Edit backend/.env — set GEMINI_API_KEY

docker-compose up --build
```

| Service | URL |
|---------|-----|
| API | http://127.0.0.1:8000/api |
| Swagger UI | http://127.0.0.1:8000/api/documentation |
| React app | http://localhost:5173 |

```bash
docker-compose exec app php artisan migrate
docker-compose exec app php artisan notes:sync-embeddings
docker-compose down
```

Details: [backend/README.md](backend/README.md#docker).

## Quick start (local, without Docker)

### Prerequisites

- PHP 8.2+, Composer 2.x, MySQL 8+
- Node.js 18+, npm 9+
- [Google Gemini API key](https://aistudio.google.com/apikey)

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Configure MySQL in `.env` (`DB_HOST=127.0.0.1` for local) and Gemini (see [backend/README.md](backend/README.md)), then:

```bash
php artisan migrate
php artisan serve
```

API base: `http://127.0.0.1:8000/api`  
Health: `http://127.0.0.1:8000/up`

Backfill embeddings for existing notes:

```bash
php artisan config:clear
php artisan notes:sync-embeddings
```

### Frontend

```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```

App: `http://localhost:5173` — set `VITE_API_BASE_URL=http://127.0.0.1:8000/api` in `.env`.

### Run tests

```bash
cd backend
php artisan test
```

## API overview

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/notes?page=1&limit=10&search=` | Paginated list + optional keyword search |
| `GET` | `/api/notes/{id}` | Single note |
| `POST` | `/api/notes` | Create note (auto-embedding when Gemini available) |
| `PUT` | `/api/notes/{id}` | Update note |
| `DELETE` | `/api/notes/{id}` | Soft delete |
| `POST` | `/api/notes/{id}/summary` | AI summary (Gemini) |
| `POST` | `/api/notes/search` | Semantic search `{ "query": "..." }` |

Full request/response examples: [backend/README.md](backend/README.md).

Postman: [backend/postman/AI_Notes_API.postman_collection.json](backend/postman/AI_Notes_API.postman_collection.json).

**Swagger UI:** http://127.0.0.1:8000/api/documentation — regenerate with `php artisan l5-swagger:generate`.

## Database schema

### Table: `notes`

| Column | Type | Description |
|--------|------|-------------|
| `id` | BIGINT | Primary key |
| `title` | VARCHAR(255) | Required (indexed) |
| `content` | LONGTEXT | Required |
| `ai_summary` | LONGTEXT NULL | AI-generated summary |
| `embedding` | JSON NULL | Vector for semantic search |
| `created_at` / `updated_at` | TIMESTAMP | Indexed `created_at` |
| `deleted_at` | TIMESTAMP NULL | Soft delete |

Migration: `backend/database/migrations/2026_05_22_000000_create_notes_table.php`.

## Architecture

High-level flow:

```
Client → routes/api.php → Form Request → NoteController
      → NoteService / AiService → Eloquent Note → API Resource → JSON envelope
```

- **AI summaries**: Gemini `generateContent` → stored in `ai_summary`.
- **Embeddings**: Gemini `embedContent` on create/update → cosine similarity on `POST /api/notes/search`.

Detailed diagrams: [backend/docs/ARCHITECTURE.md](backend/docs/ARCHITECTURE.md).

## AI-assisted development

See **[docs/AI_USAGE.md](docs/AI_USAGE.md)** for:

- Tools used (Cursor, Gemini)
- Where AI generated code
- Example prompts
- How output was validated (tests, Postman, manual QA)

## Frontend features

- Notes dashboard with CRUD modals
- Pagination and debounced keyword search
- AI semantic search with similarity scores
- Per-note AI summary generation
- Dark mode, loading states, error toasts

Details: [frontend/README.md](frontend/README.md).

## Submission checklist

Before submitting to the employer:

- [ ] Push source to GitHub (public or shared link)
- [ ] Verify `php artisan test` passes
- [ ] Add `GEMINI_API_KEY` locally only — never commit `.env`
- [ ] Attach **screenshots or short demo video** (CRUD, semantic search, summary)
- [ ] Review [docs/AI_USAGE.md](docs/AI_USAGE.md) and adjust prompts if needed

## Documentation index

| Document | Purpose |
|----------|---------|
| [README.md](README.md) | This file — assignment overview & quick start |
| [backend/README.md](backend/README.md) | API reference, env vars, troubleshooting |
| [frontend/README.md](frontend/README.md) | UI setup and integration |
| [docs/AI_USAGE.md](docs/AI_USAGE.md) | AI usage & validation (mandatory) |
| [backend/docs/ARCHITECTURE.md](backend/docs/ARCHITECTURE.md) | Backend architecture deep dive |



## License

Assignment / educational use.
