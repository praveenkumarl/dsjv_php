<?php session_start();
include "db.php";
include "lib.php";
require_once __DIR__ . '/includes/admin_pin.php';
admin_require();
admin_require_csrf();

$conn="";

$appname = $_POST['frmAppName'];
$appver = $_POST['frmAppVer'];
$appurl = $_POST['frmAppUrl'];
$appdownloadurl = $_POST['frmAppDownloadUrl'];
$adminphone = $_POST['frmAdminPhone'];

function updateAppInfo()
{
	global $conn, $appname, $appver, $appurl, $appdownloadurl, $adminphone;
	
	$conn = dbConnect($conn);
	
	startSqlTxn($conn);

	try {
		$sql = "UPDATE app_info SET app_name = '" . sql_escape($conn, $appname) . "', app_version = '" . sql_escape($conn, $appver) . "', app_url='" . sql_escape($conn, $appurl) . "',app_download_url='" . sql_escape($conn, $appdownloadurl) . "',admin_phone='" . sql_escape($conn, $adminphone) . "'";
		
		debug($sql);
	
		if(mysqli_query($conn, $sql)){
			echo("Records updated successfully.");
		} else{
			app_db_failure(mysqli_error($conn) . ' | ' . $sql);
		}
		
		/* If code reaches this point without errors then commit the data in the database */
		commitSqlTxn($conn);
		
	} catch (mysqli_sql_exception $exception) {
		mysqli_rollback($conn);

		throw $exception;
	}
	
	dbDisconnect($conn);
}

//Saving the app info to db

updateAppInfo();

header( "Refresh:2; url=".$_SERVER['HTTP_REFERER'], true, 303);
?>