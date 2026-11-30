<?php
	namespace Opencart\Admin\Model\Extension\Omnivore;

	use Opencart\System\Library\Wdflow\WdFlowDoc;

	class Orders extends \Opencart\System\Engine\Model {
		private function ensureString($value) {
		    if (is_array($value)) {
		        // Convert array to string with newlines
		        return implode("\n", array_map(function($v) {
		            return is_array($v) ? implode(", ", $v) : $v;
		        }, $value));
		    }
		    return $value;
		}

	    public function getNumPrints($order_id) {
			$query = $this->db->query("
				SELECT num_prints FROM `" . DB_PREFIX . "omnivore_api_order`
				WHERE retailer_order_id = " . (int)$order_id . "
			");
			return $query->row['num_prints'];
		}

		public function getScriptStatus($order_id) {
			$query = $this->db->query("
				SELECT script_detail FROM `" . DB_PREFIX . "omnivore_api_order`
				WHERE retailer_order_id = " . (int)$order_id . "
			");
			return $query->row['script_detail'];
		}

		public function getScriptAction($order_id) {
			$query = $this->db->query("
				SELECT script_action FROM `" . DB_PREFIX . "omnivore_api_order`
				WHERE retailer_order_id = " . (int)$order_id . "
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

		public function consolidatePDF2($generated_files, $output_dir = null) {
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

		    $filename = 'invoice-picking-' . time() . '-original.pdf';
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

		public function generateInvoice($order_id, $update_status=true) {
			$pdf = $this->startDoc();

			$this->load->language('checkout/order');
			$data['title'] = $this->language->get('text_invoice');
			$data['direction'] = $this->language->get('direction');
			$data['lang'] = $this->language->get('code');
			$data['text_invoice'] = $this->language->get('text_invoice');
			$data['text_order_detail'] = $this->language->get('text_order_detail');
			$data['text_order_id'] = $this->language->get('text_order_id');
			$data['text_invoice_no'] = $this->language->get('text_invoice_no');
			$data['text_invoice_date'] = $this->language->get('text_invoice_date');
			$data['text_date_added'] = $this->language->get('text_date_added');
			$data['text_telephone'] = $this->language->get('text_telephone');
			$data['text_fax'] = $this->language->get('text_fax');
			$data['text_email'] = $this->language->get('text_email');
			$data['text_website'] = $this->language->get('text_website');
			$data['text_payment_address'] = $this->language->get('text_payment_address');
			$data['text_shipping_address'] = $this->language->get('text_shipping_address');
			$data['text_payment_method'] = $this->language->get('text_payment_method');
			$data['text_shipping_method'] = $this->language->get('text_shipping_method');
			$data['text_comment'] = $this->language->get('text_comment');
			$data['column_product'] = $this->language->get('column_product');
			$data['column_model'] = $this->language->get('column_model');
			$data['column_quantity'] = $this->language->get('column_quantity');
			$data['column_qty'] = $this->language->get('column_qty');
			$data['column_price'] = $this->language->get('column_price');
			$data['column_total'] = $this->language->get('column_total');

			$this->load->model('sale/order');
			$this->load->model('setting/setting');

			$data['order'] = array();
			$order_info = $this->model_sale_order->getOrder($order_id);
			if ($order_info) {
			// Update the order status where this order is 'New'
			if($order_info['order_status_id']=="17" && $update_status) {
				$this->updateStatusToInvoiced($order_id);
			}

			// Fetch the number of prints
				$num_prints = $this->getNumPrints($order_id);

				$store_info = $this->model_setting_setting->getSetting('config', $order_info['store_id']);
				if ($store_info) {
					$store_address = $store_info['config_address'];
					$store_email = $store_info['config_email'];
					$store_telephone = $store_info['config_telephone'];
					//$fax = $this->config->get('config_fax') ?? '';
				} else {
					$store_address = $this->config->get('config_address');
					$store_email = $this->config->get('config_email');
					$store_telephone = $this->config->get('config_telephone');
					//$store_fax = $this->config->get('config_fax') ?? '';
				}
				if ($order_info['invoice_no'])
					$invoice_no = $order_info['invoice_prefix'] . $order_info['invoice_no'];
				else $invoice_no = '';

				if ($order_info['payment_address_format']) {
					$format = $order_info['payment_address_format'];
				} else {
					$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
				}

				$find = array(
					'{firstname}', '{lastname}', '{company}', '{address_1}', '{address_2}',
					'{city}', '{postcode}', '{zone}', '{zone_code}', '{country}'
				);
				$replace = array(
					'firstname' => $order_info['payment_firstname'],
					'lastname'  => $order_info['payment_lastname'],
					'company'   => $order_info['payment_company'],
					'address_1' => $order_info['payment_address_1'],
					'address_2' => $order_info['payment_address_2'],
					'city'      => $order_info['payment_city'],
					'postcode'  => $order_info['payment_postcode'],
					'zone'      => $order_info['payment_zone'],
					'zone_code' => $order_info['payment_zone_code'],
					'country'   => $order_info['payment_country']
				);
				$payment_address = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

				if ($order_info['shipping_address_format']) {
					$format = $order_info['shipping_address_format'];
				} else {
					$format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
				}

				$find = array(
					'{firstname}', '{lastname}', '{company}', '{address_1}', '{address_2}',
					'{city}', '{postcode}', '{zone}', '{zone_code}', '{country}'
				);

				$replace = array(
					'firstname' => $order_info['shipping_firstname'],
					'lastname'  => $order_info['shipping_lastname'],
					'company'   => $order_info['shipping_company'],
					'address_1' => $order_info['shipping_address_1'],
					'address_2' => $order_info['shipping_address_2'],
					'city'      => $order_info['shipping_city'],
					'postcode'  => $order_info['shipping_postcode'],
					'zone'      => $order_info['shipping_zone'],
					'zone_code' => $order_info['shipping_zone_code'],
					'country'   => $order_info['shipping_country']
				);

				$shipping_address = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

				$this->load->model('tool/upload');
				$product_data = array();
				$products = $this->model_sale_order->getProducts($order_id);
				foreach ($products as $product) {
					$product['restricted_prescr'] = !empty($product['prescription_type_id']);
					$option_data = array();
					$options = $this->model_sale_order->getOptions($order_id, $product['order_product_id']);
					foreach ($options as $option) {
						$allow_generics = false;
						if($option['product_option_id']=="999") {
							$query = $this->db->query("
								SELECT pat_generic FROM `" . DB_PREFIX . "profile`
								WHERE profile_id = ".(int)$option['product_option_value_id']."
							");
							$value = $option['value'];
							if(isset($query->row['pat_generic']) && $query->row['pat_generic']=="Y") $allow_generics = true;
							else $allow_generics = false;
						} else {
							if ($option['type'] != 'file') {
								$value = $option['value'];
							} else {
								$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);
								if ($upload_info) $value = $upload_info['name'];
								else $value = '';
							}
						}
						$option_data[] = array(
							'name'  => $option['name'],
							'value' => $value,
							'allow_generics' => $allow_generics,
						);
					}
					$product_data[] = array(
						'name'     => $product['name'],
						'model'    => $product['model'],
						'option'   => $option_data,
						'quantity' => $product['quantity'],
						'restricted_prescr' => $product['restricted_prescr'],
						'price'    => $this->currency->format($product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
						'total'    => $this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value'])
					);
				}

				// $voucher_data = [];
				// //$vouchers = $this->model_sale_order->getOrderVouchers($order_id);
				// $vouchers = [];

				// foreach ($vouchers as $voucher) {
				//     $voucher_data[] = [
				//         'description' => $this->ensureString($voucher['description']),
				//         'amount'      => $this->ensureString($this->currency->format(
				//             $voucher['amount'],
				//             $order_info['currency_code'],
				//             $order_info['currency_value']
				//         ))
				//     ];
				// }

				$total_data = array();
				$totals = $this->model_sale_order->getTotals($order_id);
				foreach ($totals as $total) {
					$total_data[] = array(
						'title' => $this->ensureString($total['title']),
						'text'  => $this->ensureString($this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value'])),
					);
				}

				// if($order_info['payment_code'] == 'zipmoney'){
				// 	$order_info['payment_method'] = 'Zip - Own it now pay later';
				// }

				$data['order'] = array(
					'order_id'	         => $order_id,
					'num_prints'         => $num_prints,
					'invoice_no'         => $invoice_no,
					'date_added'         => date($this->language->get('date_format_short'), strtotime($order_info['date_added'])),
					'store_name'         => $order_info['store_name'],
					'store_url'          => rtrim($order_info['store_url'], '/'),
					'store_address'      => nl2br($store_address),
					'store_email'        => $store_email,
					'store_telephone'    => $store_telephone,
					'customer_id' 		 => $order_info['customer_id'] ?? '',
					//'store_fax'          => $store_fax,
					'email'              => $order_info['email'],
					'telephone'          => $order_info['telephone'],
					'shipping_address'   => $shipping_address,
					'shipping_method'    => $order_info['shipping_method'],
					'payment_address'    => $payment_address,
					'payment_method'     => $order_info['payment_method'],
					'product'            => $product_data,
					'voucher'            => $voucher_data ?? '',
					'total'              => $total_data,
					'comment'            => strip_tags($order_info['comment'])
					//'num_dispense_items' => $order_info['num_dispense_items']
				);
			}

			$pdf->page_title = "Tax Invoice";

			$pdf->AddPage();
			$this->drawInvoiceHeader($pdf, $data);
			$this->drawInvoiceTableHeader($pdf);

			// Data
			$fill = 0;

			foreach($product_data as $product) {
				if(($pdf->GetY()+20)>270) {
							$pdf->AddPage();
							$this->drawInvoiceHeader($pdf, $data, false);
							$this->drawInvoiceTableHeader($pdf);
				}
				$content = $product['name'];
				if(isset($product['option']) && sizeof($product['option'])>0) {
					$content.= '<br>';
					$tmp_cont = array();
					foreach ($product['option'] as $option) {
						if(isset($option['allow_generics'])) $generics_str = " (Generic allowed)";
						else $generics_str = "";
						$tmp_cont[] = '<small><b>'.$this->ensureString($option['name']).'</b>: '.$this->ensureString($option['value']).' '.$generics_str.'</small>';
					}
					$content .= @implode("<br>", $tmp_cont);
				}
				$pdf->SetX(15);
				$start_x = $pdf->GetX();
				$top_y = $pdf->GetY();
				//$pdf->SetX($pdf->GetX()+7);
				$pdf->writeHTMLCell(80.5, '', '', '', $this->ensureString($content), 1, 2, 0, true, 'J', false);
				$bottom_y = $pdf->GetY();
				$cell_height = $bottom_y - $top_y;
				$pdf->SetXY($start_x, $top_y);
				/*
				if($product['restricted_prescr']) {
					$pdf->writeHTMLCell(7, $cell_height, '', '', '<img src="includes/wdflow/dispensary-icon.jpg">', 1, 0, 0, true, 'C', true);
				} else $pdf->Cell(7, $cell_height, '', 0, 0, 'C', 1);
				*/
				$pdf->SetX($pdf->GetX()+80.5);
				$pdf->Cell(34, $cell_height, $this->ensureString($product['model']), 1, 0, 'C', 0, '', 0, false, 'T', 'C');
				$pdf->Cell(12.5, $cell_height, $this->ensureString($product['quantity']), 1, 0, 'C', 0);
				$pdf->Cell(25.5, $cell_height, $this->ensureString($product['price']), 1, 0, 'R', 0);
				$pdf->Cell(0, $cell_height, $this->ensureString($product['total']), 1, 1, 'R', 0);
				$fill=!$fill;
			}

			$pdf->Cell(0, 0, '', 'T');

			$this->drawInvoiceVouchers($data, $pdf);
			$this->drawInvoiceTotals($data, $pdf);

			$filename = $order_id . "-invoice-slip.pdf";
			$output_dir = realpath(DIR_APPLICATION . 'output/');
			if (!$output_dir) {
			    mkdir(DIR_APPLICATION . 'output/', 0775, true);
		        $output_dir = realpath(DIR_APPLICATION . 'output/');
			}

			$pdf_file = $output_dir . DIRECTORY_SEPARATOR . $filename;

			// Use existing $pdf (TCPDF object)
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

		        $pdf->Cell(152.5, 8, $total['title'] . ":", 0, 0, 'R', 0);
		        $pdf->Cell(0, 8, $total['text'], 0, 1, 'R', 0);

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

		private function drawInvoiceHeader($pdf, $data, $draw_header=true) {
			$start_y = $pdf->GetY();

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
		        $inv_payment_method = $this->ensureString($data['order']['payment_method']['name'] ?? '');
		        $inv_telephone = $this->ensureString($data['order']['telephone'] ?? '');
		        $inv_email = $this->ensureString($data['order']['email'] ?? '');
		        $inv_customer_id = (!empty($data['order']['customer_id']) && $data['order']['customer_id'] != '0') ? $this->ensureString($data['order']['customer_id']) : 'Guest';
		        $shipping_method = $this->ensureString($data['order']['shipping_method']['name'] ?? '');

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
		        $pdf->writeHTMLCell(90, '', 15, $pdf->GetY(), $this->ensureString($data['order']['payment_address']), 0, 1, 0, true, 'L', true);
		        $post_pmt_y = $pdf->GetY();

		        //Shipping Details
		        $pdf->SetY(110, $block_y);
		        $pdf->Ln();
		        $pdf->SetFont('helvetica', 'B', 12);
		        $pdf->SetXY(110, $block_y);
		        $pdf->Cell(0, 14, "Shipping Details", 0, true, 'L');
		        $pdf->SetFont('helvetica', '', 10);
		        $pdf->SetX(110);
		        $pdf->writeHTMLCell(90, '', 110, $pdf->GetY(), $this->ensureString($data['order']['shipping_address']), 0, 1, 0, true, 'L', true);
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
				SELECT order_id FROM `".DB_PREFIX."omnivore_api_order` o
				WHERE o.order_status_id = 17
			");
			if(sizeof($cq->rows)>0) {
				foreach($cq->rows as $record) {
					$new_orders[] = $record['order_id'];
				}
			}
			return $new_orders;
    	}

		private function resolveWarehouseLocationForOmnivoreProduct(int $product_id, string $model): string {
			if ($product_id < 1) {
				$product_id = $this->resolveProductIdForOmnivoreModel($model);
			}

			if ($product_id < 1) {
				return '';
			}

			$loc_query = $this->db->query(
				"SELECT `location` FROM `" . DB_PREFIX . "product` WHERE `product_id` = '" . (int)$product_id . "' LIMIT 1"
			);

			return (string)($loc_query->row['location'] ?? '');
		}

		private function resolveProductIdForOmnivoreModel(string $model): int {
			$model = trim($model);

			if ($model === '') {
				return 0;
			}

			$q = $this->db->query(
				"SELECT `product_id` FROM `" . DB_PREFIX . "product` WHERE `model` = '" . $this->db->escape($model) . "' LIMIT 1"
			);

			if ($q->num_rows) {
				return (int)$q->row['product_id'];
			}

			foreach (['ean', 'sku'] as $code) {
				$q = $this->db->query(
					"SELECT `product_id` FROM `" . DB_PREFIX . "product_code` WHERE `code` = '" . $this->db->escape($code) . "' AND `value` = '" . $this->db->escape($model) . "' LIMIT 1"
				);

				if ($q->num_rows) {
					return (int)$q->row['product_id'];
				}
			}

			return 0;
		}

    	public function generatePickSlip($order_id) {
		    $pdf = $this->startDoc(); // Initialize PDF

		    $this->load->model('setting/setting');

		    $retailer_code = trim((string)$this->config->get('module_omnivore_api_connector_retailer_code'));
		    $sql = "SELECT * FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_order_id` = '" . (int)$order_id . "'";
		    if ($retailer_code !== '') {
		    	$sql .= " AND `retailer_code` = '" . $this->db->escape($retailer_code) . "'";
		    }
		    $sql .= " ORDER BY `omnivore_order_id` DESC LIMIT 1";

		    $order_query = $this->db->query($sql);
		    if (!$order_query->num_rows) {
		    	return false;
		    }

		    $order_info = $order_query->row;
		    $omnivore_order_id = (int)($order_info['omnivore_order_id'] ?? 0);
		    if ($omnivore_order_id < 1) {
		    	return false;
		    }

		    $num_prints = $this->getNumPrints($order_id);

		    // Prepare product data
		    $products = $this->db->query(
		    	"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order_product` WHERE `omnivore_order_id` = '" . (int)$omnivore_order_id . "' AND `retailer_code` = '" . $this->db->escape((string)$order_info['retailer_code']) . "' ORDER BY `omnivore_api_order_product_id` ASC"
		    )->rows;
		    $product_data = [];
		    foreach ($products as $product) {
		        $options = $this->db->query(
		        	"SELECT `name`, `value` FROM `" . DB_PREFIX . "omnivore_api_order_option` WHERE `omnivore_api_order_product_id` = '" . (int)$product['omnivore_api_order_product_id'] . "' ORDER BY `omnivore_api_order_option_id` ASC"
		        )->rows;
		        $option_data = [];
		        foreach ($options as $option) {
		            $option_data[] = ['name' => (string)($option['name'] ?? ''), 'value' => (string)($option['value'] ?? '')];
		        }
		        $product_data[] = [
		            'name' => $product['name'] ?? '',
		            'model' => $product['model'] ?? '',
		            'option' => $option_data,
		            'quantity' => $product['quantity'] ?? 0,
		            'warehouse_location' => $this->resolveWarehouseLocationForOmnivoreProduct((int)($product['product_id'] ?? 0), (string)($product['model'] ?? '')),
		            'picked' => ''
		        ];
		    }

		    // Prepare order data array
		    $data['order'] = [
		        'order_id' => $order_id,
		        'num_prints' => $num_prints,
		        'customer_id' => 0,
		        'date_added' => $order_info['date_added'] ?? '',
		        'payment_method' => '',
		        'telephone' => (string)($order_info['shipping_phone'] ?? $order_info['payment_phone'] ?? ''),
		        'email' => '',
		        'shipping_method' => '',
		        'payment_address' => nl2br((string)($order_info['payment_address'] ?? '')),
		        'shipping_address' => nl2br((string)($order_info['shipping_address'] ?? '')),
		        'product' => $product_data,
		        'comment' => '',
		        'pickslip_note' => ''
		    ];

		    $pdf->page_title = "Picking Slip";
		    $pdf->AddPage();

		    // Draw your Picking Slip header
		    $this->drawPickslipHeader($pdf, $data);

		    // Draw table header
		    $this->drawPickslipTableHeader($pdf);

		    // Table body
		    $pdf->SetFont('helvetica', '', 9);
		    foreach ($product_data as $product) {
		        if (($pdf->GetY() + 20) > 270) {
		            $pdf->AddPage();
		            $this->drawPickslipHeader($pdf, $data, false);
		            $this->drawPickslipTableHeader($pdf);
		        }

		        $content = $product['name'];
		        if (!empty($product['option'])) {
		            $tmp_cont = [];
		            foreach ($product['option'] as $option) {
		                $tmp_cont[] = '<small><b>'.$option['name'].'</b>: '.$option['value'].'</small>';
		            }
		            $content .= '<br>' . implode('<br>', $tmp_cont);
		        }

		        $pdf->SetX(15);
		        $start_x = $pdf->GetX();
		        $top_y = $pdf->GetY();
		        $pdf->writeHTMLCell(75, '', '', '', $content, 1, 2, 0, true, 'L', false);
		        $bottom_y = $pdf->GetY();
		        $cell_height = $bottom_y - $top_y;

		        $pdf->SetXY($start_x + 75, $top_y);
		        $pdf->Cell(35, $cell_height, $this->ensureString($product['model'] ?? ''), 1, 0, 'C');
		        $pdf->Cell(15, $cell_height, $this->ensureString($product['quantity'] ?? ''), 1, 0, 'C');
		        $pdf->Cell(25, $cell_height, $this->ensureString($product['warehouse_location'] ?? ''), 1, 0, 'C');
		        $pdf->Cell(30, $cell_height, $this->ensureString($product['picked'] ?? ''), 1, 1, 'L');
		    }

		    // Save PDF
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

		/**
		 * @return array<string, mixed>|null Row from omnivore_api_order
		 */
		private function getOmnivoreCachedOrder(string $retailer_code, int $omnivore_order_id): ?array {
			$retailer_code = trim($retailer_code);
			if ($retailer_code === '' || $omnivore_order_id < 1) {
				return null;
			}

			$q = $this->db->query(
				"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order` WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `omnivore_order_id` = '" . (int)$omnivore_order_id . "' LIMIT 1"
			);

			return $q->num_rows ? $q->row : null;
		}

		/**
		 * @param array<string, mixed> $row
		 * @return array<string, mixed>
		 */
		private function decodeOmnivorePayload(array $row): array {
			$raw = (string)($row['payload'] ?? '');
			if ($raw === '') {
				return [];
			}

			$decoded = json_decode($raw, true);

			return is_array($decoded) ? $decoded : [];
		}

		/**
		 * @param array<string, mixed> $payload
		 * @return array{payment: string, shipping: string}
		 */
		private function labelsFromOmnivorePayload(array $payload): array {
			$payment = (string)($payload['payment_method'] ?? '');
			if ($payment === '' && isset($payload['payment']) && is_array($payload['payment'])) {
				$payment = (string)($payload['payment']['method'] ?? '');
			}

			$shipping = '';
			$ship = $payload['shipping'] ?? null;
			if (is_array($ship)) {
				$c = isset($ship['carrier']) && is_string($ship['carrier']) ? trim($ship['carrier']) : '';
				$m = isset($ship['method']) && is_string($ship['method']) ? trim($ship['method']) : '';
				if ($c !== '' && $m !== '') {
					$shipping = $c . ' — ' . $m;
				} elseif ($c !== '') {
					$shipping = $c;
				} elseif ($m !== '') {
					$shipping = $m;
				}
			}

			if ($payment === '') {
				$payment = 'Marketplace';
			}

			return ['payment' => $payment, 'shipping' => $shipping];
		}

		/**
		 * Picking slip from omnivore_api_order / product / option tables only (no oc_order).
		 *
		 * @return string|false Absolute path to PDF
		 */
		public function generatePickSlipFromOmnivore(string $retailer_code, int $omnivore_order_id) {
			$retailer_code = trim($retailer_code);
			if ($retailer_code === '' || $omnivore_order_id < 1) {
				return false;
			}

			$order_info = $this->getOmnivoreCachedOrder($retailer_code, $omnivore_order_id);
			if (!$order_info) {
				return false;
			}

			$payload = $this->decodeOmnivorePayload($order_info);
			$labels = $this->labelsFromOmnivorePayload($payload);

			$this->load->language('sale/order');
			$date_added = '';
			if (!empty($order_info['created_unix'])) {
				$date_added = date($this->language->get('date_format_short'), (int)$order_info['created_unix']);
			} elseif (!empty($order_info['created_api'])) {
				$date_added = (string)$order_info['created_api'];
			}

			$oid = (int)$omnivore_order_id;

			$products = $this->db->query(
				"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order_product` WHERE `omnivore_order_id` = '" . $oid . "' AND `retailer_code` = '" . $this->db->escape($retailer_code) . "' ORDER BY `omnivore_api_order_product_id` ASC"
			)->rows;

			$product_data = [];
			foreach ($products as $product) {
				$options = $this->db->query(
					"SELECT `name`, `value` FROM `" . DB_PREFIX . "omnivore_api_order_option` WHERE `omnivore_api_order_product_id` = '" . (int)$product['omnivore_api_order_product_id'] . "' ORDER BY `omnivore_api_order_option_id` ASC"
				)->rows;
				$option_data = [];
				foreach ($options as $option) {
					$option_data[] = ['name' => (string)($option['name'] ?? ''), 'value' => (string)($option['value'] ?? '')];
				}
				$product_data[] = [
					'name' => $product['name'] ?? '',
					'model' => $product['model'] ?? '',
					'option' => $option_data,
					'quantity' => $product['quantity'] ?? 0,
					'warehouse_location' => $this->resolveWarehouseLocationForOmnivoreProduct((int)($product['product_id'] ?? 0), (string)($product['model'] ?? '')),
					'picked' => ''
				];
			}

			$email = '';
			$cust = $payload['customer'] ?? null;
			if (is_array($cust)) {
				$email = (string)($cust['email'] ?? '');
			}

			$data['order'] = [
				'order_id' => $oid,
				'num_prints' => (int)($order_info['num_prints'] ?? 0),
				'customer_id' => 0,
				'date_added' => $date_added,
				'payment_method' => ['name' => $labels['payment']],
				'telephone' => (string)($order_info['shipping_phone'] ?? $order_info['payment_phone'] ?? ''),
				'email' => $email,
				'shipping_method' => ['name' => $labels['shipping']],
				'payment_address' => nl2br((string)($order_info['payment_address'] ?? '')),
				'shipping_address' => nl2br((string)($order_info['shipping_address'] ?? '')),
				'product' => $product_data,
				'comment' => '',
				'pickslip_note' => ''
			];

			$pdf = $this->startDoc();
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
				}

				$content = $product['name'];
				if (!empty($product['option'])) {
					$tmp_cont = [];
					foreach ($product['option'] as $option) {
						$tmp_cont[] = '<small><b>' . $option['name'] . '</b>: ' . $option['value'] . '</small>';
					}
					$content .= '<br>' . implode('<br>', $tmp_cont);
				}

				$pdf->SetX(15);
				$start_x = $pdf->GetX();
				$top_y = $pdf->GetY();
				$pdf->writeHTMLCell(75, '', '', '', $content, 1, 2, 0, true, 'L', false);
				$bottom_y = $pdf->GetY();
				$cell_height = $bottom_y - $top_y;

				$pdf->SetXY($start_x + 75, $top_y);
				$pdf->Cell(35, $cell_height, $this->ensureString($product['model'] ?? ''), 1, 0, 'C');
				$pdf->Cell(15, $cell_height, $this->ensureString($product['quantity'] ?? ''), 1, 0, 'C');
				$pdf->Cell(25, $cell_height, $this->ensureString($product['warehouse_location'] ?? ''), 1, 0, 'C');
				$pdf->Cell(30, $cell_height, $this->ensureString($product['picked'] ?? ''), 1, 1, 'L');
			}

			$filename = $oid . '-picking-slip.pdf';
			$output_dir = realpath(DIR_APPLICATION . 'output/');
			if (!$output_dir) {
				mkdir(DIR_APPLICATION . 'output/', 0775, true);
				$output_dir = realpath(DIR_APPLICATION . 'output/');
			}
			$pdf_file = $output_dir . DIRECTORY_SEPARATOR . $filename;
			$pdf->Output($pdf_file, 'F');

			return $pdf_file;
		}

		/**
		 * Tax invoice PDF from omnivore_api_order / product / option / total tables only (no oc_order).
		 *
		 * @return string|false Absolute path to PDF
		 */
		public function generateInvoiceFromOmnivore(string $retailer_code, int $omnivore_order_id) {
			$retailer_code = trim($retailer_code);
			if ($retailer_code === '' || $omnivore_order_id < 1) {
				return false;
			}

			$order_info = $this->getOmnivoreCachedOrder($retailer_code, $omnivore_order_id);
			if (!$order_info) {
				return false;
			}

			$pdf = $this->startDoc();

			$this->load->language('checkout/order');
			$data['title'] = $this->language->get('text_invoice');
			$data['direction'] = $this->language->get('direction');
			$data['lang'] = $this->language->get('code');
			$data['text_invoice'] = $this->language->get('text_invoice');
			$data['text_order_detail'] = $this->language->get('text_order_detail');
			$data['text_order_id'] = $this->language->get('text_order_id');
			$data['text_invoice_no'] = $this->language->get('text_invoice_no');
			$data['text_invoice_date'] = $this->language->get('text_invoice_date');
			$data['text_date_added'] = $this->language->get('text_date_added');
			$data['text_telephone'] = $this->language->get('text_telephone');
			$data['text_fax'] = $this->language->get('text_fax');
			$data['text_email'] = $this->language->get('text_email');
			$data['text_website'] = $this->language->get('text_website');
			$data['text_payment_address'] = $this->language->get('text_payment_address');
			$data['text_shipping_address'] = $this->language->get('text_shipping_address');
			$data['text_payment_method'] = $this->language->get('text_payment_method');
			$data['text_shipping_method'] = $this->language->get('text_shipping_method');
			$data['text_comment'] = $this->language->get('text_comment');
			$data['column_product'] = $this->language->get('column_product');
			$data['column_model'] = $this->language->get('column_model');
			$data['column_quantity'] = $this->language->get('column_quantity');
			$data['column_qty'] = $this->language->get('column_qty');
			$data['column_price'] = $this->language->get('column_price');
			$data['column_total'] = $this->language->get('column_total');

			$this->load->model('setting/setting');

			$payload = $this->decodeOmnivorePayload($order_info);
			$labels = $this->labelsFromOmnivorePayload($payload);

			$store_id = (int)$this->config->get('config_store_id');
			$store_info = $this->model_setting_setting->getSetting('config', $store_id);
			if ($store_info) {
				$store_address = $store_info['config_address'];
				$store_email = $store_info['config_email'];
				$store_telephone = $store_info['config_telephone'];
			} else {
				$store_address = $this->config->get('config_address');
				$store_email = $this->config->get('config_email');
				$store_telephone = $this->config->get('config_telephone');
			}

			$currency_code = (string)($order_info['currency_code'] ?? $this->config->get('config_currency'));
			$currency_value = 1.0;

			$oid = (int)$omnivore_order_id;

			$products = $this->db->query(
				"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order_product` WHERE `omnivore_order_id` = '" . $oid . "' AND `retailer_code` = '" . $this->db->escape($retailer_code) . "' ORDER BY `omnivore_api_order_product_id` ASC"
			)->rows;

			$product_data = [];
			foreach ($products as $product) {
				$option_data = [];
				$options = $this->db->query(
					"SELECT `name`, `value` FROM `" . DB_PREFIX . "omnivore_api_order_option` WHERE `omnivore_api_order_product_id` = '" . (int)$product['omnivore_api_order_product_id'] . "' ORDER BY `omnivore_api_order_option_id` ASC"
				)->rows;
				foreach ($options as $option) {
					$option_data[] = [
						'name' => (string)($option['name'] ?? ''),
						'value' => (string)($option['value'] ?? ''),
					];
				}

				$product_data[] = [
					'name' => (string)($product['name'] ?? ''),
					'model' => (string)($product['model'] ?? ''),
					'option' => $option_data,
					'quantity' => (int)($product['quantity'] ?? 0),
					'restricted_prescr' => false,
					'price' => $this->currency->format((float)($product['price'] ?? 0), $currency_code, $currency_value),
					'total' => $this->currency->format((float)($product['total'] ?? 0), $currency_code, $currency_value),
				];
			}

			$total_data = [];
			$totals = $this->db->query(
				"SELECT * FROM `" . DB_PREFIX . "omnivore_api_order_total` WHERE `omnivore_order_id` = '" . $oid . "' AND `retailer_code` = '" . $this->db->escape($retailer_code) . "' ORDER BY `sort_order` ASC, `omnivore_api_order_total_id` ASC"
			)->rows;
			foreach ($totals as $total) {
				$total_data[] = [
					'title' => $this->ensureString($total['title'] ?? ''),
					'text' => $this->ensureString($this->currency->format((float)($total['value'] ?? 0), $currency_code, $currency_value)),
				];
			}

			if ($total_data === []) {
				$grand = (float)($order_info['total'] ?? 0);
				$total_data[] = [
					'title' => 'Total',
					'text' => $this->ensureString($this->currency->format($grand, $currency_code, $currency_value)),
				];
			}

			$order_number = (string)($order_info['order_number'] ?? '');
			$invoice_ref = $order_number !== '' ? $order_number : (string)$oid;

			$email = '';
			$cust = $payload['customer'] ?? null;
			if (is_array($cust)) {
				$email = (string)($cust['email'] ?? '');
			}

			$this->load->language('sale/order');
			$date_added_fmt = '';
			if (!empty($order_info['created_unix'])) {
				$date_added_fmt = date($this->language->get('date_format_short'), (int)$order_info['created_unix']);
			} elseif (!empty($order_info['created_api'])) {
				$date_added_fmt = (string)$order_info['created_api'];
			}

			$payment_address = nl2br((string)($order_info['payment_address'] ?? ''));
			$shipping_address = nl2br((string)($order_info['shipping_address'] ?? ''));

			$data['order'] = [
				'order_id' => $oid,
				'num_prints' => (int)($order_info['num_prints'] ?? 0),
				'invoice_no' => $invoice_ref,
				'date_added' => $date_added_fmt,
				'store_name' => (string)$this->config->get('config_name'),
				'store_url' => rtrim((string)$this->config->get('config_url'), '/'),
				'store_address' => nl2br((string)$store_address),
				'store_email' => (string)$store_email,
				'store_telephone' => (string)$store_telephone,
				'customer_id' => '',
				'email' => $email,
				'telephone' => (string)($order_info['shipping_phone'] ?? $order_info['payment_phone'] ?? ''),
				'shipping_address' => $shipping_address,
				'shipping_method' => ['name' => $labels['shipping']],
				'payment_address' => $payment_address,
				'payment_method' => ['name' => $labels['payment']],
				'product' => $product_data,
				'voucher' => '',
				'total' => $total_data,
				'comment' => '',
			];

			$pdf->page_title = "Tax Invoice";
			$pdf->AddPage();
			$this->drawInvoiceHeader($pdf, $data);
			$this->drawInvoiceTableHeader($pdf);

			$fill = 0;
			foreach ($product_data as $product) {
				if (($pdf->GetY() + 20) > 270) {
					$pdf->AddPage();
					$this->drawInvoiceHeader($pdf, $data, false);
					$this->drawInvoiceTableHeader($pdf);
				}
				$content = $product['name'];
				if (isset($product['option']) && sizeof($product['option']) > 0) {
					$content .= '<br>';
					$tmp_cont = [];
					foreach ($product['option'] as $option) {
						$tmp_cont[] = '<small><b>' . $this->ensureString($option['name']) . '</b>: ' . $this->ensureString($option['value']) . '</small>';
					}
					$content .= @implode('<br>', $tmp_cont);
				}
				$pdf->SetX(15);
				$start_x = $pdf->GetX();
				$top_y = $pdf->GetY();
				$pdf->writeHTMLCell(80.5, '', '', '', $this->ensureString($content), 1, 2, 0, true, 'J', false);
				$bottom_y = $pdf->GetY();
				$cell_height = $bottom_y - $top_y;
				$pdf->SetXY($start_x, $top_y);
				$pdf->SetX($pdf->GetX() + 80.5);
				$pdf->Cell(34, $cell_height, $this->ensureString($product['model']), 1, 0, 'C', 0, '', 0, false, 'T', 'C');
				$pdf->Cell(12.5, $cell_height, $this->ensureString($product['quantity']), 1, 0, 'C', 0);
				$pdf->Cell(25.5, $cell_height, $this->ensureString($product['price']), 1, 0, 'R', 0);
				$pdf->Cell(0, $cell_height, $this->ensureString($product['total']), 1, 1, 'R', 0);
				$fill = !$fill;
			}

			$pdf->Cell(0, 0, '', 'T');
			$this->drawInvoiceVouchers($data, $pdf);
			$this->drawInvoiceTotals($data, $pdf);

			$filename = $oid . '-invoice-slip.pdf';
			$output_dir = realpath(DIR_APPLICATION . 'output/');
			if (!$output_dir) {
				mkdir(DIR_APPLICATION . 'output/', 0775, true);
				$output_dir = realpath(DIR_APPLICATION . 'output/');
			}
			$pdf_file = $output_dir . DIRECTORY_SEPARATOR . $filename;
			$pdf->Output($pdf_file, 'F');

			return $pdf_file;
		}

		public function resetNumPrintsByOmnivore(string $retailer_code, int $omnivore_order_id): void {
			$retailer_code = trim($retailer_code);
			if ($retailer_code === '' || $omnivore_order_id < 1) {
				return;
			}

			$this->db->query(
				"UPDATE `" . DB_PREFIX . "omnivore_api_order` SET `num_prints` = 0 WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `omnivore_order_id` = '" . (int)$omnivore_order_id . "'"
			);
		}

		public function incrementNumPrintsByOmnivore(string $retailer_code, int $omnivore_order_id): void {
			$retailer_code = trim($retailer_code);
			if ($retailer_code === '' || $omnivore_order_id < 1) {
				return;
			}

			$this->db->query(
				"UPDATE `" . DB_PREFIX . "omnivore_api_order` SET `num_prints` = `num_prints` + 1 WHERE `retailer_code` = '" . $this->db->escape($retailer_code) . "' AND `omnivore_order_id` = '" . (int)$omnivore_order_id . "'"
			);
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

		    $this->load->model('user/user');
		    $user_info = $this->model_user_user->getUser($this->user->getId());
		    $order = $data['order'];

		    $order_no        = $this->ensureString($order['order_id'] ?? '');
		    $date_added      = $this->ensureString($order['date_added'] ?? '');
		    $payment_method  = $this->ensureString($order['payment_method']['name'] ?? '');
		    $telephone       = $this->ensureString($order['telephone'] ?? '');
		    $email           = $this->ensureString($order['email'] ?? '');
		    $customer_no     = (!empty($order['customer_id']) && $order['customer_id'] != '0') ? $this->ensureString($order['customer_id']) : 'Guest';
		    $printed_by      = $this->ensureString(($user_info['firstname'] ?? '').' '.($user_info['lastname'] ?? ''));
		    $datetime        = date("d/m/y @ H:ia");
		    $shipping_method = $this->ensureString($order['shipping_method']['name'] ?? '');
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
				    $pdf->Cell(30, 0, "Store Pickup:", 0, false, 'L');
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
		        $pdf->writeHTMLCell(90, '', 15, $pdf->GetY(), $payment_address, 0, 1, 0, true, 'L', true);
		        $post_pmt_y = $pdf->GetY();

		        //Shipping Details
		        $pdf->SetY(110, $block_y);
		        $pdf->Ln();
		        $pdf->SetFont('helvetica', 'B', 12);
		        $pdf->SetXY(110, $block_y);
		        $pdf->Cell(0, 14, "Shipping Details", 0, true, 'L');
		        $pdf->SetFont('helvetica', '', 10);
		        $pdf->SetX(110);
		        $pdf->writeHTMLCell(90, '', 110, $pdf->GetY(), $shipping_address, 0, 1, 0, true, 'L', true);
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
				UPDATE `".DB_PREFIX."omnivore_api_order` SET num_prints = num_prints + 1
				WHERE retailer_order_id = " . (int)$order_id . "
			");
		}

		public function ResetNumPrints($order_id) {
			$this->db->query("
				UPDATE `".DB_PREFIX."omnivore_api_order` SET num_prints = 0
				WHERE retailer_order_id = " . (int)$order_id . "
			");
		}

		public function updateStatusToInvoiced(int $order_id): void {
		    $invoiced_status_id = 18; // Invoiced

		    // Update main order record
		    $this->db->query("UPDATE `" . DB_PREFIX . "omnivore_api_order` 
		                      SET order_status_id = '" . (int)$invoiced_status_id . "',
		                          date_modified = NOW()
		                      WHERE retailer_order_id = '" . (int)$order_id . "'");


		    $this->addHistoryThruAPI($order_id, $invoiced_status_id, 0, 'Order Invoices & Picking Slips Generated', $this->user->getId());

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
				FROM `" . DB_PREFIX . "omnivore_api_order`
				WHERE retailer_order_id = " . (int)$order_id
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
				FROM `" . DB_PREFIX . "omnivore_api_order` o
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

			// Update order status to 30 (Out of Stock)
			$this->db->query("
				UPDATE `" . DB_PREFIX . "omnivore_api_order`
				SET order_status_id = 21
				WHERE retailer_order_id = " . (int)$order_id
			);

			// Log history (safe cast)
			$this->addHistoryThruAPI($order_id, 21, 0, 'Order marked as out of stock', $this->user->getId());


			return [
				'success' => true,
				'message' => 'Order marked as out of stock'
			];
		}

		public function markProcessed(int $order_id): array {
			$order_id = (int)$order_id;

			$q = $this->db->query("SELECT retailer_order_id FROM `" . DB_PREFIX . "omnivore_api_order` WHERE retailer_order_id = " . (int)$order_id);
			if (!$q->num_rows) {
				return ['success' => false, 'message' => "Order <b>{$order_id}</b> could not be found."];
			}

			$q = $this->db->query("
				SELECT o.order_status_id, s.name
				FROM `" . DB_PREFIX . "omnivore_api_order` o
				LEFT JOIN `" . DB_PREFIX . "order_status` s ON o.order_status_id = s.order_status_id
				WHERE o.order_id = " . $order_id
			);
			if (!$q->num_rows) {
				return ['success' => false, 'message' => "Order <b>{$order_id}</b> has no valid status."];
			}

			$order_status_id = (int)$q->row['order_status_id'];
			$order_status_name = $q->row['name'];

			$blocked = [5,7,9, 15, 35,26,27,32];
			if (in_array($order_status_id, $blocked)) {
				return ['success' => false, 'message' => "This order is currently in <b>{$order_status_name}</b> and cannot be marked Processed."];
			}

			$this->db->query("
				UPDATE `" . DB_PREFIX . "omnivore_api_order`
				SET order_status_id = 15
				WHERE retailer_order_id = " . (int)$order_id
			);


			//$this->addHistoryThruAPI($order_id, 15, 0, 'Order marked as processed', $this->user->getId());

			return ['success' => true, 'message' => "Order <b>{$order_id}</b> has been marked as <b>Processed</b>."];
		}


		public function addHistoryThruAPI($order_id, $order_status_id, $notify, $comment, $user_id){
			$this->db->query("INSERT INTO `" . DB_PREFIX . "order_history` (order_id, order_status_id, notify, comment, date_added, user_id) VALUES (" .$order_id .", ". $order_status_id .", ". $notify .", '". $comment ."', NOW(), '". $user_id ."')");
		}



	  	

	}
?>
