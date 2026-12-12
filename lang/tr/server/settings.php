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
        'title' => 'Sunucu Saat Dilimi',
        'label' => 'Saat dilimi',
        'placeholder' => 'Zaman dilimlerini ara',
        'default' => 'Panel varsayılan ayarı',
        'no-results' => 'Aramanızla eşleşen zaman dilimi bulunamadı.',
        'current-time' => 'Şu anki saat',
        'use-browser' => 'Zaman dilimimi kullan (:timezone)',
        'button' => 'Kaydet',
        'saved' => 'Sunucunun saat dilimi güncellendi. Sunucunun kendi saatinin bu ayara uyum sağlaması için sunucuyu yeniden başlatın.',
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
