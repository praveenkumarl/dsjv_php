<?php

require_once __DIR__ . '/tamil_panchang_dates.php';

function tpp_load_config()
{
	static $config = null;
	if ($config !== null) return $config;
	$path = dirname(__DIR__).'/config/tamil_panchang_extension.json';
	$json = file_get_contents($path);
	if ($json === false) throw new RuntimeException('Unable to read Tamil Panchang Part 2 configuration.');
	$config = json_decode($json,true);
	if (!is_array($config) || json_last_error() !== JSON_ERROR_NONE) {
		throw new RuntimeException('Tamil Panchang Part 2 configuration is invalid JSON.');
	}
	return $config;
}

function tpp_kala_windows($sunrise, $sunset, $nextSunrise, $moonrise = null, $options = array())
{
	$config = tpp_load_config();
	$settings = $config['settings'] ?? array();
	$pradoshaMode = $options['pradosha_mode'] ?? $settings['pradosha_mode'] ?? 'sunset_plus_3_night_muhurtas';
	$arunodayaMinutes = (int)($options['arunodaya_minutes']
		?? $settings['arunodaya_minutes']
		?? ($config['brahma_muhurtham']['minutes_before_sunrise'] ?? 96));
	$dinamana = $sunset - $sunrise;
	$ratrimana = $nextSunrise - $sunset;
	if ($pradoshaMode === 'sunset_plus_3_night_muhurtas') {
		$pradosha = array($sunset, (int)round($sunset + 3 * ($ratrimana / 15)));
	} elseif ($pradoshaMode === 'tamil_traditional') {
		$pradosha = array($sunset - 90 * 60, $sunset + 90 * 60);
	} else {
		throw new InvalidArgumentException('Unsupported Pradosha mode: '.$pradoshaMode);
	}
	if ($arunodayaMinutes <= 0) {
		throw new InvalidArgumentException('Arunodaya duration must be positive.');
	}
	$part = function($number) use ($sunrise, $dinamana) {
		$start = $sunrise + (int)round($dinamana * ($number - 1) / 5);
		$end = $sunrise + (int)round($dinamana * $number / 5);
		return array($start, $end);
	};
	$mu = $ratrimana / 15;
	$windows = array(
		'sunrise' => array($sunrise, $sunrise),
		'pratahkala' => $part(1),
		'sangava' => $part(2),
		'madhyahna' => $part(3),
		'aparahna' => $part(4),
		'sayahna' => $part(5),
		'sunset' => array($sunset, $sunset),
		'pradosha' => $pradosha,
		'nishita' => array((int)round($sunset + 7 * $mu), (int)round($sunset + 8 * $mu)),
		'arunodaya' => array($sunrise - $arunodayaMinutes * 60, $sunrise),
		'brahma_muhurta' => array($sunrise - $arunodayaMinutes * 60, $sunrise - (int)round($arunodayaMinutes * 30)),
		'full_day' => array($sunrise, $sunset)
	);
	if ($moonrise !== null) $windows['moonrise'] = array((int)$moonrise,(int)$moonrise);
	return $windows;
}

function tpp_gowri_sequences()
{
	$config = tpp_load_config();
	$sequences = $config['gowri_sequences'] ?? null;
	if (!is_array($sequences) || count($sequences['day'] ?? array()) !== 7
		|| count($sequences['night'] ?? array()) !== 7) {
		throw new RuntimeException('Gowri sequence configuration must have two sets of seven weekdays.');
	}
	return $sequences;
}

function tpp_gowri_names($isEnglish)
{
	return $isEnglish
		? array('Uthi' => 'Uthi', 'Amirdha' => 'Amirtham', 'Rogam' => 'Rogam', 'Laabam' => 'Laabam', 'Dhanam' => 'Dhanam', 'Sugam' => 'Sugam', 'Soram' => 'Soram', 'Visham' => 'Visham')
		: array('Uthi' => 'உத்தி', 'Amirdha' => 'அமிர்தம்', 'Rogam' => 'ரோகம்', 'Laabam' => 'லாபம்', 'Dhanam' => 'தனம்', 'Sugam' => 'சுகம்', 'Soram' => 'சோரம்', 'Visham' => 'விஷம்');
}

function tpp_gowri($weekday, $sunrise, $sunset, $nextSunrise, $timezone = 'UTC')
{
	$sequences = tpp_gowri_sequences();
	$zone = new DateTimeZone($timezone);
	$result = array();
	foreach (array('day' => array($sunrise,$sunset), 'night' => array($sunset,$nextSunrise)) as $type => $bounds) {
		$length = ($bounds[1] - $bounds[0]) / 8;
		foreach ($sequences[$type][$weekday] as $i => $name) {
			$start = (int)round($bounds[0] + $i * $length);
			$end = (int)round($bounds[0] + ($i + 1) * $length);
			$quality = in_array($name, array('Uthi','Amirdha','Laabam','Dhanam','Sugam'), true) ? 'good' : 'bad';
			$result[] = array(
				'period' => $type,
				'no' => $i + 1,
				'name' => $name,
				'quality' => $quality,
				'start' => $start,
				'end' => $end,
				'reference_status' => $type === 'night' && in_array((int)$weekday,array(0,3),true)
					? 'corroborated'
					: 'verified',
				'warnings' => $type === 'night' && in_array((int)$weekday,array(0,3),true)
					? array('Uses corroborated Gowri night sequence for this weekday.')
					: array(),
				'crosses_midnight' => $type === 'night'
					&& (new DateTimeImmutable('@'.$start))->setTimezone($zone)->format('Y-m-d')
						!== (new DateTimeImmutable('@'.$end))->setTimezone($zone)->format('Y-m-d')
			);
		}
	}
	return $result;
}

function tpp_varjyam_table()
{
	$values = tpp_load_config()['varjyam_start_ghatis'] ?? null;
	if (!is_array($values) || count($values) !== 27) {
		throw new RuntimeException('Varjyam seed must contain exactly 27 start-ghati values.');
	}
	$result = array();
	foreach ($values as $index=>$value) $result[$index+1] = (int)$value;
	return $result;
}

function tpp_varjyam_windows_for_nakshatra($nakshatraIdx)
{
	$table = tpp_varjyam_table();
	$g = $table[$nakshatraIdx] ?? null;
	if (!$g) {
		return null;
	}
	$span = 13.333333333333334;
	$startLongitude = ($nakshatraIdx - 1) * $span + ($g - 1) * ($span / 60);
	return array(
		'nakshatra_idx' => $nakshatraIdx,
		'start_longitude' => $startLongitude,
		'end_longitude' => $startLongitude + 4 * ($span / 60),
		'reference_status' => 'verified',
		'warnings' => array()
	);
}

function tpp_chandra_balam($birthRasi, $moonRasi)
{
	if ($birthRasi < 1 || $birthRasi > 12 || $moonRasi < 1 || $moonRasi > 12) {
		throw new InvalidArgumentException('Birth and Moon rasi must be between 1 and 12.');
	}
	$house = (($moonRasi - $birthRasi) % 12) + 1;
	if ($house <= 0) $house += 12;
	$settings = tpp_load_config()['settings'] ?? array();
	$good = array_map('intval',$settings['chandra_balam_good_houses'] ?? array(1,3,6,7,10,11));
	$bad = array_map('intval',$settings['chandra_balam_bad_houses'] ?? array(4,8,12));
	return in_array($house, $good, true) ? 'good'
		: (in_array($house, $bad, true) ? 'bad' : 'neutral');
}

function tpp_chandrashtama_birth_rasis($moonRasi)
{
	if ($moonRasi < 1 || $moonRasi > 12) {
		throw new InvalidArgumentException('Moon rasi must be between 1 and 12.');
	}
	$birthRasi = (($moonRasi + 4) % 12) + 1;
	return array(
		'moon_rasi' => $moonRasi,
		'birth_rasis' => array($birthRasi),
		'reference_status' => 'verified'
	);
}

function tpp_date_sun_info($timestamp, $latitude, $longitude, $timezone)
{
	$previousTimezone = date_default_timezone_get();
	if (!date_default_timezone_set($timezone)) {
		throw new RuntimeException('Unable to apply the selected timezone for sunrise calculations.');
	}
	try {
		return date_sun_info((int)$timestamp,(float)$latitude,(float)$longitude);
	} finally {
		date_default_timezone_set($previousTimezone);
	}
}

function tpp_tara_balam($birthNakshatra, $currentNakshatra)
{
	if ($birthNakshatra < 1 || $birthNakshatra > 27 || $currentNakshatra < 1 || $currentNakshatra > 27) {
		throw new InvalidArgumentException('Birth and current nakshatra must be between 1 and 27.');
	}
	$count = (($currentNakshatra - $birthNakshatra) % 27) + 1;
	if ($count <= 0) $count += 27;
	$tara = (($count - 1) % 9) + 1;
	$quality = in_array($tara, array(2,4,6,8,9), true) ? 'good' : 'bad';
	$configuredJanmaQuality = tpp_load_config()['settings']['tara_janma_quality'] ?? 'bad';
	if ($tara === 1) $quality = $configuredJanmaQuality;
	$names = array(1=>'Janma',2=>'Sampat',3=>'Vipat',4=>'Kshema',5=>'Pratyak',
		6=>'Sadhana',7=>'Naidhana',8=>'Mitra',9=>'Parama Mitra');
	return array('count' => $count, 'tara_no' => $tara, 'tara_name' => $names[$tara], 'quality' => $quality);
}

function tpp_segment_overlap($segmentStart, $segmentEnd, $windowStart, $windowEnd)
{
	if ($windowStart === $windowEnd) {
		return $segmentStart <= $windowStart && $segmentEnd > $windowStart ? 1 : 0;
	}
	return max(0, min($segmentEnd, $windowEnd) - max($segmentStart, $windowStart));
}

function tpp_resolve_festival_rule($rule, $days)
{
	$element = $rule['element'] ?? '';
	if (!in_array($element,array('tithi','nakshatra','yoga','karana'),true)) {
		throw new InvalidArgumentException('Festival rule element is unsupported.');
	}
	$indices = isset($rule['indices']) ? array_map('intval',(array)$rule['indices']) : array((int)($rule['index'] ?? 0));
	$groups = array();
	$eligibleGroups = array();
	$tieBreaks = (array)($rule['tie_break'] ?? array());
	foreach ($days as $day) {
		if (isset($rule['weekday_idx']) && (int)($day['weekday'] ?? -1) !== (int)$rule['weekday_idx']) continue;
		if (isset($rule['month_system'],$rule['month_idx'])) {
			$monthField = $rule['month_system'] === 'tamil' ? 'tamil_month_idx' : 'lunar_month_idx';
			$monthValue = $day[$monthField] ?? null;
			$isAdhika = !empty($day['is_adhika']);
			if ($rule['month_system'] === 'lunar') {
				$kala = $rule['kala'] ?? 'sunrise';
				if (isset($day['lunar_month_by_kala'][$kala])) {
					$monthAtKala = $day['lunar_month_by_kala'][$kala];
					$monthValue = $monthAtKala['lunar_month_idx'] ?? $monthValue;
					$isAdhika = !empty($monthAtKala['is_adhika']);
				}
			}
			if ($monthValue === null || (int)$monthValue !== (int)$rule['month_idx']) continue;
			if ($rule['month_system'] === 'lunar' && empty($rule['allow_adhika']) && $isAdhika) continue;
		}
		$window = $day['windows'][$rule['kala'] ?? 'sunrise'] ?? null;
		if (!is_array($window) || count($window) !== 2) continue;
		foreach (($day['segments'][$element] ?? array()) as $segment) {
			$idx = (int)($segment['idx'] ?? $segment['index'] ?? 0);
			if (!in_array($idx,$indices,true)) continue;
			$overlap = tpp_segment_overlap((int)$segment['start'],(int)$segment['end'],(int)$window[0],(int)$window[1]);
			$occurrenceKey = (string)($segment['period_id'] ?? $segment['id'] ?? ($element.'-'.$idx.'-'.$segment['start']));
			$candidate = array(
				'date'=>$day['date'],
				'weekday'=>$day['weekday'] ?? null,
				'overlap'=>$overlap,
				'segment'=>$segment,
				'day'=>$day,
				'note'=>''
			);
			$groups[$occurrenceKey][] = $candidate;
			if ($overlap > 0) $eligibleGroups[$occurrenceKey][] = $candidate;
		}
	}
	$hasFallback = in_array('fallback_next_dawn',$tieBreaks,true);
	$candidateGroups = $groups;
	$groups = array();
	foreach ($candidateGroups as $occurrenceKey=>$candidates) {
		if (!empty($eligibleGroups[$occurrenceKey])) {
			$groups[$occurrenceKey] = $eligibleGroups[$occurrenceKey];
			continue;
		}
		if ($hasFallback) {
			$beginningCandidates = array_values(array_filter($candidates,function($candidate) {
				$start = (int)$candidate['segment']['start'];
				$day = $candidate['day'];
				if (isset($day['sunrise'],$day['next_sunrise'])) {
					return $start >= (int)$day['sunrise'] && $start < (int)$day['next_sunrise'];
				}
				return true;
			}));
			if (empty($beginningCandidates)) {
				unset($groups[$occurrenceKey]);
				continue;
			}
			foreach ($beginningCandidates as &$candidate) {
				$candidate['note'] = 'Element did not prevail at the configured kala; used the day it began.';
			}
			unset($candidate);
			$groups[$occurrenceKey] = $beginningCandidates;
		}
	}
	$occurrences = array();
	foreach ($groups as $candidates) {
		foreach ($tieBreaks as $token) {
			if (count($candidates) < 2) break;
			if ($token === 'max_overlap') {
				$max = max(array_column($candidates,'overlap'));
				$candidates = array_values(array_filter($candidates,function($candidate) use ($max) {
					return $candidate['overlap'] === $max;
				}));
			} elseif ($token === 'first_day' || $token === 'second_day') {
				usort($candidates,function($left,$right) {
					return strcmp($left['date'],$right['date']);
				});
				if ($token === 'second_day') $candidates = array_reverse($candidates);
				$candidates = array($candidates[0]);
			} elseif (preg_match('/^prefer_(nakshatra|tithi):(\d+)$/',$token,$match)) {
				$type = $match[1];
				$wanted = (int)$match[2];
				$preferred = array_values(array_filter($candidates,function($candidate) use ($type,$wanted,$rule) {
					$window = $candidate['day']['windows'][$rule['kala'] ?? 'sunrise'];
					foreach (($candidate['day']['segments'][$type] ?? array()) as $segment) {
						if ((int)($segment['idx'] ?? $segment['index'] ?? 0) === $wanted
							&& tpp_segment_overlap($segment['start'],$segment['end'],$window[0],$window[1]) > 0) return true;
					}
					return false;
				}));
				if (!empty($preferred)) $candidates = $preferred;
			} elseif ($token === 'prevails_at_kala') {
				$prevailing = array_values(array_filter($candidates,function($candidate) use ($rule) {
					$window = $candidate['day']['windows'][$rule['kala'] ?? 'sunrise'];
					return tpp_segment_overlap($candidate['segment']['start'],$candidate['segment']['end'],$window[0],$window[1]) > 0;
				}));
				if (!empty($prevailing)) $candidates = $prevailing;
			} elseif ($token === 'prefer_prev_tithi_absent_at_arunodaya') {
				$preferred = array_values(array_filter($candidates,function($candidate) {
					$arunodaya = $candidate['day']['windows']['arunodaya'] ?? null;
					if (!$arunodaya) return true;
					foreach (($candidate['day']['segments']['tithi'] ?? array()) as $segment) {
						$idx = (int)($segment['idx'] ?? $segment['index'] ?? 0);
						if (in_array($idx,array(10,25),true)
							&& tpp_segment_overlap($segment['start'],$segment['end'],$arunodaya[0],$arunodaya[1]) > 0) return false;
					}
					return true;
				}));
				if (!empty($preferred)) $candidates = $preferred;
			}
		}
		usort($candidates,function($left,$right) {
			if ($left['overlap'] !== $right['overlap']) return $right['overlap'] <=> $left['overlap'];
			return strcmp($left['date'],$right['date']);
		});
		$chosen = $candidates[0];
		foreach ($tieBreaks as $token) {
			if (strpos($token,'log_note:') === 0) {
				$chosen['note'] = substr($token,9);
			}
		}
		$status = $rule['reference_status'] ?? 'unverified';
		$warning = $status === 'verified' ? array() : array('Uses '.$status.' rule set: '.($rule['code'] ?? 'festival'));
		$occurrences[] = array(
			'code'=>$rule['code'] ?? '',
			'date'=>$chosen['date'],
			'period_id'=>$chosen['segment']['period_id'] ?? null,
			'note'=>$chosen['note'],
			'reference_status'=>$status,
			'warnings'=>$warning
		);
		if ((int)($rule['duration_days'] ?? 1) > 1) {
			for ($offset=1;$offset<(int)$rule['duration_days'];$offset++) {
				$occurrences[] = array(
					'code'=>$rule['code'] ?? '',
					'date'=>(new DateTimeImmutable($chosen['date']))->modify('+'.$offset.' days')->format('Y-m-d'),
					'period_id'=>$chosen['segment']['period_id'] ?? null,
					'note'=>$chosen['note'],
					'reference_status'=>$status,
					'warnings'=>$warning
				);
			}
		}
	}
	return $occurrences;
}

