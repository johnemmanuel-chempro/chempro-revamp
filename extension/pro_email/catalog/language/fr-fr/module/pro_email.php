<?php
// common
$_['text_hello'] = 'Cher client,';
$_['text_hello_customer'] = 'Bonjour {firstname},';
$_['text_account_btn'] = 'Mon compte';
$_['text_affiliate_btn'] = 'Mon compte affilié';
$_['text_goodbye'] = 'Cordialement, <br/> {store_name}';

// customer.register
$_['subject_customer.register'] = '{store_name} - Merci de votre inscription';
$_['text_customer_welcome'] = 'Bienvenue et merci pour votre inscription chez {store_name}!';
$_['text_account_created'] = 'Votre compte a été créé et vous pouvez vous connecter en utilisant votre adresse e-mail et mot de passe en visitant notre site :';
$_['text_account_approval'] = 'Votre compte doit être approuvé. Une fois approuvé, vous pourrez vous connecter en utilisant votre adresse e-mail et mot de passe en visitant notre site : ';
$_['text_account_services'] = 'Lors de la connexion, vous serez en mesure d\'accéder à d\'autres services, y compris l\'examen de commandes passées, l\'impression des factures et éditer les informations de votre compte.';
$_['text_login'] = 'Identifiant: <b>{email}</b>';
$_['Text_Password'] = 'Mot de passe: <b>{password}</b>';

// customer.forgotten
$_['subject_customer.forgotten'] = '{store_name} - Nouveau mot de passe';
// 2.2
$_['text_password_reset'] = 'Un nouveau mot de passe a été demandé pour {store_name}.';
$_['text_reset_link'] = 'Pour réinitialiser votre mot de passe cliquez sur le bouton ci-dessous:';
$_['text_reset_btn'] = 'Réinitialiser mon mot de passe';
$_['text_ip'] = 'L\'adresse IP utilisée pour la requête était: {ip}';
// 1.5 - 2.1
$_['text_password_lost'] = 'Vous avez oublié votre mot de passe? Pas de problème en voilà un nouveau pour vous: ';
$_['text_new_password'] = 'Mot de passe: <b>{password}</b>';

// customer.approve
$_['subject_customer.approve'] = '{store_name} - Votre compte a été activé!';
$_['text_approve_welcome'] = 'Bienvenue et merci de votre inscription chez {store_name}!';
$_['text_account_approved'] = 'Votre compte a été créé et vous pouvez vous connecter en utilisant votre adresse e-mail et mot de passe en visitant notre site ou à l\'adresse suivante:';

// customer.transaction
$_['subject_customer.credit'] = '{store_name} - compte de crédit';
$_['text_credit_received'] = 'Vous avez reçu {amount} crédit!';
$_['text_credit_total'] = 'Votre montant total du crédit est maintenant {total}.';
$_['text_credit_info'] = 'crédit de votre compte sera automatiquement déduit de votre prochain achat.';

// customer.reward
$_['subject_customer.reward'] = '{store_name} - Points de fidélité';
$_['text_reward_received'] = 'Vous avez reçu {amount} points de fidélité';
$_['text_reward_total'] = 'Votre nombre total de points de fidélité est maintenant de {total}.';

// customer.voucher
$_['subject_customer.voucher'] = 'Vous avez été envoyé un chèque cadeau de {from}';
$_['text_voucher_greeting'] = 'Félicitations, vous avez reçu un certificat cadeau d\'une valeur <b>{amount}</b>';
$_['text_voucher_from'] = 'Ce chèque cadeau a été envoyé par <b>{from}</b>';
$_['text_voucher_message'] = 'Avec un message disant: <br/> {message}';
$_['text_voucher_code'] = '<b> Code : </b> <b>{code}</b>';
$_['text_voucher_redeem'] = 'Pour profiter de ce chèque cadeau, notez le code puis cliquez sur le lien ci-dessous pour vous rendre sur la boutique. Vous pourrez entrer le code du chèque cadeau sur la page du panier avant de valider votre achat.';

