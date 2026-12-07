# SASKEH CARGO — Entity Relationship Diagram (ERD)

## 1. Visual ERD (Mermaid)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "owns (customer_id)"
    USERS ||--o{ SHIPMENTS : "creates (created_by)"
    CARRIERS ||--o{ SHIPMENTS : "carries"
    VESSELS ||--o{ SHIPMENTS : "carries (optional)"
    VESSELS ||--o{ VESSEL_POSITIONS : "logs"
    LOCATIONS ||--o{ SHIPMENTS : "origin (origin_id)"
    LOCATIONS ||--o{ SHIPMENTS : "destination (destination_id)"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "records"
    LOCATIONS ||--o{ TRACKING_EVENTS : "checkpoint"
    USERS ||--o{ TRACKING_EVENTS : "logs"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "experiences"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reports/resolves"
    USERS ||--o{ NOTIFICATIONS : "receives"
    SHIPMENTS ||--o{ NOTIFICATIONS : "triggers"
    USERS ||--o{ AUDIT_LOGS : "performs"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin|operator|customer"
        string company_name
        string phone
    }
    CARRIERS {
        bigint id PK
        string name
        string code UK
        enum type "Ocean|Air|Road|Rail"
        string contact_email
        string contact_phone
        enum status "Active|Inactive"
    }
    LOCATIONS {
        bigint id PK
        string name
        string code UK
        enum type "Port|Airport|Warehouse|Distribution Center"
        string country
        string region
        string city
        decimal latitude
        decimal longitude
    }
    VESSELS {
        bigint id PK
        string mmsi UK
        string imo
        string name
        string vessel_type
        string flag_country
        decimal latitude
        decimal longitude
        enum data_source "live_ais|historical|demonstration"
        datetime last_ais_at
    }
    VESSEL_POSITIONS {
        bigint id PK
        bigint vessel_id FK
        decimal latitude
        decimal longitude
        decimal speed_knots
        decimal course
        datetime recorded_at
    }
    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        string cargo_type
        enum transport_mode
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        datetime actual_arrival
        enum current_status
        boolean is_delayed
        int delay_hours
        enum delay_severity "LOW|MEDIUM|HIGH"
    }
    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string item_name
        int quantity
        decimal weight
        decimal declared_value
    }
    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        string status
        string transport_mode "SEA|LAND|AIR"
        bigint location_id FK
        string location_name
        decimal latitude
        decimal longitude
        datetime event_time
        text description
        boolean is_exception
    }
    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        enum exception_type
        enum severity "LOW|MEDIUM|HIGH"
        enum status "OPEN|INVESTIGATING|RESOLVED"
        datetime detected_at
        datetime resolved_at
        text notes
    }
    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string title
        text message
        string type
        boolean is_read
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
        string ip_address
    }
```

## 2. Cardinality & Design Decisions

- **Users → Shipments (`1:N`)**: A customer user owns multiple shipments (`customer_id`), while an operator/admin user records creation (`created_by`). Foreign keys use `restrictOnDelete` on `customer_id` so users with shipment history cannot be deleted accidentally.
- **Carriers → Shipments (`1:N`)**: Each shipment is assigned to a single carrier (`carrier_id`). `restrictOnDelete` protects referential integrity.
- **Locations → Shipments (`1:N` twice)**: Separate foreign keys (`origin_id` and `destination_id`) reference `locations`, enabling distinct origin and destination hubs on the same table.
- **Shipments → Shipment Items (`1:N`)**: A shipment contains one or more line items (`cascadeOnDelete`).
- **Shipments → Tracking Events (`1:N`)**: Append-only historical log (`tracking_events`). Old events are never overwritten; `latestTrackingEvent()` uses `latestOfMany('event_time')`.
- **Shipments → Shipment Exceptions (`1:N`)**: Tracks operational incidents (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`) with detection and resolution timestamps.
- **Users / Shipments → Notifications (`1:N`)**: In-app notification inbox scoped per `user_id`.
- **Users → Audit Logs (`1:N`)**: Immutable change history capturing `old_values` and `new_values` JSON snapshots.
