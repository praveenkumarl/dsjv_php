<?php 

require_once "lib.php";
include_once "lang/lang.php";

// Initialize language from cookie or default to Tamil
$language = isset($_COOKIE['language']) && strtolower(trim($_COOKIE['language'])) === 'english' ? 'english' : 'tamil';
init_language($language);

$DEBUG= (int) isset($_GET['debug']) ? $_GET['debug'] : 0;
$flag = (int)isset($_GET['flag']) ? $_GET['flag'] : 0;

$conn="";
$lat="";
$lon="";
$gmt_offset="";
$gmt_offset_dst="";
$city="";
$sunrise=""; 
$sunset="";
$sunrise_tom="";
$day_hora_data=array();
$night_hora_data=array();
$current_hora=array();

// Determine place: prefer GET -> POST -> session -> default
$place = null;
$place_from_get = false;
$place_from_post = false;
if (isset($_GET['place']) && strlen($_GET['place'])) {
	$place = $_GET['place'];
	$place_from_get = true;
} elseif (isset($_POST['place']) && strlen($_POST['place'])) {
	$place = $_POST['place'];
	$place_from_post = true;
} elseif (isset($_SESSION['horaplace']) && strlen($_SESSION['horaplace'])) {
	$place = $_SESSION['horaplace'];
} else {
	$place = "Chennai|Asia/Kolkata";
}

// Optional separate tz parameter can override the TZ part of place
if (isset($_GET['tz']) && strlen($_GET['tz'])) {
	$cityOnly = strtok($place, "|");
	$place = $cityOnly . '|' . $_GET['tz'];
	// treat tz override from GET as GET-sourced change — do not persist to session
	$place_from_get = true;
}

// Persist the chosen place to session only if it was posted (explicit user selection).
if ($place_from_post) {
	$_SESSION['horaplace'] = $place;
}

$sub_type = isset($_POST['sub_type']) ? $_POST['sub_type'] : "2"; //to identify form submission button

if(isset($_GET["phone"])) {
	$_SESSION['phone']=$_GET["phone"];
	
	$cookie_name = "phone";
	$cookie_value = $_GET["phone"];
	setcookie($cookie_name, $cookie_value, time() + (86400 * 30), "/"); // 86400 = 1 day
}

$city=strtok($place,"|");

$TZ=strtok("|");

if(!empty($TZ))
{
	date_default_timezone_set($TZ);
}
else{
	date_default_timezone_set("Asia/Kolkata");
}

if(strpos($sub_type,'2')===0){
	$curr_time = isset($_POST["nTime"]) ? $_POST["nTime"] : date("H:i");
}
else{
	$curr_time = date("H:i");
}

if(strpos($sub_type,'2')===0){
	$curr_date = isset($_POST["nDate"]) ? $_POST["nDate"] : date("Y-m-d");
}
else{
	$curr_date = date("Y-m-d");
}

if(isset($_GET['date']) && isset($_GET['time']) && isset($_GET['place'])){
	$curr_date = $_GET["date"];
	$curr_time = $_GET["time"];
	$place = $_GET["place"];
}

function displayHorai($lat,$lon)
{
	global $curr_time,$sunrise,$sunset,$curr_date,$day_hora_data,$night_hora_data;
	
	$sunrise = getSunrise(strtotime($curr_date),floatval($lat), floatval($lon));
	$sunrise = substr($sunrise,0,5);
	debug("SUNRISE=".$sunrise);

	$sunset = getSunset(strtotime($curr_date),floatval($lat), floatval($lon));
	$sunset = substr($sunset,0,5);
	debug("SUNSET=".$sunset);
	
	if(strtotime($curr_time) < strtotime($sunrise)){	//Before sunset, hence previous day hora chart
		calculateHoraPrevDay($lat,$lon);
		displayHoraTable($night_hora_data);
	}
	else{
		calculateHoraCurrentDay($lat,$lon);
		displayHoraTable($day_hora_data);
	}
}

