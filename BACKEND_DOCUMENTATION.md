# Backend Documentation — Complete Resource Reference

## SIMAD Thesis Repository — Every File You Need to Build

---

## 1. Database Migrations (7 files)

Location: `database/migrations/`

**Run order matters — numbered so dependencies are created first.**

---

### Migration 1: departments
```
File: 2025_01_01_000001_create_departments_table.php
```

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | bigint (PK) | No | Unique department ID |
| name | string(255) | No | e.g., "Computer Science", "Business Administration" |
| code | string(20) | No | Short code: "CS", "BA", "ENG". Used in thesis numbering |
| description | text | Yes | What this department focuses on |
| head_name | string(255) | Yes | Name of the department/faculty head |
| timestamps | created/updated | No | Auto-managed by Laravel |

**Why this table exists:** Theses belong to departments. Students browse by department. Analytics show "theses per department."

---

### Migration 2: users
```
File: 2025_01_01_000002_create_users_table.php
```

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | bigint (PK) | No | Unique user ID |
| name | string(255) | No | Full name |
| email | string(255) | No | Unique login email |
| email_verified_at | timestamp | Yes | When email was verified |
| password | string(255) | No | Bcrypt hashed password |
| role | enum(admin, faculty, student) | No | What this user can do. Defaults to "student" |
| department_id | foreignId | Yes | Which department. NULL for admin |
| student_id | string(50) | Yes | University ID e.g., "CS-2021-0045". Only for students |
| phone | string(20) | Yes | Contact number |
| avatar | string(255) | Yes | Profile picture path |
| is_active | boolean | No | Account active? Default true |
| remember_token | string(100) | Yes | Laravel "remember me" token |
| timestamps | created/updated | No | Auto-managed |

**Why this table exists:** Three types of users access the system differently. The role field controls what each person sees and can do.

---

### Migration 3: theses (The Core Table — 20 fields)
```
File: 2025_01_01_000003_create_theses_table.php
```

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | bigint (PK) | No | Unique thesis ID |
| title | string(500) | No | Thesis title. e.g., "Smart Attendance Using Face Recognition" |
| slug | string(500) | No | URL-friendly: "smart-attendance-using-face-recognition" |
| author_name | string(255) | No | Student who wrote this thesis. e.g., "Ahmed Hassan Mohamed" |
| supervisor_name | string(255) | Yes | Faculty supervisor. e.g., "Dr. Ali Yusuf" |
| abstract | text | Yes | Summary of the thesis (200-500 words). AI extracts this from the PDF |
| academic_year | string(20) | No | When this thesis was submitted. e.g., "2023-2024" |
| department_id | foreignId | No | Which department this thesis belongs to |
| file_path | string(500) | No | Where the PDF is stored. e.g., "theses/2024/cs/thesis-123.pdf" |
| file_size | bigint | No | File size in bytes. Displayed as "2.4 MB" |
| page_count | integer | Yes | Number of pages. Auto-extracted from PDF |
| language | string(10) | No | "en" for English, "so" for Somali. Default "en" |
| status | enum(active, archived, hidden) | No | Controls visibility. "active" = visible and searchable (default). "archived" = old thesis, still searchable but marked. "hidden" = temporarily hidden by admin |
| is_downloadable | boolean | No | Can students download this PDF? Default true |
| downloads_count | integer | No | How many times downloaded. Default 0 |
| views_count | integer | No | How many times detail page viewed. Default 0 |
| metadata_extracted | boolean | No | Has AI already processed this PDF? Default false |
| uploaded_by | foreignId | No | Which faculty/admin uploaded this thesis |
| ai_processed_at | timestamp | Yes | When AI finished processing. NULL = not yet processed |
| timestamps | created/updated | No | Auto-managed |

**Why this table exists:** This IS the system. Every thesis book ever uploaded lives here. The `metadata_extracted` flag tells us if the AI has already processed the PDF — if not, we queue it for processing.

**Key indexes:** title (full-text), author_name (full-text), academic_year, department_id, uploaded_by, status

---

### Migration 4: thesis_keywords
```
File: 2025_01_01_000004_create_thesis_keywords_table.php
```

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | bigint (PK) | No | Unique ID |
| thesis_id | foreignId | No | Which thesis this keyword belongs to |
| keyword | string(100) | No | e.g., "machine learning", "face recognition", "attendance" |
| relevance_score | decimal(5,4) | No | How important is this keyword? 0.0000 to 1.0000. AI calculates this |

