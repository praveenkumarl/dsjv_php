<?php
require_once __DIR__ . '/../includes/pancha_pakshi_service.php';

function pp_service_test_assert($condition, $message)
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

$baseRequest = array(
	'at' => '2024-01-02T12:00:00+05:30',
	'timezone' => 'Asia/Kolkata',
	'latitude' => 13.0827,
	'longitude' => 80.2707,
	'birthBird' => 'KAAGAM',
	'options' => array(
		'timeMode' => 'FIXED_0600_1800',
		'pakshaAt' => 'SUNRISE_OF_VEDIC_DAY',
		'durationProfile' => 'PRINTED_TABLES',
		'locale' => 'en'
	)
);

$systemTimezone = date_default_timezone_get();
$solarEvents = pp_get_solar_events('2024-01-02', new DateTimeZone('Asia/Kolkata'), 13.0827, 80.2707);
$solarSunrise = pp_iso_time($solarEvents['sunrise'], new DateTimeZone('Asia/Kolkata'));
pp_service_test_assert(substr($solarSunrise, 0, 10) === '2024-01-02', 'Sunrise calculation should use the location’s local calendar date.');
pp_service_test_assert(date_default_timezone_get() === $systemTimezone, 'Solar calculation should restore the server timezone.');

$computed = pp_calculate_request($baseRequest);
pp_service_test_assert($computed['result']['birthBird'] === 'KAAGAM', 'Manual birth bird was not returned.');
pp_service_test_assert($computed['result']['birthBirdSource'] === 'MANUAL', 'Manual birth bird source was not identified.');
pp_service_test_assert($computed['result']['context'] === $computed['paksha'] . '_DAY', 'Noon should resolve to the Vedic day period.');
pp_service_test_assert(count($computed['day']['yamas']) === 5 && count($computed['night']['yamas']) === 5, 'Full day and night timelines should each contain five yamas.');
pp_service_test_assert($computed['day']['yamas'][0]['start'] === '2024-01-02T06:00:00+05:30', 'Fixed day timeline should start at 06:00 local time.');
pp_service_test_assert($computed['night']['yamas'][4]['end'] === '2024-01-03T06:00:00+05:30', 'Fixed night timeline should end at the next 06:00 local time.');

$sunriseRequest = $baseRequest;
$sunriseRequest['options']['timeMode'] = 'SUNRISE_SUNSET';
$sunriseComputed = pp_calculate_request($sunriseRequest);
pp_service_test_assert($sunriseComputed['result']['context'] === $sunriseComputed['paksha'] . '_DAY', 'Sunrise mode should resolve a noon instant against the location’s local date.');
pp_service_test_assert(substr($sunriseComputed['day']['yamas'][0]['start'], 0, 10) === '2024-01-02', 'Sunrise-mode day timeline should use the selected location date.');

$autoRequest = $baseRequest;
unset($autoRequest['birthBird']);
$autoRequest['birthDate'] = '1990-08-15';
$autoRequest['birthTime'] = '12:30:00';
$autoRequest['birthTimezone'] = 'Asia/Kolkata';
$autoComputed = pp_calculate_request($autoRequest);
pp_service_test_assert($autoComputed['result']['birthBirdSource'] === 'BIRTH_DETAILS', 'Birth details should select the nakshatra resolver.');
pp_service_test_assert(in_array($autoComputed['result']['birthBird'], array('VALLURU', 'ANDHAI', 'KAAGAM', 'KOZHI', 'MAYIL'), true), 'Birth resolver returned an unknown bird.');
pp_service_test_assert(isset($autoComputed['result']['birthNakshatra']['number']), 'Birth nakshatra details should be included.');

$beforeSunrise = $baseRequest;
$beforeSunrise['at'] = '2024-01-02T05:59:00+05:30';
$beforeSunriseResult = pp_calculate_request($beforeSunrise)['result'];
pp_service_test_assert($beforeSunriseResult['vedicDate'] === '2024-01-01', 'Before-sunrise moment should belong to the previous Vedic day.');
pp_service_test_assert(substr($beforeSunriseResult['context'], -5) === 'NIGHT', 'Before-sunrise moment should resolve to night.');
pp_service_test_assert($beforeSunriseResult['weekday'] === 'MON', 'Before-sunrise weekday should belong to the previous day.');

$sunrise = $baseRequest;
$sunrise['at'] = '2024-01-02T06:00:00+05:30';
$sunriseResult = pp_calculate_request($sunrise)['result'];
pp_service_test_assert(substr($sunriseResult['context'], -3) === 'DAY', 'Exactly at sunrise should belong to day.');

$sunset = $baseRequest;
$sunset['at'] = '2024-01-02T18:00:00+05:30';
$sunsetResult = pp_calculate_request($sunset)['result'];
pp_service_test_assert(substr($sunsetResult['context'], -5) === 'NIGHT', 'Exactly at sunset should belong to night.');

