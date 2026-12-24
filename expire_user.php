<?php session_start();
include "lib.php";
if (PHP_SAPI !== 'cli') {
	require_once __DIR__ . '/includes/admin_pin.php';
	admin_require();
}

$conn="";

function validateUserExpiry()
{
	global $conn, $phone;
	
	$conn = dbConnect($conn);
	
	startSqlTxn($conn);

	try {
		$sql = "call remove_trial();";
		
		debug($sql);
	
		if(!mysqli_query($conn, $sql)){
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

//Execute user expiry

validateUserExpiry();

?>