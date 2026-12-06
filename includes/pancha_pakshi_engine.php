<?php

function pp_load_config()
{
	static $config = null;
	static $checksum = null;

	if ($config !== null) {
		return array($config, $checksum);
	}

	$configPath = __DIR__ . '/pancha_pakshi_config.json';
	$json = file_get_contents($configPath);
	if ($json === false) {
		throw new RuntimeException('Pancha Pakshi configuration could not be read.');
	}

	$config = json_decode($json, true);
	if (!is_array($config) || json_last_error() !== JSON_ERROR_NONE) {
		throw new RuntimeException('Pancha Pakshi configuration is not valid JSON.');
	}

	pp_validate_config($config);
	$checksum = hash('sha256', $json);
	return array($config, $checksum);
}

function pp_validate_config($config)
{
	$birds = isset($config['birds']) ? $config['birds'] : array();
	$activities = isset($config['activities']) ? $config['activities'] : array();
	$contexts = array('WAXING_DAY', 'WAXING_NIGHT', 'WANING_DAY', 'WANING_NIGHT');
	$weekdays = array('SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT');
	$profiles = isset($config['durationMinutes']) ? array_keys($config['durationMinutes']) : array();

	if (count($birds) !== 5 || count(array_unique($birds)) !== 5) {
		throw new RuntimeException('Pancha Pakshi configuration must define five unique birds.');
	}
	if (count($activities) !== 5 || count(array_unique($activities)) !== 5) {
		throw new RuntimeException('Pancha Pakshi configuration must define five unique activities.');
	}

	foreach (array('WAXING', 'WANING') as $paksha) {
		if (!isset($config['cycle'][$paksha]) || count($config['cycle'][$paksha]) !== 5) {
			throw new RuntimeException('Pancha Pakshi bird cycle is incomplete.');
		}
		foreach ($config['cycle'][$paksha] as $bird) {
			if (!in_array($bird, $birds, true)) {
				throw new RuntimeException('Pancha Pakshi bird cycle contains an unknown bird.');
			}
		}
	}

	foreach ($contexts as $context) {
		if (!isset($config['activitySequence'][$context]) || count($config['activitySequence'][$context]) !== 5) {
			throw new RuntimeException('Pancha Pakshi activity sequence is incomplete.');
		}
		foreach ($config['activitySequence'][$context] as $activity) {
			if (!in_array($activity, $activities, true)) {
				throw new RuntimeException('Pancha Pakshi activity sequence contains an unknown activity.');
			}
		}
		foreach ($profiles as $profile) {
			$durations = isset($config['durationMinutes'][$profile][$context])
				? $config['durationMinutes'][$profile][$context]
				: array();
			if (array_sum($durations) !== 144 || count($durations) !== 5) {
				throw new RuntimeException('Pancha Pakshi duration profile must total 144 minutes per context.');
			}
			foreach ($activities as $activity) {
				if (!isset($durations[$activity]) || (int)$durations[$activity] <= 0) {
					throw new RuntimeException('Pancha Pakshi duration profile is missing an activity.');
				}
			}
		}

		if (!isset($config['rulingBird'][$context])) {
			throw new RuntimeException('Pancha Pakshi ruling-bird table is incomplete.');
		}
		foreach ($weekdays as $weekday) {
			if (!isset($config['rulingBird'][$context][$weekday])
				|| !in_array($config['rulingBird'][$context][$weekday], $birds, true)) {
				throw new RuntimeException('Pancha Pakshi ruling-bird table contains invalid data.');
			}
		}
	}

	foreach (array('WAXING', 'WANING') as $paksha) {
		if (!isset($config['dyingBird'][$paksha])) {
			throw new RuntimeException('Pancha Pakshi dying-bird table is incomplete.');
		}
		foreach ($weekdays as $weekday) {
			if (!isset($config['dyingBird'][$paksha][$weekday])
				|| !in_array($config['dyingBird'][$paksha][$weekday], $birds, true)) {
				throw new RuntimeException('Pancha Pakshi dying-bird table contains invalid data.');
			}
		}
	}

	if (!isset($config['birthBirdByNakshatra']) || count($config['birthBirdByNakshatra']) !== 27) {
		throw new RuntimeException('Pancha Pakshi birth-bird table must contain all 27 nakshatras.');
	}
	foreach ($config['birthBirdByNakshatra'] as $index => $row) {
		$number = isset($row['number']) ? (int)$row['number'] : 0;
		if ($number !== $index + 1
			|| !in_array(isset($row['WAXING']) ? $row['WAXING'] : '', $birds, true)
			|| !in_array(isset($row['WANING']) ? $row['WANING'] : '', $birds, true)) {
			throw new RuntimeException('Pancha Pakshi birth-bird table contains invalid data.');
		}
	}

	foreach (array('WAXING', 'WANING') as $paksha) {
		if (!isset($config['relations'][$paksha])) {
			throw new RuntimeException('Pancha Pakshi bird relations are incomplete.');
		}
		foreach ($birds as $bird) {
			if (!isset($config['relations'][$paksha][$bird])) {
				throw new RuntimeException('Pancha Pakshi bird relation is missing.');
			}
			foreach (array('friends', 'enemies') as $relation) {
				if (!isset($config['relations'][$paksha][$bird][$relation])) {
					throw new RuntimeException('Pancha Pakshi bird relation is missing.');
				}
				foreach ($config['relations'][$paksha][$bird][$relation] as $otherBird) {
					if (!in_array($otherBird, $birds, true)
						|| !isset($config['relations'][$paksha][$otherBird][$relation])
						|| !in_array($bird, $config['relations'][$paksha][$otherBird][$relation], true)) {
						throw new RuntimeException('Pancha Pakshi bird relations must be symmetric.');
					}
				}
			}
		}
	}

	if (!isset($config['defaultDurationProfile'])
		|| !in_array($config['defaultDurationProfile'], $profiles, true)) {
		throw new RuntimeException('Pancha Pakshi default duration profile is invalid.');
	}
}

