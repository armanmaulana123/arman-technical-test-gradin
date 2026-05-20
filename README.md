# Couriers API — Technical Test (Gradin)

API JSON sederhana untuk master data **Courier** (Kurir). Dibangun dengan Laravel 13
sebagai jawaban atas technical test Gradin.

Fokus penilaian: pemahaman brief, kerapian kode, best practices Laravel, dan
kelengkapan feature test.

## Stack

- PHP **8.3+** (dikembangkan di PHP 8.4)
- Laravel **13.x**
- PostgreSQL **15** (production/dev) — kompatibel dengan MySQL/SQLite tanpa
  perubahan kode (search pakai `LOWER(name) LIKE`, bukan `ILIKE`)
- PHPUnit dengan **SQLite in-memory** untuk test (zero-setup)

## Setup

```bash
git clone <repo-url> couriers-app
cd couriers-app

composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` dan isi `DB_PASSWORD` Postgres Anda, lalu:

```bash
createdb -U postgres couriers_app          # atau buat manual via pgAdmin
php artisan migrate
php artisan serve                           # http://127.0.0.1:8000
```

Test (tidak butuh Postgres — pakai SQLite in-memory):

```bash
php artisan test
```

## Skema Tabel `couriers`

| Kolom            | Tipe                       | Catatan                           |
| ---------------- | -------------------------- | --------------------------------- |
| `id`             | bigint, PK                 |                                   |
| `name`           | string                     | indexed (untuk search & sort)     |
| `email`          | string, unique             |                                   |
| `phone`          | string(25)                 |                                   |
| `nik`            | string(32), nullable, uniq | NIK Indonesia, opsional           |
| `level`          | tinyint                    | **1..5**, indexed                 |
| `vehicle_type`   | string(32), nullable       | `motorcycle\|car\|bicycle\|van`   |
| `vehicle_plate`  | string(16), nullable       |                                   |
| `address`        | text, nullable             |                                   |
| `is_active`      | boolean, default `true`    |                                   |
| `created_at`     | timestamp                  | "tanggal didaftarkan"             |
| `updated_at`     | timestamp                  |                                   |

## Endpoints

Semua endpoint di-prefix `/api`, return JSON, dibalut `data` (Laravel API Resource).

| Method   | Path                       | Aksi                                  |
| -------- | -------------------------- | ------------------------------------- |
| `GET`    | `/api/couriers`            | list paginated (filter + sort)        |
| `POST`   | `/api/couriers`            | create — validasi penuh               |
| `GET`    | `/api/couriers/{id}`       | detail satu kurir                     |
| `PATCH`  | `/api/couriers/{id}`       | partial update — validasi penuh       |
| `DELETE` | `/api/couriers/{id}`       | hapus, return `204 No Content`        |

### `GET /api/couriers` — query params

| Param        | Contoh              | Efek                                                          |
| ------------ | ------------------- | ------------------------------------------------------------- |
| `search`     | `budi+agung`        | match semua token (case-insensitive) di `name`. Mis. `budi+agung` cocok dengan "Budiono Hadi Agung". |
| `level`      | `2,3`               | filter `level IN (2,3)`. Nilai di luar 1..5 di-skip.          |
| `sort`       | `registered_at`     | override default sort. Default `name` asc; `registered_at` maps ke `created_at` desc. |
| `direction`  | `asc` / `desc`      | override arah sort default.                                   |
| `per_page`   | `25`                | 1..100, default 15.                                           |

Contoh: `GET /api/couriers?search=budi+agung&level=2,3&sort=registered_at`.

### Contoh request store

```bash
curl -X POST http://127.0.0.1:8000/api/couriers \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{
    "name": "Budiono Hadi Agung",
    "email": "budi@example.test",
    "phone": "081234567890",
    "nik": "3201010101010001",
    "level": 3,
    "vehicle_type": "motorcycle",
    "vehicle_plate": "B 1234 ABC",
    "address": "Jl. Mawar No. 1"
  }'
```

## Test Coverage

`php artisan test` menjalankan 21 feature test (87 assertions) yang mencakup:

- **index**: default sort by name, pagination, sort override (registered_at),
  search multi-token case-insensitive, level CSV filter, level out-of-range
  di-skip, kombinasi search + level.
- **show**: semua field dikembalikan; 404 untuk id tak ada.
- **store**: persist ke DB, validasi field wajib, level 1..5, email unique,
  vehicle_type whitelist.
- **update**: modifikasi DB, email ignore-self, email unique vs courier lain,
  level invalid ditolak.
- **destroy**: row hilang dari DB; 404 untuk id tak ada.

## Catatan Desain

- **Cross-DB search.** Menggunakan `LOWER(name) LIKE LOWER(?)` (bukan `ILIKE`
  yang Postgres-only) supaya kode jalan baik di Postgres (production) maupun
  SQLite (test). Search query di-tokenize per whitespace dan semua token harus
  match (AND semantics).
- **Validasi.** `StoreCourierRequest` / `UpdateCourierRequest` memisahkan
  validasi dari controller. Update pakai `Rule::unique()->ignore($id)` untuk
  email & nik supaya kurir bisa diupdate tanpa mengubah field unique-nya.
- **API Resource.** `CourierResource` mengontrol bentuk response — `is_active`
  jelas boolean, timestamp ISO-8601.
- **Test isolation.** Test pakai SQLite in-memory (lihat `phpunit.xml`) +
  `RefreshDatabase` — reviewer tidak perlu setup DB test terpisah.

## Struktur Penting

```
app/
├── Http/
│   ├── Controllers/Api/CourierController.php   # thin controller
│   ├── Requests/StoreCourierRequest.php        # validasi create
│   ├── Requests/UpdateCourierRequest.php       # validasi update
│   └── Resources/CourierResource.php           # JSON shape
└── Models/Courier.php                          # scopes: search(), levels()
database/
├── factories/CourierFactory.php                # untuk test
└── migrations/..._create_couriers_table.php
routes/api.php                                  # apiResource
tests/Feature/CourierApiTest.php                # 21 tests
```
