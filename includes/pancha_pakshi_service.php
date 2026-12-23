<?php

require_once __DIR__ . '/pancha_pakshi_engine.php';
require_once __DIR__ . '/../plib.php';
require_once __DIR__ . '/tamil_panchang_part2.php';

function pp_normalize_options($requestOptions, $savedSettings = array())
{
	$requestOptions = is_array($requestOptions) ? $requestOptions : array();
	$savedSettings = is_array($savedSettings) ? $savedSettings : array();
	$configPair = pp_load_config();
	$config = $configPair[0];
	$defaults = array(
		'timeMode' => 'SUNRISE_SUNSET',
		'pakshaAt' => 'SUNRISE_OF_VEDIC_DAY',
		'durationProfile' => $config['defaultDurationProfile'],
		'locale' => 'ta'
	);
	$options = array();

	foreach ($defaults as $key => $default) {
		if (array_key_exists($key, $requestOptions) && $requestOptions[$key] !== null) {
			$options[$key] = $requestOptions[$key];
		} elseif (array_key_exists($key, $savedSettings) && $savedSettings[$key] !== null) {
			$options[$key] = $savedSettings[$key];
		} else {
			$options[$key] = $default;
		}
	}

	if (!in_array($options['timeMode'], array('SUNRISE_SUNSET', 'FIXED_0600_1800'), true)) {
		throw new InvalidArgumentException('Choose a supported Pancha Pakshi time mode.');
	}
	if (!in_array($options['pakshaAt'], array('SUNRISE_OF_VEDIC_DAY', 'QUERY_TIME'), true)) {
		throw new InvalidArgumentException('Choose a supported paksha reference time.');
	}
	if (!isset($config['durationMinutes'][$options['durationProfile']])) {
		throw new InvalidArgumentException('Choose a supported duration profile.');
	}
	if (!in_array($options['locale'], array('ta', 'en'), true)) {
		throw new InvalidArgumentException('Choose Tamil or English.');
	}

	return $options;
}

function pp_get_timezone($timezoneName)
{
	if (!is_string($timezoneName) || trim($timezoneName) === '') {
		throw new InvalidArgumentException('An IANA time zone is required.');
	}

	try {
		return new DateTimeZone($timezoneName);
	} catch (Exception $exception) {
		throw new InvalidArgumentException('The selected IANA time zone is not valid.');
	}
}

function pp_parse_local_datetime($date, $time, $timezone)
{
	if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
		throw new InvalidArgumentException('Enter a valid date.');
	}
	if (!is_string($time) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
		throw new InvalidArgumentException('Enter a valid local time.');
	}

	$format = strlen($time) === 5 ? '!Y-m-d H:i' : '!Y-m-d H:i:s';
	$dateTime = DateTimeImmutable::createFromFormat($format, $date . ' ' . $time, $timezone);
	$parseErrors = DateTimeImmutable::getLastErrors();
	if ($dateTime === false
		|| ($parseErrors !== false && ($parseErrors['warning_count'] > 0 || $parseErrors['error_count'] > 0))
		|| $dateTime->format('Y-m-d') !== $date) {
		throw new InvalidArgumentException('Enter a valid local date and time.');
	}

	return $dateTime;
}

function pp_parse_iso_datetime($value, $timezone)
{
	if ($value instanceof DateTimeInterface) {
		return DateTimeImmutable::createFromFormat('U.u', $value->format('U.u'))
			->setTimezone($timezone);
	}
	if (!is_string($value) || !preg_match('/(?:Z|[+-]\d{2}:\d{2})$/i', $value)) {
		throw new InvalidArgumentException('The evaluation time must include a UTC offset.');
	}

	$normalized = preg_replace('/Z$/i', '+00:00', $value);
	$dateTime = DateTimeImmutable::createFromFormat('Y-m-d\TH:i:sP', $normalized);
	$parseErrors = DateTimeImmutable::getLastErrors();
	if ($dateTime === false
		|| ($parseErrors !== false && ($parseErrors['warning_count'] > 0 || $parseErrors['error_count'] > 0))) {
		throw new InvalidArgumentException('Enter the evaluation time as an ISO date-time with a UTC offset.');
	}

	return $dateTime->setTimezone($timezone);
}