function pp_rotate($values, $startIndex)
{
	$count = count($values);
	if ($count === 0 || $startIndex < 0 || $startIndex >= $count) {
		throw new InvalidArgumentException('Cannot rotate an empty list or an invalid index.');
	}

	return array_merge(array_slice($values, $startIndex), array_slice($values, 0, $startIndex));
}

function pp_birth_bird_from_number($config, $nakshatraNumber, $birthPaksha)
{
	$nakshatraNumber = (int)$nakshatraNumber;
	if ($nakshatraNumber < 1 || $nakshatraNumber > 27) {
		throw new InvalidArgumentException('Nakshatra number must be between 1 and 27.');
	}
	if (!in_array($birthPaksha, array('WAXING', 'WANING'), true)) {
		throw new InvalidArgumentException('Birth paksha must be WAXING or WANING.');
	}

	$row = $config['birthBirdByNakshatra'][$nakshatraNumber - 1];
	return $row[$birthPaksha];
}

function pp_relation_to_ruling_bird($config, $paksha, $birthBird, $rulingBird)
{
	if ($birthBird === $rulingBird) {
		return 'SELF';
	}

	$relations = $config['relations'][$paksha][$birthBird];
	if (in_array($rulingBird, $relations['friends'], true)) {
		return 'FRIEND';
	}
	if (in_array($rulingBird, $relations['enemies'], true)) {
		return 'ENEMY';
	}

	return 'NEUTRAL';
}

function pp_generate_period_timeline($config, $context, $weekday, $birthBird, $windowStart, $windowEnd, $durationProfile)
{
	if (!isset($config['activitySequence'][$context])) {
		throw new InvalidArgumentException('Unknown Pancha Pakshi context.');
	}
	if (!in_array($weekday, array('SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'), true)) {
		throw new InvalidArgumentException('Unknown weekday.');
	}
	if (!in_array($birthBird, $config['birds'], true)) {
		throw new InvalidArgumentException('Unknown birth bird.');
	}
	if (!isset($config['durationMinutes'][$durationProfile][$context])) {
		throw new InvalidArgumentException('Unknown Pancha Pakshi duration profile.');
	}

	$parts = explode('_', $context, 2);
	$paksha = $parts[0];
	$rulingBird = $config['rulingBird'][$context][$weekday];
	$cycle = $config['cycle'][$paksha];
	$rulingPosition = array_search($rulingBird, $cycle, true);
	$birdCycle = pp_rotate($cycle, $rulingPosition);
	$birthBirdPosition = array_search($birthBird, $birdCycle, true);
	$activitySequence = $config['activitySequence'][$context];
	$windowStart = (float)$windowStart;
	$windowEnd = (float)$windowEnd;
	if ($windowEnd <= $windowStart) {
		throw new InvalidArgumentException('Pancha Pakshi time window must have a positive duration.');
	}

	$yamaLength = ($windowEnd - $windowStart) / 5;
	$yamas = array();
	for ($yamaIndex = 0; $yamaIndex < 5; $yamaIndex++) {
		$yamaStart = $windowStart + $yamaIndex * $yamaLength;
		$yamaEnd = ($yamaIndex === 4) ? $windowEnd : $yamaStart + $yamaLength;
		$mainActivity = $activitySequence[($birthBirdPosition + $yamaIndex) % 5];
		$mainPosition = array_search($mainActivity, $activitySequence, true);
		$subSequence = pp_rotate($activitySequence, $mainPosition);
		$cursor = $yamaStart;
		$subTimeline = array();

		foreach ($subSequence as $subIndex => $activity) {
			$subStart = $cursor;
			$subEnd = ($subIndex === 4)
				? $yamaEnd
				: $subStart + $yamaLength * ($config['durationMinutes'][$durationProfile][$context][$activity] / 144);
			$subTimeline[] = array(
				'activity' => $activity,
				'startTs' => $subStart,
				'endTs' => $subEnd
			);
			$cursor = $subEnd;
		}

		$yamas[] = array(
			'yamaIndex' => $yamaIndex + 1,
			'startTs' => $yamaStart,
			'endTs' => $yamaEnd,
			'mainActivity' => $mainActivity,
			'subTimeline' => $subTimeline
		);
	}

	return array(
		'rulingBird' => $rulingBird,
		'yamas' => $yamas
	);
}