**Why this table exists:** Keywords power the search. When a student searches "face recognition project", the system matches against these keywords — not just the title. Having keywords in their own table means one thesis can have 10-15 keywords, and we can search across all of them efficiently.

**Why not store keywords as JSON in the theses table?** Because we need to query keywords across ALL theses. `SELECT * FROM thesis_keywords WHERE keyword LIKE '%machine learning%'` is fast. Searching inside JSON fields is slow.

---

### Migration 5: thesis_vectors
```
File: 2025_01_01_000005_create_thesis_vectors_table.php
```

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | bigint (PK) | No | Unique ID |
| thesis_id | foreignId | No | Which thesis. One-to-one relationship |
| embedding | longText | No | The 384-dimensional vector stored as JSON array. e.g., [0.023, -0.156, 0.891, ...] |
| model_version | string(50) | No | Which AI model generated this. e.g., "all-MiniLM-L6-v2" |
| timestamps | created/updated | No | Auto-managed |

**Why this table exists:** This is the magic behind similarity search. The AI model reads the thesis title + abstract and converts it into a list of 384 numbers (a "vector"). Two theses about similar topics will have similar vectors. When a student searches, their query is also converted to a vector, and we find the closest matches using cosine similarity.

**Why a separate table?** The embedding field is large (384 floats as JSON = ~3KB per thesis). Keeping it separate means we don't load this data when we just want to display thesis info. We only load vectors when doing similarity search.

---

### Migration 6: search_logs
```
File: 2025_01_01_000006_create_search_logs_table.php
```

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | bigint (PK) | No | Unique ID |
| user_id | foreignId | Yes | Who searched? NULL for anonymous/guest |
| query | string(500) | No | What they searched. e.g., "AI attendance system" |
| results_count | integer | No | How many results were returned |
| top_similarity_score | decimal(5,4) | Yes | Highest similarity % in results. e.g., 0.8700 = 87% |
| department_filter | string(50) | Yes | If they filtered by department |
| year_filter | string(20) | Yes | If they filtered by year |
| searched_at | timestamp | No | When the search happened |

**Why this table exists:** Analytics gold. The faculty head can see: "What topics are students searching for? What's trending? Which searches return zero results (meaning we might be missing thesis records for that area)?"

---

### Migration 7: activity_logs
```
File: 2025_01_01_000007_create_activity_logs_table.php
```

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | bigint (PK) | No | Unique ID |
| user_id | foreignId | Yes | Who did this action? NULL for guests |
| thesis_id | foreignId | Yes | Which thesis was involved? NULL for non-thesis actions |
| action | enum(view, download, upload) | No | What happened |
| ip_address | string(45) | Yes | User's IP address |
| metadata | json | Yes | Extra data. For downloads: {"format": "pdf"} |
| performed_at | timestamp | No | When it happened |

**Why this table exists:** Powers the dashboard analytics. "Most downloaded thesis", "Most viewed thesis", "Downloads this month", "Active users today."

---

## 2. Models (7 files)

Location: `app/Models/`

---

### 2.1 User.php

**Relationships:**
```php
department()        → belongsTo(Department)
uploadedTheses()    → hasMany(Thesis, 'uploaded_by')
searchLogs()        → hasMany(SearchLog)
activityLogs()      → hasMany(ActivityLog)
```

**Key methods:**
```php
isAdmin(): bool         → $this->role === 'admin'
isFaculty(): bool       → $this->role === 'faculty'
isStudent(): bool       → $this->role === 'student'
canUpload(): bool       → $this->role !== 'student'
canManageUsers(): bool  → $this->role === 'admin'
```

**Scopes:**
```php
scopeActive($query)              → where('is_active', true)
scopeRole($query, string $role)  → where('role', $role)
```

---

### 2.2 Department.php

**Relationships:**
```php
users()   → hasMany(User)
theses()  → hasMany(Thesis)
```

**Computed:**
```php
thesesCount(): int  → $this->theses()->count()
```

---

### 2.3 Thesis.php (Most Important Model)

**Relationships:**
```php
department()   → belongsTo(Department)
uploader()     → belongsTo(User, 'uploaded_by')
keywords()     → hasMany(ThesisKeyword)
vector()       → hasOne(ThesisVector)
activityLogs() → hasMany(ActivityLog)
```

