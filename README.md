# Patinvo — Fish Pool Management

Patinvo is a web application for managing pond-based fish farming operations. Originally built with catfish (*ikan patin*) farming in mind, it can also be adapted for other types of pool-based aquaculture.

**Live Demo:** [https://patinvo.sbs](https://patinvo.sbs)

Built to solve a real-world problem, Patinvo is actively used in day-to-day fish farming operations, including managing our own fish ponds. It's not just a demo or a side project; it's a practical tool developed from actual farming needs.

## Features

- **Pool Management** — Create and configure fish ponds, and assign managers or users to individual pools.
- **Farming Cycle Tracking** — Manage farming cycles for each pool, from initial stocking to harvest.
- **Expense Tracking** — Record fish feed purchases and general operational expenses for each farming cycle.
- **Harvest Management** — Record harvests by weight and category, including selling prices.
- **Profit & Financial Reports** — Track operational costs, harvest revenue, and profitability per farming cycle or across multiple periods.
- **Excel Exports** — Generate downloadable `.xlsx` reports for expenses, harvests, profitability, summaries, and combined reporting periods.
- **Multi-user Access** — Allow multiple users to collaborate and manage the same fish pool.

## Built for Mobile

Patinvo is designed with a **mobile-first approach**, since smartphones are the primary devices used to manage day-to-day fish farming operations.

- **Responsive Interface** — Optimized for smartphone screens while remaining accessible on tablets and desktop computers.
- **Progressive Web App (PWA)** — Install Patinvo directly on supported devices and use it through an app-like experience without downloading it from an app store.
- **Easy Access** — Open it through a browser or install it on your device for convenient access from your home screen.

## Planned Features

- [ ] PDF report exports (alongside the existing Excel exports).

## Tech Stack

| Component | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Authentication | Laravel Sanctum |
| Frontend | React 19, React Router 7 |
| Build Tool | Vite |
| Styling | Tailwind CSS 4 |
| Spreadsheet Generation | PhpSpreadsheet |
| Database | SQLite (default), MySQL, or PostgreSQL |

## Screenshots

<table>
  <tr>
    <td width="50%">
      <img src="screenshots/pool_detail.png" width="100%" alt="Dashboard">
      <p align="center"><b>Pool detail</b></p>
    </td>
    <td width="50%">
      <img src="screenshots/expense_tracking.png" width="100%" alt="Pool Management">
      <p align="center"><b>Expense tracking</b></p>
    </td>
  </tr>
</table>

## Getting Started

### Requirements

- PHP 8.3+
- Composer
- Node.js and npm
- SQLite (or another supported database)

### Installation

Clone the repository:

```bash
git clone https://github.com/toscaconnery/patinvo.git
cd patinvo
```

Install dependencies:

```bash
composer install
npm install
```

Configure your environment:

```bash
cp .env.example .env
php artisan key:generate
```

Initialize the SQLite database:

```bash
touch database/database.sqlite
php artisan migrate
```

Build the frontend assets:

```bash
npm run build
```

Start the Laravel development server:

```bash
php artisan serve
```

Alternatively, run the backend and frontend development processes together:

```bash
composer run dev
```

## License

This project is open-source software licensed under the [MIT License](https://opensource.org/licenses/MIT).