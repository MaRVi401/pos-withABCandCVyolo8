# Integrated POS System with ABC Analysis & YOLOv8 Computer Vision

Sistem Point of Sale (POS) modern berbasis **Laravel 13** yang diintegrasikan dengan modul **Analisis Inventaris ABC** serta layanan **Computer Vision (YOLOv8)** berbasis Python untuk pemantauan pengunjung toko secara otomatis, lengkap dengan dukungan *deployment* **Docker Compose** dan integrasi aplikasi *client* (Flutter).

---

## 🚀 Fitur Utama

- **Point of Sale (POS)**: Antarmuka kasir interaktif untuk pemrosesan transaksi penjualan cepat.
- **Computer Vision Service (YOLOv8)**: Layanan terpisah berbasis Python (`yolo-service`) untuk deteksi dan perhitungan pengunjung yang datang ke toko secara *real-time* melalui *endpoint* MJPEG (`/video_feed`) dan statistik (`/api/stats`), mendukung akselerasi GPU NVIDIA CUDA maupun mode CPU.
- **Analisis Inventaris ABC (ABC Analysis)**: Pengelompokan produk otomatis ke dalam kategori **A** (Nilai tinggi), **B** (Nilai sedang), dan **C** (Nilai rendah) guna mendukung pengambilan keputusan manajemen stok.
- **Manajemen Stok & Penyesuaian**: Pelacakan stok masuk/keluar serta fitur *Stock Adjustment*.
- **Pelaporan & Ekspor**: Generasi laporan transaksi dan stok dengan *template* cetak PDF & Excel.
- **RESTful API V1**: API yang diamankan menggunakan **Laravel Sanctum** untuk integrasi aplikasi *cross-platform* (Flutter Android & Windows).
- **Role-Based Access Control (RBAC)**: Pembatasan hak akses pengguna (Admin, Kasir, dll).

---

## 🛠️ Arsitektur & Teknologi

- **Backend / Web App**: Laravel 13, PHP 8.4 (`php:8.4-apache`)
- **Database**: MySQL 8.0 (`mysql:8.0`) dengan *healthcheck* & volume persisten
- **Authentication**: Laravel Sanctum
- **Computer Vision**: Python 3.11 (`python:3.11-slim`), Ultralytics YOLOv8, OpenCV (`opencv-python-headless`), Flask, `flask-cors`, `cap_from_youtube`
- **Containerization**: Docker & Docker Compose
- **Frontend Views**: Blade Templates, CSS/JS (Vite)

---

## 📁 Struktur Direktori

```text
.
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/V1/   # API V1 (Auth, Product, Transaction, ABC, dll)
│   │   └── Middleware/           # Middleware hak akses (CheckAdminRole)
│   ├── Models/                   # Model Eloquent (Product, Transaction, Category, dll)
│   └── Services/                 # Business Logic (ABCService)
├── config/                       # Konfigurasi aplikasi Laravel
├── database/
│   ├── migrations/               # Skema tabel POS & Token Akses
│   └── seeders/                  # Seeder data master, produk, dan pengguna
├── resources/
│   ├── views/
│   │   ├── admin/                # Antarmuka Admin & Kasir (POS, ABC, Reports)
│   │   └── reports/              # Template PDF Laporan
├── routes/
│   ├── api.php                   # Endpoints API V1
│   └── web.php                   # Rute Antarmuka Web
├── yolo-service/                 # Microservice Computer Vision (YOLOv8 Python)
│   └── app.py                    # Server Flask untuk deteksi YOLOv8 & MJPEG stream
├── docker-compose.yml            # Orkestrasi layanan DB, Laravel, dan YOLO Service
└── vite.config.js                # Build tool frontend

```

---

## ⚙️ Panduan Instalasi & Menjalankan Sistem

Terdapat dua jalur menjalankan aplikasi: **menggunakan Docker Compose (disarankan)** atau **instalasi manual langsung di host**.

---

### Jalur A: Menjalankan dengan Docker Compose (Disarankan)

Konfigurasi `docker-compose.yml` menjalankan tiga layanan utama:

