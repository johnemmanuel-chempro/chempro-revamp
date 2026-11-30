<?php
namespace Opencart\System\Library;

/**
 * Split a website international order into Shippit parcels.
 *
 * Each product keeps the length, width, and height stored on it.
 * Length lines up with the box length, width with the box width, and
 * height with the box height. The gaps left by that grid stay empty
 * for packaging.
 */
class ShippitInternationalSplit {
	public const BOX_LENGTH_CM = 46.0;
	public const BOX_WIDTH_CM = 35.0;
	public const BOX_HEIGHT_CM = 23.5;
	public const BOX_VOLUME_CM3 = 37835.0;
	public const MAX_WEIGHT_KG = 20.0;
	public const BLOCK_MARKER = 'International shipment was not sent to Shippit.';
	public const READY_MARKER = 'Shippit parcel ready:';

	private static ?float $lengthCm = null;
	private static ?float $widthCm = null;
	private static ?float $heightCm = null;
	private static ?float $maxWeightKg = null;

	public static function applyConfig(object $config): void {
		self::$lengthCm = self::positiveSetting($config->get('config_international_box_length'), self::BOX_LENGTH_CM);
		self::$widthCm = self::positiveSetting($config->get('config_international_box_width'), self::BOX_WIDTH_CM);
		self::$heightCm = self::positiveSetting($config->get('config_international_box_height'), self::BOX_HEIGHT_CM);
		self::$maxWeightKg = self::positiveSetting($config->get('config_international_box_weight'), self::MAX_WEIGHT_KG);
	}

	public static function isInternationalCode(string $shippingCode): bool {
		return in_array($shippingCode, [
			'shippit.EparcelInternational0',
			'shippit.EparcelInternationalExpress0',
		], true);
	}

	public static function toKilograms(float $weight, int $unit): float {
		switch ($unit) {
			case 5:
				return $weight * 0.453592;
			case 6:
				return $weight * 0.0283495;
			case 2:
				return $weight * 0.001;
			case 1:
			default:
				return $weight;
		}
	}

	public static function toCentimetres(float $length, int $unit): float {
		switch ($unit) {
			case 2:
				return $length * 0.1;
			case 3:
				return $length * 2.54;
			case 1:
			default:
				return $length;
		}
	}

	public static function cubicCentimetres(float $length, float $width, float $height): float {
		return round($length * $width * $height, 2);
	}

	public static function cubicMetres(float $length, float $width, float $height): float {
		return round(self::cubicCentimetres($length, $width, $height) / 1000000, 6);
	}

	private static function positiveSetting(mixed $value, float $fallback): float {
		if ($value === null || $value === '' || !is_numeric($value) || (float)$value <= 0) {
			return $fallback;
		}

		return (float)$value;
	}

	private static function boxLength(): float {
		return self::$lengthCm ?? self::BOX_LENGTH_CM;
	}

	private static function boxWidth(): float {
		return self::$widthCm ?? self::BOX_WIDTH_CM;
	}

	private static function boxHeight(): float {
		return self::$heightCm ?? self::BOX_HEIGHT_CM;
	}

	private static function maxWeight(): float {
		return self::$maxWeightKg ?? self::MAX_WEIGHT_KG;
	}

	private static function boxVolumeCm3(): float {
		return round(self::boxLength() * self::boxWidth() * self::boxHeight(), 2);
	}

	private static function boxLabel(): string {
		return self::formatNumber(self::boxLength()) . ' x ' . self::formatNumber(self::boxWidth()) . ' x ' . self::formatNumber(self::boxHeight()) . ' cm';
	}

	private static function boxVolumeLabel(): string {
		return self::formatNumber(round(self::boxVolumeCm3() / 1000000, 6)) . ' m3';
	}

	public static function suffixForIndex(int $index): string {
		$n = $index + 1;
		$suffix = '';

		while ($n > 0) {
			$n--;
			$suffix = chr(65 + ($n % 26)) . $suffix;
			$n = intdiv($n, 26);
		}

		return $suffix;
	}

	public static function suffixRank(string $reference): int {
		if (!preg_match('/-([A-Z]+)$/', strtoupper($reference), $matches)) {
			return -1;
		}

		$rank = 0;
		$suffix = $matches[1];
		$length = strlen($suffix);

		for ($i = 0; $i < $length; $i++) {
			$rank = ($rank * 26) + (ord($suffix[$i]) - 64);
		}

		return $rank;
	}

