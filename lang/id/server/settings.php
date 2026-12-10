<?php

return [
    'title' => 'Pengaturan',
    'sftp' => [
        'title' => 'Detail SFTP',
        'address' => 'Alamat Server',
        'username' => 'Nama Pengguna',
        'password' => 'Kata sandi SFTP Anda sama dengan kata sandi yang Anda gunakan untuk mengakses panel ini.',
        'button' => 'Luncurkan SFTP',
    ],
    'info' => [
        'title' => 'Informasi Debug',
        'node' => 'simpul',
        'server' => 'ID Server',
        'public-status-page' => 'Halaman Status Publik',
    ],
    'rename' => [
        'title' => 'Ubah Detail Server',
        'name' => 'Nama Server',
        'description' => 'Deskripsi Server',
        'button' => 'Simpan',
    ],
    'timezone' => [
        'title' => 'Server Timezone',
        'label' => 'Timezone',
        'placeholder' => 'Search timezones',
        'default' => 'Panel default',
        'no-results' => 'No timezones match your search.',
        'current-time' => 'Current time',
        'use-browser' => 'Use my timezone (:timezone)',
        'button' => 'Save',
        'saved' => 'The server timezone has been updated. Restart the server for its own clock to follow it.',
    ],
    'reinstall' => [
        'title' => 'Instal Ulang Server',
        'confirm-title' => 'Konfirmasi instal ulang server',
        'confirm' => 'Ya, instal ulang server',
        'info' => 'Server Anda akan dihentikan dan beberapa file mungkin dihapus atau dimodifikasi selama proses ini, apakah Anda yakin ingin melanjutkan?',
        'info-1' => 'Menginstal ulang server Anda akan menghentikannya, lalu menjalankan kembali skrip instalasi yang awalnya mengaturnya.',
        'info-2' => 'Beberapa file mungkin dihapus atau dimodifikasi selama proses ini, harap backup data Anda sebelum melanjutkan.',
        'button' => 'Instal Ulang Server',
        'disabled' => 'Fitur pemasangan ulang tidak tersedia karena server ini dikonfigurasi untuk melewati skrip pemasangan egg-nya.',
    ],
];
