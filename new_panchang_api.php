<?php

$jsonResponse = isset($_GET['format']) && strtolower((string)$_GET['format']) === 'json';
$requestedEndpoint = isset($_GET['endpoint']) ? strtolower(trim((string)$_GET['endpoint'])) : '';
$calendarExportRequest = in_array($requestedEndpoint, array('export_month','export_year'), true);
$bufferedResponse = $jsonResponse || $calendarExportRequest;
$jsonBufferLevel = ob_get_level();
if ($bufferedResponse) {
	ob_start();
}

function sendPanchangJsonResponse($payload, $statusCode) {
	global $jsonBufferLevel;

	while (ob_get_level() > $jsonBufferLevel) {
		ob_end_clean();
	}

	http_response_code($statusCode);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($payload, JSON_UNESCAPED_UNICODE);
	exit;
}

include_once "lib.php";
require_once __DIR__ . '/includes/tamil_panchang_part2.php';

$DEBUG= (int) isset($_GET['debug']) ? $_GET['debug'] : 0;
$conn="";
$lat="";
$lon="";
$gmt_offset="";
$tz_offset;
$today_sunrise="";
$today_sunset="";
$tomo_sunrise="";
$transit_today_sunrise="";
$transit_today_sunset="";
$transit_tomo_sunrise="";
$transit_prev_sunset="";
$sun_degree=0;
$moon_degree=0;
$sun_house=0;
$moon_house=0;
$transit_sun_degree=0;
$transit_sun_house=0;
$transit_moon_degree=0;
$transit_moon_house=0;
$ragu_house=-1;
$tr_ragu_house=-1;
$sw_planet = array(null,null,null,null,null,null,null,null,null,null,null,null);
$tr_sw_planet = array(null,null,null,null,null,null,null,null,null,null,null,null);
$sw_degree = array();
$tr_sw_degree = array();
$out_planet_degree = array();
$sw_dir = array(null,null,null,null,null,null,null,null,null,null,null,null);
$tr_sw_dir = array(null,null,null,null,null,null,null,null,null,null,null,null);
$dayofweek=-1;
$transit_dayofweek=-1;
$day=-1;
$transit_day=-1;
$output=array();
$lagna_house=null;
$lagna_degree=null;
$transit_lagna_house=null;
$transit_lagna_degree=null;
$cricketMenu=0;
$autoAnalysisMenu=0;
$planetDeg = array();
$planetDeg_transit = array();
$planetDeg_default = array();
$mandhi_degree=0;
$mandhi_degree_transit=0;
$panchang = array();
$nak_pad_idx = 0;
$dasa_balance = array(null,null,null); // years, months, days
$birth_dasa_athipathi="";


//usage new_panchang_api.php?place='Chennai|Asia/Kolkata'&date='YYYY-MM-DD'&time=HH:MM:SS?debug=0
$phone = isset($_COOKIE["phone"]) ? $_COOKIE["phone"] : 1;

$place = isset($_GET['place']) ? $_GET['place'] : "Chennai|Asia/Kolkata";

$chart_date = isset($_GET['date']) ? $_GET['date'] : date("Y-m-d");
$chart_time = isset($_GET['time']) ? $_GET['time'] : date("H:i:s");

$monthlyDetailsRequest = isset($_GET['monthly_details']) && $_GET['monthly_details'] === '1';
$monthFestivalsOnly = isset($_GET['month_festivals_only']) && $_GET['month_festivals_only'] === '1';
$deferMonthFestivals = isset($_GET['defer_month_festivals']) && $_GET['defer_month_festivals'] === '1';
if (!$monthlyDetailsRequest) {
	$_SESSION["date"] = date("d-m-Y",strtotime($chart_date));
	$_SESSION["time"] = $chart_time;
} elseif (session_status() === PHP_SESSION_ACTIVE) {
	session_write_close();
}

$dayofweek = date('w', strtotime($chart_date));

$city=strtok($place,"|");
$TZ=strtok("|");

date_default_timezone_set($TZ);

$cookie_name = "place";
$cookie_value = $place;
setcookie($cookie_name, $cookie_value, time() + (86400 * 30), "/"); // 86400 = 1 day

?>
<?php



// ------- Swiss ephemeris // ------- 
$libPath = './sweph/';
putenv("PATH=$libPath");
// ------- Swiss ephemeris // ------- 


?>

<body onLoad="init();">


<?php


function planetSortPanchangApi($inArray)
{
	global $planetDeg, $planetDeg_default, $DEBUG;
	$count = 0;
	
	foreach ($inArray as $key => $line)
	{
		$row = explode(',',$line);
		$count = $count + 1;
		
		if($count>8 && $count!=21) {continue;}

		debug($count."[".$row[0]."|".$row[1]."|".$row[2]."]<Br>");
		$planetDeg[trim($row[0])] = round(fmod(floatval($row[1]), 30.0),2);
	}
	
	debug("PLANET+DEGREE");
	if($DEBUG==1){var_dump($planetDeg);}
	
	debug("PLANET+DEGREE+SORTED");
	asort($planetDeg);
	
	if($DEBUG==1){var_dump($planetDeg);}
	
	foreach ($planetDeg as $key => $val) {
		if($val!=null or $val>=0) {
			
			switch (trim($key)) {
				case "Sun":
					$planet="சூரி";
					break;
				case "Moon":
					$planet="சந்";
					break;
				case "Mercury":
					$planet="புத";
					break;
				case "Venus":
					$planet="சுக்";
					break;
				case "Mars":
					$planet="செ";
					break;
				case "Jupiter":
					$planet="குரு";
					break;
				case "Saturn":
					$planet="சனி";
					break;
				case "true Node":
					$planet="ரா";
					break;
				case "Ascendant":
					$planet="லக்";
					break;
				case "mandhi":
					$planet="மா";
					break;
				default:
					break;
			}
			
			$out_planet_degree[$planet] = $val;
		}
	}
	
	$planetDeg = $out_planet_degree;
}

$conn = dbConnect($conn);
if ($bufferedResponse && !($conn instanceof mysqli)) {
	sendPanchangJsonResponse(array('error' => 'Panchang data is temporarily unavailable.'), 503);
}

