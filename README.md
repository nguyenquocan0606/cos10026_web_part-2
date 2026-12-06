# Edbridge by W3bb

COS10026 Applied Web Project, Part 2: Server-Side & Dynamic Web Programming. Edbridge is a fictional education careers website created by four students in Hanoi Class 2, Friday morning.

Part 2 turns the static Part 1 site into a dynamic PHP and MySQL web application: shared page parts are PHP includes, job listings and team details load from the database, applications are validated on the server and stored as Expressions of Interest (EOIs), and a login-protected manager page lets HR query and update them.

> **Status:** all Part 2 features are built and tested. See the [Jira board](https://soulknightprequel15.atlassian.net/jira/software/projects/CGW/boards/3) for the task history.

## Project links

- [GitHub repository](https://github.com/nguyenquocan0606/cos10026_web_part-2)
- [Jira board](https://soulknightprequel15.atlassian.net/jira/software/projects/CGW/boards/3)
- [Part 1 live site](https://nguyenquocan0606.github.io/cos10026_web/) (static HTML version; GitHub Pages cannot run PHP)

## Running the site locally

1. Install XAMPP (or another local server with PHP and MySQL) and start Apache and MySQL.
2. Copy the `project2/` folder into the server's web root (for XAMPP: `htdocs/`).
3. In phpMyAdmin (`http://localhost/phpmyadmin`), create the database named in `settings.php` (`cos10026_web`) and import [`sql/cos10026_web.sql`](sql/cos10026_web.sql).
4. Open `http://localhost/project2/index.php`.

`settings.php` connects as `root` with **no password**, as the brief requires.

**Manager login:** username `admin`, password `admin`. The password is stored only as a bcrypt hash made with PHP's `password_hash()`.

## Team

| Member | Student ID | Part 1 | Part 2 |
| --- | --- | --- | --- |
| Tran Trung Tin | 106200136 | Jira setup, About page and shared footer | `about` and `users` tables, About page from the database, login and logout with account lockout, Jira, README |
| Nguyen Quoc An | 105550652 | Home page, GitHub Pages deployment and final ZIP | Shared PHP includes, `settings.php` and helper functions, folder restructure, manager page, final SQL file and submission |
| Nguyen Chi Hien | 106393625 | Jobs page and navigation/layout review | `jobs` table, Jobs and Home pages from the database, job search, filter panel and pagination, styling review of new pages |
| Do Dinh Phu | 105559808 | Apply page and form validation | `eoi` table, apply form and `process_eoi.php` with server-side validation, final link and validator check |

## Files

### Pages

- `index.php`: company introduction, hiring process and open jobs from the database.
- `jobs.php`: job descriptions loaded from the `jobs` table, with a filter panel (keyword, employment type, location, category and salary range, checked on the server) and pagination at 3 jobs per page that keeps the chosen filters.
- `search.php`: job search results from the header search bar.
- `apply.php`: application form posting to `process_eoi.php`; browser validation is disabled.
- `process_eoi.php`: validates and sanitises the application on the server, creates the `eoi` table if missing, saves the EOI and shows its EOInumber. Cannot be opened directly.
- `about.php`: team details, Part 1 and Part 2 contributions and fun facts, all loaded from the `about` table, plus the Part 2 task schedule.
- `login.php` / `logout.php`: manager sign-in and sign-out. After 3 wrong passwords the account is locked for 5 minutes.
- `manage.php`: login-protected HR page to list EOIs (all, by job reference, by first and/or last name), change an EOI's status, delete all EOIs for a job reference, and sort results. Linked from the footer as "Manager login".

### Shared code

- `header.inc`, `nav.inc`, `footer.inc`: page parts included by every page. `header.inc` includes `nav.inc`, which marks the current page with `aria-current`.
- `settings.php`: database host, user, password (empty) and database name.
- `functions.php`: job listing output, database connection, input sanitising and safe output helpers.
- `auth.php`: session start, login check (`require_login()`), login lockout, logout and CSRF token helpers.
- `job-filter.php`, `job-pagination.php`: the filter form and the page links, included by `jobs.php`.

### Database

| Table | Purpose |
| --- | --- |
| `eoi` | Submitted applications: one column per apply-form field, plus `status` (New, Current, Final; default New). Source: [`sql/apply.sql`](sql/apply.sql); the merged file also adds four sample EOIs for testing `manage.php`. |
| `jobs` | Job listings shown on the Jobs, Home and search pages. Source: [`sql/jobs.sql`](sql/jobs.sql) |
| `about` | Team members, fun facts and Part 1 and Part 2 contributions. Source: [`sql/about.sql`](sql/about.sql) |
| `users` | Manager accounts: unique username, bcrypt password hash and lockout columns. Source: [`sql/users.sql`](sql/users.sql) |

All four tables are merged into one file for submission: [`sql/cos10026_web.sql`](sql/cos10026_web.sql). It drops and recreates every table, so it can be imported again safely. The per-table files are kept as each member's source.

### Assets

- `styles/style.css`: shared and page-specific styling.
- `styles/images/`: background patterns used by the CSS.
- `images/`: logo, cover image and group photo.
- `media/video.mp4`: brand introduction video.

## Security

- All form validation happens on the server. Input is trimmed and has slashes stripped before it is checked, and every value is HTML-escaped when it is shown on a page.
- Every query that uses input is a prepared statement.
- Passwords are stored only as bcrypt hashes and checked with `password_verify()`. A wrong username and a wrong password give the same message.
- `manage.php` requires a logged-in session. The session ID is renewed at login, and logging out destroys the session and its cookie.
- After 3 wrong passwords the account is locked for 5 minutes.
- The login form and the manager's forms carry a CSRF token.
- The minimum requirements use no JavaScript.

## Notes

The email address `careers@edbridge.example` is a fictional demonstration contact. The application form is for assessment testing, not real recruitment.

## Credits and GenAI use

| Tool | Part | Used for |
| --- | --- | --- |
| [OpenAI Codex](https://openai.com/codex/) | Part 1 | Drafting and editing webpage content, and CSS logo cropping |
| [Gemini](https://gemini.google.com/) (Argon) | Part 1 | Generating the Edbridge logo and brand intro video |
| [Claude](https://www.anthropic.com/claude) (Anthropic) | Part 2 | Assisting with the CSRF protection on the login and manager forms (Tran Trung Tin) |

The AI output was later evaluated and tested before it was merged. Team details and task information were supplied by W3bb.
