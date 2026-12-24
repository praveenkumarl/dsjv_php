<?php
require_once __DIR__ . '/../includes/tamil_panchang_extension.php';

function tpe_test_assert($condition, $message)
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

$config = tpe_load_config();
tpe_test_assert($config['settings']['festival_reference'] === 'thirukanitha_drik', 'Festival convention should use the selected Thirukanitha/Drik reference.');
tpe_test_assert($config['settings']['ekadasi_tradition'] === 'smartha', 'Ekadasi convention should use the selected Smartha rules.');
tpe_test_assert($config['settings']['muhurtham_rule_profile'] === 'provisional_general', 'Muhurtham seed rules should remain marked provisional.');
tpe_test_assert(tpe_get_festival_icon_key('SANKATAHARA_CHATURTHI') === 'ganesha', 'Chaturthi should resolve to the Ganesha icon.');
tpe_test_assert(tpe_get_festival_icon_key('SASHTI') === 'vel', 'Sashti should resolve to the Vel icon.');
tpe_test_assert(tpe_get_festival_icon_key('', 'விசாகம்') === 'star', 'A bare nakshatra name should not be mistaken for a Murugan festival.');
$namedIconObservance = tpe_get_festival_icon_key('', 'வைகாசி விசாகம்');
tpe_test_assert($namedIconObservance === 'vel', 'A specific Murugan observance name should resolve to the Vel icon.');
$adhikaLunations = tpe_lunar_month_indices(array(
	array('elongation_unwrapped' => -13, 'sun_unwrapped' => 100),
	array('elongation_unwrapped' => 1, 'sun_unwrapped' => 100),
	array('elongation_unwrapped' => 347, 'sun_unwrapped' => 100),
	array('elongation_unwrapped' => 361, 'sun_unwrapped' => 100)
));
tpe_test_assert(
	isset($adhikaLunations[0])
		&& $adhikaLunations[0]['is_adhika'] === true
		&& $adhikaLunations[0]['lunar_month_idx'] === 5
		&& $adhikaLunations[0]['skips_month'] === false,
	'Consecutive new moons in the same solar sign should mark an Adhika month.'
);
$kshayaLunations = tpe_lunar_month_indices(array(
	array('elongation_unwrapped' => -13, 'sun_unwrapped' => 100),
	array('elongation_unwrapped' => 1, 'sun_unwrapped' => 100),
	array('elongation_unwrapped' => 347, 'sun_unwrapped' => 160),
	array('elongation_unwrapped' => 361, 'sun_unwrapped' => 160)
));
tpe_test_assert(
	isset($kshayaLunations[0])
		&& $kshayaLunations[0]['skips_month'] === true,
	'A two-sign solar advance between new moons should mark a Kshaya month.'
);
foreach ($config['solar_festivals'] as $festival) {
	tpe_test_assert(
		tpe_get_observance_importance($config, 'solar', $festival['name_en'], 'en') !== ''
			&& tpe_get_observance_importance($config, 'solar', $festival['name_en'], 'ta') !== '',
		'Every solar observance should have concise English and Tamil importance text.'
	);
}
foreach ($config['lunar_festivals'] as $festival) {
	tpe_test_assert(
		tpe_get_observance_importance($config, 'lunar', $festival['code'], 'en') !== ''
			&& tpe_get_observance_importance($config, 'lunar', $festival['code'], 'ta') !== '',
		'Every lunar observance should have concise English and Tamil importance text.'
	);
}
$timezone = 'Asia/Kolkata';
$decemberMonthSamples = tpe_get_month_ephemeris_samples('2026-12-12', $timezone);
$decemberMonthStarts = tpe_expand_tamil_month_starts(
	$decemberMonthSamples,
	array(8 => '2026-11-16')
);
tpe_test_assert(
	isset($decemberMonthStarts[9]) && $decemberMonthStarts[9] === '2026-12-16',
	'A Tamil month should start on the day the sun enters the sign when that is before sunset.'
);
$decemberAnchoredMonthStarts = tpe_expand_tamil_month_starts(
	$decemberMonthSamples,
	array(9 => '2026-12-16')
);
tpe_test_assert(
	$decemberAnchoredMonthStarts[9] === '2026-12-16',
	'An explicitly supplied Tamil month start must not be shifted by sampled solar transitions.'
);
$decemberMonthFestivals = tpe_get_month_solar_festivals(
	'2026-12-17',
	$config,
	'en',
	array(12 => 'December'),
	$decemberAnchoredMonthStarts
);
tpe_test_assert(
	array_reduce($decemberMonthFestivals, function($found, $festival) {
		return $found || ($festival['name'] === 'Margazhi Pirappu' && $festival['date'] === '2026-12-16');
	}, false),
	'Margazhi Pirappu should remain on the configured first day when the next day is requested.'
);
tpe_test_assert(
	!in_array('Margazhi Pirappu', tpe_get_solar_festivals(9, 2, $config, 'en'), true),
	'Margazhi Pirappu must not be returned as a daily festival on Margazhi 2.'
);
$observanceDates = function($name, $date) use ($config, $timezone) {
	$samples = tpe_get_month_ephemeris_samples($date, $timezone);
	$festivals = tpe_get_month_festivals($date, $config, 'en', array(), tpe_expand_tamil_month_starts($samples, array()), $timezone, 13.0827, 80.2707, $samples);
	return array_values(array_map(function($festival) {
		return $festival['date'];
	}, array_filter($festivals, function($festival) use ($name) {
		return $festival['name'] === $name;
	})));
};
tpe_test_assert(
	$observanceDates('Chitra Pournami', '2026-04-01') === array() && $observanceDates('Chitra Pournami', '2026-05-01') === array('2026-05-01'),
	'Chitra Pournami should be the full moon of the Tamil month of Chithirai.'
);
tpe_test_assert(
	$observanceDates('Chitra Pournami', '2014-04-01') === array() && $observanceDates('Chitra Pournami', '2014-05-01') === array('2014-05-14'),
	'Chitra Pournami should be the later full moon when Chithirai has two.'
);
tpe_test_assert(
	array_merge($observanceDates('Chitra Pournami', '2045-04-01'), $observanceDates('Chitra Pournami', '2045-05-01')) === array('2045-04-30'),
	'An observance touching the last day of one month and the first of the next should have one date.'
);
foreach (array(
	array('Pournami', '2026-12-01', '2026-12-23'), // over by 6:58 on the 24th
	array('Pournami', '2025-08-01', '2025-08-08'),
	array('Pournami', '2024-12-01', '2024-12-15'),
	array('Amavasai', '2026-11-01', '2026-11-08'),
	array('Amavasai', '2026-02-01', '2026-02-17')
) as $published) {
	tpe_test_assert(
		$observanceDates($published[0], $published[1]) === array($published[2]),
		$published[0] . ' should match the published Tamil Nadu date ' . $published[2] . '.'
	);
}
$daily = tpe_build_daily_data(
	'2026-12-13',
	$timezone,
	'2026-12-13 06:00:00',
	'2026-12-13 18:00:00',
	'2026-12-14 06:00:00',
	'பராபவ, கார்த்திகை 27',
	'en',
	array(12 => 'December'),
	array(7 => '2026-10-18', 8 => '2026-11-17', 9 => '2026-12-16')
);

