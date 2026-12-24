<?php

function tpe_load_config()
{
	static $config = null;
	if ($config !== null) {
		return $config;
	}

	$configPath = __DIR__ . '/../config/tamil_panchang_extension.json';
	$configJson = file_get_contents($configPath);
	if ($configJson === false) {
		throw new RuntimeException('Unable to read Tamil Panchang extension configuration.');
	}

	$config = json_decode($configJson, true);
	if (!is_array($config) || json_last_error() !== JSON_ERROR_NONE) {
		throw new RuntimeException('Tamil Panchang extension configuration is invalid JSON.');
	}

	return $config;
}

function tpe_get_festival_icon_key($code, $name = '')
{
	$codeMap = array(
		'VINAYAKA_CHATURTHI' => 'ganesha',
		'SANKATAHARA_CHATURTHI' => 'ganesha',
		'SASHTI' => 'vel',
		'SOORASAMHARAM' => 'vel',
		'THAI_POOSAM' => 'vel',
		'AADI_KRITHIGAI' => 'vel',
		'VAIKASI_VISAKAM' => 'vel',
		'PANGUNI_UTHIRAM' => 'vel',
		'PRADOSHAM' => 'trishul',
		'MAHA_SHIVARATRI' => 'trishul',
		'SIVARATHIRI_MONTHLY' => 'trishul',
		'ARUDRA_DARSHAN' => 'trishul',
		'AMAVASAI' => 'newmoon',
		'AADI_AMAVASAI' => 'newmoon',
		'THAI_AMAVASAI' => 'newmoon',
		'MAHALAYA_AMAVASAI' => 'newmoon',
		'POURNAMI' => 'fullmoon',
		'CHITRA_POURNAMI' => 'fullmoon',
		'KARTHIGAI_DEEPAM' => 'lamp',
		'NARAKA_CHATURDASHI' => 'lamp',
		'EKADASI' => 'lotus',
		'VAIKUNTA_EKADASI' => 'lotus',
		'LAKSHMI_PUJA' => 'lotus',
		'SARASWATHI_POOJA' => 'lotus',
		'GOKULASHTAMI' => 'feather',
		'SRI_JAYANTHI' => 'feather',
		'TAMIL_NEW_YEAR' => 'sun',
		'VAIKASI_PIRAPPU' => 'sun',
		'AANI_PIRAPPU' => 'sun',
		'AADI_PIRAPPU' => 'sun',
		'DAKSHINAYANA_PUNYAKALAM' => 'sun',
		'AAVANI_PIRAPPU' => 'sun',
		'PURATTASI_PIRAPPU' => 'sun',
		'AIPPASI_PIRAPPU' => 'sun',
		'KARTHIGAI_PIRAPPU' => 'sun',
		'MARGAZHI_PIRAPPU' => 'sun',
		'UTTARAYANA_PUNYAKALAM' => 'sun',
		'MAASI_PIRAPPU' => 'sun',
		'PANGUNI_PIRAPPU' => 'sun',
		'THAI_PONGAL' => 'pongal',
		'MATTU_PONGAL' => 'pongal',
		'KAANUM_PONGAL' => 'pongal',
		'SRI_RAMA_NAVAMI' => 'bow',
		'HANUMAN_JAYANTHI' => 'gada',
		'NAVARATRI_START' => 'kalasam',
		'VIJAYADASAMI' => 'kalasam',
		'VARALAKSHMI_VIRATHAM' => 'kalasam'
	);
	$code = strtoupper((string)$code);
	if (isset($codeMap[$code])) {
		return $codeMap[$code];
	}

	$identity = strtolower($code . ' ' . (string)$name);
	$nameMap = array(
		'ganesha' => array('vinayaka', 'sankatahara', 'விநாயகர்', 'சங்கடஹர'),
		'vel' => array('sashti', 'soorasamharam', 'thai poosam', 'aadi krithigai', 'vaikasi visakam', 'panguni uthiram', 'சஷ்டி', 'சூரசம்ஹாரம்', 'தைப்பூசம்', 'ஆடி கிருத்திகை', 'வைகாசி விசாகம்', 'பங்குனி உத்திரம்'),
		'trishul' => array('pradosham', 'shivaratri', 'sivarathiri', 'பிரதோஷம்', 'சிவராத்திரி'),
		'newmoon' => array('amavasai', 'அமாவாசை'),
		'fullmoon' => array('pournami', 'பௌர்ணமி'),
		'lamp' => array('deepavali', 'deepam', 'தீபாவளி', 'தீபம்'),
		'lotus' => array('ekadasi', 'lakshmi pooja', 'saraswathi pooja', 'pooja', 'ஏகாதசி', 'லட்சுமி பூஜை', 'சரஸ்வதி பூஜை'),
		'feather' => array('gokulashtami', 'sri jayanthi', 'கோகுலாஷ்டமி', 'ஸ்ரீ ஜெயந்தி'),
		'pongal' => array('pongal', 'பொங்கல்'),
		'sun' => array('tamil new year', 'pirappu', 'sankranti', 'புத்தாண்டு', 'பிறப்பு', 'சங்கராந்தி'),
		'bow' => array('ram navami', 'ராம நவமி'),
		'gada' => array('hanuman jayanthi', 'அனுமன் ஜெயந்தி'),
		'kalasam' => array('navaratri', 'varalakshmi', 'நவராத்திரி', 'வரலக்ஷ்மி')
	);
	foreach ($nameMap as $iconKey => $keywords) {
		foreach ($keywords as $keyword) {
			if (strpos($identity, $keyword) !== false) {
				return $iconKey;
			}
		}
	}

	return 'star';
}

function tpe_apply_festival_icon_key_overrides($connection, $festivals)
{
	if (!($connection instanceof mysqli) || !$festivals) {
		return $festivals;
	}

	$columnResult = $connection->query(
		"SELECT COUNT(*) AS column_count FROM information_schema.columns "
		. "WHERE table_schema=DATABASE() AND table_name='festival_rules' AND column_name='icon_key'"
	);
	if ($columnResult === false) {
		throw new RuntimeException('Unable to check festival icon key schema.');
	}
	$columnRow = $columnResult->fetch_assoc();
	$columnResult->close();
	if (!$columnRow || (int)$columnRow['column_count'] === 0) {
		return $festivals;
	}

	$codes = array();
	foreach ($festivals as $festival) {
		$code = isset($festival['code']) ? (string)$festival['code'] : '';
		if ($code !== '' && preg_match('/^[A-Z0-9_]+$/', $code)) {
			$codes[$code] = "'" . $connection->real_escape_string($code) . "'";
		}
	}
	if (!$codes) {
		return $festivals;
	}

	$result = $connection->query(
		'SELECT code, icon_key FROM festival_rules WHERE active=1 AND code IN (' . implode(',', $codes) . ')'
	);
	if ($result === false) {
		throw new RuntimeException('Unable to load festival icon key overrides.');
	}
	$iconKeys = array();
	while ($row = $result->fetch_assoc()) {
		if (isset($row['icon_key']) && $row['icon_key'] !== '') {
			$iconKeys[$row['code']] = $row['icon_key'];
		}
	}
	$result->close();

	foreach ($festivals as &$festival) {
		if (isset($festival['code'], $iconKeys[$festival['code']])) {
			$festival['icon_key'] = $iconKeys[$festival['code']];
		}
	}
	unset($festival);

	return $festivals;
}

