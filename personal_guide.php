<?php
// The home page card asks for today's short summary only, as JSON.
$summaryOnly = isset($_GET['summary']);
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($summaryOnly || $posted) ob_start(); // lib.php prints a page head as it loads
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/app_nav.php';
require_once __DIR__ . '/lang/lang.php';
require_once __DIR__ . '/includes/personal_guide.php';
require_once __DIR__ . '/includes/pancha_pakshi_service.php';
require_once __DIR__ . '/includes/pancha_pakshi_engine.php';
require_once __DIR__ . '/tamil_calendar_helper.php';

$userInfo = isset($_SESSION['userinfo']) && is_array($_SESSION['userinfo']) ? $_SESSION['userinfo'] : array();
if (!$userInfo || !isset($_SESSION['user_type']) || isFreeUser($_SESSION['user_type'])) {
	header('Location: index.php');
	exit;
}

$language = isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english' ? 'english' : 'tamil';
init_language($language);
$english = $language === 'english';
$t = function ($en, $ta) use ($english) { return $english ? $en : $ta; };
$e = function ($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); };

// anyone with the guide may type in birth details, their own or a customer's; kept for the visit, never saved
const PG_TYPED = -1; // the chart number they go by
if (empty($_SESSION['guide_token'])) $_SESSION['guide_token'] = bin2hex(random_bytes(16));
$birthErrors = array(
	'sex' => $t('Choose male or female.', 'ஆண் அல்லது பெண் என்பதைத் தேர்ந்தெடுக்கவும்.'),
	'date' => $t('Enter a valid date of birth.', 'சரியான பிறந்த தேதியை உள்ளிடவும்.'),
	'time' => $t('Enter the time of birth.', 'பிறந்த நேரத்தை உள்ளிடவும்.'),
	'place' => $t('Choose the birth place from the list.', 'பட்டியலிலிருந்து பிறந்த ஊரைத் தேர்ந்தெடுக்கவும்.'));
$birthError = '';

// Saved charts and the coordinates of the user's own place.
$placeParts = explode('|', getUserProfilePlace('Chennai|Asia/Kolkata'));
$city = $placeParts[0];
$timezoneName = $placeParts[1];
$latitude = 13.0827;
$longitude = 80.2707;
$located = false;
$birthLatitude = null;
$birthLongitude = null;
$charts = array();
$problem = '';

ob_start(); // dbConnect prints its own message when it fails
$connection = dbConnect('');
ob_end_clean();
if ($connection instanceof mysqli) {
	try {
		$phone = (string)($userInfo['phone'] ?? '');
		if ($posted && hash_equals($_SESSION['guide_token'], (string)($_POST['token'] ?? ''))) {
			$typed = pg_typed_birth($connection, $_POST);
			if (isset($typed['chart'])) {
				$_SESSION['guide_birth'] = array('phone' => $phone, 'chart' => $typed['chart']);
				ob_end_clean();
				header('Location: personal_guide.php?chart=' . PG_TYPED, true, 303);
				exit;
			}
			$birthError = $birthErrors[$typed['error']];
		}
		$statement = $connection->prepare('SELECT rowid, name, sex, place, birth_date, birth_time FROM birth_chart WHERE phone = ? ORDER BY rowid DESC');
		$statement->bind_param('s', $phone);
		$statement->execute();
		$statement->bind_result($rowId, $name, $sex, $birthPlace, $birthDate, $birthTime);
		while ($statement->fetch()) {
			$charts[(int)$rowId] = array('name' => (string)$name, 'sex' => (string)$sex, 'place' => (string)$birthPlace, 'date' => (string)$birthDate, 'time' => (string)$birthTime);
		}
		$statement->close();
		if (($_SESSION['guide_birth']['phone'] ?? null) === $phone) {
			$typedChart = $_SESSION['guide_birth']['chart'];
			if ($typedChart['name'] === '') $typedChart['name'] = $t('Entered details', 'உள்ளிட்ட விவரங்கள்');
			$charts = array(PG_TYPED => $typedChart) + $charts;
		}

		$statement = $connection->prepare('SELECT Latitude, Longitude FROM world_cities WHERE Place = ? AND TZ = ? LIMIT 1');
		$statement->bind_param('ss', $city, $timezoneName);
		$statement->execute();
		$statement->bind_result($foundLatitude, $foundLongitude);
		if ($statement->fetch()) {
			$latitude = (float)$foundLatitude;
			$longitude = (float)$foundLongitude;
			$located = true;
		}
		$statement->close();
		// birth places of the saved charts, for the ascendant
		$statement = $connection->prepare('SELECT Latitude, Longitude FROM world_cities WHERE Place = ? AND TZ = ? LIMIT 1');
		$wanted = isset($_GET['chart']) ? (int)$_GET['chart'] : (int)($_COOKIE['landingBirthChartId'] ?? 0);
		if (!isset($charts[$wanted]) && count($charts) === 1) $wanted = (int)array_key_first($charts);
		if (isset($charts[$wanted])) {
			$parts = explode('|', $charts[$wanted]['place']) + array('', '');
			$statement->bind_param('ss', $parts[0], $parts[1]);
			$statement->execute();
			$statement->bind_result($foundLatitude, $foundLongitude);
			if ($statement->fetch()) {
				$birthLatitude = (float)$foundLatitude;
				$birthLongitude = (float)$foundLongitude;
			}
		}
		$statement->close();
	} catch (mysqli_sql_exception $exception) {
		error_log('personal_guide.php: lookup failed: ' . $exception->getMessage());
	}
	dbDisconnect($connection);
}
if (!$located) {
	$city = 'Chennai';
	$timezoneName = 'Asia/Kolkata';
}

// Who the guide is for: a saved chart, or a star picked by hand.
$manualStar = isset($_GET['star']) ? (int)$_GET['star'] : 0;
$manualPada = isset($_GET['pada']) ? max(1, min(4, (int)$_GET['pada'])) : 1;
$chartId = isset($_GET['chart']) ? (int)$_GET['chart'] : 0;
if (!$chartId && !$manualStar) {
	$remembered = isset($_COOKIE['landingBirthChartId']) ? (int)$_COOKIE['landingBirthChartId'] : 0;
	if (isset($charts[$remembered])) $chartId = $remembered;
	elseif (count($charts) === 1) $chartId = (int)array_key_first($charts);
}

$references = tpp_builtin_reference_names();
$starNames = array_values(array_column($references['nakshatra'], $english ? 'en' : 'ta'));
// spellings the older lib.php tables are keyed by
$starKeys = array('அசுவினி', 'பரணி', 'கிருத்திகை', 'ரோகிணி', 'மிருகசிரீஷம்', 'திருவாதிரை', 'புனர்பூசம்', 'பூசம்', 'ஆயில்யம்', 'மகம்', 'பூரம்', 'உத்திரம்', 'ஹஸ்தம்', 'சித்திரை', 'சுவாதி', 'விசாகம்', 'அனுஷம்', 'கேட்டை', 'மூலம்', 'பூராடம்', 'உத்திராடம்', 'திருவோணம்', 'அவிட்டம்', 'சதயம்', 'பூரட்டாதி', 'உத்திரட்டாதி', 'ரேவதி');
$rasiNames = $english
	? array('Mesham', 'Rishabam', 'Mithunam', 'Kadagam', 'Simmam', 'Kanni', 'Thulam', 'Viruchigam', 'Dhanusu', 'Magaram', 'Kumbam', 'Meenam')
	: array('மேஷம்', 'ரிஷபம்', 'மிதுனம்', 'கடகம்', 'சிம்மம்', 'கன்னி', 'துலாம்', 'விருச்சிகம்', 'தனுசு', 'மகரம்', 'கும்பம்', 'மீனம்');
$weekdays = $english
	? array('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday')
	: array('ஞாயிறு', 'திங்கள்', 'செவ்வாய்', 'புதன்', 'வியாழன்', 'வெள்ளி', 'சனி');
$planetNames = array(
	'sun' => array('Sun', 'சூரியன்'), 'moon' => array('Moon', 'சந்திரன்'), 'mars' => array('Mars', 'செவ்வாய்'),
	'mercury' => array('Mercury', 'புதன்'), 'jupiter' => array('Jupiter', 'குரு'), 'venus' => array('Venus', 'சுக்ரன்'),
	'saturn' => array('Saturn', 'சனி'), 'rahu' => array('Rahu', 'ராகு'), 'ketu' => array('Ketu', 'கேது'));
$planet = function ($key) use ($planetNames, $english) { return $planetNames[$key][$english ? 0 : 1]; };
$tithiNames = $english
	? array('Prathamai', 'Dwithiyai', 'Thrithiyai', 'Chathurthi', 'Panchami', 'Sashti', 'Sapthami', 'Ashtami', 'Navami', 'Dasami', 'Ekadasi', 'Dwadasi', 'Thrayodasi', 'Chaturdasi', 'Pournami', 'Amavasai')
	: array('பிரதமை', 'துவிதியை', 'திருதியை', 'சதுர்த்தி', 'பஞ்சமி', 'சஷ்டி', 'சப்தமி', 'அஷ்டமி', 'நவமி', 'தசமி', 'ஏகாதசி', 'துவாதசி', 'திரயோதசி', 'சதுர்த்தசி', 'பௌர்ணமி', 'அமாவாசை');
