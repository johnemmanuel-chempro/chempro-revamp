<?php
// common
$_['text_hello'] = 'Geachte klant,';
$_['text_hello_customer'] = 'Beste {firstname},';
$_['text_account_btn'] = 'Mijn account';
$_['text_affiliate_btn'] = 'Mijn affiliate account';
$_['text_goodbye'] = 'Met vriendelijke groet,<br/>{store_name} team';

// customer.register
$_['subject_customer.register'] = '{store_name} - Bedankt voor het registeren';
$_['text_customer_welcome'] = 'Welkom en bedankt voor het registreren bij {store_name}!';
$_['text_account_created'] = 'Je account is nu aangemaakt en je kunt inloggen op de website met je aangemaakte login gegevens hier:';
$_['text_account_approval'] = 'Your account must be approved before you can login. Once approved you can log in by using your email address and password by visiting our website:';
$_['text_account_services'] = 'Na het inloggen kun je gebruik maken van alle features zoals bijvoorbeeld je voorafgaande orders bekijken.';
$_['text_login'] = 'Login: <b>{email}</b>';
$_['text_password'] = 'Wachtwoord: <b>{password}</b>';

// customer.forgotten
$_['subject_customer.forgotten'] = '{store_name} - Nieuw Wachtwoord';
// 2.2
$_['text_password_reset'] = 'Een nieuw wachtwoord was aangevraagd voor winkel {store_name}.';
$_['text_reset_link'] = 'Om je wachtwoord te resetten klik op onderstaande knop:';
$_['text_reset_btn'] = 'Wachtwoord resetten';
$_['text_ip'] = 'Aanvraag is ingedient via IP adres: {ip}';
// 1.5 - 2.1
$_['text_password_lost'] = 'Forgot your password ? No problem here is a brand new one for you:';
$_['text_new_password'] = 'Password: <b>{password}</b>';

// customer.approve
$_['subject_customer.approve'] = '{store_name} - Uw account is geactiveerd!';
$_['text_approve_welcome'] = 'Welkom en bedankt voor het registreren bij {store_name}!';
$_['text_account_approved'] = 'Uw account is nu aangemaakt en u kunt inloggen via onderstaande link met uw email adres en wachtwoord.:';

// customer.transaction
$_['subject_customer.credit'] = '{store_name} - Account Credit';
$_['text_credit_received'] = 'You have received {amount} credit!';
$_['text_credit_total'] = 'Your total amount of credit is now {total}.';
$_['text_credit_info'] = 'Your account credit will be automatically deducted from your next purchase.';

// customer.reward
$_['subject_customer.reward'] = '{store_name} - Reward Points';
$_['text_reward_received'] = 'You have received {amount} Reward Points!';
$_['text_reward_total'] = 'Your total number of reward points is now {total}.';

// customer.voucher
$_['subject_customer.voucher'] = 'You have been sent a gift voucher from {from}';
$_['text_voucher_greeting'] = 'Congratulations, You have received a Gift Certificate worth <b>{amount}</b>';
$_['text_voucher_from'] = 'This Gift Certificate has been sent to you by <b>{from}</b>';
$_['text_voucher_message'] = 'With a message saying:<br/>{message}';
$_['text_voucher_code'] = '<b>Redemption code:</b> <b>{code}</b>';
$_['text_voucher_redeem'] = 'To redeem this Gift Certificate, write down the redemption code then click on the the link below and purchase the product you wish to use this gift voucher on. You can enter the gift voucher code on the shopping cart page before you click checkout.';

// affiliate.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} - Nieuw wachtwoord';

// affiliate.register
$_['subject_affiliate.register'] = '{store_name} - Affiliate Program';
$_['text_affiliate_welcome'] = 'Thank you for joining the {store_name} Affiliate Program!';
$_['text_affiliate_services'] = 'Upon logging in, you will be able to generate tracking codes, track commission payments and edit your account information.';

// affiliate.approve
$_['subject_affiliate.approve'] = '{store_name} - Your Affiliate Account has been activated!';
$_['text_affiliate_approve_welcome'] = 'Welcome and thank you for registering at {store_name}!';
$_['text_affiliate_approved'] = 'Your affiliate account has now been created and you can log in by using your email address and password by visiting our website:';

// affiliate.transaction
$_['subject_affiliate.transaction'] = '{store_name} - Affiliate Commission';
$_['text_transaction_received'] = 'You have received {amount} commission!';
$_['text_transaction_total'] = 'Your total amount of commission is now {total}.';

// order.update
$_['subject_order.update'] = '{store_name} - Order Update {order_id}';
$_['text_update_status'] = 'Uw order met nummer <b>#{order_id}</b> is geupdate naar de volgende status: <b>{order_status}</b>';
$_['text_update_comment'] = 'De opmerkingen bij uw order zijn:';

// order.return
$_['subject_order.return'] = '{store_name} - Return Update {return_id}';
$_['text_return_status'] = 'Your return <b>#{return_id}</b> has been updated to the following status: <b>{order_status}</b>';

