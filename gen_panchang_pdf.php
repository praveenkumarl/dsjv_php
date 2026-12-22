<?php
session_start();
require_once 'lib.php';
require_once __DIR__ . '/lang/lang.php';

$isDetailedMonthlyPanchang = !empty($isDetailedMonthlyPanchang);
$month = isset($_POST['month']) ? (int)$_POST['month'] : (isset($_GET['month']) ? (int)$_GET['month'] : 1);
$year = isset($_POST['year']) ? (int)$_POST['year'] : (isset($_GET['year']) ? (int)$_GET['year'] : date('Y'));
$place = isset($_POST['place']) ? $_POST['place'] : (isset($_COOKIE['panchang_place']) ? $_COOKIE['panchang_place'] : '');
$returnTo = '';
$requestedReturnTo = $_SERVER['REQUEST_METHOD'] === 'POST'
	? (isset($_POST['return_to']) ? $_POST['return_to'] : '')
	: (isset($_GET['return_to']) ? $_GET['return_to'] : '');
if (is_string($requestedReturnTo) && in_array($requestedReturnTo, array('new_panchang.php', 'gen_panchang_form.php'), true)) {
	$returnTo = $requestedReturnTo;
}
if ($isDetailedMonthlyPanchang && (!is_string($place) || trim(explode('|', $place, 2)[0]) === '')) {
	$place = 'Chennai|Asia/Kolkata';
}
$TZ = 'Asia/Kolkata';
if ($place && strpos($place, '|') !== false) {
	$parts = explode('|', $place);
	if (isset($parts[1]) && $parts[1] !== '') $TZ = $parts[1];
}

// Determine language (POST > GET > SESSION > COOKIE) and initialize translations
$detected_lang = 'tamil';
$languageCandidates = array(
	isset($_POST['lang']) ? $_POST['lang'] : null,
	isset($_GET['lang']) ? $_GET['lang'] : null,
	isset($_SESSION['language']) ? $_SESSION['language'] : null,
	isset($_COOKIE['language']) ? $_COOKIE['language'] : null
);
foreach ($languageCandidates as $languageCandidate) {
	if (!is_string($languageCandidate)) {
		continue;
	}
	$languageCandidate = strtolower(trim($languageCandidate));
	if (in_array($languageCandidate, array('english', 'tamil'), true)) {
		$detected_lang = $languageCandidate;
		break;
	}
}
init_language($detected_lang);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auto_download']) && $_POST['auto_download'] === '1') {
	$redirectParams = array(
		'month' => $month,
		'year' => $year,
		'place' => is_string($place) ? $place : '',
		'lang' => $detected_lang
	);
	$redirectParams['auto_download'] = '1';
	if ($returnTo !== '') {
		$redirectParams['return_to'] = $returnTo;
	}
	header('Location: ' . $_SERVER['SCRIPT_NAME'] . '?' . http_build_query($redirectParams, '', '&', PHP_QUERY_RFC3986), true, 303);
	exit;
}

// Month name via translation keys (greg_month_1..12)
$monthName = __('greg_month_' . (int)$month);
$placeParts = explode('|', (string)$place);
$cityName = trim($placeParts[0]);

date_default_timezone_set($TZ);

$monthlySunTimes = array();
$monthlyLatitude = null;
$monthlyLongitude = null;
if ($cityName !== '') {
	$conn = dbConnect('');
	if ($conn instanceof mysqli) {
		$stmt = $conn->prepare('SELECT Latitude, Longitude FROM world_cities WHERE Place = ? AND TZ = ? LIMIT 1');
		$stmt->bind_param('ss', $cityName, $TZ);
		$stmt->execute();
		$stmt->bind_result($monthlyLatitude, $monthlyLongitude);
		$stmt->fetch();
		$stmt->close();
		dbDisconnect($conn);
	}
}

if (is_numeric($monthlyLatitude) && is_numeric($monthlyLongitude)) {
	$DEBUG = 0;
	$g_agas = null;
	$daysInMonth = (int)date('t', strtotime(sprintf('%04d-%02d-01', $year, $month)));
	for ($day = 1; $day <= $daysInMonth; $day++) {
		$date = sprintf('%04d-%02d-%02d', $year, $month, $day);
		$dateTimestamp = strtotime($date);
		$sunrise = getSunrise($dateTimestamp, (float)$monthlyLatitude, (float)$monthlyLongitude);
		$sunset = getSunset($dateTimestamp, (float)$monthlyLatitude, (float)$monthlyLongitude);
		if (!is_string($sunrise) || $sunrise === '' || !is_string($sunset) || $sunset === '') {
			continue;
		}

		$today_sunrise = $date . ' ' . $sunrise;
		$today_sunset = $date . ' ' . $sunset;
		$dayofweek = (int)date('w', $dateTimestamp);
		$g_agas = null;
		$monthlySunTimes[$date] = array(
			'sunrise' => $sunrise,
			'sunset' => $sunset,
			'rahu' => getRahuKaalam(),
			'ema' => getEmaKantam(),
			'kuligai' => getKulikai(),
			'abhijit' => getAbhijit()
		);
	}
}