$tithiName = function ($tithi) use ($tithiNames, $t) {
	if ($tithi === 15) return $tithiNames[14];
	if ($tithi === 30) return $tithiNames[15];
	return $tithiNames[($tithi - 1) % 15] . ' (' . ($tithi < 15 ? $t('waxing', 'வளர்') : $t('waning', 'தேய்')) . ')';
};
$yogaNames = $english
	? array('Vishkambha', 'Preeti', 'Ayushman', 'Saubhagya', 'Shobhana', 'Atiganda', 'Sukarma', 'Dhriti', 'Shula', 'Ganda', 'Vriddhi', 'Dhruva', 'Vyaghata', 'Harshana', 'Vajra', 'Siddhi', 'Vyatipata', 'Variyan', 'Parigha', 'Shiva', 'Siddha', 'Sadhya', 'Shubha', 'Shukla', 'Brahma', 'Indra', 'Vaidhriti')
	: array('விஷ்கம்பம்', 'ப்ரீதி', 'ஆயுஷ்மான்', 'சௌபாக்யம்', 'சோபனம்', 'அதிகண்டம்', 'சுகர்மம்', 'திருதி', 'சூலம்', 'கண்டம்', 'விருத்தி', 'துருவம்', 'வியாகாதம்', 'ஹர்ஷணம்', 'வஜ்ரம்', 'சித்தி', 'வியதீபாதம்', 'வரீயான்', 'பரிகம்', 'சிவம்', 'சித்தம்', 'சாத்தியம்', 'சுபம்', 'சுப்பிரம்', 'பிராம்மியம்', 'ஐந்திரம்', 'வைதிருதி');
$karanaNames = array('bava' => array('Bava', 'பவ'), 'balava' => array('Balava', 'பாலவ'), 'kaulava' => array('Kaulava', 'கௌலவ'),
	'taitila' => array('Taitila', 'தைதுலை'), 'garaja' => array('Garaja', 'கரசை'), 'vanija' => array('Vanija', 'வணிசை'), 'vishti' => array('Vishti', 'பத்தரை'),
	'shakuni' => array('Shakuni', 'சகுனி'), 'chatushpada' => array('Chatushpada', 'சதுஷ்பாத'), 'naga' => array('Naga', 'நாகவ'), 'kimstughna' => array('Kimstughna', 'கிம்ஸ்துக்கினம்'));
$verdicts = array('good' => $t('Good', 'நல்லது'), 'mixed' => $t('Average', 'சுமார்'), 'care' => $t('Bad', 'தவிர்க்கவும்'));
$activityNames = array('ARASU' => $t('Ruling', 'அரசு'), 'OON' => $t('Eating', 'ஊண்'), 'NADAI' => $t('Walking', 'நடை'), 'THUYIL' => $t('Sleeping', 'துயில்'), 'SAAVU' => $t('Dying', 'சாவு'));
$reasonTexts = array(
	'chandrashtama' => $t('Chandrashtama', 'சந்திராஷ்டமம்'), 'kari' => $t('Kari Naal', 'கரி நாள்'), 'thaniya' => $t('Thaniya Naal', 'தனிய நாள்'),
	'tara' => $t('Tara Bala', 'தாராபலம்'), 'moon' => $t('Chandra Balam', 'சந்திர பலம்'), 'amirtha' => $t('Amirthathi yogam', 'அமிர்தாதி யோகம்'),
	'tithi' => $t('Tithi', 'திதி'), 'yoga' => $t('Nama yogam', 'நாம யோகம்'), 'karana' => $t('Vishti karanam', 'பத்தரை கரணம்'),
	'yogi' => $t('Your Yogi star', 'உங்கள் யோகி நட்சத்திரம்'), 'avayogi' => $t('Your Avayogi star', 'உங்கள் அவயோகி நட்சத்திரம்'),
	'soonyam' => $t('Moon in your Thithi Soonyam sign', 'திதி சூன்ய ராசியில் சந்திரன்'), 'padu' => $t('Your bird\'s Padu day', 'உங்கள் பட்சி படு நாள்'),
	'ruling' => $t('Your bird rules the day', 'உங்கள் பட்சி அதிகார நாள்'));
$amirthaNames = array('அமிர்த' => $t('Amirtha', 'அமிர்த'), 'சித்த' => $t('Siddha', 'சித்த'), 'மரண' => $t('Marana', 'மரண'), 'பிரபலாரிஷ்ட' => $t('Prabalarishta', 'பிரபலாரிஷ்ட'));
$clock = function ($instant) { return date('g:i A', $instant); };
$monthShort = function ($date) use ($english) {
	if ($english) return $date->format('M');
	return array('ஜன', 'பிப்', 'மார்', 'ஏப்', 'மே', 'ஜூன்', 'ஜூலை', 'ஆக', 'செப்', 'அக்', 'நவ', 'டிச')[(int)$date->format('n') - 1];
};
$dmy = function ($instant) { return date('d-M-Y', $instant); };
$when = function ($instant) use ($weekdays) { return date('d-M-Y', $instant) . ' ' . $weekdays[(int)date('w', $instant)] . ', ' . date('g:i A', $instant); };

