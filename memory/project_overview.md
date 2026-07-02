---
name: Institutional Repository System
description: AI-powered institutional thesis repository with Laravel 12 + Filament admin + Inertia/React frontend + Python AI microservice + GROBID
type: project
---

University Institutional Repository System — manages student thesis documents with AI-powered metadata extraction and semantic search.

**Why:** Universities need a production-grade system to store, index, and provide access to student theses. AI extracts metadata (abstract, keywords, references, chapters, TOC) from uploaded PDFs. Students search and download theses via a public portal.

**How to apply:**
- 3 user roles: Admin (full access), Faculty (upload/manage in their dept), Student (search/browse/download)
- Admin panel: Filament v5.4 at /admin
- Student frontend: Inertia.js + React + Tailwind at /
- AI extraction: GROBID (Docker, port 8070) + Python FastAPI microservice (port 8001) with KeyBERT, SPECTER2, PyMuPDF
- Database: switching from MySQL to PostgreSQL + pgvector for vector similarity search
- Search: Meilisearch (full-text) + pgvector (semantic) with hybrid ranking
- 5 phases: Database → AI Pipeline → Search → Frontend → Polish/SEO
- Full plan documented in IMPLEMENTATION_PLAN.md
- Key docs: README_SYSTEM.md, BACKEND_DOCUMENTATION.md, IMPLEMENTATION_PLAN.md