function tpe_get_observance_importance($config, $type, $identifier, $locale)
{
	$key = $type . ':' . $identifier;
	if (!isset($config['observance_importance'][$key][$locale])) {
		throw new RuntimeException('Tamil Panchang extension is missing a localized observance description: ' . $key);
	}

	return $config['observance_importance'][$key][$locale];
}

function tpe_period_range($startTimestamp, $endTimestamp, $timezone, $label)
{
	$start = (new DateTimeImmutable('@' . (int)$startTimestamp))->setTimezone($timezone);
	$end = (new DateTimeImmutable('@' . (int)$endTimestamp))->setTimezone($timezone);

	return array(
		'label' => $label,
		'start' => $start->format('Y-m-d\TH:i:sP'),
		'end' => $end->format('Y-m-d\TH:i:sP'),
		'start_date' => $start->format('Y-m-d'),
		'end_date' => $end->format('Y-m-d'),
		'start_display' => $start->format('g:i A'),
		'end_display' => $end->format('g:i A'),
		'display' => $start->format('g:i A') . ' - ' . $end->format('g:i A')
	);
}

function tpe_calculate_segments($startTimestamp, $endTimestamp, $divisor, $segmentNumbers, $timezone, $label)
{
	if ($divisor < 1 || $startTimestamp >= $endTimestamp) {
		throw new InvalidArgumentException('Cannot calculate a Panchang period from invalid boundaries.');
	}

	$segmentLength = ($endTimestamp - $startTimestamp) / $divisor;
	$periods = array();
	foreach ($segmentNumbers as $segmentNumber) {
		if (!is_int($segmentNumber) || $segmentNumber < 1 || $segmentNumber > $divisor) {
			throw new RuntimeException('Tamil Panchang extension configuration contains an invalid segment.');
		}

		$periodStart = $startTimestamp + (($segmentNumber - 1) * $segmentLength);
		$periodEnd = $startTimestamp + ($segmentNumber * $segmentLength);
		$periods[] = tpe_period_range($periodStart, $periodEnd, $timezone, $label);
	}

	return $periods;
}

function tpe_format_periods($periods)
{
	$labels = array();
	foreach ($periods as $period) {
		$labels[] = $period['display'];
	}

	return implode(', ', $labels);
}

function tpe_tamil_calendar_data($date, $tamilDate, $config, $locale)
{
	$calendar = array(
		'tamil_year' => '',
		'tamil_year_index' => null,
		'tamil_month' => '',
		'tamil_month_index' => null,
		'tamil_day' => null,
		'thiruvalluvar_year' => null
	);
	if (!preg_match('/^\s*([^,]+),\s*(\S+)\s+([0-9]+)\s*$/u', $tamilDate, $matches)) {
		return $calendar;
	}

	$monthName = trim($matches[2]);
	$tamilDay = (int)$matches[3];
	$monthIndex = null;
	foreach ($config['tamil_months'] as $month) {
		if ($month['name_ta'] === $monthName) {
			$monthIndex = (int)$month['idx'];
			$monthName = $locale === 'en' ? $month['name_en'] : $month['name_ta'];
			break;
		}
	}
	if ($monthIndex === null) {
		return $calendar;
	}

	$dateTime = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
	if (!$dateTime) {
		throw new InvalidArgumentException('Enter a valid Panchang date.');
	}

	$gregorianYear = (int)$dateTime->format('Y');
	$gregorianMonth = (int)$dateTime->format('n');
	$tamilYearStart = $gregorianYear;
	if ($monthIndex >= 10 || ($monthIndex === 9 && $gregorianMonth === 1)) {
		$tamilYearStart--;
	}
	$yearIndex = ((($tamilYearStart - 1987) % 60) + 60) % 60 + 1;
	$yearEntry = $config['tamil_years'][$yearIndex - 1];
	$thiruvalluvarYear = $gregorianYear + 31;
	if ($monthIndex === 9 && $gregorianMonth === 1) {
		$thiruvalluvarYear--;
	}

	return array(
		'tamil_year' => $locale === 'en' ? $yearEntry['name_en'] : $yearEntry['name_ta'],
		'tamil_year_index' => $yearIndex,
		'tamil_month' => $monthName,
		'tamil_month_index' => $monthIndex,
		'tamil_day' => $tamilDay,
		'thiruvalluvar_year' => $thiruvalluvarYear
	);
}

function tpe_get_solar_festivals($monthIndex, $day, $config, $locale)
{
	$festivals = array();
	foreach ($config['solar_festivals'] as $festival) {
		if ((int)$festival['month_idx'] === (int)$monthIndex && (int)$festival['day'] === (int)$day) {
			$festivals[] = $locale === 'en' ? $festival['name_en'] : $festival['name_ta'];
		}
	}

	return $festivals;
}

