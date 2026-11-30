<?php
// common
$_['text_hello'] = 'Estimado cliente,';
$_['text_hello_customer'] = 'Hola {firstname},';
$_['text_account_btn'] = 'Mi cuenta';
$_['text_affiliate_btn'] = 'Mi cuenta de afiliado';
$_['text_goodbye'] = '¡Qué tengas un buen día! <br/> {store_name}';

// customer.register
$_['subject_customer.register'] = '{store_name} - Gracias por registrarte';
$_['text_customer_welcome'] = '¡Bienvenido y gracias por registrarte en {store_name}!';
$_['text_account_created'] = 'Tu cuenta ha sido creada ya puedes iniciar sesión utilizando la dirección de correo electrónico y la contraseña introducida en:';
$_['text_account_approval'] = 'Su cuenta debe ser aprobada antes de que pueda iniciar sesión. Una vez aprobada, podras iniciar sesión utilizando la dirección de correo electrónico y la contraseña introducida en: ';
$_['text_account_services'] = 'Al iniciar sesión, puedes acceder a otros servicios, como la revisión de pedidos, ver e imprimir facturas y editar la información de tu cuenta.';
$_['text_login'] = 'Login: <b> {email} </b>';
$_['text_password'] = 'Contraseña: <b> {password} </b>';

// customer.forgotten
$_['subject_customer.forgotten'] = '{store_name} - Nueva contraseña';
// 2.2
$_['text_password_reset'] = 'Se ha solicitado una nueva contraseña  para tu cuenta usuario en {store_name}.';
$_['text_reset_link'] = 'Para generar una nueva contraseña por favor haz clic en el siguiente boton:';
$_['text_reset_btn'] = 'Nueva contraseña';
$_['text_ip'] = 'La IP usada para hacer el pedido es: {ip}';
// 1.5 - 2.1
$_['text_password_lost'] = '¿Olvidaste tu contraseña? No hay problema aquí hay una nueva para ti: ';
$_['text_new_password'] = 'Contraseña: <b> {password} </b>';

// customer.approve
$_['subject_customer.approve'] = '{store_name} - Tu cuenta ha sido activada';
$_['text_approve_welcome'] = '¡Bienvenido y gracias por registrarte en {store_name}!';
$_['text_account_approved'] = 'Tu cuenta ha sido creada ya puedes iniciar sesión utilizando tú e-mail y contraseña, visita nuestra web o en la siguiente URL:';

// customer.deny affiliate.deny
$_['subject_affiliate.deny'] = '{store_name} - ¡Tu cuenta de afiliado ha sido rechazada!';
$_['subject_customer.deny'] = '{store_name} -  ¡Tu cuenta ha sido denegada!';
$_['text_account_denied']  = 'Desafortunadamente su solicitud ha sido denegada. Para obtener más información, póngase en contacto con nuestro servicio de atención.';

// customer.transaction
$_['subject_customer.credit'] = '{store_name} - Cuenta de Crédito';
$_['text_credit_received'] = 'Usted ha recibido {amount} crédito!';
$_['text_credit_total'] = 'Su importe total del crédito es ahora de {total}.';
$_['text_credit_info'] = 'Su crédito cuenta se deducirá automáticamente de su próxima compra.';

// customer.reward
$_['subject_customer.reward'] = '{store_name} - Puntos de recompensa';
$_['text_reward_received'] = 'Has recibido {amount} Puntos de recompensa';
$_['text_reward_total'] = 'El número total de puntos de recompensa es ahora de {total}.';

// customer.voucher
$_['subject_customer.voucher'] = 'Se le ha enviado un vale regalo de {from}';
$_['text_voucher_greeting'] = 'Felicidades, usted ha recibido una vale de compra de <b>{amount}</b>';
$_['text_voucher_from'] = 'Este valede regalo ha sido enviado por <b> {from} </b>';
$_['text_voucher_message'] = 'Con un mensaje que dice:<br/>{message}';
$_['text_voucher_code'] = '<b>Su código:</b> <b>{code}</b>';
$_['text_voucher_redeem'] = 'Para utilisar este vale regalo, anote el código, haga clic en el siguiente enlace y compre el producto que desee. Puede introducir el código en la página ``finalizar compra´´.';

