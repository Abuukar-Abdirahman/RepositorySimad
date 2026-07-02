# Institutional Repository System — Implementation Plan

## System Overview

A production-grade Institutional Repository System for universities to manage, preserve, and provide access to student thesis documents. The system features AI-powered metadata extraction from thesis PDFs, intelligent semantic search, and a public portal for students to discover and download academic work.

---

## Architecture

```
┌─────────────────────────────────────────────────────────┐
│                      FRONTEND                            │
│  Public Portal:  Inertia.js + React + Tailwind  (/)     │
│  Admin Panel:    Filament PHP                   (/admin) │
└────────────────────────┬────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────┐
│                  LARAVEL BACKEND                         │
│  Controllers, Services, Jobs, Queue Workers              │
└───┬──────────┬────────────────┬─────────────────────────┘
    │          │                │
    ▼          ▼                ▼
┌────────┐ ┌───────────┐ ┌────────────────────────────────┐
│PostgreSQL│ │Meilisearch│ │  GROBID (Docker)               │
│+pgvector │ │(full-text) │ │  Python Microservice (FastAPI) │
│(database)│ │(search)    │ │  (KeyBERT, SPECTER2, PyMuPDF) │
└──────────┘ └───────────┘ └────────────────────────────────┘
```

---

## Tech Stack

| Layer               | Technology                          |
|---------------------|-------------------------------------|
| Backend Framework   | Laravel 12                          |
| Database            | PostgreSQL + pgvector extension     |
| Admin Panel         | Filament 5 (existing)               |
| Public Frontend     | Inertia.js + React + Tailwind CSS   |
| Full-Text Search    | Meilisearch (via Laravel Scout)     |
| Semantic Search     | pgvector + SPECTER2 embeddings      |
| PDF Extraction      | GROBID (Docker container)           |
| Keyword Extraction  | KeyBERT (Python microservice)       |
| Embedding Generation| SPECTER2 (Python microservice)      |
| OCR (scanned PDFs)  | Tesseract                           |
| Queue               | Laravel Queue (database or Redis)   |
| File Storage        | Local disk or S3 (no size limit)    |
| SEO                 | Google Scholar meta tags + OAI-PMH  |

---

## User Roles

| Role    | Access                                                        |
|---------|---------------------------------------------------------------|
| Admin   | Full access — upload theses, manage users/departments/faculties, view analytics, admin panel |
| Faculty | Upload and manage theses in their department, admin panel      |
| Student | Public portal — search, browse, view, bookmark, download PDFs (requires login) |

---

## Services Running in Development

| Service            | Port  | Command                                          |
|--------------------|-------|--------------------------------------------------|
| Laravel            | 8000  | `php artisan serve`                              |
| PostgreSQL         | 5432  | Runs as Windows service (auto-starts)            |
| GROBID             | 8070  | `docker run -p 8070:8070 lfoppiano/grobid:0.8.1` |
| Python Microservice| 8001  | `python main.py`                                 |
| Meilisearch        | 7700  | `./meilisearch --master-key=your-key`            |
| Vite (frontend)    | 5173  | `npm run dev`                                    |
| Queue Worker       | —     | `php artisan queue:work`                         |

---

## Database Tables

### Existing (to be updated)
- `users` — add fields for student profile
- `faculties` — no changes
- `departments` — no changes
- `theses` — remove file size limit, add new fields
- `thesis_keywords` — no changes
- `thesis_vectors` — change to pgvector column type
- `search_logs` — no changes
- `activity_logs` — no changes

### New Tables
- `thesis_references` — parsed citations (author, title, year, source, DOI, url)
- `thesis_chapters` — chapter number, title, page_start, page_end
- `thesis_table_of_contents` — nested headings with depth level
- `bookmarks` — user_id, thesis_id (student reading lists)
- `download_logs` — user_id, thesis_id, ip_address, downloaded_at

---

## Phases

---

### Phase 1 — Database Redesign & Foundation

**Goal:** Rebuild the database on PostgreSQL with all the tables the system needs.

**Tasks:**

