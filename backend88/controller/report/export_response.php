<?php
namespace Opencart\Admin\Controller\Report;

use Opencart\System\Library\Response;

/**
 * UTF-8 CSV download with BOM for Excel compatibility.
 */
final class ExportResponse {
	/**
	 * @param Response $response
	 * @param string   $filePrefix Alphanumeric base name fragment (sanitized).
	 * @param array<int, string|int|float> $header
	 * @param array<int, array<int|string, string|int|float>> $rows
	 *
	 * @return void
	 */
	public static function csv(Response $response, string $filePrefix, array $header, array $rows): void {
		$output = fopen('php://temp', 'r+b');

		fputs($output, "\xEF\xBB\xBF");
		fputcsv($output, $header);

		foreach ($rows as $row) {
			fputcsv($output, $row);
		}

		rewind($output);
		$body = stream_get_contents($output);
		fclose($output);

		$safe = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $filePrefix);

		if ($safe === '') {
			$safe = 'report';
		}

		$filename = $safe . '_' . date('Y-m-d_His') . '.csv';

		$response->addHeader('Content-Type: text/csv; charset=UTF-8');
		$response->addHeader('Content-Disposition: attachment; filename="' . $filename . '"');
		$response->setOutput($body);
	}
}
