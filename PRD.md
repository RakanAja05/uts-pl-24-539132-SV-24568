# PRD — Fitur Pencatatan & Riwayat Penyiraman Tanaman (*Plant Watering Log*)

## 1. Masalah
Aplikasi *Plant Collection* saat ini hanya menyimpan jadwal ideal (`watering_interval_days` pada tabel `plants`), tanpa mencatat kapan tanaman benar-benar disiram beserta volume airnya. Akibatnya pengguna tidak memiliki riwayat penyiraman aktual dan berisiko menyiram tanaman terlalu cepat (*overwatering* / busuk akar).

## 2. Penggunanya Siapa
Pemilik koleksi tanaman terdaftar yang sudah login ke aplikasi web *Plant Collection* menggunakan autentikasi Bearer Token Laravel Sanctum.

## 3. Out of Scope
- Pengingat atau notifikasi terjadwal otomatis (email, *push notification*, cron).
- Edit atau hapus log penyiraman yang sudah tercatat (*append-only history*).
- Pencatatan perawatan selain penyiraman air (pemupukan, pemangkasan, *repotting*).
- Integrasi perangkat sensor kelembapan tanah IoT.

## 4. Acceptance Criteria
- **AC-1 (Pencatatan & Riwayat Penyiraman Valid — `201 Created` & `200 OK`):**
  `POST /api/plants/{plant}/waterings` oleh pengguna terautentikasi dengan `watered_on` (`YYYY-MM-DD`, tidak melebihi hari ini), `amount_ml` (bilangan bulat `50`–`5000`), dan `notes` opsional (`<= 255` karakter) wajib menyimpan log penyiraman beserta `user_id` penyiram dan mengembalikan `201 Created` berisi data log serta `next_watering_date` (`watered_on + watering_interval_days` hari). `GET /api/plants/{plant}/waterings` wajib mengembalikan `200 OK` daftar riwayat terurut dari `watered_on` terbaru dan tampil pada kartu tanaman di frontend.
- **AC-2 (Aturan Bisnis Anti-Overwatering / Jeda Minimal 50% Interval — `422 Unprocessable Entity`):**
  Jika tanaman sudah memiliki riwayat penyiraman, tanggal penyiraman baru (`watered_on`) **wajib berjarak minimal separuh dari interval siram tanaman (`ceil(watering_interval_days / 2)` hari)** setelah tanggal penyiraman terakhir (`MAX(watered_on)`). Jika `watered_on < last_watered_on + ceil(watering_interval_days / 2)` hari (contoh: tanaman dengan interval `7` hari terakhir disiram `2026-11-20`, lalu dicoba disiram lagi `2026-11-22` sebelum `2026-11-24`), sistem **wajib menolak permintaan dengan `422 Unprocessable Entity`** pada field `errors.watered_on` tanpa menyimpan data.
- **AC-3 (Larangan Tanggal Masa Depan & Batas Takaran Air — `422 Unprocessable Entity`):**
  Permintaan `POST /api/plants/{plant}/waterings` dengan `watered_on` di masa depan (`> today`), format tanggal tidak valid, atau `amount_ml` di luar bilangan bulat `50`–`5000` ml **wajib ditolak dengan `422 Unprocessable Entity`** beserta detail field error.
- **AC-4 (Proteksi Autentikasi & Tanaman Tidak Ditemukan — `401` & `404`):**
  Permintaan `GET` atau `POST /api/plants/{plant}/waterings` tanpa Bearer Token valid **ditolak `401 Unauthorized`**, dan permintaan untuk `{plant}` yang tidak ada di database **ditolak `404 Not Found`**.
