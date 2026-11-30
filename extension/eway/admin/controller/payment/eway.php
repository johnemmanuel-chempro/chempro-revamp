<?php
namespace Opencart\Admin\Controller\Extension\Eway\Payment;
class Eway extends \Opencart\System\Engine\Controller{

	private const SETTLEMENT_RANGE_MAX_DAYS = 31;

	/** Order status ID used by "Set to New" on the eWAY Payments report. */
	private const PAYMENTS_SET_NEW_ORDER_STATUS_ID = 17;

	private $error = array();

	public function index() {
		$this->load->language('extension/eway/payment/eway');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && ($this->validate())) {
			if (empty($this->request->post['payment_eway_cron_token'])) {
				$this->request->post['payment_eway_cron_token'] = $this->generateEwayCronToken();
			}

			$this->model_setting_setting->editSetting('payment_eway', $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'], true));
		}

		$this->load->model('localisation/geo_zone');

		$data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		if (isset($this->error['username'])) {
			$data['error_username'] = $this->error['username'];
		} else {
			$data['error_username'] = '';
		}

		if (isset($this->error['password'])) {
			$data['error_password'] = $this->error['password'];
		} else {
			$data['error_password'] = '';
		}

		if (isset($this->error['payment_type'])) {
			$data['error_payment_type'] = $this->error['payment_type'];
		} else {
			$data['error_payment_type'] = '';
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/eway/payment/eway', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['action'] = $this->url->link('extension/eway/payment/eway', 'user_token=' . $this->session->data['user_token'], true);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'], true);
		$data['compare'] = $this->url->link('extension/eway/payment/eway|compare', 'user_token=' . $this->session->data['user_token'], true);
		$data['payments'] = $this->url->link('extension/eway/payment/eway|payments', 'user_token=' . $this->session->data['user_token'], true);
		$data['button_payments'] = $this->language->get('button_payments');
		$data['settlements'] = $this->url->link('extension/eway/payment/eway|settlements', 'user_token=' . $this->session->data['user_token'], true);
		$data['button_settlements'] = $this->language->get('button_settlements');

		if (isset($this->request->post['payment_eway_payment_gateway'])) {
			$data['payment_eway_payment_gateway'] = $this->request->post['payment_eway_payment_gateway'];
		} else {
			$data['payment_eway_payment_gateway'] = $this->config->get('payment_eway_payment_gateway');
		}

		if (isset($this->request->post['payment_eway_paymode'])) {
			$data['payment_eway_paymode'] = $this->request->post['payment_eway_paymode'];
		} else {
			$data['payment_eway_paymode'] = $this->config->get('payment_eway_paymode');
		}

		if (isset($this->request->post['payment_eway_test'])) {
			$data['payment_eway_test'] = $this->request->post['payment_eway_test'];
		} else {
			$data['payment_eway_test'] = $this->config->get('payment_eway_test');
		}

		if (isset($this->request->post['payment_eway_payment_type'])) {
			$data['payment_eway_payment_type'] = $this->request->post['payment_eway_payment_type'];
		} else {
			$data['payment_eway_payment_type'] = $this->config->get('payment_eway_payment_type');
		}

		if (isset($this->request->post['payment_eway_transaction'])) {
			$data['payment_eway_transaction'] = $this->request->post['payment_eway_transaction'];
		} else {
			$data['payment_eway_transaction'] = $this->config->get('payment_eway_transaction');
		}

		if (isset($this->request->post['payment_eway_standard_geo_zone_id'])) {
			$data['payment_eway_standard_geo_zone_id'] = $this->request->post['payment_eway_standard_geo_zone_id'];
		} else {
			$data['payment_eway_standard_geo_zone_id'] = $this->config->get('payment_eway_standard_geo_zone_id');
		}

		if (isset($this->request->post['payment_eway_order_status_id'])) {
			$data['payment_eway_order_status_id'] = $this->request->post['payment_eway_order_status_id'];
		} else {
			$data['payment_eway_order_status_id'] = $this->config->get('payment_eway_order_status_id');
		}

		if (isset($this->request->post['payment_eway_order_status_refunded_id'])) {
			$data['payment_eway_order_status_refunded_id'] = $this->request->post['payment_eway_order_status_refunded_id'];
		} else {
			$data['payment_eway_order_status_refunded_id'] = $this->config->get('payment_eway_order_status_refunded_id');
		}

