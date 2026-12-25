<?php  
include "lib.php";

//$prokerala_calender = getProkeralaTamilCalenderDetail('2024-11-13','tamil','ta');

//var_dump($prokerala_calender);
//echo $prokerala_calender['year_name'] . ',' . $prokerala_calender['month_name'] . ',' . $prokerala_calender['day'];

$g_prod_url_selected='';
$g_preprod_url_selected='';
$g_test_url_selected='';
$g_laptop_url_selected='';
$g_desktop_url_selected='';

$conn="";
$imei="";
$appInfo=array();
$userInfo=array();
$activityInfo=array();
$topActivityInfo=array();

$results_per_page = 15; // number of results per page
$page = isset($_GET["page"]) ? max(1, (int)$_GET["page"]) : 1;
$start_from = ($page - 1) * $results_per_page;
$userTotalPages = 1;

$DEBUG= (int) isset($_SESSION['debug']) ? $_SESSION['debug'] : 0;

require_once __DIR__ . '/includes/admin_pin.php';
admin_require();

$adminSection = isset($_GET['section']) && $_GET['section'] === 'theme' ? 'theme' : 'dashboard';
$migrationAdminOpen = false;
$migrationAdminReady = false;
$migrationAdminError = '';
$migrationAdminNotice = isset($_SESSION['migration_admin_notice']) && is_string($_SESSION['migration_admin_notice'])
	? $_SESSION['migration_admin_notice']
	: '';
unset($_SESSION['migration_admin_notice']);
if (!isset($_SESSION['migration_admin_csrf'])) {
	$_SESSION['migration_admin_csrf'] = bin2hex(random_bytes(32));
}
$migrationAdminCsrf = $_SESSION['migration_admin_csrf'];

if (isset($_POST['migration_toggle'])) {
	$postedCsrf = isset($_POST['migration_admin_csrf']) && is_string($_POST['migration_admin_csrf'])
		? $_POST['migration_admin_csrf']
		: '';
	if (!hash_equals($migrationAdminCsrf, $postedCsrf)) {
		http_response_code(403);
		exit('The request could not be verified. Reload the page and try again.');
	}

	$postedMigrationOpen = isset($_POST['migration_open']) && is_string($_POST['migration_open'])
		? $_POST['migration_open']
		: '';
	if (!in_array($postedMigrationOpen, array('0', '1'), true)) {
		http_response_code(400);
		exit('Select whether migration should be enabled or disabled.');
	}

	try {
		require_once __DIR__ . DIRECTORY_SEPARATOR . 'AI generated'
			. DIRECTORY_SEPARATOR . 'device_migration' . DIRECTORY_SEPARATOR . 'migration.php';
		$migrationAdminPdo = mig_connect();
		$adminPhone = isset($_SESSION['userinfo']['phone'])
			? substr((string)$_SESSION['userinfo']['phone'], 0, 20)
			: null;
		$saveMigrationSetting = $migrationAdminPdo->prepare(
			'INSERT INTO migration_settings (setting_id, migration_open, updated_at, updated_by_phone)
			 VALUES (1, ?, UTC_TIMESTAMP(), ?)
			 ON DUPLICATE KEY UPDATE migration_open = VALUES(migration_open),
			   updated_at = VALUES(updated_at), updated_by_phone = VALUES(updated_by_phone)'
		);
		$saveMigrationSetting->execute(array((int)$postedMigrationOpen, $adminPhone));
		$_SESSION['migration_admin_notice'] = ((int)$postedMigrationOpen === 1)
			? 'Migration is enabled.'
			: 'Migration is disabled.';
		header('Location: admin.php', true, 303);
		exit;
	} catch (Throwable $exception) {
		error_log('admin.php: could not update migration setting: ' . $exception->getMessage());
		$migrationAdminError = 'Could not save the migration setting. Confirm migration.sql has been applied, then try again.';
	}
}

try {
	require_once __DIR__ . DIRECTORY_SEPARATOR . 'AI generated'
		. DIRECTORY_SEPARATOR . 'device_migration' . DIRECTORY_SEPARATOR . 'migration.php';
	$migrationAdminPdo = mig_connect();
	$migrationSetting = $migrationAdminPdo->query(
		'SELECT migration_open FROM migration_settings WHERE setting_id = 1'
	)->fetchColumn();
	if ($migrationSetting === false) {
		throw new RuntimeException('The migration_settings row is missing.');
	}
	$migrationAdminOpen = (int)$migrationSetting === 1;
	$migrationAdminReady = true;
} catch (Throwable $exception) {
	error_log('admin.php: migration setting unavailable: ' . $exception->getMessage());
	if ($migrationAdminError === '') {
		$migrationAdminError = 'Migration settings are unavailable. Confirm migration.sql has been applied.';
	}
}

