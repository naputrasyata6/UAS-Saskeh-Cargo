# SASKEH CARGO — System Architecture

## 1. Layered Architecture Diagram

```mermaid
flowchart LR
    Client["Browser (Blade + Tailwind + Leaflet + Chart.js)"] -->|Web Routes + CSRF + Session| WebCtrl["Web Controllers"]
    ApiClient["REST API Client / Postman"] -->|Bearer Token + JSON| ApiCtrl["API Controllers"]

    WebCtrl --> AuthMW["Auth / Role / Policy Middleware"]
    ApiCtrl --> TokenMW["ApiTokenMiddleware + Policies"]

    AuthMW --> Services["Business Service Layer"]
    TokenMW --> Services

    subgraph Services["Service Layer (app/Services)"]
        SS["ShipmentService\n(Lifecycle Validation & Querying)"]
        TS["TrackingService\n(Append-Only Chronological Events)"]
        ES["EtaService\n(Configurable Delay & Severity Rules)"]
        EX["ExceptionService\n(OPEN -> INVESTIGATING -> RESOLVED)"]
        CS["CargoSimulationService\n(Dynamic SEA/LAND/AIR Playback)"]
        NS["NotificationService"]
        AS["AuditService"]
        GS["GeocodingService\n(OSM Nominatim HTTP Client)"]
        WS["WeatherService\n(OpenWeather / Open-Meteo HTTP Client)"]
    end

    Services --> Models["Eloquent ORM Models"]
    Models --> MySQL[("MySQL 8 / MariaDB\n(saskeh_cargo)")]
    GS -->|HTTPS Timeout & Error Handling| Nominatim["OpenStreetMap Nominatim API"]
    WS -->|HTTPS Timeout & Error Handling| WeatherAPI["OpenWeatherMap / Open-Meteo API"]
```

## 2. Responsibility Separation

- **Routing & Middleware (`routes/web.php`, `routes/api.php`, `app/Http/Middleware/`)**: Separates session-based Blade views from stateless Bearer-token JSON endpoints (`ApiTokenMiddleware` backed by `personal_access_tokens`), enforcing `role` middleware and `ShipmentPolicy` gates at the server boundary.
- **Controllers (`app/Http/Controllers/`)**: Keep HTTP request validation, authorization checks, and response formatting thin; zero raw business rules live inside controllers.
- **Service Layer (`app/Services/`)**: Houses all transactional database operations (`DB::transaction`), strict shipment lifecycle state machine validation, configurable ETA/delay computation, exception workflows, audit logging, notifications, and resilient external API integrations.
- **Persistence (`app/Models/`, `database/migrations/`)**: Normalized relational schema in MySQL with foreign keys, unique constraints, and query indexes.
