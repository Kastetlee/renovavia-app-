from __future__ import annotations

from aiogram import Router, F
from aiogram.types import Message, CallbackQuery

from data.answers import (
    ANSWERS,
    match_category,
    is_diagnosis_request,
    is_emergency,
    EMERGENCY_RESPONSE,
    REDIRECT_ANSWER,
    UNCLEAR_ANSWER,
)
from kb.inline import main_menu_kb, after_answer_kb

router = Router()

QA_CALLBACK_MAP = {
    "qa_rehab": "rehab",
    "qa_exercises": "exercises",
    "qa_nutrition": "nutrition",
    "qa_meds": "meds",
    "qa_psych": "psych",
    "qa_relative": "relative",
    "qa_doctor": "doctor",
    "qa_massage": "massage",
    "qa_equipment": "equipment",
    "qa_charity": "charity",
}


@router.callback_query(F.data.startswith("qa_"))
async def quick_answer(callback: CallbackQuery):
    if callback.data == "qa_human":
        await callback.answer()
        return
    key = QA_CALLBACK_MAP.get(callback.data)
    if key and key in ANSWERS:
        await callback.answer()
        await callback.message.edit_text(ANSWERS[key], reply_markup=after_answer_kb())
    else:
        await callback.answer("Не нашёл ответ", show_alert=True)


@router.message(F.chat.type == "private", F.text, ~F.text.startswith("/"))
async def free_text_answer(message: Message):
    text = message.text

    if is_emergency(text):
        await message.answer(EMERGENCY_RESPONSE, reply_markup=main_menu_kb())
        return

    if is_diagnosis_request(text):
        await message.answer(REDIRECT_ANSWER, reply_markup=main_menu_kb())
        return

    category = match_category(text)
    if category and category in ANSWERS:
        await message.answer(ANSWERS[category], reply_markup=after_answer_kb())
    else:
        await message.answer(UNCLEAR_ANSWER, reply_markup=main_menu_kb())
