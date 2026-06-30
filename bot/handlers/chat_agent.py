from __future__ import annotations

import os
import re
import time
import hashlib
import json
import logging
from datetime import datetime

from aiogram import Router, F
from aiogram.types import Message

from data.answers import (
    ANSWERS,
    match_category,
    match_conversational,
    is_diagnosis_request,
    is_emergency,
    EMERGENCY_RESPONSE,
    REDIRECT_ANSWER,
    MEDICAL_DISCLAIMER,
)

log = logging.getLogger(__name__)

router = Router()

CHAT_ID_STR = os.getenv("CHAT_ID", "")
CHAT_ID: int = int(CHAT_ID_STR) if CHAT_ID_STR.isdigit() else 0

UNANSWERED_LOG = os.path.join(os.path.dirname(os.path.dirname(__file__)), "data", "unanswered.jsonl")

def _log_unanswered(text: str, uid: int):
    try:
        os.makedirs(os.path.dirname(UNANSWERED_LOG), exist_ok=True)
        uid_hash = hashlib.sha256(str(uid).encode()).hexdigest()[:12]
        entry = {
            "ts": datetime.utcnow().isoformat(),
            "uid_hash": uid_hash,
            "text": text[:200],
        }
        with open(UNANSWERED_LOG, "a", encoding="utf-8") as f:
            f.write(json.dumps(entry, ensure_ascii=False) + "\n")
    except Exception:
        log.debug("Failed to log unanswered question", exc_info=True)

AI_PROMPT = (
    "Ты — AI-ассистент RenovaVia, площадки для реабилитации после инсульта. "
    "Отвечаешь на русском, коротко (2-4 предложения), по делу. "
    "Всегда добавляй дисклеймер: 'Я — бот, не врач. Консультируйтесь с неврологом.' "
    "Если вопрос экстренный — 'Вызывайте 112'. "
    "Тематика: инсульт, реабилитация, упражнения, питание, лекарства (информационно!), "
    "психология, родственникам, массаж, оборудование, благотворительность, платформа RenovaVia. "
    "Сайт: renovavia.ru. Чат: t.me/RenovaViaChat. Канал: t.me/RenovaVia."
)

FUZZY_KEYWORDS: dict[str, list[str]] = {
    "rehab": ["реабилитация", "восстановление", "инсульт", "после инсульта", "реаб"],
    "exercises": ["упражнения", "гимнастика", "зарядка", "моторика", "рука", "нога", "ходьба", "движения"],
    "nutrition": ["питание", "диета", "еда", "глотание", "дисфагия", "соль", "холестерин"],
    "meds": ["лекарства", "препараты", "таблетки", "аспирин", "статины", "тромбы", "давление"],
    "psych": ["депрессия", "апатия", "тревога", "настроение", "мотивация", "психолог"],
    "relative": ["родственник", "уход", "опекун", "пролежни", "близкий", "супруг", "мама"],
    "doctor": ["врач", "невролог", "консультация", "специалист", "методика", "b2b", "клиника"],
    "massage": ["массаж", "физиотерапия", "спастичность", "магнитотерапия", "мануальный"],
    "equipment": ["оборудование", "тренажёр", "эспандер", "ходунки", "тонометр", "ортез"],
    "charity": ["благотворительность", "фонд", "дети", "инвалид", "пожертвование", "помощь"],
    "prevention": ["профилактика", "анализы", "риск", "наследственность", "предупредить", "здоровый"],
    "founder": ["основатель", "емельянов", "котямба", "кто создал", "история создания", "написать"],
    "speech": ["афазия", "дизартрия", "речь", "не говорит", "логопед", "невнятная речь", "артикуляция", "пение"],
    "sleep": ["сон", "бессонница", "не сплю", "не могу уснуть", "плохой сон", "храп", "апноэ", "ночью"],
    "spasticity": ["спастичность", "спастика", "тонус", "зажало руку", "зажало ногу", "контрактура", "не разгибается", "гипертонус", "ботулотоксин", "ботокс"],
}

SITE_RESPONSES: dict[str, str] = {
    "site": "Сайт RenovaVia: renovavia.ru — услуги, карта центров, каталог оборудования, блог, чат-бот.",
    "chat": "Telegram-чат: t.me/RenovaViaChat — общайтесь с нами и другими пациентами напрямую.",
    "channel": "Telegram-канал: t.me/RenovaVia — новости, статьи, упражнения дня.",
    "bot": "Бот @RenovaViaBot — упражнения дня, дневник прогресса, напоминания. Напишите /start.",
    "price": "Тарифы: Бесплатно — поиск, блог, каталог. Старт — 190₽/мес. Профилактика — 290₽/мес. Восстановление — 490₽/мес. Восстановление+Семья — 690₽/мес. Годовая защита — 4 900₽/год.",
    "register": "Предзапись на renovavia.ru/register.html — оставьте имя и email, мы свяжемся при запуске.",
}