// order.confirm
$_['subject_order.confirm'] = '{store_name} - Bestelling {order_id}';
$_['text_order_confirm'] = 'Bedankt voor je bestelling bij {store_name}.<br>Je bestelling is correct ontvangen en zal worden verwerkt zodra de betaling bevestigd is.';
$_['text_order_link'] = 'Om je bestelling te bekijken, klik dan op onderstaande knop::';
$_['text_order_btn'] = 'Mijn bestelling';
$_['text_download_btn'] = 'My downloads';
$_['text_no_order_status'] = 'Status not defined';

// sale.contact
$_['subject_sale.contact'] = '';

// admin.information.contact
$_['subject_admin.information.contact'] = 'Vraag - {enquiry_name}';
$_['text_new_enquiry'] = 'Je hebt een vraag ontvangen via de website.';
$_['text_name'] = '<b>Naam:</b> {enquiry_name}';
$_['text_mail'] = '<b>Email:</b> {enquiry_mail}';
$_['text_message'] = '<b>Bericht:</b><br/>{enquiry_message}';

// admin.order.confirm
$_['subject_admin.order.confirm'] = '{store_name} - Order {order_id}';
$_['text_order_received'] = 'Je hebt een nieuwe bestelling ontvangen.';
$_['text_order_status'] = 'Bestel Status: <b>{order_status}</b>';

// admin.customer.register
$_['subject_admin.customer.register'] = 'New customer';
$_['text_customer_signup'] = 'A new customer has signed up:';
$_['text_customer_info'] = '<table><tr><td style="width:43%">Web Site:</td><td><b>{store_url}</b></td></tr><tr><td>Customer Group:&nbsp;</td><td><b>{customer_group}</b></td></tr><tr><td>First Name:</td><td><b>{firstname}</b></td></tr><tr><td>Last Name:</td><td><b>{lastname}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telephone:</td><td><b>{telephone}</b></td></tr></table>';

// admin.affiliate.register
$_['subject_admin.affiliate.register'] = 'New affiliate';
$_['text_affiliate_signup'] = 'A new affiliate has signed up:';
$_['text_affiliate_info'] = '<table><tr><td style="width:43%">Store:</td><td><b>{store_url}</b></td></tr><tr><td>First Name:</td><td><b>{firstname}</b></td></tr><tr><td>Last Name:</td><td><b>{lastname}</b></td></tr><tr><td>Company:</td><td><b>{company}</b></td></tr><tr><td>Website:</td><td><b>{website}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telephone:</td><td><b>{telephone}</b></td></tr></table>';

# Modules #
// product advertise
$_['product_ad_latest'] = 'Check out our latest products';
$_['product_ad_featured'] = 'Check out our featured products';

// Invoice
$_['date_format'] = 'd/m/Y';
$_['direction'] = 'ltr';
$_['decimal_point'] = '.';
$_['thousand_point'] = ',';
$_['text_invoice'] = 'Factuur';
$_['text_proformat'] = 'Proforma factuur';
$_['text_packingslip'] = 'Packing slip';
$_['text_store_vat'] = 'BTW Nr:';
$_['text_store_company'] = 'KvK Nr:';
$_['text_url'] = 'URL:';
$_['text_company_id'] = 'KvK Nr:';
$_['text_tax_id'] = 'BTW Nr:';
$_['text_order_detail'] = 'Order Details';
$_['text_invoice_no'] = 'Factuur nr.:';
$_['text_order_id'] = 'Order ID:';
$_['text_status'] = 'Status:';
$_['text_date_added'] = 'Datum aangemaakt:';
$_['text_date_due'] = 'Vervaldatum:';
$_['text_customer'] = 'Klant:';
$_['text_customer_id'] = 'Klant ID:';
$_['text_shipping_address'] = 'Verzendadres';
$_['text_shipping_method'] = 'Verzendmethods:';
$_['text_payment_address'] = 'Factuuradres';
$_['text_payment_method'] = 'Betaalmethode:';
$_['text_products'] = 'Producten:';
$_['text_total'] = 'Totaal:';
$_['text_instruction'] = 'Instructies';
$_['text_email'] = 'Email:';
$_['text_telephone'] = 'Telefoon:';
$_['text_fax'] = 'Fax:';

// Column
$_['column_image'] = '';
$_['column_product'] = 'Product Naam';
$_['column_product_id'] = 'Product ID';
$_['column_model'] = 'Model';
$_['column_manufacturer'] = 'Merk';
$_['column_description'] = 'Omschrijving';
$_['column_mpn'] = 'MPN';
$_['column_location'] = 'Locatie';
$_['column_sku'] = 'SKU';
$_['column_upc'] = 'UPC';
$_['column_expected'] = 'Back Ordered (Expected)';
$_['column_weight'] = 'Gewicht';
$_['column_quantity'] = 'Aantal';
$_['column_slip_qty'] = 'Aantal besteld';
$_['column_qty_check'] = 'Aantal verzonden';
$_['column_price'] = 'Prijs excl. btw';
$_['column_price_tax'] = 'Prijs';
$_['column_tax'] = 'BTW';
$_['column_tax_total'] = 'BTW (totaal)';
$_['column_tax_rate'] = 'BTW tarief';
$_['column_total'] = 'Totaal excl. btw.';
$_['column_total_tax'] = 'Totaal';
?>