tpe_test_assert($daily['durmuhurtham'][0]['display'] === '4:24 PM - 5:12 PM', 'Sunday Durmuhurtham should use its configured fourteenth daylight segment.');
tpe_test_assert($daily['brahma_muhurtham']['display'] === '4:24 AM - 5:12 AM', 'Brahma Muhurtham should end 48 minutes before sunrise.');
tpe_test_assert(
	!array_key_exists('rahu', $daily)
		&& !array_key_exists('yamagandam', $daily)
		&& !array_key_exists('kuligai', $daily)
		&& !array_key_exists('abhijit', $daily)
		&& !array_key_exists('soolam', $daily)
		&& !array_key_exists('hora', $daily),
	'Existing Panchang features must not be duplicated by the extension.'
);
tpe_test_assert($daily['calendar']['tamil_year_index'] === 40, 'Tamil year index for Parabhava should be 40.');
tpe_test_assert($daily['calendar']['thiruvalluvar_year'] === 2057, 'Thiruvalluvar year should follow the Thai-year convention.');
tpe_test_assert($daily['reference_status']['durmuhurtham'] === 'corroborated', 'Durmuhurtham should remain marked corroborated until golden tests pass.');
tpe_test_assert($daily['month_festivals'][0]['reference_status'] === 'unverified', 'Solar festival entries should remain marked unverified until golden tests pass.');
tpe_test_assert(count($daily['warnings']) > 0, 'Unverified or corroborated data must propagate warnings.');
tpe_test_assert(count($daily['month_festivals']) > 0, 'The selected Tamil month should include its configured monthly Pirappu observance.');
tpe_test_assert(
	array_reduce($daily['month_festivals'], function($found, $festival) {
		return $found || ($festival['name'] === 'Margazhi Pirappu' && $festival['tamil_day'] === 1 && $festival['date'] === '2026-12-16');
	}, false),
	'The Gregorian-month list should include solar observances from the next Tamil month.'
);

