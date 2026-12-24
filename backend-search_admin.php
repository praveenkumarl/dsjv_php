<?php
require_once __DIR__ . '/webview_only.php';
require_once __DIR__ . '/includes/admin_pin.php';
admin_require(array('ADMIN', 'SUPER'));
?>
<link rel="stylesheet" href="css/chart_style.css?<?php echo date('ymdhis'); ?>">
<?php
include "db.php";

$conn="";

/* Attempt MySQL server connection. Assuming you are running MySQL
server with default setting (user 'root' with no password) */
$conn=dbConnect($conn);
 
// Check connection
if($conn === false){
    app_fail('search database connection: ' . mysqli_connect_error(), 503);
}
 
if(isset($_REQUEST["term"])){
    // Prepare a select statement
    //$sql = "SELECT Name FROM user WHERE Name LIKE ?";
	$sql = "SELECT Name,phone,imei FROM user WHERE (Name LIKE ?) or (Phone LIKE ?)";
    
    if($stmt = mysqli_prepare($conn, $sql)){
        // Bind variables to the prepared statement as parameters
       // mysqli_stmt_bind_param($stmt, "s", $param_term);
	    mysqli_stmt_bind_param($stmt, "ss", $param_term1,$param_term1);

        // Set parameters
        //$param_term = '%' . $_REQUEST["term"] . '%';
		$param_term1 = '%' . $_REQUEST["term"] . '%';
		$param_term2 = '%' . $_REQUEST["term"] . '%';
        
        // Attempt to execute the prepared statement
        if(mysqli_stmt_execute($stmt)){
            $result = mysqli_stmt_get_result($stmt);
            
            // Check number of rows in the result set
            if(mysqli_num_rows($result) > 0){
                // Fetch result rows as an associative array
                while($row = mysqli_fetch_array($result, MYSQLI_ASSOC)){
					 //echo "<p id='search'>" . $row["Name"] . "</p>";
					 //echo "<div id='search' style='display:box;background:gold;border-color: red;border: 1px solid;'>" . $row["Name"] . "</div>";
					 echo "<div id='search' style='display:box;background:gold;border-color: red;border: 1px solid;'>" . $row["Name"] . "|" . $row["phone"] . "|" . $row["imei"] . "</div>";
                }
            } else{
                echo "<p id='search_err'>No matches found</p>";
            }
        } else{
            app_db_failure(mysqli_error($conn) . ' | ' . $sql);
        }
    }
     
    // Close statement
    mysqli_stmt_close($stmt);
}
 
// close connection
dbDisconnect($conn);
?>