**Key methods:**
```php
incrementDownloads(): void    → $this->increment('downloads_count')
incrementViews(): void        → $this->increment('views_count')
getFileSizeFormatted(): string → "2.4 MB" from bytes
isProcessed(): bool           → $this->metadata_extracted === true
needsProcessing(): bool       → $this->metadata_extracted === false
getKeywordsList(): array      → $this->keywords->pluck('keyword')->toArray()
isActive(): bool              → $this->status === 'active'
isArchived(): bool            → $this->status === 'archived'
isHidden(): bool              → $this->status === 'hidden'
isVisible(): bool             → $this->status !== 'hidden'
```

**Scopes:**
```php
scopeActive($query)                       → where('status', 'active')
scopeVisible($query)                      → where('status', '!=', 'hidden')
scopeArchived($query)                     → where('status', 'archived')
scopeProcessed($query)                    → where('metadata_extracted', true)
scopeByDepartment($query, int $deptId)    → where('department_id', $deptId)
scopeByYear($query, string $year)         → where('academic_year', $year)
scopeDownloadable($query)                 → where('is_downloadable', true)
scopeSearch($query, string $term)         → whereFullText(['title', 'author_name'], $term)
```

**Casts:**
```php
'metadata_extracted' => 'boolean',
'is_downloadable' => 'boolean',
'downloads_count' => 'integer',
'views_count' => 'integer',
'file_size' => 'integer',
'ai_processed_at' => 'datetime',
```

---

### 2.4 ThesisKeyword.php

**Relationships:**
```php
thesis() → belongsTo(Thesis)
```

---

### 2.5 ThesisVector.php

**Relationships:**
```php
thesis() → belongsTo(Thesis)
```

**Casts:**
```php
'embedding' => 'array',  // JSON array of 384 floats
```

---

### 2.6 SearchLog.php

**Relationships:**
```php
user() → belongsTo(User)
```

**Casts:**
```php
'searched_at' => 'datetime',
'top_similarity_score' => 'float',
```

---

### 2.7 ActivityLog.php

**Relationships:**
```php
user()   → belongsTo(User)
thesis() → belongsTo(Thesis)
```

**Casts:**
```php
'metadata' => 'array',
'performed_at' => 'datetime',
```

---

## 3. Enums (1 file)

Location: `app/Enums/`

### UserRole.php
```php
enum UserRole: string
{
    case ADMIN = 'admin';
    case FACULTY = 'faculty';
    case STUDENT = 'student';
}
```

---

## 4. Filament Resources (4 files)

Location: `app/Filament/Resources/`

### 4.1 ThesisResource.php (The Main Resource)

**List page shows:**
| Column | Display |
|--------|---------|
| Title | Text, searchable, max 50 chars with tooltip |
| Author | Text, searchable |
| Department | Badge from relationship |
| Academic Year | Badge |
| Status | Color badge: green=active, gray=archived, red=hidden |
| AI Processed | Icon (check/x) |
| Downloads | Number |
| Uploaded By | Text from relationship |
| Created At | Date |

**Form fields:**
| Field | Type | Notes |
|-------|------|-------|
| File upload | FileUpload | PDF only, max 50MB. When uploaded, triggers AI extraction |
| title | TextInput | Pre-filled by AI after upload. Editable |
| author_name | TextInput | Pre-filled by AI. Editable |
| supervisor_name | TextInput | Manual entry |
| abstract | Textarea | Pre-filled by AI. Editable |
| academic_year | Select | Options: 2020-2021, 2021-2022, 2022-2023, 2023-2024, 2024-2025 |
| department_id | Select | From departments table |
| language | Select | English, Somali |
| status | Select | active (default), archived, hidden. Admin/faculty can change |
| is_downloadable | Toggle | Default: on |
| keywords | Repeater (read-only) | Shows AI-extracted keywords after processing |

**Actions:**
- Re-run AI extraction (if metadata looks wrong)
- Download PDF
- View similarity report (shows similar theses)
- Archive (bulk action — mark multiple theses as archived)
- Hide / Unhide

**Filters:**
- Department, Academic Year, Status, AI Processed (yes/no), Uploaded By

---

### 4.2 UserResource.php

