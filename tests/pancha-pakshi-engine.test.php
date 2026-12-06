<?php
require_once __DIR__ . '/../includes/pancha_pakshi_engine.php';

function pp_test_assert($condition, $message)
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

function pp_test_timestamp($dateTime)
{
	return (float)(new DateTimeImmutable($dateTime, new DateTimeZone('UTC')))->format('U.u');
}

function pp_test_find_yama($timeline, $at)
{
	foreach ($timeline['yamas'] as $yama) {
		if ($at >= $yama['startTs'] && $at < $yama['endTs']) {
			return $yama;
		}
	}
	return null;
}

list($config, $checksum) = pp_load_config();
$timezone = new DateTimeZone('UTC');
$vectors = array(
	array('WAXING_DAY', 'TUE', 'KAAGAM', '2024-01-02T09:00:00+00:00', '2024-01-02T06:00:00+00:00', '2024-01-02T18:00:00+00:00', 'VALLURU', 2, 'THUYIL', 'OON', '08:54', '09:24'),
	array('WAXING_NIGHT', 'THU', 'MAYIL', '2024-01-04T23:30:00+00:00', '2024-01-04T18:00:00+00:00', '2024-01-05T06:00:00+00:00', 'MAYIL', 3, 'SAAVU', 'NADAI', '23:00', '23:36'),
	array('WANING_DAY', 'WED', 'KOZHI', '2024-01-03T14:00:00+00:00', '2024-01-03T06:00:00+00:00', '2024-01-03T18:00:00+00:00', 'KAAGAM', 4, 'THUYIL', 'NADAI', '13:42', '14:18'),
	array('WANING_NIGHT', 'SAT', 'VALLURU', '2024-01-07T03:00:00+00:00', '2024-01-06T18:00:00+00:00', '2024-01-07T06:00:00+00:00', 'KOZHI', 4, 'THUYIL', 'OON', '02:54', '03:36'),
	array('WANING_NIGHT', 'FRI', 'KOZHI', '2024-01-05T21:00:00+00:00', '2024-01-05T18:00:00+00:00', '2024-01-06T06:00:00+00:00', 'MAYIL', 2, 'NADAI', 'NADAI', '20:24', '21:06')
);

foreach ($vectors as $index => $vector) {
	$timeline = pp_generate_period_timeline(
		$config,
		$vector[0],
		$vector[1],
		$vector[2],
		pp_test_timestamp($vector[4]),
		pp_test_timestamp($vector[5]),
		'PRINTED_TABLES'
	);
	$at = pp_test_timestamp($vector[3]);
	$yama = pp_test_find_yama($timeline, $at);
	pp_test_assert($timeline['rulingBird'] === $vector[6], 'Golden vector ' . ($index + 1) . ' has the wrong ruling bird.');
	pp_test_assert($yama !== null && $yama['yamaIndex'] === $vector[7], 'Golden vector ' . ($index + 1) . ' has the wrong yama.');
	pp_test_assert($yama['mainActivity'] === $vector[8], 'Golden vector ' . ($index + 1) . ' has the wrong main activity.');

	$currentSub = null;
	foreach ($yama['subTimeline'] as $subPeriod) {
		if ($at >= $subPeriod['startTs'] && $at < $subPeriod['endTs']) {
			$currentSub = $subPeriod;
			break;
		}
	}
	pp_test_assert($currentSub !== null && $currentSub['activity'] === $vector[9], 'Golden vector ' . ($index + 1) . ' has the wrong current sub-activity.');
	pp_test_assert(pp_clock_time($currentSub['startTs'], $timezone) === $vector[10], 'Golden vector ' . ($index + 1) . ' has the wrong sub-activity start.');
	pp_test_assert(pp_clock_time($currentSub['endTs'], $timezone) === $vector[11], 'Golden vector ' . ($index + 1) . ' has the wrong sub-activity end.');
}

$alternate = pp_generate_period_timeline(
	$config,
	'WAXING_NIGHT',
	'THU',
	'MAYIL',
	pp_test_timestamp('2024-01-04T18:00:00+00:00'),
	pp_test_timestamp('2024-01-05T06:00:00+00:00'),
	'NOTES_AND_EXCEL'
);
$alternateYama = pp_test_find_yama($alternate, pp_test_timestamp('2024-01-04T23:30:00+00:00'));
pp_test_assert($alternateYama['mainActivity'] === 'SAAVU', 'Alternate duration profile changed the main activity.');
pp_test_assert(pp_clock_time($alternateYama['subTimeline'][0]['endTs'], $timezone) === '23:24', 'Alternate duration profile did not use the specified waxing-night duration.');

