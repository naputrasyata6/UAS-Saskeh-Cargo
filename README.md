# SASKEH CARGO — Global Shipment Management & Tracking Platform

**SASKEH CARGO** is a full-stack Laravel & MySQL logistics management and cargo tracking platform built for Web Programming 2 (CargoTrace Final Project). It unifies shipment lifecycle enforcement, chronological milestone tracking, interactive Leaflet.js & OpenStreetMap routing, deterministic ETA delay severity scoring, exception workflows, role-based dashboards, REST APIs, and external geocoding/weather integrations.

---

## Problem Statement & Solution

Logistics teams and shippers often struggle with fragmented shipment statuses, delayed visibility into customs holds or weather disruptions, and unvalidated status updates. **SASKEH CARGO** solves this by providing:
- A centralized MySQL-backed platform with strict server-side shipment lifecycle state validation (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`).
- Immutable chronological tracking events paired with live Leaflet.js + OpenStreetMap route visualization.
- Configurable ETA delay rules (`LOW`: 0–6h, `MEDIUM`: >6–24h, `HIGH`: >24h) and structured exception management (`OPEN → INVESTIGATING → RESOLVED`).
- Dedicated role-based interfaces and REST APIs for **Admin**, **Logistics Operator**, and **Customer** users.

---

## Tech Stack

- **Backend**: PHP 8.3+, Laravel 11 Framework
- **Database**: MySQL 8 / MariaDB (via Eloquent ORM, Migrations, Seeders)
- **Frontend**: Laravel Blade, Tailwind CSS, Vanilla JavaScript
- **Maps & Charts**: Leaflet.js + OpenStreetMap, Chart.js, Lucide Icons
- **REST API**: Token-authenticated JSON API (`personal_access_tokens` + `ApiTokenMiddleware`)
- **External APIs**: OpenStreetMap Nominatim Geocoding API & Open-Meteo / OpenWeatherMap Weather API (via Laravel HTTP Client)
- **Testing**: PHPUnit (Feature & Unit tests)

---

## Key Features

- **Landing Page & Public Tracking (`/`, `/track`)**: Hero tracking search, live database metrics, cargo service showcase, and public tracking timeline + route map.
- **Role-Based Dashboards**:
  - **Admin (`/admin/dashboard`)**: KPI cards, Chart.js status & carrier analytics, recent activity, user management, audit logs, and configurable delay threshold settings.
  - **Logistics Operator (`/operator/dashboard`)**: Managed shipments, delayed shipment alerts, inline exception resolution queue, and quick milestone recording.
  - **Customer (`/customer/dashboard`)**: Scoped shipment overview, ETA/delay indicators, route maps, and in-app notifications.
- **Shipment Management (`/shipments`)**: Full CRUD, server-side search, multi-filter (status, carrier, origin, destination, date range, delay status), sorting, and pagination.
- **Tracking Timeline & Interactive Map (`/tracking`, `/map`)**: Chronological milestone history (never overwriting old events), origin/destination/waypoint markers, and route polylines.
- **Carrier & Location Master Data (`/carriers`, `/locations`)**: CRUD with built-in OpenStreetMap Nominatim Geocoding lookup.
- **Exception Management (`/exceptions`)**: Supports `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE`.
- **Security**: Bcrypt password hashing, CSRF protection, server-side RBAC middleware & policies, input validation, mass-assignment protection, and audit trails.

---

## Demo Accounts (Seeded)

All seeded demo accounts use password: `password`

| Role | Email | Capabilities |
|---|---|---|
| **Admin** | `admin@saskehcargo.com` | Full system control, users, carriers, locations, audit logs, delay rules |
| **Logistics Operator** | `operator@saskehcargo.com` | Create/edit shipments, append tracking events, manage exceptions |
| **Customer** | `customer@saskehcargo.com` | View own shipments, timelines, maps, ETA alerts, and notifications |

---

## Installation & Local Setup

1. **Clone the repository and enter the project folder**
   ```bash
   git clone <repository-url>
   cd saskeh-cargo
   ```

2. **Install PHP dependencies (if `vendor/` is not already present)**
   ```bash
   composer install
   ```

3. **Configure environment variables**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your MySQL credentials (`DB_DATABASE=saskeh_cargo`, `DB_USERNAME=root`, `DB_PASSWORD=`) and optional `OPENWEATHER_API_KEY`.

4. **Create the MySQL database & run migrations + seeders**
   ```sql
   CREATE DATABASE saskeh_cargo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Run the local development server**
   ```bash
   php artisan serve
   ```
   Open `http://localhost:8000` in your browser.

---

## Running Automated Tests

The test suite uses an isolated in-memory SQLite database configured in `phpunit.xml` so it does not overwrite your MySQL development data.

```bash
php artisan test
```

Test coverage includes:
- Unit tests for configurable ETA delay detection and `LOW` / `MEDIUM` / `HIGH` severity tiers (`tests/Unit/EtaServiceTest.php`).
- Authentication, password hashing, role-based redirects, unauthenticated blocking (`302` / `401`), and server-side authorization (`tests/Feature/AuthAndAuthorizationTest.php`).
- Shipment CRUD, validation errors, customer isolation, strict lifecycle transitions, and append-only tracking history (`tests/Feature/ShipmentLifecycleAndTrackingTest.php`).
- REST API endpoints (including `/api/dashboard`, `/api/shipments`, `/api/vessels`), Bearer token revocation, exception resolution, and mocked external API timeout/error handling (`tests/Feature/RestApiAndExternalIntegrationTest.php`).
- Interactive map clustering across 102 international ports (`tests/Feature/InternationalPortsMapTest.php`), Cargo Shipment Simulation & dynamic multimodal markers (`tests/Feature/CargoSimulationTest.php`), and AIS telemetry parsing/freshness checks (`tests/Feature/AisVesselTrackingTest.php`).
- Full rendering of landing, tracking, map, carrier details, and role dashboards (`tests/Feature/PagesRenderAndFilterTest.php`).

Automated tests also run on every push and pull request via GitHub Actions (`.github/workflows/ci.yml`).

---

## Deployment (Railway & Docker)

The repository includes production-ready deployment files (`Dockerfile`, `docker/start.sh`, `railway.toml`, and `.dockerignore`) configured for **Railway** with MySQL:

1. **Create a Railway project** and deploy directly from this GitHub repository.
2. **Add a MySQL database** service in the same Railway project.
3. **Configure environment variables** in the web service:
   - `APP_NAME="SASKEH CARGO"`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}`
   - `APP_KEY=` *(generate via `php artisan key:generate --show`)*
   - `DB_CONNECTION=mysql`
   - `DB_URL=${{MySQL.MYSQL_URL}}`
   - `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`
   - `SEED_ON_EMPTY=true` *(automatically runs `db:seed` once when `users` is empty)*
4. **Generate a public domain** under *Settings → Networking → Generate Domain*.

On container startup, `docker/start.sh` automatically runs `php artisan migrate --force`, seeds initial demo data if the database is empty, caches configuration/routes/views, and serves the application over `$PORT` with health checks on `/up`.

---

## Database Design & ERD

The MySQL schema models users, carriers, locations, vessels, shipments, line items, append-only tracking events, exceptions, notifications, and audit logs. See the full cardinality and design decisions in [docs/ERD.md](docs/ERD.md) and [docs/DATA_DICTIONARY.md](docs/DATA_DICTIONARY.md).

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "owns / creates"
    CARRIERS ||--o{ SHIPMENTS : "carries"
    VESSELS ||--o{ SHIPMENTS : "carries (optional)"
    VESSELS ||--o{ VESSEL_POSITIONS : "logs"
    LOCATIONS ||--o{ SHIPMENTS : "origin / destination"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "records"
    LOCATIONS ||--o{ TRACKING_EVENTS : "checkpoint"
    USERS ||--o{ TRACKING_EVENTS : "logs"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "experiences"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reports / resolves"
    USERS ||--o{ NOTIFICATIONS : "receives"
    SHIPMENTS ||--o{ NOTIFICATIONS : "triggers"
    USERS ||--o{ AUDIT_LOGS : "performs"
```

