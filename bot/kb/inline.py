from aiogram.types import InlineKeyboardButton, InlineKeyboardMarkup


def main_menu_kb() -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[
        [
            InlineKeyboardButton(text="\U0001f4ca \u0420\u0435\u0430\u0431\u0438\u043b\u0438\u0442\u0430\u0446\u0438\u044f", callback_data="qa_rehab"),
            InlineKeyboardButton(text="\U0001f3cb\ufe0f \u0423\u043f\u0440\u0430\u0436\u043d\u0435\u043d\u0438\u044f", callback_data="qa_exercises"),
        ],
        [
            InlineKeyboardButton(text="\U0001f37d\ufe0f \u041f\u0438\u0442\u0430\u043d\u0438\u0435", callback_data="qa_nutrition"),
            InlineKeyboardButton(text="\U0001f48a \u041b\u0435\u043a\u0430\u0440\u0441\u0442\u0432\u0430", callback_data="qa_meds"),
        ],
        [
            InlineKeyboardButton(text="\U0001f9e4 \u041f\u0441\u0438\u0445\u043e\u043b\u043e\u0433\u0438\u044f", callback_data="qa_psych"),
            InlineKeyboardButton(text="\U0001f46a \u0420\u043e\u0434\u0441\u0442\u0432\u0435\u043d\u043d\u0438\u043a\u0430\u043c", callback_data="qa_relative"),
        ],
        [
            InlineKeyboardButton(text="\U0001f469\u200d\u2695\ufe0f \u0412\u0440\u0430\u0447\u0430\u043c", callback_data="qa_doctor"),
            InlineKeyboardButton(text="\U0001f9d8 \u041c\u0430\u0441\u0441\u0430\u0436", callback_data="qa_massage"),
        ],
        [
            InlineKeyboardButton(text="\U0001f6e0\ufe0f \u041e\u0431\u043e\u0440\u0443\u0434\u043e\u0432\u0430\u043d\u0438\u0435", callback_data="qa_equipment"),
            InlineKeyboardButton(text="\U0001f49b \u0411\u043b\u0430\u0433\u043e\u0442\u0432\u043e\u0440\u0438\u0442\u0435\u043b\u044c\u043d\u043e\u0441\u0442\u044c", callback_data="qa_charity"),
        ],
        [
            InlineKeyboardButton(text="\U0001f4f1 \u0421\u0432\u044f\u0437\u0430\u0442\u044c\u0441\u044f \u0441 \u0447\u0435\u043b\u043e\u0432\u0435\u043a\u043e\u043c", callback_data="qa_human"),
        ],
    ])


def role_selection_kb() -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[
        [
            InlineKeyboardButton(text="\U0001f9d1 \u041f\u0430\u0446\u0438\u0435\u043d\u0442", callback_data="role_patient"),
            InlineKeyboardButton(text="\U0001f46a \u0420\u043e\u0434\u0441\u0442\u0432\u0435\u043d\u043d\u0438\u043a", callback_data="role_relative"),
        ],
        [
            InlineKeyboardButton(text="\U0001f469\u200d\u2695\ufe0f \u0412\u0440\u0430\u0447", callback_data="role_doctor"),
        ],
    ])


def after_answer_kb() -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[
        [
            InlineKeyboardButton(text="\u2190 \u041c\u0435\u043d\u044e", callback_data="back_menu"),
            InlineKeyboardButton(text="\U0001f3cb\ufe0f \u0423\u043f\u0440\u0430\u0436\u043d\u0435\u043d\u0438\u0435 \u0434\u043d\u044f", callback_data="cmd_exercises"),
        ],
    ])


def exercises_kb() -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[
        [
            InlineKeyboardButton(text="\u2190 \u041c\u0435\u043d\u044e", callback_data="back_menu"),
            InlineKeyboardButton(text="\U0001f4ca \u0420\u0435\u0430\u0431\u0438\u043b\u0438\u0442\u0430\u0446\u0438\u044f", callback_data="qa_rehab"),
        ],
    ])


def progress_kb() -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[
        [
            InlineKeyboardButton(text="1", callback_data="prog_1"),
            InlineKeyboardButton(text="2", callback_data="prog_2"),
            InlineKeyboardButton(text="3", callback_data="prog_3"),
            InlineKeyboardButton(text="4", callback_data="prog_4"),
            InlineKeyboardButton(text="5", callback_data="prog_5"),
        ],
        [
            InlineKeyboardButton(text="6", callback_data="prog_6"),
            InlineKeyboardButton(text="7", callback_data="prog_7"),
            InlineKeyboardButton(text="8", callback_data="prog_8"),
            InlineKeyboardButton(text="9", callback_data="prog_9"),
            InlineKeyboardButton(text="10", callback_data="prog_10"),
        ],
        [
            InlineKeyboardButton(text="\u2190 \u041c\u0435\u043d\u044e", callback_data="back_menu"),
        ],
    ])


def remind_kb() -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[
        [
            InlineKeyboardButton(text="09:00", callback_data="remind_09:00"),
            InlineKeyboardButton(text="12:00", callback_data="remind_12:00"),
            InlineKeyboardButton(text="15:00", callback_data="remind_15:00"),
            InlineKeyboardButton(text="18:00", callback_data="remind_18:00"),
        ],
        [
            InlineKeyboardButton(text="\u274c \u041e\u0442\u043c\u0435\u043d\u0438\u0442\u044c \u043d\u0430\u043f\u043e\u043c\u0438\u043d\u0430\u043d\u0438\u044f", callback_data="remind_off"),
        ],
        [
            InlineKeyboardButton(text="\u2190 \u041c\u0435\u043d\u044e", callback_data="back_menu"),
        ],
    ])
