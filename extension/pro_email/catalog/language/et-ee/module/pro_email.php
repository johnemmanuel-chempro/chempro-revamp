<?php
// common
$_['text_hello'] = 'Hea klient,';
$_['text_hello_customer'] = 'Tere {eesnimi},';
$_['text_account_btn'] = 'Minu konto';
$_['text_affiliate_btn'] = 'Minu sidusettevõtte konto';
$_['text_goodbye'] = 'Parimate soovidega, <br/> {store_name} meeskond';

// customer.register
$_['subject_customer.register'] = '{store_name} - tänan registreerimise eest';
$_['text_customer_welcome'] = 'Tere tulemast ja tänan teid registreerumast aadressil {store_name}!';
$_['text_account_created'] = 'Teie konto on nüüd loodud ja saate sisse logida oma e-posti aadressi ja parooli abil, külastades meie veebisaiti:';
$_['text_account_approval'] = 'Enne sisselogimist peab su konto olema kinnitatud. Pärast heakskiitu saate meie e-posti aadressi ja parooli abil sisse logida, külastades meie veebisaiti: ';
$_['text_account_services'] = 'Sisselogimisel pääseb juurde muudele teenustele, sealhulgas varasemate tellimuste ülevaatamisele, arvete printimisele ja oma kontoteabe redigeerimisele.';
$_['text_login'] = 'Logi sisse: <b> {email} </b>';
$_['text_password'] = 'Parool: <b> {password} </b>';

// customer.forgotten
$_['subject_customer.forgotten'] = '{store_name} - uus parool';
// 2.2
$_['text_password_reset'] = '{store_name} kliendikontole taotleti uut parooli.';
$_['text_reset_link'] = 'Parooli lähtestamiseks klõpsake allpool olevat nuppu:';
$_['text_reset_btn'] = 'Lähtesta minu parool';
$_['text_ip'] = 'Selle päringu tegemiseks kasutatud IP oli: {ip}';
// 1,5 - 2,1
$_['text_password_lost'] = 'Unustasid parooli? Pole probleemi, siin on teie jaoks täiesti uus: ';
$_['text_new_password'] = 'Parool: <b> {password} </b>';

// customer.approve
$_['subject_customer.approve'] = '{store_name} - teie konto on aktiveeritud!';
$_['text_approve_welcome'] = 'Tere tulemast ja tänan teid registreerumast aadressil {store_name}!';
$_['text_account_approved'] = 'Teie konto on nüüd loodud ja saate sisse logida oma e-posti aadressi ja parooli abil, külastades meie veebisaiti või järgmisel URL-il:';

// customer.deny affiliate.deny
$_['subject_affiliate.deny'] = '{store_name} - teie sidusettevõtte konto on keelatud!';
$_['subject_customer.deny'] = '{store_name} - teie konto on keelatud!';
$_['text_account_denied'] = 'Kahjuks on teie taotlus tagasi lükatud. Lisateabe saamiseks pöörduge poe omaniku poole. ';

// customer.transaction
$_['subject_customer.credit'] = '{store_name} - konto krediit';
$_['text_credit_receptiond'] = 'Olete saanud {amount} krediiti!';
$_['text_credit_total'] = 'Teie krediidi kogusumma on nüüd {total}.';
$_['text_credit_info'] = 'Teie konto krediit arvestatakse teie järgmisest ostust automaatselt maha.';

// customer.reward
$_['subject_customer.reward'] = '{store_name} - preemiapunktid';
$_['text_reward_receptiond'] = 'Olete saanud {amount} boonuspunkti!';
$_['text_reward_total'] = 'Teie boonuspunktide koguarv on nüüd {total}.';

