# SASKEH CARGO — REST API Documentation

Base URL: `http://localhost:8000/api`

All responses use JSON format (`Accept: application/json`). Protected routes require header:
`Authorization: Bearer <token>`

## Status Codes
- `200 OK` — Successful read, update, or delete
- `201 Created` — Resource created
- `401 Unauthorized` — Missing, invalid, or revoked Bearer token
- `403 Forbidden` — Authenticated user lacks role/ownership permissions
- `404 Not Found` — Resource does not exist
- `422 Unprocessable Entity` — Validation error or invalid business state transition

---

## 1. Authentication

### `POST /api/register`
Registers a new `customer` account and returns a Bearer token.
```json
{
  "name": "Budi Santoso",
  "email": "budi@example.com",
  "company_name": "Nusantara Export",
  "phone": "+62812345678",
  "password": "password123",
  "password_confirmation": "password123"
}
```

### `POST /api/login`
Authenticates email & password and returns a Bearer token.
```json
{
  "email": "operator@saskehcargo.com",
  "password": "password"
}
```

### `POST /api/logout` *(Auth Required)*
Revokes the current Bearer token.

### `GET /api/user` *(Auth Required)*
Returns the authenticated user profile.

---

## 2. Shipments

### `GET /api/shipments` *(Auth Required)*
Server-side paginated, searchable, filterable, and role-scoped list (`customer` sees only own shipments).
Query parameters: `search`, `shipment_number`, `status`, `carrier_id`, `origin_id`, `destination_id`, `delayed` (`true`/`false`), `date_from`, `date_to`, `sort_by`, `sort_dir` (`asc`/`desc`), `per_page`.

### `POST /api/shipments` *(Operator / Admin Only)*
Creates a new shipment in `CREATED` status, generates items, logs initial tracking event, evaluates ETA delay rules, and writes audit log.
```json
{
  "customer_id": 3,
  "carrier_id": 1,
  "origin_id": 1,
  "destination_id": 6,
  "cargo_type": "Electronic Sensors",
  "transport_mode": "Sea Freight",
  "total_packages": 120,
  "total_weight": 2400,
  "shipping_cost": 8500,
  "expected_departure": "2026-12-01 08:00:00",
  "expected_arrival": "2026-12-10 12:00:00",
  "estimated_arrival": "2026-12-11 00:00:00"
}
```

### `GET /api/shipments/{id}` *(Auth Required — Owner or Ops)*
Returns shipment details with carrier, origin, destination, items, trackingEvents, and exceptions.

### `PUT /api/shipments/{id}` *(Operator / Admin Only)*
Updates shipment details; enforces lifecycle transitions and recalculates ETA delay severity.

### `DELETE /api/shipments/{id}` *(Operator / Admin Only)*
Deletes shipment and records audit log.

### `GET /api/shipments/{id}/tracking` *(Auth Required — Owner or Ops)*
Returns chronological tracking events for the shipment.

### `POST /api/shipments/{id}/tracking` *(Operator / Admin Only)*
Appends an immutable tracking event (validates lifecycle transition and chronological `event_time`).
```json
{
  "status": "BOOKED",
  "location_name": "Tanjung Priok International Port",
  "latitude": -6.10389,
  "longitude": 106.88333,
  "description": "Carrier booking confirmed."
}
```

---

## 3. Related Resources & External APIs

- `GET /api/dashboard` *(Auth Required)* — Role-scoped KPI analytics (`total_shipments`, `in_transit_count`, `delivered_count`, `delayed_count`, `open_exceptions_count`, `total_carriers`, `on_time_rate`, `avg_delay_hours`, `status_counts`, `exception_stats`)
- `GET /api/carriers` *(Auth Required)* — Paginated list of carriers
- `POST /api/carriers` *(Admin Only)* — Create a carrier
- `GET /api/locations` *(Auth Required)* — Paginated list of locations
- `POST /api/locations` *(Admin Only)* — Create a location
- `GET /api/shipments/{id}/exceptions` *(Auth Required — Owner or Ops)* — List shipment exceptions
- `POST /api/shipments/{id}/exceptions` *(Operator / Admin Only)* — Log a new exception (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`)
- `PATCH /api/exceptions/{id}` *(Operator / Admin Only)* — Transition exception (`OPEN`, `INVESTIGATING`, `RESOLVED`)
- `GET /api/notifications` *(Auth Required)* — List authenticated user's notifications
- `PATCH /api/notifications/{id}/read` *(Auth Required)* — Mark notification read
- `GET /api/vessels` *(Auth Required)* — List tracked vessels with freshness & region stats
- `GET /api/vessels/{id}` *(Auth Required)* — Vessel telemetry & authorized linked shipments
- `POST /api/vessels/sync` *(Operator / Admin Only)* — Trigger backend AIS sync (returns `503` if unconfigured/unavailable)
- `GET /api/weather?lat=-6.10&lng=106.88` *(Public)* — Weather API lookup
- `GET /api/geocode?q=Rotterdam` *(Public)* — OpenStreetMap Nominatim Geocoding lookup