function pp_validate_coordinates($latitude, $longitude)
{
	if (!is_numeric($latitude) || !is_numeric($longitude)) {
		throw new InvalidArgumentException('Latitude and longitude must be numeric.');
	}
	$latitude = (float)$latitude;
	$longitude = (float)$longitude;
	if (!is_finite($latitude) || $latitude < -90 || $latitude > 90) {
		throw new InvalidArgumentException('Latitude must be between -90 and 90 degrees.');
	}
	if (!is_finite($longitude) || $longitude < -180 || $longitude > 180) {
		throw new InvalidArgumentException('Longitude must be between -180 and 180 degrees.');
	}

	return array($latitude, $longitude);
}

function pp_get_solar_events($date, $timezone, $latitude, $longitude)
{
	$localDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
	if ($localDate === false || $localDate->format('Y-m-d') !== $date) {
		throw new InvalidArgumentException('Enter a valid local date.');
	}

	$systemTimezone = date_default_timezone_get();
	try {
		date_default_timezone_set($timezone->getName());
		$solar = date_sun_info($localDate->getTimestamp(), $latitude, $longitude);
	} finally {
		date_default_timezone_set($systemTimezone);
	}
	if (!isset($solar['sunrise'], $solar['sunset'])
		|| !is_int($solar['sunrise']) || !is_int($solar['sunset'])
		|| $solar['sunrise'] >= $solar['sunset']) {
		return null;
	}

	return array(
		'sunrise' => (float)$solar['sunrise'],
		'sunset' => (float)$solar['sunset']
	);
}

function pp_get_fixed_events($date, $timezone)
{
	$start = pp_parse_local_datetime($date, '06:00:00', $timezone);
	$end = pp_parse_local_datetime($date, '18:00:00', $timezone);
	return array(
		'sunrise' => (float)$start->format('U'),
		'sunset' => (float)$end->format('U')
	);
}

function pp_resolve_vedic_window($at, $timezone, $latitude, $longitude, $requestedTimeMode)
{
	$calendarDate = $at->format('Y-m-d');
	$warnings = array();
	$effectiveTimeMode = $requestedTimeMode;

	if ($requestedTimeMode === 'FIXED_0600_1800') {
		$todayEvents = pp_get_fixed_events($calendarDate, $timezone);
	} else {
		$todayEvents = pp_get_solar_events($calendarDate, $timezone, $latitude, $longitude);
		if ($todayEvents === null) {
			$effectiveTimeMode = 'FIXED_0600_1800';
			$warnings[] = 'Sunrise or sunset is unavailable at this location; fixed 06:00–18:00 timing is being used.';
			$todayEvents = pp_get_fixed_events($calendarDate, $timezone);
		}
	}

	$atTimestamp = (float)$at->format('U.u');
	if ($atTimestamp < $todayEvents['sunrise']) {
		$vedicDate = $at->modify('-1 day')->format('Y-m-d');
		if ($effectiveTimeMode === 'FIXED_0600_1800') {
			$vedicEvents = pp_get_fixed_events($vedicDate, $timezone);
			$nextSunrise = $todayEvents['sunrise'];
		} else {
			$vedicEvents = pp_get_solar_events($vedicDate, $timezone, $latitude, $longitude);
			if ($vedicEvents === null) {
				$effectiveTimeMode = 'FIXED_0600_1800';
				$warnings[] = 'Sunrise or sunset is unavailable at this location; fixed 06:00–18:00 timing is being used.';
				$vedicEvents = pp_get_fixed_events($vedicDate, $timezone);
				$nextSunrise = pp_get_fixed_events($calendarDate, $timezone)['sunrise'];
			} else {
				$nextSunrise = $todayEvents['sunrise'];
			}
		}
		$sunrise = $vedicEvents['sunrise'];
		$sunset = $vedicEvents['sunset'];
		$period = 'NIGHT';
	} else {
		$vedicDate = $calendarDate;
		$vedicEvents = $todayEvents;
		if ($effectiveTimeMode === 'FIXED_0600_1800') {
			$nextSunrise = pp_get_fixed_events($at->modify('+1 day')->format('Y-m-d'), $timezone)['sunrise'];
		} else {
			$nextEvents = pp_get_solar_events($at->modify('+1 day')->format('Y-m-d'), $timezone, $latitude, $longitude);
			if ($nextEvents === null) {
				$effectiveTimeMode = 'FIXED_0600_1800';
				$warnings[] = 'Sunrise or sunset is unavailable at this location; fixed 06:00–18:00 timing is being used.';
				$vedicEvents = pp_get_fixed_events($calendarDate, $timezone);
				$nextSunrise = pp_get_fixed_events($at->modify('+1 day')->format('Y-m-d'), $timezone)['sunrise'];
			} else {
				$nextSunrise = $nextEvents['sunrise'];
			}
		}
		$sunrise = $vedicEvents['sunrise'];
		$sunset = $vedicEvents['sunset'];
		$period = ($atTimestamp < $sunset) ? 'DAY' : 'NIGHT';
	}

	$windowStart = ($period === 'DAY') ? $sunrise : $sunset;
	$windowEnd = ($period === 'DAY') ? $sunset : $nextSunrise;
	if ($windowEnd <= $windowStart) {
		throw new RuntimeException('The resolved Pancha Pakshi time window is invalid.');
	}

	return array(
		'vedicDate' => $vedicDate,
		'weekday' => strtoupper((new DateTimeImmutable($vedicDate, $timezone))->format('D')),
		'period' => $period,
		'sunrise' => $sunrise,
		'sunset' => $sunset,
		'nextSunrise' => $nextSunrise,
		'windowStart' => $windowStart,
		'windowEnd' => $windowEnd,
		'effectiveTimeMode' => $effectiveTimeMode,
		'warnings' => array_values(array_unique($warnings))
	);
}

