<?php
/*
 * Calculations behind the Personal Guide. Tara Bala, Chandra Balam and Chandrashtama follow the
 * same rules as the card on the home page (index.php), so the two never disagree.
 */
require_once __DIR__ . '/tamil_panchang_extension.php';
require_once __DIR__ . '/tamil_panchang_part2.php';

function pg_tara($birthStar, $dayStar, $english)
{
	$names = $english
		? array('Janma', 'Sampat', 'Vipat', 'Kshema', 'Pratyak', 'Sadhaka', 'Vadha', 'Mitra', 'Parama Mitra')
		: array('ஜென்மம்', 'சம்பத்து', 'விபத்து', 'சேமம்', 'பிரத்யக்கு', 'சாதகம்', 'வதை', 'மைத்திரம்', 'பரம மைத்திரம்');
	$meanings = $english
		? array('Look after body and mind; avoid big new starts.', 'Good for money matters and purchases.', 'Risk of setbacks; postpone what can wait.', 'Good for health, travel and wellbeing.', 'Expect obstacles; keep plans simple.', 'Good for getting work done and reaching goals.', 'Unfavourable; avoid important decisions.', 'A friendly day; good for meetings and requests.', 'Very friendly; good for important work.')
		: array('உடல், மன நலத்தில் கவனம்; பெரிய புதிய தொடக்கங்களைத் தவிர்க்கவும்.', 'பண விஷயங்களுக்கும் பொருள் வாங்கவும் நல்லது.', 'தடங்கல் வரலாம்; தள்ளிப்போடக்கூடியதைத் தள்ளிப்போடவும்.', 'உடல்நலம், பயணம், நல்வாழ்வுக்கு நல்லது.', 'தடைகள் வரலாம்; திட்டங்களை எளிமையாக வைக்கவும்.', 'வேலைகளை முடிக்கவும் இலக்கை அடையவும் நல்லது.', 'சாதகமற்றது; முக்கிய முடிவுகளைத் தவிர்க்கவும்.', 'நட்பான நாள்; சந்திப்புகளுக்கும் கோரிக்கைகளுக்கும் நல்லது.', 'மிகவும் சாதகம்; முக்கிய வேலைகளுக்கு நல்லது.');
	$special = $english
		? array(11 => 'Community enemy', 18 => 'Money enemy', 22 => 'Vainasika')
		: array(11 => 'சமுதாய பகை', 18 => 'பணப்பகை', 22 => 'வைநாசிகம்');
	$specialMeanings = $english
		? array(11 => 'Avoid public disputes and group commitments.', 18 => 'Be careful with money; avoid lending.', 22 => 'Unfavourable; avoid new ventures.')
		: array(11 => 'பொது விவாதங்களையும் கூட்டுப் பொறுப்புகளையும் தவிர்க்கவும்.', 18 => 'பணத்தில் கவனம்; கடன் கொடுப்பதைத் தவிர்க்கவும்.', 22 => 'சாதகமற்றது; புதிய முயற்சிகளைத் தவிர்க்கவும்.');

	$count = (($dayStar - $birthStar + 27) % 27) + 1;
	$good = !isset($special[$count]) && ($count % 9 === 0 || ($count % 9) % 2 === 0);

	return array(
		'count' => $count,
		'name' => $special[$count] ?? $names[($count - 1) % 9],
		'meaning' => $specialMeanings[$count] ?? $meanings[($count - 1) % 9],
		'good' => $good
	);
}

// The Moon's place counted from the birth sign, and how it is read.
function pg_moon($birthRasi, $dayRasi)
{
	$house = (($dayRasi - $birthRasi + 12) % 12) + 1;

	return array(
		'house' => $house,
		'quality' => tpp_chandra_balam($birthRasi, $dayRasi),
		'chandrashtama' => $house === 8
	);
}

// One word for the day from the three readings.
function pg_verdict($tara, $moon)
{
	if ($moon['chandrashtama'] || (!$tara['good'] && $moon['quality'] === 'bad')) return 'care';
	if ($tara['good'] && $moon['quality'] !== 'bad') return 'good';
	return 'mixed';
}