function tpe_get_month_solar_festivals($date, $config, $locale, $gregorianMonthNames, $tamilMonthStarts)
{
	$dateTime = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
	if (!$dateTime) {
		throw new InvalidArgumentException('Enter a valid Panchang date.');
	}

	$monthFestivals = array();
	foreach ($tamilMonthStarts as $monthIndex => $monthStartDate) {
		$monthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $monthStartDate);
		if (!$monthStart) {
			throw new RuntimeException('Tamil month start date is invalid.');
		}

		foreach ($config['solar_festivals'] as $festival) {
			if ((int)$festival['month_idx'] !== (int)$monthIndex) {
				continue;
			}

			$festivalDay = (int)$festival['day'];
			$festivalDate = $monthStart->modify(($festivalDay - 1) . ' days');
			if ($festivalDate->format('Y-m') !== $dateTime->format('Y-m')) {
				continue;
			}

			$gregorianMonth = (int)$festivalDate->format('n');
			if (isset($gregorianMonthNames[$gregorianMonth])) {
				$dateDisplay = $festivalDate->format('j') . ' ' . $gregorianMonthNames[$gregorianMonth] . ' ' . $festivalDate->format('Y');
			} else {
				$dateDisplay = $locale === 'en' ? $festivalDate->format('j M') : $festivalDate->format('Y-m-d');
			}
			$monthName = $locale === 'en'
				? $config['tamil_months'][(int)$monthIndex - 1]['name_en']
				: $config['tamil_months'][(int)$monthIndex - 1]['name_ta'];
			$monthFestivals[] = array(
				'date' => $festivalDate->format('Y-m-d'),
				'date_display' => $dateDisplay,
				'tamil_month' => $monthName,
				'tamil_day' => $festivalDay,
				'name' => $locale === 'en' ? $festival['name_en'] : $festival['name_ta'],
				'code' => $festival['code'] ?? '',
				'icon_key' => tpe_get_festival_icon_key(
					$festival['code'] ?? '',
					$locale === 'en' ? $festival['name_en'] : $festival['name_ta']
				),
				'importance' => tpe_get_observance_importance($config, 'solar', $festival['name_en'], $locale),
				'reference_status' => $config['reference_status']['solar_festivals'],
				'warnings' => $config['reference_status']['solar_festivals'] === 'verified'
					? array()
					: array('Uses ' . $config['reference_status']['solar_festivals'] . ' rule set: Tamil solar festivals')
			);
		}
	}

	usort($monthFestivals, function($left, $right) {
		if ($left['date'] === $right['date']) {
			return strcmp($left['name'], $right['name']);
		}
		return strcmp($left['date'], $right['date']);
	});

	return $monthFestivals;
}

function tpe_ephemeris_samples($startTimestamp, $sampleCount)
{
	$root = dirname(__DIR__);
	$executable = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? $root . '/swetest64.exe' : $root . '/swetest';
	$ephemerisDirectory = $root . '/sweph/';
	if (!is_file($executable) || !is_dir($ephemerisDirectory) || $sampleCount < 2) {
		throw new RuntimeException('Swiss Ephemeris is unavailable for lunar observance calculations.');
	}

	$start = (new DateTimeImmutable('@' . $startTimestamp))->setTimezone(new DateTimeZone('UTC'));
	$arguments = array(
		$executable,
		'-edir' . $ephemerisDirectory,
		'-b' . $start->format('d.m.Y'),
		'-ut' . $start->format('H:i:s'),
		'-p01',
		'-n' . (int)$sampleCount,
		'-s0.125',
		'-sid1',
		'-eswe',
		'-fTPl',
		'-head',
		'-g,'
	);
	$command = implode(' ', array_map('escapeshellarg', $arguments));
	$output = array();
	$exitCode = 0;
	exec($command, $output, $exitCode);
	if ($exitCode !== 0 || count($output) < $sampleCount * 2) {
		throw new RuntimeException('Swiss Ephemeris did not return complete lunar observance data.');
	}

	$samples = array();
	$positions = array();
	foreach ($output as $line) {
		if (!preg_match('/^\s*(?:[^,]+),\s*(Sun|Moon)\s*,\s*(-?[0-9]+(?:\.[0-9]+)?)/', $line, $matches)) {
			continue;
		}
		$planet = strtolower($matches[1]);
		$positions[$planet] = (float)$matches[2];
		if (isset($positions['sun'], $positions['moon'])) {
			$samples[] = array(
				'timestamp' => $startTimestamp + count($samples) * 10800,
				'sun' => $positions['sun'],
				'moon' => $positions['moon']
			);
			$positions = array();
		}
	}

	if (count($samples) !== $sampleCount) {
		throw new RuntimeException('Swiss Ephemeris returned malformed lunar observance data.');
	}

	return $samples;
}

function tpe_unwrap_angle($previous, $current)
{
	$delta = $current - $previous;
	while ($delta < -180) {
		$delta += 360;
	}
	while ($delta > 180) {
		$delta -= 360;
	}
	return $delta;
}

function tpe_add_unwrapped_angles($samples)
{
	$firstElongation = fmod($samples[0]['moon'] - $samples[0]['sun'] + 360, 360);
	$samples[0]['sun_unwrapped'] = $samples[0]['sun'];
	$samples[0]['moon_unwrapped'] = $samples[0]['moon'];
	$samples[0]['elongation_unwrapped'] = $firstElongation;
	for ($index = 1; $index < count($samples); $index++) {
		$previous = $samples[$index - 1];
		$current = $samples[$index];
		$samples[$index]['sun_unwrapped'] = $previous['sun_unwrapped']
			+ tpe_unwrap_angle($previous['sun'], $current['sun']);
		$samples[$index]['moon_unwrapped'] = $previous['moon_unwrapped']
			+ tpe_unwrap_angle($previous['moon'], $current['moon']);
		$elongation = fmod($current['moon'] - $current['sun'] + 360, 360);
		$samples[$index]['elongation_unwrapped'] = $previous['elongation_unwrapped']
			+ tpe_unwrap_angle(fmod($previous['moon'] - $previous['sun'] + 360, 360), $elongation);
	}

	return $samples;
}

function tpe_get_month_ephemeris_samples($date, $timezoneName)
{
	$timezone = new DateTimeZone($timezoneName);
	$dateTime = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
	if (!$dateTime) {
		throw new InvalidArgumentException('Enter a valid Panchang date.');
	}

	$monthStart = $dateTime->modify('first day of this month');
	$monthEnd = $monthStart->modify('+1 month');
	$sampleStart = $monthStart->modify('-35 days')->setTime(0, 0)->setTimezone(new DateTimeZone('UTC'));
	$sampleEnd = $monthEnd->modify('+3 days')->setTime(0, 0)->setTimezone(new DateTimeZone('UTC'));
	$sampleStep = 10800;
	$sampleCount = (int)ceil(($sampleEnd->getTimestamp() - $sampleStart->getTimestamp()) / $sampleStep) + 1;

	return tpe_add_unwrapped_angles(tpe_ephemeris_samples($sampleStart->getTimestamp(), $sampleCount));
}

// Adds the start date of every Tamil month the samples cover, from the app's one Tamil calendar.
function tpe_expand_tamil_month_starts($samples, $monthStarts)
{
	require_once dirname(__DIR__) . '/tamil_calendar_helper.php';
	$last = $samples[count($samples) - 1]['timestamp'];
	$months = (new PNKAstroCalendar())->getMonths(
		gmdate('Y-m-d', $samples[0]['timestamp'] + 19800),
		gmdate('Y-m-d', $last + 19800)
	);
	foreach ($months as $month) {
		if (!isset($monthStarts[$month['rasi'] + 1])) $monthStarts[$month['rasi'] + 1] = $month['start'];
	}

	return $monthStarts;
}

