import os
import re
import json
import tempfile
import requests
import fitz  # PyMuPDF
import numpy as np
from fastapi import FastAPI, UploadFile, File, HTTPException, Request
from fastapi.responses import JSONResponse
from keybert import KeyBERT
from sentence_transformers import SentenceTransformer
from sklearn.metrics.pairwise import cosine_similarity
from xml.etree import ElementTree as ET

app = FastAPI(title="Thesis AI Service", version="1.0.0")

# ── Configuration ──
GROBID_URL = os.getenv("GROBID_URL", "http://127.0.0.1:8070")

# ── Models (loaded once at startup) ──
print("Loading AI models... (this may take a minute on first run)")
embedding_model = SentenceTransformer("all-MiniLM-L6-v2")
keyword_model = KeyBERT(model=embedding_model)
print("Models loaded successfully!")

# ── GROBID XML Namespace ──
TEI_NS = "{http://www.tei-c.org/ns/1.0}"


# ══════════════════════════════════════════════════════════
# HELPER: Get all text from an XML element (including nested)
# ══════════════════════════════════════════════════════════
def get_element_text(el):
    """Get all text content from an element, including nested elements."""
    if el is None:
        return ""
    return "".join(el.itertext()).strip()


# ══════════════════════════════════════════════════════════
# REFERENCE QUALITY FILTER
# ══════════════════════════════════════════════════════════
def _looks_like_caption(text: str) -> bool:
    """True if the text is a figure/table/appendix caption, not a citation."""
    t = (text or "").strip().lower()
    return bool(re.match(
        r"^(figure|fig\.?|table|tbl\.?|plate|chart|diagram|image|graph|"
        r"appendix|scheme|equation|eq\.?|listing|algorithm|screenshot|photo|"
        r"exhibit|map|graphic)\b[\s\.:°#0-9]",
        t,
    ))


def _is_real_reference(r: dict) -> bool:
    """Keep only entries that look like genuine citations.

    Drops the junk GROBID sometimes emits: figure/table captions, single-word
    fragments ("feasibility study"), and entries with no citation signal at all.
    """
    title = (r.get("title") or "").strip()
    authors = (r.get("authors") or "").strip()
    year = (r.get("year") or "").strip()
    source = (r.get("source") or "").strip()
    doi = (r.get("doi") or "").strip()
    url = (r.get("url") or "").strip()
    raw = (r.get("raw_text") or "").strip()

    # Reject figure / table / appendix captions outright.
    if _looks_like_caption(title) or _looks_like_caption(raw):
        return False

    # A real citation carries at least one citation signal …
    has_meta = (
        len(authors) > 2
        or bool(re.fullmatch(r"(19|20)\d{2}", year))
        or bool(doi)
        or bool(url)
        or len(source) > 4
    )
    if has_meta and (title or raw):
        return True

    # … or, lacking metadata, a substantial multi-word title …
    if title and len(title) >= 30 and len(title.split()) >= 4:
        return True

    # … or a long raw entry that at least contains a year.
    if raw and len(raw) >= 40 and len(raw.split()) >= 5 and re.search(r"(19|20)\d{2}", raw):
        return True

    return False