function pp_panchang_at($dateTime)
{
	$local = $dateTime;
	$year = (int)$local->format('Y');
	$month = (int)$local->format('n');
	$day = (int)$local->format('j');
	$hours = (int)$local->format('G')
		+ ((int)$local->format('i') / 60)
		+ ((int)$local->format('s') / 3600);
	$timezoneOffsetHours = $local->getOffset() / 3600;
	// Whole-number divisions are part of this day-number formula. With fractional division the
	// Moon drifts by up to 30 degrees, which gives the wrong birth star and paksha.
	$dayNumber = 367 * $year - intdiv(7 * ($year + intdiv($month + 9, 12)), 4) + intdiv(275 * $month, 9) + $day - 730530;
	$julianDays = $dayNumber + (($hours - $timezoneOffsetHours) / 24);

	$panchang = new Panchang();
	$sunLongitude = $panchang->sunLongitude($julianDays);
	$moonLongitude = $panchang->moonLongitude($julianDays);
	$ayanamsa = $panchang->ayanamsa($dayNumber);
	$siderealMoon = $panchang->REV($moonLongitude + $ayanamsa);
	$phase = $panchang->REV($moonLongitude - $sunLongitude);
	$tithiIndex = (int)floor($phase / 12);
	$nakshatraNumber = (int)floor($siderealMoon / (360 / 27)) + 1;
	$nakshatraNumber = min(27, max(1, $nakshatraNumber));
	$nakshatraSegmentPosition = fmod($siderealMoon, 360 / 27);
	$tithiSegmentPosition = fmod($phase, 12);

	return array(
		'paksha' => ($tithiIndex < 15) ? 'WAXING' : 'WANING',
		'tithiIndex' => $tithiIndex + 1,
		'nakshatraNumber' => $nakshatraNumber,
		'nakshatraName' => $panchang->nakshatra[$nakshatraNumber - 1],
		'moonRasi' => (int)floor($siderealMoon / 30) + 1,
		'nakshatraElapsedFraction' => $nakshatraSegmentPosition / (360 / 27),
		'nakshatraBoundaryDistance' => min($nakshatraSegmentPosition, (360 / 27) - $nakshatraSegmentPosition),
		'tithiBoundaryDistance' => min($tithiSegmentPosition, 12 - $tithiSegmentPosition),
		'calculationSource' => 'Panchang moon and sun model (Lahiri sidereal)'
	);
}

function pp_resolve_birth_bird($birthDate, $birthTime, $birthTimezone, $config)
{
	$timezone = pp_get_timezone($birthTimezone);
	$birthInstant = pp_parse_local_datetime($birthDate, $birthTime, $timezone);
	$birthPanchang = pp_panchang_at($birthInstant);
	$birthBird = pp_birth_bird_from_number($config, $birthPanchang['nakshatraNumber'], $birthPanchang['paksha']);
	$warnings = array();

	// The model is accurate to about 0.1 degree of the Moon, so warn a little wider than that.
	if ($birthPanchang['nakshatraBoundaryDistance'] <= 0.15
		|| $birthPanchang['tithiBoundaryDistance'] <= 0.15) {
		$warnings[] = 'Birth time is close to a nakshatra or tithi boundary. Verify its accuracy or choose the bird manually.';
	}

	return array(
		'birthBird' => $birthBird,
		'birthPaksha' => $birthPanchang['paksha'],
		'nakshatraNumber' => $birthPanchang['nakshatraNumber'],
		'nakshatraName' => $birthPanchang['nakshatraName'],
		'moonRasi' => $birthPanchang['moonRasi'],
		'nakshatraElapsedFraction' => $birthPanchang['nakshatraElapsedFraction'],
		'birthInstant' => $birthInstant,
		'warnings' => $warnings
	);
}

