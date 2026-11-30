PATCH PEMBARUAN FITUR PRESENSI SIAKAD

Paket ini merupakan pembaruan dari paket presensi sebelumnya. Ekstrak ke root project Laravel (folder yang berisi artisan), lalu pilih Replace untuk file yang sama.

Perubahan:
1. Mahasiswa: dropdown filter mata kuliah. Rekap jumlah Hadir, Sakit, Izin, Alfa, total presensi, dan persentase hanya untuk mata kuliah terpilih. Jika belum memilih, otomatis memilih mata kuliah pertama. Mahasiswa tidak diberi route untuk mengubah presensi.
2. Dosen: status kehadiran berupa empat pilihan radio berbentuk tombol sejajar (Hadir, Sakit, Izin, Alfa), bukan dropdown. Status terpilih langsung terlihat. Ditambahkan tombol “Tandai semua Hadir” untuk pengisian cepat.

File dalam paket:
- FILE BARU: app/Http/Controllers/Dosen/AttendanceController.php; migration attendances; views dosen/attendance/index.blade.php dan show.blade.php.
- FILE PENGGANTI: routes/web.php; resources/views/layouts/app.blade.php; app/Http/Controllers/Mahasiswa/MahasiswaController.php; resources/views/mahasiswa/presensi.blade.php.

PENTING: backup project sebelum replace. Jangan menjalankan migrate:fresh.

Setelah menyalin file:
php artisan migrate
php artisan optimize:clear
php artisan route:list --name=attendance

Jika server belum berjalan:
php artisan serve

Catatan: data presensi disimpan per enrollment dan nomor pertemuan. Dosen hanya dapat mengelola kelas yang lecturer_id-nya terhubung dengan profil dosen login. Mahasiswa hanya melihat presensi milik enrollment sendiri.