# ══════════════════════════════════════════════════════════
# GROBID XML PARSER
# ══════════════════════════════════════════════════════════
def parse_grobid_xml(xml_text: str) -> dict:
    """Parse GROBID TEI XML output into structured data."""
    root = ET.fromstring(xml_text)

    # ── Extract abstract ──
    abstract = ""
    # Try multiple paths for abstract
    for path in [
        f".//{TEI_NS}abstract/{TEI_NS}p",
        f".//{TEI_NS}abstract/{TEI_NS}div/{TEI_NS}p",
        f".//{TEI_NS}abstract",
    ]:
        el = root.find(path)
        if el is not None:
            text = get_element_text(el)
            if text and len(text) > len(abstract):
                abstract = text

    # ── Extract references ──
    references = []
    bib_entries = root.findall(f".//{TEI_NS}listBibl/{TEI_NS}biblStruct")
    for i, bib in enumerate(bib_entries):
        ref = {
            "order": i + 1,
            "raw_text": "",
            "authors": "",
            "title": "",
            "year": "",
            "source": "",
            "volume": "",
            "pages": "",
            "doi": "",
            "url": "",
        }

        # Authors - check multiple paths
        authors = []
        for author_el in bib.findall(f".//{TEI_NS}author"):
            persName = author_el.find(f"{TEI_NS}persName")
            if persName is not None:
                forename = persName.find(f"{TEI_NS}forename")
                surname = persName.find(f"{TEI_NS}surname")
                name_parts = []
                if forename is not None and forename.text:
                    name_parts.append(forename.text.strip())
                if surname is not None and surname.text:
                    name_parts.append(surname.text.strip())
                if name_parts:
                    authors.append(" ".join(name_parts))
        ref["authors"] = "; ".join(authors)

        # Title - try all levels
        for level in ['a', 'm', 'j']:
            title_el = bib.find(f".//{TEI_NS}title[@level='{level}']")
            if title_el is not None:
                title_text = get_element_text(title_el)
                if title_text and len(title_text) > 5:
                    ref["title"] = title_text
                    break

        # Source (journal/conference) - separate from title
        for level in ['j', 'm']:
            source_el = bib.find(f".//{TEI_NS}title[@level='{level}']")
            if source_el is not None:
                source_text = get_element_text(source_el)
                if source_text and source_text != ref["title"]:
                    ref["source"] = source_text
                    break

        # Year - try multiple date elements
        for date_path in [
            f".//{TEI_NS}date[@type='published']",
            f".//{TEI_NS}date[@type='year']",
            f".//{TEI_NS}date",
        ]:
            date_el = bib.find(date_path)
            if date_el is not None:
                when = date_el.get("when", "")
                if when and len(when) >= 4:
                    ref["year"] = when[:4]
                    break
                # Try text content
                date_text = (date_el.text or "").strip()
                year_match = re.search(r"\b(19|20)\d{2}\b", date_text)
                if year_match:
                    ref["year"] = year_match.group(0)
                    break

        # Volume
        volume_el = bib.find(f".//{TEI_NS}biblScope[@unit='volume']")
        if volume_el is not None and volume_el.text:
            ref["volume"] = volume_el.text.strip()

        # Pages
        page_el = bib.find(f".//{TEI_NS}biblScope[@unit='page']")
        if page_el is not None:
            from_page = page_el.get("from", "")
            to_page = page_el.get("to", "")
            if from_page and to_page:
                ref["pages"] = f"{from_page}-{to_page}"
            elif page_el.text:
                ref["pages"] = page_el.text.strip()

        # DOI
        doi_el = bib.find(f".//{TEI_NS}idno[@type='DOI']")
        if doi_el is not None and doi_el.text:
            ref["doi"] = doi_el.text.strip()

        # URL
        for ptr in bib.findall(f".//{TEI_NS}ptr"):
            target = ptr.get("target", "")
            if target.startswith("http"):
                ref["url"] = target
                break

        # Build raw_text from all available fields
        raw_parts = []
        if ref["authors"]:
            raw_parts.append(ref["authors"])
        if ref["year"]:
            raw_parts.append(f"({ref['year']})")
        if ref["title"]:
            raw_parts.append(ref["title"])
        if ref["source"]:
            raw_parts.append(ref["source"])
        if raw_parts:
            ref["raw_text"] = ". ".join(raw_parts) + "."
        else:
            # Get raw note text as fallback
            note_el = bib.find(f".//{TEI_NS}note")
            if note_el is not None:
                ref["raw_text"] = get_element_text(note_el)
            else:
                ref["raw_text"] = get_element_text(bib)

        references.append(ref)

    # ── Filter out non-citations (figure/table captions, junk, bare fragments) ──
    references = [r for r in references if _is_real_reference(r)]
    # Re-order after filtering
    for i, ref in enumerate(references):
        ref["order"] = i + 1

    # ── Extract main chapters ──
    chapters = []
    body = root.find(f".//{TEI_NS}body")
    if body is not None:
        divs = body.findall(f"{TEI_NS}div")
        seen_titles = set()
        chapter_num = 0
        for div in divs:
            head = div.find(f"{TEI_NS}head")
            if head is None:
                continue
            title = get_element_text(head)
            if not title or len(title) < 3:
                continue

            n = head.get("n", "")
            title_lower = title.lower().strip()

            # Skip duplicates
            if title_lower in seen_titles:
                continue

            # Determine if main chapter
            is_main = False
            if re.match(r"(?i)^chapter\s", title):
                is_main = True
            elif n and re.match(r"^\d+$", n):
                is_main = True
            elif re.match(
                r"(?i)^(introduction|literature\s+review|methodology|research\s+methodology|"
                r"system\s+design|system\s+implementation|implementation|"
                r"results?\s*(and|&)?\s*discussions?|results?|findings?|"
                r"discussion|conclusion|recommendations?|"
                r"abstract|acknowledgements?|bibliography|references|appendix|appendices|"
                r"background|data\s+collection|testing|evaluation|future\s+work)",
                title,
            ):
                is_main = True
            # Title contains "CHAPTER" anywhere
            elif re.search(r"(?i)\bchapter\b", title):
                is_main = True

            if is_main:
                seen_titles.add(title_lower)
                chapter_num += 1
                chapters.append({
                    "chapter_number": chapter_num,
                    "title": title,
                    "order": chapter_num,
                })

    return {
        "abstract": abstract,
        "references": references,
        "chapters": chapters,
    }


# ══════════════════════════════════════════════════════════
# HELPER: Extract abstract from PDF using PyMuPDF
# ══════════════════════════════════════════════════════════
def extract_abstract_from_pdf(pdf_bytes: bytes) -> str:
    """Extract abstract from PDF by finding the abstract section."""
    tmp_path = None
    try:
        with tempfile.NamedTemporaryFile(suffix=".pdf", delete=False) as tmp:
            tmp.write(pdf_bytes)
            tmp_path = tmp.name

        doc = fitz.open(tmp_path)
        full_text = ""
        for page_num in range(min(15, len(doc))):
            full_text += doc[page_num].get_text() + "\n"
        doc.close()
        os.unlink(tmp_path)

        patterns = [
            r"(?i)\babstract\b\s*\n+([\s\S]*?)(?=\n\s*(?:chapter|table of contents|acknowledgement|dedication|declaration|list of|introduction|\d+\.\s|\d+\s+introduction)\b)",
            r"(?i)\babstract\b\s*\n+([\s\S]{100,}?)(?:\n\s*\n\s*\n)",
            r"(?i)\babstract\b[:\s]*\n+([\s\S]{100,}?)(?:\n\s*(?:keywords?|chapter|1\.|1\s|introduction)\b)",
        ]

        for pattern in patterns:
            match = re.search(pattern, full_text)
            if match:
                abstract = match.group(1).strip()
                abstract = re.sub(r"\s+", " ", abstract)
                if 100 <= len(abstract) <= 3000:
                    return abstract
        return ""

    except Exception:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)
        return ""