function getAppInfo()
{
	global $conn,$appInfo,$g_prod_url_selected,$g_preprod_url_selected,$g_test_url_selected,$g_laptop_url_selected,$g_desktop_url_selected;
	
	$conn = dbConnect($conn);

	try {
		
		$sql = "SELECT app_name,app_version,app_url,app_download_url,admin_phone from app_info";
		
		//echo $sql;
	
		if(($result = mysqli_query($conn, $sql))){
			$count = mysqli_num_rows($result);

			if($count>0){
				
				 while($row = $result->fetch_assoc()) {
					$appInfo["app_name"] = $row["app_name"];
					$appInfo["app_version"] = $row["app_version"];
					$appInfo["app_url"]= $row["app_url"];
					$appInfo["app_download_url"] = $row["app_download_url"];
					$appInfo["admin_phone"] = $row["admin_phone"];
				  }
			}
		}
		
	} catch (mysqli_sql_exception $exception) {
		mysqli_rollback($conn);

		throw $exception;
	}
	
	
	if(strpos($appInfo['app_url'],"https://pkastro.com")===0 or strpos($appInfo['app_url'],"https://pkastro.com")>0){
		$g_prod_url_selected = 'selected';
	}
	elseif(strpos($appInfo['app_url'],"preprod.pkastro.com")===0 or strpos($appInfo['app_url'],"preprod.pkastro.com")>0){
		$g_preprod_url_selected = 'selected';
	}
	elseif(strpos($appInfo['app_url'],"test.pkastro.com")===0 or strpos($appInfo['app_url'],"test.pkastro.com")>0){
		$g_test_url_selected = 'selected';
	}
	elseif(strpos($appInfo['app_url'],"192.168.29.78")===0 or strpos($appInfo['app_url'],"192.168.29.78")>0){
		$g_laptop_url_selected = 'selected';
	}
	elseif(strpos($appInfo['app_url'],"192.168.29.14")===0 or strpos($appInfo['app_url'],"192.168.29.14")>0){	
		$g_desktop_url_selected = 'selected';
	}
	
	dbDisconnect($conn);
}

function getUserDetails()
{
	global $conn,$userInfo, $page, $results_per_page, $start_from, $userTotalPages;
	
	$cnt=0;
	
	$conn = dbConnect($conn);

	try {
		$countSql = "SELECT COUNT(rowid) AS total FROM user";
		$totalRows = 0;
		if (($countResult = mysqli_query($conn, $countSql))) {
			$countRow = $countResult->fetch_assoc();
			$totalRows = (int)$countRow["total"];
		}

		$userTotalPages = max(1, (int)ceil($totalRows / $results_per_page));
		if ($page > $userTotalPages) {
			$page = $userTotalPages;
			$start_from = ($page - 1) * $results_per_page;
		}

		$limitStart = (int)$start_from;
		$limitCount = (int)$results_per_page;
		$sql = "SELECT rowid,name,phone,imei,last_login,user_type,registered_date FROM user ORDER BY registered_date DESC LIMIT $limitStart, $limitCount";
	
		if(($result = mysqli_query($conn, $sql))){
			$count = mysqli_num_rows($result);

			if($count>0){
				
				 while($row = $result->fetch_assoc()) {
					$userInfo["rowid"][$cnt] = $row["rowid"];
					$userInfo["Name"][$cnt] = $row["name"];
					$userInfo["phone"][$cnt] = $row["phone"];
					$userInfo["imei"][$cnt]= $row["imei"];
					$userInfo["last_login"][$cnt] = $row["last_login"];
					$userInfo["user_type"][$cnt] = $row["user_type"];
					$userInfo["registered_date"][$cnt] = $row["registered_date"];
					
					$cnt = $cnt + 1;
				  }
			}
		}
		
	} catch (mysqli_sql_exception $exception) {
		mysqli_rollback($conn);

		throw $exception;
	}
	
	dbDisconnect($conn);
}

