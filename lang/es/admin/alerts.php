<?php

return [

    'label' => 'Alerta',
    'plural_label' => 'Alertas',

    'sections' => [
        'content' => 'Contenido',
        'content_description' => 'Qué dice la alerta y qué aspecto tiene.',
        'buttons' => 'Llamada a la acción',
        'buttons_description' => 'Añade hasta tres botones que dirijan a los usuarios a algún sitio.',
        'display' => 'Pantalla',
        'display_description' => 'Dónde aparece la alerta y si los usuarios pueden cerrarla.',
        'schedule' => 'Calendario',
        'schedule_description' => 'Deja ambos campos en blanco para que la alerta se muestre hasta que se desactive.',
        'audience' => 'Público',
        'audience_description' => 'Para que alguien vea la alerta, deben cumplirse todas las reglas que hayas establecido. Nadie ha iniciado sesión en las páginas de inicio de sesión, por lo que allí nunca se muestra ninguna alerta con ninguna regla establecida aquí o en la sección «Servidores».',
        'servers' => 'Servidores',
        'servers_description' => 'Segmente a los usuarios según los servidores a los que pueden acceder. En una página de servidor, las reglas se comprueban en función del servidor que se está visualizando.',
    ],

    'fields' => [
        'name' => 'Nombre',
        'type' => 'Tipo',
        'title' => 'Título',
        'message' => 'Mensaje',
        'color' => 'Color de contraste',
        'buttons' => 'Botones',
        'button_label' => 'Etiqueta',
        'button_url' => 'Enlace',
        'button_style' => 'Estilo',
        'button_new_tab' => 'Abrir en una pestaña nueva',
        'dismiss_on_action' => 'Ocultar tras hacer clic en un botón',
        'enabled' => 'Activado',
        'placements' => 'Mostrar en',
        'priority' => 'Prioridad',
        'dismissible' => 'Desestimable',
        'redisplay_after_days' => 'Volver a mostrar después de',
        'starts_at' => 'A partir de',
        'ends_at' => 'Finaliza a las',
        'audience' => '¿Quién puede verlo?',
        'users' => 'Usuarios específicos',
        'languages' => 'Idiomas',
        'two_factor' => 'Autenticación de dos factores',
        'account_age_min' => 'Antigüedad mínima de la cuenta',
        'account_age_max' => 'Antigüedad máxima de la cuenta',
        'servers' => 'Acceso al servidor',
        'nodes' => 'Nodos',
        'locations' => 'Ubicaciones',
        'nests' => 'Nidos',
        'eggs' => 'Huevos',
    ],

    'helpers' => [
        'name' => 'Solo se muestra en el área de administración para distinguir las alertas.',
        'title' => 'Un título en negrita opcional que aparece antes del mensaje.',
        'message' => 'Admite texto en **negrita** y [enlaces](https://example.com).',
        'color' => 'Anula el color predeterminado de la fuente.',
        'button_url' => 'Una URL completa o una ruta en este panel, como por ejemplo /account.',
        'dismiss_on_action' => 'La alerta desaparece para el usuario en cuanto pulsa uno de sus botones.',
        'enabled' => 'Las alertas desactivadas se conservan, pero nunca se muestran.',
        'placements' => 'Las secciones del panel en las que se muestra esta alerta.',
        'priority' => 'Las alertas con mayor prioridad se muestran en primer lugar.',
        'dismissible' => 'Permite a los usuarios cerrar la alerta. Esta permanece cerrada en todos los dispositivos que utilicen. Al desactivar esta opción, la alerta vuelve a aparecer para todos aquellos que la hayan cerrado.',
        'redisplay_after_days' => 'Vuelve a mostrar la alerta tantos días después de que se haya cerrado. Déjalo en blanco para que siga cerrada.',
        'starts_at' => 'Las horas se expresan según la zona horaria del panel (:timezone).',
        'ends_at' => 'La alerta deja de aparecer en este momento.',
        'users' => 'Déjalo en blanco para no limitar la alerta a personas concretas.',
        'languages' => 'Solo las personas que utilicen uno de estos idiomas verán la alerta.',
        'account_age' => 'Días transcurridos desde que se creó la cuenta.',
        'server_filters' => 'Déjalo en blanco para que coincida con cualquier opción. Si seleccionas algo aquí, se requiere un servidor compatible.',
    ],

    'types' => [
        'info' => 'Información',
        'announcement' => 'Anuncio',
        'success' => 'Éxito',
        'warning' => 'Advertencia',
        'danger' => 'Peligro',
    ],

    'placements' => [
        'dashboard' => 'Panel de control',
        'server' => 'Páginas de servidor',
        'account' => 'Páginas de la cuenta',
        'auth' => 'Páginas de inicio de sesión',
    ],

    'audiences' => [
        'everyone' => 'Todos',
        'admins' => 'Solo para administradores',
        'users' => 'Solo para usuarios habituales',
    ],

    'two_factor' => [
        'any' => 'Cualquiera',
        'enabled' => 'Activado',
        'disabled' => 'No está activado',
    ],

    'servers' => [
        'any' => 'Cualquiera',
        'has' => 'Tiene acceso a un servidor',
        'owner' => 'Tiene un servidor propio',
        'subuser' => 'Es un subusuario de un servidor',
        'none' => 'No tiene servidores',
    ],

    'button_styles' => [
        'primary' => 'Primaria',
        'secondary' => 'Secundaria',
    ],

    'statuses' => [
        'active' => 'Activo',
        'scheduled' => 'Programado',
        'expired' => 'Caducado',
        'disabled' => 'Discapacitado',
    ],

    'columns' => [
        'name' => 'Nombre',
        'type' => 'Tipo',
        'status' => 'Estado',
        'audience' => 'Público',
        'placements' => 'Aparece en',
        'enabled' => 'Activado',
        'dismissals' => 'Desestimado',
        'clicks' => 'Clics',
        'priority' => 'Prioridad',
        'ends_at' => 'Fin',
    ],

    'suffixes' => [
        'days' => 'días',
    ],

    'actions' => [
        'add_button' => 'Botón «Añadir»',
        'duplicate' => 'Duplicado',
        'reset_dismissals' => 'Restablecer las expulsiones',
        'reset_dismissals_description' => 'Todas las personas que hayan cerrado esta alerta o la hayan ocultado pulsando un botón volverán a verla.',
    ],

    'notices' => [
        'dismissals_reset' => 'La alerta vuelve a estar visible para todo el mundo.',
        'duplicated' => 'La alerta se duplicó y se dejó desactivada.',
    ],

    'validation' => [
        'ends_after_start' => 'La hora de finalización debe ser posterior a la hora de inicio.',
        'age_range' => 'La antigüedad máxima de la cuenta no debe ser inferior a la mínima.',
        'button_url' => 'Utiliza una URL completa que comience por http:// o https://, un enlace «mailto:» o una ruta que comience por /.',
    ],

    'copy_suffix' => ':nombre (copia)',

];
