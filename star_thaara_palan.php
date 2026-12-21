<?php session_start();
require "lib.php";
require "plib.php";

if(isset($_COOKIE['language'])){
	$_COOKIE['language'] = strtolower($_COOKIE['language']);
}

if(isset($_POST['language'])){
	$language = strtolower($_POST['language']);
	setcookie('language', $language, time() + (86400 * 365), "/");
}
elseif(isset($_COOKIE['language'])){
	$language = $_COOKIE['language'];
}
else{
	$language = 'tamil';
}

init_language($language);

date_default_timezone_set("Asia/Kolkata");
$TZ = date_default_timezone_get();

$DEBUG= (int) isset($_GET['debug']) ? $_GET['debug'] : 0;

$time = isset($_POST["in_time"]) ? $_POST["in_time"] : date("H:i");
$date = isset($_POST["in_date"]) ? $_POST["in_date"] : date("Y-m-d");


if(isset($_POST['star'])){
	//$star = isset($_POST['temp']) && $_POST['temp']==1  ? getStar($date,$time) : $_POST['star'];
	$star = isset($_POST['temp']) && $_POST['temp']==1  ? 'Aswini' : $_POST['star'];
}
else{
	//$star = getStar($date,$time);
	$star = 'Aswini';
}

if(isset($_GET["phone"])) {
	$_SESSION['phone']=$_GET["phone"];
	
	$cookie_name = "phone";
	$cookie_value = $_GET["phone"];
	setcookie($cookie_name, $cookie_value, time() + (86400 * 30), "/"); // 86400 = 1 day
}

//$star = getStar($date,$time);

function getStar($date,$time)
{
	//Usage: panchanga -d dd/mm/yyy -t hh:mm -z [+/-]hh:mm
	//-d : Date in dd/mm/yyyy format.
	//-t : Time in hh:mm 24-hour format.
	//-z : Zone with respect to GMT in [+/-]hh:mm format.

	$p = new Panchang();
	$dd = date('d',strtotime($date));
	$mm = date('m',strtotime($date));
	$yy = date('Y',strtotime($date));
	$hh = date('H',strtotime($time));
	$mn = date('i',strtotime($time));

	debug("DD=".$dd . "|" . "MM=".$mm . "|" . "YY=" . $yy . "|"."hh=".$hh  . "|" . "mn=".$mn); 

	$zhh = +5;
	$zmn = 30;

	$hr = $hh + $mn/60.0;
	$zhr = $zhh + $zmn/60.0;

	$data = $p->calcPanchanga($dd, $mm, $yy, $hr, $zhr);

	$temp_arr = explode("/",$data['nakshatra']);
	
	return $temp_arr[0];
}

function thaara_star_options($selected_star) {
	$stars = [
		['Aswini', 'அசுவினி'],
		['Bharani', 'பரணி'],
		['Krithika', 'கிருத்திகை'],
		['Rohini', 'ரோகிணி'],
		['Mrigashirsha', 'மிருகசிரீஷம்'],
		['Arudra', 'திருவாதிரை'],
		['Punarvasu', 'புனர்பூசம்'],
		['Pushyami', 'பூசம்'],
		['Ashlesha', 'ஆயில்யம்'],
		['Magha', 'மகம்'],
		['Poorva Phalguni', 'பூரம்'],
		['Uthra phalguni', 'உத்திரம்'],
		['Hastha', 'ஹஸ்தம்'],
		['Chitra', 'சித்திரை'],
		['Swaathi', 'சுவாதி'],
		['Vishaakha', 'விசாகம்'],
		['Anuraadha', 'அனுஷம்'],
		['Jyeshta', 'கேட்டை'],
		['Moola', 'மூலம்'],
		['Poorva Ashaada', 'பூராடம்'],
		['Uthra Ashaada', 'உத்திராடம்'],
		['Shraavan', 'திருவோணம்'],
		['Dhanishta', 'அவிட்டம்'],
		['Shathabhisha', 'சதயம்'],
		['Poorva bhadrapada', 'பூரட்டாதி'],
		['Uthra bhadrapada', 'உத்திரட்டாதி'],
		['Revathi', 'ரேவதி'],
	];

	foreach ($stars as $star_data) {
		[$value, $tamil] = $star_data;
		$selected = strcmp($selected_star, $value) == 0 ? ' selected' : '';
		$label = is_english() ? $value : $tamil;
		echo "<option value=\"" . htmlspecialchars($value, ENT_QUOTES) . "\"$selected>" . htmlspecialchars($label, ENT_QUOTES) . "</option>";
	}
}

