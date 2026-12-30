import logging
import urllib.robotparser
from typing import Dict
from urllib.parse import urlparse

import httpx

logger = logging.getLogger(__name__)

_robots_cache: Dict[str, urllib.robotparser.RobotFileParser] = {}


def get_domain_robots_parser(url: str) -> urllib.robotparser.RobotFileParser:
    """Fetch and parse robots.txt for a given target domain with a 5s timeout."""
    parsed = urlparse(url)
    domain = f"{parsed.scheme}://{parsed.netloc}"

    if domain in _robots_cache:
        return _robots_cache[domain]

    robots_url = f"{domain}/robots.txt"
    parser = urllib.robotparser.RobotFileParser()
    parser.set_url(robots_url)

    try:
        resp = httpx.get(robots_url, timeout=5.0, follow_redirects=False)
        if resp.status_code == 200:
            parser.parse(resp.text.splitlines())
        else:
            parser.allow_all = True
    except Exception as err:
        logger.info("robots.txt tidak ditemukan untuk %s (%s). Izin default.", domain, err)
        parser.allow_all = True

    _robots_cache[domain] = parser
    return parser


def is_allowed(target_url: str, user_agent: str = "*") -> bool:
    """Check if scraping target_url is allowed by robots.txt politeness rules."""
    try:
        parser = get_domain_robots_parser(target_url)
        allowed = parser.can_fetch(user_agent, target_url)
        return allowed if allowed is not None else True
    except Exception:
        return True


def get_crawl_delay(target_url: str, user_agent: str = "*") -> float:
    """Retrieve recommended crawl delay (seconds) from robots.txt or default to 1.0s."""
    try:
        parser = get_domain_robots_parser(target_url)
        delay = parser.crawl_delay(user_agent)
        return float(delay) if delay else 1.0
    except Exception:
        return 1.0
