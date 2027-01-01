# Patinvo — Fish Pool Management

Patinvo is a web app for managing pond-based fish farming operations — built with catfish ("patin") farming in mind, but flexible enough for other pool-based aquaculture.

**Live demo:** [patinvo.sbs](https://patinvo.sbs)

## What it does

- **Pool management** — create and configure pools, assign managers/users to each pool
- **Cycle tracking** — run farming cycles per pool, from stocking to harvest
- **Expense tracking** — log feed and general expenses per cycle
- **Harvest tracking** — record harvests by weight/category and track pricing
- **Profit & recap reports** — see cost vs. harvest value per cycle and across periods
- **Excel report exports** — generate expense, harvest, profit, summary, and combined-period reports as downloadable `.xlsx` files
- **Multi-user pools** — multiple users can be assigned to manage the same pool

### Planned

- [ ] PDF report exports (alongside the existing Excel exports)

## Tech stack

- **Backend:** Laravel 13 (PHP 8.3+), Sanctum for auth, PhpSpreadsheet for Excel generation
- **Frontend:** React 19, React Router, Vite, Tailwind CSS 4
- **Database:** SQLite by default (swap via `.env` for MySQL/Postgres)

## Getting started

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate

npm run build
php artisan serve
```

Or run backend and frontend together in dev mode:

```bash
composer run dev
```

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