* `db` (`pos_mysql`): MySQL 8.0 di port `3306` dengan volume `db_data`.
* `laravel` (`pos_laravel`): PHP 8.4 Apache di port `8000` (`8000:80`) dengan `mod_rewrite` aktif dan *document root* mengarah ke `/var/www/html/public`.
* `yolo-service` (`pos_yolo`): Python 3.11 Flask & YOLOv8 di port `5000` dengan dukungan toggle GPU (`USE_GPU`).

#### 1. Prasyarat Docker

* **Docker Desktop** (dengan WSL 2 di Windows) dalam keadaan menyala (*Engine running*).
* Jika ingin menggunakan akselerasi GPU NVIDIA (misalnya RTX 3050): driver GPU NVIDIA terbaru + dukungan container GPU di Docker/WSL 2.

#### 2. Menyalakan Stack Pertama Kali

Buka terminal di direktori proyek (`pos-apps`), pastikan IP lokal host sudah sesuai pada `APP_URL` (contoh `http://10.177.171.24:8000`), lalu jalankan:

```bash
docker compose up -d

```

Pantau log `yolo-service` hingga instalasi dependensi selesai, log status perangkat (`[YOLO-LOG] ...`) muncul, dan server Flask berjalan di `0.0.0.0:5000`:

```bash
docker compose logs -f yolo-service

```

*(Tekan `Ctrl + C` untuk keluar dari tampilan log tanpa mematikan container.)*

#### 3. Migrasi Database, Seeding & Storage Link (Laravel)

Setelah `pos_mysql` berstatus `healthy` dan `pos_laravel` berstatus `Up`, jalankan:

```bash
docker compose exec laravel php artisan migrate --seed
docker compose exec laravel php artisan storage:link

```

#### 4. Cek Status & Memantau Log Laravel + YOLO

* Cek status semua container:
```bash
docker compose ps

```


* Pantau log `laravel` dan `yolo-service` secara bersamaan (*real-time*):
```bash
docker compose logs -f laravel yolo-service

```


* Pantau log error internal aplikasi Laravel (`storage/logs/laravel.log` di PowerShell):
```powershell
Get-Content .\storage\logs\laravel.log -Wait -Tail 30

```



#### 5. Toggle Mode GPU / CPU pada `yolo-service`

Pada bagian `environment` layanan `yolo-service` di `docker-compose.yml`:

* Aktifkan GPU: `USE_GPU: "true"` (otomatis memakai CUDA/GPU bila tersedia, atau jatuh ke `CPU` bila tidak terdeteksi).
* Paksa mode CPU: `USE_GPU: "false"`.

Setelah mengubah nilai `USE_GPU` atau perintah di `docker-compose.yml`, terapkan dengan:

```bash
docker compose up -d

```

#### 6. Cara Mematikan & Menyalakan Kembali Tanpa Mengunduh Ulang Image / Data

Agar tidak membebani RAM saat tidak digunakan **tanpa menghapus image maupun data database (`db_data`)**:

1. **Hentikan container secara rapi:**
```bash
docker compose stop

```


2. **Tutup/Quit Docker Desktop** (dari *system tray* jika ingin membebaskan RAM WSL 2 & Docker Desktop sepenuhnya).
3. **Nyalakan kembali saat dibutuhkan:**
* Buka **Docker Desktop** dan tunggu hingga *Engine running*.
* Jalankan di folder proyek:
```bash
docker compose start
docker compose ps

```




*(Gunakan `docker compose up -d` hanya jika ada perubahan pada `docker-compose.yml`. Hindari `docker compose down -v` jika tidak ingin menghapus volume database `db_data`.)*

---

### Jalur B: Instalasi Manual Tanpa Docker

#### 1. Prasyarat Sistem

* PHP >= 8.2 (disarankan PHP 8.4) & Composer
* Node.js & NPM
* Python 3.9+ (disarankan Python 3.11 untuk `yolo-service`)
* Database Server (MySQL / Laragon)

#### 2. Menjalankan Aplikasi Utama (Laravel POS)

1. **Clone Repositori**:
```bash
git clone https://github.com/username/pos-withABCandCVyolo8.git
cd pos-withABCandCVyolo8

```


2. **Instal Dependensi PHP & Node.js**:
```bash
composer install
npm install

```


3. **Konfigurasi Environment**:
```bash
cp .env.example .env
php artisan key:generate

```


