<?php
namespace Opencart\Catalog\Model\Extension\Opencart\Shipping;
/**
 * Class Flat
 *
 * Can be called from $this->load->model('extension/opencart/shipping/flat');
 *
 * @package Opencart\Catalog\Model\Extension\Opencart\Shipping
 */
class Custom extends \Opencart\System\Engine\Model {
	/**
	 * Get Quote
	 *
	 * @param array<string, mixed> $address array of data
	 *
	 * @return array<string, mixed>
	 */

	public function checkIfMedcanProductFoundForMedcanApprovedTheme($product_id) {
		$this->load->model('catalog/product');
		$isMedcan = $this->model_catalog_product->isMedcanProduct($product_id);
		if($isMedcan > 0) {
			return true;
		}

		return false;
	}

	public function getMedcanShippingMethods(): array{
		$this->load->language('extension/opencart/shipping/custom');
		
		$method_data = [];
		$quote_data = [];
		$expressFreightCost =  15;

		if($this->cart->getWeight() > 5){
			
			$quote_data['cstartrackexpress'] = array(
				'code'         => 'custom.cstartrackexpress',
				'name'         => "Startrack Express",
				'cost'         => $expressFreightCost,
				'tax_class_id' => 0,
				'text'         => "<span style='color:#b3b3b3;'>".$this->currency->format($expressFreightCost, $this->session->data['currency'])."</span>",
			);
			

			$quote_data['ctollpriority' ] = array(
				'code'         => 'custom.ctollpriority',
				'name'        => "<span style='color:#b3b3b3;'> TG Express Priority </span>",
				'cost'         => $expressFreightCost,
				'tax_class_id' => 0,		
				'status'	   => 'disabled',
				'text'         => "<span style='color:#b3b3b3;'>".$this->currency->format($expressFreightCost, $this->session->data['currency'])."</span>"
			);

		} else {
			$quote_data['cstartrackexpress'] = array(
				'code'         => 'custom.cstartrackexpress',
				'name'         => "Startrack Express",
				'cost'         => $expressFreightCost,
				'tax_class_id' => 0,
				'text'         => $this->currency->format($expressFreightCost, $this->session->data['currency'])
			);

			$quote_data['ctollpriority' ] = array(
				'code'         => 'custom.ctollpriority',
				'name'        => "TG Express Priority",
				'cost'         => $expressFreightCost,
				'tax_class_id' => 0,		
				'status'	   => 'checked',
				'text'         => $this->currency->format($expressFreightCost, $this->session->data['currency'])
			);

		}

		$method_data = array(
			'code'       => 'custom',
			'title'      => $this->language->get('heading_title'),
			'name'       => $this->language->get('heading_title'),
			'quote'      => $quote_data,
			'sort_order' => $this->config->get('shipping_custom_sort_order'),
			'error'      => false
		);

		return $method_data;
	}

	public function getStandardCost(array $address): array {
		$quote = $this->getQuote($address);

		if (isset($quote['quote']['cflat']['cost'])) {
			return $quote;
		}

		return [];
	}

	public function getQuote(array $address): array {

		
		$this->load->language('extension/opencart/shipping/custom');

        $method_data = [];
		$status = $this->config->get('shipping_custom_status');

        if ((int)$address['country_id'] !== 13) {
			$status = false;
		}

		if (!$status) {
			return $method_data;
		}
        
        $this->load->model('catalog/product');

		$cart_weight = (float)$this->cart->getWeight();
		$cart_total  = (float)$this->cart->getTotal();

		$contains_prescription = 0;
		$cart_total = 0;
		$std_freight_cost = 0;
		

		foreach ($this->cart->getProducts() as $product) {

			if ($this->model_catalog_product->isFridgeline($product['product_id'])) {
				$status = false;
				break;
			}

			if($this->model_catalog_product->isMedcanProduct($product['product_id']) == true){
				return $this->getMedcanShippingMethods();
			}

			if ($this->model_catalog_product->isPrescription($product['product_id']) > 0) {
				if($product['animal_prescription'] != 1){
					$contains_prescription++;
				} 
			}

			if($this->model_catalog_product->isMedcanProduct($product['product_id']) == false){
				$cart_total += ($this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')) * $product['quantity']);
			}
		}

		if (!$status) {
			return $method_data;
		}


        if ($contains_prescription > 0) {
			$free_delivery_amt = (float)$this->config->get('shipping_custom_pbsfreeamt');
		} else {
			$free_delivery_amt = (float)$this->config->get('shipping_custom_freeamt');
		}

        if ($cart_total > $free_delivery_amt) {
			if ($cart_weight <= 5) {
				$std_freight_cost = 0;
			} elseif ($cart_weight <= 10) {
				$std_freight_cost = 6.99;
			} elseif ($cart_weight <= 20) {
				$std_freight_cost = 13.99;
			} else {
				$std_freight_cost = 13.99;
				$diff = ceil($cart_weight - 20);
				$std_freight_cost += $diff * 1.5;
			}
		} else {
			if ($cart_weight <= 3) {
				$std_freight_cost = 8.99;
			} elseif ($cart_weight <= 5) {
				$std_freight_cost = 11.99;
			} elseif ($cart_weight <= 10) {
				$std_freight_cost = 15.99;
			} elseif ($cart_weight <= 20) {
				$std_freight_cost = 21.99;
			} else {
				$std_freight_cost = 21.99;
				$diff = ceil($cart_weight - 20);
				$std_freight_cost += $diff * 1.5;
			}
		}
		
		

		
		if ($status) {
			$quote_data = [];

			$quote_data['cflat'] = [
				'code'         => 'custom.cflat',
				'name'         => $this->language->get('text_std_delivery'),
				'cost'         => $std_freight_cost,
				'tax_class_id' => 0,
				'text'         => $this->currency->format($std_freight_cost, $this->session->data['currency']),
			];

			$method_data = [
				'code'       => 'custom',
				'name'       => $this->language->get('heading_title'),
				'quote'      => $quote_data,
				'sort_order' => $this->config->get('shipping_custom_sort_order'),
				'error'      => false
			];
		}

		return $method_data;
	}
}