		if (isset($this->request->post['payment_eway_order_status_auth_id'])) {
			$data['payment_eway_order_status_auth_id'] = $this->request->post['payment_eway_order_status_auth_id'];
		} else {
			$data['payment_eway_order_status_auth_id'] = $this->config->get('payment_eway_order_status_auth_id');
		}

		if (isset($this->request->post['payment_eway_order_status_fraud_id'])) {
			$data['payment_eway_order_status_fraud_id'] = $this->request->post['payment_eway_order_status_fraud_id'];
		} else {
			$data['payment_eway_order_status_fraud_id'] = $this->config->get('payment_eway_order_status_fraud_id');
		}

		if (isset($this->request->post['payment_eway_transaction_method'])) {
			$data['payment_eway_transaction_method'] = $this->request->post['payment_eway_transaction_method'];
		} else {
			$data['payment_eway_transaction_method'] = $this->config->get('payment_eway_transaction_method');
		}

		if (isset($this->request->post['payment_eway_username'])) {
			$data['payment_eway_username'] = $this->request->post['payment_eway_username'];
		} else {
			$data['payment_eway_username'] = $this->config->get('payment_eway_username');
		}

		if (isset($this->request->post['payment_eway_password'])) {
			$data['payment_eway_password'] = $this->request->post['payment_eway_password'];
		} else {
			$data['payment_eway_password'] = $this->config->get('payment_eway_password');
		}

		if (isset($this->request->post['payment_eway_cron_token'])) {
			$data['payment_eway_cron_token'] = $this->request->post['payment_eway_cron_token'];
		} else {
			$data['payment_eway_cron_token'] = $this->config->get('payment_eway_cron_token');
		}

		if (!$data['payment_eway_cron_token']) {
			$data['payment_eway_cron_token'] = $this->generateEwayCronToken();
		}

		$separator = version_compare(VERSION, '4.0.2.0', '>=') ? '.' : '|';
		$catalog_base = defined('HTTP_CATALOG') ? HTTP_CATALOG : (string)$this->config->get('config_url');
		$catalog_base = rtrim($catalog_base, '/') . '/';
		$cron_key = hash('sha256', 'eway_settlement_cron|' . $data['payment_eway_cron_token']);
		$data['payment_eway_settlement_cron_url'] = $catalog_base . 'index.php?route=extension/eway/payment/eway' . $separator . 'settlementsCron&key=' . rawurlencode($cron_key);

		if (isset($this->request->post['payment_eway_status'])) {
			$data['payment_eway_status'] = $this->request->post['payment_eway_status'];
		} else {
			$data['payment_eway_status'] = $this->config->get('payment_eway_status');
		}

		if (isset($this->request->post['payment_eway_sort_order'])) {
			$data['payment_eway_sort_order'] = $this->request->post['payment_eway_sort_order'];
		} else {
			$data['payment_eway_sort_order'] = $this->config->get('payment_eway_sort_order');
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/eway/payment/eway', $data));
	}

	public function install() {
		$this->load->model('extension/eway/payment/eway');
		$this->model_extension_eway_payment_eway->install();

		$this->load->model('setting/setting');

		if (!$this->config->get('payment_eway_cron_token')) {
			$this->model_setting_setting->editValue('payment_eway', 'payment_eway_cron_token', $this->generateEwayCronToken());
		}
	}

	public function uninstall() {
		$this->load->model('extension/eway/payment/eway');
		$this->model_extension_eway_payment_eway->uninstall();
	}

	// Legacy 2.0.0
	public function orderAction() {
		return $this->order();
	}

	// Legacy 2.0.3
	public function action() {
		return $this->order();
	}