// affiliate.forgotten
$_['subject_affiliate.forgotten'] = '{store_name} - Nueva contraseña';

// affiliate.register
$_['subject_affiliate.register'] = '{store_name} - Programa de Afiliados';
$_['text_affiliate_welcome'] = '¡Gracias por unirse a la {store_name} Programa de Afiliados!';
$_['text_affiliate_services'] = 'Al iniciar la sesión, usted será capaz de generar códigos de seguimiento, los pagos de comisiones de pista y editar la información de su cuenta.';

// affiliate.approve
$_['subject_affiliate.approve'] = '{store_name} - Su cuenta de afiliado ha sido activada!';
$_['text_affiliate_approve_welcome'] = 'Bienvenidos y gracias por registrarse en {store_name}!';
$_['text_affiliate_approved'] = 'Su cuenta de afiliado ha sido creada y usted puede iniciar sesión utilizando su dirección de correo electrónico y una contraseña al visitar nuestro sitio web:';

// affiliate.transaction
$_['subject_affiliate.transaction'] = '{store_name} - Comisión de afiliados';
$_['text_transaction_received'] = 'Usted ha recibido {amount} comisión!';
$_['text_transaction_total'] = 'Su importe total de la comisión es ahora de {total}.';

// order.update
$_['subject_order.update'] = '{store_name} - Solicitar Actualización {order_id}';
$_['text_update_status'] = 'Tu pedido <b>#{order_id}</b> ha sido actualizado a: <b>{order_status}</b>';
$_['text_update_comment'] = 'Los comentarios para tu pedido son:';

// order.return
$_['subject_order.return'] = '{store_name} - Devolucion {return_id}';
$_['text_return_status'] = 'Tu devolucion <b> # {return_id} </b> ha sido actualizada a: <b>{order_status}</b>';

// order.confirm
$_['subject_order.confirm'] = '{store_name} - Pedido {order_id}';
$_['text_order_confirm'] = 'Gracias por tu compra en  {store_name}. El pedido ha sido recibido y será procesado una vez que el pago ha sido confirmado. ';
$_['text_order_link'] = 'Para ver tu pedido, haz clic en el enlace de abajo:';
$_['text_order_btn'] = 'Mi pedido';
$_['text_download_btn'] = 'Mis descargas';
$_['text_no_order_status'] = 'Estado no definido';

// sale.contact
$_['subject_sale.contact'] = '';

// admin.information.contact
$_['subject_admin.information.contact'] = 'Pregunta - {enquiry_name}';
$_['text_new_enquiry'] = 'Usted recibió una nueva pregunta.';
$_['text_name'] = '<b> Nombre: </b> {enquiry_name}';
$_['text_mail'] = '<b> Correo electrónico: </b> {enquiry_mail}';
$_['text_message'] = '<b> Mensaje: </b> <br/> {enquiry_message}';

// admin.order.confirm
$_['subject_admin.order.confirm'] = '{store_name} - Pedido {order_id}';
$_['text_order_received'] = 'Recibió un nuevo pedido';
$_['text_order_status'] = 'Estado del pedido: <b>{order_status}</b>';

// admin.customer.register
$_['subject_admin.customer.register'] = 'Nuevo cliente';
$_['text_customer_signup'] = 'Un nuevo cliente se ha registrado:';
$_['text_customer_info'] = '<table><tr><td style="width:43%">Sitio:</td><td><b>{store_url}</b></td></tr><tr><td>Grupo Cliente:&nbsp;</td><td><b>{customer_group}</b></td></tr><tr><td>Nombre:</td><td><b>{firstname}</b></td></tr><tr><td>Apellido:</td><td><b>{lastname}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefono:</td><td><b>{telephone}</b></td></tr></table>';