function tpp_subtract_windows($base, $blackouts)
{
	$result = array();
	foreach ($base as $baseWindow) {
		$pieces = array(array((int)$baseWindow[0], (int)$baseWindow[1]));
		foreach ($blackouts as $blackout) {
			$next = array();
			foreach ($pieces as $piece) {
				$start = max($piece[0], (int)$blackout[0]);
				$end = min($piece[1], (int)$blackout[1]);
				if ($start >= $end) {
					$next[] = $piece;
				} else {
					if ($piece[0] < $start) $next[] = array($piece[0], $start);
					if ($end < $piece[1]) $next[] = array($end, $piece[1]);
				}
			}
			$pieces = $next;
		}
		$result = array_merge($result, $pieces);
	}
	return $result;
}

function tpp_nalla_neram($weekday, $sunrise, $sunset, $nextSunrise, $blackouts = array(), $minMinutes = null, $mode = null, $fixedRows = array(), $timezone = 'Asia/Kolkata')
{
	$config = tpp_load_config();
	$settings = $config['settings'] ?? array();
	$minMinutes = $minMinutes === null ? (int)($settings['nalla_neram_min_minutes'] ?? 20) : (int)$minMinutes;
	$mode = $mode ?? ($settings['nalla_neram_mode'] ?? 'gowri_derived');
	if ($minMinutes < 0) {
		throw new InvalidArgumentException('Minimum Nalla Neram duration cannot be negative.');
	}
	$warnings = array();
	if ($mode === 'fixed_weekday_table' && !empty($fixedRows)) {
		$zone = new DateTimeZone($timezone);
		$dayDate = (new DateTimeImmutable('@'.$sunrise))->setTimezone($zone)->format('Y-m-d');
		$nightDate = (new DateTimeImmutable('@'.$sunset))->setTimezone($zone)->format('Y-m-d');
		$good = array();
		foreach ($fixedRows as $row) {
			$isNight = !empty($row['is_night']);
			$date = $isNight ? $nightDate : $dayDate;
			$start = new DateTimeImmutable($date.' '.$row['start_time'],$zone);
			$end = new DateTimeImmutable($date.' '.$row['end_time'],$zone);
			if ($isNight && $end <= $start) $end = $end->modify('+1 day');
			$good[] = array(
				$start->getTimestamp(),
				$end->getTimestamp(),
				$row['label'] ?? 'Nalla Neram',
				$row['reference_status'] ?? 'needs_calibration'
			);
		}
	} else {
		$good = array();
		foreach (tpp_gowri($weekday,$sunrise,$sunset,$nextSunrise,$timezone) as $segment) {
			if ($segment['quality'] === 'good') {
				$good[] = array($segment['start'], $segment['end'], $segment['name'], $segment['reference_status']);
			}
		}
		if ($mode === 'fixed_weekday_table') {
			$warnings[] = 'No fixed Nalla Neram rows exist for this weekday; used Gowri-derived windows.';
		}
	}
	$windows = array();
	foreach ($good as $segment) {
		$pieces = tpp_subtract_windows(array(array($segment[0], $segment[1])), $blackouts);
		foreach ($pieces as $piece) {
			if (($piece[1] - $piece[0]) / 60 >= $minMinutes) {
				$label = $mode === 'fixed_weekday_table' && !empty($fixedRows)
					? $segment[2]
					: 'Gowri ' . $segment[2];
				$windows[] = array(
					'start' => $piece[0],
					'end' => $piece[1],
					'label' => $label,
					'reference_status' => $segment[3] ?? 'verified',
					'warnings' => $warnings
				);
			}
		}
	}
	return $windows;
}

function tpp_muhurtham_baseline_rules()
{
	return array(
		array('factor'=>'tithi','values'=>array(4,9,14,19,24,29),'effect'=>'avoid','weight'=>-6,'scope'=>'window'),
		array('factor'=>'tithi','values'=>array(30),'effect'=>'avoid','weight'=>-8,'scope'=>'window'),
		array('factor'=>'karana','value'=>'Vishti','effect'=>'avoid','weight'=>-10,'scope'=>'window'),
		array('factor'=>'weekday','values'=>array(1,3,4,5),'effect'=>'prefer','weight'=>4,'scope'=>'day'),
		array('factor'=>'yoga','values'=>'bad','effect'=>'avoid','weight'=>-6,'scope'=>'window'),
		array('factor'=>'lunar_month','values'=>'adhika','effect'=>'avoid','weight'=>-10,'scope'=>'day')
	);
}

function tpp_muhurtham_load_rule_set($db, $eventCode, $tradition)
{
	$eventConfig = array('min_window_minutes'=>30,'allow_adhika'=>false,'use_balam'=>true,'use_lagna'=>false,'rule_set_version'=>'general-0');
	if (!($db instanceof mysqli)) {
		return array('config'=>$eventConfig,'rules'=>tpp_muhurtham_baseline_rules(),'blackouts'=>array());
	}
	$eventStmt = $db->prepare('SELECT id FROM muhurtham_event_types WHERE code=?');
	$eventStmt->bind_param('s',$eventCode);
	$eventStmt->execute();
	$eventStmt->bind_result($eventId);
	if (!$eventStmt->fetch()) {
		$eventStmt->close();
		throw new InvalidArgumentException('Unknown Muhurtham event code: '.$eventCode);
	}
	$eventStmt->close();
	$configStmt = $db->prepare(
		'SELECT min_window_minutes,allow_adhika,use_balam,use_lagna,rule_set_version
		 FROM muhurtham_event_config WHERE event_type_id=?'
	);
	$configStmt->bind_param('i',$eventId);
	$configStmt->execute();
	$configStmt->bind_result($minimum,$allowAdhika,$useBalam,$useLagna,$version);
	if ($configStmt->fetch()) {
		$eventConfig = array(
			'min_window_minutes'=>(int)$minimum,
			'allow_adhika'=>(bool)$allowAdhika,
			'use_balam'=>(bool)$useBalam,
			'use_lagna'=>(bool)$useLagna,
			'rule_set_version'=>$version
		);
	}
	$configStmt->close();
	$ruleStmt = $db->prepare(
		'SELECT factor,value_idx,value_code,effect,weight,scope,reference_status,rule_set_version
		 FROM muhurtham_rules WHERE event_type_id=? AND tradition=? ORDER BY id'
	);
	$ruleStmt->bind_param('is',$eventId,$tradition);
	$ruleStmt->execute();
	$ruleResult = $ruleStmt->get_result();
	$rules = array();
	while ($row = $ruleResult->fetch_assoc()) {
		$rules[] = $row;
	}
	$ruleStmt->close();
	$blackoutStmt = $db->prepare(
		'SELECT name,rule_type,params_json,reference_status FROM muhurtham_blackouts
		 WHERE event_type_id IS NULL OR event_type_id=? ORDER BY id'
	);
	$blackoutStmt->bind_param('i',$eventId);
	$blackoutStmt->execute();
	$blackoutResult = $blackoutStmt->get_result();
	$blackouts = array();
	while ($row = $blackoutResult->fetch_assoc()) {
		$row['params'] = json_decode($row['params_json'],true);
		if (!is_array($row['params'])) {
			throw new RuntimeException('Invalid Muhurtham blackout parameters for '.$row['name'].'.');
		}
		$blackouts[] = $row;
	}
	$blackoutStmt->close();
	if (empty($rules)) {
		$rules = tpp_muhurtham_baseline_rules();
	}
	return array('config'=>$eventConfig,'rules'=>$rules,'blackouts'=>$blackouts);
}

function tpp_muhurtham_rule_matches($rule, $cell, $segments, $from, $to)
{
	$factor = $rule['factor'];
	$wantedIndex = isset($rule['value_idx']) && $rule['value_idx'] !== null
		? (int)$rule['value_idx']
		: null;
	$wantedCode = strtolower((string)($rule['value_code'] ?? ''));
	$legacyValues = $rule['values'] ?? null;
	if ($legacyValues !== null && !is_array($legacyValues) && $factor !== 'lunar_month') {
		$legacyValues = array($legacyValues);
	}
	if ($factor === 'weekday') {
		return $wantedIndex !== null
			? (int)$cell['weekday'] === $wantedIndex
			: in_array((int)$cell['weekday'],array_map('intval',(array)$legacyValues),true);
	}
	if ($factor === 'tamil_month') {
		return $wantedIndex !== null
			? (int)$cell['tamil_date']['month_idx'] === $wantedIndex
			: in_array((int)$cell['tamil_date']['month_idx'],array_map('intval',(array)$legacyValues),true);
	}
	if ($factor === 'lunar_month') {
		if ($wantedCode === 'adhika' || $legacyValues === 'adhika') return !empty($cell['lunar']['is_adhika']);
		return $wantedIndex !== null
			? (int)($cell['lunar']['month_idx'] ?? 0) === $wantedIndex
			: in_array((int)($cell['lunar']['month_idx'] ?? 0),array_map('intval',(array)$legacyValues),true);
	}
	$matched = array();
	foreach (($segments[$factor] ?? array()) as $segment) {
		$start = strtotime($segment['start']);
		$end = strtotime($segment['end']);
		if ($start === false || $end === false || tpp_segment_overlap($start,$end,$from,$to) <= 0) continue;
		$indices = $wantedIndex === null ? array_map('intval',(array)$legacyValues) : array($wantedIndex);
		$indexMatches = $wantedIndex === null && $legacyValues === null
			? true
			: in_array((int)$segment['idx'],$indices,true);
		$codeMatches = $wantedCode === '';
		if ($wantedCode !== '') {
			$name = $segment['name'] ?? '';
			if (is_array($name)) $name = $name['en'] ?? $name['ta'] ?? '';
			$codeMatches = strtolower((string)$name) === $wantedCode
				|| strtolower((string)($segment['quality'] ?? '')) === $wantedCode
				|| ($wantedCode === 'vishti' && !empty($segment['is_vishti']));
		}
		if ($indexMatches && $codeMatches) {
			$matched[] = array(max($from,$start),min($to,$end));
		}
	}
	return $matched;
}

function tpp_muhurtham_blackout_reasons($blackouts, $cell, $date)
{
	$reasons = array();
	foreach ($blackouts as $blackout) {
		$params = $blackout['params'];
		$matches = false;
		if ($blackout['rule_type'] === 'adhika') {
			$matches = !empty($cell['lunar']['is_adhika']);
		} elseif ($blackout['rule_type'] === 'tamil_month') {
			$months = $params['months'] ?? (isset($params['month_idx']) ? array($params['month_idx']) : array());
			$matches = in_array((int)$cell['tamil_date']['month_idx'],array_map('intval',(array)$months),true);
		} elseif ($blackout['rule_type'] === 'lunar_month') {
			$months = $params['months'] ?? (isset($params['month_idx']) ? array($params['month_idx']) : array());
			$matches = in_array((int)($cell['lunar']['month_idx'] ?? 0),array_map('intval',(array)$months),true);
		} elseif ($blackout['rule_type'] === 'date_range_by_sun_nakshatra') {
			$start = $params['from'] ?? null;
			$end = $params['to'] ?? null;
			$nakshatraIdx = (int)($params['sun_nakshatra_idx'] ?? 0);
			if ($start === null || $end === null || $nakshatraIdx < 1 || $nakshatraIdx > 27) {
				throw new RuntimeException('Sun-nakshatra blackout parameters are incomplete: '.$blackout['name']);
			}
			$matches = $date >= $start && $date <= $end;
			if ($matches) {
				$matches = false;
				foreach (($cell['segments']['sun_nakshatra'] ?? array()) as $segment) {
					if ((int)$segment['idx'] === $nakshatraIdx) {
						$matches = true;
						break;
					}
				}
			}
		} elseif ($blackout['rule_type'] === 'custom') {
			throw new RuntimeException('Custom Muhurtham blackout requires an event-specific matcher: '.$blackout['name']);
		} else {
			throw new RuntimeException('Unsupported Muhurtham blackout type: '.$blackout['rule_type']);
		}
		if ($matches) $reasons[] = $blackout['name'].' blackout';
	}
	return $reasons;
}

