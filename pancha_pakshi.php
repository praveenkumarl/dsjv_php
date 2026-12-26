<?php
ob_start();
require_once __DIR__ . '/lib.php';
ob_end_clean();
require_once __DIR__ . '/includes/pancha_pakshi_service.php';

function pp_page_city_coordinates($place, $timezone)
{
	if (trim($place) === '' || trim($timezone) === '') {
		return null;
	}

	$conn = null;
	try {
		ob_start();
		$conn = dbConnect('');
		$dbMessage = ob_get_clean();
		if (!($conn instanceof mysqli)) {
			error_log('Pancha Pakshi location lookup could not connect to the database: ' . trim($dbMessage));
			return null;
		}
		$stmt = $conn->prepare('SELECT Latitude, Longitude FROM world_cities WHERE Place = ? AND TZ = ? LIMIT 1');
		$stmt->bind_param('ss', $place, $timezone);
		$stmt->execute();
		$stmt->bind_result($latitude, $longitude);
		$found = $stmt->fetch();
		$stmt->close();
		dbDisconnect($conn);
		return $found ? array('latitude' => (float)$latitude, 'longitude' => (float)$longitude) : null;
	} catch (mysqli_sql_exception $exception) {
		if ($conn instanceof mysqli) {
			dbDisconnect($conn);
		}
		error_log('Pancha Pakshi location lookup failed: ' . $exception->getMessage());
		return null;
	}
}

function pp_page_parts($value)
{
	$parts = explode('|', (string)$value);
	return array(trim($parts[0]), isset($parts[1]) ? trim($parts[1]) : '');
}

function pp_load_saved_birth_charts($phone, &$unavailable)
{
	$unavailable = false;
	$phone = trim((string)$phone);
	if ($phone === '') {
		$unavailable = true;
		error_log('Pancha Pakshi saved birth charts could not be loaded because the user phone is unavailable.');
		return array();
	}

	$dbOutput = '';
	ob_start();
	$conn = dbConnect('');
	$dbOutput = ob_get_clean();
	if (!($conn instanceof mysqli)) {
		$unavailable = true;
		error_log('Pancha Pakshi saved birth chart lookup could not connect to the database: ' . trim($dbOutput));
		return array();
	}

	$stmt = null;
	try {
		$stmt = $conn->prepare('SELECT rowid, name, place, birth_date, birth_time FROM birth_chart WHERE phone = ? ORDER BY rowid DESC');
		$stmt->bind_param('s', $phone);
		$stmt->execute();
		$stmt->bind_result($rowid, $name, $place, $birthDate, $birthTime);
		$charts = array();
		while ($stmt->fetch()) {
			$charts[] = array(
				'rowid' => (int)$rowid,
				'name' => (string)$name,
				'place' => (string)$place,
				'birth_date' => (string)$birthDate,
				'birth_time' => (string)$birthTime
			);
		}
		$stmt->close();
		dbDisconnect($conn);
		return $charts;
	} catch (mysqli_sql_exception $exception) {
		if ($stmt instanceof mysqli_stmt) {
			$stmt->close();
		}
		dbDisconnect($conn);
		$unavailable = true;
		error_log('Pancha Pakshi saved birth chart lookup failed: ' . $exception->getMessage());
		return array();
	}
}

/**
 * The birth details the user pinned as default. Kept in a cookie on this device and tied to the
 * signed-in account, so another user of the same device never sees them.
 */
function pp_read_default_birth($account)
{
	$saved = isset($_COOKIE['pp_default_birth']) ? json_decode((string)$_COOKIE['pp_default_birth'], true) : null;
	if (!is_array($saved) || ($saved['account'] ?? '') !== $account) {
		return null;
	}
	foreach (array('date', 'time', 'place', 'timezone', 'name', 'rowid') as $key) {
		if (!isset($saved[$key]) || !is_string($saved[$key]) || strlen($saved[$key]) > 200) {
			return null;
		}
	}
	$validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $saved['date']);
	$validTime = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $saved['time']);
	return $validDate && $validTime && in_array($saved['timezone'], timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)
		? $saved
		: null;
}

function pp_write_default_birth($saved)
{
	setcookie('pp_default_birth', $saved === null ? '' : json_encode($saved, JSON_UNESCAPED_UNICODE), array(
		'expires' => $saved === null ? time() - 3600 : time() + 86400 * 365,
		'path' => '/',
		'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
		'httponly' => true,
		'samesite' => 'Lax'
	));
}