function getSubHora($start_time,$curr_time,$hora_lord,$hora_time)
{	
	$sub_hora_order_sun = array("சூரி","சந்","செ","புத","குரு");
	$sub_hora_order_moo = array("சந்","செ","புத","குரு","சுக்");
	$sub_hora_order_mer = array("புத","குரு","சுக்","சனி","சூரி");
	$sub_hora_order_ven = array("சுக்","சனி","சூரி","சந்","செ");
	$sub_hora_order_mar = array("செ","புத","குரு","சுக்","சனி");
	$sub_hora_order_jup = array("குரு","சுக்","சனி","சூரி","சந்");
	$sub_hora_order_sat = array("சனி","சூரி","சந்","செ","புத");
	
	debug ("getSubHoraTEST=".$hora_time);
	debug("getSubHora-start_time=".$start_time."getSubHora-curr_time=".$curr_time);
	
	$subHoraTime = minutesToTime(timeToMinutes($hora_time)/5);
	//$sub_hora_idx = ceil(timeToMinutes(subtractTime($curr_time,$start_time))/timeToMinutes($subHoraTime))-1;
	$sub_hora_idx = floor(timeToMinutes(subtractTime($curr_time,$start_time))/timeToMinutes($subHoraTime));
	
	debug ("subHoraTime=".$subHoraTime);

	if($sub_hora_idx==5)
	{
		//$subHora_starttime = addTime($start_time,minutesToTime($sub_hora_idx*timeToMinutes($subHoraTime)));
		$sub_hora_idx = 4;
	}
	else{
		$subHora_starttime = addTime($start_time,minutesToTime($sub_hora_idx*timeToMinutes($subHoraTime)));
	}
	
	debug ("sub_hora_idx=".$sub_hora_idx);
	
	if($sub_hora_idx==4)
	{
		$subHora_endtime = addTime($start_time,$hora_time);
	}
	else{
		//$subHora_endtime = subtractTime(addTime($subHora_starttime,$subHoraTime),"00:01");
		$subHora_endtime = addTime($subHora_starttime,$subHoraTime);
	}
	
	$subHora = "";
	
	switch($hora_lord){
		case "சூரி":
			$subHora = $sub_hora_order_sun[$sub_hora_idx] . "<BR>". date("h:i A",strtotime($subHora_endtime)) ." ".__('to');
			break;
		case "சுக்":
			$subHora = $sub_hora_order_ven[$sub_hora_idx] . "<BR>". date("h:i A",strtotime($subHora_endtime)) ." ".__('to');
			break;
		case "புத":
			$subHora = $sub_hora_order_mer[$sub_hora_idx] . "<BR>". date("h:i A",strtotime($subHora_endtime)) ." ".__('to');
			break;
		case "சந்":
			$subHora = $sub_hora_order_moo[$sub_hora_idx] . "<BR>". date("h:i A",strtotime($subHora_endtime)) ." ".__('to');
			break;
		case "சனி":
			$subHora = $sub_hora_order_sat[$sub_hora_idx] . "<BR>". date("h:i A",strtotime($subHora_endtime)) ." ".__('to');
			break;
		case "குரு":
			$subHora = $sub_hora_order_jup[$sub_hora_idx] . "<BR>". date("h:i A",strtotime($subHora_endtime)) ." ".__('to');
			break;
		case "செ":
			$subHora = $sub_hora_order_mar[$sub_hora_idx] . "<BR>". date("h:i A",strtotime($subHora_endtime)) ." ".__('to');
			break;
	}
	
	return $subHora;
}

function calculateHoraCurrentDay($lat,$lon)
{
	global $curr_date, $curr_time, $sunrise, $sunset, $sunrise_tom, $next_day,$prev_day,$day_hora_data,$current_hora;
	$current_hora_flag = false;
	
	$sun_hora = array("சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத");
	$mon_hora = array("சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு");
	$tue_hora = array("செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்");
	$wed_hora = array("புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி");
	$thu_hora = array("குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி");
	$fri_hora = array("சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்");
	$sat_hora = array("சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ");
	
	$palan_detail = array("dummy");
	
	$dayofweek = date('w', strtotime($curr_date)); 
	
	$prev_day=date("Y-m-d",strtotime($curr_date. ' - 1 days'));
	$next_day=date("Y-m-d",strtotime($curr_date. ' + 1 days'));
	
	$sunrise_tom = getSunrise(strtotime($next_day),floatval($lat), floatval($lon));
	$sunrise_tom = substr($sunrise_tom,0,5);
	debug("SUNRISE TOMORROW=".$sunrise_tom);
	
	$sunset_prev = getSunset(strtotime($prev_day),floatval($lat), floatval($lon));
	$sunset_prev = substr($sunset_prev,0,5);
	debug("SUNSET YESTERDAY=".$sunset_prev);
	
	$day_hora_time = MinutesToTime(timeToMinutes(subtractTime($sunset,$sunrise))/12);
	
	$night_hora_time = MinutesToTime(timeToMinutes(addTime(subtractTime("23:59",$sunset),$sunrise_tom))/12);
	
	debug("***DAYOFWEEK=".$dayofweek."***");
	
	switch($dayofweek){
		case 0:
			$curr_day = $sun_hora;
			break;
		case 1:
			$curr_day = $mon_hora;
			break;
		case 2:
			$curr_day = $tue_hora;
			break;
		case 3:
			$curr_day = $wed_hora;
			break;
		case 4:
			$curr_day = $thu_hora;
			break;
		case 5:
			$curr_day = $fri_hora;
			break;
		case 6:
			$curr_day = $sat_hora;
			break;
	}
	
	$start_time = substr($sunrise,0,5);
	
	$count = 1;
	$temp =$sunrise;
	
	debug('[[[['.$curr_time.'[[[['.$sunrise.'[[[['.$sunset.'[[[[');
	
	if(strtotime($curr_time) > strtotime($sunrise) && strtotime($curr_time) < strtotime($sunset)){	
		$hora_period = $day_hora_time;
		debug("day_hora_time=".$day_hora_time);
	}
	else{
		$hora_period = $night_hora_time;
		debug("night_hora_time=".$night_hora_time);
	}
	
	foreach($curr_day as $value){
		
		if($count <= 12){ //day time
			debug("Inside if count<=12");
			$end_time = addTime($start_time,$day_hora_time);
			$end_time = subtractTime($end_time,"00:00:01"); //hora ends at end of the every minute, so subtracting 1 sec
			
			if($count==12) {
				$end_time = $sunset;
			}
			debug("<BR>C".$curr_date." s".$start_time."---c".$curr_time." e".$end_time."---".$value."<BR>");
			
			if(strtotime($curr_time) >= strtotime($start_time) && strtotime($curr_time) < strtotime($end_time)){	
				//$value = $value . getSubHora($start_time,$curr_time,$value,$day_hora_time);
				$day_hora_data[$count] = array($curr_date, $start_time, $end_time, $value, "current hora",getSubHora($start_time,$curr_time,$value,$day_hora_time));
				$current_hora_flag = true;
				$current_hora = $day_hora_data[$count];
			}
			else{
				$day_hora_data[$count] = array($curr_date, $start_time, $end_time, $value);
			}
			
			$start_time = $end_time;
		}
		else{  //night time
			$end_time = addTime($start_time,$night_hora_time);
			
			// To adjust time past midnight
			if(strtotime($end_time) > strtotime("23:59")){
				$end_time = addTime("00:00",subtractTime($end_time,"23:59"));
			}
			
			if($count==24) {
				debug("Inside if count==24");
				$end_time = $sunrise_tom;
			}
			
			if($count>18){
				debug("Inside if count>18");
				debug("<BR>n".$next_day." s".$start_time."---n".$curr_time." e".$end_time."---".$value."<BR>");
				
				if(strtotime($curr_time) >= strtotime($start_time) && strtotime($curr_time) < strtotime($end_time)){	
					//$value = $value . getSubHora($start_time,$curr_time,$value,$night_hora_time);
					$day_hora_data[$count] = array($next_day, $start_time, $end_time, $value, "current hora",getSubHora($start_time,$curr_time,$value,$night_hora_time));
					$current_hora_flag = true;
					$current_hora = $day_hora_data[$count];
				}
				else{
					$day_hora_data[$count] = array($next_day, $start_time, $end_time, $value);
				}
			}
			else{
				debug("<BR>c".$curr_date." s".$start_time."---c".$curr_time." e".$end_time."---".$value."<BR>");
				
				if(strtotime($curr_time) >= strtotime($start_time) && strtotime($curr_time) < strtotime($end_time)){	
					//$value = $value . getSubHora($start_time,$curr_time,$value,$night_hora_time);
					$day_hora_data[$count] = array($curr_date, $start_time, $end_time, $value, "current hora",getSubHora($start_time,$curr_time,$value,$night_hora_time));
					$current_hora_flag = true;
					$current_hora = $day_hora_data[$count];
				}
				else{
					$day_hora_data[$count] = array($curr_date, $start_time, $end_time, $value);
				}
			}	
			
			$start_time = $end_time;
		}
		
		$count = $count + 1;
	}
	
	if($current_hora_flag==false){
		$day_hora_data[18][4] =  "current hora";
	}
	else{
		unset($day_hora_data[18][4]);
	}
}