function tpp_muhurtham_balam_blackouts($window, $segments, $options)
{
	$points = array((int)$window['start'],(int)$window['end']);
	foreach (array('moon_rasi','nakshatra') as $element) {
		foreach (($segments[$element] ?? array()) as $segment) {
			$start = strtotime($segment['start']);
			$end = strtotime($segment['end']);
			if ($start !== false && $end !== false && $start < $window['end'] && $end > $window['start']) {
				$points[] = max($start,(int)$window['start']);
				$points[] = min($end,(int)$window['end']);
			}
		}
	}
	$points = array_values(array_unique($points));
	sort($points,SORT_NUMERIC);
	$blackouts = array();
	for ($index=0;$index<count($points)-1;$index++) {
		$start = $points[$index];
		$end = $points[$index+1];
		if ($end <= $start) continue;
		$midpoint = ($start+$end)/2;
		$moonRasi = null;
		$nakshatra = null;
		foreach (($segments['moon_rasi'] ?? array()) as $segment) {
			if (strtotime($segment['start']) <= $midpoint && strtotime($segment['end']) > $midpoint) {
				$moonRasi = (int)$segment['idx'];
				break;
			}
		}
		foreach (($segments['nakshatra'] ?? array()) as $segment) {
			if (strtotime($segment['start']) <= $midpoint && strtotime($segment['end']) > $midpoint) {
				$nakshatra = (int)$segment['idx'];
				break;
			}
		}
		if ($moonRasi === null || $nakshatra === null) continue;
		foreach (array(1,2) as $person) {
			$birthRasi = (int)($options['birth_rasi_'.$person] ?? 0);
			$birthStar = (int)($options['birth_nakshatra_'.$person] ?? 0);
			if ($birthRasi && $birthStar
				&& tpp_chandra_balam($birthRasi,$moonRasi) === 'bad'
				&& tpp_tara_balam($birthStar,$nakshatra)['quality'] === 'bad') {
				$blackouts[] = array($start,$end);
				break;
			}
		}
	}
	return $blackouts;
}

function tpp_day_bad_periods($weekday, $sunrise, $sunset)
{
	$config = tpp_load_config();
	$periodRules = $config['period_rules'];
	$rahu = $periodRules['rahu_slots'];
	$yama = $periodRules['yamagandam_slots'];
	$kuligai = $periodRules['kuligai_slots'];
	$durmuhurtham = $periodRules['durmuhurtham']['segments'];
	$blackouts = array();
	foreach (array(
		array(8,$rahu[$weekday]),
		array(8,$yama[$weekday]),
		array(8,$kuligai[$weekday])
	) as $period) {
		$start = $sunrise + (int)round(($sunset-$sunrise)*($period[1]-1)/$period[0]);
		$end = $sunrise + (int)round(($sunset-$sunrise)*$period[1]/$period[0]);
		$blackouts[] = array($start,$end);
	}
	foreach ($durmuhurtham[$weekday] as $slot) {
		$start = $sunrise + (int)round(($sunset-$sunrise)*($slot-1)/15);
		$end = $sunrise + (int)round(($sunset-$sunrise)*$slot/15);
		$blackouts[] = array($start,$end);
	}
	return $blackouts;
}