// affiliate.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} - Nouveau mot de passe';

// affiliate.register
$_['subject_affiliate.register'] = '{store_name} - Programme affilié';
$_['text_affiliate_welcome'] = 'Merci d\'avoir rejoint le programme d\'affiliation {store_name} !';
$_['text_affiliate_services'] = 'Lors de la connexion, vous serez en mesure de générer des codes de suivi, le paiement de commissions et modifier les informations de votre compte.';

// affiliate.approve
$_['subject_affiliate.approve'] = '{store_name} - Votre compte affiliation a été activé!';
$_['text_affiliate_approve_welcome'] = 'Bienvenue et merci pour votre inscription chez {store_name}!';
$_['text_affiliate_approved'] = 'Votre compte d\'affiliation a été créé et vous pouvez vous connecter en utilisant votre adresse e-mail et mot de passe en visitant notre site :';

// wdflow.newsletter_coupon (newsletter welcome coupon email)
$_['subject_wdflow.newsletter_coupon'] = '{store_name} - Votre bon de réduction de bienvenue';
$_['text_wdflow_hello'] = 'Bonjour {firstname},';
$_['text_wdflow_message'] = 'Merci de vous être abonné à notre newsletter. Voici votre bon de réduction exclusif de 10% :';
$_['text_wdflow_code'] = 'Code promo : {coupon_code}';
$_['text_wdflow_expiry'] = 'Ce bon est valable 7 jours.';
$_['text_wdflow_btn'] = 'Acheter maintenant';
$_['text_wdflow_thanks'] = 'Merci,<br/>{store_name}';

// affiliate.transaction
$_['subject_affiliate.transaction'] = '{store_name} - Commission affilié';
$_['text_transaction_received'] = 'Vous avez reçu une commission de {amount} !';
$_['text_transaction_total'] = 'Votre montant total de commission est maintenant de {total}.';

// order.update
$_['subject_order.update'] = '{store_name} - Update Order {order_id}';
$_['text_update_status'] = 'Votre commande n°<b>{order_id}</b> a été mise à jour avec le statut suivant: <b>{order_status}</b>';
$_['text_update_comment'] = 'Les commentaires pour votre commande sont:';

// order.return
$_['subject_order.return'] = '{store_name} - Votre retour {return_id}';
$_['text_return_status'] = 'Votre retour n°<b>{return_id}</b> a été mis à jour le statut suivant: <b>{order_status}</b>';

// order.confirm
$_['subject_order.confirm'] = '{store_name} - Commande {order_id}';
$_['text_order_confirm'] = 'Merci de votre intérêt pour les produits {store_name}. Votre commande a été reçue et sera traitée une fois le paiement confirmé.';
$_['text_order_link'] = 'Pour afficher votre commande, cliquez sur le lien ci-dessous :';
$_['text_order_btn'] = 'Ma commande';
$_['text_download_btn'] = 'Mes téléchargements';

// sale.contact
$_['subject_sale.contact'] = '';

// admin.information.contact
$_['subject_admin.information.contact'] = 'Enquiry - {enquiry_name}';
$_['text_new_enquiry'] = 'Vous avez reçu une nouvelle question.';
$_['text_name'] = '<b>Nom :</b> {enquiry_name}';
$_['text_mail'] = '<b>E-mail :</b> {enquiry_mail}';
$_['text_message'] = '<b>Message :</b> <br/>{enquiry_message}';

// admin.order.confirm
$_['subject_admin.order.confirm'] = '{store_name} - Commande {order_id}';
$_['text_order_received'] = 'Vous avez reçu une commande.';
$_['text_order_status'] = 'Statut commande : <b>{order_status}</b>';