// admin.affiliate.register
$_['subject_admin.affiliate.register'] = 'Nuevo afiliado';
$_['text_affiliate_signup'] = 'Un nuevo afiliado se ha registrado:';
$_['text_affiliate_info'] = '<table><tr><td style="width:43%">Sitio:</td><td><b>{store_url}</b></td></tr><tr><td>Nombre:</td><td><b>{firstname}</b></td></tr><tr><td>Apellido:</td><td><b>{lastname}</b></td></tr><tr><td>Empresa:</td><td><b>{company}</b></td></tr><tr><td>Website:</td><td><b>{website}</b></td></tr><tr><td>E-Mail:</td><td><b>{email}</b></td></tr><tr><td>Telefono:</td><td><b>{telephone}</b></td></tr></table>';

# Modules #
// product advertise
$_['product_ad_latest'] = 'Nuestros ultimos productos';
$_['product_ad_featured'] = 'Nuestros mejores productos';

$_['text_unsubscribe_title'] = 'Darse de baja del boletín de noticias';
$_['text_unsubscribe_success'] = 'Se ha cancelado correctamente su suscripción a este boletín.';
$_['text_reward'] = 'Puntos de Recompensa';
$_['product_ad_special'] = 'Precio especial';
$_['product_ad_bestseller'] = 'Nuestros productos más vendidos';
$_['text_download_link'] = 'Para ver sus descargas, haga clic en el enlace de abajo:';

// Invoice
$_['date_format'] = 'd/m/Y';
$_['direction'] = 'ltr';
$_['decimal_point'] = '.';
$_['thousand_point'] = ',';
$_['text_invoice'] = 'Factura';
$_['text_proformat'] = 'Factura proforma';
$_['text_packingslip'] = 'Etiqueta de envío';
$_['text_store_vat'] = 'NIF:';
$_['text_store_company'] = 'ID de empresa:';
$_['text_url'] = 'URL:';
$_['text_company_id'] = 'ID de empresa:';
$_['text_tax_id'] = 'NIF:';
$_['text_order_detail'] = 'Detalles';
$_['text_invoice_no'] = 'Factura N°:';
$_['text_order_id'] = 'Pedido N°:';
$_['text_status'] = 'Estado:';
$_['text_date_added'] = 'Fecha pedido:';
$_['text_date_due'] = 'Fecha de vencimiento:';
$_['text_customer'] = 'Cliente:';
$_['text_customer_id'] = 'ID de cliente:';
$_['text_shipping_address'] = 'Dirección de envío';
$_['text_shipping_method'] = 'Modo de envío:';
$_['text_payment_address'] = 'Dirección de facturación';
$_['text_payment_method'] = 'Forma de Pago:';
$_['text_products'] = 'Productos:';
$_['text_total'] = 'Total:';
$_['text_instruction'] = 'Instrucciones';
$_['text_customer_comment'] = 'Comentario del cliente';
$_['text_email'] = 'Correo electrónico';
$_['text_telephone'] = 'Teléfono:';
$_['text_fax'] = 'Fax:';

// Column
$_['column_image'] = '';
$_['column_product'] = 'Producto';
$_['column_product_id']	= 'ID Producto';
$_['column_model'] = 'Modelo';
$_['column_manufacturer'] = 'Fabricante';
$_['column_description'] = 'Descripción';
$_['column_mpn'] = 'MPN';
$_['column_location'] = 'Localización';
$_['column_sku'] = 'SKU';
$_['column_upc'] = 'UPC';
$_['column_expected'] = 'Pedido';
$_['column_weight'] = 'Peso';
$_['column_quantity'] = 'Cantidad';
$_['column_slip_qty'] = 'Cant. ordenada';
$_['column_qty_check'] = 'Cant. enviado';
$_['column_price'] = 'Precio sin iVA';
$_['column_price_tax']		= 'Precio';
$_['column_tax']				= 'IVA';
$_['column_tax_total']		= 'IVA (total)';
$_['column_tax_rate']		= 'Tipo impositivo';
$_['column_total']				= 'Total sin IVA';
$_['column_total_tax']		= 'Total';
?>