foreach ($config['durationMinutes'] as $profile => $contexts) {
	foreach ($contexts as $context => $durations) {
		pp_test_assert(count($durations) === 5 && array_sum($durations) === 144, $profile . ' ' . $context . ' duration total is not 144 minutes.');
	}
}

foreach (array('WAXING', 'WANING') as $paksha) {
	foreach ($config['birds'] as $bird) {
		foreach (array('friends', 'enemies') as $relation) {
			foreach ($config['relations'][$paksha][$bird][$relation] as $otherBird) {
				pp_test_assert(
					in_array($bird, $config['relations'][$paksha][$otherBird][$relation], true),
					$paksha . ' bird relations are not symmetric.'
				);
			}
		}
	}
	foreach ($config['dyingBird'][$paksha] as $dyingBird) {
		pp_test_assert(in_array($dyingBird, $config['birds'], true), 'Dying-bird table contains an unknown bird.');
	}
}

$birthGroups = array('WAXING' => array(), 'WANING' => array());
foreach ($config['birthBirdByNakshatra'] as $row) {
	foreach (array('WAXING', 'WANING') as $paksha) {
		$bird = pp_birth_bird_from_number($config, $row['number'], $paksha);
		$birthGroups[$paksha][$bird] = isset($birthGroups[$paksha][$bird]) ? $birthGroups[$paksha][$bird] + 1 : 1;
	}
}
pp_test_assert(count($config['birthBirdByNakshatra']) === 27, 'Birth-bird table must have 27 nakshatras.');
pp_test_assert(array_values($birthGroups['WAXING']) === array(5, 6, 5, 5, 6), 'Waxing birth-bird group sizes are incorrect.');
pp_test_assert(array_values($birthGroups['WANING']) === array(5, 6, 5, 5, 6), 'Waning birth-bird group sizes are incorrect.');
pp_test_assert(pp_birth_bird_from_number($config, 1, 'WAXING') === 'VALLURU', 'Ashwini waxing mapping is incorrect.');
pp_test_assert(pp_birth_bird_from_number($config, 1, 'WANING') === 'MAYIL', 'Ashwini waning mapping is incorrect.');
pp_test_assert(pp_birth_bird_from_number($config, 17, 'WAXING') === 'KOZHI', 'Anuradha waxing mapping is incorrect.');
pp_test_assert(pp_birth_bird_from_number($config, 17, 'WANING') === 'ANDHAI', 'Anuradha waning mapping is incorrect.');

$contexts = array('WAXING_DAY', 'WAXING_NIGHT', 'WANING_DAY', 'WANING_NIGHT');
$weekdays = array('SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT');
foreach ($contexts as $context) {
	$paksha = explode('_', $context)[0];
	foreach ($weekdays as $weekday) {
		foreach ($config['birds'] as $rulingBird) {
			$gridConfig = $config;
			$gridConfig['rulingBird'][$context][$weekday] = $rulingBird;
			foreach ($config['birds'] as $birthBird) {
				$grid = pp_generate_period_timeline(
					$gridConfig,
					$context,
					$weekday,
					$birthBird,
					pp_test_timestamp('2024-01-02T06:00:00+00:00'),
					pp_test_timestamp('2024-01-02T18:00:00+00:00'),
					'PRINTED_TABLES'
				);
				$cycle = $config['cycle'][$paksha];
				$rulingPosition = array_search($rulingBird, $cycle, true);
				$birthPosition = array_search($birthBird, pp_rotate($cycle, $rulingPosition), true);
				foreach ($grid['yamas'] as $yamaIndex => $yama) {
					$expectedActivity = $config['activitySequence'][$context][($birthPosition + $yamaIndex) % 5];
					pp_test_assert($yama['mainActivity'] === $expectedActivity, 'Full-table yama sequence regression in ' . $context . '.');
				}
			}
		}
	}
}

$boundary = pp_evaluate_context(
	$config,
	$checksum,
	'WAXING_DAY',
	'TUE',
	'2024-01-02',
	'KAAGAM',
	pp_test_timestamp('2024-01-02T09:24:00+00:00'),
	pp_test_timestamp('2024-01-02T06:00:00+00:00'),
	pp_test_timestamp('2024-01-02T18:00:00+00:00'),
	$timezone,
	'PRINTED_TABLES'
);
pp_test_assert($boundary['yama']['index'] === 2, 'A yama boundary must belong to the following yama.');
pp_test_assert($boundary['current']['subActivity'] === 'NADAI', 'A sub-activity boundary must belong to the following sub-activity.');

echo "Pancha Pakshi engine tests passed.\n";
