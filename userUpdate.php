<?php session_start();
include "lib.php";
require_once __DIR__ . '/includes/admin_pin.php';
admin_require(array('ADMIN', 'SUPER'));
admin_require_csrf();

$conn="";

$user_name = $_POST['Name'];
$_SESSION['Name']=$user_name;
$phone = $_POST['phone'];
$imei = $_POST['imei'];
$expiry_date = $_POST['expiry_date'];
$old_expiry_date = $_SESSION['userinfo']['expiry_date'];
$usertype = $_POST['usertype'];
$old_usertype = $_POST['old_usertype'];
$id = $_POST['id'];

function updateUser()
{
	global $conn, $user_name, $phone, $imei, $usertype, $old_usertype, $id;
	
	$conn = dbConnect($conn);
	
	require_once __DIR__ . '/includes/business.php';
	$before = biz_q($conn, 'SELECT phone FROM user WHERE rowid=?', array((string)$id));
	
	startSqlTxn($conn);

	try {
		biz_rename_phone($conn, (string)($before[0]['phone'] ?? ''), (string)$phone);
		$sql = "UPDATE user SET name = '" . sql_escape($conn, $user_name) . "', phone = '" . sql_escape($conn, $phone) . "', imei='" . sql_escape($conn, $imei) . "', user_type='" . sql_escape($conn, $usertype) . "' where rowid='" . sql_escape($conn, $id) . "'";
		
		debug($sql);
	
		if(mysqli_query($conn, $sql)){
			echo "<script>alert('Records updated successfully.');</script>";
		} else{
			app_db_failure(mysqli_error($conn) . ' | ' . $sql);
		}
		
		/* If code reaches this point without errors then commit the data in the database */
		commitSqlTxn($conn);
		
	} catch (mysqli_sql_exception $exception) {
		mysqli_rollback($conn);
		echo "ERROR updating the data";

		throw $exception;
	}
	
	//Log user acitivity
	if(isset($_COOKIE["phone"])) {
		$activity = 'User Update|'.$user_name."|".$phone."|".$imei."|".$old_usertype."|".$usertype;
		logActivity($conn,$_COOKIE["phone"],$activity);
	}
	
	dbDisconnect($conn);
}

function updateExpiryDate()
{
	global $conn, $old_expiry_date, $expiry_date, $user_name, $phone, $imei;
	
	$conn = dbConnect($conn);
	
	startSqlTxn($conn);

	try {
		$sql = "UPDATE user_trial SET expiry_date = '" . sql_escape($conn, $expiry_date) . "' where imei='" . sql_escape($conn, $imei) . "'";
		
		debug($sql);
	
		if(mysqli_query($conn, $sql)){
			echo "<script>alert('Records updated successfully.');</script>";
		} else{
			app_db_failure(mysqli_error($conn) . ' | ' . $sql);
		}
		
		/* If code reaches this point without errors then commit the data in the database */
		commitSqlTxn($conn);
		
	} catch (mysqli_sql_exception $exception) {
		mysqli_rollback($conn);
		echo "ERROR updating the data";

		throw $exception;
	}
	
	//Log user acitivity
	if(isset($_COOKIE["phone"])) {
		$activity = 'User Expiry Update|'.$user_name."|".$phone."|".$imei."|"."old-expiry-date=$old_expiry_date,new-expiry-date=$expiry_date";
		logActivity($conn,$_COOKIE["phone"],$activity);
	}
	
	dbDisconnect($conn);
}

//Saving the app info to db

updateUser();

if(!strcmp($old_expiry_date,$expiry_date)==0){
	updateExpiryDate();
}
else{
	echo "<script>alert('Expiry date same and not updated');</script>";
}

if(strcmp($_SESSION['user_type'],"ADMIN")==0){
	header( "Refresh:0; url=admin.php", true, 303);
}
else{
	header( "Refresh:0; url=maintenance.php", true, 303);
}

?>