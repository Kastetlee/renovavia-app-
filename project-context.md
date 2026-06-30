# RenovaVia — Project Context

## Architecture Overview

### Stack
- **Backend:** PHP 8.1, MySQL 8.0 (via MariaDB), Redis 7
- **Frontend:** Vanilla JS (no framework), CSS custom properties
- **Server:** nginx + php-fpm, Ubuntu 22.04
- **DNS:** Timeweb DNS panel
- **Email:** Local sendmail → Timeweb MTA relay
- **Automation:** n8n (Docker, localhost:5678)

### Server
- **IP:** 92.255.104.183 (main), n8n DNS → 45.132.50.161
- **SSH host alias:** `rv`
- **Web root:** `/var/www/renovavia/`
- **PHP error log:** `/var/log/php/errors.log`
- **nginx access log:** `/var/log/nginx/access.log`

## Database

### Key tables
| Table | Purpose |
|-------|---------|
| `users` | Auth, profile, role, mode, totp_secret, login_token, consent |
| `health_habits` | Key-value user habits (weight, sport, smokes, alcohol) |
| `daily_stats` | Daily measurements (weight_kg, walk_min, steps, water_l) |
| `pressure_log` | Blood pressure readings |
| `wellbeing_log` | Mood, energy, sleep quality |
| `medications` + `medication_log` | Medication tracking |
| `subscriptions` | Tariff subscriptions |
| `payments` | Payment records |
| `consents` | PD processing consents (152-ФЗ) |
| `data_processing_log` | Audit log for PD operations |
| `otp_codes` | One-time login codes |

### Schema conventions
- All ALTER TABLE (no schema migrations, production DB is live)
- Columns added to `users`: `birth_year`, `gender`, `login_token_expires`

## Cabinet Roles

| Role | Cabinet | File |
|------|---------|------|
| `patient` | Recovery cabinet | `me.php` |
| `healthy` | Health cabinet (Protect) | `health.php` |
| `relative` | Monitoring cabinet | `monitoring.php` |

## Security Conventions

### Authentication
- Login via OTP (email/SMS) → optional TOTP 2FA → redirect with login_token
- `issueLoginToken(int $userId): string` — generates token, sha256 hash, 5 min expiry
- `consumeLoginToken(int $userId, string $rawToken): bool` — atomic UPDATE + rowCount check
- Token never in URL; stored in `$_SESSION['pending_rvt']` with IP/UA binding

### CSRF
- Token in `$_SESSION['csrf_token']`, mirrored to `rv_csrf` cookie
- Header `X-CSRF-Token` sent by JS, but **NOT verified** on server-side POST handlers
- Stateless CSRF via `generateStatelessCsrf()['token']` for cabinet pages

### Rate Limiting
- **Redis** sorted sets via `rateLimit(key, maxHits, windowSec)` — atomic ZREMRANGEBYSCORE + ZADD + ZCARD in MULTI/EXEC
- Falls back to `return true` on Redis failure (graceful degradation)
- **TOTP backoff** via `totpBackoffCheck/Fail/Clear` — exponential: 1-2=no delay, 3=30s, 4=60s, 5=120s, 6+=300s

### TOTP 2FA
- `decryptTotpSecret()` — returns `string`, throws `\RuntimeException` on failure (no null/plaintext fallback)
- Backup codes stored as bcrypt hashes (`PASSWORD_DEFAULT`) in `users.totp_backup_codes`
- Grace period: 7 days (`totp_grace_expires`)
- Disable flow: backup code check BEFORE decrypt attempt

### CSP
- `cspHeader(bool $withNonce)` — sets Content-Security-Policy
- Scripts: nonce-based or `unsafe-inline` for legacy
- Styles: `style-src-elem` nonce-based, `style-src-attr 'unsafe-inline'`
- All pages must add `nonce="<?=$nonce?>"` to `<style>` and `<script>` tags

### Cookies
- `rv_auth` — auth cookie, set with `domain='.renovavia.ru'` (30 day expiry)
- `rv_csrf` — CSRF token mirror
- Clearing cookies always in pairs: one with `.renovavia.ru` domain, one without (to clear host-only cookie)
- All cookies: `secure`, `httponly`, `samesite=Lax` (or `Strict` for monitoring)

### Audit Log (152-ФЗ)
- `auditLog(action, userId, objectType, objectId, processor, legalBasis, details)` — writes to `data_processing_log`
- Logged on: user profile reads (cabinet load), health data reads (API), subject requests
- Fields: IP, User-Agent, timestamp, action type

## DNS Records

| Record | Value |
|--------|-------|
| SPF | `v=spf1 include:_spf.timeweb.ru ip4:92.255.104.183 ~all` |
| DKIM | `dkim._domainkey.renovavia.ru` → RSA public key |
| DMARC | `v=DMARC1; p=quarantine; rua=mailto:dmarc@renovavia.ru; ruf=mailto:dmarc@renovavia.ru; fo=1` |

## Health Cabinet (Protect) — `health.php`

### Navigation
- Sidebar menu: Today, Active Path, My Health, Diary, Risk Map, Progress, Achievements, Materials, Health Passport, Exams, Medications, Calendar, Settings
- Footer: "🏠 На главную" (`/index.html`), "🚪 Выйти" (POST `/auth.php?action=logout`)

### Data flow
- `daily_stats` → primary source for daily measurements
- `health_habits` → fallback for weight, habits (sport, smokes, alcohol)
- `pressure_log` + `wellbeing_log` → calendar markers and history
- `medications` + `medication_log` → medication tracking

## n8n

- **Docker compose:** `/opt/n8n/docker-compose.yml`
- **Access:** `https://n8n.renovavia.ru` → nginx → `127.0.0.1:5678`
- **SMTP:** `localhost:25`, `noreply@renovavia.ru`
- **DB:** PostgreSQL 15 (Docker), database `n8n`
- **API key:** `RvN8n2026ApiKey`

## Deployment

- `scp` files to `rv:/var/www/renovavia/`
- Restart PHP-FPM: `sudo service php8.1-fpm restart`
- Restart n8n: `cd /opt/n8n && docker compose down && docker compose up -d`

## Known Issues / Not Done

- [ ] CSRF verification not implemented on `health.php` POST handlers (header sent but ignored)
- [ ] OpenDKIM not configured on MTA (DNS record exists but no actual signing)
- [ ] Manual emergency TOTP disable procedure not documented (requires direct DB: `UPDATE users SET totp_enabled=0 WHERE id=?`)
- [ ] Redis memory monitoring not set up