function calculateHoraPrevDay($lat,$lon)
{
	global $curr_date, $curr_time, $sunrise, $sunset, $sunrise_tom, $next_day,$prev_day,$night_hora_data,$current_hora;
	
	$sun_hora = array("சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத");
	$mon_hora = array("சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு");
	$tue_hora = array("செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்");
	$wed_hora = array("புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி");
	$thu_hora = array("குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி");
	$fri_hora = array("சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்");
	$sat_hora = array("சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ","சூரி","சுக்","புத","சந்","சனி","குரு","செ");
	
	$palan_detail = array("dummy");
	
	$curr_date = date('Y-m-d', strtotime($curr_date.'-1 day'));
	
	$dayofweek = date('w', strtotime($curr_date)); 
	
	$prev_day=date("Y-m-d",strtotime($curr_date. ' - 1 days'));
	$next_day=date("Y-m-d",strtotime($curr_date. ' + 1 days'));
	
	$sunrise_tom = getSunrise(strtotime($next_day),floatval($lat), floatval($lon));
	$sunrise_tom = substr($sunrise_tom,0,5);
	debug($sunrise_tom);
	debug("<BR>");
	$sunset_prev = getSunset(strtotime($prev_day),floatval($lat), floatval($lon));
	$sunset_prev = substr($sunset_prev,0,5);
	debug($sunset_prev);
	debug("<BR>");
	
	$night_hora_time = MinutesToTime(timeToMinutes(subtractTime($sunset,$sunrise))/12); 
	
	$night_hora_time = MinutesToTime(timeToMinutes(addTime(subtractTime("23:59",$sunset),$sunrise_tom))/12);
	
	debug("***".$dayofweek."***");
	
	switch($dayofweek){
		case 0:
			$curr_day = $sun_hora;
			break;
		case 1:
			$curr_day = $mon_hora;
			break;
		case 2:
			$curr_day = $tue_hora;
			break;
		case 3:
			$curr_day = $wed_hora;
			break;
		case 4:
			$curr_day = $thu_hora;
			break;
		case 5:
			$curr_day = $fri_hora;
			break;
		case 6:
			$curr_day = $sat_hora;
			break;
	}
	
	$start_time = substr($sunrise,0,5);
	
	$count = 1;
	$temp =$sunrise;
	
	debug('[[[['.$curr_time.'[[[['.$sunrise.'[[[['.$sunset.'[[[[');
	
	if(strtotime($curr_time) > strtotime($sunrise) && strtotime($curr_time) < strtotime($sunset)){	
		$hora_period = $night_hora_time;
		debug("night_hora_time=".$night_hora_time);
	}
	else{
		$hora_period = $night_hora_time;
		debug("night_hora_time=".$night_hora_time);
	}
	
	foreach($curr_day as $value){
		
		if($count <= 12){
			$end_time = addTime($start_time,$night_hora_time);
			
			if($count==12) {
				$end_time = $sunset;
			}
			debug("<BR>".$curr_date." ".$start_time."---".$curr_date." ".$end_time."---".$value."<BR>");
			
			if(strtotime($curr_time) >= strtotime($start_time) && strtotime($curr_time) < strtotime($end_time)){	
				$night_hora_data[$count] = array($curr_date, $start_time, $end_time, $value, "current hora",getSubHora($start_time,$curr_time,$value,$night_hora_time));
				$current_hora = $night_hora_data[$count];
			}
			else{
				$night_hora_data[$count] = array($curr_date, $start_time, $end_time, $value);
			}
			
			$start_time = $end_time;
		}
		else{
			$end_time = addTime($start_time,$night_hora_time);
			
			// To adjust time past midnight
			if(strtotime($end_time) > strtotime("23:59")){
				$end_time = addTime("00:00",subtractTime($end_time,"23:59"));
			}
			
			if($count==24) {
				$end_time = $sunrise_tom;
			}
			
			if($count>18){
				debug("<BR>".$next_day." ".$start_time."---".$next_day." ".$end_time."---".$value."<BR>");
				
				if(strtotime($curr_time) >= strtotime($start_time) && strtotime($curr_time) < strtotime($end_time)){	
					$night_hora_data[$count] = array($next_day, $start_time, $end_time, $value, "current hora",getSubHora($start_time,$curr_time,$value,$night_hora_time));
					$current_hora = $night_hora_data[$count];
				}
				else{
					$night_hora_data[$count] = array($next_day, $start_time, $end_time, $value);
				}
			}
			else{
				debug("<BR>".$curr_date." ".$start_time."---".$curr_date." ".$end_time."---".$value."<BR>");
				
				if(strtotime($curr_time) >= strtotime($start_time) && strtotime($curr_time) < strtotime($end_time)){	
					$night_hora_data[$count] = array($curr_date, $start_time, $end_time, $value, "current hora",getSubHora($start_time,$curr_time,$value,$night_hora_time));
					$current_hora = $night_hora_data[$count];
				}
				else{
					$night_hora_data[$count] = array($curr_date, $start_time, $end_time, $value);
				}
			}
			
			$start_time = $end_time;
		}
		
		$count = $count + 1;
	}
}