function pp_iso_time($timestamp, $timezone)
{
	$minuteTimestamp = (int)(round(((float)$timestamp) / 60) * 60);
	$date = new DateTimeImmutable('@' . $minuteTimestamp);
	return $date->setTimezone($timezone)->format('Y-m-d\TH:i:sP');
}

function pp_clock_time($timestamp, $timezone)
{
	$minuteTimestamp = (int)(round(((float)$timestamp) / 60) * 60);
	$date = new DateTimeImmutable('@' . $minuteTimestamp);
	return $date->setTimezone($timezone)->format('H:i');
}

function pp_evaluate_context($config, $checksum, $context, $weekday, $vedicDate, $birthBird, $atTimestamp, $windowStart, $windowEnd, $timezone, $durationProfile)
{
	$timeline = pp_generate_period_timeline(
		$config,
		$context,
		$weekday,
		$birthBird,
		$windowStart,
		$windowEnd,
		$durationProfile
	);
	$atTimestamp = (float)$atTimestamp;
	$currentYama = null;
	foreach ($timeline['yamas'] as $yama) {
		if ($atTimestamp >= $yama['startTs'] && $atTimestamp < $yama['endTs']) {
			$currentYama = $yama;
			break;
		}
	}
	if ($currentYama === null) {
		throw new InvalidArgumentException('Evaluation time is outside the selected day or night window.');
	}

	$currentSub = null;
	foreach ($currentYama['subTimeline'] as $subPeriod) {
		if ($atTimestamp >= $subPeriod['startTs'] && $atTimestamp < $subPeriod['endTs']) {
			$currentSub = $subPeriod;
			break;
		}
	}
	if ($currentSub === null) {
		throw new RuntimeException('No Pancha Pakshi sub-activity contains the evaluation time.');
	}

	$parts = explode('_', $context, 2);
	$paksha = $parts[0];
	$rulingBird = $timeline['rulingBird'];
	$dyingBird = $config['dyingBird'][$paksha][$weekday];
	$publicYamaTimeline = array();
	foreach ($currentYama['subTimeline'] as $subPeriod) {
		$publicYamaTimeline[] = array(
			'activity' => $subPeriod['activity'],
			'start' => pp_iso_time($subPeriod['startTs'], $timezone),
			'end' => pp_iso_time($subPeriod['endTs'], $timezone)
		);
	}

	$publicDayTimeline = array();
	foreach ($timeline['yamas'] as $yama) {
		$publicDayTimeline[] = array(
			'yamaIndex' => $yama['yamaIndex'],
			'start' => pp_iso_time($yama['startTs'], $timezone),
			'end' => pp_iso_time($yama['endTs'], $timezone),
			'mainActivity' => $yama['mainActivity']
		);
	}

	return array(
		'context' => $context,
		'weekday' => $weekday,
		'vedicDate' => $vedicDate,
		'rulingBird' => $rulingBird,
		'dyingBird' => $dyingBird,
		'isBirthBirdDying' => ($birthBird === $dyingBird),
		'relationToRulingBird' => pp_relation_to_ruling_bird($config, $paksha, $birthBird, $rulingBird),
		'yama' => array(
			'index' => $currentYama['yamaIndex'],
			'start' => pp_iso_time($currentYama['startTs'], $timezone),
			'end' => pp_iso_time($currentYama['endTs'], $timezone)
		),
		'current' => array(
			'mainActivity' => $currentYama['mainActivity'],
			'subActivity' => $currentSub['activity'],
			'subStart' => pp_iso_time($currentSub['startTs'], $timezone),
			'subEnd' => pp_iso_time($currentSub['endTs'], $timezone),
			'strengthPercent' => array(
				'main' => $config['activityStrengthPercent'][$currentYama['mainActivity']],
				'sub' => $config['activityStrengthPercent'][$currentSub['activity']]
			)
		),
		'yamaTimeline' => $publicYamaTimeline,
		'dayTimeline' => $publicDayTimeline,
		'warnings' => array(),
		'configVersion' => array(
			'version' => $config['version'],
			'durationProfile' => $durationProfile,
			'checksum' => $checksum
		),
	);
}
