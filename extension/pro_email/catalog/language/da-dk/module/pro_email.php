<?php
// almindelige
$_['text_hello'] = 'Kære kunde,';
$_['text_hello_customer'] = 'Hej {firstname},';
$_['text_account_btn'] = 'Min konto';
$_['text_affiliate_btn'] = 'Min tilknyttede konto';
$_['text_goodbye'] = 'Med venlig hilsen,<br/>{store_name} team';

// kunde.register
$_['subject_customer.register'] = '{store_name} - Tak for din registrering';
$_['text_customer_welcome'] = 'Velkommen og tak, fordi du registrerede dig på {store_name}!';
$_['text_account_created'] = 'Din konto er nu oprettet, og du kan logge ind ved hjælp af din e-mail-adresse og adgangskode ved at besøge vores websted:';
$_['text_account_approval'] = 'Din konto skal være godkendt, før du kan logge ind. Når den er godkendt, kan du logge ind ved hjælp af din e-mail-adresse og adgangskode ved at besøge vores websted:';
$_['text_account_services'] = 'Når du er logget ind, kan du få adgang til andre tjenester, herunder gennemgang af tidligere ordrer, udskrivning af fakturaer og redigering af dine kontooplysninger.';
$_['text_login'] = 'Log på: <b>{email}</b>';
$_['text_password'] = 'Adgangskode: <b>{password}</b>';

// kunde.forgotten
$_['subject_customer.forgotten'] = '{store_name} - Nyt Kodeord';
// 2.2
$_['text_password_reset'] = 'Der blev anmodet om en ny adgangskode til {store_name} kundekonto.';
$_['text_reset_link'] = 'For at nulstille din adgangskode skal du klikke på knappen nedenfor:';
$_['text_reset_btn'] = 'Nulstil mit kodeord';
$_['text_ip'] = 'Den IP, der blev brugt til at indgive denne anmodning, var: {ip}';
// 1.5 - 2.1
$_['text_password_lost'] = 'Glemt din adgangskode? Intet problem her er en helt ny for dig:';
$_['text_new_password'] = 'Adgangskode <b>{password}</b>';

// kunde.godkende
$_['subject_customer.approve'] = '{store_name} - Din konto er blevet aktiveret!';
$_['text_approve_welcome'] = 'Velkommen og tak, fordi du registrerede dig på {store_name}!';
$_['text_account_approved'] = 'Din konto er nu oprettet, og du kan logge ind ved hjælp af din e-mail-adresse og adgangskode ved at besøge vores websted eller på følgende URL:';

// kunde.nægt tilknyttede.nægt
$_['subject_affiliate.deny'] = '{store_name} - Din tilknyttede konto er blevet afvist!';
$_['subject_customer.deny'] = '{store_name} - Din konto er blevet afvist!';
$_['text_account_denied']  = 'Desværre er din anmodning blevet afvist. For mere information, kontakt butiksejeren.';

// kunde.transaktion
$_['subject_customer.credit'] = '{store_name} - Kontokredit';
$_['text_credit_received'] = 'Du har modtaget {amount} kredit!';
$_['text_credit_total'] = 'Dit samlede kreditbeløb er nu {total}.';
$_['text_credit_info'] = 'Din kontokredit trækkes automatisk fra dit næste køb.';

// kunde.reward
$_['subject_customer.reward'] = '{store_name} - Belønningspunkter';
$_['text_reward_received'] = 'Du har modtaget {amount} belønningspoint!';
$_['text_reward_total'] = 'Dit samlede antal belønningspunkter er nu {total}.';

// kunde.voucher
$_['subject_customer.voucher'] = 'Du er blevet sendt en gavekort fra {from}';
$_['text_voucher_greeting'] = 'Tillykke, du har modtaget et gavekort værd <b>{amount}</b>';
$_['text_voucher_from'] = 'Dette gavekort er sendt til dig af <b>{from}</b>';
$_['text_voucher_message'] = 'Med en meddelelse, der siger:<br/>{message}';
$_['text_voucher_code'] = '<b>Indløsningskode:</b> <b>{code}</b>';
$_['text_voucher_redeem'] = 'For at indløse dette gavekort skal du skrive indløsningskoden og derefter klikke på linket herunder og købe det produkt, du vil bruge denne gavekort på. Du kan indtaste gavekortkoden på siden med indkøbskurven, inden du klikker på kassen.';