/**
 * Pancha Pakshi dasa from the birth nakshatra.
 * Rule (video worked example): remaining fraction of the nakshatra x 100 is treated as years already
 * consumed from the start of the OON, NADAI, THUYIL, SAAVU, ARASU cycle; the activity that position
 * falls in is running at birth with the rest of its years as balance.
 * Bukthi: each dasa is split into five parts proportional to the activity years (years / 100 of the dasa),
 * starting with the dasa's own activity and following the same cycle order (book table, p.184).
 */
function pp_build_bukthi($config, $dasaActivity, $dasaFullYears, $offsetYears, $years, $dasaStartAgeAtOffset, $birthInstant, $at)
{
	$dasa = $config['dasa'];
	$order = $dasa['order'];
	$cycleYears = (float)$dasa['cycleYears'];
	$secondsPerYear = 365.2425 * 86400;
	$birthTimestamp = (int)$birthInstant->format('U');
	$atTimestamp = (int)$at->format('U');
	$startIndex = array_search($dasaActivity, $order, true);
	$windowStart = $offsetYears;
	$windowEnd = $offsetYears + $years;
	$cursor = 0.0;
	$items = array();
	for ($i = 0; $i < count($order); $i++) {
		$activity = $order[($startIndex + $i) % count($order)];
		$length = $dasaFullYears * (float)$dasa['years'][$activity] / $cycleYears;
		$from = max($cursor, $windowStart);
		$to = min($cursor + $length, $windowEnd);
		if ($to - $from > 0.0001) {
			$startAge = $dasaStartAgeAtOffset + ($from - $windowStart);
			$endAge = $dasaStartAgeAtOffset + ($to - $windowStart);
			$startTs = $birthTimestamp + (int)round($startAge * $secondsPerYear);
			$endTs = $birthTimestamp + (int)round($endAge * $secondsPerYear);
			$items[] = array(
				'activity' => $activity,
				'years' => round($to - $from, 3),
				'startAge' => round($startAge, 2),
				'endAge' => round($endAge, 2),
				'start' => $birthInstant->setTimestamp($startTs)->format('Y-m-d'),
				'end' => $birthInstant->setTimestamp($endTs)->format('Y-m-d'),
				'isCurrent' => ($atTimestamp >= $startTs && $atTimestamp < $endTs)
			);
		}
		$cursor += $length;
	}
	return $items;
}

function pp_build_dasa($config, $elapsedFraction, $birthInstant, $at)
{
	$dasa = $config['dasa'];
	$cycleYears = (float)$dasa['cycleYears'];
	$remainingFraction = max(0.0, min(1.0, 1 - (float)$elapsedFraction));
	$position = $remainingFraction * $cycleYears;
	$order = $dasa['order'];
	$startIndex = 0;
	$cumulative = 0.0;
	$balance = 0.0;
	foreach ($order as $index => $activity) {
		$cumulative += (float)$dasa['years'][$activity];
		if ($position < $cumulative || $index === count($order) - 1) {
			$startIndex = $index;
			$balance = $cumulative - $position;
			break;
		}
	}

	$secondsPerYear = 365.2425 * 86400;
	$birthTimestamp = (int)$birthInstant->format('U');
	$atTimestamp = (int)$at->format('U');
	$periods = array();
	$elapsedYears = 0.0;
	$index = $startIndex;
	$first = true;
	while ($elapsedYears < $cycleYears - 0.0001) {
		$activity = $order[$index % count($order)];
		$years = $first ? $balance : (float)$dasa['years'][$activity];
		$years = min($years, $cycleYears - $elapsedYears);
		$start = $birthTimestamp + (int)round($elapsedYears * $secondsPerYear);
		$end = $birthTimestamp + (int)round(($elapsedYears + $years) * $secondsPerYear);
		$elapsedInDasa = $first ? ((float)$dasa['years'][$activity] - $balance) : 0.0;
		$periods[] = array(
			'activity' => $activity,
			'bukthi' => pp_build_bukthi($config, $activity, (float)$dasa['years'][$activity], $elapsedInDasa, $years, $elapsedYears, $birthInstant, $at),
			'years' => round($years, 2),
			'fullYears' => (float)$dasa['years'][$activity],
			'isBalance' => $first,
			'startAge' => round($elapsedYears, 2),
			'endAge' => round($elapsedYears + $years, 2),
			'start' => $birthInstant->setTimestamp($start)->format('Y-m-d'),
			'end' => $birthInstant->setTimestamp($end)->format('Y-m-d'),
			'isCurrent' => ($atTimestamp >= $start && $atTimestamp < $end)
		);
		$elapsedYears += $years;
		$index++;
		$first = false;
	}

	return array(
		'remainingPercent' => round($remainingFraction * 100, 2),
		'position' => round($position, 2),
		'startActivity' => $order[$startIndex],
		'balanceYears' => round($balance, 2),
		'ageAtEvaluation' => round(($atTimestamp - $birthTimestamp) / $secondsPerYear, 2),
		'periods' => $periods
	);
}

