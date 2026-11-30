<?php
// common
$_['text_hello'] = 'Stimate client,';
$_['text_hello_customer'] = 'Salut {firstname},';
$_['text_account_btn'] = 'Contul meu';
$_['text_affiliate_btn'] = 'Contul meu de afiliat';
$_['text_goodbye'] = 'Cu respect,<br>echipa {store_name}';

// customer.register
$_['subject_customer.register'] = '{store_name} - Mulțumim pentru înregistrare';
$_['text_customer_welcome'] = 'Bine ai venit și îți mulțumim pentru înregistrarea la {store_name}!';
$_['text_account_created'] = 'Contul tău a fost creat și te poți autentifica folosind adresa de e-mail și parola, accesând site-ul nostru web:';
$_['text_account_approval'] = 'Contul tău trebuie să fie aprobat de către administrator înainte de autentificare. Odată aprobat, o să te poți autentifica folosind adresa de e-mail și parola accesând site-ul nostru web. Vei primi un e-mail adițional după aprobarea contului.';
$_['text_account_services'] = 'După logare, vei putea accesa și alte servicii, inclusiv examinarea comenzilor anterioare, tipărirea facturilor și modificarea informațiilor contului.';
$_['text_login'] = 'E-mail: <b>{email}</b>';
$_['text_password'] = 'Parola: <b>{password}</b>';

// customer.forgotten
$_['subject_customer.forgotten'] = '{store_name} - Schimbarea parolei';
// 2.2
$_['text_password_reset'] = 'A fost solicitată o nouă parolă pentru contul de client';
$_['text_reset_link'] = 'Pentru a reseta parola, trebuie să faci click pe butonul de mai jos:';
$_['text_reset_btn'] = 'Resetează parola';
$_['text_ip'] = 'IP-ul de pe care a fost făcută solicitarea: {ip}';
// 1.5 - 2.1
$_['text_password_lost'] = 'Ai uitat parola? Nici o problemă, am creat alta pentru tine:';
$_['text_new_password'] = 'Parola: <b>{password}</b>';

// customer.approve
$_['subject_customer.approve'] = '{store_name} - Contul tău a fost activat!';
$_['text_approve_welcome'] = 'Bine ai venit și mulțumim pentru înregistrare la {store_name}!';
$_['text_account_approved'] = 'Contul tău a fost activat și te poți autentifica folosind adresa de e-mail și parola, accesând site-ul nostru web:';

// customer.deny affiliate.deny
$_['subject_affiliate.deny'] = '{store_name} - Contul tău de afiliat a fost respins!';
$_['subject_customer.deny'] = '{store_name} - Crearea contului a fost respinsă!';
$_['text_account_denied']  = 'Din păcate, cererea ta a fost respinsă. Pentru mai multe informații, contactează administratorul site-ului.';

// customer.transaction
$_['subject_customer.credit'] = '{store_name} - Creditul contului';
$_['text_credit_received'] = 'Ai primit {amount} în credit!';
$_['text_credit_total'] = 'Suma totală a creditului constituie {total}.';
$_['text_credit_info'] = 'Creditul contului va fi scăzut automat, după efectuarea următoarei cumpărături.';

// customer.reward
$_['subject_customer.reward'] = '{store_name} - Puncte recompensă';
$_['text_reward_received'] = 'Ai primit {amount} de puncte recompensă!';
$_['text_reward_total'] = 'Numărul total de puncte recompensă este {total}.';

// customer.voucher
$_['subject_customer.voucher'] = 'Ai primit un voucher cadou de la {from}';
$_['text_voucher_greeting'] = 'Felicitări, ai primit un voucher cadou în valoare de <b>{amount}</b>';
$_['text_voucher_from'] = 'Acest voucher cadou a venit de la <b>{from}</b>';
$_['text_voucher_message'] = 'Comentariu atașat:<br>{message}';
$_['text_voucher_code'] = '<b>Codul de validare:</b> <b>{code}</b>';
$_['text_voucher_redeem'] = 'Pentru a răscumpăra acest voucher cadou, scrie codul de răscumpărare, apoi fă click pe linkul de mai jos și achiziționează produsul/produsele pe care le dorești. Înainte de plasarea comenzii, introduce codul de răscumpărare al voucherului, pentru a achita comanda din valoarea voucherului.';

// affiliate.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} - Parola nouă';

// affiliate.register
$_['subject_affiliate.register'] = '{store_name} - Programul de afiliere';
$_['text_affiliate_welcome'] = 'Mulțumim pentru alăturarea la programul de afiliere {store_name}.';
$_['text_affiliate_services'] = 'După autentificare, vei putea genera tracking coduri, comisioanele și vei putea edita informațiile contului.';

// affiliate.approve
$_['subject_affiliate.approve'] = '{store_name} - Contul tău de afiliat a fost activat!';
$_['text_affiliate_approve_welcome'] = 'Bine ai venit și mulțumim pentru înregistrare la {store_name}!';
$_['text_affiliate_approved'] = 'Contul tău a fost activat și te poți autentifica folosind adresa de e-mail și parola, accesând site-ul nostru web:';

// affiliate.transaction
$_['subject_affiliate.transaction'] = '{store_name} - Comisionul de afiliere';
$_['text_transaction_received'] = 'Ai primit comisionul în cantitate de {amount}!';
$_['text_transaction_total'] = 'Suma totală a comisionului constituie {total}.';

// order.update
$_['subject_order.update'] = '{store_name} - Actualizarea comenzii {order_id}';
$_['text_update_status'] = 'Comanda <b>#{order_id}</b> a fost actualizată la următoarea stare: <b>{order_status}</b>';
$_['text_update_comment'] = 'Comentarii pentru această comandă:';

