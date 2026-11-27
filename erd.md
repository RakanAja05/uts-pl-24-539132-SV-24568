# ERD — Fitur Pencatatan & Riwayat Penyiraman Tanaman

## Diagram Relasi Entitas

```mermaid
erDiagram
    users ||--o{ watering_logs : "mencatat"
    plants ||--o{ watering_logs : "memiliki"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    plants {
        bigint id PK
        varchar name
        varchar species
        int watering_interval_days
        text notes
        timestamp created_at
        timestamp updated_at
    }

    watering_logs {
        bigint id PK
        bigint plant_id FK "NOT NULL, CASCADE"
        bigint user_id FK "NOT NULL, CASCADE"
        date watered_on "NOT NULL"
        smallint amount_ml "NOT NULL, CHECK 50..5000"
        varchar notes "NULL, max 255"
        timestamp created_at
        timestamp updated_at
    }
```

## Spesifikasi Tabel `watering_logs`

| Kolom | Tipe Data | Nullable | Key / Index | Aturan / Constraint |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `NO` | `PRIMARY KEY` | Auto increment |
| `plant_id` | `BIGINT UNSIGNED` | `NO` | `FK`, `UNIQUE (plant_id, watered_on)` | `REFERENCES plants(id) ON DELETE CASCADE` |
| `user_id` | `BIGINT UNSIGNED` | `NO` | `FK` | `REFERENCES users(id) ON DELETE CASCADE` |
| `watered_on` | `DATE` | `NO` | `UNIQUE (plant_id, watered_on)` | Tanggal aktual penyiraman (`YYYY-MM-DD`) |
| `amount_ml` | `SMALLINT UNSIGNED` | `NO` | — | `CHECK (amount_ml >= 50 AND amount_ml <= 5000)` pada MySQL 8 |
| `notes` | `VARCHAR(255)` | `YES` | — | Catatan kondisi tanaman saat disiram |
| `created_at` | `TIMESTAMP` | `YES` | — | Waktu pembuatan record |
| `updated_at` | `TIMESTAMP` | `YES` | — | Waktu pembaruan terakhir |

## Batas Tanggung Jawab: Constraint Database vs Aturan Bisnis Aplikasi

1. **Aturan yang Ditegakkan di Database (Migrasi `watering_logs`):**
   - **Integritas Referensial (`FOREIGN KEY ... ON DELETE CASCADE`):** `plant_id` wajib merujuk `plants.id` dan `user_id` wajib merujuk `users.id`. Menghapus tanaman atau user otomatis membersihkan log terkait tanpa menyisakan *orphan records*.
   - **Integritas Atribut Wajib (`NOT NULL`):** `plant_id`, `user_id`, `watered_on`, dan `amount_ml` dilarang `NULL`; `notes` eksplisit `NULLABLE`.
   - **Keunikan Penyiraman Harian (`UNIQUE (plant_id, watered_on)` — `watering_logs_plant_date_unique`):** Menjamin satu tanaman tidak bisa memiliki dua log di tanggal yang sama bahkan jika dua request paralel lolos validasi aplikasi secara bersamaan.
   - **Rentang Takaran Air (`CHECK (amount_ml >= 50 AND amount_ml <= 5000)` — `chk_watering_amount_ml`):** Ditegakkan di MySQL 8 agar nilai takaran tidak valid tertolak di level storage.

2. **Aturan Bisnis yang Ditegakkan di Layer Aplikasi:**
   - **Jeda Anti-Overwatering (`ceil(watering_interval_days / 2)` hari):** Bergantung pada nilai `watering_interval_days` di tabel `plants` dan `MAX(watered_on)` tanaman tersebut, sehingga dievaluasi di `WateringLogController` dengan response `422 Unprocessable Entity`.
   - **Larangan Tanggal Masa Depan (`watered_on <= today`):** Bergantung pada tanggal sistem saat request diterima.
