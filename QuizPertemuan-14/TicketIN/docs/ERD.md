# ERD TIKETIN

Skema lengkap: [`tiketin_schema.sql`](tiketin_schema.sql) · sumber kebenaran: `app/Database/Migrations`.

```mermaid
erDiagram
    roles ||--o{ users : "role_id"
    users ||--o{ events : "organizer_id"
    event_categories ||--o{ events : "category_id"
    events ||--o{ ticket_categories : "event_id"
    users ||--o{ bookings : "user_id"
    events ||--o{ bookings : "event_id"
    bookings ||--o{ booking_items : "booking_id"
    ticket_categories ||--o{ booking_items : "ticket_category_id"
    bookings ||--o{ payments : "booking_id"
    payments ||--o{ payment_logs : "payment_id"
    booking_items ||--o{ e_tickets : "booking_item_id"
    events ||--o{ e_tickets : "event_id"
    e_tickets ||--o{ check_ins : "e_ticket_id"
    users ||--o{ check_ins : "officer_id"
    users ||--o{ activity_logs : "user_id"
    events ||--o{ event_officers : "event_id"
    users ||--o{ event_officers : "officer_id"

    users { int id PK; tinyint role_id FK; varchar email UK; varchar password; enum status; datetime deleted_at }
    events { int id PK; int organizer_id FK; int category_id FK; varchar slug UK; date event_date; enum status }
    ticket_categories { int id PK; int event_id FK; decimal price; int quota; int reserved_qty; int sold_qty; smallint max_per_order; datetime sale_start; datetime sale_end }
    bookings { int id PK; varchar booking_code UK; int user_id FK; int event_id FK; decimal subtotal; decimal admin_fee; decimal discount; decimal total_amount; enum status; datetime expired_at }
    booking_items { int id PK; int booking_id FK; int ticket_category_id FK; varchar ticket_name; smallint quantity; decimal unit_price; text attendees }
    payments { int id PK; int booking_id FK; varchar payment_reference UK; varchar gateway; varchar payment_method; decimal amount; enum payment_status }
    e_tickets { int id PK; int booking_item_id FK; int event_id FK; varchar ticket_code UK; char qr_token UK; enum status; datetime used_at }
    check_ins { int id PK; int e_ticket_id FK; int officer_id FK; int event_id FK; datetime checkin_time; enum status }
    payment_logs { int id PK; int payment_id FK; varchar gateway_event_id; mediumtext payload; tinyint signature_valid; varchar result }
```

## Penyesuaian terhadap rancangan PRD (bagian 8.1)

| Tabel | Tambahan | Alasan |
|---|---|---|
| users | `reset_token_hash`, `reset_expires_at`, `last_login_at`, `deleted_at` | Lupa password (FR-004), audit, soft delete |
| events | `city`, `deleted_at`; status `pending` | Filter kota (FR-017), soft delete, mekanisme persetujuan admin opsional |
| ticket_categories | `description`, `status`, `deleted_at` | FR-025 aktif/nonaktif, soft delete |
| bookings | `customer_name/email/phone`, `paid_at` | Data pemesan (FR-030) & laporan |
| booking_items | `ticket_name`, `attendees` (JSON) | Snapshot nama/harga & data peserta per tiket |
| payments | `gateway`, `checkout_url`, `gateway_reference`, `verified_by`, `notes` | Multi-gateway, verifikasi manual, catatan refund |
| e_tickets | `event_id`, `used_at` | Query check-in cepat & rekap kehadiran |
| check_ins | `event_id`, `message` | Rekap per acara, alasan penolakan scan |
| payment_logs | `result`, `ip_address` | Audit & idempotency callback |
| activity_logs | `user_agent` | Audit |