function pg_rasi_of_star($star, $pada)
{
	return (int)floor((($star - 1) * 4 + $pada - 1) / 9) + 1;
}

// Star, pada, sign and lunar half from the Moon's position at the moment of birth.
function pg_birth_details($date, $time, $timezone)
{
	$birth = new DateTimeImmutable(trim($date . ' ' . $time), new DateTimeZone($timezone));
	$sample = tpe_ephemeris_samples($birth->getTimestamp(), 2)[0];
	$moon = fmod($sample['moon'] + 360, 360);
	$pada = (int)floor($moon / (360 / 108));

	return array(
		'star' => intdiv($pada, 4) + 1,
		'pada' => $pada % 4 + 1,
		'rasi' => (int)floor($moon / 30) + 1,
		'paksha' => fmod($sample['moon'] - $sample['sun'] + 360, 360) < 180 ? 'WAXING' : 'WANING'
	);
}

// The stretches the Moon spends in each star and each sign between two instants.
function pg_moon_timeline($from, $to)
{
	$samples = tpe_ephemeris_samples($from, (int)ceil(($to - $from) / 10800) + 1);
	$timeline = array('star' => array(), 'rasi' => array());
	foreach (array('star' => 27, 'rasi' => 12) as $key => $parts) {
		$size = 360 / $parts;
		$start = $from;
		$index = (int)floor(fmod($samples[0]['moon'] + 360, 360) / $size);
		for ($i = 1; $i < count($samples); $i++) {
			$before = fmod($samples[$i - 1]['moon'] + 360, 360);
			$after = fmod($samples[$i]['moon'] + 360, 360);
			if ($after < $before) $after += 360;
			$next = (int)floor($after / $size);
			if ($next === (int)floor($before / $size)) continue;
			$at = (int)round($samples[$i - 1]['timestamp'] + 10800 * ($next * $size - $before) / ($after - $before));
			$timeline[$key][] = array('number' => $index + 1, 'start' => $start, 'end' => $at);
			$start = $at;
			$index = $next % $parts;
		}
		$timeline[$key][] = array('number' => $index + 1, 'start' => $start, 'end' => $to);
	}

	return $timeline;
}

function pg_at($segments, $instant)
{
	foreach ($segments as $segment) {
		if ($instant < $segment['end']) return $segment;
	}

	return $segments[count($segments) - 1];
}

/* ---- birth chart, day rating and time windows ---- */
require_once __DIR__ . '/shadbala.php';
require_once __DIR__ . '/tamil_panchang_dates.php';

const PG_LORDS = array('ketu', 'venus', 'sun', 'moon', 'mars', 'rahu', 'jupiter', 'saturn', 'mercury');
const PG_DASA_YEARS = array(7, 20, 6, 10, 7, 18, 16, 19, 17);
const PG_SIGN_LORDS = array('mars', 'venus', 'mercury', 'moon', 'sun', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'saturn', 'jupiter');
const PG_HORA_ORDER = array('sun', 'venus', 'mercury', 'moon', 'saturn', 'jupiter', 'mars');

function pg_star_lord($star)
{
	return PG_LORDS[($star - 1) % 9];
}

// Yogi and Avayogi stars follow from the yoga (1-27) at birth.
function pg_yogi($yoga)
{
	return array('yogi' => ($yoga + 6) % 27 + 1, 'avayogi' => ($yoga + 20) % 27 + 1);
}

// Signs left empty by the birth tithi (1-30).
function pg_soonyam($tithi)
{
	$table = array(1 => array(7, 10), array(9, 12), array(5, 10), array(2, 11), array(3, 6), array(1, 5), array(4, 9),
		array(3, 6), array(5, 8), array(5, 8), array(9, 12), array(7, 10), array(2, 5), array(3, 6, 9, 12), array());

	return $tithi === 30 ? array() : $table[($tithi - 1) % 15 + 1];
}