// customer.voucher
$_['subject_customer.voucher'] = 'Teile on saadetud kinkekaart alates {from}';
$_['text_voucher_greeting'] = 'Palju õnne, olete saanud kinkekaardi väärtusega <b> {amount} </b>';
$_['text_voucher_from'] = 'Selle kinkekaardi on teile saatnud <b> {from} </b>';
$_['text_voucher_message'] = 'Sõnumiga: <br/> {message}';
$_['text_voucher_code'] = '<b> Lunastuskood: </b> <b> {code} </b>';
$_['text_voucher_redeem'] = 'Selle kinkekaardi lunastamiseks kirjutage lunastuskood alla ja klõpsake siis alloleval lingil ning ostke toode, millel soovite kinkekaarti kasutada. Enne kassasse klõpsamist saate kinkekaardi koodi sisestada ostukorvilehel. ';

// affiliate.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} - uus parool';

// affiliate.register
$_['subjekti_affiliate.register'] = '{store_name} - sidusprogramm';
$_['text_affiliate_welcome'] = 'Täname, et liitusite {store_name} sidusprogrammiga!';
$_['text_affiliate_services'] = 'Sisselogimisel saate genereerida jälgimiskoode, jälgida komisjonitasusid ja muuta oma konto andmeid.';

// affiliate.approve
$_['subject_affiliate.approve'] = '{store_name} - teie sidusettevõtte konto on aktiveeritud!';
$_['text_affiliate_approve_welcome'] = 'Tere tulemast ja tänan teid registreerumast aadressil {store_name}!';
$_['text_affiliate_approved'] = 'Teie siduskonto on nüüd loodud ja saate sisse logida oma e-posti aadressi ja parooli abil, külastades meie veebisaiti:';

// affiliate.transaction
$_['subjekti_affiliate.transaction'] = '{store_name} - sidusettevõtte komisjon';
$_['text_transaction_receptiond'] = 'Olete saanud {amount} vahendustasu!';
$_['text_transaction_total'] = 'Teie vahendustasu kogusumma on nüüd {total}.';

// order.update
$_['subject_order.update'] = '{store_name} - tellimuste värskendus {order_id}';
$_['text_update_status'] = 'Teie tellimus <b> # {order_id} </b> on uuendatud järgmisele olekule: <b> {order_status} </b>';
$_['text_update_comment'] = 'Teie tellimuse kommentaarid on:';

// order.return
$_['subject_order.return'] = '{store_name} - tagasta värskendus {return_id}';
$_['text_return_status'] = 'Teie tagasipöördumine <b> # {return_id} </b> on uuendatud järgmisele olekule: <b> {order_status} </b>';

// order.confirm
$_['subject_order.confirm'] = '{store_name} - tellimus {order_id}';
$_['text_order_confirm'] = 'Täname, et tunnete huvi {store_name} toodete vastu. Teie tellimus on vastu võetud ja pärast makse kinnitamist töödeldakse seda. ';
$_['text_order_link'] = 'Tellimuse kuvamiseks klõpsake allpool olevat linki:';
$_['text_order_btn'] = 'Minu tellimus';
$_['text_download_btn'] = 'Minu allalaadimised';
$_['text_no_order_status'] = 'Olek pole määratletud';

// sale.contact
$_['subject_sale.contact'] = '';

// admin.information.contact
$_['subject_admin.information.contact'] = 'Päring - {enquiry_name}';
$_['text_new_enquiry'] = 'Saite uue päringu.';
$_['text_name'] = '<b> Nimi: </b> {enquiry_name}';
$_['text_mail'] = '<b> E-post: </b> {enquiry_mail}';
$_['text_message'] = '<b> Sõnum: </b> <br/> {enquiry_message}';

// admin.order.confirm
$_['subject_admin.order.confirm'] = '{store_name} - tellimus {order_id}';
$_['text_order_receptiond'] = 'Olete saanud tellimuse.';
$_['text_order_status'] = 'Tellimuse olek: <b> {order_status} </b>';

// admin.customer.register
$_['subject_admin.customer.register'] = 'Uus klient';
$_['text_customer_signup'] = 'Uus klient on registreerunud:';
$_['text_customer_info'] = '<table><tr><td style="width:43%">Veebisait:</td><td><b>{store_url}</b></td></tr><tr><td>Kliendirühm:&nbsp;</td><td><b>{customer_group}</b></td></tr><tr><td>Eesnimi:</td><td><b>{firstname}</b></td></tr><tr><td>Perekonnanimi:</td><td><b>{lastname}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefon:</td><td><b>{telephone}</b></td></tr></table>';

