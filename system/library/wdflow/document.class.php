<?php
/*
 * -----------------------------------------------------------------------------------
 * Copyright (C) Website & Internet Development - All Rights Reserved
 * Unauthorized copying of this file, via any medium is strictly prohibited
 * Proprietary and confidential
 * Written by Daniel Kirton <daniel@webdev.net.au>, September 2018
 * -----------------------------------------------------------------------------------
 */

  // Extend the TCPDF class to create custom Header and Footer
namespace Opencart\System\Library\Wdflow;

use TCPDF;

class WdFlowDoc extends TCPDF {
	public string $site_name = 'Invoice';
    public string $store_name = '';
    public string $abn = '';
    public string $page_title = '';
    public string $logo = '';
    public float|string|null $logo_w = null;
    public float|string|null $logo_h = null;
    public float|string|null $logo_x = null;
    public float|string|null $logo_y = null;

    //Page header
    public function Header() {
	    if (!empty($this->logo) && is_file($this->logo)) {
	        $ext = pathinfo($this->logo, PATHINFO_EXTENSION);
	        $logo_type = (strtolower($ext) === 'png') ? 'PNG' : 'JPG';

	        // Default safe values
	        $x = is_numeric($this->logo_x) ? (float)$this->logo_x : 15;
	        $y = is_numeric($this->logo_y) ? (float)$this->logo_y : 10;
	        $w = (is_numeric($this->logo_w) && $this->logo_w > 0) ? (float)$this->logo_w : 40;
	        $h = (is_numeric($this->logo_h) && $this->logo_h > 0) ? (float)$this->logo_h : 0;

	        $this->Image(
	            $this->logo,
	            $x,
	            $y,
	            $w,
	            $h,
	            $logo_type,
	            '',
	            'T',
	            false,
	            300,
	            '',
	            false,
	            false,
	            0,
	            false,
	            false,
	            false
	        );
	    } else {
	        if (!empty($this->logo)) {
	            error_log('[TCPDF WARNING] Invalid or missing logo image: ' . var_export($this->logo, true));
	        }
	    }

	    // Title and store info
	    $this->SetFont('helvetica', 'B', 20);
	    $this->SetXY(0, 15);
	    $title = is_scalar($this->page_title) ? $this->page_title : '';
	    $this->Cell(0, 15, strtoupper($title), 0, false, 'R', 0, '', 0, 1, 'M', 'M');
	    $this->SetFont('helvetica', '', 8);
	    $this->Cell(15, 13, $this->store_name . '  |  ABN: ' . $this->abn, 0, false, 'R');
	}


    // Page footer
    public function Footer() {
    	global $pageNum;
      	// Position at 15 mm from bottom
		$this->SetXY(15, -15);
		$this->SetFont('helvetica', 'I', 8);
		$this->Cell(0, 6, $this->store_name.'  |  ABN: '.$this->abn, 0, false, 'L', 0, '', 0, false, 'T', 'M');

		// Position at 15 mm from bottom
		$this->SetXY(185, -15);
		$this->Cell(20, 6, 'Page '.$this->getAliasNumPage().' of '.$this->getAliasNbPages(), 0, false, 'R', 0, '', 0, false, 'T', 'M');      
    }

	function safeText($text) {
		return is_scalar($text) ? (string)$text : '';
	}

	/**
	 * Drop emoji and other characters outside TCPDF's Unicode type table.
	 * Those code points (for example U+1F64F) raise "Undefined array key" while printing.
	 */
	public function stripUnsupportedChars($text): string {
		if (!is_string($text) || $text === '') {
			return is_scalar($text) ? (string)$text : '';
		}

		$cleaned = preg_replace(
			'/[\x{10000}-\x{10FFFF}\x{2600}-\x{27BF}\x{FE00}-\x{FE0F}\x{200D}\x{20E3}\x{E0020}-\x{E007F}]/u',
			'',
			$text
		);

		return ($cleaned === null) ? $text : $cleaned;
	}

	public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '', $stretch = 0, $ignore_min_height = false, $calign = 'T', $valign = 'M') {
		return parent::Cell($w, $h, $this->stripUnsupportedChars((string)$txt), $border, $ln, $align, $fill, $link, $stretch, $ignore_min_height, $calign, $valign);
	}

	public function MultiCell($w, $h, $txt, $border = 0, $align = 'J', $fill = false, $ln = 1, $x = '', $y = '', $reseth = true, $stretch = 0, $ishtml = false, $autopadding = true, $maxh = 0, $valign = 'T', $fitcell = false) {
		return parent::MultiCell($w, $h, $this->stripUnsupportedChars((string)$txt), $border, $align, $fill, $ln, $x, $y, $reseth, $stretch, $ishtml, $autopadding, $maxh, $valign, $fitcell);
	}

	public function Write($h, $txt, $link = '', $fill = false, $align = '', $ln = false, $stretch = 0, $firstline = false, $firstblock = false, $maxh = 0, $wadj = 0, $margin = '') {
		return parent::Write($h, $this->stripUnsupportedChars((string)$txt), $link, $fill, $align, $ln, $stretch, $firstline, $firstblock, $maxh, $wadj, $margin);
	}

	public function writeHTMLCell($w, $h, $x, $y, $html = '', $border = 0, $ln = 0, $fill = false, $reseth = true, $align = '', $autopadding = true) {
		return parent::writeHTMLCell($w, $h, $x, $y, $this->stripUnsupportedChars((string)$html), $border, $ln, $fill, $reseth, $align, $autopadding);
	}
}
?>