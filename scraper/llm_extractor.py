import hashlib
import json
import logging
import re
from typing import Any, Dict, List, Optional

from ai_client import generate_llm_text
from ssrf_guard import strip_tracking_params

logger = logging.getLogger(__name__)

VALID_FUNDING_TYPES = {"FULLY_FUNDED", "PARTIAL", "TUITION_ONLY"}


def _slugify(value: str, max_len: int = 48) -> str:
    slug = re.sub(r"[^a-z0-9]+", "-", value.lower()).strip("-")
    slug = slug[:max_len].strip("-")
    return slug or "beasiswa"


def build_deterministic_slug(name: str, source_url: str = "", provider: str = "") -> str:
    clean_url = strip_tracking_params(source_url) if source_url else ""
    hash_basis = clean_url if clean_url else f"{name.strip().lower()}|{provider.strip().lower()}"
    digest = hashlib.sha1(hash_basis.encode("utf-8")).hexdigest()[:8]
    return f"{_slugify(name)}-{digest}"


def _normalize_funding_type(raw: Any) -> str:
    val = str(raw or "").strip().upper().replace(" ", "_")
    if val in VALID_FUNDING_TYPES:
        return val
    if "TUITION" in val:
        return "TUITION_ONLY"
    if "PARTIAL" in val:
        return "PARTIAL"
    return "FULLY_FUNDED"


def _normalize_float(val: Any, min_v: float, max_v: float) -> Optional[float]:
    if val is None or val == "":
        return None
    try:
        num = float(val)
        if min_v <= num <= max_v:
            return round(num, 2)
    except (TypeError, ValueError):
        pass
    return None


def _normalize_int(val: Any, min_v: int, max_v: int) -> Optional[int]:
    if val is None or val == "":
        return None
    try:
        num = int(float(val))
        if min_v <= num <= max_v:
            return num
    except (TypeError, ValueError):
        pass
    return None


def _normalize_str_list(val: Any, default: List[str], uppercase: bool = False) -> List[str]:
    if not isinstance(val, list):
        return default
    cleaned = []
    for item in val:
        text = str(item).strip()
        if text:
            cleaned.append(text.upper() if uppercase else text)
    return cleaned or default


def _normalize_deadline(val: Any) -> Optional[str]:
    if not val:
        return None
    text = str(val).strip()
    if re.fullmatch(r"\d{4}-\d{2}-\d{2}", text):
        return text
    return None


def normalize_scholarship_item(raw: Dict[str, Any], source_url: str = "") -> Optional[Dict[str, Any]]:
    """Normalize extracted item into the Laravel `scholarships` MySQL contract."""
    name = str(raw.get("name") or "").strip()
    if len(name) < 3:
        return None

    provider = str(raw.get("provider") or "Penyelenggara Tidak Diketahui").strip()
    item_url = str(raw.get("source_url") or source_url or "").strip()
    clean_url = strip_tracking_params(item_url)[:500] if item_url else None

    countries_raw = raw.get("eligible_countries") or raw.get("target_countries")
    min_gpa = _normalize_float(raw.get("min_gpa"), 0.0, 4.0)
    min_exp = _normalize_int(raw.get("min_work_exp_years"), 0, 50)

    return {
        "slug": build_deterministic_slug(name, clean_url or "", provider),
        "source_url": clean_url,
        "name": name[:200],
        "provider": provider[:200],
        "funding_type": _normalize_funding_type(raw.get("funding_type")),
        "target_degrees": _normalize_str_list(raw.get("target_degrees"), ["S2"], uppercase=True),
        "eligible_countries": _normalize_str_list(countries_raw, ["Global"]),
        "max_age": _normalize_int(raw.get("max_age"), 15, 99),
        "min_gpa": min_gpa if min_gpa is not None else 0.0,
        "min_ielts": _normalize_float(raw.get("min_ielts"), 0.0, 9.0),
        "min_toefl_ibt": _normalize_int(raw.get("min_toefl_ibt"), 0, 120),
        "min_toefl_itp": _normalize_int(raw.get("min_toefl_itp"), 310, 677),
        "min_duolingo": _normalize_int(raw.get("min_duolingo"), 10, 160),
        "min_toeic": _normalize_int(raw.get("min_toeic"), 10, 990),
        "min_work_exp_years": min_exp if min_exp is not None else 0,
        "requires_leadership": bool(raw.get("requires_leadership", False)),
        "requires_publications": bool(raw.get("requires_publications", False)),
        "priority_fields": _normalize_str_list(raw.get("priority_fields"), []),
        "deadline_date": _normalize_deadline(raw.get("deadline_date")),
        "description": str(raw.get("description") or "").strip(),
    }