	/**
	 * @param array<int, array<string, mixed>> $lines
	 *
	 * @return array{ok: bool, message: string, split: bool, parcels: array<int, array<string, mixed>>}
	 */
	public static function plan(int $orderId, array $lines): array {
		$units = [];

		foreach ($lines as $line) {
			$quantity = (int)($line['quantity'] ?? 0);
			if ($quantity < 1) {
				continue;
			}

			$title = trim((string)($line['title'] ?? ''));
			if ($title === '') {
				$title = 'Product';
			}

			if ($quantity > 2000) {
				return self::blocked($title . ' has a quantity that is too large to split automatically.');
			}

			$weight = round((float)($line['weight_kg'] ?? 0), 3);
			$length = round((float)($line['length_cm'] ?? 0), 2);
			$width = round((float)($line['width_cm'] ?? 0), 2);
			$height = round((float)($line['height_cm'] ?? 0), 2);

			if ($length <= 0 || $width <= 0 || $height <= 0) {
				return self::blocked($title . ' has no length, width, or height, so the parcel cannot be calculated.');
			}

			if (!self::fitsInBox($length, $width, $height)) {
				return self::blocked($title . ' does not fit in the ' . self::boxLabel() . ' box, so it cannot be split.');
			}

			$volume = self::cubicCentimetres($length, $width, $height);
			if ($volume > self::boxVolumeCm3()) {
				return self::blocked($title . ' is ' . self::formatNumber(self::cubicMetres($length, $width, $height)) . ' m3, which is over ' . self::boxVolumeLabel() . ', so it cannot be split.');
			}

			if ($weight > self::maxWeight()) {
				return self::blocked($title . ' weighs ' . self::formatNumber($weight) . ' kg, which is over ' . self::formatNumber(self::maxWeight()) . ' kg, so it cannot be split.');
			}

			$product = is_array($line['product'] ?? null) ? $line['product'] : [];
			$product['quantity'] = 1;
			$product['packed'] = 1;

			for ($i = 0; $i < $quantity; $i++) {
				$units[] = [
					'weight'  => $weight,
					'length'  => $length,
					'width'   => $width,
					'height'  => $height,
					'volume'  => $volume,
					'product' => $product,
				];
			}
		}

		if ($units === []) {
			return ['ok' => true, 'message' => '', 'split' => false, 'parcels' => []];
		}

		$bins = self::packUnits($units);

		foreach ($bins as $bin) {
			if (!self::unitsFitInBox($bin['units'])) {
				return self::blocked('A parcel is over the ' . self::boxLabel() . ' box, so it cannot be sent.');
			}
		}

		$parcels = [];

		foreach ($bins as $index => $bin) {
			$suffix = self::suffixForIndex($index);
			$products = [];
			$dangerousCode = null;
			$dangerousText = null;
			$dangerousClass = null;

			foreach ($bin['units'] as $unit) {
				$product = $unit['product'];
				$key = (string)($product['product_line_id'] ?? '') . '|' . (string)($product['sku'] ?? '') . '|' . (string)($product['title'] ?? '');

				if (!isset($products[$key])) {
					$products[$key] = $product;
					$products[$key]['quantity'] = 0;
					$products[$key]['packed'] = 0;
				}

				$products[$key]['quantity'] += 1;
				$products[$key]['packed'] += 1;

				if ($dangerousCode === null && !empty($product['dangerous_goods_code'])) {
					$dangerousCode = (string)$product['dangerous_goods_code'];
					$dangerousText = (string)($product['dangerous_goods_text'] ?? '');
					$dangerousClass = (string)($product['dangerous_goods_class'] ?? $dangerousCode);
				}
			}

			$parcels[] = [
				'suffix'                 => $suffix,
				'reference'              => $orderId . '-' . $suffix,
				'weight_kg'              => round((float)$bin['weight'], 3),
				'length_cm'              => self::boxLength(),
				'width_cm'               => self::boxWidth(),
				'height_cm'              => self::boxHeight(),
				'volume_cm3'             => round((float)$bin['volume'], 2),
				'volume_m3'              => round(((float)$bin['volume']) / 1000000, 6),
				'products'               => array_values($products),
				'dangerous_goods_code'   => $dangerousCode,
				'dangerous_goods_text'   => $dangerousText,
				'dangerous_goods_class'  => $dangerousClass,
			];
		}

		return [
			'ok'      => true,
			'message' => '',
			'split'   => count($parcels) > 1,
			'parcels' => $parcels,
		];
	}