$polarRequest = $baseRequest;
$polarRequest['at'] = '2024-12-21T12:00:00+01:00';
$polarRequest['timezone'] = 'Europe/Oslo';
$polarRequest['latitude'] = 89;
$polarRequest['longitude'] = 0;
$polarRequest['options']['timeMode'] = 'SUNRISE_SUNSET';
$polarResult = pp_calculate_request($polarRequest)['result'];
pp_service_test_assert($polarResult['timeMode'] === 'FIXED_0600_1800', 'Polar sunrise absence should switch to fixed timing.');
pp_service_test_assert(count($polarResult['warnings']) > 0, 'Polar timing fallback should be reported to the user.');

$day = pp_calculate_day_request(array(
	'date' => '2024-01-02',
	'timezone' => 'Asia/Kolkata',
	'latitude' => 13.0827,
	'longitude' => 80.2707,
	'birthBird' => 'KAAGAM',
	'options' => $baseRequest['options']
));
pp_service_test_assert($day['vedicDate'] === '2024-01-02', 'Day endpoint should preserve the requested Vedic date.');
pp_service_test_assert(count($day['day']['yamas']) === 5 && count($day['night']['yamas']) === 5, 'Day endpoint should return both complete timelines.');

$defaults = pp_normalize_options(array(), array(
	'timeMode' => null,
	'pakshaAt' => null,
	'durationProfile' => null,
	'locale' => null
));
pp_service_test_assert($defaults['timeMode'] === 'SUNRISE_SUNSET', 'Empty saved options should fall back to the time-mode default.');
pp_service_test_assert($defaults['durationProfile'] === 'PRINTED_TABLES', 'Empty saved options should fall back to the duration-profile default.');
$overridden = pp_normalize_options(
	array('timeMode' => 'FIXED_0600_1800'),
	array('timeMode' => 'SUNRISE_SUNSET')
);
pp_service_test_assert($overridden['timeMode'] === 'FIXED_0600_1800', 'Request options should override saved preferences.');

// Dasa: worked example from the reference video (Shatabhisha, 4deg08' elapsed of 13deg20').
list($dasaConfig) = pp_load_config();
$dasaBirth = new DateTimeImmutable('2000-06-01 10:00:00', new DateTimeZone('Asia/Kolkata'));
$dasaAt = new DateTimeImmutable('2024-06-01 10:00:00', new DateTimeZone('Asia/Kolkata'));
$video = pp_build_dasa($dasaConfig, 248 / 800, $dasaBirth, $dasaAt);
pp_service_test_assert(abs($video['position'] - 69.0) < 0.01, 'Video example should land at 69 years of the cycle.');
pp_service_test_assert($video['startActivity'] === 'SAAVU', 'Video example should start in SAAVU.');
pp_service_test_assert(abs($video['balanceYears'] - 1.0) < 0.01, 'Video example should have 1 year of SAAVU balance.');
$videoOrder = array_map(function($period) { return $period['activity']; }, array_slice($video['periods'], 0, 5));
pp_service_test_assert($videoOrder === array('SAAVU', 'ARASU', 'OON', 'NADAI', 'THUYIL'), 'Dasa should continue SAAVU, ARASU, OON, NADAI, THUYIL.');
pp_service_test_assert(abs($video['periods'][1]['endAge'] - 31.0) < 0.01, 'ARASU should end 31 years after birth (video: 2031 for a 2000 birth).');
pp_service_test_assert(abs($video['periods'][2]['endAge'] - 36.0) < 0.01, 'OON should end at age 36.');
pp_service_test_assert(abs($video['periods'][3]['endAge'] - 61.0) < 0.01, 'NADAI should end at age 61.');
pp_service_test_assert(abs($video['periods'][4]['endAge'] - 81.0) < 0.01, 'THUYIL should end at age 81.');
pp_service_test_assert($video['periods'][1]['isCurrent'] === true, 'Age 24 should fall inside the ARASU dasa.');
$totalYears = 0.0;
foreach ($video['periods'] as $period) { $totalYears += $period['years']; }
pp_service_test_assert(abs($totalYears - 100.0) < 0.05, 'Dasa periods should cover exactly one 100-year cycle.');