def extract_scholarships_from_text(page_text: str, source_url: str = "") -> List[Dict[str, Any]]:
    """
    Extract structured scholarship objects matching the MySQL `scholarships` schema.
    Uses configured LLM (Gemini/DeepSeek) and falls back to regex parsing.
    """
    clean_source = strip_tracking_params(source_url) if source_url else ""

    sys_inst = "Ekstrak data beasiswa dari teks menjadi JSON array valid tanpa markdown."
    prompt = (
        "Ekstrak informasi beasiswa dari teks berikut menjadi format JSON array murni.\n"
        "Setiap objek wajib memakai field persis seperti ini:\n"
        "- name: string (Nama Resmi Beasiswa)\n"
        "- provider: string (Penyelenggara / Kementerian / Yayasan)\n"
        "- funding_type: salah satu dari 'FULLY_FUNDED', 'PARTIAL', atau 'TUITION_ONLY'\n"
        "- target_degrees: array string dari ['S1', 'S2', 'S3']\n"
        "- eligible_countries: array string negara tujuan, misal ['UK', 'Australia'] atau ['Global']\n"
        "- max_age: integer atau null\n"
        "- min_gpa: float (0.0-4.0), default 0.0\n"
        "- min_ielts: float (0.0-9.0) atau null\n"
        "- min_toefl_ibt: integer (0-120) atau null\n"
        "- min_toefl_itp: integer (310-677) atau null\n"
        "- min_duolingo: integer (10-160) atau null\n"
        "- min_toeic: integer (10-990) atau null\n"
        "- min_work_exp_years: integer (default 0)\n"
        "- requires_leadership: boolean (default false)\n"
        "- requires_publications: boolean (default false)\n"
        "- priority_fields: array string bidang prioritas atau []\n"
        "- deadline_date: string 'YYYY-MM-DD' atau null\n"
        "- description: ringkasan singkat Bahasa Indonesia\n\n"
        f"Teks Sumber:\n{page_text[:10000]}"
    )

    res_text = generate_llm_text(prompt, system_instruction=sys_inst)
    if res_text:
        try:
            raw_text = res_text.strip()
            if raw_text.startswith("```"):
                raw_text = re.sub(r"^```(?:json)?\s*", "", raw_text)
                raw_text = re.sub(r"\s*```$", "", raw_text)

            parsed = json.loads(raw_text)
            candidates = parsed if isinstance(parsed, list) else ([parsed] if isinstance(parsed, dict) else [])
            normalized = [
                item
                for raw_item in candidates
                if isinstance(raw_item, dict)
                and (item := normalize_scholarship_item(raw_item, clean_source)) is not None
            ]
            if normalized:
                return normalized
        except Exception as err:
            logger.info("LLM JSON parser gagal (%s), menggunakan regex fallback.", err)

    return fallback_regex_extractor(page_text, clean_source)


def fallback_regex_extractor(page_text: str, source_url: str = "") -> List[Dict[str, Any]]:
    """Rule-based regex fallback extractor when LLM is unavailable or returns invalid JSON."""
    clean_source = strip_tracking_params(source_url) if source_url else ""
    results: List[Dict[str, Any]] = []
    seen_names: set[str] = set()

    lower_text = page_text.lower()
    degrees = [deg for deg in ("S1", "S2", "S3") if deg.lower() in lower_text]
    if not degrees:
        if "master" in lower_text or "magister" in lower_text:
            degrees.append("S2")
        if "phd" in lower_text or "doktor" in lower_text:
            degrees.append("S3")
        if "undergraduate" in lower_text or "sarjana" in lower_text:
            degrees.append("S1")
    if not degrees:
        degrees = ["S2"]

    funding_type = "PARTIAL" if "partial" in lower_text else "FULLY_FUNDED"

    gpa_match = re.search(r"(?:ipk|gpa)\s*(?:min(?:imal)?|>=|:)?\s*([0-3]\.\d{1,2}|4\.0{1,2})", lower_text)
    min_gpa = float(gpa_match.group(1)) if gpa_match else 0.0

    ielts_match = re.search(r"ielts\s*(?:min(?:imal)?|>=|:)?\s*([4-8](?:\.[05])?|9\.0)", lower_text)
    min_ielts = float(ielts_match.group(1)) if ielts_match else None

    deadline_match = re.search(r"\b(20\d{2}-\d{2}-\d{2})\b", page_text)
    deadline_date = deadline_match.group(1) if deadline_match else None

    for line in page_text.splitlines():
        if "beasiswa" not in line.lower() and "scholarship" not in line.lower():
            continue
        clean_title = re.sub(r"[^\w\s\-()&/]", "", line).strip()[:120]
        if len(clean_title) < 8 or len(clean_title.split()) < 2 or clean_title.lower() in seen_names:
            continue

        seen_names.add(clean_title.lower())
        normalized = normalize_scholarship_item(
            {
                "name": clean_title,
                "provider": "Penyelenggara Terdeteksi",
                "funding_type": funding_type,
                "target_degrees": degrees,
                "eligible_countries": ["Global"] if "international" in lower_text else ["Indonesia"],
                "min_gpa": min_gpa,
                "min_ielts": min_ielts,
                "min_work_exp_years": 0,
                "requires_leadership": "leadership" in lower_text or "kepemimpinan" in lower_text,
                "requires_publications": "publication" in lower_text or "publikasi" in lower_text,
                "priority_fields": [],
                "deadline_date": deadline_date,
                "description": f"Data beasiswa terdeteksi otomatis dari {clean_source or 'teks pengumuman'}.",
            },
            clean_source,
        )
        if normalized:
            results.append(normalized)
        if len(results) >= 3:
            break

    return results
