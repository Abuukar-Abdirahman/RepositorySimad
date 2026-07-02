---
name: local-dev-setup
description: How to run the SIMAD Thesis Laravel app locally on this Windows machine
metadata:
  type: project
---

SIMAD Thesis Repository = Laravel 12 + Filament 5 app. Project root is the nested `RepositorySystem-master\RepositorySystem-master`.

Local toolchain (not on PATH — use full paths):
- PHP: `C:\xampp\php\php.exe` (8.2.12). Enabled in php.ini: `pdo_pgsql`, `pgsql`, `intl`, `gd`, `zip` (Filament needs intl/gd; Composer needs openssl/zip). Commented duplicate `extension=odbc` to silence a startup warning.
- Composer: `composer.phar` in project root (run `php composer.phar ...`). No global composer installed.
- Node/npm: `C:\Program Files\nodejs\`.

Database: PostgreSQL 13 (service `postgresql-x64-13`), `psql` at `C:\Program Files\PostgreSQL\13\bin\`. Auth is scram-sha-256 (no trust). DB = `simad_thesis`, user `postgres`, password set to `1666` (also in `.env`). Cannot restart/reload PG from this shell (no admin; `pg_ctl reload` → "Operation not permitted") — password changes must go through pgAdmin (`ALTER USER postgres WITH PASSWORD '...'`).

Setup gotcha: `storage/framework/{cache,sessions,views,testing}`, `storage/app/{public,private}` are git-ignored and were missing — Laravel boot fails with an empty view-cache-path error until they're created.

Run: `php artisan migrate`, `php artisan db:seed --class=SimadSeeder` (seeds 9 faculties + departments + 1 admin, dean info is placeholders), then `npm install && npm run build && php artisan serve` (app on :8000, Filament admin at /admin). Admin login: admin@simad.edu.so / Admin@1234.

Python AI service (`python-service/`): Python 3.12 at `C:\Users\HP\AppData\Local\Programs\Python\Python312\python.exe` (installed via winget). Deps in a venv `python-service\.venv` (torch + sentence-transformers + keybert + PyMuPDF). Start: `.venv\Scripts\python.exe -m uvicorn main:app --host 127.0.0.1 --port 8001` (port 8001 must match `AI_SERVICE_URL`). First start downloads all-MiniLM-L6-v2 (~90MB). Endpoints: /health, /extract, /quick-check, /extract-header (added — title/authors/year/supervisor for form auto-fill), /keywords, /embed, /similarity, /toc.

GROBID: Docker image `grobid/grobid:0.9.0` on :8070. Container must publish the port (`docker run -d --name grobid -p 8070:8070 grobid/grobid:0.9.0`) — a container running WITHOUT `-p` is unreachable from host (this happened once). Takes ~60s to become alive (`/api/isalive`).

Filament thesis upload auto-fill: `ThesisResource` FileUpload is `->live()` with `afterStateUpdated` → `autofillFromPdf()` which calls AI `/extract-header` and `$set`s title/author_name(_2/_3)/supervisor_name/academic_year. Degrades to a warning notification if AI service is down. Thesis supports up to 3 authors (`author_name`, `author_name_2`, `author_name_3`). Separate `ThesisWithoutPdfResource` (slug `theses-no-pdf`) registers theses with no PDF (file_path/file_size are nullable).