/**
 * Short guidance on what the given hora lord supports (shown with the current hora and inside each hora row).
 * Returns [title, text] for the active language, or null for an unknown lord.
 */
function getHoraLordNote($hora_lord)
{
	$notes = array(
		"சூரி" => array(
			"en" => array("Sun hora", "Not an all-round favourable hora, but good for government-related work, dealings with officials and authorities, political activity, leadership matters, and other Sun-ruled (karaka) matters such as father, status and health of the heart and eyes."),
			"ta" => array("சூரிய ஓரை", "பொதுவாக முழுமையாக சுபமான ஓரை அல்ல; ஆனால் அரசு தொடர்பான காரியங்கள், அதிகாரிகளைச் சந்தித்தல், அரசியல் தொடர்பான செயல்கள், தலைமைப் பொறுப்பு மற்றும் சூரியன் காரகத்துவம் கொண்ட விஷயங்களுக்கு (தந்தை, பதவி, கண்/இதய ஆரோக்கியம்) ஏற்றது."),
		),
		"சந்" => array(
			"en" => array("Moon hora", "Favourable for travel, public dealings, buying and selling, mother and family matters, food, water-related work, creative and emotional matters, and starting gentle new activities."),
			"ta" => array("சந்திர ஓரை", "பயணம், மக்களுடன் தொடர்பு, வாங்குதல்-விற்றல், தாய் மற்றும் குடும்ப விஷயங்கள், உணவு, நீர் தொடர்பான பணிகள், கலை மற்றும் மனம் சார்ந்த செயல்கள், மென்மையான புதிய முயற்சிகளுக்கு ஏற்றது."),
		),
		"செ" => array(
			"en" => array("Mars hora", "Not generally auspicious, but useful for work needing courage and energy: property and land matters, construction, machinery, sports, competitions, surgery, and dealing with conflicts. Avoid starting peaceful ventures or signing important agreements."),
			"ta" => array("செவ்வாய் ஓரை", "பொதுவாக சுபமல்ல; ஆனால் தைரியமும் உழைப்பும் தேவைப்படும் செயல்கள் - நிலம்/சொத்து, கட்டுமானம், இயந்திரங்கள், விளையாட்டு, போட்டி, அறுவை சிகிச்சை, பிரச்சினைகளை எதிர்கொள்ளுதல் ஆகியவற்றுக்குப் பயன்படுத்தலாம். அமைதியான புதிய தொடக்கங்கள், முக்கிய ஒப்பந்தங்களைத் தவிர்க்கவும்."),
		),
		"புத" => array(
			"en" => array("Mercury hora", "Good for studies, exams, writing, communication, business and trade, accounts, contracts and agreements, technology and short trips."),
			"ta" => array("புதன் ஓரை", "கல்வி, தேர்வு, எழுத்து, தகவல் தொடர்பு, வியாபாரம், கணக்கு, ஒப்பந்தம், தொழில்நுட்பம் மற்றும் குறுகிய பயணங்களுக்கு ஏற்றது."),
		),
		"குரு" => array(
			"en" => array("Jupiter hora", "Most auspicious hora: ideal for religious and spiritual work, auspicious beginnings, education, advice and counselling, finance and investments, marriage talks and anything involving elders and teachers."),
			"ta" => array("குரு ஓரை", "மிகவும் சுபமான ஓரை; தெய்வீக/ஆன்மிகச் செயல்கள், சுப தொடக்கங்கள், கல்வி, ஆலோசனை, நிதி-முதலீடு, திருமணப் பேச்சு, பெரியோர்-ஆசிரியர் தொடர்பான காரியங்களுக்கு மிகவும் ஏற்றது."),
		),
		"சுக்" => array(
			"en" => array("Venus hora", "Favourable for marriage and relationships, romance, arts, music, jewellery and clothing, vehicles, luxury purchases, beauty and comforts of home."),
			"ta" => array("சுக்கிர ஓரை", "திருமணம், உறவுகள், கலை, இசை, நகை-ஆடை, வாகனம், ஆடம்பரப் பொருட்கள் வாங்குதல், அழகு மற்றும் வீட்டு வசதி தொடர்பான செயல்களுக்கு ஏற்றது."),
		),
		"சனி" => array(
			"en" => array("Saturn hora", "Not favourable for new beginnings, but fine for routine, long-term and discipline-based work: labour, iron and oil dealings, agriculture, repairs, legal and service matters, and clearing old pending tasks."),
			"ta" => array("சனி ஓரை", "புதிய தொடக்கங்களுக்கு ஏற்றதல்ல; ஆனால் நீண்டகால/ஒழுங்கு சார்ந்த பணிகள் - உடல் உழைப்பு, இரும்பு-எண்ணெய் தொழில், விவசாயம், பழுது நீக்கம், சட்டம் மற்றும் சேவை தொடர்பான செயல்கள், நிலுவைப் பணிகளை முடித்தல் ஆகியவற்றுக்குப் பயன்படுத்தலாம்."),
		),
	);
	foreach ($notes as $lord => $n) {
		if (strpos($hora_lord, $lord) === 0) {
			return is_english() ? $n["en"] : $n["ta"];
		}
	}
	return null;
}

