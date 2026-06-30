from __future__ import annotations

import html

from aiogram import Router, F
from aiogram.types import Message, CallbackQuery
from aiogram.filters import Command

from data.exercises import get_exercise_of_the_day
from data.answers import MEDICAL_DISCLAIMER
import state as st
from kb.inline import exercises_kb

router = Router()


@router.message(Command("exercises"))
async def cmd_exercises(message: Message):
    await _send_exercise(message)


@router.callback_query(F.data == "cmd_exercises")
async def callback_exercises(callback: CallbackQuery):
    await callback.answer()
    role = st.get_role(callback.from_user.id) if callback.from_user else "patient"
    role = role or "patient"
    ex = get_exercise_of_the_day(role)
    text = _format_exercise(ex)
    await callback.message.edit_text(text, reply_markup=exercises_kb())


async def _send_exercise(message: Message):
    role = st.get_role(message.from_user.id) if message.from_user else "patient"
    role = role or "patient"
    ex = get_exercise_of_the_day(role)
    text = _format_exercise(ex)
    await message.answer(text, reply_markup=exercises_kb())


def _format_exercise(ex: dict) -> str:
    return (
        f"{MEDICAL_DISCLAIMER}\n\n"
        f"\U0001f3cb\ufe0f Упражнение дня\n\n"
        f"<b>{html.escape(ex['name'])}</b>\n"
        f"\U0001f3f7\ufe0f {html.escape(ex['category'])}\n"
        f"\u23f1 {html.escape(ex['duration'])}\n\n"
        f"{html.escape(ex['desc'])}\n\n"
        f"\U0001f517 Полная библиотека — подписка «Поддержка» 190₽/мес\n"
        f"renovavia.ru/patients"
    )
