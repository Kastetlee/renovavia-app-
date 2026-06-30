from __future__ import annotations

import time
import logging

from aiogram import BaseMiddleware
from aiogram.types import Message, CallbackQuery

log = logging.getLogger(__name__)

_RATE_LIMITS: dict[int, list[float]] = {}
MAX_MESSAGES_PER_MINUTE = 20
MAX_PROGRESS_PER_HOUR = 12
_CLEANUP_INTERVAL = 600
_last_cleanup = 0.0


class RateLimitMiddleware(BaseMiddleware):
    async def __call__(self, handler, event, data):
        uid = None
        if isinstance(event, Message) and event.from_user:
            uid = event.from_user.id
        elif isinstance(event, CallbackQuery) and event.from_user:
            uid = event.from_user.id

        if uid is None:
            return await handler(event, data)

        now = time.time()
        global _last_cleanup
        if now - _last_cleanup > _CLEANUP_INTERVAL:
            cutoff = now - 120
            stale = [uid for uid, h in _RATE_LIMITS.items() if not h or h[-1] < cutoff]
            for stale_uid in stale:
                del _RATE_LIMITS[stale_uid]
            _last_cleanup = now

        history = _RATE_LIMITS.setdefault(uid, [])

        history = [t for t in history if now - t < 60]

        if len(history) >= MAX_MESSAGES_PER_MINUTE:
            if isinstance(event, Message):
                await event.answer("\u26a0\ufe0f \u0421\u043b\u0438\u0448\u043a\u043e\u043c \u043c\u043d\u043e\u0433\u043e \u0437\u0430\u043f\u0440\u043e\u0441\u043e\u0432. \u041f\u043e\u0434\u043e\u0436\u0434\u0438\u0442\u0435 \u043c\u0438\u043d\u0443\u0442\u0443.")
            elif isinstance(event, CallbackQuery):
                await event.answer("\u0421\u043b\u0438\u0448\u043a\u043e\u043c \u043c\u043d\u043e\u0433\u043e \u0437\u0430\u043f\u0440\u043e\u0441\u043e\u0432", show_alert=True)
            log.warning("Rate limit hit for uid=%d: %d/min", uid, len(history))
            _RATE_LIMITS[uid] = history
            return

        history.append(now)
        _RATE_LIMITS[uid] = history

        return await handler(event, data)
