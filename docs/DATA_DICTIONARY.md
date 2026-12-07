# SASKEH CARGO — Data Dictionary

## 1. `users`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, Auto Increment | Primary user identifier |
| `name` | `VARCHAR(255)` | NOT NULL | Full name |
| `email` | `VARCHAR(255)` | UNIQUE, NOT NULL | Login email address |
| `password` | `VARCHAR(255)` | NOT NULL | Bcrypt hashed password |
| `role` | `ENUM('admin','operator','customer')` | INDEX, DEFAULT `'customer'` | RBAC role |
| `company_name` | `VARCHAR(255)` | NULLABLE | Organization name |
| `phone` | `VARCHAR(30)` | NULLABLE | Contact phone |
| `created_at` / `updated_at` | `TIMESTAMP` | NULLABLE | Timestamps |

## 2. `personal_access_tokens`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | Token ID |
| `tokenable_type` / `tokenable_id` | `MORPHS` | INDEX | Polymorphic owner (`App\Models\User`) |
| `name` | `VARCHAR(255)` | NOT NULL | Token device/client name |
| `token` | `VARCHAR(64)` | UNIQUE | SHA-256 hashed Bearer token |
| `abilities` | `TEXT` | NULLABLE | JSON abilities |
| `last_used_at` / `expires_at` | `TIMESTAMP` | NULLABLE | Usage & expiration metadata |

## 3. `carriers`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | Carrier ID |
| `name` | `VARCHAR(255)` | NOT NULL | Carrier company name |
| `code` | `VARCHAR(20)` | UNIQUE | Short carrier code (e.g., `MAEU`) |
| `type` | `ENUM('Ocean','Air','Road','Rail')` | INDEX | Freight type |
| `contact_email` | `VARCHAR(255)` | NULLABLE | Carrier support email |
| `contact_phone` | `VARCHAR(40)` | NULLABLE | Carrier phone |
| `website` | `VARCHAR(255)` | NULLABLE | Carrier website URL |
| `status` | `ENUM('Active','Inactive')` | INDEX | Operational availability |

## 4. `locations`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | Hub/Location ID |
| `name` | `VARCHAR(255)` | NOT NULL | Port/Airport/Warehouse name |
| `code` | `VARCHAR(20)` | UNIQUE | UN/LOCODE or hub code (e.g., `IDJKT`) |
| `type` | `ENUM('Port','Airport','Warehouse','Distribution Center')` | NOT NULL | Facility classification |
| `country` | `VARCHAR(100)` | INDEX | Country |
| `region` | `VARCHAR(60)` | INDEX, NULLABLE | Continent / maritime region (e.g., `Asia`, `Europe`) |
| `city` | `VARCHAR(100)` | INDEX | City |
| `address` | `VARCHAR(255)` | NULLABLE | Street address |
| `latitude` | `DECIMAL(10,7)` | NOT NULL | Latitude coordinate |
| `longitude` | `DECIMAL(10,7)` | NOT NULL | Longitude coordinate |

## 5. `shipments`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | Shipment ID |
| `shipment_number` | `VARCHAR(50)` | UNIQUE | Tracking reference (e.g., `SKH-2026-1001`) |
| `customer_id` | `BIGINT UNSIGNED` | FK → `users.id` | Owning customer |
| `carrier_id` | `BIGINT UNSIGNED` | FK → `carriers.id` | Assigned carrier |
| `origin_id` | `BIGINT UNSIGNED` | FK → `locations.id` | Origin hub |
| `destination_id` | `BIGINT UNSIGNED` | FK → `locations.id` | Destination hub |
| `cargo_type` | `VARCHAR(150)` | NOT NULL | Cargo classification |
| `transport_mode` | `ENUM('Sea Freight','Air Freight','Land Transport','Multimodal')` | NOT NULL | Transport mode |
| `total_packages` | `INT` | DEFAULT `1` | Package count |
| `total_weight` | `DECIMAL(10,2)` | DEFAULT `0.00` | Weight in kg |
| `total_volume` | `DECIMAL(10,2)` | DEFAULT `0.00` | Volume in m³ |
| `shipping_cost` | `DECIMAL(12,2)` | DEFAULT `0.00` | Freight cost |
| `expected_departure` | `DATETIME` | NOT NULL | Scheduled departure |
| `expected_arrival` | `DATETIME` | INDEX | Baseline scheduled arrival |
| `estimated_arrival` | `DATETIME` | NOT NULL | Current ETA |
| `actual_arrival` | `DATETIME` | NULLABLE | Actual delivery timestamp |
| `current_status` | `ENUM(...)` | INDEX | Lifecycle state (`CREATED`..`DELIVERED`, `DELAYED`, `EXCEPTION`, `CANCELLED`) |
| `is_delayed` | `BOOLEAN` | INDEX | True when ETA > expected_arrival (past threshold) |
| `delay_hours` | `INT` | DEFAULT `0` | Delay duration in hours |
| `delay_severity` | `ENUM('LOW','MEDIUM','HIGH')` | NULLABLE | `0-6h`: LOW, `>6-24h`: MEDIUM, `>24h`: HIGH |
| `delay_threshold_hours` | `INT` | DEFAULT `0` | Configurable tolerance hours |
| `delay_reason` | `TEXT` | NULLABLE | Explanation of delay |