function thaara_caution_text() {
	return is_english()
		? "\u{26A0} Caution: very inauspicious star - avoid important work, travel and new beginnings."
		: "\u{26A0} எச்சரிக்கை: மிகவும் அசுபமான நட்சத்திரம் - முக்கிய காரியங்கள், பயணம், புதிய தொடக்கங்களைத் தவிர்க்கவும்.";
}

function displayBadStarsPreview() {
	global $star;
	$labels = array(11 => (is_english() ? "11th" : "11"), 18 => (is_english() ? "18th" : "18"), 22 => (is_english() ? "22nd" : "22"));
	$arr = calculateThaaraPalan($star);
	$items = "";
	foreach ($arr as $key => $value) {
		if (is_numeric($value) && isset($labels[(int)$value])) {
			$name = is_english() ? translate_tamil_text($key) : $key;
			$items .= "<li><span class='thaara-bad-no'>".$labels[(int)$value]."</span><span class='thaara-bad-name'>".htmlspecialchars($name, ENT_QUOTES, "UTF-8")."</span></li>";
		}
	}
	if ($items === "") {
		return;
	}
	echo "<div class='thaara-bad-preview' role='note'><strong>\u{26A0} ".(is_english() ? "Stars to avoid for this star" : "இந்த நட்சத்திரத்திற்கு தவிர்க்க வேண்டிய நட்சத்திரங்கள்")."</strong><ul>".$items."</ul></div>";
}

