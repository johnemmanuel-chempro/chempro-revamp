<?php
	/*
	 * -----------------------------------------------------------------------------------
	 * Copyright (C) Website & Internet Development - All Rights Reserved
	 * Unauthorized copying of this file, via any medium is strictly prohibited
	 * Proprietary and confidential
	 * Written by Daniel Kirton <daniel@webdev.net.au>, September 2018
	 * -----------------------------------------------------------------------------------
	 */
	namespace Opencart\Admin\Controller\Extension\Wdflow;

	class Orders extends \Opencart\System\Engine\Controller {

		/** @var list<int> Order IDs queued for deferred "invoice status update" emails this request */
		private array $pending_invoice_status_emails = [];

		private bool $invoice_status_email_queue_ready = false;

		public function generateAsNew(): void {
			if(isset($this->request->get['order_id']) && $this->request->get['order_id'] != ""){
				$order_id = $this->request->get['order_id'];

				$this->load->model('extension/wdflow/orders_orig');
				$pick_slip = $this->model_extension_wdflow_orders_orig->generatePickSlip($order_id);
				if ($pick_slip) {
			        $generated_files[] = $pick_slip;
			    }

			    $invoice = $this->model_extension_wdflow_orders_orig->generateInvoice($order_id);
			     if ($invoice) {
			       $generated_files[] = $invoice;
			    }

			    $this->load->model('sale/order');
			    $pdf_link = $this->model_sale_order->checkIfNew($order_id);
			   
			    $output_dir = DIR_APPLICATION . 'output/';
			    if (!is_dir($output_dir)) {
			    	mkdir($output_dir, 0775, true);
			    }

			    $consolidated_pdf = $this->model_extension_wdflow_orders_orig->consolidatePDF($generated_files, $output_dir);

			    $this->db->query("UPDATE `". DB_PREFIX ."order` SET `ps_link` = '". $consolidated_pdf ."' WHERE order_id = '". $order_id ."'");
				

			    $this->outputPdf(DIR_APPLICATION . 'output/', basename($consolidated_pdf));
			} else {
				$this->response->setOutput('No printed files found.');
			}
		}

		
		  // Generate the documentation for one or more orders
	    public function printDocs(array $orders): string {
		    $this->load->model('extension/wdflow/orders');

		    $generated_files = [];

		    foreach ($orders as $order_id) {
		        $pick_slip = $this->model_extension_wdflow_orders->generatePickSlip($order_id);
		        if ($pick_slip) {
		            $generated_files[] = $pick_slip;
		        }

		        $invoice = $this->model_extension_wdflow_orders->generateInvoice($order_id);
		        if ($invoice) {
		            $generated_files[] = $invoice;
		        }

		        $this->model_extension_wdflow_orders->incrementNumPrints($order_id);
		    }

		    $output_dir = DIR_APPLICATION . 'output/';
		    if (!is_dir($output_dir)) {
		        mkdir($output_dir, 0775, true);
		    }

		    // Pass the save directory into consolidatePDF
		    $consolidated_pdf = $this->model_extension_wdflow_orders->consolidatePDF($generated_files, $output_dir);

		    // Expect just the filename back, e.g. "orders_20250911.pdf"
		    return $consolidated_pdf;
		}

		 public function printNew() {
	      
	      $this->load->model('extension/wdflow/orders');
	      $orders = $this->model_extension_wdflow_orders->getNewOrders();
	      if(sizeof($orders)>0) {
	        $pdf_file = $this->printDocs($orders);
	        $this->outputPDF(getcwd().'/output/', $pdf_file);
	      } else {
	        echo "<h1>Oops!</h1><p>You currently do not have any <b>NEW</b> to generate invoices and picking slips for</p>";
	        exit;
	      }
	    }


		private function getSelectedOrderIdsFromRequest(): array {
		    if (isset($this->request->post['selected'])) {
		        $selected = (array)$this->request->post['selected'];
		    } elseif (isset($this->request->get['selected'])) {
		        $selected = explode(',', (string)$this->request->get['selected']);
		    } elseif (!empty($this->request->get['order_id'])) {
		        $selected = [(string)$this->request->get['order_id']];
		    } else {
		        return [];
		    }

		    $selected = array_map(static fn($id) => (int)trim((string)$id), $selected);

		    return array_values(array_unique(array_filter($selected, static fn(int $id): bool => $id > 0)));
		}

		private function normalizeOrderIds(array $order_ids): array {
		    $order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));
		    sort($order_ids);

		    return $order_ids;
		}

		private function rememberPrintBatch(string $context, array $order_ids, string $filename): void {
		    $this->session->data['wdflow_print_' . $context] = [
		        'order_ids' => $this->normalizeOrderIds($order_ids),
		        'file'      => basename($filename),
		        'time'      => time(),
		    ];
		}

		private function recallPrintBatch(string $context, array $request_order_ids): ?string {
		    $session_key = 'wdflow_print_' . $context;

		    if (empty($this->session->data[$session_key])) {
		        return null;
		    }

		    $cached = $this->session->data[$session_key];
		    $request_order_ids = $this->normalizeOrderIds($request_order_ids);
		    $cached_order_ids = $this->normalizeOrderIds($cached['order_ids'] ?? []);

		    if ($request_order_ids && $request_order_ids !== $cached_order_ids) {
		        return null;
		    }

		    $path = DIR_APPLICATION . 'output/' . basename((string)($cached['file'] ?? ''));

		    if (is_file($path) && filesize($path) > 0) {
		        return basename($path);
		    }

		    return null;
		}

		private function streamCachedPrintBatch(string $context, array $request_order_ids): bool {
		    // Cached PDFs skip regeneration — and status only moves New → Invoiced during regenerate.
		    // If any target orders are still New (e.g. marked back to New), force a fresh print.
		    if ($this->printBatchHasNewOrdersNeedingStatusUpdate($context, $request_order_ids)) {
		        return false;
		    }

		    $cached = $this->recallPrintBatch($context, $request_order_ids);

		    if ($cached) {
		        $this->outputPdf(DIR_APPLICATION . 'output/', $cached);

		        return true;
		    }

		    return false;
		}

		/**
		 * True when a print batch still contains NEW orders that must be regenerated to update status.
		 *
		 * @param list<int> $request_order_ids
		 */
		private function printBatchHasNewOrdersNeedingStatusUpdate(string $context, array $request_order_ids): bool {
		    $this->load->model('extension/wdflow/orders');

		    $request_order_ids = $this->normalizeOrderIds($request_order_ids);

		    if (str_contains($context, 'non_dispensary')) {
		        $new_ids = $request_order_ids
		            ? $this->model_extension_wdflow_orders->getNewNonDispensaryOrderIdsFromList($request_order_ids)
		            : $this->model_extension_wdflow_orders->getNewNonDispensaryOrders();
		    } elseif (str_contains($context, 'dispensary')) {
		        $new_ids = $request_order_ids
		            ? $this->model_extension_wdflow_orders->getNewDispensaryOrderIdsFromList($request_order_ids)
		            : $this->model_extension_wdflow_orders->getNewDispensaryOrders();
		    } elseif (str_contains($context, 'pickup_express')) {
		        $new_ids = $this->getNewPickupExpressOrderIds($request_order_ids);
		    } elseif (str_contains($context, 'pickup')) {
		        $new_ids = $request_order_ids
		            ? $this->model_extension_wdflow_orders->getNewPickupOrderIdsFromList($request_order_ids)
		            : $this->model_extension_wdflow_orders->getNewPickupOrders();
		    } elseif (str_contains($context, 'express')) {
		        $new_ids = $request_order_ids
		            ? $this->model_extension_wdflow_orders->getNewExpressOrderIdsFromList($request_order_ids)
		            : $this->model_extension_wdflow_orders->getNewExpressOrders();
		    } else {
		        $new_ids = $request_order_ids
		            ? $this->model_extension_wdflow_orders->getNewOrderIdsFromList($request_order_ids)
		            : $this->model_extension_wdflow_orders->getNewOrders();
		    }

		    return !empty($new_ids);
		}

		private function clearPrintBatchCaches(): void {
		    foreach (array_keys($this->session->data ?? []) as $key) {
		        if (is_string($key) && str_starts_with($key, 'wdflow_print_')) {
		            unset($this->session->data[$key]);
		        }
		    }
		}

		/**
		 * Build one combined pick-slip + invoice PDF for the batch (no per-order files / FPDI).
		 *
		 * @param list<int|string> $order_ids
		 * @return list<string> Absolute path(s) of generated PDF files
		 */
		private function generateInvoicesAndPickingSlips(array $order_ids, bool $dispensary = false): array {
		    $this->load->model('extension/wdflow/orders');

		    $result = $this->model_extension_wdflow_orders->generateBatchPrintPdf($order_ids, $dispensary);

		    // Defer status emails until after the PDF is streamed.
		    foreach ($result['new_order_ids'] as $order_id) {
		        $this->queueInvoiceStatusUpdateEmail((int)$order_id);
		    }

		    if (!empty($result['file']) && is_file($result['file'])) {
		        return [$result['file']];
		    }

		    return [];
		}

		/**
		 * Queue Pro Email "invoice status update" for after print (DB + in-request list).
		 */
		private function queueInvoiceStatusUpdateEmail(int $order_id): void {
		    if ($order_id < 1) {
		        return;
		    }

		    $this->pending_invoice_status_emails[] = $order_id;

		    if (!$this->invoice_status_email_queue_ready) {
		        $this->ensureInvoiceStatusEmailQueueSchema();
		        $this->ensureInvoiceStatusEmailCron();
		        $this->invoice_status_email_queue_ready = true;
		    }

		    $this->db->query("INSERT IGNORE INTO `" . DB_PREFIX . "invoice_status_email_queue` SET
				`order_id` = '" . (int)$order_id . "',
				`status` = 'pending',
				`attempts` = '0',
				`date_added` = NOW()");
		}

		private function ensureInvoiceStatusEmailQueueSchema(): void {
		    $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "invoice_status_email_queue` (
				`order_id` int(11) NOT NULL,
				`status` enum('pending','processing','sent','failed') NOT NULL DEFAULT 'pending',
				`attempts` tinyint unsigned NOT NULL DEFAULT 0,
				`date_added` datetime NOT NULL,
				`date_sent` datetime DEFAULT NULL,
				`last_error` varchar(255) DEFAULT NULL,
				PRIMARY KEY (`order_id`),
				KEY `idx_status_added` (`status`, `date_added`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
		}

		/**
		 * Register hourly OpenCart cron so queued emails still send if the print request dies early.
		 */
		private function ensureInvoiceStatusEmailCron(): void {
		    $this->load->model('setting/cron');

		    if ($this->model_setting_cron->getCronByCode('invoice_status_email')) {
		        return;
		    }

		    $this->model_setting_cron->addCron(
		        'invoice_status_email',
		        'Send queued invoice status update emails after print batches',
		        'hour',
		        'cron/invoice_status_email',
		        true
		    );
		}

		/**
		 * Claim and send queued invoice-status emails (after PDF, or for a specific batch).
		 *
		 * @param list<int>|null $order_ids Null = process any pending rows (cron-style backup)
		 */
		private function flushPendingInvoiceStatusEmails(?array $order_ids = null): void {
		    if (!$this->config->get('config_mail_engine')) {
		        return;
		    }

		    $this->ensureInvoiceStatusEmailQueueSchema();

		    if ($order_ids === null) {
		        $order_ids = $this->pending_invoice_status_emails;
		    }

		    $order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));
		    $this->pending_invoice_status_emails = [];

		    if (!$order_ids) {
		        return;
		    }

		    foreach ($order_ids as $order_id) {
		        $this->db->query("UPDATE `" . DB_PREFIX . "invoice_status_email_queue` SET
					`status` = 'processing',
					`attempts` = `attempts` + 1
					WHERE `order_id` = '" . (int)$order_id . "'
					AND `status` IN ('pending', 'failed')");

		        if (!$this->db->countAffected()) {
		            continue;
		        }

		        try {
		            $this->sendInvoiceStatusUpdateEmail($order_id);

		            $this->db->query("UPDATE `" . DB_PREFIX . "invoice_status_email_queue` SET
						`status` = 'sent',
						`date_sent` = NOW(),
						`last_error` = NULL
						WHERE `order_id` = '" . (int)$order_id . "'");
		        } catch (\Throwable $e) {
		            $this->log->write('Invoice status email failed for order ' . $order_id . ': ' . $e->getMessage());

		            $this->db->query("UPDATE `" . DB_PREFIX . "invoice_status_email_queue` SET
						`status` = 'failed',
						`last_error` = '" . $this->db->escape(substr($e->getMessage(), 0, 250)) . "'
						WHERE `order_id` = '" . (int)$order_id . "'");
		        }
		    }
		}

		/**
		 * Pro Email: name => 'invoice status update' => custom.invoice_status_update
		 * Sent when Print all new / Dispensary / Pickup first invoices a NEW order.
		 */
		private function sendInvoiceStatusUpdateEmail(int $order_id): void {
		    if (!$this->config->get('config_mail_engine')) {
		        return;
		    }

		    $this->load->model('sale/order');

		    $order_info = $this->model_sale_order->getOrder($order_id);

		    if (!$order_info || empty($order_info['email'])) {
		        return;
		    }

		    $mail_option = [
		        'parameter'     => $this->config->get('config_mail_parameter'),
		        'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
		        'smtp_username' => $this->config->get('config_mail_smtp_username'),
		        'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
		        'smtp_port'     => $this->config->get('config_mail_smtp_port'),
		        'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
		    ];

		    $store_name = html_entity_decode((string)$this->config->get('config_name'), ENT_QUOTES, 'UTF-8');

		    $mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
		    $mail->setTo($order_info['email']);
		    $mail->setFrom($this->config->get('config_email'));
		    $mail->setSender($store_name);
		    $mail->setSubject(html_entity_decode("We're preparing your order!", ENT_QUOTES, 'UTF-8'));
		    $mail->setHtml('');

		    $email_params = [
		        'name'        => 'invoice status update',
		        'mail'        => $mail,
		        'order_id'    => (int)$order_id,
		        'order_info'  => $order_info,
		        'store_id'    => isset($order_info['store_id']) ? (int)$order_info['store_id'] : 0,
		        'customer_id' => !empty($order_info['customer_id']) ? (int)$order_info['customer_id'] : false,
		    ];

		    if (version_compare(VERSION, '4', '>=')) {
		        $this->load->model('extension/pro_email/tool/pro_email');
		        $this->model_extension_pro_email_tool_pro_email->generate($email_params);
		    } else {
		        $this->load->model('tool/pro_email');
		        $this->model_tool_pro_email->generate($email_params);
		    }
		}

		private function streamMergedPrintBatch(string $context, array $cache_key_order_ids, array $generated_files, string $empty_message): void {
		    if (empty($generated_files)) {
		        $this->response->setOutput($empty_message);

		        return;
		    }

		    // Batch path already wrote a single combined PDF — skip FPDI merge.
		    if (count($generated_files) === 1) {
		        $merged = basename($generated_files[0]);
		    } else {
		        $merged = $this->model_extension_wdflow_orders->consolidatePDF($generated_files);
		    }

		    $this->rememberPrintBatch($context, $cache_key_order_ids, $merged);
		    $this->outputPdf(DIR_APPLICATION . 'output/', basename($merged));
		}

		/**
		 * Show PHP errors on-screen for Print All New only (production otherwise redirects to error.html).
		 */
		private function runPrintAllNewWithErrorDisplay(callable $callback): void {
		    $prior_error_handler = set_error_handler(static function (int $code, string $message, string $file, int $line): bool {
		        if (!(error_reporting() & $code)) {
		            return false;
		        }

		        throw new \ErrorException($message, 0, $code, $file, $line);
		    });

		    $controller = $this;

		    register_shutdown_function(static function () use ($controller): void {
		        $error = error_get_last();

		        if (!$error || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
		            return;
		        }

		        if (headers_sent() === false) {
		            header('Content-Type: text/html; charset=utf-8');
		            http_response_code(500);
		        }

		        $controller->outputPrintAllNewDebugError(
		            new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line'])
		        );
		    });

		    try {
		        $callback();
		    } catch (\Throwable $e) {
		        $this->outputPrintAllNewDebugError($e);
		    } finally {
		        if ($prior_error_handler !== null) {
		            set_error_handler($prior_error_handler);
		        } else {
		            restore_error_handler();
		        }
		    }
		}

		private function outputPrintAllNewDebugError(\Throwable $e): void {
		    if (headers_sent() === false) {
		        $this->response->addHeader('Content-Type: text/html; charset=utf-8');
		    }

		    $message = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
		    $file = htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8');
		    $line = (int)$e->getLine();

		    $trace_lines = [];

		    foreach ($e->getTrace() as $index => $frame) {
		        $location = isset($frame['file'])
		            ? htmlspecialchars($frame['file'] . ':' . ($frame['line'] ?? '?'), ENT_QUOTES, 'UTF-8')
		            : '[internal]';
		        $callable = htmlspecialchars($frame['function'] ?? '', ENT_QUOTES, 'UTF-8');

		        $trace_lines[] = '#' . $index . ' ' . $location . ' ' . $callable;
		    }

		    $this->response->setOutput(
		        '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Print All New – Error</title>'
		        . '<style>body{font-family:system-ui,sans-serif;margin:2rem;line-height:1.5;max-width:960px}'
		        . 'pre{background:#f4f4f4;border:1px solid #ddd;padding:1rem;overflow:auto;font-size:13px}</style></head><body>'
		        . '<h1>Print All New failed</h1>'
		        . '<p><strong>' . $message . '</strong></p>'
		        . '<p><code>' . $file . '</code> on line <strong>' . $line . '</strong></p>'
		        . '<h2>Stack trace</h2><pre>' . implode("\n", $trace_lines) . '</pre>'
		        . '</body></html>'
		    );
		}

		public function printAllNew(): void {
		    $this->runPrintAllNewWithErrorDisplay(function (): void {
		        $this->load->model('extension/wdflow/orders');

		        $page_order_ids = $this->getSelectedOrderIdsFromRequest();

		        if ($this->streamCachedPrintBatch('print_all_new', $page_order_ids)) {
		            return;
		        }

		        // Page scope from the order list, or all NEW orders when opened directly.
		        if ($page_order_ids) {
		            $order_ids = $this->model_extension_wdflow_orders->getNewOrderIdsFromList($page_order_ids);

		            if (empty($order_ids)) {
		                $order_ids = $page_order_ids;
		            }
		        } else {
		            $order_ids = $this->model_extension_wdflow_orders->getNewOrders();
		        }

		        if (empty($order_ids)) {
		            if ($this->streamCachedPrintBatch('print_all_new', [])) {
		                return;
		            }

		            $this->response->setOutput(
		                '<h1>Oops!</h1><p>You currently do not have any <b>NEW</b> orders on the active page to generate invoices and picking slips for.</p>'
		            );

		            return;
		        }

		        $generated_files = $this->generateInvoicesAndPickingSlips($order_ids);

		        $this->streamMergedPrintBatch(
		            'print_all_new',
		            $page_order_ids ?: $order_ids,
		            $generated_files,
		            '<h1>Oops!</h1><p>You currently do not have any <b>NEW</b> orders on the active page to generate invoices and picking slips for.</p>'
		        );
		    });
		}

		public function printAllNewDispensary(): void {
		    $this->load->model('extension/wdflow/orders');

		    $page_order_ids = $this->getSelectedOrderIdsFromRequest();

		    if ($this->streamCachedPrintBatch('print_all_new_dispensary', $page_order_ids)) {
		        return;
		    }

		    if ($page_order_ids) {
		        $order_ids = $this->model_extension_wdflow_orders->getNewDispensaryOrderIdsFromList($page_order_ids);

		        if (empty($order_ids)) {
		            $order_ids = $page_order_ids;
		        }
		    } else {
		        $order_ids = $this->model_extension_wdflow_orders->getNewDispensaryOrders();
		    }

		    if (empty($order_ids)) {
		        if ($this->streamCachedPrintBatch('print_all_new_dispensary', [])) {
		            return;
		        }

		        $this->response->setOutput(
		            '<h1>Oops!</h1><p>You currently do not have any <b>NEW DISPENSARY</b> orders to generate invoices and picking slips for.</p>'
		        );

		        return;
		    }

		    $generated_files = $this->generateInvoicesAndPickingSlips($order_ids, true);

		    $this->streamMergedPrintBatch(
		        'print_all_new_dispensary',
		        $page_order_ids ?: $order_ids,
		        $generated_files,
		        '<h1>Oops!</h1><p>You currently do not have any <b>NEW DISPENSARY</b> orders to generate invoices and picking slips for.</p>'
		    );
		}

		public function printAllNewNonDispensary(): void {
		    $this->load->model('extension/wdflow/orders');

		    $page_order_ids = $this->getSelectedOrderIdsFromRequest();

		    if ($this->streamCachedPrintBatch('print_all_new_non_dispensary', $page_order_ids)) {
		        return;
		    }

		    if ($page_order_ids) {
		        $order_ids = $this->model_extension_wdflow_orders->getNewNonDispensaryOrderIdsFromList($page_order_ids);

		        if (empty($order_ids)) {
		            $order_ids = $page_order_ids;
		        }
		    } else {
		        $order_ids = $this->model_extension_wdflow_orders->getNewNonDispensaryOrders();
		    }

		    if (empty($order_ids)) {
		        if ($this->streamCachedPrintBatch('print_all_new_non_dispensary', [])) {
		            return;
		        }

		        $this->response->setOutput(
		            '<h1>Oops!</h1><p>You currently do not have any <b>NEW NON-DISPENSARY</b> orders to generate invoices and picking slips for.</p>'
		        );

		        return;
		    }

		    $generated_files = $this->generateInvoicesAndPickingSlips($order_ids);

		    $this->streamMergedPrintBatch(
		        'print_all_new_non_dispensary',
		        $page_order_ids ?: $order_ids,
		        $generated_files,
		        '<h1>Oops!</h1><p>You currently do not have any <b>NEW NON-DISPENSARY</b> orders to generate invoices and picking slips for.</p>'
		    );
		}

		/**
		 * NEW pickup and express order IDs with no dispensary items, optionally limited to a page selection.
		 *
		 * @param list<int> $request_order_ids
		 * @return list<int>
		 */
		private function getNewPickupExpressOrderIds(array $request_order_ids): array {
		    if ($request_order_ids) {
		        $order_ids = array_merge(
		            $this->model_extension_wdflow_orders->getNewPickupOrderIdsFromList($request_order_ids),
		            $this->model_extension_wdflow_orders->getNewExpressOrderIdsFromList($request_order_ids)
		        );
		    } else {
		        $order_ids = array_merge(
		            $this->model_extension_wdflow_orders->getNewPickupOrders(),
		            $this->model_extension_wdflow_orders->getNewExpressOrders()
		        );
		    }

		    $order_ids = array_values(array_unique(array_map('intval', $order_ids)));
		    sort($order_ids);

		    return $this->withoutDispensaryOrderIds($order_ids);
		}

		/**
		 * Drop dispensary orders from a pickup/express print list.
		 * If that lookup fails, keep the original list so the print batch still runs.
		 *
		 * @param list<int> $order_ids
		 * @return list<int>
		 */
		private function withoutDispensaryOrderIds(array $order_ids): array {
		    $order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));

		    if (!$order_ids) {
		        return [];
		    }

		    try {
		        $dispensary_ids = $this->model_extension_wdflow_orders->getNewDispensaryOrderIdsFromList($order_ids);
		    } catch (\Throwable $e) {
		        return $order_ids;
		    }

		    if (!$dispensary_ids) {
		        return $order_ids;
		    }

		    $blocked = array_flip(array_map('intval', $dispensary_ids));
		    $filtered = [];

		    foreach ($order_ids as $order_id) {
		        if (!isset($blocked[$order_id])) {
		            $filtered[] = $order_id;
		        }
		    }

		    return $filtered;
		}

		public function printAllNewPickupExpress(): void {
		    $this->load->model('extension/wdflow/orders');

		    $page_order_ids = $this->getSelectedOrderIdsFromRequest();

		    if ($this->streamCachedPrintBatch('print_all_new_pickup_express', $page_order_ids)) {
		        return;
		    }

		    if ($page_order_ids) {
		        $order_ids = $this->getNewPickupExpressOrderIds($page_order_ids);

		        // Shipping text on the order can miss the SQL pickup/express match.
		        // The page already limited the selection, so print those rows and still drop dispensary orders.
		        if (!$order_ids) {
		            $order_ids = $this->withoutDispensaryOrderIds($page_order_ids);
		        }
		    } else {
		        $order_ids = $this->getNewPickupExpressOrderIds([]);
		    }

		    if (empty($order_ids)) {
		        if ($this->streamCachedPrintBatch('print_all_new_pickup_express', [])) {
		            return;
		        }

		        $this->response->setOutput(
		            '<h1>Oops!</h1><p>You currently do not have any <b>NEW PICKUP OR EXPRESS</b> orders without dispensary items to generate invoices and picking slips for.</p>'
		        );

		        return;
		    }

		    $generated_files = $this->generateInvoicesAndPickingSlips($order_ids);

		    $this->streamMergedPrintBatch(
		        'print_all_new_pickup_express',
		        $page_order_ids ?: $order_ids,
		        $generated_files,
		        '<h1>Oops!</h1><p>You currently do not have any <b>NEW PICKUP OR EXPRESS</b> orders without dispensary items to generate invoices and picking slips for.</p>'
		    );
		}

		public function printAllNewPickup(): void {
		    $this->load->model('extension/wdflow/orders');

		    $page_order_ids = $this->getSelectedOrderIdsFromRequest();

		    if ($this->streamCachedPrintBatch('print_all_new_pickup', $page_order_ids)) {
		        return;
		    }

		    if ($page_order_ids) {
		        $order_ids = $this->model_extension_wdflow_orders->getNewPickupOrderIdsFromList($page_order_ids);

		        if (empty($order_ids)) {
		            $order_ids = $page_order_ids;
		        }
		    } else {
		        $order_ids = $this->model_extension_wdflow_orders->getNewPickupOrders();
		    }

		    if (empty($order_ids)) {
		        if ($this->streamCachedPrintBatch('print_all_new_pickup', [])) {
		            return;
		        }

		        $this->response->setOutput(
		            '<h1>Oops!</h1><p>You currently do not have any <b>NEW PICKUP</b> orders to generate invoices and picking slips for.</p>'
		        );

		        return;
		    }

		    $generated_files = $this->generateInvoicesAndPickingSlips($order_ids);

		    $this->streamMergedPrintBatch(
		        'print_all_new_pickup',
		        $page_order_ids ?: $order_ids,
		        $generated_files,
		        '<h1>Oops!</h1><p>You currently do not have any <b>NEW PICKUP</b> orders to generate invoices and picking slips for.</p>'
		    );
		}

		public function printAllNewExpress(): void {
		    $this->load->model('extension/wdflow/orders');

		    $page_order_ids = $this->getSelectedOrderIdsFromRequest();

		    if ($this->streamCachedPrintBatch('print_all_new_express', $page_order_ids)) {
		        return;
		    }

		    if ($page_order_ids) {
		        $order_ids = $this->model_extension_wdflow_orders->getNewExpressOrderIdsFromList($page_order_ids);

		        if (empty($order_ids)) {
		            $order_ids = $page_order_ids;
		        }
		    } else {
		        $order_ids = $this->model_extension_wdflow_orders->getNewExpressOrders();
		    }

		    if (empty($order_ids)) {
		        if ($this->streamCachedPrintBatch('print_all_new_express', [])) {
		            return;
		        }

		        $this->response->setOutput(
		            '<h1>Oops!</h1><p>You currently do not have any <b>NEW EXPRESS</b> orders to generate invoices and picking slips for.</p>'
		        );

		        return;
		    }

		    $generated_files = $this->generateInvoicesAndPickingSlips($order_ids);

		    $this->streamMergedPrintBatch(
		        'print_all_new_express',
		        $page_order_ids ?: $order_ids,
		        $generated_files,
		        '<h1>Oops!</h1><p>You currently do not have any <b>NEW EXPRESS</b> orders to generate invoices and picking slips for.</p>'
		    );
		}

		public function printAsNew(): void {
		    $this->runPrintAllNewWithErrorDisplay(function (): void {
		        $this->load->model('extension/wdflow/orders');

		        $order_ids = $this->getSelectedOrderIdsFromRequest();

		        // Always regenerate so order edits are reflected (do not reuse session PDF cache).
		        unset($this->session->data['wdflow_print_print_as_new']);

		        if (empty($order_ids)) {
		            $this->response->setOutput(
		                '<h1>Oops!</h1><p>You currently do not have any <b>SELECTED</b> orders to generate invoices and picking slips for.</p>'
		            );

		            return;
		        }

		        $generated_files = $this->generateInvoicesAndPickingSlips($order_ids);

		        $this->streamMergedPrintBatch(
		            'print_as_new',
		            $order_ids,
		            $generated_files,
		            '<h1>Oops!</h1><p>No printable documents could be generated for the selected orders.</p>'
		        );
		    });
		}

		public function rePrintDocs() {
			$this->load->model('extension/wdflow/orders');
			// $orders = $this->request->post['selected'];
			if (isset($this->request->post['selected'])) {
				$orders = $this->request->post['selected'];
			} elseif (isset($this->request->get['selected'])) {
				$orders = explode(',', $this->request->get['selected']);
			} elseif (isset($this->request->get['order_id'])) {
				$orders = [$this->request->get['order_id']];
			} else {
				$orders = [];
			}
			if (isset($orders) && is_array($orders) && count($orders) > 0) {
				$pdf_file = $this->printDocs($orders);
				$this->outputPDF(getcwd().'/output/', $pdf_file);
			} else {
				echo "<h1>Oops!</h1><p>You currently do not have any <b>NEW</b> to generate invoices and picking slips for</p>";
				exit;
			}
		}


	  //   public function testrePrintDocs() {
			// $this->load->model('extension/wdflow/orders');
			// $pdf_file = $this->printDocs(array("17404000"));
			
			// $this->outputPDF(DIR_APPLICATION.'output/', $pdf_file);
	  //   }

	    public function outputPdf($path, $filename) {
		    $fullpath = $path . $filename;

		    if (!file_exists($fullpath)) {
		        die("File does not exist: $fullpath");
		    }

		    if (!is_readable($fullpath)) {
		        die("File is not readable: $fullpath");
		    }

		    if (filesize($fullpath) === 0) {
		        die("PDF file is empty: $fullpath");
		    }

		    // Clean output buffers
		    if (ob_get_length()) {
		        ob_end_clean();
		    }

		    header("Content-Type: application/pdf");
		    header("Content-Disposition: inline; filename=\"$filename\"");
		    header("Content-Length: " . filesize($fullpath));

		    readfile($fullpath);

		    // Finish the HTTP response so the PDF opens while emails send in the background.
		    if (function_exists('fastcgi_finish_request')) {
		        @fastcgi_finish_request();
		    } elseif (function_exists('litespeed_finish_request')) {
		        @litespeed_finish_request();
		    } else {
		        @flush();
		    }

		    ignore_user_abort(true);
		    @set_time_limit(120);
		    $this->flushPendingInvoiceStatusEmails();

		    exit;
		}

		public function getLastPrinted(): void {
		    $output_dir = DIR_APPLICATION . 'output/';

		    // Get all files, newest first
    		$files = array_diff(scandir($output_dir, SCANDIR_SORT_DESCENDING), ['.', '..']);

			if (!empty($files)) {
				$last_file = reset($files); // get first element
				$this->outputPdf($output_dir, $last_file);
			} else {
				$this->response->setOutput('No printed files found.');
			}
		}

		public function markOutOfStock(): void {
			$json = [];
			$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);

			if (!$token || !isset($this->session->data['user_token']) || $token !== $this->session->data['user_token']) {
				$json = ['success' => false, 'message' => 'Unauthorized: invalid token'];
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			// Permission check
			if (!$this->user->hasPermission('modify', 'extension/wdflow/orders')) {
				$json = ['success' => false, 'message' => 'Unauthorized: insufficient permissions'];
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			
			$order_id = (int)$this->request->post['order_id'];

			$this->load->model('extension/wdflow/orders');


			$json = $this->model_extension_wdflow_orders->markOutOfStock($order_id, $this->user->getId());
				

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));
		}

		public function markGoodsInward(): void {
			$json = [];
			$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);

			if (!$token || !isset($this->session->data['user_token']) || $token !== $this->session->data['user_token']) {
				$json = ['success' => false, 'message' => 'Unauthorized: invalid token'];
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			if (!$this->user->hasPermission('modify', 'extension/wdflow/orders')) {
				$json = ['success' => false, 'message' => 'Unauthorized: insufficient permissions'];
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			$order_id = (int)$this->request->post['order_id'];

			$this->load->model('extension/wdflow/orders');

			$json = $this->model_extension_wdflow_orders->markGoodsInward($order_id, $this->user->getId());

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));
		}

		public function markNew(): void {
			$json = [];
			$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);

			if (!$token || !isset($this->session->data['user_token']) || $token !== $this->session->data['user_token']) {
				$json = ['success' => false, 'message' => 'Unauthorized: invalid token'];
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			if (!$this->user->hasPermission('modify', 'extension/wdflow/orders')) {
				$json = ['success' => false, 'message' => 'Unauthorized: insufficient permissions'];
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			if ((int)$this->user->getGroupId() !== 1) {
				$json = ['success' => false, 'message' => 'Unauthorized: admin only'];
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			$order_ids = [];

			if (!empty($this->request->post['selected']) && is_array($this->request->post['selected'])) {
				foreach ($this->request->post['selected'] as $selected_id) {
					$order_id = (int)$selected_id;
					if ($order_id > 0) {
						$order_ids[] = $order_id;
					}
				}
			} elseif (!empty($this->request->post['order_id'])) {
				$order_id = (int)$this->request->post['order_id'];
				if ($order_id > 0) {
					$order_ids[] = $order_id;
				}
			}

			$order_ids = array_values(array_unique($order_ids));

			if (!$order_ids) {
				$json = ['success' => false, 'message' => 'Please select at least one order.'];
				$this->response->addHeader('Content-Type: application/json');
				$this->response->setOutput(json_encode($json));
				return;
			}

			$this->load->model('extension/wdflow/orders');

			$json = $this->model_extension_wdflow_orders->markNew($order_ids, $this->user->getId());

			if (!empty($json['success'])) {
				$this->clearPrintBatchCaches();
			}

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));
		}

		public function markProcessed(): void {
			$this->response->addHeader('Content-Type: application/json');
			$json = [];

			$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);

			if (!$token || !isset($this->session->data['user_token']) || $token !== $this->session->data['user_token']) {
				$json = ['success' => false, 'message' => 'Unauthorized: invalid token'];
				$this->response->setOutput(json_encode($json));
				return;
			}

			if (!$this->user->hasPermission('modify', 'extension/wdflow/orders')) {
				$json = ['success' => false, 'message' => 'Permission Denied'];
				$this->response->setOutput(json_encode($json));
				return;
			}

			if (empty($this->request->get['order_id'])) {
				$json = ['success' => false, 'message' => 'Missing order_id'];
				$this->response->setOutput(json_encode($json));
				return;
			}

			$order_id = (int)$this->request->get['order_id'];

			$this->load->language('sale/order');
			$this->load->model('extension/wdflow/orders');

			if ($this->model_extension_wdflow_orders->orderHistoryHasShippitPush($order_id) && !$this->model_extension_wdflow_orders->internationalSplitHasPendingParcels($order_id)) {
				$confirm = (int)($this->request->get['confirm_reprocess_shippit'] ?? $this->request->post['confirm_reprocess_shippit'] ?? 0) === 1;
				if (!$confirm) {
					$this->response->setOutput(json_encode([
						'success'                   => false,
						'confirm_shippit_reprocess' => true,
						'message'                   => $this->language->get('text_confirm_reprocess_shippit')
					]));

					return;
				}
			}

			$json = $this->model_extension_wdflow_orders->markProcessed(
				$order_id,
				(int)$this->user->getId(),
				(string)$this->language->get('error_refunded_status_transition')
			);

			if (empty($json['success'])) {
				$this->response->setOutput(json_encode($json));

				return;
			}

			$push = $this->model_extension_wdflow_orders->afterMarkProcessedShippit($order_id);
			if (empty($push['ok'])) {
				$json['success'] = false;
				$json['message'] = 'Order <b>' . $order_id . '</b> was marked Processed. ' . htmlspecialchars((string)($push['message'] ?? ''), ENT_QUOTES, 'UTF-8');
				$this->response->setOutput(json_encode($json));

				return;
			}

			$this->response->setOutput(json_encode($json));
		}

		/**
		 * Send one split package to Shippit again.
		 */
		public function resendSplitParcel(): void {
			@set_time_limit(90);

			$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);

			if (!$token || !isset($this->session->data['user_token']) || $token !== $this->session->data['user_token']) {
				$this->jsonResponse(['success' => false, 'message' => 'Unauthorized: invalid token']);

				return;
			}

			if (!$this->user->hasPermission('modify', 'extension/wdflow/orders')) {
				$this->jsonResponse(['success' => false, 'message' => 'Permission Denied']);

				return;
			}

			$order_id = (int)($this->request->post['order_id'] ?? 0);
			$reference = (string)($this->request->post['reference'] ?? '');

			if ($order_id < 1 || $reference === '') {
				$this->jsonResponse(['success' => false, 'message' => 'Missing package.']);

				return;
			}

			$this->load->model('extension/wdflow/orders');
			$this->jsonResponse($this->model_extension_wdflow_orders->resendInternationalSplitParcel($order_id, $reference));
		}

		/**
		 * Stream a Shippit label PDF through admin (same origin) so a hidden iframe can print without opening a new tab.
		 */
		public function printShippitLabel(): void {
			$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);

			if (!$token || !isset($this->session->data['user_token']) || $token !== $this->session->data['user_token']) {
				$this->response->addHeader('HTTP/1.1 403 Forbidden');
				$this->response->setOutput('Unauthorized');

				return;
			}

			if (!$this->user->hasPermission('modify', 'extension/wdflow/orders')) {
				$this->response->addHeader('HTTP/1.1 403 Forbidden');
				$this->response->setOutput('Permission denied');

				return;
			}

			$order_id = (int)($this->request->get['order_id'] ?? 0);
			if ($order_id < 1) {
				$this->response->addHeader('HTTP/1.1 400 Bad Request');
				$this->response->setOutput('Missing order_id');

				return;
			}

			$this->load->model('extension/wdflow/orders');
			$label_urls = $this->model_extension_wdflow_orders->getShippitLabelUrlsFromHistory($order_id);
			$parcel_index = array_key_exists('parcel', $this->request->get) ? (int)$this->request->get['parcel'] : (count($label_urls) - 1);
			$label_url = ($parcel_index >= 0 && isset($label_urls[$parcel_index])) ? $label_urls[$parcel_index] : '';

			if ($label_url === '' || !$this->isAllowedShippitLabelUrl($label_url)) {
				$this->response->addHeader('HTTP/1.1 404 Not Found');
				$this->response->setOutput('No printable Shippit label found for this order.');

				return;
			}

			$curl = curl_init();
			curl_setopt_array($curl, [
				CURLOPT_URL            => $label_url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_MAXREDIRS      => 5,
				CURLOPT_TIMEOUT        => 60,
				CURLOPT_HTTPHEADER     => ['Accept: application/pdf,*/*'],
			]);

			$body = curl_exec($curl);
			$curl_err = curl_error($curl);
			$http = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
			$content_type = (string)curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
			curl_close($curl);

			if ($body === false || $http !== 200) {
				$this->response->addHeader('HTTP/1.1 502 Bad Gateway');
				$this->response->setOutput('Could not download label from Shippit.' . ($curl_err !== '' ? ' ' . $curl_err : ''));

				return;
			}

			if ($content_type === '' || !str_contains(strtolower($content_type), 'pdf')) {
				$content_type = 'application/pdf';
			}

			$this->response->addHeader('Content-Type: ' . $content_type);
			$this->response->addHeader('Content-Disposition: inline; filename="shippit-label-' . $order_id . '.pdf"');
			$this->response->addHeader('Cache-Control: no-store, no-cache, must-revalidate');
			$this->response->setOutput((string)$body);
		}

		private function isAllowedShippitLabelUrl(string $url): bool {
			$parts = parse_url($url);
			if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
				return false;
			}

			if (!in_array(strtolower((string)$parts['scheme']), ['http', 'https'], true)) {
				return false;
			}

			$host = strtolower((string)$parts['host']);

			$allowed_hosts = [
				'shippit.com',
				'app.shippit.com',
				'app.staging.shippit.com',
			];

			foreach ($allowed_hosts as $allowed) {
				if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
					return true;
				}
			}

			if (str_contains($host, 'amazonaws.com') || str_ends_with($host, '.cloudfront.net')) {
				return true;
			}

			return false;
		}

		public function markProcessedAndPrintLabel(): void {
			// Shippit label polling can run 30+ seconds.
			@set_time_limit(120);

			$token = $this->request->get['user_token'] ?? ($this->request->post['user_token'] ?? null);

			if (!$token || !isset($this->session->data['user_token']) || $token !== $this->session->data['user_token']) {
				$this->jsonResponse(['success' => false, 'message' => 'Unauthorized: invalid token']);

				return;
			}

			if (!$this->user->hasPermission('modify', 'extension/wdflow/orders')) {
				$this->jsonResponse(['success' => false, 'message' => 'Permission Denied']);

				return;
			}

			$order_id = (int)($this->request->post['order_id'] ?? ($this->request->get['order_id'] ?? 0));

			if ($order_id < 1) {
				$this->jsonResponse(['success' => false, 'message' => 'Missing order_id']);

				return;
			}

			$this->load->language('sale/order');
			$this->load->model('extension/wdflow/orders');

			$confirm_reprocess = (int)($this->request->get['confirm_reprocess_shippit'] ?? $this->request->post['confirm_reprocess_shippit'] ?? 0) === 1;

			if (!$confirm_reprocess) {
				$reason = $this->model_extension_wdflow_orders->printLabelReprocessReason($order_id);

				if ($reason !== '' && !$this->model_extension_wdflow_orders->internationalSplitHasPendingParcels($order_id)) {
					$message_key = $reason === 'shippit' ? 'text_confirm_reprocess_shippit' : 'text_confirm_reprocess_processed';

					$this->jsonResponse([
						'success'                   => false,
						'confirm_shippit_reprocess' => true,
						'message'                   => $this->language->get($message_key),
					]);

					return;
				}
			}

			$json = $this->model_extension_wdflow_orders->markProcessedAndPrintLabel(
				$order_id,
				(int)$this->user->getId(),
				(string)$this->language->get('error_refunded_status_transition'),
				$confirm_reprocess
			);

			$this->jsonResponse($json);
		}

		/**
		 * @param array<string, mixed> $json
		 */
		private function jsonResponse(array $json): void {
			$this->response->addHeader('Content-Type: application/json; charset=utf-8');

			$encoded = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

			if ($encoded === false) {
				$encoded = json_encode([
					'success' => false,
					'message' => 'Could not encode JSON response.'
				], JSON_UNESCAPED_UNICODE);
			}

			$this->response->setOutput((string)$encoded);
		}

	}