// Bukthi: printed book table (p.184) - dasa -> bukthi lengths in years, in order.
$bukthiTable = array(
	'OON' => array('OON' => 0.25, 'NADAI' => 1.25, 'THUYIL' => 1, 'SAAVU' => 1, 'ARASU' => 1.5),
	'NADAI' => array('NADAI' => 6.25, 'THUYIL' => 5, 'SAAVU' => 5, 'ARASU' => 7.5, 'OON' => 1.25),
	'THUYIL' => array('THUYIL' => 4, 'SAAVU' => 4, 'ARASU' => 6, 'OON' => 1, 'NADAI' => 5),
	'SAAVU' => array('SAAVU' => 4, 'ARASU' => 6, 'OON' => 1, 'NADAI' => 5, 'THUYIL' => 4),
	'ARASU' => array('ARASU' => 9, 'OON' => 1.5, 'NADAI' => 7.5, 'THUYIL' => 6, 'SAAVU' => 6)
);
foreach ($bukthiTable as $dasaActivity => $expected) {
	$full = (float)$dasaConfig['dasa']['years'][$dasaActivity];
	$items = pp_build_bukthi($dasaConfig, $dasaActivity, $full, 0.0, $full, 0.0, $dasaBirth, $dasaAt);
	$actual = array();
	foreach ($items as $item) { $actual[$item['activity']] = $item['years']; }
	pp_service_test_assert(array_keys($actual) === array_keys($expected), "Bukthi order for $dasaActivity should follow the book table.");
	foreach ($expected as $activity => $years) {
		pp_service_test_assert(abs($actual[$activity] - $years) < 0.001, "Bukthi $dasaActivity/$activity should be $years years.");
	}
}
// Book worked example: Mrigashira, 4deg20' (260') remaining -> 32.5 years -> THUYIL with 17.5 years balance.
$book = pp_build_dasa($dasaConfig, 1 - 260 / 800, $dasaBirth, $dasaAt);
pp_service_test_assert($book['startActivity'] === 'THUYIL' && abs($book['balanceYears'] - 17.5) < 0.01, 'Book example should start in THUYIL with 17.5 years balance.');
$bookOrder = array_map(function($period) { return $period['activity']; }, array_slice($book['periods'], 0, 3));
pp_service_test_assert($bookOrder === array('THUYIL', 'SAAVU', 'ARASU'), 'Book example should run THUYIL, SAAVU, ARASU.');
$firstBukthiYears = 0.0;
foreach ($book['periods'][0]['bukthi'] as $item) { $firstBukthiYears += $item['years']; }
pp_service_test_assert(abs($firstBukthiYears - 17.5) < 0.01, 'Bukthi of the balance dasa should cover exactly the balance years.');
pp_service_test_assert($book['periods'][0]['bukthi'][0]['activity'] === 'THUYIL' && abs($book['periods'][0]['bukthi'][0]['years'] - 1.5) < 0.01, 'First bukthi should be the unexpired 1.5 years of THUYIL/THUYIL.');


// Birth star and paksha, checked against the Swiss Ephemeris (Lahiri) used by the birth chart.
$starCases = array(
	array('2000-01-01 11:30:00', 15, 'WANING'),
	array('1990-08-15 12:30:00', 4, 'WANING'),
	array('2026-12-23 10:00:00', 5, 'WAXING'),
	array('1975-12-31 17:30:00', 19, 'WANING')
);
foreach ($starCases as $case) {
	$panchangNow = pp_panchang_at(new DateTimeImmutable($case[0], new DateTimeZone('Asia/Kolkata')));
	pp_service_test_assert($panchangNow['nakshatraNumber'] === $case[1], 'Wrong birth star for ' . $case[0]);
	pp_service_test_assert($panchangNow['paksha'] === $case[2], 'Wrong paksha for ' . $case[0]);
}

// Daily extras and the rule that a padu bird cannot hold authority.
$daily = pp_daily_extras($autoComputed);
pp_service_test_assert(count($daily['week']) === 7, 'The week view should cover seven days.');
pp_service_test_assert($daily['week'][0]['date'] === $autoComputed['result']['vedicDate'], 'The week should start on the Vedic date.');
pp_service_test_assert(count($daily['gowri']) === 16, 'Gowri should list eight day and eight night parts.');
pp_service_test_assert($daily['periods'] === null, 'Rahu kalam, Yamagandam and Kuligai must come from the Panchang, never be worked out here.');
pp_service_test_assert($daily['tara'] !== null && $daily['chandra'] !== null, 'Birth details should give tara and chandra balam.');
foreach ($daily['windows'] as $window) {
	pp_service_test_assert(in_array($window['sub'], array('ARASU', 'OON'), true) && !in_array($window['main'], array('THUYIL', 'SAAVU'), true), 'A best time must be a Ruling or Eating sub-period in a strong yama.');
}
foreach ($daily['week'] as $weekDay) {
	pp_service_test_assert(!($weekDay['isPadu'] && ($weekDay['isRulingDay'] || $weekDay['isRulingNight'])), 'A padu day cannot also be an authority day.');
}
$manualDaily = pp_daily_extras($computed);
pp_service_test_assert($manualDaily['tara'] === null && $manualDaily['chandra'] === null, 'A manually chosen bird has no tara or chandra balam.');

list($ruleConfig) = pp_load_config();
foreach (array('TUE' => 'VALLURU', 'FRI' => 'MAYIL', 'SAT' => 'KOZHI') as $weekday => $bird) {
	pp_service_test_assert($ruleConfig['rulingBird']['WANING_NIGHT'][$weekday] === $ruleConfig['dyingBird']['WANING'][$weekday]
		&& $ruleConfig['dyingBird']['WANING'][$weekday] === $bird, 'Waning-night ' . $weekday . ' should be the cancelled-authority case.');
}

echo "Pancha Pakshi service tests passed.\n";
