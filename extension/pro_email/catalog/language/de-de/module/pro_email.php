<?php
// common
$_['text_hello'] = 'Sehr geehrter Kunde,';
$_['text_hello_customer'] = 'Hi {firstname},';
$_['text_account_btn'] = 'Mein Konto';
$_['text_affiliate_btn'] = 'Mein Partnerkonto';
$_['text_goodbye'] = 'Mit freundlichen Grüßen, <br/> Team {store_name}';

// customer.register
$_['subject_customer.register'] = '{store_name} - Vielen Dank für die Registrierung';
$_['text_customer_welcome'] = 'Willkommen und vielen Dank, dass Sie sich bei {store_name} registriert haben!';
$_['text_account_created'] = 'Ihr Konto wurde erstellt und Sie können sich mit Ihrer E-Mail-Adresse und Ihrem Passwort anmelden, indem Sie unsere Website besuchen:';
$_['text_account_approval'] = 'Ihr Konto muss genehmigt werden, bevor Sie sich anmelden können. Nach der Bestätigung können Sie sich mit Ihrer E-Mail-Adresse und Ihrem Passwort auf unserer Website anmelden:';
$_['text_account_services'] = 'Nach der Anmeldung können Sie auf andere Dienste zugreifen, einschließlich der Überprüfung früherer Bestellungen, Drucken von Rechnungen und Bearbeiten Ihrer Kontoinformationen.';
$_['text_login'] = 'Login: <b> {email} </b>';
$_['text_password'] = 'Passwort: <b> {password} </b>';

// customer.forgotten
$_['subject_customer.forgotten'] = '{store_name} - Neues Passwort';
// 2.2
$_['text_password_reset'] = 'Ein neues Kennwort wurde für das {store_name} -Kundenkonto angefordert.';
$_['text_reset_link'] = 'Um Ihr Passwort zurückzusetzen, klicken Sie auf die Schaltfläche unten:';
$_['text_reset_btn'] = 'Passwort zurücksetzen';
$_['text_ip'] = 'Die für diese Anfrage verwendete IP-Adresse lautete: {ip}';
// 1.5 - 2.1
$_['text_password_lost'] = 'Passwort vergessen? Kein Problem, hier ist ein brandneues für Sie:';
$_['text_new_password'] = 'Passwort: <b> {password} </b>';

// customer.approve
$_['subject_customer.approve'] = '{store_name} - Ihr Konto wurde aktiviert!';
$_['text_approve_welcome'] = 'Willkommen und vielen Dank, dass Sie sich bei {store_name} registriert haben!';
$_['text_account_approved'] = 'Ihr Konto wurde erstellt und Sie können sich mit Ihrer E-Mail-Adresse und Ihrem Passwort anmelden, indem Sie unsere Website oder die folgende URL besuchen:';

// customer.deny affiliate.deny
$_['subject_affiliate.deny'] = '{store_name} - Ihr Partnerkonto wurde abgelehnt!';
$_['subject_customer.deny'] = '{store_name} - Ihr Konto wurde abgelehnt!';
$_['text_account_denied'] = 'Ihre Anfrage wurde leider abgelehnt. Für weitere Informationen wenden Sie sich bitte an den Geschäftsinhaber.';

// customer.transaction
$_['subject_customer.credit'] = '{store_name} - Kontoguthaben';
$_['text_credit_received'] = 'Sie haben {amount} Guthaben erhalten!';
$_['text_credit_total'] = 'Ihr Gesamtkreditbetrag ist jetzt {total}.';
$_['text_credit_info'] = 'Ihr Konto wird automatisch von Ihrem nächsten Einkauf abgezogen.';

// customer.reward
$_['subject_customer.reward'] = '{store_name} - Bonuspunkte';
$_['text_reward_received'] = 'Sie haben {amount} Reward-Punkte erhalten!';
$_['text_reward_total'] = 'Ihre Gesamtanzahl an Bonuspunkten beträgt jetzt {total}.';

// customer.voucher
$_['subject_customer.voucher'] = 'Sie haben einen Geschenkgutschein von {from} erhalten.';
$_['text_voucher_greeting'] = 'Glückwunsch, Sie haben einen Geschenkgutschein im Wert von <b> {from} </b> erhalten';
$_['text_voucher_from'] = 'Dieses Geschenkgutschein wurde Ihnen von <b> {from} </b> gesendet.';
$_['text_voucher_message'] = 'Mit einer Nachricht: <br/> {message}';
$_['text_voucher_code'] = '<b> Einlösungscode: </b> <b> {code} </b>';
$_['text_voucher_redeem'] = 'Um diesen Geschenkgutschein einzulösen, notieren Sie sich den Einlösungscode. Klicken Sie dann auf den untenstehenden Link und kaufen Sie das Produkt, für das Sie diesen Geschenkgutschein verwenden möchten. Sie können den Gutscheincode auf der Warenkorbseite eingeben, bevor Sie auf "Auschecken" klicken.';

