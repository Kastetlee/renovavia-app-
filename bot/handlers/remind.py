from __future__ import annotations

from aiogram import Router, F
from aiogram.types import Message, CallbackQuery
from aiogram.filters import Command

from kb.inline import remind_kb, main_menu_kb
import state as st

router = Router()


@router.message(Command("remind"))
async def cmd_remind(message: Message):
    if not message.from_user:
        return
    uid = message.from_user.id
    current = st.get_reminder(uid)
    current_text = f"\n\n\U0001f514 Текущее напоминание: {current}" if current else ""

    await message.answer(
        "\u23f0 Напоминания о занятиях\n\n"
        "Выберите время напоминания:"
        f"{current_text}",
        reply_markup=remind_kb(),
    )


@router.callback_query(F.data.startswith("remind_"))
async def set_reminder(callback: CallbackQuery):
    await callback.answer()

    if not callback.from_user:
        return
    uid = callback.from_user.id

    if callback.data == "remind_off":
        st.set_reminder(uid, None)
        await callback.message.edit_text(
            "\u274c Напоминания отключены.",
            reply_markup=main_menu_kb(),
        )
        return

    time_str = callback.data.split("_", 1)[1]
    st.set_reminder(uid, time_str)

    await callback.message.edit_text(
        f"\u2705 Напоминание установлено на {time_str}\n\n"
        "\u26a0\ufe0f Напоминания будут работать при запуске на VPS с постоянным хостингом.\n\n"
        "\U0001f4dd Гибкие напоминания (несколько времён, пуш/SMS/Telegram) — "
        "подписка «Поддержка» 190₽/мес\n\n"
        "renovavia.ru/patients",
        reply_markup=main_menu_kb(),
    )