$birth = null;
$chartData = null;
$guide = null;
try {
	date_default_timezone_set($timezoneName);
	$now = time();
	$config = pp_load_config()[0];

	if ($manualStar >= 1 && $manualStar <= 27) {
		$chartId = 0;
		$birth = array('star' => $manualStar, 'pada' => $manualPada, 'rasi' => pg_rasi_of_star($manualStar, $manualPada), 'paksha' => null);
	} elseif (isset($charts[$chartId])) {
		$chart = $charts[$chartId];
		$birthParts = explode('|', $chart['place']);
		if (empty($birthParts[1]) || $chart['date'] === '' || $chart['time'] === '') {
			$problem = $t('This saved chart is missing birth details.', 'இந்தச் சேமித்த ஜாதகத்தில் பிறப்பு விவரங்கள் இல்லை.');
		} else {
			$birth = pg_birth_details($chart['date'], $chart['time'], $birthParts[1]);
			if ($chartId > 0 && !headers_sent()) setcookie('landingBirthChartId', (string)$chartId, time() + 86400 * 365, '/');

			$moment = new DateTimeImmutable(trim($chart['date'] . ' ' . $chart['time']), new DateTimeZone($birthParts[1]));
			$utc = $moment->getTimestamp();
			$positions = pg_positions($utc, $birthLatitude ?? $latitude, $birthLongitude ?? $longitude);
			$panchangAtBirth = pg_panchang($positions['planets']['sun']['lon'], $positions['planets']['moon']['lon']);
			$chartData = array(
				'utc' => $utc,
				'planets' => $positions['planets'],
				// without the birth place's coordinates the ascendant would be wrong, so leave it out
				'lagna' => $birthLatitude === null ? null : (int)floor($positions['asc'] / 30) + 1,
				'panchang' => $panchangAtBirth,
				'yogi' => pg_yogi($panchangAtBirth['yoga']),
				'soonyam' => pg_soonyam($panchangAtBirth['tithi']),
				'dasa' => pg_dasa($positions['planets']['moon']['lon'], $utc, $now),
				'strength' => $birthLatitude === null ? null : shadbalaCalculate($positions['raw'], $utc, $utc + $moment->getOffset(), $birthLatitude, $birthLongitude)
			);
			$planet_starlord = array('சூரி' => array($starKeys[(int)floor($positions['planets']['sun']['lon'] / (360 / 27))] . ' ' . ((int)floor($positions['planets']['sun']['lon'] / (360 / 108)) % 4 + 1)));
			$chartData['mudakku'] = array_search(getMudakku(1), $starKeys, true);
		}
	}

	if ($birth) {
		$zone = new DateTimeZone($timezoneName);
		$today = (new DateTimeImmutable('@' . $now))->setTimezone($zone)->setTime(0, 0);
		$selected = $today;
		// the calendar runs to the end of the month that the 30th day falls in
		$lastShown = $today->modify('+29 days')->modify('last day of this month');
		$span = (int)$today->diff($lastShown)->days;
		if (!$summaryOnly && isset($_GET['date']) && is_string($_GET['date'])) {
			$asked = DateTimeImmutable::createFromFormat('!Y-m-d', $_GET['date'], $zone);
			if ($asked && $asked >= $today && $asked <= $lastShown) $selected = $asked;
		}
		$isToday = $selected == $today;
		$from = $today->getTimestamp();
		$to = $today->modify('+62 days')->getTimestamp();
		$timeline = pg_moon_timeline($from, $to);
		$samples = tpe_ephemeris_samples($from, ($span + 3) * 8);
		$bird = $birth['paksha'] ? pp_birth_bird_from_number($config, $birth['star'], $birth['paksha']) : null;
		$calendar = new PNKAstroCalendar();

		// Everything about one day, read at its sunrise as an almanac does.
		$rate = function ($day) use ($latitude, $longitude, $timezoneName, $timeline, $samples, $birth, $chartData, $bird, $config, $calendar, $starKeys, $english) {
			$sun = tpp_date_sun_info($day->setTime(12, 0)->getTimestamp(), $latitude, $longitude, $timezoneName);
			$sunrise = is_int($sun['sunrise']) ? $sun['sunrise'] : $day->setTime(6, 0)->getTimestamp();
			$sunset = is_int($sun['sunset']) ? $sun['sunset'] : $day->setTime(18, 0)->getTimestamp();
			$star = pg_at($timeline['star'], $sunrise);
			$rasi = pg_at($timeline['rasi'], $sunrise)['number'];
			$longitudes = pg_interpolate($samples, $sunrise);
			$panchang = pg_panchang($longitudes['sun'], $longitudes['moon']);
			$tamil = $calendar->getTamilDate($day->format('Y-m-d'));
			$tara = pg_tara($birth['star'], $star['number'], $english);
			$moon = pg_moon($birth['rasi'], $rasi);
			$weekday = (int)$day->format('w');
			$GLOBALS['g_nak'] = $starKeys[$star['number'] - 1];
			$GLOBALS['dayofweek'] = $weekday;
			$paksha = $panchang['tithi'] <= 15 ? 'WAXING' : 'WANING';
			$short = strtoupper($day->format('D'));
			$padu = $bird && $config['dyingBird'][$paksha][$short] === $bird;
			$facts = array(
				'tithi' => $panchang['tithi'], 'yoga' => $panchang['yoga'], 'karana' => $panchang['karana'],
				'chandrashtama' => $moon['chandrashtama'],
				'kari' => tpp_is_kari_naal($tamil['tamil_month']['ta'], (int)$tamil['tamil_day']),
				'thaniya' => tpp_is_thaniya_naal($tamil['tamil_month']['ta'], (int)$tamil['tamil_day']),
				'taraGood' => $tara['good'], 'moonQuality' => $moon['quality'],
				'amirtha' => getAmrithathiYogam(),
				'yogiDay' => $chartData && $chartData['yogi']['yogi'] === $star['number'],
				'avayogiDay' => $chartData && $chartData['yogi']['avayogi'] === $star['number'],
				'soonyam' => $chartData && in_array($rasi, $chartData['soonyam'], true),
				'paduDay' => $padu,
				'rulingDay' => $bird && !$padu && $config['rulingBird'][$paksha . '_DAY'][$short] === $bird
			);

			return array('date' => $day, 'sunrise' => $sunrise, 'sunset' => $sunset, 'star' => $star, 'rasi' => $rasi,
				'tara' => $tara, 'moon' => $moon, 'panchang' => $panchang, 'tamil' => $tamil, 'facts' => $facts,
				'rating' => pg_day_score($facts));
		};

		$days = array();
		for ($i = 0; $i < ($summaryOnly ? 1 : 30); $i++) $days[] = $rate($today->modify("+$i days"));
		// the lists below cover the next 30 days; the calendar also rates the rest of the last month
		$monthDays = array();
		foreach ($days as $item) $monthDays[$item['date']->format('Y-m-d')] = $item;
		for ($i = 30; !$summaryOnly && $i <= $span; $i++) {
			$item = $rate($today->modify("+$i days"));
			$monthDays[$item['date']->format('Y-m-d')] = $item;
		}
		$day = $summaryOnly ? $days[0] : $monthDays[$selected->format('Y-m-d')];

		// Time windows of the chosen day.
		$weekday = (int)$selected->format('w');
		$nextSun = tpp_date_sun_info($selected->modify('+1 day')->setTime(12, 0)->getTimestamp(), $latitude, $longitude, $timezoneName);
		$sunrise = $day['sunrise'];
		$sunset = $day['sunset'];
		$nextSunrise = is_int($nextSun['sunrise']) ? $nextSun['sunrise'] : $sunrise + 86400;
		$gowriLabels = tpp_gowri_names($english);
		$gowri = array();
		foreach (tpp_gowri($weekday, $sunrise, $sunset, $nextSunrise, $timezoneName) as $segment) {
			$gowri[] = array('start' => $segment['start'], 'end' => $segment['end'], 'good' => $segment['quality'] === 'good', 'name' => $gowriLabels[$segment['name']]);
		}
		$bad = tpp_day_bad_periods($weekday, $sunrise, $sunset);
		$avoid = array();
		foreach ($bad as $i => $period) {
			$avoid[] = array('start' => $period[0], 'end' => $period[1], 'name' => array($t('Rahu Kalam', 'ராகு காலம்'), $t('Yamagandam', 'எமகண்டம்'), $t('Kuligai', 'குளிகை'))[$i] ?? $t('Dur Muhurtham', 'துர்முகூர்த்தம்'));
		}
		foreach (pg_varjyam($samples, $sunrise, $nextSunrise) as $period) {
			$avoid[] = array('start' => $period['start'], 'end' => $period['end'], 'name' => $t('Varjyam', 'வர்ஜ்யம்'));
		}
		$birdSlots = array();
		if ($bird) {
			$pakshi = pp_calculate_day_request(array('date' => $selected->format('Y-m-d'), 'timezone' => $timezoneName,
				'latitude' => $latitude, 'longitude' => $longitude, 'birthBird' => $bird));
			foreach (array('day', 'night') as $half) {
				foreach ($pakshi[$half]['yamas'] as $yama) {
					foreach ($yama['subTimeline'] as $sub) {
						$birdSlots[] = array('start' => strtotime($sub['start']), 'end' => strtotime($sub['end']),
							'good' => in_array($sub['activity'], array('ARASU', 'OON'), true) && !in_array($yama['mainActivity'], array('SAAVU', 'THUYIL'), true),
							'name' => $activityNames[$sub['activity']]);
					}
				}
			}
		}
		$windows = array(
			'day' => pg_merge(pg_windows($sunrise, $sunset, $gowri, $avoid, $birdSlots)),
			'night' => pg_merge(pg_windows($sunset, $nextSunrise, $gowri, $avoid, $birdSlots))
		);
		$best = array_values(array_filter(array_merge($windows['day'], $windows['night']), function ($window) use ($sunrise) {
			return $window['grade'] === 'good' && $window['end'] - $window['start'] >= 900 && $window['start'] < $sunrise + 16 * 3600;
		}));
		if ($summaryOnly) {
			$grade = $day['rating']['grade'];
			$why = array();
			foreach ($day['rating']['reasons'] as $reason) {
				if (($grade === 'good') === ($reason[1] > 0)) $why[] = $reasonTexts[$reason[0]];
			}
			$next = null;
			foreach ($best as $window) {
				if ($window['end'] > $now) { $next = $window; break; }
			}
			ob_clean();
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(array(
				'grade' => $grade,
				'verdict' => ($grade === 'good' ? '✓ ' : ($grade === 'mixed' ? '– ' : '✕ ')) . $verdicts[$grade],
				'why' => implode(', ', array_slice($why, 0, 2)),
				'timeLabel' => $t('Good time', 'நல்ல நேரம்'),
				'time' => $next ? $clock($next['start']) . ' – ' . $clock($next['end']) : $t('none left today', 'இன்று இனி இல்லை')
			), JSON_UNESCAPED_UNICODE);
			exit;
		}
		$kala = tpp_kala_windows($sunrise, $sunset, $nextSunrise);
		$muhurtham = ($sunset - $sunrise) / 15;
		$special = array(
			array($t('Brahma Muhurtham', 'பிரம்ம முகூர்த்தம்'), $kala['brahma_muhurta']),
			array($t('Abhijit', 'அபிஜித்'), array((int)($sunrise + 7 * $muhurtham), (int)($sunrise + 8 * $muhurtham))),
			array($t('Pradosha time', 'பிரதோஷ காலம்'), $kala['pradosha'])
		);

		// The sky right now.
		$live = pg_interpolate($samples, $now);
		$horaLord = PG_HORA_ORDER[(array_search(array('sun', 'moon', 'mars', 'mercury', 'jupiter', 'venus', 'saturn')[(int)(new DateTimeImmutable('@' . ($now < $days[0]['sunrise'] ? $now - 86400 : $now)))->setTimezone($zone)->format('w')], PG_HORA_ORDER, true)
			+ (int)floor((($now - $days[0]['sunrise'] + 86400) % 86400) / 3600)) % 7];

		$transits = array();
		$sky = pg_positions($now, $latitude, $longitude)['planets'];
		$goodHouses = array('jupiter' => array(2, 5, 7, 9, 11), 'saturn' => array(3, 6, 11), 'rahu' => array(3, 6, 11), 'ketu' => array(3, 6, 11));
		foreach ($goodHouses as $name => $houses) {
			$sign = (int)floor($sky[$name]['lon'] / 30) + 1;
			$house = ($sign - $birth['rasi'] + 12) % 12 + 1;
			$note = '';
			if ($name === 'saturn' && in_array($house, array(12, 1, 2), true)) $note = $t('Ezharai Sani (7½ years)', 'ஏழரைச் சனி');
			elseif ($name === 'saturn' && $house === 8) $note = $t('Ashtama Sani', 'அஷ்டமச் சனி');
			elseif ($name === 'saturn' && $house === 4) $note = $t('Ardhashtama Sani', 'அர்த்தாஷ்டமச் சனி');
			$transits[] = array('planet' => $name, 'sign' => $sign, 'house' => $house, 'good' => in_array($house, $houses, true), 'note' => $note);
		}

		$chandrashtama = array();
		$eighth = ($birth['rasi'] + 6) % 12 + 1;
		foreach ($timeline['rasi'] as $segment) {
			if ($segment['number'] === $eighth && $segment['end'] > $now && count($chandrashtama) < 2) $chandrashtama[] = $segment;
		}
		$guide = true;

		// Find a good day for an activity, for this person and optionally a second one.
		$activities = pg_activities();
		$findKey = isset($_GET['find']) && is_string($_GET['find']) && isset($activities[$_GET['find']]) ? $_GET['find'] : '';
		$findDays = isset($_GET['days']) && in_array((int)$_GET['days'], array(30, 90, 180), true) ? (int)$_GET['days'] : 90;
		$partnerId = isset($_GET['with']) ? (int)$_GET['with'] : 0;
		if ($partnerId === $chartId || !isset($charts[$partnerId])) $partnerId = 0;
		$found = array();
		$skipped = array();
		$mySex = $chartId ? ($charts[$chartId]['sex'] ?? '') : '';
		if ($partnerId && $findKey !== '' && !pg_partner_allowed($activities[$findKey], $mySex, $charts[$partnerId]['sex'] ?? '')) $partnerId = 0;
		if ($findKey !== '') {
			$activity = $activities[$findKey];
			$people = array($birth);
			if ($partnerId) {
				$partner = $charts[$partnerId];
				$parts = explode('|', $partner['place']);
				if (empty($parts[1]) || $partner['date'] === '' || $partner['time'] === '') $partnerId = 0;
				else $people[] = pg_birth_details($partner['date'], $partner['time'], $parts[1]);
			}
			$end = $today->modify('+' . ($findDays + 2) . ' days')->getTimestamp();
			$findTimeline = pg_moon_timeline($from, $end);
			$findSamples = tpe_ephemeris_samples($from, ($findDays + 3) * 8);
			$checksum = pp_load_config()[1];
			$profile = pp_normalize_options(array())['durationProfile'];
			for ($i = 1; $i <= $findDays; $i++) {
				$date = $today->modify("+$i days");
				$sun = tpp_date_sun_info($date->setTime(12, 0)->getTimestamp(), $latitude, $longitude, $timezoneName);
				if (!is_int($sun['sunrise']) || !is_int($sun['sunset'])) continue;
				$longitudes = pg_interpolate($findSamples, $sun['sunrise']);
				$panchang = pg_panchang($longitudes['sun'], $longitudes['moon']);
				$weekday = (int)$date->format('w');
				$star = pg_at($findTimeline['star'], $sun['sunrise'])['number'];
				$rasi = pg_at($findTimeline['rasi'], $sun['sunrise'])['number'];
				$facts = array('star' => $star, 'rasi' => $rasi, 'weekday' => $weekday, 'tithi' => $panchang['tithi'], 'yoga' => $panchang['yoga'], 'karana' => $panchang['karana']);
				$why = pg_activity_reject($activity, $facts, $people);
				if ($why === '') {
					// the Tamil date is slow to work out, so only days still in the running get one
					$tamil = $calendar->getTamilDate($date->format('Y-m-d'));
					$month = $tamil['tamil_month']['ta'];
					$GLOBALS['g_nak'] = $starKeys[$star - 1];
					$GLOBALS['dayofweek'] = $weekday;
					$amirtha = getAmrithathiYogam();
					if (in_array($month, $activity['skipMonths'], true)) $why = 'month';
					elseif (tpp_is_kari_naal($month, (int)$tamil['tamil_day']) || tpp_is_thaniya_naal($month, (int)$tamil['tamil_day'])) $why = 'kari';
					elseif ($amirtha === 'மரண' || $amirtha === 'பிரபலாரிஷ்ட') $why = 'amirtha';
				}
				$slots = array();
				if ($why === '') {
					$until = pg_suitable_until($activity, $people, $findTimeline, $sun['sunrise'], $sun['sunset']);
					$gowri = array();
					foreach (tpp_gowri($weekday, $sun['sunrise'], $sun['sunset'], $sun['sunset'] + 43200, $timezoneName) as $segment) {
						if ($segment['period'] === 'day') $gowri[] = array('start' => $segment['start'], 'end' => $segment['end'], 'good' => $segment['quality'] === 'good', 'name' => $gowriLabels[$segment['name']]);
					}
					$avoid = array();
					foreach (tpp_day_bad_periods($weekday, $sun['sunrise'], $sun['sunset']) as $period) $avoid[] = array('start' => $period[0], 'end' => $period[1], 'name' => 'x');
					foreach (pg_varjyam($findSamples, $sun['sunrise'], $sun['sunset']) as $period) $avoid[] = array('start' => $period['start'], 'end' => $period['end'], 'name' => 'x');
					$paksha = $panchang['tithi'] <= 15 ? 'WAXING' : 'WANING';
					$short = strtoupper($date->format('D'));
					$birdSlots = array();
					if ($bird) {
						$period = pp_build_public_period($config, $checksum, $paksha, 'DAY', $short, $bird, $sun['sunrise'], $sun['sunset'], $zone, $profile);
						foreach ($period['yamas'] as $yama) {
							foreach ($yama['subTimeline'] as $sub) {
								$birdSlots[] = array('start' => strtotime($sub['start']), 'end' => strtotime($sub['end']),
									'good' => in_array($sub['activity'], array('ARASU', 'OON'), true) && !in_array($yama['mainActivity'], array('SAAVU', 'THUYIL'), true),
									'name' => $activityNames[$sub['activity']]);
							}
						}
					}
					foreach (pg_windows($sun['sunrise'], $until, $gowri, $avoid, $birdSlots) as $window) {
						if ($window['grade'] === 'good' && $window['end'] - $window['start'] >= 1200) $slots[] = $window;
					}
					if (!$slots) $why = 'time';
				}
				if ($why !== '') {
					$skipped[$why] = ($skipped[$why] ?? 0) + 1;
					continue;
				}
				$number = ($panchang['tithi'] - 1) % 15 + 1;
				$pluses = array();
				$points = 0;
				if (in_array($weekday, array(1, 3, 4, 5), true)) { $points += 2; $pluses[] = $t('Good weekday', 'நல்ல கிழமை'); }
				if ($panchang['tithi'] <= 15) { $points += 2; $pluses[] = $t('Waxing Moon', 'வளர்பிறை'); }
				if (in_array($number, array(2, 3, 5, 7, 10, 11, 13), true)) { $points += 1; $pluses[] = $t('Good tithi', 'நல்ல திதி'); }
				if ($amirtha === 'அமிர்த') { $points += 2; $pluses[] = $t('Amirtha yogam', 'அமிர்த யோகம்'); }
				elseif ($amirtha === 'சித்த') { $points += 1; $pluses[] = $t('Siddha yogam', 'சித்த யோகம்'); }
				if ($chartData && $chartData['yogi']['yogi'] === $star) { $points += 2; $pluses[] = $t('Your Yogi star', 'யோகி நட்சத்திரம்'); }
				if (pg_moon($birth['rasi'], $rasi)['quality'] === 'good') { $points += 1; $pluses[] = $t('Chandra Balam', 'சந்திர பலம்'); }
				if ($bird && $config['dyingBird'][$paksha][$short] === $bird) $points -= 2;
				elseif ($bird && $config['rulingBird'][$paksha . '_DAY'][$short] === $bird) { $points += 1; $pluses[] = $t('Your bird rules', 'பட்சி அதிகாரம்'); }
				$found[] = array('date' => $date, 'points' => $points, 'pluses' => $pluses, 'slots' => array_slice($slots, 0, 3),
					'star' => $star, 'tithi' => $panchang['tithi'], 'tamil' => $tamil);
			}
			usort($found, function ($left, $right) { return $right['points'] <=> $left['points'] ?: $left['date'] <=> $right['date']; });
		}
	}
} catch (Throwable $exception) {
	error_log('personal_guide.php: calculation failed: ' . $exception->getMessage() . ' at ' . $exception->getFile() . ':' . $exception->getLine());
	$problem = $t('Unable to prepare your guide just now. Please try again.', 'தற்போது உங்கள் வழிகாட்டியைத் தயாரிக்க முடியவில்லை. மீண்டும் முயற்சிக்கவும்.');
	$guide = null;
}