Sesuaikan kredensial database MySQL pada berkas `.env`.
4. **Migrasi, Seeding Database & Link Storage**:
```bash
php artisan migrate --seed
php artisan storage:link

```


5. **Build Asset Frontend**:
```bash
npm run build
# Atau gunakan `npm run dev` saat pengembangan

```


6. **Jalankan Server Laravel**:
```bash
php artisan serve --host=0.0.0.0 --port=8000

```



#### 3. Menjalankan Layanan Computer Vision (`yolo-service`)

1. Masuk ke direktori `yolo-service`:
```bash
cd yolo-service

```


2. Buat & aktifkan *virtual environment* Python:
```bash
python -m venv venv
# Linux/macOS
source venv/bin/activate
# Windows
venv\Scripts\activate

```


3. Instal dependensi Python:
```bash
pip install ultralytics opencv-python-headless flask flask-cors requests cap_from_youtube

```


4. Jalankan server Flask CCTV:
```bash
python -m flask --app app run --host=0.0.0.0 --port=5000

```



---

## 🌐 Akses Lokal, HP Fisik & Aplikasi Client (Flutter)

* **Akses Lokal Laptop/Desktop**:
* Web POS & API: `http://localhost:8000` (`http://localhost:8000/api/v1`)
* Layanan YOLO CCTV: `http://localhost:5000/video_feed` dan `http://localhost:5000/api/stats`


* **Akses Android Emulator**:
* Gunakan `http://10.0.2.2:8000` untuk API/Web dan `http://10.0.2.2:5000` untuk YOLO service.


* **Akses HP Fisik dalam Satu Jaringan (Wi-Fi / Hotspot)**:
1. Cek alamat IPv4 aktif laptop (`ipconfig` di Windows atau `ip a` / `ifconfig` di Linux/macOS), misalnya `10.177.171.24`.
2. Pastikan **Windows Defender Firewall** mengizinkan koneksi masuk ke port TCP `8000` dan `5000`.
3. Akses dari browser HP atau masukkan ke menu **Konfigurasi Server** di aplikasi Flutter:
* Web / API: `http://10.177.171.24:8000` dan `http://10.177.171.24:8000/api/v1`
* CCTV YOLO: `http://10.177.171.24:5000/video_feed` dan `http://10.177.171.24:5000/api/stats`




* **Akses Publik / Lintas Jaringan (Cloudflare Quick Tunnel — Opsional)**:
Jalankan di dua terminal terpisah bila membutuhkan akses HTTPS dari luar jaringan lokal:
```bash
# Tunnel untuk API Laravel
cloudflared tunnel --url http://localhost:8000

# Tunnel untuk Flask CCTV
cloudflared tunnel --url http://localhost:5000

```


Tempelkan masing-masing URL `https://*.trycloudflare.com` yang muncul ke pengaturan server aplikasi *client*.

---

## 📡 Integrasi API V1

Sistem menyediakan antarmuka REST API V1 yang terproteksi token Sanctum pada *endpoint* `/api/v1/`:

| Method | Endpoint | Deskripsi |
| --- | --- | --- |
| `POST` | `/api/v1/auth/login` | Autentikasi & pengambilan token akses Sanctum |
| `GET` | `/api/v1/products` | Mengambil daftar produk |
| `POST` | `/api/v1/transactions` | Membuat transaksi baru |
| `GET` | `/api/v1/abc-analysis` | Mengambil hasil kalkulasi Analisis ABC |
| `POST` | `/api/v1/stock-adjustments` | Melakukan penyesuaian stok |

---

## 📊 Analisis ABC (Activity-Based Classification)

Sistem secara otomatis menghitung efisiensi pengelolaan stok berdasarkan hukum Pareto (80/20):

* **Kategori A**: Produk kontributor penjualan tertinggi (~80% nilai penjualan, ~20% total item).
* **Kategori B**: Produk kontributor penjualan menengah (~15% nilai penjualan, ~30% total item).
* **Kategori C**: Produk kontributor penjualan rendah (~5% nilai penjualan, ~50% total item).

Laporan analisis dapat diakses pada panel Admin melalui menu **ABC Analysis**.

---

## 📄 Lisensi

Pake aja lah bebas coyyy :v
