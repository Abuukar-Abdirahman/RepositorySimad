# SIMAD Thesis Repository

## AI-Powered Thesis Book Repository & Topic Checker

---

## The Problem

At SIMAD University, when a final-year student picks a thesis topic, they email the faculty head. The faculty head opens a massive Excel spreadsheet, manually searches through hundreds of previous thesis titles, and replies days later. This process is slow, error-prone, and the faculty head becomes a bottleneck for every single student.

Worse — Excel can't detect that "AI-Powered Attendance System" and "Smart Student Tracking Using Face Recognition" are basically the same topic. Similar topics slip through.

Meanwhile, the actual thesis books (PDFs) are scattered on flash drives, personal laptops, and filing cabinets with no central access.

---

## The Solution

A web-based thesis repository where:

1. **Faculty/Admin upload** previous year thesis books (PDFs)
2. **AI automatically extracts** the title, author, abstract, and keywords from the PDF
3. **Students search** their proposed topic and instantly see similar past theses with similarity percentages
4. **No more Excel. No more emailing. No more waiting.**

---

## How It Works

### Faculty Uploads a Thesis Book

```
Faculty logs in → Clicks "Add Thesis" → Uploads PDF
                                            ↓
                              AI reads the PDF automatically
                                            ↓
                              Extracts: Title, Author, Abstract, Keywords, Page Count
                                            ↓
                              Faculty reviews extracted data (corrects if needed)
                                            ↓
                              Clicks "Save" → Thesis is stored permanently
                                            ↓
                              AI generates a vector embedding of the thesis
                              (for similarity search later)
```

### Student Searches a Topic

```
Student logs in → Types: "AI-powered attendance system"
                                    ↓
                  AI converts the query into a vector
                                    ↓
                  Compares against ALL stored thesis vectors
                                    ↓
                  Returns results ranked by similarity:

    ┌──────────────────────────────────────────────────────────┐
    │  📄 Smart Attendance Using Face Recognition              │
    │     Author: Ahmed Hassan  •  2024  •  Computer Science   │
    │     Similarity: 87% 🔴 HIGH                              │
    │     [View Details]  [Download PDF]                        │
    ├──────────────────────────────────────────────────────────┤
    │  📄 Automated Student Attendance with AI                  │
    │     Author: Fatima Omar  •  2023  •  Computer Science    │
    │     Similarity: 82% 🔴 HIGH                              │
    │     [View Details]  [Download PDF]                        │
    ├──────────────────────────────────────────────────────────┤
    │  📄 Biometric Attendance Management System                │
    │     Author: Mohamed Ali  •  2023  •  IT                  │
    │     Similarity: 65% 🟡 MODERATE                          │
    │     [View Details]  [Download PDF]                        │
    └──────────────────────────────────────────────────────────┘

    Similarity Guide:
    🔴 90-100%  →  This topic has been done. Pick something else.
    🔴 70-89%   →  Very similar. You need a unique angle.
    🟡 40-69%   →  Related work exists but yours could be unique.
    🟢 Below 40% →  Topic appears fresh. Go ahead!
```

---

## User Roles (3 Roles)

### Admin
- Full system control
- Manage users (create faculty accounts, manage students)
- Manage departments
- Upload thesis books (same as faculty)
- View analytics: total theses, popular searches, uploads by year
- System settings and configuration
- Export reports

### Faculty
- Upload previous year thesis books (PDFs) — primary job
- Review and correct AI-extracted metadata
- Browse and search all theses
- Download thesis PDFs
- View their upload history
- Cannot manage users or system settings

### Student
- Search topics to check availability — primary job
- Browse theses by department and year
- View thesis details (title, abstract, keywords, author)
- Download thesis PDFs
- Cannot upload, edit, or delete anything

---

## Database Schema (7 Tables, 63 Fields)

| # | Table | Fields | Purpose |
|---|-------|--------|---------|
| 1 | users | 13 | System users (admin, faculty, student) |
| 2 | departments | 6 | Academic departments of SIMAD |
| 3 | theses | 20 | Core table — every thesis book record (includes status field) |
| 4 | thesis_keywords | 4 | AI-extracted keywords for each thesis |
| 5 | thesis_vectors | 5 | AI-generated embeddings for similarity search |
| 6 | search_logs | 8 | Tracks every student search for analytics |
| 7 | activity_logs | 7 | Tracks downloads, views, uploads |
| | **TOTAL** | **63** | **7 tables** |

