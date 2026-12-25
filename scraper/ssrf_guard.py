import ipaddress
import socket
from urllib.parse import parse_qsl, urlencode, urlparse, urlunparse

TRACKING_PARAMS = {"fbclid", "ref", "gclid", "mc_cid", "mc_eid"}


class UnsafeUrlError(ValueError):
    """Raised when a URL fails SSRF or scheme validation."""


def strip_tracking_params(url: str) -> str:
    """Remove common tracking query parameters (utm_*, fbclid, ref, etc.)."""
    parsed = urlparse(url.strip())
    filtered_query = [
        (k, v)
        for k, v in parse_qsl(parsed.query, keep_blank_values=True)
        if not k.lower().startswith("utm_") and k.lower() not in TRACKING_PARAMS
    ]
    clean_query = urlencode(filtered_query, doseq=True)
    return urlunparse(parsed._replace(query=clean_query, fragment=""))


def _is_public_ip(ip_str: str) -> bool:
    ip_obj = ipaddress.ip_address(ip_str)
    return (
        ip_obj.is_global
        and not ip_obj.is_private
        and not ip_obj.is_loopback
        and not ip_obj.is_link_local
        and not ip_obj.is_multicast
        and not ip_obj.is_reserved
        and not ip_obj.is_unspecified
    )


def validate_public_url(url: str) -> str:
    """
    Validate that URL uses http/https and resolves strictly to public IP addresses.
    Returns cleaned URL without tracking query parameters.
    """
    if not url or not isinstance(url, str):
        raise UnsafeUrlError("URL tidak boleh kosong.")

    parsed = urlparse(url.strip())
    if parsed.scheme.lower() not in {"http", "https"}:
        raise UnsafeUrlError("Skema URL harus http atau https.")

    hostname = parsed.hostname
    if not hostname:
        raise UnsafeUrlError("Hostname URL tidak valid.")

    if hostname.lower() in {"localhost", "localhost.localdomain"}:
        raise UnsafeUrlError("Akses ke localhost ditolak.")

    try:
        addr_infos = socket.getaddrinfo(hostname, None, proto=socket.IPPROTO_TCP)
    except socket.gaierror as exc:
        raise UnsafeUrlError(f"Gagal melakukan resolusi DNS untuk {hostname}: {exc}") from exc

    if not addr_infos:
        raise UnsafeUrlError(f"Tidak ada alamat IP yang ditemukan untuk {hostname}.")

    for info in addr_infos:
        ip_str = info[4][0]
        if not _is_public_ip(ip_str):
            raise UnsafeUrlError(
                f"Akses ke IP non-publik ({ip_str}) ditolak oleh SSRF guard."
            )

    return strip_tracking_params(url)
