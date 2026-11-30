<?php
// common
$_['text_hello'] = 'Vážený zákazníku,';
$_['text_hello_customer'] = 'Dobrý den p. {lastname},';
$_['text_account_btn'] = 'Můj účet';
$_['text_affiliate_btn'] = 'Můj partnerský účet';
$_['text_goodbye'] = 'S pozdravem,<br/>{store_name}';

// customer.register
$_['subject_customer.register'] = '{store_name} - Děkujeme za Vaši registraci';
$_['text_customer_welcome'] = 'Vítejte a děkujeme Vám za registraci na {store_name}!';
$_['text_account_created'] = 'Váš účet byl vytvořen. Můžete se přihlásit pomocí Vaší e-mailové adresy a hesla, nebo na následující URL:';
$_['text_account_approval'] = 'Váš účet musí být před přihlášením ověřen. Po ověření se můžete se přihlásit pomocí vaší emailové adresy a zaregistrovaného hesla nebo na následující internetové adrese:';
$_['text_account_services'] = 'Po přihlášení budete moci využít slušeb jako je prohlížení uskutečněných objednávek, tisk faktur a úprava informací o Vašem účtu.';
$_['text_login'] = 'Přihlášení: <b>{email}</b>';
$_['text_password'] = 'Heslo: <b>{password}</b>';

// customer.forgotten
$_['subject_customer.forgotten'] = '{store_name} - Nové heslo';
// 2.2
  $_['text_password_reset'] = 'A new password was requested for {store_name} customer account.';
  $_['text_reset_link'] = 'To reset your password click on the button below:';
  $_['text_reset_btn'] = 'Reset my password';
  $_['text_ip'] = 'The IP used to make this request was: {ip}';
// 1.5 - 2.1
$_['text_password_lost'] = 'Zapomněli jste Vaše heslo ? Žádný problém, zde je pro Vás zbrusu nový:';
$_['text_new_password'] = 'Heslo: <b>{password}</b>';

// customer.approve
$_['subject_customer.approve'] = '{store_name} - Váš účet byl právě aktivován!';
$_['text_approve_welcome'] = 'Vítejte a děkujeme Vám za registraci na {store_name}!';
$_['text_account_approved'] = 'Váš účet byl vytvořen, můžete se přihlásit pomocí vaší emailové adresy a zaregistrovaného hesla nebo na následující internetové adrese:';

// customer.deny affiliate.deny
  $_['subject_affiliate.deny'] = '{store_name} - Your Affiliate Account has been denied!';
  $_['subject_customer.deny'] = '{store_name} - Your Account has been denied!';
  $_['text_account_denied']  = 'Unfortunately your request has been denied. For more information please contact the store owner.';

// customer.transaction
$_['subject_customer.credit'] = '{store_name} - Slevy za nákup - stav účtu';
$_['text_credit_received'] = 'Obdržel(a) jste slevu na nákup ve výši {amount}!';
$_['text_credit_total'] = 'Vaše celková výše slev za nákup je nyní {total}.';
$_['text_credit_info'] = 'Vaše sleva bude automaticky odečtena při příštím nákupu.';

// customer.reward
$_['subject_customer.reward'] = '{store_name} - Bonusové body';
$_['text_reward_received'] = 'Obdržel(a) jste bonusové body ve výši {amount}!';
$_['text_reward_total'] = 'Celková výše Vašich bonusových bodů je nyní {total}.';

// customer.voucher
$_['subject_customer.voucher'] = 'Přišel Vám dárkový poukaz od {from}';
$_['text_voucher_greeting'] = 'Gratulujeme, obdržel(a) jste dárkový poukaz v hodnotě <b>{amount}</b>';
$_['text_voucher_from'] = 'Tento poukaz Vám poslal <b>{from}</b>';
$_['text_voucher_message'] = 'Se zprávou:<br/>{message}';
$_['text_voucher_code'] = '<b>Kód k vyzvednutí:</b> <b>{code}</b>';
$_['text_voucher_redeem'] = 'Pro vyzvednutí poukazu zapište tento kód a pak klikněte na odkaz níže a nakupte zboží na které chce poukaz použít. Zadejte kód poukazu na stránce košíku před tím než objednávku odešlete.';

// affiliate.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} - Nové heslo';

// affiliate.register
$_['subject_affiliate.register'] = '{store_name} - Partnerský program';
$_['text_affiliate_welcome'] = 'Děkujeme, že jste se připojil(a) k partnerskému programu našeho obchodu {store_name}!';
$_['text_affiliate_services'] = 'Po přihlášení budete mít možnost vygenerovat si tracking kód, sledovat Vaši provizi a měnit informace o Vašem účtu.';

// affiliate.approve
$_['subject_affiliate.approve'] = '{store_name} - Váš partnerský program byl aktivován!';
$_['text_affiliate_approve_welcome'] = 'Vítejte a děkujeme Vám za registraci na {store_name}!';
$_['text_affiliate_approved'] = 'Váš účet byl vytvořen, můžete se přihlásit pomocí Vaší emailové addresy a hesla na následující stránce:';

