 <?php 
session_start();
include "lib.php"; 

$DEBUG= 1;//(int) isset($_SESSION['debug']) ? $_SESSION['debug'] : 0;
$conn="";
$error="";

//for birthchart
$name = isset($_GET["name"]) ? $_GET["name"] : "";
$sex = isset($_GET["sex"]) ? $_GET["sex"] : "";
$savemode = isset($_GET["savemode"]) ? $_GET["savemode"] : "";
$savemode = intval($savemode);
$g_rowid = isset($_GET["rowid"]) ? $_GET["rowid"] : "-1";
$g_notes = isset($_POST["hNotesTxt"]) ? $_POST["hNotesTxt"] : "";
$g_default_save = isset($_GET["default_save"]) ? true : false;

//for jamakol
$question = isset($_GET["question"]) ? $_GET["question"] : "";
$analysis = isset($_POST["analysis"]) ? $_POST["analysis"] : "";
$savemode = isset($_GET["savemode"]) ? $_GET["savemode"] : "";
$g_rowid = isset($_GET["rowid"]) ? $_GET["rowid"] : "-1";
$savemode = intval($savemode);

// for both birthchart and jamakol
$place = isset($_GET["place"]) ? $_GET["place"] : "";
$g_tz = explode('|',$place)[1];
$date = isset($_GET["date"]) ? $_GET["date"] : "";
$time = isset($_GET["time"]) ? $_GET["time"] : "";
$transit_date = isset($_GET["transit_date"]) ? $_GET["transit_date"] : "";
$transit_time = isset($_GET["transit_time"]) ? $_GET["transit_time"] : "";

//matching chart
$girlname = isset($_GET["girlname"]) ? $_GET["girlname"] : "";
$place_girl = isset($_GET["place_girl"]) ? $_GET["place_girl"] : "";
$date_girl = isset($_GET["in_date_girl"]) ? $_GET["in_date_girl"] : "";
$time_girl = isset($_GET["in_time_girl"]) ? $_GET["in_time_girl"] : "";
$mark = isset($_GET["mark"]) ? $_GET["mark"] : 0;

$boyname = isset($_GET["boyname"]) ? $_GET["boyname"] : "";
$place_boy = isset($_GET["place_boy"]) ? $_GET["place_boy"] : "";
$date_boy = isset($_GET["in_date_boy"]) ? $_GET["in_date_boy"] : "";
$time_boy = isset($_GET["in_time_boy"]) ? $_GET["in_time_boy"] : "";

$phone = isset($_COOKIE["phone"]) ? $_COOKIE["phone"] : (isset($_SESSION['userinfo']['phone']) ? $_SESSION['userinfo']['phone'] : "");
$charttype = isset($_GET["charttype"]) ? $_GET["charttype"] : "";

if (isset($_GET["analysis_only"]) && $_GET["analysis_only"] === "1") {
	header("Content-Type: application/json; charset=utf-8");
	$sendAnalysisResponse = function($status, $success) {
		http_response_code($status);
		echo json_encode(array("success" => $success));
		exit;
	};

	$analysisRowId = isset($_GET["rowid"]) ? filter_var($_GET["rowid"], FILTER_VALIDATE_INT) : false;
	$sessionPhone = isset($_SESSION["userinfo"]["phone"]) ? (string)$_SESSION["userinfo"]["phone"] : "";
	$analysis = isset($_POST["analysis"]) && is_string($_POST["analysis"]) ? $_POST["analysis"] : null;
	$postedToken = isset($_POST["csrf_token"]) && is_string($_POST["csrf_token"]) ? $_POST["csrf_token"] : "";
	if ($charttype !== "j" || $analysisRowId === false || $analysisRowId < 1 || $sessionPhone === ""
		|| !isLogged() || $analysis === null || !isset($_SESSION["jamakol_analysis_token"])
		|| !hash_equals($_SESSION["jamakol_analysis_token"], $postedToken)) {
		$sendAnalysisResponse(400, false);
	}
	if (mb_strlen($analysis, "UTF-8") > 500) {
		$sendAnalysisResponse(400, false);
	}

	try {
		$conn = dbConnect($conn);
		if (!($conn instanceof mysqli)) {
			$sendAnalysisResponse(500, false);
		}

		$stmt = $conn->prepare("UPDATE jama_chart SET analysis = ? WHERE rowid = ? AND phone = ?");
		$stmt->bind_param("sis", $analysis, $analysisRowId, $sessionPhone);
		$stmt->execute();
		$updatedRows = $stmt->affected_rows;
		$stmt->close();

		if ($updatedRows === 0) {
			$check = $conn->prepare("SELECT rowid FROM jama_chart WHERE rowid = ? AND phone = ?");
			$check->bind_param("is", $analysisRowId, $sessionPhone);
			$check->execute();
			$check->store_result();
			$recordExists = $check->num_rows === 1;
			$check->close();
			if (!$recordExists) {
				dbDisconnect($conn);
				$sendAnalysisResponse(404, false);
			}
		}

		$_SESSION["orig_analysis"] = $analysis;
		dbDisconnect($conn);
		$sendAnalysisResponse(200, true);
	} catch (mysqli_sql_exception $exception) {
		error_log("Jamakol analysis save failed: " . $exception->getMessage());
		if ($conn instanceof mysqli) {
			dbDisconnect($conn);
		}
		$sendAnalysisResponse(500, false);
	}
}