# ══════════════════════════════════════════════════════════
# HELPER: Extract TOC from PDF using PyMuPDF (improved)
# ══════════════════════════════════════════════════════════
def extract_toc_from_pdf(pdf_bytes: bytes) -> dict:
    """Extract table of contents and page count from PDF."""
    tmp_path = None
    try:
        with tempfile.NamedTemporaryFile(suffix=".pdf", delete=False) as tmp:
            tmp.write(pdf_bytes)
            tmp_path = tmp.name

        doc = fitz.open(tmp_path)
        page_count = len(doc)
        toc_entries = []

        # Method 1: PDF bookmarks (most reliable)
        toc = doc.get_toc()
        if toc:
            for i, entry in enumerate(toc):
                level, title, page = entry
                title = title.strip()
                if title and len(title) > 1:
                    toc_entries.append({
                        "title": title,
                        "depth": level - 1,
                        "page_number": page,
                        "order": i + 1,
                    })

        # Method 2: If no bookmarks, look for a TOC page in the PDF
        if not toc_entries:
            toc_entries = _find_toc_from_text(doc)

        # Method 3: If still nothing, detect chapter headings by font size
        if not toc_entries:
            toc_entries = _find_chapters_by_font(doc)

        doc.close()
        os.unlink(tmp_path)

        return {"toc": toc_entries, "page_count": page_count}

    except Exception as e:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)
        return {"toc": [], "page_count": 0}


def _find_toc_from_text(doc) -> list:
    """Look for a 'Table of Contents' page and parse it."""
    toc_entries = []

    for page_num in range(min(10, len(doc))):
        page = doc[page_num]
        text = page.get_text()

        # Check if this page contains a TOC
        if not re.search(r"(?i)table\s+of\s+contents|contents", text):
            continue

        lines = text.split("\n")
        order = 0
        for line in lines:
            line = line.strip()
            if not line or len(line) < 3:
                continue
            # Skip the "Table of Contents" heading itself
            if re.match(r"(?i)^(table\s+of\s+contents|contents)\s*$", line):
                continue

            # Pattern: "Chapter title ..... 12" or "Chapter title 12"
            match = re.match(r"^(.+?)[\s.…·\-_]{2,}(\d+)\s*$", line)
            if not match:
                # Try: "1.2 Title 12" or "Chapter One Introduction 5"
                match = re.match(r"^(.+?)\s+(\d+)\s*$", line)

            if match:
                title = match.group(1).strip().rstrip(".")
                page_no = int(match.group(2))
                if title and len(title) > 2 and page_no > 0:
                    # Determine depth
                    depth = 0
                    if re.match(r"^\d+\.\d+", title):
                        depth = 1
                    if re.match(r"^\d+\.\d+\.\d+", title):
                        depth = 2

                    order += 1
                    toc_entries.append({
                        "title": title,
                        "depth": depth,
                        "page_number": page_no,
                        "order": order,
                    })

        if toc_entries:
            break

    return toc_entries


def _find_chapters_by_font(doc) -> list:
    """Detect chapter headings by analyzing font sizes."""
    toc_entries = []
    seen = set()

    # First pass: find the dominant font sizes
    font_sizes = {}
    for page_num in range(len(doc)):
        page = doc[page_num]
        blocks = page.get_text("dict")["blocks"]
        for block in blocks:
            if "lines" not in block:
                continue
            for line in block["lines"]:
                for span in line["spans"]:
                    size = round(span["size"], 1)
                    text = span["text"].strip()
                    if text and len(text) > 2:
                        font_sizes[size] = font_sizes.get(size, 0) + len(text)

    if not font_sizes:
        return []

    # Find body text size (most common) and heading sizes (larger)
    body_size = max(font_sizes, key=font_sizes.get)
    heading_threshold = body_size + 2  # Headings are at least 2pt larger

    # Second pass: extract headings
    for page_num in range(len(doc)):
        page = doc[page_num]
        blocks = page.get_text("dict")["blocks"]
        for block in blocks:
            if "lines" not in block:
                continue
            for line in block["lines"]:
                line_text = ""
                max_size = 0
                is_bold = False
                for span in line["spans"]:
                    line_text += span["text"]
                    max_size = max(max_size, span["size"])
                    if span["flags"] & 2**4:  # Bold flag
                        is_bold = True

                line_text = line_text.strip()
                if not line_text or len(line_text) < 3 or len(line_text) > 200:
                    continue

                # Must be larger than body text or bold with chapter-like pattern
                is_heading = max_size >= heading_threshold
                is_chapter_pattern = bool(re.match(
                    r"(?i)^(chapter\s|part\s|\d+[\.\s]|\d+\s+introduction|introduction|"
                    r"literature|methodology|results|discussion|conclusion|recommendation|"
                    r"abstract|acknowledgement|bibliography|references|appendix)",
                    line_text,
                ))

                if (is_heading or (is_bold and is_chapter_pattern)) and line_text.lower() not in seen:
                    seen.add(line_text.lower())
                    depth = 0
                    if max_size < heading_threshold + 2:
                        depth = 1
                    if re.match(r"^\d+\.\d+", line_text):
                        depth = 1
                    if re.match(r"^\d+\.\d+\.\d+", line_text):
                        depth = 2
                    # Only depth 0 and 1 for main chapters
                    if re.match(r"(?i)^chapter\s", line_text) or is_chapter_pattern:
                        depth = 0

                    toc_entries.append({
                        "title": line_text,
                        "depth": depth,
                        "page_number": page_num + 1,
                        "order": len(toc_entries) + 1,
                    })

    return toc_entries


# ══════════════════════════════════════════════════════════
# API ENDPOINTS
# ══════════════════════════════════════════════════════════

@app.get("/health")
async def health():
    """Health check endpoint — must stay instant.

    We intentionally do NOT probe GROBID here: a live network call made
    /health take ~2s when GROBID is down, and Laravel only waits 3s before
    declaring the AI service unavailable. GROBID is optional; the real
    extraction (PyMuPDF) does not depend on it.
    """
    return {
        "status": "running",
        "grobid": "optional",
        "models_loaded": True,
    }


