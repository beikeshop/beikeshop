<?php

/**
 * Lang.php
 *
 * @copyright  2023 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2023-09-09 09:09:09
 * @modified   2023-09-08 07:19:33
 */

return [
    'order_success'                => 'Bestellung erfolgreich übermittelt',
    'order_update'                 => 'Aktualisierung des Bestellstatus',
    'order_success_info'           => 'Ihre Bestellung wurde erfolgreich übermittelt, das Folgende sind die Bestelldetails',
    'order_success'                => 'Ihre Bestellung wurde erfolgreich abgegeben',
    'not_oneself'                  => 'nicht persönliche Operationen können ignoriert werden. ',
    'customer_name'                => 'Sehr geehrter :name, hallo! ',
    'sincerely'                    => 'Mit freundlichen Grüßen',
    'team'                         => 'A-team.',
    'order_update_status'          => 'Der Status Ihrer Bestellung :number wird aktualisiert',
    'welcome_register'             => 'Willkommen zur Registrierung',
    'new_register'                 => 'Neue Benutzerregistrierung',
    'customer_name_line'           => 'Benutzername',
    'register_end'                 => 'Registrierung abschließen, bitte klicken Sie auf die Schaltfläche unten, um zum Einkaufszentrum zurückzukehren. ',
    'btn_buy_now'                  => 'jetzt kaufen',
    'retrieve_password_title'      => 'Passwort abrufen',
    'retrieve_password_text'       => 'Sie rufen Ihr Passwort ab, bitte klicken Sie auf die Schaltfläche unten, um den Vorgang abzuschließen. ',
    'retrieve_password_btn'        => 'Klicken Sie hier, um die E-Mail zu bestätigen',
    'rma_success'                  => 'RMA-Anfrage erfolgreich eingereicht',
    'rma_success_admin'            => 'Es wurde eine neue RMA-Serviceanfrage erstellt',
    'rma_update'                   => 'RMA-Status aktualisiert',
    'rma_update_status'            => 'Ihr RMA-Status wurde aktualisiert auf',
    'rma_customer_shipped_comment' => 'Kunde hat Rücksendungsinformationen übermittelt: :express_com / :express_no',
    'rma_shipped_admin'            => 'Kunde hat RMA-Rücksendung übermittelt',
    'rma_shipped_info'             => 'Versandinformationen von Kunde :name',
    'admin_name'                   => 'Sehr geehrter Administrator, hallo',
    'rma_product'                  => 'Produktinformationen',
    'new_order'                    => 'Neue Bestellung',
    'order_update_admin'           => 'Bestellnummer :number Status wird aktualisiert',

    // SendCloud Mail-Transport-Fehlermeldungen
    'sendcloud_invalid_message_type'         => 'Die Nachricht muss eine Instanz von Symfony\Component\Mime\Email sein',
    'sendcloud_send_failed'                  => 'SendCloud Mail-Versand fehlgeschlagen',
    'sendcloud_from_address_empty'           => 'SendCloud Absenderadresse darf nicht leer sein',
    'sendcloud_from_address_invalid'         => 'SendCloud Absenderadresse Format ist ungültig: :address',
    'sendcloud_example_domain_not_supported' => 'SendCloud unterstützt keine Beispiel-Domain-Adressen: :address. Bitte konfigurieren Sie eine echte Absender-E-Mail-Adresse in den Backend-Einstellungen.',
    'sendcloud_to_address_empty'             => 'SendCloud Empfängeradresse darf nicht leer sein',
    'sendcloud_to_address_invalid'           => 'SendCloud Empfängeradresse Format ist ungültig: :address',
    'sendcloud_api_call_failed'              => 'SendCloud API-Aufruf fehlgeschlagen',
    'sendcloud_api_error'                    => 'SendCloud Fehler [:status_code]: :message',
    'sendcloud_send_success'                 => 'SendCloud Mail erfolgreich gesendet',
];