function pp_build_public_period($config, $checksum, $paksha, $period, $weekday, $birthBird, $start, $end, $timezone, $durationProfile)
{
	$context = $paksha . '_' . $period;
	$timeline = pp_generate_period_timeline(
		$config,
		$context,
		$weekday,
		$birthBird,
		$start,
		$end,
		$durationProfile
	);
	$pakshaKey = explode('_', $context, 2)[0];
	$yamas = array();
	foreach ($timeline['yamas'] as $yama) {
		$subPeriods = array();
		foreach ($yama['subTimeline'] as $subPeriod) {
			$subPeriods[] = array(
				'activity' => $subPeriod['activity'],
				'start' => pp_iso_time($subPeriod['startTs'], $timezone),
				'end' => pp_iso_time($subPeriod['endTs'], $timezone)
			);
		}
		$yamas[] = array(
			'yamaIndex' => $yama['yamaIndex'],
			'start' => pp_iso_time($yama['startTs'], $timezone),
			'end' => pp_iso_time($yama['endTs'], $timezone),
			'mainActivity' => $yama['mainActivity'],
			'strengthPercent' => $config['activityStrengthPercent'][$yama['mainActivity']],
			'subTimeline' => $subPeriods
		);
	}

	return array(
		'context' => $context,
		'rulingBird' => $timeline['rulingBird'],
		'dyingBird' => $config['dyingBird'][$pakshaKey][$weekday],
		'yamas' => $yamas
	);
}