	/**
	 * Pack each product into as few boxes as the limits allow, then combine the leftovers.
	 * A full box stays closed unless moving one piece out of it reduces the number of boxes.
	 *
	 * @param array<int, array<string, mixed>> $units
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function packUnits(array $units): array {
		$groups = [];
		$groupOrder = [];

		foreach ($units as $unit) {
			$product = is_array($unit['product'] ?? null) ? $unit['product'] : [];
			$key = (string)($product['product_line_id'] ?? '') . '|' . (string)($product['sku'] ?? '') . '|' . (string)($product['title'] ?? '');

			if (!isset($groups[$key])) {
				$groups[$key] = [];
				$groupOrder[] = $key;
			}

			$groups[$key][] = $unit;
		}

		$anchors = [];
		$loose = [];

		foreach ($groupOrder as $key) {
			$items = $groups[$key];
			$max = self::maxIdenticalUnits($items[0]);
			$count = count($items);

			for ($offset = 0; $offset < $count; $offset += $max) {
				$take = min($max, $count - $offset);
				$slice = array_slice($items, $offset, $take);

				if ($take === $max) {
					$anchors[] = self::binFromUnits($slice);
					continue;
				}

				foreach ($slice as $unit) {
					$loose[] = $unit;
				}
			}
		}

		return self::relaxFullBoxes($anchors, $loose);
	}

	/**
	 * Place leftovers into full boxes, then into shared boxes.
	 *
	 * @param array<int, array<string, mixed>> $anchors
	 * @param array<int, array<string, mixed>> $loose
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function placeLoose(array $anchors, array $loose): array {
		$bins = [];

		foreach ($anchors as $anchor) {
			$bins[] = self::binFromUnits($anchor['units']);
		}

		usort($loose, static function (array $a, array $b): int {
			$volume = ($b['volume'] <=> $a['volume']);
			if ($volume !== 0) {
				return $volume;
			}

			return ($b['weight'] <=> $a['weight']);
		});

		$stillLoose = [];

		foreach ($loose as $unit) {
			if (!self::tryPlace($bins, $unit)) {
				$stillLoose[] = $unit;
			}
		}

		$shared = [];

		foreach ($stillLoose as $unit) {
			if (!self::tryPlace($shared, $unit)) {
				$shared[] = self::binFromUnits([$unit]);
			}
		}

		return self::mergeBins(array_merge($bins, $shared));
	}

	/**
	 * Move one piece out of a full single-product box when that reduces the box count.
	 *
	 * @param array<int, array<string, mixed>> $anchors
	 * @param array<int, array<string, mixed>> $loose
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function relaxFullBoxes(array $anchors, array $loose): array {
		$best = self::placeLoose($anchors, $loose);
		$guard = 0;
		$limit = max(1, count($loose));

		foreach ($anchors as $anchor) {
			$limit += count($anchor['units']);
		}

		while ($guard < $limit) {
			$guard++;
			$changed = false;

			foreach ($anchors as $index => $anchor) {
				$units = $anchor['units'];
				if (count($units) < 2 || !self::sameProduct($units)) {
					continue;
				}

				$peeled = array_pop($units);
				$tryAnchors = $anchors;
				$tryAnchors[$index] = self::binFromUnits($units);
				if (!self::binWithinLimits($tryAnchors[$index])) {
					continue;
				}

				$tryLoose = $loose;
				$tryLoose[] = $peeled;
				$candidate = self::placeLoose($tryAnchors, $tryLoose);

				if (count($candidate) < count($best) && self::binsWithinLimits($candidate)) {
					$anchors = $tryAnchors;
					$loose = $tryLoose;
					$best = $candidate;
					$changed = true;
					break;
				}
			}

			if (!$changed) {
				break;
			}
		}

		return $best;
	}

	/**
	 * @param array<int, array<string, mixed>> $units
	 */
	private static function sameProduct(array $units): bool {
		$key = null;

		foreach ($units as $unit) {
			$product = is_array($unit['product'] ?? null) ? $unit['product'] : [];
			$next = (string)($product['product_line_id'] ?? '') . '|' . (string)($product['sku'] ?? '') . '|' . (string)($product['title'] ?? '');

			if ($key === null) {
				$key = $next;
				continue;
			}

			if ($key !== $next) {
				return false;
			}
		}

		return $key !== null;
	}