// admin.affiliate.register
$_['subject_admin.affiliate.register'] = 'Uus sidusettevõte';
$_['text_affiliate_signup'] = 'Uus tütarettevõte on registreerunud:';
$_['text_affiliate_info'] = '<table><tr><td style="width:43%">Veebisait:</td><td><b>{store_url}</b></td></tr><tr><td>Eesnimi:</td><td><b>{firstname}</b></td></tr><tr><td>Perekonnanimi:</td><td><b>{lastname}</b></td></tr><tr><td>Company:</td><td><b>{company}</b></td></tr><tr><td>Veebisait:</td><td><b>{website}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefon:</td><td><b>{telephone}</b></td></tr></table>';

# Moodulid #
// toote reklaamimine
$_['product_ad_latest'] = 'Tutvuge meie uusimate toodetega';
$_['product_ad_featured'] = 'Tutvuge meie esiletoodud toodetega';

// Arve
$_['date_format'] = 'p / kuu / aasta';
$_['direction'] = 'ltr';
$_['decimal_point'] = '.';
$_['thousand_point'] = ',';
$_['text_invoice'] = 'Arve';
$_['text_proformat'] = 'Proforma arve';
$_['text_packingslip'] = 'Pakkeleht';
$_['text_store_vat'] = 'KM-i ID:';
$_['text_store_company'] = 'Ettevõtte ID:';
$_['text_url'] = 'URL:';
$_['text_company_id'] = 'Ettevõtte ID:';
$_['text_tax_id'] = 'KM-i ID:';
$_['text_order_detail'] = 'Tellimuse üksikasjad';
$_['text_invoice_no'] = 'Arve nr .:';
$_['text_order_id'] = 'Tellimuse ID:';
$_['text_status'] = 'Olek:';
$_['text_date_added'] = 'Lisamise kuupäev:';
$_['text_date_due'] = 'Tähtaeg:';
$_['text_customer'] = 'Klient:';
$_['text_customer_id'] = 'Kliendi ID:';
$_['text_shipping_address'] = 'Kohaletoimetamise aadress';
$_['text_shipping_method'] = 'Saatmisviis:';
$_['text_payment_address'] = 'Makse aadress';
$_['text_payment_method'] = 'Makseviis:';
$_['text_products'] = 'Tooted:';
$_['text_total'] = 'Kokku:';
$_['text_instruction'] = 'Juhised';
$_['text_customer_comment'] = 'Kliendi kommentaar';
$_['text_email'] = 'E-post:';
$_['text_telephone'] = 'Telefon:';
$_['text_fax'] = 'Faks:';

// Veerg
$_['column_image'] = '';
$_['column_product'] = 'Toote nimi';
$_['column_product_id'] = 'Toote ID';
$_['column_model'] = 'Mudel';
$_['column_manufacturer'] = 'Tootja';
$_['column_description'] = 'Kirjeldus';
$_['column_mpn'] = 'MPN';
$_['column_location'] = 'Asukoht';
$_['column_sku'] = 'SKU';
$_['column_upc'] = 'UPC';
$_['column_exhibition'] = 'Tagasi tellitud (oodatav)';
$_['column_weight'] = 'Kaal';
$_['column_quantity'] = 'Kogus';
$_['column_slip_qty'] = 'QTY tellitud';
$_['column_qty_check'] = 'QTY tarnitud';
$_['column_price'] = 'Hind';
$_['column_price_tax'] = 'Hind';
$_['column_special_percent'] = 'Spetsifikaat / ketas.';
$_['column_tax'] = 'Maks';
$_['column_tax_total'] = 'Maks (kokku)';
$_['column_tax_rate'] = 'Maksumäär';
$_['column_total'] = 'Kokku';
$_['column_total_tax'] = 'Kokku';