@app.post("/extract")
async def extract(file: UploadFile = File(...)):
    """Extract structured data from a PDF using GROBID."""
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(status_code=400, detail="Only PDF files are accepted")

    content = await file.read()

    # Try GROBID for the rich full-text parse (references + chapters + abstract).
    result = None
    try:
        response = requests.post(
            f"{GROBID_URL}/api/processFulltextDocument",
            files={"input": (file.filename, content, "application/pdf")},
            data={"consolidateHeader": "1", "consolidateCitations": "1"},
            timeout=(2, 300),
        )
        if response.status_code == 200:
            result = parse_grobid_xml(response.text)
    except Exception:
        # GROBID is down / slow — fall back to PyMuPDF below instead of failing.
        result = None

    # GROBID unavailable → degrade gracefully. References and chapters need
    # GROBID, but the rest of the pipeline (abstract, keywords, embedding,
    # similarity) still works, so extraction completes instead of failing.
    if result is None:
        result = {"title": "", "authors": [], "year": "", "abstract": ""}

    result.setdefault("references", [])
    result.setdefault("chapters", [])
    result.setdefault("abstract", "")

    # Fallback abstract extraction straight from the PDF text.
    if not result["abstract"] or len(result["abstract"]) < 50:
        try:
            pdf_abstract = extract_abstract_from_pdf(content)
            if pdf_abstract and len(pdf_abstract) > len(result.get("abstract", "")):
                result["abstract"] = pdf_abstract
        except Exception:
            pass

    return JSONResponse(content=result)


# ══════════════════════════════════════════════════════════
# HEADER PARSER (title, authors, year) for form auto-fill
# ══════════════════════════════════════════════════════════
def parse_grobid_header(xml_text: str) -> dict:
    """Parse the document's own title / authors / year from a GROBID TEI header."""
    root = ET.fromstring(xml_text)

    # ── Title ── (prefer the main analytic/title statement)
    title = ""
    for path in [
        f".//{TEI_NS}titleStmt/{TEI_NS}title",
        f".//{TEI_NS}analytic/{TEI_NS}title",
        f".//{TEI_NS}title[@type='main']",
        f".//{TEI_NS}title",
    ]:
        el = root.find(path)
        if el is not None:
            t = get_element_text(el)
            if t and len(t) > len(title):
                title = t

    # ── Authors ── (document authors, not citation authors)
    authors = []
    for persName in root.findall(f".//{TEI_NS}sourceDesc//{TEI_NS}author/{TEI_NS}persName"):
        forenames = [f.text.strip() for f in persName.findall(f"{TEI_NS}forename") if f.text]
        surname_el = persName.find(f"{TEI_NS}surname")
        surname = surname_el.text.strip() if (surname_el is not None and surname_el.text) else ""
        name = " ".join([*forenames, surname]).strip()
        if name and name not in authors:
            authors.append(name)

    # ── Year ──
    year = ""
    for path in [
        f".//{TEI_NS}publicationStmt/{TEI_NS}date",
        f".//{TEI_NS}sourceDesc//{TEI_NS}date",
    ]:
        el = root.find(path)
        if el is not None:
            blob = (el.get("when", "") or "") + " " + get_element_text(el)
            m = re.search(r"(19|20)\d{2}", blob)
            if m:
                year = m.group(0)
                break

    return {"title": title, "authors": authors, "year": year}


def extract_title_by_font(doc) -> str:
    """Pick the thesis title as the largest-font heading on the first page.

    Works when there is no explicit "Title:" label — the title is just the
    biggest text on the cover. Joins multi-line headings in reading order.
    """
    try:
        info = doc[0].get_text("dict")
    except Exception:
        return ""

    spans = []  # (max_size_on_line, line_text)
    for block in info.get("blocks", []):
        for line in block.get("lines", []):
            sizes = [sp.get("size", 0) for sp in line.get("spans", [])]
            line_text = re.sub(r"\s+", " ", "".join(sp.get("text", "") for sp in line.get("spans", []))).strip()
            if line_text and sizes:
                spans.append((round(max(sizes), 1), line_text))

    if not spans:
        return ""

    def is_titleish(t: str) -> bool:
        low = t.lower()
        bad = [
            "final year project", "full unit", "final report", "a report",
            "submitted", "supervisor", "university", "faculty", "department",
            "bcs", "degree", "bachelor", "master", "in part", "fulfil",
        ]
        return len(t) >= 6 and not any(b in low for b in bad)

    max_size = max(sz for sz, _ in spans)
    parts = [t for sz, t in spans if sz >= max_size - 0.5 and is_titleish(t)]
    title = re.sub(r"\s+", " ", " ".join(parts)).strip()

    # Fallback: the longest title-ish line near the top of the page
    # ("the first, longest line with the most characters").
    if not title:
        candidates = [t for _, t in spans[:15] if is_titleish(t) and len(t.split()) >= 2]
        if candidates:
            title = max(candidates, key=len).strip()

    return title[:300]


# ══════════════════════════════════════════════════════════
# AUTHOR-NAME EXTRACTION (handles many title-page layouts)
# ══════════════════════════════════════════════════════════
_AUTHOR_STOP = {
    "report", "submitted", "degree", "fulfillment", "fulfilment",
    "supervisor", "advisor", "adviser", "department", "university", "faculty",
    "final", "year", "project", "title", "abstract", "declaration",
    "bachelor", "master", "candidate", "school", "college", "of",
    "the", "in", "and", "for", "using", "part", "partial", "full",
    "unit", "science", "computer", "engineering", "presented", "thesis",
    "dissertation", "requirements", "requirement", "studies", "study", "group",
}

# A line that ENDS the author block.
_AUTHOR_BLOCK_STOP = re.compile(
    r"(?i)\b(supervis|submitted\s+to|in\s+partial|in\s+part\b|fulfil|department|"
    r"faculty|university|college|\bschool\b|degree|bachelor|master|academic\s+year|"
    r"abstract|declaration|acknowledg|a\s+report\b)"
)