function pg_panchang($sunLongitude, $moonLongitude)
{
	$sun = fmod($sunLongitude + 360, 360);
	$moon = fmod($moonLongitude + 360, 360);
	$elongation = fmod($moon - $sun + 360, 360);
	$half = (int)floor($elongation / 6);
	if ($half === 0) $karana = 'kimstughna';
	elseif ($half >= 57) $karana = array('shakuni', 'chatushpada', 'naga')[$half - 57];
	else $karana = array('bava', 'balava', 'kaulava', 'taitila', 'garaja', 'vanija', 'vishti')[($half - 1) % 7];

	return array(
		'tithi' => (int)floor($elongation / 12) + 1,
		'yoga' => (int)floor(fmod($sun + $moon, 360) / (360 / 27)) + 1,
		'karana' => $karana,
		'sunSign' => (int)floor($sun / 30) + 1,
		'sunDegree' => fmod($sun, 30)
	);
}

// Sun and Moon at any instant, read off the three-hourly samples.
function pg_interpolate($samples, $instant)
{
	$i = max(0, min(count($samples) - 2, (int)floor(($instant - $samples[0]['timestamp']) / 10800)));
	$part = ($instant - $samples[$i]['timestamp']) / 10800;
	$result = array();
	foreach (array('sun', 'moon') as $body) {
		$step = fmod($samples[$i + 1][$body] - $samples[$i][$body] + 360, 360);
		$result[$body] = fmod($samples[$i][$body] + $step * $part + 360, 360);
	}

	return $result;
}

// Vimshottari periods running at an instant, from the Moon's position at birth.
function pg_dasa($moonLongitude, $birth, $at)
{
	$year = 365.2425 * 86400;
	$span = 360 / 27;
	$moon = fmod($moonLongitude + 360, 360);
	$lord = (int)floor($moon / $span) % 9;
	$start = $birth - fmod($moon, $span) / $span * PG_DASA_YEARS[$lord] * $year;
	while ($at >= $start + PG_DASA_YEARS[$lord] * $year) {
		$start += PG_DASA_YEARS[$lord] * $year;
		$lord = ($lord + 1) % 9;
	}
	$length = PG_DASA_YEARS[$lord] * $year;
	$periods = array(array('lord' => PG_LORDS[$lord], 'start' => (int)$start, 'end' => (int)($start + $length)));
	for ($level = 1; $level < 3; $level++) {
		$sub = $lord;
		for ($i = 0; $i < 9; $i++) {
			$part = $length * PG_DASA_YEARS[$sub] / 120;
			if ($at < $start + $part || $i === 8) break;
			$start += $part;
			$sub = ($sub + 1) % 9;
		}
		$lord = $sub;
		$length = $part;
		$periods[] = array('lord' => PG_LORDS[$lord], 'start' => (int)$start, 'end' => (int)($start + $length));
	}

	return $periods;
}

function pg_rahu_longitude($utc)
{
	$root = dirname(__DIR__);
	$executable = $root . (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? '/swetest64.exe' : '/swetest');
	$output = array();
	exec(implode(' ', array_map('escapeshellarg', array($executable, '-edir' . $root . '/sweph/',
		'-b' . gmdate('d.m.Y', $utc), '-ut' . gmdate('H:i:s', $utc), '-pt', '-sid1', '-eswe', '-fl', '-head'))), $output);

	return isset($output[0]) && is_numeric(trim($output[0])) ? (float)trim($output[0]) : null;
}

// Sidereal positions of the nine grahas, and the ascendant, at an instant.
function pg_positions($utc, $latitude, $longitude)
{
	$positions = shadbalaPositions(gmdate('d.m.Y', $utc), gmdate('H:i:s', $utc), $latitude, $longitude);
	$rahu = pg_rahu_longitude($utc);
	if ($positions === null || $rahu === null) {
		throw new RuntimeException('Planet positions are unavailable.');
	}
	$names = array('sun', 'moon', 'mars', 'mercury', 'jupiter', 'venus', 'saturn');
	$planets = array();
	foreach ($names as $i => $name) {
		$planets[$name] = array('lon' => $positions['planets'][$i]['lon'], 'retro' => $positions['planets'][$i]['speed'] < 0);
	}
	$planets['rahu'] = array('lon' => $rahu, 'retro' => false);
	$planets['ketu'] = array('lon' => fmod($rahu + 180, 360), 'retro' => false);

	return array('planets' => $planets, 'asc' => $positions['asc'], 'raw' => $positions);
}