$thaiPongal = tpe_build_daily_data(
	'2026-01-14',
	$timezone,
	'2026-01-14 06:00:00',
	'2026-01-14 18:00:00',
	'2026-01-15 06:00:00',
	'பராபவ, தை 1',
	'ta',
	array(1 => 'ஜனவரி'),
	array(9 => '2025-12-16', 10 => '2026-01-14', 11 => '2026-02-13')
);
tpe_test_assert(in_array('தை பொங்கல்', $thaiPongal['festivals'], true), 'Thai 1 should return the configured Thai Pongal marker.');
tpe_test_assert($thaiPongal['calendar']['tamil_year_index'] === 39, 'Thai dates before Chithirai should remain in the previous Tamil year.');
tpe_test_assert($thaiPongal['calendar']['thiruvalluvar_year'] === 2057, 'Thiruvalluvar year should change at Thai 1.');
tpe_test_assert(
	array_reduce($thaiPongal['month_festivals'], function($found, $festival) {
		return $found || (
			$festival['name'] === 'தை பொங்கல்'
			&& $festival['code'] === 'THAI_PONGAL'
			&& $festival['icon_key'] === 'pongal'
			&& $festival['tamil_day'] === 1
			&& $festival['date'] === '2026-01-14'
			&& $festival['date_display'] === '14 ஜனவரி 2026'
		);
	}, false),
	'The Gregorian-month list should include Thai Pongal, its stable code and icon key.'
);

$thaiPongalDeferred = tpe_build_daily_data(
	'2026-01-14',
	$timezone,
	'2026-01-14 06:00:00',
	'2026-01-14 18:00:00',
	'2026-01-15 06:00:00',
	'பராபவ, தை 1',
	'ta',
	array(1 => 'ஜனவரி'),
	array(9 => '2025-12-16', 10 => '2026-01-14', 11 => '2026-02-13'),
	13.0827,
	80.2707,
	false
);
tpe_test_assert($thaiPongalDeferred['month_festivals'] === array(), 'Deferred daily data should skip expensive monthly festival resolution.');
tpe_test_assert(in_array('தை பொங்கல்', $thaiPongalDeferred['festivals'], true), 'Deferring monthly festivals should preserve same-day solar observances.');