# A label that INTRODUCES author name(s): "Prepared by:", "Authors:", "Group Members:" …
_AUTHOR_LABEL = re.compile(
    r"(?i)^\s*("
    r"prepared\s+by|submitted\s+by|done\s+by|written\s+by|presented\s+by|"
    r"compiled\s+by|researched\s+by|developed\s+by|created\s+by|"
    r"author\s+names?|authors?|group\s+members?|team\s+members?|members?|"
    r"student\s+names?|students?|names?|researchers?|candidates?|by"
    r")\s*[:\-]\s*(.*)$"
)


def _clean_author_name(s: str) -> str:
    """Strip list markers, per-author labels and trailing student/registration IDs."""
    s = (s or "").strip()
    # Leading per-author label: "Student 1:", "Name 2 -", "Author:", "No.1)"
    s = re.sub(r"(?i)^\s*(student|name|member|author|researcher|candidate|no)\s*\d*\s*[:\-\.\)]\s*", "", s)
    # Leading numbering / bullets: "1.", "2)", "- ", "• "
    s = re.sub(r"^\s*\d+\s*[\.\)\-]\s*", "", s)
    s = re.sub(r"^\s*[\-•\*·]\s*", "", s)
    # Trailing "(ID: ...)", "[Reg No 123]", "- 12345", "(C1210234)", "(2021)"
    s = re.sub(r"(?i)\s*[\(\[]?\s*(id|reg|registration|index|adm|admission|roll)\s*"
               r"(no\.?|number|#)?\s*[:\-]?\s*[A-Za-z0-9\-/]+\s*[\)\]]?\s*$", "", s)
    s = re.sub(r"\s*[\(\[][^)\]]*\d[^)\]]*[\)\]]\s*$", "", s)            # any "(…digits…)" tail
    s = re.sub(r"\s*[-–—]\s*[A-Za-z]{0,3}\d[\dA-Za-z\-/]{2,}\s*$", "", s)  # "- C1210234"
    s = re.sub(r"\b[A-Z]{1,4}\d{4,}\b", "", s)                          # bare reg-id token
    s = re.sub(r"\s+", " ", s).strip(" .,:;-–—")
    return s


def _split_authors(s: str) -> list:
    """Split a combined line ('Ali Omar, Mohamed Yusuf & Hassan Ali') into pieces."""
    parts = re.split(r"\s*(?:,|;|/|&|\+|\band\b|\bwith\b)\s*", s or "", flags=re.I)
    return [p.strip() for p in parts if p and p.strip()]


def _is_person_name(s: str) -> bool:
    """True if the cleaned string looks like a real person's full name (2–5 words)."""
    s = (s or "").strip()
    if not s:
        return False
    # Anonymous placeholder ("Student 1", "Member 2") with no real name → reject.
    if re.fullmatch(r"(?i)(student|name|member|author|candidate|researcher|group)\s*\d*", s):
        return False
    toks = s.split()
    if not (2 <= len(toks) <= 5):
        return False
    if re.search(r"\d", s):
        return False
    if any(t.lower() in _AUTHOR_STOP for t in toks):
        return False
    # Most tokens are capitalised alphabetic words.
    good = sum(1 for t in toks if t[:1].isupper() and re.fullmatch(r"[A-Za-z.\-']+", t))
    return good >= max(2, len(toks) - 1)


def _names_from_line(line: str) -> list:
    """Extract zero or more valid author names from a single raw line."""
    out = []
    for piece in _split_authors(line):
        name = _clean_author_name(piece)
        if _is_person_name(name):
            out.append(name)
    return out


def extract_authors(clean: list, submit_idx) -> list:
    """Find author names on a thesis title page, trying several layouts:

    A. A label block — "Prepared by:" / "Authors:" / "Group Members:" — then the
       names on the same line and the lines beneath it.
    B. Per-author labels anywhere — "Student 1: <name>", "Student 2: <name>".
    C. Fallback — the run of name lines directly above the "submitted ..." line.
    """
    authors = []

    # ── Strategy A: an explicit author label, then collect the names that follow ──
    for i, ln in enumerate(clean):
        m = _AUTHOR_LABEL.match(ln)
        if not m:
            continue
        collected = list(_names_from_line(m.group(2)))   # names on the label line itself
        gap = 0
        j = i + 1
        while j < len(clean) and len(collected) < 6:
            nxt = clean[j]
            if _AUTHOR_BLOCK_STOP.search(nxt):
                break
            found = _names_from_line(nxt)
            if found:
                collected.extend(found)
                gap = 0
            else:
                gap += 1
                if gap >= 2:        # two non-name lines in a row → block ended
                    break
            j += 1
        if collected:
            authors = collected
            break

    # ── Strategy B: per-author labels (Student 1: X, Student 2: Y) anywhere ──
    if not authors:
        for ln in clean:
            if re.match(r"(?i)^\s*(student|name|member|author|researcher|candidate)\s*\d+\s*[:\-\.\)]", ln):
                authors.extend(_names_from_line(ln))

    # ── Strategy C: the run of name lines just above "submitted / in partial ..." ──
    if not authors and submit_idx is not None:
        j = submit_idx - 1
        run = []
        while j >= 0:
            found = _names_from_line(clean[j])
            if not found:
                break
            run = found + run
            j -= 1
        authors = run

    # Dedupe (case-insensitive), keep order, cap at 3.
    seen, result = set(), []
    for a in authors:
        k = a.lower()
        if k not in seen:
            seen.add(k)
            result.append(a)
    return result[:3]