---

## Technical Documentation

- [Entity Relationship Diagram (ERD)](docs/ERD.md)
- [Data Dictionary](docs/DATA_DICTIONARY.md)
- [System Architecture](docs/ARCHITECTURE.md)
- [REST API Documentation](docs/API_DOCUMENTATION.md)
- [Postman Collection (v2.1)](docs/SASKEH_CARGO_Postman_Collection.json)

---

## Known Limitations & Future Work

- Weather and geocoding rely on external HTTP providers (`Open-Meteo` / `OpenWeatherMap` and `OpenStreetMap Nominatim`); in offline environments, telemetry degrades gracefully with an unavailable indicator rather than throwing errors.
- Email notifications are logged via Laravel's `log` mailer in local development; production SMTP/queue workers can be enabled via `.env`.
- Future enhancements include live AIS/ADS-B carrier webhooks and automated PDF Waybill / Proof-of-Delivery exports.

---

## Attribution

- **Laravel Framework** (MIT License) — Backend MVC, Eloquent ORM, HTTP Client, Validation
- **Tailwind CSS** — Utility-first responsive styling
- **Leaflet.js & OpenStreetMap** (BSD-2-Clause / ODbL) — Interactive map rendering & Nominatim geocoding
- **Chart.js** (MIT License) — Dashboard analytics charts
- **Lucide Icons** (ISC License) — UI vector iconography
- **Open-Meteo / OpenWeatherMap** — Meteorological telemetry APIs