1.1. Install PostgreSQL on the machine, create `repo` database
1.2. Install and enable pgvector extension
1.3. Update Laravel `.env` to use PostgreSQL (`DB_CONNECTION=pgsql`)
1.4. Create/update migrations:
  - Update `theses` table — remove file size validation, add fields for AI extraction status
  - Update `thesis_vectors` table — use pgvector `vector` column type instead of longText
  - Create `thesis_references` migration:
    - `id`, `thesis_id` (FK), `raw_text` (original citation string),
    - `authors` (text), `title` (string), `year` (string),
    - `source` (string — journal/conference), `volume` (string),
    - `pages` (string), `doi` (string, nullable), `url` (string, nullable),
    - `order` (integer — position in reference list)
  - Create `thesis_chapters` migration:
    - `id`, `thesis_id` (FK), `chapter_number` (integer),
    - `title` (string), `page_start` (integer), `page_end` (integer, nullable),
    - `order` (integer)
  - Create `thesis_table_of_contents` migration:
    - `id`, `thesis_id` (FK), `title` (string),
    - `depth` (integer — 0=chapter, 1=section, 2=subsection),
    - `page_number` (integer, nullable), `order` (integer)
  - Create `bookmarks` migration:
    - `id`, `user_id` (FK), `thesis_id` (FK), `created_at`
    - Unique constraint on [user_id, thesis_id]
  - Create `download_logs` migration:
    - `id`, `user_id` (FK), `thesis_id` (FK),
    - `ip_address` (string), `downloaded_at` (timestamp)
1.5. Create new Eloquent models: `ThesisReference`, `ThesisChapter`, `ThesisTableOfContent`, `Bookmark`, `DownloadLog`
1.6. Update existing models with new relationships:
  - `Thesis` → hasMany references, chapters, toc entries
  - `User` → hasMany bookmarks, download logs
1.7. Update Filament ThesisResource:
  - Enable chunked file upload (no size limit)
  - Show extraction status (pending/processing/completed)
1.8. Run all migrations, seed test data, verify everything works

**Deliverables:**
- PostgreSQL running with all tables
- All models and relationships working
- Filament admin panel functional with updated upload

---

### Phase 2 — AI Extraction Pipeline

**Goal:** When admin uploads a PDF, AI automatically extracts abstract, keywords, references, chapters, and table of contents in the background.

**Tasks:**

2.1. Set up Docker Desktop, pull and run GROBID container
2.2. Build Python microservice (FastAPI app inside `python-service/` directory):
  - `POST /extract` — receives PDF, calls GROBID, returns structured JSON:
    - abstract, references (parsed), sections/chapters, title, authors
  - `POST /keywords` — receives text, returns keywords with relevance scores (KeyBERT)
  - `POST /embed` — receives text, returns vector embedding (SPECTER2)
  - `POST /toc` — receives PDF, extracts table of contents (PyMuPDF)
  - `GET /health` — health check
2.3. Build Laravel Service classes:
  - `App\Services\GrobidService` — HTTP client to Python service `/extract`
  - `App\Services\KeywordService` — HTTP client to Python service `/keywords`
  - `App\Services\EmbeddingService` — HTTP client to Python service `/embed`
  - `App\Services\TocService` — HTTP client to Python service `/toc`
2.4. Build `App\Jobs\ProcessThesisJob`:
  - Step 1: Send PDF to `/extract` → get abstract, references, chapters
  - Step 2: Send abstract to `/keywords` → get keywords with scores
  - Step 3: Send abstract to `/embed` → get vector embedding
  - Step 4: Send PDF to `/toc` → get table of contents
  - Step 5: Store all extracted data in respective tables
  - Step 6: Update thesis: `metadata_extracted = true`, `ai_processed_at = now()`
  - Handle failures gracefully — mark thesis as `extraction_failed` with error message
2.5. Wire the job: dispatch `ProcessThesisJob` after thesis creation in Filament
2.6. Add extraction status to Filament admin:
  - Status column: Pending → Processing → Completed → Failed
  - Button to retry failed extractions
  - View extracted data (abstract, keywords, refs, chapters) in thesis detail
2.7. Configure Laravel queue worker
2.8. Test with real thesis PDFs (various formats, languages, scanned vs digital)

**Deliverables:**
- GROBID running in Docker
- Python microservice running with all endpoints
- Upload PDF → automatic extraction → data stored in database
- Admin can see extraction status and results

---

### Phase 3 — Search Engine

**Goal:** Students can search theses by meaning (semantic) and by text (full-text) with smart ranking.

**Tasks:**

3.1. Install Meilisearch, configure Laravel Scout
3.2. Create `App\Services\SearchService`:
  - Index theses in Meilisearch (title, author, abstract, keywords, department, year)
  - Configure searchable attributes, filterable attributes, sortable attributes
3.3. Build semantic search:
  - Receive search query
  - Send query to Python service `/embed` → get query embedding
  - Query pgvector for cosine similarity against all thesis embeddings
  - Return ranked results with similarity scores
