<?php

return [

    'label' => 'Alerta',
    'plural_label' => 'Alertas',

    'sections' => [
        'content' => 'Conteúdo',
        'content_description' => 'O que o alerta diz e como ele se apresenta.',
        'buttons' => 'Chamada à ação',
        'buttons_description' => 'Adicione até três botões que direcionem as pessoas para algum lugar.',
        'display' => 'Exibição',
        'display_description' => 'Onde o alerta aparece e se as pessoas podem fechá-lo.',
        'schedule' => 'Programação',
        'schedule_description' => 'Deixe ambos em branco para que o alerta permaneça exibido até que seja desativado.',
        'audience' => 'Público-alvo',
        'audience_description' => 'Todas as regras definidas devem ser atendidas para que alguém veja o alerta. Ninguém está conectado nas páginas de login; portanto, um alerta com qualquer regra definida aqui ou na seção “Servidores” nunca é exibido nessas páginas.',
        'servers' => 'Servidores',
        'servers_description' => 'Segmente os usuários de acordo com os servidores aos quais eles têm acesso. Em uma página de servidor, as regras são verificadas em relação ao servidor que está sendo visualizado.',
    ],

    'fields' => [
        'name' => 'Nome',
        'type' => 'Tipo',
        'title' => 'Título',
        'message' => 'Mensagem',
        'color' => 'Cor de destaque',
        'buttons' => 'Botões',
        'button_label' => 'Etiqueta',
        'button_url' => 'Link',
        'button_style' => 'Estilo',
        'button_new_tab' => 'Abrir em uma nova aba',
        'dismiss_on_action' => 'Ocultar após clicar em um botão',
        'enabled' => 'Ativado',
        'placements' => 'Exibir',
        'priority' => 'Prioridade',
        'dismissible' => 'Rejeitável',
        'redisplay_after_days' => 'Exibir novamente após',
        'starts_at' => 'A partir de',
        'ends_at' => 'Termina em',
        'audience' => 'Quem pode ver isso',
        'users' => 'Usuários específicos',
        'languages' => 'Idiomas',
        'two_factor' => 'Autenticação de dois fatores',
        'account_age_min' => 'Tempo mínimo de existência da conta',
        'account_age_max' => 'Idade máxima da conta',
        'servers' => 'Acesso ao servidor',
        'nodes' => 'Nós',
        'locations' => 'Locais',
        'nests' => 'Ninhos',
        'eggs' => 'Ovos',
    ],

    'helpers' => [
        'name' => 'Exibido apenas na área de administração para diferenciar os alertas.',
        'title' => 'Um título em negrito opcional exibido antes da mensagem.',
        'message' => 'Suporta texto em **negrito** e [links](https://example.com).',
        'color' => 'Substitui a cor padrão da fonte.',
        'button_url' => 'Uma URL completa ou um caminho neste painel, como /account.',
        'dismiss_on_action' => 'O alerta desaparece para a pessoa assim que ela clica em um dos botões.',
        'enabled' => 'Os alertas desativados são mantidos, mas nunca exibidos.',
        'placements' => 'As partes do painel nas quais este alerta é exibido.',
        'priority' => 'Os alertas com prioridade mais alta são exibidos primeiro.',
        'dismissible' => 'Permite que as pessoas fechem o alerta. Ele permanece fechado em todos os dispositivos que elas usam. Desativar essa função faz com que o alerta reapareça para todos que o fecharam.',
        'redisplay_after_days' => 'Reativar o alerta após esse número de dias desde que foi encerrado. Deixe em branco para mantê-lo encerrado.',
        'starts_at' => 'Os horários utilizam o fuso horário do painel (:timezone).',
        'ends_at' => 'O alerta deixa de ser exibido neste momento.',
        'users' => 'Deixe em branco para não restringir o alerta a pessoas específicas.',
        'languages' => 'Somente as pessoas que utilizam um desses idiomas verão o alerta.',
        'account_age' => 'Em dias desde que a conta foi criada.',
        'server_filters' => 'Deixe em branco para que seja compatível com qualquer opção. A seleção de uma opção aqui requer um servidor compatível.',
    ],

    'types' => [
        'info' => 'Informações',
        'announcement' => 'Anúncio',
        'success' => 'Sucesso',
        'warning' => 'Aviso',
        'danger' => 'Perigo',
    ],

    'placements' => [
        'dashboard' => 'Painel de controle',
        'server' => 'Páginas de servidor',
        'account' => 'Páginas da conta',
        'auth' => 'Páginas de login',
    ],

    'audiences' => [
        'everyone' => 'Todos',
        'admins' => 'Somente para administradores',
        'users' => 'Apenas para usuários regulares',
    ],

    'two_factor' => [
        'any' => 'Qualquer',
        'enabled' => 'Ativado',
        'disabled' => 'Não está ativado',
    ],

    'servers' => [
        'any' => 'Qualquer',
        'has' => 'Tem acesso a um servidor',
        'owner' => 'Possui um servidor',
        'subuser' => 'É um subusuário de um servidor',
        'none' => 'Não possui servidores',
    ],

    'button_styles' => [
        'primary' => 'Primário',
        'secondary' => 'Secundário',
    ],

    'statuses' => [
        'active' => 'Ativo',
        'scheduled' => 'Programado',
        'expired' => 'Vencido',
        'disabled' => 'Desativado',
    ],

    'columns' => [
        'name' => 'Nome',
        'type' => 'Tipo',
        'status' => 'Status',
        'audience' => 'Público-alvo',
        'placements' => 'Exibido em',
        'enabled' => 'Ativado',
        'dismissals' => 'Indenizado',
        'clicks' => 'Cliques',
        'priority' => 'Prioridade',
        'ends_at' => 'Fim',
    ],

    'suffixes' => [
        'days' => 'dias',
    ],

    'actions' => [
        'add_button' => 'Botão “Adicionar”',
        'duplicate' => 'Duplicado',
        'reset_dismissals' => 'Redefinir demissões',
        'reset_dismissals_description' => 'Todos que fecharam este alerta ou o ocultaram clicando em um botão vão vê-lo novamente.',
    ],

    'notices' => [
        'dismissals_reset' => 'O alerta está visível novamente para todos.',
        'duplicated' => 'O alerta foi duplicado e permaneceu desativado.',
    ],

    'validation' => [
        'ends_after_start' => 'A hora de término deve ser posterior à hora de início.',
        'age_range' => 'A idade máxima da conta não deve ser inferior à mínima.',
        'button_url' => 'Use uma URL completa que comece com http:// ou https://, um link mailto: ou um caminho que comece com /.',
    ],

    'copy_suffix' => ':nome (cópia)',

];
