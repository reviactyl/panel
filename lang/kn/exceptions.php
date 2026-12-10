<?php

return [
    'daemon_connection_failed' => 'HTTP/:code ಪ್ರತಿಕ್ರಿಯೆ ಕೋಡ್‌ಗೆ ಕಾರಣವಾದ ಡೀಮನ್‌ನೊಂದಿಗೆ ಸಂವಹನ ನಡೆಸಲು ಪ್ರಯತ್ನಿಸುವಾಗ ಒಂದು ಅಪವಾದವಿದೆ. ಈ ವಿನಾಯಿತಿಯನ್ನು ಲಾಗ್ ಮಾಡಲಾಗಿದೆ.',
    'node' => [
        'servers_attached' => 'ಅಳಿಸಲು ನೋಡ್‌ಗೆ ಯಾವುದೇ ಸರ್ವರ್‌ಗಳನ್ನು ಲಿಂಕ್ ಮಾಡಬಾರದು.',
        'daemon_off_config_updated' => 'ಡೀಮನ್ ಕಾನ್ಫಿಗರೇಶನ್ ಅನ್ನು ನವೀಕರಿಸಲಾಗಿದೆ, ಆದಾಗ್ಯೂ ಡೀಮನ್‌ನಲ್ಲಿ ಕಾನ್ಫಿಗರೇಶನ್ ಫೈಲ್ ಅನ್ನು ಸ್ವಯಂಚಾಲಿತವಾಗಿ ನವೀಕರಿಸಲು ಪ್ರಯತ್ನಿಸುವಾಗ ದೋಷ ಎದುರಾಗಿದೆ. ಈ ಬದಲಾವಣೆಗಳನ್ನು ಅನ್ವಯಿಸಲು ಡೀಮನ್‌ಗಾಗಿ ನೀವು ಕಾನ್ಫಿಗರೇಶನ್ ಫೈಲ್ (config.yml) ಅನ್ನು ಹಸ್ತಚಾಲಿತವಾಗಿ ನವೀಕರಿಸಬೇಕಾಗುತ್ತದೆ.',
    ],
    'allocations' => [
        'server_using' => 'ಈ ಹಂಚಿಕೆಗೆ ಪ್ರಸ್ತುತ ಸರ್ವರ್ ಅನ್ನು ನಿಯೋಜಿಸಲಾಗಿದೆ. ಪ್ರಸ್ತುತ ಯಾವುದೇ ಸರ್ವರ್ ಅನ್ನು ನಿಯೋಜಿಸದಿದ್ದರೆ ಮಾತ್ರ ಹಂಚಿಕೆಯನ್ನು ಅಳಿಸಬಹುದು.',
        'too_many_ports' => 'ಒಂದೇ ಶ್ರೇಣಿಯಲ್ಲಿ 1000 ಕ್ಕೂ ಹೆಚ್ಚು ಪೋರ್ಟ್‌ಗಳನ್ನು ಏಕಕಾಲದಲ್ಲಿ ಸೇರಿಸುವುದನ್ನು ಬೆಂಬಲಿಸುವುದಿಲ್ಲ.',
        'invalid_mapping' => ':port ಗಾಗಿ ಒದಗಿಸಲಾದ ಮ್ಯಾಪಿಂಗ್ ಅಮಾನ್ಯವಾಗಿದೆ ಮತ್ತು ಪ್ರಕ್ರಿಯೆಗೊಳಿಸಲಾಗಲಿಲ್ಲ.',
        'cidr_out_of_range' => 'CIDR ಸಂಕೇತವು /25 ಮತ್ತು /32 ನಡುವಿನ ಮುಖವಾಡಗಳನ್ನು ಮಾತ್ರ ಅನುಮತಿಸುತ್ತದೆ.',
        'port_out_of_range' => 'ಹಂಚಿಕೆಯಲ್ಲಿನ ಪೋರ್ಟ್‌ಗಳು 1024 ಕ್ಕಿಂತ ಹೆಚ್ಚಿರಬೇಕು ಮತ್ತು 65535 ಕ್ಕಿಂತ ಕಡಿಮೆ ಅಥವಾ ಸಮನಾಗಿರಬೇಕು.',
        'invalid_or_assigned' => 'ಆಯ್ಕೆಮಾಡಿದ ಒಂದು ಅಥವಾ ಹೆಚ್ಚು ಹಂಚಿಕೆಗಳು ಈ ನೋಡ್‌ಗೆ ಸೇರಿಲ್ಲ ಅಥವಾ ಈಗಾಗಲೇ ಮತ್ತೊಂದು ಸರ್ವರ್‌ಗೆ ನಿಯೋಜಿಸಲಾಗಿದೆ.',
    ],
    'nest' => [
        'delete_has_servers' => 'ಪ್ಯಾನೆಲ್‌ನಿಂದ ಸಕ್ರಿಯ ಸರ್ವರ್‌ಗಳನ್ನು ಲಗತ್ತಿಸಲಾದ ನೆಸ್ಟ್ ಅನ್ನು ಅಳಿಸಲಾಗುವುದಿಲ್ಲ.',
        'egg' => [
            'delete_has_servers' => 'ಪ್ಯಾನೆಲ್‌ನಿಂದ ಸಕ್ರಿಯ ಸರ್ವರ್‌ಗಳನ್ನು ಲಗತ್ತಿಸಲಾದ ಮೊಟ್ಟೆಯನ್ನು ಅಳಿಸಲಾಗುವುದಿಲ್ಲ.',
            'invalid_copy_id' => 'ಸ್ಕ್ರಿಪ್ಟ್ ಅನ್ನು ನಕಲಿಸಲು ಆಯ್ಕೆ ಮಾಡಲಾದ ಎಗ್ ಅಸ್ತಿತ್ವದಲ್ಲಿಲ್ಲ ಅಥವಾ ಸ್ಕ್ರಿಪ್ಟ್ ಅನ್ನು ಸ್ವತಃ ನಕಲಿಸುತ್ತಿದೆ.',
            'must_be_child' => 'ಈ ಮೊಟ್ಟೆಯ "ಸೆಟ್ಟಿಂಗ್‌ಗಳನ್ನು ನಕಲು ಮಾಡು" ನಿರ್ದೇಶನವು ಆಯ್ಕೆಮಾಡಿದ ನೆಸ್ಟ್‌ಗೆ ಮಕ್ಕಳ ಆಯ್ಕೆಯಾಗಿರಬೇಕು.',
            'has_children' => 'ಈ ಮೊಟ್ಟೆಯು ಒಂದು ಅಥವಾ ಹೆಚ್ಚಿನ ಇತರ ಮೊಟ್ಟೆಗಳಿಗೆ ಪೋಷಕವಾಗಿದೆ. ಈ ಮೊಟ್ಟೆಯನ್ನು ಅಳಿಸುವ ಮೊದಲು ದಯವಿಟ್ಟು ಆ ಮೊಟ್ಟೆಗಳನ್ನು ಅಳಿಸಿ.',
        ],
        'variables' => [
            'env_not_unique' => 'ಪರಿಸರ ವೇರಿಯಬಲ್ :name ಈ ಮೊಟ್ಟೆಗೆ ವಿಶಿಷ್ಟವಾಗಿರಬೇಕು.',
            'reserved_name' => 'ಪರಿಸರ ವೇರಿಯಬಲ್ :name ಅನ್ನು ರಕ್ಷಿಸಲಾಗಿದೆ ಮತ್ತು ವೇರಿಯೇಬಲ್‌ಗೆ ನಿಯೋಜಿಸಲಾಗುವುದಿಲ್ಲ.',
            'bad_validation_rule' => 'ಮೌಲ್ಯೀಕರಣ ನಿಯಮ ":rule" ಈ ಅಪ್ಲಿಕೇಶನ್‌ಗೆ ಮಾನ್ಯವಾದ ನಿಯಮವಲ್ಲ.',
        ],
        'importer' => [
            'json_error' => 'JSON ಫೈಲ್ ಅನ್ನು ಪಾರ್ಸ್ ಮಾಡಲು ಪ್ರಯತ್ನಿಸುವಾಗ ದೋಷ ಕಂಡುಬಂದಿದೆ: :error.',
            'file_error' => 'ಒದಗಿಸಿದ JSON ಫೈಲ್ ಮಾನ್ಯವಾಗಿಲ್ಲ.',
            'invalid_json_provided' => 'ಒದಗಿಸಿದ JSON ಫೈಲ್ ಗುರುತಿಸಬಹುದಾದ ಸ್ವರೂಪದಲ್ಲಿಲ್ಲ.',
        ],
    ],
    'subusers' => [
        'editing_self' => 'ನಿಮ್ಮ ಸ್ವಂತ ಉಪಬಳಕೆದಾರ ಖಾತೆಯನ್ನು ಸಂಪಾದಿಸಲು ಅನುಮತಿಯಿಲ್ಲ.',
        'user_is_owner' => 'ಈ ಸರ್ವರ್‌ಗೆ ನೀವು ಸರ್ವರ್ ಮಾಲೀಕರನ್ನು ಉಪಬಳಕೆದಾರರಾಗಿ ಸೇರಿಸಲಾಗುವುದಿಲ್ಲ.',
        'subuser_exists' => 'ಆ ಇಮೇಲ್ ವಿಳಾಸವನ್ನು ಹೊಂದಿರುವ ಬಳಕೆದಾರರನ್ನು ಈಗಾಗಲೇ ಈ ಸರ್ವರ್‌ಗೆ ಉಪಬಳಕೆದಾರರಾಗಿ ನಿಯೋಜಿಸಲಾಗಿದೆ.',
    ],
    'subuser_preview' => [
        'start_blocked' => 'You cannot start another preview while preview mode is active.',
        'owner_only' => 'Only the server owner can preview a subuser.',
        'session_unavailable' => 'This preview session is no longer available.',
        'session_expired' => 'This preview session has expired.',
        'concurrent_start' => 'A preview session is already being started.',
        'account_unavailable' => 'Account information is unavailable during subuser preview.',
        'categories_unavailable' => 'Personal server categories are unavailable during subuser preview.',
        'permission_denied' => 'You do not have permission to perform this action in the preview.',
        'resource_unavailable' => 'This resource is unavailable during subuser preview.',
        'live_connection_unavailable' => 'This live connection is unavailable during subuser preview.',
        'file_not_found' => 'The requested file does not exist in this preview.',
        'file_too_large' => 'This file is too large to store in the preview.',
        'state_too_large' => 'This preview has reached its storage limit.',
        'unsafe_pull_url' => 'Only safe HTTPS URLs can be pulled into the preview.',
        'action_unavailable' => 'This action is not available during subuser preview.',
        'database_limit' => 'This server has reached its database limit.',
        'database_host_unavailable' => 'No database host is available for this server.',
        'task_limit' => 'This schedule has reached its task limit.',
        'allocation_limit' => 'This server has reached its allocation limit.',
        'allocation_unavailable' => 'No additional allocation is available for this server.',
        'primary_allocation' => 'The primary allocation cannot be removed.',
        'backup_limit' => 'This server has reached its backup limit.',
        'locked_backup' => 'A locked backup cannot be deleted.',
        'variable_unavailable' => 'The environment variable is unavailable or read-only.',
        'docker_image_unavailable' => 'The selected Docker image is unavailable for this server.',
    ],
    'databases' => [
        'delete_has_databases' => 'ಸಕ್ರಿಯ ಡೇಟಾಬೇಸ್‌ಗಳನ್ನು ಲಿಂಕ್ ಮಾಡಲಾದ ಡೇಟಾಬೇಸ್ ಹೋಸ್ಟ್ ಸರ್ವರ್ ಅನ್ನು ಅಳಿಸಲು ಸಾಧ್ಯವಿಲ್ಲ.',
    ],
    'tasks' => [
        'chain_interval_too_long' => 'ಚೈನ್ಡ್ ಕಾರ್ಯಕ್ಕೆ ಗರಿಷ್ಠ ಮಧ್ಯಂತರ ಸಮಯ 15 ನಿಮಿಷಗಳು.',
    ],
    'locations' => [
        'has_nodes' => 'ಸಕ್ರಿಯ ನೋಡ್‌ಗಳನ್ನು ಲಗತ್ತಿಸಲಾದ ಸ್ಥಳವನ್ನು ಅಳಿಸಲು ಸಾಧ್ಯವಿಲ್ಲ.',
    ],
    'users' => [
        'node_revocation_failed' => '<a href=":link">ನೋಡ್ #:node</a> ನಲ್ಲಿ ಕೀಗಳನ್ನು ಹಿಂತೆಗೆದುಕೊಳ್ಳಲು ವಿಫಲವಾಗಿದೆ. :error',
    ],
    'deployment' => [
        'no_viable_nodes' => 'ಸ್ವಯಂಚಾಲಿತ ನಿಯೋಜನೆಗಾಗಿ ನಿರ್ದಿಷ್ಟಪಡಿಸಿದ ಅವಶ್ಯಕತೆಗಳನ್ನು ಪೂರೈಸುವ ಯಾವುದೇ ನೋಡ್‌ಗಳು ಕಂಡುಬಂದಿಲ್ಲ.',
        'no_viable_allocations' => 'ಸ್ವಯಂಚಾಲಿತ ನಿಯೋಜನೆಯ ಅವಶ್ಯಕತೆಗಳನ್ನು ಪೂರೈಸುವ ಯಾವುದೇ ಹಂಚಿಕೆಗಳು ಕಂಡುಬಂದಿಲ್ಲ.',
    ],
    'api' => [
        'resource_not_found' => 'ವಿನಂತಿಸಿದ ಸಂಪನ್ಮೂಲವು ಈ ಸರ್ವರ್‌ನಲ್ಲಿ ಅಸ್ತಿತ್ವದಲ್ಲಿಲ್ಲ.',
    ],
    'alerts' => [
        'not_dismissible' => 'This alert cannot be dismissed.',
        'no_action' => 'This alert does not have any buttons.',
    ],
    'social' => [
        'unlink_only_login' => 'ಪಾಸ್ವರ್ಡ್ ಅನ್ನು ಮೊದಲು ಹೊಂದಿಸದೆ ನಿಮ್ಮ ಏಕೈಕ ಲಾಗಿನ್ ವಿಧಾನವನ್ನು ನೀವು ಅನ್ಲಿಂಕ್ ಮಾಡಲು ಸಾಧ್ಯವಿಲ್ಲ.',
    ],
];