# Markers that signal the title has ended and the author / degree / date block
# has begun. On some covers these share the largest font and get merged into
# the title line, so we cut the title at the first one of these.
_TITLE_CUT = re.compile(
    r"(?i)\s*(?:"
    r"student\s*\d*\s*[:\-]|"
    r"group\s+members?\b|team\s+members?\b|members?\s*[:\-]|"
    r"authors?\s*[:\-]|names?\s*[:\-]|prepared\s+by\b|submitted\b|"
    r"presented\s+by\b|done\s+by\b|written\s+by\b|by\s*[:\-]|"
    r"supervis|advisor\b|adviser\b|"
    r"\bb\.?\s?sc\b|\bm\.?\s?sc\b|\bb\.?\s?a\b|\bm\.?\s?a\b|\bph\.?\s?d\b|"
    r"\bbachelor\b|\bmaster\b|\bdegree\b|\bdiploma\b|\bbcs\b|"
    r"final\s+year\s+project\b|in\s+partial\b|a\s+report\b|"
    r"(?:jan|feb|mar|apr|jun|jul|aug|sep|oct|nov|dec)[a-z]*\.?\s+\d{4}|"
    r"\bmay\s+\d{4}|"
    r"\d{4}\s*[/\-–]\s*\d{4}"
    r")"
)


def parse_title_page(text: str, title_hint: str = "") -> dict:
    """Parse a thesis title page (SIMAD layout) from raw PDF text.

    - Title: a "Title:" label if present, else the largest-font heading (title_hint).
    - Authors: the block of name lines just above the "submitted" line — one full
      name per line.
    - Supervisor: the name on the same line as the "Supervisor:" label.
    """
    out = {"title": "", "authors": [], "supervisor": "", "academic_year": ""}

    clean = [re.sub(r"\s+", " ", ln).strip() for ln in text.splitlines()]
    clean = [ln for ln in clean if ln]

    # ── Title: prefer an explicit "Title:" label, else the largest-font heading ──
    m = re.search(r"(?im)^\s*title\s*[:\-]\s*(.+)$", text)
    if m:
        out["title"] = re.sub(r"\s+", " ", m.group(1)).strip()
    elif title_hint:
        out["title"] = title_hint.strip()

    # Drop a leading "Project Title:" / "Thesis Title:" / "Topic:" label if it leaked in.
    out["title"] = re.sub(
        r"(?i)^\s*(project\s+title|thesis\s+title|title|topic)\s*[:\-]\s*", "", out["title"]
    ).strip()

    # Cut the title where the author / degree / date block begins (these sometimes
    # share the cover's largest font and get merged into the title line).
    cut = _TITLE_CUT.split(out["title"])[0].strip(" -–—:,.")
    if len(cut) >= 6:
        out["title"] = cut

    # ── Supervisor: same line only, after the label (avoids grabbing "Department ...") ──
    m = re.search(r"(?im)^.*?supervis(?:or|ed\s+by)\s*[:\-]?\s*([^\n]+)$", text)
    if m:
        sup = re.split(r"(?i)\b(department|faculty|university|dept|college|school)\b", m.group(1))[0]
        sup = re.sub(r"\s+", " ", sup).strip(" .,:-")
        m2 = re.match(
            r"(?i)((?:Dr\.?|Prof\.?|Mr\.?|Ms\.?|Mrs\.?|Eng\.?)?\s*"
            r"[A-Z][A-Za-z.\-']+(?:\s+[A-Z][A-Za-z.\-']+){1,3})",
            sup,
        )
        out["supervisor"] = (m2.group(1).strip() if m2 else sup)

    # ── Authors: handle several title-page layouts (labels, "Student N:", IDs, etc.) ──
    # Locate the "submitted / in partial fulfilment" line — the author block sits above it.
    submit_idx = None
    for i, ln in enumerate(clean):
        if re.search(r"(?i)(submitted|fulfil|a\s+report\b|in\s+part\b)", ln):
            submit_idx = i
            break

    out["authors"] = extract_authors(clean, submit_idx)

    # ── Academic year: explicit range, or a labelled single year ──
    m = re.search(r"(20\d{2})\s*[/\-–—]\s*(20\d{2})", text)
    if m:
        out["academic_year"] = f"{m.group(1)}-{m.group(2)}"
    else:
        m = re.search(r"(?i)academic\s+year\s*[:\-]?\s*(20\d{2})", text)
        if m:
            y = int(m.group(1))
            out["academic_year"] = f"{y}-{y + 1}"

    return out


@app.post("/extract-header")
async def extract_header(file: UploadFile = File(...)):
    """Extract title, authors, supervisor, and academic year for form auto-fill."""
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(status_code=400, detail="Only PDF files are accepted")

    content = await file.read()
    data = {"title": "", "authors": [], "year": "", "supervisor": "", "academic_year": ""}

    # ── 1. GROBID header (title / authors / year) ──
    try:
        r = requests.post(
            f"{GROBID_URL}/api/processHeaderDocument",
            files={"input": (file.filename, content, "application/pdf")},
            data={"consolidateHeader": "1"},
            timeout=(2, 60),
        )
        if r.status_code == 200:
            parsed = parse_grobid_header(r.text)
            for k, v in parsed.items():
                if v:
                    data[k] = v
    except Exception:
        pass

    # ── 2. PyMuPDF title-page parsing (more reliable than GROBID on the SIMAD layout) ──
    try:
        with tempfile.NamedTemporaryFile(suffix=".pdf", delete=False) as tmp:
            tmp.write(content)
            tmp_path = tmp.name
        doc = fitz.open(tmp_path)
        text = ""
        for p in range(min(8, len(doc))):
            text += doc[p].get_text() + "\n"
        title_hint = extract_title_by_font(doc)
        doc.close()
        os.unlink(tmp_path)

        tp = parse_title_page(text, title_hint=title_hint)

        # Prefer the title-page values; otherwise keep whatever GROBID found.
        if tp["title"]:
            data["title"] = tp["title"]
        # Always trust the line-based authors over GROBID (which splits names wrongly).
        data["authors"] = tp["authors"]
        if tp["supervisor"]:
            data["supervisor"] = tp["supervisor"]
        if tp["academic_year"]:
            data["academic_year"] = tp["academic_year"]
        # NOTE: no longer guess academic_year from GROBID's publication year —
        # that produced wrong values. Leave blank if not found in the document.
    except Exception:
        pass

    return JSONResponse(content=data)