$sql = "SELECT Latitude, Longitude, GMT_offset, GMT_offset_dsl FROM world_cities WHERE Place="."'".sql_escape($conn, $city)."'"." AND TZ="."'".sql_escape($conn, $TZ)."'";

debug($sql);

try {
	$result = $conn->query($sql);
} catch (mysqli_sql_exception $exception) {
	if (!$bufferedResponse) {
		throw $exception;
	}

	dbDisconnect($conn);
	error_log('new_panchang_api.php: panchang lookup failed: ' . $exception->getMessage());
	sendPanchangJsonResponse(array('error' => 'Panchang data is temporarily unavailable.'), 500);
}

if ($bufferedResponse && (!$result || $result->num_rows === 0)) {
	dbDisconnect($conn);
	sendPanchangJsonResponse(array('error' => 'No Panchang data is available for this place.'), 404);
}

if ($result && $result->num_rows > 0) {
  // output data of each row
  while($row = $result->fetch_assoc()) {
    $lat = $row["Latitude"];
    $lon = $row["Longitude"];
    $gmt_offset = $row["GMT_offset"];
    $gmt_offset_dst=$row["GMT_offset_dsl"];
  }
} else {
  echo "0 results";
}

if ($bufferedResponse && isset($_GET['endpoint'])) {
	$endpoint = strtolower(trim((string)$_GET['endpoint']));
	$location = array(
		'name' => $city,
		'latitude' => (float)$lat,
		'longitude' => (float)$lon,
		'timezone' => $TZ
	);
	if ($endpoint === 'balam') {
		$date = isset($_GET['date']) ? (string)$_GET['date'] : date('Y-m-d');
		$dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone($TZ));
		if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
			sendPanchangJsonResponse(array('error' => 'Enter a valid date.'), 400);
		}
		$sunInfo = date_sun_info($dateObject->getTimestamp(), (float)$lat, (float)$lon);
		$tomorrowInfo = date_sun_info($dateObject->modify('+1 day')->getTimestamp(), (float)$lat, (float)$lon);
		if (!isset($sunInfo['sunrise'],$tomorrowInfo['sunrise'])
			|| !is_int($sunInfo['sunrise']) || !is_int($tomorrowInfo['sunrise'])) {
			sendPanchangJsonResponse(array('error'=>'Unable to calculate sunrise boundaries for the selected date.'),500);
		}
		$from = (int)$sunInfo['sunrise'];
		$to = (int)$tomorrowInfo['sunrise'];
		$rasiSegments = tpp_moon_segments($from,$to,12);
		$nakshatraSegments = tpp_moon_segments($from,$to,27);
		$formatInstant = function($timestamp) use ($TZ) {
			return (new DateTimeImmutable('@'.$timestamp))->setTimezone(new DateTimeZone($TZ))->format('Y-m-d\TH:i:sP');
		};
		$chandrashtama = array();
		$chandraBalam = array();
		foreach ($rasiSegments as $segment) {
			$chandrashtama[] = array(
				'birth_rasi'=>tpp_chandrashtama_birth_rasis($segment['idx'])['birth_rasis'][0],
				'moon_rasi'=>$segment['idx'],
				'from'=>$formatInstant($segment['start']),
				'to'=>$formatInstant($segment['end'])
			);
			for ($birthRasi=1;$birthRasi<=12;$birthRasi++) {
				$chandraBalam[$birthRasi][] = array(
					'house'=>((($segment['idx']-$birthRasi)%12)+12)%12+1,
					'quality'=>tpp_chandra_balam($birthRasi,$segment['idx']),
					'from'=>$formatInstant($segment['start']),
					'to'=>$formatInstant($segment['end'])
				);
			}
		}
		$taraBalam = array();
		foreach ($nakshatraSegments as $segment) {
			for ($birthNakshatra=1;$birthNakshatra<=27;$birthNakshatra++) {
				$taraBalam[$birthNakshatra][] = tpp_tara_balam($birthNakshatra,$segment['idx']) + array(
					'current_nakshatra'=>$segment['idx'],
					'from'=>$formatInstant($segment['start']),
					'to'=>$formatInstant($segment['end'])
				);
			}
		}
		$serializedRasiSegments = array_map(function($segment) use ($formatInstant) {
			return array('rasi_idx'=>$segment['idx'],'start'=>$formatInstant($segment['start']),'end'=>$formatInstant($segment['end']));
		},$rasiSegments);
		$serializedNakshatraSegments = array_map(function($segment) use ($formatInstant) {
			return array('nakshatra_idx'=>$segment['idx'],'start'=>$formatInstant($segment['start']),'end'=>$formatInstant($segment['end']));
		},$nakshatraSegments);
		$birthRasi = isset($_GET['birth_rasi']) ? (int)$_GET['birth_rasi'] : null;
		$birthNakshatra = isset($_GET['birth_nakshatra']) ? (int)$_GET['birth_nakshatra'] : null;
		if (($birthRasi !== null && ($birthRasi < 1 || $birthRasi > 12))
			|| ($birthNakshatra !== null && ($birthNakshatra < 1 || $birthNakshatra > 27))) {
			sendPanchangJsonResponse(array('error'=>'birth_rasi must be 1..12 and birth_nakshatra must be 1..27.'),400);
		}
		$response = array(
			'date' => $date,
			'chandrashtama' => $chandrashtama,
			'chandra_balam' => $birthRasi !== null ? $chandraBalam[$birthRasi] : $chandraBalam,
			'tara_balam' => $birthNakshatra !== null ? $taraBalam[$birthNakshatra] : $taraBalam,
			'moon_rasi_segments' => $serializedRasiSegments,
			'nakshatra_segments' => $serializedNakshatraSegments,
			'reference_status' => 'corroborated',
			'warnings' => array('Chandra/Tara Balam tables use corroborated classical rules; golden tests are pending.')
		);
		sendPanchangJsonResponse($response, 200);
	}
	if ($endpoint === 'periods') {
		$date = isset($_GET['date']) ? (string)$_GET['date'] : date('Y-m-d');
		$dateObject = DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone($TZ));
		if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
			sendPanchangJsonResponse(array('error'=>'Enter a valid date.'),400);
		}
		$dayInfo = date_sun_info($dateObject->getTimestamp(),(float)$lat,(float)$lon);
		$nextInfo = date_sun_info($dateObject->modify('+1 day')->getTimestamp(),(float)$lat,(float)$lon);
		if (!isset($dayInfo['sunrise'],$dayInfo['sunset'],$nextInfo['sunrise'])
			|| !is_int($dayInfo['sunrise']) || !is_int($dayInfo['sunset']) || !is_int($nextInfo['sunrise'])) {
			sendPanchangJsonResponse(array('error'=>'Unable to calculate solar boundaries for the selected date.'),500);
		}
		$sunrise = (int)$dayInfo['sunrise'];
		$sunset = (int)$dayInfo['sunset'];
		$nextSunrise = (int)$nextInfo['sunrise'];
		$weekday = (int)$dateObject->format('w');
		$kala = tpp_kala_windows($sunrise,$sunset,$nextSunrise);
		$gowri = tpp_gowri($weekday,$sunrise,$sunset,$nextSunrise,$TZ);
		$varjyam = tpp_varjyam_windows($sunrise,$nextSunrise);
		$extensionConfig = tpp_load_config();
		$settings = $extensionConfig['settings'] ?? array();
		$amritRows = array();
		$amritResult = $conn->query(
			"SELECT nakshatra_idx,start_ghati,length_ghatis FROM ref_nakshatra_amrit WHERE reference_status='verified' AND start_ghati IS NOT NULL"
		);
		while ($row = $amritResult->fetch_assoc()) {
			$amritRows[(int)$row['nakshatra_idx']] = array(
				'start_ghati'=>(int)$row['start_ghati'],
				'length_ghatis'=>(int)$row['length_ghatis']
			);
		}
		$amrit = tpp_amrit_windows($sunrise,$nextSunrise,$amritRows);
		$blackouts = tpp_day_bad_periods($weekday,$sunrise,$sunset);
		foreach ($varjyam as $period) $blackouts[] = array($period['start'],$period['end']);
		$fixedNallaRows = array();
		if (($settings['nalla_neram_mode'] ?? 'gowri_derived') === 'fixed_weekday_table') {
			$fixedStmt = $conn->prepare(
				'SELECT is_night,start_time,end_time,reference_status
				 FROM nalla_neram_fixed WHERE weekday=? ORDER BY is_night,start_time'
			);
			$fixedStmt->bind_param('i',$weekday);
			$fixedStmt->execute();
			$fixedStmt->bind_result($isNight,$startTime,$endTime,$referenceStatus);
			while ($fixedStmt->fetch()) {
				$fixedNallaRows[] = array(
					'is_night'=>(int)$isNight,
					'start_time'=>$startTime,
					'end_time'=>$endTime,
					'reference_status'=>$referenceStatus
				);
			}
			$fixedStmt->close();
		}
		$nalla = tpp_nalla_neram(
			$weekday,$sunrise,$sunset,$nextSunrise,$blackouts,
			$settings['nalla_neram_min_minutes'] ?? null,
			$settings['nalla_neram_mode'] ?? null,
			$fixedNallaRows,
			$TZ
		);
		$durmuhurthamConfig = $extensionConfig['period_rules']['durmuhurtham'];
		$durSlots = $durmuhurthamConfig['segments'];
		$durmuhurtham = array();
		foreach ($durSlots[$weekday] as $slot) {
			$durmuhurtham[] = array(
				'start'=>$sunrise+(int)round(($sunset-$sunrise)*($slot-1)/15),
				'end'=>$sunrise+(int)round(($sunset-$sunrise)*$slot/15),
				'reference_status'=>$durmuhurthamConfig['reference_status'],
				'warnings'=>array($durmuhurthamConfig['source'])
			);
		}
		$skipWednesdayAbhijit = !empty($settings['abhijit_skip_wednesday']);
		if (array_key_exists('abhijit_skip_wednesday',$_GET)) {
			$skipOverride = filter_var($_GET['abhijit_skip_wednesday'],FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
			if ($skipOverride === null) {
				sendPanchangJsonResponse(array('error'=>'abhijit_skip_wednesday must be true or false.'),400);
			}
			$skipWednesdayAbhijit = $skipOverride;
		}
		$abhijit = $weekday === 3 && $skipWednesdayAbhijit
			? null
			: array(
				'start'=>$sunrise+(int)round(($sunset-$sunrise)*7/15),
				'end'=>$sunrise+(int)round(($sunset-$sunrise)*8/15),
				'reference_status'=>'unverified',
				'warnings'=>array('Uses the configured Abhijit eighth daytime muhurta.')
			);
		$serializePeriods = function($periods) use ($TZ) {
			$timezone = new DateTimeZone($TZ);
			return array_map(function($period) use ($timezone) {
				foreach (array('start','end') as $key) {
					if (isset($period[$key]) && is_int($period[$key])) {
						$period[$key] = (new DateTimeImmutable('@'.$period[$key]))->setTimezone($timezone)->format('Y-m-d\TH:i:sP');
					}
				}
				return $period;
			},$periods);
		};
		$kalaSerialized = array();
		foreach ($kala as $name=>$period) {
			$kalaSerialized[$name] = array(
				'start'=>(new DateTimeImmutable('@'.$period[0]))->setTimezone(new DateTimeZone($TZ))->format('Y-m-d\TH:i:sP'),
				'end'=>(new DateTimeImmutable('@'.$period[1]))->setTimezone(new DateTimeZone($TZ))->format('Y-m-d\TH:i:sP')
			);
		}
		$gowri = $serializePeriods($gowri);
		$responseWarnings = empty($amrit) ? array('Amrit Kalam table not calibrated') : array();
		foreach (array_merge($gowri,$durmuhurtham,$nalla) as $period) {
			foreach (($period['warnings'] ?? array()) as $warning) {
				if ($warning !== '' && !in_array($warning,$responseWarnings,true)) $responseWarnings[] = $warning;
			}
		}
		$nallaStatus = 'verified';
		foreach ($nalla as $period) {
			if (($period['reference_status'] ?? 'verified') !== 'verified') {
				$nallaStatus = $period['reference_status'];
				break;
			}
		}
		sendPanchangJsonResponse(array(
			'date'=>$date,
			'kala_windows'=>$kalaSerialized,
			'gowri'=>$gowri,
			'varjyam'=>$serializePeriods($varjyam),
			'amrit_kalam'=>empty($amrit) ? null : $serializePeriods($amrit),
			'durmuhurtham'=>$serializePeriods($durmuhurtham),
			'abhijit'=>$abhijit === null ? null : $serializePeriods(array($abhijit))[0],
			'nalla_neram'=>$serializePeriods($nalla),
			'reference_status'=>array(
				'gowri'=>'verified',
				'varjyam'=>'verified',
				'amrit_kalam'=>'needs_calibration',
				'durmuhurtham'=>$durmuhurthamConfig['reference_status'],
				'nalla_neram'=>$nallaStatus
			),
			'warnings'=>$responseWarnings
		),200);
	}
	if ($endpoint === 'export_month') {
		$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
		$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
		$format = strtolower((string)($_GET['format'] ?? 'json'));
		if ($format !== 'json') {
			while (ob_get_level() > $jsonBufferLevel) ob_end_clean();
		}
		$exportOptions = $_GET;
		$exportOptions['db'] = $conn;
		$exportOptions['location_id'] = isset($_GET['location_id']) ? (int)$_GET['location_id'] : null;
		$grid = tpp_month_grid($year, $month, $location, $exportOptions);
		if ($format === 'csv') {
			header('Content-Type: text/csv; charset=utf-8');
			echo "\xEF\xBB\xBF";
			echo tpp_month_csv($grid);
			exit;
		}
		if ($format === 'ics') {
			header('Content-Type: text/calendar; charset=utf-8');
			$fromDate = sprintf('%04d-%02d-01',$year,$month);
			$toDate = (new DateTimeImmutable($fromDate))->modify('last day of this month')->format('Y-m-d');
			$locationId = isset($_GET['location_id']) ? (int)$_GET['location_id'] : null;
			$events = tpp_load_festival_occurrences($conn,$fromDate,$toDate,$locationId);
			echo tpp_ics_events($year,$events,(string)($_GET['lang'] ?? 'en'),$TZ);
			exit;
		}
		if ($format === 'html') {
			header('Content-Type: text/html; charset=utf-8');
			echo tpp_month_html($grid,(string)($_GET['lang'] ?? 'en'));
			exit;
		}
		if ($format === 'pdf') {
			try {
				$pdf = tpp_html_to_pdf(tpp_month_html($grid,(string)($_GET['lang'] ?? 'en')));
			} catch (Throwable $exception) {
				error_log('new_panchang_api.php: monthly PDF export failed: '.$exception->getMessage());
				sendPanchangJsonResponse(array('error'=>'Unable to generate the month PDF.'),500);
			}
			header('Content-Type: application/pdf');
			header('Content-Disposition: attachment; filename="panchang-'.$year.'-'.$month.'.pdf"');
			echo $pdf;
			exit;
		}
		sendPanchangJsonResponse($grid, 200);
	}
	if ($endpoint === 'export_year') {
		$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
		$format = strtolower((string)($_GET['format'] ?? 'json'));
		if ($format !== 'json') {
			while (ob_get_level() > $jsonBufferLevel) ob_end_clean();
		}
		$calendar = strtolower((string)($_GET['calendar'] ?? 'gregorian'));
		$exportOptions = $_GET;
		$exportOptions['db'] = $conn;
		$exportOptions['location_id'] = isset($_GET['location_id']) ? (int)$_GET['location_id'] : null;
		$yearData = tpp_year_grids($year,$calendar,$location,$exportOptions);
		$months = $yearData['months'];
		if ($format === 'csv') {
			header('Content-Type: text/csv; charset=utf-8');
			echo "\xEF\xBB\xBF";
			foreach ($months as $index=>$grid) echo tpp_month_csv($grid,$index===0);
			exit;
		}
		if ($format === 'ics') {
			header('Content-Type: text/calendar; charset=utf-8');
			$locationId = isset($_GET['location_id']) ? (int)$_GET['location_id'] : null;
			$events = tpp_load_festival_occurrences($conn,$yearData['start_date'],$yearData['end_date'],$locationId);
			echo tpp_ics_events($year,$events,(string)($_GET['lang'] ?? 'en'),$TZ);
			exit;
		}
		if ($format === 'html' || $format === 'pdf') {
			$html = tpp_year_html($months,(string)($_GET['lang'] ?? 'en'));
			if ($format === 'html') {
				header('Content-Type: text/html; charset=utf-8');
				echo $html;
				exit;
			}
			try {
				$pdf = tpp_html_to_pdf($html);
			} catch (Throwable $exception) {
				error_log('new_panchang_api.php: yearly PDF export failed: '.$exception->getMessage());
				sendPanchangJsonResponse(array('error'=>'Unable to generate the year PDF.'),500);
			}
			header('Content-Type: application/pdf');
			header('Content-Disposition: attachment; filename="panchang-'.$year.'.pdf"');
			echo $pdf;
			exit;
		}
		sendPanchangJsonResponse(array(
			'meta'=>array(
				'year'=>$year,
				'calendar'=>$yearData['calendar'],
				'start_date'=>$yearData['start_date'],
				'end_date'=>$yearData['end_date'],
				'location'=>$location
			),
			'months'=>$months
		),200);
	}
	if ($endpoint === 'muhurtham') {
		$eventCode = strtoupper((string)($_GET['event'] ?? $_GET['event_code'] ?? ''));
		$from = (string)($_GET['from'] ?? date('Y-m-d'));
		$to = (string)($_GET['to'] ?? $from);
		$muhurthamOptions = $_GET;
		$muhurthamOptions['db'] = $conn;
		$muhurthamOptions['location_id'] = isset($_GET['location_id']) ? (int)$_GET['location_id'] : null;
		sendPanchangJsonResponse(tpp_muhurtham_find($eventCode,$from,$to,$location,$muhurthamOptions),200);
	}
}