	public function order() {
		if ($this->config->get('payment_eway_status')) {
			$this->load->model('extension/eway/payment/eway');

			$eway_order = $this->model_extension_eway_payment_eway->getOrder($this->request->get['order_id']);

			if (!empty($eway_order)) {
				$this->load->language('extension/eway/payment/eway');

				$eway_order['total'] = $eway_order['amount'];
				$eway_order['total_formatted'] = $this->currency->format($eway_order['amount'], $eway_order['currency_code'], 1, true);

				$eway_order['total_captured'] = $this->model_extension_eway_payment_eway->getTotalCaptured($eway_order['eway_order_id']);
				$eway_order['total_captured_formatted'] = $this->currency->format($eway_order['total_captured'], $eway_order['currency_code'], 1, true);

				$eway_order['uncaptured'] = $eway_order['total'] - $eway_order['total_captured'];

				$eway_order['total_refunded'] = $this->model_extension_eway_payment_eway->getTotalRefunded($eway_order['eway_order_id']);
				$eway_order['total_refunded_formatted'] = $this->currency->format($eway_order['total_refunded'], $eway_order['currency_code'], 1, true);

				$eway_order['unrefunded'] = $eway_order['total_captured'] - $eway_order['total_refunded'];

				$payment_type_label = strtoupper($this->formatEwayPaymentTypeLabel(
					$this->extractEwayPaymentType(isset($eway_order['debug_data']) ? (string)$eway_order['debug_data'] : '')
				));

				$data['text_payment_info'] = $this->language->get('text_payment_info');
				$data['text_order_total'] = $this->language->get('text_order_total');
				$data['text_void_status'] = $this->language->get('text_void_status');
				$data['text_transactions'] = $this->language->get('text_transactions');
				$data['text_column_amount'] = $this->language->get('text_column_amount');
				$data['text_column_type'] = $this->language->get('text_column_type');
				$data['text_column_payment_type'] = $this->language->get('text_column_payment_type');
				$data['text_column_created'] = $this->language->get('text_column_created');
				$data['text_column_transactionid'] = $this->language->get('text_column_transactionid');
				$data['btn_refund'] = $this->language->get('btn_refund');
				$data['btn_capture'] = $this->language->get('btn_capture');
				$data['text_confirm_refund'] = $this->language->get('text_confirm_refund');
				$data['text_confirm_capture'] = $this->language->get('text_confirm_capture');

				$data['text_total_captured'] = $this->language->get('text_total_captured');
				$data['text_total_refunded'] = $this->language->get('text_total_refunded');
				$data['text_capture_status'] = $this->language->get('text_capture_status');
				$data['text_refund_status'] = $this->language->get('text_refund_status');

				$data['text_empty_refund'] = $this->language->get('text_empty_refund');
				$data['text_empty_capture'] = $this->language->get('text_empty_capture');
				$data['eway_payment_type_label'] = $payment_type_label;

				$data['eway_order'] = $eway_order;
				$data['user_token'] = $this->session->data['user_token'];
				$data['order_id'] = (int)$this->request->get['order_id'];

				return $this->load->view('extension/eway/payment/eway_order', $data);
			}
		}
	}