function getTopActivityDetails()
{
	global $conn,$activityInfo;
	
	$cnt=0;
	
	$conn = dbConnect($conn);

	try {
		
		$sql = "SELECT activity_time,user.name as name,activity FROM activity_log, user where activity_log.phone = user.phone ORDER BY activity_time DESC LIMIT 50";
	
		if(($result = mysqli_query($conn, $sql))){
			$count = mysqli_num_rows($result);

			if($count>0){
				
				 while($row = $result->fetch_assoc()) {
					$activityInfo["activity_time"][$cnt] = $row["activity_time"];
					$activityInfo["name"][$cnt] = $row["name"];
					$activityInfo["activity"][$cnt]= $row["activity"];
					
					$cnt = $cnt + 1;
				  }
			}
		}
		
	} catch (mysqli_sql_exception $exception) {
		mysqli_rollback($conn);

		throw $exception;
	}
	
	dbDisconnect($conn);
}

function getTopActivitySummary()
{
	global $conn,$topActivityInfo;
	
	$cnt=0;
	
	$conn = dbConnect($conn);

	try {
		
		$sql = "SELECT SUBSTRING_INDEX(activity, '|', 1) AS activity_name, COUNT(*) AS activity_count
				FROM activity_log
				GROUP BY SUBSTRING_INDEX(activity, '|', 1)
				ORDER BY activity_count DESC";
	
		if(($result = mysqli_query($conn, $sql))){
			$count = mysqli_num_rows($result);

			if($count>0){
				
				 while($row = $result->fetch_assoc()) {
					$topActivityInfo["activity_name"][$cnt] = $row["activity_name"];
					$topActivityInfo["activity_count"][$cnt] = $row["activity_count"];
					
					$cnt = $cnt + 1;
				  }
			}
		}
		
	} catch (mysqli_sql_exception $exception) {
		mysqli_rollback($conn);

		throw $exception;
	}
	
	dbDisconnect($conn);
}

function get_nearest_timezone($cur_lat, $cur_long, $country_code = '') {
    $timezone_ids = ($country_code) ? DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $country_code)
                                    : DateTimeZone::listIdentifiers();

    if($timezone_ids && is_array($timezone_ids) && isset($timezone_ids[0])) {

        $time_zone = '';
        $tz_distance = 0;

        //only one identifier?
        if (count($timezone_ids) == 1) {
            $time_zone = $timezone_ids[0];
        } else {

            foreach($timezone_ids as $timezone_id) {
                $timezone = new DateTimeZone($timezone_id);
                $location = $timezone->getLocation();
                $tz_lat   = $location['latitude'];
                $tz_long  = $location['longitude'];

                $theta    = $cur_long - $tz_long;
                $distance = (sin(deg2rad($cur_lat)) * sin(deg2rad($tz_lat))) 
                + (cos(deg2rad($cur_lat)) * cos(deg2rad($tz_lat)) * cos(deg2rad($theta)));
                $distance = acos($distance);
                $distance = abs(rad2deg($distance));
                // echo '<br />'.$timezone_id.' '.$distance; 

                if (!$time_zone || $tz_distance > $distance) {
                    $time_zone   = $timezone_id;
                    $tz_distance = $distance;
                } 

            }
        }
        return  $time_zone;
    }
    return 'unknown';
}

function getUserTotal(){
	global $userTotalPages;
	return $userTotalPages;
}

if ($adminSection === 'theme') {
	require_once __DIR__ . '/client_theme_admin_controller.php';
	$themeState = clientThemeAdminState('admin.php?section=theme');
	$themePresets = $themeState['presets'];
	$themeConfig = $themeState['config'];
	$themeErrorMessage = $themeState['error'];
	$themeSaved = $themeState['saved'];
	$themeCsrf = $themeState['csrf'];
	$themeFormAction = $themeState['form_action'];
	$themeBackUrl = $themeState['back_url'];
	$themeCustomThemes = $themeState['custom_themes'];
	$themeCustomSaved = $themeState['custom_saved'];
	$themeDraft = $themeState['draft'];
	$themeCustomName = $themeState['custom_name'];
	$themeActiveCustomTheme = $themeState['active_custom_theme'];
	$themeActiveConfig = $themeState['active_config'];
	$themeActiveLabel = $themeState['active_theme_label'];
	$themeActiveSource = $themeState['active_theme_source'];
	$themeActiveLoaded = $themeState['active_theme_loaded'];
} else {
	//timezone for one NY co-ordinate
	debug("<BR>TEST - " . get_nearest_timezone(-38.451931,145.238983));
	// more faster and accurate if you can pass the country code
	//echo get_nearest_timezone(40.772222, -74.164581, 'US') ;
	debug("<BR>TEST - " . get_nearest_timezone(19.076090, 72.854118,'IN'));

	getAppInfo();
	getUserDetails();
	getTopActivityDetails();
	getTopActivitySummary();
}
?>