function pp_calculate_request($request, $savedSettings = array())
{
	if (!is_array($request)) {
		throw new InvalidArgumentException('The Pancha Pakshi request must be an object.');
	}
	list($config, $checksum) = pp_load_config();
	$options = pp_normalize_options(
		isset($request['options']) ? $request['options'] : array(),
		$savedSettings
	);
	$timezone = pp_get_timezone(isset($request['timezone']) ? $request['timezone'] : '');
	$coordinates = pp_validate_coordinates(
		isset($request['latitude']) ? $request['latitude'] : null,
		isset($request['longitude']) ? $request['longitude'] : null
	);
	$latitude = $coordinates[0];
	$longitude = $coordinates[1];
	$birthBirdResolution = null;
	if (isset($request['birthBird']) && $request['birthBird'] !== '') {
		$birthBird = $request['birthBird'];
		if (!in_array($birthBird, $config['birds'], true)) {
			throw new InvalidArgumentException('Choose a valid birth bird.');
		}
	} elseif (isset($request['birthDate'], $request['birthTime'])) {
		$birthTimezone = isset($request['birthTimezone']) && $request['birthTimezone'] !== ''
			? $request['birthTimezone']
			: $timezone->getName();
		$birthBirdResolution = pp_resolve_birth_bird(
			$request['birthDate'],
			$request['birthTime'],
			$birthTimezone,
			$config
		);
		$birthBird = $birthBirdResolution['birthBird'];
	} else {
		throw new InvalidArgumentException('Choose a birth bird or enter birth date and time details.');
	}
	$at = pp_parse_iso_datetime(isset($request['at']) ? $request['at'] : null, $timezone);
	$window = pp_resolve_vedic_window($at, $timezone, $latitude, $longitude, $options['timeMode']);
	$atTimestamp = (float)$at->format('U.u');
	$pakshaInstantTimestamp = ($options['pakshaAt'] === 'SUNRISE_OF_VEDIC_DAY')
		? $window['sunrise']
		: $atTimestamp;
	$pakshaInstant = (new DateTimeImmutable('@' . (int)floor($pakshaInstantTimestamp)))->setTimezone($timezone);
	$paksha = pp_panchang_at($pakshaInstant)['paksha'];
	$context = $paksha . '_' . $window['period'];
	$durationProfile = $options['durationProfile'];
	$result = pp_evaluate_context(
		$config,
		$checksum,
		$context,
		$window['weekday'],
		$window['vedicDate'],
		$birthBird,
		$atTimestamp,
		$window['windowStart'],
		$window['windowEnd'],
		$timezone,
		$durationProfile
	);
	$result['warnings'] = array_merge($result['warnings'], $window['warnings']);
	$result['birthBird'] = $birthBird;
	$result['birthBirdSource'] = ($birthBirdResolution === null) ? 'MANUAL' : 'BIRTH_DETAILS';
	$result['evaluatedAt'] = $at->format('Y-m-d\TH:i:sP');
	if ($birthBirdResolution !== null) {
		$result['birthNakshatra'] = array(
			'number' => $birthBirdResolution['nakshatraNumber'],
			'name' => $birthBirdResolution['nakshatraName'],
			'birthPaksha' => $birthBirdResolution['birthPaksha'],
			'rasi' => $birthBirdResolution['moonRasi']
		);
		$result['warnings'] = array_merge($result['warnings'], $birthBirdResolution['warnings']);
		if (isset($config['dasa'])) {
			$result['dasa'] = pp_build_dasa(
				$config,
				$birthBirdResolution['nakshatraElapsedFraction'],
				$birthBirdResolution['birthInstant'],
				$at
			);
		}
	}
	if ($options['pakshaAt'] === 'QUERY_TIME') {
		$result['warnings'][] = 'Paksha is based on the evaluation time, not the Vedic-day sunrise.';
	}
	if ($durationProfile === 'NOTES_AND_EXCEL') {
		$result['warnings'][] = 'The NOTES_AND_EXCEL duration profile changes the waxing-night sub-activity lengths.';
	}
	// Printed rule: on a day when the ruling bird is also the padu bird, its authority is cancelled.
	$result['rulingBirdCancelled'] = $result['rulingBird'] === $result['dyingBird'];
	$result['timeMode'] = $window['effectiveTimeMode'];
	$result['pakshaAt'] = $options['pakshaAt'];
	$result['timezone'] = $timezone->getName();
	$result['warnings'] = pp_localize_warnings(array_values(array_unique($result['warnings'])), $options['locale']);

	$dayEvents = ($window['effectiveTimeMode'] === 'FIXED_0600_1800')
		? pp_get_fixed_events($window['vedicDate'], $timezone)
		: array('sunrise' => $window['sunrise'], 'sunset' => $window['sunset']);
	$vedicDateTime = new DateTimeImmutable($window['vedicDate'], $timezone);
	$nextDate = $vedicDateTime->modify('+1 day')->format('Y-m-d');
	if ($window['effectiveTimeMode'] === 'FIXED_0600_1800') {
		$nextSunrise = pp_get_fixed_events($nextDate, $timezone)['sunrise'];
	} else {
		$nextSunrise = $window['nextSunrise'];
	}

	$dayPeriod = pp_build_public_period(
		$config,
		$checksum,
		$paksha,
		'DAY',
		$window['weekday'],
		$birthBird,
		$dayEvents['sunrise'],
		$dayEvents['sunset'],
		$timezone,
		$durationProfile
	);
	$nightPeriod = pp_build_public_period(
		$config,
		$checksum,
		$paksha,
		'NIGHT',
		$window['weekday'],
		$birthBird,
		$dayEvents['sunset'],
		$nextSunrise,
		$timezone,
		$durationProfile
	);

	return array(
		'result' => $result,
		'day' => $dayPeriod,
		'night' => $nightPeriod,
		'paksha' => $paksha,
		'options' => $options,
		'sun' => array(
			'sunrise' => $dayEvents['sunrise'],
			'sunset' => $dayEvents['sunset'],
			'nextSunrise' => $nextSunrise
		),
		'at' => $at,
		'coordinates' => array($latitude, $longitude),
		'birthStar' => $birthBirdResolution === null ? null : $birthBirdResolution['nakshatraNumber'],
		'birthRasi' => $birthBirdResolution === null ? null : $birthBirdResolution['moonRasi']
	);
}