function tpp_muhurtham_find($eventCode, $from, $to, $location, $opts = array())
{
	$eventCode = strtoupper(trim((string)$eventCode));
	$tradition = (string)($opts['tradition'] ?? 'general');
	$timezoneName = (string)($location['timezone'] ?? 'Asia/Kolkata');
	$timezone = new DateTimeZone($timezoneName);
	$current = DateTimeImmutable::createFromFormat('!Y-m-d',$from,$timezone);
	$last = DateTimeImmutable::createFromFormat('!Y-m-d',$to,$timezone);
	if (!$current || !$last || $current->format('Y-m-d') !== $from || $last->format('Y-m-d') !== $to || $current > $last) {
		throw new InvalidArgumentException('Invalid Muhurtham date range.');
	}
	$eventTypes = array('MARRIAGE','GRIHA_PRAVESAM','NAMAKARANAM','ANNAPRASANA','KARNA_VEDHA','UPANAYANAM',
		'VEHICLE','BUSINESS_START','LAND_PURCHASE','SEEMANTHAM','VIDYARAMBHAM','TRAVEL_START');
	if (!in_array($eventCode,$eventTypes,true)) throw new InvalidArgumentException('Unknown Muhurtham event code: '.$eventCode);
	if ($current->diff($last)->days > 365) throw new InvalidArgumentException('Muhurtham searches are limited to 366 calendar days.');
	$ruleSet = tpp_muhurtham_load_rule_set($opts['db'] ?? null,$eventCode,$tradition);
	$eventConfig = $ruleSet['config'];
	if (!empty($opts['use_lagna']) || !empty($eventConfig['use_lagna'])) {
		throw new RuntimeException('Lagna filtering is configured but its sidereal ascendant provider is unavailable.');
	}
	$includeUnverified = true;
	if (array_key_exists('include_unverified',$opts)) {
		$parsedIncludeUnverified = filter_var($opts['include_unverified'],FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
		if ($parsedIncludeUnverified === null) throw new InvalidArgumentException('include_unverified must be true or false.');
		$includeUnverified = $parsedIncludeUnverified;
	}
	if (!$includeUnverified) {
		$ruleSet['rules'] = array_values(array_filter($ruleSet['rules'],function($rule) {
			return ($rule['reference_status'] ?? 'unverified') === 'verified';
		}));
	}
	$locationId = (int)($opts['location_id'] ?? 0);
	$monthGrids = array();
	$dayCells = array();
	$monthCursor = $current->modify('first day of this month');
	while ($monthCursor <= $last) {
		$monthKey = $monthCursor->format('Y-m');
		$gridOptions = $opts;
		$gridOptions['lang'] = 'both';
		$gridOptions['include'] = 'gowri';
		$gridOptions['location_id'] = $locationId;
		$monthGrids[$monthKey] = tpp_month_grid(
			(int)$monthCursor->format('Y'),
			(int)$monthCursor->format('n'),
			$location,
			$gridOptions
		);
		foreach ($monthGrids[$monthKey]['weeks'] as $week) {
			foreach ($week as $dayCell) {
				if ($dayCell !== null) $dayCells[$dayCell['date']] = $dayCell;
			}
		}
		$monthCursor = $monthCursor->modify('+1 month');
	}
	$minorEvents = array('NAMAKARANAM','ANNAPRASANA','KARNA_VEDHA','UPANAYANAM','VEHICLE',
		'BUSINESS_START','LAND_PURCHASE','SEEMANTHAM','VIDYARAMBHAM','TRAVEL_START');
	$hasBalamProfile = false;
	foreach (array(1,2) as $person) {
		$birthRasi = (int)($opts['birth_rasi_'.$person] ?? 0);
		$birthStar = (int)($opts['birth_nakshatra_'.$person] ?? 0);
		if (($birthRasi && ($birthRasi < 1 || $birthRasi > 12))
			|| ($birthStar && ($birthStar < 1 || $birthStar > 27))) {
			throw new InvalidArgumentException('Birth rasi must be 1..12 and birth nakshatra must be 1..27.');
		}
		$hasBalamProfile = $hasBalamProfile || ($birthRasi && $birthStar);
	}
	$allowedWeekdays = $opts['allowed_weekdays'] ?? array();
	if (is_string($allowedWeekdays)) $allowedWeekdays = explode(',',$allowedWeekdays);
	$allowedWeekdays = array_map('intval',(array)$allowedWeekdays);
	foreach ($allowedWeekdays as $allowedWeekday) {
		if ($allowedWeekday < 0 || $allowedWeekday > 6) throw new InvalidArgumentException('allowed_weekdays values must be 0..6.');
	}
	$excludedMonths = $opts['excluded_tamil_months'] ?? array();
	if (is_string($excludedMonths)) $excludedMonths = explode(',',$excludedMonths);
	$excludedMonths = array_map('intval',(array)$excludedMonths);
	foreach ($excludedMonths as $excludedMonth) {
		if ($excludedMonth < 1 || $excludedMonth > 12) throw new InvalidArgumentException('excluded_tamil_months values must be 1..12.');
	}
	foreach (array('earliest_time','latest_time') as $timeOption) {
		if (isset($opts[$timeOption]) && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/',$opts[$timeOption])) {
			throw new InvalidArgumentException($timeOption.' must use HH:MM or HH:MM:SS.');
		}
	}
	$fixedRowsByWeekday = array();
	$results = array();
	while ($current <= $last) {
		$next = $current->modify('+1 day');
		$date = $current->format('Y-m-d');
		$cell = $dayCells[$date] ?? null;
		if ($cell === null) throw new RuntimeException('Month grid is missing Muhurtham date '.$date.'.');
		$instant = function($value) {
			$timestamp = strtotime($value);
			if ($timestamp === false) throw new RuntimeException('Invalid Panchang segment instant.');
			return $timestamp;
		};
		$sunrise = $instant($cell['kala_windows']['sunrise']['start']);
		$sunset = $instant($cell['kala_windows']['sunset']['start']);
		$nextSunriseInfo = tpp_date_sun_info($next->getTimestamp(),$location['latitude'],$location['longitude'],$timezoneName);
		if (!isset($nextSunriseInfo['sunrise']) || !is_int($nextSunriseInfo['sunrise'])) {
			throw new RuntimeException('Unable to calculate next sunrise for '.$date.'.');
		}
		$nextSunrise = (int)$nextSunriseInfo['sunrise'];
		$weekday = (int)$current->format('w');
		$daySegments = $cell['segments'];
		$blackouts = tpp_day_bad_periods($weekday,$sunrise,$sunset);
		foreach (($cell['varjyam'] ?? array()) as $period) {
			$varjyamStart = new DateTimeImmutable($date.' '.$period['start'],$timezone);
			$varjyamEnd = new DateTimeImmutable($date.' '.$period['end'],$timezone);
			if ($varjyamEnd <= $varjyamStart) $varjyamEnd = $varjyamEnd->modify('+1 day');
			$blackouts[] = array($varjyamStart->getTimestamp(),$varjyamEnd->getTimestamp());
		}
		if (isset($opts['db']) && $opts['db'] instanceof mysqli
			&& ($configSettings = tpp_load_config()['settings'] ?? array())
			&& ($configSettings['nalla_neram_mode'] ?? '') === 'fixed_weekday_table'
			&& !isset($fixedRowsByWeekday[$weekday])) {
			$stmt = $opts['db']->prepare(
				'SELECT is_night,start_time,end_time,reference_status FROM nalla_neram_fixed WHERE weekday=?'
			);
			$stmt->bind_param('i',$weekday);
			$stmt->execute();
			$stmt->bind_result($night,$startTime,$endTime,$status);
			$fixedRowsByWeekday[$weekday] = array();
			while ($stmt->fetch()) {
				$fixedRowsByWeekday[$weekday][] = array(
					'is_night'=>(int)$night,'start_time'=>$startTime,'end_time'=>$endTime,'reference_status'=>$status
				);
			}
			$stmt->close();
		}
		$windows = tpp_nalla_neram(
			$weekday,$sunrise,$sunset,$nextSunrise,$blackouts,20,null,
			$fixedRowsByWeekday[$weekday] ?? array(),$timezoneName
		);
		$hardRejects = array();
		if (!empty($cell['lunar']['is_adhika']) && empty($eventConfig['allow_adhika'])
			&& !in_array($eventCode,$minorEvents,true)) {
			$hardRejects[] = 'Adhika lunar month is not allowed for this event.';
		}
		if (!empty($allowedWeekdays) && !in_array($weekday,$allowedWeekdays,true)) {
			$hardRejects[] = 'Weekday is not in the allowed_weekdays list.';
		}
		if (in_array((int)$cell['tamil_date']['month_idx'],$excludedMonths,true)) {
			$hardRejects[] = 'Tamil month is excluded by the request.';
		}
		$hardRejects = array_merge(
			$hardRejects,
			tpp_muhurtham_blackout_reasons($ruleSet['blackouts'],$cell,$date)
		);
		$score = 0;
		$reasons = array();
		$penalties = array();
		$dayScopeRules = array();
		$windowScopeRules = array();
		foreach ($ruleSet['rules'] as $rule) {
			if (($rule['scope'] ?? 'day') === 'day') $dayScopeRules[] = $rule;
			else $windowScopeRules[] = $rule;
		}
		foreach ($dayScopeRules as $rule) {
			$matched = tpp_muhurtham_rule_matches($rule,$cell,$daySegments,$sunrise,$sunset);
			if (!$matched) continue;
			$effect = $rule['effect'];
			$weight = (int)$rule['weight'];
			$label = ucfirst($rule['factor']).' rule matched';
			if ($effect === 'forbid') {
				$hardRejects[] = $label.'.';
			} elseif ($effect === 'prefer' || $effect === 'avoid') {
				$score += $weight;
				$target = $effect === 'prefer' ? 'reasons' : 'penalties';
				${$target}[] = $label.' ('.($weight >= 0 ? '+' : '').$weight.')';
			}
		}
		$workingWindows = array();
		foreach ($windows as $window) {
			$start = (int)$window['start'];
			$end = (int)$window['end'];
			if (!empty($opts['earliest_time'])) {
				$earliest = new DateTimeImmutable($date.' '.$opts['earliest_time'],$timezone);
				$start = max($start,$earliest->getTimestamp());
			}
			if (!empty($opts['latest_time'])) {
				$latest = new DateTimeImmutable($date.' '.$opts['latest_time'],$timezone);
				$end = min($end,$latest->getTimestamp());
			}
			if ($end > $start) $workingWindows[] = array('start'=>$start,'end'=>$end,'label'=>$window['label']);
		}
		if ($hasBalamProfile && !empty($eventConfig['use_balam'])) {
			$balamWindows = array();
			foreach ($workingWindows as $window) {
				$bad = tpp_muhurtham_balam_blackouts($window,$daySegments,$opts);
				foreach (tpp_subtract_windows(array(array($window['start'],$window['end'])),$bad) as $piece) {
					$balamWindows[] = array('start'=>$piece[0],'end'=>$piece[1],'label'=>$window['label']);
				}
			}
			$workingWindows = $balamWindows;
		}
		foreach ($windowScopeRules as $rule) {
			$ruleMatched = false;
			$nextWindows = array();
			foreach ($workingWindows as $window) {
				$matches = tpp_muhurtham_rule_matches($rule,$cell,$daySegments,$window['start'],$window['end']);
				if (!empty($matches)) $ruleMatched = true;
				if ($rule['effect'] === 'forbid' && !empty($matches)) {
					foreach (tpp_subtract_windows(array(array($window['start'],$window['end'])),$matches) as $piece) {
						$nextWindows[] = array('start'=>$piece[0],'end'=>$piece[1],'label'=>$window['label']);
					}
				} else {
					$nextWindows[] = $window;
				}
			}
			$workingWindows = $nextWindows;
			if ($ruleMatched && ($rule['effect'] === 'prefer' || $rule['effect'] === 'avoid')) {
				$weight = (int)$rule['weight'];
				$score += $weight;
				$target = $rule['effect'] === 'prefer' ? 'reasons' : 'penalties';
				${$target}[] = ucfirst($rule['factor']).' rule matched ('.($weight >= 0 ? '+' : '').$weight.')';
			}
		}
		$minimum = (int)($opts['min_window_minutes'] ?? $eventConfig['min_window_minutes']);
		$workingWindows = array_values(array_filter($workingWindows,function($window) use ($minimum) {
			return ($window['end']-$window['start'])/60 >= $minimum;
		}));
		if (!empty($hardRejects)) $workingWindows = array();
		if (empty($workingWindows) && empty($hardRejects)) {
			$hardRejects[] = 'No clean window meets the minimum duration.';
		}
		$resultWindows = array();
		foreach ($workingWindows as $window) {
			$resultWindows[] = array(
				'start' => (new DateTimeImmutable('@'.$window['start']))->setTimezone($timezone)->format('Y-m-d\TH:i:sP'),
				'end' => (new DateTimeImmutable('@'.$window['end']))->setTimezone($timezone)->format('Y-m-d\TH:i:sP'),
				'labels' => array($window['label'])
			);
		}
		$statuses = array_map(function($rule) { return $rule['reference_status'] ?? 'unverified'; },$ruleSet['rules']);
		$referenceStatus = empty($statuses) || in_array('unverified',$statuses,true) || in_array('needs_calibration',$statuses,true)
			? 'unverified'
			: (in_array('corroborated',$statuses,true) ? 'corroborated' : 'verified');
		$warnings = array();
		if (in_array($eventCode,$minorEvents,true)) {
			$warnings[] = 'No event-specific rules loaded; baseline rules only.';
		}
		if ($referenceStatus !== 'verified') {
			$warnings[] = 'Uses '.$referenceStatus.' rule set: '.$eventCode.' '.$eventConfig['rule_set_version'].'.';
		}
		foreach ($windows as $nallaWindow) {
			foreach (($nallaWindow['warnings'] ?? array()) as $warning) $warnings[] = $warning;
		}
		if (empty($ruleSet['rules'])) $warnings[] = 'No verified Muhurtham rules remain for the selected tradition.';
		$results[] = array(
			'date' => $date,
			'score' => $score,
			'windows' => $resultWindows,
			'reasons' => $reasons,
			'penalties' => $penalties,
			'hard_rejects' => array_values(array_unique($hardRejects)),
			'warnings' => array_values(array_unique($warnings)),
			'reference_status' => $referenceStatus
		);
		$current = $next;
	}
	usort($results, function($a,$b) {
		if ($a['score'] !== $b['score']) return $b['score'] <=> $a['score'];
		return strcmp($a['date'],$b['date']);
	});
	return $results;
}

function tpp_builtin_reference_names()
{
	$names = array();
	$referenceData = array(
		'tithi'=>array(
			'ta'=>array(
				'பிரதமை','துவிதியை','திருதியை','சதுர்த்தி','பஞ்சமி','சஷ்டி','சப்தமி',
				'அஷ்டமி','நவமி','தசமி','ஏகாதசி','துவாதசி','திரயோதசி','சதுர்த்தசி','பௌர்ணமி',
				'பிரதமை','துவிதியை','திருதியை','சதுர்த்தி','பஞ்சமி','சஷ்டி','சப்தமி',
				'அஷ்டமி','நவமி','தசமி','ஏகாதசி','துவாதசி','திரயோதசி','சதுர்த்தசி','அமாவாசை'
			),
			'en'=>array(
				'Prathame','Dwithiya','Thrithiya','Chathurthi','Panchami','Shashti','Saptami',
				'Ashtami','Navami','Dashami','Ekadashi','Dwadashi','Thrayodashi','Chaturdashi','Poornima',
				'Prathame','Dwithiya','Thrithiya','Chathurthi','Panchami','Shashti','Saptami',
				'Ashtami','Navami','Dashami','Ekadashi','Dwadashi','Thrayodashi','Chaturdashi','Amavasya'
			)
		),
		'nakshatra'=>array(
			'ta'=>array(
				'அசுவினி','பரணி','கிருத்திகை','ரோகிணி','மிருகசிரீஷம்','திருவாதிரை','புனர்பூசம்',
				'பூசம்','ஆயில்யம்','மகம்','பூரம்','உத்திரம்','ஹஸ்தம்','சித்திரை','சுவாதி',
				'விசாகம்','அனுஷம்','கேட்டை','மூலம்','பூராடம்','உத்திராடம்','திருவோணம்',
				'அவிட்டம்','சதயம்','பூரட்டாதி','உத்திரட்டாதி','ரேவதி'
			),
			'en'=>array(
				'Aswini','Bharani','Krithika','Rohini','Mrigashirsha','Arudra','Punarvasu',
				'Pushyami','Ashlesha','Magha','Poorva Phalguni','Uthra Phalguni','Hastha','Chitra','Swaathi',
				'Vishaakha','Anuraadha','Jyeshta','Moola','Poorva Ashaada','Uthra Ashaada','Shraavan',
				'Dhanishta','Shathabhisha','Poorva Bhadrapada','Uthra Bhadrapada','Revathi'
			)
		),
		'yoga'=>array(
			'ta'=>array(
				'விஷ்கம்பம்','ப்ரீதி','ஆயுஷ்மான்','செளபாக்யம்','சோபனம்','அதிகண்டம்','சுகர்மம்',
				'திருதி','சூலம்','கண்டம்','விருத்தி','துருவம்','வ்யாகதம்','ஹர்ஷணம்','வஜ்ரம்',
				'சித்தி','வியதீபாதம்','வரீயான்','பரிகம்','சிவம்','சித்தம்','சாத்தியம்',
				'சுபம்','சுப்பிரம்','பிராம்மியம்','ஐந்திரம்','வைதிருதி'
			),
			'en'=>array(
				'Vishkambha','Prithi','Ayushman','Saubhagya','Sobhana','Atiganda','Sukarman',
				'Dhrithi','Soola','Ganda','Vridhi','Dhruva','Vyaghata','Harshana','Vajra',
				'Siddhi','Vyatipata','Variyan','Parigha','Siva','Siddha','Sadhya',
				'Subha','Sukla','Bramha','Indra','Vaidhruthi'
			)
		)
	);
	foreach ($referenceData as $element=>$languages) {
		foreach ($languages['ta'] as $offset=>$nameTa) {
			$idx = $offset + 1;
			$names[$element][$idx] = array(
				'ta'=>$nameTa,
				'en'=>$languages['en'][$offset],
				'quality'=>null,
				'nature'=>null,
				'is_vishti'=>null
			);
		}
	}

	$lunarMonths = array(
		array('சைத்ரம்','Chaitra'),
		array('வைசாகம்','Vaishakha'),
		array('ஜ்யேஷ்டம்','Jyeshtha'),
		array('ஆஷாடம்','Ashadha'),
		array('ஸ்ராவணம்','Shravana'),
		array('பாத்ரபதம்','Bhadrapada'),
		array('ஆஸ்வயுஜம்','Ashwayuja'),
		array('கார்த்திகம்','Kartika'),
		array('மார்கசீர்ஷம்','Margashirsha'),
		array('புஷ்யம்','Pushya'),
		array('மாகம்','Magha'),
		array('பால்குணம்','Phalguna')
	);
	foreach ($lunarMonths as $offset=>$month) {
		$names['lunar_month'][$offset+1] = array(
			'ta'=>$month[0],'en'=>$month[1],'quality'=>null,'nature'=>null,'is_vishti'=>null
		);
	}

	$karanaNames = array(
		'Bava'=>'பவ',
		'Balava'=>'பாலவ',
		'Kaulava'=>'கௌலவ',
		'Taitula'=>'தைதுலை',
		'Garaja'=>'கரசை',
		'Vanija'=>'வணிசை',
		'Vishti'=>'பத்தரை'
	);
	for ($idx=1;$idx<=60;$idx++) {
		if ($idx === 1) {
			$nameEn = 'Kimstughna';
			$nameTa = 'கிம்ஸ்துக்கினம்';
		} elseif ($idx >= 58) {
			$fixedKaranas = array(
				58=>array('Shakuni','சகுனி'),
				59=>array('Chatushpada','சதுஷ்பாத'),
				60=>array('Nagava','நாகவ')
			);
			$nameEn = $fixedKaranas[$idx][0];
			$nameTa = $fixedKaranas[$idx][1];
		} else {
			$repeating = array_keys($karanaNames);
			$nameEn = $repeating[($idx-2)%count($repeating)];
			$nameTa = $karanaNames[$nameEn];
		}
		$names['karana'][$idx] = array(
			'ta'=>$nameTa,
			'en'=>$nameEn,
			'quality'=>null,
			'nature'=>null,
			'is_vishti'=>$nameEn === 'Vishti'
		);
	}

	return $names;
}

function tpp_export_reference_names($db)
{
	$references = tpp_builtin_reference_names();
	if (!($db instanceof mysqli)) return $references;
	static $cache = array();
	$cacheKey = spl_object_hash($db);
	if (isset($cache[$cacheKey])) return $cache[$cacheKey];
	$missingTables = array();
	foreach (array(
		'tithi'=>array('ref_tithis','nature'),
		'nakshatra'=>array('ref_nakshatras',''),
		'yoga'=>array('ref_yogas','quality'),
		'karana'=>array('ref_karanas','is_vishti'),
		'lunar_month'=>array('ref_lunar_months','')
	) as $element=>$definition) {
		$table = $definition[0];
		$extra = $definition[1] === '' ? '' : ','.$definition[1];
		try {
			$result = $db->query('SELECT idx,name_ta,name_en'.$extra.' FROM '.$table.' ORDER BY idx');
		} catch (mysqli_sql_exception $exception) {
			if ((int)$exception->getCode() !== 1146) throw $exception;
			$missingTables[] = $table;
			continue;
		}
		if (!($result instanceof mysqli_result)) {
			throw new RuntimeException('Unable to load Panchang reference names from '.$table.'.');
		}
		while ($row = $result->fetch_assoc()) {
			$idx = (int)$row['idx'];
			if (!isset($references[$element][$idx])) {
				$references[$element][$idx] = array(
					'ta'=>null,'en'=>null,'quality'=>null,'nature'=>null,'is_vishti'=>null
				);
			}
			if (isset($row['name_ta']) && $row['name_ta'] !== '') $references[$element][$idx]['ta'] = $row['name_ta'];
			if (isset($row['name_en']) && $row['name_en'] !== '') $references[$element][$idx]['en'] = $row['name_en'];
			if (isset($row['quality'])) $references[$element][$idx]['quality'] = $row['quality'];
			if (isset($row['nature'])) $references[$element][$idx]['nature'] = $row['nature'];
			if (array_key_exists('is_vishti',$row) && $row['is_vishti'] !== null) {
				$references[$element][$idx]['is_vishti'] = (bool)$row['is_vishti'];
			}
		}
		$result->free();
	}
	if (!empty($missingTables)) {
		$references['_warnings'] = array(
			'Missing database reference tables: '.implode(', ',$missingTables)
				.'. Built-in Tamil and English names are being used; apply migrations/20261215_panchang_reference_names.sql to install them.'
		);
	}
	$cache[$cacheKey] = $references;
	return $references;
}

function tpp_export_name($references, $element, $index, $language)
{
	$name = $references[$element][$index] ?? array();
	$fallback = ucfirst(str_replace('_',' ',$element)).' '.$index;
	if ($language === 'ta') {
		$tamilPrefixes = array(
			'tithi'=>'திதி',
			'nakshatra'=>'நட்சத்திரம்',
			'yoga'=>'யோகம்',
			'karana'=>'கரணம்',
			'lunar_month'=>'சந்திர மாதம்'
		);
		return $name['ta'] ?? (($tamilPrefixes[$element] ?? $fallback).' '.$index);
	}
	if ($language === 'en') return $name['en'] ?? $fallback;
	return array('ta'=>$name['ta'] ?? $fallback,'en'=>$name['en'] ?? $fallback);
}

function tpp_normalize_language($language)
{
	$language = strtolower((string)$language);
	$language = array('tamil'=>'ta','english'=>'en')[$language] ?? $language;
	if (!in_array($language,array('ta','en','both'),true)) {
		throw new InvalidArgumentException('Language must be ta, en, or both.');
	}
	return $language;
}

function tpp_export_day_segments($segments, $from, $to, $references, $language, $timezone)
{
	$timezone = new DateTimeZone($timezone);
	$result = array();
	foreach ($segments as $segment) {
		if ((int)$segment['end'] <= $from || (int)$segment['start'] >= $to) continue;
		$idx = (int)($segment['index'] ?? $segment['idx'] ?? 0);
		$result[] = array(
			'idx'=>$idx,
			'name'=>tpp_export_name($references,$segment['element'],$idx,$language),
			'start'=>(new DateTimeImmutable('@'.(int)$segment['start']))->setTimezone($timezone)->format('Y-m-d\TH:i:sP'),
			'end'=>(new DateTimeImmutable('@'.(int)$segment['end']))->setTimezone($timezone)->format('Y-m-d\TH:i:sP'),
			'period_id'=>$segment['period_id'] ?? null,
			'quality'=>$references[$segment['element']][$idx]['quality'] ?? null,
			'is_vishti'=>$references[$segment['element']][$idx]['is_vishti'] ?? null
		);
	}
	return $result;
}

function tpp_month_grid($year, $month, $location, $opts = array())
{
	if (!checkdate((int)$month,1,(int)$year)) {
		throw new InvalidArgumentException('Month grid requires a valid Gregorian year and month.');
	}
	if (!isset($location['latitude'],$location['longitude'])) {
		throw new InvalidArgumentException('Month grid requires location latitude and longitude.');
	}
	if ((float)$location['latitude'] < -90 || (float)$location['latitude'] > 90
		|| (float)$location['longitude'] < -180 || (float)$location['longitude'] > 180) {
		throw new InvalidArgumentException('Month grid location coordinates are out of range.');
	}
	$timezoneName = (string)($location['timezone'] ?? '');
	try {
		$timezone = new DateTimeZone($timezoneName);
	} catch (Exception $exception) {
		throw new InvalidArgumentException('Month grid requires a valid location timezone.',0,$exception);
	}
	require_once __DIR__.'/tamil_panchang_extension.php';
	$start = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-01', $year, $month), $timezone);
	$end = $start->modify('+1 month');
	$samples = tpe_get_month_ephemeris_samples($start->format('Y-m-d'),$timezoneName);
	$samples = tpe_add_unwrapped_angles($samples);
	foreach ($samples as &$sample) {
		$sample['yoga_unwrapped'] = $sample['sun_unwrapped'] + $sample['moon_unwrapped'];
	}
	unset($sample);
	$elementSegments = array(
		'tithi'=>tpe_build_element_segments($samples,'elongation_unwrapped',30),
		'nakshatra'=>tpe_build_element_segments($samples,'moon_unwrapped',27),
		'yoga'=>tpe_build_element_segments($samples,'yoga_unwrapped',27),
		'karana'=>tpe_build_element_segments($samples,'elongation_unwrapped',60),
		'moon_rasi'=>tpe_build_element_segments($samples,'moon_unwrapped',12),
		'sun_nakshatra'=>tpe_build_element_segments($samples,'sun_unwrapped',27)
	);
	foreach ($elementSegments as $element=>$segments) {
		foreach ($segments as &$segment) $segment['element'] = $element;
		unset($segment);
		$elementSegments[$element] = $segments;
	}
	$lunarMonthIndices = tpe_lunar_month_indices($samples);
	$tamilMonthStarts = tpe_expand_tamil_month_starts(
		$samples,array(),(float)$location['latitude'],(float)$location['longitude'],$timezoneName
	);
	$references = tpp_export_reference_names($opts['db'] ?? null);
	$language = tpp_normalize_language($opts['lang'] ?? 'both');
	$include = $opts['include'] ?? array('tithi','nakshatra','rahu','gowri','festivals');
	if (is_string($include)) $include = explode(',',$include);
	$include = array_map('trim',(array)$include);
	$validIncludes = array('tithi','nakshatra','rahu','gowri','festivals','muhurtham_days');
	foreach ($include as $item) {
		if (!in_array($item,$validIncludes,true)) throw new InvalidArgumentException('Unsupported month-grid include item: '.$item);
	}
	$requestedWeekStart = $opts['week_start'] ?? 'sun';
	if (!in_array($requestedWeekStart,array('sun','mon'),true)) {
		throw new InvalidArgumentException('week_start must be sun or mon.');
	}
	$festivalsByDate = array();
	if (($opts['db'] ?? null) instanceof mysqli && !empty($opts['location_id'])) {
		$festivalRows = tpp_load_festival_occurrences(
			$opts['db'],
			$start->format('Y-m-d'),
			$end->modify('-1 day')->format('Y-m-d'),
			(int)$opts['location_id']
		);
		foreach ($festivalRows as $festival) $festivalsByDate[$festival['date']][] = $festival;
	}
	if (in_array('festivals',$include,true)) {
		$extensionConfig = tpe_load_config();
		$gregorianMonthNames = array();
		for ($monthNumber=1;$monthNumber<=12;$monthNumber++) {
			$gregorianMonthNames[$monthNumber] = DateTimeImmutable::createFromFormat('!n',''.$monthNumber)->format('F');
		}
		$resolvedByDateCode = array();
		foreach ($festivalsByDate as $festivalDate=>$festivals) {
			foreach ($festivals as $festival) {
				$festival['icon_key'] = $festival['icon_key'] ?? tpe_get_festival_icon_key(
					$festival['code'],
					$festival['name_en'] ?? ''
				);
				$resolvedByDateCode[$festivalDate][$festival['code']] = $festival;
			}
		}
		$localizedFestivals = array();
		foreach (array('en','ta') as $locale) {
			foreach (tpe_get_month_festivals(
				$start->format('Y-m-d'),
				$extensionConfig,
				$locale,
				$gregorianMonthNames,
				$tamilMonthStarts,
				$timezoneName,
				(float)$location['latitude'],
				(float)$location['longitude'],
				$samples
			) as $festival) {
				$key = $festival['date'].'|'.$festival['code'];
				$localizedFestivals[$key][$locale] = $festival;
			}
		}
		foreach ($localizedFestivals as $key=>$localized) {
			$english = $localized['en'] ?? array();
			$tamil = $localized['ta'] ?? array();
			$festivalDate = $english['date'] ?? $tamil['date'];
			$code = $english['code'] ?? $tamil['code'];
			if (isset($resolvedByDateCode[$festivalDate][$code])) continue;
			$resolvedByDateCode[$festivalDate][$code] = array(
				'code'=>$code,
				'date'=>$festivalDate,
				'name_en'=>$english['name'] ?? $code,
				'name_ta'=>$tamil['name'] ?? $code,
				'reference_status'=>$english['reference_status'] ?? $tamil['reference_status'] ?? 'unverified',
				'note'=>$english['note'] ?? '',
				'warnings'=>$english['warnings'] ?? array(),
				'icon_key'=>$english['icon_key'] ?? $tamil['icon_key'] ?? 'star'
			);
		}
		$festivalsByDate = array();
		$allFestivals = array();
		foreach ($resolvedByDateCode as $festivalDate=>$festivals) {
			foreach ($festivals as $festival) {
				$festivalsByDate[$festivalDate][] = $festival;
				$allFestivals[] = $festival;
			}
		}
		if (($opts['db'] ?? null) instanceof mysqli) {
			$allFestivals = tpe_apply_festival_icon_key_overrides($opts['db'],$allFestivals);
			$festivalsByDate = array();
			foreach ($allFestivals as $festival) $festivalsByDate[$festival['date']][] = $festival;
		}
		foreach ($festivalsByDate as &$dayFestivals) {
			usort($dayFestivals,function($left,$right) { return strcmp($left['code'],$right['code']); });
		}
		unset($dayFestivals);
	}
	$weeks = array();
	$week = array();
	$weekStart = $requestedWeekStart === 'mon' ? 1 : 0;
	$firstWeekday = (int)$start->format('w');
	$leading = ($firstWeekday - $weekStart + 7) % 7;
	for ($i = 0; $i < $leading; $i++) {
		$week[] = null;
	}
	$config = tpp_load_config();
	$seenTamilMonths = array();
	$tamilYearIdx = null;
	$footnotes = array();
	$footnoteMap = array();
	$warnings = empty($references)
		? array('Reference name tables are unavailable; numeric labels are shown.')
		: (array)($references['_warnings'] ?? array());
	for ($day = $start; $day < $end; $day = $day->modify('+1 day')) {
		$weekday = (int)$day->format('w');
		$next = $day->modify('+1 day');
		$sunriseInfo = tpp_date_sun_info($day->getTimestamp(),$location['latitude'],$location['longitude'],$timezoneName);
		$nextSunriseInfo = tpp_date_sun_info($next->getTimestamp(),$location['latitude'],$location['longitude'],$timezoneName);
		if (!isset($sunriseInfo['sunrise'],$sunriseInfo['sunset'],$nextSunriseInfo['sunrise'])
			|| !is_int($sunriseInfo['sunrise']) || !is_int($sunriseInfo['sunset']) || !is_int($nextSunriseInfo['sunrise'])) {
			throw new RuntimeException('Unable to calculate local solar boundaries for '.$day->format('Y-m-d').'.');
		}
		$sunrise = (int)$sunriseInfo['sunrise'];
		$sunset = (int)$sunriseInfo['sunset'];
		$nextSunrise = (int)$nextSunriseInfo['sunrise'];
		$sunLongitude = null;
		foreach ($samples as $sampleIndex=>$sample) {
			$following = $samples[$sampleIndex+1] ?? null;
			if ($sample['timestamp'] <= $sunrise && $following && $following['timestamp'] >= $sunrise) {
				$fraction = ($sunrise-$sample['timestamp'])/($following['timestamp']-$sample['timestamp']);
				$sunLongitude = fmod(
					$sample['sun_unwrapped']+($following['sun_unwrapped']-$sample['sun_unwrapped'])*$fraction,
					360.0
				);
				if ($sunLongitude < 0) $sunLongitude += 360.0;
				break;
			}
		}
		if ($sunLongitude === null) throw new RuntimeException('Unable to classify the Tamil solar month at sunrise.');
		$tamilMonthIdx = ((int)floor($sunLongitude/30.0)%12)+1;
		$tamilMonthStart = $tamilMonthStarts[$tamilMonthIdx] ?? null;
		if ($tamilMonthStart === null) throw new RuntimeException('Tamil solar month boundary is unavailable.');
		$tamilMonthStartDate = DateTimeImmutable::createFromFormat('!Y-m-d',$tamilMonthStart,$timezone);
		if (!$tamilMonthStartDate || $tamilMonthStartDate > $day) {
			$previousMonth = $tamilMonthIdx === 1 ? 12 : $tamilMonthIdx-1;
			$tamilMonthStart = $tamilMonthStarts[$previousMonth] ?? null;
			$tamilMonthStartDate = $tamilMonthStart
				? DateTimeImmutable::createFromFormat('!Y-m-d',$tamilMonthStart,$timezone)
				: false;
		}
		if (!$tamilMonthStartDate || $tamilMonthStartDate > $day) {
			throw new RuntimeException('Unable to determine the Tamil day number.');
		}
		$tamilDay = (int)$tamilMonthStartDate->diff($day)->format('%a')+1;
		$yearForTamil = in_array($tamilMonthIdx,array(10,11,12),true) ? (int)$day->format('Y')-1 : (int)$day->format('Y');
		$tamilYearIdx = (($yearForTamil-1987)%60+60)%60+1;
		$tamilMonth = $config['tamil_months'][$tamilMonthIdx-1] ?? array('idx'=>$tamilMonthIdx);
		$tamilMonthEn = $tamilMonth['name_en'] ?? (string)$tamilMonthIdx;
		$tamilMonthTa = $tamilMonth['name_ta'] ?? $tamilMonthEn;
		$tamilMonthLabel = $language === 'ta' ? $tamilMonthTa
			: ($language === 'both' ? $tamilMonthTa.' / '.$tamilMonthEn : $tamilMonthEn);
		$seenTamilMonths[$tamilMonthIdx] = $tamilMonthLabel;
		$tamilYear = $config['tamil_years'][$tamilYearIdx-1] ?? array();
		$tamilYearName = $language === 'ta'
			? ($tamilYear['name_ta'] ?? '')
			: ($language === 'both'
				? (($tamilYear['name_ta'] ?? '').' / '.($tamilYear['name_en'] ?? ''))
				: ($tamilYear['name_en'] ?? ''));
		$daySegments = array();
		$primaryElements = array();
		foreach ($elementSegments as $element=>$segments) {
			$filtered = array();
			foreach ($segments as $segment) {
				if ($segment['end'] <= $sunrise || $segment['start'] >= $nextSunrise) continue;
				$filtered[] = $segment;
			}
			$daySegments[$element] = tpp_export_day_segments($filtered,$sunrise,$nextSunrise,$references,$language,$timezoneName);
			$primary = null;
			foreach ($filtered as $segment) {
				if ($segment['start'] <= $sunrise && $segment['end'] > $sunrise) {
					$primary = $segment;
					break;
				}
			}
			if ($primary === null && !empty($filtered)) $primary = $filtered[0];
			if ($primary !== null) {
				$primaryIndex = (int)$primary['index'];
				$primaryElements[$element] = array(
					'idx'=>$primaryIndex,
					'name'=>tpp_export_name($references,$element,$primaryIndex,$language),
					'name_ta'=>$references[$element][$primaryIndex]['ta'] ?? ucfirst($element).' '.$primaryIndex,
					'name_en'=>$references[$element][$primaryIndex]['en'] ?? ucfirst($element).' '.$primaryIndex,
					'end'=>(new DateTimeImmutable('@'.$primary['end']))->setTimezone($timezone)->format('Y-m-d\TH:i:sP')
				);
			} else {
				$primaryElements[$element] = null;
			}
		}
		$lunarMonth = null;
		foreach ($elementSegments['tithi'] as $segment) {
			if ($segment['start'] <= $sunrise && $segment['end'] > $sunrise) {
				$lunarMonth = $lunarMonthIndices[(int)floor($segment['period_id']/30)] ?? null;
				break;
			}
		}
		$dayPeriodWindows = tpp_kala_windows($sunrise,$sunset,$nextSunrise);
		$rahuSlots = $config['period_rules']['rahu_slots'];
		$yamaSlots = $config['period_rules']['yamagandam_slots'];
		$kuligaiSlots = $config['period_rules']['kuligai_slots'];
		$toClockRange = function($slot,$divisor) use ($sunrise,$sunset,$timezone) {
			$from = $sunrise+(int)round(($sunset-$sunrise)*($slot-1)/$divisor);
			$to = $sunrise+(int)round(($sunset-$sunrise)*$slot/$divisor);
			return array(
				'start'=>(new DateTimeImmutable('@'.$from))->setTimezone($timezone)->format('H:i'),
				'end'=>(new DateTimeImmutable('@'.$to))->setTimezone($timezone)->format('H:i')
			);
		};
		$varjyam = array();
		foreach ($elementSegments['nakshatra'] as $segment) {
			$nakIdx = (int)$segment['index'];
			$ghati = tpp_varjyam_table()[$nakIdx] ?? null;
			if ($ghati === null) continue;
			$nakLength = $segment['end']-$segment['start'];
			$varjyamStart = (int)round($segment['start']+$nakLength*($ghati-1)/60);
			$varjyamEnd = (int)round($segment['start']+$nakLength*($ghati+3)/60);
			if ($varjyamStart >= $sunrise && $varjyamStart < $nextSunrise) {
				$varjyam[] = array(
					'start'=>(new DateTimeImmutable('@'.$varjyamStart))->setTimezone($timezone)->format('H:i'),
					'end'=>(new DateTimeImmutable('@'.$varjyamEnd))->setTimezone($timezone)->format('H:i')
				);
			}
		}
		$festivalList = $festivalsByDate[$day->format('Y-m-d')] ?? array();
		$flags = array();
		$tithiIdx = (int)($primaryElements['tithi']['idx'] ?? 0);
		if ($tithiIdx === 15) $flags[] = 'pournami';
		if ($tithiIdx === 30) $flags[] = 'amavasai';
		if (in_array($tithiIdx,array(11,26),true)) $flags[] = 'ekadasi';
		if (in_array($tithiIdx,array(13,28),true)) $flags[] = 'pradosham';
		$footnoteNos = array();
		foreach ($festivalList as $festival) {
			if (($festival['reference_status'] ?? 'unverified') === 'verified') continue;
			$text = 'Festival '.$festival['code'].' uses '.($festival['reference_status'] ?? 'unverified').' rules.';
			if (!isset($footnoteMap[$text])) {
				$footnoteMap[$text] = count($footnotes)+1;
				$footnotes[] = array('no'=>$footnoteMap[$text],'text'=>$text);
			}
			$footnoteNos[] = $footnoteMap[$text];
		}
		$cell = array(
			'date'=>$day->format('Y-m-d'),
			'weekday'=>$weekday,
			'tamil_date'=>array(
				'month'=>$tamilMonthLabel,
				'month_idx'=>$tamilMonthIdx,
				'month_ta'=>$tamilMonthTa,
				'month_en'=>$tamilMonthEn,
				'year'=>array('idx'=>$tamilYearIdx,'name'=>$tamilYearName),
				'day'=>$tamilDay
			),
			'kari_naal'=>tpp_is_kari_naal($tamilMonthTa,$tamilDay),
			'thaniya_naal'=>tpp_is_thaniya_naal($tamilMonthTa,$tamilDay),
			'tithi'=>$primaryElements['tithi'],
			'nakshatra'=>$primaryElements['nakshatra'],
			'yoga'=>$primaryElements['yoga'],
			'karana'=>$primaryElements['karana'],
			'sunrise'=>(new DateTimeImmutable('@'.$sunrise))->setTimezone($timezone)->format('H:i'),
			'sunset'=>(new DateTimeImmutable('@'.$sunset))->setTimezone($timezone)->format('H:i'),
			'rahu_kalam'=>$toClockRange($rahuSlots[$weekday],8),
			'yamagandam'=>$toClockRange($yamaSlots[$weekday],8),
			'kuligai'=>$toClockRange($kuligaiSlots[$weekday],8),
			'durmuhurtham'=>array(),
			'varjyam'=>$varjyam,
			'festivals'=>$festivalList,
			'flags'=>$flags,
			'footnotes'=>$footnoteNos,
			'segments'=>$daySegments,
			'lunar'=>array(
				'month_idx'=>$lunarMonth['lunar_month_idx'] ?? null,
				'month'=>isset($lunarMonth['lunar_month_idx'])
					? tpp_export_name($references,'lunar_month',(int)$lunarMonth['lunar_month_idx'],$language)
					: null,
				'is_adhika'=>!empty($lunarMonth['is_adhika']),
				'paksha'=>$tithiIdx >= 16 ? 'krishna' : 'shukla'
			),
			'kala_windows'=>array_map(function($window) use ($timezone) {
				return array(
					'start'=>(new DateTimeImmutable('@'.$window[0]))->setTimezone($timezone)->format('Y-m-d\TH:i:sP'),
					'end'=>(new DateTimeImmutable('@'.$window[1]))->setTimezone($timezone)->format('Y-m-d\TH:i:sP')
				);
			},$dayPeriodWindows)
		);
		foreach ($config['period_rules']['durmuhurtham']['segments'][$weekday] as $slot) {
			$cell['durmuhurtham'][] = $toClockRange($slot,15);
		}
		if (in_array('gowri',$include,true)) {
			$cell['gowri'] = tpp_gowri($weekday,$sunrise,$sunset,$nextSunrise,$timezoneName);
		}
		$week[] = $cell;
		if (count($week) === 7) {
			$weeks[] = $week;
			$week = array();
		}
	}
	if (!empty($week)) {
		while (count($week) < 7) $week[] = null;
		$weeks[] = $week;
	}
	if (in_array('muhurtham_days',$include,true)) {
		$eventCode = strtoupper((string)($opts['muhurtham_event'] ?? 'MARRIAGE'));
		$muhurthamDays = tpp_muhurtham_find(
			$eventCode,
			$start->format('Y-m-d'),
			$end->modify('-1 day')->format('Y-m-d'),
			$location,
			$opts
		);
		$qualifyingDates = array();
		foreach ($muhurthamDays as $muhurthamDay) {
			if (!empty($muhurthamDay['windows']) && empty($muhurthamDay['hard_rejects'])) {
				$qualifyingDates[$muhurthamDay['date']] = true;
			}
		}
		foreach ($weeks as &$gridWeek) {
			foreach ($gridWeek as &$gridDay) {
				if ($gridDay !== null && isset($qualifyingDates[$gridDay['date']])) {
					$gridDay['flags'][] = 'muhurtham_day';
				}
			}
			unset($gridDay);
		}
		unset($gridWeek);
	}
	return array(
		'meta' => array(
			'month' => $month,
			'year' => $year,
			'tamil_months' => array_values($seenTamilMonths),
			'tamil_year' => $tamilYearName,
			'tamil_year_idx'=>$tamilYearIdx,
			'location' => $location,
			'location_id'=>(int)($opts['location_id'] ?? $location['id'] ?? 0),
			'engine_version' => 'swetest-sidereal-lahiri',
			'config_hash' => hash('sha256',json_encode(array(
				'settings'=>$config['settings'] ?? array(),
				'options'=>array_diff_key($opts,array('db'=>true))
			))),
			'generated_at' => gmdate('c'),
			'week_start' => $weekStart === 1 ? 'mon' : 'sun',
			'lang'=>$language,
			'warnings' => $warnings
		),
		'weeks' => $weeks,
		'footnotes' => $footnotes
	);
}

function tpp_year_grids($year, $calendar, $location, $opts = array())
{
	$year = (int)$year;
	$calendar = strtolower((string)$calendar);
	if ($year < 1 || $year > 9998 || !in_array($calendar,array('gregorian','tamil'),true)) {
		throw new InvalidArgumentException('Year export requires a valid year and calendar.');
	}
	$months = array();
	if ($calendar === 'gregorian') {
		for ($month=1;$month<=12;$month++) {
			$months[] = tpp_month_grid($year,$month,$location,$opts);
		}
		return array(
			'calendar'=>'gregorian',
			'start_date'=>sprintf('%04d-01-01',$year),
			'end_date'=>sprintf('%04d-12-31',$year),
			'months'=>$months
		);
	}
	$startYear = $year;
	$startMonth = 4;
	for ($offset=0;$offset<=12;$offset++) {
		$monthIndex = $startMonth+$offset;
		$gridYear = $startYear+(int)floor(($monthIndex-1)/12);
		$gridMonth = (($monthIndex-1)%12)+1;
		$months[] = tpp_month_grid($gridYear,$gridMonth,$location,$opts);
	}
	$startDate = null;
	$nextYearStart = null;
	foreach ($months as $grid) {
		foreach ($grid['weeks'] as $week) {
			foreach ($week as $day) {
				if ($day === null || (int)$day['tamil_date']['month_idx'] !== 1 || (int)$day['tamil_date']['day'] !== 1) continue;
				if ($startDate === null && (int)$grid['meta']['year'] === $year) {
					$startDate = $day['date'];
				} elseif ($startDate !== null && (int)$grid['meta']['year'] === $year+1) {
					$nextYearStart = $day['date'];
					break 3;
				}
			}
		}
	}
	if ($startDate === null || $nextYearStart === null) {
		throw new RuntimeException('Unable to resolve Chithirai 1 boundaries for the Tamil year.');
	}
	$endDate = (new DateTimeImmutable($nextYearStart))->modify('-1 day')->format('Y-m-d');
	foreach ($months as &$grid) {
		foreach ($grid['weeks'] as &$week) {
			foreach ($week as &$day) {
				if ($day !== null && ($day['date'] < $startDate || $day['date'] > $endDate)) $day = null;
			}
			unset($day);
		}
		unset($week);
	}
	unset($grid);
	return array(
		'calendar'=>'tamil',
		'start_date'=>$startDate,
		'end_date'=>$endDate,
		'months'=>$months
	);
}

function tpp_month_csv($grid, $includeHeader = true)
{
	$language = tpp_normalize_language($grid['meta']['lang'] ?? 'en');
	$headers = array(
		'date','weekday','Tamil date','tithi','nakshatra','yoga','karana','sunrise','sunset',
		'rahu','yama','kuligai','durmuhurtham','varjyam','festivals'
	);
	if ($language === 'ta') {
		$headers = array(
			'தேதி','கிழமை','தமிழ் தேதி','திதி','நட்சத்திரம்','யோகம்','கரணம்','சூரிய உதயம்','சூரிய அஸ்தமனம்',
			'ராகு காலம்','எமகண்டம்','குளிகை','துர்முஹூர்த்தம்','வர்ஜ்யம்','திருவிழாக்கள்'
		);
	}
	$stream = fopen('php://temp','r+');
	if ($includeHeader) fputcsv($stream,$headers,',','"','');
	$name = function($value) use ($language) {
		if (!is_array($value)) return (string)$value;
		$value = $value['name'] ?? $value;
		if (is_array($value)) return (string)($value[$language] ?? $value['en'] ?? $value['ta'] ?? '');
		return (string)$value;
	};
	$ranges = function($periods) {
		$values = array();
		foreach ((array)$periods as $period) {
			if (isset($period['start'],$period['end'])) $values[] = $period['start'].'-'.$period['end'];
		}
		return implode(' | ',$values);
	};
	foreach ($grid['weeks'] as $week) {
		foreach ($week as $day) {
			if ($day === null) continue;
			$weekdayNames = array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');
			$weekdayTa = array('ஞாயிறு','திங்கள்','செவ்வாய்','புதன்','வியாழன்','வெள்ளி','சனி');
			$festivals = array();
			foreach (($day['festivals'] ?? array()) as $festival) {
				$festivals[] = $language === 'ta'
					? ($festival['name_ta'] ?? $festival['code'])
					: ($festival['name_en'] ?? $festival['code']);
			}
			$row = array(
				$day['date'],
				$language === 'ta' ? $weekdayTa[$day['weekday']] : $weekdayNames[$day['weekday']],
				(($language === 'ta'
					? ($day['tamil_date']['month_ta'] ?? '')
					: ($day['tamil_date']['month_en'] ?? ''))
					.' '.($day['tamil_date']['day'] ?? '')),
				$name($day['tithi'] ?? null),
				$name($day['nakshatra'] ?? null),
				$name($day['yoga'] ?? null),
				$name($day['karana'] ?? null),
				$day['sunrise'] ?? '',
				$day['sunset'] ?? '',
				$ranges(isset($day['rahu_kalam']) ? array($day['rahu_kalam']) : array()),
				$ranges(isset($day['yamagandam']) ? array($day['yamagandam']) : array()),
				$ranges(isset($day['kuligai']) ? array($day['kuligai']) : array()),
				$ranges($day['durmuhurtham'] ?? array()),
				$ranges($day['varjyam'] ?? array()),
				implode(' | ',$festivals)
			);
			fputcsv($stream,$row,',','"','');
		}
	}
	rewind($stream);
	$csv = stream_get_contents($stream);
	fclose($stream);
	return $csv;
}

function tpp_month_html($grid, $language = 'en')
{
	$language = tpp_normalize_language($language);
	$monthName = htmlspecialchars(
		DateTimeImmutable::createFromFormat('!Y-n-j',$grid['meta']['year'].'-'.$grid['meta']['month'].'-1')->format('F Y'),
		ENT_QUOTES,
		'UTF-8'
	);
	$html = '<!doctype html><html lang="'.($language === 'ta' ? 'ta' : 'en').'"><head><meta charset="utf-8"><title>'.$monthName.'</title>';
	$html .= '<style>body{font-family:"Noto Sans Tamil","Nirmala UI",sans-serif;color:#222}h1{text-align:center}.grid{width:100%;border-collapse:collapse;table-layout:fixed}.grid td,.grid th{border:1px solid #888;vertical-align:top;padding:6px;height:76px}.grid th{height:auto;background:#eee}.date{font-size:20px;font-weight:bold}.footnotes{font-size:11px}@page{size:A4 landscape;margin:10mm}</style></head><body>';
	$html .= '<h1>'.$monthName.'</h1><table class="grid"><thead><tr>';
	$days = $language === 'ta'
		? array('ஞாயிறு','திங்கள்','செவ்வாய்','புதன்','வியாழன்','வெள்ளி','சனி')
		: array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');
	$start = isset($grid['meta']['week_start']) && $grid['meta']['week_start'] === 'mon' ? 1 : 0;
	for ($i=0;$i<7;$i++) $html .= '<th>'.htmlspecialchars($days[($start+$i)%7],ENT_QUOTES,'UTF-8').'</th>';
	$html .= '</tr></thead><tbody>';
	foreach ($grid['weeks'] as $week) {
		$html .= '<tr>';
		foreach ($week as $day) {
			if ($day === null) {
				$html .= '<td></td>';
				continue;
			}
			$html .= '<td><div class="date">'.(int)substr($day['date'],8,2).'</div>';
			$html .= '<div>'.htmlspecialchars(
				(($language === 'ta'
					? ($day['tamil_date']['month_ta'] ?? '')
					: ($day['tamil_date']['month_en'] ?? ''))
					.' '.($day['tamil_date']['day'] ?? '')),
				ENT_QUOTES,'UTF-8'
			).'</div>';
			foreach (array('tithi','nakshatra') as $element) {
				$name = $day[$element]['name'] ?? '';
				if (is_array($name)) $name = $name[$language] ?? $name['en'] ?? '';
				$html .= '<div>'.htmlspecialchars((string)$name,ENT_QUOTES,'UTF-8').'</div>';
			}
			$html .= '<div>'.htmlspecialchars($day['sunrise'] ?? '',ENT_QUOTES,'UTF-8')
				.' / '.htmlspecialchars($day['sunset'] ?? '',ENT_QUOTES,'UTF-8').'</div>';
			if (!empty($day['rahu_kalam']['start'])) {
				$html .= '<div>Rahu '.htmlspecialchars(
					$day['rahu_kalam']['start'].'-'.$day['rahu_kalam']['end'],
					ENT_QUOTES,'UTF-8'
				).'</div>';
			}
			foreach (($day['festivals'] ?? array()) as $festival) {
				$festivalName = $language === 'ta'
					? ($festival['name_ta'] ?? $festival['code'])
					: ($festival['name_en'] ?? $festival['code']);
				$html .= '<div class="festival">'.htmlspecialchars($festivalName,ENT_QUOTES,'UTF-8').'</div>';
			}
			if (!empty($day['footnotes'])) {
				$html .= '<sup>['.implode(',',array_map('intval',$day['footnotes'])).']</sup>';
			}
			$html .= '</td>';
		}
		$html .= '</tr>';
	}
	$html .= '</tbody></table>';
	if (!empty($grid['meta']['warnings'])) {
		$html .= '<div class="footnotes"><p>'.htmlspecialchars(implode(' ',$grid['meta']['warnings']),ENT_QUOTES,'UTF-8').'</p></div>';
	}
	foreach (($grid['footnotes'] ?? array()) as $footnote) {
		$html .= '<div class="footnotes"><p>['.(int)$footnote['no'].'] '
			.htmlspecialchars($footnote['text'],ENT_QUOTES,'UTF-8').'</p></div>';
	}
	return $html.'</body></html>';
}

function tpp_year_html($grids, $language = 'en')
{
	$language = tpp_normalize_language($language);
	$html = '<!doctype html><html lang="'.($language === 'ta' ? 'ta' : 'en').'"><head><meta charset="utf-8"><title>Tamil Panchang</title>';
	$html .= '<style>body{font-family:"Noto Sans Tamil","Nirmala UI",sans-serif;color:#222}h1{text-align:center}.grid{width:100%;border-collapse:collapse;table-layout:fixed}.grid td,.grid th{border:1px solid #888;vertical-align:top;padding:6px;height:76px}.grid th{height:auto;background:#eee}.date{font-size:20px;font-weight:bold}.footnotes{font-size:11px}@page{size:A4 landscape;margin:10mm}</style></head><body>';
	foreach ($grids as $index=>$grid) {
		$monthHtml = tpp_month_html($grid,$language);
		if (preg_match('/<body>(.*)<\\/body><\\/html>$/s',$monthHtml,$matches)) {
			$html .= $matches[1];
		}
		if ($index < count($grids)-1) $html .= '<div style="page-break-after:always"></div>';
	}
	return $html.'</body></html>';
}

function tpp_html_to_pdf($html)
{
	$binary = dirname(__DIR__).'/vendor/wkhtmltopdf/bin/wkhtmltopdf.exe';
	if (strtoupper(substr(PHP_OS,0,3)) !== 'WIN') {
		$binary = dirname(__DIR__).'/vendor/wkhtmltopdf/bin/wkhtmltopdf';
	}
	if (!is_file($binary)) {
		throw new RuntimeException('wkhtmltopdf is unavailable for PDF export.');
	}
	$fontFile = dirname(__DIR__).'/NotoSansTamil-Regular.ttf';
	if (!is_file($fontFile)) {
		throw new RuntimeException('Noto Sans Tamil font is unavailable for PDF export.');
	}
	$fontPathUrl = preg_replace_callback('~[^A-Za-z0-9._:/-]~',function($matches) {
		return rawurlencode($matches[0]);
	},str_replace('\\','/',$fontFile));
	$fontUrl = 'file:///'.$fontPathUrl;
	$fontStyle = '<style>@font-face{font-family:"Noto Sans Tamil";src:url("'
		.htmlspecialchars($fontUrl,ENT_QUOTES,'UTF-8')
		.'") format("truetype");font-style:normal;font-weight:400}</style>';
	$headPosition = stripos($html,'<head>');
	if ($headPosition === false) {
		throw new RuntimeException('Monthly Panchang PDF HTML is missing its document head.');
	}
	$html = substr_replace($html,'<head>'.$fontStyle,$headPosition,6);
	$htmlPath = tempnam(sys_get_temp_dir(),'panchang-').'.html';
	$pdfPath = tempnam(sys_get_temp_dir(),'panchang-').'.pdf';
	try {
		if (file_put_contents($htmlPath,$html) === false) {
			throw new RuntimeException('Unable to write the temporary PDF input.');
		}
		$command = escapeshellarg($binary).' --quiet --encoding UTF-8 --allow '.escapeshellarg($fontFile)
			.' '.escapeshellarg($htmlPath).' '.escapeshellarg($pdfPath);
		$output = array();
		$exitCode = 0;
		exec($command,$output,$exitCode);
		if ($exitCode !== 0 || !is_file($pdfPath)) {
			throw new RuntimeException('wkhtmltopdf failed to generate the Panchang PDF.');
		}
		$pdf = file_get_contents($pdfPath);
		if ($pdf === false) {
			throw new RuntimeException('Unable to read the generated Panchang PDF.');
		}
		return $pdf;
	} finally {
		if (is_file($htmlPath)) unlink($htmlPath);
		if (is_file($pdfPath)) unlink($pdfPath);
	}
}

function tpp_swetest_longitude($timestamp, $planet)
{
	$root = dirname(__DIR__);
	$exe = strtoupper(substr(PHP_OS,0,3)) === 'WIN' ? $root.'/swetest64.exe' : $root.'/swetest';
	$edir = $root.'/sweph/';
	if (!is_file($exe) || !is_dir($edir)) {
		return null;
	}
	$utc = (new DateTimeImmutable('@'.(int)$timestamp))->setTimezone(new DateTimeZone('UTC'));
	$planetCode = $planet === 'moon' ? '1' : '0';
	$cmd = implode(' ', array_map('escapeshellarg', array(
		$exe,'-edir'.$edir,'-b'.$utc->format('d.m.Y'),'-ut'.$utc->format('H:i:s'),
		'-p'.$planetCode,'-n1','-sid1','-eswe','-fPl','-head','-g,'
	)));
	$output = array();
	$exit = 0;
	exec($cmd, $output, $exit);
	foreach ($output as $line) {
		if (preg_match('/,\s*(-?[0-9]+(?:\.[0-9]+)?)\s*$/', $line, $match)) {
			return fmod(((float)$match[1] + 360),360);
		}
	}
	return null;
}

function tpp_find_longitude_crossing($fromTimestamp, $targetLongitude, $planet, $maxDays = 40)
{
	$longitude = tpp_swetest_longitude($fromTimestamp, $planet);
	if ($longitude === null) return null;
	$target = (float)$targetLongitude;
	while ($target <= $longitude) $target += 360.0;
	$previousTimestamp = (int)$fromTimestamp;
	$previousLongitude = $longitude;
	$unwrapped = $longitude;
	$step = 6 * 3600;
	$limit = $previousTimestamp + (int)$maxDays * 86400;
	for ($timestamp = $previousTimestamp + $step; $timestamp <= $limit; $timestamp += $step) {
		$currentLongitude = tpp_swetest_longitude($timestamp, $planet);
		if ($currentLongitude === null) return null;
		$delta = fmod(($currentLongitude - $previousLongitude + 540.0),360.0) - 180.0;
		$nextUnwrapped = $unwrapped + $delta;
		if ($nextUnwrapped >= $target) {
			$low = $previousTimestamp;
			$high = $timestamp;
			$baseUnwrapped = $unwrapped;
			$baseLongitude = $previousLongitude;
			for ($iteration = 0; $iteration < 32; $iteration++) {
				$mid = (int)floor(($low + $high) / 2);
				$midLongitude = tpp_swetest_longitude($mid, $planet);
				if ($midLongitude === null) return null;
				$midUnwrapped = $baseUnwrapped
					+ fmod(($midLongitude - $baseLongitude + 540.0),360.0) - 180.0;
				if ($midUnwrapped < $target) $low = $mid;
				else $high = $mid;
			}
			return (int)floor(($low + $high) / 2);
		}
		$previousTimestamp = $timestamp;
		$previousLongitude = $currentLongitude;
		$unwrapped = $nextUnwrapped;
	}
	return null;
}

function tpp_signed_angle_delta($angle)
{
	return fmod(($angle + 540.0), 360.0) - 180.0;
}

function tpp_find_elongation_event($fromJd, $targetDegrees)
{
	$fromTs = (int)round(($fromJd - 2440587.5) * 86400);
	$sun = tpp_swetest_longitude($fromTs,'sun');
	$moon = tpp_swetest_longitude($fromTs,'moon');
	if ($sun === null || $moon === null) return null;
	$phase = fmod(($moon - $sun + 360.0),360.0);
	$distance = fmod(((float)$targetDegrees - $phase + 360.0),360.0);
	if ($distance < 0.000001) $distance = 360.0;
	$target = $phase + $distance;
	$previousTimestamp = $fromTs;
	$previousPhase = $phase;
	$unwrapped = $phase;
	for ($timestamp = $fromTs + 6*3600; $timestamp <= $fromTs + 40*86400; $timestamp += 6*3600) {
		$s = tpp_swetest_longitude($timestamp,'sun');
		$m = tpp_swetest_longitude($timestamp,'moon');
		if ($s === null || $m === null) return null;
		$currentPhase = fmod(($m - $s + 360.0),360.0);
		$delta = tpp_signed_angle_delta($currentPhase - $previousPhase);
		$nextUnwrapped = $unwrapped + $delta;
		if ($nextUnwrapped >= $target) {
			$low = $previousTimestamp;
			$high = $timestamp;
			$base = $unwrapped;
			$basePhase = $previousPhase;
			for ($iteration = 0; $iteration < 32; $iteration++) {
				$mid = (int)floor(($low+$high)/2);
				$sMid = tpp_swetest_longitude($mid,'sun');
				$mMid = tpp_swetest_longitude($mid,'moon');
				if ($sMid === null || $mMid === null) return null;
				$midPhase = fmod(($mMid-$sMid+360.0),360.0);
				$midUnwrapped = $base + tpp_signed_angle_delta($midPhase - $basePhase);
				if ($midUnwrapped < $target) $low = $mid;
				else $high = $mid;
			}
			return 2440587.5 + (((int)floor(($low+$high)/2))/86400);
		}
		$previousTimestamp = $timestamp;
		$previousPhase = $currentPhase;
		$unwrapped = $nextUnwrapped;
	}
	return null;
}

function tpp_lunation_for_jd($newMoonJd)
{
	$ts = (int)round(($newMoonJd - 2440587.5)*86400);
	$nextNewMoonJd = tpp_find_elongation_event($newMoonJd + 20,0);
	$fullMoonJd = tpp_find_elongation_event($newMoonJd + 10,180);
	if ($nextNewMoonJd === null || $fullMoonJd === null) return null;
	$nextTs = (int)round(($nextNewMoonJd - 2440587.5)*86400);
	$sunStart = tpp_swetest_longitude($ts,'sun');
	$sunEnd = tpp_swetest_longitude($nextTs,'sun');
	if ($sunStart === null || $sunEnd === null) return null;
	$r1 = (int)floor($sunStart/30)+1;
	$r2 = (int)floor($sunEnd/30)+1;
	$month = (($r1 % 12)+12)%12+1;
	$isAdhika = $r1 === $r2 ? 1 : 0;
	$skips = ((($r2-$r1)%12+12)%12) === 2 ? 1 : 0;
	return array(
		'new_moon_jd'=>$newMoonJd,
		'next_new_moon_jd'=>$nextNewMoonJd,
		'full_moon_jd'=>$fullMoonJd,
		'sun_rasi_start'=>$r1,
		'sun_rasi_end'=>$r2,
		'lunar_month_idx'=>$month,
		'is_adhika'=>$isAdhika,
		'skips_month'=>$skips
	);
}

function tpp_lunar_month_from_records($jdUt, $lunations)
{
	$selected = null;
	foreach ($lunations as $lunation) {
		if ((float)$lunation['new_moon_jd'] <= (float)$jdUt
			&& ($selected === null || (float)$lunation['new_moon_jd'] > (float)$selected['new_moon_jd'])) {
			$selected = $lunation;
		}
	}
	if ($selected === null) return null;
	return array(
		'lunar_month_idx'=>(int)$selected['lunar_month_idx'],
		'is_adhika'=>(bool)$selected['is_adhika'],
		'new_moon_jd'=>(float)$selected['new_moon_jd'],
		'reference_status'=>'unverified',
		'warnings'=>array('Computed lunar month has not passed the supplied calendar golden tests.')
	);
}

function tpp_lunar_month_for_instant(mysqli $db, $jdUt)
{
	$stmt = $db->prepare(
		'SELECT lunar_month_idx,is_adhika,new_moon_jd FROM lunations WHERE new_moon_jd<=? ORDER BY new_moon_jd DESC LIMIT 1'
	);
	$stmt->bind_param('d',$jdUt);
	$stmt->execute();
	$stmt->bind_result($monthIndex,$isAdhika,$newMoonJd);
	$result = $stmt->fetch()
		? array(
			'lunar_month_idx'=>(int)$monthIndex,
			'is_adhika'=>(bool)$isAdhika,
			'new_moon_jd'=>(float)$newMoonJd,
			'reference_status'=>'unverified',
			'warnings'=>array('Computed lunar month has not passed the supplied calendar golden tests.')
		)
		: null;
	$stmt->close();
	return $result;
}

function tpp_tamil_month_for_date($date, $timezone, $latitude, $longitude)
{
	$zone = new DateTimeZone($timezone);
	$day = DateTimeImmutable::createFromFormat('!Y-m-d',$date,$zone);
	if (!$day || $day->format('Y-m-d') !== $date) {
		throw new InvalidArgumentException('Enter a valid civil date.');
	}
	$sun = tpp_date_sun_info($day->getTimestamp(),$latitude,$longitude,$timezone);
	if (!isset($sun['sunrise']) || !is_int($sun['sunrise'])) {
		throw new RuntimeException('Unable to calculate local sunrise.');
	}
	$longitudeAtSunrise = tpp_swetest_longitude($sun['sunrise'],'sun');
	if ($longitudeAtSunrise === null) {
		throw new RuntimeException('Unable to calculate sidereal solar longitude.');
	}
	return array(
		'tamil_month_idx'=>((int)floor($longitudeAtSunrise/30)%12)+1,
		'sun_rasi_idx'=>((int)floor($longitudeAtSunrise/30)%12)+1,
		'sunrise_timestamp'=>(int)$sun['sunrise'],
		'reference_status'=>'unverified',
		'warnings'=>array('Tamil solar month boundary golden tests are pending.')
	);
}

function tpp_generate_lunations($fromJd, $toJd)
{
	if ($fromJd >= $toJd) {
		throw new InvalidArgumentException('Lunation range must have an increasing Julian-day interval.');
	}
	$results = array();
	$searchJd = (float)$fromJd - 30.0;
	while ($searchJd < $toJd) {
		$newMoon = tpp_find_elongation_event($searchJd,0);
		if ($newMoon === null) {
			throw new RuntimeException('Unable to calculate a new-moon instant with Swiss Ephemeris.');
		}
		if ($newMoon >= $fromJd && $newMoon < $toJd) {
			$record = tpp_lunation_for_jd($newMoon);
			if ($record === null) {
				throw new RuntimeException('Unable to calculate lunar-month metadata.');
			}
			$results[] = $record;
		}
		$searchJd = $newMoon + 25.0;
	}
	return $results;
}

function tpp_generate_sankrantis($fromTimestamp, $toTimestamp, $timezone = 'UTC')
{
	$longitude = tpp_swetest_longitude($fromTimestamp,'sun');
	if ($longitude === null) {
		throw new RuntimeException('Unable to read solar longitude from Swiss Ephemeris.');
	}
	$currentTimestamp = (int)$fromTimestamp;
	$currentRasi = (int)floor($longitude/30.0);
	$results = array();
	while ($currentTimestamp < $toTimestamp) {
		$targetRasi = ($currentRasi + 1) % 12;
		$targetLongitude = ($targetRasi * 30.0);
		if ($targetLongitude <= $longitude) $targetLongitude += 360.0;
		$crossing = tpp_find_longitude_crossing($currentTimestamp + 1,$targetLongitude,'sun',40);
		if ($crossing === null || $crossing >= $toTimestamp) break;
		$local = (new DateTimeImmutable('@'.$crossing))->setTimezone(new DateTimeZone($timezone));
		$results[] = array(
			'year'=>(int)$local->format('Y'),
			'rasi_idx'=>$targetRasi + 1,
			'jd_ut'=>2440587.5 + ($crossing/86400),
			'utc_dt'=>gmdate('Y-m-d H:i:s',$crossing),
			'engine_version'=>'swetest-sidereal-lahiri'
		);
		$currentTimestamp = $crossing;
		$longitude = fmod($targetLongitude,360.0);
		$currentRasi = $targetRasi;
	}
	return $results;
}

function tpp_generate_chandra_transitions($fromTimestamp, $toTimestamp)
{
	$longitude = tpp_swetest_longitude($fromTimestamp,'moon');
	if ($longitude === null) {
		throw new RuntimeException('Unable to read lunar longitude from Swiss Ephemeris.');
	}
	$currentTimestamp = (int)$fromTimestamp;
	$currentRasi = (int)floor($longitude/30.0);
	$results = array();
	while ($currentTimestamp < $toTimestamp) {
		$targetRasi = ($currentRasi + 1) % 12;
		$targetLongitude = $targetRasi * 30.0;
		if ($targetLongitude <= $longitude) $targetLongitude += 360.0;
		$crossing = tpp_find_longitude_crossing($currentTimestamp+1,$targetLongitude,'moon',4);
		if ($crossing === null || $crossing >= $toTimestamp) break;
		$results[] = array(
			'jd_ut'=>2440587.5 + ($crossing/86400),
			'utc_dt'=>gmdate('Y-m-d H:i:s',$crossing),
			'rasi_idx'=>$targetRasi+1,
			'engine_version'=>'swetest-sidereal-lahiri'
		);
		$currentTimestamp = $crossing;
		$longitude = fmod($targetLongitude,360.0);
		$currentRasi = $targetRasi;
	}
	return $results;
}

function tpp_moon_segments($fromTimestamp, $toTimestamp, $divisor)
{
	if (!in_array($divisor,array(12,27),true)) {
		throw new InvalidArgumentException('Moon segmentation supports only rasis and nakshatras.');
	}
	$step = 360.0/$divisor;
	$cursor = (int)$fromTimestamp;
	$segments = array();
	while ($cursor < $toTimestamp) {
		$longitude = tpp_swetest_longitude($cursor,'moon');
		if ($longitude === null) {
			throw new RuntimeException('Unable to calculate Moon longitude from Swiss Ephemeris.');
		}
		$idx = (int)floor($longitude/$step)+1;
		$boundary = $idx*$step;
		if ($boundary <= $longitude) $boundary += 360.0;
		$transition = tpp_find_longitude_crossing($cursor+1,$boundary,'moon',4);
		if ($transition === null) {
			throw new RuntimeException('Unable to find a Moon segment boundary.');
		}
		$end = $transition > $toTimestamp ? (int)$toTimestamp : $transition;
		$segments[] = array('idx'=>$idx,'start'=>$cursor,'end'=>$end);
		if ($end <= $cursor) {
			throw new RuntimeException('Moon segment calculation did not advance.');
		}
		$cursor = $end;
	}
	return $segments;
}

function tpp_varjyam_windows($sunriseTimestamp, $nextSunriseTimestamp)
{
	$table = tpp_varjyam_table();
	$span = 360.0/27.0;
	$cursor = (int)$sunriseTimestamp;
	$moonLongitude = tpp_swetest_longitude($cursor,'moon');
	if ($moonLongitude === null) {
		throw new RuntimeException('Unable to calculate Varjyam without Moon longitude.');
	}
	$results = array();
	while ($cursor < $nextSunriseTimestamp) {
		$nakshatra = (int)floor($moonLongitude/$span)+1;
		$boundary = $nakshatra*$span;
		if ($boundary <= $moonLongitude) $boundary += 360.0;
		$nakshatraEnd = tpp_find_longitude_crossing($cursor+1,$boundary,'moon',2);
		if ($nakshatraEnd === null) break;
		$ghati = $table[$nakshatra];
		$varjyamStartLongitude = ($nakshatra-1)*$span + ($ghati-1)*($span/60.0);
		if ($varjyamStartLongitude <= $moonLongitude) $varjyamStartLongitude += 360.0;
		$varjyamStart = tpp_find_longitude_crossing($cursor+1,$varjyamStartLongitude,'moon',2);
		if ($varjyamStart !== null) {
			$varjyamEndLongitude = $varjyamStartLongitude + 4*($span/60.0);
			$varjyamEnd = tpp_find_longitude_crossing($varjyamStart+1,$varjyamEndLongitude,'moon',1);
			if ($varjyamEnd !== null && $varjyamStart >= $sunriseTimestamp && $varjyamStart < $nextSunriseTimestamp) {
				$results[] = array(
					'nakshatra_idx'=>$nakshatra,
					'start'=>$varjyamStart,
					'end'=>$varjyamEnd,
					'reference_status'=>'verified',
					'warnings'=>array()
				);
			}
		}
		$cursor = $nakshatraEnd;
		$moonLongitude = fmod($boundary,360.0);
	}
	return $results;
}

function tpp_amrit_windows($sunriseTimestamp, $nextSunriseTimestamp, $calibratedRows)
{
	if (empty($calibratedRows)) return array();
	$span = 360.0/27.0;
	$cursor = (int)$sunriseTimestamp;
	$moonLongitude = tpp_swetest_longitude($cursor,'moon');
	if ($moonLongitude === null) {
		throw new RuntimeException('Unable to calculate Amrit Kalam without Moon longitude.');
	}
	$results = array();
	while ($cursor < $nextSunriseTimestamp) {
		$nakshatra = (int)floor($moonLongitude/$span)+1;
		$boundary = $nakshatra*$span;
		if ($boundary <= $moonLongitude) $boundary += 360.0;
		$nakshatraEnd = tpp_find_longitude_crossing($cursor+1,$boundary,'moon',2);
		if ($nakshatraEnd === null) break;
		if (isset($calibratedRows[$nakshatra])
			&& isset($calibratedRows[$nakshatra]['start_ghati'])
			&& isset($calibratedRows[$nakshatra]['length_ghatis'])) {
			$row = $calibratedRows[$nakshatra];
			$target = ($nakshatra-1)*$span + (((int)$row['start_ghati']-1)*$span/60.0);
			if ($target <= $moonLongitude) $target += 360.0;
			$start = tpp_find_longitude_crossing($cursor+1,$target,'moon',2);
			if ($start !== null) {
				$endTarget = $target + ((int)$row['length_ghatis'])*$span/60.0;
				$end = tpp_find_longitude_crossing($start+1,$endTarget,'moon',1);
				if ($end !== null && $start >= $sunriseTimestamp && $start < $nextSunriseTimestamp) {
					$results[] = array(
						'nakshatra_idx'=>$nakshatra,
						'start'=>$start,
						'end'=>$end,
						'reference_status'=>'verified',
						'warnings'=>array()
					);
				}
			}
		}
		$cursor = $nakshatraEnd;
		$moonLongitude = fmod($boundary,360.0);
	}
	return $results;
}

function tpp_calibrate_amrit_csv($csvPath)
{
	if (!is_file($csvPath) || !is_readable($csvPath)) {
		throw new InvalidArgumentException('Amrit Kalam calibration CSV is missing or unreadable.');
	}
	$handle = fopen($csvPath, 'r');
	$header = fgetcsv($handle);
	if (!$header) {
		fclose($handle);
		throw new InvalidArgumentException('Amrit Kalam calibration CSV is empty.');
	}
	$required = array('date','location','nakshatra_idx','nak_start_local','nak_end_local','amrit_start_local','amrit_end_local');
	$columns = array_flip(array_map('trim',$header));
	foreach ($required as $name) {
		if (!isset($columns[$name])) {
			fclose($handle);
			throw new InvalidArgumentException('Missing calibration CSV column: '.$name);
		}
	}
	$samples = array();
	$rowNumber = 1;
	while (($row = fgetcsv($handle)) !== false) {
		$rowNumber++;
		if (count($row) !== count($header)) {
			fclose($handle);
			throw new InvalidArgumentException('Malformed Amrit calibration CSV row '.$rowNumber.'.');
		}
		$data = array_combine($header,$row);
		$idx = (int)$data['nakshatra_idx'];
		if ($idx < 1 || $idx > 27) {
			fclose($handle);
			throw new InvalidArgumentException('Invalid nakshatra_idx in calibration CSV row '.$rowNumber.'.');
		}
		$zoneName = trim((string)($data['timezone'] ?? ''));
		if ($zoneName === '') $zoneName = tpp_load_config()['settings']['default_location']['timezone'] ?? 'Asia/Kolkata';
		try {
			$zone = new DateTimeZone($zoneName);
		} catch (Exception $exception) {
			fclose($handle);
			throw new InvalidArgumentException('Invalid timezone in calibration CSV row '.$rowNumber.'.',0,$exception);
		}
		$parseLocal = function($value) use ($zone,$rowNumber) {
			$value = trim((string)$value);
			foreach (array('!Y-m-d H:i:s','!Y-m-d H:i') as $format) {
				$parsed = DateTimeImmutable::createFromFormat($format,$value,$zone);
				$errors = DateTimeImmutable::getLastErrors();
				if ($parsed && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
					return $parsed->getTimestamp();
				}
			}
			throw new InvalidArgumentException('Invalid local date/time in calibration CSV row '.$rowNumber.'.');
		};
		$startNak = $parseLocal($data['nak_start_local']);
		$endNak = $parseLocal($data['nak_end_local']);
		$startAmrit = $parseLocal($data['amrit_start_local']);
		$endAmrit = $parseLocal($data['amrit_end_local']);
		if ($endNak <= $startNak || $startAmrit < $startNak || $endAmrit > $endNak || $endAmrit <= $startAmrit) {
			fclose($handle);
			throw new InvalidArgumentException('Invalid Amrit interval in calibration CSV row '.$rowNumber.'.');
		}
		$fraction = ($startAmrit - $startNak) / ($endNak - $startNak);
		$length = ($endAmrit - $startAmrit) / ($endNak - $startNak) * 60;
		$samples[$idx][] = array(
			'start_ghati' => (int)round($fraction * 60 + 1),
			'length_ghatis' => (int)round($length)
		);
	}
	fclose($handle);
	$calibrated = array();
	for ($idx = 1; $idx <= 27; $idx++) {
		$sampleCount = isset($samples[$idx]) ? count($samples[$idx]) : 0;
		if ($sampleCount < 3) {
			$calibrated[$idx] = array('status'=>'insufficient_samples','start_ghati'=>null,'length_ghatis'=>4,'samples'=>$sampleCount);
			continue;
		}
		$starts = array_column($samples[$idx],'start_ghati');
		$lengths = array_column($samples[$idx],'length_ghatis');
		sort($starts);
		sort($lengths);
		$medianStart = $starts[(int)floor(count($starts)/2)];
		$medianLength = $lengths[(int)floor(count($lengths)/2)];
		$consistent = true;
		foreach ($starts as $start) {
			if (abs($start - $medianStart) > 1) $consistent = false;
		}
		foreach ($lengths as $length) {
			if (abs($length - $medianLength) > 1) $consistent = false;
		}
		if (!$consistent) {
			$calibrated[$idx] = array('status'=>'inconsistent','start_ghati'=>null,'length_ghatis'=>4,'samples'=>count($samples[$idx]));
		} else {
			$calibrated[$idx] = array(
				'status'=>'verified',
				'start_ghati'=>$medianStart,
				'length_ghatis'=>$medianLength,
				'samples'=>count($samples[$idx])
			);
		}
	}
	return $calibrated;
}

function tpp_ics_events($year, $events, $language = 'en', $timezone = 'Asia/Kolkata')
{
	$language = tpp_normalize_language($language);
	$timezoneObject = new DateTimeZone($timezone);
	$timezone = $timezoneObject->getName();
	$lines = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//DSJV//Tamil Panchang//EN',
		'CALSCALE:GREGORIAN',
		'X-WR-TIMEZONE:'.$timezone
	);
	foreach ($events as $event) {
		$date = str_replace('-','',(string)($event['date'] ?? ''));
		if (!preg_match('/^\d{8}$/',$date)) {
			throw new InvalidArgumentException('ICS event date must be a valid YYYY-MM-DD date.');
		}
		$eventLocalDate = DateTimeImmutable::createFromFormat('!Ymd',$date,$timezoneObject);
		if (!$eventLocalDate || $eventLocalDate->format('Ymd') !== $date) {
			throw new InvalidArgumentException('ICS event date must be a valid YYYY-MM-DD date.');
		}
		$code = preg_replace('/[^A-Za-z0-9_-]/','_', (string)($event['code'] ?? 'festival'));
		$summary = $language === 'ta'
			? (string)($event['name_ta'] ?? $event['name'] ?? $code)
			: (string)($event['name_en'] ?? $event['name'] ?? $code);
		$status = (string)($event['reference_status'] ?? 'unverified');
		$lines[] = 'BEGIN:VEVENT';
		$lines[] = 'UID:' . $code . '-' . $date . '@dsjv';
		$hasStart = isset($event['start_dt']) && $event['start_dt'] !== '';
		$hasEnd = isset($event['end_dt']) && $event['end_dt'] !== '';
		if ($hasStart !== $hasEnd) {
			throw new InvalidArgumentException('ICS timed events require both start_dt and end_dt.');
		}
		if ($hasStart) {
			try {
				$eventStart = new DateTimeImmutable($event['start_dt'],$timezoneObject);
				$eventEnd = new DateTimeImmutable($event['end_dt'],$timezoneObject);
			} catch (Exception $exception) {
				throw new InvalidArgumentException('ICS event start_dt and end_dt must be valid datetimes.',0,$exception);
			}
			if ($eventEnd <= $eventStart) {
				throw new InvalidArgumentException('ICS event end_dt must be after start_dt.');
			}
			if ($eventStart->setTimezone($timezoneObject)->format('Ymd') !== $date) {
				throw new InvalidArgumentException('ICS event start_dt must fall on its event date in the selected timezone.');
			}
			$utc = new DateTimeZone('UTC');
			$lines[] = 'DTSTART:' . $eventStart->setTimezone($utc)->format('Ymd\THis\Z');
			$lines[] = 'DTEND:' . $eventEnd->setTimezone($utc)->format('Ymd\THis\Z');
		} else {
			$lines[] = 'DTSTART;VALUE=DATE:' . $date;
			$lines[] = 'DTEND;VALUE=DATE:' . $eventLocalDate->modify('+1 day')->format('Ymd');
		}
		$summary = str_replace(array('\\', ';', ',', "\r", "\n"), array('\\\\', '\\;', '\\,', '', '\\n'), $summary);
		$lines[] = 'SUMMARY:' . $summary;
		$lines[] = 'X-REFERENCE-STATUS:' . preg_replace('/[^A-Za-z_]/','',$status);
		if ($status !== 'verified') {
			$lines[] = 'DESCRIPTION:Reference status: '.preg_replace('/[^A-Za-z_]/','',$status).'.';
		}
		$lines[] = 'END:VEVENT';
	}
	$lines[] = 'END:VCALENDAR';
	return implode("\r\n", $lines) . "\r\n";
}