function displayThaaraPalan(){
	global $star;
	
	if (is_english()) {
		$palan = array("dummy","Janma Tharai","Sampat Tharai","Vipat Tharai","Kshema Tharai","Pratyak Tharai","Sadhaka Tharai","Vadha Tharai","Mitra Tharai","Parama Mitra Tharai");
		$palan_detail = array(
			"dummy",
			"Mental confusion and tension; not good for starting work.",
			"Income, material gain, success in efforts; auspicious work can be done.",
			"Avoidable day. Better to avoid travel; anger may cause loss of work or missed chances.",
			"Good for health, happiness and beneficial outcomes.",
			"May bring unnecessary wandering, obstacles, mental confusion and distraction.",
			"Intentions may succeed; new efforts and actions are favorable.",
			"May bring severe difficulty, physical tiredness, unclear worry and lack of interest in work.",
			"Good for spiritual work, new attempts and new activities.",
			"Suitable for all auspicious activities."
		);
	}
	else {
		$palan = array("dummy","ஜென்ம தாரை","சம்பத் தாரை","விபத் தாரை","ஷேம தாரை","பிரத்யக் தாரை","சாதக தாரை","வதை தாரை","மைத்ர தாரை","பரம மைத்ர தாரை");
		$palan_detail = array("dummy","மனக்குழப்பம், பதற்றம் , தொழில் துவங்க நல்லது இல்லை","தனவரவு, பொருள் வரவு, கரிய சித்தி, சுபகாரியம் செய்யலாம்","தவிர்க்க வேண்டிய நாள்..பயணங்கள் தவிர்ப்பது நல்லது,கோபத்தால் காரிய  இழப்பு, வாய்ப்புகள் தவறுதல் ","ஆரோக்கியம், மகிழ்ச்சி, நன்மை தரக்கூடியது என்று அறியவும்","வீண் அலைச்சல், சிக்கல், மன குழப்பம், கவன சிதறல் தரும்","எண்ணம் ஈடேறும், புதிய முயற்சி பலிதம், செயல்களுக்கு சாதகமானது","கடுமையான தீமை தரக்கூடியது,உடலில் சோர்வு, மனதில் இனம் புரியாத கவலை,  பணிகளில் நாட்டமில்லாமை","தெய்வ காரியங்கள் செய்தல், புதிய முயற்சி, புதிய செயல்கள் செய்யலாம்","அனைத்து சுப செயல்களுக்கு உகந்த நாள்");
	}
	
	$thaarapalan_arr = calculateThaaraPalan($star);
	
	debug($thaarapalan_arr);

	echo "<div class='divTable blueTable'>";
	echo "<div class='divTableRow'>";
			echo "<div class='divThaaraPalanHeading'>" . __('naksh_label', 'நக்ஷ்') . "</div>";
			echo "<div class='divThaaraPalanHeading'>" . __('thaara_no', 'தாரை#') . "</div>";
			echo "<div class='divThaaraPalanHeading'>" . __('thaarai', 'தாரை') . "</div>";
			echo "<div class='divThaaraPalanHeading'>" . __('description', 'விளக்கம்') . "</div>";
	echo "</div>";
	
	foreach($thaarapalan_arr as $key => $value)
	{
		if(!is_numeric($value)) {
			continue;
		}
		
		$reminder = $value % 9;

		echo "<div class='divTableRow'>";
			echo "<div class='divThaaraPalanWhite'>".(is_english() ? translate_tamil_text($key) : $key)."</div>";
			
			if($reminder == 0){
				if($value == 18){
					//echo "<div class='divThaaraPalanRedBright'>".($value % 9)."</div>";
					echo "<div class='divThaaraPalanRedBright'>$value</div>";
					echo "<div class='divThaaraPalanRedBright'>" . __('money_enemy_star', 'பணப்பகை நட்சத்திரம்') . "</div>";
					echo "<div class='divThaaraPalanRedBright'>" . __('not_good', 'நல்லதல்ல') . "<span class='thaara-caution'>" . thaara_caution_text() . "</span></div>";
				}
				else{
					//echo "<div class='divThaaraPalanGreenBright'>"."9"."</div>";
					echo "<div class='divThaaraPalanGreenBright'>$value</div>";
					echo "<div class='divThaaraPalanGreenBright'>".($palan[9])."</div>";
					echo "<div class='divThaaraPalanGreenBright'>".($palan_detail[9])."</div>";
				}
			}
			else{
				if($reminder % 2 == 0){
					
					if($value == 22){
						//echo "<div class='divThaaraPalanRedBright'>".($value % 9)."</div>";
						echo "<div class='divThaaraPalanRedBright'>$value</div>";
						echo "<div class='divThaaraPalanRedBright'>" . __('vainasika_star', 'வைநாசிக நட்சத்திரம்') . "</div>";
						echo "<div class='divThaaraPalanRedBright'>" . __('not_good', 'நல்லதல்ல') . "<span class='thaara-caution'>" . thaara_caution_text() . "</span></div>";
					}
					else if($value == 11){
						//echo "<div class='divThaaraPalanRedBright'>".($value % 9)."</div>";
						echo "<div class='divThaaraPalanRedBright'>$value</div>";
						echo "<div class='divThaaraPalanRedBright'>" . __('community_enemy_star', 'சமுதாய பகை நட்சத்திரம்') . "</div>";
						echo "<div class='divThaaraPalanRedBright'>" . __('not_good', 'நல்லதல்ல') . "<span class='thaara-caution'>" . thaara_caution_text() . "</span></div>";
					}
					else{
						//echo "<div class='divThaaraPalanGreen'>".($value % 9)."</div>";
						echo "<div class='divThaaraPalanGreen'>$value</div>";
						echo "<div class='divThaaraPalanGreen'>".($palan[$value % 9])."</div>";
						echo "<div class='divThaaraPalanGreen'>".($palan_detail[$reminder])."</div>";
					}
				}
				else{
					//echo "<div class='divThaaraPalanRed'>".($value % 9)."</div>";
					echo "<div class='divThaaraPalanRed'>$value</div>";
					echo "<div class='divThaaraPalanRed'>".($palan[$value % 9])."</div>";
					echo "<div class='divThaaraPalanRed'>".($palan_detail[$reminder])."</div>";
				}
			}
			
		echo "</div>";
	}
	
	
	echo "</div>";
}

$conn="";
$conn=dbConnect($conn);

//Log user acitivity
if(isset($_COOKIE["phone"])) {
	$activity = 'ThaaraPalan';
	date_default_timezone_set('Asia/Kolkata');
	logActivity($conn,$_COOKIE["phone"],$activity,date('Y-m-d H:i:s'));
}

dbDisconnect($conn);
?>

