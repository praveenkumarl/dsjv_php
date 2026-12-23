<?php
require_once __DIR__ . '/lib.php';

$phone = isset($_SESSION['phone']) ? $_SESSION['phone'] : "9999999999";
unset($_SESSION['menu_clicked']);
$menuClicked =false;

$key = '';

if(!isset($_COOKIE['key'])){
	$key = isset($_GET['key']) ? $_GET['key'] : "";
	setcookie('key', $key, strtotime('+1 days'));
	debug ("no cookie");
}
elseif($_COOKIE['key']==""){
	unset($_COOKIE['key']);
	$key = isset($_COOKIE['key']) ? $_COOKIE['key'] : "";
	setcookie('key', $key, strtotime('+1 days'));
	debug("cookie updated");
}
else{
	$key = isset($_COOKIE['key']) ? $_COOKIE['key'] : "";
	debug ("cookie exists");
}

//dummy user info
$userInfo=['name'=>'Freeuser','phone'=>'9999999999','user_type'=>'FREE', 'expiry_date'=>'01-01-1970'];

if(isMobile() and $key){
	$userInfo = getUserInfo_mobile($key);
	
	if(!empty($userInfo)){
		$_SESSION['logged']=true;
		$_SESSION['userinfo']=$userInfo;
	}
	else{ // if no user exists in databse force the user to register first
		$registerUrl = 'new_registration_mobile.php?notice=register&key=' . rawurlencode($key);
		if (!headers_sent()) {
			header('Location: ' . $registerUrl);
		} else {
			echo '<script>window.location.replace(' . json_encode($registerUrl, JSON_HEX_TAG) . ');</script>';
		}
		exit;
	}
}
elseif(isMobile() and isset($_COOKIE['key'])){
	$_SESSION['logged']=true;
	$userInfo = getUserInfo_mobile($_COOKIE['key']);
	$_SESSION['userinfo']=$userInfo;
}
elseif(!strcmp($phone,"9999999999")==0){
	$_SESSION['logged']=true;
	$userInfo = getUserInfo_web($phone);
	$_SESSION['userinfo']=$userInfo;
}
elseif(isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'],'admin.php')>0){ //this else is to allow login from admin page for other users (Act As)
	$userInfo = getUserInfo_mobile($_GET['key']);
	
	if(!empty($userInfo)){
		$_SESSION['logged']=true;
		$_SESSION['userinfo']=$userInfo;
	}
	else{ // if no user exists in databse force the user to register first
		$registerUrl = 'new_registration_mobile.php?notice=register&key=' . rawurlencode($key);
		if (!headers_sent()) {
			header('Location: ' . $registerUrl);
		} else {
			echo '<script>window.location.replace(' . json_encode($registerUrl, JSON_HEX_TAG) . ');</script>';
		}
		exit;
	}
}
else{
	$_SESSION['logged']=true;
	$_SESSION['userinfo']=$userInfo;
}

$_SESSION['user_type'] = isset($userInfo['user_type']) ? $userInfo['user_type'] : "FREE";
$_SESSION['phone'] = isset($userInfo['phone']) ? $userInfo['phone'] : 1;

$migrationCode = null;
$sessionImei = isset($_SESSION['userinfo']['imei']) ? trim((string)$_SESSION['userinfo']['imei']) : '';
$requestImei = trim((string)$key);
if (isLogged() && $sessionImei !== '' && $requestImei !== '' && hash_equals($sessionImei, $requestImei)) {
	$migrationHelper = __DIR__ . DIRECTORY_SEPARATOR . 'AI generated'
		. DIRECTORY_SEPARATOR . 'device_migration' . DIRECTORY_SEPARATOR . 'migration.php';
	if (is_file($migrationHelper)) {
		try {
			require_once $migrationHelper;
			$migrationCode = mig_code_for_legacy_imei(mig_connect(), $sessionImei);
		} catch (Throwable $exception) {
			error_log('index.php: migration banner unavailable: ' . $exception->getMessage());
		}
	} else {
		error_log('index.php: migration banner skipped because the migration helper is missing.');
	}
}

$currentLanguage = isset($_COOKIE['language']) ? strtolower($_COOKIE['language']) : 'tamil';
require_once "lang/lang.php";
init_language($currentLanguage);
$landingUserInfo = isset($_SESSION['userinfo']) && is_array($_SESSION['userinfo'])
	? $_SESSION['userinfo']
	: array();