function tpe_build_element_segments($samples, $angleKey, $divisor)
{
	$segments = array();
	$step = 360 / $divisor;
	$firstPeriod = (int)floor($samples[0][$angleKey] / $step);
	$segmentStart = $samples[0]['timestamp'];
	$currentPeriod = $firstPeriod;

	for ($index = 0; $index < count($samples) - 1; $index++) {
		$left = $samples[$index];
		$right = $samples[$index + 1];
		$leftPeriod = (int)floor($left[$angleKey] / $step);
		$rightPeriod = (int)floor($right[$angleKey] / $step);
		for ($period = $leftPeriod + 1; $period <= $rightPeriod; $period++) {
			$boundary = $period * $step;
			$angleDelta = $right[$angleKey] - $left[$angleKey];
			if ($angleDelta <= 0) {
				continue;
			}
			$fraction = ($boundary - $left[$angleKey]) / $angleDelta;
			$transition = (int)round($left['timestamp'] + ($right['timestamp'] - $left['timestamp']) * $fraction);
			if ($transition <= $segmentStart) {
				continue;
			}
			$segments[] = array(
				'start' => $segmentStart,
				'end' => $transition,
				'period_id' => $currentPeriod,
				'index' => (($currentPeriod % $divisor) + $divisor) % $divisor + 1
			);
			$segmentStart = $transition;
			$currentPeriod = $period;
		}
	}

	$segments[] = array(
		'start' => $segmentStart,
		'end' => $samples[count($samples) - 1]['timestamp'],
		'period_id' => $currentPeriod,
		'index' => (($currentPeriod % $divisor) + $divisor) % $divisor + 1
	);

	return $segments;
}

function tpe_lunar_month_indices($samples)
{
	$monthIndices = array();
	$rasiAtNewMoon = array();
	$step = 12;
	for ($index = 1; $index < count($samples); $index++) {
		$left = $samples[$index - 1];
		$right = $samples[$index];
		$leftPeriod = (int)floor($left['elongation_unwrapped'] / $step);
		$rightPeriod = (int)floor($right['elongation_unwrapped'] / $step);
		for ($period = $leftPeriod + 1; $period <= $rightPeriod; $period++) {
			if ($period % 30 !== 0) {
				continue;
			}
			$angleDelta = $right['elongation_unwrapped'] - $left['elongation_unwrapped'];
			if ($angleDelta <= 0) {
				continue;
			}
			$fraction = (($period * $step) - $left['elongation_unwrapped']) / $angleDelta;
			$sunLongitude = $left['sun_unwrapped']
				+ ($right['sun_unwrapped'] - $left['sun_unwrapped']) * $fraction;
			$rasiAtNewMoon[(int)floor($period / 30)] = ((int)floor(fmod($sunLongitude + 360, 360) / 30) % 12) + 1;
		}
	}

	foreach ($rasiAtNewMoon as $lunationIndex => $startRasi) {
		if (!isset($rasiAtNewMoon[$lunationIndex + 1])) {
			continue;
		}
		$endRasi = $rasiAtNewMoon[$lunationIndex + 1];
		$monthIndices[$lunationIndex] = array(
			'lunar_month_idx' => ($startRasi % 12) + 1,
			'is_adhika' => $startRasi === $endRasi,
			'skips_month' => ((($endRasi - $startRasi) % 12 + 12) % 12) === 2,
			'sun_rasi_start' => $startRasi,
			'sun_rasi_end' => $endRasi
		);
	}
	return $monthIndices;
}

function tpe_segment_overlap($segment, $start, $end)
{
	if ($start === $end) {
		return $segment['start'] <= $start && $segment['end'] > $start ? 1 : 0;
	}
	return max(0, min($segment['end'], $end) - max($segment['start'], $start));
}

function tpe_localize_festival_note($note, $locale)
{
	if ($locale === 'en' || $note === '') {
		return $note;
	}
	if (strpos($note, 'Tithi kshaya:') === 0) {
		return 'திதி க்ஷயம்: திதி சூரிய உதயத்தில் இல்லாததால், மத்யான நேரத்தில் அதிகம் நீடித்த நாளைத் தேர்ந்தெடுத்தோம்.';
	}
	if (strpos($note, 'Tithi did not prevail at the configured kala') === 0) {
		return 'திதி அபராஹ்ன நேரத்தில் இல்லாததால், பகல் நேரத்தில் அதிகம் நீடித்த நாளைத் தேர்ந்தெடுத்தோம்.';
	}
	if (strpos($note, 'Nakshatra did not prevail') === 0) {
		return 'நட்சத்திரம் குறிப்பிட்ட காலத்தில் இல்லாததால், அது தொடங்கிய நாளைத் தேர்ந்தெடுத்தோம்.';
	}
	if (strpos($note, 'Tithi did not prevail at moonrise') === 0) {
		return 'திதி சந்திர உதயத்தில் இல்லாததால், அருகிலுள்ள சந்திர உதய நாளைத் தேர்ந்தெடுத்தோம்.';
	}
	return $note;
}

function tpe_get_month_moonrises($monthStart, $monthEnd, $timezone, $latitude, $longitude)
{
	$root = dirname(__DIR__);
	$executable = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? $root . '/swetest64.exe' : $root . '/swetest';
	$ephemerisDirectory = $root . '/sweph/';
	if (!is_file($executable) || !is_dir($ephemerisDirectory)) {
		throw new RuntimeException('Swiss Ephemeris is unavailable for moonrise calculations.');
	}

	$utcStart = $monthStart->setTimezone(new DateTimeZone('UTC'))->modify('-1 day')->setTime(0, 0);
	$utcEnd = $monthEnd->setTimezone(new DateTimeZone('UTC'))->modify('+2 days')->setTime(0, 0);
	$dayCount = (int)ceil(($utcEnd->getTimestamp() - $utcStart->getTimestamp()) / 86400) + 1;
	$arguments = array(
		$executable,
		'-edir' . $ephemerisDirectory,
		'-rise',
		'-p1',
		'-geopos' . (float)$longitude . ',' . (float)$latitude . ',0',
		'-b' . $utcStart->format('d.m.Y'),
		'-ut00:00:00',
		'-n' . $dayCount,
		'-s1',
		'-sid1',
		'-eswe',
		'-fTPl',
		'-head',
		'-g,'
	);
	$command = implode(' ', array_map('escapeshellarg', $arguments));
	$output = array();
	$exitCode = 0;
	exec($command, $output, $exitCode);
	if ($exitCode !== 0 || !$output) {
		throw new RuntimeException('Swiss Ephemeris did not return moonrise data.');
	}

	$moonrises = array();
	foreach ($output as $line) {
		if (!preg_match('/rise\s*,\s*(\d{1,2}\.\d{1,2}\.\d{4})\s*,\s*(\d{1,2}:\d{2}:\d{2})/', $line, $matches)) {
			continue;
		}
		$riseUtc = DateTimeImmutable::createFromFormat(
			'!d.m.Y H:i:s',
			$matches[1] . ' ' . $matches[2],
			new DateTimeZone('UTC')
		);
		if ($riseUtc !== false) {
			$riseLocal = $riseUtc->setTimezone($timezone);
			$moonrises[$riseLocal->format('Y-m-d')] = $riseLocal->getTimestamp();
		}
	}

	return $moonrises;
}