<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="https://html5-templates.com/" />
    <title><?php echo $adminSection === 'theme' ? 'Client theme settings' : 'PNK Astro admin page'; ?></title>
    <meta name="description" content="One stop website for Jamakol Prasannam">
	
	<link rel="stylesheet" href="css/main.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/chart_style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/client_theme_css.php">
	<link rel="stylesheet" href="css/admin-modern.css?<?php echo date('ymdhis'); ?>">
	<?php if ($adminSection === 'theme') { ?><link rel="stylesheet" href="css/client-theme-admin.css?<?php echo date('ymdhis'); ?>"><?php } ?>
	<link href='https://fonts.googleapis.com/css?family=Julius Sans One' rel='stylesheet'>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">    

	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

    <script src="script.js"></script>
	<script src="tz.js"></script>
	<script src="calendar_ta.js"></script>
    <script type="text/javascript">
	
		$(document).ready(function(){
    $('.search-box input[type="text"]').on("keyup input", function(){
        /* Get input value on change */
        var inputVal = $(this).val();
        var resultDropdown = $(this).siblings(".result");
	
        if(inputVal.length>2){
            $.get("backend-search_admin.php", {term: inputVal}).done(function(data){
                // Display the returned data in browser
               resultDropdown.html(data);
            });
        } else{
            resultDropdown.empty();
        }
    });
    
    // Set search input value on click of result item
    //$(document).on("click", ".result p", function(){
	$(document).on("click", ".result div", function(){
        $(this).parents(".search-box").find('input[type="text"]').val($(this).text());
        $(this).parent(".result").empty();
		});
	});

function init(){
	document.getElementById('imei').value = '<?php echo $imei; ?>';
	getGeoLocation();
}

function getGeoLocation(){
	// Check if the browser supports the Geolocation API.
	if (navigator.geolocation) {
	  // Get the user's current location.
	  navigator.geolocation.getCurrentPosition(function(position) {
		// The success callback function.
		// This function is called if the browser is able to successfully determine the user's location.

		// Get the user's latitude and longitude coordinates.
		var latitude = position.coords.latitude;
		var longitude = position.coords.longitude;
		
		//latitude = 15.065746974104158;
		//longitude = 101.12441707669265;
		
		url='https://maps.google.com/maps?q='+latitude+','+longitude+'&output=svembed'+'&z=18';
		var html = '<iframe src='+url+'></iframe>';
		
		const tz = tzlookup(latitude,longitude); //include tz.js
		
		//alert("Lat="+latitude+" Long="+longitude+" TZ="+tz);
		
		$("#map").append(html); //embed map
		
		//window.open(url,'_blank');

		// Display the user's location on a map.
		// ...
	  }, function(error) {
		// The error callback function.
		// This function is called if the browser is unable to determine the user's location.

		// Handle the error.
		// ...
		console.warn(error);
		showToast(AppUI.isEnglish() ? 'Your location could not be read. Allow location access and try again.' : 'உங்கள் இருப்பிடத்தை அறிய முடியவில்லை. இருப்பிட அனுமதியை இயக்கி மீண்டும் முயற்சிக்கவும்.', { type: 'error' });
	  });
	} else {
	  // The browser does not support the Geolocation API.
	  // Handle the error.
	  // ...
	  showToast(AppUI.isEnglish() ? 'Your location could not be read. Allow location access and try again.' : 'உங்கள் இருப்பிடத்தை அறிய முடியவில்லை. இருப்பிட அனுமதியை இயக்கி மீண்டும் முயற்சிக்கவும்.', { type: 'error' });
	}
}

function placeOnBlur() {
	let imei = document.getElementById("imei").value;
	
	if(imei==""){
		document.getElementById('imei').value = '<?php echo $imei; ?>';
	}
}