$panchangTitle = htmlspecialchars($isDetailedMonthlyPanchang ? __('detailed_monthly_panchang') : __('panchangam'), ENT_QUOTES, 'UTF-8');
$monthYearLabel = htmlspecialchars($monthName . ' ' . $year, ENT_QUOTES, 'UTF-8');
$placeLabel = htmlspecialchars($cityName, ENT_QUOTES, 'UTF-8');
$timezoneLabel = htmlspecialchars($TZ, ENT_QUOTES, 'UTF-8');
$officeProfile = isset($_SESSION['userinfo']) && is_array($_SESSION['userinfo']) ? $_SESSION['userinfo'] : array();
$officeName = isset($officeProfile['office_name']) ? trim((string)$officeProfile['office_name']) : '';
$officeContact = isset($officeProfile['office_contact']) ? trim((string)$officeProfile['office_contact']) : '';
$officeNameEscaped = htmlspecialchars($officeName, ENT_QUOTES, 'UTF-8');
$officeContactEscaped = htmlspecialchars($officeContact, ENT_QUOTES, 'UTF-8');
?>

<!doctype html>
<html lang="<?php echo is_english() ? 'en' : 'ta'; ?>" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="https://html5-templates.com/" />
    <title><?php echo htmlspecialchars(__('panchangam') . ' - ' . $monthName . ' ' . $year, ENT_QUOTES); ?></title>
    <meta name="description" content="One stop website for Astrology">
	<meta name="pdf-exportable" content="true">
	
	<link rel="stylesheet" href="css/main.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/onepage_panchang_style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/panchang-pdf.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/astro-report-pdf.css?<?php echo date('ymdhis'); ?>">
   <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
   <script src="html2pdf.bundle.min.js" type="text/javascript"></script>
	<script>
		var PDF_FILENAME = <?php echo json_encode(($isDetailedMonthlyPanchang ? 'Detailed-Panchang_' : 'Monthly-Panchang_') . date('M-Y', mktime(0, 0, 0, (int)$month, 1, (int)$year)) . '.pdf'); ?>;
		var AUTO_DOWNLOAD = <?php echo (isset($_POST['auto_download']) && $_POST['auto_download'] === '1') || (isset($_GET['auto_download']) && $_GET['auto_download'] === '1') ? 'true' : 'false'; ?>;
		var AUTO_RETURN_URL = <?php echo json_encode($returnTo); ?>;
	</script>
	<script src="pdf_bridge.js?v=<?php echo filemtime(__DIR__ . '/pdf_bridge.js'); ?>" type="text/javascript"></script>
	<script src="panchang.js?<?php echo date('ymdhis'); ?>"></script>
	<script src="my_panchang.js?<?php echo date('ymdhis'); ?>"></script>
	<script src="detailed_monthly_panchang.js?<?php echo filemtime(__DIR__ . '/detailed_monthly_panchang.js'); ?>"></script>
	<script>
		function reportMonthlyPanchangPdfCompletion(success) {
			if (window.parent !== window) {
				window.parent.postMessage({
					type: 'monthly-panchang-pdf-complete',
					success: success
				}, window.location.origin);
			}
		}

		window.addEventListener('load', async function() {
			var reportReady = await window.monthlyPanchangReady;
			if (!reportReady) {
				if ((AUTO_DOWNLOAD || window.FlutterPdfBridge) && window.parent === window) window.alert(L_MONTHLY_ERROR);
				reportMonthlyPanchangPdfCompletion(false);
				return;
			}
			if (!AUTO_DOWNLOAD && !window.FlutterPdfBridge) return;
			var generated = await generatePDF();
			reportMonthlyPanchangPdfCompletion(generated);
			if (!generated && AUTO_DOWNLOAD && !window.FlutterPdfBridge && window.parent === window) {
				window.alert('Unable to download the monthly Panchang PDF. Please try again.');
				return;
			}
			if (generated && AUTO_DOWNLOAD && !window.FlutterPdfBridge && AUTO_RETURN_URL) {
				await new Promise(function(resolve) { window.setTimeout(resolve, 1000); });
				window.location.replace(AUTO_RETURN_URL);
			}
		}, { once: true });
	</script>
