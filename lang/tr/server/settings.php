<?php

return [
    'title' => 'Ayarlar',
    'sftp' => [
        'title' => 'SFTP Detayları',
        'address' => 'Sunucu Adresi',
        'username' => 'Kullanıcı Adı',
        'password' => 'SFTP parolanız, bu panele erişmek için kullandığınız parola ile aynıdır.',
        'button' => 'SFTP\'yi Başlat',
    ],
    'info' => [
        'title' => 'Hata Ayıklama Bilgisi',
        'node' => 'Düğüm',
        'server' => 'Sunucu Kimliği',
        'public-status-page' => 'Genel Durum Sayfası',
    ],
    'rename' => [
        'title' => 'Sunucu Detaylarını Değiştir',
        'name' => 'Sunucu Adı',
        'description' => 'Sunucu Açıklaması',
        'button' => 'Kaydet',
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
        'title' => 'Sunucuyu Yeniden Kur',
        'confirm-title' => 'Sunucu yeniden kurulumunu onayla',
        'confirm' => 'Evet, sunucuyu yeniden kur',
        'info' => 'Sunucunuz durdurulacak ve bu işlem sırasında bazı dosyalar silinebilir veya değiştirilebilir, devam etmek istediğinizden emin misiniz?',
        'info-1' => 'Sunucunuzu yeniden kurmak onu durduracak ve ardından kurulumu ilk yapan betiği yeniden çalıştıracaktır.',
        'info-2' => 'Bu işlem sırasında bazı dosyalar silinebilir veya değiştirilebilir, lütfen devam etmeden önce verilerinizi yedekleyin.',
        'button' => 'Sunucuyu Yeniden Kur',
        'disabled' => 'Bu sunucu, egg dosyasının kurulum betiğini atlayacak şekilde yapılandırıldığından yeniden yükleme işlemi yapılamaz.',
    ],
];