/*
 * The day's rating. Every factor that moved it is returned with its sign so the page can show why.
 * Chandrashtama and Kari Naal make a day bad whatever else it holds.
 */
function pg_day_score($facts)
{
	$reasons = array();
	$add = function ($key, $points) use (&$reasons) { $reasons[] = array($key, $points); };
	$tithi = $facts['tithi'];
	$number = ($tithi - 1) % 15 + 1;

	if (!empty($facts['chandrashtama'])) $add('chandrashtama', -5);
	if (!empty($facts['kari'])) $add('kari', -5);
	if (!empty($facts['thaniya'])) $add('thaniya', -2);
	$add('tara', $facts['taraGood'] ? 2 : -2);
	if ($facts['moonQuality'] !== 'neutral' && empty($facts['chandrashtama'])) $add('moon', $facts['moonQuality'] === 'good' ? 1 : -1);
	$amirtha = array('அமிர்த' => 2, 'சித்த' => 1, 'மரண' => -2, 'பிரபலாரிஷ்ட' => -2);
	if (isset($amirtha[$facts['amirtha']])) $add('amirtha', $amirtha[$facts['amirtha']]);
	if ($tithi === 30 || $number === 4 || $number === 14) $add('tithi', -1);
	elseif ($number === 8 || $number === 9) $add('tithi', -2);
	elseif (in_array($number, array(2, 3, 5, 7, 10, 11, 13), true)) $add('tithi', 1);
	if ($facts['yoga'] === 17 || $facts['yoga'] === 27) $add('yoga', -2);
	if ($facts['karana'] === 'vishti') $add('karana', -1);
	if (!empty($facts['yogiDay'])) $add('yogi', 2);
	if (!empty($facts['avayogiDay'])) $add('avayogi', -1);
	if (!empty($facts['soonyam'])) $add('soonyam', -1);
	if (!empty($facts['paduDay'])) $add('padu', -1);
	if (!empty($facts['rulingDay'])) $add('ruling', 1);

	$score = array_sum(array_column($reasons, 1));
	$hard = !empty($facts['chandrashtama']) || !empty($facts['kari']);
	$grade = $hard || $score <= -3 ? 'care' : ($score >= 3 ? 'good' : 'mixed');

	return array('grade' => $grade, 'score' => $score, 'reasons' => $reasons);
}

/*
 * Cuts a stretch of time wherever a Gowri slot, an avoid period or a bird activity changes, and grades
 * each piece: avoid periods are always bad; otherwise good needs both Gowri and the bird, one is average.
 */
function pg_windows($from, $to, $gowri, $avoid, $bird)
{
	$cuts = array($from, $to);
	foreach (array($gowri, $avoid, $bird) as $list) {
		foreach ($list as $item) array_push($cuts, $item['start'], $item['end']);
	}
	$cuts = array_values(array_unique(array_filter($cuts, function ($cut) use ($from, $to) { return $cut >= $from && $cut <= $to; })));
	sort($cuts);
	$find = function ($list, $instant) {
		foreach ($list as $item) {
			if ($instant >= $item['start'] && $instant < $item['end']) return $item;
		}
		return null;
	};

	$windows = array();
	for ($i = 1; $i < count($cuts); $i++) {
		$middle = intdiv($cuts[$i - 1] + $cuts[$i], 2);
		$slot = $find($gowri, $middle);
		$blocked = $find($avoid, $middle);
		$activity = $find($bird, $middle);
		$gowriGood = $slot !== null && $slot['good'];
		if ($blocked) $grade = 'care';
		elseif (!$bird) $grade = $gowriGood ? 'good' : 'mixed';
		else {
			$birdGood = $activity !== null && $activity['good'];
			$grade = $gowriGood && $birdGood ? 'good' : ($gowriGood || $birdGood ? 'mixed' : 'care');
		}
		$window = array(
			'start' => $cuts[$i - 1], 'end' => $cuts[$i], 'grade' => $grade,
			'gowri' => $slot ? $slot['name'] : '', 'bird' => $activity ? $activity['name'] : '',
			'avoid' => $blocked ? $blocked['name'] : ''
		);
		$last = count($windows) - 1;
		if ($last >= 0 && array_slice($windows[$last], 2) === array_slice($window, 2)) $windows[$last]['end'] = $window['end'];
		else $windows[] = $window;
	}

	return $windows;
}