function tpe_get_month_day_windows($date, $timezone, $latitude, $longitude, $moonrises)
{
	$day = new DateTimeImmutable($date . ' 00:00:00', $timezone);
	$nextDay = $day->modify('+1 day');
	$previousTimezone = date_default_timezone_get();
	if (!date_default_timezone_set($timezone->getName())) {
		throw new RuntimeException('Unable to apply the selected timezone for sunrise calculations.');
	}
	try {
		$sunInfo = date_sun_info($day->getTimestamp(), $latitude, $longitude);
		$nextSunInfo = date_sun_info($nextDay->getTimestamp(), $latitude, $longitude);
	} finally {
		date_default_timezone_set($previousTimezone);
	}
	if (!isset($sunInfo['sunrise'], $sunInfo['sunset'], $nextSunInfo['sunrise'])
		|| !is_int($sunInfo['sunrise']) || !is_int($sunInfo['sunset']) || !is_int($nextSunInfo['sunrise'])) {
		return null;
	}

	$sunrise = $sunInfo['sunrise'];
	$sunset = $sunInfo['sunset'];
	$nextSunrise = $nextSunInfo['sunrise'];
	$dayLength = $sunset - $sunrise;
	$nightLength = $nextSunrise - $sunset;
	if ($dayLength <= 0 || $nightLength <= 0) {
		return null;
	}

	$windows = array(
		'sunrise' => array($sunrise, $sunrise),
		'arunodaya' => array($sunrise - 96 * 60, $sunrise),
		'full_day' => array($sunrise, $sunset),
		'madhyahna' => array($sunrise + (int)round($dayLength * 2 / 5), $sunrise + (int)round($dayLength * 3 / 5)),
		'aparahna' => array($sunrise + (int)round($dayLength * 3 / 5), $sunrise + (int)round($dayLength * 4 / 5)),
		'sayahna' => array($sunrise + (int)round($dayLength * 4 / 5), $sunset),
		'pradosha' => array($sunset, $sunset + (int)round($nightLength * 3 / 15)),
		'nishita' => array($sunset + (int)round($nightLength * 7 / 15), $sunset + (int)round($nightLength * 8 / 15)),
		'date' => $date,
		'sunrise_timestamp' => $sunrise
	);
	if (isset($moonrises[$date])) {
		$windows['moonrise'] = array($moonrises[$date], $moonrises[$date]);
	}
	return $windows;
}

// A tithi on the first days of a Tamil month can come round again before the month ends.
function tpe_tithi_returns_in_tamil_month($date, $tithis, $timezone, $latitude, $longitude)
{
	require_once dirname(__DIR__) . '/tamil_calendar_helper.php';
	$day = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
	$months = (new PNKAstroCalendar())->getMonths($date, $day->modify('+34 days')->format('Y-m-d'));
	if ($day->modify('+28 days')->format('Y-m-d') >= $months[1]['start']) {
		return false;
	}
	$samples = tpe_get_month_ephemeris_samples($day->modify('+30 days')->format('Y-m-d'), $timezone->getName());
	foreach (tpe_build_element_segments($samples, 'elongation_unwrapped', 30) as $segment) {
		if (!in_array((int)$segment['index'], $tithis, true) || $segment['start'] < $day->getTimestamp() + 20 * 86400) {
			continue;
		}
		// the same choice of day as for the first one: aparahna, else the most daylight
		$best = array('date' => '', 'score' => array(0, 0));
		for ($next = (new DateTimeImmutable('@' . $segment['start']))->setTimezone($timezone)->setTime(0, 0);
			$next->getTimestamp() < $segment['end']; $next = $next->modify('+1 day')) {
			$windows = tpe_get_month_day_windows($next->format('Y-m-d'), $timezone, $latitude, $longitude, array());
			if ($windows === null) {
				continue;
			}
			$aparahna = tpe_segment_overlap($segment, $windows['aparahna'][0], $windows['aparahna'][1]);
			$score = array($aparahna, $aparahna > 0 ? 0 : tpe_segment_overlap($segment, $windows['full_day'][0], $windows['full_day'][1]));
			if ($score > $best['score']) {
				$best = array('date' => $next->format('Y-m-d'), 'score' => $score);
			}
		}
		return $best['date'] !== '' && $best['date'] < $months[1]['start'];
	}

	return false;
}

