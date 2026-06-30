from __future__ import annotations

from aiogram import Router, F
from aiogram.types import Message, CallbackQuery
from aiogram.filters import Command

from data.answers import MEDICAL_DISCLAIMER
import state as st
from kb.inline import progress_kb, main_menu_kb

router = Router()

_progress_times: dict[int, list[float]] = {}
MAX_PROGRESS_PER_HOUR = 12
_last_prune = 0.0


@router.message(Command("progress"))
async def cmd_progress(message: Message):
    if not message.from_user:
        return
    uid = message.from_user.id

    import time
    now = time.time()
    global _last_prune
    if now - _last_prune > 600:
        stale = [u for u, t in _progress_times.items() if not t or t[-1] < now - 7200]
        for u in stale:
            del _progress_times[u]
        _last_prune = now

    times = _progress_times.setdefault(uid, [])
    times = [t for t in times if now - t < 3600]
    _progress_times[uid] = times
    if len(times) >= MAX_PROGRESS_PER_HOUR:
        await message.answer("\u26a0\ufe0f \u041b\u0438\u043c\u0438\u0442 \u0437\u0430\u043f\u0438\u0441\u0435\u0439 \u043f\u0440\u043e\u0433\u0440\u0435\u0441\u0441\u0430: 12 \u0432 \u0447\u0430\u0441. \u041f\u043e\u0434\u043e\u0436\u0434\u0438\u0442\u0435.")
        return

    history = st.get_progress(uid)
    history_text = ""
    if history:
        last5 = history[-5:]
        history_text = "\n\n\U0001f4c8 Последние записи:\n" + "\n".join(
            f"  \u2022 {v}/10" for v in last5
        )
        avg = sum(last5) / len(last5)
        history_text += f"\n\n\U0001f4ca Среднее: {avg:.1f}/10"

    await message.answer(
        f"{MEDICAL_DISCLAIMER}\n\n"
        f"\U0001f4dd Дневник прогресса\n\n"
        f"Как вы оцениваете своё состояние сегодня? (1 — плохо, 10 — отлично)"
        f"{history_text}",
        reply_markup=progress_kb(),
    )


@router.callback_query(F.data.startswith("prog_"))
async def record_progress(callback: CallbackQuery):
    await callback.answer()

    try:
        value = int(callback.data.split("_")[1])
    except (ValueError, IndexError):
        await callback.answer("Ошибка, попробуйте снова", show_alert=True)
        return

    if not 1 <= value <= 10:
        return

    if not callback.from_user:
        return
    uid = callback.from_user.id

    import time as _time
    now = _time.time()
    times = [t for t in _progress_times.get(uid, []) if now - t < 3600]
    if len(times) >= MAX_PROGRESS_PER_HOUR:
        await callback.answer("Лимит записей: 12 в час", show_alert=True)
        _progress_times[uid] = times
        return
    times.append(now)
    _progress_times[uid] = times

    st.add_progress(uid, value)

    history = st.get_progress(uid)
    last5 = history[-5:]
    avg = sum(last5) / len(last5)

    trend = ""
    if len(history) >= 2:
        diff = history[-1] - history[-2]
        if diff > 0:
            trend = f" \U0001f4c8 +{diff}"
        elif diff < 0:
            trend = f" \U0001f4c9 {diff}"
        else:
            trend = " \u2192"

    await callback.message.edit_text(
        f"\u2705 Записано: {value}/10{trend}\n\n"
        f"\U0001f4ca Среднее: {avg:.1f}/10\n"
        f"\U0001f4cb Записей: {len(history)}\n\n"
        f"\U0001f4dd Полный дневник с графиками и шкалами NIHSS/Rankin/Barthel — "
        f"подписка «Поддержка» 190₽/мес\n\n"
        f"renovavia.ru/patients",
        reply_markup=main_menu_kb(),
    )