// admin.customer.register
$_['subject_admin.customer.register'] = 'Nouveau client';
$_['text_customer_signup'] = 'Un nouveau client s\'est enregistré:';
$_['text_customer_info'] = '<table><tr><td style="width:43%">Site:</td><td><b>{store_url}</b></td></tr><tr><td>Groupe client:&nbsp;</td><td><b>{customer_group}</b></td></tr><tr><td>Prénom:</td><td><b>{firstname}</b></td></tr><tr><td>Nom:</td><td><b>{lastname}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telephone:</td><td><b>{telephone}</b></td></tr></table>';

// admin.affiliate.register
$_['subject_admin.affiliate.register'] = 'New affiliate';
$_['text_affiliate_signup'] = 'A new affiliate has signed up:';
$_['text_affiliate_info'] = '<table><tr><td style="width:43%">Site:</td><td><b>{store_url}</b></td></tr><tr><td>Prénom:</td><td><b>{firstname}</b></td></tr><tr><td>Nom:</td><td><b>{lastname}</b></td></tr><tr><td>Entreprise:</td><td><b>{company}</b></td></tr><tr><td>Website:</td><td><b>{website}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telephone:</td><td><b>{telephone}</b></td></tr></table>';

# Modules #
// product advertise
$_['product_ad_latest'] = 'Nos derniers produits';
$_['product_ad_featured'] = 'Produits phares';

// invoice
$_['date_format']			= 'd/m/Y';
$_['direction'] = 'ltr';
$_['decimal_point'] = ',';
$_['thousand_point'] = ' ';
$_['text_invoice']			= 'Facture';
$_['text_proformat']		= 'Proforma';
$_['text_packingslip']		= 'Bon de livraison';
$_['text_store_vat']		= 'N° TVA:';
$_['text_store_company']	= 'N° Siret:';
$_['text_url']				= 'URL :';
$_['text_company_id']		= 'N° Siret :';
$_['text_tax_id']			= 'N° TVA :';
$_['text_order_detail']     = 'Détails commande';
$_['text_invoice_no']       = 'N&deg; Facture :';
$_['text_order_id']         = 'N&deg; Commande :';
$_['text_status']           = 'Etat:';
$_['text_date_added']       = 'Date :';
$_['text_date_due']      	= 'Date échéance:';
$_['text_customer']         = 'Client:';
$_['text_customer_id']		= 'N° Client:';
$_['text_shipping_address'] = 'Adresse de livraison';
$_['text_shipping_method']  = 'Moyen de livraison:';
$_['text_payment_address']  = 'Adresse de facturation';
$_['text_payment_method']   = 'Moyen de paiement:';
$_['text_products']         = 'Produits :';
$_['text_total']            = 'Total :';
$_['text_instruction']      = 'Instructions';
$_['text_email']  			= 'Email :';
$_['text_telephone']  		= 'Téléphone :';
$_['text_fax']  			= 'Fax :';

// column
$_['column_image']			= '';
$_['column_product']        = 'Produit';
$_['column_product_id']		= 'ID Produit';
$_['column_model']          = 'Modèle';
$_['column_manufacturer']	= 'Fabriquant';
$_['column_description']	= 'Description';
$_['column_mpn']			= 'MPN';
$_['column_location']		= 'Localisation';
$_['column_sku']			= 'SKU';
$_['column_upc']			= 'UPC';
$_['column_expected']		= 'Vérification';
$_['column_weight']			= 'Poids';
$_['column_quantity']		= 'Qté';
$_['column_slip_qty']		= 'Qté Commandé';
$_['column_qty_check']		= 'Qté Envoyé';
$_['column_price']			= 'Prix HT';
$_['column_price_tax']		= 'Prix TTC';
$_['column_tax']				= 'Taxes';
$_['column_tax_total']		= 'Taxes (total)';
$_['column_tax_rate']		= 'Taux taxes';
$_['column_total']				= 'Total HT';
$_['column_total_tax']		= 'Total TTC';
?>