function tpe_resolve_lunar_festivals($date, $config, $locale, $gregorianMonthNames, $tamilMonthStarts, $timezoneName, $latitude, $longitude, $samples = null)
{
	$timezone = new DateTimeZone($timezoneName);
	$dateTime = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
	if (!$dateTime) {
		throw new InvalidArgumentException('Enter a valid Panchang date.');
	}
	$monthStart = $dateTime->modify('first day of this month');
	$monthEnd = $monthStart->modify('+1 month');
	if ($samples === null) {
		$samples = tpe_get_month_ephemeris_samples($date, $timezoneName);
	}
	$tithiSegments = tpe_build_element_segments($samples, 'elongation_unwrapped', 30);
	$nakshatraSegments = tpe_build_element_segments($samples, 'moon_unwrapped', 27);
	$lunarMonthIndices = tpe_lunar_month_indices($samples);
	$moonrises = tpe_get_month_moonrises($monthStart, $monthEnd, $timezone, $latitude, $longitude);
	foreach ($tithiSegments as &$segment) {
		$lunation = $lunarMonthIndices[(int)floor($segment['period_id'] / 30)] ?? null;
		$segment['lunar_month_idx'] = $lunation['lunar_month_idx'] ?? null;
		$segment['is_adhika'] = $lunation['is_adhika'] ?? false;
		$segment['skips_month'] = $lunation['skips_month'] ?? false;
	}
	unset($segment);

	$monthStarts = array();
	foreach ($tamilMonthStarts as $monthIndex => $startDate) {
		$monthStarts[(int)$monthIndex] = DateTimeImmutable::createFromFormat('!Y-m-d', $startDate, $timezone);
		if (!$monthStarts[(int)$monthIndex]) {
			throw new RuntimeException('Tamil month start date is invalid.');
		}
	}
	uasort($monthStarts, function($left, $right) {
		return strcmp($left->format('Y-m-d'), $right->format('Y-m-d'));
	});

	$days = array();
	// One day either side as well: an observance touching two days belongs to one of them, and
	// when that day is in the next or previous month it is left out below.
	$lastDay = $monthEnd->modify('+1 day');
	for ($day = $monthStart->modify('-1 day'); $day < $lastDay; $day = $day->modify('+1 day')) {
		$dayDate = $day->format('Y-m-d');
		$windows = tpe_get_month_day_windows($dayDate, $timezone, (float)$latitude, (float)$longitude, $moonrises);
		if ($windows === null) {
			continue;
		}
		$tamilMonthIndex = null;
		foreach ($monthStarts as $monthIndex => $start) {
			if ($start <= $day) {
				$tamilMonthIndex = (int)$monthIndex;
			}
		}
		$windows['tamil_month_idx'] = $tamilMonthIndex;
		$days[] = $windows;
	}

	$observances = array();
	foreach ($config['lunar_festivals'] as $rule) {
		$elementSegments = $rule['element'] === 'tithi' ? $tithiSegments : $nakshatraSegments;
		$occurrences = array();
		foreach ($days as $day) {
			if (isset($rule['tamil_month_idx'])
				&& (int)$rule['tamil_month_idx'] !== (int)$day['tamil_month_idx']) {
				continue;
			}
			if (!isset($day[$rule['kala']])) {
				continue;
			}
			foreach ($elementSegments as $segment) {
				if (!in_array((int)$segment['index'], $rule['indices'], true)) {
					continue;
				}
				if (isset($rule['lunar_month_idx'])
					&& ($config['settings']['adhika_festival_policy'] ?? 'nija_only') === 'nija_only'
					&& !empty($segment['is_adhika'])) {
					continue;
				}
				if (isset($rule['lunar_month_idx'])
					&& (int)$rule['lunar_month_idx'] !== (int)$segment['lunar_month_idx']) {
					continue;
				}
				$window = $day[$rule['kala']];
				if (isset($rule['required_nakshatra'])) {
					$requiredNakshatraPresent = false;
					foreach ($nakshatraSegments as $nakshatraSegment) {
						if ((int)$nakshatraSegment['index'] === (int)$rule['required_nakshatra']
							&& tpe_segment_overlap($nakshatraSegment, $window[0], $window[1]) > 0) {
							$requiredNakshatraPresent = true;
							break;
						}
					}
					if (!$requiredNakshatraPresent) {
						continue;
					}
				}
				$overlap = tpe_segment_overlap($segment, $window[0], $window[1]);
				if ($overlap === 0) {
					continue;
				}
				$occurrenceId = (string)$segment['period_id'];
				if (!isset($occurrences[$occurrenceId])) {
					$occurrences[$occurrenceId] = array();
				}
				$tithiPreferred = false;
				$nakshatraPreferred = false;
				if (isset($rule['prefer_tithi'])) {
					foreach ($tithiSegments as $tithiSegment) {
						if ((int)$tithiSegment['index'] === (int)$rule['prefer_tithi']
							&& tpe_segment_overlap($tithiSegment, $window[0], $window[1]) > 0) {
							$tithiPreferred = true;
							break;
						}
					}
				}
				if (isset($rule['prefer_nakshatra'])) {
					foreach ($nakshatraSegments as $nakshatraSegment) {
						if ((int)$nakshatraSegment['index'] === (int)$rule['prefer_nakshatra']
							&& tpe_segment_overlap($nakshatraSegment, $window[0], $window[1]) > 0) {
							$nakshatraPreferred = true;
							break;
						}
					}
				}
				$occurrences[$occurrenceId][] = array(
					'date' => $day['date'],
					'overlap' => $overlap,
					'prefer_tithi' => $tithiPreferred,
					'prefer_nakshatra' => $nakshatraPreferred,
					'period_id' => $segment['period_id'],
					'lunar_segment' => $segment,
					'note' => ''
				);
			}
		}

		if (in_array($rule['selection'] ?? '', array('first_sunrise', 'max_daylight_fallback'), true)) {
			foreach ($elementSegments as $segment) {
				if (!in_array((int)$segment['index'], $rule['indices'], true)) {
					continue;
				}
				if (isset($rule['lunar_month_idx'])
					&& ($config['settings']['adhika_festival_policy'] ?? 'nija_only') === 'nija_only'
					&& !empty($segment['is_adhika'])) {
					continue;
				}
				if (isset($rule['lunar_month_idx'])
					&& (int)$rule['lunar_month_idx'] !== (int)$segment['lunar_month_idx']) {
					continue;
				}
				$occurrenceId = (string)$segment['period_id'];
				if (isset($occurrences[$occurrenceId])) {
					continue;
				}
				foreach ($days as $day) {
					if (isset($rule['tamil_month_idx'])
						&& (int)$rule['tamil_month_idx'] !== (int)$day['tamil_month_idx']) {
						continue;
					}
					$useMadhyahnaFallback = ($rule['selection'] ?? '') === 'first_sunrise';
					$window = $useMadhyahnaFallback ? $day['madhyahna'] : $day['full_day'];
					$overlap = tpe_segment_overlap($segment, $window[0], $window[1]);
					if ($overlap > 0) {
						$occurrences[$occurrenceId][] = array(
							'date' => $day['date'],
							'overlap' => $overlap,
							'prefer_tithi' => false,
							'prefer_nakshatra' => false,
							'period_id' => $segment['period_id'],
							'lunar_segment' => $segment,
							'note' => $useMadhyahnaFallback
								? 'Tithi kshaya: no sunrise with the tithi; selected maximum madhyahna overlap.'
								: 'Tithi did not prevail at the configured kala; selected the day with greatest daylight overlap.'
						);
					}
				}
			}
		}

		if (!empty($rule['fallback_next_dawn'])) {
			foreach ($elementSegments as $segment) {
				if (!in_array((int)$segment['index'], $rule['indices'], true)) {
					continue;
				}
				if (isset($rule['lunar_month_idx'])
					&& ($config['settings']['adhika_festival_policy'] ?? 'nija_only') === 'nija_only'
					&& !empty($segment['is_adhika'])) {
					continue;
				}
				$fallbackDate = (new DateTimeImmutable('@' . $segment['start']))
					->setTimezone($timezone)
					->format('Y-m-d');
				if ($fallbackDate < $monthStart->format('Y-m-d') || $fallbackDate >= $monthEnd->format('Y-m-d')) {
					continue;
				}
				$fallbackDay = null;
				foreach ($days as $day) {
					if ($day['date'] === $fallbackDate) {
						$fallbackDay = $day;
						break;
					}
				}
				if ($fallbackDay === null
					|| (isset($rule['tamil_month_idx'])
						&& (int)$rule['tamil_month_idx'] !== (int)$fallbackDay['tamil_month_idx'])) {
					continue;
				}
				$occurrenceId = (string)$segment['period_id'];
				if (!isset($occurrences[$occurrenceId])) {
					$occurrences[$occurrenceId] = array();
				}
				$occurrences[$occurrenceId][] = array(
					'date' => $fallbackDate,
					'overlap' => 0,
					'prefer_tithi' => false,
					'prefer_nakshatra' => false,
					'period_id' => $segment['period_id'],
					'lunar_segment' => $segment,
					'note' => 'Nakshatra did not prevail at the configured kala; used its next dawn.'
				);
			}
		}

		if (!empty($rule['fallback_nearest_moonrise'])) {
			$monthStartTimestamp = $monthStart->getTimestamp();
			$monthEndTimestamp = $monthEnd->getTimestamp();
			foreach ($elementSegments as $segment) {
				if (!in_array((int)$segment['index'], $rule['indices'], true)) {
					continue;
				}
				if (isset($rule['lunar_month_idx'])
					&& ($config['settings']['adhika_festival_policy'] ?? 'nija_only') === 'nija_only'
					&& !empty($segment['is_adhika'])) {
					continue;
				}
				if ($segment['end'] <= $monthStartTimestamp || $segment['start'] >= $monthEndTimestamp) {
					continue;
				}
				if (isset($rule['lunar_month_idx'])
					&& (int)$rule['lunar_month_idx'] !== (int)$segment['lunar_month_idx']) {
					continue;
				}
				$occurrenceId = (string)$segment['period_id'];
				if (isset($occurrences[$occurrenceId])) {
					continue;
				}
				$nearest = null;
				foreach ($days as $day) {
					if (!isset($day['moonrise'])
						|| (isset($rule['tamil_month_idx'])
							&& (int)$rule['tamil_month_idx'] !== (int)$day['tamil_month_idx'])) {
						continue;
					}
					$moonrise = $day['moonrise'][0];
					$distance = $moonrise < $segment['start']
						? $segment['start'] - $moonrise
						: ($moonrise >= $segment['end'] ? $moonrise - $segment['end'] : 0);
					if ($nearest === null || $distance < $nearest['distance']) {
						$nearest = array('date' => $day['date'], 'distance' => $distance);
					}
				}
				if ($nearest !== null) {
					$occurrences[$occurrenceId] = array(array(
						'date' => $nearest['date'],
						'overlap' => -$nearest['distance'],
						'prefer_tithi' => false,
						'prefer_nakshatra' => false,
						'period_id' => $segment['period_id'],
						'lunar_segment' => $segment,
						'note' => 'Tithi did not prevail at moonrise; selected the nearest moonrise.'
					));
				}
			}
		}

		foreach ($occurrences as $candidates) {
			if (($rule['selection'] ?? '') === 'first_sunrise') {
				usort($candidates, function($left, $right) {
					return strcmp($left['date'], $right['date']);
				});
			} else {
				usort($candidates, function($left, $right) {
					if ($left['prefer_nakshatra'] !== $right['prefer_nakshatra']) {
						return $left['prefer_nakshatra'] ? -1 : 1;
					}
					if ($left['prefer_tithi'] !== $right['prefer_tithi']) {
						return $left['prefer_tithi'] ? -1 : 1;
					}
					if ($left['overlap'] !== $right['overlap']) {
						return $right['overlap'] <=> $left['overlap'];
					}
					return strcmp($left['date'], $right['date']);
				});
			}

			$selected = $candidates[0];
			if ($selected['date'] < $monthStart->format('Y-m-d') || $selected['date'] >= $monthEnd->format('Y-m-d')) {
				continue;
			}
			if (!empty($rule['last_in_tamil_month'])
				&& tpe_tithi_returns_in_tamil_month($selected['date'], $rule['indices'], $timezone, (float)$latitude, (float)$longitude)) {
				continue;
			}
			$selectedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $selected['date'], $timezone);
			$tamilMonthIndex = null;
			$tamilDay = null;
			foreach ($monthStarts as $monthIndex => $start) {
				if ($start <= $selectedDate) {
					$tamilMonthIndex = (int)$monthIndex;
					$tamilDay = (int)$start->diff($selectedDate)->format('%a') + 1;
				}
			}

			$gregorianMonth = (int)$selectedDate->format('n');
			$dateDisplay = isset($gregorianMonthNames[$gregorianMonth])
				? $selectedDate->format('j') . ' ' . $gregorianMonthNames[$gregorianMonth] . ' ' . $selectedDate->format('Y')
				: $selectedDate->format('Y-m-d');
			$monthName = $tamilMonthIndex !== null
				? ($locale === 'en'
					? $config['tamil_months'][$tamilMonthIndex - 1]['name_en']
					: $config['tamil_months'][$tamilMonthIndex - 1]['name_ta'])
				: '';
			$observances[] = array(
				'date' => $selected['date'],
				'date_display' => $dateDisplay,
				'tamil_month' => $monthName,
				'tamil_day' => $tamilDay,
				'name' => $locale === 'en' ? $rule['name_en'] : $rule['name_ta'],
				'importance' => tpe_get_observance_importance($config, 'lunar', $rule['code'], $locale),
				'code' => $rule['code'],
				'icon_key' => $rule['icon_key'] ?? tpe_get_festival_icon_key(
					$rule['code'],
					$locale === 'en' ? $rule['name_en'] : $rule['name_ta']
				),
				'reference_status' => $config['reference_status']['lunar_festivals'],
				'note' => tpe_localize_festival_note(
					$selected['note'] !== ''
						? $selected['note']
						: (!empty($selected['lunar_segment']['skips_month']) ? 'Kshaya month detected; verify this occurrence by hand.' : ''),
					$locale
				),
				'warnings' => array_merge(
					array('Uses ' . $config['reference_status']['lunar_festivals'] . ' rule set: ' . $rule['code']),
					!empty($selected['lunar_segment']['skips_month']) ? array('Kshaya month detected; verify this occurrence by hand.') : array()
				)
			);
		}
	}

	return $observances;
}