	/**
	 * @param array<string, mixed> $bin
	 */
	private static function binWithinLimits(array $bin): bool {
		$units = $bin['units'] ?? [];

		return is_array($units) && self::unitsFitInBox($units);
	}

	/**
	 * @param array<int, array<string, mixed>> $bins
	 */
	private static function binsWithinLimits(array $bins): bool {
		foreach ($bins as $bin) {
			if (!self::binWithinLimits($bin)) {
				return false;
			}
		}

		return $bins !== [];
	}

	/**
	 * Largest number of identical pieces that stay within 20 kg and still
	 * tile in the product's stored orientation.
	 *
	 * @param array<string, mixed> $unit
	 */
	private static function maxIdenticalUnits(array $unit): int {
		$weight = (float)($unit['weight'] ?? 0);
		$byWeight = 2000;

		if ($weight > 0) {
			$byWeight = (int)floor((self::maxWeight() + 0.0000001) / $weight);
		}

		$byPack = self::maxGridCount(
			(float)($unit['length'] ?? 0),
			(float)($unit['width'] ?? 0),
			(float)($unit['height'] ?? 0)
		);

		if ($byPack < 1) {
			$byPack = 1;
		}

		$count = min($byWeight, $byPack, 2000);

		return $count < 1 ? 1 : $count;
	}

	/**
	 * Copies that fit with length along the box length, width along the box
	 * width, and height along the box height. The leftover space stays empty
	 * for packaging.
	 */
	private static function maxGridCount(float $length, float $width, float $height): int {
		$best = 0;

		foreach (self::orientations($length, $width, $height) as $orientation) {
			$count = self::sideCount(self::boxLength(), $orientation[0])
				* self::sideCount(self::boxWidth(), $orientation[1])
				* self::sideCount(self::boxHeight(), $orientation[2]);

			if ($count > $best) {
				$best = $count;
			}
		}

		return $best;
	}

	private static function sideCount(float $box, float $side): int {
		if ($side <= 0.0 || $side > $box + 0.001) {
			return 0;
		}

		return (int)floor(($box + 0.001) / $side);
	}

	/**
	 * Stored length, width, and height, in that order, when each side fits the matching box side.
	 *
	 * @return array<int, array{0: float, 1: float, 2: float}>
	 */
	private static function orientations(float $length, float $width, float $height): array {
		$orientation = [round($length, 2), round($width, 2), round($height, 2)];

		if ($orientation[0] <= self::boxLength() + 0.001
			&& $orientation[1] <= self::boxWidth() + 0.001
			&& $orientation[2] <= self::boxHeight() + 0.001) {
			return [$orientation];
		}

		return [];
	}

	/**
	 * @param array<string, mixed> $unit
	 */
	private static function sizeKey(array $unit): string {
		return round((float)($unit['length'] ?? 0), 2)
			. 'x' . round((float)($unit['width'] ?? 0), 2)
			. 'x' . round((float)($unit['height'] ?? 0), 2);
	}

	/**
	 * True when the pieces can sit in the box without overlap or going over 20 kg.
	 * Identical pieces are limited to the row, column, and layer count.
	 *
	 * @param array<int, array<string, mixed>> $units
	 */
	private static function unitsFitInBox(array $units): bool {
		if ($units === []) {
			return true;
		}

		$weight = 0.0;
		$bySize = [];

		foreach ($units as $unit) {
			if (!is_array($unit)) {
				return false;
			}

			$weight += (float)($unit['weight'] ?? 0);
			$bySize[self::sizeKey($unit)][] = $unit;
		}

		if (round($weight, 3) > self::maxWeight() + 0.0000001) {
			return false;
		}

		foreach ($bySize as $group) {
			$sample = $group[0];
			$limit = self::maxGridCount(
				(float)($sample['length'] ?? 0),
				(float)($sample['width'] ?? 0),
				(float)($sample['height'] ?? 0)
			);

			if (count($group) > $limit) {
				return false;
			}
		}

		if (count($bySize) === 1) {
			return true;
		}

		return self::canPackUnits($units);
	}

