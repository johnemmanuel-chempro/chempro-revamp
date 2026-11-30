<?php
// common
$_['text_hello'] = 'Gentile Cliente,';
$_['text_hello_customer'] = 'Ciao {firstname},';
$_['text_account_btn'] = 'Mio Account';
$_['text_affiliate_btn'] = 'Mio Account Affiliato';
$_['text_goodbye'] = 'Distinti Saluti,<br/>{store_name}';

// customer.register
$_['subject_customer.register'] = '{store_name} - Grazie per esserti Registrato';
$_['text_customer_welcome'] = 'Benvenuto e grazie per esserti registrato su {store_name}!';
$_['text_account_created'] = 'Il tuo account &egrave; stato ora creato e puoi accedere utilizzando il tuo indirizzo email e la password visitando il nostro sito Web:';
$_['text_account_approval'] = 'Il tuo account deve essere approvato prima di poter accedere. Una volta approvato, puoi accedere utilizzando il tuo indirizzo email e la password visitando il nostro sito Web:';
$_['text_account_services'] = 'Al momento dell accesso, potrai accedere ad altri servizi tra cui la revisione degli ordini precedenti, la stampa delle fatture e la modifica delle informazioni del tuo account.';
$_['text_login'] = 'Login: <b>{email}</b>';
$_['text_password'] = 'Password: <b>{password}</b>';

// customer.forgotten
$_['subject_customer.forgotten'] = '{store_name} - Nuova Password';
// 2.2
$_['text_password_reset'] = '&Egrave; stata richiesta una nuova password per account {store_name}.';
$_['text_reset_link'] = 'Per reimpostare la password, fai clic sul pulsante in basso:';
$_['text_reset_btn'] = 'Resetta la mia password';
$_['text_ip'] = '&Lgrave; IP utilizzato per effettuare questa richiesta era: {ip}';
// 1.5 - 2.1
$_['text_password_lost'] = 'Hai dimenticato la password? Nessun problema qui ne trovi una nuova di zecca per te:';
$_['text_new_password'] = 'Password: <b>{password}</b>';

// customer.approve
$_['subject_customer.approve'] = '{store_name} - Il tuo account &egrave; stato attivato!';
$_['text_approve_welcome'] = 'Benvenuto e grazie per esserti registrato su {store_name}!';
$_['text_account_approved'] = 'Il tuo account &egrave; stato ora creato e puoi accedere utilizzando il tuo indirizzo email e la password visitando il nostro sito web o al seguente URL:';

// customer.deny affiliate.deny
$_['subject_affiliate.deny'] = '{store_name} - Il tuo account affiliato &egrave; stato negato!';
$_['subject_customer.deny'] = '{store_name} - Il tuo account &egrave; stato negato!';
$_['text_account_denied']  = 'Sfortunatamente la tua richiesta &egrave; stata respinta. Per maggiori informazioni si prega di contattare il proprietario del negozio.';

// customer.transaction
$_['subject_customer.credit'] = '{store_name} - Credito Account';
$_['text_credit_received'] = 'Hai ricevuto {amount} di credito!';
$_['text_credit_total'] = '&Lgrave;importo totale del credito &egrave; ora di {total}.';
$_['text_credit_info'] = 'Il credito del tuo account verr&agrave; automaticamente detratto dal tuo prossimo acquisto.';

// customer.reward
$_['subject_customer.reward'] = '{store_name} - Punti Premio';
$_['text_reward_received'] = 'Hai ricevuto {amount} Punti Premio!';
$_['text_reward_total'] = 'Il tuo numero totale di punti premio &egrave; ora di {total}.';

