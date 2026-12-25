import logging
import os
from typing import Optional

import httpx
from dotenv import load_dotenv

load_dotenv()
logger = logging.getLogger(__name__)


def _call_deepseek(prompt: str, system_instruction: str) -> Optional[str]:
    api_key = os.getenv("DEEPSEEK_API_KEY", "").strip()
    if not api_key or api_key == "your_deepseek_api_key_here":
        return None

    base_url = os.getenv("DEEPSEEK_BASE_URL", "https://api.deepseek.com").strip()
    model = os.getenv("DEEPSEEK_MODEL", "deepseek-chat").strip() or "deepseek-chat"

    messages = []
    if system_instruction:
        messages.append({"role": "system", "content": system_instruction})
    messages.append({"role": "user", "content": prompt})

    try:
        with httpx.Client(timeout=20.0) as client:
            resp = client.post(
                f"{base_url.rstrip('/')}/chat/completions",
                json={"model": model, "messages": messages, "temperature": 0.2},
                headers={
                    "Authorization": f"Bearer {api_key}",
                    "Content-Type": "application/json",
                },
            )
            if resp.status_code == 200:
                data = resp.json()
                return data["choices"][0]["message"]["content"]
            logger.warning("DeepSeek API status %s: %s", resp.status_code, resp.text[:200])
    except Exception as err:
        logger.warning("DeepSeek API error/timeout: %s", err)

    return None


def _call_gemini(prompt: str, system_instruction: str) -> Optional[str]:
    api_key = os.getenv("GEMINI_API_KEY", "").strip()
    if not api_key or api_key == "your_google_gemini_api_key_here":
        return None

    model = os.getenv("GEMINI_MODEL", "gemini-2.5-flash").strip() or "gemini-2.5-flash"
    full_prompt = f"{system_instruction}\n\n{prompt}" if system_instruction else prompt

    try:
        from google import genai

        client = genai.Client(api_key=api_key)
        response = client.models.generate_content(model=model, contents=full_prompt)
        if response and response.text:
            return response.text
    except Exception as err:
        logger.warning("Gemini API error: %s", err)

    return None


def generate_llm_text(prompt: str, system_instruction: str = "") -> Optional[str]:
    """
    Generate completion text using configured AI_PROVIDER (gemini | deepseek | auto).
    Returns None if no valid API key is configured or calls fail.
    """
    provider = os.getenv("AI_PROVIDER", "gemini").strip().lower()

    if provider == "deepseek":
        return _call_deepseek(prompt, system_instruction) or _call_gemini(prompt, system_instruction)
    if provider == "gemini":
        return _call_gemini(prompt, system_instruction) or _call_deepseek(prompt, system_instruction)

    return _call_gemini(prompt, system_instruction) or _call_deepseek(prompt, system_instruction)
