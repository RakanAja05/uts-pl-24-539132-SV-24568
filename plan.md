# Plan Implementasi — Fitur Pencatatan & Riwayat Penyiraman Tanaman

Rencana kerja terdiri dari **6 langkah atomik** yang dikerjakan berurutan. Setiap langkah menghasilkan **tepat satu commit** dan dapat diverifikasi selesai atau gagal secara mandiri tanpa membuka langkah berikutnya.

## Langkah 1 — Spesifikasi & Rencana Kerja
- **Target Commit:** `docs(spec): tulis PRD.md, AGENTS.md, dan plan.md fitur pencatatan penyiraman`
- **Cakupan Perubahan:** `AGENTS.md`, `PRD.md`, `plan.md`
- **Kriteria Selesai / Gagal Mandiri:** Selesai jika ketiga file tersedia di root repo, `PRD.md` <= 1 halaman dengan 4 bagian wajib serta 4 acceptance criteria terukur, dan `plan.md` memetakan 6 commit berurutan. Gagal jika ada bagian wajib PRD yang hilang atau acceptance criteria tidak bisa diuji.

## Langkah 2 — Bentuk Data & Migrasi Database
- **Target Commit:** `feat(db): tambah erd.md dan migrasi tabel watering_logs dengan constraint database`
- **Cakupan Perubahan:** `erd.md`, `backend/database/migrations/2026_11_27_000001_create_watering_logs_table.php`
- **Kriteria Selesai / Gagal Mandiri:** Selesai jika `erd.md` mendokumentasikan tabel, kolom, relasi, dan constraint, serta `php artisan migrate`, `php artisan migrate:rollback --step=1`, dan `php artisan migrate` berjalan bersih tanpa merusak test eksisting. Gagal jika migrasi gagal dijalankan atau tidak menegakkan `FOREIGN KEY`, `NOT NULL`, `UNIQUE (plant_id, watered_on)`, maupun `CHECK` pada database.

## Langkah 3 — Kontrak API OpenAPI
- **Target Commit:** `docs(contract): definisikan kontrak API penyiraman pada openapi.yaml`
- **Cakupan Perubahan:** `openapi.yaml`
- **Kriteria Selesai / Gagal Mandiri:** Selesai jika `openapi.yaml` valid secara sintaks YAML/OpenAPI 3.0.3, mendokumentasikan `GET` dan `POST /plants/{plant}/waterings`, keamanan `bearerAuth`, serta schema & contoh response `200`, `201`, `401`, `404`, dan `422`. Gagal jika terdapat syntax error atau status error wajib tidak terdokumentasi.

## Langkah 4 — Tes Dulu (TDD Red)
- **Target Commit:** `test(watering): tambah feature test acceptance criteria penyiraman (TDD red)`
- **Cakupan Perubahan:** `backend/tests/Feature/WateringLogApiTest.php`
- **Kriteria Selesai / Gagal Mandiri:** Selesai jika seluruh acceptance criteria (`AC-1` s.d. `AC-4`) tertulis sebagai feature test, ter-commit sebelum kode implementasi dibuat, dan eksekusi `composer test` menampilkan tes fitur penyiraman **MERAH (FAIL)** sementara test eksisting tetap lulus. Gagal jika test tidak menguji AC atau sudah hijau sebelum implementasi ada.

## Langkah 5 — Implementasi Backend hingga Tes Hijau (TDD Green)
- **Target Commit:** `feat(backend): implementasi endpoint riwayat dan pencatatan penyiraman tanaman`
- **Cakupan Perubahan:** `backend/app/Models/WateringLog.php`, `backend/app/Models/Plant.php`, `backend/app/Http/Controllers/Api/WateringLogController.php`, `backend/routes/api.php`
- **Kriteria Selesai / Gagal Mandiri:** Selesai jika model, relasi, controller, aturan bisnis anti-overwatering (`ceil(watering_interval_days / 2)`), dan route terimplementasi sehingga `composer test` **HIJAU (PASS semua)** tanpa mengubah satu baris pun di `WateringLogApiTest.php`. Gagal jika ada test yang masih merah atau file test diubah.

## Langkah 6 — Integrasi Frontend Vue & Verifikasi Docker Compose
- **Target Commit:** `feat(frontend): tambah panel riwayat dan form pencatatan penyiraman pada kartu tanaman`
- **Cakupan Perubahan:** `frontend/src/views/PlantsView.vue`
- **Kriteria Selesai / Gagal Mandiri:** Selesai jika kartu tanaman memiliki panel riwayat serta form pencatatan penyiraman yang menampilkan error `422` dari backend, `npm run build` sukses, dan fitur terbukti berjalan melalui `docker compose up -d --build` dari browser. Gagal jika build gagal atau UI tidak memanggil endpoint dengan benar.
