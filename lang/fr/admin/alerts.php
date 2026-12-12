<?php

return [

    'label' => 'Alerte',
    'plural_label' => 'Alertes',

    'sections' => [
        'content' => 'Contenu',
        'content_description' => 'Contenu et présentation de l\'alerte.',
        'buttons' => 'Appel à l\'action',
        'buttons_description' => 'Ajoutez jusqu\'à trois boutons permettant de rediriger les utilisateurs vers une autre page.',
        'display' => 'Affichage',
        'display_description' => 'Où s\'affiche l\'alerte et si les utilisateurs peuvent la fermer.',
        'schedule' => 'Calendrier',
        'schedule_description' => 'Laissez les deux champs vides pour que l\'alerte reste affichée jusqu\'à ce qu\'elle soit désactivée.',
        'audience' => 'Public',
        'audience_description' => 'Chaque règle que vous définissez doit être respectée pour que l\'alerte s\'affiche. Personne n\'est connecté sur les pages de connexion ; par conséquent, une alerte associée à une règle définie ici ou dans la section « Serveurs » ne s\'affichera jamais à cet endroit.',
        'servers' => 'Serveurs',
        'servers_description' => 'Ciblez les utilisateurs en fonction des serveurs auxquels ils ont accès. Sur une page de serveur, les règles sont vérifiées par rapport au serveur consulté.',
    ],

    'fields' => [
        'name' => 'Nom',
        'type' => 'Type',
        'title' => 'Titre',
        'message' => 'Message',
        'color' => 'Couleur d\'accent',
        'buttons' => 'Boutons',
        'button_label' => 'Étiquette',
        'button_url' => 'Lien',
        'button_style' => 'Style',
        'button_new_tab' => 'Ouvrir dans un nouvel onglet',
        'dismiss_on_action' => 'Masquer après avoir cliqué sur un bouton',
        'enabled' => 'Activé',
        'placements' => 'Diffuser sur',
        'priority' => 'Priorité',
        'dismissible' => 'Pouvant faire l\'objet d\'un licenciement',
        'redisplay_after_days' => 'Afficher à nouveau après',
        'starts_at' => 'À partir de',
        'ends_at' => 'Fin à',
        'audience' => 'Qui peut le voir ?',
        'users' => 'Utilisateurs spécifiques',
        'languages' => 'Langues',
        'two_factor' => 'Authentification à deux facteurs',
        'account_age_min' => 'Âge minimum du compte',
        'account_age_max' => 'Durée maximale de validité du compte',
        'servers' => 'Accès au serveur',
        'nodes' => 'Nœuds',
        'locations' => 'Lieux',
        'nests' => 'Nids',
        'eggs' => 'Œufs',
    ],

    'helpers' => [
        'name' => 'Affiché uniquement dans l\'espace d\'administration pour permettre de distinguer les alertes les unes des autres.',
        'title' => 'Un titre en gras facultatif affiché avant le message.',
        'message' => 'Prend en charge le texte **en gras** et les [liens](https://example.com).',
        'color' => 'Remplace la couleur associée à cette police.',
        'button_url' => 'Une URL complète, ou un chemin d\'accès dans ce panneau, tel que /account.',
        'dismiss_on_action' => 'L\'alerte disparaît pour l\'utilisateur dès qu\'il clique sur l\'un de ses boutons.',
        'enabled' => 'Les alertes désactivées sont conservées mais ne s\'affichent jamais.',
        'placements' => 'Les sections du panneau dans lesquelles cette alerte s\'affiche.',
        'priority' => 'Les alertes ayant une priorité plus élevée s\'affichent en premier.',
        'dismissible' => 'Permet aux utilisateurs de fermer l\'alerte. Celle-ci reste fermée sur tous les appareils qu\'ils utilisent. La désactivation de cette option réaffiche l\'alerte pour tous ceux qui l\'avaient fermée.',
        'redisplay_after_days' => 'Réafficher l\'alerte tant jours après sa clôture. Ne rien indiquer pour qu\'elle reste clôturée.',
        'starts_at' => 'Les heures sont exprimées selon le fuseau horaire du panneau (:timezone).',
        'ends_at' => 'L\'alerte ne s\'affiche plus pour le moment.',
        'users' => 'Laissez ce champ vide pour ne pas limiter l\'alerte à certaines personnes en particulier.',
        'languages' => 'Seules les personnes utilisant l\'une de ces langues verront l\'alerte.',
        'account_age' => 'Nombre de jours écoulés depuis la création du compte.',
        'server_filters' => 'Laissez ce champ vide pour accepter n\'importe quelle valeur. Si vous sélectionnez une valeur ici, un serveur correspondant est requis.',
    ],

    'types' => [
        'info' => 'Infos',
        'announcement' => 'Annonce',
        'success' => 'Succès',
        'warning' => 'Avertissement',
        'danger' => 'Danger',
    ],

    'placements' => [
        'dashboard' => 'Tableau de bord',
        'server' => 'Pages serveur',
        'account' => 'Pages de compte',
        'auth' => 'Pages de connexion',
    ],

    'audiences' => [
        'everyone' => 'Tout le monde',
        'admins' => 'Réservé aux administrateurs',
        'users' => 'Réservé aux utilisateurs réguliers',
    ],

    'two_factor' => [
        'any' => 'N\'importe quel',
        'enabled' => 'Activé',
        'disabled' => 'Non activé',
    ],

    'servers' => [
        'any' => 'N\'importe quel',
        'has' => 'A accès à un serveur',
        'owner' => 'Possède un serveur',
        'subuser' => 'Il s\'agit d\'un sous-utilisateur d\'un serveur',
        'none' => 'Ne dispose d\'aucun serveur',
    ],

    'button_styles' => [
        'primary' => 'Primaire',
        'secondary' => 'Secondaire',
    ],

    'statuses' => [
        'active' => 'Actif',
        'scheduled' => 'Prévu',
        'expired' => 'Périmé',
        'disabled' => 'Personnes handicapées',
    ],

    'columns' => [
        'name' => 'Nom',
        'type' => 'Type',
        'status' => 'Statut',
        'audience' => 'Public',
        'placements' => 'Diffusé sur',
        'enabled' => 'Activé',
        'dismissals' => 'Rejeté',
        'clicks' => 'Clics',
        'priority' => 'Priorité',
        'ends_at' => 'Fin',
    ],

    'suffixes' => [
        'days' => 'jours',
    ],

    'actions' => [
        'add_button' => 'Bouton « Ajouter »',
        'duplicate' => 'En double',
        'reset_dismissals' => 'Réinitialiser les renvois',
        'reset_dismissals_description' => 'Toutes les personnes qui ont fermé cette alerte ou qui l\'ont masquée en cliquant sur un bouton la verront à nouveau.',
    ],

    'notices' => [
        'dismissals_reset' => 'L\'alerte est à nouveau visible pour tout le monde.',
        'duplicated' => 'L\'alerte a été dupliquée et est restée désactivée.',
    ],

    'validation' => [
        'ends_after_start' => 'L\'heure de fin doit être postérieure à l\'heure de début.',
        'age_range' => 'L\'âge maximal du compte ne doit pas être inférieur à l\'âge minimal.',
        'button_url' => 'Utilisez une URL complète commençant par http:// ou https://, un lien « mailto: » ou un chemin d\'accès commençant par /.',
    ],

    'copy_suffix' => ':name (copy)',

];
