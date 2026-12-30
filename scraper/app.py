import asyncio
import logging
from typing import Any, Dict, List, Literal, Optional

from fastapi import FastAPI
from pydantic import BaseModel, Field

from base_scraper import scrape_web_page
from llm_extractor import extract_scholarships_from_text
from ssrf_guard import UnsafeUrlError, validate_public_url

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
)

app = FastAPI(title="Beasiswa Checker Scraper Sidecar", version="1.0.0")


class ScrapeRequest(BaseModel):
    url: str = Field(..., min_length=1, max_length=2048)


class ExtractRequest(BaseModel):
    text: str = Field(..., min_length=1, max_length=20000)
    source_name: str = Field(default="manual_paste", max_length=200)


class ScraperResponse(BaseModel):
    status: Literal["SUCCESS", "EMPTY", "FAILED"]
    source_name: str
    items: List[Dict[str, Any]] = Field(default_factory=list)
    error: Optional[str] = None


@app.get("/health")
def health_check() -> Dict[str, str]:
    return {"status": "ok"}


@app.post("/scrape", response_model=ScraperResponse)
async def scrape_endpoint(payload: ScrapeRequest) -> ScraperResponse:
    try:
        clean_url = validate_public_url(payload.url)
    except UnsafeUrlError as exc:
        return ScraperResponse(
            status="FAILED",
            source_name=payload.url[:200],
            items=[],
            error=str(exc),
        )

    scrape_res = await scrape_web_page(clean_url)
    if not scrape_res["success"]:
        return ScraperResponse(
            status="FAILED",
            source_name=clean_url[:200],
            items=[],
            error=scrape_res.get("error") or "Gagal mengambil halaman web.",
        )

    items = await asyncio.to_thread(
        extract_scholarships_from_text,
        scrape_res.get("inner_text", ""),
        scrape_res.get("url", clean_url),
    )
    if not items:
        return ScraperResponse(
            status="EMPTY",
            source_name=scrape_res.get("url", clean_url)[:200],
            items=[],
            error="Tidak ada data beasiswa yang terdeteksi dari halaman tersebut.",
        )

    return ScraperResponse(
        status="SUCCESS",
        source_name=scrape_res.get("url", clean_url)[:200],
        items=items,
        error=None,
    )


@app.post("/extract", response_model=ScraperResponse)
def extract_endpoint(payload: ExtractRequest) -> ScraperResponse:
    items = extract_scholarships_from_text(payload.text, source_url="")
    if not items:
        return ScraperResponse(
            status="EMPTY",
            source_name=payload.source_name,
            items=[],
            error="Tidak ada data beasiswa yang terdeteksi dari teks.",
        )

    return ScraperResponse(
        status="SUCCESS",
        source_name=payload.source_name,
        items=items,
        error=None,
    )