<script src="js/date-display.js?v=1"></script>
<script src="js/pdf-loader.js?v=2"></script>
</head>
<body class="astro-pdf-report astro-pdf-report--monthly-panchang<?php echo $isDetailedMonthlyPanchang ? ' astro-pdf-report--detailed-monthly-panchang' : ''; ?> theme-panchang-light">

<?php if ($isDetailedMonthlyPanchang): ?>
<div id="monthlyPanchangLoadingOverlay" class="monthly-panchang-loading-overlay" role="status" aria-live="polite" aria-atomic="true">
	<div class="monthly-panchang-loading-card">
		<span class="monthly-panchang-loading-spinner" aria-hidden="true"></span>
		<strong id="monthlyPanchangLoadingMessage"><?php echo htmlspecialchars(__('monthly_panchang_loading'), ENT_QUOTES, 'UTF-8'); ?></strong>
	</div>
</div>
<?php endif; ?>

<div id="onepage">
<header class="monthly-panchang-header">
	<div class="monthly-panchang-brand">
		<strong><span>PNK</span> <span class="monthly-brand-accent">ASTRO</span></strong>
		<small>DSJV</small>
		<?php if ($officeNameEscaped !== ''): ?><span class="monthly-office-name"><?php echo $officeNameEscaped; ?></span><?php endif; ?>
		<?php if ($officeContactEscaped !== ''): ?><span class="monthly-office-contact"><?php echo $officeContactEscaped; ?></span><?php endif; ?>
	</div>
	<div class="monthly-panchang-title">
		<h1><?php echo $panchangTitle; ?></h1>
		<p><?php echo $monthYearLabel; ?></p>
	</div>
	<div class="monthly-panchang-location">
		<span><?php echo htmlspecialchars(__('place'), ENT_QUOTES, 'UTF-8'); ?></span>
		<strong><?php echo $placeLabel !== '' ? $placeLabel : '&mdash;'; ?></strong>
		<small><?php echo $timezoneLabel; ?></small>
	</div>
