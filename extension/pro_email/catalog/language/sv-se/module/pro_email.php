<?php
// common
$_['text_hello'] = 'Kära kund,';
$_['text_hello_customer'] = 'Hej {firstname},';
$_['text_account_btn'] = 'Mitt konto';
$_['text_affiliate_btn'] = 'Mitt affiliate konto';
$_['text_goodbye'] = 'Vänliga hälsningar,<br/>{store_name} team';

// customer.register
$_['subject_customer.register'] = '{store_name} - Tack för din registrering';
$_['text_customer_welcome'] = 'Välkommen och tack för din registrering hos oss på {store_name}!';
$_['text_account_created'] = 'Ditt konto har nu skapats och du kan logga in med hjälp av din e-postadress och lösenord via vår hemsida:';
$_['text_account_approval'] = 'Ditt konto måste godkännas innan du kan logga in. När ditt konto har godkänts kan du logga in med hjälp av din e-postadress och lösenord via vår hemsida:';
$_['text_account_services'] = 'När du loggat in kan du se din orderhistorik och kan ändra dina person- och adressuppgifter.';
$_['text_login'] = 'Login: <b>{email}</b>';
$_['text_password'] = 'Lösenord: <b>{password}</b>';

// customer.forgotten
$_['subject_customer.forgotten'] = '{store_name} - Nytt lösenord';
// 2.2
$_['text_password_reset'] = 'Ett nytt lösenord begärdes från {store_name}';
$_['text_reset_link'] = 'För att skapa nytt lösenord klicka på linken nedan:';
$_['text_reset_btn'] = 'Återställ mitt lösenord';
$_['text_ip'] = 'IP-adressen som användes var: {ip}';
// 1.5 - 2.1
$_['text_password_lost'] = 'Glömt ditt lösenord? Inga problem, här har du ett nytt:';
$_['text_new_password'] = 'Lösenord: <b>{password}</b>';

// customer.approve
$_['subject_customer.approve'] = '{store_name} - Ditt konto har aktiverats!';
$_['text_approve_welcome'] = 'Välkommen och tack för din registrering hos oss på {store_name}!';
$_['text_account_approved'] = 'Ditt konto har nu skapats och du kan logga in med hjälp av din e-postadress och lösenord via vår hemsida eller genom att klicka på följande länk:';

// customer.deny affiliate.deny
$_['subject_affiliate.deny'] = '{store_name} - Ditt Affiliate konto har ej blivit godkänt!';
$_['subject_customer.deny'] = '{store_name} - Ditt konto har ej blivit godkänt!';
$_['text_account_denied']  = 'Tyvärr har du ej blivit godkänd i vårt system. För mer information kan du kontakta oss.';

// customer.transaction
$_['subject_customer.credit'] = '{store_name} - Kontokredit';
$_['text_credit_received'] = 'Du har mottagit {amount} i kredit!';
$_['text_credit_total'] = 'Din totala kredit är nu {total}.';
$_['text_credit_info'] = 'Din kontokredit blir automatiskt avdragen vid din nästa beställning.';

// customer.reward
$_['subject_customer.reward'] = '{store_name} - Bonuspoäng';
$_['text_reward_received'] = 'Du har mottagit {amount} Bonuspoäng!';
$_['text_reward_total'] = 'Dina totala bonuspoäng är nu {total}.';

// customer.voucher
$_['subject_customer.voucher'] = 'Du har fått ett presentkort från {from}';
$_['text_voucher_greeting'] = 'Grattis! Du har fått ett presentkort med ett värde av <b>{amount}</b>';
$_['text_voucher_from'] = 'Detta presentkort har skickats till dig från <b>{from}</b>';
$_['text_voucher_message'] = 'med följande meddelande:<br/>{message}';
$_['text_voucher_code'] = '<b>Presentkortskoden:</b> <b>{code}</b>';
$_['text_voucher_redeem'] = 'För att utnyttja detta presentkort, anteckna presentkortskoden. Klicka därefter på länken nedan och välj den produkt du vill använda presentkortet för. Ange presentkortskoden i varukorgen innan du klickar på "Till kassan".';

// affiliate.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} - Nytt lösenord';

// affiliate.register
$_['subject_affiliate.register'] = '{store_name} - Affiliateprogram';
$_['text_affiliate_welcome'] = 'Tack för din registrering som Affiliate hos {store_name}!';
$_['text_affiliate_services'] = 'Genom att logga in kan du generera spårningkoder, se dina provisioner och ändra dina kontouppgifter.';

// affiliate.approve
$_['subject_affiliate.approve'] = '{store_name} - Ditt Affiliate konto är nu aktiverat!';
$_['text_affiliate_approve_welcome'] = 'Välkommen och tack för att du registrerade dig hos {store_name}!';
$_['text_affiliate_approved'] = 'Ditt konto är nu skapat och du kan logga in med din epostadress och lösenord genom att besöka vår hemsida:';

// affiliate.transaction
$_['subject_affiliate.transaction'] = '{store_name} - Affiliate provision';
$_['text_transaction_received'] = 'Du har mottagit {amount} i provision!';
$_['text_transaction_total'] = 'Din totala provision är nu {total}.';

// order.update
$_['subject_order.update'] = '{store_name} - Order uppdatering {order_id}';
$_['text_update_status'] = 'Din order <b>#{order_id}</b> har uppdaterats till följande status: <b>{order_status}</b>';
$_['text_update_comment'] = 'Kommentarer för din order:';

