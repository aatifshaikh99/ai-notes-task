# AI Usage Explanation

This document satisfies the assignment requirement to explain **where AI was used** and **how generated code was validated**.

## AI tools used

| Tool | Purpose |
|------|---------|
| **Cursor** (primary) | Backend Laravel API, React frontend, tests, README, and refactoring |
| **Google Gemini API** | Runtime AI: note summaries and text embeddings for semantic search |

No other generative UI builders (v0, Bolt, etc.) were required once the React dashboard was scaffolded in Cursor.

## Where AI was used

### 1. Backend (Laravel 11)

- **Project structure** — Controllers, Form Requests, Services, API Resources, migrations, exception handling.
- **`AiService`** — HTTP client calls to Gemini (`generateContent`, `embedContent`), cosine similarity, model fallbacks.
- **`NoteService`** — CRUD, pagination, keyword search, embedding sync on create/update, summary and semantic search orchestration.
- **Security** — Rate limiters (`api`, `ai`), CORS, validation envelopes, sanitized responses (embeddings hidden).
- **Tests** — Feature tests (`NoteApiTest`, `NoteAiApiTest`) and unit tests (`AiServiceTest`) with HTTP fakes.

### 2. Frontend (React + Vite + Tailwind)

- **Dashboard UI** — Notes list, CRUD modals, pagination, keyword search, semantic search panel, AI summary actions.
- **API layer** — Axios instance, `noteService.js`, error toasts, debounced search.

### 3. Documentation

- Root `README.md`, `backend/README.md`, `frontend/README.md`, and `backend/docs/ARCHITECTURE.md`.

## Example prompts (Cursor)

Representative prompts used during development (paraphrased for brevity):

1. **Scaffold API**
   > Create a Laravel 11 REST API for notes CRUD with validation, pagination (`page`, `limit`), consistent JSON `{ success, message, data }`, and proper HTTP status codes.

2. **Service layer**
   > Add `NoteService` and thin `NoteController`. Use Form Requests and API Resources. Prevent mass assignment of `ai_summary` and `embedding`.

3. **Gemini integration**
   > Implement `AiService` for Gemini summaries and embeddings. Store embeddings as JSON on create/update. Add `POST /api/notes/search` with cosine similarity in PHP.

4. **Summary endpoint**
   > Add `POST /api/notes/{id}/summary`. Skip regeneration if `ai_summary` exists. Return 502/503/429 on AI failures.

5. **Security**
   > Add API rate limiting and stricter limits on AI routes. Global JSON exception handling for API routes.

6. **Frontend**
   > Build a React notes dashboard with Tailwind: list, create/edit/delete modals, pagination, keyword search, semantic search, and generate summary per note.

7. **Tests**
   > Write PHPUnit feature tests for CRUD, pagination, validation, AI summary, and semantic search with mocked Gemini HTTP.

Adjust this section if you used different exact wording in your session history.

## How generated code was validated

| Area | Validation approach |
|------|---------------------|
| **Automated tests** | `php artisan test` — 20 tests (CRUD, pagination, validation, AI endpoints, cosine similarity unit tests). |
| **Manual API testing** | Postman collection: `backend/postman/AI_Notes_API.postman_collection.json`. |
| **Frontend** | Local `npm run dev` against running Laravel API; CRUD, search, semantic search, and summary flows exercised in browser. |
| **AI behavior** | Real `GEMINI_API_KEY` for manual checks; tests use `Http::fake()` to avoid live API dependency. |
| **Security review** | Eloquent-only queries, Form Request validation, rate limits, no API key in responses, embeddings not exposed in JSON. |
| **Code review** | Layered architecture (controller → service → model), PSR-4 namespaces, Laravel 11 conventions. |

## Human decisions (not fully delegated to AI)

- Database schema: `embedding` as JSON, soft deletes, indexes on `title` and `created_at`.
- Semantic search in PHP (not a vector DB) — appropriate for assignment scale.
- Skip summary regeneration when `ai_summary` already exists (cost control).
- Embedding sync failures logged but do not block note save.
- No authentication in v1 (out of assignment core scope).

## Submission reminder

Include with your GitHub submission:

- Repository link
- This README + setup steps
- Screenshots or short screen recording of CRUD, semantic search, and AI summary