def _match_chat_message(text: str) -> str | None:
    if not text:
        return None

    text_lower = text.lower().strip()

    if is_emergency(text):
        return EMERGENCY_RESPONSE

    conv = match_conversational(text)
    if conv:
        return conv

    for pattern, resp in SITE_RESPONSES.items():
        keywords = {
            "site": ["сайт", "renovavia.ru", "платформа", "где найти"],
            "chat": ["чат", "написать", "связаться", "общаться"],
            "channel": ["канал", "подписаться", "новости"],
            "bot": ["бот", "реновавиабот", "telegram-бот", "упражнение дня"],
            "price": ["цена", "стоимость", "тариф", "сколько стоит", "бесплатно", "подписка", "190", "290"],
            "register": ["регистрация", "записаться", "предзапись", "запись"],
        }
        for kw in keywords.get(pattern, []):
            if kw in text_lower:
                return resp

    if is_diagnosis_request(text):
        return REDIRECT_ANSWER

    category = match_category(text)
    if category and category in ANSWERS:
        return ANSWERS[category]

    for cat, kws in FUZZY_KEYWORDS.items():
        for kw in kws:
            if kw in text_lower:
                if cat in ANSWERS:
                    return ANSWERS[cat]
                break

    greeting_kws = ["привет", "здравствуйте", "добрый день", "добрый вечер", "хай", "хелло"]
    if any(g in text_lower for g in greeting_kws) and len(text_lower) < 30:
        return (
            "Здравствуйте! Я — AI-ассистент RenovaVia. Могу рассказать о реабилитации, "
            "упражнениях, питании, оборудовании, платформе. Спрашивайте!\n\n"
            f"{MEDICAL_DISCLAIMER}"
        )

    return None


TOPIC_HINTS: dict[str, str] = {
    "rehab": "реабилитация",
    "exercises": "упражнения",
    "nutrition": "питание",
    "meds": "лекарства",
    "psych": "психология / депрессия",
    "relative": "родственникам",
    "doctor": "врачам",
    "massage": "массаж",
    "equipment": "оборудование",
    "charity": "благотворительность",
    "howto": "как начать",
    "volunteer": "волонтёр",
    "founder": "написать основателю",
    "prevention": "профилактика",
    "speech": "речь / афазия",
    "sleep": "сон",
    "spasticity": "спастичность",
}


def _suggest_topics(text: str) -> list[str]:
    t = text.lower()
    scored: list[tuple[int, str]] = []
    for cat, kws in FUZZY_KEYWORDS.items():
        best = 0
        for kw in kws:
            if kw in t:
                best = max(best, len(kw))
        if best > 0 and cat in TOPIC_HINTS:
            scored.append((best, cat))
    scored.sort(reverse=True)
    return [TOPIC_HINTS[cat] for _, cat in scored[:3]]


FALLBACK_BASE = (
    "Пока не могу точно ответить. Попробуйте спросить иначе "
    "(напр. «упражнения для руки», «питание после инсульта», «реабилитация»). "
    "Или напишите в чат t.me/RenovaViaChat — мы поможем.\n\n"
    f"{MEDICAL_DISCLAIMER}"
)


def _build_fallback(text: str) -> str:
    hints = _suggest_topics(text)
    if hints:
        hint_str = "Похожие темы: " + ", ".join(hints)
        return hint_str + "\n\n" + FALLBACK_BASE
    return FALLBACK_BASE

MIN_LEN = 3
MAX_LEN = 500
COOLDOWN_SECONDS = 15
_COOLDOWN_PRUNE_INTERVAL = 600
_last_cooldown_prune = 0.0

_chat_cooldowns: dict[int, float] = {}


@router.message(F.chat.type == "group", F.text)
async def group_message_handler(message: Message):
    if CHAT_ID and message.chat.id != CHAT_ID:
        return
    text = message.text or ""
    if not text or len(text) < MIN_LEN or len(text) > MAX_LEN:
        return

    bot_id = message.bot.id if message.bot else None
    if not bot_id:
        return

    mentioned = f"@{message.bot.username}" in text if message.bot and message.bot.username else False
    replied_to_bot = False
    if message.reply_to_message and message.reply_to_message.from_user:
        replied_to_bot = message.reply_to_message.from_user.id == bot_id

    if not mentioned and not replied_to_bot:
        return

    clean = re.sub(r"@\w+", "", text).strip()
    if not clean or len(clean) < MIN_LEN:
        return

    uid = message.from_user.id if message.from_user else 0
    now = time.time()
    global _last_cooldown_prune
    if now - _last_cooldown_prune > _COOLDOWN_PRUNE_INTERVAL:
        stale = [u for u, t in _chat_cooldowns.items() if now - t > 3600]
        for u in stale:
            del _chat_cooldowns[u]
        _last_cooldown_prune = now
    last = _chat_cooldowns.get(uid, 0)
    if now - last < COOLDOWN_SECONDS and not is_emergency(clean):
        return
    _chat_cooldowns[uid] = now

    answer = _match_chat_message(clean)
    if answer:
        await message.reply(answer, parse_mode="HTML")
    else:
        _log_unanswered(clean, uid)
        await message.reply(_build_fallback(clean), parse_mode="HTML")


@router.message(F.chat.type == "supergroup", F.text)
async def supergroup_message_handler(message: Message):
    await group_message_handler(message)