// order.return
$_['subject_order.return'] = '{store_name} - Actualizarea returului {return_id}';
$_['text_return_status'] = 'Returul <b>#{return_id}</b> a fost actualizat la următoarea stare: <b>{order_status}</b>';

// order.confirm
$_['subject_order.confirm'] = '{store_name} - Comanda {order_id}';
$_['text_order_confirm'] = 'Mulțumim pentru interesul acordat produselor {store_name}. Comanda a fost primită și va fi procesată în scurt timp, după confirmarea achitării.';
$_['text_order_link'] = 'Pentru a vedea comanda, trebuie să dai click pe linkul de mai jos:';
$_['text_order_btn'] = 'Comanda mea';
$_['text_download_btn'] = 'Descărcările mele';
$_['text_no_order_status'] = 'Starea nu a fost definită';

// sale.contact
$_['subject_sale.contact'] = 'Contact';

// admin.information.contact
$_['subject_admin.information.contact'] = 'Solicitare - {enquiry_name}';
$_['text_new_enquiry'] = 'Ai primit o silicitare nouă.';
$_['text_name'] = '<b>Nume:</b> {enquiry_name}';
$_['text_mail'] = '<b>Email:</b> {enquiry_mail}';
$_['text_message'] = '<b>Mesaj:</b><br>{enquiry_message}';

// admin.order.confirm
$_['subject_admin.order.confirm'] = '{store_name} - A fost creată comanda {order_id}';
$_['text_order_received'] = 'A fost creată o comandă nouă.';
$_['text_order_status'] = 'Starea comenzii: <b>{order_status}</b>';

// admin.customer.register
$_['subject_admin.customer.register'] = 'Înregistrare client nou';
$_['text_customer_signup'] = 'A fost înregistrat un client nou:';
$_['text_customer_info'] = '<table><tr><td style="width:43%">Website:</td><td><b>{store_url}</b></td></tr><tr><td>Grup de clienți:&nbsp;</td><td><b>{customer_group}</b></td></tr><tr><td>Nume:</td><td><b>{firstname}</b></td></tr><tr><td>Prenume:</td><td><b>{lastname}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefon:</td><td><b>{telephone}</b></td></tr></table>';

// admin.affiliate.register
$_['subject_admin.affiliate.register'] = 'Înregistrare afiliat nou';
$_['text_affiliate_signup'] = 'A fost înregistrat un client afiliat nou:';
$_['text_affiliate_info'] = '<table><tr><td style="width:43%">Magazin:</td><td><b>{store_url}</b></td></tr><tr><td>Nume:</td><td><b>{firstname}</b></td></tr><tr><td>Prenume:</td><td><b>{lastname}</b></td></tr><tr><td>Companie:</td><td><b>{company}</b></td></tr><tr><td>Website:</td><td><b>{website}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefon:</td><td><b>{telephone}</b></td></tr></table>';

# Modules #
// product advertise
$_['product_ad_latest'] = 'Vezi cele mai noi produse';
$_['product_ad_featured'] = 'Vezi produsele noastre speciale';

// Invoice
$_['date_format'] = 'd/m/Y';
$_['direction'] = 'ltr';
$_['decimal_point'] = '.';
$_['thousand_point'] = ',';
$_['text_invoice'] = 'Factură';
$_['text_proformat'] = 'Estimare';
$_['text_packingslip'] = 'Foaie de parcurs';
$_['text_store_vat'] = 'TVA Magazin:';
$_['text_store_company'] = 'Companie:';
$_['text_url'] = 'URL:';
$_['text_company_id'] = 'IDul companiei:';
$_['text_tax_id'] = 'ID TVA:';
$_['text_order_detail'] = 'Detalii comandă';
$_['text_invoice_no'] = 'Factura nr.:';
$_['text_order_id'] = 'Comanda ID:';
$_['text_status'] = 'Stare:';
$_['text_date_added'] = 'Data adăugării:';
$_['text_date_due'] = 'Valabil până la:';
$_['text_customer'] = 'Cumpărător:';
$_['text_customer_id'] = 'IDul cumpărătorului:';
$_['text_shipping_address'] = 'Adresa livrării';
$_['text_shipping_method'] = 'Metoda livrării:';
$_['text_payment_address'] = 'Adresa achitării';
$_['text_payment_method'] = 'Metoda achitării:';
$_['text_products'] = 'Produse:';
$_['text_total'] = 'Total:';
$_['text_instruction'] = 'Instrucțiuni';
$_['text_customer_comment'] = 'Comentarii de la client';
$_['text_email'] = 'Email:';
$_['text_telephone'] = 'Telefon:';
$_['text_fax'] = 'Fax:';

// Column
$_['column_image'] = '';
$_['column_product'] = 'Nume produs';
$_['column_product_id'] = 'ID produs';
$_['column_model'] = 'Model';
$_['column_manufacturer'] = 'Producător';
$_['column_description'] = 'Descriere';
$_['column_mpn'] = 'MPN';
$_['column_location'] = 'Locație';
$_['column_sku'] = 'SKU';
$_['column_upc'] = 'UPC';
$_['column_expected'] = 'Precomandă';
$_['column_weight'] = 'Greutate';
$_['column_quantity'] = 'Cantitate';
$_['column_slip_qty'] = 'Cant. comandată';
$_['column_qty_check'] = 'Cant. livrată';
$_['column_price'] = 'Preț';
$_['column_price_tax'] = 'Preț';
$_['column_special_percent'] = 'Reducere.';
$_['column_tax'] = 'Impozit';
$_['column_tax_total'] = 'Impozit (total)';
$_['column_tax_rate'] = 'Cotă impozitare';
$_['column_total'] = 'Total';
$_['column_total_tax'] = 'Impozit total';
?>
