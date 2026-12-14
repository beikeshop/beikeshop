<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * 插件扩展：plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *          或在 plugins/.../admin/ai.php 中返回 ['ui' => [...]]。
 */

return [
    'common' => [
        'home'        => 'Startseite',
        'yes'         => 'Ja',
        'no'          => 'Nein',
        'copy'        => 'Kopieren',
        'confirm'     => 'Bestätigen',
        'cancel'      => 'Abbrechen',
        'loading'     => 'Laden...',
        'processing'  => 'Verarbeitung...',
        'field'       => 'Feld',
        'result'      => 'Ergebnis',
        'action'      => 'Aktion',
        'empty_dash'  => '-',
        'no_data'     => 'Keine Daten',
        'confirmed'   => 'Bestätigt',
        'cancelled'   => 'Abgebrochen',
        'submit'      => 'Absenden',
        'no_desc'     => 'Keine Beschreibung',
        'optional'    => 'Optional',
    ],

    'aria' => [
        'drawer'           => 'AI-Assistent',
        'show_menu'        => 'Menü anzeigen',
        'hide_menu'        => 'Menü ausblenden',
        'new_chat'         => 'Neuer Chat',
        'close'            => 'Schließen',
        'close_preview'    => 'Vorschau schließen',
        'open_assistant'   => ':name öffnen',
        'assistant_suffix' => 'Intelligenter Assistent',
        'new_messages'     => 'Neue Nachrichten',
    ],

    'navigation' => [
        'groups' => [
            'feature' => 'Funktionen',
            'system'  => 'System',
        ],
        'dashboard' => [
            'title'       => 'Startseite',
            'description' => 'AI-Arbeitsplatz',
        ],
        'chat' => [
            'title'       => 'Neuer Chat',
            'description' => 'Schnell eine neue Konversation starten',
        ],
        'orders' => [
            'title'       => 'Bestellungen',
            'description' => 'Warenkorb und Bestellverwaltung',
        ],
        'customers' => [
            'title'       => 'Kunden-Einblicke',
            'description' => 'Kundenabfrage und After-Sales',
        ],
        'products' => [
            'title'       => 'Produkte',
            'description' => 'Produktwartung und Bestand',
        ],
        'tools' => [
            'title'       => 'Werkzeuge',
            'description' => 'Alle verfügbaren Werkzeuge anzeigen',
        ],
        'history' => [
            'title'       => 'Verlauf',
            'description' => 'Vergangene Konversationen anzeigen',
        ],
        'settings' => [
            'title'       => 'Einstellungen',
            'description' => 'AI-Assistent-Einstellungen',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => 'Startseite',
            'welcome' => 'Hallo! Ich bin der Beike AI-Assistent. Ich kann bei Bestellungen, Kunden und Produkten helfen. Sag mir, was du brauchst.',
        ],
        'chat' => [
            'title'   => 'Neuer Chat',
            'welcome' => 'Hallo! Wie kann ich dir helfen? Zum Beispiel: Bestellstatus, Kundenabfrage oder Produktaktualisierungen.',
        ],
        'orders' => [
            'title'   => 'Bestellungen',
            'welcome' => 'Hallo! Ich bin dein Bestellassistent. Ich kann Bestellungen abfragen, den Status aktualisieren und den Fortschritt verfolgen. Welche Bestellung soll bearbeitet werden?',
        ],
        'customers' => [
            'title'   => 'Kunden-Einblicke',
            'welcome' => 'Hallo! Ich bin dein Kundenassistent. Ich kann Profile abfragen und After-Sales oder Rückerstattungen verarbeiten. Welcher Kunde soll bearbeitet werden?',
        ],
        'products' => [
            'title'   => 'Produkte',
            'welcome' => 'Hallo! Ich bin dein Produktassistent. Ich kann Produkte suchen, erstellen, aktualisieren und den Bestand prüfen. Welches Produkt soll bearbeitet werden?',
        ],
        'default_welcome'     => 'Hallo! Wie kann ich dir helfen?',
        'default_ready_title' => 'AI-Assistent ist bereit',
        'default_ready_hint'  => 'Gib deine Frage ein oder wähle unten eine schnelle Aktion aus',
    ],

    'agents' => [
        'admin'            => 'Intelligenter Assistent',
        'order-analysis'   => 'Bestellanalyse',
        'customer-insight' => 'Kunden-Einblicke',
        'product-catalog'  => 'Produktkatalog',
    ],

    'dashboard' => [
        'welcome_title'      => 'Was kann ich dir heute<br><span class="highlight">helfen?</span>',
        'welcome_subtitle'   => 'Bestellungen, Kunden-Einblicke, Produktprüfungen – alles durch natürliche Konversation.',
        'search_placeholder' => 'Frage etwas über deinen Shop...',
        'insight_label'      => 'Einblick',
        'cards'              => [
            'orders_process' => [
                'title'  => 'Bestellverarbeitung',
                'desc'   => 'Heutige ausstehende Bestellungen anzeigen',
                'prompt' => 'Heutige ausstehende Bestellungen anzeigen',
            ],
            'orders_analysis' => [
                'title'  => 'Bestellanalyse',
                'desc'   => 'Bestelltrends der letzten 7 Tage anzeigen',
                'prompt' => 'Bestelltrends der letzten 7 Tage analysieren',
            ],
            'customers' => [
                'title'  => 'Kunden-Einblicke',
                'desc'   => 'Kürzlich hinzugefügte Kunden anzeigen',
                'prompt' => 'Kürzlich hinzugefügte Kunden anzeigen',
            ],
            'products' => [
                'title'  => 'Produktprüfung',
                'desc'   => 'Produkte mit niedrigem Bestand anzeigen',
                'prompt' => 'Produkte mit niedrigem Bestand anzeigen',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => 'Gib deine Frage ein... (Umschalt+Enter für neue Zeile)',
        'quick_prompts_label'       => 'Du kannst so fragen',
        'pending_confirmation_hint' => 'Es gibt eine ausstehende Bestätigung. Verwende die Schaltflächen oben oder gib confirm/cancel ein.',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => 'Heutige Verkaufsdaten anzeigen',
            'inventory-overview'  => 'Warnungen zu niedrigem Bestand anzeigen',
            'customer-overview'   => 'Kundenverhalten analysieren',
            'product-overview'    => 'Bestverkaufte Produkte anzeigen',
        ],
        'products' => [
            'product-detail'           => 'Produkt abfragen',
            'best-selling-products'    => 'Bestverkaufte Produkte anzeigen',
            'inventory-alert-products' => 'Produkte mit niedrigem Bestand anzeigen',
            'optimize-product-copy'    => 'Produktname und Verkaufsargumente optimieren',
        ],
        'orders' => [
            'order-detail' => 'Bestellung abfragen',
            'today-sales'  => 'Heutige Verkaufsstatistiken anzeigen',
            'order-trend'  => 'Aktuelle Bestelltrends anzeigen',
            'ship-order'   => 'Bestellung als versandt markieren',
        ],
        'customers' => [
            'customer-profile'         => 'Kundenprofil abfragen',
            'top-customers'            => 'Top-Kunden anzeigen',
            'recent-customer-behavior' => 'Aktuelles Kaufverhalten anzeigen',
            'refund-request'           => 'Rückerstattungsanfrage verarbeiten',
        ],
    ],

    'history' => [
        'clear_all'       => 'Gesamten Verlauf löschen',
        'clearing'        => 'Löschen...',
        'empty'           => 'Noch keine Konversationshistorie',
        'confirm_title'   => 'Aktion bestätigen',
        'confirm_message' => 'Gesamte Konversationshistorie löschen? Dies kann nicht rückgängig gemacht werden.',
        'clear_failed'    => 'Fehler beim Löschen des Verlaufs',
        'clear_retry'     => 'Fehler beim Löschen des Verlaufs. Bitte versuche es erneut.',
    ],

    'settings' => [
        'response_style'      => 'Antwortstil',
        'response_style_desc' => 'Beeinflusst die Antwortlänge und -detailtiefe nur für dein Konto, nicht für das zugrundeliegende Modell.',
        'concise'             => 'Kurz',
        'concise_desc'        => 'Erst die wichtigsten Punkte, schnelle Antworten',
        'balanced'            => 'Ausgewogen',
        'balanced_desc'       => 'Klar und vollständig, effizient',
        'detailed'            => 'Detailliert',
        'detailed_desc'       => 'Erweiterte Antworten mit Beispielen',
        'saved'               => 'Gespeichert',
        'save_failed'         => 'Speichern fehlgeschlagen',
    ],

    'tools' => [
        'empty' => 'Noch keine Werkzeuge registriert',
    ],

    'confirmation' => [
        'title'                 => 'Aktion wartet auf Bestätigung',
        'subtitle'              => 'Überprüfe die Aktion unten, bevor du sie ausführst',
        'default_message'       => 'Diese Aktion erfordert Bestätigung.',
        'confirm_execute'       => 'Bestätigen',
        'pending_write'         => 'Schreiben ausstehend',
        'write_summary'         => 'Bestätige den endgültigen Inhalt zum Schreiben.',
        'value_label'           => 'Optimiertes Inhalt',
        'candidates_label'      => 'Kandidaten (eine auswählen)',
        'manual_input_label'    => 'Manuelle Eingabe (bevorzugt)',
        'manual_placeholder'    => 'Gib den endgültigen Inhalt zum Schreiben ein',
        'no_candidates'         => 'Keine Kandidaten verfügbar',
        'form_title'            => 'Details ausfüllen',
        'apply_to_product'      => 'Auf Produkt anwenden',
        'cancel_this'           => 'Diese Aktion abbrechen',
        'confirm_write_product' => 'Vor dem Schreiben auf Produkt bestätigen',
    ],

    'errors' => [
        'request_timeout'                => 'Anfrage abgelaufen. Bitte versuche es erneut.',
        'request_failed'                 => 'Anfrage fehlgeschlagen: :message',
        'network_failed'                 => 'Netzwerkfehler. Bitte versuche es erneut.',
        'stream_unavailable'             => 'Streaming nicht verfügbar. Bitte versuche es erneut.',
        'generic_failed'                 => 'Entschuldigung, es ist ein Fehler bei der Verarbeitung deiner Anfrage aufgetreten.',
        'operation_failed'               => 'Operation fehlgeschlagen. Bitte versuche es erneut.',
        'no_data_found'                  => 'Keine Daten gefunden.',
        'form_config_missing'            => 'Formularkonfiguration fehlt. Bitte starte die Erstellung neu.',
        'product_name_required'          => 'Bitte gib einen Produktnamen ein.',
        'required_fields_missing'        => 'Bitte fülle alle erforderlichen Felder aus.',
        'write_config_missing'           => 'Schreibkonfiguration fehlt. Generiere die Optimierungsergebnisse erneut und versuche es nochmal.',
        'product_id_missing'             => 'Produkt-ID fehlt. Generiere die Optimierungsergebnisse erneut und versuche es nochmal.',
        'write_content_required'         => 'Wähle zuerst einen Kandidaten aus oder gib manuell Inhalt ein.',
        'history_scene_mismatch'         => 'Diese Konversation gehört zu einer anderen Szene und kann hier nicht wiederhergestellt werden.',
        'history_not_found'              => 'Konversation nicht gefunden oder gelöscht.',
        'history_forbidden'              => 'Du hast keinen Zugriff auf diese Konversation.',
        'history_unauthenticated'        => 'Sitzung abgelaufen. Aktualisiere die Seite und versuche es erneut.',
        'history_load_failed'            => 'Fehler beim Laden der Konversationshistorie. Bitte versuche es erneut.',
        'history_unknown_scene'          => 'Es konnte keine Szene für diese Konversation identifiziert werden.',
        'history_invalid_format'         => 'Ungültiges Konversationsdatenformat. Bitte versuche es erneut.',
        'load_scene_config_failed'       => 'Fehler beim Laden der Szenenkonfiguration',
        'load_history_failed'            => 'Fehler beim Laden des Verlaufs',
        'load_tools_failed'              => 'Fehler beim Laden der Werkzeuge',
        'load_settings_failed'           => 'Fehler beim Laden der Einstellungen',
        'save_settings_failed'           => 'Fehler beim Speichern der Einstellungen auf dem Server',
        'confirmation_pending_snippet'   => 'Ein Schreibvorgang wartet auf Bestätigung',
        'confirmation_not_found_snippet' => 'Keine gültige Bestätigungsaktion gefunden',
        'confirmation_expired_snippet'   => 'Die Bestätigung ist abgelaufen',
        'confirmation_retry_snippet'     => 'Bitte starte eine neue Anfrage',
    ],

    'empty' => [
        'raw_content'       => 'Kein Originalinhalt',
        'rich_text_hint'    => 'Originalinhalt besteht hauptsächlich aus Rich-Text und Bildern',
        'rich_text_badge'   => 'Rich-Text',
        'image_count'       => ':count Bild(er)',
        'view_raw_html'     => 'Roh-HTML anzeigen',
        'image_unavailable' => 'Bild nicht verfügbar',
        'image_load_failed' => 'Bild konnte nicht geladen werden',
        'no_content'        => 'Kein Inhalt',
        'address_fallback'  => 'Adresse :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => 'Produkt erstellen',
            'summary' => 'Fülle die Produktdetails aus und sende sie zur Erstellung.',
            'submit'  => 'Produkt erstellen',
            'fields'  => [
                'name'        => 'Produktname',
                'description' => 'Beschreibung',
                'price'       => 'Preis',
                'quantity'    => 'Bestand',
                'active'      => 'Sofort listen',
            ],
            'placeholders' => [
                'name'        => 'Produktname eingeben',
                'description' => 'Optional',
            ],
            'suffix' => [
                'price'    => 'CNY',
                'quantity' => 'Stk',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => 'Konversionsdaten für diese Woche sind nicht verfügbar.',
        'no_data'           => 'Keine Konversionsdaten für diese Woche.',
        'rate_prefix'       => 'Die Konversionsrate dieser Woche beträgt',
        'no_previous'       => ', es gibt keine Vergleichswoche.',
        'flat_prefix'       => 'Deine Konversionsrate bleibt im Vergleich zur Vorwoche stabil bei',
        'flat_suffix'       => '. Weiter so!',
        'up_prefix'         => 'Deine Konversionsrate ist um',
        'up_suffix'         => ' gegenüber der Vorwoche gestiegen. Gute Arbeit!',
        'down_prefix'       => 'Deine Konversionsrate ist um',
        'down_suffix'       => ' gegenüber der Vorwoche gefallen. Überlege, deinen Funnel zu optimieren.',
    ],
];
