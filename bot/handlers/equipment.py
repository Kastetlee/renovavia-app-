from __future__ import annotations

from aiogram import Router, F
from aiogram.types import Message, CallbackQuery
from aiogram.filters import Command

from data.answers import MEDICAL_DISCLAIMER
from kb.inline import main_menu_kb

router = Router()


@router.message(Command("equipment"))
async def cmd_equipment(message: Message):
    await message.answer(_equipment_text(), reply_markup=main_menu_kb())


@router.callback_query(F.data == "cmd_equipment")
async def callback_equipment(callback: CallbackQuery):
    await callback.answer()
    await callback.message.edit_text(_equipment_text(), reply_markup=main_menu_kb())


def _equipment_text() -> str:
    return (
        f"{MEDICAL_DISCLAIMER}\n\n"
        "\U0001f6e0\ufe0f \u041a\u0430\u0442\u0430\u043b\u043e\u0433 \u043e\u0431\u043e\u0440\u0443\u0434\u043e\u0432\u0430\u043d\u0438\u044f RenovaVia:\n\n"
        "\u2022 \u0422\u0440\u0435\u043d\u0430\u0436\u0451\u0440\u044b \u0434\u043b\u044f \u0440\u0443\u043a \u0438 \u043d\u043e\u0433\n"
        "\u2022 \u041c\u0430\u0441\u0441\u0430\u0436\u0451\u0440\u044b \u0438 \u0444\u0438\u0437\u0438\u043e\u0442\u0435\u0440\u0430\u043f\u0438\u044f\n"
        "\u2022 \u0421\u0440\u0435\u0434\u0441\u0442\u0432\u0430 \u0430\u0434\u0430\u043f\u0442\u0430\u0446\u0438\u0438\n"
        "\u2022 \u0425\u043e\u0434\u0443\u043d\u043a\u0438, \u0442\u0440\u043e\u0441\u0442\u0438, \u043e\u0440\u0442\u0435\u0437\u044b\n"
        "\u2022 \u0422\u043e\u043d\u043e\u043c\u0435\u0442\u0440\u044b, \u043f\u0443\u043b\u044c\u0441\u043e\u043a\u0441\u0438\u043c\u0435\u0442\u0440\u044b, \u0431\u0440\u0430\u0441\u043b\u0435\u0442\u044b\n\n"
        "\u26a0\ufe0f \u041f\u0435\u0440\u0435\u0434 \u043f\u043e\u043a\u0443\u043f\u043a\u043e\u0439 \u043e\u0431\u0441\u0443\u0434\u0438\u0442\u0435 \u0441 \u0432\u0440\u0430\u0447\u043e\u043c.\n\n"
        "\U0001f49b \u0427\u0430\u0441\u0442\u044c \u0434\u043e\u0445\u043e\u0434\u0430 \u0438\u0434\u0451\u0442 \u0432 \u0444\u043e\u043d\u0434 \u00ab\u0414\u0435\u0442\u044f\u043c\u00bb.\n\n"
        "\U0001f517 renovavia.ru/equipment"
    )