if($DEBUG==1){
echo "DATE: " . $chart_date."<BR>";
echo "TIME: " . $chart_time."<BR>";
echo "PLACE: " . $place."<BR>";
echo "LAT: " . $lat."<BR>";
echo "LONG: " . $lon."<BR>";
echo "GMT offset: " . $gmt_offset."<BR>";
echo "GMT offset dst: " . $gmt_offset_dst."<BR>";
echo "TZ: " . $TZ ."<BR>";
}



if(date('I')==1) { // DST
   $hour=(int)strtok($gmt_offset_dst,":");
   $min=(int)strtok(":");
   $offset=$hour+$min/60;
   $tz_offset=$gmt_offset_dst;
}
else {
   $hour=(int)strtok($gmt_offset,":");
   $min=(int)strtok(":");
   $offset=$hour+$min/60;
   $tz_offset=$gmt_offset;
}

// ------- Swiss ephemeris // ------- 

$date = date("d.m.Y",strtotime($chart_date));
$time = date("H:i:s",strtotime($chart_time));
$datetime = $date . " " . $time;
$h_sys='P';

if($DEBUG==1){ 
	echo 'DATETIME =' . $datetime; echo '<br>';
	echo 'HOUSE SYSTEM =' . $h_sys; echo '<br>';
}