// customer.voucher
$_['subject_customer.voucher'] = 'Ti &egrave; stato inviato un buono regalo da {from}';
$_['text_voucher_greeting'] = 'Congratulazioni, hai ricevuto un buono regalo <b>{amount}</b>';
$_['text_voucher_from'] = 'Questo buono regalo ti &egrave; stato inviato da <b>{from}</b>';
$_['text_voucher_message'] = 'Con un messaggio che dice:<br/>{message}';
$_['text_voucher_code'] = '<b>Codice di Riscatto:</b> <b>{code}</b>';
$_['text_voucher_redeem'] = 'Per riscattare questo buono regalo, annota il codice di riscatto, quindi fai clic sul link sottostante e acquista il prodotto su cui desideri utilizzare questo buono regalo. Puoi inserire il codice del buono regalo nella pagina del carrello prima di fare clic sul checkout.';

// affiliate.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} - Nuova password';

// affiliate.register
$_['subject_affiliate.register'] = '{store_name} - Programma Affiliato';
$_['text_affiliate_welcome'] = 'Grazie per esserti unito al {store_name} Programma di Affiliazione!';
$_['text_affiliate_services'] = 'Al momento dell accesso, sarai in grado di generare codici di tracciamento, tenere traccia dei pagamenti delle commissioni e modificare le informazioni del tuo account.';

// affiliate.approve
$_['subject_affiliate.approve'] = '{store_name} - Il tuo account di affiliazione &egrave; stato attivato!';
$_['text_affiliate_approve_welcome'] = 'Benvenuto e grazie per esserti registrato su {store_name}!';
$_['text_affiliate_approved'] = 'Il tuo account affiliato &egrave; stato ora creato e puoi accedere utilizzando il tuo indirizzo email e la password visitando il nostro sito Web:';

// affiliate.transaction
$_['subject_affiliate.transaction'] = '{store_name} - Commissione di affiliazione';
$_['text_transaction_received'] = 'Hai ricevuto {amount} comissioni!';
$_['text_transaction_total'] = 'Importo totale della commissione &egrave; ora di {total}.';

// order.update
$_['subject_order.update'] = '{store_name} - Ordine Aggiornato {order_id}';
$_['text_update_status'] = 'Il tuo ordine <b>#{order_id}</b> &egrave; stato aggiornato al seguente stato: <b>{order_status}</b>';
$_['text_update_comment'] = 'I commenti per il tuo ordine sono:';

// order.return
$_['subject_order.return'] = '{store_name} - Aggiornamento Reso {return_id}';
$_['text_return_status'] = 'Il tuo Reso <b>#{return_id}</b> &egrave; stato aggiornato al seguente stato: <b>{order_status}</b>';

// order.confirm
$_['subject_order.confirm'] = '{store_name} - Ordine {order_id}';
$_['text_order_confirm'] = 'Grazie per il tuo interesse nei prodotti di {store_name}. Il tuo ordine &egrave; stato ricevuto e verrà processato il più velocemente possibile.';
$_['text_order_link'] = 'Per visualizzare il tuo ordine clicca sul link sottostante:';
$_['text_order_btn'] = 'Mio Ordine';
$_['text_download_btn'] = 'Mio Downloads';
$_['text_no_order_status'] = 'Stato non Definito';

// sale.contact
$_['subject_sale.contact'] = '';

// admin.information.contact
$_['subject_admin.information.contact'] = 'Richiesta - {enquiry_name}';
$_['text_new_enquiry'] = 'Hai ricevuto una nuova richiesta.';
$_['text_name'] = '<b>Nome:</b> {enquiry_name}';
$_['text_mail'] = '<b>Email:</b> {enquiry_mail}';
$_['text_message'] = '<b>Messaggio:</b><br/>{enquiry_message}';

// admin.order.confirm
$_['subject_admin.order.confirm'] = '{store_name} - Ordine {order_id}';
$_['text_order_received'] = 'Hai ricevuto un ordine.';
$_['text_order_status'] = 'Stato Ordine: <b>{order_status}</b>';

// admin.customer.register
$_['subject_admin.customer.register'] = 'Nuovo Cliente';
$_['text_customer_signup'] = 'Un nuovo Cliente si &egrave; Registrato:';
$_['text_customer_info'] = '<table><tr><td style="width:43%">Sito Web:</td><td><b>{store_url}</b></td></tr><tr><td>Gruppo Clienti:&nbsp;</td><td><b>{customer_group}</b></td></tr><tr><td>Nome:</td><td><b>{firstname}</b></td></tr><tr><td>Cognome:</td><td><b>{lastname}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefono:</td><td><b>{telephone}</b></td></tr></table>';