$language = isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english' ? 'en' : 'ta';
$isEnglish = $language === 'en';
$text = array(
	'title' => $isEnglish ? 'Pancha Pakshi' : 'பஞ்ச பட்சி',
	'intro' => $isEnglish ? 'Read this moment through the five-bird timing tradition.' : 'ஐந்து பட்சிகளின் காலக் கணிப்பில் இந்த நேரத்தை அறியுங்கள்.',
	'location' => $isEnglish ? 'Location' : 'இடம்',
	'home' => $isEnglish ? 'Home' : 'முகப்பு',
	'brand' => 'PANCHA PAKSHI',
	'calculationDetails' => $isEnglish ? 'Calculation details' : 'கணிப்பு விவரங்கள்',
	'screenNow' => $isEnglish ? 'Now' : 'இப்போது',
	'screenDay' => $isEnglish ? 'Today' : 'இன்று',
	'screenBirds' => $isEnglish ? 'Birds' : 'பட்சி',
	'screenActivities' => $isEnglish ? 'Activities' : 'தொழில்',
	'noCalculationYet' => $isEnglish ? 'Your timing will appear here after you calculate.' : 'கணித்த பிறகு உங்கள் நேரம் இங்கே தோன்றும்.',
	'calculateToSeeTimeline' => $isEnglish ? 'Calculate a moment to see its day and night timeline.' : 'பகல் மற்றும் இரவு நேர வரிசையைப் பார்க்க ஒரு நேரத்தைக் கணிக்கவும்.',
	'currentYamaSequence' => $isEnglish ? 'This yama’s activity sequence' : 'இந்த யாமத்தின் செயல் வரிசை',
	'mainStrength' => $isEnglish ? 'Main strength' : 'முதன்மை வலிமை',
	'subStrength' => $isEnglish ? 'Sub-activity strength' : 'உட்செயல் வலிமை',
	'birdScreenTitle' => $isEnglish ? 'My bird' : 'என் பட்சி',
	'chooseBirthBird' => $isEnglish ? 'Choose your birth bird' : 'உங்கள் பிறந்த பட்சியைத் தேர்ந்தெடுக்கவும்',
	'selectBirthBird' => $isEnglish ? 'Choose a bird for manual calculation' : 'கைமுறை கணிப்புக்கு ஒரு பட்சியைத் தேர்ந்தெடுக்கவும்',
	'calculatedBirthBird' => $isEnglish ? 'Birth details' : 'பிறந்த விவரங்கள்',
	'manualBirdSource' => $isEnglish ? 'Manual selection' : 'கைமுறைத் தேர்வு',
	'relationHint' => $isEnglish ? 'Friend and enemy relationships are mutual.' : 'நட்பும் பகையும் இருவழி உறவு: ஒரு பட்சி மற்றொன்றுக்குப் பகை என்றால், அதுவும் அதற்குப் பகை.',
	'useBirdAndCalculate' => $isEnglish ? 'Use this bird and calculate' : 'இந்தப் பட்சியுடன் கணிக்கவும்',
	'birdLetters' => $isEnglish ? 'Birth-letter groups' : 'பிறப்பு எழுத்துக் குழுக்கள்',
	'waxingLetter' => $isEnglish ? 'Waxing birth letter' : 'வளர்பிறை அட்சரம்',
	'waningLetter' => $isEnglish ? 'Waning birth letter' : 'தேய்பிறை அட்சரம்',
	'pakshaRelations' => $isEnglish ? 'Friends and enemies' : 'நட்பும் பகையும்',
	'activityScreenIntro' => $isEnglish ? 'Activity strength and sub-activity lengths used by the calculation.' : 'கணிப்பில் பயன்படுத்தப்படும் செயல் வலிமை மற்றும் உட்செயல் நேர அளவுகள்.',
	'durationTableTitle' => $isEnglish ? 'Sub-activity lengths per yama (minutes)' : 'ஒரு யாமத்திற்கான உட்செயல் நேரம் (நிமிடங்கள்)',
	'durationTableNote' => $isEnglish ? 'The five durations in each row total 144 minutes.' : 'ஒவ்வொரு வரியிலும் உள்ள ஐந்து நேரங்களின் கூட்டுத்தொகை 144 நிமிடங்கள்.',
	'dayNightSwitch' => $isEnglish ? 'Day or night' : 'பகல் அல்லது இரவு',
	'periodSummary' => $isEnglish ? 'Local period and bird rulership' : 'உள்ளூர் காலமும் பட்சி ஆதிக்கமும்',
	'selectedBird' => $isEnglish ? 'Selected bird' : 'தேர்ந்தெடுத்த பட்சி',
	'activityOrder' => $isEnglish ? 'Strength is highest for ruling and lowest for dying.' : 'அரசு செயலுக்கு வலிமை அதிகம்; சாவு செயலுக்கு குறைவு.',
	'birdInitials' => $isEnglish
		? array('VALLURU' => 'V', 'ANDHAI' => 'O', 'KAAGAM' => 'C', 'KOZHI' => 'K', 'MAYIL' => 'P')
		: array('VALLURU' => 'வ', 'ANDHAI' => 'ஆ', 'KAAGAM' => 'கா', 'KOZHI' => 'கோ', 'MAYIL' => 'ம'),
	'birthDetails' => $isEnglish ? 'Birth details' : 'பிறந்த விவரங்கள்',
	'birthDate' => $isEnglish ? 'Birth date' : 'பிறந்த தேதி',
	'birthTime' => $isEnglish ? 'Birth time' : 'பிறந்த நேரம்',
	'birthPlace' => $isEnglish ? 'Birth place and time zone' : 'பிறந்த இடம் மற்றும் நேர மண்டலம்',
	'birthMethod' => $isEnglish ? 'Birth bird source' : 'பிறந்த பட்சியைத் தேர்வு செய்யும் முறை',
	'savedBirthChart' => $isEnglish ? 'Saved birth chart' : 'சேமித்த பிறப்பு ஜாதகம்',
	'chooseSavedBirthChart' => $isEnglish ? 'Choose a saved birth chart' : 'சேமித்த பிறப்பு ஜாதகத்தைத் தேர்ந்தெடுக்கவும்',
	'noSavedBirthCharts' => $isEnglish ? 'No saved birth charts found. Enter the birth details below.' : 'சேமித்த பிறப்பு ஜாதகம் இல்லை. கீழே பிறந்த விவரங்களை உள்ளிடவும்.',
	'savedBirthChartsUnavailable' => $isEnglish ? 'Saved birth charts could not be loaded. Enter the birth details below.' : 'சேமித்த பிறப்பு ஜாதகங்களைப் பெற முடியவில்லை. கீழே பிறந்த விவரங்களை உள்ளிடவும்.',
	'fromDetails' => $isEnglish ? 'Calculate from birth details' : 'பிறந்த விவரங்களிலிருந்து கணக்கிடு',
	'manual' => $isEnglish ? 'Choose the bird manually' : 'பட்சியைத் தேர்ந்தெடு',
	'birthBird' => $isEnglish ? 'Birth bird' : 'பிறந்த பட்சி',
	'moment' => $isEnglish ? 'Moment to evaluate' : 'கணிக்க வேண்டிய நேரம்',
	'calculate' => $isEnglish ? 'Show the timing' : 'நேரக் கணிப்பைக் காட்டு',
	'calculating' => $isEnglish ? 'Calculating the timing…' : 'நேரக் கணிப்பு கணக்கிடப்படுகிறது…',
	'refreshNow' => $isEnglish ? 'Refresh to current time' : 'தற்போதைய நேரத்திற்கு புதுப்பி',
	'currentTimeUnavailable' => $isEnglish ? 'Could not get the current time for this location.' : 'இந்த இடத்திற்கான தற்போதைய நேரத்தைப் பெற முடியவில்லை.',
	'settings' => $isEnglish ? 'Calculation settings' : 'கணிப்பு அமைப்புகள்',
	'timeMode' => $isEnglish ? 'Day and night boundary' : 'பகல் / இரவு கணக்கீடு',
	'sunrise' => $isEnglish ? 'Local sunrise and sunset' : 'உள்ளூர் சூரிய உதயம் / மறைவு',
	'fixed' => $isEnglish ? 'Fixed 06:00–18:00' : 'நிலையான 06:00–18:00',
	'pakshaAt' => $isEnglish ? 'Paksha reference' : 'பட்சக் கணிப்பு நேரம்',
	'atSunrise' => $isEnglish ? 'At Vedic-day sunrise' : 'வேத நாளின் சூரிய உதயத்தில்',
	'atMoment' => $isEnglish ? 'At the selected moment' : 'தேர்ந்தெடுத்த நேரத்தில்',
	'durationProfile' => $isEnglish ? 'Sub-activity table' : 'உட்செயல் அட்டவணை',
	'printed' => $isEnglish ? 'Printed tables' : 'அச்சிடப்பட்ட அட்டவணை',
	'notes' => $isEnglish ? 'Notes and Excel variant' : 'குறிப்புகள் / Excel மாற்று',
	'saveSettings' => $isEnglish ? 'Save settings' : 'அமைப்புகளைச் சேமி',
	'ready' => $isEnglish ? 'Choose a location and birth bird, then calculate.' : 'இடத்தையும் பிறந்த பட்சியையும் தேர்ந்தெடுத்து கணக்கிடுங்கள்.',
	'searchPlace' => $isEnglish ? 'Type at least 3 letters and choose a city.' : 'குறைந்தது 3 எழுத்துகளைத் தட்டச்சு செய்து நகரத்தைத் தேர்ந்தெடுக்கவும்.',
	'now' => $isEnglish ? 'Current activity' : 'தற்போதைய செயல்',
	'day' => $isEnglish ? 'Day' : 'பகல்',
	'night' => $isEnglish ? 'Night' : 'இரவு',
	'rulingBird' => $isEnglish ? 'Ruling bird' : 'அதிகாரப் பட்சி',
	'dyingBird' => $isEnglish ? 'Dying bird' : 'படுபட்சி',
	'mainActivity' => $isEnglish ? 'Main activity' : 'முக்கியச் செயல்',
	'subActivity' => $isEnglish ? 'Sub-activity' : 'உட்செயல்',
	'strength' => $isEnglish ? 'Strength' : 'வலிமை',
	'friend' => $isEnglish ? 'Friend' : 'நண்பர்',
	'enemy' => $isEnglish ? 'Enemy' : 'பகைவர்',
	'self' => $isEnglish ? 'Same bird' : 'அதே பட்சி',
	'neutral' => $isEnglish ? 'Neutral' : 'நடுநிலை',
	'waxing' => $isEnglish ? 'Waxing' : 'வளர்பிறை',
	'waning' => $isEnglish ? 'Waning' : 'தேய்பிறை',
	'weekdayNames' => $isEnglish
		? array('SUN' => 'Sunday', 'MON' => 'Monday', 'TUE' => 'Tuesday', 'WED' => 'Wednesday', 'THU' => 'Thursday', 'FRI' => 'Friday', 'SAT' => 'Saturday')
		: array('SUN' => 'ஞாயிறு', 'MON' => 'திங்கள்', 'TUE' => 'செவ்வாய்', 'WED' => 'புதன்', 'THU' => 'வியாழன்', 'FRI' => 'வெள்ளி', 'SAT' => 'சனி'),
	'hours' => $isEnglish ? 'h' : 'மணி',
	'minutes' => $isEnglish ? 'm' : 'நிமி',
	'yama' => $isEnglish ? 'Yama' : 'யாமம்',
	'subTimeline' => $isEnglish ? 'Sub-activity sequence' : 'உட்செயல் நேர வரிசை',
	'remaining' => $isEnglish ? 'remaining' : 'மீதம்',
	'noLocation' => $isEnglish ? 'Select a city from the suggestions before calculating.' : 'கணக்கிடுவதற்கு முன் பரிந்துரைகளிலிருந்து நகரத்தைத் தேர்ந்தெடுக்கவும்.',
	'noBirthDetails' => $isEnglish ? 'Enter birth date, time and time zone, or switch to manual bird selection.' : 'பிறந்த தேதி, நேரம், நேர மண்டலத்தை உள்ளிடவும் அல்லது பட்சியைத் தேர்ந்தெடுக்கும் முறைக்கு மாறவும்.',
	'locationUnavailable' => $isEnglish ? 'Location coordinates could not be loaded. Choose another suggested city and try again.' : 'இடத்தின் ஆயத்தொலைவுகளைப் பெற முடியவில்லை. பரிந்துரைகளிலிருந்து வேறு நகரத்தைத் தேர்ந்தெடுத்து மீண்டும் முயற்சிக்கவும்.',
	'sunriseSource' => $isEnglish ? 'Times use local sunrise and sunset.' : 'நேரங்கள் உள்ளூர் சூரிய உதயம் மற்றும் மறைவை அடிப்படையாகக் கொண்டவை.',
	'fixedSource' => $isEnglish ? 'Times use the fixed 06:00–18:00 day.' : 'நேரங்கள் நிலையான 06:00–18:00 நாளை அடிப்படையாகக் கொண்டவை.',
	'settingsSaved' => $isEnglish ? 'Settings saved for this session.' : 'இந்த அமர்விற்கான அமைப்புகள் சேமிக்கப்பட்டன.',
	'settingsFailed' => $isEnglish ? 'Settings could not be saved.' : 'அமைப்புகளைச் சேமிக்க முடியவில்லை.',
	'dasaTitle' => $isEnglish ? 'Pancha Pakshi Dasa' : 'பஞ்ச பட்சி தசை',
	'dasaIntro' => $isEnglish ? 'Life periods ruled by the five activities, counted from the birth nakshatra.' : 'பிறந்த நட்சத்திரத்தின் அடிப்படையில் ஐந்து தொழில்களின் வாழ்க்கைக் காலங்கள்.',
	'dasaNeedsBirth' => $isEnglish ? 'The dasa needs birth details. Choose “Calculate from birth details” and calculate.' : 'தசைக்குப் பிறந்த விவரங்கள் தேவை. “பிறந்த விவரங்களிலிருந்து கணக்கிடு” என்பதைத் தேர்ந்து கணக்கிடவும்.',
	'dasaBalance' => $isEnglish ? 'Balance at birth' : 'பிறப்பில் இருப்பு',
	'bukthiTitle' => $isEnglish ? 'Bukthi (sub-periods)' : 'புக்தி (உட்காலங்கள்)',
	'dasaCurrent' => $isEnglish ? 'Running now' : 'நடப்பு',
	'dasaAge' => $isEnglish ? 'Age' : 'வயது',
	'dasaYears' => $isEnglish ? 'yrs' : 'ஆண்டு',
	'dasaMonths' => $isEnglish ? 'mo' : 'மாதம்',
	'dasaCalcNote' => $isEnglish ? 'Remaining part of the birth nakshatra × 100 years is counted from Eating → Walking → Sleeping → Dying → Ruling (5, 25, 20, 20, 30 years). Each dasa is split into bukthis in the same proportion, starting with its own activity.' : 'பிறந்த நட்சத்திரத்தில் மீதமுள்ள பகுதி × 100 ஆண்டு, ஊண் → நடை → துயில் → சாவு → அரசு (5, 25, 20, 20, 30 ஆண்டு) வரிசையில் கணக்கிடப்படுகிறது. ஒவ்வொரு தசையும் அதே விகிதத்தில் புக்திகளாகப் பிரிக்கப்படுகிறது; தசையின் சொந்தத் தொழிலிலிருந்து தொடங்கும்.',
	'guidance' => array(
		'ARASU' => array('level' => 5, 'verdict' => $isEnglish ? 'Excellent time' : 'மிக நல்ல நேரம்', 'advice' => $isEnglish ? 'Best time to start important work, meet officials or elders, sign papers and take decisions.' : 'முக்கிய வேலைகளைத் தொடங்க, அதிகாரிகள் / பெரியோரைச் சந்திக்க, கையெழுத்திட, முடிவெடுக்க மிகச் சிறந்த நேரம்.'),
		'OON' => array('level' => 4, 'verdict' => $isEnglish ? 'Good time' : 'நல்ல நேரம்', 'advice' => $isEnglish ? 'Good for money matters, buying, meals, celebrations and everyday work. Results come easily.' : 'பணம், வாங்குதல், உணவு, விழா, அன்றாட வேலைகளுக்கு நல்லது. பலன் எளிதில் கிடைக்கும்.'),
		'NADAI' => array('level' => 3, 'verdict' => $isEnglish ? 'Average time' : 'நடுத்தர நேரம்', 'advice' => $isEnglish ? 'Fine for travel and routine work. Expect moderate results; avoid big risks.' : 'பயணம், வழக்கமான வேலைகளுக்கு ஏற்றது. பலன் நடுத்தரம்; பெரிய ஆபத்தான முயற்சிகளைத் தவிர்க்கவும்.'),
		'THUYIL' => array('level' => 2, 'verdict' => $isEnglish ? 'Weak time' : 'பலவீனமான நேரம்', 'advice' => $isEnglish ? 'Better to rest or finish old tasks. Avoid starting anything new.' : 'ஓய்வெடுக்க அல்லது பழைய வேலைகளை முடிக்க ஏற்றது. புதிதாக எதையும் தொடங்க வேண்டாம்.'),
		'SAAVU' => array('level' => 1, 'verdict' => $isEnglish ? 'Avoid important work' : 'முக்கிய வேலை வேண்டாம்', 'advice' => $isEnglish ? 'Weakest time. Postpone new beginnings, big decisions, signing and travel if you can.' : 'மிகப் பலவீனமான நேரம். புதிய தொடக்கம், பெரிய முடிவு, கையெழுத்து, பயணம் ஆகியவற்றை முடிந்தால் தள்ளிவைக்கவும்.')
	),
	'nowVerdictLabel' => $isEnglish ? 'Right now' : 'இப்போது',
	'wholeYamaLabel' => $isEnglish ? 'This whole yama is' : 'இந்த யாமம் முழுவதும்',
	'howIntro' => $isEnglish ? 'Pancha Pakshi divides each day and night into five parts (yamas). Your birth bird is "ruled" by one of five activities at every moment. The stronger the activity, the better the time for your work.' : 'பஞ்ச பட்சியில் பகலும் இரவும் தலா ஐந்து யாமங்களாகப் பிரிக்கப்படும். ஒவ்வொரு நேரத்திலும் உங்கள் பட்சி ஐந்து தொழில்களில் ஒன்றில் இருக்கும். தொழில் வலிமையாக இருந்தால் அந்த நேரம் உங்கள் வேலைக்கு நல்லது.',
	'howTerms' => array(
		array($isEnglish ? 'Birth bird' : 'பிறந்த பட்சி', $isEnglish ? 'Your own bird, decided by your birth star and moon phase. All results are for this bird.' : 'உங்கள் பிறந்த நட்சத்திரம், பிறை (பக்ஷம்) அடிப்படையில் வரும் உங்கள் பட்சி. எல்லாப் பலன்களும் இந்தப் பட்சிக்கானவை.'),
		array($isEnglish ? 'Yama' : 'யாமம்', $isEnglish ? 'One of the five parts of the day or night, about 2.5 hours each in the day.' : 'பகல் அல்லது இரவின் ஐந்து பகுதிகளில் ஒன்று; பகலில் சுமார் 2½ மணி நேரம்.'),
		array($isEnglish ? 'Main and sub-activity' : 'முதன்மைத் தொழில் / உட்தொழில்', $isEnglish ? 'The main activity rules the whole yama. Inside it, shorter sub-activities follow one after another. The "Right now" line follows the sub-activity.' : 'முதன்மைத் தொழில் அந்த யாமம் முழுவதும் நடக்கும். அதற்குள் சிறிய உட்தொழில்கள் ஒன்றன்பின் ஒன்றாக வரும். "இப்போது" என்ற வரி உட்தொழிலைப் பின்பற்றும்.'),
		array($isEnglish ? 'Strength %' : 'வலிமை %', $isEnglish ? 'How strong the activity is: Ruling 100, Eating 80, Walking 60, Sleeping 40, Dying 20. Higher is better.' : 'தொழிலின் வலிமை: அரசு 100, ஊண் 80, நடை 60, துயில் 40, சாவு 20. அதிகம் என்றால் நல்லது.'),
		array($isEnglish ? 'Ruling bird' : 'அதிகாரப் பட்சி', $isEnglish ? 'The bird that is strongest during this period.' : 'இந்தக் காலத்தில் அதிக ஆற்றலுடன் இருக்கும் பட்சி.'),
		array($isEnglish ? 'Dying bird' : 'படுபட்சி', $isEnglish ? 'The bird that is weakest during this period.' : 'இந்தக் காலத்தில் மிகவும் பலவீனமாக இருக்கும் பட்சி.'),
		array($isEnglish ? 'Friend / enemy' : 'நண்பர் / பகைவர்', $isEnglish ? 'Whether the ruling bird is friendly to your bird. A friend adds support; an enemy makes the time harder.' : 'அதிகாரப் பட்சி உங்கள் பட்சிக்கு நண்பரா பகைவரா என்பது. நண்பர் என்றால் ஆதரவு; பகைவர் என்றால் கடினமான நேரம்.')
	),
	'howNote' => $isEnglish ? 'This is traditional guidance, not a guarantee. Use it as one input alongside your own judgement.' : 'இது பாரம்பரிய வழிகாட்டுதல் மட்டுமே; உறுதியான முடிவு அல்ல. உங்கள் சொந்த முடிவுடன் சேர்த்துப் பயன்படுத்தவும்.',
	'selectDateTime' => $isEnglish ? 'Enter a valid local date and time.' : 'சரியான உள்ளூர் தேதி மற்றும் நேரத்தை உள்ளிடவும்.'
);