function pp_localize_warnings($warnings, $locale)
{
	if ($locale !== 'ta') {
		return $warnings;
	}
	$tamil = array(
		'Sunrise or sunset is unavailable at this location; fixed 06:00–18:00 timing is being used.' => 'இந்த இடத்தில் சூரிய உதயம் / மறைவு கிடைக்கவில்லை; நிலையான 06:00–18:00 நேரம் பயன்படுத்தப்படுகிறது.',
		'Birth time is close to a nakshatra or tithi boundary. Verify its accuracy or choose the bird manually.' => 'பிறந்த நேரம் நட்சத்திரம் அல்லது திதி மாறும் நேரத்திற்கு அருகில் உள்ளது. நேரத்தைச் சரிபார்க்கவும்.',
		'Paksha is based on the evaluation time, not the Vedic-day sunrise.' => 'பட்சம் சூரிய உதயத்தின்படி அல்லாமல், தேர்ந்தெடுத்த நேரத்தின்படி எடுக்கப்பட்டது.',
		'The NOTES_AND_EXCEL duration profile changes the waxing-night sub-activity lengths.' => 'குறிப்புகள் / Excel அட்டவணை வளர்பிறை இரவின் உட்தொழில் நேரங்களை மாற்றுகிறது.'
	);
	return array_map(function($warning) use ($tamil) {
		return isset($tamil[$warning]) ? $tamil[$warning] : $warning;
	}, $warnings);
}

/** Paksha at the sunrise of a local date, the same reference the timetable uses by default. */
function pp_paksha_for_sunrise($timestamp, $timezone)
{
	$instant = (new DateTimeImmutable('@' . (int)floor($timestamp)))->setTimezone($timezone);
	return pp_panchang_at($instant)['paksha'];
}

/** Padu and ruling status of one bird on each of the next days, starting from a Vedic date. */
function pp_build_week($config, $birthBird, $vedicDate, $timezone, $latitude, $longitude, $timeMode, $birthStar, $days = 7)
{
	$week = array();
	$start = new DateTimeImmutable($vedicDate, $timezone);
	for ($i = 0; $i < $days; $i++) {
		$day = $start->modify('+' . $i . ' day');
		$date = $day->format('Y-m-d');
		$events = $timeMode === 'FIXED_0600_1800' ? null : pp_get_solar_events($date, $timezone, $latitude, $longitude);
		if ($events === null) {
			$events = pp_get_fixed_events($date, $timezone);
		}
		$paksha = pp_paksha_for_sunrise($events['sunrise'], $timezone);
		$weekday = strtoupper($day->format('D'));
		$padu = $config['dyingBird'][$paksha][$weekday] === $birthBird;
		$sunrise = (new DateTimeImmutable('@' . (int)$events['sunrise']))->setTimezone($timezone);
		$star = pp_panchang_at($sunrise)['nakshatraNumber'];
		$week[] = array(
			'date' => $date,
			'weekday' => $weekday,
			'paksha' => $paksha,
			'isPadu' => $padu,
			'isRulingDay' => !$padu && $config['rulingBird'][$paksha . '_DAY'][$weekday] === $birthBird,
			'isRulingNight' => !$padu && $config['rulingBird'][$paksha . '_NIGHT'][$weekday] === $birthBird,
			'tara' => $birthStar === null ? null : tpp_tara_balam($birthStar, $star)
		);
	}
	return $week;
}

/**
 * Rahu kalam, Yamagandam, Kuligai and the sunrise times exactly as the Panchang page has them:
 * the same lib.php functions, fed the same values. The caller must have loaded lib.php.
 * Nothing here works these periods out for itself.
 */
function pp_panchang_day($date, $coordinates, $timezoneName)
{
	global $today_sunrise, $today_sunset, $dayofweek, $g_agas;

	$timezone = pp_get_timezone($timezoneName);
	$previousTimezone = date_default_timezone_get();
	date_default_timezone_set($timezone->getName());
	list($latitude, $longitude) = array((float)$coordinates[0], (float)$coordinates[1]);
	$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));

	$today_sunrise = $date . ' ' . getSunrise(strtotime($date), $latitude, $longitude);
	$today_sunset = $date . ' ' . getSunset(strtotime($date), $latitude, $longitude);
	$dayofweek = date('w', strtotime($date));
	$g_agas = null;

	$periods = array();
	$ranges = array('rahu' => getRahuKaalam(), 'yamagandam' => getEmaKantam(), 'kuligai' => getKulikai());
	foreach ($ranges as $name => $range) {
		$parts = preg_split('/\s*-\s*/', $range, 2);
		$periods[$name] = array(
			'start' => (new DateTimeImmutable($date . ' ' . $parts[0], $timezone))->format('Y-m-d\TH:i:sP'),
			'end' => (new DateTimeImmutable($date . ' ' . $parts[1], $timezone))->format('Y-m-d\TH:i:sP')
		);
	}
	$day = array(
		'periods' => $periods,
		'sun' => array(
			'sunrise' => strtotime($today_sunrise),
			'sunset' => strtotime($today_sunset),
			'nextSunrise' => strtotime($nextDate . ' ' . getSunrise(strtotime($nextDate), $latitude, $longitude))
		)
	);
	date_default_timezone_set($previousTimezone);
	return $day;
}

