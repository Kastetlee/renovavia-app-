from __future__ import annotations

import asyncio
import logging
import sys

from aiogram import Bot, Dispatcher
from aiogram.client.default import DefaultBotProperties
from aiogram.client.session.aiohttp import AiohttpSession
from aiogram.enums import ParseMode
from aiogram.exceptions import TelegramBadRequest
from aiogram.fsm.storage.memory import MemoryStorage

from config import BOT_TOKEN
from handlers import start, help_cmd, ask, exercises, progress, remind, doctor, equipment, charity, admin, chat_agent
from middleware import RateLimitMiddleware
import state as st

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
)
log = logging.getLogger(__name__)


async def main():
    if not BOT_TOKEN:
        print("ERROR: BOT_TOKEN not set. Create .env from .env.example")
        sys.exit(1)

    st.load()

    import os
    chat_id_str = os.getenv("CHAT_ID", "")
    if not chat_id_str.isdigit() or int(chat_id_str) == 0:
        log.warning("CHAT_ID not set or 0 — bot will respond in ALL groups!")

    session = AiohttpSession()

    bot = Bot(
        token=BOT_TOKEN,
        session=session,
        default=DefaultBotProperties(parse_mode=ParseMode.HTML),
    )
    dp = Dispatcher(storage=MemoryStorage())
    dp.message.middleware(RateLimitMiddleware())
    dp.callback_query.middleware(RateLimitMiddleware())

    dp.include_router(admin.router)
    dp.include_router(start.router)
    dp.include_router(help_cmd.router)
    dp.include_router(ask.router)
    dp.include_router(exercises.router)
    dp.include_router(progress.router)
    dp.include_router(remind.router)
    dp.include_router(doctor.router)
    dp.include_router(equipment.router)
    dp.include_router(charity.router)
    dp.include_router(chat_agent.router)

    @dp.error()
    async def on_error(event):
        exception = event.exception
        if isinstance(exception, TelegramBadRequest) and "message is not modified" in str(exception).lower():
            return
        log.error("Unhandled error: %s", exception, exc_info=exception)

    log.info("RenovaVia bot starting...")
    me = await bot.get_me()
    log.info("Connected as @%s", me.username)
    try:
        await dp.start_polling(bot)
    finally:
        try:
            await bot.session.close()
        except Exception:
            pass


if __name__ == "__main__":
    asyncio.run(main())
