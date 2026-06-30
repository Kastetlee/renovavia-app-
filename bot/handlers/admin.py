from __future__ import annotations

import logging

from aiogram import Router, F
from aiogram.types import Message
from aiogram.filters import Command

import html as _html

import state as st
from config import ADMIN_IDS

log = logging.getLogger(__name__)
router = Router()


def _is_admin(uid: int) -> bool:
    if not ADMIN_IDS:
        return False
    return uid in ADMIN_IDS


@router.message(Command("admin"))
async def cmd_admin(message: Message):
    if not message.from_user or not _is_admin(message.from_user.id):
        return
    count = st.get_user_count()
    uids = st.get_all_user_ids()

    roles_count: dict[str, int] = {}
    for uid in uids:
        role = st.get_role(uid) or "unknown"
        roles_count[role] = roles_count.get(role, 0) + 1

    roles_text = "\n".join(f"  \u2022 {r}: {c}" for r, c in sorted(roles_count.items()))

    progress_total = sum(len(st.get_progress(uid)) for uid in uids)

    await message.answer(
        f"\U0001f4ca <b>Admin Dashboard</b>\n\n"
        f"\U0001f465 Пользователей: {count}\n"
        f"{roles_text}\n\n"
        f"\U0001f4c8 Записей прогресса: {progress_total}\n\n"
        f"\U0001f4dd Команды:\n"
        f"/stats — статистика\n"
        f"/broadcast &lt;текст&gt; — рассылка"
    )


@router.message(Command("stats"))
async def cmd_stats(message: Message):
    if not message.from_user or not _is_admin(message.from_user.id):
        return
    uids = st.get_all_user_ids()

    active_7d = 0
    total_progress = 0
    avg_progress_all: list[float] = []

    for uid in uids:
        prog = st.get_progress(uid)
        if prog:
            total_progress += len(prog)
            avg_progress_all.append(sum(prog[-5:]) / len(prog[-5:]))

    overall_avg = sum(avg_progress_all) / len(avg_progress_all) if avg_progress_all else 0

    await message.answer(
        f"\U0001f4c8 <b>Статистика</b>\n\n"
        f"\U0001f465 Всего пользователей: {len(uids)}\n"
        f"\U0001f4cb Записей прогресса: {total_progress}\n"
        f"\U0001f4ca Средний прогресс: {overall_avg:.1f}/10"
    )


@router.message(Command("broadcast"))
async def cmd_broadcast(message: Message):
    if not message.from_user or not _is_admin(message.from_user.id):
        return

    text = message.text.split(maxsplit=1)
    if len(text) < 2:
        await message.answer("\u26a0\ufe0f Формат: /broadcast &lt;текст&gt;")
        return

    broadcast_text = text[1]
    uids = st.get_all_user_ids()
    sent = 0
    failed = 0

    for uid in uids:
        try:
            await message.bot.send_message(uid, f"\U0001f4e2 {_html.escape(broadcast_text)}")
            sent += 1
        except Exception as e:
            failed += 1
            log.warning("Broadcast failed for %d: %s", uid, e)

    await message.answer(f"\u2705 Отправлено: {sent}\n\u274c Ошибок: {failed}")


@router.message(Command("approve"))
async def cmd_approve(message: Message):
    if not message.from_user or not _is_admin(message.from_user.id):
        return

    parts = message.text.split(maxsplit=1)
    if len(parts) < 2:
        await message.answer("\u26a0\ufe0f Формат: /approve &lt;user_id&gt;")
        return

    try:
        target_uid = int(parts[1])
    except ValueError:
        await message.answer("\u26a0\ufe0f user_id должен быть числом")
        return

    current_role = st.get_role(target_uid)
    if current_role != "doctor_pending":
        await message.answer(f"\u26a0\ufe0f Пользователь {target_uid} не ожидает одобрения (роль: {current_role})")
        return

    username = None
    full_name = None
    info = st.get_user_info(target_uid)
    if info:
        username = info.get("username")
        full_name = info.get("full_name")

    st.set_role(target_uid, "doctor", username, full_name)
    try:
        await message.bot.send_message(target_uid, "\u2705 Ваша роль подтверждена: \U0001f469\u200d\u2695\ufe0f Врач-невролог\n\nТеперь вам доступны все функции для врачей.")
    except Exception:
        pass
    await message.answer(f"\u2705 Пользователь {target_uid} одобрен как врач")


@router.message(Command("delete_account"))
async def cmd_delete_account(message: Message):
    if not message.from_user:
        return
    uid = message.from_user.id

    info = st.get_user_info(uid)
    if not info:
        await message.answer("\u26a0\ufe0f Ваш аккаунт не найден.")
        return

    st.delete_user(uid)
    await message.answer(
        "\u2705 Все ваши данные удалены.\n\n"
        "Если вы хотите вернуться — напишите /start."
    )