$february2027 = tpe_build_daily_data(
	'2027-02-01',
	$timezone,
	'2027-02-01 06:30:00',
	'2027-02-01 18:00:00',
	'2027-02-02 06:30:00',
	'பராபவ, தை 18',
	'ta',
	array(2 => 'பிப்ரவரி'),
	array(9 => '2026-12-16', 10 => '2027-01-15', 11 => '2027-02-14')
);
tpe_test_assert(
	array_reduce($february2027['month_festivals'], function($found, $festival) {
		return $found || ($festival['name'] === 'மாசி பிறப்பு' && $festival['date'] === '2027-02-14');
	}, false),
	'The February list should retain Maasi Pirappu on its Gregorian date.'
);
tpe_test_assert(
	array_reduce($february2027['month_festivals'], function($found, $festival) {
		return $found || (($festival['code'] ?? '') === 'PRADOSHAM' && $festival['date'] === '2027-02-03');
	}, false)
		&& array_reduce($february2027['month_festivals'], function($found, $festival) {
			return $found || (($festival['code'] ?? '') === 'PRADOSHAM' && $festival['date'] === '2027-02-18');
		}, false),
	'The monthly list should include both Pradosham tithis using the configured Pradosha window.'
);
tpe_test_assert(
	array_reduce($february2027['month_festivals'], function($found, $festival) {
		return $found || (($festival['code'] ?? '') === 'EKADASI' && $festival['reference_status'] === 'unverified' && count($festival['warnings']) > 0);
	}, false),
	'Lunar observances should expose their unverified reference status and warning.'
);
foreach (array('AMAVASAI', 'POURNAMI', 'SASHTI', 'SIVARATHIRI_MONTHLY') as $expectedCode) {
	tpe_test_assert(
		array_reduce($february2027['month_festivals'], function($found, $festival) use ($expectedCode) {
			return $found || ($festival['code'] ?? '') === $expectedCode;
		}, false),
		'The month list should include the configured ' . $expectedCode . ' observance.'
	);
}
$march2027 = tpe_get_month_festivals(
	'2027-03-01',
	$config,
	'en',
	array(3 => 'March'),
	array(11 => '2027-02-14', 12 => '2027-03-15'),
	$timezone,
	13.0827,
	80.2707
);
tpe_test_assert(
	array_reduce($march2027, function($found, $festival) {
		return $found || (
			($festival['code'] ?? '') === 'MAHA_SHIVARATRI'
			&& $festival['date'] === '2027-03-06'
			&& ($festival['icon_key'] ?? '') === 'trishul'
		);
	}, false),
	'Amanta lunar-month assignment should place Maha Shivaratri in the Magha lunation and return its icon key.'
);
tpe_test_assert(
	array_reduce($february2027['month_festivals'], function($found, $festival) {
		return $found || (
			($festival['code'] ?? '') === 'POURNAMI'
			&& $festival['date'] === '2027-02-20'
			&& $festival['note'] === ''
		);
	}, false),
	'Pournami should be the day it prevails at aparahna, even when it misses sunrise.'
);
tpe_test_assert(
	array_reduce($february2027['month_festivals'], function($found, $festival) {
		return $found || (
			($festival['code'] ?? '') === 'SANKATAHARA_CHATURTHI'
			&& $festival['date'] === '2027-02-24'
			&& strpos($festival['note'], 'சந்திர உதய') !== false
		);
	}, false),
	'Sankatahara Chaturthi should fall back with a note when its tithi misses moonrise.'
);
$februaryPradosham = tpe_build_daily_data(
	'2027-02-03',
	$timezone,
	'2027-02-03 06:30:00',
	'2027-02-03 18:00:00',
	'2027-02-04 06:30:00',
	'பராபவ, தை 20',
	'en',
	array(2 => 'February'),
	array(9 => '2026-12-16', 10 => '2027-01-15', 11 => '2027-02-14')
);
tpe_test_assert(in_array('Pradosham', $februaryPradosham['festivals'], true), 'Daily observances should include a lunar festival on the selected date.');
tpe_test_assert(
	!array_reduce($february2027['month_festivals'], function($found, $festival) {
		return $found || in_array($festival['name'], array('தை பொங்கல்', 'மாட்டுப் பொங்கல்', 'காணும் பொங்கல்'), true);
	}, false),
	'February observances should not include Thai festivals that occurred in January.'
);

$thursday = tpe_build_daily_data(
	'2026-12-10',
	$timezone,
	'2026-12-10 06:00:00',
	'2026-12-10 18:00:00',
	'2026-12-11 06:00:00',
	'பராபவ, கார்த்திகை 24',
	'en'
);
tpe_test_assert(count($thursday['durmuhurtham']) === 2, 'Thursday should return both configured Durmuhurtham segments.');
tpe_test_assert($thursday['durmuhurtham'][0]['display'] === '10:00 AM - 10:48 AM', 'Thursday first Durmuhurtham segment is incorrect.');
tpe_test_assert($thursday['durmuhurtham'][1]['display'] === '2:48 PM - 3:36 PM', 'Thursday second Durmuhurtham segment is incorrect.');

echo "Tamil Panchang extension tests passed.\n";