$bookText = require __DIR__ . '/includes/pancha_pakshi_text.php';
$text = array_merge($text, $bookText($isEnglish));

list($config) = pp_load_config();
$profilePlace = function_exists('getUserProfilePlace') ? getUserProfilePlace('Chennai|Asia/Kolkata') : 'Chennai|Asia/Kolkata';
list($defaultPlaceName, $defaultTimezone) = pp_page_parts($profilePlace);
$userinfo = isset($_SESSION['userinfo']) && is_array($_SESSION['userinfo']) ? $_SESSION['userinfo'] : array();
$savedChartPhone = isset($userinfo['phone']) ? trim((string)$userinfo['phone']) : '';
if ($savedChartPhone === '' && isset($_SESSION['phone'])) {
	$savedChartPhone = trim((string)$_SESSION['phone']);
}
$savedBirthCharts = pp_load_saved_birth_charts($savedChartPhone, $savedBirthChartsUnavailable);
$selectedSavedChartId = isset($_POST['saved_birth_chart']) ? trim((string)$_POST['saved_birth_chart']) : '';
$birthChartInput = isset($_SESSION['birth_chart_input']) && is_array($_SESSION['birth_chart_input'])
	? $_SESSION['birth_chart_input']
	: array();
$accountKey = hash('sha256', 'pp-default|' . $savedChartPhone);
$defaultBirth = pp_read_default_birth($accountKey);
// A pinned chart wins over whichever chart happened to be opened last.
if ($defaultBirth !== null && !isset($_POST['birth_date'])) {
	$birthChartInput = array(
		'nDate' => $defaultBirth['date'],
		'nTime' => $defaultBirth['time'],
		'nName' => $defaultBirth['name'],
		'nPlace' => $defaultBirth['place'] . '|' . $defaultBirth['timezone']
	);
	$selectedSavedChartId = $defaultBirth['rowid'];
}
$birthPlaceValue = isset($birthChartInput['nPlace']) ? $birthChartInput['nPlace'] : $profilePlace;
list($defaultBirthPlaceName, $defaultBirthTimezone) = pp_page_parts($birthPlaceValue);
if ($defaultBirthTimezone === '') {
	$defaultBirthTimezone = $defaultTimezone;
}