// affiliate.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} - Neues Passwort';

// affiliate.register
$_['subject_affiliate.register'] = '{store_name} - Partnerprogramm';
$_['text_affiliate_welcome'] = 'Vielen Dank, dass Sie am Affiliate-Programm {store_name} teilgenommen haben!';
$_['text_affiliate_services'] = 'Nach der Anmeldung können Sie Tracking-Codes generieren, Provisionszahlungen verfolgen und Ihre Kontoinformationen bearbeiten.';

// affiliate.approve
$_['subject_affiliate.approve'] = '{store_name} - Ihr Partnerkonto wurde aktiviert!';
$_['text_affiliate_approve_welcome'] = 'Willkommen und vielen Dank, dass Sie sich bei {store_name} registriert haben!';
$_['text_affiliate_approved'] = 'Ihr Partnerkonto wurde nun erstellt und Sie können sich mit Ihrer E-Mail-Adresse und Ihrem Passwort anmelden, indem Sie unsere Website besuchen:';

// affiliate.transaction
$_['subject_affiliate.transaction'] = '{store_name} - Partnerkommission';
$_['text_transaction_received'] = 'Sie haben {amount} Provision erhalten!';
$_['text_transaction_total'] = 'Ihre Gesamtsumme der Provision beträgt jetzt {total}.';

// order.update
$_['subject_order.update'] = '{store_name} - Bestellaktualisierung {order_id}';
$_['text_update_status'] = 'Ihre Bestellung <b>#{order_id} </b> wurde auf den folgenden Status aktualisiert: <b> {order_status} </b>';
$_['text_update_comment'] = 'Die Kommentare zu Ihrer Bestellung sind:';

// Rückgabe der Bestellung
$_['subject_order.return'] = '{store_name} - Update zurückgeben {return_id}';
$_['text_return_status'] = 'Ihre Rückkehr <b> # {return_id} </b> wurde auf den folgenden Status aktualisiert: <b> {order_status} </b>';

// order.confirm
$_['subject_order.confirm'] = '{store_name} - Order {order_id}';
$_['text_order_confirm'] = 'Vielen Dank für Ihr Interesse an {store_name} -Produkten. Ihre Bestellung ist eingegangen und wird bearbeitet, sobald die Zahlung bestätigt wurde.';
$_['text_order_link'] = 'Um Ihre Bestellung anzuzeigen, klicken Sie auf den untenstehenden Link:';
$_['text_order_btn'] = 'Meine Bestellung';
$_['text_download_btn'] = 'Meine Downloads';
$_['text_no_order_status'] = 'Status nicht definiert';

// sale.contact
$_['subject_sale.contact'] = '';

// admin.information.contact
$_['subject_admin.information.contact'] = 'Anfrage - {enquiry_name}';
$_['text_new_enquiry'] = 'Sie haben eine neue Anfrage erhalten.';
$_['text_name'] = '<b> Name: </b> {enquiry_name}';
$_['text_mail'] = '<b> E-Mail: </b> {enquiry_mail}';
$_['text_message'] = '<b> Nachricht: </b> <br/> {enquiry_message}';

// admin.order.confirm
$_['subject_admin.order.confirm'] = '{store_name} - Order {order_id}';
$_['text_order_received'] = 'Sie haben eine Bestellung erhalten.';
$_['text_order_status'] = 'Bestellstatus: <b> {order_status} </b>';

// admin.customer.register
$_['subject_admin.customer.register'] = 'Neuer Kunde';
$_['text_customer_signup'] = 'Ein neuer Kunde hat sich angemeldet:';
$_['text_customer_info'] = '<table> <tr> <td style = "width: 43%"> Website: </td> <td> <b> {store_url} </b> </td> </tr> <tr> <td> Kundengruppe: & nbsp; </td> <td> <b> {customer_group} </b> </td> </tr> <tr> <td> Vorname: </td> <td> <b> {firstname} </b> </td> </tr> <tr> <td> Nachname: </td> <td> <b> {lastname} </b> </td> </tr> <tr> <td> E-Mail: </td> <td> <b> {email} </b> </td> </tr> <tr> <td> Telefon : </td> <td> <b> {telephone} </b> </td> </tr> </table>';

