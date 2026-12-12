<?php

return [

    'label' => 'Warnung',
    'plural_label' => 'Benachrichtigungen',

    'sections' => [
        'content' => 'Inhalt',
        'content_description' => 'Was in der Warnmeldung steht und wie sie aussieht.',
        'buttons' => 'Aufruf zum Handeln',
        'buttons_description' => 'Füge bis zu drei Schaltflächen hinzu, über die Nutzer zu einer bestimmten Seite weitergeleitet werden.',
        'display' => 'Anzeige',
        'display_description' => 'Wo die Meldung angezeigt wird und ob man sie schließen kann.',
        'schedule' => 'Zeitplan',
        'schedule_description' => 'Lassen Sie beide Felder leer, damit die Warnmeldung so lange angezeigt wird, bis sie deaktiviert wird.',
        'audience' => 'Zielgruppe',
        'audience_description' => 'Jede von Ihnen festgelegte Regel muss erfüllt sein, damit jemand die Benachrichtigung sieht. Auf den Anmeldeseiten ist niemand angemeldet, daher wird eine Benachrichtigung, für die hier oder unter „Server“ eine Regel festgelegt wurde, dort niemals angezeigt.',
        'servers' => 'Server',
        'servers_description' => 'Richten Sie sich nach den Servern, auf die die Nutzer zugreifen können. Auf einer Serverseite werden die Regeln anhand des gerade aufgerufenen Servers überprüft.',
    ],

    'fields' => [
        'name' => 'Name',
        'type' => 'Typ',
        'title' => 'Titel',
        'message' => 'Nachricht',
        'color' => 'Akzentfarbe',
        'buttons' => 'Schaltflächen',
        'button_label' => 'Etikett',
        'button_url' => 'Link',
        'button_style' => 'Stil',
        'button_new_tab' => 'In einem neuen Tab öffnen',
        'dismiss_on_action' => 'Nach dem Klicken auf eine Schaltfläche ausblenden',
        'enabled' => 'Aktiviert',
        'placements' => 'Sendung anzeigen',
        'priority' => 'Priorität',
        'dismissible' => 'Abweisbar',
        'redisplay_after_days' => 'Erneut anzeigen nach',
        'starts_at' => 'Ab',
        'ends_at' => 'Endet um',
        'audience' => 'Wer kann es sehen?',
        'users' => 'Bestimmte Benutzer',
        'languages' => 'Sprachen',
        'two_factor' => 'Zwei-Faktor-Authentifizierung',
        'account_age_min' => 'Mindestalter des Kontos',
        'account_age_max' => 'Maximales Kontoalter',
        'servers' => 'Serverzugriff',
        'nodes' => 'Knoten',
        'locations' => 'Standorte',
        'nests' => 'Nester',
        'eggs' => 'Eier',
    ],

    'helpers' => [
        'name' => 'Wird nur im Admin-Bereich angezeigt, um Warnmeldungen voneinander zu unterscheiden.',
        'title' => 'Eine optionale, fettgedruckte Überschrift, die vor der Nachricht angezeigt wird.',
        'message' => 'Unterstützt **fettgedruckten** Text und [Links](https://example.com).',
        'color' => 'Überschreibt die Farbe, die standardmäßig mit der Schriftart geliefert wird.',
        'button_url' => 'Eine vollständige URL oder ein Pfad in diesem Fenster, z. B. /account.',
        'dismiss_on_action' => 'Die Benachrichtigung verschwindet für den Nutzer, sobald er auf eine der Schaltflächen klickt.',
        'enabled' => 'Deaktivierte Benachrichtigungen werden gespeichert, aber nie angezeigt.',
        'placements' => 'Die Bereiche des Panels, in denen diese Warnmeldung angezeigt wird.',
        'priority' => 'Meldungen mit höherer Priorität werden zuerst angezeigt.',
        'dismissible' => 'Ermöglicht es den Nutzern, die Benachrichtigung zu schließen. Sie bleibt auf allen von ihnen genutzten Geräten geschlossen. Wenn diese Funktion deaktiviert wird, wird die Benachrichtigung für alle, die sie geschlossen haben, wieder angezeigt.',
        'redisplay_after_days' => 'Die Benachrichtigung soll nach so vielen Tagen nach ihrem Schließen erneut angezeigt werden. Lassen Sie das Feld leer, wenn die Benachrichtigung geschlossen bleiben soll.',
        'starts_at' => 'Die Zeitangaben basieren auf der Zeitzone des Panels (:timezone).',
        'ends_at' => 'Die Warnmeldung wird ab diesem Zeitpunkt nicht mehr angezeigt.',
        'users' => 'Lassen Sie das Feld leer, um die Benachrichtigung nicht auf bestimmte Personen zu beschränken.',
        'languages' => 'Nur Personen, die eine dieser Sprachen verwenden, sehen die Meldung.',
        'account_age' => 'In Tagen seit der Erstellung des Kontos.',
        'server_filters' => 'Lassen Sie das Feld leer, um alle Optionen zu berücksichtigen. Wenn Sie hier eine Auswahl treffen, ist ein passender Server erforderlich.',
    ],

    'types' => [
        'info' => 'Info',
        'announcement' => 'Bekanntmachung',
        'success' => 'Erfolg',
        'warning' => 'Warnung',
        'danger' => 'Gefahr',
    ],

    'placements' => [
        'dashboard' => 'Dashboard',
        'server' => 'Serverseiten',
        'account' => 'Kontoseiten',
        'auth' => 'Anmeldeseiten',
    ],

    'audiences' => [
        'everyone' => 'Alle',
        'admins' => 'Nur für Administratoren',
        'users' => 'Nur für regelmäßige Nutzer',
    ],

    'two_factor' => [
        'any' => 'Beliebige',
        'enabled' => 'Aktiviert',
        'disabled' => 'Nicht aktiviert',
    ],

    'servers' => [
        'any' => 'Beliebige',
        'has' => 'Hat Zugriff auf einen Server',
        'owner' => 'Besitzt einen Server',
        'subuser' => 'Ist ein Unterbenutzer eines Servers',
        'none' => 'Verfügt über keine Server',
    ],

    'button_styles' => [
        'primary' => 'Grundschule',
        'secondary' => 'Sekundär',
    ],

    'statuses' => [
        'active' => 'Aktiv',
        'scheduled' => 'Geplant',
        'expired' => 'Abgelaufen',
        'disabled' => 'Deaktiviert',
    ],

    'columns' => [
        'name' => 'Name',
        'type' => 'Typ',
        'status' => 'Status',
        'audience' => 'Zielgruppe',
        'placements' => 'Zu sehen in',
        'enabled' => 'Aktiviert',
        'dismissals' => 'Abgelehnt',
        'clicks' => 'Klicks',
        'priority' => 'Priorität',
        'ends_at' => 'Ende',
    ],

    'suffixes' => [
        'days' => 'Tage',
    ],

    'actions' => [
        'add_button' => 'Schaltfläche „Hinzufügen“',
        'duplicate' => 'Duplikat',
        'reset_dismissals' => 'Entlassungen zurücksetzen',
        'reset_dismissals_description' => 'Jeder, der diese Benachrichtigung geschlossen oder über eine Schaltfläche ausgeblendet hat, wird sie wieder sehen.',
    ],

    'notices' => [
        'dismissals_reset' => 'Die Meldung ist nun wieder für alle sichtbar.',
        'duplicated' => 'Die Warnmeldung wurde dupliziert und bleibt deaktiviert.',
    ],

    'validation' => [
        'ends_after_start' => 'Die Endzeit muss nach der Startzeit liegen.',
        'age_range' => 'Das maximale Kontoalter darf nicht unter dem Mindestalter liegen.',
        'button_url' => 'Verwenden Sie eine vollständige URL, die mit http:// oder https:// beginnt, einen „mailto:“-Link oder einen Pfad, der mit / beginnt.',
    ],

    'copy_suffix' => ':name (Kopie)',

];
