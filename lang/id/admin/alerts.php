<?php

return [

    'label' => 'Peringatan',
    'plural_label' => 'Peringatan',

    'sections' => [
        'content' => 'Isi',
        'content_description' => 'Isi dan tampilan peringatan tersebut.',
        'buttons' => 'Ajakan Bertindak',
        'buttons_description' => 'Tambahkan hingga tiga tombol yang mengarahkan pengunjung ke suatu tempat.',
        'display' => 'Tampilan',
        'display_description' => 'Di mana peringatan tersebut muncul dan apakah pengguna dapat menutupnya.',
        'schedule' => 'Jadwal',
        'schedule_description' => 'Biarkan keduanya kosong agar peringatan tetap ditampilkan sampai dinonaktifkan.',
        'audience' => 'Penonton',
        'audience_description' => 'Setiap aturan yang Anda tetapkan harus sesuai agar seseorang dapat melihat peringatan tersebut. Tidak ada pengguna yang masuk di halaman masuk, sehingga peringatan dengan aturan apa pun yang ditetapkan di sini atau di bawah bagian "Server" tidak akan pernah ditampilkan di sana.',
        'servers' => 'Server',
        'servers_description' => 'Sasaran pengguna berdasarkan server yang dapat mereka akses. Di halaman server, aturan-aturan tersebut diperiksa berdasarkan server yang sedang dilihat.',
    ],

    'fields' => [
        'name' => 'Nama',
        'type' => 'Jenis',
        'title' => 'Judul',
        'message' => 'Pesan',
        'color' => 'Warna Aksen',
        'buttons' => 'Tombol',
        'button_label' => 'Label',
        'button_url' => 'Tautan',
        'button_style' => 'Gaya',
        'button_new_tab' => 'Buka di tab baru',
        'dismiss_on_action' => 'Menyembunyikan setelah tombol diklik',
        'enabled' => 'Diaktifkan',
        'placements' => 'Tayangkan',
        'priority' => 'Prioritas',
        'dismissible' => 'Dapat dibatalkan',
        'redisplay_after_days' => 'Tampilkan Lagi Setelah',
        'starts_at' => 'Mulai dari',
        'ends_at' => 'Berakhir Pada',
        'audience' => 'Siapa yang Bisa Melihatnya',
        'users' => 'Pengguna Tertentu',
        'languages' => 'Bahasa',
        'two_factor' => 'Otentikasi Dua Faktor',
        'account_age_min' => 'Usia Minimum Rekening',
        'account_age_max' => 'Usia Akun Maksimum',
        'servers' => 'Akses Server',
        'nodes' => 'Simbol',
        'locations' => 'Lokasi',
        'nests' => 'Sarang',
        'eggs' => 'Telur',
    ],

    'helpers' => [
        'name' => 'Hanya ditampilkan di area admin untuk membedakan peringatan.',
        'title' => 'Judul tebal opsional yang ditampilkan sebelum pesan.',
        'message' => 'Mendukung teks **tebal** dan [tautan](https://example.com).',
        'color' => 'Mengganti warna bawaan dari jenis huruf tersebut.',
        'button_url' => 'URL lengkap, atau jalur pada panel ini seperti /account.',
        'dismiss_on_action' => 'Peringatan tersebut akan hilang bagi seseorang begitu ia mengklik salah satu tombol yang ada.',
        'enabled' => 'Peringatan yang dinonaktifkan tetap disimpan tetapi tidak pernah ditampilkan.',
        'placements' => 'Bagian-bagian panel tempat peringatan ini ditampilkan.',
        'priority' => 'Pemberitahuan dengan prioritas lebih tinggi ditampilkan terlebih dahulu.',
        'dismissible' => 'Memungkinkan pengguna menutup pemberitahuan tersebut. Pemberitahuan tersebut akan tetap tertutup di setiap perangkat yang mereka gunakan. Menonaktifkan fitur ini akan menampilkan kembali pemberitahuan tersebut bagi semua orang yang telah menutupnya.',
        'redisplay_after_days' => 'Tampilkan kembali peringatan ini setelah sekian hari sejak ditutup. Biarkan kosong untuk tetap menutupnya.',
        'starts_at' => 'Waktu yang ditampilkan menggunakan zona waktu panel (:timezone).',
        'ends_at' => 'Peringatan tersebut tidak lagi ditampilkan saat ini.',
        'users' => 'Biarkan kosong agar peringatan tidak dibatasi hanya untuk orang-orang tertentu.',
        'languages' => 'Hanya orang yang menggunakan salah satu bahasa ini yang akan melihat peringatan tersebut.',
        'account_age' => 'Sejak akun tersebut dibuat.',
        'server_filters' => 'Biarkan kosong untuk mencocokkan apa saja. Memilih opsi di sini memerlukan server yang sesuai.',
    ],

    'types' => [
        'info' => 'Info',
        'announcement' => 'Pengumuman',
        'success' => 'Keberhasilan',
        'warning' => 'Peringatan',
        'danger' => 'Bahaya',
    ],

    'placements' => [
        'dashboard' => 'Dasbor',
        'server' => 'Halaman server',
        'account' => 'Halaman akun',
        'auth' => 'Halaman masuk',
    ],

    'audiences' => [
        'everyone' => 'Semua orang',
        'admins' => 'Hanya untuk administrator',
        'users' => 'Hanya untuk pengguna tetap',
    ],

    'two_factor' => [
        'any' => 'Apa pun',
        'enabled' => 'Diaktifkan',
        'disabled' => 'Belum diaktifkan',
    ],

    'servers' => [
        'any' => 'Apa pun',
        'has' => 'Memiliki akses ke server',
        'owner' => 'Memiliki sebuah server',
        'subuser' => 'Merupakan pengguna bawahan dari sebuah server',
        'none' => 'Tidak memiliki server',
    ],

    'button_styles' => [
        'primary' => 'Sekolah Dasar',
        'secondary' => 'Sekunder',
    ],

    'statuses' => [
        'active' => 'Aktif',
        'scheduled' => 'Telah dijadwalkan',
        'expired' => 'Sudah kadaluwarsa',
        'disabled' => 'Cacat',
    ],

    'columns' => [
        'name' => 'Nama',
        'type' => 'Jenis',
        'status' => 'Status',
        'audience' => 'Penonton',
        'placements' => 'Ditayangkan di',
        'enabled' => 'Diaktifkan',
        'dismissals' => 'Dipecat',
        'clicks' => 'Klik',
        'priority' => 'Prioritas',
        'ends_at' => 'Akhir',
    ],

    'suffixes' => [
        'days' => 'hari',
    ],

    'actions' => [
        'add_button' => 'Tombol Tambahkan',
        'duplicate' => 'Duplikat',
        'reset_dismissals' => 'Atur Ulang Pemecatan',
        'reset_dismissals_description' => 'Setiap orang yang telah menutup peringatan ini, atau menyembunyikannya dengan mengklik tombol, akan melihatnya kembali.',
    ],

    'notices' => [
        'dismissals_reset' => 'Peringatan tersebut kini kembali terlihat oleh semua orang.',
        'duplicated' => 'Peringatan tersebut terduplikasi dan tetap dinonaktifkan.',
    ],

    'validation' => [
        'ends_after_start' => 'Waktu akhir harus setelah waktu awal.',
        'age_range' => 'Usia akun maksimum tidak boleh lebih rendah dari usia minimum.',
        'button_url' => 'Gunakan URL lengkap yang diawali dengan http:// atau https://, tautan mailto:, atau jalur yang diawali dengan /.',
    ],

    'copy_suffix' => ':nama (salin)',

];