**List:** Name, Email, Role (color badge), Department, Active (toggle), Created At
**Form:** Name, Email, Password, Role (select), Department (select), Student ID (conditional), Phone, Active
**Filters:** Role, Department, Active

---

### 4.3 DepartmentResource.php

**List:** Name, Code, Head Name, Theses Count (badge), Users Count
**Form:** Name, Code, Description, Head Name
**Simple CRUD — no complex logic.**

---

### 4.4 SearchLogResource.php (Read-Only)

**List:** Query, User, Results Count, Top Similarity %, Department Filter, Year Filter, Searched At
**No create/edit — this is a log viewer only.**
**Purpose:** Lets admin/faculty see what students are searching for.

---

## 5. Filament Widgets (5 files)

Location: `app/Filament/Widgets/`

| # | Widget | Type | Shows |
|---|--------|------|-------|
| 1 | StatsOverview | Stat cards | Total theses, total users, total downloads, total searches |
| 2 | RecentUploads | Table | Last 5 uploaded theses with status |
| 3 | TopSearches | Table | Most searched queries this month |
| 4 | ThesesByYear | Bar chart | Number of theses per academic year |
| 5 | ThesesByDepartment | Pie chart | Theses distribution across departments |

---

## 5b. Filament Pages (2 files)

Location: `app/Filament/Pages/`

### Dashboard.php
The default landing page for admin/faculty. Shows all 5 widgets above.

### ReportsPage.php
**Purpose:** Generate and export reports as PDF or Excel.

**Available Reports:**

| Report | Filters | Export Formats |
|--------|---------|---------------|
| Theses by Department | Year, Department | PDF, Excel |
| Theses by Academic Year | Department | PDF, Excel |
| Upload Activity | Date range, Faculty member | PDF, Excel |
| Download Statistics | Date range, Department | PDF, Excel |
| Popular Search Queries | Date range, Department | PDF, Excel |
| Zero-Result Searches | Date range | PDF, Excel |

**How it works:**
- Faculty/Admin opens the Reports page
- Selects a report type from a dropdown
- Picks filters (department, year, date range)
- Clicks "Generate Report" → preview table appears
- Clicks "Export PDF" or "Export Excel" → file downloads

**Implementation:**
- Uses `maatwebsite/excel` package for Excel exports
- Uses `barryvdh/laravel-dompdf` package for PDF exports
- AnalyticsService generates the data, ReportsPage handles the UI

---

## 6. API Controllers (4 files)

Location: `app/Http/Controllers/Api/`

### 6.1 AuthController.php
```
POST   /api/v1/register         → Student self-registration
POST   /api/v1/login            → Login (returns Sanctum token)
POST   /api/v1/logout           → Logout (revoke token)
GET    /api/v1/profile          → Get current user info
```

### 6.2 ThesisController.php
```
GET    /api/v1/theses                    → List all theses (paginated, filterable)
GET    /api/v1/theses/{slug}             → Get thesis detail (increments views)
GET    /api/v1/theses/{id}/download      → Download PDF (increments counter)
GET    /api/v1/theses/{id}/similar       → Get similar theses (AI similarity)
```

### 6.3 SearchController.php
```
GET    /api/v1/search?q=&department=&year=    → Search theses (keyword + AI similarity)
GET    /api/v1/search/suggestions?q=          → Autocomplete suggestions
```

**This is the most important controller.** The search endpoint:
1. Takes the student's query
2. Runs traditional full-text search (MySQL FULLTEXT on title + author)
3. Calls the AI service to get semantic similarity results
4. Merges both result sets, ranks by combined relevance
5. Logs the search in search_logs
6. Returns paginated results with similarity scores

### 6.4 DepartmentController.php
```
GET    /api/v1/departments                → List all departments
GET    /api/v1/departments/{id}/theses    → Theses in a specific department
```

---

## 7. Services (4 files)

Location: `app/Services/`

### 7.1 ThesisService.php
```
processUpload(UploadedFile $file, array $data): Thesis
    → Stores PDF, creates thesis record, dispatches AI processing job

storeFile(UploadedFile $file): string
    → Saves PDF to storage, returns path

deleteFile(Thesis $thesis): void
    → Removes PDF from storage
```

