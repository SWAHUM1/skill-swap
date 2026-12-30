# SkillSwap

Peer-to-peer skill exchange web app (HTML5, CSS3, vanilla JavaScript, PHP 8, MySQL, PDO, Fetch API).

## Quick start
### This machine (Homebrew MySQL)
1. Start MySQL on `127.0.0.1:3307`.
2. Run `php -S 127.0.0.1:8099 router.php` from this directory.
3. Open `http://127.0.0.1:8099/install.php` once, keep "Load demo data" ticked, then delete `install.php`.
4. Open `http://127.0.0.1:8099/` and log in.

The local copy is configured in `config.php` for MySQL port `3307`, user `root`, empty password, database `skillswap`.

### XAMPP or MAMP
1. Copy the folder into `htdocs`.
2. Start **Apache** and **MySQL**.
3. Set `config.php` for your server: XAMPP usually `DB_PORT=3306`; MAMP is often port `8889` with password `root`.
4. Open `http://localhost/skillswap/install.php`, keep "Load demo data" ticked, press **Create database**.
5. Open the app and log in. **Delete `install.php` afterwards.**

Manual alternative: import `database/schema.sql` in phpMyAdmin, then register normally (demo seed needs the installer to hash passwords).

## Deploy on Render (Docker)
The repo ships a single-container `Dockerfile` (Apache + PHP 8.3 + MariaDB) for [Render](https://render.com):

1. Create a **Web Service** from this GitHub repo, Language **Docker**, region **Singapore**, plan **Free**.
2. Health check path: `/health.php`.
3. Environment variables (optional in Docker; defaults shown): `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_NAME=skillswap`, `DB_USER=skillswap`, `DB_PASS=<any secret>`. Apache listens on Render's `$PORT`.
4. Deploy. On every fresh container boot the entrypoint starts MariaDB, creates the database/user, and loads `database/schema.sql` + `database/seed.sql` (demo accounts, password `Password@123`).

Render's free plan has an ephemeral filesystem, so database and uploaded files reset when the service is redeployed or restarted (the demo seed is reloaded automatically). Attach a Render persistent disk and point MariaDB's data dir at it for durable data.

`config.php` reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS` from the environment when set, and otherwise falls back to the local Homebrew MySQL values above.

## Demo accounts (password `Password@123`)
All 12 students have at least one reciprocal partner, an accepted exchange, a learning room and a chat.

| Student | Email | Teaches | Wants to learn | Active partner |
|---------|-------|---------|----------------|----------------|
| Aarav Sharma | aarav@skillswap.test | Java | Python, Public Speaking | Bhavna |
| Bhavna Rao | bhavna@skillswap.test | Python | Java | Aarav |
| Chitra Iyer | chitra@skillswap.test | UI/UX, HTML | React, Graphic Design | Dev |
| Dev Malhotra | dev@skillswap.test | React, JavaScript | UI/UX, Photography | Chitra |
| Esha Kapoor | esha@skillswap.test | Photography, Video Editing | Public Speaking, JavaScript | Farhan |
| Farhan Ali | farhan@skillswap.test | Public Speaking | Java, Photography, Video Editing | Esha |
| Ishaan Verma | ishaan@skillswap.test | MySQL, PHP | JavaScript, CSS | Meera |
| Meera Nair | meera@skillswap.test | CSS, JavaScript | PHP, MySQL | Ishaan |
| Rohan Das | rohan@skillswap.test | C, C++ | Python, MySQL | Sana |
| Sana Qureshi | sana@skillswap.test | Python, MySQL | C, C++ | Rohan |
| Kabir Bose | kabir@skillswap.test | Graphic Design, Video Editing | Public Speaking, UI/UX | Tara |
| Tara Menon | tara@skillswap.test | Public Speaking, UI/UX | Graphic Design, Video Editing | Kabir |
| Admin | admin@skillswap.test | — | — | — |

## Faculty demo script
1. Register Student A and B in two browsers (or use Aarav and Bhavna in normal + private window).
2. A: skills page - teach Java, learn Python. B: teach Python, learn Java. Set profile + availability.
3. A: Discover -> Bhavna shows as a reciprocal match with reasons -> Send request.
4. B: Requests -> Accept. A learning room and chat are created.
5. Chat, upload a PDF, add objectives, schedule an online session. Use **Create Jitsi guest room** for a video link that opens for both students without a Google account, or create and paste a real Google Meet link if you are signed in to Google.
6. Both click "Confirm session completed" -> teacher earns credits -> both leave reviews.
7. Log in as a third user: opening the room or chat URL is denied.
8. Admin: reports, disputes, suspend users, manage the skill catalogue, popular-skills chart.

## Interface

The UI uses a dark charcoal and bronze editorial theme with a slim icon rail, gold profile hero, achievement grid, progress cards, tabs, and a Strength Finder radar. Layouts are responsive for dashboard, profile, discover, requests, chat, learning rooms, sessions and admin. Profile photos are optional (JPG/PNG/WebP, 3 MB) and served through the authenticated `api/avatar.php` endpoint; initials are used as the fallback.

## Where things are
- `config.php` settings (DB, timezone, credits, upload limit)
- `includes/bootstrap.php` PDO, sessions, CSRF, helpers; `includes/services.php` matching, access checks, session completion; `includes/views.php` header/footer/cards
- `api/*.php` JSON endpoints (all POSTs require the CSRF token)
- `*.php` pages in the project root; `assets/` CSS and JS; `database/` schema and seed; `router.php` blocks direct access to private folders under PHP's built-in server
- `storage/uploads/` uploaded room resources and avatars, blocked from direct web access by `.htaccess` under Apache and by `router.php` under PHP's built-in server; resources are served by `api/resource-download.php`, avatars by `api/avatar.php`
- `Dockerfile` + `docker/` container entrypoint, MariaDB bootstrap (`docker/init-db.php`) and Apache config for Render; `health.php` is the health-check endpoint

## Match score
Reciprocity 60 + level fit 15 + availability overlap 15 + mode fit 10, normalised when data is missing. Every result lists its reasons. One-way results are labelled "Potential learning partner".

## Security features
PDO prepared statements, `password_hash`/`password_verify`, session ID regeneration, HttpOnly + SameSite cookies, CSRF tokens on all state changes, output escaping (`htmlspecialchars` / `textContent`), per-endpoint authorization, upload allowlist + MIME check + random filenames + size limit, login and chat rate limiting, transactions and unique constraints for requests, reviews and credits.

## Known limitations
- Credits are earned and displayed; spending credits to request sessions and three-way cycle matching are not implemented (stretch goals in the spec).
- Achievements on the profile are UI milestones derived from existing activity; there is no separate verified-badge system. Reputation shows rating, review count and completed sessions.
- Chat uses AJAX polling every 3 seconds (no WebSockets). Video calls use external Jitsi or Google Meet links.
- A pair of members can have only one pending or active exchange at a time.
- Larger uploads need `upload_max_filesize` / `post_max_size` raised in `php.ini` (default limits already allow 5 MB on XAMPP).
- Chart.js loads from a CDN, so the admin chart needs internet; the table below it always works.
- The app stores, validates and launches Jitsi and Google Meet URLs. Seeded demo sessions use Jitsi guest rooms so both students can join immediately without a Google account. Jitsi rooms are public to anyone with the link, so share only with your partner.
- Automatically creating a Google Meet through the Google Calendar/Meet API needs Google Workspace OAuth credentials. Without them, use the "Create Google Meet" button, copy the generated link, and paste it into the session form.

## Troubleshooting
- "Database connection failed": MySQL not running or wrong `DB_*` values in `config.php`.
- Blank page / errors: enable `display_errors` in php.ini temporarily; make sure PHP is 8.0 or newer.
- Upload fails: check `storage/uploads` is writable.
- Times look wrong: change `APP_TIMEZONE` in `config.php` (database stores UTC).