$savedSettings = isset($_SESSION['pancha_pakshi_settings']) && is_array($_SESSION['pancha_pakshi_settings'])
	? $_SESSION['pancha_pakshi_settings']
	: array();
$options = array(
	'timeMode' => isset($_POST['timeMode']) ? (string)$_POST['timeMode'] : (isset($savedSettings['timeMode']) ? $savedSettings['timeMode'] : 'SUNRISE_SUNSET'),
	'pakshaAt' => isset($_POST['pakshaAt']) ? (string)$_POST['pakshaAt'] : (isset($savedSettings['pakshaAt']) ? $savedSettings['pakshaAt'] : 'SUNRISE_OF_VEDIC_DAY'),
	'durationProfile' => isset($_POST['durationProfile']) ? (string)$_POST['durationProfile'] : (isset($savedSettings['durationProfile']) ? $savedSettings['durationProfile'] : $config['defaultDurationProfile']),
	'locale' => $language
);
$evaluationPlace = isset($_POST['evaluation_place']) ? trim((string)$_POST['evaluation_place']) : $defaultPlaceName;
$evaluationTimezone = isset($_POST['evaluation_timezone']) ? trim((string)$_POST['evaluation_timezone']) : $defaultTimezone;
$birthPlace = isset($_POST['birth_place']) ? trim((string)$_POST['birth_place']) : $defaultBirthPlaceName;
$birthTimezone = isset($_POST['birth_timezone']) ? trim((string)$_POST['birth_timezone']) : $defaultBirthTimezone;
$birthDate = isset($_POST['birth_date']) ? trim((string)$_POST['birth_date']) : (isset($birthChartInput['nDate']) ? (string)$birthChartInput['nDate'] : '');
$birthTime = isset($_POST['birth_time']) ? trim((string)$_POST['birth_time']) : (isset($birthChartInput['nTime']) ? (string)$birthChartInput['nTime'] : '');
$birthSource = isset($_POST['birth_source']) ? (string)$_POST['birth_source'] : (($birthDate !== '' && $birthTime !== '') ? 'details' : 'manual');
$selectedBird = isset($_POST['birth_bird']) ? (string)$_POST['birth_bird'] : $config['birds'][0];
$initialBird = in_array($selectedBird, $config['birds'], true) ? $selectedBird : $config['birds'][0];
$formTimezone = new DateTimeZone('UTC');
try {
	if ($evaluationTimezone !== '') {
		$formTimezone = new DateTimeZone($evaluationTimezone);
	}
} catch (Exception $exception) {
	$evaluationTimezone = '';
}
$evaluationAt = isset($_POST['at']) ? trim((string)$_POST['at']) : (new DateTimeImmutable('now', $formTimezone))->format('Y-m-d\TH:i');
$pageError = '';
$initialRequest = null;
$defaultAction = isset($_POST['pp_default']) ? (string)$_POST['pp_default'] : '';
$isCalculationPost = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST'
	&& (isset($_POST['calculate']) || $defaultAction !== '');
$requestedScreen = isset($_POST['pp_screen']) ? (string)$_POST['pp_screen'] : 'now';
$sections = array(
	'daily' => array('icon' => 'fa-clock-o', 'screens' => array('now' => 'screenNow', 'day' => 'screenDay', 'week' => 'screenWeek')),
	'birth' => array('icon' => 'fa-user', 'screens' => array('birds' => 'screenBirds', 'days' => 'screenDays', 'dasa' => 'screenDasa', 'match' => 'screenMatch', 'worship' => 'screenWorship')),
	'learn' => array('icon' => 'fa-book', 'screens' => array('guide' => 'screenGuide', 'activities' => 'screenActivities', 'find' => 'screenFind'))
);
$allScreens = array();
foreach ($sections as $section) {
	$allScreens = array_merge($allScreens, array_keys($section['screens']));
}
$initialScreen = in_array($requestedScreen, $allScreens, true)
	? $requestedScreen
	: 'now';

if ($isCalculationPost) {
	if ($evaluationPlace === '' || $evaluationTimezone === '') {
		$pageError = $text['noLocation'];
	} else {
		$coordinates = pp_page_city_coordinates($evaluationPlace, $evaluationTimezone);
		if ($coordinates === null) {
			$pageError = $text['locationUnavailable'];
		} else {
			try {
				$selectedZone = pp_get_timezone($evaluationTimezone);
				if (!preg_match('/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2}(?::\d{2})?)$/', $evaluationAt, $dateTimeParts)) {
					throw new InvalidArgumentException($text['selectDateTime']);
				}
				$at = pp_parse_local_datetime($dateTimeParts[1], $dateTimeParts[2], $selectedZone);
				$initialRequest = array(
					'at' => $at->format('Y-m-d\TH:i:sP'),
					'timezone' => $evaluationTimezone,
					'latitude' => $coordinates['latitude'],
					'longitude' => $coordinates['longitude'],
					'options' => $options
				);
				if ($birthSource === 'manual') {
					if (!in_array($selectedBird, $config['birds'], true)) {
						throw new InvalidArgumentException($text['noBirthDetails']);
					}
					$initialRequest['birthBird'] = $selectedBird;
				} else {
					if ($birthDate === '' || $birthTime === '' || $birthTimezone === '') {
						throw new InvalidArgumentException($text['noBirthDetails']);
					}
					pp_parse_local_datetime($birthDate, $birthTime, pp_get_timezone($birthTimezone));
					$initialRequest['birthDate'] = $birthDate;
					$initialRequest['birthTime'] = $birthTime;
					$initialRequest['birthTimezone'] = $birthTimezone;
				}
			} catch (InvalidArgumentException $exception) {
				error_log('Pancha Pakshi input rejected: ' . $exception->getMessage());
				$pageError = $exception->getMessage() === $text['noBirthDetails']
					? $text['noBirthDetails']
					: ($isEnglish ? 'Check the date, time and place, and try again.' : 'தேதி, நேரம், இடத்தைச் சரிபார்த்து மீண்டும் முயற்சிக்கவும்.');
			}
		}
	}
}

// Name the person behind the bird. It is shown only when the date and time match exactly.
$birthName = '';
if ($birthSource !== 'manual') {
	$sameBirth = function($date, $time) use ($birthDate, $birthTime) {
		return (string)$date === $birthDate && substr((string)$time, 0, 5) === substr($birthTime, 0, 5);
	};
	foreach ($savedBirthCharts as $savedChart) {
		if ((string)$savedChart['rowid'] === $selectedSavedChartId && $sameBirth($savedChart['birth_date'], $savedChart['birth_time'])) {
			$birthName = trim($savedChart['name']);
		}
	}
	if ($birthName === '' && isset($birthChartInput['nDate'], $birthChartInput['nTime'], $birthChartInput['nName'])
		&& $sameBirth($birthChartInput['nDate'], $birthChartInput['nTime'])) {
		$birthName = trim((string)$birthChartInput['nName']);
	}
}