3.4. Build hybrid search (combine both):
  - Get Meilisearch results (full-text matches)
  - Get pgvector results (semantic matches)
  - Merge using Reciprocal Rank Fusion (RRF) algorithm
  - Return unified ranked results
3.5. Build `App\Http\Controllers\Public\SearchController`:
  - `GET /search?q=...&department=...&year=...&language=...`
  - Accept filters: department, academic year, language, keyword
  - Accept sorting: relevance, date, downloads
  - Paginate results (20 per page)
  - Return results with similarity scores
3.6. Build search logging:
  - Log every search query to `search_logs` table
  - Track: query, user (if logged in), results count, top similarity score, filters used
3.7. Build search suggestions/autocomplete:
  - Suggest queries as user types
  - Based on thesis titles, keywords, and past searches
3.8. Test search quality with various queries

**Deliverables:**
- Meilisearch running and indexing theses
- Semantic + full-text hybrid search working
- Filters, sorting, pagination all functional
- Search logging active

---

### Phase 4 — Public Frontend (React + Inertia)

**Goal:** Build the complete public website students use to search, browse, and download theses.

**Tasks:**

#### 4.1. Setup
- Install Inertia.js, React adapter, Laravel Breeze (Inertia/React stack)
- Configure Vite for React + Tailwind
- Create base Blade template `app.blade.php` (loads React)
- Create `PublicLayout.jsx` (navbar, footer, university branding)

#### 4.2. Authentication Pages
- Register page (name, email, password, department — optional)
  - Creates user with `role = student`
- Login page
- Forgot password page
- Email verification page
- All styled to match the public portal design

#### 4.3. Home Page `/`
- University branding, logo, name
- Large centered search bar
- Quick stats banner: total theses, departments, faculties, downloads
- Recently added theses (cards)
- Most downloaded theses (cards)
- Browse by department (grid of cards with thesis counts)
- Popular keywords (tag cloud)

#### 4.4. Search Results Page `/search`
- Search bar at top (pre-filled with query)
- Results count and query summary
- **Filters sidebar:**
  - Department (checkbox list with counts)
  - Academic year (range selector)
  - Language (toggle)
  - Keywords (popular keyword tags)
- **Results list:**
  - Each result: title, author, department badge, year badge, abstract snippet (highlighted matches), keyword tags, similarity score (percentage badge with color)
- Sort dropdown: relevance, newest, oldest, most downloaded
- Pagination

#### 4.5. Thesis Detail Page `/thesis/{slug}`
- Breadcrumb: Home > Department > Thesis Title
- Title, author, supervisor
- Department and faculty
- Academic year, language
- View count, download count
- **Abstract section** (AI-extracted)
- **Keywords** (badges with relevance scores)
- **Table of Contents** (nested, clickable)
- **Chapters list** (chapter number, title, page range)
- **References/Citations** (structured list — author, title, year, source, DOI link)
- **In-browser PDF preview** (react-pdf, first 5 pages for guests, full for logged-in)
- **Download PDF button** (requires login — shows modal if not logged in)
- **Bookmark button** (requires login)
- **Export citation dropdown:** BibTeX, APA, MLA, Chicago
- **Related theses section** (5-10 most similar theses by vector similarity)
- **Citation graph** (visual showing which theses cite each other)
- Google Scholar meta tags in `<head>`
- Schema.org JSON-LD structured data

#### 4.6. Browse Pages
- `/browse/departments` — grid of all departments with thesis count, faculty name
- `/browse/departments/{slug}` — all theses in a department, with filters
- `/browse/years` — theses grouped by academic year
- `/browse/keywords` — keyword tag cloud, click to see all theses with that keyword
- `/browse/authors` — alphabetical author directory

#### 4.7. Student Dashboard `/dashboard`
- **My Downloads** — table of downloaded theses with dates
- **My Bookmarks / Reading List** — saved theses, remove button
- **Recommended for You** — theses similar to ones they downloaded/bookmarked
- **Edit Profile** — change name, email, password, department
- **Account settings**

#### 4.8. Static Pages
- `/about` — about the repository, university info
- `/contact` — contact form
- `/help` — FAQ, how to search, how to download

#### 4.9. Components Library
- `SearchBar.jsx` — reusable search input with autocomplete
- `ThesisCard.jsx` — thesis preview card (used in search results, browse, home)
- `PdfViewer.jsx` — in-browser PDF reader (react-pdf)
- `CitationExport.jsx` — citation format selector and generator
- `Filters.jsx` — sidebar filter panel
- `SimilarityBadge.jsx` — colored similarity score badge
- `Navbar.jsx` — top navigation with search, login/register, user dropdown
- `Footer.jsx` — site footer with links
- `Breadcrumb.jsx` — navigation breadcrumb
- `TagCloud.jsx` — keyword tag cloud
- `Pagination.jsx` — page navigation