// admin.affiliate.register
$_['subject_admin.affiliate.register'] = 'Neue Filiale';
$_['text_affiliate_signup'] = 'Ein neuer Partner hat sich angemeldet:';
$_['text_affiliate_info'] = '<table> <tr> <td style = "width: 43%"> Store: </td> <td> <b> {store_url} </b> </td> </tr> <tr> <td> Vorname: </td> <td> <b> {firstname} </b> </td> </tr> <tr> <td> Nachname: </td> <td> <b> {lastname} </b> </td> </tr> <tr> <td> Firma: </td> <td> <b> {company} </b> </td> </tr> <tr> <td> Website: </td> <td> <b> {website} </b> </td> </tr> <tr> <td> E-Mail: </td > <td> <b> {email} </b> </td> </tr> <tr> <td> Telefon: </td> <td> <b> {telephone} </b> </td > </tr> </table>';

# Module #
// produkt werben
$_['product_ad_latest'] = 'Schauen Sie sich unsere neuesten Produkte an';
$_['product_ad_featured'] = 'Sehen Sie sich unsere vorgestellten Produkte an';
$_['product_ad_special'] = 'Sonderangebot';
$_['product_ad_bestseller'] = 'Schauen Sie sich unsere meistverkauften Produkte an';

// Invoice
$_['date_format']			= 'd.m.Y'; // check other formats here: http://php.net/strftime, for example use '%B %d, %Y' for 'January 1, 2016'
$_['direction'] = 'ltr';
$_['decimal_point'] = ',';
$_['thousand_point'] = '';
$_['text_invoice']				= 'Rechnung';
$_['text_proformat']			= 'Proforma rechnung';
$_['text_packingslip']			= 'Lieferschein';
$_['text_store_vat']			= 'USt-id:';
$_['text_store_company']	= 'Handelskammer-ID:';
$_['text_url']						= 'URL:';
$_['text_company_id']		= 'Handelskammer-ID:';
$_['text_tax_id']				= 'USt-id:';
$_['text_order_detail']		= 'Bestelldetails';
$_['text_invoice_no']			= 'Rechnung Nr.:';
$_['text_order_id']				= 'Bestell-Nr.:';
$_['text_status']					= 'Status:';
$_['text_date_added']		= 'Datum hinzugefügt:';
$_['text_date_due']			= 'Fälligkeitsdatum:';
$_['text_customer']			= 'Kunde:';
$_['text_customer_id']        = 'Kunden-ID:';
$_['text_shipping_address'] = 'Lieferadresse:';
$_['text_shipping_method']	= 'Versandart:';
$_['text_payment_address']= 'Zahlungsadresse';
$_['text_payment_method'] = 'Zahlungsmethode:';
$_['text_products']				= 'Produkte:';
$_['text_total']					= 'Gesamt:';
$_['text_instruction']			= 'Anweisungen';
$_['text_customer_comment'] = 'Kundenkommentar';
$_['text_email']					= 'E-Mail:';
$_['text_telephone']			= 'Telefon:';
$_['text_fax']						= 'Fax:';
$_['text_download_link'] = 'Klicken Sie auf den folgenden Link, um Ihre Downloads anzuzeigen:';

// Column
$_['column_image'] = '';
$_['column_product'] = 'Produktname';
$_['column_product_id'] = 'Produkt ID';
$_['column_model'] = 'Modell';
$_['column_manufacturer'] = 'Manufacturer';
$_['column_description'] = 'Beschreibung';
$_['column_mpn'] = 'MPN';
$_['column_isbn'] = 'ISBN';
$_['column_location'] = 'Lage';
$_['column_sku'] = 'SKU';
$_['column_upc'] = 'UPC';
$_['column_ean'] ='EAN';
$_['column_expected'] = 'Nachbestellt(Erwartet)';
$_['column_weight'] = 'Weight';
$_['column_quantity'] = 'Menge';
$_['column_slip_qty'] = 'Menge bestellt';
$_['column_qty_check'] = 'Menge ausgeliefert';
$_['column_price'] = 'Preis ex. steuer';
$_['column_price_tax'] = 'Preis';
$_['column_special_percent'] = 'Rabatt';
$_['column_tax'] = 'Steuer';
$_['column_tax_total'] = 'Steuer (gesamt)';
$_['column_tax_rate'] = 'Steuersatz';
$_['column_total'] = 'Gesamt ex. steuer';
$_['column_total_tax'] = 'Gesamt';
?>