# AGENTS.md — Pedoman Pengembangan Monorepo Plant Collection

## 1. Struktur & Teknologi Monorepo
- `backend/`: Laravel 13 (PHP 8.4) + Laravel Sanctum Bearer Auth + FrankenPHP, database produksi MySQL 8.0, database pengujian PHPUnit SQLite `:memory:`.
- `frontend/`: Vue.js 3 (Vite) dilayani Nginx 1.27 dengan reverse proxy `/api/*` ke `http://backend:8000`.
- `docker-compose.yml`: Orkestrasi container (`db`, `backend`, `frontend`, `prometheus`, `grafana`, `cadvisor`, `node-exporter`).

## 2. Urutan Kerja Wajib (Spec-Driven & TDD)
1. **Spesifikasi & Rencana**: Tulis `PRD.md` dan `plan.md` terlebih dahulu sebelum kode atau skema dibuat.
2. **Bentuk Data**: Definisikan relasi di `erd.md` dan tegakkan aturan integritas langsung pada migrasi database (`FOREIGN KEY`, `NOT NULL`, `UNIQUE`, `CHECK`).
3. **Kontrak API**: Definisikan endpoint, payload, response sukses, dan seluruh skenario error di `openapi.yaml`.
4. **Tes Dulu (TDD Red)**: Tulis dan commit feature test di `backend/tests/Feature/` sebelum implementasi controller/model, lalu verifikasi tes gagal. Jangan mengubah file tes setelah commit ini.
5. **Implementasi Backend (TDD Green)**: Implementasikan model, relasi, validasi, aturan bisnis, dan route hingga seluruh tes lulus tanpa melonggarkan assertion.
6. **Integrasi Frontend & Verifikasi Docker Compose**: Hubungkan antarmuka Vue 3 dan verifikasi end-to-end melalui `docker compose up -d --build`.

## 3. Konvensi Teknis & Verifikasi
- Format error validasi API harus konsisten `422 Unprocessable Entity` dengan struktur JSON `{"message": "The given data was invalid.", "errors": {"field": ["..."]}}`.
- Gunakan structured logging JSON (`who`, `what`, `why`) pada aksi penting dan error di controller.
- Jangan meng-commit file sementara seperti `backend/storage/framework/prometheus_metrics.json`.
- Verifikasi backend: `cd backend && composer test` (atau `php artisan test`).
- Verifikasi frontend: `cd frontend && npm run build`.