// Varjyam windows beginning between two instants, read off the same Moon samples.
function pg_varjyam($samples, $from, $to)
{
	$table = tpp_varjyam_table();
	$span = 360 / 27;
	$windows = array();
	$start = null;
	for ($i = 1; $i < count($samples); $i++) {
		$before = $samples[$i - 1]['moon'];
		$after = $before + fmod($samples[$i]['moon'] - $before + 360, 360);
		for ($star = (int)floor($before / $span) - 1; $star <= (int)floor($after / $span); $star++) {
			$number = ($star + 27) % 27 + 1;
			$begin = $star * $span + ($table[$number] - 1) * $span / 60;
			foreach (array($begin, $begin + 4 * $span / 60) as $edge => $longitude) {
				if ($longitude < $before || $longitude >= $after) continue;
				$at = (int)round($samples[$i - 1]['timestamp'] + 10800 * ($longitude - $before) / ($after - $before));
				if ($edge === 0) $start = $at;
				elseif ($start !== null && $start >= $from && $start < $to) $windows[] = array('start' => $start, 'end' => $at);
			}
		}
	}

	return $windows;
}

// Joins neighbouring windows of one grade, so the time table reads as a few clear blocks.
function pg_merge($windows)
{
	$blocks = array();
	foreach ($windows as $window) {
		$last = count($blocks) - 1;
		if ($last < 0 || $blocks[$last]['grade'] !== $window['grade']) {
			$blocks[] = array('start' => $window['start'], 'end' => $window['end'], 'grade' => $window['grade'], 'names' => array());
			$last++;
		}
		$blocks[$last]['end'] = $window['end'];
		foreach (array('avoid', 'gowri') as $key) {
			if ($window[$key] !== '' && !in_array($window[$key], $blocks[$last]['names'], true)) $blocks[$last]['names'][] = $window[$key];
		}
	}

	return $blocks;
}

/* ---- "Find a good day for..." ---- */