$landingFavoritesStorageKey = getApplicationFavoritesStorageKey($landingUserInfo);
$landingFavoriteModulesJson = htmlspecialchars(json_encode(getApplicationFavoriteModules($currentLanguage), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
$landingExpiryDate = isset($landingUserInfo['expiry_date']) ? (string)$landingUserInfo['expiry_date'] : '';
$landingExpiryDateDisplay = '';
if ($landingExpiryDate !== '') {
	$landingExpiryTimestamp = strtotime($landingExpiryDate);
	$landingExpiryDateDisplay = ($landingExpiryTimestamp !== false) ? date('d-m-Y', $landingExpiryTimestamp) : '';
}
$landingPlace = isset($landingUserInfo['place']) ? trim((string)$landingUserInfo['place']) : '';
$landingTimezone = isset($landingUserInfo['tz']) ? trim((string)$landingUserInfo['tz']) : '';
$landingPlaceParts = explode('|', $landingPlace);
if (count($landingPlaceParts) > 1) {
	if ($landingTimezone === '') {
		$landingTimezone = trim($landingPlaceParts[1]);
	}
	$landingPlace = trim($landingPlaceParts[0]);
}
$landingPanchangPlace = ($landingPlace !== '' && $landingTimezone !== '')
	? $landingPlace . '|' . $landingTimezone
	: '';
$landingSavedBirthCharts = array();
$landingChartPhone = isset($landingUserInfo['phone']) ? trim((string)$landingUserInfo['phone']) : '';
if (!isFreeUser($_SESSION['user_type']) && $landingChartPhone !== '') {
	$dbConnectOutput = '';
	ob_start();
	$landingChartConnection = dbConnect('');
	$dbConnectOutput = ob_get_clean();
	if ($landingChartConnection instanceof mysqli) {
		$landingChartStatement = null;
		try {
			$landingChartStatement = $landingChartConnection->prepare(
				'SELECT rowid, name, place, birth_date, birth_time FROM birth_chart WHERE phone = ? ORDER BY rowid DESC'
			);
			$landingChartStatement->bind_param('s', $landingChartPhone);
			$landingChartStatement->execute();
			$landingChartStatement->bind_result($chartRowId, $chartName, $chartPlace, $chartBirthDate, $chartBirthTime);
			while ($landingChartStatement->fetch()) {
				$landingSavedBirthCharts[] = array(
					'rowid' => (int)$chartRowId,
					'name' => (string)$chartName,
					'place' => (string)$chartPlace,
					'birth_date' => (string)$chartBirthDate,
					'birth_time' => (string)$chartBirthTime
				);
			}
		} catch (mysqli_sql_exception $exception) {
			$landingSavedBirthCharts = array();
			error_log('Index saved birth chart lookup failed: ' . $exception->getMessage());
		} finally {
			if ($landingChartStatement instanceof mysqli_stmt) {
				$landingChartStatement->close();
			}
			dbDisconnect($landingChartConnection);
		}
	} else {
		error_log('Index saved birth chart lookup could not connect to the database: ' . trim($dbConnectOutput));
	}
}
$landingPanchangLoading = '...';
$landingPanchang = ($currentLanguage === 'english')
	? array(
		array('Tithi', $landingPanchangLoading, 'thithi'),
		array('Nakshatra', $landingPanchangLoading, 'nakshatra'),
		array('Yoga', $landingPanchangLoading, 'yoga'),
		array('Karana', $landingPanchangLoading, 'karanam')
	)
	: array(
		array(__('thithi'), $landingPanchangLoading, 'thithi'),
		array(__('nakshatra'), $landingPanchangLoading, 'nakshatra'),
		array(__('yogam'), $landingPanchangLoading, 'yoga'),
		array(__('karanam'), $landingPanchangLoading, 'karanam')
	);
$landingInauspiciousPeriods = array(
	array(__('ema_kantam'), 'ema_kantam'),
	array(__('kuligai_time'), 'kuligai_time'),
	array(__('rahu_kaalam'), 'rahu_kaalam')
);
$landingUserType = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : 'FREE';
$landingUserType = strtoupper(trim((string)$landingUserType));
$landingIsAdmin = in_array($landingUserType, array('ADMIN', 'SUPER'), true);
$landingFavoriteHelpText = ($currentLanguage === 'english')
	? "Tap a module's star to add it to Favorites (up to 3)."
	: 'ஒரு தொகுதியை விருப்பமாகச் சேர்க்க, அதன் நட்சத்திரக் குறியைத் தேர்ந்தெடுக்கவும் (அதிகபட்சம் 3).';
$landingVisibleModules = array('jamakol', 'panchang', 'pancha_pakshi', 'numerology', 'matching', 'birth', 'tara', 'hora', 'prasannam', 'planet', 'rasi');
switch ($landingUserType) {
	case FREE:
	$landingVisibleModules = array();
		break;
	case BIRTH:
		$landingVisibleModules = array('birth');
		break;
	case MATCHING:
		$landingVisibleModules = array('matching', 'planet');
		break;
	case BIRTHMATCH:
		$landingVisibleModules = array('birth', 'matching', 'pancha_pakshi');
		break;
	case BIRTHPANCH:
		$landingVisibleModules = array('birth', 'panchang', 'pancha_pakshi', 'tara', 'hora');
		break;
	case BIRTHPANCHMATCH:
		$landingVisibleModules = array('birth', 'matching', 'panchang', 'pancha_pakshi', 'tara', 'hora', 'planet');
		break;
	case BIRTHTHARA:
		$landingVisibleModules = array('birth', 'pancha_pakshi', 'tara', 'planet');
		break;
	case PANCHANG:
		$landingVisibleModules = array('panchang', 'pancha_pakshi', 'tara', 'hora', 'planet');
		break;
	case JAMAKOL:
		$landingVisibleModules = array('jamakol', 'planet');
		break;
	case JAMA_MATCH:
		$landingVisibleModules = array('jamakol', 'matching', 'planet');
		break;
	case JAMA_BIRTH:
		$landingVisibleModules = array('jamakol', 'birth', 'pancha_pakshi', 'planet');
		break;
	case PRASANNAM:
		$landingVisibleModules = array('prasannam');
		break;
	case NUMEROLOGY:
		$landingVisibleModules = array('numerology');
		break;
	case PAID:
	case SUPER:
	case ADMIN:
		break;
}
$landingSettingsHref = ($landingUserType === 'SUPER') ? 'maintenance.php' : 'admin.php';
$landingToolDescriptions = ($currentLanguage === 'english')
	? array(
		'Answers for the question you ask',
		"Today's tithi and star",
		'Name and birth numbers',
		'Compare two birth charts',
		'Astrology for your birth time',
		'Star-based guidance',
		"Today's hora timings",
		'A live prasannam reading',
		'The role of each planet',
		'Daily timing guidance from the five birds'
	)
	: array(
		'கேட்ட நேரத்தின் பதில்',
		'இன்றைய திதி, நட்சத்திரம்',
		'பெயர் மற்றும் பிறந்த எண்',
		'இரு ஜாதகங்களின் ஒப்பீடு',
		'பிறந்த நேரத்தின் கணிப்பு',
		'நட்சத்திர பலன்',
		'இன்றைய ஹோரை நேரம்',
		'நேரடி பிரசன்ன குறிப்பு',
		'ஒவ்வொரு கிரகத்தின் பொறுப்பு',
		'ஐந்து பட்சிகளின் தினசரி கால வழிகாட்டி'
	);

?>
<?php
// Announcement message logic
require_once "db.php";
$announcement_msg = "";
date_default_timezone_set('Asia/Kolkata'); // Ensure correct timezone
try {
	$conn = dbConnect(0);
	if ($conn instanceof mysqli) {
		$today = date('Y-m-d');
		$sql = "SELECT message FROM announcement_msgs WHERE is_active=1 AND show_date<=? AND (expiry_date IS NULL OR expiry_date>=?) ORDER BY show_date DESC LIMIT 1";
		$stmt = $conn->prepare($sql);
		$stmt->bind_param('ss', $today, $today);
		$stmt->execute();
		$stmt->bind_result($msg);
		if ($stmt->fetch()) {
			$announcement_msg = $msg;
		}
		$stmt->close();
		dbDisconnect($conn);
	} else {
		error_log('index.php: announcement lookup skipped because the database connection failed.');
	}
} catch (mysqli_sql_exception $e) {
	error_log('index.php: announcement lookup failed: ' . $e->getMessage());
	if (isset($conn) && $conn instanceof mysqli) {
		dbDisconnect($conn);
	}
}
?>

<!doctype html>
<html lang="<?php echo ($currentLanguage === 'english') ? 'en' : 'ta'; ?>" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link rel="canonical" href="https://html5-templates.com/" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">	
    <link href="https://fonts.googleapis.com/css2?family=Catamaran:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@400;500;600&family=Noto+Serif+Tamil:wght@600;700&family=Noto+Sans:wght@400;500&family=Noto+Serif:wght@600&display=swap" rel="stylesheet">

    <title>DSJV app</title>
    <meta name="description" content="One stop website for Jamakol Prasannam">
	
	<link rel="stylesheet" href="css/main.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/chart_style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/landing-theme.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/client_theme_css.php">
		<link rel="stylesheet" href="css/index-modern.css?<?php echo date('ymdhis'); ?>">
	
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/hammer.js/2.0.8/hammer.min.js"></script>

    
	<!-- <div id="google_translate_element"></div>
	<script type="text/javascript">
	function googleTranslateElementInit() {
	  new google.translate.TranslateElement({pageLanguage: 'ta', includedLanguages: 'en,hi,te,kn,ml', layout: google.translate.TranslateElement.InlineLayout.SIMPLE}, 'google_translate_element');
	}
	</script>
	<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script> -->
    <script src="script.js?<?php echo date('ymdhis'); ?>"></script>
	<script src="common.js?<?php echo date('ymdhis'); ?>"></script>
    <script type="text/javascript">
 

	function init(){
		//generateServerIssueAlert();
		<?php if (!isFreeUser($_SESSION['user_type'])) { ?>
		generateExpiryAlert();
		<?php } ?>
	}
		
	document.onreadystatechange = function() {
		
		if(document.getElementById('dummy') != null){	//chart not loaded
			document.querySelector("#loader").style.display = "none";
			document.getElementById("msg").style.visibility = "hidden";
			
		}
		else{
			//document.querySelector("body").style.visibility = "hidden";
			if(document.querySelector("#loader"))
				document.querySelector("#loader").style.visibility = "visible";
			
			if(document.querySelector("msg"))
			document.getElementById("msg").style.visibility = "visible";
			
		}
		
		checkDefaultHome();
	};
	

document.addEventListener('DOMContentLoaded', function () {
    handleSwipe();
});

function handleSwipe(){
	const bodyElement = document.body;
    const hammer = new Hammer(bodyElement);

    // Listen for swipe events
    hammer.on('swipe', function (event) {
        switch (event.direction) {
            case Hammer.DIRECTION_LEFT:
                console.log('Left swipe detected');
				window.location.href = 'current_jamakol_chart.php';
                break;
            case Hammer.DIRECTION_RIGHT:
                console.log('Right swipe detected');
				window.location.href = 'new_panchang.php';
                break;
            case Hammer.DIRECTION_UP:
                console.log('Up swipe detected');
				window.location.href = 'hora.php';
                break;
            case Hammer.DIRECTION_DOWN:
                console.log('Down swipe detected');
				window.location.href = 'star_thaara_palan.php';
                break;
        }
    });
}

	function generateExpiryAlert() {
		var expiry_date_str = <?php echo json_encode($landingExpiryDateDisplay, JSON_UNESCAPED_UNICODE); ?>;
		var expiry_date_parts = expiry_date_str.split('-');
		var expiry_date = new Date(expiry_date_parts[2], expiry_date_parts[1] - 1, expiry_date_parts[0]);
		var today = new Date();
		today.setHours(0, 0, 0, 0);

		// Calculate the difference in milliseconds
		var timeDiff = expiry_date - today;
		var daysLeft = Math.ceil(timeDiff / (1000 * 60 * 60 * 24));

		//if (daysLeft > 0 && daysLeft <= 30) {
		if (daysLeft <= 30) {
			// Get the last shown time from localStorage
			var lastShownTime = localStorage.getItem('expiryAlertLastShown');
			var currentTime = new Date().getTime();

			if (lastShownTime && currentTime - lastShownTime < 1 * 60 * 60 * 1000) {
				// If last shown is within the last 2 hours, do nothing
				return;
			}

			// Update localStorage with the current time
			localStorage.setItem('expiryAlertLastShown', currentTime);

			var formatted_expiry_date = expiry_date_parts[0] + '-' + expiry_date_parts[1] + '-' + expiry_date_parts[2];
			if(daysLeft > 0){
				var message_tam = 'இன்னும் ' + daysLeft + ' நாட்களே உள்ளன!!!.<BR>DSJV App ன் உங்கள் சந்தா ' + formatted_expiry_date + ' அன்று முடிகிறது. நீட்டிக்க நிர்வாகியைத் தொடர்பு கொள்ளவும்.<BR> &#128241; திருமதி. சௌம்யா<BR>(+91 7305731547)';
				var message = 'Only ' + daysLeft + ' days left!!!.<BR>Your DSJV App subscription is going to expire on ' + formatted_expiry_date + '. Please contact admin to extend. <BR>&#128241; Mrs. Sowmya<BR>(+91 7305731547)';
			}
			else{
				var message_tam = 'உங்கள் DSJV App ன் சந்தா ' + formatted_expiry_date + ' அன்று முடிந்துவிட்டது. புதுப்பிக்க நிர்வாகியைத் தொடர்பு கொள்ளவும்.<BR> &#128241; திருமதி. சௌம்யா (+91 7305731547>';
				var message = 'Your DSJV App subscription expired on <BR>' + formatted_expiry_date + '. Please contact admin to renew. <BR> &#128241; Mrs. Sowmya<BR>(+91 7305731547)';
			}

			var html_str = '<div class="expiry-box">';
			html_str += '<button class="close-btn" onclick="closeTable()" aria-label="Close alert">X</button>';
			html_str += '<SPAN style="color:#F5C542; font-size:22px; font-weight:800">IMPORTANT ALERT</SPAN><BR><BR>';
			html_str += message_tam + '<br><br>' + message + '</div>';

			document.getElementById('expiryAlertDiv').innerHTML = html_str;
			document.getElementById('expiryAlertDiv').style.display = 'block';
		}
	}
	
	function generateServerIssueAlert() {
			var html_str = '<div class="table-container">';
			html_str += '<div class="scrollable-table">';
			html_str += '<center><div class="divTable blueTable" style="width:100%;height:100%">';
			html_str += '<div class="divTableRow"><div class="divExpiryAlertHeading"><BR><BR><SPAN style="color:red; font-size: 26px">***UPDATE***<BR>There is an issue in the server which is causing this error. Working with service provider. Server பிரச்சினை இருப்பதால் app வேலை செய்யவில்லை. சர்வர் கம்பெனியுடன் வேலை செய்துகொண்டுள்ளேன். விரைவில் சரி செய்யப்படும்.</SPAN><BR><BR>' + '</div></div>';
			html_str += '</div></div></div>';

			document.getElementById('expiryAlertDiv').innerHTML = html_str;
			document.getElementById('expiryAlertDiv').style.display = 'block';
	}


	function closeTable() {
		document.getElementById('expiryAlertDiv').style.display = 'none';
	}

		
    </script>
<style>
.migration-overlay[hidden] { display: none; }
.migration-overlay {
    position: fixed;
    inset: 0;
    z-index: 10000;
    display: grid;
    place-items: center;
    padding: 18px;
    background: rgba(15, 23, 42, .68);
}
.migration-dialog {
    position: relative;
    width: min(100%, 410px);
    padding: 28px 24px 22px;
    border-top: 4px solid #6b4eff;
    border-radius: 14px;
    background: #fff;
    color: #202033;
    box-shadow: 0 20px 60px rgba(0, 0, 0, .28);
    text-align: center;
}
.migration-dialog h2 { margin: 0 28px 10px; font-size: 21px; }
.migration-dialog p { margin: 0 0 14px; line-height: 1.5; }
.migration-close {
    position: absolute;
    top: 8px;
    right: 10px;
    border: 0;
    background: transparent;
    color: #555;
    font-size: 26px;
    cursor: pointer;
}
.migration-code-row { display: flex; gap: 8px; }
.migration-code-row input {
    min-width: 0;
    flex: 1;
    padding: 11px 8px;
    border: 1px solid #c9c8d6;
    border-radius: 7px;
    color: #25213b;
    font: 700 20px/1.2 monospace;
    letter-spacing: .08em;
    text-align: center;
}
.migration-code-row button {
    padding: 0 13px;
    border: 0;
    border-radius: 7px;
    background: #4634a5;
    color: #fff;
    font-weight: 700;
    cursor: pointer;
}
.migration-code-row button:focus-visible,
.migration-close:focus-visible,
.migration-code-row input:focus-visible { outline: 3px solid #a68cff; outline-offset: 2px; }
.migration-dialog .migration-copy-status { min-height: 1.3em; margin: 8px 0; color: #315d3b; font-size: 13px; }
.migration-dialog .migration-code-note { margin: 8px 0 0; color: #5b5b69; font-size: 13px; }
@media (max-width: 420px) {
    .migration-dialog { padding: 26px 18px 18px; }
    .migration-code-row { flex-direction: column; }
    .migration-code-row button { min-height: 42px; }
}
</style>
<script src="js/date-display.js?v=1"></script>
</head>

<body class="theme-landing theme-index-preview" onLoad="init();">
<?php if ($migrationCode !== null) { ?>
<div class="migration-overlay" id="migrationOverlay" role="dialog" aria-modal="true"
    aria-labelledby="migrationOverlayTitle" aria-describedby="migrationOverlayDescription">
    <section class="migration-dialog">
        <button class="migration-close" id="closeMigrationOverlay" type="button"
            aria-label="<?php echo ($currentLanguage === 'english') ? 'Close migration prompt' : 'மூடு'; ?>">&times;</button>
        <h2 id="migrationOverlayTitle"><?php echo ($currentLanguage === 'english') ? 'Move to the new DSJV app' : 'புதிய DSJV செயலிக்கு மாறுங்கள்'; ?></h2>
        <p id="migrationOverlayDescription"><?php echo ($currentLanguage === 'english') ? 'Enter this code in the new app:' : 'புதிய செயலியில் இந்த குறியீட்டை உள்ளிடவும்:'; ?></p>
        <div class="migration-code-row">
            <input id="migrationCodeValue" type="text" readonly
                aria-label="<?php echo ($currentLanguage === 'english') ? 'Migration code' : 'மாற்றுக் குறியீடு'; ?>"
                value="<?php echo htmlspecialchars(mig_format($migrationCode), ENT_QUOTES, 'UTF-8'); ?>">
            <button id="copyMigrationCode" type="button"><?php echo ($currentLanguage === 'english') ? 'Copy code' : 'குறியீட்டை நகலெடு'; ?></button>
        </div>
        <p class="migration-copy-status" id="migrationCopyStatus" role="status" aria-live="polite"></p>
        <p class="migration-code-note"><?php echo ($currentLanguage === 'english') ? 'Keep this code private. It expires in ' . (int)MIG_CODE_TTL_DAYS . ' days.' : 'இந்த குறியீட்டை ரகசியமாக வைத்திருங்கள். இது ' . (int)MIG_CODE_TTL_DAYS . ' நாட்களில் காலாவதியாகும்.'; ?></p>
    </section>
</div>
<script>
(function () {
    var overlay = document.getElementById('migrationOverlay');
    var code = document.getElementById('migrationCodeValue');
    var status = document.getElementById('migrationCopyStatus');
    var copyButton = document.getElementById('copyMigrationCode');
    var closeButton = document.getElementById('closeMigrationOverlay');
    if (!overlay || !code || !status || !copyButton || !closeButton) return;

    function closeOverlay() {
        overlay.hidden = true;
    }

    function copyFallback() {
        code.focus();
        code.select();
        code.setSelectionRange(0, code.value.length);
        var copied = false;
        try {
            copied = document.execCommand('copy');
        } catch (error) {
            copied = false;
        }
        status.textContent = copied
            ? <?php echo json_encode(($currentLanguage === 'english') ? 'Code copied.' : 'குறியீடு நகலெடுக்கப்பட்டது.', JSON_UNESCAPED_UNICODE); ?>
            : <?php echo json_encode(($currentLanguage === 'english') ? 'Copy failed. Select the code and copy it manually.' : 'நகலெடுக்க முடியவில்லை. குறியீட்டைத் தேர்ந்தெடுத்து நகலெடுக்கவும்.', JSON_UNESCAPED_UNICODE); ?>;
    }

    copyButton.addEventListener('click', function () {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(code.value).then(function () {
                status.textContent = <?php echo json_encode(($currentLanguage === 'english') ? 'Code copied.' : 'குறியீடு நகலெடுக்கப்பட்டது.', JSON_UNESCAPED_UNICODE); ?>;
            }).catch(copyFallback);
            return;
        }
        copyFallback();
    });
    closeButton.addEventListener('click', closeOverlay);
    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) closeOverlay();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeOverlay();
    });
})();
</script>
<?php } ?>
<?php if (!isFreeUser($_SESSION['user_type']) && !empty($announcement_msg)) { ?>
<div id="announcementOverlay" onclick="this.style.display='none'">
	<div onclick="event.stopPropagation();" style="cursor:default;">
		<?php echo htmlspecialchars($announcement_msg); ?>
	</div>
</div>
<script>
	setTimeout(function() {
		var overlay = document.getElementById('announcementOverlay');
		if (overlay) overlay.style.display = 'none';
	}, 4000); // Auto-hide after 4 seconds
	// Optional: close on ESC key
	document.addEventListener('keydown', function(e){
		if(e.key === 'Escape'){
			var overlay = document.getElementById('announcementOverlay');
			if (overlay) overlay.style.display = 'none';
		}
	});
</script>
<?php } ?>
<?php if (!isFreeUser($_SESSION['user_type'])) { ?>
<div class="expiryAlertDiv" id="expiryAlertDiv"></div>
<?php } ?>

<div class="aurora" aria-hidden="true">
	<div class="blob b1"></div>
	<div class="blob b2"></div>
	<div class="blob b3"></div>
</div>
<canvas id="stars" aria-hidden="true"></canvas>

<main class="wrap">
	<?php displayUserInfo($landingUserInfo, false, 'topbar app-topbar'); ?>

	<section class="daybar" data-panchang-place="<?php echo htmlspecialchars($landingPanchangPlace, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo htmlspecialchars(__('panchang_summary'), ENT_QUOTES, 'UTF-8'); ?>">
		<section class="daybar-hero" aria-label="<?php echo ($currentLanguage === 'english') ? 'Date and day' : 'தேதி மற்றும் கிழமை'; ?>">
			<div class="daybar-calendar-date">
				<strong class="daybar-day" data-panchang-value="gregorian_day">...</strong>
				<span class="daybar-month-year" data-panchang-value="gregorian_month_year">...</span>
			</div>
			<div class="daybar-primary-details">
				<div class="daybar-weekday-row">
					<strong class="daybar-weekday" data-panchang-value="weekday">...</strong>
					<div class="daybar-location">
						<i class="fa fa-map-marker" aria-hidden="true"></i>
						<span data-panchang-value="place"><?php echo htmlspecialchars($landingPlace !== '' ? $landingPlace : 'Chennai', ENT_QUOTES, 'UTF-8'); ?></span>
					</div>
				</div>
				<div class="daybar-meta-row">
					<span class="daybar-tamil-date" data-panchang-value="tamil_date">...</span>
					<span class="daybar-current-time"><i class="fa fa-clock-o" aria-hidden="true"></i><span><?php echo htmlspecialchars(__('now'), ENT_QUOTES, 'UTF-8'); ?></span><time data-panchang-value="current_time">...</time></span>
				</div>
				<div class="daybar-sun-times">
					<span class="daybar-sun-pill"><i class="fa fa-sun-o" aria-hidden="true"></i><span><?php echo htmlspecialchars(__('sunrise'), ENT_QUOTES, 'UTF-8'); ?></span><strong data-panchang-value="sunrise">...</strong></span>
					<span class="daybar-sun-pill"><i class="fa fa-moon-o" aria-hidden="true"></i><span><?php echo htmlspecialchars(__('sunset'), ENT_QUOTES, 'UTF-8'); ?></span><strong data-panchang-value="sunset">...</strong></span>
				</div>
			</div>
		</section>
		<div class="daybar-limbs" role="list" aria-label="<?php echo ($currentLanguage === 'english') ? 'Panchang elements' : 'பஞ்சாங்க அங்கங்கள்'; ?>">
			<?php foreach ($landingPanchang as $panchangItem) { ?>
			<div class="daybar-limb" role="listitem">
				<span><?php echo htmlspecialchars($panchangItem[0], ENT_QUOTES, 'UTF-8'); ?></span>
				<strong data-panchang-value="<?php echo htmlspecialchars($panchangItem[2], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($panchangItem[1], ENT_QUOTES, 'UTF-8'); ?></strong>
			</div>
			<?php } ?>
		</div>
		<div class="daybar-today-observance" aria-live="polite" hidden>
			<span><?php echo ($currentLanguage === 'english') ? 'Today’s observance' : 'இன்றைய விழா / விரதம்'; ?></span>
			<strong data-today-observance>...</strong>
		</div>
		<details class="daybar-inauspicious">
			<summary class="daybar-section-heading">
				<strong><?php echo htmlspecialchars(__('inauspicious_times'), ENT_QUOTES, 'UTF-8'); ?></strong>
				<span class="daybar-period-status" data-panchang-value="period_status">...</span>
				<span class="daybar-hora-inline">
					<span><?php echo htmlspecialchars(__('current_horai'), ENT_QUOTES, 'UTF-8'); ?></span>
					<strong data-panchang-value="hora_name">...</strong>
					<time data-panchang-value="hora_time">...</time>
				</span>
				<span class="daybar-disclosure-icon" aria-hidden="true"></span>
			</summary>
			<div class="daybar-inauspicious-content">
				<div class="daybar-periods">
					<?php foreach ($landingInauspiciousPeriods as $periodItem) { ?>
					<div class="daybar-period" data-period-key="<?php echo htmlspecialchars($periodItem[1], ENT_QUOTES, 'UTF-8'); ?>">
						<strong><?php echo htmlspecialchars($periodItem[0], ENT_QUOTES, 'UTF-8'); ?></strong>
						<span data-panchang-value="<?php echo htmlspecialchars($periodItem[1], ENT_QUOTES, 'UTF-8'); ?>">...</span>
					</div>
					<?php } ?>
				</div>
			</div>
		</details>
		<?php if (!isFreeUser($_SESSION['user_type']) && count($landingSavedBirthCharts) > 0) { ?>
		<div class="daybar-personal daybar-personal-chart">
			<span class="daybar-personal-icon"><i class="fa fa-star-o" aria-hidden="true"></i></span>
			<div class="daybar-personal-copy">
				<small><?php echo ($currentLanguage === 'english') ? 'For your star today' : 'உங்கள் நட்சத்திரத்திற்கு இன்று'; ?></small>
				<label for="landingBirthChartSelect"><?php echo ($currentLanguage === 'english') ? 'Select a saved birth chart' : 'சேமித்த ஜாதகத்தைத் தேர்ந்தெடுக்கவும்'; ?></label>
				<select id="landingBirthChartSelect">
					<option value=""><?php echo ($currentLanguage === 'english') ? 'Choose a chart' : 'ஜாதகத்தைத் தேர்வு செய்யவும்'; ?></option>
					<?php foreach ($landingSavedBirthCharts as $savedChart) { ?>
					<option value="<?php echo (int)$savedChart['rowid']; ?>"
						data-name="<?php echo htmlspecialchars($savedChart['name'], ENT_QUOTES, 'UTF-8'); ?>"
						data-place="<?php echo htmlspecialchars($savedChart['place'], ENT_QUOTES, 'UTF-8'); ?>"
						data-date="<?php echo htmlspecialchars($savedChart['birth_date'], ENT_QUOTES, 'UTF-8'); ?>"
						data-time="<?php echo htmlspecialchars($savedChart['birth_time'], ENT_QUOTES, 'UTF-8'); ?>">
						<?php echo htmlspecialchars($savedChart['name'], ENT_QUOTES, 'UTF-8'); ?>
					</option>
					<?php } ?>
				</select>
				<div class="daybar-personal-result" data-birth-chart-result aria-live="polite" hidden></div>
			</div>
		</div>
		<?php } ?>
	</section>

	<?php if (isFreeUser($_SESSION['user_type'])) { ?>
	<section class="subscription-notice" role="note">
		<i class="fa fa-info-circle" aria-hidden="true"></i>
		<p>
			<?php if ($currentLanguage === 'english') { ?>
			Thanks for choosing DSJV App. For registration, contact DSJV Admin at <a href="tel:+917305731547">+91 7305731547</a> with your HELP menu screenshot, NAME and PHONE#.
			<?php } else { ?>
			DSJV app சேவையில் இணைந்ததற்கு நன்றி. பதிவு செய்ய, தங்கள் பெயர், கைபேசி எண் மற்றும் help மெனு screenshot உடன் DSJV அட்மினை <a href="tel:+917305731547">+91 7305731547</a> என்ற எண்ணில் தொடர்பு கொள்ளவும்.
			<?php } ?>
		</p>
	</section>
	<?php } else { ?>
	<?php if (count($landingSavedBirthCharts) === 0) { ?>
	<a class="daybar-personal" href="star_thaara_palan.php">
		<span class="daybar-personal-icon"><i class="fa fa-star-o" aria-hidden="true"></i></span>
		<span class="daybar-personal-copy">
			<small><?php echo ($currentLanguage === 'english') ? 'For your star today' : 'உங்கள் நட்சத்திரத்திற்கு இன்று'; ?></small>
			<strong><?php echo ($currentLanguage === 'english') ? 'View Tara Balam and Chandrashtama' : 'தாராபலம், சந்திராஷ்டமம் பார்க்க'; ?></strong>
		</span>
		<i class="fa fa-chevron-right daybar-personal-chevron" aria-hidden="true"></i>
	</a>
	<?php } ?>

	<div class="deck">
		<?php if (in_array('jamakol', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="jamakol" href="Jamakol_input.php"><img class="card-image" src="images/jamakol.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo htmlspecialchars(__('jamakol'), ENT_QUOTES, 'UTF-8'); ?></span><span class="card-sub"><?php echo htmlspecialchars($landingToolDescriptions[0], ENT_QUOTES, 'UTF-8'); ?></span></span></a>
		<?php } ?>
		<?php if (in_array('panchang', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="panchang" href="new_panchang.php"><img class="card-image" src="images/panchang.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo htmlspecialchars(__('panchangam'), ENT_QUOTES, 'UTF-8'); ?></span><span class="card-sub"><?php echo htmlspecialchars($landingToolDescriptions[1], ENT_QUOTES, 'UTF-8'); ?></span></span></a>
		<?php } ?>
		<?php if (in_array('pancha_pakshi', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="pancha_pakshi" href="pancha_pakshi.php"><img class="card-image" src="images/pancha_pakshi.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo ($currentLanguage === 'english') ? 'Pancha Pakshi' : 'பஞ்ச பட்சி'; ?></span></span></a>
		<?php } ?>
		<?php if (in_array('numerology', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="numerology" href="numerology.php"><img class="card-image" src="images/numerology.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo htmlspecialchars(__('numerology'), ENT_QUOTES, 'UTF-8'); ?></span><span class="card-sub"><?php echo htmlspecialchars($landingToolDescriptions[2], ENT_QUOTES, 'UTF-8'); ?></span></span></a>
		<?php } ?>
		<?php if (in_array('matching', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="matching" href="Matching_input.php"><img class="card-image" src="images/matching.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo htmlspecialchars(__('marriage_matching'), ENT_QUOTES, 'UTF-8'); ?></span><span class="card-sub"><?php echo htmlspecialchars($landingToolDescriptions[3], ENT_QUOTES, 'UTF-8'); ?></span></span></a>
		<?php } ?>
		<?php if (in_array('birth', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="birth" href="Birth_input.php"><img class="card-image" src="images/birth.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo htmlspecialchars(__('birth_horoscope'), ENT_QUOTES, 'UTF-8'); ?></span><span class="card-sub"><?php echo htmlspecialchars($landingToolDescriptions[4], ENT_QUOTES, 'UTF-8'); ?></span></span></a>
		<?php } ?>
		<?php if (in_array('tara', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="tara" href="star_thaara_palan.php"><img class="card-image" src="images/thaara_palan.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo htmlspecialchars(__('tara_palan'), ENT_QUOTES, 'UTF-8'); ?></span><span class="card-sub"><?php echo htmlspecialchars($landingToolDescriptions[5], ENT_QUOTES, 'UTF-8'); ?></span></span></a>
		<?php } ?>
		<?php if (in_array('hora', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="hora" href="hora.php"><img class="card-image" src="images/hora.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo htmlspecialchars(__('horai'), ENT_QUOTES, 'UTF-8'); ?></span><span class="card-sub"><?php echo htmlspecialchars($landingToolDescriptions[6], ENT_QUOTES, 'UTF-8'); ?></span></span></a>
		<?php } ?>
		<?php if (in_array('prasannam', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="prasannam" href="prasannam_home.php"><img class="card-image" src="images/prasannam.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo htmlspecialchars(__('prasannam'), ENT_QUOTES, 'UTF-8'); ?></span><span class="card-sub"><?php echo htmlspecialchars($landingToolDescriptions[7], ENT_QUOTES, 'UTF-8'); ?></span></span></a>
		<?php } ?>
		<?php if (in_array('planet', $landingVisibleModules, true)) { ?>
		<a class="card" data-favorite-module="planet" href="planet_kaaragam.php"><img class="card-image" src="images/planet_kaaragam.jpg" alt="" loading="lazy" decoding="async"><span class="card-content"><span class="card-label"><?php echo htmlspecialchars(__('planet_indicator'), ENT_QUOTES, 'UTF-8'); ?></span><span class="card-sub"><?php echo htmlspecialchars($landingToolDescriptions[8], ENT_QUOTES, 'UTF-8'); ?></span></span></a>
		<?php } ?>
	</div>
	<p class="module-favorites-hint"><i class="fa fa-star-o" aria-hidden="true"></i><span><?php echo htmlspecialchars($landingFavoriteHelpText, ENT_QUOTES, 'UTF-8'); ?></span></p>
	<footer class="site-footer">Developed &amp; Maintained by PNK Astro Labs</footer>
	<?php } ?>
	<nav class="bottom-nav" id="favoriteModules" aria-label="<?php echo ($currentLanguage === 'english') ? 'Main navigation and favorites' : 'முதன்மை வழிசெலுத்தல் மற்றும் விருப்பங்கள்'; ?>" data-favorites-storage-key="<?php echo htmlspecialchars($landingFavoritesStorageKey, ENT_QUOTES, 'UTF-8'); ?>" data-favorite-modules="<?php echo $landingFavoriteModulesJson; ?>">
		<a class="bottom-nav-home is-active" href="index.php" aria-label="<?php echo ($currentLanguage === 'english') ? 'Home' : 'முகப்பு'; ?>" title="<?php echo ($currentLanguage === 'english') ? 'Home' : 'முகப்பு'; ?>" aria-current="page"><i class="fa fa-home" aria-hidden="true"></i><span class="bottom-nav-label"><?php echo ($currentLanguage === 'english') ? 'Home' : 'முகப்பு'; ?></span></a>
		<?php if ($landingIsAdmin) { ?>
		<a class="bottom-nav-settings" href="<?php echo $landingSettingsHref; ?>" aria-label="<?php echo ($currentLanguage === 'english') ? 'Settings' : 'அமைப்புகள்'; ?>" title="<?php echo ($currentLanguage === 'english') ? 'Settings' : 'அமைப்புகள்'; ?>"><i class="fa fa-cog" aria-hidden="true"></i><span class="bottom-nav-label"><?php echo ($currentLanguage === 'english') ? 'Settings' : 'அமைப்புகள்'; ?></span></a>
		<?php } ?>
		<span class="bottom-nav-status" id="favoriteStatus" role="status" aria-live="polite"></span>
	</nav>
</main>

<?php if (!isFreeUser($_SESSION['user_type']) && isset($_GET['profile_saved'])) { ?>
<div class="profile-toast" id="profileToast" role="status" aria-live="polite"><?php echo ($currentLanguage === 'english') ? 'Your profile has been saved.' : 'உங்கள் சுயவிவரம் சேமிக்கப்பட்டது.'; ?></div>
<?php } ?>

<script>
function saveLandingBirthChartSelection(chartId) {
	var secureAttribute = window.location.protocol === 'https:' ? '; Secure' : '';
	var maxAge = chartId ? 31536000 : 0;
	document.cookie = 'landingBirthChartId=' + encodeURIComponent(chartId)
		+ '; Max-Age=' + maxAge + '; Path=/; SameSite=Lax' + secureAttribute;
}

function restoreLandingBirthChartSelection(chartSelect) {
	var savedChartCookie = document.cookie.match(/(?:^|;\s*)landingBirthChartId=([^;]*)/);
	var savedChartId = savedChartCookie ? savedChartCookie[1] : '';
	if (!savedChartId) return;

	for (var i = 0; i < chartSelect.options.length; i++) {
		if (chartSelect.options[i].value === savedChartId) {
			chartSelect.value = savedChartId;
			return;
		}
	}

	saveLandingBirthChartSelection('');
}

document.addEventListener('DOMContentLoaded', function() {
	initStars();
	var birthChartSelect = document.getElementById('landingBirthChartSelect');
	if (birthChartSelect) {
		restoreLandingBirthChartSelection(birthChartSelect);
		birthChartSelect.addEventListener('change', function() {
			saveLandingBirthChartSelection(birthChartSelect.value);
			updateLandingBirthChartResult();
		});
		updateLandingBirthChartResult();
	}
	loadLandingPanchang();
	initModuleFavorites();
	var toast = document.getElementById('profileToast');
	if (toast) {
		toast.hidden = false;
		window.requestAnimationFrame(function() {
			toast.classList.add('is-visible');
		});
		window.setTimeout(function() {
			toast.classList.remove('is-visible');
			window.setTimeout(function() {
				toast.hidden = true;
			}, 200);
		}, 3000);
		var currentUrl = new URL(window.location.href);
		currentUrl.searchParams.delete('profile_saved');
		window.history.replaceState(null, document.title, currentUrl.pathname + currentUrl.search + currentUrl.hash);
	}
});
function initModuleFavorites() {
	var nav = document.getElementById('favoriteModules');
	var moduleLinks = document.querySelectorAll('[data-favorite-module]');
	if (!nav || !moduleLinks.length) return;

	var status = document.getElementById('favoriteStatus');
	var maxFavorites = 3;
	var moduleCatalog = JSON.parse(nav.getAttribute('data-favorite-modules') || '{}');
	var messages = {
		limit: <?php echo json_encode(($currentLanguage === 'english') ? 'You can choose up to 3 favorites. Remove another favorite before adding this one.' : 'அதிகபட்சம் 3 விருப்பங்களை மட்டுமே தேர்ந்தெடுக்கலாம். இதைச் சேர்ப்பதற்கு முன் மற்றொரு விருப்பத்தை நீக்கவும்.', JSON_UNESCAPED_UNICODE); ?>,
		storage: <?php echo json_encode(($currentLanguage === 'english') ? 'Favorites could not be saved in this browser.' : 'இந்த உலாவியில் விருப்பங்களைச் சேமிக்க முடியவில்லை.', JSON_UNESCAPED_UNICODE); ?>,
		add: <?php echo json_encode(($currentLanguage === 'english') ? 'Add to favorites' : 'விருப்பங்களில் சேர்', JSON_UNESCAPED_UNICODE); ?>,
		remove: <?php echo json_encode(($currentLanguage === 'english') ? 'Remove from favorites' : 'விருப்பங்களிலிருந்து நீக்கு', JSON_UNESCAPED_UNICODE); ?>
	};
	var modules = {};
	var favorites = [];
	var defaultFavorites = ['panchang', 'birth', 'jamakol'];
	var shouldPersistDefaults = false;

	Array.prototype.forEach.call(moduleLinks, function(link) {
		var id = link.getAttribute('data-favorite-module');
		if (!id || !Object.prototype.hasOwnProperty.call(moduleCatalog, id)) return;
		var labelElement = link.querySelector('.card-label');
		var label = (labelElement ? labelElement.textContent : link.textContent).trim();
		if (!modules[id]) {
			modules[id] = {
				id: id,
				label: label,
				href: link.getAttribute('href'),
				icon: moduleCatalog[id].icon
			};
		}

		var wrapper = document.createElement('span');
		wrapper.className = link.closest('.deck') ? 'module-favorite-item' : 'quick-link-favorite-item';
		link.parentNode.insertBefore(wrapper, link);
		wrapper.appendChild(link);

		var toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'module-favorite-toggle';
		toggle.setAttribute('data-favorite-toggle', id);
		toggle.innerHTML = '<i class="fa fa-star-o" aria-hidden="true"></i>';
		toggle.addEventListener('click', function(event) {
			event.preventDefault();
			event.stopPropagation();
			toggleFavorite(id);
		});
		wrapper.appendChild(toggle);
	});

	try {
		var storedFavorites = window.localStorage.getItem(<?php echo json_encode($landingFavoritesStorageKey); ?>);
		if (storedFavorites === null) {
			favorites = defaultFavorites.filter(function(id) {
				return Object.prototype.hasOwnProperty.call(modules, id);
			});
			shouldPersistDefaults = true;
		} else {
			var parsedFavorites = JSON.parse(storedFavorites);
			if (!Array.isArray(parsedFavorites)) throw new Error('Stored favorites are not an array.');
			favorites = parsedFavorites.filter(function(id, index) {
				return Object.prototype.hasOwnProperty.call(modules, id) && parsedFavorites.indexOf(id) === index;
			}).slice(0, maxFavorites);
			if (favorites.length === 0) {
				favorites = defaultFavorites.filter(function(id) {
					return Object.prototype.hasOwnProperty.call(modules, id);
				});
				shouldPersistDefaults = true;
			}
		}
	} catch (error) {
		console.error(error);
		favorites = defaultFavorites.filter(function(id) {
			return Object.prototype.hasOwnProperty.call(modules, id);
		});
		shouldPersistDefaults = true;
		showFavoriteStatus(messages.storage);
	}

	function showFavoriteStatus(message) {
		status.textContent = message;
		window.clearTimeout(showFavoriteStatus.timer);
		showFavoriteStatus.timer = window.setTimeout(function() {
			status.textContent = '';
		}, 3200);
	}

	function persistFavorites() {
		try {
			window.localStorage.setItem(<?php echo json_encode($landingFavoritesStorageKey); ?>, JSON.stringify(favorites));
			return true;
		} catch (error) {
			console.error(error);
			showFavoriteStatus(messages.storage);
			return false;
		}
	}

	function toggleFavorite(id) {
		var existingIndex = favorites.indexOf(id);
		if (existingIndex !== -1) {
			favorites.splice(existingIndex, 1);
			if (favorites.length === 0) {
				favorites = defaultFavorites.filter(function(defaultId) {
					return Object.prototype.hasOwnProperty.call(modules, defaultId);
				});
			}
		} else {
			if (favorites.length >= maxFavorites) {
				showToast(messages.limit, { type: 'warning' });
				return;
			}
			favorites.push(id);
		}
		persistFavorites();
		renderFavorites();
	}

	function renderFavorites() {
		Array.prototype.forEach.call(nav.querySelectorAll('a.bottom-nav-favorite'), function(link) {
			link.remove();
		});
		favorites.forEach(function(id) {
			var module = modules[id];
			var link = document.createElement('a');
			link.className = 'bottom-nav-favorite';
			link.href = module.href;
			link.title = module.label;
			link.setAttribute('aria-label', module.label);
			link.innerHTML = '<i class="fa ' + module.icon + '" aria-hidden="true"></i><span class="bottom-nav-label"></span>';
			link.querySelector('.bottom-nav-label').textContent = module.label;
			nav.insertBefore(link, nav.querySelector('.bottom-nav-settings') || status);
		});
		Array.prototype.forEach.call(document.querySelectorAll('[data-favorite-toggle]'), function(toggle) {
			var selected = favorites.indexOf(toggle.getAttribute('data-favorite-toggle')) !== -1;
			var module = modules[toggle.getAttribute('data-favorite-toggle')];
			toggle.setAttribute('aria-pressed', selected ? 'true' : 'false');
			toggle.setAttribute('aria-label', (selected ? messages.remove : messages.add) + ': ' + module.label);
			toggle.title = (selected ? messages.remove : messages.add) + ': ' + module.label;
			toggle.querySelector('i').className = selected ? 'fa fa-star' : 'fa fa-star-o';
		});
	}

	if (shouldPersistDefaults) persistFavorites();
	renderFavorites();
}
function readJsonResponse(response) {
	return response.text().then(function(body) {
		var data;
		try {
			data = JSON.parse(body);
		} catch (error) {
			throw new Error('Expected JSON but received HTTP ' + response.status + ': ' + body.slice(0, 240));
		}
		if (!response.ok) {
			throw new Error(data.error || 'Request failed with status ' + response.status);
		}
		return data;
	});
}
var landingTransitPanchang = null;
var landingChartRequestId = 0;

function fetchLandingBirthDetails(place, date, time) {
	var params = new URLSearchParams({
		format: 'json',
		monthly_details: '1',
		place: place,
		date: date,
		time: time,
		lang: <?php echo json_encode($currentLanguage); ?>
	});
	return fetch('new_panchang_api.php?' + params.toString(), {
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	}).then(readJsonResponse);
}

function updateLandingBirthChartResult() {
	var chartSelect = document.getElementById('landingBirthChartSelect');
	var result = document.querySelector('[data-birth-chart-result]');
	if (!chartSelect || !result) return;

	var requestId = ++landingChartRequestId;
	var option = chartSelect.options[chartSelect.selectedIndex];
	if (!option || !option.value) {
		result.hidden = true;
		result.textContent = '';
		return;
	}

	result.hidden = false;
	result.className = 'daybar-personal-result is-loading';
	result.textContent = <?php echo json_encode($currentLanguage === 'english' ? 'Calculating today’s result…' : 'இன்றைய பலன் கணக்கிடப்படுகிறது…', JSON_UNESCAPED_UNICODE); ?>;
	if (!landingTransitPanchang) return;

	var birthPlace = option.getAttribute('data-place') || '';
	var birthDate = option.getAttribute('data-date') || '';
	var birthTime = option.getAttribute('data-time') || '';
	if (!birthPlace || !birthDate || !birthTime) {
		result.className = 'daybar-personal-result is-error';
		result.textContent = <?php echo json_encode($currentLanguage === 'english' ? 'This saved chart is missing birth details.' : 'இந்தச் சேமித்த ஜாதகத்தில் பிறப்பு விவரங்கள் இல்லை.', JSON_UNESCAPED_UNICODE); ?>;
		return;
	}

	fetchLandingBirthDetails(birthPlace, birthDate, birthTime)
		.then(function(birthData) {
			if (requestId !== landingChartRequestId) return;
			var transit = landingTransitPanchang;
			if (!transit || !Number.isInteger(Number(birthData.nakshatra_index))
				|| !Number.isInteger(Number(birthData.rasi_index))
				|| !Number.isInteger(Number(transit.nakshatra_index))
				|| !Number.isInteger(Number(transit.rasi_index))) {
				throw new Error('Birth-chart or current Moon position data is incomplete.');
			}

			var birthStar = Number(birthData.nakshatra_index);
			var todayStar = Number(transit.nakshatra_index);
			var count = ((todayStar - birthStar + 27) % 27) + 1;
			var labels = <?php echo json_encode(
				$currentLanguage === 'english'
					? array('Janma', 'Sampat', 'Vipat', 'Kshema', 'Pratyak', 'Sadhaka', 'Vadha', 'Mitra', 'Parama Mitra')
					: array('ஜென்மம்', 'சம்பத்து', 'விபத்து', 'சேமம்', 'பிரத்யக்கு', 'சாதகம்', 'வதை', 'மைத்திரம்', 'பரம மைத்திரம்'),
				JSON_UNESCAPED_UNICODE
			); ?>;
			var taraName = labels[(count - 1) % 9];
			var isFavourable = count === 18
				? false
				: count === 11 || count === 22
					? false
					: count % 9 === 0 || count % 9 % 2 === 0;
			var specialNames = {
				11: <?php echo json_encode($currentLanguage === 'english' ? 'Community enemy' : 'சமுதாய பகை', JSON_UNESCAPED_UNICODE); ?>,
				18: <?php echo json_encode($currentLanguage === 'english' ? 'Money enemy' : 'பணப்பகை', JSON_UNESCAPED_UNICODE); ?>,
				22: <?php echo json_encode($currentLanguage === 'english' ? 'Vainasika' : 'வைநாசிகம்', JSON_UNESCAPED_UNICODE); ?>
			};
			if (specialNames[count]) taraName = specialNames[count];

			var chandraHouse = (Number(transit.rasi_index) - Number(birthData.rasi_index) + 12) % 12 + 1;
			var isChandrashtama = chandraHouse === 8;
			var goodChandraHouses = [1, 3, 6, 7, 10, 11];
			var badChandraHouses = [4, 8, 12];
			var taraText = <?php echo json_encode($currentLanguage === 'english' ? 'Tara Bala' : 'தாராபலம்', JSON_UNESCAPED_UNICODE); ?>;
			var favourableText = <?php echo json_encode($currentLanguage === 'english' ? 'Favourable' : 'சாதகம்', JSON_UNESCAPED_UNICODE); ?>;
			var cautionText = <?php echo json_encode($currentLanguage === 'english' ? 'Caution' : 'கவனம்', JSON_UNESCAPED_UNICODE); ?>;
			var neutralText = <?php echo json_encode($currentLanguage === 'english' ? 'Neutral' : 'சமம்', JSON_UNESCAPED_UNICODE); ?>;
			var chandraText = <?php echo json_encode($currentLanguage === 'english' ? 'Chandrashtama' : 'சந்திராஷ்டமம்', JSON_UNESCAPED_UNICODE); ?>;
			var yesText = <?php echo json_encode($currentLanguage === 'english' ? 'Yes' : 'உண்டு', JSON_UNESCAPED_UNICODE); ?>;
			var noText = <?php echo json_encode($currentLanguage === 'english' ? 'No' : 'இல்லை', JSON_UNESCAPED_UNICODE); ?>;
			var chandraBalamText = <?php echo json_encode($currentLanguage === 'english' ? 'Chandra Balam' : 'சந்திர பலம்', JSON_UNESCAPED_UNICODE); ?>;
			var chandraQuality = goodChandraHouses.indexOf(chandraHouse) !== -1
				? favourableText
				: badChandraHouses.indexOf(chandraHouse) !== -1
					? cautionText
					: neutralText;
			var chandraTone = goodChandraHouses.indexOf(chandraHouse) !== -1
				? 'is-favourable'
				: badChandraHouses.indexOf(chandraHouse) !== -1
					? 'is-caution'
					: '';
			var chandraPosition = <?php echo json_encode(
				$currentLanguage === 'english' ? 'Moon-sign house ' : 'சந்திர ராசியிலிருந்து ',
				JSON_UNESCAPED_UNICODE
			); ?> + chandraHouse + <?php echo json_encode(
				$currentLanguage === 'english' ? '' : 'ஆம் இடம்',
				JSON_UNESCAPED_UNICODE
			); ?>;
			var resultRows = [
				{ label: taraText, value: taraName + ' · ' + (isFavourable ? favourableText : cautionText), tone: isFavourable ? 'is-favourable' : 'is-caution' },
				{ label: chandraText, value: isChandrashtama ? yesText : noText, tone: isChandrashtama ? 'is-caution' : 'is-favourable' },
				{ label: chandraBalamText, value: chandraQuality + ' · ' + chandraPosition, tone: chandraTone }
			];
			result.textContent = '';
			result.className = 'daybar-personal-result';
			resultRows.forEach(function(row) {
				var line = document.createElement('span');
				var label = document.createElement('strong');
				var value = document.createElement('span');
				label.textContent = row.label + ': ';
				value.textContent = row.value;
				line.className = row.tone;
				line.appendChild(label);
				line.appendChild(value);
				result.appendChild(line);
			});
		})
		.catch(function(error) {
			if (requestId !== landingChartRequestId) return;
			result.className = 'daybar-personal-result is-error';
			result.textContent = <?php echo json_encode($currentLanguage === 'english' ? 'Unable to calculate this chart’s result.' : 'இந்த ஜாதகத்திற்கான பலனைக் கணக்கிட முடியவில்லை.', JSON_UNESCAPED_UNICODE); ?>;
			console.error('Unable to calculate selected birth-chart results.', error);
		});
}

function loadLandingPanchang() {
	var values = document.querySelectorAll('[data-panchang-value]');
	var placeCookie = document.cookie.match(/(?:^|; )place=([^;]*)/);
	var daybar = document.querySelector('.daybar');
	var savedPlace = daybar ? daybar.getAttribute('data-panchang-place') : '';
	var place = savedPlace || (placeCookie ? decodeURIComponent(placeCookie[1]) : 'Chennai|Asia/Kolkata');
	var placeParts = place.split('|');
	var timeZone = placeParts[1] || 'Asia/Kolkata';
	place = placeParts[0] + '|' + timeZone;
	var now = new Date();
	var dateParts = {};
	var timeParts = {};

	try {
		new Intl.DateTimeFormat('en', {
			timeZone: timeZone,
			year: 'numeric',
			month: '2-digit',
			day: '2-digit'
		}).formatToParts(now).forEach(function(part) {
			dateParts[part.type] = part.value;
		});
		new Intl.DateTimeFormat('en', {
			timeZone: timeZone,
			hour: '2-digit',
			minute: '2-digit',
			second: '2-digit',
			hourCycle: 'h23'
		}).formatToParts(now).forEach(function(part) {
			timeParts[part.type] = part.value;
		});
	} catch (error) {
		dateParts = {
			year: now.getFullYear(),
			month: String(now.getMonth() + 1).padStart(2, '0'),
			day: String(now.getDate()).padStart(2, '0')
		};
		timeParts = {
			hour: String(now.getHours()).padStart(2, '0'),
			minute: String(now.getMinutes()).padStart(2, '0'),
			second: String(now.getSeconds()).padStart(2, '0')
		};
	}

	var date = dateParts.year + '-' + dateParts.month + '-' + dateParts.day;
	var time = timeParts.hour + ':' + timeParts.minute + ':' + timeParts.second;
	var query = '?format=json&place=' + encodeURIComponent(place) +
		'&date=' + encodeURIComponent(date) + '&time=' + encodeURIComponent(time) +
		'&defer_month_festivals=1';
	var updateTodayObservance = function(monthFestivals, dailyFestivals) {
		var todayObservance = document.querySelector('[data-today-observance]');
		if (!todayObservance) return;

		var observanceDetails = [];
		if (Array.isArray(monthFestivals)) {
			monthFestivals.forEach(function(festival) {
				if (festival.date === date && festival.importance) {
					observanceDetails.push(festival.name + ' — ' + festival.importance);
				}
			});
		}
		if (!observanceDetails.length && Array.isArray(dailyFestivals)) {
			observanceDetails = dailyFestivals.slice(0, 2);
		}
		todayObservance.textContent = observanceDetails.slice(0, 2).join(' | ');
		var observanceRow = todayObservance.closest('.daybar-today-observance');
		if (observanceRow) observanceRow.hidden = observanceDetails.length === 0;
	};

	fetch('new_panchang_api.php' + query, {
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
		.then(readJsonResponse)
		.then(function(data) {
			landingTransitPanchang = data;
			updateLandingBirthChartResult();
			values.forEach(function(element) {
				if (Object.prototype.hasOwnProperty.call(data, element.getAttribute('data-panchang-value'))) {
					element.textContent = data[element.getAttribute('data-panchang-value')];
				}
			});
			var extension = data.extension || null;
			updateTodayObservance(
				extension ? extension.month_festivals : null,
				extension ? extension.festivals : null
			);
			var monthFestivalsParams = new URLSearchParams({
				format: 'json',
				month_festivals_only: '1',
				place: place,
				date: date,
				time: time,
				lang: <?php echo json_encode($currentLanguage); ?>
			});
			fetch('new_panchang_api.php?' + monthFestivalsParams.toString(), {
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			})
				.then(readJsonResponse)
				.then(function(monthData) {
					updateTodayObservance(monthData.month_festivals, monthData.festivals);
				})
				.catch(function(error) {
					console.error('Unable to load today\'s Panchang observance.', error);
				});
			var periodStatus = document.querySelector('.daybar-period-status');
			if (periodStatus) {
				periodStatus.className = 'daybar-period-status is-' + data.period_status_type;
			}
			document.querySelectorAll('.daybar-period').forEach(function(period) {
				period.classList.remove('is-active', 'is-upcoming');
				if (period.getAttribute('data-period-key') === data.highlighted_period) {
					period.classList.add('is-' + data.period_status_type);
				}
			});
		})
		.catch(function(error) {
			landingTransitPanchang = null;
			var unavailable = <?php echo json_encode(($currentLanguage === 'english') ? 'Unavailable' : 'கிடைக்கவில்லை', JSON_UNESCAPED_UNICODE); ?>;
			values.forEach(function(element) {
				element.textContent = unavailable;
			});
			var todayObservance = document.querySelector('[data-today-observance]');
			if (todayObservance) todayObservance.textContent = unavailable;
			console.error(error);
		});
}
function initStars() {
	var canvas = document.getElementById('stars');
	var ctx = canvas.getContext('2d');
	var width, height, points = [];
	function resize() {
		width = canvas.width = window.innerWidth;
		height = canvas.height = window.innerHeight;
		var count = Math.min(60, Math.floor(width * height / 16000));
		points = Array.from({length:count}, function() {
			return {x:Math.random()*width, y:Math.random()*height, vx:(Math.random()-.5)*.2, vy:(Math.random()-.5)*.2, r:Math.random()+.4};
		});
	}
	function frame() {
		ctx.clearRect(0, 0, width, height);
		points.forEach(function(point) {
			point.x += point.vx;
			point.y += point.vy;
			if (point.x < 0 || point.x > width) point.vx *= -1;
			if (point.y < 0 || point.y > height) point.vy *= -1;
		});
		for (var i = 0; i < points.length; i++) {
			for (var j = i + 1; j < points.length; j++) {
				var dx = points[i].x - points[j].x;
				var dy = points[i].y - points[j].y;
				var distance = Math.sqrt(dx * dx + dy * dy);
				if (distance < 130) {
					var opacity = (1 - distance / 130) * .32;
					ctx.strokeStyle = 'rgba(255,190,225,' + opacity.toFixed(3) + ')';
					ctx.lineWidth = .8;
					ctx.beginPath();
					ctx.moveTo(points[i].x, points[i].y);
					ctx.lineTo(points[j].x, points[j].y);
					ctx.stroke();
				}
			}
		}
		points.forEach(function(point) {
			ctx.beginPath();
			ctx.arc(point.x, point.y, point.r, 0, Math.PI * 2);
			ctx.fillStyle = 'rgba(255,236,248,.85)';
			ctx.fill();
		});
		requestAnimationFrame(frame);
	}
	resize();
	window.addEventListener('resize', resize);
	frame();
}
</script>
</body>

</html>