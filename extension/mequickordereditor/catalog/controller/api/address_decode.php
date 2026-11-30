<?php
namespace Opencart\Catalog\Controller\Extension\Mequickordereditor\Api;

trait AddressDecode {
	protected function decodeEntities(string $value): string {
		return oc_decode_entities($value);
	}

	protected function decodeAddressPostFields(string $prefix): void {
		$fields = [
			$prefix . '_firstname',
			$prefix . '_lastname',
			$prefix . '_company',
			$prefix . '_address_1',
			$prefix . '_address_2',
			$prefix . '_city',
			$prefix . '_postcode',
		];

		foreach ($fields as $field) {
			if (!isset($this->request->post[$field]) || !is_string($this->request->post[$field])) {
				continue;
			}

			$this->request->post[$field] = oc_decode_entities($this->request->post[$field]);
		}
	}

	protected function decodeCustomerPostFields(): void {
		$fields = ['firstname', 'lastname', 'email', 'telephone'];

		foreach ($fields as $field) {
			if (!isset($this->request->post[$field]) || !is_string($this->request->post[$field])) {
				continue;
			}

			$this->request->post[$field] = oc_decode_entities($this->request->post[$field]);
		}
	}

	protected function decodeAddressSession(string $session_key): void {
		if (!isset($this->session->data[$session_key]) || !is_array($this->session->data[$session_key])) {
			return;
		}

		foreach (['firstname', 'lastname', 'company', 'address_1', 'address_2', 'city', 'postcode'] as $field) {
			if (!isset($this->session->data[$session_key][$field]) || !is_string($this->session->data[$session_key][$field])) {
				continue;
			}

			$this->session->data[$session_key][$field] = oc_decode_entities($this->session->data[$session_key][$field]);
		}
	}

	protected function decodeCustomerSession(): void {
		if (!isset($this->session->data['customer']) || !is_array($this->session->data['customer'])) {
			return;
		}

		foreach (['firstname', 'lastname', 'email', 'telephone'] as $field) {
			if (!isset($this->session->data['customer'][$field]) || !is_string($this->session->data['customer'][$field])) {
				continue;
			}

			$this->session->data['customer'][$field] = oc_decode_entities($this->session->data['customer'][$field]);
		}
	}

	protected function decodeOrderData(array $order_data): array {
		$fields = [
			'firstname',
			'lastname',
			'email',
			'telephone',
			'payment_firstname',
			'payment_lastname',
			'payment_company',
			'payment_address_1',
			'payment_address_2',
			'payment_city',
			'payment_postcode',
			'shipping_firstname',
			'shipping_lastname',
			'shipping_company',
			'shipping_address_1',
			'shipping_address_2',
			'shipping_city',
			'shipping_postcode',
		];

		foreach ($fields as $field) {
			if (isset($order_data[$field]) && is_string($order_data[$field])) {
				$order_data[$field] = oc_decode_entities($order_data[$field]);
			}
		}

		return $order_data;
	}
}