// tilknyttet.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} -  Ny adgangskode';

// tilknyttede.tilmeld
$_['subject_affiliate.register'] = '{store_name} - tilknyttet Program';
$_['text_affiliate_welcome'] = 'Tak, fordi du kom med i {store_name} Affiliate Program!';
$_['text_affiliate_services'] = 'Ved logge ind vil du være i stand til at generere sporingskoder, spore provision og redigere dine kontooplysninger.';

// tilknyttet. godkende
$_['subject_affiliate.approve'] = '{store_name} - Din tilknyttede konto er aktiveret!';
$_['text_affiliate_approve_welcome'] = 'Velkommen og tak, fordi du registrerede dig på {store_name}!';
$_['text_affiliate_approved'] = 'Din tilknyttede konto er nu oprettet, og du kan logge ind ved hjælp af din e-mail-adresse og adgangskode ved at besøge vores websted:';

// tilknyttet.transaktion
$_['subject_affiliate.transaction'] = '{store_name} - Tilknyttet Kommission';
$_['text_transaction_received'] = 'Du har modtaget {amount} provision!';
$_['text_transaction_total'] = 'Dit samlede provision er nu {total}.';

// opdatering.ordre 
$_['subject_order.update'] = '{store_name} - Opdatering af ordre {order_id}';
$_['text_update_status'] = 'Din ordre <b>#{order_id}</b> er blevet opdateret til følgende status: <b>{order_status}</b>';
$_['text_update_comment'] = 'Kommentarer til din ordre er:';

// returopdatering
$_['subject_order.return'] = '{store_name} - Returopdatering {return_id}';
$_['text_return_status'] = 'Your return <b>#{return_id}</b> er blevet opdateret til følgende status: <b>{order_status}</b>';

// ordre.bekræft
$_['subject_order.confirm'] = '{store_name} - Ordre {order_id}';
$_['text_order_confirm'] = 'Tak for din interesse i {store_name} produkter. Din ordre er modtaget og behandles, når betalingen er bekræftet.';
$_['text_order_link'] = 'For at se din ordre skal du klikke på linket herunder:';
$_['text_order_btn'] = 'Min ordre';
$_['text_download_btn'] = 'Mine downloads';
$_['text_no_order_status'] = 'Status ikke defineret';

// salg.kontakt
$_['subject_sale.contact'] = '';

// admin.information.kontakt
$_['subject_admin.information.contact'] = 'Forespørgsel - {enquiry_name}';
$_['text_new_enquiry'] = 'Du modtog en ny forespørgsel.';
$_['text_name'] = '<b>Navn:</b> {enquiry_name}';
$_['text_mail'] = '<b>Email:</b> {enquiry_mail}';
$_['text_message'] = '<b>Meddelelse:</b><br/>{enquiry_message}';

// admin.ordre.bekræfte
$_['subject_admin.order.confirm'] = '{store_name} - Ordre {order_id}';
$_['text_order_received'] = 'Du har modtaget en ordre.';
$_['text_order_status'] = 'Ordre status: <b>{order_status}</b>';

// admin.kunde.tilmeld
$_['subject_admin.customer.register'] = 'Ny kunde';
$_['text_customer_signup'] = 'En ny kunde har tilmeldt sig:';
$_['text_customer_info'] = '<table><tr><td style="width:43%">Webstedet:</td><td><b>{store_url}</b></td></tr><tr><td>Kundegruppe:&nbsp;</td><td><b>{customer_group}</b></td></tr><tr><td>Fornavn:</td><td><b>{firstname}</b></td></tr><tr><td>Efternavn:</td><td><b>{lastname}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefon:</td><td><b>{telephone}</b></td></tr></table>';