// Stars and weekdays traditionally taken for each event. The client's astrologer can tune these.
function pg_activities()
{
	$solar = array('ஆடி', 'புரட்டாசி', 'மார்கழி');
	$none = array();
	$usual = array(2, 6); // Tuesday and Saturday
	$gentle = array(1, 4, 5, 7, 8, 12, 13, 14, 15, 17, 21, 22, 23, 24, 26, 27);
	$wedding = array(4, 5, 10, 12, 13, 15, 17, 19, 21, 26, 27);
	$event = function ($group, $en, $ta, $stars, $skipDays, $skipMonths, $extra = array()) {
		return array('group' => $group, 'en' => $en, 'ta' => $ta, 'stars' => $stars, 'skipDays' => $skipDays, 'skipMonths' => $skipMonths) + $extra;
	};
	$couple = array('couple' => true);
	$child = array('who' => 'child');

	return array(
		'bride_viewing' => $event('wedding', 'Bride / groom viewing', 'பெண் பார்த்தல்', array(1, 4, 5, 8, 13, 14, 15, 17, 22, 23, 27), $usual, $none, $couple),
		'engagement' => $event('wedding', 'Engagement', 'நிச்சயதார்த்தம்', $wedding, $usual, $solar, $couple),
		'marriage' => $event('wedding', 'Marriage', 'திருமணம்', $wedding, $usual, $solar, $couple),

		'seemantham' => $event('child', 'Seemantham / Valaikappu', 'சீமந்தம் / வளைகாப்பு', array(4, 5, 7, 8, 13, 17, 22, 26, 27), $usual, $none, $couple + array('who' => 'mother')),
		'naming' => $event('child', 'Naming ceremony', 'பெயர் சூட்டுதல்', $gentle, $usual, $none, $child),
		'cradle' => $event('child', 'Cradle ceremony', 'தொட்டில் போடுதல்', $gentle, $usual, $none, $child),
		'first_food' => $event('child', 'First solid food', 'அன்னப்பிராசனம் (சோறூட்டுதல்)', $gentle, $usual, $none, $child),
		'tonsure' => $event('child', 'First tonsure', 'முடி இறக்குதல் (மொட்டை)', array(1, 5, 7, 8, 13, 14, 15, 18, 22, 23, 24, 27), $usual, $none, $child),
		'ear_piercing' => $event('child', 'Ear piercing', 'காது குத்துதல்', array(1, 5, 7, 8, 13, 14, 15, 17, 22, 23, 27), $usual, $none, $child),
		'education' => $event('child', 'Starting studies (Vidyarambham)', 'வித்யாரம்பம் / கல்வி தொடங்க', array(1, 5, 6, 7, 8, 13, 14, 15, 22, 23, 24, 27), $usual, $none, $child),
		'upanayanam' => $event('child', 'Upanayanam (sacred thread)', 'உபநயனம் (பூணூல்)', $gentle, $usual, $solar, $child),
		'puberty' => $event('child', 'Puberty ceremony', 'மஞ்சள் நீராட்டு விழா', $gentle, $usual, $none, $child),

		'ground_breaking' => $event('home', 'Bhoomi pooja / starting construction', 'பூமி பூஜை / கட்டுமானம் தொடங்க', array(4, 5, 8, 12, 13, 14, 15, 17, 21, 22, 23, 24, 26, 27), array(0, 2, 6), $solar),
		'house' => $event('home', 'House warming', 'கிரகப்பிரவேசம்', array(4, 5, 12, 13, 14, 15, 17, 21, 22, 23, 24, 26, 27), $usual, $solar),
		'moving' => $event('home', 'Moving house (milk boiling)', 'பால் காய்ச்சி குடிபுகுதல்', array(1, 4, 5, 7, 8, 12, 13, 14, 15, 17, 21, 22, 23, 24, 26, 27), $usual, $solar),
		'property' => $event('home', 'Buying land or property', 'நிலம் / சொத்து வாங்க', array(4, 5, 12, 13, 14, 17, 21, 22, 26, 27), array(6), $none),
		'borewell' => $event('home', 'Digging a well or borewell', 'கிணறு / ஆழ்துளைக் கிணறு', array(4, 8, 10, 12, 13, 17, 21, 22, 23, 24, 26, 27), $usual, $none),

		'job' => $event('work', 'Joining a new job', 'புதிய வேலையில் சேர', array(1, 4, 5, 8, 12, 13, 14, 17, 21, 22, 26, 27), $usual, $none),
		'business' => $event('work', 'Starting a business', 'தொழில் தொடங்க', array(1, 4, 5, 8, 12, 13, 14, 17, 21, 22, 26, 27), $usual, $none),
		'vehicle' => $event('work', 'Buying a vehicle', 'வாகனம் வாங்க', array(1, 4, 5, 7, 8, 13, 14, 15, 17, 22, 23, 24, 27), $usual, $none),
		'jewellery' => $event('work', 'Buying gold or jewellery', 'நகை வாங்க', array(1, 4, 5, 7, 8, 13, 14, 15, 17, 22, 23, 27), $usual, $none),
		'sowing' => $event('work', 'Sowing / planting', 'விதைத்தல் / நடவு', array(4, 5, 7, 8, 10, 12, 13, 15, 17, 19, 21, 26, 27), $usual, $none),
		'travel' => $event('work', 'Important travel', 'முக்கியப் பயணம்', array(1, 5, 7, 8, 13, 17, 22, 23, 27), $usual, $none)
	);
}