// affiliate.transaction
$_['subject_affiliate.transaction'] = '{store_name} - Členská provize';
$_['text_transaction_received'] = 'Přijali jste provizi v hodnotě {amount}!';
$_['text_transaction_total'] = 'Vaše celková výše provizí je nyní {total}.';

// order.update
$_['subject_order.update'] = '{store_name} - Aktualizace objednávky {order_id}';
$_['text_update_status'] = 'Stav Vaší objednávky <b>#{order_id}</b> byl změněn na: <b>{order_status}</b>';
$_['text_update_comment'] = 'Poznámka k Vaší objednávce je:';

// order.return
$_['subject_order.return'] = '{store_name} - Aktualizace reklamace {return_id}';
$_['text_return_status'] = 'Stav Vaší reklamace <b>#{return_id}</b> byl změněn na: <b>{order_status}</b>';

// order.confirm
$_['subject_order.confirm'] = '{store_name} - Objednávka {order_id}';
$_['text_order_confirm'] = 'Děkujeme za objednávku v obchodě {store_name}. Vaše objednávka byla přijata a bude co nejdříve zpracována.';
$_['text_order_link'] = 'K zobrazení Vaší objednávky klikněte na odkaz níže:';
$_['text_order_btn'] = 'Moje objednávka';
$_['text_download_btn'] = 'Stahování';

// sale.contact
$_['subject_sale.contact'] = '';

// admin.information.contact
$_['subject_admin.information.contact'] = 'Dotaz - {enquiry_name}';
$_['text_new_enquiry'] = 'Obdrželi jste nový dotaz.';
$_['text_name'] = '<b>Jméno:</b> {enquiry_name}';
$_['text_mail'] = '<b>Email:</b> {enquiry_mail}';
$_['text_message'] = '<b>Zpráva:</b><br/>{enquiry_message}';
// admin.order.confirm
  $_['subject_admin.order.confirm'] = '{store_name} - Order {order_id}';
  $_['text_order_received'] = 'You have received an order.';
  $_['text_order_status'] = 'Order Status: <b>{order_status}</b>';
  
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
$_['text_invoice']				= 'Faktura';
$_['text_proformat']			= 'Proforma faktura';
$_['text_packingslip']			= 'Nákladový list';
$_['text_store_vat']			= 'DIČ:';
$_['text_store_company']	= 'IČO:';
$_['text_url']						= 'URL:';
$_['text_company_id']		= 'IČO:';
$_['text_tax_id']				= 'DIČ:';
$_['text_order_detail']     	= 'Podrobnosti objednávky';
$_['text_invoice_no']       	= 'Faktura č.:';
$_['text_order_id']         	= 'Číslo objednávky:';
$_['text_status']           		= 'Stav:';
$_['text_date_added']		= 'Datum vystavení:';
$_['text_date_due']			= 'Datum splatnosti:';
$_['text_customer']			= 'Zákazník:';
$_['text_customer_id']		= 'Číslo zákazníka:';
$_['text_shipping_address'] = 'Dodací adresa (pokud se liší od fakturační)';
$_['text_shipping_method']	= 'Způsob dopravy:';
$_['text_payment_address']  = 'Fakturační adresa';
$_['text_payment_method'] 	= 'Způsob platby:';
$_['text_products']				= 'Produkty:';
$_['text_total']            		= 'Celkem:';
$_['text_instruction']      	= 'Instrukce';
$_['text_email']  				= 'Email:';
$_['text_telephone']  			= 'Telefon:';
$_['text_fax']  					= 'Fax:';

// Column
$_['column_image']			= '';
$_['column_product']			= 'Název produktu';
$_['column_product_id']			= 'Číslo produktu';
$_['column_model']			= 'Model';
$_['column_manufacturer']	= 'Výrobce';
$_['column_description']		= 'Popis';
$_['column_mpn']				= 'MPN';
$_['column_location']			= 'Umístění';
$_['column_sku']				= 'SKU';
$_['column_upc']				= 'UPC';
$_['column_expected']		= 'Zpětně objednáno (očekáváno)';
$_['column_weight']			= 'Váha';
$_['column_quantity']			= 'Množství';
$_['column_slip_qty']			= 'Objednané množství';
$_['column_qty_check']		= 'Odeslané množství';
$_['column_price']				= 'Cena za jednotku bez DPH';
$_['column_price_tax']		= 'Cena za jednotku s DPH';
$_['column_tax']				= 'DPH za jednotku';
$_['column_tax_total']		= 'DPH celkem';
$_['column_tax_rate']		= 'sazba DPH';
$_['column_total']				= 'Celkem bez DPH';
$_['column_total_tax']		= 'Celkem s DPH';