	public function refund() {
		$this->load->language('extension/eway/payment/eway');

		$order_id = $this->request->post['order_id'];
		$refund_amount = (double)$this->request->post['refund_amount'];

		if ($order_id && $refund_amount > 0) {
			$this->load->model('extension/eway/payment/eway');
			$result = $this->model_extension_eway_payment_eway->refund($order_id, $refund_amount);

			// Check if any error returns
			if (isset($result->Errors) || $result === false) {
				$json['error'] = true;
				$reason = '';
				if ($result === false) {
					$reason = $this->language->get('text_unknown_failure');
				} else {
					$errors = explode(',', $result->Errors);
					foreach ($errors as $error) {
						$reason .= $this->language->get('text_card_message_' . $result->Errors);
					}
				}
				$json['message'] = $this->language->get('text_refund_failed') . $reason;
			} else {
				$eway_order = $this->model_extension_eway_payment_eway->getOrder($order_id);
				$this->model_extension_eway_payment_eway->addTransaction($eway_order['eway_order_id'], $result->Refund->TransactionID, 'refund', $result->Refund->TotalAmount / 100, $eway_order['currency_code']);

				$total_captured = $this->model_extension_eway_payment_eway->getTotalCaptured($eway_order['eway_order_id']);
				$total_refunded = $this->model_extension_eway_payment_eway->getTotalRefunded($eway_order['eway_order_id']);
				$refund_status = 0;

				if ($total_captured == $total_refunded) {
					$refund_status = 1;
					$this->model_extension_eway_payment_eway->updateRefundStatus($eway_order['eway_order_id'], $refund_status);
				}

				$json['data'] = array();
				$json['data']['transactionid'] = $result->TransactionID;
				$json['data']['created'] = date("Y-m-d H:i:s");
				$json['data']['amount'] = number_format($refund_amount, 2, '.', '');
				$json['data']['total_refunded_formatted'] = $this->currency->format($total_refunded, $eway_order['currency_code'], 1, true);
				$json['data']['refund_status'] = $refund_status;
				$json['data']['remaining'] = $total_captured - $total_refunded;
				$json['message'] = $this->language->get('text_refund_success');
				$json['error'] = false;

				if($json['data']['remaining'] > 0){
					$comment = 'Order has been partially refunded. | Refunded amount: ' . $this->currency->format($json['data']['amount'], $eway_order['currency_code'], 1, true);
					$order_status_id = 36;
				}else{
					$comment = 'Order has been fully refunded.';
					$order_status_id = 11;
				}

				$this->db->query("INSERT INTO ".DB_PREFIX."order_history (order_id, order_status_id, notify, comment, date_added, user_id)
	            VALUES (".$order_id.",".$order_status_id.",0, '".$comment."', NOW(), '". $this->user->getId() ."')");
				
				$this->db->query("UPDATE ".DB_PREFIX."order SET order_status_id = ".$order_status_id." WHERE order_id = ".$order_id);
			}
		} else {
			$json['error'] = true;
			$json['message'] = 'Missing data';
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function capture() {
		$this->load->language('extension/eway/payment/eway');

		$order_id = $this->request->post['order_id'];
		$capture_amount = (float)$this->request->post['capture_amount'];

		if ($order_id && $capture_amount > 0) {
			$this->load->model('extension/payment/eway');
			$eway_order = $this->model_extension_eway_payment_eway->getOrder($order_id);
			$result = $this->model_extension_eway_payment_eway->capture($order_id, $capture_amount, $eway_order['currency_code']);

			// Check if any error returns
			if (isset($result->Errors) || $result === false) {
				$json['error'] = true;
				$reason = '';
				if ($result === false) {
					$reason = $this->language->get('text_unknown_failure');
				} else {
					$errors = explode(',', $result->Errors);
					foreach ($errors as $error) {
						$reason .= $this->language->get('text_card_message_' . $result->Errors);
					}
				}
				$json['message'] = $this->language->get('text_capture_failed') . $reason;
			} else {
				$this->model_extension_eway_payment_eway->addTransaction($eway_order['eway_order_id'], $result->TransactionID, 'payment', $capture_amount, $eway_order['currency_code']);

				$total_captured = $this->model_extension_eway_payment_eway->getTotalCaptured($eway_order['eway_order_id']);
				$total_refunded = $this->model_extension_eway_payment_eway->getTotalRefunded($eway_order['eway_order_id']);

				$remaining = $eway_order['amount'] - $capture_amount;
				if ($remaining <= 0) {
					$remaining = 0;
				}

				$this->model_extension_eway_payment_eway->updateCaptureStatus($eway_order['eway_order_id'], 1);
				$this->model_extension_eway_payment_eway->updateTransactionId($eway_order['eway_order_id'], $result->TransactionID);

				$json['data'] = array();
				$json['data']['transactionid'] = $result->TransactionID;
				$json['data']['created'] = date("Y-m-d H:i:s");
				$json['data']['amount'] = $capture_amount;
				$json['data']['total_captured_formatted'] = $this->currency->format($total_captured, $eway_order['currency_code'], 1, true);
				$json['data']['capture_status'] = 1;
				$json['data']['remaining'] = $remaining;
				$json['message'] = $this->language->get('text_capture_success');
				$json['error'] = false;
			}
		} else {
			$json['error'] = true;
			$json['message'] = 'Missing data';
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
	
	public function settlements() {
		$this->load->language('extension/eway/payment/eway');

		$this->document->setTitle($this->language->get('heading_title_settlements'));

		$this->load->model('extension/eway/payment/eway');

		$data['breadcrumbs'] = array();
		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);
		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'], true)
		);
		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/eway/payment/eway', 'user_token=' . $this->session->data['user_token'], true)
		);
		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title_settlements'),
			'href' => $this->url->link('extension/eway/payment/eway|settlements', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['action'] = $this->url->link('extension/eway/payment/eway|settlements', 'user_token=' . $this->session->data['user_token'], false);
		$data['user_token'] = $this->session->data['user_token'];
		$data['back'] = $this->url->link('extension/eway/payment/eway', 'user_token=' . $this->session->data['user_token'], true);
		$data['payments'] = $this->url->link('extension/eway/payment/eway|payments', 'user_token=' . $this->session->data['user_token'], true);
		$data['button_cancel'] = $this->language->get('button_cancel');
		$data['button_payments'] = $this->language->get('button_payments');

		$data['heading_title_settlements'] = $this->language->get('heading_title_settlements');
		$data['entry_settlement_date_from'] = $this->language->get('entry_settlement_date_from');
		$data['entry_settlement_date_to'] = $this->language->get('entry_settlement_date_to');
		$data['button_settlement_search'] = $this->language->get('button_settlement_search');
		$data['text_settlement_range_note'] = $this->language->get('text_settlement_range_note');
		$data['text_settlement_transaction_lookup_heading'] = $this->language->get('text_settlement_transaction_lookup_heading');
		$data['text_no_settlement_data'] = $this->language->get('text_no_settlement_data');
		$data['text_settlement_summaries'] = $this->language->get('text_settlement_summaries');
		$data['text_settlement_transactions_heading'] = $this->language->get('text_settlement_transactions_heading');

		$data['column_settlement_query_date'] = $this->language->get('column_settlement_query_date');
		$data['column_settlement_id'] = $this->language->get('column_settlement_id');
		$data['column_currency'] = $this->language->get('column_currency');
		$data['column_total_credit'] = $this->language->get('column_total_credit');
		$data['column_total_debit'] = $this->language->get('column_total_debit');
		$data['column_total_balance'] = $this->language->get('column_total_balance');
		$data['column_txn_id'] = $this->language->get('column_txn_id');
		$data['column_txn_reference'] = $this->language->get('column_txn_reference');
		$data['column_invoice_reference'] = $this->language->get('column_invoice_reference');
		$data['column_invoice_number'] = $this->language->get('column_invoice_number');
		$data['column_amount'] = $this->language->get('column_amount');
		$data['column_card_type'] = $this->language->get('column_card_type');
		$data['column_txn_type'] = $this->language->get('column_txn_type');
		$data['column_txn_datetime'] = $this->language->get('column_txn_datetime');

		$today = date('Y-m-d');
		$date_from = $today;
		$date_to = $today;

		$post = isset($this->request->post) && is_array($this->request->post) ? $this->request->post : array();
		$get = isset($this->request->get) && is_array($this->request->get) ? $this->request->get : array();

		if (
			isset($this->request->server['REQUEST_METHOD'])
			&& $this->request->server['REQUEST_METHOD'] === 'POST'
			&& (isset($post['settlement_date_from']) || isset($post['settlement_date_to']) || isset($post['settlement_date']))
		) {
			if (isset($post['settlement_date_from'])) {
				$date_from = (string)$post['settlement_date_from'];
			}
			if (isset($post['settlement_date_to'])) {
				$date_to = (string)$post['settlement_date_to'];
			}
			if (isset($post['settlement_date']) && !isset($post['settlement_date_from']) && !isset($post['settlement_date_to'])) {
				$date_from = $date_to = (string)$post['settlement_date'];
			}
		} else {
			if (isset($get['settlement_date_from'])) {
				$date_from = (string)$get['settlement_date_from'];
			}
			if (isset($get['settlement_date_to'])) {
				$date_to = (string)$get['settlement_date_to'];
			}
			if (isset($get['settlement_date']) && !isset($get['settlement_date_from']) && !isset($get['settlement_date_to'])) {
				$date_from = $date_to = (string)$get['settlement_date'];
			}
		}

		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
			$date_from = $today;
		}
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
			$date_to = $today;
		}

		$data['settlement_date_from'] = $date_from;
		$data['settlement_date_to'] = $date_to;
		$data['settlement_error'] = '';
		$data['settlement_warnings'] = array();
		$data['settlement_transaction_warnings'] = array();
		$data['summaries'] = array();
		$data['settlement_transactions'] = array();
		$data['settlement_has_rows'] = false;

		$days = $this->buildSettlementDayRange($date_from, $date_to);

		if ($days === false) {
			$data['settlement_error'] = $this->language->get('error_settlement_range_max');
		} else {
			$sync = $this->model_extension_eway_payment_eway->runSettlementSync($days, array(
				'text_no_response' => $this->language->get('text_settlement_no_response'),
				'text_transaction_lookup_failed' => $this->language->get('text_settlement_transaction_lookup_failed'),
			));

			$data['summaries'] = $sync['summaries'];
			$data['settlement_transactions'] = $sync['settlement_transactions'];
			$data['settlement_has_rows'] = $sync['settlement_has_rows'];
			$data['settlement_warnings'] = $sync['warnings'];
			$data['settlement_transaction_warnings'] = $sync['transaction_warnings'];

			if (!$data['settlement_has_rows'] && $data['settlement_warnings'] !== array()) {
				$data['settlement_error'] = implode(' ', $data['settlement_warnings']);
				$data['settlement_warnings'] = array();
			}
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/eway/payment/eway_settlements', $data));
	}

	public function payments() {
		$this->load->language('extension/eway/payment/eway');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('extension/eway/payment/eway');

		$data['breadcrumbs'] = array();
		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);
		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'], true)
		);
		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/eway/payment/eway', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['back'] = $this->url->link('extension/eway/payment/eway', 'user_token=' . $this->session->data['user_token'], true);
		$data['settlements'] = $this->url->link('extension/eway/payment/eway|settlements', 'user_token=' . $this->session->data['user_token'], true);
		$data['button_cancel'] = $this->language->get('button_cancel');
		$data['button_settlements'] = $this->language->get('button_settlements');

		$data['heading_title_payments'] = $this->language->get('heading_title_payments');
		$data['text_no_transactions'] = $this->language->get('text_no_transactions');
		$data['text_payments_help'] = $this->language->get('text_payments_help');
		$data['column_order_id'] = $this->language->get('column_order_id');
		$data['column_customer'] = $this->language->get('column_customer');
		$data['column_email'] = $this->language->get('column_email');
		$data['column_payment_method'] = $this->language->get('column_payment_method');
		$data['column_order_status'] = $this->language->get('column_order_status');
		$data['column_eway_date'] = $this->language->get('column_eway_date');
		$data['column_eway_transaction_id'] = $this->language->get('column_eway_transaction_id');
		$data['column_action'] = $this->language->get('column_action');
		$data['button_view_order'] = $this->language->get('button_view_order');
		$data['button_view'] = $this->language->get('button_view');
		$data['button_set_order_new'] = $this->language->get('button_set_order_new');
		$data['text_set_order_new_confirm'] = $this->language->get('text_set_order_new_confirm');
		$data['action_set_order_new'] = $this->url->link('extension/eway/payment/eway|setOrderStatusNew', 'user_token=' . $this->session->data['user_token'], true);
		$data['payments_can_modify_order'] = $this->user->hasPermission('modify', 'sale/order');
		$data['payments_can_access_order'] = $this->user->hasPermission('access', 'sale/order');

		$data['transactions'] = array();

		if (isset($this->request->get['page']) && (int)$this->request->get['page'] > 0) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		$limit = 10;
		$order_total = $this->model_extension_eway_payment_eway->getTotalSettlements();
		$settlements = $this->model_extension_eway_payment_eway->getSettlementsForPaymentsList(($page - 1) * $limit, $limit);
		$text_order_status_missing = $this->language->get('text_payment_order_status_missing');

		foreach ($settlements as $row) {
			$parsed_order_id = $this->parseOrderIdFromEwaySettlement($row);
			$order_brief = $parsed_order_id > 0
				? $this->model_extension_eway_payment_eway->getOrderBriefForPayments($parsed_order_id)
				: array();

			$created = '';

			if (!empty($row['transaction_datetime'])) {
				$created = (string)$row['transaction_datetime'];
			} elseif (!empty($row['date_added'])) {
				$created = (string)$row['date_added'];
			}

			$eway_transaction_id = isset($row['transaction_id']) ? (string)$row['transaction_id'] : '';

			$order_href = '';

			if ($parsed_order_id > 0 && $order_brief !== array()) {
				$order_href = $this->url->link('sale/order|info', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . $parsed_order_id, false);
			}

			$order_status_raw = $order_brief !== array() ? trim((string)($order_brief['order_status_name'] ?? '')) : '';
			$order_status_id = $order_brief !== array() ? (int)($order_brief['order_status_id'] ?? -1) : -1;
			$used_missing_label = ($order_status_raw === '');
			$order_status = $used_missing_label ? $text_order_status_missing : $order_status_raw;

			$order_status_class = '';

			if ($used_missing_label
				|| $order_status_id === 0
				|| strcasecmp($order_status, 'Incomplete') === 0) {
				$order_status_class = 'text-danger fw-bold';
			} else {
				$order_status_class = 'text-success';
			}

			$order_status_missing = ($order_status_id === 0 || $order_status_raw === '');

			$data['transactions'][] = array(
				'order_id' => $parsed_order_id > 0 ? $parsed_order_id : '',
				'order_href' => $order_href,
				'has_order_admin' => $parsed_order_id > 0 && $order_brief !== array(),
				'show_set_order_new' => $parsed_order_id > 0 && $order_brief !== array()
					&& $order_status_missing
					&& $order_status_id !== self::PAYMENTS_SET_NEW_ORDER_STATUS_ID,
				'customer' => $order_brief !== array() ? trim(((string)$order_brief['firstname']) . ' ' . ((string)$order_brief['lastname'])) : '',
				'email' => $order_brief !== array() ? (string)$order_brief['email'] : '',
				'payment_method' => $order_brief !== array() ? $this->paymentMethodDisplayName((string)$order_brief['payment_method']) : '',
				'order_status' => $order_status,
				'order_status_class' => $order_status_class,
				'created' => $created,
				'eway_transaction_id' => $eway_transaction_id
			);
		}

		$url = '';

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $order_total,
			'page'  => $page,
			'limit' => $limit,
			'url'   => $this->url->link('extension/eway/payment/eway|payments', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf(
			$this->language->get('text_pagination'),
			($order_total) ? (($page - 1) * $limit) + 1 : 0,
			((($page - 1) * $limit) > ($order_total - $limit)) ? $order_total : ((($page - 1) * $limit) + $limit),
			$order_total,
			ceil($order_total / $limit)
		);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/eway/payment/eway_payments', $data));
		
	}

	/**
	 * POST: set order status to {@see PAYMENTS_SET_NEW_ORDER_STATUS_ID} without notify (DB update + order_history row; no catalog CURL).
	 */
	public function setOrderStatusNew() {
		$this->load->language('extension/eway/payment/eway');

		if (!isset($this->session->data['user_token']) || !isset($this->request->get['user_token'])
			|| !hash_equals($this->session->data['user_token'], (string)$this->request->get['user_token'])) {
			$this->response->redirect($this->url->link('common/login', '', true));

			return;
		}

		if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
			$this->response->redirect($this->url->link('extension/eway/payment/eway|payments', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		if (!$this->user->hasPermission('modify', 'sale/order')) {
			$this->session->data['error'] = $this->language->get('error_permission_order_action');

			$this->response->redirect($this->url->link('extension/eway/payment/eway|payments', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$order_id = (int)($this->request->post['order_id'] ?? 0);

		if ($order_id < 1) {
			$this->session->data['error'] = $this->language->get('error_payment_order_required');

			$this->response->redirect($this->url->link('extension/eway/payment/eway|payments', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$this->load->model('sale/order');

		$order_info = $this->model_sale_order->getOrder($order_id);

		if (empty($order_info['order_id'])) {
			$this->session->data['error'] = $this->language->get('error_payment_order_required');

			$this->response->redirect($this->url->link('extension/eway/payment/eway|payments', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$this->load->model('extension/eway/payment/eway');

		$order_brief = $this->model_extension_eway_payment_eway->getOrderBriefForPayments($order_id);
		$order_status_raw = $order_brief !== array() ? trim((string)($order_brief['order_status_name'] ?? '')) : '';
		$order_status_id = $order_brief !== array() ? (int)($order_brief['order_status_id'] ?? -1) : -1;
		$order_status_missing = ($order_status_id === 0 || $order_status_raw === '');

		if (!$order_status_missing || $order_status_id === self::PAYMENTS_SET_NEW_ORDER_STATUS_ID) {
			$this->session->data['error'] = $this->language->get('error_payment_order_status_not_missing');

			$this->response->redirect($this->url->link('extension/eway/payment/eway|payments', 'user_token=' . $this->session->data['user_token'], true));

			return;
		}

		$new_status_id = self::PAYMENTS_SET_NEW_ORDER_STATUS_ID;
		$comment = $this->language->get('text_eway_payments_history_comment_new');
		$user_id = (int)$this->user->getId();

		try {
			// `{DB_PREFIX}order` is the main order row (e.g. `oc_order`): set status + touch date_modified.
			$this->db->query(
				"UPDATE `" . DB_PREFIX . "order` SET `order_status_id` = '" . (int)$new_status_id . "', `date_modified` = NOW() WHERE `order_id` = '" . (int)$order_id . "'"
			);

			if ($this->db->countAffected() < 1) {
				throw new \RuntimeException('No matching order row in `' . DB_PREFIX . 'order` for order_id ' . $order_id . '.');
			}

			$this->db->query(
				"INSERT INTO `" . DB_PREFIX . "order_history` SET `order_id` = '" . (int)$order_id . "', `order_status_id` = '" . (int)$new_status_id . "', `notify` = '0', `comment` = '" . $this->db->escape($comment) . "', `date_added` = NOW(), `user_id` = '" . $user_id . "'"
			);
			$this->session->data['success'] = $this->language->get('text_payments_set_new_success');
		} catch (\Throwable $e) {
			$this->session->data['error'] = $this->language->get('text_payments_set_new_error') . ' (' . $e->getMessage() . ')';
		}

		$this->response->redirect($this->url->link('extension/eway/payment/eway|payments', 'user_token=' . $this->session->data['user_token'], true));
	}

	/**
	 * Read eWAY PaymentInstrument.PaymentType from stored GetAccessCodeResult JSON (debug_data).
	 */
	private function extractEwayPaymentType(string $debug_data): string {
		$debug_data = trim($debug_data);

		if ($debug_data === '') {
			return '';
		}

		$decoded = json_decode($debug_data, true);

		if (!is_array($decoded)) {
			return '';
		}

		if (!empty($decoded['PaymentInstrument']['PaymentType'])) {
			return (string)$decoded['PaymentInstrument']['PaymentType'];
		}

		if (!empty($decoded['PaymentInstrument']['paymentType'])) {
			return (string)$decoded['PaymentInstrument']['paymentType'];
		}

		return '';
	}

	/**
	 * Map eWAY PaymentInstrument.PaymentType to display label.
	 */
	private function formatEwayPaymentTypeLabel(string $payment_type): string {
		switch (strtolower(trim($payment_type))) {
			case 'applepay':
				return 'apple pay';
			case 'googlepay':
				return 'google pay';
			case 'creditcard':
			case '':
				return 'card payment';
			default:
				return 'card payment';
		}
	}

	/**
	 * OpenCart 4 stores `order.payment_method` as JSON {"name","code"}; older installs may use plain text.
	 */
	private function paymentMethodDisplayName(string $stored): string {
		$stored = trim($stored);

		if ($stored === '') {
			return '';
		}

		$decoded = json_decode($stored, true);

		if (is_array($decoded) && isset($decoded['name'])) {
			$name = trim((string)$decoded['name']);

			if ($name !== '') {
				return $name;
			}
		}

		return $stored;
	}

	private function generateEwayCronToken(): string {
		try {
			return bin2hex(random_bytes(32));
		} catch (\Throwable $e) {
			return sha1(uniqid(mt_rand(), true));
		}
	}

	/**
	 * Derive OpenCart order id from settlement invoice fields (matches settlement import heuristics).
	 *
	 * @param array<string, mixed> $row
	 */
	private function parseOrderIdFromEwaySettlement(array $row): int {
		$invoice_reference = isset($row['invoice_reference']) ? (string)$row['invoice_reference'] : '';
		$invoice_number = isset($row['invoice_number']) ? (string)$row['invoice_number'] : '';

		if ($invoice_reference !== '' && preg_match('/#\s*(\d+)/', $invoice_reference, $m)) {
			return (int)$m[1];
		}

		$ref_trim = trim($invoice_reference);

		if ($ref_trim !== '' && ctype_digit($ref_trim)) {
			return (int)$ref_trim;
		}

		$num_trim = trim($invoice_number);

		if ($num_trim !== '' && ctype_digit($num_trim)) {
			return (int)$num_trim;
		}

		return 0;
	}

	/**
	 * @return array<int, string>|false False if span exceeds {@see SETTLEMENT_RANGE_MAX_DAYS}
	 */
	private function buildSettlementDayRange(string $date_from, string $date_to) {
		$from = \DateTimeImmutable::createFromFormat('Y-m-d', $date_from);
		$to = \DateTimeImmutable::createFromFormat('Y-m-d', $date_to);

		if (!$from || !$to) {
			return array(date('Y-m-d'));
		}

		if ($from > $to) {
			$swap = $from;
			$from = $to;
			$to = $swap;
		}

		$out = array();

		for ($d = $from; $d <= $to; $d = $d->modify('+1 day')) {
			$out[] = $d->format('Y-m-d');

			if (count($out) > self::SETTLEMENT_RANGE_MAX_DAYS) {
				return false;
			}
		}

		return $out;
	}

	private function validate() {
		if (!$this->user->hasPermission('modify', 'extension/eway/payment/eway')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}
		if (!$this->request->post['payment_eway_username']) {
			$this->error['username'] = $this->language->get('error_username');
		}
		if (!$this->request->post['payment_eway_password']) {
			$this->error['password'] = $this->language->get('error_password');
		}
		if (!isset($this->request->post['payment_eway_payment_type'])) {
			$this->error['payment_type'] = $this->language->get('error_payment_type');
		}

		return !$this->error;
	}

}