?>

<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="https://html5-templates.com/" />
	
    <title>PNK Astro</title>
    <script type="text/javascript">
	
	function showSavedBirthCharts(){
		window.open('birthChartDisplay.php','_self');
	}
	
	function showSavedJamaCharts(){
		window.open('jamaChartDisplay.php','_self');
	}
	
	function showSavedMatchingCharts(){
		window.open('matchingChartDisplay.php','_self');
	}
	
	function showChart(rownum,place,name,sex,date,time,g_notes,transitDate,transitTime)
	{	
		//document.getElementById("place").value = document.getElementById("col4"+rownum).innerHTML;
		document.getElementById("place").value = place;
		document.getElementById("name").value = name;
		document.getElementById("sex").value = sex;
		document.getElementById("in_date").value = date;
		document.getElementById("in_time").value = time;
		document.getElementById("lang").value = 'Tamil';
		document.getElementById("rowid").value = rownum;
		document.getElementById("notes").value = g_notes;
		var transitDateInput = document.getElementById("nTrDate");
		var transitTimeInput = document.getElementById("nTrTime");
		if (transitDate) transitDateInput.value = transitDate;
		else transitDateInput.disabled = true;
		if (transitTime) transitTimeInput.value = transitTime;
		else transitTimeInput.disabled = true;
		
		document.getElementById("hiddenViewBirthChart").submit();
		
		$('#loader').show();
	}
		
    </script>
<script src="js/pdf-loader.js?v=5"></script>
</head>

<body>
<!-- (A) HIDDEN HTML FORM -->
<form id="hiddenViewBirthChart" action="Birth_Chart.php" method="post" style="display:none;">
  <input type="hidden" id="place" name="place" required/>
  <input type="hidden" id="name" name="name" required/>
  <input type="hidden" id="sex" name="sex" required/>
  <input type="hidden" id="in_date" name="in_date" required/>
  <input type="hidden" id="in_time" name="in_time" required/>
  <input type="hidden" id="nTrDate" name="nTrDate"/>
  <input type="hidden" id="nTrTime" name="nTrTime"/>
  <input type="hidden" id="lang" name="lang" required/>
  <input type="hidden" id="rowid" name="rowid" required/>
  <input type="hidden" id="notes" name="notes" required/>
</form>

<!-- (A) HIDDEN HTML FORM -->
<form id="hiddenViewJamaChart" action="Jamakol_Chart.php" method="post" style="display:none;">
  <input type="hidden" id="place" name="place" required/>
  <input type="hidden" id="name" name="name" required/>
  <input type="hidden" id="in_date" name="in_date" required/>
  <input type="hidden" id="in_time" name="in_time" required/>
  <input type="hidden" id="lang" name="lang" required/>
  <input type="hidden" id="in_degree" name="in_degree" required/>
   <input type="hidden" id="nDegree" name="nDegree" required/>
</form>


<?php

