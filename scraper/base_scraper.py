import asyncio
import logging
from typing import Any, Dict

from playwright.async_api import Route, async_playwright

from robots_guard import get_crawl_delay, is_allowed
from ssrf_guard import UnsafeUrlError, validate_public_url

logger = logging.getLogger(__name__)

USER_AGENT = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) "
    "AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
)


async def scrape_web_page(
    url: str,
    wait_until: str = "domcontentloaded",
) -> Dict[str, Any]:
    """
    Fetch a public web page using headless Playwright Chromium.
    Enforces SSRF validation (initial URL + redirects) and robots.txt politeness.
    """
    try:
        clean_url = validate_public_url(url)
    except UnsafeUrlError as err:
        logger.warning("URL diblokir SSRF guard (%s): %s", url, err)
        return {
            "url": url,
            "title": "",
            "raw_html": "",
            "inner_text": "",
            "success": False,
            "error": str(err),
        }

    if not await asyncio.to_thread(is_allowed, clean_url):
        logger.warning("Target URL dilarang robots.txt: %s", clean_url)
        return {
            "url": clean_url,
            "title": "Disallowed by robots.txt",
            "raw_html": "",
            "inner_text": "",
            "success": False,
            "error": "Disallowed by robots.txt",
        }

    delay = await asyncio.to_thread(get_crawl_delay, clean_url)
    if delay > 0:
        await asyncio.sleep(min(delay, 2.0))

    try:
        async with async_playwright() as p:
            browser = await p.chromium.launch(headless=True)
            context = await browser.new_context(user_agent=USER_AGENT)
            page = await context.new_page()

            blocked_redirect_error: list[str] = []

            async def _guard_route(route: Route) -> None:
                if route.request.resource_type in {"image", "font", "media"}:
                    await route.abort()
                    return
                req_url = route.request.url
                if req_url.startswith(("data:", "blob:", "about:")):
                    await route.continue_()
                    return
                try:
                    validate_public_url(req_url)
                except UnsafeUrlError as exc:
                    if route.request.is_navigation_request():
                        blocked_redirect_error.append(str(exc))
                    await route.abort()
                    return
                await route.continue_()

            await page.route("**/*", _guard_route)
            await page.goto(clean_url, wait_until=wait_until, timeout=30000)

            final_url = validate_public_url(page.url)
            if blocked_redirect_error:
                raise UnsafeUrlError(blocked_redirect_error[0])

            title = await page.title()
            inner_text = await page.evaluate("() => document.body ? document.body.innerText : ''")
            raw_html = await page.content()

            await browser.close()

            return {
                "url": final_url,
                "title": title,
                "raw_html": raw_html,
                "inner_text": (inner_text or "")[:15000],
                "success": True,
                "error": "",
            }
    except UnsafeUrlError as err:
        logger.warning("Redirect diblokir SSRF guard (%s): %s", clean_url, err)
        return {
            "url": clean_url,
            "title": "",
            "raw_html": "",
            "inner_text": "",
            "success": False,
            "error": str(err),
        }
    except Exception as err:
        logger.error("Gagal scraping %s: %s", clean_url, err)
        return {
            "url": clean_url,
            "title": "",
            "raw_html": "",
            "inner_text": "",
            "success": False,
            "error": str(err),
        }