// admin.affiliate.register
$_['subject_admin.affiliate.register'] = 'Nuovo Affiliato';
$_['text_affiliate_signup'] = 'Un nuovo Affiliato si &egrave; Registrato:';
$_['text_affiliate_info'] = '<table><tr><td style="width:43%">Negozio:</td><td><b>{store_url}</b></td></tr><tr><td>Nome:</td><td><b>{firstname}</b></td></tr><tr><td>Cognome:</td><td><b>{lastname}</b></td></tr><tr><td>Azienda:</td><td><b>{company}</b></td></tr><tr><td>Sito Web:</td><td><b>{website}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefono:</td><td><b>{telephone}</b></td></tr></table>';

# Modules #
// product advertise
$_['product_ad_latest'] = 'Scopri i nostri ultimi prodotti';
$_['product_ad_featured'] = 'Guarda i nostri prodotti in vetrina';

// Invoice
$_['date_format'] = 'd/m/Y';
$_['direction'] = 'ltr';
$_['decimal_point'] = '.';
$_['thousand_point'] = ',';
$_['text_invoice'] = 'Fattura';
$_['text_proformat'] = 'Fattura Proforma';
$_['text_packingslip'] = 'Documento di Trasporto';
$_['text_store_vat'] = 'P.IVA:';
$_['text_store_company'] = 'ID Azienda:';
$_['text_url'] = 'URL:';
$_['text_company_id'] = 'ID Azienda:';
$_['text_tax_id'] = 'P.IVA:';
$_['text_order_detail'] = 'Dettaglio Ordine';
$_['text_invoice_no'] = 'fattura N.:';
$_['text_order_id'] = 'ID Ordine:';
$_['text_status'] = 'Stato:';
$_['text_date_added'] = 'Aggiunto il:';
$_['text_date_due'] = 'Scadenza il:';
$_['text_customer'] = 'Cliente:';
$_['text_customer_id'] = 'ID Cliente:';
$_['text_shipping_address'] = 'Indirizzo Spedizione';
$_['text_shipping_method'] = 'Metodo Spedizione:';
$_['text_payment_address'] = 'Indirizzo Fatturazione';
$_['text_payment_method'] = 'Metodo Pagamento:';
$_['text_products'] = 'Prodotti:';
$_['text_total'] = 'Totale:';
$_['text_instruction'] = 'Istruzioni';
$_['text_customer_comment'] = 'Commento Cliente';
$_['text_email'] = 'Email:';
$_['text_telephone'] = 'Telefono:';
$_['text_fax'] = 'Fax:';

// Column
$_['column_image'] = '';
$_['column_product'] = 'Nome Prodotto';
$_['column_product_id'] = 'Codice Prodotto';
$_['column_model'] = 'Modello';
$_['column_manufacturer'] = 'Produttore';
$_['column_description'] = 'Descrizione';
$_['column_mpn'] = 'MPN';
$_['column_location'] = 'Posizione';
$_['column_sku'] = 'SKU';
$_['column_upc'] = 'UPC';
$_['column_expected'] = 'Riordino (Previsto)';
$_['column_weight'] = 'Peso';
$_['column_quantity'] = 'Quantit&agrave;';
$_['column_slip_qty'] = 'Quantit&agrave; Ordinata';
$_['column_qty_check'] = 'Quantit&agrave; Spedita';
$_['column_price'] = 'Prezzo';
$_['column_price_tax'] = 'Prezzo Tassato';
$_['column_tax'] = 'Tax';
$_['column_tax_total'] = 'Tasse (totale)';
$_['column_tax_rate'] = 'Percentuale Tasse';
$_['column_total'] = 'Sub Totale';
$_['column_total_tax'] = 'Totale';
?>