function adminPost(url, fields){
	var form = document.createElement('form');
	form.method = 'post';
	form.action = url;
	fields.admin_csrf = <?php echo json_encode(admin_csrf_token()); ?>;
	Object.keys(fields).forEach(function(name){
		var input = document.createElement('input');
		input.type = 'hidden';
		input.name = name;
		input.value = fields[name];
		form.appendChild(input);
	});
	document.body.appendChild(form);
	form.submit();
}

function actAs(num){
	adminPost('actAs.php', {rowid: num});
}

function openUserInfo(rowid){
	window.location = "userInfo.php?rowid="+rowid;
}

function getTamilDate(){
	var temp = TC.getTamilYearName(2020,4,20);
	showToast(temp, { type: 'info' });
}
		
    </script>
<script src="js/date-display.js?v=1"></script>
</head>

<body class="admin-ui admin-ui-admin"<?php echo $adminSection === 'theme' ? '' : ' onLoad="init();"'; ?>>

<div class="title"></div>
<?php displayUserInfo($_SESSION['userinfo']); ?>
<div class="admin-shell">
	<div class='column-body'>
		<?php if ($adminSection === 'theme') { include __DIR__ . '/client_theme_admin_panel.php'; } else { ?>
		<header class="admin-page-heading">
			<div><span class="admin-page-eyebrow">ADMINISTRATION</span><h1>Control center</h1><p>Manage application settings, user accounts and recent activity.</p></div>
			<span class="admin-page-badge">Admin workspace</span>
		</header>
		<div class="admin-report-links">
			<a href="admin_dashboard.php"><i class="fa fa-bar-chart" aria-hidden="true"></i><span><strong>Dashboard</strong><small>Users, money, usage and renewals due</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
			<a href="admin_register.php"><i class="fa fa-user-plus" aria-hidden="true"></i><span><strong>Register and record payment</strong><small>New subscriptions and renewals</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
			<a href="admin_approvals.php"><i class="fa fa-check-circle" aria-hidden="true"></i><span><strong>Payments to approve</strong><small>UPI renewals sent by members</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
			<a href="admin_packages.php"><i class="fa fa-cubes" aria-hidden="true"></i><span><strong>Packages and prices</strong><small>Modules and price for each package</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
			<a href="admin_reports.php"><i class="fa fa-file-excel-o" aria-hidden="true"></i><span><strong>Yearly reports</strong><small>Subscriptions and renewals, Excel or PDF</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
		</div>
		<div class="admin-dashboard-content">
			<section class="admin-settings-panel" aria-labelledby="admin-settings-title">
				<div class="admin-section-heading">
					<div><h2 id="admin-settings-title">Application settings</h2><p>Update the app name, release details and contact information.</p></div>
				</div>
				<p class="admin-runtime-note">Request from <?php echo isMobileDevice() ? 'mobile or tablet' : 'desktop or laptop'; ?></p>
				<form class="admin-settings-form" name="adminAppInfo" action="AppInfoUpdate.php" method="post">
					<?php echo admin_csrf_field(); ?>
					<div class="admin-form-field">
						<label for="frmAppName">App name</label>
						<input type="text" id="frmAppName" name="frmAppName" value="<?php echo htmlspecialchars(isset($appInfo['app_name']) ? (string)$appInfo['app_name'] : '', ENT_QUOTES, 'UTF-8'); ?>">
					</div>
					<div class="admin-form-field">
						<label for="frmAppVer">App version</label>
						<input type="text" id="frmAppVer" name="frmAppVer" value="<?php echo htmlspecialchars(isset($appInfo['app_version']) ? (string)$appInfo['app_version'] : '', ENT_QUOTES, 'UTF-8'); ?>">
					</div>
					<div class="admin-form-field admin-form-field-wide">
						<label for="frmAppUrl">App URL</label>
						<select name="frmAppUrl" id="frmAppUrl">
							<option value="https://pkastro.com/" <?php echo $g_prod_url_selected; ?>>Production</option>
							<option value="http://preprod.pkastro.com/" <?php echo $g_preprod_url_selected; ?>>Pre-production</option>
							<option value="http://test.pkastro.com/" <?php echo $g_test_url_selected; ?>>Test</option>
							<option value="http://192.168.29.78/pkastro_test/" <?php echo $g_laptop_url_selected; ?>>http://192.168.29.78/pkastro_test/</option>
							<option value="http://192.168.29.14/pkastro_test/" <?php echo $g_desktop_url_selected; ?>>http://192.168.29.14/pkastro_test/</option>
						</select>
					</div>
					<div class="admin-form-field admin-form-field-wide">
						<label for="frmAppDownloadUrl">Download URL</label>
						<textarea id="frmAppDownloadUrl" name="frmAppDownloadUrl" rows="3"><?php echo htmlspecialchars(isset($appInfo['app_download_url']) ? (string)$appInfo['app_download_url'] : '', ENT_QUOTES, 'UTF-8'); ?></textarea>
					</div>
					<div class="admin-form-field">
						<label for="frmAdminPhone">Admin phone</label>
						<input type="text" id="frmAdminPhone" name="frmAdminPhone" value="<?php echo htmlspecialchars(isset($appInfo['admin_phone']) ? (string)$appInfo['admin_phone'] : '', ENT_QUOTES, 'UTF-8'); ?>">
					</div>
					<div class="admin-form-actions">
						<button type="submit" id="btSubmit"><i class="fa fa-floppy-o" aria-hidden="true"></i> Save settings</button>
					</div>
				</form>
			</section>

			<section class="admin-settings-panel" aria-labelledby="migration-settings-title">
				<div class="admin-section-heading">
					<div><h2 id="migration-settings-title">Device migration</h2><p>Control whether eligible users can receive and claim migration codes.</p></div>
				</div>
				<?php if ($migrationAdminError !== '') { ?>
					<p class="admin-runtime-note" role="alert"><?php echo htmlspecialchars($migrationAdminError, ENT_QUOTES, 'UTF-8'); ?></p>
				<?php } elseif ($migrationAdminNotice !== '') { ?>
					<p class="admin-runtime-note" role="status"><?php echo htmlspecialchars($migrationAdminNotice, ENT_QUOTES, 'UTF-8'); ?></p>
				<?php } ?>
				<p class="admin-runtime-note">Current status: <strong><?php echo $migrationAdminOpen ? 'Enabled' : 'Disabled'; ?></strong></p>
				<form class="admin-settings-form" action="admin.php" method="post">
					<input type="hidden" name="migration_toggle" value="1">
					<input type="hidden" name="migration_admin_csrf" value="<?php echo htmlspecialchars($migrationAdminCsrf, ENT_QUOTES, 'UTF-8'); ?>">
					<div class="admin-form-field">
						<label for="migration_open">Migration codes</label>
						<select id="migration_open" name="migration_open" <?php echo $migrationAdminReady ? '' : 'disabled'; ?>>
							<option value="0" <?php echo $migrationAdminOpen ? '' : 'selected'; ?>>Disabled</option>
							<option value="1" <?php echo $migrationAdminOpen ? 'selected' : ''; ?>>Enabled</option>
						</select>
					</div>
					<div class="admin-form-actions">
						<button type="submit" <?php echo $migrationAdminReady ? '' : 'disabled'; ?>>
							<i class="fa fa-floppy-o" aria-hidden="true"></i> Save migration setting
						</button>
					</div>
				</form>
			</section>

			<section class="admin-directory" aria-labelledby="admin-directory-title">
				<div class="admin-directory-toolbar">
					<div class="admin-directory-intro">
						<span class="admin-directory-kicker">Account directory</span>
						<h2 id="admin-directory-title">Registered users</h2>
						<p>Search accounts and review contact, device and subscription details.</p>
					</div>
					<form class="admin-user-search search-box" name="userInfo" action="userInfo.php" method="post">
						<label for="name">Find an account</label>
						<div class="admin-search-controls">
							<input type="text" name="name" id="name" autocomplete="off" placeholder="Search by name or phone" onfocus="this.value='';">
							<div class="result" aria-live="polite"></div>
							<button type="submit"><i class="fa fa-search" aria-hidden="true"></i> Search</button>
						</div>
					</form>
				</div>
				<div class="admin-table-scroll" role="region" aria-label="User accounts" tabindex="0">
					<table class="admin-user-table">
						<thead>
							<tr>
								<th scope="col">ID</th>
								<th scope="col">Name</th>
								<th scope="col">Phone</th>
								<th scope="col">Device ID</th>
								<th scope="col">Last login</th>
								<th scope="col">Account type</th>
								<th scope="col">Registered</th>
								<th scope="col">Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$userRowCount = isset($userInfo['Name']) ? count($userInfo['Name']) : 0;
							for ($i = 0; $i < $userRowCount; $i++) {
								$rowid = (int)$userInfo['rowid'][$i];
								$userType = (string)$userInfo['user_type'][$i];
								?>
								<tr>
									<td><a class="admin-user-id" href="userInfo.php?rowid=<?php echo $rowid; ?>">#<?php echo $rowid; ?></a></td>
									<td class="admin-user-name"><?php echo htmlspecialchars((string)$userInfo['Name'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars((string)$userInfo['phone'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td class="admin-device-id"><?php echo htmlspecialchars((string)$userInfo['imei'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars((string)$userInfo['last_login'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><span class="admin-user-type<?php echo $userType === 'ADMIN' ? ' is-admin' : ''; ?>"><?php echo htmlspecialchars($userType, ENT_QUOTES, 'UTF-8'); ?></span></td>
									<td><?php echo htmlspecialchars((string)$userInfo['registered_date'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><button class="admin-act-as" type="button" onClick="actAs(<?php echo $rowid; ?>)"><i class="fa fa-user-circle-o" aria-hidden="true"></i> Act as</button></td>
								</tr>
							<?php } ?>
							<?php if ($userRowCount === 0) { ?>
							<tr><td class="admin-empty-users" colspan="8">No user accounts found.</td></tr>
							<?php } ?>
						</tbody>
					</table>
				</div>
				<div class="admin-directory-footer">
					<p>Page <?php echo (int)$page; ?> of <?php echo (int)getUserTotal(); ?> <span><?php echo (int)$userRowCount; ?> accounts shown</span></p>
					<nav class="admin-directory-pagination" aria-label="User directory pages"><?php renderAdminUserPagination($page, getUserTotal(), 'admin.php'); ?></nav>
				</div>
			</section>

			<section class="admin-dashboard-section" aria-labelledby="admin-activity-title">
				<div class="admin-section-heading">
					<div><h2 id="admin-activity-title">Recent activity</h2><p>The latest actions recorded across user accounts.</p></div>
				</div>
				<div class="admin-table-scroll" role="region" aria-label="Recent activity log" tabindex="0">
					<table class="admin-user-table admin-activity-table">
						<thead><tr><th scope="col">Time</th><th scope="col">User</th><th scope="col">Activity</th></tr></thead>
						<tbody>
							<?php
							$activityRowCount = isset($activityInfo['name']) ? count($activityInfo['name']) : 0;
							for ($i = 0; $i < $activityRowCount; $i++) {
								?>
								<tr>
									<td><?php echo htmlspecialchars((string)$activityInfo['activity_time'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars((string)$activityInfo['name'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars((string)$activityInfo['activity'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
								</tr>
							<?php } ?>
							<?php if ($activityRowCount === 0) { ?>
							<tr><td class="admin-empty-users" colspan="3">No recent activity found.</td></tr>
							<?php } ?>
						</tbody>
					</table>
				</div>
			</section>

			<section class="admin-dashboard-section" aria-labelledby="admin-activity-summary-title">
				<div class="admin-section-heading">
					<div><h2 id="admin-activity-summary-title">Activity summary</h2><p>Most common recorded actions.</p></div>
				</div>
				<div class="admin-table-scroll admin-summary-scroll" role="region" aria-label="Activity summary">
					<table class="admin-user-table admin-summary-table">
						<thead><tr><th scope="col">Activity</th><th scope="col">Count</th></tr></thead>
						<tbody>
							<?php
							$activitySummaryCount = isset($topActivityInfo['activity_name']) ? count($topActivityInfo['activity_name']) : 0;
							for ($i = 0; $i < $activitySummaryCount; $i++) {
								?>
								<tr>
									<td><?php echo htmlspecialchars((string)$topActivityInfo['activity_name'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo (int)$topActivityInfo['activity_count'][$i]; ?></td>
								</tr>
							<?php } ?>
							<?php if ($activitySummaryCount === 0) { ?>
							<tr><td class="admin-empty-users" colspan="2">No activity summary available.</td></tr>
							<?php } ?>
						</tbody>
					</table>
				</div>
			</section>
		</div>
		<?php } ?>
	  </div>
	</div>
</div>

</body>

</html>