function tpe_parse_local_datetime($format, $value, $timezone)
{
	$dateTime = DateTimeImmutable::createFromFormat($format, $value, $timezone);
	$parseErrors = DateTimeImmutable::getLastErrors();
	if ($dateTime === false
		|| ($parseErrors !== false && ($parseErrors['warning_count'] > 0 || $parseErrors['error_count'] > 0))
		|| $dateTime->format(substr($format, 1)) !== $value) {
		throw new InvalidArgumentException('Enter valid local Panchang date and time values.');
	}

	return $dateTime;
}

function tpe_get_month_festivals($date, $config, $locale, $gregorianMonthNames, $tamilMonthStarts, $timezoneName, $latitude, $longitude, $samples = null)
{
	if ($samples === null && $tamilMonthStarts) {
		$samples = tpe_get_month_ephemeris_samples($date,$timezoneName);
	}
	if (count($tamilMonthStarts) === 1) {
		$tamilMonthStarts = tpe_expand_tamil_month_starts(
			$samples,$tamilMonthStarts
		);
	}
	$monthFestivals = tpe_get_month_solar_festivals($date, $config, $locale, $gregorianMonthNames, $tamilMonthStarts);
	if ($tamilMonthStarts) {
		$monthFestivals = array_merge(
			$monthFestivals,
			tpe_resolve_lunar_festivals(
				$date,
				$config,
				$locale,
				$gregorianMonthNames,
				$tamilMonthStarts,
				$timezoneName,
				$latitude,
				$longitude,
				$samples
			)
		);
	}
	usort($monthFestivals, function($left, $right) {
		if ($left['date'] === $right['date']) {
			return strcmp($left['name'], $right['name']);
		}
		return strcmp($left['date'], $right['date']);
	});

	return $monthFestivals;
}