<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="https://html5-templates.com/" />
    <title>PNK Astro Thaara palan</title>
    <meta name="description" content="One stop website for Jamakol Prasannam">
	
	<link rel="stylesheet" href="css/main.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/chart_style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/module-landing.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/modules-modern.css?<?php echo date('ymdhis'); ?>">
	<link href='https://fonts.googleapis.com/css?family=Julius Sans One' rel='stylesheet'>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

   <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
	 
    <script src="script.js"></script>
	<script src="panchang.js?<?php echo date('ymdhis'); ?>"></script>
	<script src="my_panchang.js"></script>
    <script type="text/javascript">
		

	function init(){
		
	}

	function formSubmitButton(){
		document.thaaraForm.temp.value = 1;
		document.forms["thaaraForm"].submit();
	}

	function formSubmitDropdown(){
		//document.thaaraForm.temp.value = 0;
		//document.thaaraForm.in_date.value = "";
		//document.thaaraForm.in_time.value = "";
		document.forms["thaaraForm"].submit();
	}

	function updatePanchangData(){
		var starPosted = <?php echo isset($_POST['star']) ? 'true' : 'false'; ?>;
		const t = new Date('<?php echo $date." ".$time; ?>');
		var timezone = '<?php echo $TZ; ?>';

		newdate = new Date(t.getFullYear(),t.getMonth(),t.getDate(),t.getHours(),t.getMinutes()); 
				
		newdate = changeTimezone(newdate,timezone);
		
		panchang.calculate(newdate, function() {
			var objSelect = document.getElementById("star");
			// Default to today's star only on the first visit; never override a star the user chose.
			if (starPosted) { return; }
			var before = objSelect.value;
			setSelectedValue(objSelect,panchang.Nakshatra.name);
			if (objSelect.value !== before) {
				// Wait >1s after page load: activity_log uses the timestamp (1s resolution) as its
				// primary key, so an immediate second request would collide with the first one's row.
				var wait = Math.max(0, 1300 - performance.now());
				setTimeout(formSubmitDropdown, wait);
			}
		}, timezone);
	}
	
	function setSelectedValue(selectObj, valueToSet) {
		for (var i = 0; i < selectObj.options.length; i++) {
			if (selectObj.options[i].text== valueToSet) {
				selectObj.options[i].selected = true;
				return;
			}
		}
	}
	
	$(document).ready(function(){
		updatePanchangData();
	}); 
	
		
    </script>
</head>

