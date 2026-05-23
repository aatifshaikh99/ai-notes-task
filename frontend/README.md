# AI Notes — React Frontend

Modern React frontend for the AI Notes Management System (Laravel 11 API). Built with **Cursor** (AI-assisted) per the assignment requirement for an AI-generated UI. Single-page dashboard with keyword search, semantic AI search, CRUD modals, and AI summary generation.

Assignment overview and submission checklist: [../README.md](../README.md). AI usage details: [../docs/AI_USAGE.md](../docs/AI_USAGE.md).

## Requirements

| Tool | Version |
|------|---------|
| Node.js | 18+ |
| npm | 9+ |

Backend API must be running (see `../backend/README.md`).

## Quick start

### With Docker (from repo root)

```bash
docker-compose up --build
```

Open [http://localhost:5173](http://localhost:5173). The API runs at http://127.0.0.1:8000/api (configured via `VITE_API_BASE_URL` in `docker-compose.yml`).

### Without Docker

```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```

Open [http://localhost:5173](http://localhost:5173).

Ensure the Laravel API is available at the URL in `.env` (default `http://127.0.0.1:8000/api`).

## Environment variables

| Variable | Description | Default |
|----------|-------------|---------|
| `VITE_API_BASE_URL` | Laravel API base URL (includes `/api`) | `http://127.0.0.1:8000/api` |

Example `.env`:

```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

Vite only exposes variables prefixed with `VITE_`.

## Scripts

| Command | Description |
|---------|-------------|
| `npm run dev` | Start dev server |
| `npm run build` | Production build |
| `npm run preview` | Preview production build |

## Tech stack

- React 18+
- Vite
- Tailwind CSS v4
- Axios
- React Router DOM
- Sonner (toast notifications)

## Folder structure

```
src/
├── api/
│   └── axios.js          # Axios instance (baseURL, timeout, headers)
├── components/
│   ├── layout/           # App shell, header
│   ├── notes/            # Notes UI, modals, search, pagination
│   └── ui/               # Reusable Button, Input, Modal, etc.
├── pages/
│   └── NotesDashboard.jsx
├── services/
│   └── noteService.js    # API methods
├── hooks/
│   └── useDebounce.js
├── routes/
│   └── AppRoutes.jsx
├── utils/
│   ├── errorHandler.js
│   ├── formatDate.js
│   └── validation.js
├── App.jsx
└── main.jsx
```

## API integration

All HTTP calls go through `src/api/axios.js` and `src/services/noteService.js`.

| Method | Service function | Endpoint |
|--------|------------------|----------|
| GET | `getNotes(params)` | `/notes?page&limit&search` |
| GET | `getNote(id)` | `/notes/{id}` |
| POST | `createNote(payload)` | `/notes` |
| PUT | `updateNote(id, payload)` | `/notes/{id}` |
| DELETE | `deleteNote(id)` | `/notes/{id}` |
| POST | `generateSummary(id)` | `/notes/{id}/summary` |
| POST | `semanticSearch(query)` | `/notes/search` |

### Response handling

The backend returns:

```json
{ "success": true, "message": "...", "data": {} }
```

Errors use `success: false`, `message`, and optional `errors` (422 validation). The frontend maps these in `utils/errorHandler.js` and shows Sonner toasts.

### Features

- **Keyword search** — debounced `GET /api/notes?search=...`
- **Semantic search** — `POST /api/notes/search` with `{ "query": "..." }`; results show `similarity_score`
- **AI summary** — `POST /api/notes/{id}/summary`; updates the note card on success
- **Pagination** — `page` and `limit` query params
- **CRUD** — create/edit/delete via modals on the dashboard (`/`)

## Routing

| Path | Page |
|------|------|
| `/` | Notes dashboard |

No auth routes (by design).

## CORS

If the dev server origin is blocked, set in backend `.env`:

```env
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173
```

## UI notes

- Dark mode toggle (persisted in `localStorage`)
- Sticky search bar
- Skeleton loaders, empty states, error retry
- Modals for create, edit, and delete

## Production build

```bash
npm run build
```

Output in `dist/`. Serve with any static host; set `VITE_API_BASE_URL` to your deployed API before building.
