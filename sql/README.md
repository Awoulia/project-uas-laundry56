# Database Laundry 56 (Supabase / PostgreSQL)

Aplikasi ini sekarang memakai **Supabase PostgreSQL** melalui PDO. Tidak ada lagi
koneksi MySQL/mysqli saat runtime.

## Konfigurasi koneksi

`koneksi.php` membaca kredensial dari environment variable berikut:

| Variable | Keterangan |
| --- | --- |
| `SUPABASE_DB_HOST` | Host pooler Supabase |
| `SUPABASE_DB_PORT` | Port (default `5432`) |
| `SUPABASE_DB_NAME` | Nama database (default `postgres`) |
| `SUPABASE_DB_USER` | User database |
| `SUPABASE_DB_PASSWORD` | Password database |
| `SUPABASE_DB_SSLMODE` | Mode SSL (default `require`) |

Jika environment variable belum diisi, kredensial dibaca dari file di luar
document root:

```
C:\xampp\config\laundry56_db.php
```

File tersebut mengembalikan array dengan key `host`, `port`, `dbname`, `user`,
`password`, dan `sslmode`. Jangan menaruh kredensial di dalam folder
`htdocs` dan jangan membagikan file konfigurasi tersebut.

## Skema database

- `sql/supabase_schema.sql` — skema PostgreSQL untuk instalasi baru atau
  referensi struktur database. Berisi tabel, constraint, index, dan trigger
  `updated_at` untuk `tb_pesanan`.
- File SQL MySQL lama sudah dipindahkan ke
  `C:\xampp\backup\legacy_mysql_sql\` dan tidak dipakai lagi.
- Backup data Supabase sebelum finalisasi migrasi tersimpan di
  `C:\xampp\backup\laundry56_supabase_before_migration_*.sql`.

## Catatan perilaku

- `tb_user.email` memiliki unique index case-insensitive
  (`LOWER(email)`), sesuai pengecekan email di aplikasi.
- `tb_pesanan.updated_at` diisi otomatis oleh trigger saat baris di-update.
- Harga layanan mengikuti kota outlet yang dipilih. Pesanan lama tanpa outlet
  (`id_outlet = NULL`) tetap didukung.
- Tabel `admin` lama sudah dihapus karena tidak dipakai; data admin berada di
  `tb_user` dengan `role = 'admin'` dan `is_super_admin`.