$matchesDefault = function($saved) use ($birthSource, $birthDate, $birthTime, $birthPlace, $birthTimezone) {
	return $saved !== null && $birthSource !== 'manual' && $saved['date'] === $birthDate
		&& substr($saved['time'], 0, 5) === substr($birthTime, 0, 5)
		&& $saved['place'] === $birthPlace && $saved['timezone'] === $birthTimezone;
};
if ($birthName === '' && $matchesDefault($defaultBirth)) {
	$birthName = $defaultBirth['name'];
}
$defaultNotice = '';
if ($isCalculationPost && $pageError === '' && $defaultAction === 'set' && $birthSource !== 'manual') {
	$defaultBirth = array(
		'account' => $accountKey,
		'date' => $birthDate,
		'time' => $birthTime,
		'place' => $birthPlace,
		'timezone' => $birthTimezone,
		'name' => $birthName,
		'rowid' => $selectedSavedChartId
	);
	pp_write_default_birth($defaultBirth);
	$defaultNotice = $isEnglish
		? 'Default saved. Pancha Pakshi will open with these birth details on this device.'
		: 'இயல்பு ஜாதகம் சேமிக்கப்பட்டது. இந்தச் சாதனத்தில் பஞ்ச பட்சி இந்த விவரங்களுடன் திறக்கும்.';
} elseif ($defaultAction === 'clear') {
	$defaultBirth = null;
	pp_write_default_birth(null);
	$defaultNotice = $isEnglish
		? 'Default removed. The last chart you open will be used.'
		: 'இயல்பு ஜாதகம் நீக்கப்பட்டது. கடைசியாகத் திறந்த ஜாதகம் பயன்படுத்தப்படும்.';
}
$isDefaultChart = $matchesDefault($defaultBirth);