@app.post("/quick-check")
async def quick_check(file: UploadFile = File(...)):
    """Fast duplicate check: GROBID header-only extraction + embedding."""
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(status_code=400, detail="Only PDF files are accepted")

    content = await file.read()

    abstract = ""
    try:
        response = requests.post(
            f"{GROBID_URL}/api/processHeaderDocument",
            files={"input": (file.filename, content, "application/pdf")},
            data={"consolidateHeader": "1"},
            timeout=(2, 60),
        )
        if response.status_code == 200:
            root = ET.fromstring(response.text)
            for path in [
                f".//{TEI_NS}abstract/{TEI_NS}p",
                f".//{TEI_NS}abstract/{TEI_NS}div/{TEI_NS}p",
                f".//{TEI_NS}abstract",
            ]:
                el = root.find(path)
                if el is not None:
                    text = get_element_text(el)
                    if text and len(text) > len(abstract):
                        abstract = text
    except Exception:
        pass

    if not abstract or len(abstract) < 50:
        try:
            pdf_abstract = extract_abstract_from_pdf(content)
            if pdf_abstract and len(pdf_abstract) > len(abstract):
                abstract = pdf_abstract
        except Exception:
            pass

    if not abstract or len(abstract) < 30:
        try:
            with tempfile.NamedTemporaryFile(suffix=".pdf", delete=False) as tmp:
                tmp.write(content)
                tmp_path = tmp.name
            doc = fitz.open(tmp_path)
            text = ""
            for p in range(min(3, len(doc))):
                text += doc[p].get_text() + "\n"
            doc.close()
            os.unlink(tmp_path)
            abstract = text[:1500]
        except Exception:
            pass

    if not abstract or len(abstract.strip()) < 10:
        raise HTTPException(status_code=400, detail="Could not extract any text from the PDF")

    embedding = embedding_model.encode(abstract).tolist()

    return JSONResponse(content={
        "abstract": abstract[:500],
        "embedding": embedding,
    })


@app.post("/check-duplicate")
async def check_duplicate(request: Request):
    """Quick duplicate check with text and embeddings."""
    body = await request.json()
    text = body.get("text", "")
    thesis_embeddings = body.get("embeddings", {})

    if not text or len(text.strip()) < 10:
        return JSONResponse(content={"embedding": [], "results": []})

    query_embedding = embedding_model.encode(text)
    results = []
    if thesis_embeddings:
        query_vec = query_embedding.reshape(1, -1)
        for thesis_id, embedding in thesis_embeddings.items():
            thesis_vec = np.array(embedding).reshape(1, -1)
            similarity = cosine_similarity(query_vec, thesis_vec)[0][0]
            results.append({
                "thesis_id": int(thesis_id),
                "similarity_score": round(float(similarity), 4),
            })
        results.sort(key=lambda x: x["similarity_score"], reverse=True)

    return JSONResponse(content={"embedding": query_embedding.tolist(), "results": results})


@app.post("/keywords")
async def extract_keywords(request: Request):
    """Extract keywords from text using KeyBERT."""
    body = await request.json()
    text = body.get("text", "")

    if not text or len(text.strip()) < 10:
        return JSONResponse(content={"keywords": []})

    try:
        kw = keyword_model.extract_keywords(
            text,
            keyphrase_ngram_range=(1, 3),
            stop_words="english",
            top_n=15,
            use_mmr=True,
            diversity=0.5,
        )
        keywords = [{"keyword": k, "relevance_score": round(float(s), 4)} for k, s in kw]
        return JSONResponse(content={"keywords": keywords})
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))


@app.post("/embed")
async def generate_embedding(request: Request):
    """Generate vector embedding for text."""
    body = await request.json()
    text = body.get("text", "")

    if not text or len(text.strip()) < 5:
        raise HTTPException(status_code=400, detail="Text is too short for embedding")

    try:
        embedding = embedding_model.encode(text).tolist()
        return JSONResponse(content={
            "embedding": embedding,
            "model_version": "all-MiniLM-L6-v2",
            "dimensions": len(embedding),
        })
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))


@app.post("/similarity")
async def calculate_similarity(request: Request):
    """Calculate cosine similarity between query and thesis embeddings."""
    body = await request.json()
    query_text = body.get("query", "")
    query_embedding_input = body.get("query_embedding", None)
    thesis_embeddings = body.get("embeddings", {})

    if not thesis_embeddings:
        return JSONResponse(content={"results": []})

    if query_embedding_input:
        query_embedding = np.array(query_embedding_input).reshape(1, -1)
    elif query_text:
        query_embedding = embedding_model.encode(query_text).reshape(1, -1)
    else:
        raise HTTPException(status_code=400, detail="Either query or query_embedding is required")

    results = []
    for thesis_id, embedding in thesis_embeddings.items():
        thesis_vec = np.array(embedding).reshape(1, -1)
        similarity = cosine_similarity(query_embedding, thesis_vec)[0][0]
        results.append({
            "thesis_id": int(thesis_id),
            "similarity_score": round(float(similarity), 4),
        })

    results.sort(key=lambda x: x["similarity_score"], reverse=True)
    return JSONResponse(content={"results": results})


@app.post("/toc")
async def extract_toc(file: UploadFile = File(...)):
    """Extract table of contents from PDF using PyMuPDF."""
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(status_code=400, detail="Only PDF files are accepted")

    content = await file.read()
    result = extract_toc_from_pdf(content)
    return JSONResponse(content=result)


# ══════════════════════════════════════════════════════════
# PASSAGE-LEVEL DEEP COMPARE (for "View Similarity")
#
# Matching is by shared 3-word phrases (shingles) of the actual TEXT — not by
# topic embeddings — so it flags genuinely similar / copied wording rather than
# two passages that merely discuss the same subject. Only the main body
# (Chapter One → last chapter) is compared; the front matter (title, approval,
# declaration, dedication, acknowledgements, abstract, table of contents) and
# the trailing reference list are excluded so boilerplate never counts as a
# match.
# ══════════════════════════════════════════════════════════
_CHAPTER_ONE = re.compile(r"chapter\s+(one|1|i)\b", re.IGNORECASE)
_REFERENCES = re.compile(r"^\s*(references|bibliography|works\s+cited)\s*$", re.IGNORECASE | re.MULTILINE)
_WORD = re.compile(r"[a-z0-9]+")