	/**
	 * @param array<int, array<string, mixed>> $units
	 */
	private static function canPackUnits(array $units): bool {
		$groups = [];

		foreach ($units as $unit) {
			$groups[self::sizeKey($unit)][] = $unit;
		}

		$bricks = [];

		foreach ($groups as $group) {
			$sample = $group[0];
			$shape = self::brickShape(
				(float)($sample['length'] ?? 0),
				(float)($sample['width'] ?? 0),
				(float)($sample['height'] ?? 0),
				count($group)
			);

			if ($shape === null) {
				return false;
			}

			$bricks[] = [
				'length' => $shape[0],
				'width'  => $shape[1],
				'height' => $shape[2],
				'volume' => $shape[0] * $shape[1] * $shape[2],
			];
		}

		if (self::packBoxes($bricks)) {
			return true;
		}

		$pieces = [];

		foreach ($units as $unit) {
			$pieces[] = [
				'length' => (float)($unit['length'] ?? 0),
				'width'  => (float)($unit['width'] ?? 0),
				'height' => (float)($unit['height'] ?? 0),
				'volume' => (float)($unit['volume'] ?? 0),
			];
		}

		return self::packBoxes($pieces);
	}

	/**
	 * Smallest neat block that holds this many copies in one orientation.
	 *
	 * @return array{0: float, 1: float, 2: float}|null
	 */
	private static function brickShape(float $length, float $width, float $height, int $count): ?array {
		if ($count < 1) {
			return null;
		}

		$best = null;
		$bestScore = null;

		foreach (self::orientations($length, $width, $height) as $orientation) {
			$maxX = self::sideCount(self::boxLength(), $orientation[0]);
			$maxY = self::sideCount(self::boxWidth(), $orientation[1]);
			$maxZ = self::sideCount(self::boxHeight(), $orientation[2]);

			if ($maxX < 1 || $maxY < 1 || $maxZ < 1 || ($maxX * $maxY * $maxZ) < $count) {
				continue;
			}

			$counts = self::balancedCounts($maxX, $maxY, $maxZ, $count);
			if ($counts === null) {
				continue;
			}

			$shape = [
				$counts[0] * $orientation[0],
				$counts[1] * $orientation[1],
				$counts[2] * $orientation[2],
			];
			$score = [
				$counts[0] * $counts[1] * $counts[2],
				max($shape),
				$shape[0] * $shape[1] * $shape[2],
			];

			if ($bestScore === null || $score < $bestScore) {
				$bestScore = $score;
				$best = $shape;
			}
		}

		return $best;
	}

	/**
	 * @return array{0: int, 1: int, 2: int}|null
	 */
	private static function balancedCounts(int $maxX, int $maxY, int $maxZ, int $count): ?array {
		$best = null;
		$bestScore = null;
		$xLimit = min($maxX, $count);

		for ($nx = 1; $nx <= $xLimit; $nx++) {
			if (($nx * $maxY * $maxZ) < $count) {
				continue;
			}

			$yLimit = min($maxY, (int)ceil($count / $nx));

			for ($ny = 1; $ny <= $yLimit; $ny++) {
				$nz = (int)ceil($count / ($nx * $ny));

				if ($nz > $maxZ || $nz < 1) {
					continue;
				}

				$score = [$nx * $ny * $nz, max($nx, $ny, $nz)];

				if ($bestScore === null || $score < $bestScore) {
					$bestScore = $score;
					$best = [$nx, $ny, $nz];
				}
			}
		}

		return $best;
	}