/**
 * Everything on the daily screens besides the bird timetable itself: the best windows, Gowri,
 * tara and chandra balam, and the coming week. Gowri, tara and chandra come from the Panchang
 * helpers. Pass pp_panchang_day() to add Rahu kalam, Yamagandam and Kuligai and to use the
 * Panchang's sunrise for Gowri.
 */
function pp_daily_extras($computed, $panchangDay = null)
{
	list($config) = pp_load_config();
	$result = $computed['result'];
	$timezone = pp_get_timezone($result['timezone']);
	$sun = $panchangDay === null ? $computed['sun'] : $panchangDay['sun'];
	$weekdayIndex = (int)(new DateTimeImmutable($result['vedicDate'], $timezone))->format('w');
	$iso = function($timestamp) use ($timezone) {
		return pp_iso_time($timestamp, $timezone);
	};

	$windows = array();
	foreach (array('day', 'night') as $half) {
		foreach ($computed[$half]['yamas'] as $yama) {
			if ($yama['mainActivity'] === 'SAAVU' || $yama['mainActivity'] === 'THUYIL') {
				continue;
			}
			foreach ($yama['subTimeline'] as $sub) {
				if ($sub['activity'] !== 'ARASU' && $sub['activity'] !== 'OON') {
					continue;
				}
				$windows[] = array(
					'half' => strtoupper($half),
					'start' => $sub['start'],
					'end' => $sub['end'],
					'main' => $yama['mainActivity'],
					'sub' => $sub['activity'],
					'grade' => $yama['mainActivity'] === 'NADAI' ? 'GOOD' : 'BEST'
				);
			}
		}
	}

	$gowri = array();
	foreach (tpp_gowri($weekdayIndex, $sun['sunrise'], $sun['sunset'], $sun['nextSunrise'], $timezone->getName()) as $segment) {
		$gowri[] = array(
			'half' => strtoupper($segment['period']),
			'name' => $segment['name'],
			'quality' => $segment['quality'],
			// minutes cut off the same way the Panchang prints them, so both pages agree
			'start' => $iso($segment['start'] - ($segment['start'] % 60)),
			'end' => $iso($segment['end'] - ($segment['end'] % 60))
		);
	}

	$moment = pp_panchang_at($computed['at']);
	$tara = null;
	$chandra = null;
	if ($computed['birthStar'] !== null) {
		$tara = tpp_tara_balam($computed['birthStar'], $moment['nakshatraNumber']);
		$chandra = array(
			'position' => (($moment['moonRasi'] - $computed['birthRasi'] + 12) % 12) + 1,
			'quality' => tpp_chandra_balam($computed['birthRasi'], $moment['moonRasi'])
		);
	}

	return array(
		'periods' => $panchangDay === null ? null : $panchangDay['periods'],
		'windows' => $windows,
		'gowri' => $gowri,
		'moonStar' => array('number' => $moment['nakshatraNumber'], 'name' => $moment['nakshatraName']),
		'tara' => $tara,
		'chandra' => $chandra,
		'week' => pp_build_week(
			$config,
			$result['birthBird'],
			$result['vedicDate'],
			$timezone,
			$computed['coordinates'][0],
			$computed['coordinates'][1],
			$result['timeMode'],
			$computed['birthStar']
		)
	);
}

function pp_calculate_day_request($request, $savedSettings = array())
{
	if (!isset($request['date']) || !is_string($request['date'])
		|| !preg_match('/^\d{4}-\d{2}-\d{2}$/', $request['date'])) {
		throw new InvalidArgumentException('Enter the day as YYYY-MM-DD.');
	}
	$timezone = pp_get_timezone(isset($request['timezone']) ? $request['timezone'] : '');
	$noon = pp_parse_local_datetime($request['date'], '12:00:00', $timezone);
	$request['at'] = $noon->format('Y-m-d\TH:i:sP');
	$computed = pp_calculate_request($request, $savedSettings);

	return array(
		'vedicDate' => $computed['result']['vedicDate'],
		'paksha' => $computed['paksha'],
		'weekday' => $computed['result']['weekday'],
		'day' => $computed['day'],
		'night' => $computed['night'],
		'warnings' => $computed['result']['warnings'],
		'configVersion' => $computed['result']['configVersion']
	);
}