### 7.2 AiExtractionService.php
```
extractMetadata(Thesis $thesis): array
    → Sends PDF text to Python service POST /extract-metadata
    → Returns: { title, author_name, abstract }
    → Updates thesis record with extracted data

extractKeywords(Thesis $thesis): array
    → Sends thesis text to Python service POST /extract-keywords
    → Returns: [ { keyword: "machine learning", score: 0.92 }, ... ]
    → Stores in thesis_keywords table

generateVector(Thesis $thesis): array
    → Sends title + abstract to Python service POST /generate-vector
    → Returns: [0.023, -0.156, 0.891, ...] (384 floats)
    → Stores in thesis_vectors table

processThesis(Thesis $thesis): void
    → Calls extractMetadata → extractKeywords → generateVector
    → Sets metadata_extracted = true, ai_processed_at = now()
    → This is what the ProcessThesisUpload job calls
```

### 7.3 SimilarityService.php
```
searchSimilar(string $query, ?int $departmentId, ?string $year): array
    → Sends query to Python service POST /search-similar
    → Returns: [ { thesis_id: 5, score: 0.87 }, { thesis_id: 12, score: 0.72 }, ... ]
    → Loads full thesis data from MySQL
    → Returns merged results with similarity scores

getSimilarTheses(Thesis $thesis, int $limit = 10): array
    → Finds theses similar to a specific thesis (for "Related Theses" section)
```

### 7.4 AnalyticsService.php
```
getDashboardStats(): array
    → Total theses, total users, total downloads, total searches

getThesesByYear(?int $departmentId = null): array
    → Group by academic_year, count. Optional department filter

getThesesByDepartment(?string $year = null): array
    → Group by department, count. Optional year filter

getTopSearches(int $limit = 10): array
    → Most frequent search queries this month

getPopularTheses(int $limit = 10): Collection
    → Ordered by downloads_count desc

getZeroResultSearches(): array
    → Searches that returned 0 results (gaps in the repository)

getUploadActivity(?string $from, ?string $to, ?int $facultyId): array
    → Uploads per faculty member in date range

getDownloadStats(?string $from, ?string $to, ?int $departmentId): array
    → Download counts per thesis in date range

// ── Export Methods (used by ReportsPage) ──

exportThesesByDepartment(array $filters): StreamedResponse
    → Generates Excel file with thesis list filtered by department/year

exportThesesByYear(array $filters): StreamedResponse
    → Generates Excel file with thesis count per year

exportSearchReport(array $filters): StreamedResponse
    → Generates Excel file with search queries, counts, dates

exportToPdf(string $reportType, array $data): StreamedResponse
    → Generates PDF report using DomPDF

// ── Packages Required ──
// composer require maatwebsite/excel      → Excel export
// composer require barryvdh/laravel-dompdf → PDF export
```

---

## 8. Jobs (2 files)

Location: `app/Jobs/`

### 8.1 ProcessThesisUpload.php
```
Queue: ai
Triggered: When a thesis is created (via DocumentObserver or controller)

What it does:
1. Extract text from PDF (using PyPDF2 via AI service)
2. Call AiExtractionService->extractMetadata()
3. Call AiExtractionService->extractKeywords()
4. Call AiExtractionService->generateVector()
5. Mark thesis as metadata_extracted = true
6. Set ai_processed_at = now()

Why a job? PDF processing takes 5-30 seconds. We don't want the faculty
to stare at a loading screen. The upload completes instantly, and AI
processes in the background. The Filament UI shows a "Processing..." badge
until it's done.
```

### 8.2 RebuildVectorIndex.php
```
Queue: low
Triggered: Manually or on schedule (weekly)

What it does:
1. Loads all thesis vectors from database
2. Sends them to Python service to rebuild the FAISS index
3. The FAISS index is what makes similarity search fast

Why? When new theses are added, the FAISS index needs updating.
Individual vectors are added on upload, but a full rebuild keeps
the index optimized.
```

---

## 9. Middleware (2 files)

Location: `app/Http/Middleware/`

### RoleMiddleware.php
```php
// Usage in routes:
Route::middleware('role:admin')->group(...)
Route::middleware('role:admin,faculty')->group(...)
Route::middleware('role:student')->group(...)

// Logic: Check auth user's role against allowed roles
// If no match → 403 Forbidden
```

### TrackActivityMiddleware.php
```php
// Applied to: thesis detail and download routes
// Creates an ActivityLog record automatically
// Tracks: view, download with user, thesis, IP, timestamp
```

---

## 10. Form Requests (4 files)

