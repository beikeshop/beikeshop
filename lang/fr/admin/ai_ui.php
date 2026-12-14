<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * 插件扩展：plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *          或在 plugins/.../admin/ai.php 中返回 ['ui' => [...]]。
 */

return [
    'common' => [
        'home'        => 'Accueil',
        'yes'         => 'Oui',
        'no'          => 'Non',
        'copy'        => 'Copier',
        'confirm'     => 'Confirmer',
        'cancel'      => 'Annuler',
        'loading'     => 'Chargement...',
        'processing'  => 'Traitement...',
        'field'       => 'Champ',
        'result'      => 'Résultat',
        'action'      => 'Action',
        'empty_dash'  => '-',
        'no_data'     => 'Aucune donnée',
        'confirmed'   => 'Confirmé',
        'cancelled'   => 'Annulé',
        'submit'      => 'Soumettre',
        'no_desc'     => 'Aucune description',
        'optional'    => 'Optionnel',
    ],

    'aria' => [
        'drawer'           => 'Assistant AI',
        'show_menu'        => 'Afficher le menu',
        'hide_menu'        => 'Cacher le menu',
        'new_chat'         => 'Nouveau chat',
        'close'            => 'Fermer',
        'close_preview'    => 'Fermer l\'aperçu',
        'open_assistant'   => 'Ouvrir :name',
        'assistant_suffix' => 'Assistant Intelligent',
        'new_messages'     => 'Nouveaux messages',
    ],

    'navigation' => [
        'groups' => [
            'feature' => 'Fonctionnalités',
            'system'  => 'Système',
        ],
        'dashboard' => [
            'title'       => 'Accueil',
            'description' => 'Espace de travail AI',
        ],
        'chat' => [
            'title'       => 'Nouveau chat',
            'description' => 'Démarrer une conversation rapidement',
        ],
        'orders' => [
            'title'       => 'Commandes',
            'description' => 'Panier et gestion des commandes',
        ],
        'customers' => [
            'title'       => 'Insights clients',
            'description' => 'Recherche clients et après-vente',
        ],
        'products' => [
            'title'       => 'Produits',
            'description' => 'Maintenance et stock des produits',
        ],
        'tools' => [
            'title'       => 'Outils',
            'description' => 'Voir tous les outils disponibles',
        ],
        'history' => [
            'title'       => 'Historique',
            'description' => 'Voir les conversations passées',
        ],
        'settings' => [
            'title'       => 'Paramètres',
            'description' => 'Préférences de l\'assistant AI',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => 'Accueil',
            'welcome' => 'Bonjour ! Je suis l\'assistant AI de Beike. Je peux vous aider avec les commandes, les clients et les produits. Dites-moi ce dont vous avez besoin.',
        ],
        'chat' => [
            'title'   => 'Nouveau chat',
            'welcome' => 'Bonjour ! Comment puis-je vous aider ? Par exemple : statut de commande, recherche client ou mises à jour de produit.',
        ],
        'orders' => [
            'title'   => 'Commandes',
            'welcome' => 'Bonjour ! Je suis votre assistant de commande. Je peux rechercher des commandes, mettre à jour le statut et suivre l\'avancement. Quelle commande devons-nous traiter ?',
        ],
        'customers' => [
            'title'   => 'Insights clients',
            'welcome' => 'Bonjour ! Je suis votre assistant client. Je peux rechercher des profils et traiter les après-ventes ou les remboursements. Quel client devons-nous traiter ?',
        ],
        'products' => [
            'title'   => 'Produits',
            'welcome' => 'Bonjour ! Je suis votre assistant produit. Je peux rechercher, créer, mettre à jour des produits et vérifier le stock. Quel produit devons-nous traiter ?',
        ],
        'default_welcome'     => 'Bonjour ! Comment puis-je vous aider ?',
        'default_ready_title' => 'Assistant AI prêt',
        'default_ready_hint'  => 'Tapez votre question ou choisissez une action rapide ci-dessous',
    ],

    'agents' => [
        'admin'            => 'Assistant intelligent',
        'order-analysis'   => 'Analyse de commandes',
        'customer-insight' => 'Insights clients',
        'product-catalog'  => 'Catalogue de produits',
    ],

    'dashboard' => [
        'welcome_title'      => 'Que puis-je vous aider<br><span class="highlight">aujourd\'hui ?</span>',
        'welcome_subtitle'   => 'Commandes, insights clients, vérification de produits : tout via une conversation naturelle.',
        'search_placeholder' => 'Demandez n\'importe quoi sur votre boutique...',
        'insight_label'      => 'Insight',
        'cards'              => [
            'orders_process' => [
                'title'  => 'Traitement des commandes',
                'desc'   => 'Voir les commandes en attente d\'aujourd\'hui',
                'prompt' => 'Afficher les commandes en attente d\'aujourd\'hui',
            ],
            'orders_analysis' => [
                'title'  => 'Analyse des commandes',
                'desc'   => 'Voir les tendances de commande des 7 derniers jours',
                'prompt' => 'Analyser les tendances de commande des 7 derniers jours',
            ],
            'customers' => [
                'title'  => 'Insights clients',
                'desc'   => 'Voir les clients récemment ajoutés',
                'prompt' => 'Afficher les clients récemment ajoutés',
            ],
            'products' => [
                'title'  => 'Vérification de produits',
                'desc'   => 'Voir les produits en stock faible',
                'prompt' => 'Afficher les produits en stock faible',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => 'Tapez votre question... (Shift+Entrée pour nouvelle ligne)',
        'quick_prompts_label'       => 'Vous pouvez demander comme ça',
        'pending_confirmation_hint' => 'Une confirmation est en attente. Utilisez les boutons ci-dessus ou tapez confirm/cancel.',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => 'Afficher les données de vente d\'aujourd\'hui',
            'inventory-overview'  => 'Afficher les alertes de stock faible',
            'customer-overview'   => 'Analyser le comportement client',
            'product-overview'    => 'Afficher les produits les plus vendus',
        ],
        'products' => [
            'product-detail'           => 'Rechercher un produit',
            'best-selling-products'    => 'Afficher les produits les plus vendus',
            'inventory-alert-products' => 'Afficher les produits en stock faible',
            'optimize-product-copy'    => 'Optimiser le titre et les arguments de vente',
        ],
        'orders' => [
            'order-detail' => 'Rechercher une commande',
            'today-sales'  => 'Afficher les statistiques de vente d\'aujourd\'hui',
            'order-trend'  => 'Afficher les tendances récentes de commande',
            'ship-order'   => 'Marquer une commande comme expédiée',
        ],
        'customers' => [
            'customer-profile'         => 'Rechercher un profil client',
            'top-customers'            => 'Afficher les clients principaux',
            'recent-customer-behavior' => 'Afficher le comportement d\'achat récent',
            'refund-request'           => 'Traiter une demande de remboursement',
        ],
    ],

    'history' => [
        'clear_all'       => 'Effacer tout l\'historique',
        'clearing'        => 'Effacement...',
        'empty'           => 'Aucun historique de conversation',
        'confirm_title'   => 'Confirmer l\'action',
        'confirm_message' => 'Effacer tout l\'historique de conversation ? Cela ne peut pas être annulé.',
        'clear_failed'    => 'Échec de l\'effacement de l\'historique',
        'clear_retry'     => 'Échec de l\'effacement de l\'historique. Veuillez réessayer.',
    ],

    'settings' => [
        'response_style'      => 'Style de réponse',
        'response_style_desc' => 'Affecte la longueur et le détail des réponses pour votre compte uniquement, pas pour le modèle sous-jacent.',
        'concise'             => 'Concis',
        'concise_desc'        => 'Points clés d\'abord, réponses rapides',
        'balanced'            => 'Équilibré',
        'balanced_desc'       => 'Clair et complet, efficace',
        'detailed'            => 'Détaillé',
        'detailed_desc'       => 'Réponses développées avec exemples',
        'saved'               => 'Enregistré',
        'save_failed'         => 'Échec de l\'enregistrement',
    ],

    'tools' => [
        'empty' => 'Aucun outil enregistré pour le moment',
    ],

    'confirmation' => [
        'title'                 => 'Action en attente de confirmation',
        'subtitle'              => 'Vérifiez l\'action ci-dessous avant de l\'exécuter',
        'default_message'       => 'Cette action nécessite une confirmation.',
        'confirm_execute'       => 'Confirmer',
        'pending_write'         => 'Écriture en attente',
        'write_summary'         => 'Confirmez le contenu final à écrire.',
        'value_label'           => 'Contenu optimisé',
        'candidates_label'      => 'Candidats (sélectionnez-en un)',
        'manual_input_label'    => 'Saisie manuelle (préférée)',
        'manual_placeholder'    => 'Entrez le contenu final à écrire',
        'no_candidates'         => 'Aucun candidat disponible',
        'form_title'            => 'Remplir les détails',
        'apply_to_product'      => 'Appliquer au produit',
        'cancel_this'           => 'Annuler cette action',
        'confirm_write_product' => 'Confirmer avant d\'écrire sur le produit',
    ],

    'errors' => [
        'request_timeout'                => 'La demande a expiré. Veuillez réessayer.',
        'request_failed'                 => 'Échec de la demande : :message',
        'network_failed'                 => 'Erreur réseau. Veuillez réessayer.',
        'stream_unavailable'             => 'Streaming indisponible. Veuillez réessayer.',
        'generic_failed'                 => 'Désolé, une erreur est survenue lors du traitement de votre demande.',
        'operation_failed'               => 'Échec de l\'opération. Veuillez réessayer.',
        'no_data_found'                  => 'Aucune donnée trouvée.',
        'form_config_missing'            => 'Configuration du formulaire manquante. Veuillez recommencer la création.',
        'product_name_required'          => 'Veuillez entrer un nom de produit.',
        'required_fields_missing'        => 'Veuillez remplir tous les champs obligatoires.',
        'write_config_missing'           => 'Configuration d\'écriture manquante. Régénérez les résultats d\'optimisation et réessayez.',
        'product_id_missing'             => 'ID produit manquant. Régénérez les résultats d\'optimisation et réessayez.',
        'write_content_required'         => 'Sélectionnez d\'abord un candidat ou entrez du contenu manuellement.',
        'history_scene_mismatch'         => 'Cette conversation appartient à une autre scène et ne peut pas être restaurée ici.',
        'history_not_found'              => 'Conversation introuvable ou supprimée.',
        'history_forbidden'              => 'Vous n\'avez pas accès à cette conversation.',
        'history_unauthenticated'        => 'Session expirée. Actualisez la page et réessayez.',
        'history_load_failed'            => 'Échec du chargement de l\'historique de conversation. Veuillez réessayer.',
        'history_unknown_scene'          => 'Impossible d\'identifier la scène pour cette conversation.',
        'history_invalid_format'         => 'Format de données de conversation invalide. Veuillez réessayer.',
        'load_scene_config_failed'       => 'Échec du chargement de la configuration de scène',
        'load_history_failed'            => 'Échec du chargement de l\'historique',
        'load_tools_failed'              => 'Échec du chargement des outils',
        'load_settings_failed'           => 'Échec du chargement des paramètres',
        'save_settings_failed'           => 'Échec de l\'enregistrement des paramètres sur le serveur',
        'confirmation_pending_snippet'   => 'Une opération d\'écriture est en attente de confirmation',
        'confirmation_not_found_snippet' => 'Aucune action de confirmation valide n\'a été trouvée',
        'confirmation_expired_snippet'   => 'La confirmation a expiré',
        'confirmation_retry_snippet'     => 'Veuillez lancer une nouvelle demande',
    ],

    'empty' => [
        'raw_content'       => 'Aucun contenu original',
        'rich_text_hint'    => 'Le contenu original est principalement du texte enrichi et des images',
        'rich_text_badge'   => 'Texte enrichi',
        'image_count'       => ':count image(s)',
        'view_raw_html'     => 'Voir le HTML brut',
        'image_unavailable' => 'Image indisponible',
        'image_load_failed' => 'Échec du chargement de l\'image',
        'no_content'        => 'Aucun contenu',
        'address_fallback'  => 'Adresse :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => 'Créer un produit',
            'summary' => 'Remplissez les détails du produit et soumettez-le pour créer.',
            'submit'  => 'Créer un produit',
            'fields'  => [
                'name'        => 'Nom du produit',
                'description' => 'Description',
                'price'       => 'Prix',
                'quantity'    => 'Quantité en stock',
                'active'      => 'Publier immédiatement',
            ],
            'placeholders' => [
                'name'        => 'Entrez le nom du produit',
                'description' => 'Optionnel',
            ],
            'suffix' => [
                'price'    => 'CNY',
                'quantity' => 'pcs',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => 'Les données de conversion de cette semaine ne sont pas disponibles.',
        'no_data'           => 'Aucune donnée de conversion pour cette semaine.',
        'rate_prefix'       => 'Le taux de conversion de cette semaine est',
        'no_previous'       => ', sans semaine précédente pour comparer.',
        'flat_prefix'       => 'Votre taux de conversion est stable semaine sur semaine à',
        'flat_suffix'       => '. Continuez comme ça !',
        'up_prefix'         => 'Votre taux de conversion a augmenté de',
        'up_suffix'         => ' vs la semaine dernière. Bon travail !',
        'down_prefix'       => 'Votre taux de conversion a diminué de',
        'down_suffix'       => ' vs la semaine dernière. Envisagez d\'optimiser votre tunnel.',
    ],
];
