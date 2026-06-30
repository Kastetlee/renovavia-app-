from __future__ import annotations

from aiogram import Router, F
from aiogram.types import CallbackQuery, Message
from aiogram.filters import CommandStart

from kb.inline import role_selection_kb, main_menu_kb
from config import TELEGRAM_SUPPORT
import state as st

router = Router()

ROLE_NAMES = {
    "patient": "\U0001f9d1 Пациент",
    "relative": "\U0001f46a Родственник / опекун",
    "doctor": "\U0001f469\u200d\u2695\ufe0f Врач-невролог",
}

WELCOME_TEXT = (
    "\U0001f44b Добро пожаловать в <b>RenovaVia</b>!\n\n"
    "\U0001f4ca Платформа доказательной реабилитации после инсульта.\n\n"
    "\u26a0\ufe0f Я — бот, не врач. Информация носит образовательный характер. "
    "Консультируйтесь с неврологом.\n\n"
    "\U0001f4dd Выберите вашу роль:"
)


@router.message(CommandStart())
async def cmd_start(message: Message):
    if not message.from_user:
        return

    args = message.text.split(maxsplit=1)
    if len(args) > 1 and args[1] == "menu":
        await message.answer("\U0001f4ca Меню RenovaVia:", reply_markup=main_menu_kb())
        return

    uid = message.from_user.id
    role = st.get_role(uid)
    if role:
        role_name = ROLE_NAMES.get(role, role)
        await message.answer(
            f"\U0001f44b С нашим возвращением!\nВаша роль: {role_name}",
            reply_markup=main_menu_kb(),
        )
        return

    await message.answer(WELCOME_TEXT, reply_markup=role_selection_kb())


async def _set_role(callback: CallbackQuery, role: str, role_label: str):
    if not callback.from_user:
        return
    uid = callback.from_user.id
    username = callback.from_user.username
    full_name = callback.from_user.full_name
    st.set_role(uid, role, username, full_name)
    await callback.answer(f"Роль: {role_label}")
    await callback.message.edit_text(
        f"\u2705 Ваша роль: {role_label}\n\n"
        "\U0001f4ca Чем помочь?",
        reply_markup=main_menu_kb(),
    )


@router.callback_query(F.data == "role_patient")
async def set_role_patient(callback: CallbackQuery):
    await _set_role(callback, "patient", "Пациент")


@router.callback_query(F.data == "role_relative")
async def set_role_relative(callback: CallbackQuery):
    await _set_role(callback, "relative", "Родственник")


@router.callback_query(F.data == "role_doctor")
async def set_role_doctor(callback: CallbackQuery):
    uid = callback.from_user.id if callback.from_user else 0
    username = callback.from_user.username if callback.from_user else None
    full_name = callback.from_user.full_name if callback.from_user else None
    st.set_role(uid, "doctor_pending", username, full_name)
    await callback.answer("Роль: Врач (на модерации)")
    await callback.message.edit_text(
        "\u2705 Заявка на роль \U0001f469\u200d\u2695\ufe0f Врач-невролог отправлена.\n"
        "Статус проверяется в течение 24 часов.\n\n"
        "\U0001f4ca Пока доступны функции для всех пользователей.",
        reply_markup=main_menu_kb(),
    )


@router.callback_query(F.data == "back_menu")
async def back_to_menu(callback: CallbackQuery):
    await callback.answer()
    await callback.message.edit_text("\U0001f4ca Меню RenovaVia:", reply_markup=main_menu_kb())


@router.callback_query(F.data == "qa_human")
async def contact_human(callback: CallbackQuery):
    await callback.answer()
    await callback.message.edit_text(
        "\U0001f4f1 Связаться с нами:\n\n"
        f"\u2022 Telegram: {TELEGRAM_SUPPORT}\n"
        "\u2022 Email: support@renovavia.ru\n"
        "\u2022 Форма обратной связи: renovavia.ru/contacts\n\n"
        "Мы ответим в течение 24 часов.\n\n"
        "\u26a0\ufe0f Экстренная помощь — вызывайте 112.",
        reply_markup=main_menu_kb(),
    )
