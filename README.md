# Pixelforge Image Generation Platform

A robust, Clean Architecture-based image generation application built with Laravel, Vue 3 (Inertia.js), and Tailwind CSS. Integrated with the Pixelforge AI API.

## 🚀 Key Features

- **Asynchronous Image Generation:** Real-time status tracking (Queued -> Processing -> Succeeded/Failed).
- **Nano-Precision Financials:** Implemented using BigInt to handle fractional cents with zero rounding errors.
- **Credit System:** Users can "buy" credits and must have a sufficient balance to generate images.
- **Robust Webhooks:** Secure signature verification (HMAC-SHA256) and idempotency logic.
- **Admin Reporting:** Aggregated daily reports on spend, provider costs, and profit.
- **Gallery UI:** Responsive grid-based gallery with live polling updates.

## 🛠 Tech Stack

- **Backend:** Laravel 11/13 (PHP 8.3+)
- **Frontend:** Vue 3, Inertia.js, Shadcn-Vue, Tailwind CSS
- **Database:** SQLite (Default)
- **Architecture:** Strict Clean Architecture (Domain, Application, Infrastructure layers)

---

## 🏁 Getting Started

### 1. Requirements
- PHP 8.3 or higher
- Node.js & NPM
- Composer

### 2. Installation
```bash
# Clone the repository and enter the directory
git clone <repository-url>
cd tiago-pixelforge

# Install PHP dependencies
composer install

# Install Frontend dependencies
npm install

# Setup Environment
cp .env.example .env
php artisan key:generate
```

### 3. Database Setup
```bash
# Create SQLite database file
touch database/database.sqlite

# Run migrations
php artisan migrate
```

### 4. Configure Pixelforge API
Add your credentials to the `.env` file:
```env
PIXELFORGE_KEY=your_api_key_here
PIXELFORGE_WEBHOOK_SECRET=your_webhook_secret_here
```

### 5. Running the Application
Open two terminals:

**Terminal 1 (Backend):**
```bash
php artisan serve
```

**Terminal 2 (Frontend):**
```bash
npm run dev
# OR for production build:
npm run build
```

---

## 📡 Webhooks & Syncing

### Local Development (Webhook Tunnel)
To receive status updates locally, use a tunnel (e.g., ngrok):
1. Run `ngrok http 8000`.
2. Set the Webhook URL in Pixelforge Dashboard to `https://<your-id>.ngrok-free.app/webhooks/pixelforge`.

### Manual Sync Command
If you don't have a tunnel, you can manually sync statuses from the API:
```bash
php artisan pixelforge:sync
```

---

## 🛤 Application Routes

### Public
- `GET  /` : Welcome page.
- `POST /webhooks/pixelforge` : Secured webhook endpoint.

### Authenticated (Users)
- `GET  /dashboard` : User dashboard.
- `GET  /generations` : Image gallery and credit balance.
- `GET  /generations/create` : Image generation form with live cost estimation.
- `POST /generations` : Submit a new generation request.
- `POST /balance/add` : Simulate purchasing credits.

### Admin
- `GET  /admin/reports` : Financial reports (Revenue, Costs, Profit).

---

## 🏗 Architecture Overview

The project follows **Clean Architecture** principles to ensure maintainability and testability:

1.  **Domain Layer (`app/Domain`):** Pure PHP entities (`User`, `Generation`), Value Objects (`Money`), and Repository Interfaces. No dependencies on Laravel/Eloquent.
2.  **Application Layer (`app/Application`):** Use Cases (e.g., `RequestImageGeneration`, `ProcessWebhook`) that orchestrate business logic using domain abstractions.
3.  **Infrastructure Layer (`app/Infrastructure`):** Framework-specific implementations, including Eloquent Repositories, Pixelforge API Client, and Webhook Verifiers.
4.  **Interface Layer (`app/Http`):** Controllers that handle requests and map Data to/from the Application layer.

---

**Developed for the Senior Product Engineer Assessment.**
