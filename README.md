# Shofiq Rahman — Publishing CMS

A full-stack Bengali literary & publishing platform built with **Laravel 12**, **Inertia.js 2**, **Vue 3**, and **Tailwind CSS**, featuring a monochrome white-and-black editorial design with an archival paper-texture public reading experience and a role-based admin/author dashboard.

---

## Features

### Public Reading & Discovery
- **Editorial Home**: Configurable banner carousel, featured author card, latest essays/articles, and latest books.
- **Blog & Articles (`/blog`, `/lekha/{slug}`)**: Markdown-rendered posts sanitized with DOMPurify, reading progress bar, reading-time estimate, category & genre filtering, full-text search (`/search`), social share + copy-link bar, likes, and threaded comments.
- **Books Catalog (`/books`, `/books/{slug}`)**: Filterable by keyword, language, year, category, and genre; tracked external purchase links (`/go/book-link/{link}` with click analytics); likes & comments.
- **Author About Page (`/about`)**: Author biography, birthdate, social links, achievements, and timeline of life events.
- **Contact & Feeds**: Rate-limited contact form (`/contact`) with queued admin notifications and auto-replies, plus RSS (`/feed`), XML Sitemap (`/sitemap.xml`), and `robots.txt`.

### Admin & Author Dashboard (`/dashboard`)
- **Role-Based Access**:
  - **Authors & Admins**: Manage Posts (draft, published, scheduled), Books & Purchase Links, Categories, Genres, Comment Moderation, About Profile / Achievements / Events, Settings, and SEO Manager & Content Analyzer.
  - **Admins Only**: Manage Users (roles, active status, password resets), Homepage Banners & Author Card, and Contact Messages Inbox & Email Replies.
- **Media & Uploads**: Managed via `public` disk (`storage/app/public`) with automatic preview and old-file cleanup.
- **UX Polish**: Toast notifications wired to Inertia flash state, accessible confirmation modals (`ConfirmModal.vue`), and a clean workspace isolated from the public paper texture.

---

## Tech Stack

- **Backend**: PHP 8.2+, Laravel 12, Inertia Laravel 2, Laravel Sanctum 4, Tightenco Ziggy 2
- **Frontend**: Vue 3, Inertia Vue 3, Tailwind CSS 3 (`@tailwindcss/forms`, `@tailwindcss/typography`), Vite 7, `markdown-it`, `dompurify`, `axios`
- **Quality & Testing**: PHPUnit 11, Larastan / PHPStan (Level 4), Laravel Pint, Node built-in test runner (`node --test`)

---

## Local Setup

### Quick Setup
```bash
composer setup
```

### Manual Setup
1. **Install dependencies**
   ```bash
   composer install
   npm install
   ```
2. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your database and mail credentials (default local mailer is `log`).
3. **Run migrations, seeders & storage link**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
4. **Build assets & start development servers**
   ```bash
   npm run build
   composer dev
   ```
   `composer dev` runs the Laravel server, queue listener, Pail logs, and Vite dev server concurrently.

---

## Default Seeded Accounts

After running `php artisan db:seed` (`AdminUserSeeder` / `DemoDataSeeder`):

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `password123` |
| **Author** | `author@writer.bd` | `author123` |
| **Reader** | `reader@writer.bd` | `reader123` |

> Change or remove seeded accounts before deploying to production.

---

## Scheduled Publishing & Queues

- **Scheduled Posts**: `routes/console.php` schedules `posts:publish-scheduled` every minute. Run `php artisan schedule:work` locally or configure a cron job in production (`* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`).
- **Queued Emails**: Contact notifications and replies implement `ShouldQueue`. Run `php artisan queue:work` (or `queue:listen` via `composer dev`).

See [docs/deployment.md](docs/deployment.md) for full deployment and verification notes.

---

## Testing & Code Quality

```bash
# Backend feature & unit tests (PHPUnit)
php artisan test

# Frontend regression tests (Node test runner)
npm test

# Static analysis (PHPStan / Larastan)
php vendor/bin/phpstan analyse --memory-limit=1G

# Code style check (Laravel Pint)
php vendor/bin/pint --test

# Production asset build (Vite)
npm run build
```

---

## Project Structure

```text
app/
├── Console/Commands/       # Scheduled post publisher
├── Http/
│   ├── Controllers/        # Public, Auth, and Dashboard controllers
│   ├── Middleware/         # EnsureAdmin, EnsureActiveUser, CachePublicResponses, HandleInertiaRequests
│   └── Requests/           # FormRequest validation classes
├── Jobs/ & Mail/           # Queued contact notification & reply mailers
├── Models/                 # Post, Book, BookLink, Category, Genre, Comment, Like, Setting, Author*
├── Policies/               # Ownership & moderation policies
└── Services/               # SlugService, TermSyncService
resources/
├── css/app.css             # Typography, monochrome tokens, paper texture & component classes
├── js/
│   ├── Components/         # BookCard, PostCard, Comments, LikeButton, ConfirmModal, ToastContainer
│   ├── Layouts/            # AppLayout (public), GuestLayout (auth), AdminLayout (dashboard)
│   └── Pages/              # Public, Auth, and Dashboard Inertia pages
└── views/                  # app.blade.php, rss.blade.php, robots.blade.php, email templates
```

---

## Credits & License

- Crafted by [ProDo](https://prodo.top/) by [Shovon](https://jis.prodo.top/)
- Licensed under the [MIT License](https://opensource.org/licenses/MIT).