if ($summaryOnly) {
	ob_clean();
	http_response_code(422);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode(array('error' => $problem !== '' ? $problem : 'No chart'), JSON_UNESCAPED_UNICODE);
	exit;
}

$link = function ($date) use ($chartId, $manualStar, $manualPada) {
	return 'personal_guide.php?' . http_build_query(($chartId ? array('chart' => $chartId) : array('star' => $manualStar, 'pada' => $manualPada)) + array('date' => $date));
};
if ($posted) ob_end_flush();
?>
<!DOCTYPE html>
<html lang="<?php echo $english ? 'en' : 'ta'; ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo $e($t('How is your time?', 'உங்கள் நேரம் எப்படி?')); ?></title>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<link rel="stylesheet" href="css/main.css?v=<?php echo filemtime(__DIR__ . '/css/main.css'); ?>">
	<link rel="stylesheet" href="css/module-landing.css?v=<?php echo filemtime(__DIR__ . '/css/module-landing.css'); ?>">
	<link rel="stylesheet" href="css/modules-modern.css?v=<?php echo filemtime(__DIR__ . '/css/modules-modern.css'); ?>">
	<link rel="stylesheet" href="css/client_theme_css.php">
	<link rel="stylesheet" href="css/chart-picker.css?v=<?php echo filemtime(__DIR__ . '/css/chart-picker.css'); ?>">
	<link rel="stylesheet" href="css/personal-guide.css?v=<?php echo filemtime(__DIR__ . '/css/personal-guide.css'); ?>">