// admin.tilknyttede.tilmed
$_['subject_admin.affiliate.register'] = 'Ny tilknyttet';
$_['text_affiliate_signup'] = 'Et nyt datterselskab er tilmeldt:';
$_['text_affiliate_info'] = '<table><tr><td style="width:43%">Butik:</td><td><b>{store_url}</b></td></tr><tr><td>Fornavn:</td><td><b>{firstname}</b></td></tr><tr><td>Efternavn:</td><td><b>{lastname}</b></td></tr><tr><td>Selskab:</td><td><b>{company}</b></td></tr><tr><td>Webstedet:</td><td><b>{website}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefon:</td><td><b>{telephone}</b></td></tr></table>';

# Moduler #
//  produktannoncer
$_['product_ad_latest'] = 'Tjek vores nyeste produkter';
$_['product_ad_featured'] = 'Tjek vores featured produkter';
$_['product_ad_special'] = 'Specialpris';
$_['product_ad_bestseller'] = 'Tjek vores mest solgte produkter';

// Faktura
$_['date_format'] = 'd/m/Y';
$_['direction'] = 'ltr';
$_['decimal_point'] = '.';
$_['thousand_point'] = ',';
$_['text_invoice'] = 'Faktura';
$_['text_proformat'] = 'Proforma faktura';
$_['text_packingslip'] = 'Pakkeseddel';
$_['text_store_vat'] = 'VAT ID:';
$_['text_store_company'] = 'Selskab ID:';
$_['text_url'] = 'URL:';
$_['text_company_id'] = 'Selskab ID:';
$_['text_tax_id'] = 'VAT ID:';
$_['text_order_detail'] = 'Ordre Detaljer';
$_['text_invoice_no'] = 'Faktura No.:';
$_['text_order_id'] = 'Ordre ID:';
$_['text_status'] = 'Status:';
$_['text_date_added'] = 'Tilføjet Dato:';
$_['text_date_due'] = 'Forfaldsdato:';
$_['text_customer'] = 'Kunde:';
$_['text_customer_id'] = 'Kunde ID:';
$_['text_shipping_address'] = 'Forsendelsesadresse';
$_['text_shipping_method'] = 'Forsendelsesmetode:';
$_['text_payment_address'] = 'Betalingsadresse';
$_['text_payment_method'] = 'Betalingsmetode:';
$_['text_products'] = 'Produkter:';
$_['text_total'] = 'I alt:';
$_['text_instruction'] = 'Instruktioner';
$_['text_customer_comment'] = 'Kundekommentar';
$_['text_email'] = 'E-mail:';
$_['text_telephone'] = 'Telefon:';
$_['text_fax'] = 'Fax:';
$_['text_download_link'] = 'For at se dine downloads skal du klikke på linket herunder:';

// Kolonne
$_['column_image'] = '';
$_['column_product'] = 'Produktnavn';
$_['column_product_id'] = 'Produkt ID';
$_['column_model'] = 'Model';
$_['column_manufacturer'] = 'Producent';
$_['column_description'] = 'Beskrivelse';
$_['column_mpn'] = 'MPN';
$_['column_isbn'] = 'ISBN';
$_['column_location'] = 'Placering';
$_['column_sku'] = 'SKU';
$_['column_upc'] = 'UPC';
$_['column_ean'] ='EAN';
$_['column_expected'] = 'Tilbage bestilt (forventet)';
$_['column_weight'] = 'Vægt';
$_['column_quantity'] = 'Mængde';
$_['column_slip_qty'] = 'QTY bestilt';
$_['column_qty_check'] = 'QTY sendt';
$_['column_price'] = 'Pris';
$_['column_price_tax'] = 'Price';
$_['column_special_percent'] = 'Spec/disk.';
$_['column_tax'] = 'Skat';
$_['column_tax_total'] = 'Skat (i alt)';
$_['column_tax_rate'] = 'Skattesats';
$_['column_total'] = 'I alt';
$_['column_total_tax'] = 'I alt';

?>