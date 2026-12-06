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

echo "Pancha Pakshi service tests passed.\n";