### Thesis Status Values
- **active** — visible and searchable (default)
- **archived** — old thesis, still searchable but marked as archived
- **hidden** — temporarily hidden by admin (e.g., copyright issue)

---

## Key Features

### 1. Smart PDF Upload with AI Extraction
Faculty uploads a PDF → AI automatically extracts title, author, abstract, keywords, page count. Faculty reviews and corrects if needed. No manual data entry.

### 2. AI-Powered Similarity Search (The Star Feature)
Student types a topic → AI finds all similar past theses with percentage scores. Catches paraphrasing and different wording for the same idea. The reason this system exists.

### 3. Reports & Export
Admin/Faculty can generate and download reports as **PDF or Excel**:
- Theses by Department (filtered by year)
- Theses by Academic Year (filtered by department)
- Upload Activity (who uploaded what, when)
- Download Statistics (most downloaded theses)
- Popular Search Queries (what students are looking for)
- Zero-Result Searches (topics students searched but found nothing — gaps in the repository)

### 4. Thesis Status Management
Every thesis has a status: **active** (default, visible to everyone), **archived** (old but still searchable), or **hidden** (temporarily removed, e.g., copyright issue). Admin/faculty can change status individually or in bulk.

### 5. Smart Search Warnings
When a student's search returns a 90%+ similarity match, the system shows a clear red warning: "This topic has been done. Pick something different." Helps students make better topic choices immediately.

---

## Technology Stack

### Backend
| Technology | Purpose |
|-----------|---------|
| Laravel 11 | PHP backend framework |
| Filament v3 | Admin/Faculty dashboard |
| MySQL 8 | Database |
| Laravel Sanctum | API auth for React frontend |
| Redis | Caching and job queues |
| maatwebsite/excel | Export reports to Excel |
| barryvdh/laravel-dompdf | Export reports to PDF |

### Frontend
| Technology | Purpose |
|-----------|---------|
| React.js 18 | Student-facing search interface |
| Tailwind CSS | Styling |

### AI Microservice
| Technology | Purpose |
|-----------|---------|
| Python + FastAPI | AI service framework |
| PyPDF2 | Extract text from PDFs |
| sentence-transformers (all-MiniLM-L6-v2) | Text to vectors for similarity |
| scikit-learn TF-IDF + RAKE | Keyword extraction |
| FAISS | Fast vector similarity search |

---

## Architecture

```
┌─────────────────────────────────────────────────────────────┐
│  Admin / Faculty                    Students                 │
│  (Filament Dashboard)               (React.js Frontend)     │
└──────────┬──────────────────────────────┬───────────────────┘
           │                              │
           └──────────┬───────────────────┘
                      │ REST API
                      ▼
┌─────────────────────────────────────────────────────────────┐
│                    LARAVEL 11 BACKEND                        │
│                                                             │
│  Controllers → Services → Models → MySQL (7 tables)        │
│                    │                                        │
│                    │ HTTP calls when PDF uploaded / search   │
│                    ▼                                        │
│        ┌────────────────────────────┐                       │
│        │   Python FastAPI Service    │                       │
│        │                            │                       │
│        │   /extract-metadata        │                       │
│        │   /extract-keywords        │                       │
│        │   /generate-vector         │                       │
│        │   /search-similar          │                       │
│        │                            │                       │
│        │   Model: all-MiniLM-L6-v2  │                       │
│        │   Index: FAISS             │                       │
│        └────────────────────────────┘                       │
└─────────────────────────────────────────────────────────────┘
```

---

## Development Timeline

| Phase | Duration | What Gets Built |
|-------|----------|----------------|
| Phase 1 | Week 1-2 | Database + Models + Filament Dashboard (upload form + status) |
| Phase 2 | Week 3 | AI Service (PDF extraction + keywords) |
| Phase 3 | Week 4 | Similarity search (vectors + FAISS) |
| Phase 4 | Week 5 | React Frontend (search + results + detail page + warnings) |
| Phase 5 | Week 6 | Reports & Export (PDF/Excel) + Analytics dashboard |
| Phase 6 | Week 7 | Testing + deployment + documentation |

---

SIMAD University — Faculty of Computing & ICT — 2025
