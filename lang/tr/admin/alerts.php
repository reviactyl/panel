<?php

return [

    'label' => 'Uyarı',
    'plural_label' => 'Uyarılar',

    'sections' => [
        'content' => 'İçerik',
        'content_description' => 'Uyarıda ne yazdığı ve nasıl göründüğü.',
        'buttons' => 'Eylem Çağrısı',
        'buttons_description' => 'Kullanıcıları bir yere yönlendiren en fazla üç düğme ekleyin.',
        'display' => 'Ekran',
        'display_description' => 'Uyarının nerede göründüğü ve kullanıcıların bunu kapatıp kapatamayacağı.',
        'schedule' => 'Program',
        'schedule_description' => 'Uyarı devre dışı bırakılana kadar görüntülenmeye devam etsin diye her ikisini de boş bırakın.',
        'audience' => 'Hedef kitle',
        'audience_description' => 'Bir kişinin uyarıyı görebilmesi için belirlediğiniz her kuralın karşılanması gerekir. Oturum açma sayfalarında kimse oturum açmış durumda değildir; bu nedenle, burada veya “Sunucular” altında belirlenen herhangi bir kurala sahip bir uyarı, bu sayfalarda asla gösterilmez.',
        'servers' => 'Sunucular',
        'servers_description' => 'Kullanıcıları, erişebildikleri sunuculara göre hedefleyin. Bir sunucu sayfasında, kurallar görüntülenen sunucuya göre kontrol edilir.',
    ],

    'fields' => [
        'name' => 'Ad',
        'type' => 'Tür',
        'title' => 'Başlık',
        'message' => 'Mesaj',
        'color' => 'Vurgu Rengi',
        'buttons' => 'Düğmeler',
        'button_label' => 'Etiket',
        'button_url' => 'Bağlantı',
        'button_style' => 'Stil',
        'button_new_tab' => 'Yeni bir sekmede aç',
        'dismiss_on_action' => 'Bir düğmeye tıklandıktan sonra gizle',
        'enabled' => 'Etkinleştirildi',
        'placements' => 'Yayınla',
        'priority' => 'Öncelik',
        'dismissible' => 'Görevden alınabilir',
        'redisplay_after_days' => 'Şunlardan Sonra Tekrar Göster',
        'starts_at' => 'Başlangıç Fiyatı',
        'ends_at' => 'Bitiş Saati',
        'audience' => 'Kimler Görebilir?',
        'users' => 'Belirli Kullanıcılar',
        'languages' => 'Diller',
        'two_factor' => 'İki Aşamalı Kimlik Doğrulama',
        'account_age_min' => 'Hesabın Asgari Açılış Süresi',
        'account_age_max' => 'Maksimum Hesap Süresi',
        'servers' => 'Sunucuya Erişim',
        'nodes' => 'Düğümler',
        'locations' => 'Konumlar',
        'nests' => 'Yuvalar',
        'eggs' => 'Yumurtalar',
    ],

    'helpers' => [
        'name' => 'Yalnızca uyarıları birbirinden ayırt etmek amacıyla yönetici alanında gösterilir.',
        'title' => 'Mesajın önünde görüntülenen isteğe bağlı, kalın başlık.',
        'message' => '**Kalın** metinleri ve [bağlantıları](https://example.com ) destekler.',
        'color' => 'Yazı tipiyle birlikte gelen rengi geçersiz kılar.',
        'button_url' => 'Tam bir URL ya da bu paneldeki /account gibi bir yol.',
        'dismiss_on_action' => 'Kullanıcı, uyarıdaki düğmelerden birine tıkladığında uyarı kaybolur.',
        'enabled' => 'Devre dışı bırakılmış uyarılar saklanır, ancak hiçbir zaman gösterilmez.',
        'placements' => 'Bu uyarının görüntülendiği panel bölümleri.',
        'priority' => 'Öncelik derecesi daha yüksek olan uyarılar önce gösterilir.',
        'dismissible' => 'Kullanıcıların uyarıyı kapatmasına olanak tanır. Kullandıkları her cihazda uyarı kapalı kalır. Bu özelliği devre dışı bırakıldığında, uyarıyı kapatmış olan herkes için uyarı yeniden görüntülenir.',
        'redisplay_after_days' => 'Uyarıyı, kapatılmasından bu kadar gün sonra tekrar görüntüle. Kapalı kalmasını istiyorsan bu alanı boş bırak.',
        'starts_at' => 'Zaman değerleri panelin saat dilimini (:timezone) kullanır.',
        'ends_at' => 'Uyarı şu anda artık görüntülenmiyor.',
        'users' => 'Uyarıyı belirli kişilerle sınırlandırmamak için bu alanı boş bırakın.',
        'languages' => 'Yalnızca bu dillerden birini kullanan kişiler bu uyarıyı görecektir.',
        'account_age' => 'Hesabın açılmasından bu yana geçen gün sayısı.',
        'server_filters' => 'Herhangi biriyle eşleşmesi için boş bırakın. Buradan bir seçenek belirlemek için uygun bir sunucu gereklidir.',
    ],

    'types' => [
        'info' => 'Bilgi',
        'announcement' => 'Duyuru',
        'success' => 'Başarı',
        'warning' => 'Uyarı',
        'danger' => 'Tehlike',
    ],

    'placements' => [
        'dashboard' => 'Kontrol Paneli',
        'server' => 'Sunucu sayfaları',
        'account' => 'Hesap sayfaları',
        'auth' => 'Giriş sayfaları',
    ],

    'audiences' => [
        'everyone' => 'Herkes',
        'admins' => 'Yalnızca yöneticiler',
        'users' => 'Yalnızca düzenli kullanıcılar',
    ],

    'two_factor' => [
        'any' => 'Herhangi bir',
        'enabled' => 'Etkinleştirildi',
        'disabled' => 'Etkinleştirilmemiş',
    ],

    'servers' => [
        'any' => 'Herhangi bir',
        'has' => 'Bir sunucuya erişimi vardır',
        'owner' => 'Bir sunucusu var',
        'subuser' => 'Bir sunucunun alt kullanıcısıdır',
        'none' => 'Sunucusu yok',
    ],

    'button_styles' => [
        'primary' => 'İlkokul',
        'secondary' => 'Ortaöğretim',
    ],

    'statuses' => [
        'active' => 'Etkin',
        'scheduled' => 'Planlanmış',
        'expired' => 'Süresi dolmuş',
        'disabled' => 'Engelli',
    ],

    'columns' => [
        'name' => 'Ad',
        'type' => 'Tür',
        'status' => 'Durum',
        'audience' => 'Hedef kitle',
        'placements' => 'Yayınlandığı Yer',
        'enabled' => 'Etkinleştirildi',
        'dismissals' => 'Reddedildi',
        'clicks' => 'Tıklamalar',
        'priority' => 'Öncelik',
        'ends_at' => 'Son',
    ],

    'suffixes' => [
        'days' => 'gün',
    ],

    'actions' => [
        'add_button' => 'Ekle Düğmesi',
        'duplicate' => 'Yinelenen',
        'reset_dismissals' => 'İşten Çıkarmaları Sıfırla',
        'reset_dismissals_description' => 'Bu uyarıyı kapatan veya bir düğmeyi tıklayarak gizleyen herkes, uyarıyı tekrar görecektir.',
    ],

    'notices' => [
        'dismissals_reset' => 'Uyarı artık herkes tarafından görülebiliyor.',
        'duplicated' => 'Uyarı kopyalandı ve devre dışı bırakılmış olarak bırakıldı.',
    ],

    'validation' => [
        'ends_after_start' => 'Bitiş saati, başlangıç saatinden sonra olmalıdır.',
        'age_range' => 'Hesabın maksimum yaşı, minimum yaştan daha düşük olmamalıdır.',
        'button_url' => 'http:// veya https:// ile başlayan tam bir URL, bir mailto: bağlantısı ya da / ile başlayan bir yol kullanın.',
    ],

    'copy_suffix' => ':ad (kopya)',

];