function renderHoraLordNote($hora_lord, $extraClass = '')
{
	$n = getHoraLordNote($hora_lord);
	if (!$n) {
		return '';
	}
	return "<div class='hora-lord-note ".$extraClass."'><strong>".htmlspecialchars($n[0], ENT_QUOTES, 'UTF-8')."</strong><p>".htmlspecialchars($n[1], ENT_QUOTES, 'UTF-8')."</p></div>";
}

/**
 * Sub-horai (upa-horai) sequence for a hora lord: each hora is split into 5 equal parts,
 * ruled in the order below (same order getSubHora() uses for the "current" sub hora).
 */
function getSubHoraOrder($hora_lord)
{
	$orders = array(
		"சூரி" => array("சூரி","சந்","செ","புத","குரு"),
		"சந்"  => array("சந்","செ","புத","குரு","சுக்"),
		"புத"  => array("புத","குரு","சுக்","சனி","சூரி"),
		"சுக்" => array("சுக்","சனி","சூரி","சந்","செ"),
		"செ"   => array("செ","புத","குரு","சுக்","சனி"),
		"குரு" => array("குரு","சுக்","சனி","சூரி","சந்"),
		"சனி"  => array("சனி","சூரி","சந்","செ","புத")
	);
	foreach ($orders as $lord => $order) {
		if (strpos($hora_lord, $lord) === 0) {
			return $order;
		}
	}
	return array();
}

/**
 * Collapsible list of the 5 sub-horas of one hora row. Pure presentation of data that is
 * derived from the hora's own start/end; the current sub-hora is highlighted for the current hora.
 */
function buildSubHoraDetails($data, $isCurrentHora)
{
	global $curr_time;

	$order = getSubHoraOrder($data[3]);
	if (count($order) !== 5) {
		return '';
	}

	$toSeconds = function($t) {
		$p = explode(':', $t);
		return ((int)$p[0]) * 3600 + ((int)(isset($p[1]) ? $p[1] : 0)) * 60 + ((int)(isset($p[2]) ? $p[2] : 0));
	};

	$start = $toSeconds($data[1]);
	$end = $toSeconds($data[2]);
	if ($end <= $start) {
		$end += 86400; // hora crosses midnight
	}
	$slice = ($end - $start) / 5;

	$currentIdx = -1;
	if ($isCurrentHora) {
		$now = $toSeconds($curr_time);
		if ($now < $start) {
			$now += 86400;
		}
		$currentIdx = (int)max(0, min(4, floor(($now - $start) / $slice)));
	}

	$fmt = function($seconds) {
		return date("h:i A", strtotime(gmdate("H:i:s", ((int)round($seconds)) % 86400)));
	};

	$html = "<details class='hora-subs'".($isCurrentHora ? " open" : "").">";
	$html .= "<summary><span>".htmlspecialchars(__('sub_horai'), ENT_QUOTES, 'UTF-8')."</span><span class='hora-subs-count'>5</span></summary>";
	$html .= renderHoraLordNote($data[3]);
	$html .= "<ol class='hora-sub-list'>";
	for ($i = 0; $i < 5; $i++) {
		$lord = $order[$i];
		$isGood = strpos($lord, "குரு") === 0 || strpos($lord, "சுக்") === 0 || strpos($lord, "புத") === 0 || strpos($lord, "சந்") === 0;
		$class = ($isGood ? 'hora-sub-good' : 'hora-sub-bad') . ($i === $currentIdx ? ' hora-sub-current' : '');
		$from = $start + $i * $slice;
		$to = ($i === 4) ? $end : $start + ($i + 1) * $slice;
		$html .= "<li class='".$class."'".($i === $currentIdx ? " aria-current='true'" : "").">";
		$html .= "<span class='hora-sub-lord'>".map_display_text($lord)."</span>";
		$html .= "<span class='hora-sub-time'>".$fmt($from)." – ".$fmt($to)."</span>";
		$html .= "</li>";
	}
	$html .= "</ol></details>";

	return $html;
}