</head>
<body class="module-landing pg-page">
<?php displayUserInfo($userInfo); ?>
<main class="pg">
	<h1><?php echo $e($t('How is your time?', 'உங்கள் நேரம் எப்படி?')); ?></h1>
		<p class="pg-subtitle"><?php echo $e($t('Muhurtham Guide', 'முகூர்த்த வழிகாட்டி')); ?></p>

	<?php
		$typed = $charts[PG_TYPED] ?? array('name' => '', 'sex' => '', 'place' => '', 'date' => '', 'time' => '');
		if (!isset($_SESSION['guide_birth'])) $typed['name'] = '';
		$value = function ($field) use ($typed, $posted) { return $posted && isset($_POST[$field]) && is_string($_POST[$field]) ? $_POST[$field] : $typed[$field]; }; ?>
	<details class="pg-card pg-own"<?php echo (!$guide || $birthError !== '') ? ' open' : ''; ?>>
		<summary><?php echo $e($t('Enter birth details', 'பிறப்பு விவரங்களை உள்ளிடவும்')); ?></summary>
		<p><?php echo $e($t('These are used for this visit only and are not saved.', 'இவை இந்த முறை பார்ப்பதற்கு மட்டும்; சேமிக்கப்படாது.')); ?></p>
		<?php if ($birthError !== '') { ?><p class="pg-problem" role="alert"><?php echo $e($birthError); ?></p><?php } ?>
		<form method="post" action="personal_guide.php">
			<input type="hidden" name="token" value="<?php echo $e($_SESSION['guide_token']); ?>">
			<label><?php echo $e($t('Name (optional)', 'பெயர் (விருப்பம்)')); ?><input name="name" maxlength="30" value="<?php echo $e($value('name')); ?>"></label>
			<label><?php echo $e($t('Gender', 'பாலினம்')); ?><select name="sex" required>
				<option value=""></option>
				<option value="Male"<?php echo $value('sex') === 'Male' ? ' selected' : ''; ?>><?php echo $e($t('Male', 'ஆண்')); ?></option>
				<option value="Female"<?php echo $value('sex') === 'Female' ? ' selected' : ''; ?>><?php echo $e($t('Female', 'பெண்')); ?></option>
			</select></label>
			<label><?php echo $e($t('Date of birth', 'பிறந்த தேதி')); ?><input type="date" name="date" required min="1900-01-01" max="<?php echo date('Y-m-d'); ?>" value="<?php echo $e($value('date')); ?>"></label>
			<label><?php echo $e($t('Time of birth', 'பிறந்த நேரம்')); ?><input type="time" name="time" required value="<?php echo $e(substr($value('time'), 0, 5)); ?>"></label>
			<label for="pgPlace"><?php echo $e($t('Place of birth', 'பிறந்த ஊர்')); ?></label>
			<div><input data-place-search type="text" id="pgPlace" name="place" autocomplete="off" placeholder="<?php echo $e($t('Search place...', 'ஊரைத் தேடவும்...')); ?>" value="<?php echo $e($value('place')); ?>"></div>
			<button type="submit"><?php echo $e($t('Show', 'காட்டு')); ?></button>
		</form>
	</details>

	<form class="pg-card pg-picker" method="get" action="personal_guide.php">
		<?php if ($charts) { ?>
		<label for="pgChart"><?php echo $e($t('Saved birth chart', 'சேமித்த ஜாதகம்')); ?></label>
		<select id="pgChart" name="chart" data-chart-picker onchange="if (this.value) location.href = 'personal_guide.php?chart=' + this.value;">
			<option value="" data-placeholder><?php echo $e($t('Choose a chart', 'ஜாதகத்தைத் தேர்ந்தெடுக்கவும்')); ?></option>
			<?php foreach ($charts as $id => $chart) { ?>
			<option value="<?php echo (int)$id; ?>" data-sub="<?php echo $e(implode(' · ', array_filter(array($chart['date'] === '' ? '' : date('d-M-Y', strtotime($chart['date'])), $chart['time'] === '' ? '' : date('g:i A', strtotime($chart['time'])), explode('|', $chart['place'])[0])))); ?>"<?php echo $id === $chartId ? ' selected' : ''; ?>><?php echo $e($chart['name']); ?></option>
			<?php } ?>
		</select>
		<?php } ?>
		<details<?php echo ($manualStar || !$charts) ? ' open' : ''; ?>>
			<summary><?php echo $e($t('Or choose a birth star', 'அல்லது ஜென்ம நட்சத்திரத்தைத் தேர்ந்தெடுக்கவும்')); ?></summary>
			<div class="pg-manual">
				<select name="star" aria-label="<?php echo $e($t('Birth star', 'ஜென்ம நட்சத்திரம்')); ?>">
					<?php foreach ($starNames as $i => $starName) { ?>
					<option value="<?php echo $i + 1; ?>"<?php echo $birth && $birth['star'] === $i + 1 ? ' selected' : ''; ?>><?php echo $e($starName); ?></option>
					<?php } ?>
				</select>
				<select name="pada" aria-label="<?php echo $e($t('Pada', 'பாதம்')); ?>">
					<?php for ($pada = 1; $pada <= 4; $pada++) { ?>
					<option value="<?php echo $pada; ?>"<?php echo $birth && $birth['pada'] === $pada ? ' selected' : ''; ?>><?php echo $e($t('Pada ', 'பாதம் ') . $pada); ?></option>
					<?php } ?>
				</select>
				<button type="submit" onclick="var c = document.getElementById('pgChart'); if (c) c.disabled = true;"><?php echo $e($t('Show', 'காட்டு')); ?></button>
			</div>
		</details>
	</form>

	<?php if ($problem !== '') { ?><p class="pg-card pg-problem" role="alert"><?php echo $e($problem); ?></p><?php } ?>

	<?php if (!$guide && $problem === '') { ?>
	<p class="pg-card"><?php echo $e($t('Choose a chart or a birth star to see your guide.', 'உங்கள் வழிகாட்டியைப் பார்க்க ஒரு ஜாதகம் அல்லது நட்சத்திரத்தைத் தேர்ந்தெடுக்கவும்.')); ?></p>
	<?php } ?>

	<?php if ($guide) { $rating = $day['rating'];
		$chips = function ($reasons) use ($e, $reasonTexts) {
			foreach ($reasons as $reason) {
				echo '<li class="' . ($reason[1] > 0 ? 'is-good' : 'is-care') . '">' . ($reason[1] > 0 ? '▲ ' : '▼ ') . $e($reasonTexts[$reason[0]]) . '</li>';
			}
		}; ?>
	<nav class="pg-tabs" role="tablist">
		<button type="button" role="tab" data-tab="day" aria-selected="true"><?php echo $e($t('Day', 'நாள்')); ?></button>
		<button type="button" role="tab" data-tab="month" aria-selected="false"><?php echo $e($t('Month', 'மாதம்')); ?></button>
		<button type="button" role="tab" data-tab="find" aria-selected="false"><?php echo $e($t('Search', 'தேடு')); ?></button>
		<button type="button" role="tab" data-tab="me" aria-selected="false"><?php echo $e($t('Chart', 'ஜாதகம்')); ?></button>
	</nav>
	<ul class="pg-legend">
		<li class="is-good">✓ <?php echo $e($verdicts['good']); ?></li>
		<li class="is-mixed">– <?php echo $e($verdicts['mixed']); ?></li>
		<li class="is-care">✕ <?php echo $e($verdicts['care']); ?></li>
	</ul>

	<div data-panel="day">
		<section class="pg-card pg-today is-<?php echo $rating['grade']; ?>">
			<small><?php echo $e(($isToday ? $t('Today', 'இன்று') . ' · ' : '') . $weekdays[$weekday] . ', ' . $selected->format('d-M-Y') . ' · ' . $day['tamil']['tamil_month'][$english ? 'en' : 'ta'] . ' ' . $day['tamil']['tamil_day']); ?></small>
			<h2><?php echo $e(($rating['grade'] === 'good' ? '✓ ' : ($rating['grade'] === 'mixed' ? '– ' : '✕ ')) . $verdicts[$rating['grade']]); ?></h2>
			<ul class="pg-chips"><?php $chips($rating['reasons']); ?></ul>
			<p class="pg-meaning"><?php echo $e($day['tara']['name'] . ': ' . $day['tara']['meaning']); ?></p>
			<?php if ($isToday) { ?>
			<p class="pg-live"><?php echo $e($t('Now: ', 'இப்போது: ') . $starNames[pg_at($timeline['star'], $now)['number'] - 1] . ' · ' . $rasiNames[pg_at($timeline['rasi'], $now)['number'] - 1] . ' · ' . $tithiName(pg_panchang($live['sun'], $live['moon'])['tithi']) . ' · ' . $planet($horaLord) . $t(' hora', ' ஓரை')); ?></p>
			<?php } else { ?><a class="pg-back" href="<?php echo $e($link($today->format('Y-m-d'))); ?>"><?php echo $e($t('Back to today', 'இன்றைக்குத் திரும்பு')); ?></a><?php } ?>
		</section>

		<section class="pg-card">
			<h2><?php echo $e($t('Best times', 'சிறந்த நேரங்கள்')); ?></h2>
			<small><?php echo $e($bird ? $t('Gowri and your bird are both favourable, outside every avoid period.', 'கௌரியும் உங்கள் பட்சியும் சாதகம்; தவிர்க்கும் நேரங்கள் நீங்கலாக.') : $t('Good Gowri time outside every avoid period.', 'தவிர்க்கும் நேரங்கள் நீங்கலாக நல்ல கௌரி நேரம்.')); ?></small>
			<ul class="pg-times">
				<?php foreach ($best as $window) { $running = $now >= $window['start'] && $now < $window['end']; ?>
				<li class="is-good<?php echo $running ? ' is-now' : ''; ?>"><strong><?php echo $e($clock($window['start']) . ' – ' . $clock($window['end'])); ?></strong><span><?php echo $e(implode(' · ', $window['names']) . ($running ? ' · ' . $t('now', 'இப்போது') : '')); ?></span></li>
				<?php } ?>
				<?php if (!$best) { ?><li class="is-mixed"><?php echo $e($t('No window is good on every count. Use an average time below.', 'எல்லா வகையிலும் நல்ல நேரம் இல்லை. கீழே சுமார் நேரத்தைப் பயன்படுத்தவும்.')); ?></li><?php } ?>
			</ul>
		</section>

		<section class="pg-card">
			<h2><?php echo $e($t('Time table', 'நேர அட்டவணை')); ?></h2>
			<small><?php echo $e($city . ' · ' . $t('sunrise ', 'உதயம் ') . $clock($sunrise) . ' · ' . $t('sunset ', 'அஸ்தமனம் ') . $clock($sunset)); ?></small>
			<?php foreach ($windows as $half => $list) { $span = $half === 'day' ? $sunset - $sunrise : $nextSunrise - $sunset; ?>
			<details<?php echo $half === 'day' ? ' open' : ''; ?>>
				<summary><?php echo $e($half === 'day' ? $t('Day', 'பகல்') : $t('Night', 'இரவு')); ?></summary>
				<div class="pg-bar" aria-hidden="true"><?php foreach ($list as $window) { ?><i class="is-<?php echo $window['grade']; ?>" style="flex-grow:<?php echo round(($window['end'] - $window['start']) / $span, 4); ?>"></i><?php } ?></div>
				<ul class="pg-times">
					<?php foreach ($list as $window) { if ($window['end'] - $window['start'] < 300) continue; $running = $now >= $window['start'] && $now < $window['end']; ?>
					<li class="is-<?php echo $window['grade'] . ($running ? ' is-now' : ''); ?>"><strong><?php echo $e($clock($window['start']) . ' – ' . $clock($window['end'])); ?></strong><span><?php echo $e($verdicts[$window['grade']] . ' · ' . implode(' · ', $window['names'])); ?></span></li>
					<?php } ?>
				</ul>
			</details>
			<?php } ?>
			<ul class="pg-facts">
				<?php foreach ($special as $row) { ?><li><span><?php echo $e($row[0]); ?></span><strong><?php echo $e($clock($row[1][0]) . ' – ' . $clock($row[1][1])); ?></strong></li><?php } ?>
			</ul>
		</section>

		<section class="pg-card">
			<h2><?php echo $e($t('Panchangam at sunrise', 'சூரிய உதய பஞ்சாங்கம்')); ?></h2>
			<ul class="pg-facts">
				<?php $sunStar = (int)floor((($day['panchang']['sunSign'] - 1) * 30 + $day['panchang']['sunDegree']) / (360 / 27)) + 1;
				$fromSun = ($day['star']['number'] - $sunStar + 27) % 27 + 1;
				$rows = array(
					array($t('Star', 'நட்சத்திரம்'), $starNames[$day['star']['number'] - 1] . ($day['star']['end'] < $selected->modify('+1 day')->setTime(6, 0)->getTimestamp() ? ' · ' . $clock($day['star']['end']) . $t(' ends', ' வரை') : '')),
					array($t('Tithi', 'திதி'), $tithiName($day['panchang']['tithi'])),
					array($t('Yogam', 'யோகம்'), $yogaNames[$day['panchang']['yoga'] - 1]),
					array($t('Karanam', 'கரணம்'), $karanaNames[$day['panchang']['karana']][$english ? 0 : 1]),
					array($t('Amirthathi yogam', 'அமிர்தாதி யோகம்'), $amirthaNames[$day['facts']['amirtha']] ?? $day['facts']['amirtha']),
					array($t('Netram / Jeevan', 'நேத்திரம் / ஜீவன்'), (($fromSun <= 4 || $fromSun >= 25) ? '0' : (($fromSun <= 8 || $fromSun >= 21) ? '1' : '2')) . ' / ' . (in_array($fromSun, array(1, 2, 10, 19, 27), true) ? '0' : (($fromSun >= 11 && $fromSun <= 18) ? '1' : '½'))),
					array($t('Nokku day', 'நோக்கு நாள்'), in_array($day['star']['number'], array(4, 6, 8, 12, 21, 22, 23, 24, 26), true) ? $t('Upward', 'மேல் நோக்கு') : (in_array($day['star']['number'], array(2, 3, 9, 10, 11, 16, 19, 20, 25), true) ? $t('Downward', 'கீழ் நோக்கு') : $t('Level', 'சம நோக்கு'))),
					array($t('Moon-sign house', 'சந்திர ராசியிலிருந்து'), (string)$day['moon']['house']),
					array($t('Kari Naal', 'கரி நாள்'), $day['facts']['kari'] ? $t('Yes', 'ஆம்') : $t('No', 'இல்லை')),
					array($t('Thaniya Naal', 'தனிய நாள்'), $day['facts']['thaniya'] ? $t('Yes', 'ஆம்') : $t('No', 'இல்லை'))
				);
				foreach ($rows as $row) { ?><li><span><?php echo $e($row[0]); ?></span><strong><?php echo $e($row[1]); ?></strong></li><?php } ?>
			</ul>
		</section>
	</div>

	<div data-panel="month" hidden>
		<?php $monthNames = $english
			? array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December')
			: array('ஜனவரி', 'பிப்ரவரி', 'மார்ச்', 'ஏப்ரல்', 'மே', 'ஜூன்', 'ஜூலை', 'ஆகஸ்ட்', 'செப்டம்பர்', 'அக்டோபர்', 'நவம்பர்', 'டிசம்பர்');
		for ($month = $today->modify('first day of this month'); $month <= $lastShown; $month = $month->modify('first day of next month')) { ?>
		<section class="pg-card">
			<h2><?php echo $e($monthNames[(int)$month->format('n') - 1] . ' ' . $month->format('Y')); ?></h2>
			<small><?php echo $e($t('Tap a day for its times.', 'நேரங்களைப் பார்க்க ஒரு நாளைத் தொடவும்.')); ?></small>
			<div class="pg-grid">
				<?php foreach ($weekdays as $name) { ?><b><?php echo $e(mb_substr($name, 0, 2)); ?></b><?php } ?>
				<?php for ($i = 0; $i < (int)$month->format('w'); $i++) echo '<span></span>'; ?>
				<?php for ($date = $month; $date->format('n') === $month->format('n'); $date = $date->modify('+1 day')) {
					if ($date < $today) { ?>
				<span class="pg-past"><strong><?php echo $date->format('j'); ?></strong></span>
				<?php continue; }
					$item = $monthDays[$date->format('Y-m-d')];
					$grade = $item['rating']['grade']; ?>
				<a class="is-<?php echo $grade . ($date == $selected ? ' is-picked' : ''); ?>" href="<?php echo $e($link($date->format('Y-m-d'))); ?>" aria-label="<?php echo $e($date->format('d-M') . ' ' . $verdicts[$grade]); ?>"><strong><?php echo $date->format('j'); ?></strong><span><?php echo $grade === 'good' ? '✓' : ($grade === 'mixed' ? '–' : '✕'); ?></span></a>
				<?php } ?>
			</div>
		</section>
		<?php } ?>
		<?php $top = array_filter($days, function ($item) { return $item['rating']['grade'] === 'good'; });
		usort($top, function ($left, $right) { return $right['rating']['score'] <=> $left['rating']['score'] ?: $left['date'] <=> $right['date']; });
		$top = array_slice($top, 0, 5);
		$avoidDays = array_filter($days, function ($item) { return $item['facts']['chandrashtama'] || $item['facts']['kari'] || $item['facts']['thaniya']; }); ?>
		<?php foreach (array(array($t('Best days in the next 30 days', 'அடுத்த 30 நாட்களில் சிறந்த நாட்கள்'), $top), array($t('Days to avoid in the next 30 days', 'அடுத்த 30 நாட்களில் தவிர்க்க வேண்டிய நாட்கள்'), $avoidDays)) as $group) { if (!$group[1]) continue; ?>
		<section class="pg-card">
			<h2><?php echo $e($group[0]); ?></h2>
			<ul class="pg-days">
				<?php foreach ($group[1] as $item) { ?>
				<li class="is-<?php echo $item['rating']['grade']; ?>">
					<a class="pg-date" href="<?php echo $e($link($item['date']->format('Y-m-d'))); ?>"><strong><?php echo $item['date']->format('d'); ?></strong><span><?php echo $e($monthShort($item['date'])); ?></span><span><?php echo $item['date']->format('Y'); ?></span></a>
					<div class="pg-day"><strong><?php echo $e($weekdays[(int)$item['date']->format('w')] . ' · ' . $starNames[$item['star']['number'] - 1]); ?></strong><ul class="pg-chips"><?php $chips($item['rating']['reasons']); ?></ul></div>
				</li>
				<?php } ?>
			</ul>
		</section>
		<?php } ?>
		<?php if ($chandrashtama) { ?>
		<section class="pg-card">
			<h2><?php echo $e($t('Your next Chandrashtama', 'அடுத்த சந்திராஷ்டமம்')); ?></h2>
			<ul class="pg-times">
				<?php foreach ($chandrashtama as $period) { ?>
				<li class="is-care"><strong><?php echo $e($period['start'] <= $now ? $t('Running now', 'இப்போது நடக்கிறது') : $when($period['start'])); ?></strong><span><?php echo $e($t('to ', '') . $when($period['end']) . $t('', ' வரை')); ?></span></li>
				<?php } ?>
			</ul>
		</section>
		<?php } ?>
	</div>

	<div data-panel="find" hidden>
		<form class="pg-card pg-find" method="get" action="personal_guide.php">
			<?php if ($chartId) { ?><input type="hidden" name="chart" value="<?php echo (int)$chartId; ?>"><?php } else { ?><input type="hidden" name="star" value="<?php echo (int)$birth['star']; ?>"><input type="hidden" name="pada" value="<?php echo (int)$birth['pada']; ?>"><?php } ?>
			<h2><?php echo $e($t('Find a good day for…', 'நல்ல நாள் தேடுங்கள்')); ?></h2>
			<?php $optional = $t(' (optional)', ' (விருப்பம்)');
			$anyone = $t('Also suit', 'இவருக்கும் பொருந்த') . $optional;
			// the second person is named by the event: a couple already married at Seemantham, not yet at a wedding
			$partnerLabel = function ($key) use ($mySex, $optional, $anyone, $t) {
				$names = $key === 'seemantham'
					? array('ஆண்' => $t('Wife', 'மனைவி'), 'பெண்' => $t('Husband', 'கணவர்'))
					: array('ஆண்' => $t('Bride', 'மணமகள்'), 'பெண்' => $t('Groom', 'மணமகன்'));
				return isset($names[$mySex]) ? $names[$mySex] . $optional : $anyone;
			};
			$shownKey = $findKey !== '' ? $findKey : array_key_first($activities);
			$paired = !empty($activities[$shownKey]['couple']); ?>
			<label for="pgFind"><?php echo $e($t('Activity', 'நிகழ்ச்சி')); ?></label>
			<select id="pgFind" name="find">
				<?php $groups = array('wedding' => $t('Wedding', 'திருமணம்'), 'child' => $t('Child and family', 'குழந்தை, குடும்பம்'), 'home' => $t('Home and land', 'வீடு, நிலம்'), 'work' => $t('Work, purchases and travel', 'தொழில், வாங்குதல், பயணம்'));
				$hints = array('child' => $t('Choose the child\'s chart or star at the top.', 'மேலே குழந்தையின் ஜாதகம் அல்லது நட்சத்திரத்தைத் தேர்ந்தெடுக்கவும்.'), 'mother' => $t('Choose the mother\'s chart at the top.', 'மேலே தாயின் ஜாதகத்தைத் தேர்ந்தெடுக்கவும்.'));
				foreach ($groups as $group => $groupName) { ?>
				<optgroup label="<?php echo $e($groupName); ?>">
					<?php foreach ($activities as $key => $item) { if ($item['group'] !== $group) continue; ?><option value="<?php echo $key; ?>"<?php echo $key === $findKey ? ' selected' : ''; ?><?php echo empty($item['couple']) ? '' : ' data-couple="1" data-partner="' . $e($partnerLabel($key)) . '"'; ?> data-hint="<?php echo $e($hints[$item['who'] ?? ''] ?? ''); ?>"><?php echo $e($item[$english ? 'en' : 'ta']); ?></option><?php } ?>
				</optgroup>
				<?php } ?>
			</select>
			<?php $first = $activities[$findKey !== '' ? $findKey : array_key_first($activities)]; ?>
			<small id="pgHint"><?php echo $e($hints[$first['who'] ?? ''] ?? ''); ?></small>
			<?php if (count($charts) > ($chartId ? 1 : 0)) { ?>
			<div id="pgPartner"<?php echo $paired ? '' : ' hidden'; ?>>
			<label for="pgWith"><?php echo $e($partnerLabel($shownKey)); ?></label>
			<select id="pgWith" name="with" data-chart-picker>
				<option value=""><?php echo $e($t('Only me', 'எனக்கு மட்டும்')); ?></option>
				<?php foreach ($charts as $id => $chart) { if ($id === $chartId || !pg_partner_allowed(array('couple' => true), $mySex, $chart['sex'] ?? '')) continue; ?><option value="<?php echo (int)$id; ?>" data-sub="<?php echo $e(implode(' · ', array_filter(array($chart['date'] === '' ? '' : date('d-M-Y', strtotime($chart['date'])), $chart['time'] === '' ? '' : date('g:i A', strtotime($chart['time'])), explode('|', $chart['place'])[0])))); ?>"<?php echo $id === $partnerId ? ' selected' : ''; ?>><?php echo $e($chart['name']); ?></option><?php } ?>
			</select>
			</div>
			<?php } ?>
			<label for="pgDays"><?php echo $e($t('Within', 'எத்தனை நாட்களுக்குள்')); ?></label>
			<select id="pgDays" name="days">
				<?php foreach (array(30, 90, 180) as $count) { ?><option value="<?php echo $count; ?>"<?php echo $count === $findDays ? ' selected' : ''; ?>><?php echo $e($t($count . ' days', $count . ' நாட்கள்')); ?></option><?php } ?>
			</select>
			<button type="submit"><?php echo $e($t('Search', 'தேடு')); ?></button>
		</form>

		<?php if ($findKey !== '') { ?>
		<section class="pg-card" id="pgResults">
			<h2><?php echo $e($activities[$findKey][$english ? 'en' : 'ta'] . ' · ' . $t(count($found) . ' day(s) found', count($found) . ' நாட்கள்')); ?></h2>
			<small><?php echo $e($found ? $t('Best first' . (count($found) > 15 ? ', top 15 shown' : '') . '.', 'சிறந்தவை முதலில்' . (count($found) > 15 ? ', முதல் 15' : '') . '.') : $t('No day passes every check. Try a longer period.', 'எல்லா விதிகளுக்கும் பொருந்தும் நாள் இல்லை. கூடுதல் நாட்களில் தேடவும்.')); ?></small>
			<ul class="pg-days">
				<?php foreach (array_slice($found, 0, 15) as $item) { $near = (int)$today->diff($item['date'])->days <= 29; ?>
				<li class="is-good">
					<<?php echo $near ? 'a href="' . $e($link($item['date']->format('Y-m-d'))) . '"' : 'span'; ?> class="pg-date"><strong><?php echo $item['date']->format('d'); ?></strong><span><?php echo $e($monthShort($item['date'])); ?></span><span><?php echo $item['date']->format('Y'); ?></span></<?php echo $near ? 'a' : 'span'; ?>>
					<div class="pg-day">
						<strong><?php echo $e($weekdays[(int)$item['date']->format('w')] . ' · ' . $item['tamil']['tamil_month'][$english ? 'en' : 'ta'] . ' ' . $item['tamil']['tamil_day']); ?></strong>
						<span><?php echo $e($starNames[$item['star'] - 1] . ' · ' . $tithiName($item['tithi'])); ?></span>
						<?php foreach ($item['slots'] as $slot) { ?><b class="pg-slot"><?php echo $e($clock($slot['start']) . ' – ' . $clock($slot['end'])); ?></b><?php } ?>
						<ul class="pg-chips"><?php foreach ($item['pluses'] as $plus) { ?><li class="is-good">▲ <?php echo $e($plus); ?></li><?php } ?></ul>
					</div>
				</li>
				<?php } ?>
			</ul>
		</section>
		<?php if ($skipped) { arsort($skipped);
			$whys = array('star' => $t('star not suited to this activity', 'இந்நிகழ்ச்சிக்கு உகந்த நட்சத்திரம் இல்லை'), 'weekday' => $t('weekday', 'கிழமை'), 'tithi' => $t('tithi', 'திதி'), 'yoga' => $t('yogam or karanam', 'யோகம் / கரணம்'),
				'chandrashtama' => $t('Chandrashtama', 'சந்திராஷ்டமம்'), 'tara' => $t('Tara Bala', 'தாராபலம்'), 'month' => $t('Tamil month', 'தமிழ் மாதம்'), 'kari' => $t('Kari or Thaniya Naal', 'கரி / தனிய நாள்'),
				'amirtha' => $t('Marana yogam', 'மரண யோகம்'), 'time' => $t('no good time', 'நல்ல நேரம் இல்லை')); ?>
		<details class="pg-card">
			<summary><?php echo $e($t('Why other days were left out', 'மற்ற நாட்கள் ஏன் இல்லை')); ?></summary>
			<ul class="pg-facts"><?php foreach ($skipped as $why => $count) { ?><li><span><?php echo $e($whys[$why]); ?></span><strong><?php echo (int)$count; ?></strong></li><?php } ?></ul>
		</details>
		<?php } ?>
		<p class="pg-note"><?php echo $e($t('Not checked: lagnam, Guru and Sukra combustion, and adhika months. Confirm a muhurtham with your astrologer.', 'லக்னம், குரு/சுக்ர அஸ்தமனம், அதிக மாதம் பார்க்கப்படவில்லை. முகூர்த்தத்தை உங்கள் ஜோதிடரிடம் உறுதி செய்யவும்.')); ?></p>
		<?php } ?>
	</div>

	<div data-panel="me" hidden>
		<section class="pg-card">
			<h2><?php echo $e($t('Birth details', 'பிறப்பு விவரங்கள்')); ?></h2>
			<ul class="pg-facts">
				<?php $rows = array(
					array($t('Birth star', 'ஜென்ம நட்சத்திரம்'), $starNames[$birth['star'] - 1] . ' ' . $birth['pada']),
					array($t('Moon sign', 'சந்திர ராசி'), $rasiNames[$birth['rasi'] - 1] . ' · ' . $planet(PG_SIGN_LORDS[$birth['rasi'] - 1])),
					array($t('Star lord', 'நட்சத்திர அதிபதி'), $planet(pg_star_lord($birth['star']))));
				if ($bird) $rows[] = array($t('Birth bird', 'பிறப்புப் பட்சி'), $config['birdLabels'][$bird][$english ? 'en' : 'ta']);
				if ($chartData) {
					if ($chartData['lagna']) $rows[] = array($t('Lagnam', 'லக்னம்'), $rasiNames[$chartData['lagna'] - 1] . ' · ' . $planet(PG_SIGN_LORDS[$chartData['lagna'] - 1]));
					$rows[] = array($t('Birth tithi', 'பிறந்த திதி'), $tithiName($chartData['panchang']['tithi']));
					$rows[] = array($t('Birth yogam', 'பிறந்த யோகம்'), $yogaNames[$chartData['panchang']['yoga'] - 1]);
					$rows[] = array($t('Birth karanam', 'பிறந்த கரணம்'), $karanaNames[$chartData['panchang']['karana']][$english ? 0 : 1]);
					foreach (array('yogi' => $t('Yogi', 'யோகி'), 'avayogi' => $t('Avayogi', 'அவயோகி')) as $key => $label) {
						$rows[] = array($label, $starNames[$chartData['yogi'][$key] - 1] . ' · ' . $planet(pg_star_lord($chartData['yogi'][$key])));
					}
					$rows[] = array($t('Thithi Soonyam', 'திதி சூன்யம்'), $chartData['soonyam'] ? implode(', ', array_map(function ($sign) use ($rasiNames) { return $rasiNames[$sign - 1]; }, $chartData['soonyam'])) : $t('None', 'இல்லை'));
					$rows[] = array($t('Vainasika star', 'வைநாசிக நட்சத்திரம்'), $starNames[($birth['star'] + 20) % 27]);
					if ($chartData['mudakku'] !== false) $rows[] = array($t('Mudakku star', 'முடக்கு நட்சத்திரம்'), $starNames[$chartData['mudakku']]);
				}
				foreach ($rows as $row) { ?><li><span><?php echo $e($row[0]); ?></span><strong><?php echo $e($row[1]); ?></strong></li><?php } ?>
			</ul>
			<?php if (!$chartData) { ?><small><?php echo $e($t('Choose a saved chart to see lagnam, dasa, Yogi and planet strength.', 'லக்னம், தசா, யோகி, கிரக பலம் பார்க்க சேமித்த ஜாதகத்தைத் தேர்ந்தெடுக்கவும்.')); ?></small><?php } ?>
		</section>

		<?php if ($chartData) { ?>
		<section class="pg-card">
			<h2><?php echo $e($t('Running dasa', 'நடப்பு தசா')); ?></h2>
			<ul class="pg-facts">
				<?php foreach ($chartData['dasa'] as $level => $period) { ?>
				<li><span><?php echo $e(array($t('Dasa', 'தசை'), $t('Bukthi', 'புக்தி'), $t('Antharam', 'அந்தரம்'))[$level]); ?></span><strong><?php echo $e($planet($period['lord'])); ?><small><?php echo $e($dmy($period['start']) . ' – ' . $dmy($period['end'])); ?></small></strong></li>
				<?php } ?>
			</ul>
		</section>
		<?php } ?>

		<section class="pg-card">
			<h2><?php echo $e($t('Major transits from your Moon sign', 'சந்திர ராசிப்படி கோசாரம்')); ?></h2>
			<ul class="pg-times">
				<?php foreach ($transits as $transit) { ?>
				<li class="is-<?php echo $transit['good'] ? 'good' : ($transit['note'] ? 'care' : 'mixed'); ?>"><strong><?php echo $e($planet($transit['planet']) . ' · ' . $rasiNames[$transit['sign'] - 1]); ?></strong><span><?php echo $e($t('house ' . $transit['house'], $transit['house'] . 'ஆம் இடம்') . ($transit['note'] ? ' · ' . $transit['note'] : '')); ?></span></li>
				<?php } ?>
			</ul>
		</section>

		<?php if ($chartData) { ?>
		<section class="pg-card">
			<h2><?php echo $e($t('Planets at birth', 'பிறப்பு கிரக நிலை')); ?></h2>
			<small><?php echo $e($chartData['strength'] ? $t('Strength is Shadbala against the required amount.', 'பலம்: தேவையான ஷட்பலத்துடன் ஒப்பீடு.') : ''); ?></small>
			<ul class="pg-times">
				<?php $strengthIndex = array('sun' => 0, 'moon' => 1, 'mars' => 2, 'mercury' => 3, 'jupiter' => 4, 'venus' => 5, 'saturn' => 6);
				foreach ($chartData['planets'] as $name => $position) {
					$sign = (int)floor($position['lon'] / 30) + 1;
					$ratio = isset($strengthIndex[$name], $chartData['strength'][$strengthIndex[$name]]) ? $chartData['strength'][$strengthIndex[$name]]['ratio'] : null;
					$house = $chartData['lagna'] ? ($sign - $chartData['lagna'] + 12) % 12 + 1 : null; ?>
				<li class="<?php echo $ratio === null ? '' : ($ratio >= 1 ? 'is-good' : ($ratio >= 0.85 ? 'is-mixed' : 'is-care')); ?>"><strong><?php echo $e($planet($name) . ($position['retro'] ? ' (R)' : '')); ?></strong><span><?php echo $e($rasiNames[$sign - 1] . ($house ? ' · ' . $t('house ' . $house, $house . 'ஆம் பாவம்') : '') . ($ratio === null ? '' : ' · ' . round($ratio * 100) . '%')); ?></span></li>
				<?php } ?>
			</ul>
		</section>
		<?php } ?>

		<nav class="pg-card pg-links" aria-label="<?php echo $e($t('More for you', 'மேலும்')); ?>">
			<?php $visible = appVisibleModules($_SESSION['user_type']);
			$modules = getApplicationFavoriteModules($language);
			foreach (array('pancha_pakshi', 'tara', 'panchang', 'hora') as $id) {
				if (!in_array($id, $visible, true)) continue; ?>
			<a href="<?php echo $e($modules[$id]['href']); ?>"><i class="fa <?php echo $e($modules[$id]['icon']); ?>" aria-hidden="true"></i> <?php echo $e($modules[$id]['label']); ?></a>
			<?php } ?>
		</nav>
	</div>
	<p class="pg-note"><?php echo $e($t('Ratings weigh traditional panchangam rules against your birth details. They are general guidance, not a full horoscope reading.', 'பாரம்பரிய பஞ்சாங்க விதிகளை உங்கள் பிறப்பு விவரங்களுடன் ஒப்பிட்ட மதிப்பீடு. பொதுவான வழிகாட்டல் மட்டுமே; முழு ஜாதகப் பலன் அல்ல.')); ?></p>
	<script src="js/pdf-loader.js?v=5"></script>
	<script src="js/chart-picker.js?v=<?php echo filemtime(__DIR__ . '/js/chart-picker.js'); ?>"></script>
	<script>
	(function () {
		// each search, chart change or picked date reloads the page and takes a few seconds
		var busy = function () { if (window.PdfLoader) window.PdfLoader.show(); };
		// coming back with the Back button must not bring the loader with it
		window.addEventListener('pageshow', function (event) { if (event.persisted && window.PdfLoader) window.PdfLoader.reset(); });
		var search = document.querySelector('.pg-find');
		if (search) search.addEventListener('submit', busy);
		var picker = document.getElementById('pgChart');
		if (picker) picker.addEventListener('change', function () { if (picker.value) busy(); });
		document.querySelectorAll('a[href^="personal_guide.php?"]').forEach(function (link) { link.addEventListener('click', busy); });
		var tabs = document.querySelectorAll('[data-tab]');
		function show(name) {
			tabs.forEach(function (tab) { tab.setAttribute('aria-selected', String(tab.dataset.tab === name)); });
			document.querySelectorAll('[data-panel]').forEach(function (panel) { panel.hidden = panel.dataset.panel !== name; });
		}
		tabs.forEach(function (tab) { tab.addEventListener('click', function () { show(tab.dataset.tab); window.scrollTo(0, 0); }); });
		var events = document.getElementById('pgFind'), hint = document.getElementById('pgHint');
		if (events && hint) events.addEventListener('change', function () { hint.textContent = events.options[events.selectedIndex].dataset.hint; });
		// only couple events ask for a second person; a disabled list is left out of the search
		var activity = document.getElementById('pgFind'), partner = document.getElementById('pgPartner'), other = document.getElementById('pgWith');
		if (activity && partner && other) {
			var narrow = function () {
				var couple = activity.options[activity.selectedIndex].hasAttribute('data-couple');
				partner.hidden = !couple;
				if (couple) partner.querySelector('label').textContent = activity.options[activity.selectedIndex].dataset.partner;
				other.disabled = !couple;
			};
			activity.addEventListener('change', narrow);
			narrow();
		}
		if (/^#(month|find|me)$/.test(location.hash)) show(location.hash.slice(1));
		else if (/[?&]find=/.test(location.search)) show('find');
	})();
	</script>
	<?php } ?>
</main>
</body>
</html>
