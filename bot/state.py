from __future__ import annotations

import json
import sqlite3
import os
import logging

log = logging.getLogger(__name__)

DB_PATH = os.path.join(os.path.dirname(__file__), "data", "renovavia.db")

_user_roles: dict[int, str] = {}
_user_progress: dict[int, list[int]] = {}
_user_reminders: dict[int, str] = {}
_loaded = False


def _connect() -> sqlite3.Connection:
    os.makedirs(os.path.dirname(DB_PATH), exist_ok=True)
    conn = sqlite3.connect(DB_PATH)
    conn.execute("PRAGMA journal_mode=WAL")
    conn.execute("PRAGMA foreign_keys=ON")
    return conn


def _init_db() -> None:
    with _connect() as conn:
        conn.executescript("""
            CREATE TABLE IF NOT EXISTS users (
                uid INTEGER PRIMARY KEY,
                role TEXT NOT NULL DEFAULT 'patient',
                reminder TEXT,
                first_seen TEXT NOT NULL DEFAULT (datetime('now')),
                username TEXT,
                full_name TEXT
            );
            CREATE TABLE IF NOT EXISTS progress (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                uid INTEGER NOT NULL,
                value INTEGER NOT NULL CHECK(value BETWEEN 1 AND 10),
                ts TEXT NOT NULL DEFAULT (datetime('now')),
                FOREIGN KEY(uid) REFERENCES users(uid)
            );
            CREATE INDEX IF NOT EXISTS idx_progress_uid ON progress(uid);
        """)
        conn.commit()


def load() -> None:
    global _user_roles, _user_progress, _user_reminders, _loaded
    if _loaded:
        return
    _init_db()
    with _connect() as conn:
        rows = conn.execute("SELECT uid, role, reminder FROM users").fetchall()
        for uid, role, reminder in rows:
            _user_roles[uid] = role
            if reminder:
                _user_reminders[uid] = reminder
        prows = conn.execute("SELECT uid, value FROM progress ORDER BY ts").fetchall()
        for uid, value in prows:
            _user_progress.setdefault(uid, []).append(value)
    _loaded = True
    log.info("State loaded: %d users, %d progress records", len(_user_roles), len(prows))


def get_role(uid: int) -> str | None:
    return _user_roles.get(uid)


def set_role(uid: int, role: str, username: str | None = None, full_name: str | None = None) -> None:
    with _connect() as conn:
        conn.execute(
            "INSERT INTO users (uid, role, username, full_name) VALUES (?, ?, ?, ?) "
            "ON CONFLICT(uid) DO UPDATE SET role=excluded.role, username=excluded.username, full_name=excluded.full_name",
            (uid, role, username, full_name),
        )
        conn.commit()
    _user_roles[uid] = role


def get_reminder(uid: int) -> str | None:
    return _user_reminders.get(uid)


def set_reminder(uid: int, time_str: str | None) -> None:
    if time_str is None:
        _user_reminders.pop(uid, None)
    else:
        _user_reminders[uid] = time_str
    with _connect() as conn:
        conn.execute("UPDATE users SET reminder=? WHERE uid=?", (time_str, uid))
        conn.commit()


def get_progress(uid: int) -> list[int]:
    return _user_progress.get(uid, [])


def add_progress(uid: int, value: int) -> None:
    with _connect() as conn:
        conn.execute("INSERT INTO progress (uid, value) VALUES (?, ?)", (uid, value))
        conn.commit()
    _user_progress.setdefault(uid, []).append(value)


def get_user_count() -> int:
    return len(_user_roles)


def get_all_user_ids() -> list[int]:
    return list(_user_roles.keys())


def get_user_info(uid: int) -> dict | None:
    with _connect() as conn:
        row = conn.execute("SELECT uid, role, reminder, first_seen, username, full_name FROM users WHERE uid=?", (uid,)).fetchone()
    if not row:
        return None
    return {"uid": row[0], "role": row[1], "reminder": row[2], "first_seen": row[3], "username": row[4], "full_name": row[5]}


def delete_user(uid: int) -> None:
    with _connect() as conn:
        conn.execute("DELETE FROM progress WHERE uid=?", (uid,))
        conn.execute("DELETE FROM users WHERE uid=?", (uid,))
        conn.commit()
    _user_roles.pop(uid, None)
    _user_progress.pop(uid, None)
    _user_reminders.pop(uid, None)