function displayHoraTable($hora_data)
{
	global $current_hora;

	$horaCell = function($class, $label, $content, $id = '') {
		$idAttribute = $id === '' ? '' : " id='".htmlspecialchars($id, ENT_QUOTES, 'UTF-8')."'";
		return "<div class='hora-cell ".$class."' data-label='".htmlspecialchars($label, ENT_QUOTES, 'UTF-8')."'".$idAttribute.">".$content."</div>";
	};
	$isGoodHora = strpos($current_hora[3],"குரு")===0 || strpos($current_hora[3],"சுக்")===0 || strpos($current_hora[3],"புத")===0 || strpos($current_hora[3],"சந்")===0;
	$currentHoraClass = $isGoodHora ? 'divThaaraPalanGreen' : 'divThaaraPalanRed';
	$currentHoraStatus = $isGoodHora ? 'hora-favorable' : 'hora-unfavorable';
	
	echo "<center><div class='divTable blueTable' style='height:40px;margin-left:5px' id='currentHoraHeading'>";
		echo "<div class='divTableRow'>";
			echo "<div class='divTableCell' colspan=4>".__('current_horai')."</div>";
		echo "</div>";
	echo "</div>";

	echo "<div class='hora-status-legend' role='note'>";
		echo "<span class='hora-status-key hora-status-good'><span aria-hidden='true'></span>".htmlspecialchars(__('hora_favorable'), ENT_QUOTES, 'UTF-8')."</span>";
		echo "<span class='hora-status-key hora-status-bad'><span aria-hidden='true'></span>".htmlspecialchars(__('hora_unfavorable'), ENT_QUOTES, 'UTF-8')."</span>";
	echo "</div>";
	
	echo "<div class='divTable blueTable' style='height:40px;margin-left:5px' id='currentHoraTable'>";
		echo "<div class='divTableRow'>";
				echo "<div class='divThaaraPalanHeading'>".__('start')."</div>";
				echo "<div class='divThaaraPalanHeading'>".__('end')."</div>";
				echo "<div class='divThaaraPalanHeading'>".__('horai')."</div>";
				echo "<div class='divThaaraPalanHeading'>".__('sub_horai')."</div>";
		echo "</div>";
		echo "<div class='divTableRow ".$currentHoraStatus."'>";
			echo $horaCell($currentHoraClass, __('start'), date("h:i A",strtotime($current_hora[1])));
			echo $horaCell($currentHoraClass, __('end'), date("h:i A",strtotime($current_hora[2])));
			echo $horaCell($currentHoraClass, __('horai'), "<div id='horaLordTxt'>".map_display_text($current_hora[3])."</div>", 'horaLord');
			echo $horaCell($currentHoraClass, __('sub_horai'), map_display_text($current_hora[5]), 'horaSubLord');
		echo "</div>";
	echo "</div><center>";
	
	echo renderHoraLordNote($current_hora[3], "hora-lord-note-current");
	echo "<BR><BR>";
	
	echo "<div class='divTable blueTable' style='height:40px;margin-left:5px' id='fullHoraHeading'>";
		echo "<div class='divTableRow'>";
			echo "<div class='divTableCell' colspan=3>".__('horai_table')."</div>";
		echo "</div>";
	echo "</div>";
	
	$firstHoraDate = $hora_data[1][0];
	$lastHoraDate = $hora_data[24][0];
	$scheduleDate = $firstHoraDate === $lastHoraDate
		? $firstHoraDate
		: $firstHoraDate." - ".$lastHoraDate;
	echo "<div class='hora-date-range' role='note'>".htmlspecialchars(__('horai_table_date').": ".$scheduleDate, ENT_QUOTES, 'UTF-8')."</div>";

	echo "<div class='divTable blueTable' style='height:40px;margin-left:5px' id='fullHoraTable'>";
	echo "<div class='divTableRow'>";
			echo "<div class='divThaaraPalanHeading'>".__('start')."</div>";
			echo "<div class='divThaaraPalanHeading'>".__('end')."</div>";
			echo "<div class='divThaaraPalanHeading'>".__('planet')."</div>";
	echo "</div>";
	
	for($count = 1; $count <= 24; $count++)
	{
		$data = $hora_data[$count];

		$isGoodHora = strpos($data[3],"குரு")===0 || strpos($data[3],"சுக்")===0 || strpos($data[3],"புத")===0 || strpos($data[3],"சந்")===0;
		$horaClass = $isGoodHora ? 'divThaaraPalanGreen' : 'divThaaraPalanRed';
		$horaStatus = $isGoodHora ? 'hora-favorable' : 'hora-unfavorable';

		$isCurrentHora = isset($data[4]) && $data[4] === "current hora";
		$rowClass = $horaStatus . ($isCurrentHora ? ' hora-current' : '');
		$nowBadge = $isCurrentHora ? "<span class='hora-now'>".htmlspecialchars(__('now'), ENT_QUOTES, 'UTF-8')."</span>" : '';

		echo "<div class='divTableRow ".$rowClass."'".($isCurrentHora ? " id='currentHoraRow' aria-current='true'" : "").">";
			echo $horaCell($horaClass, __('start'), date("h:i A",strtotime($data[1])));
			echo $horaCell($horaClass, __('end'), date("h:i A",strtotime($data[2])));
			echo $horaCell($horaClass, __('planet'), map_display_text($data[3]).$nowBadge);
			echo buildSubHoraDetails($data, $isCurrentHora);
		echo "</div>";
	}
	
	echo "</div>";
}