Location: `app/Http/Requests/`

| # | Request | Validates |
|---|---------|-----------|
| 1 | StoreThesisRequest | file (required, mimes:pdf, max:51200), title, author_name, academic_year, department_id, language |
| 2 | RegisterRequest | name, email (unique), password (min:8, confirmed), department_id, student_id |
| 3 | LoginRequest | email (required), password (required) |
| 4 | SearchRequest | q (required, min:2, max:500), department (exists), year |

---

## 11. Policy (1 file)

Location: `app/Policies/`

### ThesisPolicy.php
| Method | Rule |
|--------|------|
| viewAny | Everyone (authenticated) |
| view | Everyone (authenticated) |
| create | Admin and Faculty only |
| update | Uploader or Admin only |
| delete | Admin only |
| download | Everyone (if is_downloadable = true) |

---

## 12. Seeders (3 files)

Location: `database/seeders/`

### DepartmentSeeder.php
Creates 6-8 departments:
- Computer Science (CS)
- Information Technology (IT)
- Business Administration (BA)
- Engineering (ENG)
- Health Sciences (HS)
- Education (EDU)
- Islamic Studies (IS)
- Media & Communication (MC)

### UserSeeder.php
Creates test accounts:
- 1 Admin: admin@simad.edu.so / password
- 3 Faculty: faculty1@simad.edu.so, etc.
- 5 Students: student1@simad.edu.so, etc.

### DemoThesisSeeder.php
Creates 15-20 sample thesis records with realistic titles, authors, and metadata for development and demo purposes.

---

## 13. API Routes

Location: `routes/api.php`

```php
Route::prefix('v1')->group(function () {

    // Public
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // Authenticated (all roles)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);

        // Search (everyone can search)
        Route::get('/search', [SearchController::class, 'search']);
        Route::get('/search/suggestions', [SearchController::class, 'suggestions']);

        // Theses (everyone can browse and view)
        Route::get('/theses', [ThesisController::class, 'index']);
        Route::get('/theses/{slug}', [ThesisController::class, 'show']);
        Route::get('/theses/{id}/download', [ThesisController::class, 'download']);
        Route::get('/theses/{id}/similar', [ThesisController::class, 'similar']);

        // Departments
        Route::get('/departments', [DepartmentController::class, 'index']);
        Route::get('/departments/{id}/theses', [DepartmentController::class, 'theses']);
    });
});
```

---

## 14. Configuration

Location: `config/thesis.php`

```php
return [
    'ai' => [
        'service_url' => env('AI_SERVICE_URL', 'http://localhost:8001'),
        'similarity_threshold_high' => 0.70,    // 70%+ = red flag
        'similarity_threshold_medium' => 0.40,  // 40-69% = yellow flag
    ],
    'upload' => [
        'max_file_size' => 50 * 1024,           // 50MB in KB
        'allowed_types' => ['pdf'],
        'storage_disk' => env('THESIS_DISK', 'local'),
        'storage_path' => 'theses',
    ],
    'search' => [
        'results_per_page' => 20,
        'max_similar_results' => 15,
    ],
];
```

---

## 15. Complete File Tree

