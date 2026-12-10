<?php

return [
    'title' => 'Configurações',
    'sftp' => [
        'title' => 'Detalhes do SFTP',
        'address' => 'Endereço do Servidor',
        'username' => 'Nome de Usuário',
        'password' => 'A senha do seu SFTP é a mesma que você usa para acessar este painel.',
        'button' => 'Abrir SFTP',
    ],
    'info' => [
        'title' => 'Informações de Debug',
        'node' => 'Nó',
        'server' => 'ID do Servidor',
        'public-status-page' => 'Página de status público',
    ],
    'rename' => [
        'title' => 'Alterar Detalhes do Servidor',
        'name' => 'Nome do Servidor',
        'description' => 'Descrição do Servidor',
        'button' => 'Salvar',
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
        'title' => 'Reinstalar Servidor',
        'confirm-title' => 'Confirmar reinstalação do servidor',
        'confirm' => 'Sim, reinstalar servidor',
        'info' => 'Seu servidor será desligado e alguns arquivos podem ser deletados ou modificados durante este processo. Tem certeza de que deseja continuar?',
        'info-1' => 'Reinstalar seu servidor irá desligá-lo e então executar novamente o script de instalação que o configurou inicialmente.',
        'info-2' => 'Alguns arquivos podem ser deletados ou modificados durante este processo. Por favor, faça backup dos seus dados antes de continuar.',
        'button' => 'Reinstalar Servidor',
        'disabled' => 'A reinstalação não está disponível porque este servidor está configurado para ignorar o script de instalação do seu egg.',
    ],
];