/**
 * Converting birth date/time to UTC
 */
//$birthTimestamp = date('Y-m-d H:i:s',strtotime($datetime));
$birthTimestamp = strtotime($datetime);
$utcTimestamp = $birthTimestamp - $offset * (60 * 60);

$date = date('d.m.Y', $utcTimestamp);
$time = date('H:i:s', $utcTimestamp);

if($DEBUG==1){ 
	echo 'DATE =' . $date ;
	echo 'TIME =' . $time;
	echo 'OFFSET =' . $offset; echo '<br>';
	echo 'birthTimestamp =' . $birthTimestamp; echo '<br>';
	echo 'utcTimestamp =' . $utcTimestamp; echo '<br>';
	echo 'UTC time=' . date('Y-m-d H:i:s', $utcTimestamp); echo '<br>';
}

$today_sunrise = $chart_date . " " . getSunrise(strtotime($chart_date),floatval($lat), floatval($lon));
$today_sunset = $chart_date . " " .  getSunset(strtotime($chart_date),floatval($lat), floatval($lon));

debug("CHART date=".$chart_date);
debug("CHART TIME=".$chart_time);
debug("CHART SUNRISE=".date("H:i:s",strtotime($today_sunrise)));
debug("CHART SUNSET=".date("H:i:s",strtotime($today_sunset)));