#### 4.10. Responsive Design
- All pages mobile-friendly
- Collapsible filter sidebar on mobile
- Touch-friendly PDF viewer

**Deliverables:**
- Complete public website with all pages
- Authentication flow (register, login, password reset)
- Search with filters and similarity scores
- Thesis detail page with all extracted data
- PDF preview and download
- Student dashboard with bookmarks and download history

---

### Phase 5 — Polish, SEO & Advanced Features

**Goal:** Production-ready system with discoverability, analytics, and edge case handling.

**Tasks:**

#### 5.1. Google Scholar & Academic Discoverability
- Add `<meta name="citation_*">` tags to every thesis page
- Build OAI-PMH 2.0 endpoint (Dublin Core metadata)
- Add Schema.org JSON-LD (`@type: Thesis`) structured data
- Generate `sitemap.xml` with all thesis URLs
- Register with OpenDOAR (Directory of Open Access Repositories)

#### 5.2. Email Notifications
- Welcome email on student registration
- Notify students when new thesis added to their department
- Password reset emails
- Configurable notification preferences

#### 5.3. Admin Analytics Dashboard (Filament)
- Theses per department per year (bar chart)
- Upload trends over time (line chart)
- Most popular keywords (word cloud)
- Top downloaded theses
- Search query analytics (most searched terms, zero-result queries)
- Active users count
- Download trends

#### 5.4. OCR Support for Scanned PDFs
- Detect if PDF has extractable text or is scanned
- If scanned → run Tesseract OCR to extract text
- Then proceed with normal GROBID extraction
- Flag OCR-processed theses in admin

#### 5.5. Embargo Support
- Admin can set embargo date on a thesis
- During embargo: metadata visible, PDF download blocked
- After embargo expires: PDF becomes downloadable
- Show embargo notice on thesis page

#### 5.6. Thesis Versioning
- Admin can upload a corrected/updated version
- Previous versions kept and accessible
- Version history shown on thesis page
- Latest version is default

#### 5.7. REST API
- Public API endpoints for external systems
- `GET /api/theses` — list/search theses
- `GET /api/theses/{id}` — thesis detail with metadata
- `GET /api/departments` — list departments
- API key authentication for institutional consumers
- Rate limiting
- API documentation page

#### 5.8. Performance & Security
- Redis caching for frequent queries
- Database query optimization and indexing
- Rate limiting on search and download endpoints
- CSRF protection on all forms
- Input sanitization
- File upload validation (ensure real PDFs, not renamed files)
- Secure download URLs (signed URLs with expiry)

#### 5.9. Deployment Preparation
- Docker Compose file for all services (Laravel, PostgreSQL, GROBID, Python, Meilisearch)
- Environment configuration documentation
- Database backup strategy
- Queue monitoring (Laravel Horizon or similar)

**Deliverables:**
- Google Scholar indexed
- Email notifications working
- Admin analytics with charts
- OCR, embargo, versioning all functional
- REST API documented and working
- System ready for production deployment

---

## Phase Dependencies

```
Phase 1 (Database)
    └──→ Phase 2 (AI Extraction)
              └──→ Phase 3 (Search Engine)
                        └──→ Phase 4 (Public Frontend)
                                  └──→ Phase 5 (Polish & Advanced)
```

Each phase depends on the previous one. We complete and test each phase before moving to the next.

---

## External Tools Setup (Windows 11)

### PostgreSQL
- Download: https://www.postgresql.org/downloads/ (Windows installer)
- Install, set password for `postgres` user, keep port 5432
- Open pgAdmin, create database `repo`
- Enable pgvector: `CREATE EXTENSION vector;`

### Docker Desktop
- Download: https://www.docker.com/products/docker-desktop/
- Enable WSL 2 during install, restart PC
- Run GROBID: `docker run --rm -p 8070:8070 lfoppiano/grobid:0.8.1`

### Python 3.11+
- Download: https://www.python.org/downloads/
- Check "Add Python to PATH" during install
- Verify: `python --version`
- Microservice location: `python-service/` directory inside the Laravel project

### Meilisearch
- Download: https://github.com/meilisearch/meilisearch/releases (Windows .exe)
- Place in `C:\meilisearch\`
- Run: `./meilisearch --master-key="your-secret-key"`
- Runs at http://localhost:7700