```
simad-thesis/
├── app/
│   ├── Enums/
│   │   └── UserRole.php
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── Department.php
│   │   ├── Thesis.php
│   │   ├── ThesisKeyword.php
│   │   ├── ThesisVector.php
│   │   ├── SearchLog.php
│   │   └── ActivityLog.php
│   │
│   ├── Filament/
│   │   ├── Resources/
│   │   │   ├── ThesisResource.php
│   │   │   ├── ThesisResource/Pages/
│   │   │   │   ├── ListTheses.php
│   │   │   │   ├── CreateThesis.php
│   │   │   │   └── EditThesis.php
│   │   │   ├── UserResource.php
│   │   │   ├── DepartmentResource.php
│   │   │   └── SearchLogResource.php
│   │   ├── Widgets/
│   │   │   ├── StatsOverview.php
│   │   │   ├── RecentUploads.php
│   │   │   ├── TopSearches.php
│   │   │   ├── ThesesByYear.php
│   │   │   └── ThesesByDepartment.php
│   │   └── Pages/
│   │       ├── Dashboard.php
│   │       └── ReportsPage.php
│   │
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AuthController.php
│   │   │   ├── ThesisController.php
│   │   │   ├── SearchController.php
│   │   │   └── DepartmentController.php
│   │   ├── Middleware/
│   │   │   ├── RoleMiddleware.php
│   │   │   └── TrackActivityMiddleware.php
│   │   └── Requests/
│   │       ├── StoreThesisRequest.php
│   │       ├── RegisterRequest.php
│   │       ├── LoginRequest.php
│   │       └── SearchRequest.php
│   │
│   ├── Exports/
│   │   ├── ThesesExport.php
│   │   ├── SearchLogExport.php
│   │   └── DownloadStatsExport.php
│   │
│   ├── Services/
│   │   ├── ThesisService.php
│   │   ├── AiExtractionService.php
│   │   ├── SimilarityService.php
│   │   └── AnalyticsService.php
│   │
│   ├── Policies/
│   │   └── ThesisPolicy.php
│   │
│   └── Jobs/
│       ├── ProcessThesisUpload.php
│       └── RebuildVectorIndex.php
│
├── config/
│   └── thesis.php
│
├── database/
│   ├── migrations/
│   │   ├── 2025_01_01_000001_create_departments_table.php
│   │   ├── 2025_01_01_000002_create_users_table.php
│   │   ├── 2025_01_01_000003_create_theses_table.php
│   │   ├── 2025_01_01_000004_create_thesis_keywords_table.php
│   │   ├── 2025_01_01_000005_create_thesis_vectors_table.php
│   │   ├── 2025_01_01_000006_create_search_logs_table.php
│   │   └── 2025_01_01_000007_create_activity_logs_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── DepartmentSeeder.php
│       ├── UserSeeder.php
│       └── DemoThesisSeeder.php
│
├── routes/
│   ├── api.php
│   └── web.php
│
└── tests/
    ├── Feature/
    │   ├── ThesisUploadTest.php
    │   ├── SearchTest.php
    │   └── SimilarityTest.php
    └── Unit/
        └── ThesisServiceTest.php
```

---

## 16. AI Microservice (Python)

Location: Separate project `ai-service/`

```
ai-service/
├── main.py                     # FastAPI entry point (4 endpoints)
├── requirements.txt            # Python dependencies
├── config.py                   # Settings
│
├── routers/
│   ├── extract.py              # POST /extract-metadata
│   ├── keywords.py             # POST /extract-keywords
│   ├── vectors.py              # POST /generate-vector
│   └── search.py               # POST /search-similar
│
├── services/
│   ├── pdf_reader.py           # PyPDF2: extract text from PDF
│   ├── metadata_extractor.py   # Parse title, author, abstract from text
│   ├── keyword_extractor.py    # TF-IDF + RAKE keyword extraction
│   ├── embedding_service.py    # sentence-transformers vector generation
│   └── similarity_service.py   # FAISS index management + cosine similarity
│
├── models/                     # Stored model files
│   └── (downloaded on first run)
│
└── data/
    └── faiss_index.bin         # FAISS vector index (built from thesis vectors)
```

### Python Endpoints

**POST /extract-metadata**
```
Input:  { "text": "full text of first 5 pages of PDF" }
Output: { "title": "Smart Attendance...", "author": "Ahmed Hassan", "abstract": "This thesis..." }
```

**POST /extract-keywords**
```
Input:  { "text": "full thesis text" }
Output: { "keywords": [ {"keyword": "face recognition", "score": 0.94}, ... ] }
```

**POST /generate-vector**
```
Input:  { "text": "title + abstract combined" }
Output: { "embedding": [0.023, -0.156, ...], "model": "all-MiniLM-L6-v2" }
```

**POST /search-similar**
```
Input:  { "query": "AI attendance system", "top_k": 15 }
Output: { "results": [ {"thesis_id": 5, "score": 0.87}, {"thesis_id": 12, "score": 0.72}, ... ] }
```

### requirements.txt
```
fastapi==0.109.0
uvicorn==0.27.0
sentence-transformers==2.3.1
scikit-learn==1.4.0
nltk==3.8.1
PyPDF2==3.0.1
faiss-cpu==1.7.4
numpy==1.26.3
rake-nltk==1.0.6
python-multipart==0.0.6
```

---

*Total files: ~45 backend + ~20 frontend + ~11 AI service = ~76 files*
*This is the complete checklist. Build in order: migrations → models → seeders → Filament → API → AI service → React frontend.*
