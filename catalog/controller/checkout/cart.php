<?php
namespace Opencart\Catalog\Controller\Checkout;
/**
 * Class Cart
 *
 * Can be loaded using $this->load->controller('checkout/cart');
 *
 * @package Opencart\Catalog\Controller\Checkout
 */
class Cart extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('checkout/cart');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'))
		];

		$data['list'] = $this->load->controller('checkout/cart.getList');

		// GTM Data Layer - view_cart (GA4)
		$data['gtm_view_cart'] = [];
		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			$this->load->model('checkout/cart');
			$products = $this->model_checkout_cart->getProducts();
			$gtm_items = [];
			$idx = 0;
			foreach ($products as $product) {
				$unit_price = $this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax'));
				$gtm_items[] = [
					'item_id'       => (string)$product['product_id'],
					'item_name'     => $product['name'],
					'item_brand'    => $product['manufacturer_name'] ?? '',
					'item_category' => '',
					'price'         => round($unit_price, 2),
					'quantity'      => (int)$product['quantity'],
					'index'         => $idx++,
				];
			}
			$totals_arr = [];
			$taxes = $this->cart->getTaxes();
			$cart_total = 0;
			($this->model_checkout_cart->getTotals)($totals_arr, $taxes, $cart_total);
			$data['gtm_view_cart'] = [
				'event'     => 'view_cart',
				'ecommerce' => [
					'currency' => $this->session->data['currency'],
					'value'    => round($cart_total, 2),
					'items'    => $gtm_items,
				]
			];
		}

		$data['language'] = $this->config->get('config_language');

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('checkout/cart', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('checkout/cart');

		$this->response->setOutput($this->getList());
	}

	/**
	 * Get List
	 *
	 * @return string
	 */
	public function getList(): string {
		if (isset($this->session->data['error'])) {
			$data['error_warning'] = $this->session->data['error'];

			unset($this->session->data['error']);
		} else {
			$data['error_warning'] = '';
		}

		if (!$this->cart->hasStock() && (!$this->config->get('config_stock_checkout') || $this->config->get('config_stock_warning'))) {
			$data['error_stock'] = $this->language->get('error_stock');
		} else {
			$data['error_stock'] = '';
		}

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];

			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		if ($this->config->get('config_customer_price') && !$this->customer->isLogged()) {
			$data['attention'] = sprintf($this->language->get('text_login'), $this->url->link('account/login', 'language=' . $this->config->get('config_language')), $this->url->link('account/register', 'language=' . $this->config->get('config_language')));
		} else {
			$data['attention'] = '';
		}

		if ($this->config->get('config_cart_weight')) {
			$data['weight'] = $this->weight->format($this->cart->getWeight(), $this->config->get('config_weight_class_id'), $this->language->get('decimal_point'), $this->language->get('thousand_point'));
		} else {
			$data['weight'] = '';
		}

		$data['edit'] = $this->url->link('checkout/cart.edit', 'language=' . $this->config->get('config_language'));

		// Display prices
		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			$price_status = true;
		} else {
			$price_status = false;
		}

		// Image
		$this->load->model('tool/image');

		// Upload
		$this->load->model('tool/upload');

		// Cart
		$data['products'] = [];

		$this->load->model('checkout/cart');

		$products = $this->model_checkout_cart->getProducts();

		$total_saved_price = 0;
		$total_rrp = 0;

		foreach ($products as $product) {
			if ($product['option']) {
				foreach ($product['option'] as $key => $option) {
					if ($option['type'] != 'file') {
						$value = $option['value'];
					} else {
						$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

						if ($upload_info) {
							$value = $upload_info['name'];
						} else {
							$value = '';
						}
					}

					$product['option'][$key]['value'] = (oc_strlen($value) > 20 ? oc_substr($value, 0, 20) . '..' : $value);
				}
			}

			$subscription = '';

			if ($product['subscription'] && $price_status) {
				if ($product['subscription']['trial_status']) {
					$subscription .= sprintf($this->language->get('text_subscription_trial'), $product['subscription']['trial_price_text'], $product['subscription']['trial_cycle'], $product['subscription']['trial_frequency'], $product['subscription']['trial_duration']);
				}

				if ($product['subscription']['duration']) {
					$subscription .= sprintf($this->language->get('text_subscription_duration'), $product['subscription']['price_text'], $product['subscription']['cycle'], $product['subscription']['frequency'], $product['subscription']['duration']);
				} else {
					$subscription .= sprintf($this->language->get('text_subscription_cancel'), $product['subscription']['price_text'], $product['subscription']['cycle'], $product['subscription']['frequency']);
				}
			}

			if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
				$retail_price = $product['retail_price'];
			} else {
				$retail_price = 0;
			}


			if (!empty($product['special'])) {
                $price_with_tax   = $this->tax->calculate($product['special'], $product['tax_class_id'], $this->config->get('config_tax'));
                $retail_with_tax  = $this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax'));

                $saved_price = $retail_with_tax - $price_with_tax;
            } else {
                $price_with_tax   = $this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax'));
                $retail_with_tax  = $this->tax->calculate($product['retail_price'], $product['tax_class_id'], $this->config->get('config_tax'));

                $saved_price = $retail_with_tax - $price_with_tax;
            }
			
			if($retail_with_tax > 0){
				$total_saved_price += $saved_price * $product['quantity'];
			}

			if($retail_with_tax > 0){
				$total_rrp += $retail_with_tax * intval($product['quantity']);
			}

			$remove_value = round($price_with_tax * $product['quantity'], 2);
			$data['products'][] = [
				'thumb'        => $this->model_tool_image->resize($product['image'], $this->config->get('config_image_cart_width'), $this->config->get('config_image_cart_height')),
				'subscription' => $subscription,
				'stock'        => $product['stock_status'] ? true : !(!$this->config->get('config_stock_checkout') || $this->config->get('config_stock_warning')),
				'minimum'      => !$product['minimum_status'] ? sprintf($this->language->get('error_minimum'), $product['minimum']) : 0,
				'price'        => $price_status ? $product['price_text'] : '',
				'total'        => $price_status ? $product['total_text'] : '',
				'dangerous_good' => $product['dangerous_good'],
				'retail_price' => $this->currency->format($retail_with_tax, $this->session->data['currency']),
				'retail_price_int' => (int)$retail_with_tax,
				'freebie' => $product['freebie'],
				'href'         => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product['product_id']),
				'remove'       => $this->url->link('checkout/cart.remove', 'language=' . $this->config->get('config_language') . '&key=' . $product['cart_id']),
				'gtm_remove_from_cart' => $price_status ? [
					'event'     => 'remove_from_cart',
					'ecommerce' => [
						'currency' => $this->session->data['currency'],
						'value'    => $remove_value,
						'items'    => [
							[
								'item_id'       => (string)$product['product_id'],
								'item_name'     => $product['name'],
								'item_brand'    => $product['manufacturer_name'] ?? '',
								'item_category' => '',
								'price'         => round($price_with_tax, 2),
								'quantity'      => (int)$product['quantity'],
								'index'         => 0,
							]
						]
					]
				] : []
			] + $product;
		}

		$data['totals'] = [];

		$totals = [];
		$taxes = $this->cart->getTaxes();
		$total = 0;

		if($total_saved_price > 0){
			$data['total_saved_price'] = $this->currency->format($total_saved_price, $this->session->data['currency']);
			$data['total_saved_price_int'] = (double)$total_saved_price;
		} else {
			$data['total_saved_price'] = "";
		}

		if($total_rrp > 0){
			$data['total_rrp'] = $this->currency->format($total_rrp, $this->session->data['currency']);
		} else {
			$data['total_rrp'] = "";
		}
		
		$data['increment_quantity'] = $this->url->link('checkout/cart.increment_quantity', 'language=' . $this->config->get('config_language'));
		$data['decrement_quantity'] = $this->url->link('checkout/cart.decrement_quantity', 'language=' . $this->config->get('config_language'));
		$data['remove_cart'] = $this->url->link('checkout/cart.remove_cart', 'language=' . $this->config->get('config_language'));
		$data['clear'] = $this->url->link('common/cart.clear', 'language=' . $this->config->get('config_language'));
		// Display prices
		if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
			($this->model_checkout_cart->getTotals)($totals, $taxes, $total);

			foreach ($totals as $result) {
				$data['totals'][] = ['text' => $price_status ? $this->currency->format($result['value'], $this->session->data['currency']) : ''] + $result;
			}
		}

		$data['modules'] = [];

		// Extension
		$this->load->model('setting/extension');

		$extensions = $this->model_setting_extension->getExtensionsByType('total');

		foreach ($extensions as $extension) {
			$result = $this->load->controller('extension/' . $extension['extension'] . '/checkout/' . $extension['code']);

			if (!$result instanceof \Exception) {
				$data['modules'][] = $result;
			}
		}

		if ($products) {
			$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));
			$data['checkout'] = $this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language'));
		} else {
			$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));
		}

		return $this->load->view('checkout/cart_list', $data);
	}

	/**
	 * Add
	 *
	 * @return void
	 */
	public function add(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->post['product_id'])) {
			$product_id = (int)$this->request->post['product_id'];
		} else {
			$product_id = 0;
		}

		if (isset($this->request->post['quantity'])) {
			$quantity = (int)$this->request->post['quantity'];
		} else {
			$quantity = 1;
		}

		if (isset($this->request->post['option'])) {
			$option = array_filter((array)$this->request->post['option']);
		} else {
			$option = [];
		}

		if (isset($this->request->post['subscription_plan_id'])) {
			$subscription_plan_id = (int)$this->request->post['subscription_plan_id'];
		} else {
			$subscription_plan_id = 0;
		}

		// Product
		$this->load->model('catalog/product');
		
		$product_info = $this->model_catalog_product->getProduct($product_id);
		
		if ($product_info) {
			// If variant get master product
			if ($product_info['master_id']) {
				$product_id = $product_info['master_id'];
			}

			// Only use values in the override
			if (isset($product_info['override']['variant'])) {
				$override = $product_info['override']['variant'];
			} else {
				$override = [];
			}

			// Merge variant code with options
			foreach ($product_info['variant'] as $key => $value) {
				if (array_key_exists($key, $override)) {
					$option[$key] = $value;
				}
			}

			
			if((int)$product_info['practitioner'] === 1){
				if(!empty($this->request->post['practitioner_recom'])){
					if($this->request->post['practitioner_recom'] === 'yes'){
						$option['practitioner_recom'] = 'Yes';
					} else {
						$option['practitioner_recom'] = 'No';
						if (!empty($this->request->post['practitioner_q1'])) {
							$option['practitioner_q1'] = $this->request->post['practitioner_q1'];
						} else {
							$json['error']['practitioner_q1'] = "Please answer the health questionnaire";
						}
		
						if (!empty($this->request->post['practitioner_q2'])) {
							$option['practitioner_q2'] = $this->request->post['practitioner_q2'];
						} else {
							$json['error']['practitioner_q2'] = "Please answer the health questionnaire";
						}
		
						if (!empty($this->request->post['practitioner_q3'])) {
							$option['practitioner_q3'] = $this->request->post['practitioner_q3'];
						} else {
							$json['error']['practitioner_q3'] = "Please answer the health questionnaire";
						}
					}
				} else {
					$json['error']['practitioner_recom'] = "Please select an option";
				}
				
			}

			if($product_info['maximum'] > 0){
				
				if($this->request->post['quantity'] > $product_info['maximum'] || $this->cart->getProductQuantity($product_id) >= $product_info['maximum']){
					$json['error']['quantity'] = "Oops! You’ve reached the maximum quantity allowed for this product. Max quantity: " . $product_info['maximum'];
					
				}
			}

			$this->load->model('catalog/category');
			$is_at_product = $this->model_catalog_category->isProductInSmokingCessationRestrictedCategory($product_id);
			$requires_patient_profile = ((int)$product_info['prescription'] === 1 || (int)$product_info['nicotine_vaping'] === 1 || $is_at_product)
				&& ((int)$product_info['practitioner'] === 0);

			if ($requires_patient_profile) {
				
				if (isset($this->request->post['patient_profile']) && $this->request->post['patient_profile'] != "") {
					$this->load->model('account/profile');
					$profile = $this->model_account_profile->getProfile($this->request->post['patient_profile']);
					$option['patient_profile'] = $profile['patient_firstname']." ".$profile['patient_lastname'];
				} else {
					$json['error']['profile'] =  "Please select a profile";
				}

				if ((int)$product_info['animal_prescription'] === 1) {

					// ---------- AP product check ----------
					$ap_product_id = (!empty($this->session->data['ap_product_id']) && in_array($product_id, (array)$this->session->data['ap_product_id'], true)) ? 1 : 0;
				
					// ---------- Required fields ----------
					$post = $this->request->post;
					if (isset($post['patient_profile']) && $post['patient_profile'] != "") {
						$option['patient_profile'] = $profile['pet_name'];
					}

					if (!empty($post['prescription_status'])) {
						$option['prescription_status'] = $post['prescription_status'];
						$prescription_status = $post['prescription_status'];
					} else {
						$json['error']['prescription_status'] = "Prescription Status Required";
						$prescription_status = '';
					}
				
					if (!empty($post['animal_pres_agreement'])) {
						$option['animal_pres_agreement'] = $post['animal_pres_agreement'];
					} else {
						$json['error']['animal_pres_agreement'] = "Please check the box to confirm you understand.";
					}
				
					// ---------- File validation ----------
					if (!empty($post['animal_prescription_file2'])) {
						$option['animal_prescription_file2'] = $post['animal_prescription_file2'];
					} elseif ($prescription_status === 'New script (upload now)' && !$ap_product_id) {
						$json['error']['animal_prescription_file'] = "Animal Prescription Upload Required";
					}
				
				} else {
				
					$post = $this->request->post;
				
				// ---------- Script detail ----------
				if (empty($post['script_detail'])) {
					$json['error']['script_detail'] = "Please select an option";
				} else {
					$scriptDetailMap = [
						'T' => "I will supply or enter e-script token",
						'F' => "My script(s) are on file",
						'M' => "I will be mailing the script(s)",
						'C' => "I'm emailing a copy of the prescription to " . $this->config->get('config_email')
					];
					
					$option['script_detail'] = $scriptDetailMap[$post['script_detail']] ?? null;
					
					switch ($post['script_detail']) {
					
						case 'T':
							if (empty($post['e_script_token'])) {
								$json['error']['e_script_token'] = "Please enter a valid e-script token";
							}
							break;
					
						case 'M':
							if (empty($post['script_action'])) {
								$json['error']['script_action'] = "Please select an option";
								break;
							}
					
							$scriptActionMap = [
								'R' => "Return my Repeat Scripts",
								'K' => "Keep Script on File"
							];
					
							if (!isset($scriptActionMap[$post['script_action']])) {
								$json['error']['script_action'] = "Please select an option";
							} else {
								$option['script_action'] = $scriptActionMap[$post['script_action']];
							}
							break;
					
						case 'C':
						case 'F':
							// nothing extra to validate
							break;
					
						default:
							$json['error']['script_detail'] = "Please select an option";
					}
				}
					
				
					// ---------- E-script token ----------
					if (!empty($post['e_script_token'])) {
						$option['e_script_token'] = $post['e_script_token'];
					}
				}
			}

			// Validate options
			$product_options = $this->model_catalog_product->getOptions($product_id);

			foreach ($product_options as $product_option) {
				if ($product_option['required'] && empty($option[$product_option['product_option_id']])) {
					$json['error']['option_' . $product_option['product_option_id']] = sprintf($this->language->get('error_required'), $product_option['name']);
				} elseif (($product_option['type'] == 'text') && !empty($product_option['validation']) && !oc_validate_regex($option[$product_option['product_option_id']], $product_option['validation'])) {
					$json['error']['option_' . $product_option['product_option_id']] = sprintf($this->language->get('error_regex'), $product_option['name']);
				}
			}

			// HuntBee PSA: out-of-stock notify validation
			if ($this->config->get('module_psa_status') && is_file(DIR_EXTENSION . 'huntbee_psa/catalog/model/module/psa.php')) {
				$this->load->model('extension/huntbee_psa/module/psa');

				if (!$json) {
					$json_oosn = $this->model_extension_huntbee_psa_module_psa->product_notify_validation($product_id, $quantity, $option, $product_options);

					if ($json_oosn) {
						$json = $json_oosn;
					}
				}
			}

			// Validate subscription products
			$subscriptions = $this->model_catalog_product->getSubscriptions($product_id);

			if ($subscriptions && (!$subscription_plan_id || !in_array($subscription_plan_id, array_column($subscriptions, 'subscription_plan_id')))) {
				$json['error']['subscription'] = $this->language->get('error_subscription');
			}
		} else {
			$json['error']['warning'] = $this->language->get('error_product');
		}

		if (!$json) {
			$this->cart->add($product_id, $quantity, $option, $subscription_plan_id);

			// Promotion Manager: if prerequisite requirements are fulfilled, auto-add freebie(s)
			$this->load->model('extension/opencart/module/promotion_manager');
			$this->model_extension_opencart_module_promotion_manager->applyPromotionsAfterAdd();

			$json['success'] = sprintf($this->language->get('text_success'), $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id), $product_info['name'], $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language')));

			// Unset all shipping and payment methods
			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
			unset($this->session->data['payment_method']);
			unset($this->session->data['payment_methods']);
		} else {
			$json['redirect'] = $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id, true);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Edit
	 *
	 * @return void
	 */
	public function edit(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->post['key'])) {
			$key = (int)$this->request->post['key'];
		} else {
			$key = 0;
		}

		if (isset($this->request->post['quantity'])) {
			$quantity = (int)$this->request->post['quantity'];
		} else {
			$quantity = 1;
		}

		// Handles single item update
		$this->cart->update($key, $quantity);

		// Promotion Manager: remove freebies if prerequisite requirements no longer met
		$this->load->model('extension/opencart/module/promotion_manager');
		$this->model_extension_opencart_module_promotion_manager->removeFreebiesWhenPrerequisitesNotMet();

		if ($this->cart->hasProducts()) {
			$json['success'] = $this->language->get('text_edit');
		} else {
			$json['redirect'] = $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'), true);
		}

		unset($this->session->data['shipping_method']);
		unset($this->session->data['shipping_methods']);
		unset($this->session->data['payment_method']);
		unset($this->session->data['payment_methods']);
		unset($this->session->data['reward']);

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Remove
	 *
	 * @return void
	 */
	public function remove(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->get['key'])) {
			$key = (int)$this->request->get['key'];
		} else {
			$key = 0;
		}

		// Remove
		$this->cart->remove($key);

		// Promotion Manager: remove freebies if prerequisite requirements no longer met
		$this->load->model('extension/opencart/module/promotion_manager');
		$this->model_extension_opencart_module_promotion_manager->removeFreebiesWhenPrerequisitesNotMet();

		if ($this->cart->hasProducts()) {
			$json['success'] = $this->language->get('text_remove');
		} else {
			$json['redirect'] = $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'), true);
		}

		unset($this->session->data['shipping_method']);
		unset($this->session->data['shipping_methods']);
		unset($this->session->data['payment_method']);
		unset($this->session->data['payment_methods']);
		unset($this->session->data['reward']);

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function increment_quantity(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->post['key'])) {
			$key = (int)$this->request->post['key'];
		} else {
			$key = 0;
		}

		if (isset($this->request->post['key_product_id'])) {
			$key_product_id = (int)$this->request->post['key_product_id'];
		} else {
			$key_product_id = 0;
		}

		if (isset($this->request->post['quantity'])) {
			$quantity = (int)$this->request->post['quantity'];
			$edit_from_input = true;
		} else {
			$quantity = 1;
			$edit_from_input = false;
		}

		if (!$this->cart->has($key)) {
			$json['error'] = $this->language->get('error_product');
		}

		$maximum = $this->cart->getProductMaximum($key_product_id);
		
		if($maximum > 0){
			if($this->cart->getProductQuantity($key_product_id) >= $maximum){
				$json['error'] = "Oops! You’ve reached the maximum quantity allowed for this product. Max quantity: " . $maximum;
			}
		}

		if (!$json) {
			
			$this->cart->increment_quantity($key, $quantity, $edit_from_input);

			$this->load->model('extension/opencart/module/promotion_manager');
			$this->model_extension_opencart_module_promotion_manager->applyPromotionsAfterAdd();

			// Promotion Manager: remove freebies if prerequisite requirements no longer met
			$this->model_extension_opencart_module_promotion_manager->removeFreebiesWhenPrerequisitesNotMet();

			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
			 
			$json['success'] = $this->language->get('text_edit_qty');
			
			
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function decrement_quantity(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->post['key'])) {
			$key = (int)$this->request->post['key'];
		} else {
			$key = 0;
		}

		if (!$this->cart->has($key)) {
			$json['error'] = $this->language->get('error_product');
		}

		if (!$json) {

			$quantity = 1;
				
			$result = $this->cart->decrement_quantity($key, $quantity);

			// Promotion Manager: remove freebies if prerequisite requirements no longer met
			$this->load->model('extension/opencart/module/promotion_manager');
			$this->model_extension_opencart_module_promotion_manager->removeFreebiesWhenPrerequisitesNotMet();

			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);

			$json['success'] = $this->language->get('text_edit_qty');

		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function remove_cart(): void {
		$this->load->language('checkout/cart');

		$json = [];

		if (isset($this->request->post['key'])) {
			$key = (int)$this->request->post['key'];
		} else {
			$key = 0;
		}

		if (!$this->cart->has($key)) {
			$json['error'] = $this->language->get('error_product');
		}

		if (!$json) {
			$this->cart->remove($key);

			// Promotion Manager: remove freebies if prerequisite requirements no longer met
			$this->load->model('extension/opencart/module/promotion_manager');
			$this->model_extension_opencart_module_promotion_manager->removeFreebiesWhenPrerequisitesNotMet();

			$json['success'] = $this->language->get('text_remove');

			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
			unset($this->session->data['payment_method']);
			unset($this->session->data['payment_methods']);
			unset($this->session->data['reward']);

			$json['redirect'] = $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'), true);

		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