debug("DAY=" . $day);

if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
	debug('RUNNING ON WINDOWS');
	
	//exec ("swetest -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $output);
	//64 version runs little faster
	exec ("swetest64 -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $output);
	debug("<BR>swetest64 -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys</BR>");
} else {
	debug('RUNNING ON LINUX');
	
	//on linux
	exec ("swetest -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $output);
	debug("<BR>swetest -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys</BR>");
}

debug("swetest64 -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys");

# OUTPUT ARRAY
# Planet Name, Planet Degree, Planet Speed per day
 
if($DEBUG==1){ 
	var_dump($output);
}

planetSortPanchangApi($output);

$count=0;
foreach ($output as $key => $line)
  {
	global $ragu_house,$transit_sun_degree, $transit_sun_house;
	$count=$count+1;
    $row = explode(',',$line);
	
	if($DEBUG==1){ var_dump($row);}
    
	if($count>8 && $count!=21) {continue;}
	//$sw_planet[$key] = $row[0];
    $tot_degree[$key] = $row[1];
	
	$sw_house[$key] = (int)((float)$tot_degree[$key]/30.0);
	
	//$sw_degree[$key] = DECtoDMS(round($tot_degree[$key] - $sw_house[$key]*30,2));
	
	//$sw_degree[$row[0]] = DECtoDMS(round($tot_degree[$key] - $sw_house[$key]*30,2));
	$sw_degree[$row[0]] = round($tot_degree[$key] - $sw_house[$key]*30,2);
	
    if($count!=21){
		$sw_dir[$key] = ($row[2] > 0) - ($row[2] < 0);
	}
	
	if($sun_house==0 and strpos($row[0],'Sun')===0){
		$sun_house = (int)($tot_degree[$key]/30)+1;
		$sun_degree = getDegree(round($tot_degree[$key] - $sw_house[$key]*30,2));
	}
	
	if($moon_house==0 and strpos($row[0],'Moon')===0){
		$moon_house = (int)($tot_degree[$key]/30)+1;
		$moon_degree = getDegree(round($tot_degree[$key] - $sw_house[$key]*30,2));
	}
	
	if($lagna_house==0 and strpos($row[0],'Ascendant')===0){
		$lagna_house = (int)($tot_degree[$key]/30)+1;
	}
	
	$sw_planet[$sw_house[$key]] = $sw_planet[$sw_house[$key]]." ".$row[0];
	
	$tot_degree[$row[0]] = $row[1];
	
	// Store ragu house position for future use to find kethu position.
	if(strpos($row[0],"true Node")===0){ // using === because this strpos returns 0 when true Node found and also false(0) when it's not found. So we need to use ===
		
		$ragu_house = $sw_house[$key];
		if($DEBUG==1){ echo "ragu_house=" . $sw_house[$key]."<br>";}
	}
		
	if($DEBUG==1 && $count!=21){ echo $row[0] ."|".$sw_house[$key]."|".$sw_planet[$key]."|".$sw_degree[$key]."|".$sw_dir[$key]."|"."<br>";}
  };
  
if($DEBUG==1){ 
  echo "<br>Birth[".$sw_planet[0]."]</br>";
  var_dump($sw_planet);
  var_dump($sw_degree);
  var_dump($sw_dir);
}

// ------- Swiss ephemeris -------------

if($DEBUG==1){
	echo "HOUR:" . $hour."<BR>";
	echo "MIN:" . $min."<BR>";
	echo "OFFSET:" . $offset."<BR>";
	echo "PLACE:" . $place."<BR>";
	echo "tz offset :" . $tz_offset."<BR>";
}

				
//displayPanchang(date('d-m-Y',strtotime($chart_date)),$chart_time,$place);
calculatePanchang();

if ($jsonResponse) {
	require_once __DIR__ . '/includes/tamil_panchang_extension.php';
	require_once __DIR__ . '/includes/tamil_panchang_part2.php';
	require_once __DIR__ . '/lang/lang.php';
	$currentLanguage = (isset($_GET['lang']) && strtolower($_GET['lang']) === 'english')
		|| (!isset($_GET['lang']) && isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english')
		? 'english'
		: 'tamil';
	$language = $currentLanguage;
	init_language($currentLanguage);
	if ($monthlyDetailsRequest) {
		$g_kariNaal = '';
	}
	$thithiParts = explode('/', $panchang['thithi']);
	if (is_english()) {
		$thithiName = explode('/', $panchang['thithi'], 2)[0];
	} else {
		$thithiName = $thithiParts[1] ?? $panchang['thithi'];
	}
	$thithiDisplay = trim(explode('[', $thithiName, 2)[0]);
	if (!is_moon_day_thithi($panchang['thithi']) && preg_match('/\[([^\]]*)\]/u', $panchang['thithi'], $pakshaMatch)) {
		$waxingLabel = is_english() ? 'Wax' : 'வளர்';
		$waningLabel = is_english() ? 'Wan' : 'தேய்';
		$pakshaLabels = array(
			'shukla' => $waxingLabel,
			'sukla' => $waxingLabel,
			'waxing' => $waxingLabel,
			'வளர்' => $waxingLabel,
			'வளர்பிறை' => $waxingLabel,
			'krishna' => $waningLabel,
			'waning' => $waningLabel,
			'தேய்' => $waningLabel,
			'தேய்பிறை' => $waningLabel
		);
		foreach (explode('/', $pakshaMatch[1]) as $pakshaPart) {
			$paksha = strtolower(trim($pakshaPart));
			if (isset($pakshaLabels[$paksha])) {
				$thithiDisplay .= ' (' . $pakshaLabels[$paksha] . ')';
				break;
			}
		}
	}

	$requestedChartDate = $chart_date;
	$tamilDate = preg_replace('/<br\s*\/?>/i', ' ', getTamilDate());
	$tamilDate = trim(preg_replace('/\s+/', ' ', strip_tags($tamilDate)));
	$tamilDateRaw = $tamilDate;
	$tamilDateCivilDate = $chart_date;
	$chart_date = $requestedChartDate;
	$tamilMonth = '';
	$tamilDay = 0;
	$tamilDateParts = explode(',', $tamilDate, 2);
	if (isset($tamilDateParts[1]) && preg_match('/^(.+?)\s+([0-9]+)$/u', trim($tamilDateParts[1]), $tamilDateMatch)) {
		$tamilMonth = trim($tamilDateMatch[1]);
		$tamilDay = (int)$tamilDateMatch[2];
	}
	if (is_english()) {
		$tamilDate = translate_tamil_date($tamilDate);
	}

	$normalizedMoonDegree = fmod((float)$full_moon_deg, 360.0);
	if ($normalizedMoonDegree < 0) {
		$normalizedMoonDegree += 360.0;
	}
	$moonNakshatraIndex = min(27, (int)floor($normalizedMoonDegree / (360.0 / 27.0)) + 1);
	$moonRasiIndex = (($moon_house - 1) % 12 + 12) % 12;

	if ($monthlyDetailsRequest) {
		$nakshatraParts = explode('/', $panchang['nak'], 2);
		$nakshatraTamil = isset($nakshatraParts[1]) ? $nakshatraParts[1] : $nakshatraParts[0];
		$g_nak = trim(explode(' ', $nakshatraTamil)[0]);
		$g_nak_idx = (int)ceil($full_moon_deg / 3.333333333333333);
		$amirthathiYogam = translate_tamil_text(getAmrithathiYogam());
		$nethram = translate_tamil_text(getNethram());
		$jeevan = html_entity_decode(translate_tamil_text(getJeevan()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$nakshatraDirection = translate_tamil_text(getDayType());
		$rasi = translate_tamil_text(getRasi($moon_house - 1));
		$chandraashtamam = translate_tamil_text(getRasi(targetHouse($moon_house - 1, 6)));
		updateThithiSoonyam($panchang['thithi']);
		$thithiSoonyam = isset($g_thithi_soonyam_matching_arr[0])
			? strip_tags($g_thithi_soonyam_matching_arr[0])
			: '';
		$thithiSoonyam = trim(preg_replace('/\s+/', ' ', html_entity_decode($thithiSoonyam, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
		$thithiSoonyam = translate_tamil_text($thithiSoonyam);
		$kariNaal = !empty($g_kariNaal) ? translate_tamil_text($g_kariNaal) : __('no');
		$isThaniyaNaal = tpp_is_thaniya_naal($tamilMonth, $tamilDay);
		$g_agas = null;
		$emaKantam = getEmaKantam();
		$kuligaiTime = getKulikai();
		$soolai = translate_tamil_text(getVaaraSoolai()) . ', ' . __('remedy') . ' - '
			. translate_tamil_text(getSoolaiParigaaram());
		$sunriseParts = explode(' ', $today_sunrise);
		$sunsetParts = explode(' ', $today_sunset);

		sendPanchangJsonResponse(array(
			'tamil_date' => $tamilDate,
			'sunrise' => isset($sunriseParts[1]) ? substr($sunriseParts[1], 0, 5) : '',
			'sunset' => isset($sunsetParts[1]) ? substr($sunsetParts[1], 0, 5) : '',
			'ema_kantam' => $emaKantam,
			'kuligai_time' => $kuligaiTime,
			'amirthathi_yogam' => $amirthathiYogam,
			'nethram' => $nethram,
			'jeevan' => $jeevan,
			'nakshatra_direction' => $nakshatraDirection,
			'rasi' => $rasi,
			'vaara_soolai' => $soolai,
			'thithi_soonyam' => $thithiSoonyam,
			'chandraashtamam' => $chandraashtamam,
			'kari_naal' => $kariNaal,
			'thaniya_naal' => $isThaniyaNaal,
			'nakshatra_index' => $moonNakshatraIndex,
			'rasi_index' => $moonRasiIndex
		), 200);
	}

	$sunriseTimestamp = strtotime($today_sunrise);
	$sunsetTimestamp = strtotime($today_sunset);
	$currentTimestamp = strtotime($requestedChartDate . ' ' . $chart_time);
	if ($sunriseTimestamp === false || $sunsetTimestamp === false || $currentTimestamp === false) {
		sendPanchangJsonResponse(array('error' => 'Unable to calculate local sunrise and sunset.'), 500);
	}

	$g_agas = null;
	$periods = array(
		array('key' => 'ema_kantam', 'label' => __('ema_kantam'), 'value' => getEmaKantam()),
		array('key' => 'kuligai_time', 'label' => __('kuligai_time'), 'value' => getKulikai()),
		array('key' => 'rahu_kaalam', 'label' => __('rahu_kaalam'), 'value' => getRahuKaalam())
	);
	$periodStatus = __('periods_finished');
	$periodStatusType = 'clear';
	$highlightedPeriod = '';
	$activePeriod = null;
	$nextPeriod = null;
	foreach ($periods as $periodIndex => $period) {
		$range = preg_split('/\s*-\s*/', $period['value'], 2);
		if (count($range) !== 2) {
			sendPanchangJsonResponse(array('error' => 'Unable to calculate inauspicious time ranges.'), 500);
		}
		$periodStart = strtotime($requestedChartDate . ' ' . trim($range[0]));
		$periodEnd = strtotime($requestedChartDate . ' ' . trim($range[1]));
		if ($periodStart === false || $periodEnd === false) {
			sendPanchangJsonResponse(array('error' => 'Unable to calculate inauspicious time ranges.'), 500);
		}
		$periods[$periodIndex]['start'] = trim($range[0]);
		$periods[$periodIndex]['end'] = trim($range[1]);
		if ($currentTimestamp >= $periodStart && $currentTimestamp <= $periodEnd) {
			$activePeriod = $periods[$periodIndex];
		} elseif ($periodStart > $currentTimestamp && ($nextPeriod === null || $periodStart < $nextPeriod['start_timestamp'])) {
			$periods[$periodIndex]['start_timestamp'] = $periodStart;
			$nextPeriod = $periods[$periodIndex];
		}
	}
	if ($activePeriod !== null) {
		$periodStatus = $activePeriod['label'] . ' · ' . __('active_until') . ' ' . $activePeriod['end'];
		$periodStatusType = 'active';
		$highlightedPeriod = $activePeriod['key'];
	} elseif ($nextPeriod !== null) {
		$periodStatus = $nextPeriod['label'] . ' · ' . __('next_period_at') . ' ' . $nextPeriod['start'];
		$periodStatusType = 'upcoming';
		$highlightedPeriod = $nextPeriod['key'];
	}

	$tomorrowDate = date('Y-m-d', strtotime($requestedChartDate . ' +1 day'));
	$yesterdayDate = date('Y-m-d', strtotime($requestedChartDate . ' -1 day'));
	$tomorrowSunrise = strtotime($tomorrowDate . ' ' . getSunrise(strtotime($tomorrowDate), floatval($lat), floatval($lon)));
	$yesterdaySunset = strtotime($yesterdayDate . ' ' . getSunset(strtotime($yesterdayDate), floatval($lat), floatval($lon)));
	if ($tomorrowSunrise === false || $yesterdaySunset === false) {
		sendPanchangJsonResponse(array('error' => 'Unable to calculate the current hora.'), 500);
	}

	$horaCycle = array('சூரி', 'சுக்', 'புத', 'சந்', 'சனி', 'குரு', 'செ');
	$horaDayLords = array(0, 3, 6, 2, 5, 4, 1);
	$horaWeekday = (int)date('w', $currentTimestamp);
	$horaStart = $sunriseTimestamp;
	$horaEnd = $sunsetTimestamp;
	$horaIndex = 0;
	if ($currentTimestamp < $sunriseTimestamp) {
		$horaWeekday = ($horaWeekday + 6) % 7;
		$horaStart = $yesterdaySunset;
		$horaEnd = $sunriseTimestamp;
		$horaIndex = 12;
	} elseif ($currentTimestamp >= $sunsetTimestamp) {
		$horaStart = $sunsetTimestamp;
		$horaEnd = $tomorrowSunrise;
		$horaIndex = 12;
	}
	$horaDuration = ($horaEnd - $horaStart) / 12;
	if ($horaDuration <= 0) {
		sendPanchangJsonResponse(array('error' => 'Unable to calculate the current hora.'), 500);
	}
	$horaIndex += (int)floor(($currentTimestamp - $horaStart) / $horaDuration);
	$horaIndex = max(0, min(23, $horaIndex));
	$horaLord = $horaCycle[($horaDayLords[$horaWeekday] + $horaIndex) % count($horaCycle)];
	$gregorianTimestamp = strtotime($requestedChartDate);
	if ($gregorianTimestamp === false) {
		sendPanchangJsonResponse(array('error' => 'Unable to format the selected date.'), 500);
	}
	$tamilGregorianMonths = array(
		1 => 'ஜன', 2 => 'பிப்', 3 => 'மார்', 4 => 'ஏப்',
		5 => 'மே', 6 => 'ஜூன்', 7 => 'ஜூலை', 8 => 'ஆக',
		9 => 'செப்', 10 => 'அக்', 11 => 'நவ', 12 => 'டிச'
	);

	$gowriNames = tpp_gowri_names(is_english());
	$gowriRow = function($segment) use ($gowriNames, $currentTimestamp) {
		return array(
			'half' => $segment['period'],
			'name' => $gowriNames[$segment['name']] ?? $segment['name'],
			'quality' => $segment['quality'],
			'time' => date('g:i A', $segment['start']) . ' - ' . date('g:i A', $segment['end']),
			'current' => $currentTimestamp >= $segment['start'] && $currentTimestamp < $segment['end']
		);
	};
	$gowriRows = array_map($gowriRow, tpp_gowri((int)date('w', $sunriseTimestamp), $sunriseTimestamp, $sunsetTimestamp, $tomorrowSunrise, $TZ));
	// The part running at the chosen time. Before sunrise it belongs to the previous day's night.
	$gowriNow = current(array_filter($gowriRows, function($row) { return $row['current']; })) ?: null;
	if ($gowriNow === null && $currentTimestamp < $sunriseTimestamp) {
		$yesterdaySunrise = strtotime($yesterdayDate . ' ' . getSunrise(strtotime($yesterdayDate), floatval($lat), floatval($lon)));
		foreach (tpp_gowri((int)date('w', $yesterdaySunrise), $yesterdaySunrise, $yesterdaySunset, $sunriseTimestamp, $TZ) as $segment) {
			$row = $gowriRow($segment);
			if ($row['current']) $gowriNow = $row;
		}
	}

	$response = array(
		'gowri' => $gowriRows,
		'gowri_now' => $gowriNow,
		'weekday' => panchang_display_part($panchang['vaaram']),
		'thithi' => $thithiDisplay,
		'nakshatra' => panchang_display_part($panchang['nak']),
		'yoga' => map_display_text($panchang['yoga']),
		'karanam' => panchang_display_part($panchang['karan']),
		'place' => $city,
		'gregorian_day' => date('j', $gregorianTimestamp),
		'gregorian_month_year' => (is_english() ? date('M', $gregorianTimestamp) : $tamilGregorianMonths[(int)date('n', $gregorianTimestamp)]) . ' ' . date('Y', $gregorianTimestamp),
		'tamil_date' => $tamilDate,
		'current_time' => date('g:i A', $currentTimestamp),
		'sunrise' => date('g:i A', $sunriseTimestamp),
		'sunset' => date('g:i A', $sunsetTimestamp),
		'ema_kantam' => $periods[0]['value'],
		'kuligai_time' => $periods[1]['value'],
		'rahu_kaalam' => $periods[2]['value'],
		'period_status' => $periodStatus,
		'period_status_type' => $periodStatusType,
		'highlighted_period' => $highlightedPeriod,
		'hora_name' => translate_planet_abbr($horaLord),
		'hora_time' => date('g:i A', $currentTimestamp),
		'nakshatra_index' => $moonNakshatraIndex,
		'rasi_index' => $moonRasiIndex
	);
	$extensionGregorianMonthNames = array();
	for ($monthNumber = 1; $monthNumber <= 12; $monthNumber++) {
		$extensionGregorianMonthNames[$monthNumber] = __('greg_month_' . $monthNumber);
	}
	$extensionTamilMonthStarts = array();
	$extensionConfig = tpe_load_config();
	$extensionTamilMonthIndex = null;
	foreach ($extensionConfig['tamil_months'] as $month) {
		if ($month['name_ta'] === $tamilMonth) {
			$extensionTamilMonthIndex = (int)$month['idx'];
			break;
		}
	}
	if ($extensionTamilMonthIndex !== null && $tamilDay > 0) {
		$tamilDateAnchor = DateTimeImmutable::createFromFormat('!Y-m-d', $tamilDateCivilDate);
		if ($tamilDateAnchor === false) {
			sendPanchangJsonResponse(array('error' => 'Unable to resolve the selected Tamil date.'), 500);
		}

		$currentTamilMonthStart = $tamilDateAnchor->modify('-' . ($tamilDay - 1) . ' days');
		$extensionTamilMonthStarts[$extensionTamilMonthIndex] = $currentTamilMonthStart->format('Y-m-d');
	}
	if ($monthFestivalsOnly) {
		try {
			$monthFestivals = tpe_get_month_festivals(
				$requestedChartDate,
				$extensionConfig,
				is_english() ? 'en' : 'ta',
				$extensionGregorianMonthNames,
				$extensionTamilMonthStarts,
				$TZ,
				(float)$lat,
				(float)$lon
			);
			$monthFestivals = tpe_apply_festival_icon_key_overrides($conn, $monthFestivals);
			$todayFestivals = $extensionTamilMonthIndex !== null && $tamilDay > 0
				? tpe_get_solar_festivals($extensionTamilMonthIndex, $tamilDay, $extensionConfig, is_english() ? 'en' : 'ta')
				: array();
			foreach ($monthFestivals as $festival) {
				if ($festival['date'] === $requestedChartDate && !in_array($festival['name'], $todayFestivals, true)) {
					$todayFestivals[] = $festival['name'];
				}
			}
		} catch (Throwable $exception) {
			dbDisconnect($conn);
			error_log('new_panchang_api.php: monthly observance calculation failed: ' . $exception->getMessage());
			sendPanchangJsonResponse(array('error' => 'Unable to calculate this month\'s observances.'), 500);
		}
		dbDisconnect($conn);
		sendPanchangJsonResponse(array(
			'month_festivals' => $monthFestivals,
			'festivals' => $todayFestivals
		), 200);
	}
	try {
		$response['extension'] = tpe_build_daily_data(
			$requestedChartDate,
			$TZ,
			$today_sunrise,
			$today_sunset,
			date('Y-m-d H:i:s', $tomorrowSunrise),
			$tamilDateRaw,
			is_english() ? 'en' : 'ta',
			$extensionGregorianMonthNames,
			$extensionTamilMonthStarts,
			(float)$lat,
			(float)$lon,
			!$deferMonthFestivals
		);
		$response['extension']['month_festivals'] = tpe_apply_festival_icon_key_overrides(
			$conn,
			$response['extension']['month_festivals']
		);
	} catch (Throwable $exception) {
		dbDisconnect($conn);
		error_log('new_panchang_api.php: daily extension calculation failed: ' . $exception->getMessage());
		sendPanchangJsonResponse(array('error' => 'Unable to calculate the extended Panchang details.'), 500);
	}
	$response['month_festivals_deferred'] = $deferMonthFestivals;
	dbDisconnect($conn);
	sendPanchangJsonResponse($response, 200);
}

// creating object of SimpleXMLElement
$xml_data = new SimpleXMLElement('<?xml version="1.0"?><panchang></panchang>');
array_to_xml($panchang,$xml_data);

//saving generated xml file; 
//$result = $xml_data->asXML('name.xml');

//$xml_data->asXML('out.xml');
print $xml_data->asXML();

dbDisconnect($conn);

?>

</body>
</html>