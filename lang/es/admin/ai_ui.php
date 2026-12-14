<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * 插件扩展：plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *          或在 plugins/.../admin/ai.php 中返回 ['ui' => [...]]。
 */

return [
    'common' => [
        'home'        => 'Inicio',
        'yes'         => 'Sí',
        'no'          => 'No',
        'copy'        => 'Copiar',
        'confirm'     => 'Confirmar',
        'cancel'      => 'Cancelar',
        'loading'     => 'Cargando...',
        'processing'  => 'Procesando...',
        'field'       => 'Campo',
        'result'      => 'Resultado',
        'action'      => 'Acción',
        'empty_dash'  => '-',
        'no_data'     => 'Sin datos',
        'confirmed'   => 'Confirmado',
        'cancelled'   => 'Cancelado',
        'submit'      => 'Enviar',
        'no_desc'     => 'Sin descripción',
        'optional'    => 'Opcional',
    ],

    'aria' => [
        'drawer'           => 'Asistente AI',
        'show_menu'        => 'Mostrar menú',
        'hide_menu'        => 'Ocultar menú',
        'new_chat'         => 'Nuevo chat',
        'close'            => 'Cerrar',
        'close_preview'    => 'Cerrar vista previa',
        'open_assistant'   => 'Abrir :name',
        'assistant_suffix' => 'Asistente Inteligente',
        'new_messages'     => 'Nuevos mensajes',
    ],

    'navigation' => [
        'groups' => [
            'feature' => 'Características',
            'system'  => 'Sistema',
        ],
        'dashboard' => [
            'title'       => 'Inicio',
            'description' => 'Espacio de trabajo AI',
        ],
        'chat' => [
            'title'       => 'Nuevo chat',
            'description' => 'Iniciar una nueva conversación rápidamente',
        ],
        'orders' => [
            'title'       => 'Pedidos',
            'description' => 'Carrito y gestión de pedidos',
        ],
        'customers' => [
            'title'       => 'Información de clientes',
            'description' => 'Búsqueda de clientes y postventa',
        ],
        'products' => [
            'title'       => 'Productos',
            'description' => 'Mantenimiento y stock de productos',
        ],
        'tools' => [
            'title'       => 'Herramientas',
            'description' => 'Ver todas las herramientas disponibles',
        ],
        'history' => [
            'title'       => 'Historial',
            'description' => 'Ver conversaciones pasadas',
        ],
        'settings' => [
            'title'       => 'Configuración',
            'description' => 'Preferencias del asistente AI',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => 'Inicio',
            'welcome' => '¡Hola! Soy el asistente AI de Beike. Puedo ayudarte con pedidos, clientes y productos. Cuéntame qué necesitas.',
        ],
        'chat' => [
            'title'   => 'Nuevo chat',
            'welcome' => '¡Hola! ¿Cómo puedo ayudarte? Por ejemplo: estado del pedido, búsqueda de cliente o actualizaciones de productos.',
        ],
        'orders' => [
            'title'   => 'Pedidos',
            'welcome' => '¡Hola! Soy tu asistente de pedidos. Puedo buscar pedidos, actualizar estado y seguir el progreso. ¿Qué pedido debemos manejar?',
        ],
        'customers' => [
            'title'   => 'Información de clientes',
            'welcome' => '¡Hola! Soy tu asistente de clientes. Puedo buscar perfiles y manejar postventa o reembolsos. ¿Qué cliente debemos manejar?',
        ],
        'products' => [
            'title'   => 'Productos',
            'welcome' => '¡Hola! Soy tu asistente de productos. Puedo buscar, crear, actualizar productos y verificar stock. ¿Qué producto debemos manejar?',
        ],
        'default_welcome'     => '¡Hola! ¿Cómo puedo ayudarte?',
        'default_ready_title' => 'Asistente AI está listo',
        'default_ready_hint'  => 'Escribe tu pregunta o elige una acción rápida abajo',
    ],

    'agents' => [
        'admin'            => 'Asistente inteligente',
        'order-analysis'   => 'Análisis de pedidos',
        'customer-insight' => 'Información de clientes',
        'product-catalog'  => 'Catálogo de productos',
    ],

    'dashboard' => [
        'welcome_title'      => '¿Qué puedo ayudarte<br><span class="highlight">hoy?</span>',
        'welcome_subtitle'   => 'Pedidos, información de clientes, comprobación de productos: todo mediante conversación natural.',
        'search_placeholder' => 'Pregunta cualquier cosa sobre tu tienda...',
        'insight_label'      => 'Información',
        'cards'              => [
            'orders_process' => [
                'title'  => 'Manejo de pedidos',
                'desc'   => 'Ver pedidos pendientes de hoy',
                'prompt' => 'Mostrar pedidos pendientes de hoy',
            ],
            'orders_analysis' => [
                'title'  => 'Análisis de pedidos',
                'desc'   => 'Ver tendencias de pedidos de los últimos 7 días',
                'prompt' => 'Analizar tendencias de pedidos de los últimos 7 días',
            ],
            'customers' => [
                'title'  => 'Información de clientes',
                'desc'   => 'Ver clientes recientemente agregados',
                'prompt' => 'Mostrar clientes recientemente agregados',
            ],
            'products' => [
                'title'  => 'Comprobación de productos',
                'desc'   => 'Ver productos con stock bajo',
                'prompt' => 'Mostrar productos con stock bajo',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => 'Escribe tu pregunta... (Mayús+Intro para nueva línea)',
        'quick_prompts_label'       => 'Puedes preguntar así',
        'pending_confirmation_hint' => 'Hay una confirmación pendiente. Usa los botones de arriba o escribe confirm/cancel.',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => 'Mostrar datos de ventas de hoy',
            'inventory-overview'  => 'Mostrar alertas de stock bajo',
            'customer-overview'   => 'Analizar comportamiento de clientes',
            'product-overview'    => 'Mostrar productos más vendidos',
        ],
        'products' => [
            'product-detail'           => 'Buscar un producto',
            'best-selling-products'    => 'Mostrar productos más vendidos',
            'inventory-alert-products' => 'Mostrar productos con stock bajo',
            'optimize-product-copy'    => 'Optimizar título y puntos de venta del producto',
        ],
        'orders' => [
            'order-detail' => 'Buscar un pedido',
            'today-sales'  => 'Mostrar estadísticas de ventas de hoy',
            'order-trend'  => 'Mostrar tendencias recientes de pedidos',
            'ship-order'   => 'Marcar un pedido como enviado',
        ],
        'customers' => [
            'customer-profile'         => 'Buscar perfil de cliente',
            'top-customers'            => 'Mostrar clientes principales',
            'recent-customer-behavior' => 'Mostrar comportamiento de compra reciente',
            'refund-request'           => 'Procesar solicitud de reembolso',
        ],
    ],

    'history' => [
        'clear_all'       => 'Borrar todo el historial',
        'clearing'        => 'Borrando...',
        'empty'           => 'Aún no hay historial de conversaciones',
        'confirm_title'   => 'Confirmar acción',
        'confirm_message' => '¿Borrar todo el historial de conversaciones? No se puede deshacer.',
        'clear_failed'    => 'Error al borrar el historial',
        'clear_retry'     => 'Error al borrar el historial. Por favor, inténtalo de nuevo.',
    ],

    'settings' => [
        'response_style'      => 'Estilo de respuesta',
        'response_style_desc' => 'Afecta la longitud y detalle de las respuestas solo para tu cuenta, no para el modelo subyacente.',
        'concise'             => 'Conciso',
        'concise_desc'        => 'Puntos clave primero, respuestas rápidas',
        'balanced'            => 'Equilibrado',
        'balanced_desc'       => 'Claro y completo, eficiente',
        'detailed'            => 'Detallado',
        'detailed_desc'       => 'Respuestas expandidas con ejemplos',
        'saved'               => 'Guardado',
        'save_failed'         => 'Error al guardar',
    ],

    'tools' => [
        'empty' => 'Aún no hay herramientas registradas',
    ],

    'confirmation' => [
        'title'                 => 'Acción pendiente de confirmación',
        'subtitle'              => 'Revisa la acción antes de ejecutarla',
        'default_message'       => 'Esta acción requiere confirmación.',
        'confirm_execute'       => 'Confirmar',
        'pending_write'         => 'Escritura pendiente',
        'write_summary'         => 'Confirma el contenido final para escribir.',
        'value_label'           => 'Contenido optimizado',
        'candidates_label'      => 'Candidatos (selecciona uno)',
        'manual_input_label'    => 'Entrada manual (preferida)',
        'manual_placeholder'    => 'Escribe el contenido final para escribir',
        'no_candidates'         => 'No hay candidatos disponibles',
        'form_title'            => 'Rellena los detalles',
        'apply_to_product'      => 'Aplicar al producto',
        'cancel_this'           => 'Cancelar esta acción',
        'confirm_write_product' => 'Confirmar antes de escribir en el producto',
    ],

    'errors' => [
        'request_timeout'                => 'La solicitud expiró. Por favor, inténtalo de nuevo.',
        'request_failed'                 => 'Solicitud fallida: :message',
        'network_failed'                 => 'Error de red. Por favor, inténtalo de nuevo.',
        'stream_unavailable'             => 'Streaming no disponible. Por favor, inténtalo de nuevo.',
        'generic_failed'                 => 'Lo siento, ocurrió un error al procesar tu solicitud.',
        'operation_failed'               => 'Operación fallida. Por favor, inténtalo de nuevo.',
        'no_data_found'                  => 'No se encontraron datos.',
        'form_config_missing'            => 'Falta la configuración del formulario. Por favor, inicia la creación de nuevo.',
        'product_name_required'          => 'Por favor, introduce un nombre de producto.',
        'required_fields_missing'        => 'Por favor, rellena todos los campos obligatorios.',
        'write_config_missing'           => 'Falta la configuración de escritura. Regenera los resultados de optimización e inténtalo de nuevo.',
        'product_id_missing'             => 'Falta el ID del producto. Regenera los resultados de optimización e inténtalo de nuevo.',
        'write_content_required'         => 'Selecciona un candidato o introduce contenido manual primero.',
        'history_scene_mismatch'         => 'Esta conversación pertenece a otra escena y no se puede restaurar aquí.',
        'history_not_found'              => 'Conversación no encontrada o eliminada.',
        'history_forbidden'              => 'No tienes acceso a esta conversación.',
        'history_unauthenticated'        => 'Sesión expirada. Actualiza la página e inténtalo de nuevo.',
        'history_load_failed'            => 'Error al cargar el historial de conversaciones. Por favor, inténtalo de nuevo.',
        'history_unknown_scene'          => 'No se puede identificar la escena para esta conversación.',
        'history_invalid_format'         => 'Formato de datos de conversación no válido. Por favor, inténtalo de nuevo.',
        'load_scene_config_failed'       => 'Error al cargar la configuración de escena',
        'load_history_failed'            => 'Error al cargar el historial',
        'load_tools_failed'              => 'Error al cargar las herramientas',
        'load_settings_failed'           => 'Error al cargar las configuraciones',
        'save_settings_failed'           => 'Error al guardar configuraciones en el servidor',
        'confirmation_pending_snippet'   => 'Una operación de escritura está pendiente de confirmación',
        'confirmation_not_found_snippet' => 'No se encontró ninguna acción de confirmación válida',
        'confirmation_expired_snippet'   => 'La confirmación ha expirado',
        'confirmation_retry_snippet'     => 'Por favor, inicia una nueva solicitud',
    ],

    'empty' => [
        'raw_content'       => 'Sin contenido original',
        'rich_text_hint'    => 'El contenido original es principalmente texto enriquecido e imágenes',
        'rich_text_badge'   => 'Texto enriquecido',
        'image_count'       => ':count imagen(es)',
        'view_raw_html'     => 'Ver HTML crudo',
        'image_unavailable' => 'Imagen no disponible',
        'image_load_failed' => 'Error al cargar la imagen',
        'no_content'        => 'Sin contenido',
        'address_fallback'  => 'Dirección :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => 'Crear Producto',
            'summary' => 'Rellena los detalles del producto y envía para crear.',
            'submit'  => 'Crear Producto',
            'fields'  => [
                'name'        => 'Nombre del producto',
                'description' => 'Descripción',
                'price'       => 'Precio',
                'quantity'    => 'Cantidad en stock',
                'active'      => 'Listar inmediatamente',
            ],
            'placeholders' => [
                'name'        => 'Introduce el nombre del producto',
                'description' => 'Opcional',
            ],
            'suffix' => [
                'price'    => 'CNY',
                'quantity' => 'pcs',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => 'Los datos de conversión de esta semana no están disponibles.',
        'no_data'           => 'No hay datos de conversión para esta semana.',
        'rate_prefix'       => 'La tasa de conversión de esta semana es',
        'no_previous'       => ', sin semana anterior para comparar.',
        'flat_prefix'       => 'Tu tasa de conversión se mantiene estable semana tras semana en',
        'flat_suffix'       => '. ¡Sigue así!',
        'up_prefix'         => 'Tu tasa de conversión ha subido',
        'up_suffix'         => ' vs la semana pasada. ¡Bu trabajo!',
        'down_prefix'       => 'Tu tasa de conversión ha bajado',
        'down_suffix'       => ' vs la semana pasada. Considera optimizar tu embudo.',
    ],
];