function tpe_build_daily_data($date, $timezoneName, $sunriseValue, $sunsetValue, $nextSunriseValue, $tamilDate, $locale, $gregorianMonthNames = array(), $tamilMonthStarts = array(), $latitude = 13.0827, $longitude = 80.2707, $includeMonthFestivals = true)
{
	$config = tpe_load_config();
	if (!in_array($locale, array('en', 'ta'), true)) {
		throw new InvalidArgumentException('Tamil Panchang extension locale must be ta or en.');
	}

	try {
		$timezone = new DateTimeZone($timezoneName);
	} catch (Exception $exception) {
		throw new InvalidArgumentException('Tamil Panchang extension requires a valid IANA timezone.');
	}

	$dateObject = tpe_parse_local_datetime('!Y-m-d', $date, $timezone);
	$sunrise = tpe_parse_local_datetime('!Y-m-d H:i:s', $sunriseValue, $timezone);
	$sunset = tpe_parse_local_datetime('!Y-m-d H:i:s', $sunsetValue, $timezone);
	$nextSunrise = tpe_parse_local_datetime('!Y-m-d H:i:s', $nextSunriseValue, $timezone);
	if ($sunrise >= $sunset || $sunset >= $nextSunrise) {
		throw new InvalidArgumentException('Unable to calculate local sunrise and sunset boundaries.');
	}

	$weekday = (int)$dateObject->format('w');
	$weekdayData = $config['weekdays'][$weekday];
	$periodRules = $config['period_rules'];
	$dayStart = (int)$sunrise->format('U');
	$dayEnd = (int)$sunset->format('U');
	$periodData = array();
	$durmuhurthamRule = $periodRules['durmuhurtham'];
	$periodData['durmuhurtham'] = tpe_calculate_segments(
		$dayStart,
		$dayEnd,
		(int)$durmuhurthamRule['divisor'],
		$durmuhurthamRule['segments'][$weekday],
		$timezone,
		$locale === 'en' ? 'Durmuhurtham' : 'துர்முஹூர்த்தம்'
	);
	$periodData['durmuhurtham_display'] = tpe_format_periods($periodData['durmuhurtham']);
	$durmuhurthamStatus = $config['reference_status']['durmuhurtham'];
	foreach ($periodData['durmuhurtham'] as &$durmuhurthamPeriod) {
		$durmuhurthamPeriod['reference_status'] = $durmuhurthamStatus;
		$durmuhurthamPeriod['warnings'] = $durmuhurthamStatus === 'verified'
			? array()
			: array('Uses ' . $durmuhurthamStatus . ' rule set: DURMUHURTHAM');
	}
	unset($durmuhurthamPeriod);
	$brahmaRule = $config['brahma_muhurtham'];
	$brahmaEnd = $dayStart - ((int)$brahmaRule['minutes_before_sunrise'] - (int)$brahmaRule['duration_minutes']) * 60;
	$brahmaStart = $dayStart - ((int)$brahmaRule['minutes_before_sunrise'] * 60);
	$periodData['brahma_muhurtham'] = tpe_period_range(
		$brahmaStart,
		$brahmaEnd,
		$timezone,
		$locale === 'en' ? 'Brahma Muhurtham' : 'பிரம்ம முகூர்த்தம்'
	);
	$brahmaMuhurthamStatus = $config['reference_status']['brahma_muhurtham'];
	$periodData['brahma_muhurtham']['reference_status'] = $brahmaMuhurthamStatus;
	$periodData['brahma_muhurtham']['warnings'] = $brahmaMuhurthamStatus === 'verified'
		? array()
		: array('Uses ' . $brahmaMuhurthamStatus . ' rule set: BRAHMA MUHURTHAM');

	$calendar = tpe_tamil_calendar_data($date, $tamilDate, $config, $locale);
	$periodData['calendar'] = $calendar;
	$periodData['weekday'] = $locale === 'en' ? $weekdayData['en'] : $weekdayData['ta'];
	$periodData['festivals'] = tpe_get_solar_festivals(
		$calendar['tamil_month_index'],
		$calendar['tamil_day'],
		$config,
		$locale
	);
	$periodData['month_festivals'] = $includeMonthFestivals
		? tpe_get_month_festivals($date, $config, $locale, $gregorianMonthNames, $tamilMonthStarts, $timezoneName, $latitude, $longitude)
		: array();
	foreach ($periodData['month_festivals'] as $festival) {
		if ($festival['date'] === $date && !in_array($festival['name'], $periodData['festivals'], true)) {
			$periodData['festivals'][] = $festival['name'];
		}
	}

	$periodData['reference_status'] = $config['reference_status'];
	$periodData['warnings'] = array();
	foreach ($config['reference_status'] as $ruleName => $status) {
		if ($status !== 'verified') {
			$label = strtoupper(str_replace('_', ' ', $ruleName));
			$periodData['warnings'][] = 'Uses ' . $status . ' rule set: ' . $label;
		}
	}

	return $periodData;
}
