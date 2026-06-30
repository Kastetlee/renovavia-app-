from __future__ import annotations

from aiogram import Router, F
from aiogram.types import Message, CallbackQuery
from aiogram.filters import Command

from config import TELEGRAM_SUPPORT
from kb.inline import main_menu_kb

router = Router()


@router.message(Command("doctor"))
async def cmd_doctor(message: Message):
    await message.answer(_doctor_text(), reply_markup=main_menu_kb())


@router.callback_query(F.data == "cmd_doctor")
async def callback_doctor(callback: CallbackQuery):
    await callback.answer()
    await callback.message.edit_text(_doctor_text(), reply_markup=main_menu_kb())


def _doctor_text() -> str:
    return (
        "\U0001f469\u200d\u2695\ufe0f \u0421\u0432\u044f\u0437\u044c \u0441 \u0432\u0440\u0430\u0447\u043e\u043c\n\n"
        "\U0001f4b0 \u041a\u043e\u043d\u0441\u0443\u043b\u044c\u0442\u0430\u0446\u0438\u044f \u043d\u0435\u0432\u0440\u043e\u043b\u043e\u0433\u0430: 1 000\u20bd/\u0440\u0430\u0437\u043e\u0432\u0430\u044f (50/50 \u0441 \u0432\u0440\u0430\u0447\u043e\u043c)\n\n"
        "\u26a0\ufe0f \u0412\u0440\u0430\u0447 \u043a\u043e\u043d\u0441\u0443\u043b\u044c\u0442\u0438\u0440\u0443\u0435\u0442 (\u043e\u0442\u0432\u0435\u0447\u0430\u0435\u0442 \u043d\u0430 \u0432\u043e\u043f\u0440\u043e\u0441\u044b), \u041d\u0415 \u043d\u0430\u0437\u043d\u0430\u0447\u0430\u0435\u0442 \u043f\u0440\u043e\u0433\u0440\u0430\u043c\u043c\u044b.\n\n"
        "\U0001f4dd \u0414\u043b\u044f \u0437\u0430\u043f\u0438\u0441\u0438:\n"
        f"\u2022 Telegram: {TELEGRAM_SUPPORT}\n"
        "\u2022 Email: partnership@renovavia.ru\n\n"
        "\U0001f3e5 \u0414\u043b\u044f \u043a\u043b\u0438\u043d\u0438\u043a (B2B):\n"
        "\u2022 30 000\u20bd/\u043c\u0435\u0441 \u2014 \u0434\u0430\u0448\u0431\u043e\u0440\u0434, \u0432\u0441\u0435 \u043f\u0430\u0446\u0438\u0435\u043d\u0442\u044b, \u0438\u043d\u0442\u0435\u0433\u0440\u0430\u0446\u0438\u044f\n\n"
        "renovavia.ru/doctors"
    )
