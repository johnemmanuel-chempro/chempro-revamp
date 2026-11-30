<?php
	namespace Opencart\Admin\Model\Extension\Wdflow;

	use Opencart\System\Library\Wdflow\WdFlowDoc;

	class Orders extends \Opencart\System\Engine\Model {

		/** @var \Opencart\System\Engine\Registry|null Shared catalog store for batch addHistory */
		private $checkout_history_store = null;

		private ?int $checkout_history_store_id = null;

		private ?string $checkout_history_language = null;

		private ?string $checkout_history_currency = null;

		private bool $checkout_history_batch = false;

		/**
		 * Strip invisible Unicode (RTL/LTR marks, bidi controls) that break TCPDF writeHTML.
		 */
		private function stripInvisibleUnicode(string $value): string {
			$cleaned = preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{200B}\x{FEFF}]/u', '', $value);

			return ($cleaned === null) ? $value : $cleaned;
		}

		private function ensureString($value): string {
			if ($value === null || $value === false) {
				return '';
			}

			if (is_bool($value)) {
				return $value ? '1' : '0';
			}

			if (is_scalar($value)) {
				return $this->stripInvisibleUnicode((string)$value);
			}

			if (is_array($value)) {
				$parts = [];

				foreach ($value as $v) {
					$parts[] = $this->ensureString($v);
				}

				return implode("\n", array_filter($parts, static fn(string $s): bool => $s !== ''));
			}

			if (is_object($value) && method_exists($value, '__toString')) {
				return (string)$value;
			}

			return '';
		}

		/**
		 * Decode HTML entities for plain-text PDF output (MultiCell/Cell), not writeHTML.
		 */
		private function plainTextForPrint($value): string {
			return html_entity_decode($this->ensureString($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		}

		/**
		 * OpenCart 4 stores payment/shipping method as JSON {"name","code"}; legacy rows may be plain text.
		 */
		private function orderMethodLabel(mixed $method): string {
			if (is_array($method)) {
				if (isset($method['name'])) {
					return $this->ensureString($method['name']);
				}

				if (isset($method['title'])) {
					return $this->ensureString($method['title']);
				}

				return $this->ensureString($method);
			}

			if (!is_string($method)) {
				return '';
			}

			$method = trim($method);

			if ($method === '') {
				return '';
			}

			$decoded = json_decode($method, true);

			if (is_array($decoded)) {
				return $this->orderMethodLabel($decoded);
			}

			return $method;
		}

		/**
		 * Build a printable billing/shipping address using order snapshot fields (all coerced to string).
		 */
		private function formatOrderAddressForPrint(array $order_info, string $address_type): string {
			$prefix = ($address_type === 'shipping') ? 'shipping' : 'payment';

			if (!empty($order_info[$prefix . '_address_format'])) {
				$format = $order_info[$prefix . '_address_format'];
			} else {
				$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
			}

			$find = [
				'{firstname}', '{lastname}', '{company}', '{address_1}', '{address_2}',
				'{city}', '{postcode}', '{zone}', '{zone_code}', '{country}',
			];

			$replace = [
				$this->ensureString($order_info[$prefix . '_firstname'] ?? ''),
				$this->ensureString($order_info[$prefix . '_lastname'] ?? ''),
				$this->ensureString($order_info[$prefix . '_company'] ?? ''),
				$this->ensureString($order_info[$prefix . '_address_1'] ?? ''),
				$this->ensureString($order_info[$prefix . '_address_2'] ?? ''),
				$this->ensureString($order_info[$prefix . '_city'] ?? ''),
				$this->ensureString($order_info[$prefix . '_postcode'] ?? ''),
				$this->ensureString($order_info[$prefix . '_zone'] ?? ''),
				$this->ensureString($order_info[$prefix . '_zone_code'] ?? ''),
				$this->ensureString($order_info[$prefix . '_country'] ?? ''),
			];

			$formatted = str_replace($find, $replace, $format);

			return str_replace(
				["\r\n", "\r", "\n"],
				'<br />',
				preg_replace(["/\s\s+/", "/\r\r+/", "/\n\n+/"], '<br />', trim($formatted))
			);
		}

		/**
		 * Render address on pick slips without HTML parsing (avoids "Array to string" / stray "<" issues in TCPDF).
		 */
		private function writePickslipAddressCell($pdf, float $x, string $address_html): void {
			$text = str_replace(['<br />', '<br/>', '<br>'], "\n", $this->plainTextForPrint($address_html));
			$y = $pdf->GetY();
			$pdf->MultiCell(90, 0, $text, 0, 'L', false, 1, $x, $y, true, 0, false);
		}

	    public function getNumPrints($order_id) {
			$query = $this->db->query("
				SELECT num_prints FROM `" . DB_PREFIX . "order`
				WHERE order_id = {$order_id}
			");
			return $query->row['num_prints'];
		}

		public function getScriptStatus($order_id) {
			$query = $this->db->query("
				SELECT script_detail FROM `" . DB_PREFIX . "order`
				WHERE order_id = {$order_id}
			");
			return $query->row['script_detail'];
		}

		public function getScriptAction($order_id) {
			$query = $this->db->query("
				SELECT script_action FROM `" . DB_PREFIX . "order`
				WHERE order_id = {$order_id}
			");
			if($query->row['script_detail']=="R") return 'Return Repeat Scripts';
			else return 'Keep Scripts on File';
		}

		public function consolidatePDF($generated_files, $output_dir = null) {
		    require_once(DIR_SYSTEM . 'library/fpdf/fpdf.php');
		    require_once(DIR_SYSTEM . 'library/fpdi/src/autoload.php');

		    $pdf = new \setasign\Fpdi\Fpdi(); // Use Fpdi for FPDF
		    $pdf->SetAutoPageBreak(false);

		    foreach ($generated_files as $current_file) {
		        if (!file_exists($current_file)) continue;

		        $pageCount = $pdf->setSourceFile($current_file);
		        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
		            $templateId = $pdf->importPage($pageNo);
		            $size = $pdf->getTemplateSize($templateId);

		            $width = $size['w'] ?? $size['width'] ?? 0;
		            $height = $size['h'] ?? $size['height'] ?? 0;

		            if ($width > 0 && $height > 0) {
		                $orientation = ($width > $height) ? 'L' : 'P';
		                $pdf->AddPage($orientation, [$width, $height]);
		                $pdf->useTemplate($templateId);
		            }
		        }
		    }

		    $output_dir = $output_dir ?: DIR_APPLICATION . 'output/';
		    if (!is_dir($output_dir)) mkdir($output_dir, 0775, true);

		    $filename = 'invoice-picking-' . time() . '.pdf';
		    $full_path = $output_dir . $filename;

		    $pdf->Output($full_path, 'F');

		    return $filename;
		}

		public function startDoc() {
			require_once(DIR_SYSTEM . 'library/TCPDF/tcpdf.php');
			require_once(DIR_SYSTEM . 'library/wdflow/document.class.php');

			// create new PDF document
			$pdf = new WdFlowDoc(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

			$this->load->language('sale/order');
			$pdf->site_name = $this->language->get('text_invoice');
			$pdf->logo = DIR_IMAGE."catalog/logo.png";

			// $pdf->logo_x = $this->config->get('config_invoice_x');
			// $pdf->logo_y = $this->config->get('config_invoice_y');
			// $pdf->logo_w = $this->config->get('config_invoice_w');
			// $pdf->logo_h = $this->config->get('config_invoice_h');

			$pdf->store_name = $this->config->get('config_name');
			$pdf->abn = $this->config->get('config_abn');

			// set default header data
			$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);

			// set header and footer fonts
			$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
			$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

			// set default monospaced font
			$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

			// set margins
			$pdf->SetMargins(15, 45, 15);
			$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
			$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

			// set auto page breaks
			$pdf->SetAutoPageBreak(FALSE, 35);

			// set image scale factor
			$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

			return $pdf;
		}

		/**
		 * Prefetch products, options, totals, and warehouse locations for a print batch.
		 *
		 * @param list<int> $order_ids
		 * @return array{products: array<int, list<array>>, options: array<int, list<array>>, totals: array<int, list<array>>, locations: array<int, string>, generics: array<int, bool>, uploads: array<string, string>}
		 */
		private function prefetchPrintBatchData(array $order_ids): array {
			$order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));

			$result = [
				'products'  => [],
				'options'   => [],
				'totals'    => [],
				'locations' => [],
				'generics'  => [],
				'uploads'   => [],
			];

			if (!$order_ids) {
				return $result;
			}

			$id_list = implode(',', $order_ids);

			$product_query = $this->db->query("
				SELECT `op`.*, `p`.`medcan`, `p`.`location`, `p`.`prescription` AS `product_prescription`
				FROM `" . DB_PREFIX . "order_product` `op`
				LEFT JOIN `" . DB_PREFIX . "product` `p` ON `op`.`product_id` = `p`.`product_id`
				WHERE `op`.`order_id` IN (" . $id_list . ")
				ORDER BY `op`.`order_id` ASC, `op`.`order_product_id` ASC
			");

			foreach ($product_query->rows as $row) {
				$oid = (int)$row['order_id'];
				$result['products'][$oid][] = $row;

				if (!empty($row['product_id'])) {
					$result['locations'][(int)$row['product_id']] = (string)($row['location'] ?? '');
				}
			}

			$option_query = $this->db->query("
				SELECT *
				FROM `" . DB_PREFIX . "order_option`
				WHERE `order_id` IN (" . $id_list . ")
				ORDER BY `order_option_id` ASC
			");

			$profile_ids = [];
			$upload_codes = [];

			foreach ($option_query->rows as $row) {
				$opid = (int)$row['order_product_id'];
				$result['options'][$opid][] = $row;

				if ((string)$row['product_option_id'] === '999') {
					$profile_ids[(int)$row['product_option_value_id']] = true;
				}

				if (($row['type'] ?? '') === 'file' && !empty($row['value'])) {
					$upload_codes[$row['value']] = true;
				}
			}

			if ($profile_ids) {
				$profile_query = $this->db->query("
					SELECT `profile_id`, `pat_generic`
					FROM `" . DB_PREFIX . "profile`
					WHERE `profile_id` IN (" . implode(',', array_keys($profile_ids)) . ")
				");

				foreach ($profile_query->rows as $row) {
					$result['generics'][(int)$row['profile_id']] = (($row['pat_generic'] ?? '') === 'Y');
				}
			}

			if ($upload_codes) {
				$this->load->model('tool/upload');

				foreach (array_keys($upload_codes) as $code) {
					$upload_info = $this->model_tool_upload->getUploadByCode($code);
					$result['uploads'][$code] = $upload_info['name'] ?? '';
				}
			}

			$total_query = $this->db->query("
				SELECT *
				FROM `" . DB_PREFIX . "order_total`
				WHERE `order_id` IN (" . $id_list . ")
				ORDER BY `order_id` ASC, `sort_order` ASC
			");

			foreach ($total_query->rows as $row) {
				$result['totals'][(int)$row['order_id']][] = $row;
			}

			return $result;
		}

		/**
		 * Write a bordered product-name cell with plain options (avoids TCPDF writeHTML).
		 *
		 * @return float Cell height used
		 */
		private function writeProductNameCell($pdf, float $width, array $product, bool $invoice_style = false): float {
			$lines = [$this->plainTextForPrint($product['name'] ?? '')];

			if (!empty($product['option']) && is_array($product['option'])) {
				foreach ($product['option'] as $option) {
					$generics_str = '';

					if ($invoice_style && !empty($option['allow_generics'])) {
						$generics_str = ' (Generic allowed)';
					}

					$lines[] = $this->plainTextForPrint(
						($option['name'] ?? '') . ': ' . ($option['value'] ?? '') . $generics_str
					);
				}
			}

			$text = implode("\n", $lines);
			$start_x = $pdf->GetX();
			$top_y = $pdf->GetY();

			$pdf->MultiCell($width, 5, $text, 1, 'L', false, 2, $start_x, $top_y, true, 0, false, true, 0, 'T', false);

			return max(5.0, $pdf->GetY() - $top_y);
		}

		/**
		 * Append picking-slip pages for one order onto an existing TCPDF document.
		 */
		private function appendPickSlipPages($pdf, array $data): void {
			$product_data = $data['order']['product'] ?? [];

			$pdf->page_title = "Picking Slip";
			$pdf->AddPage();

			$this->drawPickslipHeader($pdf, $data);
			$this->drawPickslipTableHeader($pdf);

			$pdf->SetFont('helvetica', '', 9);

			foreach ($product_data as $product) {
				if (($pdf->GetY() + 20) > 270) {
					$pdf->AddPage();
					$this->drawPickslipHeader($pdf, $data, false);
					$this->drawPickslipTableHeader($pdf);
					$pdf->SetFont('helvetica', '', 9);
				}

				$pdf->SetX(15);
				$start_x = $pdf->GetX();
				$top_y = $pdf->GetY();
				$cell_height = $this->writeProductNameCell($pdf, 75, $product, false);

				$pdf->SetXY($start_x + 75, $top_y);
				$pdf->Cell(35, $cell_height, $this->ensureString($product['model'] ?? ''), 1, 0, 'C');
				$pdf->Cell(15, $cell_height, $this->ensureString($product['quantity'] ?? ''), 1, 0, 'C');
				$pdf->Cell(25, $cell_height, $this->ensureString($product['warehouse_location'] ?? ''), 1, 0, 'C');
				$pdf->Cell(30, $cell_height, $this->ensureString($product['picked'] ?? ''), 1, 1, 'L');
			}
		}

		/**
		 * Append tax-invoice pages for one order onto an existing TCPDF document.
		 */
		private function appendInvoicePages($pdf, array $data): void {
			$product_data = $data['order']['product'] ?? [];

			$pdf->page_title = "Tax Invoice";
			$pdf->AddPage();
			$this->drawInvoiceHeader($pdf, $data);
			$this->drawInvoiceTableHeader($pdf);

			foreach ($product_data as $product) {
				if (($pdf->GetY() + 20) > 270) {
					$pdf->AddPage();
					$this->drawInvoiceHeader($pdf, $data, false);
					$this->drawInvoiceTableHeader($pdf);
				}

				$pdf->SetX(15);
				$start_x = $pdf->GetX();
				$top_y = $pdf->GetY();
				$cell_height = $this->writeProductNameCell($pdf, 80.5, $product, true);

				$pdf->SetXY($start_x + 80.5, $top_y);
				$pdf->Cell(34, $cell_height, $this->ensureString($product['model']), 1, 0, 'C', 0, '', 0, false, 'T', 'C');
				$pdf->Cell(12.5, $cell_height, $this->ensureString($product['quantity']), 1, 0, 'C', 0);
				$pdf->Cell(25.5, $cell_height, $this->ensureString($product['price']), 1, 0, 'R', 0);
				$pdf->Cell(0, $cell_height, $this->ensureString($product['total']), 1, 1, 'R', 0);
			}

			$pdf->Cell(0, 0, '', 'T');
			$this->drawInvoiceVouchers($data, $pdf);
			$this->drawInvoiceTotals($data, $pdf);
		}

		/**
		 * Build pick-slip view data from an order + optional prefetch map.
		 *
		 * @param array<string, mixed>|null $batch
		 */
		private function buildPickSlipData(int $order_id, array $order_info, ?array $batch = null): array {
			$num_prints = (int)($order_info['num_prints'] ?? $this->getNumPrints($order_id));
			$products = $batch['products'][$order_id] ?? null;

			if ($products === null) {
				$this->load->model('sale/order');
				$products = $this->model_sale_order->getProducts($order_id);
			}

			$product_data = [];

			foreach ($products as $product) {
				$order_product_id = (int)$product['order_product_id'];
				$options = $batch['options'][$order_product_id] ?? null;

				if ($options === null) {
					$this->load->model('sale/order');
					$options = $this->model_sale_order->getOptions($order_id, $order_product_id);
				}

				$option_data = [];

				foreach ($options as $option) {
					if (($option['type'] ?? '') !== 'file') {
						$value = $option['value'];
					} else {
						if (isset($batch['uploads'][$option['value']])) {
							$value = $batch['uploads'][$option['value']];
						} else {
							$this->load->model('tool/upload');
							$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);
							$value = $upload_info['name'] ?? '';
						}
					}

					$option_data[] = ['name' => $option['name'], 'value' => $value];
				}

				$location = '';
				$product_id = (int)($product['product_id'] ?? 0);

				if ($product_id > 0) {
					if ($batch !== null && array_key_exists($product_id, $batch['locations'])) {
						$location = $batch['locations'][$product_id];
					} elseif (isset($product['location'])) {
						$location = (string)$product['location'];
					} else {
						$loc_query = $this->db->query("SELECT `location` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . $product_id . "'");
						$location = $loc_query->num_rows ? (string)$loc_query->row['location'] : '';
					}
				}

				$product_data[] = [
					'name' => $product['name'] ?? '',
					'model' => $product['model'] ?? '',
					'option' => $option_data,
					'quantity' => $product['quantity'] ?? 0,
					'warehouse_location' => $location,
					'picked' => ''
				];
			}

			return [
				'order' => [
					'order_id' => $order_id,
					'num_prints' => $num_prints,
					'customer_id' => $order_info['customer_id'] ?? '',
					'date_added' => $order_info['date_added'] ?? '',
					'payment_method' => $this->orderMethodLabel($order_info['payment_method'] ?? ''),
					'telephone' => $order_info['telephone'] ?? '',
					'email' => $order_info['email'] ?? '',
					'shipping_method' => $this->orderMethodLabel($order_info['shipping_method'] ?? ''),
					'payment_address' => $this->formatOrderAddressForPrint($order_info, 'payment'),
					'shipping_address' => $this->formatOrderAddressForPrint($order_info, 'shipping'),
					'product' => $product_data,
					'comment' => $this->ensureString($order_info['comment'] ?? ''),
					'pickslip_note' => $this->ensureString($order_info['pickslip_note'] ?? '')
				]
			];
		}

		/**
		 * Build invoice view data from an order + optional prefetch map.
		 *
		 * @param array<string, mixed>|null $batch
		 * @param array<int, array<string, mixed>> $store_settings_cache
		 */
		private function buildInvoiceData(int $order_id, array $order_info, ?array $batch = null, array &$store_settings_cache = []): array {
			$this->load->language('checkout/order');

			$num_prints = (int)($order_info['num_prints'] ?? $this->getNumPrints($order_id));
			$store_id = (int)$order_info['store_id'];

			if (!isset($store_settings_cache[$store_id])) {
				$this->load->model('setting/setting');
				$store_settings_cache[$store_id] = $this->model_setting_setting->getSetting('config', $store_id);
			}

			$store_info = $store_settings_cache[$store_id];

			if ($store_info) {
				$store_address = $store_info['config_address'];
				$store_email = $store_info['config_email'];
				$store_telephone = $store_info['config_telephone'];
			} else {
				$store_address = $this->config->get('config_address');
				$store_email = $this->config->get('config_email');
				$store_telephone = $this->config->get('config_telephone');
			}

			$invoice_no = $order_info['invoice_no']
				? $order_info['invoice_prefix'] . $order_info['invoice_no']
				: '';

			$products = $batch['products'][$order_id] ?? null;

			if ($products === null) {
				$this->load->model('sale/order');
				$products = $this->model_sale_order->getProducts($order_id);
			}

			$product_data = [];

			foreach ($products as $product) {
				$order_product_id = (int)$product['order_product_id'];
				$options = $batch['options'][$order_product_id] ?? null;

				if ($options === null) {
					$this->load->model('sale/order');
					$options = $this->model_sale_order->getOptions($order_id, $order_product_id);
				}

				$option_data = [];

				foreach ($options as $option) {
					$allow_generics = false;

					if ((string)$option['product_option_id'] === '999') {
						$profile_id = (int)$option['product_option_value_id'];

						if ($batch !== null && array_key_exists($profile_id, $batch['generics'])) {
							$allow_generics = $batch['generics'][$profile_id];
						} else {
							$query = $this->db->query("
								SELECT pat_generic FROM `" . DB_PREFIX . "profile`
								WHERE profile_id = " . $profile_id . "
							");
							$allow_generics = isset($query->row['pat_generic']) && $query->row['pat_generic'] === 'Y';
						}

						$value = $option['value'];
					} elseif (($option['type'] ?? '') !== 'file') {
						$value = $option['value'];
					} else {
						if (isset($batch['uploads'][$option['value']])) {
							$value = $batch['uploads'][$option['value']];
						} else {
							$this->load->model('tool/upload');
							$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);
							$value = $upload_info ? $upload_info['name'] : '';
						}
					}

					$option_data[] = [
						'name' => $option['name'],
						'value' => $value,
						'allow_generics' => $allow_generics,
					];
				}

				$product_data[] = [
					'name' => $product['name'],
					'model' => $product['model'],
					'option' => $option_data,
					'quantity' => $product['quantity'],
					'restricted_prescr' => !empty($product['prescription_type_id']),
					'price' => $this->currency->format($product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
					'total' => $this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value'])
				];
			}

			$totals = $batch['totals'][$order_id] ?? null;

			if ($totals === null) {
				$this->load->model('sale/order');
				$totals = $this->model_sale_order->getTotals($order_id);
			}

			$total_data = [];

			foreach ($totals as $total) {
				$total_data[] = [
					'title' => $this->ensureString($total['title']),
					'text' => $this->ensureString($this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value'])),
				];
			}

			return [
				'order' => [
					'order_id' => $order_id,
					'num_prints' => $num_prints,
					'invoice_no' => $invoice_no,
					'date_added' => date($this->language->get('date_format_short'), strtotime($order_info['date_added'])),
					'store_name' => $order_info['store_name'],
					'store_url' => rtrim($this->ensureString($order_info['store_url'] ?? ''), '/'),
					'store_address' => nl2br($store_address),
					'store_email' => $store_email,
					'store_telephone' => $store_telephone,
					'customer_id' => $order_info['customer_id'] ?? '',
					'email' => $order_info['email'],
					'telephone' => $order_info['telephone'],
					'shipping_address' => $this->formatOrderAddressForPrint($order_info, 'shipping'),
					'shipping_method' => $order_info['shipping_method'],
					'payment_address' => $this->formatOrderAddressForPrint($order_info, 'payment'),
					'payment_method' => $order_info['payment_method'],
					'product' => $product_data,
					'voucher' => '',
					'total' => $total_data,
					'comment' => strip_tags($order_info['comment'])
				]
			];
		}

		/**
		 * Generate one combined PDF (pick slips + invoices) for a batch of orders.
		 *
		 * @param list<int|string> $order_ids
		 * @return array{file: string|false, filename: string, new_order_ids: list<int>}
		 */
		public function generateBatchPrintPdf(array $order_ids, bool $dispensary = false): array {
			$order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));
			$new_order_ids = [];

			if (!$order_ids) {
				return ['file' => false, 'filename' => '', 'new_order_ids' => []];
			}

			$this->load->model('sale/order');
			$this->load->model('setting/setting');
			$this->load->language('checkout/order');

			$batch = $this->prefetchPrintBatchData($order_ids);
			$store_settings_cache = [];
			$pdf = $this->startDoc();
			$printed_order_ids = [];

			$this->beginCheckoutHistoryBatch();

			try {
				$id_list = implode(',', $order_ids);
				$this->db->query("UPDATE `" . DB_PREFIX . "order` SET num_prints = 0 WHERE order_id IN (" . $id_list . ")");

				foreach ($order_ids as $order_id) {
					$order_info = $this->model_sale_order->getOrder($order_id);

					if (!$order_info) {
						continue;
					}

					$was_new = ((int)$order_info['order_status_id'] === 17);
					$order_info['num_prints'] = 0;

					$pick_data = $this->buildPickSlipData($order_id, $order_info, $batch);
					$this->appendPickSlipPages($pdf, $pick_data);

					$invoice_data = $this->buildInvoiceData($order_id, $order_info, $batch, $store_settings_cache);

					if ($was_new) {
						if ($dispensary) {
							$this->updateStatusToDispensary($order_id);
						} else {
							$this->updateStatusToInvoiced($order_id);
						}

						$new_order_ids[] = $order_id;
					}

					$this->appendInvoicePages($pdf, $invoice_data);
					$printed_order_ids[] = $order_id;
				}

				if ($printed_order_ids) {
					$this->db->query("UPDATE `" . DB_PREFIX . "order` SET num_prints = num_prints + 1 WHERE order_id IN (" . implode(',', $printed_order_ids) . ")");
				}
			} finally {
				$this->endCheckoutHistoryBatch();
			}

			if (!$printed_order_ids) {
				return ['file' => false, 'filename' => '', 'new_order_ids' => []];
			}

			$output_dir = realpath(DIR_APPLICATION . 'output/');

			if (!$output_dir) {
				mkdir(DIR_APPLICATION . 'output/', 0775, true);
				$output_dir = realpath(DIR_APPLICATION . 'output/');
			}

			$filename = 'invoice-picking-' . time() . '.pdf';
			$pdf_file = $output_dir . DIRECTORY_SEPARATOR . $filename;
			$pdf->Output($pdf_file, 'F');

			return [
				'file' => $pdf_file,
				'filename' => $filename,
				'new_order_ids' => $new_order_ids,
			];
		}

		public function generateInvoice($order_id, $update_status=true) {
			$pdf = $this->startDoc();

			$this->load->model('sale/order');

			$order_info = $this->model_sale_order->getOrder($order_id);

			if (!$order_info) {
				return false;
			}

			if ($order_info['order_status_id'] == '17' && $update_status) {
				$this->updateStatusToInvoiced((int)$order_id);
			}

			$data = $this->buildInvoiceData((int)$order_id, $order_info);
			$this->appendInvoicePages($pdf, $data);

			$filename = $order_id . '-invoice-slip.pdf';
			$output_dir = realpath(DIR_APPLICATION . 'output/');

			if (!$output_dir) {
				mkdir(DIR_APPLICATION . 'output/', 0775, true);
				$output_dir = realpath(DIR_APPLICATION . 'output/');
			}

			$pdf_file = $output_dir . DIRECTORY_SEPARATOR . $filename;
			$pdf->Output($pdf_file, 'F');

			return $pdf_file;
		}

		public function generateInvoiceForDispensary($order_id, $update_status=true) {
			$pdf = $this->startDoc();

			$this->load->model('sale/order');

			$order_info = $this->model_sale_order->getOrder($order_id);

			if (!$order_info) {
				return false;
			}

			if ($order_info['order_status_id'] == '17' && $update_status) {
				$this->updateStatusToDispensary((int)$order_id);
			}

			$data = $this->buildInvoiceData((int)$order_id, $order_info);
			$this->appendInvoicePages($pdf, $data);

			$filename = $order_id . '-invoice-slip.pdf';
			$output_dir = realpath(DIR_APPLICATION . 'output/');

			if (!$output_dir) {
				mkdir(DIR_APPLICATION . 'output/', 0775, true);
				$output_dir = realpath(DIR_APPLICATION . 'output/');
			}

			$pdf_file = $output_dir . DIRECTORY_SEPARATOR . $filename;
			$pdf->Output($pdf_file, 'F');

			return $pdf_file;
		}

		private function drawInvoiceVouchers($data, $pdf) {
			if (!isset($data['order']['voucher']) || empty($data['order']['voucher'])) {
				return; // no vouchers, nothing to render
			}

			$fill = false;

			foreach ($data['order']['voucher'] as $voucher) {
				if (($pdf->GetY() + 20) > 270) {
					$pdf->AddPage();
					$this->drawInvoiceHeader($pdf, $data, false);
				}

				$pdf->SetX(15);
				$pdf->Cell(80.5, 9, $this->ensureString($voucher['description']), 1, 0, 'C', 0, '', 0, false, 'T', 'C');
				$pdf->Cell(34, 9, '', 1, 0, 'C', 0, '', 0, false, 'T', 'C'); // no model for voucher
				$pdf->Cell(12.5, 9, '1', 1, 0, 'C', 0);
				$pdf->Cell(25.5, 9, $this->ensureString($voucher['amount']), 1, 0, 'R', 0);
				$pdf->Cell(0, 9, $this->ensureString($voucher['amount']), 1, 1, 'R', 0);

				$fill = !$fill;
			}
		}

		private function drawInvoiceTotals($data, $pdf) {
		    $pdf->Ln(2);
		    $fill = 0; // initialize $fill to avoid warnings
		    foreach ($data['order']['total'] as $total) {
		        if(($pdf->GetY() + 9) > 280) {
		            $pdf->AddPage();
		            $this->drawInvoiceHeader($pdf, $data, false);
		        }

		        if($total['title'] == "Total") {
		            $pdf->SetFont('helvetica', 'B', 10);
		        } else {
		            $pdf->SetFont('helvetica', '', 10);
		        }

		        $pdf->Cell(152.5, 8, $this->ensureString($total['title'] ?? '') . ":", 0, 0, 'R', 0);
		        $pdf->Cell(0, 8, $this->ensureString($total['text'] ?? ''), 0, 1, 'R', 0);

		        $fill = !$fill;
		    }
		}

		private function drawInvoiceTableHeader($pdf) {
			# Draw Header
			//$pdf->Cell(7, 7, '', 1, 0, 'C', 1);
			$pdf->Cell(80.5, 7, 'Product', 1, 0, 'L', 1);
			$pdf->Cell(34, 7, 'Model', 1, 0, 'C', 1);
			$pdf->Cell(12.5, 7, 'Qty', 1, 0, 'C', 1);
			$pdf->Cell(25.5, 7, 'Unit Price', 1, 0, 'R', 1);
			$pdf->Cell(0, 7, 'Total', 1, 1, 'R', 1);

			// Color and font restoration
			$pdf->SetFillColor(224, 235, 255);
			$pdf->SetTextColor(0);
			$pdf->SetFont('');
		}

		public function ResetNumPrints($order_id) {
			$this->db->query("UPDATE `" . DB_PREFIX . "order` SET num_prints = 0 WHERE order_id =". $order_id);
		    
		}

		private function drawInvoiceHeader($pdf, $data, $draw_header=true) {
			$start_y = $pdf->GetY();

			// Add 'Duplicate' Watermark where the number of prints is greater than 0
			if($data['order']['num_prints'] > 0) {
				$pdf->SetAlpha(0.2);
				$pdf->SetFont('helvetica', 'B', 95);
				$pdf->SetTextColor(200,200,200);
				$pdf->SetXY(36, 200);
				$pdf->StartTransform();
				$pdf->Rotate(55);
				$pdf->Cell(0, 0, 'DUPLICATE', 0, 1, 'C', 0, '', 0);
				$pdf->StopTransform();
			}

			// Draw Order Barcode
			$pdf->SetTextColor(0,0,0);
			$pdf->SetFillColor(0,0,0);
			$pdf->SetAlpha(1);
			$pdf->SetXY(160, 30);
			$style = array(
				'position' => '',
				'align' => 'R',
				'stretch' => false,
				'fitwidth' => true,
				'cellfitalign' => '',
				'border' => true,
				'hpadding' => 'auto',
				'vpadding' => 'auto',
				'fgcolor' => array(0,0,0),
				'bgcolor' => false, //array(255,255,255),
				'text' => false,
				'font' => 'helvetica',
				'fontsize' => 8,
				'stretchtext' => 4
			);
			$pdf->write1DBarcode($data['order']['order_id']."\r", 'C128', '', '', '', 18, 0.4, $style, 'N');

			// Write Invoice Details
			$pdf->SetY($start_y+10);

			if($draw_header) {
				//Section Title
		        $pdf->SetY($start_y + 10);
		        $pdf->SetFont('helvetica', 'B', 12);
		        $pdf->Cell(0, 14, "Details", 0, true, 'L');

		        $inv_no = $this->ensureString($data['order']['invoice_no'] ?? '');
		        $inv_date_added = $this->ensureString($data['order']['date_added'] ?? '');
		        $inv_payment_method = $this->orderMethodLabel($data['order']['payment_method'] ?? '');
		        $inv_telephone = $this->ensureString($data['order']['telephone'] ?? '');
		        $inv_email = $this->ensureString($data['order']['email'] ?? '');
		        $inv_customer_id = (!empty($data['order']['customer_id']) && $data['order']['customer_id'] != '0') ? $this->ensureString($data['order']['customer_id']) : 'Guest';
		        $shipping_method = $this->orderMethodLabel($data['order']['shipping_method'] ?? '');

		        //Invoice Details
		        $pdf->SetFont('helvetica', '', 10);

		        $pdf->Cell(30, 0, "Invoice No:", 0, false, 'L');
		        $pdf->Cell(0, 0, $inv_no, 0, true, 'L');

		        $pdf->Cell(30, 0, "Date Added:", 0, false, 'L');
		        $pdf->Cell(0, 0, $inv_date_added, 0, true, 'L');

		        $pdf->Cell(30, 0, "Payment Method:", 0, false, 'L');
		        $pdf->Cell(0, 0, $inv_payment_method, 0, true, 'L');

		        $pdf->Cell(30, 0, "Telephone", 0, false, 'L');
		        $pdf->Cell(0, 0, $inv_telephone, 0, true, 'L');

		        $pdf->Cell(30, 0, "Email:", 0, false, 'L');
		        $pdf->Cell(0, 0, $inv_email, 0, true, 'L');

		        $pdf->Cell(30, 0, "Customer No.", 0, false, 'L');
		        $pdf->Cell(0, 0, $inv_customer_id, 0, true, 'L');

		        $pdf->Cell(30, 0, "Shipping Method:", 0, false, 'L');
		        if ($shipping_method !== '' && stristr($shipping_method, 'Store Pickup')) {
		            $pdf->Cell(30, 0, "Store Pickup:", 0, false, 'L');
		        } else {
		            $pdf->Cell(0, 0, $shipping_method, 0, true, 'L');
		        }

		        //Optional Pickslip Note
		        if (!empty($data['order']['pickslip_note'])) {
		            $pdf->SetFont('helvetica', 'B', 10);
		            $pdf->MultiCell(30, 6, $this->ensureString($data['order']['pickslip_note']), 0, 'L', 0, 1, 15, ($pdf->GetY() - 2));
		            $pdf->SetFont('helvetica', '', 10);
		        }


				//Payment Details
		        $pdf->Ln();
		        $block_y = $pdf->GetY();
		        $pdf->SetFont('helvetica', 'B', 12);
		        $pdf->Cell(0, 14, "Payment Details", 0, true, 'L');
		        $pdf->SetFont('helvetica', '', 10);
		        $this->writePickslipAddressCell($pdf, 15, $this->ensureString($data['order']['payment_address']));
		        $post_pmt_y = $pdf->GetY();

		        //Shipping Details
		        $pdf->SetY(110, $block_y);
		        $pdf->Ln();
		        $pdf->SetFont('helvetica', 'B', 12);
		        $pdf->SetXY(110, $block_y);
		        $pdf->Cell(0, 14, "Shipping Details", 0, true, 'L');
		        $pdf->SetFont('helvetica', '', 10);
		        $pdf->SetX(110);
		        $this->writePickslipAddressCell($pdf, 110, $this->ensureString($data['order']['shipping_address']));
		        $post_shipping_y = $pdf->GetY();


				# Draw Contents Table
				# -------------------------------------------
				$pdf->Ln();
				$pdf->SetFont('helvetica', 'B', 12);
				if($post_pmt_y >= $post_shipping_y) $pdf->SetXY(15,($post_pmt_y+10));
				else $pdf->SetXY(15,($post_shipping_y+10));
				$pdf->Cell(0, 14, "Contents", 0, true, 'L', 0, '', 0, false, 'M', 'M');
				//$data['order']['comment'] = "Lorem ipsum dolor sit amet, consectetur adipiscing elit. Praesent auctor vitae libero id blandit. Sed ultrices nulla justo, tempus blandit lacus molestie quis. Morbi gravida nulla sit amet dolor pellentesque euismod. Nulla luctus velit nulla, ut hendrerit urna aliquam sollicitudin. Donec laoreet dolor id efficitur vestibulum. Morbi eget massa ligula.";
				if(isset($data['order']['comment']) && !empty($data['order']['comment'])) {
					//$pdf->SetFont('helvetica', 'BI', 10);
					//$pdf->Cell(29, 9, "Order Comment: ", 0, false, 'L', 0, '', 0, false, 'M', 'M');
					//$pdf->SetXY($pdf->GetX(), $pdf->GetY()-2);
					$pdf->SetFont('helvetica', 'I', 10);
					$pdf->MultiCell(0, 9, $this->ensureString($data['order']['comment']), 0, 'L', 0);
					$pdf->Ln(1.5);
				}
				$pdf->SetFont('helvetica', '', 10);
				$pdf->SetXY(15, $pdf->GetY());
			}

			$pdf->SetFont('helvetica', '', 10);
			$pdf->SetFillColor(255, 255, 255);
			$pdf->SetTextColor(0);
			$pdf->SetDrawColor(100, 100, 100);
			$pdf->SetLineWidth(0.2);
			$pdf->SetFont('', 'B');
		}

		public function outputPdf($filename) {
		    $mimeType = 'application/pdf';

		    header('HTTP/1.0 200 OK');
		    header('Cache-Control: public, must-revalidate, max-age=0');
		    header('Pragma: no-cache');
		    header("Content-Type: $mimeType");
		    header("Content-Disposition: inline; filename='" . basename($filename) . "'");
		    header('Accept-Ranges: bytes');
		    header("Content-Transfer-Encoding: binary");
		    header('Content-Length:' . filesize($filename));

		    ob_clean();
		    flush();

		    readfile($filename);
		    exit;
		}

		public function getNewOrders() {
			$new_orders = array();
			$cq = $this->db->query("
				SELECT order_id FROM `".DB_PREFIX."order` o
				WHERE o.order_status_id = 17
			");
			if(sizeof($cq->rows)>0) {
				foreach($cq->rows as $record) {
					$new_orders[] = (int)$record['order_id'];
				}
			}
			return $new_orders;
    	}

		/**
		 * From a page selection, return order IDs that are still NEW (status 17).
		 *
		 * @param array<int|string> $order_ids
		 * @return list<int>
		 */
		public function getNewOrderIdsFromList(array $order_ids): array {
			$order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));

			if (!$order_ids) {
				return [];
			}

			$query = $this->db->query("
				SELECT order_id
				FROM `" . DB_PREFIX . "order`
				WHERE order_status_id = 17
				AND order_id IN (" . implode(',', $order_ids) . ")
				ORDER BY order_id ASC
			");

			$new_orders = [];

			foreach ($query->rows as $row) {
				$new_orders[] = (int)$row['order_id'];
			}

			return $new_orders;
		}

		/**
		 * From a page selection, return NEW dispensary order IDs (status 17 + prescription products).
		 *
		 * @param array<int|string> $order_ids
		 * @return list<int>
		 */
		public function getNewDispensaryOrderIdsFromList(array $order_ids): array {
			$order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));

			if (!$order_ids) {
				return [];
			}

			$query = $this->db->query("
				SELECT DISTINCT o.order_id
				FROM `" . DB_PREFIX . "order` o
				INNER JOIN `" . DB_PREFIX . "order_product` op ON op.order_id = o.order_id
				INNER JOIN `" . DB_PREFIX . "product` p ON p.product_id = op.product_id
				WHERE o.order_status_id = 17
				AND p.prescription = 1
				AND o.order_id IN (" . implode(',', $order_ids) . ")
				ORDER BY o.order_id ASC
			");

			$new_orders = [];

			foreach ($query->rows as $row) {
				$new_orders[] = (int)$row['order_id'];
			}

			return $new_orders;
		}

		public function getNewDispensaryOrders(): array {
			$new_orders = [];

			$query = $this->db->query("
				SELECT DISTINCT o.order_id
				FROM `" . DB_PREFIX . "order` o
				INNER JOIN `" . DB_PREFIX . "order_product` op ON op.order_id = o.order_id
				INNER JOIN `" . DB_PREFIX . "product` p ON p.product_id = op.product_id
				WHERE o.order_status_id = 17
				AND p.prescription = 1
			");

			if ($query->num_rows) {
				foreach ($query->rows as $row) {
					$new_orders[] = (int)$row['order_id'];
				}
			}

			return $new_orders;
		}

		/**
		 * From a page selection, return NEW order IDs (status 17) with no prescription products.
		 *
		 * @param array<int|string> $order_ids
		 * @return list<int>
		 */
		public function getNewNonDispensaryOrderIdsFromList(array $order_ids): array {
			$order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));

			if (!$order_ids) {
				return [];
			}

			$query = $this->db->query("
				SELECT o.order_id
				FROM `" . DB_PREFIX . "order` o
				WHERE o.order_status_id = 17
				AND o.order_id IN (" . implode(',', $order_ids) . ")
				AND NOT EXISTS (
					SELECT 1
					FROM `" . DB_PREFIX . "order_product` op
					INNER JOIN `" . DB_PREFIX . "product` p ON p.product_id = op.product_id
					WHERE op.order_id = o.order_id
					AND p.prescription = 1
				)
				ORDER BY o.order_id ASC
			");

			$new_orders = [];

			foreach ($query->rows as $row) {
				$new_orders[] = (int)$row['order_id'];
			}

			return $new_orders;
		}

		/**
		 * New orders (status 17) that do not contain prescription products.
		 */
		public function getNewNonDispensaryOrders(): array {
			$new_orders = [];

			$query = $this->db->query("
				SELECT o.order_id
				FROM `" . DB_PREFIX . "order` o
				WHERE o.order_status_id = 17
				AND NOT EXISTS (
					SELECT 1
					FROM `" . DB_PREFIX . "order_product` op
					INNER JOIN `" . DB_PREFIX . "product` p ON p.product_id = op.product_id
					WHERE op.order_id = o.order_id
					AND p.prescription = 1
				)
			");

			if ($query->num_rows) {
				foreach ($query->rows as $row) {
					$new_orders[] = (int)$row['order_id'];
				}
			}

			return $new_orders;
		}

		/**
		 * From a page selection, return NEW order IDs (status 17) with pickup shipping.
		 *
		 * @param array<int|string> $order_ids
		 * @return list<int>
		 */
		public function getNewPickupOrderIdsFromList(array $order_ids): array {
			$order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));

			if (!$order_ids) {
				return [];
			}

			$query = $this->db->query("
				SELECT o.order_id
				FROM `" . DB_PREFIX . "order` o
				WHERE o.order_status_id = 17
				AND LOWER(COALESCE(o.shipping_method, '')) LIKE '%pickup%'
				AND o.order_id IN (" . implode(',', $order_ids) . ")
				ORDER BY o.order_id ASC
			");

			$new_orders = [];

			foreach ($query->rows as $row) {
				$new_orders[] = (int)$row['order_id'];
			}

			return $new_orders;
		}

		/**
		 * New orders (status 17) whose shipping method/code indicates store pickup.
		 * Matches JSON shipping_method text (e.g. pickup.pickup) or display names containing "pickup".
		 */
		public function getNewPickupOrders(): array {
			$new_orders = [];

			$query = $this->db->query("
				SELECT o.order_id
				FROM `" . DB_PREFIX . "order` o
				WHERE o.order_status_id = 17
				AND LOWER(COALESCE(o.shipping_method, '')) LIKE '%pickup%'
			");

			if ($query->num_rows) {
				foreach ($query->rows as $row) {
					$new_orders[] = (int)$row['order_id'];
				}
			}

			return $new_orders;
		}

		/**
		 * From a page selection, return NEW order IDs (status 17) with express shipping.
		 *
		 * @param array<int|string> $order_ids
		 * @return list<int>
		 */
		public function getNewExpressOrderIdsFromList(array $order_ids): array {
			$order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids), static fn(int $id): bool => $id > 0)));

			if (!$order_ids) {
				return [];
			}

			$query = $this->db->query("
				SELECT o.order_id
				FROM `" . DB_PREFIX . "order` o
				WHERE o.order_status_id = 17
				AND LOWER(COALESCE(o.shipping_method, '')) LIKE '%express%'
				AND o.order_id IN (" . implode(',', $order_ids) . ")
				ORDER BY o.order_id ASC
			");

			$new_orders = [];

			foreach ($query->rows as $row) {
				$new_orders[] = (int)$row['order_id'];
			}

			return $new_orders;
		}

		/**
		 * New orders (status 17) whose shipping indicates express (e.g. Eparcel Express).
		 */
		public function getNewExpressOrders(): array {
			$new_orders = [];

			$query = $this->db->query("
				SELECT o.order_id
				FROM `" . DB_PREFIX . "order` o
				WHERE o.order_status_id = 17
				AND LOWER(COALESCE(o.shipping_method, '')) LIKE '%express%'
			");

			if ($query->num_rows) {
				foreach ($query->rows as $row) {
					$new_orders[] = (int)$row['order_id'];
				}
			}

			return $new_orders;
		}

    	public function generatePickSlip($order_id) {
		    $pdf = $this->startDoc();

		    $this->load->model('sale/order');

		    $order_info = $this->model_sale_order->getOrder($order_id);

		    if (!$order_info) {
				return false;
			}

		    $data = $this->buildPickSlipData((int)$order_id, $order_info);
		    $this->appendPickSlipPages($pdf, $data);

		    $filename = $order_id . "-picking-slip.pdf";
		    $output_dir = realpath(DIR_APPLICATION . 'output/');
		    if (!$output_dir) {
		        mkdir(DIR_APPLICATION . 'output/', 0775, true);
		        $output_dir = realpath(DIR_APPLICATION . 'output/');
		    }
		    $pdf_file = $output_dir . DIRECTORY_SEPARATOR . $filename;
		    $pdf->Output($pdf_file, 'F');

		    return $pdf_file;
		}


		private function drawPickslipTableHeader($pdf) {
	  		# Draw Header
			$pdf->Cell(75, 7, 'Product', 1, 0, 'L', 1);
			$pdf->Cell(35, 7, 'Model', 1, 0, 'C', 1);
			$pdf->Cell(15, 7, 'Qty', 1, 0, 'C', 1);
			$pdf->Cell(25, 7, 'Location', 1, 0, 'C', 1);
			$pdf->Cell(30, 7, 'Picked By', 1, 1, 'C', 1);

			// Color and font restoration
			$pdf->SetFillColor(224, 235, 255);
			$pdf->SetTextColor(0);
			$pdf->SetFont('');
	    }

	    private function drawPickslipHeader($pdf, $data, $draw_header = true) {
		    $start_y = $pdf->GetY();

		    // Add 'Duplicate' Watermark
		    if (!empty($data['order']['num_prints']) && $data['order']['num_prints'] > 0) {
		        $pdf->SetAlpha(0.2);
		        $pdf->SetFont('helvetica', 'B', 95);
		        $pdf->SetTextColor(200,200,200);
		        $pdf->SetXY(36, 200);
		        $pdf->StartTransform();
		        $pdf->Rotate(55);
		        $pdf->Cell(0, 0, 'DUPLICATE', 0, 1, 'C', 0, '', 0);
		        $pdf->StopTransform();
		    }

		    // Draw Order Barcode
		    $pdf->SetTextColor(0,0,0);
		    $pdf->SetFillColor(0,0,0);
		    $pdf->SetAlpha(1);
		    $pdf->SetXY(160, 30);
		    $style = [
		        'position' => '',
		        'align' => 'R',
		        'stretch' => false,
		        'fitwidth' => true,
		        'cellfitalign' => '',
		        'border' => true,
		        'hpadding' => 'auto',
		        'vpadding' => 'auto',
		        'fgcolor' => array(0,0,0),
		        'bgcolor' => false,
		        'text' => false,
		        'font' => 'helvetica',
		        'fontsize' => 8,
		        'stretchtext' => 4
		    ];
		    $pdf->write1DBarcode($data['order']['order_id']."\r", 'C128', '', '', '', 18, 0.4, $style, 'N');

		    static $printed_by_user = null;

		    if ($printed_by_user === null) {
		        $this->load->model('user/user');
		        $printed_by_user = $this->model_user_user->getUser($this->user->getId());
		    }

		    $user_info = $printed_by_user;
		    $order = $data['order'];

		    $order_no        = $this->ensureString($order['order_id'] ?? '');
		    $date_added      = $this->ensureString($order['date_added'] ?? '');
		    $payment_method  = $this->ensureString($order['payment_method'] ?? '');
		    $telephone       = $this->ensureString($order['telephone'] ?? '');
		    $email           = $this->ensureString($order['email'] ?? '');
		    $customer_no     = (!empty($order['customer_id']) && $order['customer_id'] != '0') ? $this->ensureString($order['customer_id']) : 'Guest';
		    $printed_by      = $this->ensureString(($user_info['firstname'] ?? '').' '.($user_info['lastname'] ?? ''));
		    $datetime        = date("d/m/y @ H:ia");
		    $shipping_method = $this->ensureString($order['shipping_method'] ?? '');
		    $pickslip_note   = $this->ensureString($order['pickslip_note'] ?? '');
		    $comment         = $this->ensureString($order['comment'] ?? '');

		    $payment_address = $this->ensureString($order['payment_address'] ?? '');
		    $shipping_address = $this->ensureString($order['shipping_address'] ?? '');

		    if ($draw_header) {
		        $pdf->SetY($start_y+10);
		        $pdf->SetFont('helvetica', 'B', 12);
		        $pdf->Cell(0, 14, "Details", 0, true, 'L');

		        // Picking Slip Details
				$pdf->SetFont('helvetica', '', 10);

				$pdf->Cell(30, 0, "Order No.:", 0, false, 'L');
				$pdf->Cell(0, 0, $order_no, 0, true, 'L');

				$pdf->Cell(30, 0, "Date Added:", 0, false, 'L');
				$pdf->Cell(0, 0, $date_added, 0, true, 'L');

				$pdf->Cell(30, 0, "Payment Method:", 0, false, 'L');
				$pdf->Cell(0, 0, $payment_method, 0, true, 'L');

				$pdf->Cell(30, 0, "Telephone:", 0, false, 'L');
				$pdf->Cell(0, 0, $telephone, 0, true, 'L');

				$pdf->Cell(30, 0, "Email:", 0, false, 'L');
				$pdf->Cell(0, 0, $email, 0, true, 'L');

				$pdf->Cell(30, 0, "Customer No.", 0, false, 'L');
				$pdf->Cell(0, 0, $customer_no, 0, true, 'L');

				$pdf->Cell(30, 0, "Printed By:", 0, false, 'L');
				$pdf->Cell(0, 0, $this->ensureString(($user_info['firstname'] ?? '') . ' ' . ($user_info['lastname'] ?? '')), 0, true, 'L');

				$pdf->Cell(30, 0, "Date/Time:", 0, false, 'L');
				$pdf->Cell(0, 0, $datetime, 0, true, 'L');

				$pdf->Cell(30, 0, "Shipping Method:", 0, false, 'L');
				
				if ($shipping_method !== '' && stristr($shipping_method, 'Store Pickup')) {
				    $pdf->Cell(30, 0, 'Store Pickup:', 0, false, 'L');
				    $pdf->Cell(0, 0, $shipping_method, 0, true, 'L');
				} else {
				    $pdf->Cell(0, 0, $shipping_method, 0, true, 'L');
				}


		        //Pickslip Note
		        if ($pickslip_note !== '') {
		            $pdf->SetFont('helvetica', 'B', 10);
		            $pdf->MultiCell(30, 6, $pickslip_note, 0, 'L', 0, 1, 15, ($pdf->GetY()-2));
		            $pdf->SetFont('helvetica', '', 10);
		        }

		        //Payment Details
		        $pdf->Ln();
		        $block_y = $pdf->GetY();
		        $pdf->SetFont('helvetica', 'B', 12);
		        $pdf->Cell(0, 14, "Payment Details", 0, true, 'L');
		        $pdf->SetFont('helvetica', '', 10);
		        $this->writePickslipAddressCell($pdf, 15, $payment_address);
		        $post_pmt_y = $pdf->GetY();

		        //Shipping Details
		        $pdf->SetY(110, $block_y);
		        $pdf->Ln();
		        $pdf->SetFont('helvetica', 'B', 12);
		        $pdf->SetXY(110, $block_y);
		        $pdf->Cell(0, 14, "Shipping Details", 0, true, 'L');
		        $pdf->SetFont('helvetica', '', 10);
		        $pdf->SetX(110);
		        $this->writePickslipAddressCell($pdf, 110, $shipping_address);
		        $post_shipping_y = $pdf->GetY();

		        //Contents
		        $pdf->Ln();
		        $pdf->SetFont('helvetica', 'B', 12);
		        if ($post_pmt_y >= $post_shipping_y) {
		            $pdf->SetXY(15, ($post_pmt_y+10));
		        } else {
		            $pdf->SetXY(15, ($post_shipping_y+10));
		        }
		        $pdf->Cell(0, 14, "Contents", 0, true, 'L');

		        if ($comment !== '') {
		            $pdf->SetFont('helvetica', 'I', 10);
		            $pdf->MultiCell(0, 9, $comment, 0, 'L', 0);
		            $pdf->Ln(2);
		        }

		        $pdf->SetFont('helvetica', '', 10);
		        $pdf->SetXY(15, $pdf->GetY());
		    } else {
		        $pdf->Ln(5);
		    }

		    $pdf->SetFont('helvetica', '', 10);
		    $pdf->SetFillColor(255, 255, 255);
		    $pdf->SetTextColor(0);
		    $pdf->SetDrawColor(100, 100, 100);
		    $pdf->SetLineWidth(0.2);
		    $pdf->SetFont('', 'B');
		}

	    public function incrementNumPrints($order_id) {
			$this->db->query("
				UPDATE `".DB_PREFIX."order` SET num_prints = num_prints + 1
				WHERE order_id = {$order_id}
			");
		}

		public function updateStatusToInvoiced(int $order_id): void {
		    $invoiced_status_id = 28; // Invoiced

		    $this->addCheckoutHistory($order_id, $invoiced_status_id, 'Order Invoices & Picking Slips Generated', (int)$this->user->getId());
		}


		public function updateStatusToDispensary(int $order_id): void {
		    $invoiced_status_id = 23; // With Dispensary

		    $this->addCheckoutHistory($order_id, $invoiced_status_id, 'Order Invoices & Picking Slips Generated', (int)$this->user->getId());
		}

		/**
		 * Reuse one catalog store instance across many addHistory calls (Print All New).
		 */
		public function beginCheckoutHistoryBatch(): void {
			$this->checkout_history_batch = true;
		}

		public function endCheckoutHistoryBatch(): void {
			$this->destroyCheckoutHistoryStore();
			$this->checkout_history_batch = false;
		}

		private function destroyCheckoutHistoryStore(): void {
			if ($this->checkout_history_store) {
				try {
					$this->checkout_history_store->session->destroy();
				} catch (\Throwable $e) {
					// Ignore session teardown errors after a long batch.
				}
			}

			$this->checkout_history_store = null;
			$this->checkout_history_store_id = null;
			$this->checkout_history_language = null;
			$this->checkout_history_currency = null;
		}

		/**
		 * @return \Opencart\System\Engine\Registry
		 */
		private function getCheckoutHistoryStore(int $store_id, string $language, string $currency) {
			if (
				$this->checkout_history_store
				&& $this->checkout_history_store_id === $store_id
				&& $this->checkout_history_language === $language
				&& $this->checkout_history_currency === $currency
			) {
				return $this->checkout_history_store;
			}

			if ($this->checkout_history_store) {
				$this->destroyCheckoutHistoryStore();
			}

			$this->load->model('setting/store');

			$store = $this->model_setting_store->createStoreInstance($store_id, $language, $currency);
			$store->config->set('config_store_id', $store_id);
			$store->session->data['currency'] = $currency;
			$store->load->model('checkout/order');

			if ($this->checkout_history_batch) {
				$this->checkout_history_store = $store;
				$this->checkout_history_store_id = $store_id;
				$this->checkout_history_language = $language;
				$this->checkout_history_currency = $currency;
			}

			return $store;
		}

		/**
		 * Run catalog addHistory so coupons, rewards, and stock are handled when invoicing.
		 */
		private function addCheckoutHistory(int $order_id, int $order_status_id, string $comment, int $user_id): void {
			$this->load->model('sale/order');

			$order_info = $this->model_sale_order->getOrder($order_id);

			if (!$order_info) {
				return;
			}

			$store_id = (int)$order_info['store_id'];
			$language = (string)$order_info['language_code'];
			$currency = (string)$order_info['currency_code'];

			$store = $this->getCheckoutHistoryStore($store_id, $language, $currency);

			// Tell Salesforce auto_sync to skip (print status change only).
			$store->config->set('salesforce_skip_order_sync', true);

			try {
				$store->model_checkout_order->addHistory($order_id, $order_status_id, $comment, false, true, $user_id);
			} finally {
				$store->config->set('salesforce_skip_order_sync', false);
			}

			if (!$this->checkout_history_batch) {
				$store->session->destroy();
			}
		}

		public function generateMergedPDF(int $order_id) {

		    // Step 1: Generate individual PDFs
		    $invoice_file  = $this->generateInvoice($order_id);
		    $picking_file  = $this->generatePickSlip($order_id);

		    // Step 2: Include libraries in correct order
		    require_once(DIR_SYSTEM . 'library/fpdf/fpdf.php');           // <-- FPDF first
		    require_once(DIR_SYSTEM . 'library/fpdi/src/autoload.php');   // <-- FPDI second

		    // Step 3: Instantiate FPDI
		    $pdf = new \setasign\Fpdi\Fpdi();
		    $pdf->setPrintHeader(false);
		    $pdf->setPrintFooter(false);

		    // Step 4: Merge PDFs
		    $files_to_merge = [$invoice_file, $picking_file];
		    foreach ($files_to_merge as $file) {
		        $pageCount = $pdf->setSourceFile($file);
		        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
		            $templateId = $pdf->importPage($pageNo);
		            $size = $pdf->getTemplateSize($templateId);
		            $orientation = ($size['w'] > $size['h']) ? 'L' : 'P';
		            $pdf->AddPage($orientation, [$size['w'], $size['h']]);
		            $pdf->useTemplate($templateId);
		        }
		    }

		    // Step 5: Save merged PDF
		    $output_dir = DIR_APPLICATION . 'output/';
		    if (!is_dir($output_dir)) mkdir($output_dir, 0775, true);
		    $merged_filename = 'invoice-picking-' . date('Ymd_His') . '.pdf';
		    $full_path = $output_dir . $merged_filename;

		    $pdf->Output($full_path, 'F');

		    return $full_path;
		}


		public function markOutOfStock($order_id, $user_id = 0) {
			$order_id = (int)$order_id;

			// Check order exists
			$query = $this->db->query("
				SELECT order_id
				FROM `" . DB_PREFIX . "order`
				WHERE order_id = " . $order_id
			);

			if (!$query->num_rows) {
				return [
					'success' => false,
					'message' => "Order <b>{$order_id}</b> could not be found."
				];
			}

			// Fetch current status
			$query = $this->db->query("
				SELECT o.order_status_id, s.name
				FROM `" . DB_PREFIX . "order` o
				LEFT JOIN `" . DB_PREFIX . "order_status` s ON o.order_status_id = s.order_status_id
				WHERE o.order_id = " . $order_id
			);

			if (!$query->num_rows) {
				return [
					'success' => false,
					'message' => "Order <b>{$order_id}</b> has no valid status."
				];
			}

			$order_status_id   = (int)$query->row['order_status_id'];
			$order_status_name = $query->row['name'];

			// Blocked statuses
			$blocked = [5,11,7,9,35,26,27,32];
			if (in_array($order_status_id, $blocked)) {
				return [
					'success' => false,
					'message' => "This order is currently in a <b>{$order_status_name}</b> state and cannot be marked as Out of Stock."
				];
			}

			// Update order status to 45 (Out of Stock)
			$this->db->query("
				UPDATE `" . DB_PREFIX . "order`
				SET order_status_id = 45
				WHERE order_id = " . $order_id
			);

			// Log history (safe cast)
			$this->addHistoryThruAPI($order_id, 45, 0, 'Order marked as out of stock', $this->user->getId());


			return [
				'success' => true,
				'message' => 'Order marked as out of stock'
			];
		}

		public function markGoodsInward($order_id, $user_id = 0) {
			$order_id = (int)$order_id;

			$goods_inward_status_id = 30;

			$query = $this->db->query("
				SELECT order_id
				FROM `" . DB_PREFIX . "order`
				WHERE order_id = " . $order_id
			);

			if (!$query->num_rows) {
				return [
					'success' => false,
					'message' => "Order <b>{$order_id}</b> could not be found."
				];
			}

			$query = $this->db->query("
				SELECT o.order_status_id, s.name
				FROM `" . DB_PREFIX . "order` o
				LEFT JOIN `" . DB_PREFIX . "order_status` s ON o.order_status_id = s.order_status_id
				WHERE o.order_id = " . $order_id
			);

			if (!$query->num_rows) {
				return [
					'success' => false,
					'message' => "Order <b>{$order_id}</b> has no valid status."
				];
			}

			$order_status_id   = (int)$query->row['order_status_id'];
			$order_status_name = $query->row['name'];

			$blocked = [5, 11, 7, 9, 35, 26, 27, 32];
			if (in_array($order_status_id, $blocked)) {
				return [
					'success' => false,
					'message' => "This order is currently in a <b>{$order_status_name}</b> state and cannot be marked as Goods Inward."
				];
			}

			$this->db->query("
				UPDATE `" . DB_PREFIX . "order`
				SET order_status_id = " . $goods_inward_status_id . "
				WHERE order_id = " . $order_id
			);

			$this->addHistoryThruAPI($order_id, $goods_inward_status_id, 0, 'Order marked as goods inward', $this->user->getId());

			return [
				'success' => true,
				'message' => 'Order marked as goods inward'
			];
		}

		public function markNew($order_ids, $user_id = 0) {
			if (!is_array($order_ids)) {
				$order_ids = [(int)$order_ids];
			}

			$order_ids = array_values(array_unique(array_filter(array_map('intval', $order_ids))));

			if (!$order_ids) {
				return [
					'success' => false,
					'message' => 'Please select at least one order.'
				];
			}

			$new_status_id = 17;
			$blocked = [5, 11, 7, 9, 35, 26, 27, 32];
			$history_user_id = (int)$user_id > 0 ? (int)$user_id : (int)($this->user->getId() ?? 0);

			$updated = [];
			$errors = [];

			foreach ($order_ids as $order_id) {
				$query = $this->db->query("
					SELECT o.order_id, o.order_status_id, s.name
					FROM `" . DB_PREFIX . "order` o
					LEFT JOIN `" . DB_PREFIX . "order_status` s ON o.order_status_id = s.order_status_id
					WHERE o.order_id = " . (int)$order_id
				);

				if (!$query->num_rows) {
					$errors[] = "Order {$order_id} could not be found.";
					continue;
				}

				$order_status_id   = (int)$query->row['order_status_id'];
				$order_status_name = $query->row['name'] ?: ('#' . $order_status_id);

				if ($order_status_id === $new_status_id) {
					$errors[] = "Order {$order_id} is already New.";
					continue;
				}

				if (in_array($order_status_id, $blocked, true)) {
					$errors[] = "Order {$order_id} is {$order_status_name} and cannot be marked as New.";
					continue;
				}

				$this->db->query("
					UPDATE `" . DB_PREFIX . "order`
					SET order_status_id = " . $new_status_id . "
					WHERE order_id = " . (int)$order_id
				);

				$this->addHistoryThruAPI($order_id, $new_status_id, 0, 'Order marked as new', $history_user_id);
				$updated[] = $order_id;
			}

			if (!$updated) {
				return [
					'success' => false,
					'message' => implode("\n", $errors)
				];
			}

			$message = count($updated) . ' order(s) marked as New: ' . implode(', ', $updated);

			if ($errors) {
				$message .= "\n\nSkipped:\n" . implode("\n", $errors);
			}

			return [
				'success' => true,
				'message' => $message,
				'updated' => $updated,
				'errors'  => $errors
			];
		}

		public function markProcessed(int $order_id, int $admin_user_id = 0, string $refunded_error_message = ''): array {
			$order_id = (int)$order_id;

			$history_user_id = $admin_user_id > 0 ? $admin_user_id : (int)($this->user->getId() ?? 0);

			$q = $this->db->query("SELECT order_id FROM `" . DB_PREFIX . "order` WHERE order_id = " . $order_id);
			if (!$q->num_rows) {
				return ['success' => false, 'message' => "Order <b>{$order_id}</b> could not be found."];
			}

			$q = $this->db->query("
				SELECT o.order_status_id, s.name
				FROM `" . DB_PREFIX . "order` o
				LEFT JOIN `" . DB_PREFIX . "order_status` s ON o.order_status_id = s.order_status_id
				WHERE o.order_id = " . $order_id
			);
			if (!$q->num_rows) {
				return ['success' => false, 'message' => "Order <b>{$order_id}</b> has no valid status."];
			}

			$order_status_id = (int)$q->row['order_status_id'];
			$order_status_name = $q->row['name'];

			$refunded_order_status_id = 11;
			$mark_processed_target_status_id = 15;
			$refunded_block_target_status_ids = [2, 3, 5, 15, 28, 32];

			if ($order_status_id === $refunded_order_status_id && in_array($mark_processed_target_status_id, $refunded_block_target_status_ids, true)) {
				$msg = $refunded_error_message !== '' ? $refunded_error_message : 'This order is already refunded. You cannot switch it to the status you selected. Please choose a different status from the list.';

				return ['success' => false, 'message' => $msg];
			}

			$blocked = [5,7,9, 15, 35,26,27,32];
			if (in_array($order_status_id, $blocked)) {
				return ['success' => false, 'message' => "This order is currently in <b>{$order_status_name}</b> and cannot be marked Processed."];
			}

			$this->db->query("
				UPDATE `" . DB_PREFIX . "order`
				SET order_status_id = 15
				WHERE order_id = " . $order_id
			);


			$this->addHistoryThruAPI($order_id, 15, 0, 'Order marked as processed', $history_user_id);

			return ['success' => true, 'message' => "Order <b>{$order_id}</b> has been marked as <b>Processed</b>."];
		}

		/**
		 * Shippit push and supplemental history after markProcessed (mirrors extension/wdflow/orders.markProcessed).
		 */
		public function afterMarkProcessedShippit(int $order_id): array {
			$order_id = (int)$order_id;
			if ($order_id < 1) {
				return ['ok' => true, 'message' => ''];
			}

			$this->load->model('sale/order');
			$this->load->model('catalog/product');

			$ordered_products = [];
			$ordered_product_attributes = [];
			$weight = 0;

			$order_info = $this->model_sale_order->getOrder($order_id);
			$order_products = $this->model_sale_order->getOrderProducts($order_id);

			foreach ($order_products as $product) {
				$product_details = $this->model_catalog_product->getProduct($product['product_id']);

				$weight = $weight + ($product['quantity'] * $product_details['weight']);

				$ordered_products[] = [
					'price' => $product['price'],
					'quantity' => $product['quantity'],
					'packed' => (int)$product['quantity'],
					'title' => $product['name'],
					'sku' => $product['model'],
					'product_line_id' => $product['product_id'],
				];
			}

			$courier_delivery_instructions = trim(strip_tags((string)($order_info['comment'] ?? '')));
			$courier_delivery_instructions = preg_replace('/\s+/u', ' ', $courier_delivery_instructions);
			$courier_delivery_instructions = trim($courier_delivery_instructions);
			$description = '';
			$ordered_product_attributes[] = [
				'qty' => 1,
				'weight' => $weight,
			];

			$leave = $order_info['leave_at_door'] ?? '0';
			$auth_to_leave = ($leave === '1' || $leave === 1 || $leave === 'Y') ? 'Yes' : 'No';

			$shipping_method = $order_info['shipping_method'] ?? [];
			$shippingcode = $shipping_method['code'] ?? 'pickup.pickup';
			if ($shippingcode !== 'pickup.pickup') {
				$shipping_courier_allocation = '';

				$shipping_courier = 'Express';
				if ($shippingcode == 'shippit.EparcelInternational0') {
					$shipping_courier = 'International';
					$shipping_courier_allocation = 'EparcelInternational';
				} elseif ($shippingcode == 'shippit.EparcelInternationalExpress0') {
					$shipping_courier = 'International';
					$shipping_courier_allocation = 'EparcelInternationalExpress';
				} elseif ($shippingcode == 'shippit.EparcelExpress0') {
					$shipping_courier = 'Express';
					$shipping_courier_allocation = 'EparcelExpress';
				} elseif ($shippingcode == 'custom.ctollpriority') {
					$shipping_courier = 'Express';
					$shipping_courier_allocation = 'TollPriority';
				} elseif ($shippingcode == 'shippit.StarTrackPremium0' || $shippingcode == 'custom.cstartrackexpress') {
					$shipping_courier = 'Express';
					$shipping_courier_allocation = 'StarTrackPremium';
				} elseif ($shippingcode == 'custom.cflat') {
					$shipping_courier = 'Standard';
					$shipping_courier_allocation = 'Eparcel';
				}

				$api_key = $this->config->get('shipping_shippit_api');
				$environment = $this->config->get('shipping_shippit_environment');
				if ($environment) {
					$envi = 'https://app.shippit.com/api/3/orders';
					$envi_tracking = 'https://app.shippit.com/tracking/';
				} else {
					$envi = 'https://app.staging.shippit.com/api/3/orders';
					$envi_tracking = 'https://app.staging.shippit.com/tracking/';
				}
				$curl = curl_init();

				$post_payload = [
					'order' => [
						'courier_type' => $shipping_courier,
						'courier_allocation' => $shipping_courier_allocation,
						'delivery_address' => trim(($order_info['shipping_address_1'] ?? '') . ' ' . ($order_info['shipping_address_2'] ?? '')),
						'delivery_company' => (string)($order_info['shipping_company'] ?? ''),
						'delivery_postcode' => (string)($order_info['shipping_postcode'] ?? ''),
						'delivery_state' => (string)($order_info['shipping_zone_code'] ?? ''),
						'delivery_country_code' => (string)($order_info['shipping_iso_code_2'] ?? ''),
						'delivery_suburb' => (string)($order_info['shipping_city'] ?? ''),
						'authority_to_leave' => $auth_to_leave,
						'retailer_invoice' => (string)(int)($order_info['order_id'] ?? 0),
						'receiver_name' => trim(($order_info['shipping_firstname'] ?? '') . ' ' . ($order_info['shipping_lastname'] ?? '')),
						'receiver_contact_number' => (string)($order_info['telephone'] ?? ''),
						'description' => $description,
						'delivery_instructions' => $courier_delivery_instructions,
						'parcel_attributes' => $ordered_product_attributes,
						'product_attributes' => $ordered_products,
						'user_attributes' => [
							'email' => (string)($order_info['email'] ?? ''),
							'first_name' => (string)($order_info['firstname'] ?? ''),
							'last_name' => (string)($order_info['lastname'] ?? ''),
						],
					],
				];

				if (\Opencart\System\Library\ShippitInternationalSplit::isInternationalCode((string)$shippingcode)) {
					\Opencart\System\Library\ShippitInternationalSplit::applyConfig($this->config);
					curl_close($curl);
					$split = $this->dispatchInternationalSplit(
						$order_id,
						$this->buildInternationalSplitLines($order_products),
						$post_payload,
						$envi,
						$envi_tracking,
						(string)$api_key
					);

					if (!empty($split['handled'])) {
						return ['ok' => !empty($split['ok']), 'message' => (string)($split['message'] ?? '')];
					}

					$curl = curl_init();
				}

				curl_setopt_array($curl, [
					CURLOPT_URL => $envi,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => '',
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 0,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_CUSTOMREQUEST => 'POST',
					CURLOPT_POSTFIELDS => json_encode($post_payload),
					CURLOPT_HTTPHEADER => [
						'Content-Type: application/json',
						'Authorization: Bearer ' . $api_key,
					],
				]);

				$response = curl_exec($curl);
				curl_close($curl);

				if ($response) {
					$response_parts = json_decode($response, true);

					$log = new \Opencart\System\Library\Log('shippit.log');

					if (isset($response_parts['error'])) {
						$error = $response_parts['error'];
						$log->write('PUSH ERROR: ' . $error);
					} else {
						$log->write('PUSH ORDER: ' . $response);
						$tracking_number = (string)$response_parts['response']['tracking_number'];
						$tracking_https = $envi_tracking . $tracking_number;
						$comment = 'Order has been pushed to Shippit. | Shippit ID:<a target="_blank" href="' . $tracking_https . '">' . $tracking_number . '</a>';

						$user_id = (int)$this->user->getId();
						$this->db->query("INSERT INTO `" . DB_PREFIX . "order_history` (`order_id`, `order_status_id`, `notify`, `comment`, `date_added`, `user_id`) VALUES ('" . (int)$order_info['order_id'] . "', '15', '0', '" . $this->db->escape($comment) . "', NOW(), '" . $user_id . "')");
					}
				} else {
					$this->addHistoryThruAPI($order_id, 15, 0, 'Order marked as processed', $this->user->getId());
				}
			}

			return ['ok' => true, 'message' => ''];
		}


		/**
		 * @param array<int, array<string, mixed>> $order_products
		 *
		 * @return array<int, array<string, mixed>>
		 */
		private function buildInternationalSplitLines(array $order_products): array {
			$this->load->model('catalog/product');
			$lines = [];

			foreach ($order_products as $product) {
				if (!is_array($product)) {
					continue;
				}

				$product_id = (int)($product['product_id'] ?? 0);
				$details = $product_id > 0 ? $this->model_catalog_product->getProduct($product_id) : [];
				if (!is_array($details)) {
					$details = [];
				}

				$length_class_id = (int)($details['length_class_id'] ?? 1);
				$lines[] = [
					'title'     => (string)($product['name'] ?? ''),
					'quantity'  => (int)($product['quantity'] ?? 0),
					'weight_kg' => \Opencart\System\Library\ShippitInternationalSplit::toKilograms((float)($details['weight'] ?? 0), (int)($details['weight_class_id'] ?? 1)),
					'length_cm' => \Opencart\System\Library\ShippitInternationalSplit::toCentimetres((float)($details['length'] ?? 0), $length_class_id),
					'width_cm'  => \Opencart\System\Library\ShippitInternationalSplit::toCentimetres((float)($details['width'] ?? 0), $length_class_id),
					'height_cm' => \Opencart\System\Library\ShippitInternationalSplit::toCentimetres((float)($details['height'] ?? 0), $length_class_id),
					'product'   => [
						'price'           => $product['price'] ?? 0,
						'quantity'        => 1,
						'packed'          => 1,
						'title'           => (string)($product['name'] ?? ''),
						'sku'             => (string)($product['model'] ?? ''),
						'product_line_id' => $product_id,
					],
				];
			}

			return $lines;
		}

		/**
		 * Boxes for an international order that the splitter divided into more than one parcel.
		 *
		 * @return array<int, array{reference: string, products: array<int, array{name: string, quantity: int}>, volume: string, weight: string}>
		 */
		public function getInternationalSplitBoxes(int $order_id): array {
			$order_id = (int)$order_id;
			if ($order_id < 1) {
				return [];
			}

			$this->load->model('sale/order');
			$order_info = $this->model_sale_order->getOrder($order_id);
			$shipping_method = is_array($order_info) ? ($order_info['shipping_method'] ?? []) : [];
			$shipping_code = is_array($shipping_method) ? (string)($shipping_method['code'] ?? '') : '';
			if (!\Opencart\System\Library\ShippitInternationalSplit::isInternationalCode($shipping_code)) {
				return [];
			}

			\Opencart\System\Library\ShippitInternationalSplit::applyConfig($this->config);
			$plan = \Opencart\System\Library\ShippitInternationalSplit::plan($order_id, $this->buildInternationalSplitLines($this->model_sale_order->getOrderProducts($order_id)));
			if (empty($plan['ok']) || empty($plan['split'])) {
				return [];
			}

			$shippit = $this->internationalSplitShippitByReference($order_id);
			$boxes = [];

			foreach ($plan['parcels'] as $parcel) {
				$products = [];

				foreach ($parcel['products'] ?? [] as $product) {
					if (!is_array($product)) {
						continue;
					}

					$products[] = [
						'name'     => (string)($product['title'] ?? ''),
						'quantity' => (int)($product['quantity'] ?? 0),
					];
				}

				$reference = (string)($parcel['reference'] ?? '');
				$state = $shippit[$reference] ?? [
					'tracking'     => '',
					'tracking_url' => '',
					'status'       => 'Not sent',
					'status_class' => 'bg-secondary',
					'print'        => '',
					'failed'       => false,
				];

				$boxes[] = [
					'reference'    => $reference,
					'products'     => $products,
					'volume'       => rtrim(rtrim(number_format((float)($parcel['volume_m3'] ?? 0), 6, '.', ''), '0'), '.'),
					'weight'       => rtrim(rtrim(number_format((float)($parcel['weight_kg'] ?? 0), 3, '.', ''), '0'), '.'),
					'tracking'     => $state['tracking'],
					'tracking_url' => $state['tracking_url'],
					'status'       => $state['status'],
					'status_class' => $state['status_class'],
					'print'        => $state['print'],
					'failed'       => !empty($state['failed']),
				];
			}

			return $boxes;
		}

		/**
		 * Latest Shippit tracking, label, and failure recorded for each parcel reference.
		 *
		 * @return array<string, array{tracking: string, tracking_url: string, status: string, status_class: string, print: string}>
		 */
		private function internationalSplitShippitByReference(int $order_id): array {
			$states = [];
			$labels = [];
			$position = 0;

			foreach ($this->orderHistoryComments($order_id) as $comment) {
				$reference = \Opencart\System\Library\ShippitInternationalSplit::parcelReferenceFromComment($comment);

				if ($reference !== '' && \Opencart\System\Library\ShippitInternationalSplit::isPushComment($comment)) {
					$tracking_url = '';
					if (preg_match('#href=(["\'])([^"\']+)\1#i', $comment, $matches)) {
						$href = html_entity_decode($matches[2], ENT_QUOTES, 'UTF-8');
						if (str_contains($href, '/tracking/')) {
							$tracking_url = $href;
						}
					}

					$states[$reference] = [
						'tracking'     => \Opencart\System\Library\ShippitLabel::extractTrackingNumberFromComment($comment),
						'tracking_url' => $tracking_url,
						'status'       => 'Sent',
						'status_class' => 'bg-primary',
						'print'        => '',
						'failed'       => false,
					];
					continue;
				}

				if (str_contains($comment, \Opencart\System\Library\ShippitLabel::HISTORY_MARKER)) {
					$url = \Opencart\System\Library\ShippitLabel::extractLabelUrlFromComment($comment);
					if ($url === '') {
						continue;
					}

					if ($reference !== '') {
						if (!isset($states[$reference])) {
							$states[$reference] = [
								'tracking'     => '',
								'tracking_url' => '',
								'status'       => 'Label ready',
								'status_class' => 'bg-success',
								'print'        => '',
								'failed'       => false,
							];
						} else {
							$states[$reference]['status'] = 'Label ready';
							$states[$reference]['status_class'] = 'bg-success';
							$states[$reference]['failed'] = false;
						}
					}

					$labels[] = [
						'reference' => $reference,
						'position'  => $position,
					];
					$position++;
					continue;
				}

				if ($reference !== '' && str_contains($comment, \Opencart\System\Library\ShippitInternationalSplit::BLOCK_MARKER)) {
					if (!isset($states[$reference])) {
						$states[$reference] = [
							'tracking'     => '',
							'tracking_url' => '',
							'status'       => 'Not accepted',
							'status_class' => 'bg-danger',
							'print'        => '',
							'failed'       => true,
						];
					} else {
						$states[$reference]['status'] = 'Not accepted';
						$states[$reference]['status_class'] = 'bg-danger';
						$states[$reference]['failed'] = true;
					}
				}
			}

			usort($labels, static function (array $a, array $b): int {
				$rank = \Opencart\System\Library\ShippitInternationalSplit::suffixRank((string)$a['reference']) <=> \Opencart\System\Library\ShippitInternationalSplit::suffixRank((string)$b['reference']);
				if ($rank !== 0) {
					return $rank;
				}

				return ((int)$a['position']) <=> ((int)$b['position']);
			});

			$print_index = [];
			foreach ($labels as $index => $label) {
				$ref = (string)$label['reference'];
				if ($ref !== '' && !isset($print_index[$ref])) {
					$print_index[$ref] = $index;
				}
			}

			$token = (string)($this->session->data['user_token'] ?? '');
			if ($token !== '') {
				foreach ($print_index as $reference => $index) {
					if (!isset($states[$reference])) {
						continue;
					}

					$states[$reference]['print'] = $this->url->link(
						'extension/wdflow/orders.printShippitLabel',
						'user_token=' . $token . '&order_id=' . $order_id . '&parcel=' . (int)$index,
						true
					);
				}
			}

			return $states;
		}

		/**
		 * Send one planned package again. A package that was already accepted is posted as another Shippit shipment.
		 *
		 * @return array{success: bool, message: string}
		 */
		public function resendInternationalSplitParcel(int $order_id, string $reference): array {
			$order_id = (int)$order_id;
			$reference = strtoupper(trim($reference));
			if ($order_id < 1 || !preg_match('/^' . $order_id . '-[A-Z]+$/', $reference)) {
				return ['success' => false, 'message' => 'That package does not belong to this order.'];
			}

			$this->load->model('sale/order');
			$order_info = $this->model_sale_order->getOrder($order_id);
			if (!is_array($order_info)) {
				return ['success' => false, 'message' => 'Order could not be found.'];
			}

			$shipping_method = $order_info['shipping_method'] ?? [];
			$shipping_code = is_array($shipping_method) ? (string)($shipping_method['code'] ?? '') : '';
			if (!\Opencart\System\Library\ShippitInternationalSplit::isInternationalCode($shipping_code)) {
				return ['success' => false, 'message' => 'This order is not an international Shippit shipment.'];
			}

			\Opencart\System\Library\ShippitInternationalSplit::applyConfig($this->config);

			$lines = $this->buildInternationalSplitLines($this->model_sale_order->getOrderProducts($order_id));
			$plan = \Opencart\System\Library\ShippitInternationalSplit::plan($order_id, $lines);
			if (empty($plan['ok'])) {
				return ['success' => false, 'message' => (string)$plan['message']];
			}

			$parcel = null;
			foreach ($plan['parcels'] as $item) {
				if ((string)($item['reference'] ?? '') === $reference) {
					$parcel = $item;
					break;
				}
			}

			if (!is_array($parcel)) {
				return ['success' => false, 'message' => 'Package ' . $reference . ' is not in the current split.'];
			}

			$api_key = trim((string)$this->config->get('shipping_shippit_api'));
			if ($api_key === '') {
				return ['success' => false, 'message' => 'Shippit API key is missing.'];
			}

			if ($this->config->get('shipping_shippit_environment')) {
				$envi = 'https://app.shippit.com/api/3/orders';
				$envi_tracking = 'https://app.shippit.com/tracking/';
			} else {
				$envi = 'https://app.staging.shippit.com/api/3/orders';
				$envi_tracking = 'https://app.staging.shippit.com/tracking/';
			}

			$instructions = trim(strip_tags((string)($order_info['comment'] ?? '')));
			$instructions = preg_replace('/\s+/u', ' ', $instructions);
			$instructions = trim($instructions === null ? '' : $instructions);
			$leave = $order_info['leave_at_door'] ?? '0';
			$authority = ($leave === '1' || $leave === 1 || $leave === 'Y') ? 'Yes' : 'No';
			$allocation = $shipping_code === 'shippit.EparcelInternationalExpress0' ? 'EparcelInternationalExpress' : 'EparcelInternational';

			$payload = [
				'order' => [
					'courier_type'            => 'International',
					'courier_allocation'      => $allocation,
					'delivery_address'        => trim(($order_info['shipping_address_1'] ?? '') . ' ' . ($order_info['shipping_address_2'] ?? '')),
					'delivery_company'        => (string)($order_info['shipping_company'] ?? ''),
					'delivery_postcode'       => (string)($order_info['shipping_postcode'] ?? ''),
					'delivery_state'          => (string)($order_info['shipping_zone_code'] ?? ''),
					'delivery_country_code'   => (string)($order_info['shipping_iso_code_2'] ?? ''),
					'delivery_suburb'         => (string)($order_info['shipping_city'] ?? ''),
					'authority_to_leave'      => $authority,
					'retailer_invoice'        => $reference,
					'receiver_name'           => trim(($order_info['shipping_firstname'] ?? '') . ' ' . ($order_info['shipping_lastname'] ?? '')),
					'receiver_contact_number' => (string)($order_info['telephone'] ?? ''),
					'description'             => 'General Goods',
					'delivery_instructions'   => $instructions,
					'parcel_attributes'       => \Opencart\System\Library\ShippitInternationalSplit::parcelAttributes($parcel),
					'product_attributes'      => $parcel['products'],
					'user_attributes'         => [
						'email'      => (string)($order_info['email'] ?? ''),
						'first_name' => (string)($order_info['firstname'] ?? ''),
						'last_name'  => (string)($order_info['lastname'] ?? ''),
					],
				],
			];

			$result = $this->postShippitOrder($envi, $api_key, $payload);
			if (empty($result['ok'])) {
				$message = 'Parcel ' . $reference . ' was not accepted by Shippit. ' . $result['error'];
				$this->recordInternationalSplitNote($order_id, \Opencart\System\Library\ShippitInternationalSplit::blockComment(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')));

				return ['success' => false, 'message' => $message];
			}

			$comment = \Opencart\System\Library\ShippitInternationalSplit::pushComment(
				$reference,
				$envi_tracking . $result['tracking_number'],
				$result['tracking_number']
			);
			$this->insertOrderHistory($order_id, 15, $comment, (int)$this->user->getId());

			return ['success' => true, 'message' => $reference . ' was sent to Shippit. Shippit ID ' . $result['tracking_number'] . '.'];
		}

		public function internationalSplitHasPendingParcels(int $order_id): bool {
			$order_id = (int)$order_id;
			if ($order_id < 1) {
				return false;
			}

			$this->load->model('sale/order');
			$order_info = $this->model_sale_order->getOrder($order_id);
			$shipping_method = is_array($order_info) ? ($order_info['shipping_method'] ?? []) : [];
			$shipping_code = is_array($shipping_method) ? (string)($shipping_method['code'] ?? '') : '';
			if (!\Opencart\System\Library\ShippitInternationalSplit::isInternationalCode($shipping_code)) {
				return false;
			}

			\Opencart\System\Library\ShippitInternationalSplit::applyConfig($this->config);
			$plan = \Opencart\System\Library\ShippitInternationalSplit::plan($order_id, $this->buildInternationalSplitLines($this->model_sale_order->getOrderProducts($order_id)));
			$pushed = \Opencart\System\Library\ShippitInternationalSplit::parsePushComments($this->orderHistoryComments($order_id));

			return \Opencart\System\Library\ShippitInternationalSplit::pendingParcels($plan, $pushed) !== [];
		}

		/**
		 * @param array<int, array<string, mixed>> $lines
		 * @param array<string, mixed> $post_payload
		 *
		 * @return array{handled: bool, ok: bool, message: string}
		 */
		private function dispatchInternationalSplit(int $order_id, array $lines, array $post_payload, string $envi, string $envi_tracking, string $api_key): array {
			$plan = \Opencart\System\Library\ShippitInternationalSplit::plan($order_id, $lines);

			if (empty($plan['ok'])) {
				$message = (string)$plan['message'];
				$this->recordInternationalSplitNote($order_id, \Opencart\System\Library\ShippitInternationalSplit::blockComment(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')));

				return ['handled' => true, 'ok' => false, 'message' => $message];
			}

			if (empty($plan['split'])) {
				return ['handled' => false, 'ok' => true, 'message' => ''];
			}

			$pushed = \Opencart\System\Library\ShippitInternationalSplit::parsePushComments($this->orderHistoryComments($order_id));
			if (!empty($pushed['legacy'])) {
				return ['handled' => true, 'ok' => false, 'message' => 'This order was already sent to Shippit as one shipment, so it was not split again.'];
			}

			$pending = \Opencart\System\Library\ShippitInternationalSplit::pendingParcels($plan, $pushed);
			if ($pending === []) {
				return ['handled' => true, 'ok' => true, 'message' => ''];
			}

			foreach ($pending as $parcel) {
				$payload = $post_payload;
				$payload['order']['retailer_invoice'] = (string)$parcel['reference'];
				$payload['order']['parcel_attributes'] = \Opencart\System\Library\ShippitInternationalSplit::parcelAttributes($parcel);
				$payload['order']['product_attributes'] = $parcel['products'];
				if (trim((string)($payload['order']['description'] ?? '')) === '') {
					$payload['order']['description'] = 'General Goods';
				}

				$result = $this->postShippitOrder($envi, $api_key, $payload);
				if (empty($result['ok'])) {
					$message = 'Parcel ' . $parcel['reference'] . ' was not accepted by Shippit. ' . $result['error'];
					$this->recordInternationalSplitNote($order_id, \Opencart\System\Library\ShippitInternationalSplit::blockComment(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')));

					return ['handled' => true, 'ok' => false, 'message' => $message];
				}

				$comment = \Opencart\System\Library\ShippitInternationalSplit::pushComment(
					(string)$parcel['reference'],
					$envi_tracking . $result['tracking_number'],
					$result['tracking_number']
				);
				$this->insertOrderHistory($order_id, 15, $comment, (int)$this->user->getId());
			}

			return ['handled' => true, 'ok' => true, 'message' => ''];
		}

		/**
		 * @return array<int, string>
		 */
		private function orderHistoryComments(int $order_id): array {
			$query = $this->db->query("SELECT `comment` FROM `" . DB_PREFIX . "order_history` WHERE `order_id` = '" . (int)$order_id . "' ORDER BY `order_history_id` ASC");
			$comments = [];

			foreach ($query->rows as $row) {
				$comments[] = (string)($row['comment'] ?? '');
			}

			return $comments;
		}

		private function recordInternationalSplitNote(int $order_id, string $comment): void {
			foreach ($this->orderHistoryComments($order_id) as $existing) {
				if (trim($existing) === trim($comment)) {
					return;
				}
			}

			$this->insertOrderHistory($order_id, 15, $comment, (int)$this->user->getId());
		}

		private function insertOrderHistory(int $order_id, int $order_status_id, string $comment, int $user_id): void {
			$this->db->query("INSERT INTO `" . DB_PREFIX . "order_history` (`order_id`, `order_status_id`, `notify`, `comment`, `date_added`, `user_id`) VALUES ('" . (int)$order_id . "', '" . (int)$order_status_id . "', '0', '" . $this->db->escape($comment) . "', NOW(), '" . (int)$user_id . "')");
		}

		/**
		 * @param array<string, mixed> $payload
		 *
		 * @return array{ok: bool, error: string, tracking_number: string}
		 */
		private function postShippitOrder(string $url, string $api_key, array $payload): array {
			$body = json_encode($payload);
			if ($body === false) {
				return ['ok' => false, 'error' => 'Could not encode the Shippit request.', 'tracking_number' => ''];
			}

			$curl = curl_init();
			curl_setopt_array($curl, [
				CURLOPT_URL            => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING       => '',
				CURLOPT_MAXREDIRS      => 10,
				CURLOPT_TIMEOUT        => 60,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST  => 'POST',
				CURLOPT_POSTFIELDS     => $body,
				CURLOPT_HTTPHEADER     => [
					'Content-Type: application/json',
					'Authorization: Bearer ' . $api_key,
				],
			]);

			$response = curl_exec($curl);
			$curl_error = curl_error($curl);
			curl_close($curl);

			$log = new \Opencart\System\Library\Log('shippit.log');
			if ($response === false || $response === '') {
				$log->write('PUSH ERROR: ' . $curl_error);

				return ['ok' => false, 'error' => $curl_error !== '' ? $curl_error : 'Shippit did not respond.', 'tracking_number' => ''];
			}

			$decoded = json_decode((string)$response, true);
			if (!is_array($decoded)) {
				$log->write('PUSH ERROR: invalid JSON');

				return ['ok' => false, 'error' => 'Shippit returned an invalid response.', 'tracking_number' => ''];
			}

			if (isset($decoded['error'])) {
				$error = $decoded['error'];
				$error = is_scalar($error) ? (string)$error : (string)json_encode($error);
				$log->write('PUSH ERROR: ' . $error);

				return ['ok' => false, 'error' => $error, 'tracking_number' => ''];
			}

			$tracking = trim((string)($decoded['response']['tracking_number'] ?? ''));
			if ($tracking === '') {
				$log->write('PUSH ERROR: missing tracking_number');

				return ['ok' => false, 'error' => 'Shippit did not return a tracking number.', 'tracking_number' => ''];
			}

			$log->write('PUSH ORDER: ' . (string)$response);

			return ['ok' => true, 'error' => '', 'tracking_number' => $tracking];
		}

		/**
		 * Core order_history already includes a Shippit push comment (same text as afterMarkProcessedShippit).
		 */
		public function orderHistoryHasShippitPush(int $order_id): bool {
			return $this->getShippitTrackingNumberFromHistory($order_id) !== '';
		}

		public function getShippitTrackingNumberFromHistory(int $order_id): string {
			$order_id = (int)$order_id;
			if ($order_id < 1) {
				return '';
			}

			$m1 = $this->db->escape('Order has been pushed to Shippit.');
			$m2 = $this->db->escape('La commande a été envoyée à Shippit.');

			$q = $this->db->query(
				"SELECT `comment` FROM `" . DB_PREFIX . "order_history`
				 WHERE `order_id` = '" . $order_id . "'
				 AND (`comment` LIKE '%" . $m1 . "%' OR `comment` LIKE '%" . $m2 . "%')
				 ORDER BY `order_history_id` DESC"
			);

			foreach ($q->rows as $row) {
				$tracking = \Opencart\System\Library\ShippitLabel::extractTrackingNumberFromComment((string)($row['comment'] ?? ''));
				if ($tracking !== '') {
					return $tracking;
				}
			}

			return '';
		}

		/**
		 * Why Process Print Label must be confirmed before it runs again.
		 *
		 * @return string '' | 'shippit' | 'processed'
		 */
		public function printLabelReprocessReason(int $order_id): string {
			$order_id = (int)$order_id;
			if ($order_id < 1) {
				return '';
			}

			if ($this->orderHistoryHasShippitPush($order_id) || $this->orderHistoryHasShippitLabel($order_id)) {
				return 'shippit';
			}

			if ($this->orderHistoryHasProcessedComment($order_id) || $this->orderStatusIsProcessed($order_id)) {
				return 'processed';
			}

			return '';
		}

		private function orderStatusIsProcessed(int $order_id): bool {
			$order_id = (int)$order_id;
			$processed_status_id = 15;
			$label_status_id = \Opencart\System\Library\ShippitLabel::ORDER_STATUS_PRINT_LABEL;

			$q = $this->db->query(
				"SELECT `order_status_id` FROM `" . DB_PREFIX . "order` WHERE `order_id` = '" . $order_id . "' LIMIT 1"
			);

			if (!$q->num_rows) {
				return false;
			}

			$status_id = (int)$q->row['order_status_id'];

			return $status_id === $processed_status_id || $status_id === $label_status_id;
		}

		public function orderHistoryHasShippitLabel(int $order_id): bool {
			$order_id = (int)$order_id;
			if ($order_id < 1) {
				return false;
			}

			$marker = $this->db->escape(\Opencart\System\Library\ShippitLabel::HISTORY_MARKER);

			$q = $this->db->query(
				"SELECT 1 FROM `" . DB_PREFIX . "order_history`
				 WHERE `order_id` = '" . $order_id . "'
				 AND `comment` LIKE '%" . $marker . "%'
				 LIMIT 1"
			);

			return $q->num_rows > 0;
		}

		/**
		 * Mark Processed, push to Shippit, add processed history, then fetch and print the label.
		 */
		public function markProcessedAndPrintLabel(int $order_id, int $admin_user_id = 0, string $refunded_error_message = '', bool $confirm_reprocess_shippit = false): array {
			$order_id = (int)$order_id;
			$history_user_id = $admin_user_id > 0 ? $admin_user_id : (int)($this->user->getId() ?? 0);

			if ($order_id < 1) {
				return ['success' => false, 'message' => 'Missing order_id'];
			}

			$lock_name = 'pd_print_label_' . $order_id;
			$lock_q = $this->db->query("SELECT GET_LOCK('" . $this->db->escape($lock_name) . "', 0) AS got_lock");
			$got_lock = isset($lock_q->row['got_lock']) && (int)$lock_q->row['got_lock'] === 1;

			if (!$got_lock) {
				return [
					'success' => false,
					'message' => "Order <b>{$order_id}</b> is already being processed for a Shippit label. Wait for the first request to finish."
				];
			}

			try {
				return $this->markProcessedAndPrintLabelLocked($order_id, $history_user_id, $refunded_error_message, $confirm_reprocess_shippit);
			} finally {
				$this->db->query("SELECT RELEASE_LOCK('" . $this->db->escape($lock_name) . "')");
			}
		}

		/**
		 * @return array{success: bool, message: string, label_url?: string}
		 */
		private function markProcessedAndPrintLabelLocked(int $order_id, int $history_user_id, string $refunded_error_message, bool $confirm_reprocess_shippit): array {
			$already_pushed = $this->orderHistoryHasShippitPush($order_id);
			$pending_split = $this->internationalSplitHasPendingParcels($order_id);

			if ($already_pushed && !$confirm_reprocess_shippit && !$pending_split) {
				$ensure = $this->ensureOrderProcessedForLabel($order_id, $refunded_error_message);
				if (empty($ensure['success'])) {
					return $ensure;
				}

				$this->addProcessedHistoryIfMissing($order_id, $history_user_id);
			} else {
				$ensure = $this->ensureOrderProcessedForLabel($order_id, $refunded_error_message);
				if (empty($ensure['success'])) {
					return $ensure;
				}

				if (!$this->orderRequiresShippitPush($order_id)) {
					$this->addProcessedHistoryIfMissing($order_id, $history_user_id);

					return [
						'success' => false,
						'message' => "Order <b>{$order_id}</b> uses pickup shipping and is not eligible for a Shippit label."
					];
				}

				$push = $this->afterMarkProcessedShippit($order_id);
				if (empty($push['ok'])) {
					return [
						'success' => false,
						'message' => "Order <b>{$order_id}</b> was marked Processed. " . htmlspecialchars((string)($push['message'] ?? ''), ENT_QUOTES, 'UTF-8')
					];
				}

				if ($this->getShippitTrackingNumberFromHistory($order_id) === '') {
					return [
						'success' => false,
						'message' => "Order <b>{$order_id}</b> could not be pushed to Shippit. Check the Shippit log and try again."
					];
				}

				$this->addProcessedHistoryIfMissing($order_id, $history_user_id);
			}

			$label = $this->confirmShippitLabelHistory($order_id, $history_user_id);
			if (empty($label['success'])) {
				return $label;
			}

			return [
				'success'     => true,
				'message'     => "Order <b>{$order_id}</b> is now <b>Processed</b> with Shippit label ready.",
				'label_url'   => (string)($label['label_url'] ?? ''),
				'label_count' => (int)($label['label_count'] ?? 1),
			];
		}

		/**
		 * @return array{success: bool, message: string}
		 */
		private function ensureOrderProcessedForLabel(int $order_id, string $refunded_error_message = ''): array {
			$order_id = (int)$order_id;

			$q = $this->db->query("SELECT order_id FROM `" . DB_PREFIX . "order` WHERE order_id = " . $order_id);
			if (!$q->num_rows) {
				return ['success' => false, 'message' => "Order <b>{$order_id}</b> could not be found."];
			}

			$q = $this->db->query("
				SELECT o.order_status_id, s.name
				FROM `" . DB_PREFIX . "order` o
				LEFT JOIN `" . DB_PREFIX . "order_status` s ON o.order_status_id = s.order_status_id
				WHERE o.order_id = " . $order_id
			);
			if (!$q->num_rows) {
				return ['success' => false, 'message' => "Order <b>{$order_id}</b> has no valid status."];
			}

			$order_status_id = (int)$q->row['order_status_id'];
			$order_status_name = (string)($q->row['name'] ?? '');

			$refunded_order_status_id = 11;
			$mark_processed_target_status_id = 15;
			$refunded_block_target_status_ids = [2, 3, 5, 15, 28, 32];

			if ($order_status_id === $refunded_order_status_id && in_array($mark_processed_target_status_id, $refunded_block_target_status_ids, true)) {
				$msg = $refunded_error_message !== '' ? $refunded_error_message : 'This order is already refunded. You cannot switch it to the status you selected. Please choose a different status from the list.';

				return ['success' => false, 'message' => $msg];
			}

			$label_status_id = \Opencart\System\Library\ShippitLabel::ORDER_STATUS_PRINT_LABEL;
			$allowed_statuses = [$mark_processed_target_status_id, $label_status_id];
			$blocked = [5, 7, 9, 35, 26, 27, 32];

			if (!in_array($order_status_id, $allowed_statuses, true) && in_array($order_status_id, $blocked, true)) {
				return ['success' => false, 'message' => "This order is currently in <b>{$order_status_name}</b> and cannot be marked Processed."];
			}

			if ($order_status_id !== $mark_processed_target_status_id) {
				$this->db->query("
					UPDATE `" . DB_PREFIX . "order`
					SET order_status_id = " . $mark_processed_target_status_id . "
					WHERE order_id = " . $order_id
				);
			}

			return ['success' => true, 'message' => ''];
		}

		private function orderRequiresShippitPush(int $order_id): bool {
			$this->load->model('sale/order');

			$order_info = $this->model_sale_order->getOrder((int)$order_id);
			$shipping_method = $order_info['shipping_method'] ?? [];
			$shippingcode = is_array($shipping_method) ? (string)($shipping_method['code'] ?? 'pickup.pickup') : 'pickup.pickup';

			return $shippingcode !== 'pickup.pickup';
		}

		private function orderHistoryHasProcessedComment(int $order_id): bool {
			$order_id = (int)$order_id;
			if ($order_id < 1) {
				return false;
			}

			$marker = $this->db->escape('Order marked as processed');

			$q = $this->db->query(
				"SELECT 1 FROM `" . DB_PREFIX . "order_history`
				 WHERE `order_id` = '" . $order_id . "'
				 AND `comment` LIKE '%" . $marker . "%'
				 LIMIT 1"
			);

			return $q->num_rows > 0;
		}

		private function addProcessedHistoryIfMissing(int $order_id, int $user_id): void {
			if ($this->orderHistoryHasProcessedComment($order_id)) {
				return;
			}

			$this->addHistoryThruAPI($order_id, 15, 0, 'Order marked as processed', $user_id);
		}

		public function getShippitLabelUrlFromHistory(int $order_id): string {
			$order_id = (int)$order_id;
			if ($order_id < 1) {
				return '';
			}

			$marker = $this->db->escape(\Opencart\System\Library\ShippitLabel::HISTORY_MARKER);

			$q = $this->db->query(
				"SELECT `comment` FROM `" . DB_PREFIX . "order_history`
				 WHERE `order_id` = '" . $order_id . "'
				 AND `comment` LIKE '%" . $marker . "%'
				 ORDER BY `order_history_id` DESC
				 LIMIT 1"
			);

			if (!$q->num_rows) {
				return '';
			}

			return \Opencart\System\Library\ShippitLabel::extractLabelUrlFromComment((string)($q->row['comment'] ?? ''));
		}

		/**
		 * Ensure oc_order.order_status_id matches Shippit print-label status (45).
		 */
		private function syncOrderStatusPrintLabel(int $order_id): void {
			$order_id = (int)$order_id;
			$label_status_id = \Opencart\System\Library\ShippitLabel::ORDER_STATUS_PRINT_LABEL;

			$this->db->query(
				"UPDATE `" . DB_PREFIX . "order` SET `order_status_id` = '" . (int)$label_status_id . "' WHERE `order_id` = '" . $order_id . "'"
			);
		}

		/**
		 * @return array{success: bool, message: string, label_url?: string}
		 */
		private function confirmShippitLabelHistory(int $order_id, int $user_id): array {
			$order_id = (int)$order_id;
			$entries = \Opencart\System\Library\ShippitInternationalSplit::trackingEntriesFromComments($this->orderHistoryComments($order_id));

			if ($entries === []) {
				return [
					'success' => false,
					'message' => 'No Shippit tracking number found after push. Mark the order as Processed first or check Shippit push history.'
				];
			}

			$this->load->language('sale/order');

			$label = new \Opencart\System\Library\ShippitLabel($this->registry);
			$label_status_id = \Opencart\System\Library\ShippitLabel::ORDER_STATUS_PRINT_LABEL;

			foreach ($entries as $entry) {
				$comments = $this->orderHistoryComments($order_id);
				if (\Opencart\System\Library\ShippitInternationalSplit::labelsCoverEntries($comments, [$entry])) {
					continue;
				}

				$label_result = $label->fetchLabel((string)$entry['tracking_number']);
				if (empty($label_result['ok'])) {
					$message = trim((string)($label_result['message'] ?? ''));

					return [
						'success' => false,
						'message' => $message !== '' ? $message : (string)$this->language->get('error_shippit_label_not_ready')
					];
				}

				$comment = 'Shippit label confirmed.' . "\n\n" . $label->buildHistoryComment((string)$label_result['label_url'], (string)$entry['reference']);
				$this->addHistoryThruAPI($order_id, $label_status_id, 0, $comment, $user_id);
			}

			$this->db->query(
				"UPDATE `" . DB_PREFIX . "order` SET `order_status_id` = '" . (int)$label_status_id . "' WHERE `order_id` = '" . $order_id . "'"
			);

			$label_urls = $this->getShippitLabelUrlsFromHistory($order_id);

			return [
				'success'     => true,
				'message'     => '',
				'label_url'   => (string)($label_urls[0] ?? ''),
				'label_urls'  => $label_urls,
				'label_count' => count($label_urls),
			];
		}

		/**
		 * @return array<int, string>
		 */
		public function getShippitLabelUrlsFromHistory(int $order_id): array {
			$items = [];

			$position = 0;
			foreach ($this->orderHistoryComments($order_id) as $comment) {
				if (!str_contains($comment, \Opencart\System\Library\ShippitLabel::HISTORY_MARKER)) {
					continue;
				}

				$url = \Opencart\System\Library\ShippitLabel::extractLabelUrlFromComment($comment);
				if ($url === '') {
					continue;
				}

				$items[] = [
					'url'       => $url,
					'reference' => \Opencart\System\Library\ShippitInternationalSplit::parcelReferenceFromComment($comment),
					'position'  => $position,
				];
				$position++;
			}

			usort($items, static function (array $a, array $b): int {
				$rank = \Opencart\System\Library\ShippitInternationalSplit::suffixRank((string)$a['reference']) <=> \Opencart\System\Library\ShippitInternationalSplit::suffixRank((string)$b['reference']);
				if ($rank !== 0) {
					return $rank;
				}

				return ((int)$a['position']) <=> ((int)$b['position']);
			});

			$urls = [];
			foreach ($items as $item) {
				$urls[] = (string)$item['url'];
			}

			return $urls;
		}

		public function addHistoryThruAPI($order_id, $order_status_id, $notify, $comment, $user_id){
			$this->db->query("INSERT INTO `" . DB_PREFIX . "order_history` SET
				`order_id` = '" . (int)$order_id . "',
				`order_status_id` = '" . (int)$order_status_id . "',
				`notify` = '" . (int)$notify . "',
				`comment` = '" . $this->db->escape((string)$comment) . "',
				`date_added` = NOW(),
				`user_id` = '" . (int)$user_id . "'");
		}



	  	

	}