$conn=dbConnect($conn);

//$sql = "SELECT Latitude, Longitude, GMT_offset, GMT_offset_dsl FROM world_cities WHERE Place="."'".$city."'";
$sql = "SELECT Latitude, Longitude, GMT_offset, GMT_offset_dsl FROM world_cities WHERE Place="."'".$city."'"." AND TZ="."'".$TZ."'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
  // output data of each row
  while($row = $result->fetch_assoc()) {
    $lat = $row["Latitude"];
    $lon = $row["Longitude"];
    $gmt_offset = $row["GMT_offset"];
    $gmt_offset_dst=$row["GMT_offset_dsl"];
  }
} else {
	echo "0 results, check your input. Assumed Chennai location and timezone";
	$lat = 13.08;
	$lon = 80.27;
	$place='Chennai|Asia/Kolkata';
}

if($DEBUG==1){ 
	echo 'DATE =' . $lat ; echo '<br>';
	echo 'TIME =' . $lon; echo '<br>';
	echo 'OFFSET =' . $gmt_offset; echo '<br>';
	echo 'LAT =' . $lat; echo '<br>';
	echo 'LON =' . $lon; echo '<br>';
}

//Log user acitivity
if(isset($_COOKIE["phone"])) {
	$activity = 'Hora';
	//logActivity($conn,$_COOKIE["phone"],$activity,date('Y-m-d H:i:s'));
}

dbDisconnect($conn);

// Persist session place only when the place was explicitly provided via POST (user selection).
if (isset($place_from_post) && $place_from_post) {
	$_SESSION['horaplace'] = $place;
}

?>

