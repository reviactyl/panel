<?php

return [

    'label' => 'Varning',
    'plural_label' => 'Varningar',

    'sections' => [
        'content' => 'Innehåll',
        'content_description' => 'Vad varningen säger och hur den ser ut.',
        'buttons' => 'Uppmaning till handling',
        'buttons_description' => 'Lägg till upp till tre knappar som leder besökarna vidare till olika sidor.',
        'display' => 'Visning',
        'display_description' => 'Var varningen visas och om användarna kan stänga den.',
        'schedule' => 'Schema',
        'schedule_description' => 'Lämna båda fälten tomma för att visa meddelandet tills det inaktiveras.',
        'audience' => 'Målgrupp',
        'audience_description' => 'Varje regel du anger måste uppfyllas för att någon ska kunna se varningen. Ingen är inloggad på inloggningssidorna, så en varning med någon regel som angetts här eller under ”Servrar” visas aldrig där.',
        'servers' => 'Servrar',
        'servers_description' => 'Rikta in dig på användare utifrån vilka servrar de har åtkomst till. På en serversida jämförs reglerna med den server som visas.',
    ],

    'fields' => [
        'name' => 'Namn',
        'type' => 'Typ',
        'title' => 'Titel',
        'message' => 'Meddelande',
        'color' => 'Accentfärg',
        'buttons' => 'Knappar',
        'button_label' => 'Etikett',
        'button_url' => 'Länk',
        'button_style' => 'Stil',
        'button_new_tab' => 'Öppna i en ny flik',
        'dismiss_on_action' => 'Dölj efter att en knapp har klickats på',
        'enabled' => 'Aktiverad',
        'placements' => 'Visa på',
        'priority' => 'Prioritet',
        'dismissible' => 'Kan avvisas',
        'redisplay_after_days' => 'Visa igen efter',
        'starts_at' => 'Från',
        'ends_at' => 'Slutar kl.',
        'audience' => 'Vem kan se det?',
        'users' => 'Vissa användare',
        'languages' => 'Språk',
        'two_factor' => 'Tvåfaktorsautentisering',
        'account_age_min' => 'Minsta ålder för kontot',
        'account_age_max' => 'Maximal kontots ålder',
        'servers' => 'Serveråtkomst',
        'nodes' => 'Noder',
        'locations' => 'Platser',
        'nests' => 'Boplatser',
        'eggs' => 'Ägg',
    ],

    'helpers' => [
        'name' => 'Visas endast i administratörsområdet för att kunna skilja mellan olika varningar.',
        'title' => 'En valfri rubrik i fetstil som visas före meddelandet.',
        'message' => 'Stöder **fet** text och [länkar](https://example.com).',
        'color' => 'Åsidosätter den färg som hör till teckensnittet.',
        'button_url' => 'En fullständig URL eller en sökväg på den här panelen, till exempel /account.',
        'dismiss_on_action' => 'Varningen försvinner för en användare så snart denne klickar på en av knapparna.',
        'enabled' => 'Inaktiverade varningar sparas men visas aldrig.',
        'placements' => 'De delar av panelen där detta meddelande visas.',
        'priority' => 'Varningar med högre prioritet visas först.',
        'dismissible' => 'Gör det möjligt för användarna att stänga varningen. Den förblir stängd på alla enheter de använder. Om man inaktiverar den här funktionen visas varningen igen för alla som har stängt den.',
        'redisplay_after_days' => 'Återuppta varningen så många dagar efter att den stängdes. Lämna fältet tomt för att behålla den stängd.',
        'starts_at' => 'Tiderna anges enligt panelens tidszon (:timezone).',
        'ends_at' => 'Varningen visas inte längre just nu.',
        'users' => 'Lämna fältet tomt om du inte vill begränsa varningen till vissa personer.',
        'languages' => 'Endast personer som använder något av dessa språk kommer att se meddelandet.',
        'account_age' => 'Antal dagar sedan kontot skapades.',
        'server_filters' => 'Lämna fältet tomt för att välja vilket som helst. Om du väljer något här krävs en server som stämmer överens.',
    ],

    'types' => [
        'info' => 'Info',
        'announcement' => 'Meddelande',
        'success' => 'Framgång',
        'warning' => 'Varning',
        'danger' => 'Fara',
    ],

    'placements' => [
        'dashboard' => 'Instrumentpanelen',
        'server' => 'Serversidor',
        'account' => 'Kontosidor',
        'auth' => 'Inloggningssidor',
    ],

    'audiences' => [
        'everyone' => 'Alla',
        'admins' => 'Endast administratörer',
        'users' => 'Endast för regelbundna användare',
    ],

    'two_factor' => [
        'any' => 'Någon',
        'enabled' => 'Aktiverad',
        'disabled' => 'Inte aktiverat',
    ],

    'servers' => [
        'any' => 'Någon',
        'has' => 'Har åtkomst till en server',
        'owner' => 'Äger en server',
        'subuser' => 'Är en underanvändare på en server',
        'none' => 'Har inga servrar',
    ],

    'button_styles' => [
        'primary' => 'Grundskola',
        'secondary' => 'Gymnasiet',
    ],

    'statuses' => [
        'active' => 'Aktiv',
        'scheduled' => 'Planerat',
        'expired' => 'Har gått ut',
        'disabled' => 'Funktionshindrade',
    ],

    'columns' => [
        'name' => 'Namn',
        'type' => 'Typ',
        'status' => 'Status',
        'audience' => 'Målgrupp',
        'placements' => 'Visas på',
        'enabled' => 'Aktiverad',
        'dismissals' => 'Avvisad',
        'clicks' => 'Klick',
        'priority' => 'Prioritet',
        'ends_at' => 'Slut',
    ],

    'suffixes' => [
        'days' => 'dagar',
    ],

    'actions' => [
        'add_button' => 'Knappen ”Lägg till”',
        'duplicate' => 'Dubblett',
        'reset_dismissals' => 'Återställ avvisningar',
        'reset_dismissals_description' => 'Alla som har stängt detta meddelande eller dolt det genom att klicka på en knapp kommer att se det igen.',
    ],

    'notices' => [
        'dismissals_reset' => 'Varningen syns återigen för alla.',
        'duplicated' => 'Varningen duplicerades och lämnades inaktiverad.',
    ],

    'validation' => [
        'ends_after_start' => 'Sluttiden måste vara senare än starttiden.',
        'age_range' => 'Kontoålderns övre gräns får inte vara lägre än den nedre gränsen.',
        'button_url' => 'Använd en fullständig URL som börjar med http:// eller https://, en mailto:-länk eller en sökväg som börjar med /.',
    ],

    'copy_suffix' => ':namn (kopia)',

];