<body class="module-landing module-thaara" onLoad="init();">

	
<div class="title"></div>

	<div class='column-menu'>
	<?php displayUserInfo($_SESSION['userinfo']);?>
		<div class='desktop'>
		<button class="menu" onClick="window.open('index.php','_self')"><?php echo __('home', 'Home'); ?></button>
	</div>
	<div class='mobile'>
		<?php include "thaaraPalanMenu_mobile.php"; ?>
	</div>
	</div>
	<div class='column-body'>
				<BR>
				<div class="heading">*<?php echo __('star_result', 'தாரா பலன்'); ?></div>
				<BR>
				<form name="thaaraForm" action="star_thaara_palan.php" method="post">
				<table width="95%">
				
					<!-- 
					<tr style="background:none;"> 
						<td>
							<H5 style="color:#660000; font-family: 'Source Sans Pro', Helvetica, sans-serif; font-weight:bold; font-size:15px">Date :</H5>
							<input type="date" id="in_date" name="in_date" style="width:auto;font-size:12px;background:#FDE966" value = '<?php echo $date; ?>' />
						</td>
						<td>		
							<H5 style="color:#660000; font-family: 'Source Sans Pro', Helvetica, sans-serif; font-weight:bold; font-size:15px">Time :</H5>
							<input type="time" id="in_time" name="in_time" step="1" style="width:auto;font-size:12px;background:#FDE966" value = '<?php echo $time; ?>' />
							<input type="hidden" name="temp" id="temp" value="">
							<input type='button' id='click' value='Submit' onClick="formSubmitButton()" style="background-color:gold;color:#660000;font-weight:bold;font-size:10px;">
						</td>
					</tr>
					-->
					
					<tr style="background:none;">
						<td  style="vertical-align:middle">
							<DIV class='divPanchangHeading' style='border:none'>*<?php echo __('your_star', 'உங்கள் நட்சத்திரம்'); ?></div>
						</td>
						<td style="vertical-align:middle">
								<!-- <select name="star" id="star" style="width:fit;font-size:12px;background:#FDE966;font-weight:bold" onChange="formSubmitDropdown()">
										<option value="Aswini" <?php if(strcmp($star,'Aswini')==0){echo 'selected';} ?> >Aswini/அசுவினி</option>
										<option value="Bharani" <?php if(strcmp($star,'Bharani')==0){echo 'selected';} ?> >Bharani/பரணி</option>
										<option value="Krithika" <?php if(strcmp($star,'Krithika')==0){echo 'selected';} ?> >Krithika/கிருத்திகை</option>
										<option value="Rohini" <?php if(strcmp($star,'Rohini')==0){echo 'selected';} ?> >Rohini/ரோகிணி</option>
										<option value="Mrigashirsha" <?php if(strcmp($star,'Mrigashirsha')==0){echo 'selected';} ?> >Mrigashirsha/மிருகசிரீஷம்</option>
										<option value="Arudra" <?php if(strcmp($star,'Arudra')==0){echo 'selected';} ?> >Arudra/திருவாதிரை</option>
										<option value="Punarvasu" <?php if(strcmp($star,'Punarvasu')==0){echo 'selected';} ?> >Punarvasu/புனர்பூசம்</option>
										<option value="Pushyami" <?php if(strcmp($star,'Pushyami')==0){echo 'selected';} ?> >Pushyami/பூசம்</option>
										<option value="Ashlesha" <?php if(strcmp($star,'Ashlesha')==0){echo 'selected';} ?> >Ashlesha/ஆயில்யம்</option>
										<option value="Magha" <?php if(strcmp($star,'Magha')==0){echo 'selected';} ?> >Magha/மகம்</option>
										<option value="Poorva Phalguni" <?php if(strcmp($star,'Poorva Phalguni')==0){echo 'selected';} ?> >Poorva Phalguni/பூரம்</option>
										<option value="Uthra phalguni" <?php if(strcmp($star,'Uthra phalguni')==0){echo 'selected';} ?> >Uthra phalguni/உத்திரம்</option>
										<option value="Hastha" <?php if(strcmp($star,'Hastha')==0){echo 'selected';} ?> >Hastha/ஹஸ்தம்</option>
										<option value="Chitra" <?php if(strcmp($star,'Chitra')==0){echo 'selected';} ?> >Chitra/சித்திரை</option>
										<option value="Swaathi" <?php if(strcmp($star,'Swaathi')==0){echo 'selected';} ?> >Swaathi/சுவாதி</option>
										<option value="Vishaakha" <?php if(strcmp($star,'Vishaakha')==0){echo 'selected';} ?> >Vishaakha/விசாகம்</option>
										<option value="Anuraadha" <?php if(strcmp($star,'Anuraadha')==0){echo 'selected';} ?> >Anuraadha/அனுஷம்</option>
										<option value="Jyeshta" <?php if(strcmp($star,'Jyeshta')==0){echo 'selected';} ?> >Jyeshta/கேட்டை</option>
										<option value="Moola" <?php if(strcmp($star,'Moola')==0){echo 'selected';} ?> >Moola/மூலம்</option>
										<option value="Poorva Ashaada" <?php if(strcmp($star,'Poorva Ashaada')==0){echo 'selected';} ?> >Poorva Ashaada/பூராடம்</option>
										<option value="Uthra Ashaada" <?php if(strcmp($star,'Uthra Ashaada')==0){echo 'selected';} ?> >Uthra Ashaada/உத்திராடம்</option>
										<option value="Shraavan" <?php if(strcmp($star,'Shraavan')==0){echo 'selected';} ?> >Shraavan/திருவோணம்</option>
										<option value="Dhanishta" <?php if(strcmp($star,'Dhanishta')==0){echo 'selected';} ?> >Dhanishta/அவிட்டம்</option>
										<option value="Shathabhisha" <?php if(strcmp($star,'Shathabhisha')==0){echo 'selected';} ?> >Shathabhisha/சதயம்</option>
										<option value="Poorva bhadrapada" <?php if(strcmp($star,'Poorva bhadrapada')==0){echo 'selected';} ?> >Poorva bhadrapada/பூரட்டாதி</option>
										<option value="Uthra bhadrapada" <?php if(strcmp($star,'Uthra bhadrapada')==0){echo 'selected';} ?> >Uthra bhadrapada/உத்திரட்டாதி</option>
										<option value="Revathi" <?php if(strcmp($star,'Revathi')==0){echo 'selected';} ?> >Revathi/ரேவதி</option>
									</select> -->
									
							<select name="star" id="star" style="width:fit;font-size:12px;background:#FDE966;font-weight:bold" onChange="formSubmitDropdown()">
										<?php thaara_star_options($star); ?>
									</select>
									<?php displayBadStarsPreview(); ?>
									
						</td>
					</tr>
					<tr style="background:none">
						<td colspan="2" align="center">
						<?php displayThaaraPalan(); ?>
						</td>
					</tr>
					
					<tr style="background:none">
						<td colspan='2' align='center'><div id='error' style='color:red;'></div></td>
					</tr>
				</table>
				</form>
	</div>	 
</body>

</html>
