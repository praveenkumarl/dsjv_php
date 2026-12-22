<?php

function birthChartPdfPlainText($value)
{
	if (!is_scalar($value)) {
		return '';
	}

	$value = str_replace('\\n', ' ', (string)$value);
	$value = preg_replace('/<br\s*\/?>/i', ' · ', $value);
	if (function_exists('map_display_text')) {
		$value = map_display_text($value);
	}
	$value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	$value = preg_replace('/\s+/u', ' ', $value);
	$value = preg_replace('/(?<=\p{L})\((?!s\))/iu', ' (', $value);

	return trim($value);
}

function birthChartPdfEscape($value)
{
	return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function birthChartPdfDasaBalance($value, $language)
{
	if (!is_scalar($value) || (int)$language !== 2) {
		return $value;
	}

	$lords = array(
		'கேது' => 'Ketu',
		'சுக்ர' => 'Venus',
		'சூரிய' => 'Sun',
		'சந்திர' => 'Moon',
		'செவ்வாய்' => 'Mars',
		'ராகு' => 'Rahu',
		'குரு' => 'Jupiter',
		'சனி' => 'Saturn',
		'புதன்' => 'Mercury'
	);
	$value = (string)$value;
	foreach ($lords as $tamilLord => $englishLord) {
		if (strpos($value, $tamilLord) === 0) {
			return $englishLord . substr($value, strlen($tamilLord));
		}
	}

	return $value;
}

function birthChartPdfPlanetTokens()
{
	return array(
		'லக்' => array('key' => 'la', 'aliases' => array('Asc')),
		'சூரி' => array('key' => 'su', 'aliases' => array('Su')),
		'சந்' => array('key' => 'mo', 'aliases' => array('Mo')),
		'செ' => array('key' => 'ma', 'aliases' => array('Ma')),
		'புத' => array('key' => 'bu', 'aliases' => array('Me')),
		'குரு' => array('key' => 'ju', 'aliases' => array('Ju')),
		'சுக்' => array('key' => 've', 'aliases' => array('Ve')),
		'சனி' => array('key' => 'sa', 'aliases' => array('Sa')),
		'ரா' => array('key' => 'ra', 'aliases' => array('Ra')),
		'கே' => array('key' => 'ke', 'aliases' => array('Ke')),
		'மா' => array('key' => 'mn', 'aliases' => array('Md', 'Mandi', 'Mandhi'))
	);
}

function birthChartPdfTokenAppears($text, $token)
{
	$aliases = array_merge(array($token), birthChartPdfPlanetTokens()[$token]['aliases']);
	$translated = birthChartPdfPlainText($token);
	if ($translated !== '') {
		$aliases[] = $translated;
	}

	foreach (array_unique($aliases) as $alias) {
		if ($alias !== '' && mb_stripos($text, $alias) !== false) {
			return true;
		}
	}

	return false;
}

function birthChartPdfFormatDate($value)
{
	$timestamp = birthChartPdfTimestamp($value);
	return $timestamp === false ? (string)$value : date('d-m-Y', $timestamp);
}

function birthChartPdfFormatDegreesMinutes($value)
{
	if (!is_numeric($value)) {
		return birthChartPdfPlainText($value);
	}

	$decimal = (float)$value;
	$absolute = abs($decimal);
	$degrees = (int)floor($absolute);
	$minutes = (int)round(($absolute - $degrees) * 60);
	if ($minutes >= 60) {
		$degrees++;
		$minutes = 0;
	}

	return ($decimal < 0 ? '-' : '') . $degrees . '°' . str_pad((string)$minutes, 2, '0', STR_PAD_LEFT) . "'";
}

function birthChartPdfDegreeCell($longitude, $signDegree)
{
	$longitudeText = birthChartPdfFormatDegreesMinutes($longitude);
	$signDegreeText = is_numeric($signDegree) ? birthChartPdfFormatDegreesMinutes($signDegree) : '';
	$signDegreeMarkup = $signDegreeText !== '' && $signDegreeText !== $longitudeText
		? '<span class="bc-degree-sign">(' . birthChartPdfEscape($signDegreeText) . ')</span>'
		: '';

	return '<span class="bc-degree-main">' . birthChartPdfEscape($longitudeText) . '</span>' . $signDegreeMarkup;
}

function birthChartPdfTimestamp($value)
{
	$value = trim((string)$value);
	foreach (array('!d-m-Y', '!d/M/Y', '!d/m/Y', '!d-M-Y', '!Y-m-d') as $format) {
		$date = DateTime::createFromFormat($format, $value);
		if ($date instanceof DateTime) {
			return $date->getTimestamp();
		}
	}

	$timestamp = strtotime($value);
	return $timestamp === false ? false : $timestamp;
}

function birthChartPdfDateIsWithin($date, $start, $end, $includeEnd = true)
{
	$date = birthChartPdfTimestamp($date);
	$start = birthChartPdfTimestamp($start);
	$end = birthChartPdfTimestamp($end);

	if ($date === false || $start === false || $end === false) {
		return false;
	}

	return $date >= $start && ($includeEnd ? $date <= $end : $date < $end);
}

function birthChartPdfHighlightText($value)
{
	if (preg_match('/<span\b[^>]*thithi_soonyam_main_txt[^>]*>(.*?)<\/span>/isu', (string)$value, $match)) {
		return birthChartPdfPlainText($match[1]);
	}
	return '';
}

function birthChartPdfDetailCell($label, $value, $span = 1, $highlight = '')
{
	$value = birthChartPdfPlainText($value);
	if ($value === '') {
		return '';
	}

	$highlight = birthChartPdfPlainText($highlight);
	$valueMarkup = birthChartPdfEscape($value);
	if ($highlight !== '') {
		$highlightPosition = mb_strpos($value, $highlight);
		if ($highlightPosition !== false) {
			$before = mb_substr($value, 0, $highlightPosition);
			$after = mb_substr($value, $highlightPosition + mb_strlen($highlight));
			$valueMarkup = birthChartPdfEscape($before)
				. '<span class="bc-highlight">' . birthChartPdfEscape($highlight) . '</span>'
				. birthChartPdfEscape($after);
		}
	}

	return '<div class="bc-detail" style="grid-column:span ' . (int)$span . '">'
		. '<span class="bc-label">' . birthChartPdfEscape(birthChartPdfPlainText($label)) . '</span>'
		. '<span class="bc-value">' . $valueMarkup . '</span></div>';
}

function birthChartPdfRenderChartSvg($title, $chartCells, $planets, $lagnaSign, $isD1, $thithiSoonyam = array())
{
	$tokens = birthChartPdfPlanetTokens();
	$planetFills = array(
		'ra' => '#6b57e0', 'ke' => '#8a55d8', 've' => '#d6458f', 'ju' => '#c98400',
		'ma' => '#d63a3a', 'la' => '#0a9db0', 'su' => '#e06a00', 'sa' => '#3b63d9',
		'mo' => '#5b6280', 'mn' => '#7b8197', 'bu' => '#14a06a', 'in' => '#b57a00',
		'ts' => '#d64545'
	);
	$positions = array(
		11 => array(0, 0), 0 => array(0, 1), 1 => array(0, 2), 2 => array(0, 3),
		3 => array(1, 3), 4 => array(2, 3), 5 => array(3, 3), 6 => array(3, 2),
		7 => array(3, 1), 8 => array(3, 0), 9 => array(2, 0), 10 => array(1, 0)
	);
	$svgTitle = birthChartPdfEscape(birthChartPdfPlainText($title));
	$cellMarkup = '';

	foreach ($positions as $sign => $position) {
		$row = $position[0];
		$column = $position[1];
		$x = $column * 96;
		$y = $row * 96;
		$cellText = birthChartPdfPlainText(isset($chartCells[$sign]) ? $chartCells[$sign] : '');
		$isLagna = $isD1 ? $sign === $lagnaSign : birthChartPdfTokenAppears($cellText, 'லக்');
		$cellClass = 'c-cell' . ($isLagna ? ' c-lag' : '');
		$cellFill = $isLagna ? 'rgba(10,157,176,0.12)' : 'rgba(255,255,255,0.55)';
		$cellMarkup .= '<rect class="' . $cellClass . '" x="' . $x . '" y="' . $y . '" width="96" height="96" fill="' . $cellFill . '" stroke="rgba(160,115,40,0.45)" stroke-width="1.5"/>';
		if ($isLagna) {
			$cellMarkup .= '<path class="c-tri" d="M ' . $x . ' ' . $y . ' L ' . ($x + 24) . ' ' . $y . ' L ' . $x . ' ' . ($y + 24) . ' Z" fill="#8a5a10"/>';
		}

		$lines = array();
		foreach ($tokens as $token => $planet) {
			if (!birthChartPdfTokenAppears($cellText, $token)) {
				continue;
			}

			$label = birthChartPdfPlainText($token);
			$degree = '';
			if ($isD1 && isset($planets[$token][3]) && is_numeric($planets[$token][3])) {
				$degree = '-' . birthChartPdfFormatDegreesMinutes($planets[$token][3]);
			}
			$lines[] = array(
				'key' => $planet['key'],
				'label' => $label . $degree
			);
		}

		if ($isD1 && !empty($thithiSoonyam[$sign])) {
			$flag = birthChartPdfPlainText($thithiSoonyam[$sign]);
			if ($flag !== '') {
				$lines[] = array('key' => 'ts', 'label' => $flag);
			}
			$indhuAbbr = birthChartPdfPlainText(function_exists('__') ? __('indhu_abbr', 'இந்') : 'இந்');
			if ($indhuAbbr !== '' && (mb_stripos($cellText, 'இந்') !== false || mb_stripos($cellText, 'Indhu') !== false || mb_stripos($cellText, $indhuAbbr) !== false)) {
				$lines[] = array('key' => 'in', 'label' => $indhuAbbr);
			}
		} elseif ($isD1) {
			$indhuAbbr = birthChartPdfPlainText(function_exists('__') ? __('indhu_abbr', 'இந்') : 'இந்');
			if ($indhuAbbr !== '' && (mb_stripos($cellText, 'இந்') !== false || mb_stripos($cellText, 'Indhu') !== false || mb_stripos($cellText, $indhuAbbr) !== false)) {
				$lines[] = array('key' => 'in', 'label' => $indhuAbbr);
			}
		}

		$lineCount = count($lines);
		if ($lineCount > 0) {
			$fontClass = $lineCount > 5 ? ' pl-small' : '';
			$lineHeight = $lineCount > 5 ? 13 : 16;
			$firstY = $y + 48 - (($lineCount - 1) * $lineHeight / 2) + 5;
			foreach ($lines as $lineIndex => $line) {
				$baseline = $firstY + ($lineIndex * $lineHeight);
				$fill = isset($planetFills[$line['key']]) ? $planetFills[$line['key']] : '#1d1b4b';
				$fontSize = $lineCount > 5 ? '11' : '14';
				$cellMarkup .= '<text class="pl pl-' . $line['key'] . $fontClass . '" x="' . ($x + 48) . '" y="' . $baseline . '" text-anchor="middle" fill="' . $fill . '" font-size="' . $fontSize . '" font-weight="700" font-family="Noto Sans Tamil, Mukta Malar, system-ui, sans-serif">'
					. birthChartPdfEscape($line['label']) . '</text>';
			}
		}
	}

	// Presentation attributes keep SVG colors intact when PDF renderers omit stylesheet rules.
	return '<svg xmlns="http://www.w3.org/2000/svg" class="bc-chart-svg" width="384" height="384" viewBox="0 0 384 384" role="img" aria-label="' . $svgTitle . '">'
		. '<rect class="c-outer" x="1.5" y="1.5" width="381" height="381" rx="14" fill="none" stroke="rgba(160,115,40,0.45)" stroke-width="2.2"/>'
		. $cellMarkup
		. '<rect class="c-mid" x="96" y="96" width="192" height="192" fill="rgba(184,121,31,0.06)" stroke="#8a5a10" stroke-width="1.5"/>'
		. '<circle class="c-ring1" cx="192" cy="192" r="63" fill="none" stroke="#b8791f" stroke-width="1"/>'
		. '<circle class="c-ring2" cx="192" cy="192" r="52" fill="none" stroke="#b8791f" stroke-width="1" stroke-dasharray="3 3"/>'
		. '<text class="c-title" x="192" y="192" dominant-baseline="central" text-anchor="middle" fill="#8a5a10" font-size="22" font-weight="800">' . $svgTitle . '</text>'
		. '</svg>';
}

function birthChartPdfRenderChart($title, $chartCells, $planets, $lagnaSign, $isD1, $thithiSoonyam = array())
{
	$titleMarkup = birthChartPdfEscape(birthChartPdfPlainText($title));
	return '<article class="bc-chart-card"><h2 class="bc-card-title">' . $titleMarkup . '</h2>'
		. birthChartPdfRenderChartSvg($title, $chartCells, $planets, $lagnaSign, $isD1, $thithiSoonyam)
		. '</article>';
}

function birthChartPdfTableHeader($labels)
{
	$output = '<thead><tr>';
	foreach ($labels as $label) {
		$output .= '<th>' . birthChartPdfEscape(birthChartPdfPlainText($label)) . '</th>';
	}
	return $output . '</tr></thead>';
}

function renderBirthChartPdf()
{
	global $name, $g_rowid, $sex, $birth_date, $birth_time, $place, $g_age, $g_lagnam, $g_rasi;
	global $father_name, $mother_name, $caste, $panchang, $LANG, $karan, $yogi, $ayogi;
	global $g_pancha_pakshi, $g_dasaBalance, $g_ucha_details, $g_neecha_details, $g_mudakku_detail;
	global $g_thithi_soonyam, $g_sunrise, $g_sunset, $lat, $lon, $gmt_offset, $TZ, $moon_house;
	global $g_vayadhotta_lagna, $lagna_house, $sw_planet, $g_navamsam_arr, $planet_starlord;
	global $g_thithi_soonyam_arr, $starlord_arr, $planetKaranaLord, $dasa, $g_dasa_arr, $g_bukthi_arr;
	global $office_name, $office_phone, $pdf_footer_text, $pdf_sloka, $chart_date, $LANG;

	$today = date('d-m-Y');
	$birthTimestamp = birthChartPdfTimestamp($chart_date);
	$birthIsoDate = $birthTimestamp === false ? date('Y-m-d') : date('Y-m-d', $birthTimestamp);
	$birthDisplayDate = $birthTimestamp === false ? birthChartPdfFormatDate($birth_date) : date('d-M-Y', $birthTimestamp);
	$birthDisplayTime = date('h:i:s a', strtotime($birth_time));
	$gender = translate_tamil_text($sex);
	$lagnaValue = translate_tamil_text($g_lagnam);
	$rasiValue = translate_tamil_text($g_rasi);
	$vayadhottaValue = translate_tamil_text($g_vayadhotta_lagna);
	$yogiValue = translate_tamil_text($yogi);
	$ayogiValue = translate_tamil_text($ayogi);
	$panchaPakshiValue = translate_tamil_text($g_pancha_pakshi);
	$nakshatra = getStr(isset($panchang['nak']) ? $panchang['nak'] : '', $LANG);
	$thithi = getStr(isset($panchang['thithi']) ? $panchang['thithi'] : '', $LANG);
	$vaaram = getStr(isset($panchang['vaaram']) ? $panchang['vaaram'] : '', $LANG);
	$yogam = getStr(isset($panchang['yoga']) ? $panchang['yoga'] : '', $LANG);
	$asthangam = translate_tamil_text(join(',', getAsthangam()));
	$chandrashtamam = translate_tamil_text(getRasi(targetHouse($moon_house - 1, 8)));
	$kubera = getKubera();
	$kuberaText = translate_tamil_text($kubera[0]) . ' · ' . translate_tamil_text($kubera[1]);
	$calculationMethod = __('calculation_method');
	$currentDasa = '';
	$currentBhukti = '';
	$currentBhuktiRange = '';
	$currentDasaLord = '';

	foreach ($dasa as $lord => $range) {
		if (birthChartPdfDateIsWithin($today, $range[0], $range[1])) {
			$currentDasaLord = $lord;
			break;
		}
	}

	$dashas = array();
	$firstDasa = true;
	foreach ($dasa as $lord => $range) {
		$start = $firstDasa ? birthChartPdfFormatDate($birth_date) : birthChartPdfFormatDate($range[0]);
		$firstDasa = false;
		$end = birthChartPdfFormatDate($range[1]);
		$token = isset(birthChartPdfPlanetTokens()[$lord]) ? birthChartPdfPlanetTokens()[$lord]['key'] : 'ju';
		$dashas[] = array('lord' => birthChartPdfPlainText($lord), 'key' => $token, 'start' => $start, 'end' => $end);
		if ($currentDasaLord === $lord) {
			$currentDasa = birthChartPdfPlainText($lord);
		}
	}

	$bhuktiRows = array();
	foreach ($g_bukthi_arr as $label => $data) {
		if ($currentDasaLord === '' || strpos($label, $currentDasaLord . ' / ') !== 0) {
			continue;
		}
		$active = birthChartPdfDateIsWithin($today, $data[1], $data[2], false);
		$bhuktiRows[] = array('label' => $label, 'start' => $data[1], 'end' => $data[2], 'active' => $active);
		if ($active) {
			$currentBhukti = birthChartPdfPlainText($label);
			$currentBhuktiRange = birthChartPdfFormatDate($data[1]) . ' – ' . birthChartPdfFormatDate($data[2]);
		}
	}

	$details = array(
		array(array(__('pdf_vaaram'), $vaaram), array(__('pdf_thithi'), $thithi), array(__('pdf_yogam'), $yogam), array(__('pdf_karanam'), getStr($karan, $LANG))),
		array(array(__('pdf_yogi'), $yogiValue), array(__('pdf_kubera_point'), $kuberaText), array(__('pdf_pancha_pakshi'), $panchaPakshiValue), array(__('pdf_vayadhotta_lagna'), $vayadhottaValue)),
		array(array(__('pdf_ucha'), translate_tamil_text($g_ucha_details)), array(__('pdf_neecham'), translate_tamil_text($g_neecha_details)), array(__('pdf_asthangam'), $asthangam), array(__('pdf_chandra_ashtama'), $chandrashtamam)),
		array(array(__('pdf_avayogi'), $ayogiValue), array(__('pdf_thithi_soonyam'), translate_tamil_text($g_thithi_soonyam), 1, birthChartPdfHighlightText($g_thithi_soonyam)), array(__('pdf_mudakku'), translate_tamil_text($g_mudakku_detail), 2)),
		array(array(__('pdf_sunrise'), $g_sunrise), array(__('pdf_sunset'), $g_sunset), array(__('pdf_lat_lon'), $lat . ' / ' . $lon), array(__('pdf_timezone'), $gmt_offset . ' (' . $TZ . ')')),
		array(array(__('pdf_birth_dasa'), birthChartPdfDasaBalance($g_dasaBalance, $LANG), 2), array(__('pdf_calc_method'), $calculationMethod, 2))
	);

	$detailsMarkup = '';
	foreach ($details as $row) {
		foreach ($row as $detail) {
			$detailsMarkup .= birthChartPdfDetailCell($detail[0], $detail[1], isset($detail[2]) ? $detail[2] : 1, isset($detail[3]) ? $detail[3] : '');
		}
	}

	$optionalDetails = '';
	foreach (array(
		array(__('pdf_father_name'), $father_name),
		array(__('pdf_mother_name'), $mother_name),
		array(__('pdf_caste'), $caste)
	) as $optional) {
		if (trim((string)$optional[1]) !== '') {
			$optionalDetails .= '<span class="bc-optional"><b>' . birthChartPdfEscape(birthChartPdfPlainText($optional[0])) . ':</b> '
				. birthChartPdfEscape(birthChartPdfPlainText($optional[1])) . '</span>';
		}
	}

	$starTitle = __('pdf_nut_saaram');
	$starTable = '<table class="bc-table bc-star-table">' . birthChartPdfTableHeader(array(
		__('pdf_planet'), __('pdf_nut_padam'), __('pdf_nut_adhipathi'), __('pdf_bhaagai'), __('pdf_karanam_col')
	)) . '<tbody>';
	foreach ($starlord_arr as $planet => $data) {
		$token = isset(birthChartPdfPlanetTokens()[$planet]) ? birthChartPdfPlanetTokens()[$planet]['key'] : 'ju';
		$karanaLord = isset($planetKaranaLord[$planet]) ? $planetKaranaLord[$planet] : '';
		$starTable .= '<tr><td><span class="bc-planet-dot bc-dot-' . $token . '"></span>' . birthChartPdfEscape(birthChartPdfPlainText($planet)) . '</td>'
			. '<td>' . birthChartPdfEscape(translate_tamil_text($data[0])) . '</td>'
			. '<td>' . birthChartPdfEscape(translate_tamil_text($data[1])) . '</td>'
			. '<td>' . birthChartPdfDegreeCell($data[2], isset($data[3]) ? $data[3] : '') . '</td>'
			. '<td>' . birthChartPdfEscape(translate_tamil_text($karanaLord)) . '</td></tr>';
	}
	$starTable .= '</tbody></table>';

	$dasaTable = '<table class="bc-table bc-dasa-table">' . birthChartPdfTableHeader(array(__('pdf_planet'), __('pdf_start'), __('pdf_end'))) . '<tbody>';
	$firstDasa = true;
	foreach ($dasa as $lord => $range) {
		$start = $firstDasa ? birthChartPdfFormatDate($birth_date) : birthChartPdfFormatDate($range[0]);
		$firstDasa = false;
		$end = birthChartPdfFormatDate($range[1]);
		$active = birthChartPdfDateIsWithin($today, $range[0], $range[1]);
		$token = isset(birthChartPdfPlanetTokens()[$lord]) ? birthChartPdfPlanetTokens()[$lord]['key'] : 'ju';
		$dasaTable .= '<tr class="' . ($active ? 'bc-current-row' : '') . '"><td><span class="bc-planet-dot bc-dot-' . $token . '"></span>'
			. birthChartPdfEscape(birthChartPdfPlainText($lord)) . '</td><td>' . birthChartPdfEscape($start) . '</td><td>'
			. birthChartPdfEscape($end) . '</td></tr>';
	}
	$dasaTable .= '</tbody></table>';

	$bhuktiTable = '<table class="bc-table bc-bhukti-table">' . birthChartPdfTableHeader(array(__('dasa_bukthi_adhipati'), __('pdf_start'), __('pdf_end'))) . '<tbody>';
	foreach ($bhuktiRows as $row) {
		$labelParts = explode(' / ', $row['label']);
		$token = isset(birthChartPdfPlanetTokens()[$labelParts[1]]) ? birthChartPdfPlanetTokens()[$labelParts[1]]['key'] : 'ju';
		$bhuktiTable .= '<tr class="' . ($row['active'] ? 'bc-current-row' : '') . '"><td><span class="bc-planet-dot bc-dot-' . $token . '"></span>'
			. birthChartPdfEscape(birthChartPdfPlainText($row['label'])) . '</td><td>' . birthChartPdfEscape(birthChartPdfFormatDate($row['start']))
			. '</td><td>' . birthChartPdfEscape(birthChartPdfFormatDate($row['end'])) . '</td></tr>';
	}
	$bhuktiTable .= '</tbody></table>';

	$timelineData = htmlspecialchars(json_encode($dashas, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
	$timelineChip = $currentBhukti !== ''
		? '<span class="bc-current-chip">' . birthChartPdfEscape(__('pdf_current_dasa_bukthi')) . ' <b>' . birthChartPdfEscape($currentBhukti) . '</b> · ' . birthChartPdfEscape($currentBhuktiRange) . '</span>'
		: '';
	$brandMarkup = trim((string)$office_name) !== ''
		? '<strong>' . birthChartPdfEscape($office_name) . '</strong>'
		: '<strong>PNK </strong><span>ASTRO</span>';
	$phoneText = trim((string)$office_phone) !== '' ? '<span class="bc-header-phone">' . birthChartPdfEscape($office_phone) . '</span>' : '';
	$lagnaSign = (int)$lagna_house - 1;
	$themeClass = 'theme-bc-light';
	$pageLanguage = (int)$LANG === 2 ? 'en' : 'ta';

	echo '<main id="onepage" class="bc-page ' . $themeClass . '" lang="' . $pageLanguage . '">'
		. '<svg class="bc-zodiac-ring" viewBox="0 0 300 300" aria-hidden="true"><circle cx="150" cy="150" r="142"/><circle cx="150" cy="150" r="118"/>';
	for ($spoke = 0; $spoke < 12; $spoke++) {
		$angle = deg2rad($spoke * 30);
		$x1 = 150 + 118 * cos($angle);
		$y1 = 150 + 118 * sin($angle);
		$x2 = 150 + 142 * cos($angle);
		$y2 = 150 + 142 * sin($angle);
		echo '<line x1="' . round($x1, 2) . '" y1="' . round($y1, 2) . '" x2="' . round($x2, 2) . '" y2="' . round($y2, 2) . '"/>';
	}
	echo '</svg><div class="bc-stars" aria-hidden="true"></div><div class="bc-content">'
		. '<header class="bc-header"><div><h1>' . birthChartPdfEscape(__('pdf_birth_horoscope')) . '</h1><p>' . birthChartPdfEscape(__('pdf_birth_chart_subtitle')) . '</p></div>'
		. '<div class="bc-brand">' . $brandMarkup . $phoneText . '</div></header>'
		. '<p class="bc-mantra">' . birthChartPdfEscape(birthChartPdfPlainText($pdf_sloka)) . '</p>'
		. '<section class="bc-hero"><article class="bc-name-card"><div class="bc-name-line"><h2>' . birthChartPdfEscape($name) . '</h2>'
		. '<span class="bc-id">(' . birthChartPdfEscape($g_rowid) . ')</span></div>'
		. '<p class="bc-birth-line">' . birthChartPdfEscape($birthDisplayDate . ' · ' . $birthDisplayTime . ' · ' . $place) . '</p>'
		. '<div class="bc-pills"><span>' . birthChartPdfEscape(birthChartPdfPlainText($gender)) . '</span><span>' . birthChartPdfEscape(__('pdf_age')) . ' ' . birthChartPdfEscape($g_age) . '</span></div>'
		. ($optionalDetails !== '' ? '<div class="bc-optional-list">' . $optionalDetails . '</div>' : '') . '</article>'
		. '<div class="bc-big-three">' . birthChartPdfDetailCell(__('pdf_lagnam'), $lagnaValue) . birthChartPdfDetailCell(__('pdf_rasi'), $rasiValue)
		. birthChartPdfDetailCell(__('pdf_nakshatram'), $nakshatra) . '</div></section>'
		. '<section class="bc-details" aria-label="' . birthChartPdfEscape(__('pdf_birth_horoscope')) . '">' . $detailsMarkup . '</section>'
		. '<section class="bc-dasha-card"><div class="bc-section-heading"><h2>' . birthChartPdfEscape(__('pdf_dasa_journey')) . '</h2>' . $timelineChip . '</div>'
		. '<div class="bc-track" data-bc-timeline="' . $timelineData . '" data-bc-birth="' . birthChartPdfEscape($birthIsoDate) . '" data-bc-today-label="' . birthChartPdfEscape(__('today')) . '"></div>'
		. '<div class="bc-track-years" aria-hidden="true"></div></section>'
		. '<section class="bc-charts"><div class="bc-chart-wrap">' . birthChartPdfRenderChart(__('pdf_rasi_chart'), $sw_planet, $planet_starlord, $lagnaSign, true, $g_thithi_soonyam_arr) . '</div>'
		. '<div class="bc-chart-wrap">' . birthChartPdfRenderChart(__('pdf_navamsam'), $g_navamsam_arr, $planet_starlord, $lagnaSign, false) . '</div></section>'
		. '<section class="bc-tables"><article class="bc-table-card"><h2 class="bc-card-title">' . birthChartPdfEscape(birthChartPdfPlainText($starTitle)) . '</h2>' . $starTable . '</article>'
		. '<article class="bc-table-card"><h2 class="bc-card-title">' . birthChartPdfEscape(birthChartPdfPlainText(__('pdf_dasa_table'))) . '</h2>' . $dasaTable . '</article>'
		. '<article class="bc-table-card"><h2 class="bc-card-title">' . birthChartPdfEscape(birthChartPdfPlainText(__('pdf_dasa_bukthi_table'))) . '</h2>' . $bhuktiTable . '</article></section>'
		. '<footer class="bc-footer"><span>' . birthChartPdfEscape(birthChartPdfPlainText($pdf_footer_text)) . '</span><span id="currentDateTime"></span></footer>'
		. '</div></main>';
}
