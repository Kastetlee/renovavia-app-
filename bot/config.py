from __future__ import annotations

import os
from dotenv import load_dotenv

load_dotenv(os.path.join(os.path.dirname(__file__), ".env"))

BOT_TOKEN = os.getenv("BOT_TOKEN", "")
SITE_URL = os.getenv("SITE_URL", "https://renovavia.ru")
SUPPORT_EMAIL = os.getenv("SUPPORT_EMAIL", "support@renovavia.ru")
TELEGRAM_SUPPORT = os.getenv("TELEGRAM_SUPPORT", "@renovavia")

_raw_admin = os.getenv("ADMIN_IDS", "")
ADMIN_IDS: set[int] = set()
if _raw_admin:
    for part in _raw_admin.split(","):
        part = part.strip()
        if part.isdigit():
            ADMIN_IDS.add(int(part))
