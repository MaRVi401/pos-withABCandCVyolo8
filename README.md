# Integrated POS System with ABC Analysis & YOLOv8 Computer Vision

Sistem Point of Sale (POS) modern berbasis **Laravel 13** yang diintegrasikan dengan modul **Analisis Inventaris ABC** serta layanan **Computer Vision (YOLOv8)** berbasis Python untuk pemantauan pengunjung toko secara otomatis.

---

## 🚀 Fitur Utama

- **Point of Sale (POS)**: Antarmuka kasir interaktif untuk pemrosesan transaksi penjualan cepat.
- **Computer Vision Service (YOLOv8)**: Layanan terpisah berbasis Python (`yolo-service`) untuk deteksi dan perhitungan pengunjung yang datang ke toko secara *real-time*.
- **Analisis Inventaris ABC (ABC Analysis)**: Pengelompokan produk otomatis ke dalam kategori **A** (Nilai tinggi), **B** (Nilai sedang), dan **C** (Nilai rendah) guna mendukung pengambilan keputusan manajemen stok.
- **Manajemen Stok & Penyesuaian**: Pelacakan stok masuk/keluar serta fitur *Stock Adjustment*.
- **Pelaporan & Ekspor**: Generasi laporan transaksi dan stok dengan *template* cetak PDF & Excel.
- **RESTful API V1**: API yang diamankan menggunakan **Laravel Sanctum** untuk integrasi aplikasi *cross-platform* (Flutter Android & Windows).
- **Role-Based Access Control (RBAC)**: Pembatasan hak akses pengguna (Admin, Kasir, dll).

---

## 🛠️ Arsitektur & Teknologi

- **Backend / Web App**: Laravel 13 (PHP 8.3+)
- **Database**: MySQL
- **Authentication**: Laravel Sanctum
- **Computer Vision**: Python 3.x, Ultralytics YOLOv8, OpenCV, Flask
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
│   └── views/
│       ├── admin/                # Antarmuka Admin & Kasir (POS, ABC, Reports)
│       └── reports/              # Template PDF Laporan
├── routes/
│   ├── api.php                   # Endpoints API V1
│   └── web.php                   # Rute Antarmuka Web
├── yolo-service/                 # Microservice Computer Vision (YOLOv8 Python)
│   └── app.py                    # Server Flask untuk deteksi YOLOv8 & MJPEG stream
└── vite.config.js                # Build tool frontend

```

---

## ⚙️ Panduan Instalasi & Konfigurasi

### 1. Prasyarat Sistem

* PHP >= 8.2
* Composer
* Node.js & NPM
* Python 3.9+ (Untuk `yolo-service`)
* Database Server (MySQL / Laragon)

---

### 2. Instalasi & Menjalankan Aplikasi Utama (Laravel POS)

1. **Clone Repositori**:
```bash
git clone [https://github.com/username/pos-withABCandCVyolo8.git](https://github.com/username/pos-withABCandCVyolo8.git)
cd pos-withABCandCVyolo8

```


2. **Instal Dependensi PHP & Node.js**:
```bash
composer install
npm install

```


3. **Konfigurasi Environment**:
Salin berkas `.env.example` menjadi `.env` dan sesuaikan konfigurasi database MySQL Anda:
```bash
cp .env.example .env
php artisan key:generate

```


4. **Migrasi, Seeding Database & Link Storage**:
```bash
php artisan migrate --seed
php artisan storage:link

```


5. **Build Asset Frontend**:
```bash
npm run build
# Atau gunakan `npm run dev` untuk lingkungan pengembangan

```


6. **Jalankan Server Laravel (Akses Lokal & Jaringan/Mobile)**:
Pastikan service **MySQL** sudah aktif, lalu jalankan server dengan *binding* `0.0.0.0` agar dapat diakses oleh emulator maupun perangkat HP fisik dalam satu jaringan:
```bash
php artisan serve --host=0.0.0.0 --port=8000

```


* Akses lokal (laptop/desktop): `http://localhost:8000`
* Akses Android Emulator: `http://10.0.2.2:8000`
* Akses perangkat HP fisik (Wi-Fi/Hotspot): `http://<IP_LOKAL_LAPTOP>:8000`



---

### 3. Setup & Menjalankan Layanan Computer Vision (`yolo-service`)

1. **Masuk ke direktori YOLO Service**:
```bash
cd yolo-service

```


2. **Buat & Aktifkan Virtual Environment Python**:
```bash
python -m venv venv
# Linux/macOS
source venv/bin/activate
# Windows
venv\Scripts\activate

```


3. **Instal Dependensi Python**:
```bash
pip install ultralytics opencv-python flask requests

```


4. **Jalankan Server Flask CCTV**:
Jalankan Flask pada `0.0.0.0` port `5000` agar *streaming* MJPEG (`/video_feed`) dan statistik (`/api/stats`) dapat diakses oleh aplikasi mobile maupun web:
```bash
py -m flask --app app run --host=0.0.0.0 --port=5000

```


* Endpoint CCTV lokal: `http://localhost:5000`
* Endpoint CCTV jaringan lokal: `http://<IP_LOKAL_LAPTOP>:5000`



---

### 4. Koneksi ke Aplikasi Client (Flutter) & Akses Publik (Opsional)

* **Jaringan Lokal (Wi-Fi / Hotspot HP)**:
Cek alamat IPv4 laptop (`ipconfig` di Windows atau `ifconfig` di Linux/macOS), lalu masukkan IP tersebut pada menu **Konfigurasi Server** di aplikasi Flutter. Pastikan Windows Firewall mengizinkan akses pada port `8000` dan `5000`.
* **Akses Publik / Lintas Jaringan (Cloudflare Quick Tunnel)**:
Jika ingin mengakses server dari luar jaringan lokal menggunakan protokol HTTPS tanpa domain khusus, buka dua terminal tambahan dan jalankan:
```bash
# Tunnel untuk API Laravel
cloudflared tunnel --url http://localhost:8000

# Tunnel untuk Flask CCTV
cloudflared tunnel --url http://localhost:5000

```


Tempel masing-masing URL `https://*.trycloudflare.com` yang dihasilkan ke pengaturan server pada aplikasi client.

---

## 📡 Integrasi API V1

Sistem menyediakan antarmuka REST API V1 yang terproteksi token Sanctum pada endpoint `/api/v1/`:

| Method | Endpoint | Deskripsi |
| --- | --- | --- |
| `POST` | `/api/v1/auth/login` | Autentikasi & Pengambilan Token |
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