def _extract_pages(pdf_bytes: bytes):
    try:
        doc = fitz.open(stream=pdf_bytes, filetype="pdf")
    except Exception:
        return []
    pages = [(i + 1, doc[i].get_text() or "") for i in range(len(doc))]
    doc.close()
    return pages


def _find_body_start(pages):
    """Page index where Chapter One actually begins.

    Table-of-contents pages list "CHAPTER ONE ...... 1" with dotted leaders, so
    pages containing leader dots are skipped; the real chapter is where the
    heading is followed by actual prose. Returns 0 if no marker is found.
    """
    for idx, (_pno, text) in enumerate(pages):
        if "...." in text:                       # dotted leaders → table of contents
            continue
        m = _CHAPTER_ONE.search(text)
        if m:
            after = text[m.end(): m.end() + 400]
            if len(re.findall(r"[A-Za-z]{3,}", after)) >= 25:
                return idx
    return 0


def _find_body_end(pages, start):
    """Page index to stop at — drop a trailing References / Bibliography list so
    shared citations don't count as 'same text'. Returns len(pages) if none."""
    for idx in range(len(pages) - 1, start, -1):
        if _REFERENCES.search(pages[idx][1]):
            return idx
    return len(pages)


def _sentences(text: str):
    """Whole-sentence chunks (short fragments merged forward to >= 12 words)."""
    text = re.sub(r"\s+", " ", text).strip()
    out, buf = [], ""
    for part in re.split(r"(?<=[.!?])\s+", text):
        part = part.strip()
        if not part:
            continue
        buf = (buf + " " + part).strip() if buf else part
        if len(buf.split()) >= 12:
            out.append(buf)
            buf = ""
    if buf and len(buf.split()) >= 8:
        out.append(buf)
    return out


def chunk_pdf_text(pdf_bytes: bytes):
    """Sentence-level passages of the MAIN BODY only (Chapter One → last chapter).

    Returns a list of {"text", "page"} dicts.
    """
    pages = _extract_pages(pdf_bytes)
    if not pages:
        return []

    start = _find_body_start(pages)
    end = _find_body_end(pages, start)

    chunks = []
    for pno, text in pages[start:end]:
        for sentence in _sentences(text):
            # Skip lines that are mostly numbers / headings / dotted leaders.
            if len(re.sub(r"[^A-Za-z]", "", sentence)) < 40:
                continue
            chunks.append({"text": sentence, "page": pno})
    return chunks[:800]


def _ngrams(text: str, n: int = 3):
    """Set of n-word phrases (shingles) — the unit of 'same wording'."""
    words = _WORD.findall(text.lower())
    if len(words) < n:
        return {tuple(words)} if words else set()
    return {tuple(words[i:i + n]) for i in range(len(words) - n + 1)}


@app.post("/deep-compare")
async def deep_compare(
    query_file: UploadFile = File(...),
    target_file: UploadFile = File(...),
):
    """Find passages whose actual WORDING overlaps between two PDFs.

    For each sentence of the uploaded document the score is the proportion of
    its 3-word phrases that also appear in the existing thesis — i.e. "how much
    of this wording is the same". Pairs below the threshold (different wording,
    only the same topic) are dropped.
    """
    from collections import Counter

    for f in (query_file, target_file):
        if not f.filename.lower().endswith(".pdf"):
            raise HTTPException(status_code=400, detail="Only PDF files are accepted")

    query_chunks = chunk_pdf_text(await query_file.read())
    target_chunks = chunk_pdf_text(await target_file.read())

    if not query_chunks or not target_chunks:
        return JSONResponse(content={
            "overall_score": 0.0,
            "query_passages": 0,
            "matched_passages": 0,
            "matches": [],
            "message": "Could not extract chapter text from one of the documents.",
        })

    # Inverted index: 3-word phrase → target sentences that contain it.
    target_grams = [_ngrams(c["text"]) for c in target_chunks]
    inverted = {}
    for ti, grams in enumerate(target_grams):
        for g in grams:
            inverted.setdefault(g, []).append(ti)

    threshold = 0.20   # >= 20% of the sentence's 3-word phrases shared
    min_shared = 3     # and at least a few phrases (ignore coincidental fragments)

    matches = []
    best_scores = []
    for qc in query_chunks:
        qg = _ngrams(qc["text"])
        if not qg:
            best_scores.append(0.0)
            continue
        counts = Counter()
        for g in qg:
            for ti in inverted.get(g, ()):  # noqa: B007
                counts[ti] += 1
        if not counts:
            best_scores.append(0.0)
            continue
        best_ti, best_inter = counts.most_common(1)[0]
        containment = best_inter / len(qg)
        best_scores.append(containment)
        if containment >= threshold and best_inter >= min_shared:
            tc = target_chunks[best_ti]
            matches.append({
                "score": round(containment, 4),
                "query_text": qc["text"][:600],
                "query_page": qc["page"],
                "match_text": tc["text"][:600],
                "match_page": tc["page"],
            })

    matches.sort(key=lambda m: m["score"], reverse=True)
    matches = matches[:25]

    # Overall = average best-phrase overlap across EVERY body sentence of the
    # uploaded document: how much of the document's wording is shared.
    overall = float(np.mean(best_scores)) if best_scores else 0.0

    return JSONResponse(content={
        "overall_score": round(overall, 4),
        "query_passages": len(query_chunks),
        "matched_passages": len(matches),
        "matches": matches,
    })


if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8001)
