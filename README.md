# ETutor Laravel

ETutor sudah ditambahkan Laravel dan memakai nama folder/database `etutor_laravel`.
Halaman awal `/` langsung membuka landing ETutor seperti biasa.

## Cara menjalankan di XAMPP

1. Salin folder ini ke:

```text
C:\xampp\htdocs\etutor_laravel
```

2. Jalankan Apache dan MySQL dari XAMPP.

3. Buat database MySQL:

```text
etutor_laravel
```

4. Import file SQL:

```text
C:\xampp\htdocs\etutor_laravel\public\etutor.sql
```

5. Buka:

```text
http://localhost/etutor_laravel
```

## URL penting

```text
http://localhost/etutor_laravel
http://localhost/etutor_laravel/public/login.php
http://localhost/etutor_laravel/public/register.php
```

## Akun testing

- Admin: `admin` / `1234567`
- Tutor: `tutor1` / `1234567`
- Siswa: `wahyu` / `1234567`

## Catatan Laravel

Kalau menjalankan dari terminal:

```bash
cd C:\xampp\htdocs\etutor_laravel
php artisan serve
```

Buka:

```text
http://127.0.0.1:8000
```
