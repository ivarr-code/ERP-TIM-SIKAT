# ERP PT Megah Abadi — Integrasi Modul MM & SD

Aplikasi Enterprise Resource Planning (ERP) berbasis **Laravel 11** dengan antarmuka **SAP Fiori Dark-Shell & Gold Theme** untuk perusahaan manufaktur dan ritel perhiasan emas & perak **PT Megah Abadi**. Mengintegrasikan **Materials Management (MM)** dan **Sales & Distribution (SD)** pada satu database SQLite terpusat (kompatibel dengan MySQL/PostgreSQL).

> **Ruang Lingkup:** Strictly MM & SD (tanpa modul PP/BOM/MRP/Routing maupun FI/GL penuh), dilengkapi lightweight integration touchpoint berupa referensi **No. SPK** pada batch Finished Goods serta badge status posting **FI Inventory / AP / AR**.

---

## Fitur Utama

- **Materials Management (MM):** Shared Material Master (RM, SC, FG & Dual UOM batu `butir`/`karat`), Purchase Requisition & Approval Manager, Purchase Order & Overdue Alert, Stock Transport Order (STO antar lokasi), Goods Movement (GR PO auto-barcode Code 128 + QC Reject, GR STO scan, Transfer, Retur), Invoice Verification (3-Way Match PO–GR–Invoice), Stock Opname (scan barcode + alert varian > 1%), dan Realtime Stock Overview.
- **Sales & Distribution (SD):** Customer Master (Retail, VIP, Boutique, Corporate), Harga Emas & Perak Harian (Pricing Condition otomatis), Kasir / Sales Order POS 2-kolom dengan **Automatic Availability Check (ATP)** & Auto-PR saat stok kurang, Outbound Delivery (Picking barcode & Post Goods Issue), Billing Invoice & Piutang AR Realtime, serta Document Flow Tracker end-to-end.
- **Cetak PDF & Barcode 1D (`barryvdh/laravel-dompdf` + `picqer/php-barcode-generator`):** Label Stiker Barcode, Purchase Order, Surat Jalan (SO & STO), dan Billing Invoice dengan traceability serial & SPK.

---

## Instalasi Lokal

Prasyarat: **PHP 8.2+** (dengan ekstensi `pdo_sqlite`, `gd`, `mbstring`, `xml`) dan **Composer**.

```bash
git clone https://github.com/ivarr-code/ERP-TIM-SIKAT.git
cd ERP-TIM-SIKAT

composer install
cp .env.example .env
php artisan key:generate

# Buat file database SQLite (Linux/macOS: touch database/database.sqlite)
# Windows PowerShell: New-Item database/database.sqlite -ItemType File -Force
php artisan migrate --seed
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser.

---

## Akun Demo & Quick Switch Role

Password default untuk seluruh akun demo: **`password`**

| Role | Nama | Email | Lokasi |
| --- | --- | --- | --- |
| **Admin / Head Office** | Hendra Wijaya | `admin@megahabadi.co.id` | `WH-PUSAT` |
| **Purchasing (MM)** | Siti Rahmawati | `purchasing@megahabadi.co.id` | `WH-PUSAT` |
| **Approver / Manager (MM)** | Budi Santoso | `manager@megahabadi.co.id` | `WH-PUSAT` |
| **Gudang Pusat (MM)** | Agus Pratama | `gudang@megahabadi.co.id` | `WH-PUSAT` |
| **Sales & Cabang (SD)** | Rina Permatasari | `sales.bdg@megahabadi.co.id` | `CBG-BDG` |

Gunakan dropdown **Role Switcher** di Top Bar (atau tombol **Demo Cepat** di halaman login) untuk berpindah role dan melihat penyaringan menu otomatis.

---

## Daftar SAP T-Code Utama (Command Palette `Ctrl + K`)

| T-Code | Modul | Transaksi |
| --- | --- | --- |
| `MM01` / `MM03` | MM | Material Master (RM, SC, FG & Dual UOM) |
| `ME51N` / `ME54N` | MM | Buat & Persetujuan Purchase Requisition (PR) |
| `ME21N` / `ME2N` | MM | Buat & Monitoring Purchase Order (PO & Overdue) |
| `ME27` / `STO` | MM–SD | Stock Transport Order (Transfer Pusat → Cabang) |
| `MIGO` | MM | Goods Movement (GR PO Auto-Barcode, GR STO, Transfer, Retur) |
| `MIRO` | MM | Verifikasi Tagihan Pemasok (3-Way Match) |
| `MI01` | MM | Stock Opname (Physical Inventory & Barcode Scan) |
| `MMBE` | MM | Cek Stok Realtime & Mutasi |
| `XD01` | SD | Master Pelanggan & Termin Pembayaran |
| `VK11` | SD | Master Harga Emas & Perak Harian |
| `VA01` / `VA03` | SD | Kasir / Sales Order POS + Availability Check (ATP) |
| `VL01N` | SD | Outbound Delivery, Picking Barcode & Post Goods Issue (PGI) |
| `VF01` | SD | Billing Invoice, Piutang AR & Pelunasan |
| `DOCFLOW` | MM–SD | Riwayat Dokumen End-to-End |