</header>
<script>

	var timezone = <?php echo json_encode($TZ, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
	var MONTHLY_PLACE = <?php echo json_encode((string)$place, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
	var MONTHLY_DETAILED = <?php echo $isDetailedMonthlyPanchang ? 'true' : 'false'; ?>;
	//const year = 1976;
	//const month = 7;  //1 - jan
	const year = <?php echo (int)$year; ?>;
	const month = <?php echo (int)$month; ?>;  //1 - jan
	var MONTHLY_SUN_TIMES = <?php echo json_encode($monthlySunTimes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
	
<?php if (is_english()): ?>
// Override Tamil arrays with English equivalents for PDF when language is English
zn = ["Mesha","Vrushabha","Mithuna","Karkataka","Simha","Kanya","Tula","Vrushchika","Dhanu","Makara","Kumbha","Meena"];
wd = ["Sunday","Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
naks = ["Ashwini","Bharani","Krittika","Rohini","Mrigashira","Ardra","Punarvasu","Pushya","Ashlesha","Magha","Purva Phalguni","Uttara Phalguni","Hasta","Chitra","Swati","Vishakha","Anuradha","Jyeshta","Mula","Purva Ashadha","Uttara Ashadha","Shravana","Dhanishta","Shatabhisha","Purva Bhadrapada","Uttara Bhadrapada","Revathi"];
tith = ["Prathame","Thwithiya","Thrithiya","Chathurthi","Panchami","Sashti","Saptami","Ashtami","Navami","Dashami","Ekadashi","Dwadashi","Thrayodashi","Chaturdashi","Poornima","Prathame","Thwithiya","Thrithiya","Chathurthi","Panchami","Sashti","Saptami","Ashtami","Navami","Dashami","Ekadashi","Dwadashi","Thrayodashi","Chaturdashi","Amavasya"];
kar = ["Bava","Baalaava","Koulava","Thaithulai","Vathai","Karasai","Vanisai","Patharai","Sakuni","Sadhushpaadha","Naakava","Kimstukkina"];
yog = ["Vishkambham","Preethi","Aayushman","Saubhaghyam","Shobhanam","Adhikandam","Sugarmam","Thiruthi","Soolam","Kandam","Viruthi","Dhruvam","Vyaghatham","Harshanam","Vajram","Siddhi","Vyateepatham","Variyan","Parigham","Shivam","Siddham","Saadhyam","Shubham","Subram","Brahmiyam","Aindram","Vaidhriti"];
<?php endif; ?>

	// Localized label variables from server-side translations
	var L_DATE = <?php echo json_encode(__('date')); ?>;
	var L_PLACE = <?php echo json_encode(__('place')); ?>;
	var L_WEEKDAY = <?php echo json_encode(__('weekday')); ?>;
	var L_NAKSHATRA = <?php echo json_encode(__('nakshatra')); ?>;
	var L_TITHI = <?php echo json_encode(__('thithi')); ?>;
	var L_KARANAM = <?php echo json_encode(__('karanam')); ?>;
	var L_YOGA = <?php echo json_encode(__('yogam')); ?>;
	var L_RASI = <?php echo json_encode(__('rasi')); ?>;
	var L_TAMIL_DATE = <?php echo json_encode(__('tamil_date')); ?>;
	var L_AMRITHATHI_YOGAM = <?php echo json_encode(__('amirthathi') . ' ' . __('yogam')); ?>;
	var L_NAKSHATRA_DIRECTION = <?php echo json_encode(__('nakshatra_direction')); ?>;
	var L_NETHRAM = <?php echo json_encode(__('nethram')); ?>;
	var L_JEEVAN = <?php echo json_encode(__('jeevan')); ?>;
	var L_THITHI_SOONYAM = <?php echo json_encode(__('thithi_soonyam')); ?>;
	var L_CHANDRAASHTAMAM = <?php echo json_encode(__('chandraashtamam')); ?>;
	var L_KARI_NAAL = <?php echo json_encode(__('kari_naal')); ?>;
	var L_THANIYA_DAY = <?php echo json_encode(__('thaniya_day')); ?>;
	var L_MONTHLY_ERROR = <?php echo json_encode(__('monthly_panchang_data_error')); ?>;
	var L_MONTHLY_PDF_GENERATING = <?php echo json_encode(__('monthly_panchang_pdf_generating')); ?>;
	var L_DAILY_TIMINGS = <?php echo json_encode(__('daily_timings')); ?>;
	var L_SUNRISE = <?php echo json_encode(__('sunrise')); ?>;
	var L_SUNSET = <?php echo json_encode(__('sunset')); ?>;
	var L_RAHU = <?php echo json_encode(__('rahu_kaalam')); ?>;
	var L_EMA = <?php echo json_encode(__('ema_kantam')); ?>;
	var L_KULIGAI = <?php echo json_encode(__('kuligai_time')); ?>;
	var L_ABHIJIT = <?php echo json_encode(__('abhijit_time')); ?>;
	var L_FROM = <?php echo json_encode(__('from')); ?>;
	var L_TO = <?php echo json_encode(__('to')); ?>;
	var L_AFTER = <?php echo json_encode(__('after')); ?>;
	var L_PAKSHA_SUK = <?php echo json_encode(__('paksha_suk')); ?>;
	var L_PAKSHA_KRI = <?php echo json_encode(__('paksha_kri')); ?>;
	var L_PAKSHA_SUK_ABBR = <?php echo json_encode(__('paksha_suk_abbr')); ?>;
	var L_PAKSHA_KRI_ABBR = <?php echo json_encode(__('paksha_kri_abbr')); ?>;
	var IS_ENGLISH = <?php echo is_english() ? 'true' : 'false'; ?>;

</script>

<div id="panchangContainer"></div>
<script>
	window.monthlyPanchangReady = generatePanchang(<?php echo $month; ?>, <?php echo $year; ?>).catch(function(error) {
		console.error('Monthly Panchang generation failed.', error);
		var container = document.getElementById('panchangContainer');
		if (container) {
			container.textContent = L_MONTHLY_ERROR;
			container.setAttribute('role', 'alert');
		}
		var loadingOverlay = document.getElementById('monthlyPanchangLoadingOverlay');
		if (loadingOverlay) loadingOverlay.hidden = true;
		return false;
	});
</script>

<?php if ($isDetailedMonthlyPanchang): ?>
<label class="monthly-panchang-pdf-controls hide-in-pdf" for="monthlyPanchangPrintMode">
	<span>PDF color</span>
	<select id="monthlyPanchangPrintMode" aria-label="PDF color">
		<option value="color">Color</option>
		<option value="bw">Black &amp; white</option>
	</select>
</label>
<?php endif; ?>

<footer class="PageFooter monthly-panchang-footer">
	<span>DSJV | PNK Astro Labs</span>
	<span><?php echo $panchangTitle . ' | ' . $monthYearLabel; ?></span>
</footer>
</body>
</html>
