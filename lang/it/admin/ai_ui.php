<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * 插件扩展：plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *          或在 plugins/.../admin/ai.php 中返回 ['ui' => [...]]。
 */

return [
    'common' => [
        'home'        => 'Home',
        'yes'         => 'Sì',
        'no'          => 'No',
        'copy'        => 'Copia',
        'confirm'     => 'Conferma',
        'cancel'      => 'Annulla',
        'loading'     => 'Caricamento...',
        'processing'  => 'Elaborazione...',
        'field'       => 'Campo',
        'result'      => 'Risultato',
        'action'      => 'Azione',
        'empty_dash'  => '-',
        'no_data'     => 'Nessun dato',
        'confirmed'   => 'Confermato',
        'cancelled'   => 'Annullato',
        'submit'      => 'Invia',
        'no_desc'     => 'Nessuna descrizione',
        'optional'    => 'Opzionale',
    ],

    'aria' => [
        'drawer'           => 'Assistente AI',
        'show_menu'        => 'Mostra menu',
        'hide_menu'        => 'Nascondi menu',
        'new_chat'         => 'Nuova chat',
        'close'            => 'Chiudi',
        'close_preview'    => 'Chiudi anteprima',
        'open_assistant'   => 'Apri :name',
        'assistant_suffix' => 'Assistente Intelligente',
        'new_messages'     => 'Nuovi messaggi',
    ],

    'navigation' => [
        'groups' => [
            'feature' => 'Funzionalità',
            'system'  => 'Sistema',
        ],
        'dashboard' => [
            'title'       => 'Home',
            'description' => 'Area di lavoro AI',
        ],
        'chat' => [
            'title'       => 'Nuova chat',
            'description' => 'Inizia una nuova conversazione rapidamente',
        ],
        'orders' => [
            'title'       => 'Ordini',
            'description' => 'Carrello e gestione ordini',
        ],
        'customers' => [
            'title'       => 'Visioni cliente',
            'description' => 'Ricerca cliente e assistenza post-vendita',
        ],
        'products' => [
            'title'       => 'Prodotti',
            'description' => 'Manutenzione e magazzino prodotti',
        ],
        'tools' => [
            'title'       => 'Strumenti',
            'description' => 'Visualizza tutti gli strumenti disponibili',
        ],
        'history' => [
            'title'       => 'Cronologia',
            'description' => 'Visualizza conversazioni passate',
        ],
        'settings' => [
            'title'       => 'Impostazioni',
            'description' => 'Preferenze assistente AI',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => 'Home',
            'welcome' => 'Ciao! Sono l\'assistente AI di Beike. Posso aiutarti con ordini, clienti e prodotti. Dimmi cosa ti serve.',
        ],
        'chat' => [
            'title'   => 'Nuova chat',
            'welcome' => 'Ciao! Come posso aiutarti? Ad esempio: stato ordine, ricerca cliente o aggiornamenti prodotto.',
        ],
        'orders' => [
            'title'   => 'Ordini',
            'welcome' => 'Ciao! Sono il tuo assistente ordini. Posso cercare ordini, aggiornare lo stato e monitorare l\'avanzamento. Quale ordine dobbiamo gestire?',
        ],
        'customers' => [
            'title'   => 'Visioni cliente',
            'welcome' => 'Ciao! Sono il tuo assistente clienti. Posso cercare profili e gestire assistenza post-vendita o rimborsi. Quale cliente dobbiamo gestire?',
        ],
        'products' => [
            'title'   => 'Prodotti',
            'welcome' => 'Ciao! Sono il tuo assistente prodotti. Posso cercare, creare, aggiornare prodotti e controllare il magazzino. Quale prodotto dobbiamo gestire?',
        ],
        'default_welcome'     => 'Ciao! Come posso aiutarti?',
        'default_ready_title' => 'Assistente AI pronto',
        'default_ready_hint'  => 'Scrivi la tua domanda o scegli un\'azione rapida qui sotto',
    ],

    'agents' => [
        'admin'            => 'Assistente intelligente',
        'order-analysis'   => 'Analisi ordini',
        'customer-insight' => 'Visioni cliente',
        'product-catalog'  => 'Catalogo prodotti',
    ],

    'dashboard' => [
        'welcome_title'      => 'Come posso aiutarti<br><span class="highlight">oggi?</span>',
        'welcome_subtitle'   => 'Ordini, visioni cliente, controllo prodotti: tutto tramite conversazione naturale.',
        'search_placeholder' => 'Domanda qualsiasi cosa sul tuo negozio...',
        'insight_label'      => 'Visione',
        'cards'              => [
            'orders_process' => [
                'title'  => 'Gestione ordini',
                'desc'   => 'Visualizza ordini in attesa di oggi',
                'prompt' => 'Mostra ordini in attesa di oggi',
            ],
            'orders_analysis' => [
                'title'  => 'Analisi ordini',
                'desc'   => 'Visualizza tendenze ordini ultimi 7 giorni',
                'prompt' => 'Analizza tendenze ordini ultimi 7 giorni',
            ],
            'customers' => [
                'title'  => 'Visioni cliente',
                'desc'   => 'Visualizza clienti aggiunti di recente',
                'prompt' => 'Mostra clienti aggiunti di recente',
            ],
            'products' => [
                'title'  => 'Controllo prodotti',
                'desc'   => 'Visualizza prodotti con magazzino basso',
                'prompt' => 'Mostra prodotti con magazzino basso',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => 'Scrivi la tua domanda... (Shift+Enter per nuova riga)',
        'quick_prompts_label'       => 'Puoi chiedere come questo',
        'pending_confirmation_hint' => 'C\'è una conferma in attesa. Usa i pulsanti sopra o scrivi confirm/cancel.',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => 'Mostra dati vendite di oggi',
            'inventory-overview'  => 'Mostra avvisi magazzino basso',
            'customer-overview'   => 'Analizza comportamento cliente',
            'product-overview'    => 'Mostra prodotti più venduti',
        ],
        'products' => [
            'product-detail'           => 'Cerca un prodotto',
            'best-selling-products'    => 'Mostra prodotti più venduti',
            'inventory-alert-products' => 'Mostra prodotti con magazzino basso',
            'optimize-product-copy'    => 'Ottimizza titolo e punti vendita prodotto',
        ],
        'orders' => [
            'order-detail' => 'Cerca un ordine',
            'today-sales'  => 'Mostra statistiche vendite di oggi',
            'order-trend'  => 'Mostra tendenze ordini recenti',
            'ship-order'   => 'Contrassegna ordine come spedito',
        ],
        'customers' => [
            'customer-profile'         => 'Cerca profilo cliente',
            'top-customers'            => 'Mostra clienti principali',
            'recent-customer-behavior' => 'Mostra comportamento acquisto recente',
            'refund-request'           => 'Gestisci richiesta rimborso',
        ],
    ],

    'history' => [
        'clear_all'       => 'Cancella tutta la cronologia',
        'clearing'        => 'Cancellazione...',
        'empty'           => 'Nessuna cronologia conversazioni',
        'confirm_title'   => 'Conferma azione',
        'confirm_message' => 'Cancellare tutta la cronologia conversazioni? Non può essere annullato.',
        'clear_failed'    => 'Errore nella cancellazione della cronologia',
        'clear_retry'     => 'Errore nella cancellazione della cronologia. Riprova.',
    ],

    'settings' => [
        'response_style'      => 'Stile risposta',
        'response_style_desc' => 'Influisce sulla lunghezza e il dettaglio delle risposte solo per il tuo account, non per il modello sottostante.',
        'concise'             => 'Conciso',
        'concise_desc'        => 'Punti chiave prima, risposte veloci',
        'balanced'            => 'Equilibrato',
        'balanced_desc'       => 'Chiaro e completo, efficiente',
        'detailed'            => 'Dettagliato',
        'detailed_desc'       => 'Risposte espansive con esempi',
        'saved'               => 'Salvato',
        'save_failed'         => 'Salvataggio fallito',
    ],

    'tools' => [
        'empty' => 'Ancora nessuno strumento registrato',
    ],

    'confirmation' => [
        'title'                 => 'Azione in attesa di conferma',
        'subtitle'              => 'Verifica l\'azione qui sotto prima di eseguirla',
        'default_message'       => 'Questa azione richiede conferma.',
        'confirm_execute'       => 'Conferma',
        'pending_write'         => 'Scrittura in attesa',
        'write_summary'         => 'Conferma il contenuto finale da scrivere.',
        'value_label'           => 'Contenuto ottimizzato',
        'candidates_label'      => 'Candidati (seleziona uno)',
        'manual_input_label'    => 'Input manuale (preferito)',
        'manual_placeholder'    => 'Inserisci il contenuto finale da scrivere',
        'no_candidates'         => 'Nessun candidato disponibile',
        'form_title'            => 'Completa i dettagli',
        'apply_to_product'      => 'Applica al prodotto',
        'cancel_this'           => 'Annulla questa azione',
        'confirm_write_product' => 'Conferma prima di scrivere sul prodotto',
    ],

    'errors' => [
        'request_timeout'                => 'Richiesta scaduta. Riprova.',
        'request_failed'                 => 'Richiesta fallita: :message',
        'network_failed'                 => 'Errore di rete. Riprova.',
        'stream_unavailable'             => 'Streaming non disponibile. Riprova.',
        'generic_failed'                 => 'Spiacenti, si è verificato un errore durante l\'elaborazione della tua richiesta.',
        'operation_failed'               => 'Operazione fallita. Riprova.',
        'no_data_found'                  => 'Nessun dato trovato.',
        'form_config_missing'            => 'Configurazione modulo mancante. Ripristina la creazione.',
        'product_name_required'          => 'Inserisci un nome prodotto.',
        'required_fields_missing'        => 'Completa tutti i campi obbligatori.',
        'write_config_missing'           => 'Configurazione scrittura mancante. Rigenera i risultati di ottimizzazione e riprova.',
        'product_id_missing'             => 'ID prodotto mancante. Rigenera i risultati di ottimizzazione e riprova.',
        'write_content_required'         => 'Seleziona un candidato o inserisci contenuto manuale prima.',
        'history_scene_mismatch'         => 'Questa conversazione appartiene a un\'altra scena e non può essere ripristinata qui.',
        'history_not_found'              => 'Conversazione non trovata o eliminata.',
        'history_forbidden'              => 'Non hai accesso a questa conversazione.',
        'history_unauthenticated'        => 'Sessione scaduta. Ricarica la pagina e riprova.',
        'history_load_failed'            => 'Errore nel caricamento della cronologia conversazioni. Riprova.',
        'history_unknown_scene'          => 'Impossibile identificare la scena per questa conversazione.',
        'history_invalid_format'         => 'Formato dati conversazione non valido. Riprova.',
        'load_scene_config_failed'       => 'Errore nel caricamento della configurazione scena',
        'load_history_failed'            => 'Errore nel caricamento della cronologia',
        'load_tools_failed'              => 'Errore nel caricamento degli strumenti',
        'load_settings_failed'           => 'Errore nel caricamento delle impostazioni',
        'save_settings_failed'           => 'Errore nel salvataggio delle impostazioni sul server',
        'confirmation_pending_snippet'   => 'Operazione scrittura in attesa di conferma',
        'confirmation_not_found_snippet' => 'Nessuna azione di conferma valida trovata',
        'confirmation_expired_snippet'   => 'La conferma è scaduta',
        'confirmation_retry_snippet'     => 'Avvia una nuova richiesta',
    ],

    'empty' => [
        'raw_content'       => 'Nessun contenuto originale',
        'rich_text_hint'    => 'Il contenuto originale è principalmente testo formattato e immagini',
        'rich_text_badge'   => 'Testo formattato',
        'image_count'       => ':count immagine/i',
        'view_raw_html'     => 'Visualizza HTML raw',
        'image_unavailable' => 'Immagine non disponibile',
        'image_load_failed' => 'Caricamento immagine fallito',
        'no_content'        => 'Nessun contenuto',
        'address_fallback'  => 'Indirizzo :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => 'Crea Prodotto',
            'summary' => 'Completa i dettagli del prodotto e invia per creare.',
            'submit'  => 'Crea Prodotto',
            'fields'  => [
                'name'        => 'Nome prodotto',
                'description' => 'Descrizione',
                'price'       => 'Prezzo',
                'quantity'    => 'Quantità in magazzino',
                'active'      => 'Pubblica subito',
            ],
            'placeholders' => [
                'name'        => 'Inserisci nome prodotto',
                'description' => 'Opzionale',
            ],
            'suffix' => [
                'price'    => 'CNY',
                'quantity' => 'pcs',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => 'Dati di conversione per questa settimana non disponibili.',
        'no_data'           => 'Nessun dato di conversione per questa settimana.',
        'rate_prefix'       => 'Il tasso di conversione questa settimana è',
        'no_previous'       => ', senza settimana precedente per il confronto.',
        'flat_prefix'       => 'Il tuo tasso di conversione è stabile settimana su settimana a',
        'flat_suffix'       => '. Continua così!',
        'up_prefix'         => 'Il tuo tasso di conversione è aumentato di',
        'up_suffix'         => ' vs la scorsa settimana. Ottimo lavoro!',
        'down_prefix'       => 'Il tuo tasso di conversione è diminuito di',
        'down_suffix'       => ' vs la scorsa settimana. Considera di ottimizzare il tuo funnel.',
    ],
];