// order.return
$_['subject_order.return'] = '{store_name} - Retur uppdatering {return_id}';
$_['text_return_status'] = 'Din retur <b>#{return_id}</b> har uppdaterats till följande status: <b>{order_status}</b>';

// order.confirm
$_['subject_order.confirm'] = '{store_name} - Order {order_id}';
$_['text_order_confirm'] = 'Tack för ert intresse för {store_name} produkter. Vi tackar för din beställning och återkommer så fort den är behandlad.';
$_['text_order_link'] = 'För att visa din order klicka på länken nedan:';
$_['text_order_btn'] = 'Min beställning';
$_['text_download_btn'] = 'Mina nedladdningar';
$_['text_no_order_status'] = 'Beställd';

// sale.contact
$_['subject_sale.contact'] = '';

// admin.information.contact
$_['subject_admin.information.contact'] = 'Meddelande - {enquiry_name}';
$_['text_new_enquiry'] = 'Du har mottagit ett nytt meddelande.';
$_['text_name'] = '<b>Namn:</b> {enquiry_name}';
$_['text_mail'] = '<b>Email:</b> {enquiry_mail}';
$_['text_message'] = '<b>Meddelande:</b><br/>{enquiry_message}';

// admin.order.confirm
$_['subject_admin.order.confirm'] = '{store_name} - Order {order_id}';
$_['text_order_received'] = 'Du har mottagit en order.';
$_['text_order_status'] = 'Order Status: <b>{order_status}</b>';

// admin.customer.register
$_['subject_admin.customer.register'] = 'Ny kund';
$_['text_customer_signup'] = 'En ny kund har registrerats:';
$_['text_customer_info'] = '<table><tr><td style="width:43%">Hemsida:</td><td><b>{store_url}</b></td></tr><tr><td>Kundgrupp:&nbsp;</td><td><b>{customer_group}</b></td></tr><tr><td>Förnamn:</td><td><b>{firstname}</b></td></tr><tr><td>Efternamn:</td><td><b>{lastname}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefon:</td><td><b>{telephone}</b></td></tr></table>';

// admin.affiliate.register
$_['subject_admin.affiliate.register'] = 'Ny affiliate';
$_['text_affiliate_signup'] = 'En ny affiliate har registrerats:';
$_['text_affiliate_info'] = '<table><tr><td style="width:43%">Store:</td><td><b>{store_url}</b></td></tr><tr><td>Förnamn:</td><td><b>{firstname}</b></td></tr><tr><td>Efternamn:</td><td><b>{lastname}</b></td></tr><tr><td>Företag:</td><td><b>{company}</b></td></tr><tr><td>Hemsida:</td><td><b>{website}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefon:</td><td><b>{telephone}</b></td></tr></table>';

# Modules #
// product advertise
$_['product_ad_latest'] = 'Se våra senaste artiklar';
$_['product_ad_featured'] = 'Se våra utvalda artiklar';

// Invoice
$_['date_format'] = 'd/m/Y';
$_['direction'] = 'ltr';
$_['decimal_point'] = '.';
$_['thousand_point'] = ',';
$_['text_invoice'] = 'Faktura';
$_['text_proformat'] = 'Proforma invoice';
$_['text_packingslip'] = 'Packlista';
$_['text_store_vat'] = 'Org.nr:';
$_['text_store_company'] = 'Company ID:';
$_['text_url'] = 'URL:';
$_['text_company_id'] = 'Company ID:';
$_['text_tax_id'] = 'VAT ID:';
$_['text_order_detail'] = 'Orderinformation';
$_['text_invoice_no'] = 'Fakturanr.:';
$_['text_order_id'] = 'Order ID:';
$_['text_status'] = 'Status:';
$_['text_date_added'] = 'Datum:';
$_['text_date_due'] = 'Förfallodatum:';
$_['text_customer'] = 'Beställare:';
$_['text_customer_id'] = 'Customer ID:';
$_['text_shipping_address'] = 'Leveransadress';
$_['text_shipping_method'] = 'Fraktalternativ:';
$_['text_payment_address'] = 'Fakturaadress';
$_['text_payment_method'] = 'Betalalterniv:';
$_['text_products'] = 'Artikelnamn:';
$_['text_total'] = 'Totalt:';
$_['text_instruction'] = 'Instruktioner';
$_['text_customer_comment'] = 'Kundkommentarer';
$_['text_email'] = 'Email:';
$_['text_telephone'] = 'Telefon:';
$_['text_fax'] = 'Fax:';

// Column
$_['column_image'] = '';
$_['column_product'] = 'Artikelnamn';
$_['column_product_id'] = 'Artikelnummer';
$_['column_model'] = 'Modell';
$_['column_manufacturer'] = 'Manufacturer';
$_['column_description'] = 'Description';
$_['column_mpn'] = 'MPN';
$_['column_location'] = 'Location';
$_['column_sku'] = 'SKU';
$_['column_upc'] = 'UPC';
$_['column_expected'] = 'Restnoterad';
$_['column_weight'] = 'Vikt';
$_['column_quantity'] = 'Antal';
$_['column_slip_qty'] = 'Antal beställt';
$_['column_qty_check'] = 'Antal skickat';
$_['column_price'] = 'Enhetspris';
$_['column_price_tax'] = 'Price';
$_['column_tax'] = 'Tax';
$_['column_tax_total'] = 'Tax (total)';
$_['column_tax_rate'] = 'Tax rate';
$_['column_total'] = 'Totalt';
$_['column_total_tax'] = 'Totalt';
?>