function saveBirthChartToDB($in_savemode)
{
	global $conn,$place,$date,$time,$phone,$name,$g_notes,$g_rowid,$sex,$g_default_save,$g_tz;
	
	date_default_timezone_set($g_tz);
	$db_date=date("Y-m-d",strtotime($date));
	
	$conn=dbConnect($conn);
	
	startSqlTxn($conn);

	try {	
		if($in_savemode==0){ //insert
			$sql = "INSERT INTO birth_chart (phone,name,sex,place,birth_date,birth_time,notes) VALUES ('$phone','$name','$sex','$place','$date','$time','$g_notes')";
			$msg = 'Record inserted successfully...';
		}
		else{ //update existing record
			$sql = "UPDATE birth_chart SET phone='$phone',name='$name',sex='$sex',place='$place',birth_date='$date',birth_time='$time',notes='$g_notes' where rowid='$g_rowid'";
			$msg = 'Record updated successfully...';
		}
		
		if(mysqli_query($conn, $sql)){
			if($g_default_save){
				if($in_savemode == 0){
					$sql = "SELECT getMaxBirthRowId('$phone') AS rowid;";
					if($result = mysqli_query($conn, $sql)){
						$row = $result->fetch_assoc();
						$g_rowid = $row["rowid"];
					}
				}
				commitSqlTxn($conn);
				echo "<script>alert('$msg');showChart('$g_rowid','$place','$name','$sex','$date','$time','$g_notes'," . json_encode($transit_date) . "," . json_encode($transit_time) . ");</script>";
			}
			else{
				commitSqlTxn($conn);
				echo "<script>alert('$msg');showSavedBirthCharts();</script>";
			}
		} else{
			app_db_failure(mysqli_error($conn) . ' | ' . $sql);
		}
		
		/* If code reaches this point without errors then commit the data in the database */
		commitSqlTxn($conn);
		
	} 
	catch (mysqli_sql_exception $exception) {
		if ($exception->getCode() == 1062) {
			echo "<script>alert('ERROR: Chart already exits');showSavedBirthCharts();</script>";
		}
		else{
			app_db_failure($exception->getMessage());
		}
		
		mysqli_rollback($conn);

		throw $exception;
	}
	
	dbDisconnect($conn);
}

function saveMatchingChartToDB()
{
	global $conn,$phone,$girlname,$place_girl,$date_girl,$time_girl,$boyname,$place_boy,$date_boy,$time_boy, $mark;
	
	$date_girl=date("Y-m-d",strtotime($date_girl));
	$date_boy=date("Y-m-d",strtotime($date_boy));
	
	$conn=dbConnect($conn);
	
	startSqlTxn($conn);

	try {	
		$sql = "INSERT INTO matching_chart (phone,g_name,g_place,g_birth_date,g_birth_time,b_name,b_place,b_birth_date,b_birth_time,mark) VALUES ('$phone','$girlname','$place_girl','$date_girl','$time_girl','$boyname','$place_boy','$date_boy','$time_boy','$mark')";
		
		if(mysqli_query($conn, $sql)){
			echo "<script>alert('Records inserted successfully.');showSavedMatchingCharts();</script>";
		} else{
			app_db_failure(mysqli_error($conn) . ' | ' . $sql);
		}
		
		/* If code reaches this point without errors then commit the data in the database */
		commitSqlTxn($conn);
		
	} 
	catch (mysqli_sql_exception $exception) {
		if ($exception->getCode() == 1062) {
		    echo "<script>alert('ERROR: Chart already exits');showSavedMatchingCharts();</script>";
		}
		
		mysqli_rollback($conn);

		throw $exception;
	}
	
	dbDisconnect($conn);
}

function saveJamaChartToDB($in_savemode)
{
	global $conn,$place,$date,$time,$phone,$question, $analysis, $g_rowid;
	
	$db_date=date("Y-m-d",strtotime($date));
	
	$conn=dbConnect($conn);
	
	startSqlTxn($conn);

	try {
		if($in_savemode==0){ //insert
			$sql = "INSERT INTO jama_chart (phone,question,analysis,place,birth_date,birth_time) VALUES ('$phone','$question','$analysis','$place','$date','$time')";
		}
		else{ //update existing record
			$sql = "UPDATE jama_chart SET question='$question',analysis='$analysis' where rowid='$g_rowid'";
		}
	
		if(mysqli_query($conn, $sql)){
			echo "<script>alert('Records inserted/updated successfully.');showSavedJamaCharts();</script>";
		} else{
			app_db_failure(mysqli_error($conn) . ' | ' . $sql);
		}
		
		/* If code reaches this point without errors then commit the data in the database */
		commitSqlTxn($conn);
		
	} 
	catch (mysqli_sql_exception $exception) {
		if ($exception->getCode() == 1062) { //will not be required as we have added update statement, should be removed in future
			echo "<script>alert('ERROR: Chart already exits'.$sql);showSavedJamaCharts();</script>";
		}
		
		mysqli_rollback($conn);

		throw $exception;
	}
	
	dbDisconnect($conn);
}

//Saving the chart details, question, analysis to db

switch($charttype)
{
	case 'b':
		saveBirthChartToDB($savemode);
		break;
	case 'j':
		saveJamaChartToDB($savemode);
		break;
	case 'm':
		saveMatchingChartToDB();
		break;
	default:
		break;
}

?>



</body>

</html>