<?php  
include "lib.php";

$conn="";
$imei="";
$appInfo=array();
$userInfo=array();
$results_per_page = 15; // number of results per page
$page = isset($_GET["page"]) ? max(1, (int)$_GET["page"]) : 1;
$start_from = ($page - 1) * $results_per_page;
$userTotalPages = 1;

$DEBUG= (int) isset($_SESSION['debug']) ? $_SESSION['debug'] : 0;

require_once __DIR__ . '/includes/admin_pin.php';
admin_require(array('ADMIN', 'SUPER'));

$maintenanceSection = isset($_GET['section']) && $_GET['section'] === 'theme' ? 'theme' : 'users';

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

if ($maintenanceSection !== 'theme') {
	//timezone for one NY co-ordinate
	debug("<BR>TEST - " . get_nearest_timezone(-38.451931,145.238983));
	// more faster and accurate if you can pass the country code
	//echo get_nearest_timezone(40.772222, -74.164581, 'US') ;
	debug("<BR>TEST - " . get_nearest_timezone(19.076090, 72.854118,'IN'));
}

if ($maintenanceSection === 'theme') {
	require_once __DIR__ . '/client_theme_admin_controller.php';
	$themeState = clientThemeAdminState('maintenance.php?section=theme');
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
	getUserDetails();
}


?>

<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="https://html5-templates.com/" />
    <title><?php echo $maintenanceSection === 'theme' ? 'Client theme settings' : 'PNK Astro admin page'; ?></title>
    <meta name="description" content="One stop website for Jamakol Prasannam">
	
	<link rel="stylesheet" href="css/main.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/chart_style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/client_theme_css.php">
	<link rel="stylesheet" href="css/admin-modern.css?<?php echo date('ymdhis'); ?>">
	<?php if ($maintenanceSection === 'theme') { ?><link rel="stylesheet" href="css/client-theme-admin.css?<?php echo date('ymdhis'); ?>"><?php } ?>
	<link href='https://fonts.googleapis.com/css?family=Julius Sans One' rel='stylesheet'>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">    

	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

    <script src="script.js"></script>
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
	
}

function placeOnBlur() {
	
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
		
    </script>
</head>

<body class="admin-ui admin-ui-maintenance" onLoad="init();">

<div class="title"></div>
<?php displayUserInfo($_SESSION['userinfo']); ?>
<div class="admin-shell">
	<div class='column-body'>
		<?php if ($maintenanceSection === 'theme') { ?>
			<?php include __DIR__ . '/client_theme_admin_panel.php'; ?>
		<?php } else { ?>
			<header class="admin-page-heading">
				<div><span class="admin-page-eyebrow">MAINTENANCE</span><h1>User management</h1><p>Review accounts, search users and manage registration status.</p></div>
				<span class="admin-page-badge">Management workspace</span>
			</header>
			<div class="admin-report-links">
				<a href="admin_dashboard.php"><i class="fa fa-bar-chart" aria-hidden="true"></i><span><strong>Dashboard</strong><small>Users, money, usage and renewals due</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
				<a href="admin_register.php"><i class="fa fa-user-plus" aria-hidden="true"></i><span><strong>Register and record payment</strong><small>New subscriptions and renewals</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
				<a href="admin_approvals.php"><i class="fa fa-check-circle" aria-hidden="true"></i><span><strong>Payments to approve</strong><small>UPI renewals sent by members</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
				<a href="admin_packages.php"><i class="fa fa-cubes" aria-hidden="true"></i><span><strong>Packages and prices</strong><small>Modules and price for each package</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
				<a href="admin_reports.php"><i class="fa fa-file-excel-o" aria-hidden="true"></i><span><strong>Yearly reports</strong><small>Subscriptions and renewals, Excel or PDF</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
			</div>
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
							<input type="text" name="name" id="name" autocomplete="off" placeholder="Search by name or phone">
							<button type="submit" id="btSubmit"><i class="fa fa-search" aria-hidden="true"></i> Search</button>
						</div>
						<div class="result" aria-live="polite"></div>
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
								<th scope="col">Account type</th>
								<th scope="col">Registered</th>
								<th scope="col">Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$userRowCount = isset($userInfo['Name']) ? count($userInfo['Name']) : 0;
							$isAdmin = isset($_SESSION['userinfo']['user_type']) && $_SESSION['userinfo']['user_type'] === 'ADMIN';
							for ($i = 0; $i < $userRowCount; $i++) {
								$rowid = (int)$userInfo['rowid'][$i];
								$userType = (string)$userInfo['user_type'][$i];
								$canOpenProfile = $isAdmin || $userType !== 'ADMIN';
								?>
								<tr>
									<td>
										<?php if ($canOpenProfile) { ?>
										<a class="admin-user-id" href="userInfo.php?rowid=<?php echo $rowid; ?>">#<?php echo $rowid; ?></a>
										<?php } else { ?>
										<span class="admin-user-id is-restricted">#<?php echo $rowid; ?></span>
										<?php } ?>
									</td>
									<td class="admin-user-name"><?php echo htmlspecialchars((string)$userInfo['Name'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars((string)$userInfo['phone'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td class="admin-device-id"><?php echo htmlspecialchars((string)$userInfo['imei'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><span class="admin-user-type<?php echo $userType === 'ADMIN' ? ' is-admin' : ''; ?>"><?php echo htmlspecialchars($userType, ENT_QUOTES, 'UTF-8'); ?></span></td>
									<td><?php echo htmlspecialchars((string)$userInfo['registered_date'][$i], ENT_QUOTES, 'UTF-8'); ?></td>
									<td>
										<?php if ($isAdmin) { ?>
										<button class="admin-act-as" type="button" onClick="actAs(<?php echo $rowid; ?>)"><i class="fa fa-user-circle-o" aria-hidden="true"></i> Act as</button>
										<?php } else { ?>
										<span class="admin-no-action" aria-hidden="true">-</span>
										<?php } ?>
									</td>
								</tr>
							<?php } ?>
							<?php if ($userRowCount === 0) { ?>
							<tr><td class="admin-empty-users" colspan="7">No user accounts found.</td></tr>
							<?php } ?>
						</tbody>
					</table>
				</div>

				<div class="admin-directory-footer">
					<p>Page <?php echo (int)$page; ?> of <?php echo (int)getUserTotal(); ?> <span><?php echo (int)$userRowCount; ?> accounts shown</span></p>
					<nav class="admin-directory-pagination" aria-label="User directory pages"><?php renderAdminUserPagination($page, getUserTotal(), 'maintenance.php'); ?></nav>
				</div>

				<div class="admin-report-links">
					<a href="current_expiry_report.html"><i class="fa fa-calendar-check-o" aria-hidden="true"></i><span><strong>Upcoming expiry report</strong><small>Review subscriptions nearing expiry</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
					<a href="previous_expiry_report.html"><i class="fa fa-history" aria-hidden="true"></i><span><strong>Expired accounts report</strong><small>Review previously expired subscriptions</small></span><i class="fa fa-chevron-right" aria-hidden="true"></i></a>
				</div>
			</section>
		<?php } ?>
	  </div>
	</div>
</div>

</body>

</html>