<!doctype html>
<html lang="<?php echo $language === 'english' ? 'en' : 'ta'; ?>" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="https://html5-templates.com/" />
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <title>PNK Astro - <?php echo htmlspecialchars(__('horai'), ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="One stop website for Jamakol Prasannam">
	
	<link rel="stylesheet" href="css/main.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/chart_style.css?<?php echo date('ymdhis'); ?>" id='chartstyle'>
	<link rel="stylesheet" href="style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/module-landing.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/modules-modern.css?<?php echo date('ymdhis'); ?>">
	
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script> 
    
    <script type="text/javascript">
		
	$(document).ready(function(){
    $('.search-box input[type="text"]').on("keyup input", function(){
        /* Get input value on change */
        var inputVal = $(this).val();
        var resultDropdown = $(this).siblings(".result");
        if(inputVal.length>2){
            $.get("backend-search.php", {term: inputVal}).done(function(data){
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
	document.getElementById('place').value = '<?php echo $place; ?>';
}


function initialize() {
	let place = document.getElementById("place").value="";
}

function placeOnBlur() {
	let place = document.getElementById("place").value;
	
	if(place==""){
		document.getElementById('place').value = '<?php echo $city; ?>';
	}
}

function dropdownFormSubmit() {
	if(validateForm()==true){
		document.getElementById('sub_type').value = '1';
		document.forms["horaForm"].submit();
	}
}

function formSubmitButton(){
	if(validateForm()==true){
		document.getElementById('sub_type').value = '2';
		document.forms["horaForm"].submit();
	}
}

function onDateChange(){
	if(validateForm()==true){
		document.getElementById('sub_type').value = '2';
		document.forms["horaForm"].submit();
	}
}

function onTimeChange(){
	if(validateForm()==true){
		document.getElementById('sub_type').value = '2';
		document.forms["horaForm"].submit();
	}
}

function validateForm() {
	  p = document.getElementById("place").value;

	  if (p == "") {
		alert(<?php echo json_encode(__('place_not_provided')); ?>);
		//document.getElementById("error").innerHTML = "பிறந்த இடம் கொடுல்லவில்லை";
		document.getElementById('place').style.borderColor = "red";
		return false;
	  }
	  
	  if (p.includes("|")==false || p.includes("/")==false || p.length<10){
		  alert(<?php echo json_encode(__('place_not_selected')); ?>);
		  document.getElementById('place').style.borderColor = "red";
		  return false;
	  }
	  
	  return true;
}

$(document).ready(function(){
	var param = '<?php echo $flag; ?>';
	
	if(param==1){ //Top hora/sub hora table alone
		document.getElementById('appMenu').style.display = 'none';
		document.getElementById('horaForm').style.display = 'none';
		document.getElementById('currentHoraHeading').style.display = 'table';
		document.getElementById('currentHoraTable').style.display = 'table';
		document.getElementById('fullHoraHeading').style.display = 'none';
		document.getElementById('fullHoraTable').style.display = 'none';
		
		//removing the chart style sheet to avoid any changes in the calling php page
		sheet = document.getElementById('chartstyle')
		sheet.parentNode.removeChild(sheet)
		
	}
	else if(param==2){ //transit chart alone
		document.getElementById('appMenu').style.display = 'none';
		document.getElementById('horaForm').style.display = 'none';
		document.getElementById('currentHoraHeading').style.display = 'none';
		document.getElementById('currentHoraTable').style.display = 'none';
		document.getElementById('fullHoraHeading').style.display = 'table';
		document.getElementById('fullHoraTable').style.display = 'table';
		
		//removing the chart style sheet to avoid any changes in the calling php page
		sheet = document.getElementById('chartstyle')
		sheet.parentNode.removeChild(sheet)
	}
}); 
	
		
    </script>
</head>

<body class="module-landing module-hora" onLoad="init();" id='bdy'>

	
<div class="title"></div>
<!-- <div class="horaDetail" id='sun'>சூரிய ஹோரைகள்: (உத்தியோக ஹோரை)
அரசு தொடர்பான காரியங்களில் ஈடுபடுதல், அரசியல் தலைவர்களை சிந்தித்தல், அரசு உதவியைத் தேடல், தந்தை தொடர்பான அனைத்து விஷயங்களும், பெரியோர்களின் ஆதரவைப் பெறுதல், சிவ வழிபாடு, அரசு பதவி ஏற்றல், பிரபலங்களின் தொடர்பு கிடைத்தல், பொதுவாக சூரிய ஹோரையில் அரசு, தந்தை வகையிலான செயல்களை செவ்வனே செய்யலாம்.</div>
<div class="horaDetail" id='moo'><div>
<div class="horaDetail" id='ven'><div>
<div class="horaDetail" id='mer'><div>
<div class="horaDetail" id='mar'><div>
<div class="horaDetail" id='jup'><div>
<div class="horaDetail" id='sat'><div>
-->

	<div class='column-menu' id='appMenu'>
		<?php displayUserInfo($_SESSION['userinfo']); ?>
		<div class='desktop'>
			<button class="menu" onClick="window.open('index.php','_self')"><?php echo htmlspecialchars(__('home'), ENT_QUOTES, 'UTF-8'); ?></button>
		</div>
		<div class='mobile'>
				<?php ob_start(); include "horaMenu_mobile.php"; echo translate_menu_html(ob_get_clean()); ?>
		</div>
	</div>
	<div class='column-body'>			
				<center><form name="horaForm" style="width:320px" action="hora.php?debug=<?php echo $DEBUG; ?>" method="post" id='horaForm'>
				<CENTER><P style="color:#660000;font-weight:bold; font-size:16px; background-color:white;"><?php echo htmlspecialchars(__('horai'), ENT_QUOTES, 'UTF-8'); ?></P></CENTER>
					<table style="width:25%; text-align:left;">
					
						<tr>
							<td><H5 style="color:#660000; font-family: 'Source Sans Pro', Helvetica, sans-serif; font-weight:bold; font-size:15px">*<?php echo htmlspecialchars(__('place'), ENT_QUOTES, 'UTF-8'); ?>:</H5></td>
							<td style="width:150px">
								<div class="search-box"><input type="text" name="place" id="place" autocomplete="off" style="color:#660000;width:auto;font-size:15px;background:#FDE966" placeholder="<?php echo htmlspecialchars(__('search_place_placeholder'), ENT_QUOTES, 'UTF-8'); ?>" onFocus="initialize();" onBlur="setTimeout(dropdownFormSubmit, 500)" /><div class="result" ></div>
							</td>
						</tr>
						<tr>
						<td></td>
							<td style="width:100px">
								<input type='date' id='nDate' name='nDate' onChange="onDateChange();" style="color:#660000;font-size:15px;font-weight:bold;width:auto;background:#FDE966" value='<?php echo $curr_date ?>' >
								<input type='time' id='nTime' name='nTime' onChange="onTimeChange();" style="color:#660000;font-size:15px;font-weight:bold;width:auto;background:#FDE966" step='1' value='<?php echo $curr_time ?>' >
								<input type='hidden' id='sub_type' name='sub_type'>
							</td>
						</tr>
						<!-- <tr>
							<td></td>
							<td><input type='button' id='sub_button' value='Submit' onClick="formSubmitButton();" style="background-color:gold;color:#660000;font-weight:bold;font-size:12px;width:100px"></td>
							<td></td>
						</tr> -->
					</table>
				</form></center>
				<?php 
				
				displayHorai($lat,$lon); 
				
				?>
				<BR>
				<!-- <img src="images/Horai Kaalam.jpg" alt="Horai/ஹோரை" width="100%" height="100%"> -->
	</div>	 
</body>

</html>