	/**
	 * @param array<int, array{length: float, width: float, height: float, volume: float}> $pieces
	 */
	private static function packBoxes(array $pieces): bool {
		if ($pieces === []) {
			return true;
		}

		$byVolume = $pieces;
		$bySide = $pieces;

		usort($byVolume, static function (array $a, array $b): int {
			return ($b['volume'] <=> $a['volume']);
		});
		usort($bySide, static function (array $a, array $b): int {
			$aSide = max((float)$a['length'], (float)$a['width'], (float)$a['height']);
			$bSide = max((float)$b['length'], (float)$b['width'], (float)$b['height']);

			return ($bSide <=> $aSide);
		});

		foreach ([$byVolume, $bySide] as $order) {
			foreach ([0, 1, 2] as $split) {
				if (self::packSequence($order, $split)) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * @param array<int, array{length: float, width: float, height: float, volume: float}> $pieces
	 */
	private static function packSequence(array $pieces, int $split): bool {
		$free = [[0.0, 0.0, 0.0, self::boxLength(), self::boxWidth(), self::boxHeight()]];

		foreach ($pieces as $piece) {
			$orientations = self::orientations((float)$piece['length'], (float)$piece['width'], (float)$piece['height']);
			$bestIndex = null;
			$bestOrient = null;
			$bestScore = null;

			foreach ($free as $index => $space) {
				foreach ($orientations as $orientation) {
					if ($orientation[0] > $space[3] + 0.001
						|| $orientation[1] > $space[4] + 0.001
						|| $orientation[2] > $space[5] + 0.001) {
						continue;
					}

					$score = [$space[2], $space[1], $space[0], $space[3] * $space[4] * $space[5]];

					if ($bestScore === null || $score < $bestScore) {
						$bestScore = $score;
						$bestIndex = $index;
						$bestOrient = $orientation;
					}
				}
			}

			if ($bestIndex === null || $bestOrient === null) {
				return false;
			}

			$space = $free[$bestIndex];
			array_splice($free, $bestIndex, 1);
			self::splitSpace($free, $space, $bestOrient, $split);
			self::pruneSpaces($free);
		}

		return true;
	}

	/**
	 * @param array<int, array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> $free
	 * @param array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float} $space
	 * @param array{0: float, 1: float, 2: float} $orientation
	 */
	private static function splitSpace(array &$free, array $space, array $orientation, int $split): void {
		$x = $space[0];
		$y = $space[1];
		$z = $space[2];
		$sl = $space[3];
		$sw = $space[4];
		$sh = $space[5];
		$il = $orientation[0];
		$iw = $orientation[1];
		$ih = $orientation[2];

		if ($split === 1) {
			self::pushSpace($free, $x, $y + $iw, $z, $sl, $sw - $iw, $sh);
			self::pushSpace($free, $x + $il, $y, $z, $sl - $il, $iw, $sh);
			self::pushSpace($free, $x, $y, $z + $ih, $il, $iw, $sh - $ih);

			return;
		}

		if ($split === 2) {
			self::pushSpace($free, $x, $y, $z + $ih, $sl, $sw, $sh - $ih);
			self::pushSpace($free, $x + $il, $y, $z, $sl - $il, $sw, $ih);
			self::pushSpace($free, $x, $y + $iw, $z, $il, $sw - $iw, $ih);

			return;
		}

		self::pushSpace($free, $x + $il, $y, $z, $sl - $il, $sw, $sh);
		self::pushSpace($free, $x, $y + $iw, $z, $il, $sw - $iw, $sh);
		self::pushSpace($free, $x, $y, $z + $ih, $il, $iw, $sh - $ih);
	}

	/**
	 * @param array<int, array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> $free
	 */
	private static function pushSpace(array &$free, float $x, float $y, float $z, float $length, float $width, float $height): void {
		if ($length <= 0.01 || $width <= 0.01 || $height <= 0.01) {
			return;
		}

		$free[] = [
			round($x, 4),
			round($y, 4),
			round($z, 4),
			round($length, 4),
			round($width, 4),
			round($height, 4),
		];
	}

	/**
	 * @param array<int, array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> $free
	 */
	private static function pruneSpaces(array &$free): void {
		$count = count($free);

		for ($i = 0; $i < $count; $i++) {
			if (!isset($free[$i])) {
				continue;
			}

			for ($j = 0; $j < $count; $j++) {
				if ($i === $j || !isset($free[$j]) || !self::spaceContains($free[$j], $free[$i])) {
					continue;
				}

				unset($free[$i]);
				break;
			}
		}

		$free = array_values($free);
	}

	/**
	 * @param array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float} $outer
	 * @param array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float} $inner
	 */
	private static function spaceContains(array $outer, array $inner): bool {
		return $inner[0] >= $outer[0] - 0.001
			&& $inner[1] >= $outer[1] - 0.001
			&& $inner[2] >= $outer[2] - 0.001
			&& ($inner[0] + $inner[3]) <= ($outer[0] + $outer[3] + 0.001)
			&& ($inner[1] + $inner[4]) <= ($outer[1] + $outer[4] + 0.001)
			&& ($inner[2] + $inner[5]) <= ($outer[2] + $outer[5] + 0.001);
	}

	/**
	 * A piece fits when its stored length, width, and height each sit on the matching box side.
	 */
	private static function fitsInBox(float $length, float $width, float $height): bool {
		return $length <= self::boxLength() + 0.001
			&& $width <= self::boxWidth() + 0.001
			&& $height <= self::boxHeight() + 0.001;
	}

	/**
	 * @param array<int, array<string, mixed>> $units
	 *
	 * @return array{units: array<int, array<string, mixed>>, weight: float, volume: float, width: float, height: float, length: float}
	 */
	private static function binFromUnits(array $units): array {
		$weight = 0.0;
		$volume = 0.0;

		foreach ($units as $unit) {
			$weight += (float)($unit['weight'] ?? 0);
			$volume += (float)($unit['volume'] ?? 0);
		}

		return [
			'units'  => array_values($units),
			'weight' => round($weight, 3),
			'volume' => round($volume, 2),
			'length' => self::boxLength(),
			'width'  => self::boxWidth(),
			'height' => self::boxHeight(),
		];
	}

	/**
	 * @param array<int, array<string, mixed>> $bins
	 * @param array<string, mixed> $unit
	 */
	private static function tryPlace(array &$bins, array $unit): bool {
		foreach ($bins as $index => $bin) {
			$units = $bin['units'];
			$units[] = $unit;

			if (!self::unitsFitInBox($units)) {
				continue;
			}

			$bins[$index] = self::binFromUnits($units);

			return true;
		}

		return false;
	}

	/**
	 * Join any two boxes that still fit under both limits.
	 *
	 * @param array<int, array<string, mixed>> $bins
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function mergeBins(array $bins): array {
		$merged = true;

		while ($merged) {
			$merged = false;
			$count = count($bins);

			for ($i = 0; $i < $count; $i++) {
				for ($j = $i + 1; $j < $count; $j++) {
					$units = array_merge($bins[$i]['units'], $bins[$j]['units']);

					if (self::unitsFitInBox($units)) {
						$bins[$i] = self::binFromUnits($units);
						array_splice($bins, $j, 1);
						$merged = true;
						break 2;
					}
				}
			}
		}

		return $bins;
	}

	/**
	 * @param array<string, mixed> $parcel
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function parcelAttributes(array $parcel): array {
		$row = [
			'qty'    => 1,
			'weight' => round((float)($parcel['weight_kg'] ?? 0), 3),
			'length' => round(((float)($parcel['length_cm'] ?? 0)) / 100, 4),
			'width'  => round(((float)($parcel['width_cm'] ?? 0)) / 100, 4),
			'depth'  => round(((float)($parcel['height_cm'] ?? 0)) / 100, 4),
		];

		if (!empty($parcel['dangerous_goods_code'])) {
			$row['dangerous_goods_code'] = (string)$parcel['dangerous_goods_code'];
			$row['dangerous_goods_text'] = (string)($parcel['dangerous_goods_text'] ?? '');
			$row['dangerous_goods_class'] = (string)($parcel['dangerous_goods_class'] ?? $parcel['dangerous_goods_code']);
		}

		return [$row];
	}

	/**
	 * @param array<int, string> $comments
	 *
	 * @return array{legacy: bool, references: array<int, string>}
	 */
	public static function parsePushComments(array $comments): array {
		$legacy = false;
		$references = [];

		foreach ($comments as $comment) {
			if (!self::isPushComment((string)$comment)) {
				continue;
			}

			$reference = self::parcelReferenceFromComment((string)$comment);
			if ($reference === '') {
				$legacy = true;
				continue;
			}

			$references[$reference] = $reference;
		}

		return [
			'legacy'     => $legacy,
			'references' => array_values($references),
		];
	}

	/**
	 * @param array{ok: bool, split: bool, parcels: array<int, array<string, mixed>>} $plan
	 * @param array{legacy: bool, references: array<int, string>} $pushed
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function pendingParcels(array $plan, array $pushed): array {
		if (empty($plan['ok']) || empty($plan['split']) || !empty($pushed['legacy'])) {
			return [];
		}

		$have = array_fill_keys($pushed['references'] ?? [], true);
		$pending = [];

		foreach ($plan['parcels'] as $parcel) {
			$reference = (string)($parcel['reference'] ?? '');
			if ($reference !== '' && !isset($have[$reference])) {
				$pending[] = $parcel;
			}
		}

		return $pending;
	}

	/**
	 * @param array<int, string> $comments
	 *
	 * @return array<int, array{reference: string, tracking_number: string}>
	 */
	public static function trackingEntriesFromComments(array $comments): array {
		$entries = [];
		$seen = [];

		foreach ($comments as $comment) {
			$comment = (string)$comment;
			if (!self::isPushComment($comment)) {
				continue;
			}

			$tracking = ShippitLabel::extractTrackingNumberFromComment($comment);
			if ($tracking === '' || isset($seen[$tracking])) {
				continue;
			}

			$seen[$tracking] = true;
			$entries[] = [
				'reference'       => self::parcelReferenceFromComment($comment),
				'tracking_number' => $tracking,
			];
		}

		usort($entries, static function (array $a, array $b): int {
			return self::suffixRank((string)$a['reference']) <=> self::suffixRank((string)$b['reference']);
		});

		return $entries;
	}

	/**
	 * @param array<int, string> $labelComments
	 * @param array<int, array{reference: string, tracking_number: string}> $entries
	 */
	public static function labelsCoverEntries(array $labelComments, array $entries): bool {
		if ($entries === []) {
			return false;
		}

		foreach ($entries as $entry) {
			$reference = (string)($entry['reference'] ?? '');
			$found = false;

			foreach ($labelComments as $comment) {
				$comment = (string)$comment;
				if (!str_contains($comment, ShippitLabel::HISTORY_MARKER)) {
					continue;
				}

				if ($reference === '' || self::parcelReferenceFromComment($comment) === $reference) {
					$found = true;
					break;
				}
			}

			if (!$found) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @param array<int, string> $comments
	 *
	 * @return array<string, array{tracking: string, courier_job: string}>
	 */
	public static function parseReadyComments(array $comments): array {
		$ready = [];

		foreach ($comments as $comment) {
			if (!preg_match('/Shippit parcel ready:\s*(\d+-[A-Z]+)\s*\|\s*tracking:([^|]*)\|\s*courier_job:([^\r\n]*)/i', (string)$comment, $matches)) {
				continue;
			}

			$reference = strtoupper($matches[1]);
			$ready[$reference] = [
				'tracking'    => trim($matches[2]),
				'courier_job' => trim($matches[3]),
			];
		}

		return $ready;
	}

	public static function parcelReferenceFromComment(string $comment): string {
		if (preg_match('/Parcel\s+(\d+-[A-Z]+)/i', $comment, $matches)) {
			return strtoupper($matches[1]);
		}

		return '';
	}

	public static function parcelReferenceFromInvoice(string $reference): string {
		$reference = strtoupper(trim($reference));
		if (preg_match('/^\d+-[A-Z]+$/', $reference)) {
			return $reference;
		}

		return '';
	}

	public static function orderIdFromRetailerReference(string $reference): int {
		$reference = trim($reference);
		if (preg_match('/^(\d+)(?:-[A-Z]+)?$/i', $reference, $matches)) {
			return (int)$matches[1];
		}

		return 0;
	}

	public static function pushComment(string $reference, string $trackingUrl, string $trackingNumber): string {
		$safeUrl = htmlspecialchars($trackingUrl, ENT_QUOTES, 'UTF-8');
		$safeNumber = htmlspecialchars($trackingNumber, ENT_QUOTES, 'UTF-8');

		return 'Order has been pushed to Shippit. Parcel ' . $reference . ' | Shippit ID:<a target="_blank" href="' . $safeUrl . '">' . $safeNumber . '</a>';
	}

	public static function blockComment(string $message): string {
		return self::BLOCK_MARKER . ' ' . trim($message);
	}

	public static function readyComment(string $reference, string $trackingNumber, string $courierJobId): string {
		$trackingNumber = str_replace(['|', "\r", "\n"], ' ', $trackingNumber);
		$courierJobId = str_replace(['|', "\r", "\n"], ' ', $courierJobId);

		return self::READY_MARKER . ' ' . $reference . ' | tracking:' . trim($trackingNumber) . ' | courier_job:' . trim($courierJobId);
	}

	public static function isPushComment(string $comment): bool {
		return str_contains($comment, 'Order has been pushed to Shippit.')
			|| str_contains($comment, 'La commande a été envoyée à Shippit.');
	}

	/**
	 * @return array{ok: bool, message: string, split: bool, parcels: array<int, array<string, mixed>>}
	 */
	private static function blocked(string $message): array {
		return [
			'ok'      => false,
			'message' => $message,
			'split'   => false,
			'parcels' => [],
		];
	}

	private static function formatNumber(float $value): string {
		$formatted = rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');

		return $formatted === '' ? '0' : $formatted;
	}
}