// Whether a second chart can be searched with: only a couple event takes one, and it pairs a man with a woman.
function pg_partner_allowed($activity, $sex, $partnerSex)
{
	$opposite = array('ஆண்' => 'பெண்', 'பெண்' => 'ஆண்');

	return !empty($activity['couple']) && (!isset($opposite[$sex]) || $partnerSex === $opposite[$sex]);
}

/*
 * Why a day cannot be used, or an empty string when it can. $facts is read at sunrise;
 * $people holds the birth star and sign of everyone the day must suit.
 */
function pg_activity_reject($activity, $facts, $people)
{
	$number = ($facts['tithi'] - 1) % 15 + 1;
	if (!in_array($facts['star'], $activity['stars'], true)) return 'star';
	if (in_array($facts['weekday'], $activity['skipDays'], true)) return 'weekday';
	if ($facts['tithi'] === 30 || in_array($number, array(4, 8, 9, 14), true)) return 'tithi';
	if ($facts['yoga'] === 17 || $facts['yoga'] === 27 || $facts['karana'] === 'vishti') return 'yoga';
	foreach ($people as $person) {
		if (pg_moon($person['rasi'], $facts['rasi'])['chandrashtama']) return 'chandrashtama';
		if (!pg_tara($person['star'], $facts['star'], true)['good']) return 'tara';
	}

	return '';
}

// The stretch from sunrise during which the star and the Moon's sign still suit.
function pg_suitable_until($activity, $people, $timeline, $sunrise, $sunset)
{
	$until = $sunset;
	foreach ($timeline['star'] as $segment) {
		if ($segment['end'] <= $sunrise || $segment['start'] >= $until) continue;
		$suits = in_array($segment['number'], $activity['stars'], true);
		foreach ($people as $person) $suits = $suits && pg_tara($person['star'], $segment['number'], true)['good'];
		if (!$suits) $until = min($until, max($sunrise, $segment['start']));
	}
	foreach ($timeline['rasi'] as $segment) {
		if ($segment['end'] <= $sunrise || $segment['start'] >= $until) continue;
		foreach ($people as $person) {
			if (pg_moon($person['rasi'], $segment['number'])['chandrashtama']) $until = min($until, max($sunrise, $segment['start']));
		}
	}

	return $until;
}

/*
 * Birth details typed in by a member whose package has no Birth Chart. They are not saved:
 * the guide reads them like a chart for this visit only.
 * Returns array('chart' => ...) or array('error' => code).
 */
function pg_typed_birth($db, array $in)
{
	$fail = function ($code) { return array('error' => $code); };
	$field = function ($name) use ($in) { return isset($in[$name]) && is_string($in[$name]) ? trim($in[$name]) : ''; };
	$sex = $field('sex');
	$date = $field('date');
	$time = $field('time');
	$place = explode('|', $field('place')) + array('', '', '');
	if (!in_array($sex, array('Male', 'Female'), true)) return $fail('sex');
	$day = DateTime::createFromFormat('!Y-m-d', $date);
	if (!$day || $day->format('Y-m-d') !== $date || $date < '1900-01-01' || $date > date('Y-m-d')) return $fail('date');
	if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) return $fail('time');

	// only a place from the list has the coordinates the ascendant needs
	$statement = $db->prepare('SELECT 1 FROM world_cities WHERE Place = ? AND TZ = ? LIMIT 1');
	$statement->bind_param('ss', $place[0], $place[1]);
	$statement->execute();
	$known = (bool)$statement->get_result()->fetch_row();
	$statement->close();
	if (!$known) return $fail('place');

	return array('chart' => array('name' => mb_substr($field('name'), 0, 30), 'sex' => $sex, 'place' => implode('|', array_slice($place, 0, 3)),
		'date' => $date, 'time' => $time . ':00'));
}