## 6. `shipment_items`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | Item ID |
| `shipment_id` | `BIGINT UNSIGNED` | FK → `shipments.id` (CASCADE) | Parent shipment |
| `item_name` | `VARCHAR(255)` | NOT NULL | Consignment item title |
| `quantity` | `INT` | DEFAULT `1` | Unit quantity |
| `weight` | `DECIMAL(10,2)` | DEFAULT `0.00` | Weight in kg |
| `declared_value` | `DECIMAL(12,2)` | DEFAULT `0.00` | Customs declared value |
| `hs_code` | `VARCHAR(50)` | NULLABLE | Harmonized System tariff code |

## 7. `tracking_events`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | Event ID |
| `shipment_id` | `BIGINT UNSIGNED` | FK → `shipments.id` (CASCADE), COMPOSITE INDEX | Parent shipment |
| `status` | `VARCHAR(50)` | INDEX | Milestone status |
| `transport_mode` | `VARCHAR(10)` | INDEX, NULLABLE | Segment mode (`SEA`, `LAND`, `AIR`) |
| `location_id` | `BIGINT UNSIGNED` | FK → `locations.id` (NULL ON DELETE) | Optional hub link |
| `location_name` | `VARCHAR(150)` | NOT NULL | Checkpoint label |
| `latitude` / `longitude` | `DECIMAL(10,7)` | NULLABLE | GPS waypoint coordinates |
| `event_time` | `DATETIME` | COMPOSITE INDEX | Chronological timestamp |
| `description` | `TEXT` | NOT NULL | Milestone details |
| `is_exception` | `BOOLEAN` | DEFAULT `false` | Exception highlight flag |
| `created_by` | `BIGINT UNSIGNED` | FK → `users.id` (NULL ON DELETE) | Logging actor |

## 8. `shipment_exceptions`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | Exception ID |
| `shipment_id` | `BIGINT UNSIGNED` | FK → `shipments.id` (CASCADE) | Parent shipment |
| `exception_type` | `ENUM('CUSTOMS_HOLD','WEATHER_DELAY','PORT_CONGESTION','DAMAGED','MISROUTED','DOCUMENTATION_ISSUE')` | INDEX | Incident category |
| `severity` | `ENUM('LOW','MEDIUM','HIGH')` | DEFAULT `'MEDIUM'` | Impact severity |
| `status` | `ENUM('OPEN','INVESTIGATING','RESOLVED')` | INDEX | Workflow state |
| `detected_at` / `resolved_at` | `DATETIME` | NULLABLE on resolved | Detection & resolution timestamps |
| `notes` / `resolution_notes` | `TEXT` | NULLABLE | Incident & resolution details |

## 9. `notifications`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | Notification ID |
| `user_id` | `BIGINT UNSIGNED` | FK → `users.id` (CASCADE), COMPOSITE INDEX | Recipient user |
| `shipment_id` | `BIGINT UNSIGNED` | FK → `shipments.id` (NULL ON DELETE) | Related shipment |
| `title` / `message` | `VARCHAR` / `TEXT` | NOT NULL | Alert content |
| `type` | `VARCHAR(50)` | DEFAULT `'system'` | `status_change`, `delay`, `exception`, `system` |
| `is_read` / `read_at` | `BOOLEAN` / `DATETIME` | COMPOSITE INDEX | Read receipt state |

## 10. `audit_logs`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | Log ID |
| `user_id` | `BIGINT UNSIGNED` | FK → `users.id` (NULL ON DELETE) | Actor |
| `action` | `VARCHAR(100)` | INDEX | Operation name (e.g., `CREATE_SHIPMENT`) |
| `entity_type` / `entity_id` | `VARCHAR(100)` / `BIGINT` | COMPOSITE INDEX | Target model & ID |
| `old_values` / `new_values` | `JSON` | NULLABLE | Before/after state snapshots |
| `ip_address` | `VARCHAR(45)` | NULLABLE | Client IP address |
