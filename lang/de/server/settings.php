<?php

return [
    'title' => 'Einstellungen',
    'sftp' => [
        'title' => 'SFTP-Details',
        'address' => 'Serveradresse',
        'username' => 'Benutzername',
        'password' => 'Ihr SFTP-Passwort ist dasselbe wie das Passwort, das Sie für den Zugriff auf dieses Panel verwenden.',
        'button' => 'SFTP starten',
    ],
    'info' => [
        'title' => 'Debug-Informationen',
        'node' => 'Knoten',
        'server' => 'Server-ID',
        'public-status-page' => 'Öffentliche Statusseite',
    ],
    'rename' => [
        'title' => 'Serverdetails ändern',
        'name' => 'Servername',
        'description' => 'Serverbeschreibung',
        'button' => 'Speichern',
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
        'title' => 'Server neu installieren',
        'confirm-title' => 'Server-Neuinstallation bestätigen',
        'confirm' => 'Ja, Server neu installieren',
        'info' => 'Ihr Server wird gestoppt und einige Dateien können während dieses Vorgangs gelöscht oder geändert werden. Sind Sie sicher, dass Sie fortfahren möchten?',
        'info-1' => 'Die Neuinstallation Ihres Servers stoppt ihn und führt dann das Installationsskript erneut aus, das ihn ursprünglich eingerichtet hat.',
        'info-2' => 'Einige Dateien können während dieses Vorgangs gelöscht oder geändert werden. Bitte sichern Sie Ihre Daten, bevor Sie fortfahren.',
        'button' => 'Server neu installieren',
        'disabled' => 'Eine Neuinstallation ist nicht möglich, da dieser Server so konfiguriert ist, dass das Installationsskript seines „Eggs“ übersprungen wird.',
    ],
];
