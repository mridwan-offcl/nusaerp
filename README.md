# NusaERP — Aplikasi ERP (Laravel 13)

Keuangan & akuntansi, inventaris multi gudang, pengadaan (SCM), penjualan & CRM, SDM & payroll, dasbor analitik, REST API, dan keamanan berlapis.

## Instal cepat (Windows + XAMPP)
1. Ekstrak folder ke `C:\xampp\htdocs\erp-enterprise`, nyalakan **Apache** dan **MySQL** di XAMPP.
2. Klik dua kali `install.bat` (membuat database `erp_enterprise`, tabel, dan data contoh).
3. Buka `http://localhost/erp-enterprise`.

Persyaratan: PHP 8.5+, MySQL/MariaDB. Node.js/Composer **tidak** diperlukan (aset & vendor sudah disertakan).

## Akun demo (dibuat seeder)
| Role | Email | Password |
|---|---|---|
| Administrator | admin@nusaerp.id | admin123 |
| Manajer | manager@nusaerp.id | demo1234 |
| Keuangan | keuangan@nusaerp.id | demo1234 |
| Pengadaan | pengadaan@nusaerp.id | demo1234 |
| Gudang | gudang@nusaerp.id | demo1234 |
| Sales & CRM | sales@nusaerp.id | demo1234 |
| HRD | hr@nusaerp.id | demo1234 |
| Karyawan | karyawan@nusaerp.id | demo1234 |
| Auditor | auditor@nusaerp.id | demo1234 |

## Perintah berguna
- `php artisan app:install` — pasang ulang dengan data contoh; `--clean` untuk database bersih.
- `start.bat` — server bawaan di http://127.0.0.1:8000.
- Hak akses diatur di `config/permissions.php`.