function tpp_load_festival_occurrences(mysqli $db, $fromDate, $toDate, $locationId = null)
{
	if ($locationId === null) {
		$stmt = $db->prepare(
			'SELECT r.code,o.greg_date,r.name_ta,r.name_en,o.reference_status,o.note,o.start_dt,o.end_dt
			 FROM festival_occurrences o JOIN festival_rules r ON r.id=o.festival_id
			 WHERE o.greg_date BETWEEN ? AND ? ORDER BY o.greg_date,r.code'
		);
		$stmt->bind_param('ss',$fromDate,$toDate);
	} else {
		$stmt = $db->prepare(
			'SELECT r.code,o.greg_date,r.name_ta,r.name_en,o.reference_status,o.note,o.start_dt,o.end_dt
			 FROM festival_occurrences o JOIN festival_rules r ON r.id=o.festival_id
			 WHERE o.greg_date BETWEEN ? AND ? AND o.location_id=? ORDER BY o.greg_date,r.code'
		);
		$stmt->bind_param('ssi',$fromDate,$toDate,$locationId);
	}
	$stmt->execute();
	$stmt->bind_result($code,$date,$nameTa,$nameEn,$status,$note,$startDateTime,$endDateTime);
	$events = array();
	while ($stmt->fetch()) {
		$events[] = array(
			'code'=>$code,
			'date'=>$date,
			'name_ta'=>$nameTa,
			'name_en'=>$nameEn,
			'reference_status'=>$status,
			'note'=>$note,
			'start_dt'=>$startDateTime,
			'end_dt'=>$endDateTime
		);
	}
	$stmt->close();
	return $events;
}