$e = function($value) {
	return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$assetVersion = function($path) {
	return file_exists(__DIR__ . '/' . $path) ? filemtime(__DIR__ . '/' . $path) : time();
};
$boot = array(
	'locale' => $language,
	'text' => $text,
	'birds' => $config['birds'],
	'activities' => $config['activities'],
	'api' => 'pancha_pakshi_api.php',
	'initialRequest' => $initialRequest,
	'initialScreen' => $initialScreen,
	'notice' => $defaultNotice,
	'sections' => array_map(function($section) { return array_keys($section['screens']); }, $sections),
	'autoRefreshNow' => !$isCalculationPost && $pageError === '' && $initialScreen === 'now'
);
?>
<!doctype html>
<html lang="<?php echo $isEnglish ? 'en' : 'ta'; ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo $e($text['title']); ?> | DSJV</title>
	<link rel="stylesheet" href="css/main.css?v=<?php echo $assetVersion('css/main.css'); ?>">
	<link rel="stylesheet" href="css/pancha-pakshi.css?v=<?php echo $assetVersion('css/pancha-pakshi.css'); ?>">
	<link rel="stylesheet" href="css/modules-modern.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<script src="js/date-display.js?v=1"></script>
	<script src="js/app-ui.js?v=<?php echo max(filemtime(__DIR__ . '/js/app-ui.js'), filemtime(__DIR__ . '/css/app-ui.css')); ?>"></script>
</head>
<body class="pp-page">
	<div class="column-menu">
		<?php displayUserInfo($userinfo); ?>
		<div class="desktop"></div>
		<div class="mobile"></div>
	</div>
	<div class="column-body">
	<main class="pp-main">
		<header class="pp-heading">
			<div class="pp-brand">
				<span><?php echo $e($text['brand']); ?></span>
				<h1><?php echo $e($text['title']); ?></h1>
			</div>
		</header>

		<section class="pp-birth-card" id="pp-birth-card" aria-label="<?php echo $e($text['birthSummary']); ?>" hidden>
			<button class="pp-bird-chip" id="pp-header-bird-chip" type="button" data-pp-screen-target="birds" aria-label="<?php echo $e($text['selectedBird']); ?>">
				<span class="pp-bird-initial" id="pp-header-bird-initial"><?php echo $e($text['birdInitials'][$initialBird]); ?></span>
				<span id="pp-header-bird-name"><?php echo $e($config['birdLabels'][$initialBird][$language]); ?></span>
			</button>
			<div class="pp-birth-card-text">
				<strong id="pp-birth-card-star"></strong>
<?php if ($birthSource === 'manual') { ?>
				<span><?php echo $e($text['pickedByHand']); ?></span>
<?php } else { ?>
				<span data-assistant-skip><?php echo $e($text['bornLabel']); ?>: <?php echo $e(implode(' · ', array_filter(array($birthName, trim($birthDate . ' ' . substr($birthTime, 0, 5)), $birthPlace), 'strlen'))); ?></span>
<?php } ?>
			</div>
			<div class="pp-default-row">
<?php if ($isDefaultChart) { ?>
				<span class="pp-default-badge"><?php echo $e($text['isDefault']); ?></span>
				<button type="submit" class="pp-link" form="pp-form" name="pp_default" value="clear"><?php echo $e($text['removeDefault']); ?></button>
<?php } else { ?>
<?php if ($birthSource !== 'manual') { ?>
				<button type="submit" class="pp-default-set" form="pp-form" name="pp_default" value="set"><?php echo $e($text['setDefault']); ?></button>
<?php } ?>
<?php if ($defaultBirth !== null) { ?>
				<a class="pp-link" href="pancha_pakshi.php"><?php echo $e($text['showDefault'] . ($defaultBirth['name'] !== '' ? ' (' . $defaultBirth['name'] . ')' : '')); ?></a>
<?php } ?>
<?php } ?>
			</div>
			<button type="button" class="pp-link" id="pp-birth-change" aria-controls="pp-config-panel" aria-expanded="false" data-manual="<?php echo $birthSource === 'manual' ? '1' : '0'; ?>"><?php echo $e($birthSource === 'manual' ? $text['addBirth'] : $text['changeBirth']); ?></button>
		</section>

		<p class="pp-error" id="pp-error" role="alert"<?php echo $pageError === '' ? ' hidden' : ''; ?>><?php echo $e($pageError); ?></p>

		<details class="pp-config-panel" id="pp-config-panel"<?php echo $initialRequest === null || $pageError !== '' ? ' open' : ''; ?>>
			<summary>
				<span><?php echo $e($text['calculationDetails']); ?></span>
				<span class="pp-config-summary" id="pp-config-summary"><?php echo $e($evaluationPlace); ?></span>
			</summary>
			<form class="pp-controls" id="pp-form" method="post" action="pancha_pakshi.php">
				<input id="pp-active-screen" type="hidden" name="pp_screen" value="<?php echo $e($initialScreen); ?>">
				<fieldset class="pp-form-step">
					<legend><?php echo $e($text['formStepBird']); ?></legend>
					<p class="pp-step-hint"><?php echo $e($text['formStepBirdHint']); ?></p>
					<label class="pp-control-field pp-birth-method" for="pp-birth-source">
						<span><?php echo $e($text['birthMethod']); ?></span>
						<select id="pp-birth-source" name="birth_source">
							<option value="details"<?php echo $birthSource === 'details' ? ' selected' : ''; ?>><?php echo $e($text['fromDetails']); ?></option>
							<option value="manual"<?php echo $birthSource === 'manual' ? ' selected' : ''; ?>><?php echo $e($text['manual']); ?></option>
						</select>
					</label>
				<div class="pp-saved-chart-picker">
					<?php if (count($savedBirthCharts) > 0) { ?>
					<label class="pp-control-field" for="pp-saved-birth-chart">
						<span><?php echo $e($text['savedBirthChart']); ?></span>
						<select id="pp-saved-birth-chart" name="saved_birth_chart">
							<option value=""><?php echo $e($text['chooseSavedBirthChart']); ?></option>
							<?php foreach ($savedBirthCharts as $savedChart) {
								list($savedPlaceName, $savedTimezone) = pp_page_parts($savedChart['place']);
								if ($savedTimezone === '') {
									$savedTimezone = $defaultBirthTimezone;
								}
								try {
									new DateTimeZone($savedTimezone);
								} catch (Exception $exception) {
									$savedTimezone = $defaultBirthTimezone;
								}
								$savedChartLabel = $savedChart['name'] . ' · ' . $savedChart['birth_date'] . ' · ' . $savedPlaceName;
							?>
							<option
								value="<?php echo $e($savedChart['rowid']); ?>"
								data-birth-date="<?php echo $e($savedChart['birth_date']); ?>"
								data-birth-time="<?php echo $e($savedChart['birth_time']); ?>"
								data-birth-place="<?php echo $e($savedPlaceName); ?>"
								data-birth-timezone="<?php echo $e($savedTimezone); ?>"
								<?php echo (string)$savedChart['rowid'] === $selectedSavedChartId ? ' selected' : ''; ?>
							><?php echo $e($savedChartLabel); ?></option>
							<?php } ?>
						</select>
					</label>
					<?php } elseif ($savedBirthChartsUnavailable) { ?>
					<p class="pp-saved-chart-note" role="status"><?php echo $e($text['savedBirthChartsUnavailable']); ?></p>
					<?php } else { ?>
					<p class="pp-saved-chart-note"><?php echo $e($text['noSavedBirthCharts']); ?></p>
					<?php } ?>
				</div>

				<div class="pp-birth-grid" id="pp-birth-details">
					<label class="pp-control-field" for="pp-birth-date">
						<span><?php echo $e($text['birthDate']); ?></span>
						<input id="pp-birth-date" name="birth_date" type="date" value="<?php echo $e($birthDate); ?>">
					</label>
					<label class="pp-control-field" for="pp-birth-time">
						<span><?php echo $e($text['birthTime']); ?></span>
						<input id="pp-birth-time" name="birth_time" type="time" step="1" value="<?php echo $e($birthTime); ?>">
					</label>
					<div class="pp-control-field pp-location-field">
						<label for="pp-birth-place"><?php echo $e($text['birthPlace']); ?></label>
						<input id="pp-birth-place" type="text" value="<?php echo $e($birthPlace); ?>" autocomplete="off">
						<input id="pp-birth-place-value" name="birth_place" type="hidden" value="<?php echo $e($birthPlace); ?>">
						<input id="pp-birth-timezone" name="birth_timezone" type="hidden" value="<?php echo $e($birthTimezone); ?>">
					</div>
				</div>

				<label class="pp-control-field pp-manual-bird" id="pp-manual-bird" for="pp-birth-bird">
					<span><?php echo $e($text['birthBird']); ?></span>
					<select id="pp-birth-bird" name="birth_bird">
						<?php foreach ($config['birds'] as $bird) { ?>
							<option value="<?php echo $e($bird); ?>"<?php echo $selectedBird === $bird ? ' selected' : ''; ?>><?php echo $e($config['birdLabels'][$bird][$language]); ?></option>
						<?php } ?>
					</select>
				</label>

				</fieldset>
				<fieldset class="pp-form-step">
					<legend><?php echo $e($text['formStepWhen']); ?></legend>
				<div class="pp-control-grid">
					<div class="pp-control-field pp-location-field">
						<label for="pp-evaluation-place"><?php echo $e($text['location']); ?></label>
						<input id="pp-evaluation-place" type="text" value="<?php echo $e($evaluationPlace); ?>" autocomplete="off" required>
						<input id="pp-evaluation-place-value" name="evaluation_place" type="hidden" value="<?php echo $e($evaluationPlace); ?>">
						<input id="pp-evaluation-timezone" name="evaluation_timezone" type="hidden" value="<?php echo $e($evaluationTimezone); ?>">
					</div>
					<label class="pp-control-field" for="pp-at">
						<span><?php echo $e($text['moment']); ?></span>
						<input id="pp-at" name="at" type="datetime-local" step="1" value="<?php echo $e($evaluationAt); ?>" required>
					</label>
				</div>

				</fieldset>

				<details class="pp-settings">
					<summary><?php echo $e($text['settings']); ?></summary>
					<div class="pp-settings-grid">
						<label class="pp-control-field" for="pp-time-mode">
							<span><?php echo $e($text['timeMode']); ?></span>
							<select id="pp-time-mode" name="timeMode">
								<option value="SUNRISE_SUNSET"<?php echo $options['timeMode'] === 'SUNRISE_SUNSET' ? ' selected' : ''; ?>><?php echo $e($text['sunrise']); ?></option>
								<option value="FIXED_0600_1800"<?php echo $options['timeMode'] === 'FIXED_0600_1800' ? ' selected' : ''; ?>><?php echo $e($text['fixed']); ?></option>
							</select>
						</label>
						<label class="pp-control-field" for="pp-paksha-at">
							<span><?php echo $e($text['pakshaAt']); ?></span>
							<select id="pp-paksha-at" name="pakshaAt">
								<option value="SUNRISE_OF_VEDIC_DAY"<?php echo $options['pakshaAt'] === 'SUNRISE_OF_VEDIC_DAY' ? ' selected' : ''; ?>><?php echo $e($text['atSunrise']); ?></option>
								<option value="QUERY_TIME"<?php echo $options['pakshaAt'] === 'QUERY_TIME' ? ' selected' : ''; ?>><?php echo $e($text['atMoment']); ?></option>
							</select>
						</label>
						<label class="pp-control-field" for="pp-duration-profile">
							<span><?php echo $e($text['durationProfile']); ?></span>
							<select id="pp-duration-profile" name="durationProfile">
								<option value="PRINTED_TABLES"<?php echo $options['durationProfile'] === 'PRINTED_TABLES' ? ' selected' : ''; ?>><?php echo $e($text['printed']); ?></option>
								<option value="NOTES_AND_EXCEL"<?php echo $options['durationProfile'] === 'NOTES_AND_EXCEL' ? ' selected' : ''; ?>><?php echo $e($text['notes']); ?></option>
							</select>
						</label>
						<button class="pp-button pp-button-secondary" id="pp-save-settings" type="button"><?php echo $e($text['saveSettings']); ?></button>
						<span id="pp-settings-status" class="pp-settings-status" role="status"></span>
					</div>
				</details>

				<div class="pp-form-footer">
					<p><?php echo $e($text['searchPlace']); ?></p>
					<button class="pp-button" id="pp-calculate" type="submit" name="calculate" value="1"><?php echo $e($text['calculate']); ?></button>
				</div>
			</form>
		</details>

		<div class="pp-context-strip" id="pp-context-strip">
			<span class="pp-context-label"><?php echo $e($text['timingFor']); ?></span>
			<span class="pp-context-chip" id="pp-context-location"><?php echo $e($evaluationPlace); ?></span>
			<span class="pp-context-chip" id="pp-context-date"><?php echo $e($evaluationAt); ?></span>
			<span class="pp-context-chip pp-context-result" id="pp-context-result" hidden></span>
		</div>

		<nav class="pp-sections" aria-label="<?php echo $e($text['title']); ?>">
<?php foreach ($sections as $sectionKey => $section) { ?>
			<button type="button" data-pp-section="<?php echo $sectionKey; ?>"<?php echo isset($section['screens'][$initialScreen]) ? ' aria-current="true"' : ''; ?>>
				<i class="fa <?php echo $section['icon']; ?>" aria-hidden="true"></i>
				<strong><?php echo $e($text['section' . ucfirst($sectionKey)]); ?></strong>
				<small><?php echo $e($text['section' . ucfirst($sectionKey) . 'Hint']); ?></small>
			</button>
<?php } ?>
		</nav>
<?php foreach ($sections as $sectionKey => $section) { ?>
		<nav class="pp-tabs" data-pp-tabs="<?php echo $sectionKey; ?>" aria-label="<?php echo $e($text['section' . ucfirst($sectionKey)]); ?>"<?php echo isset($section['screens'][$initialScreen]) ? '' : ' hidden'; ?>>
<?php foreach ($section['screens'] as $screenKey => $labelKey) { ?>
			<button type="button" data-pp-screen="<?php echo $screenKey; ?>"<?php echo $screenKey === $initialScreen ? ' aria-current="page"' : ''; ?>><?php echo $e($text[$labelKey]); ?></button>
<?php } ?>
		</nav>
<?php } ?>


		<p class="pp-status" id="pp-status" role="status"><?php echo $e($initialRequest === null ? $text['ready'] : ''); ?></p>

		<section class="pp-screen" id="pp-screen-now" data-pp-screen="now">
			<div class="pp-now-actions">
				<button class="pp-button pp-button-secondary pp-now-refresh" id="pp-refresh-now" type="button">
					<i class="fa fa-refresh" aria-hidden="true"></i>
					<span><?php echo $e($text['refreshNow']); ?></span>
				</button>
			</div>
			<button type="button" class="pp-link" data-pp-screen-target="guide"><i class="fa fa-question-circle" aria-hidden="true"></i> <?php echo $e($text['newHere']); ?></button>
				<p class="pp-empty-state" id="pp-now-empty"><?php echo $e($text['noCalculationYet']); ?></p>
			<div id="pp-now-content" hidden>
				<div class="pp-notice" id="pp-manual-notice" hidden>
					<p><?php echo $e($text['manualNotice']); ?><strong id="pp-manual-notice-bird"></strong></p>
					<p><?php echo $e($text['manualNoticeHelp']); ?></p>
					<button type="button" class="pp-link" data-pp-screen-target="find"><?php echo $e($text['findMyBird']); ?></button>
				</div>
				<div class="pp-banner is-bad" id="pp-padu-banner" hidden>
					<strong><?php echo $e($text['paduBannerTitle']); ?></strong>
					<p><?php echo $e($text['paduBannerText']); ?></p>
				</div>
				<p class="pp-banner is-good" id="pp-authority-banner" hidden><?php echo $e($text['authorityBanner']); ?></p>
				<section class="pp-now-card" aria-labelledby="pp-now-title">
					<div class="pp-now-heading">
						<div>
							<p class="pp-kicker"><?php echo $e($text['now']); ?></p>
							<h2 id="pp-now-title"><span id="pp-main-activity"></span><span class="pp-activity-slash"> / </span><span id="pp-sub-activity"></span></h2>
						</div>
						<p class="pp-now-yama" id="pp-yama"></p>
					</div>
					<p class="pp-now-time" id="pp-now-time"></p>
						<div class="pp-verdict-box" id="pp-now-verdict" hidden>
							<span class="pp-verdict" id="pp-now-verdict-chip"></span>
							<p id="pp-now-advice"></p>
							<small id="pp-now-whole"></small>
						</div>
					<div class="pp-strength-pair">
						<div class="pp-strength-meter">
							<span><?php echo $e($text['mainStrength']); ?></span>
							<strong id="pp-main-strength"></strong>
							<div class="pp-meter-track"><span id="pp-main-strength-bar"></span></div>
						</div>
						<div class="pp-strength-meter">
							<span><?php echo $e($text['subStrength']); ?></span>
							<strong id="pp-sub-strength"></strong>
							<div class="pp-meter-track"><span id="pp-sub-strength-bar"></span></div>
						</div>
					</div>
					<p class="pp-direction" id="pp-now-direction" hidden></p>
				</section>

				<div class="pp-now-facts" id="pp-audit-row">
					<div><span><?php echo $e($text['rulingBird']); ?></span><strong id="pp-ruling-bird"></strong></div>
					<div><span><?php echo $e($text['dyingBird']); ?></span><strong id="pp-dying-bird"></strong></div>
					<div><span><?php echo $e($text['birthBird']); ?></span><strong id="pp-now-birth-bird"></strong></div>
					<div class="pp-now-relation"><span><?php echo $e($text['friend']); ?> / <?php echo $e($text['enemy']); ?></span><strong id="pp-bird-relation"></strong></div>
				</div>

				<p class="pp-cancelled-note" id="pp-cancelled-note" hidden><?php echo $e($text['authorityCancelled']); ?></p>

				<section class="pp-card" aria-labelledby="pp-check-title">
					<h2 id="pp-check-title"><?php echo $e($text['alsoCheck']); ?></h2>
					<div class="pp-check-list" id="pp-check-list"></div>
					<p class="pp-avoid-line" id="pp-avoid-line"></p>
					<p class="pp-panchang-note"><a href="new_panchang.php"><?php echo $e($text['seePanchang']); ?></a></p>
				</section>

				<section class="pp-current-sequence" aria-labelledby="pp-current-sequence-title">
					<h2 id="pp-current-sequence-title"><?php echo $e($text['currentYamaSequence']); ?></h2>
					<div class="pp-sequence-bars" id="pp-now-sequence-bars" aria-hidden="true"></div>
					<div class="pp-sequence-list" id="pp-now-subperiod-list"></div>
				</section>

				<div class="pp-warnings" id="pp-warnings"></div>
				<p class="pp-source-note" id="pp-source-note"></p>
			</div>
		</section>

		<section class="pp-screen" id="pp-screen-day" data-pp-screen="day" hidden>
			<p class="pp-empty-state" id="pp-day-empty"><?php echo $e($text['calculateToSeeTimeline']); ?></p>
			<div id="pp-day-content" hidden>
				<section class="pp-card" aria-labelledby="pp-best-title">
					<h2 id="pp-best-title"><?php echo $e($text['bestTimes']); ?></h2>
					<p class="pp-screen-intro" id="pp-best-date"></p>
					<p class="pp-screen-intro"><?php echo $e($text['bestTimesIntro']); ?></p>
					<p class="pp-banner is-bad" id="pp-best-padu" hidden><?php echo $e($text['paduBest']); ?></p>
					<p class="pp-legend"><span class="is-good"><?php echo $e($text['legendGood']); ?></span><span class="is-bad"><?php echo $e($text['legendBad']); ?></span></p>
					<ul class="pp-time-list" id="pp-best-list"></ul>
					<details class="pp-fold" id="pp-best-earlier" hidden>
						<summary id="pp-best-earlier-count"></summary>
						<ul class="pp-time-list" id="pp-best-earlier-list"></ul>
					</details>
					<p class="pp-panchang-note"><a href="new_panchang.php"><?php echo $e($text['seePanchang']); ?></a></p>
				</section>
				<h2 class="pp-subheading"><?php echo $e($text['fullTimetable']); ?></h2>
				<p class="pp-screen-intro"><?php echo $e($text['fullTimetableHint']); ?></p>
				<div class="pp-period-switch" role="group" aria-label="<?php echo $e($text['dayNightSwitch']); ?>">
					<button class="is-active" type="button" data-pp-period="DAY" aria-pressed="true"><?php echo $e($text['day']); ?></button>
					<button type="button" data-pp-period="NIGHT" aria-pressed="false"><?php echo $e($text['night']); ?></button>
				</div>
				<p class="pp-period-summary" id="pp-period-summary"></p>
				<div class="pp-period-facts">
					<span><?php echo $e($text['rulingBird']); ?>: <strong id="pp-period-ruling"></strong></span>
					<span><?php echo $e($text['dyingBird']); ?>: <strong id="pp-period-dying"></strong></span>
				</div>
				<div class="pp-yama-list" id="pp-day-yamas"></div>
				<div class="pp-yama-list" id="pp-night-yamas" hidden></div>
				<section class="pp-subtimeline" id="pp-subtimeline" aria-live="polite">
					<h2><?php echo $e($text['subTimeline']); ?></h2>
					<div id="pp-subperiod-list"></div>
				</section>
				<details class="pp-card pp-fold">
					<summary><?php echo $e($text['gowriTitle']); ?></summary>
					<p class="pp-legend"><span class="is-good"><?php echo $e($text['legendGood']); ?></span><span class="is-bad"><?php echo $e($text['legendBad']); ?></span></p>
					<div class="pp-gowri" id="pp-gowri"></div>
				</details>
			</div>
		</section>

		<section class="pp-screen" id="pp-screen-week" data-pp-screen="week" hidden>
			<h2 class="pp-subheading"><?php echo $e($text['weekTitle']); ?></h2>
			<p class="pp-screen-intro"><?php echo $e($text['weekIntro']); ?></p>
			<p class="pp-empty-state" id="pp-week-empty"><?php echo $e($text['calculateToSeeTimeline']); ?></p>
			<ol class="pp-week" id="pp-week-list"></ol>
		</section>

		<section class="pp-screen pp-birds-screen" id="pp-screen-birds" data-pp-screen="birds" aria-labelledby="pp-bird-screen-title" hidden>
			<header class="pp-bird-screen-heading">
				<p class="pp-kicker"><?php echo $e($text['birdScreenTitle']); ?></p>
				<h2 id="pp-bird-screen-title"><?php echo $e($text['chooseBirthBird']); ?></h2>
			</header>
			<div class="pp-bird-picker" id="pp-bird-options" role="group" aria-label="<?php echo $e($text['selectBirthBird']); ?>"></div>
			<section class="pp-selected-bird" aria-label="<?php echo $e($text['selectedBird']); ?>">
				<div class="pp-selected-bird-summary">
					<div class="pp-bird-emblem" id="pp-bird-current-initial"><?php echo $e($text['birdInitials'][$initialBird]); ?></div>
					<div class="pp-selected-bird-copy">
						<h2 id="pp-bird-current-name"><?php echo $e($config['birdLabels'][$initialBird][$language]); ?></h2>
						<p id="pp-bird-current-en"></p>
						<p class="pp-bird-source-note" id="pp-bird-source-note"></p>
						<p class="pp-bird-source-note" id="pp-bird-star"></p>
					</div>
				</div>
				<div class="pp-bird-letters" aria-label="<?php echo $e($text['birdLetters']); ?>">
					<div><span><?php echo $e($text['waxingLetter']); ?></span><strong id="pp-bird-letter-waxing">—</strong></div>
					<div><span><?php echo $e($text['waningLetter']); ?></span><strong id="pp-bird-letter-waning">—</strong></div>
				</div>
			</section>
			<section class="pp-bird-relations" aria-labelledby="pp-bird-relations-title">
				<div class="pp-relations-heading">
					<h2 id="pp-bird-relations-title"><i class="fa fa-link" aria-hidden="true"></i><?php echo $e($text['pakshaRelations']); ?></h2>
					<div class="pp-paksha-switch" role="group" aria-label="<?php echo $e($text['pakshaRelations']); ?>">
						<button class="is-active" type="button" data-pp-paksha="WAXING" aria-pressed="true"><?php echo $e($text['waxing']); ?></button>
						<button type="button" data-pp-paksha="WANING" aria-pressed="false"><?php echo $e($text['waning']); ?></button>
					</div>
				</div>
				<div class="pp-relation-columns">
					<div class="pp-relation-group is-friend">
						<h3><i class="fa fa-check" aria-hidden="true"></i><?php echo $e($text['friend']); ?></h3>
						<div id="pp-bird-friends"></div>
					</div>
					<div class="pp-relation-group is-enemy">
						<h3><i class="fa fa-times" aria-hidden="true"></i><?php echo $e($text['enemy']); ?></h3>
						<div id="pp-bird-enemies"></div>
					</div>
				</div>
			</section>
			<p class="pp-relation-hint"><?php echo $e($text['relationHint']); ?></p>
			<section class="pp-card" aria-labelledby="pp-facts-title">
				<h2 id="pp-facts-title"><?php echo $e($text['birdFacts']); ?></h2>
				<dl class="pp-facts" id="pp-bird-facts"></dl>
				<details class="pp-fold">
					<summary><?php echo $e($text['moreFacts']); ?></summary>
					<dl class="pp-facts" id="pp-bird-facts-more"></dl>
				</details>
			</section>
			<section class="pp-card" aria-labelledby="pp-directions-title">
				<h2 id="pp-directions-title"><?php echo $e($text['directionsTitle']); ?></h2>
				<div class="pp-duration-scroll"><table class="pp-duration-table" id="pp-directions-table"></table></div>
			</section>
			<button class="pp-button pp-use-bird" id="pp-use-bird" type="submit" form="pp-form" name="calculate" value="1"><?php echo $e($text['useBirdAndCalculate']); ?></button>
		</section>

		<section class="pp-screen" id="pp-screen-days" data-pp-screen="days" hidden>
			<h2 class="pp-subheading"><?php echo $e($text['daysTitle']); ?></h2>
			<p class="pp-for-bird"></p>
			<p class="pp-screen-intro"><?php echo $e($text['daysIntro']); ?></p>
			<div class="pp-days" id="pp-days"></div>
		</section>

		<section class="pp-screen" id="pp-screen-dasa" data-pp-screen="dasa" hidden>
			<section class="pp-dasa" id="pp-dasa" aria-labelledby="pp-dasa-title">
					<h2 id="pp-dasa-title"><i class="fa fa-hourglass-half" aria-hidden="true"></i><?php echo $e($text['dasaTitle']); ?></h2>
					<p class="pp-screen-intro"><?php echo $e($text['dasaIntro']); ?></p>
					<p class="pp-empty-state" id="pp-dasa-empty"><?php echo $e($text['dasaNeedsBirth']); ?></p>
					<div id="pp-dasa-content" hidden>
						<p class="pp-dasa-balance" id="pp-dasa-balance"></p>
						<ol class="pp-dasa-list" id="pp-dasa-list"></ol>
						<p class="pp-duration-note"><?php echo $e($text['dasaCalcNote']); ?></p>
					</div>
				</section>
		</section>

		<section class="pp-screen" id="pp-screen-match" data-pp-screen="match" hidden>
			<h2 class="pp-subheading"><?php echo $e($text['matchTitle']); ?></h2>
			<p class="pp-for-bird"></p>
			<p class="pp-screen-intro"><?php echo $e($text['matchIntro']); ?></p>
			<div class="pp-card">
				<div class="pp-match-inputs">
					<label class="pp-control-field" for="pp-partner-star">
						<span><?php echo $e($text['partnerStar']); ?></span>
						<select id="pp-partner-star"><option value=""><?php echo $e($text['choose']); ?></option></select>
					</label>
					<label class="pp-control-field" for="pp-partner-paksha">
						<span><?php echo $e($text['partnerPaksha']); ?></span>
						<select id="pp-partner-paksha">
							<option value="WAXING"><?php echo $e($text['waxing']); ?></option>
							<option value="WANING"><?php echo $e($text['waning']); ?></option>
						</select>
					</label>
				</div>
				<div id="pp-match-result" aria-live="polite"></div>
			</div>
			<section class="pp-card">
				<h2><?php echo $e($text['marriageRulesTitle']); ?></h2>
				<ul class="pp-rules" id="pp-marriage-rules"></ul>
				<p class="pp-duration-note"><?php echo $e($text['matchNote']); ?></p>
			</section>
		</section>

		<section class="pp-screen" id="pp-screen-worship" data-pp-screen="worship" hidden>
			<h2 class="pp-subheading"><?php echo $e($text['worshipTitle']); ?></h2>
			<p class="pp-for-bird"></p>
			<p class="pp-screen-intro"><?php echo $e($text['worshipWhen']); ?></p>
			<div id="pp-worship"></div>
		</section>

		<section class="pp-screen" id="pp-screen-guide" data-pp-screen="guide" hidden>
			<section class="pp-card">
				<h2><?php echo $e($text['startTitle']); ?></h2>
				<ol class="pp-rules">
<?php foreach ($text['startSteps'] as $step) { ?>
					<li><?php echo $e($step); ?></li>
<?php } ?>
				</ol>
				<p><?php echo $e($text['howIntro']); ?></p>
			</section>
			<section class="pp-card">
				<h2><?php echo $e($text['termsTitle']); ?></h2>
				<dl class="pp-terms">
<?php foreach ($text['howTerms'] as $term) { ?>
					<dt><?php echo $e($term[0]); ?></dt>
					<dd><?php echo $e($term[1]); ?></dd>
<?php } ?>
				</dl>
			</section>
			<section class="pp-card">
				<h2><?php echo $e($text['rulesTitle']); ?></h2>
				<ol class="pp-rules" id="pp-book-rules"></ol>
				<p class="pp-duration-note" id="pp-book-source"></p>
				<p class="pp-duration-note"><?php echo $e($text['howNote']); ?></p>
			</section>
		</section>

		<section class="pp-screen" id="pp-screen-activities" data-pp-screen="activities" hidden>
			<p class="pp-screen-intro"><?php echo $e($text['activityScreenIntro']); ?></p>
			<div class="pp-activity-strengths" id="pp-activity-strengths"></div>
			<section class="pp-duration-section" aria-labelledby="pp-duration-title">
				<h2 id="pp-duration-title"><?php echo $e($text['durationTableTitle']); ?></h2>
				<div class="pp-duration-scroll" tabindex="0" role="region" aria-label="<?php echo $e($text['durationTableTitle']); ?>">
					<table class="pp-duration-table">
						<thead id="pp-duration-head"></thead>
						<tbody id="pp-duration-body"></tbody>
					</table>
				</div>
				<p class="pp-duration-note"><?php echo $e($text['durationTableNote']); ?></p>
			</section>
			<p class="pp-activity-order"><?php echo $e($text['activityOrder']); ?></p>
		</section>

		<section class="pp-screen" id="pp-screen-find" data-pp-screen="find" hidden>
			<section class="pp-card" aria-labelledby="pp-name-title">
				<h2 id="pp-name-title"><?php echo $e($text['byName']); ?></h2>
				<p class="pp-screen-intro"><?php echo $e($text['byNameIntro']); ?></p>
				<label class="pp-control-field" for="pp-name-input">
					<span><?php echo $e($text['typeName']); ?></span>
					<input id="pp-name-input" type="text" autocomplete="off" maxlength="60">
				</label>
				<div class="pp-sounds" id="pp-sounds" role="group" aria-label="<?php echo $e($text['byName']); ?>">
<?php foreach ($text['sounds'] as $sound) { ?>
					<button type="button" data-pp-sound="<?php echo $e($sound['letter']); ?>" aria-pressed="false"><strong><?php echo $e($sound['label']); ?></strong><small><?php echo $e($sound['examples']); ?></small></button>
<?php } ?>
				</div>
				<div id="pp-name-result" aria-live="polite"></div>
			</section>
			<section class="pp-card" aria-labelledby="pp-star-title">
				<h2 id="pp-star-title"><?php echo $e($text['byStar']); ?></h2>
				<p class="pp-screen-intro"><?php echo $e($text['byStarIntro']); ?></p>
				<div class="pp-duration-scroll"><table class="pp-duration-table" id="pp-star-table"></table></div>
			</section>
		</section>
	</main>
	</div>
	<script>
		window.panchaPakshiBoot = <?php echo json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
	</script>
	<script src="js/pancha-pakshi.js?v=<?php echo $assetVersion('js/pancha-pakshi.js'); ?>" defer></script>
</body>
</html>
