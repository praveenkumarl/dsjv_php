<?php
if (extension_loaded('zlib') && !ini_get('zlib.output_compression') && !headers_sent() && !in_array('ob_gzhandler', ob_list_handlers(), true)) {
	ob_start('ob_gzhandler', 4096);
}

function asset_version($path) {
	$full_path = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
	return file_exists($full_path) ? filemtime($full_path) : time();
}

include_once "lib.php";
include_once "lang/lang.php";

// Handle language selection (default to Tamil)
if(isset($_COOKIE['language'])){
	$_COOKIE['language'] = strtolower($_COOKIE['language']);
}

// Debug display mapping when English selected
if (get_current_language() === 'english') {
	echo "<!-- DISPLAY MAPPING DEBUG:\n";
	for ($i = 0; $i < 12; $i++) {
		$orig = isset($sw_planet[$i]) ? $sw_planet[$i] : '';
		$mapped = isset($sw_planet_disp[$i]) ? $sw_planet_disp[$i] : '';
		echo "IDX[$i] ORIG:" . htmlspecialchars($orig, ENT_QUOTES) . " => MAPPED:" . htmlspecialchars($mapped, ENT_QUOTES) . "\n";
	}
	echo "-->\n";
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

// Initialize language translations
init_language($language);

// Common translated labels used in many places
$lbl_req_gender = __('req_gender');
$opt_male = __('male','ஆண்');
$opt_female = __('female','பெண்');
$opt_other = __('other','மூன்றாம்');
$lbl_req_birth_date = __('req_birth_date');
$lbl_req_birth_time = __('req_birth_time');
$lbl_req_birth_place = __('req_birth_place');
$placeholder_search_place = __('search_place','Search place...');
$lbl_req_transit_date = __('req_transit_date');
$lbl_req_transit_time = __('req_transit_time');
$lbl_req_name = __('req_name','*பெயர்');

// Menu and page title translations (define early so they are always available)
$menu_top = __('menu_top');
$menu_birth_details = __('menu_birth_details');
$menu_d9_chart = __('menu_d9_chart');
$menu_bhava_chart = __('menu_bhava_chart');
$menu_planet_essence = __('menu_planet_essence');
$menu_thithi_yogam = __('menu_thithi_yogam');
$menu_vainasika = __('menu_vainasika');
$menu_kp_details = __('menu_kp_details');
$menu_dasa = __('menu_dasa');
$menu_transit = __('menu_transit');
$menu_varga = __('menu_varga');
$menu_ashtavarga = __('menu_ashtavarga');
$menu_wallpaper = __('menu_wallpaper');
$menu_remedies = __('menu_remedies');
$birth_horoscope = __('birth_horoscope');
$birth_chart_section_config = require __DIR__ . '/includes/birthchart_sections.php';
$birth_chart_section_groups = [];
foreach ($birth_chart_section_config as $group) {
	$localized_group = [
		'id' => $group['id'],
		'label' => __($group['label_key']),
		'sections' => [],
	];
	foreach ($group['sections'] as $section) {
		$localized_group['sections'][] = [
			'id' => $section['id'],
			'label' => __($section['label_key']),
			'contentKey' => $section['content_key'],
		];
	}
	$birth_chart_section_groups[] = $localized_group;
}

$phone = isset($_COOKIE["phone"]) ? $_COOKIE["phone"] : 1;

$request_method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$birth_chart_input = $_POST;
if (
	$request_method !== 'POST'
	&& isset($_SESSION['birth_chart_input'])
	&& is_array($_SESSION['birth_chart_input'])
) {
	$birth_chart_input = $_SESSION['birth_chart_input'];
}

$num = isset($birth_chart_input["num"]) ? $birth_chart_input["num"] : 0;

$in_place = isset($birth_chart_input["place"]) ? $birth_chart_input["place"] : (isset($birth_chart_input["nPlace"]) ? $birth_chart_input["nPlace"] : "");
$in_name = isset($birth_chart_input["name"]) ? $birth_chart_input["name"] : (isset($birth_chart_input["nName"]) ? $birth_chart_input["nName"] : "");
$in_sex = isset($birth_chart_input["sex"]) ? $birth_chart_input["sex"] : (isset($birth_chart_input["nSex"]) ? $birth_chart_input["nSex"] : "");

$chart_time = isset($birth_chart_input["nTime"]) ? $birth_chart_input["nTime"] : (isset($birth_chart_input["in_time"]) ? $birth_chart_input["in_time"] : "");
$chart_date = isset($birth_chart_input["nDate"]) ? $birth_chart_input["nDate"] : (isset($birth_chart_input["in_date"]) ? $birth_chart_input["in_date"] : "");

if (trim((string)$in_place) === '' || trim((string)$in_name) === '' || trim((string)$in_sex) === '' || trim((string)$chart_time) === '' || trim((string)$chart_date) === '') {
	if ($request_method !== 'POST') {
		header('Location: Birth_input.php', true, 303);
		exit;
	}

	http_response_code(400);
	exit('Required birth details are missing. Please return to Birth Input and try again.');
}

$default_save = isset($birth_chart_input["birthsave"]) ? $birth_chart_input["birthsave"] : 0; //should we save it by default?

$place=strtok($in_place,"|");
$TZ=strtok("|");

$_SESSION["place"]=$place;

if(isset($birth_chart_input["nRowid"])){
	$g_rowid = isset($birth_chart_input["rowid"]) ? $birth_chart_input["rowid"] : $birth_chart_input["nRowid"]; //rowid will be posted in case it's called from birthChartDisplay or transit changed
}
else{
	$g_rowid = isset($birth_chart_input["rowid"]) ? $birth_chart_input["rowid"] : "Not saved";
}
$DEBUG= (int) isset($_SESSION['debug']) ? $_SESSION['debug'] : 0;

$conn="";
$lat="";
$lon="";
$gmt_offset="";
$tz_offset;
$country="";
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
$planetDeg_default_transit = array();
$mandhi_degree=0;
$mandhi_degree_transit=0;
$panchang = array();
$nak_pad_idx = 0;
$dasa_balance = array(null,null,null); // years, months, days
$birth_dasa_athipathi="";
$g_thithi_soonyam_arr = array(null,null,null,null,null,null,null,null,null,null,null,null);
$g_thithi_soonyam_matching_arr=array();
$g_dasaBalance=array();
$g_dasaCurrent=array();
$g_nak = "";
$g_karan = "";
$current_dasa_bukthi=array();
$yogi_arr=array();
$g_pancha_pakshi="";
$g_thithi="";
$g_paksham="";
$g_notes=isset($birth_chart_input["notes"]) ? $birth_chart_input["notes"] : (isset($birth_chart_input["hNotes"]) ? $birth_chart_input["hNotes"] : "");
$planet_starlord_transit=array();
$planet_starlord=array();
$g_navamsam_arr=array('','','','','','','','','','','','','');
$saveMode=0;
$saveBtnTxt='Save';
$g_planetKaranaLord=array();
$g_planetThithiLord=array();
$g_planetVainasigamNak=array();
$g_planetAbhijitNak=array();
$g_thithi_idx=-1;
$otherPanchangDetails = array();
$g_dasa_arr = array();
$g_bukthi_arr = array();
$g_current_dasa_lord = "";
$g_lagnam="";
$g_rasi="";
$g_nak_idx=-1;
$g_ucha_details="";
$g_neecha_details="";
$g_tamil_date_arr=array();
$g_vayadhotta_lagna="";
$g_age=0;
$g_mudakku_detail="";
$full_sun_deg=0;
$g_bhava_arr = array(null,null,null,null,null,null,null,null,null,null,null,null);
$g_asthangam_arr = array();
$g_astavargam_total_arr = array_fill(0,12,0);
$g_padham=0;

$g_all_parigaaram = "";

$divisional_chartname_arr = [
								0 => ["dummy",""],
								1 => ["ராசி","உடல், உடல் சார்ந்த விஷயங்கள் மற்றும் அனைத்து பொது விஷயங்கள்"],
								2 => ["ஹோரா","செல்வம், குடும்பம்"],
								3 => ["திரேக்காணம்","உடன்பிறப்புகள், இயற்கை"],
								4 => ["சதுர்த்தாம்சம்","அதிர்ஷ்டம் மற்றும் சொத்து"],
								5 => ["பஞ்சாம்சம்","அதிகாரம், புகழ், ஆன்மிகம்"],
								6 => ["ஷஷ்டாம்சம்","உடல் உபாதை, வழக்கு, எதிரி"],
								7 => ["சப்சாம்சம்","குழந்தைகள்/சந்ததியினர்"],
								8 => ["அஷ்டாம்சம்","ஆயுள், திடீர் இழப்பு,<BR>எதிர்பாராத பிரச்சனைகள்"],
								9 => ["நவாம்சம்","மனைவி, தர்மம் மற்றும் உறவுகள்"],
								10 => ["தசாம்சம்","சமூகத்தில் செயல்கள், தொழில்"],
								11 => ["ருத்ராம்சம்","இறப்பு,  அழிவு"],
								12 => ["துவாதசாம்சம்","பெற்றோர்<BR>(தந்தைவழி மற்றும் தாய்வழி மரபுகள்)"],
								16 => ["ஷோடசாம்சம்","வாகனங்கள், பயணம் மற்றும் வசதிகள்"],
								20 => ["விம்சாம்சம்","ஆன்மீக நோக்கங்கள்"],
								24 => ["சித்தாம்சம்","கல்வி, கற்றல் மற்றும் அறிவு<BR>(கல்வி சாதனைகள்)"],
								27 => ["சப்தவிம்சாம்சம்","பலம் மற்றும் பலவீனம்"],
								30 => ["த்ரிம்சாம்சம்","தீமைகள்"],
								40 => ["காவேடாம்சம்","ஜாதகத்தில் சுப மற்றும் அசுப பலன்களுக்கு"],
								45 => ["அக்ஷவேதாம்சம்","அனைத்து பொதுவான அறிகுறிகளுக்கும்<BR>(பூர்வீக குணம் மற்றும் நடத்தை)"],
								60 => ["ஷஷ்டியாம்சம்","அனைத்து பொதுவான அறிகுறிகளுக்கும்<BR>(பூர்வீகத்தின் கடந்த பிறப்பு அல்லது கர்மா)"]
							];

if((isset($_SERVER['HTTP_REFERER']) && strstr($_SERVER['HTTP_REFERER'],'Birth_input.php')==false) or $default_save){
	$saveMode=1;
	$saveBtnTxt='Update';
}
?>
<!DOCTYPE html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="canonical" href="https://html5-templates.com/" />
    <title>PNK Astro</title>
    <meta name="description" content="One stop website for astrology">
	
	<link rel="stylesheet" href="css/main.css?v=<?php echo asset_version('css/main.css'); ?>">
	<link rel="stylesheet" href="css/birth_chart_style.css?v=<?php echo asset_version('css/birth_chart_style.css'); ?>">
	<link rel="stylesheet" href="style.css?v=<?php echo asset_version('style.css'); ?>">
	<link rel="stylesheet" href="css/landing-theme.css?v=<?php echo asset_version('css/landing-theme.css'); ?>">
	<link rel="stylesheet" href="css/module-landing.css?v=<?php echo asset_version('css/module-landing.css'); ?>">
	<link rel="stylesheet" href="css/modules-modern.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/birthchart-full.css?v=<?php echo asset_version('css/birthchart-full.css'); ?>">
	
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <script src="script.js?v=<?php echo asset_version('script.js'); ?>"></script>
	<script src="panchang.js?v=<?php echo asset_version('panchang.js'); ?>"></script>
	<script src="my_panchang.js?v=<?php echo asset_version('my_panchang.js'); ?>"></script>
	<script src="send_pdf_data.js?v=<?php echo asset_version('send_pdf_data.js'); ?>"></script>
	<script type="text/javascript">
	var timezone = '<?php echo $TZ; ?>';
	var currentLanguage = '<?php echo $language; ?>';
	var fullBirthChartPdfCopy = {
		preparing: <?php echo json_encode(__('pdf_full_report_preparing')); ?>,
		error: <?php echo json_encode(__('pdf_full_report_error')); ?>,
		missingBirthData: <?php echo json_encode(__('pdf_full_report_missing_birth_data')); ?>,
		title: <?php echo json_encode(__('pdf_full_report_title')); ?>,
		subtitle: <?php echo json_encode(__('pdf_full_report_subtitle')); ?>
	};
	var birthChartSectionGroups = <?php echo json_encode($birth_chart_section_groups, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	const DEFAULT_TAB = 'summary';
	var birthChartViewLabels = {
		moreBirth: <?php echo json_encode(__('birthchart_more_birth')); ?>,
		moreSummary: <?php echo json_encode(__('birthchart_more_summary')); ?>,
		moreCharts: <?php echo json_encode(__('birthchart_more_charts')); ?>,
		planetDetails: <?php echo json_encode(__('birthchart_planet_details')); ?>,
		notes: <?php echo json_encode(__('sub.remedies.notes')); ?>,
		birthTitle: <?php echo json_encode(__('birth_horoscope')); ?>,
		date: <?php echo json_encode(__('birth_date')); ?>,
		timeLabel: <?php echo json_encode(__('birth_time')); ?>,
		place: <?php echo json_encode(__('birth_place')); ?>,
		lagna: <?php echo json_encode(__('lagna')); ?>,
		rasiLabel: <?php echo json_encode(__('rasi')); ?>
	};
	var birthChartViewTablistLabel = <?php echo json_encode(__('birthchart_tablist_label')); ?>;
	var birthChartSummaryRowGroups = <?php echo json_encode([
		'birth' => [__('name'), __('gender'), __('birth_date'), __('birth_time'), __('birth_place'), __('lagna'), __('vayadhotta_lagna'), __('rasi'), __('sunrise'), __('sunset'), __('birth_jamakol'), __('birth_wallpaper'), __('calculation_method')],
		'panchang' => [__('weekday'), __('thithi'), __('nakshatra'), __('yogam'), __('karanam'), __('star_letters')],
		'special' => [__('yogi_label'), __('pancha_pakshi'), __('kubera_point'), __('destiny_point'), __('athrishta_point'), __('suga_paadham')],
		'dosha' => [__('avayogi'), __('thithi_soonyam'), __('mudakku'), __('asthangam'), __('chandra_ashtama_rasi'), __('durathrishta_point')],
		'dashaCurrent' => [__('birth_dasa'), __('current_dasa_bukthi'), __('current_dasa_influence'), __('current_bukthi_influence')],
		'planetPositions' => [__('ucha'), __('neecham')]
	], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	var birthChartRemedyRowLabels = <?php echo json_encode([
		'thithi' => [__('thithi')],
		'nakshatra' => [__('nakshatra')],
		'karana' => [__('karanam')],
		'yogi' => [__('yogi_label')],
		'avayogi' => [__('avayogi')],
		'mudakku' => [__('mudakku')],
		'kubera' => [__('kubera_point')],
		'rasi' => [__('rasi')],
		'destiny' => [__('destiny_point')],
		'fortune' => [__('athrishta_point')],
		'misfortune' => [__('durathrishta_point')],
		'suga' => [__('suga_paadham')]
	], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	var birthChartCurrentDashaLabel = <?php echo json_encode(__('current_dasa_bukthi')); ?>;
	var birthChartCurrentPeriodTemplate = <?php echo json_encode(__('nav_current_period')); ?>;
	var birthChartSeeRemedyLabel = <?php echo json_encode(__('nav_see_remedy')); ?>;
	var birthChartShowTransitLabel = <?php echo json_encode(__('nav_show_transit')); ?>;
	var birthChartHideTransitLabel = <?php echo json_encode(__('nav_hide_transit')); ?>;
	var birthChartTransitNakshatras = <?php echo json_encode($nak_array, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	var birthChartTransitStarLords = <?php echo json_encode(array_map('__', ['கே', 'சுக்', 'சூரி', 'சந்', 'செ', 'ரா', 'குரு', 'சனி', 'புத']), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	var birthChartTransitDetailHeaders = <?php echo json_encode([
		__('col_graha'),
		__('col_nakshatra'),
		__('col_nakshatra_athi'),
		__('col_pa'),
		__('col_rasi_pa')
	], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	var birthChartTransitRetrogradeLabel = <?php echo json_encode(__('(வ)')); ?>;
	var birthChartSectionUnavailableMessage = <?php echo json_encode(__('birthchart_section_unavailable')); ?>;
	// Provide translation mapping (Tamil -> English) to client-side
	var translationMapping = <?php echo get_translation_mapping_json(); ?>;
	var pdfLibraryLoadPromise = null;

	function loadScriptOnce(src) {
		return new Promise(function(resolve, reject) {
			var existing = document.querySelector('script[src="' + src + '"]');
			if (existing) {
				existing.addEventListener('load', resolve, { once: true });
				existing.addEventListener('error', reject, { once: true });
				if (existing.dataset.loaded === 'true') resolve();
				return;
			}

			var script = document.createElement('script');
			script.src = src;
			script.async = true;
			script.onload = function() {
				script.dataset.loaded = 'true';
				resolve();
			};
			script.onerror = reject;
			document.head.appendChild(script);
		});
	}

	function ensurePdfLibraries() {
		if (typeof html2canvas !== 'undefined' && typeof html2pdf !== 'undefined') {
			return Promise.resolve();
		}

		if (!pdfLibraryLoadPromise) {
			pdfLibraryLoadPromise = loadScriptOnce('html2canvas.min.js?v=<?php echo asset_version('html2canvas.min.js'); ?>')
				.then(function() {
					return loadScriptOnce('html2pdf.bundle.min.js?v=<?php echo asset_version('html2pdf.bundle.min.js'); ?>');
				});
		}

		return pdfLibraryLoadPromise;
	}

	function mapIfEnglish(text) {
		if (currentLanguage === 'english' && translationMapping && translationMapping[text]) {
			return translationMapping[text];
		}
		return text;
	}

	function translateDynamic(text) {
		if (!text) return text;
		if (currentLanguage === 'tamil') return text;
		if (!translationMapping) return text;
		
		// Skip translation for special abbreviations marked with '#'
		// These are protected markers like #உகே, #வியா, #இந்ர, etc.
		if (typeof text === 'string' && text.charAt(0) === '#') return text;

		if (translationMapping[text]) return translationMapping[text];

		var keys = Object.keys(translationMapping).sort(function(a,b){return b.length - a.length;});
		var out = text;
		for (var i=0;i<keys.length;i++){
			var k = keys[i];
			if (out.indexOf(k) !== -1) {
				out = out.split(k).join(translationMapping[k]);
			}
		}

		var m = out.match(/^(.+?)\s*\((.+)\)$/);
		if (m) {
			return m[1].trim() + ' (' + m[2].trim() + ')';
		}

		return out;
	}

// Auto-translate static Tamil headings/labels when page loads (client-side fallback)
document.addEventListener('DOMContentLoaded', function() {
	if (currentLanguage === 'english' && translationMapping) {
		var classes = ['divPanchangHeading','divPanchangHeadingRed','divTableHeading','divMenu','divAnthraHeading','divSookshmaHeading','divPranaHeading'];
		classes.forEach(function(cls){
			document.querySelectorAll('.' + cls).forEach(function(el){
				if (el && el.innerHTML && el.innerHTML.trim().length>0) {
					// Skip translation if element contains protected spans (indhu, mandhi, ketu, retro, lagna, moon, etc.)
					if (!el.querySelector('span.indhu, span.mandhi, span.ketu, span.retro, span.lagna, span.moon, span.ubagraha')) {
						el.innerHTML = translateDynamic(el.innerHTML);
					}
				}
			});
		});

		// Translate common interactive elements (but skip if they contain protected spans)
		document.querySelectorAll('button, a, h6, h4, label, option').forEach(function(el){
			if (el && el.innerHTML && el.innerHTML.trim().length>0) {
				// Skip translation if element contains protected spans
				if (!el.querySelector('span.indhu, span.mandhi, span.ketu, span.retro, span.lagna, span.moon, span.ubagraha')) {
					el.innerHTML = translateDynamic(el.innerHTML);
				}
			}
		});
	}
});
	
/******** this code is to take screenshot of the chart **************	
		var dataURL = {};  
		 $(document).ready(function(){
		$('a').click(function(){
			html2canvas(document.querySelector("#chart")).then(canvas => {  
				document.body.appendChild(canvas);  
				dataURL = canvas.toDataURL(); 
				post_data(dataURL); 
		  });
		});
		});
  
		function post_data(imageURL) {  
            //console.log(imageURL);  
			alert(imageURL);
            $.ajax({  
                url: "save_data.php",  
                type: "POST",  
                data: {  
                    image: imageURL  
                },  
                dataType: "html",  
                success: function() {  
                    alert('Success!!');  
                    location.reload();  
                }  
            });  
        }   
****** this code is to take screenshot of the chart ***************/

		$(document).ready(function(){
			$('.search-box input[type="text"]').on("keyup input", function(){
				/* Get input value on change */
				//var inputVal = $(this).val();
				var inputVal = $(this).val().trim();
				document.getElementById('chartPlace').value=inputVal;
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
			//$(document).on("change", ".result select", function(){
				$(this).parents(".search-box").find('input[type="text"]').val($(this).text());		
				//$(this).parents(".search-box").find('input[type="text"]').val($('option:selected', this).val());
				
				$(this).parent(".result").empty();
				$(this).parent("#lplace").hide();
			});
			
			let head = $('#birthHead').clone();
			let detail = $('#birthDetail').clone();
				$('#birth_info').append(head);
				$('#birth_info').append(detail);
				$('#birthdetails').hide();
				
			const datetime = new Date('<?php echo $chart_date." ".$chart_time; ?>');
			updatePanchangData(datetime);
			
			displayAll();
			
			// Show the D2 chart by default
			const d2Chart = document.getElementById('D2');
			if (d2Chart) {
				d2Chart.style.display = 'block';
			}
			
			// Show the lagna chart by default
			const sunChart = document.getElementById('a1');
			if (sunChart) {
				sunChart.style.display = 'block';
			}
			
			 const btn   = document.getElementById('showNadi');
			  const modal = document.getElementById('astroModal');
			  const close = document.getElementById('closeNadi');

			  if (!btn || !modal || !close) return;   // safety guard

			  btn.onclick   = () => modal.style.display = 'block';
			  close.onclick = () => modal.style.display = 'none';

			  window.onclick = e => {
				if (e.target === modal) modal.style.display = 'none';
			  };
		});
		
		function validateForm() {
		  let d = document.getElementById("in_date").value;
		  let t = document.getElementById("in_time").value;
		  
		  if (d == "" || t == "") {
				updateNow();
		  }
		  
		  p = document.getElementById("chartPlace").value;
		  if (p == "") {
			document.getElementById("error").innerHTML = "Place must be filled out";
			document.getElementById('chartPlace').style.borderColor = "red";
			return false;
		  }
		  
		  n = document.getElementById("name").value;
		  if (n == "") {
			document.getElementById("error").innerHTML = "Name must be filled out";
			document.getElementById('name').style.borderColor = "red";
			return false;
		  }
		}
		
		function validateTransitDate(){
			let ch_date = document.getElementById("in_date").value;
			let tr_date = document.getElementById("nTrDate").value;
			
			if(compareDates(tr_date,ch_date)<0){
				alert("கோ.தேதி பி.தேதிக்குப் பிறகு தேற்வு செய்யவும்");
				document.getElementById("nTrDate").value = ch_date;
			}
			
			return false;
		}

		function parseTransitDate(value) {
			var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
			if (!match) return null;
			var date = new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])));
			return date.toISOString().slice(0, 10) === value ? date : null;
		}

		function formatTransitDate(date) {
			return date.getUTCDate().toString().padStart(2, '0') + '-'
				+ (date.getUTCMonth() + 1).toString().padStart(2, '0') + '-'
				+ date.getUTCFullYear();
		}

		function formatTransitTime(value) {
			var match = /^(\d{2}):(\d{2})/.exec(value || '');
			if (!match) return '';
			var hour = Number(match[1]);
			return ((hour % 12) || 12).toString().padStart(2, '0') + ':' + match[2]
				+ (hour >= 12 ? ' PM' : ' AM');
		}

		function updateTransitDateSummary() {
			var dateField = document.getElementById('nTrDate');
			var timeField = document.getElementById('nTrTime');
			var summary = document.getElementById('transitDateSummary');
			var slider = document.getElementById('transitDateRange');
			var date = dateField && parseTransitDate(dateField.value);
			if (!date || !summary) return;
			var time = timeField ? formatTransitTime(timeField.value) : '';
			summary.textContent = formatTransitDate(date) + (time ? ' ' + time : '');
			if (slider) {
				slider.setAttribute('aria-valuetext', summary.textContent);
				var previousButton = document.getElementById('transitDatePrevious');
				var nextButton = document.getElementById('transitDateNext');
				if (previousButton) previousButton.disabled = Number(slider.value) <= Number(slider.min);
				if (nextButton) nextButton.disabled = Number(slider.value) >= Number(slider.max);
			}
		}

		function transitDateOffset(date, anchor) {
			return Math.round((date.getTime() - anchor.getTime()) / 86400000);
		}

		function transitDateWithYearOffset(date, years) {
			var result = new Date(date.getTime());
			var day = result.getUTCDate();
			result.setUTCDate(1);
			result.setUTCFullYear(result.getUTCFullYear() + years);
			var lastDay = new Date(Date.UTC(result.getUTCFullYear(), result.getUTCMonth() + 1, 0)).getUTCDate();
			result.setUTCDate(Math.min(day, lastDay));
			return result;
		}

		function setupTransitDateRange(recenter) {
			var dateField = document.getElementById('nTrDate');
			var slider = document.getElementById('transitDateRange');
			if (!dateField || !slider) return;

			var selectedDate = parseTransitDate(dateField.value);
			var birthField = document.getElementById('in_date');
			var birthDate = birthField ? parseTransitDate(birthField.value) : null;
			if (!selectedDate) {
				console.error('Transit date control could not parse the selected date.');
				return;
			}

			var anchor = !recenter && slider.dataset.anchorDate
				? parseTransitDate(slider.dataset.anchorDate)
				: selectedDate;
			if (!anchor) anchor = selectedDate;
			if (birthDate && anchor < birthDate) anchor = birthDate;

			var rangeStart = transitDateWithYearOffset(anchor, -1);
			var rangeEnd = transitDateWithYearOffset(anchor, 1);
			if (birthDate && rangeStart < birthDate) rangeStart = birthDate;

			slider.dataset.anchorDate = anchor.toISOString().slice(0, 10);
			slider.min = transitDateOffset(rangeStart, anchor);
			slider.max = transitDateOffset(rangeEnd, anchor);

			var selectedOffset = transitDateOffset(selectedDate, anchor);
			selectedOffset = Math.max(Number(slider.min), Math.min(Number(slider.max), selectedOffset));
			slider.value = selectedOffset;
			if (selectedOffset !== transitDateOffset(selectedDate, anchor)) {
				dateField.value = new Date(anchor.getTime() + selectedOffset * 86400000).toISOString().slice(0, 10);
			}
			updateTransitDateSummary();
		}

		var transitPositionUpdater = null;

		function updateTransitDateFromRange(offset) {
			var dateField = document.getElementById('nTrDate');
			var slider = document.getElementById('transitDateRange');
			var anchor = slider && parseTransitDate(slider.dataset.anchorDate);
			if (!dateField || !anchor) return;
			dateField.value = new Date(anchor.getTime() + Number(offset) * 86400000).toISOString().slice(0, 10);
			updateTransitDateSummary();
			if (transitPositionUpdater) transitPositionUpdater(false);
		}

		function stepTransitDate(days) {
			var slider = document.getElementById('transitDateRange');
			if (!slider) return;
			var current = Number(slider.value);
			var next = Math.max(Number(slider.min), Math.min(Number(slider.max), current + days));
			if (next === current) return;
			slider.value = next;
			updateTransitDateFromRange(next);
		}

		function updateTransitDateFromEditor() {
			validateTransitDate();
			setupTransitDateRange(true);
			updateTransitDateSummary();
			if (transitPositionUpdater) transitPositionUpdater(true);
		}

		function setupTransitLiveUpdates() {
			var slider = document.getElementById('transitDateRange');
			var dateField = document.getElementById('nTrDate');
			var timeField = document.getElementById('nTrTime');
			var chart = document.getElementById('chart');
			var status = document.getElementById('transitUpdateStatus');
			if (!slider || !dateField || !timeField || !chart || !status) return;

			function collectSignCells(chartElement) {
				var signCells = {};
				chartElement.querySelectorAll('[data-transit-sign]').forEach(function(cell) {
					signCells[cell.getAttribute('data-transit-sign')] = cell;
				});
				if (Object.keys(signCells).length !== 12) {
					console.error('Live transit chart cells are incomplete:', chartElement.id);
					return null;
				}
				return signCells;
			}

			var transitSignCells = collectSignCells(chart);
			if (!transitSignCells) return;
			var signCellsByChart = [transitSignCells];

			function renderPositions(positions) {
				signCellsByChart.forEach(function(signCells) {
					Object.keys(signCells).forEach(function(sign) {
						signCells[sign].replaceChildren();
					});
				});
				positions.forEach(function(position) {
					signCellsByChart.forEach(function(signCells) {
						var cell = signCells[String(position.sign_index)];
						if (!cell) return;
						if (cell.childNodes.length) cell.appendChild(document.createTextNode(' '));
						var planet = document.createElement('span');
						planet.className = 'transit-live-planet';
						if (position.key === 'lagna') planet.classList.add('lagna');
						else if (position.key === 'mandhi') planet.classList.add('mandhi');
						else if (position.key === 'moon') planet.classList.add('moon');
						else if (position.retrograde) planet.classList.add('retro');
						planet.textContent = position.label;
						cell.appendChild(planet);
					});
				});
				renderTransitStarDetails(positions);
			}

			function renderTransitStarDetails(positions) {
				var table = document.getElementById('starlordBodyMutable_transit');
				if (!table || !Array.isArray(positions)) {
					throw new Error('Transit stellar positions table could not be updated.');
				}

				var positionByKey = {};
				positions.forEach(function(position) {
					positionByKey[position.key] = position;
				});
				var rowOrder = ['sun', 'moon', 'mars', 'mercury', 'jupiter', 'venus', 'saturn', 'rahu', 'ketu', 'lagna', 'mandhi'];
				var retrogradeKeys = ['mars', 'mercury', 'jupiter', 'venus', 'saturn'];
				var rows = [];
				var headerRow = document.createElement('div');
				headerRow.className = 'divTableRow';
				birthChartTransitDetailHeaders.forEach(function(label) {
					var cell = document.createElement('div');
					cell.className = 'divTableCell';
					cell.textContent = label;
					headerRow.appendChild(cell);
				});
				rows.push(headerRow);

				function formatDegrees(value) {
					var degrees = Math.floor(value);
					var minutes = Math.floor((value - degrees) * 60);
					return degrees + '°' + minutes + "'";
				}

				rowOrder.forEach(function(key) {
					var position = positionByKey[key];
					if (!position) return;
					var longitude = Number(position.longitude);
					var degree = Number(position.degree);
					if (!Number.isFinite(longitude) || !Number.isFinite(degree)) {
						throw new Error('Transit stellar position is invalid: ' + key);
					}

					var padaIndex = Math.max(1, Math.min(108, Math.ceil(longitude / (360 / 108))));
					var nakshatraParts = String(birthChartTransitNakshatras[padaIndex] || '').split('/');
					var nakshatra = currentLanguage === 'english'
						? nakshatraParts[0]
						: (nakshatraParts[1] || nakshatraParts[0]);
					var starLord = birthChartTransitStarLords[Math.floor((padaIndex - 1) / 4) % 9];
					var planetLabel = String(position.label || '');
					if (position.retrograde && retrogradeKeys.indexOf(key) !== -1) {
						planetLabel += ' ' + birthChartTransitRetrogradeLabel;
					}

					var row = document.createElement('div');
					row.className = 'divTableRow';
					[
						{className: 'divPanchangHeadingSmall', text: planetLabel},
						{className: 'divPanchangSmall', text: nakshatra},
						{className: 'divPanchangSmall', text: starLord},
						{className: 'divPanchangSmall', text: formatDegrees(longitude)},
						{className: 'divPanchangSmall', text: formatDegrees(degree)}
					].forEach(function(item) {
						var cell = document.createElement('div');
						cell.className = item.className;
						cell.textContent = item.text;
						row.appendChild(cell);
					});
					rows.push(row);
				});

				table.replaceChildren.apply(table, rows);
			}

			var requestTimer = null;
			var activeRequest = null;
			var requestNumber = 0;
			transitPositionUpdater = function(immediate) {
				if (requestTimer !== null) {
					clearTimeout(requestTimer);
					requestTimer = null;
				}
				var currentRequest = ++requestNumber;
				if (activeRequest) {
					activeRequest.abort();
					activeRequest = null;
				}

				var update = function() {
					if (currentRequest !== requestNumber) return;
					var controller = new AbortController();
					activeRequest = controller;
					var payload = new URLSearchParams({
						date: dateField.value,
						time: timeField.value || '12:00:00',
						latitude: chart.dataset.latitude || '',
						longitude: chart.dataset.longitude || '',
						timezone: chart.dataset.timezone || '',
						language: currentLanguage
					});
					status.textContent = currentLanguage === 'english'
						? 'Updating transit positions…'
						: 'கோட்சார கிரக நிலைகள் புதுப்பிக்கப்படுகின்றன…';
					chart.setAttribute('aria-busy', 'true');

					fetch('transit_positions_api.php', {
						method: 'POST',
						headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
						body: payload,
						signal: controller.signal,
						credentials: 'same-origin'
					}).then(function(response) {
						return response.json().then(function(result) {
							if (!response.ok || result.status !== 'success') {
								throw new Error(result.message || 'Transit calculation failed');
							}
							return result;
						});
					}).then(function(result) {
						if (currentRequest !== requestNumber) return;
						renderPositions(result.positions);
						updateTransitDateSummary();
						status.textContent = '';
					}).catch(function(error) {
						if (error.name === 'AbortError' || currentRequest !== requestNumber) return;
						status.textContent = currentLanguage === 'english'
							? 'Could not update transit positions. Try again.'
							: 'கோட்சார நிலைகளைப் புதுப்பிக்க முடியவில்லை. மீண்டும் முயற்சிக்கவும்.';
						console.error('Transit chart update failed:', error);
					}).finally(function() {
						if (currentRequest === requestNumber) {
							chart.removeAttribute('aria-busy');
							activeRequest = null;
						}
					});
				};

				if (immediate) update();
				else requestTimer = setTimeout(update, 160);
			};

			slider.addEventListener('change', function() {
				if (transitPositionUpdater) transitPositionUpdater(true);
			});
			timeField.addEventListener('change', function() {
				updateTransitDateSummary();
				if (transitPositionUpdater) transitPositionUpdater(true);
			});
		}
		
		const compareDates = (d1, d2) => {
		  let date1 = new Date(d1).getTime();
		  let date2 = new Date(d2).getTime();

		  if (date1 < date2) {
			//console.log(`${d1} is less than ${d2}`);
			return -1;
		  } else if (date1 > date2) {
			//console.log(`${d1} is greater than ${d2}`);
			return 1;
		  } else {
			//console.log(`Both dates are equal`);
			return 0;
		  }
		};

		function placeOnBlur() {
			let place = document.getElementById("chartPlace").value;
			
			if(place==""){
				document.getElementById('chartPlace').value = '<?php echo $place; ?>';
			}
		}

		function nameOnBlur() {
			let name = document.getElementById("name").value;
			
			if(name==""){
				document.getElementById('name').value = '<?php echo $in_name; ?>';
			}
		}

		var timestamp_flag = 0;
		
		function loadOnePage(url){
			//window.open("onepage_birthchart.php");
			window.open(url);
			//location.href = "onepage_birthchart.php";
			return false;
		}
		
		function init(){
		} 
		
		function updateNow() {
			  const date = new Date();
			  
			  var dd = date.getDate();
			  var mm = date.getMonth()+1; 
			  var yyyy = date.getFullYear();
			  if(dd<10) 
			  {
				  dd='0'+dd;
			  } 

			  if(mm<10) 
			  {
				  mm='0'+mm;
			  } 
			  var today = yyyy+'-'+mm+'-'+dd;

			  var H=date.getHours();
			  var M=date.getMinutes();
			  var S=date.getSeconds();

			  if(H<10) 
			  {
				  H='0'+H;
			  } 

			  if(M<10) 
			  {
				  M='0'+M;
			  } 

			  if(S<10) 
			  {
				  S='0'+S;
			  } 
			  var time = H+':'+M+':'+S;

			  document.getElementById('nDate').value= today ; 
			  document.getElementById('nTime').value= time ; 
			  
			  return true;
			}

		
		$('nTime').on('change', function() {
			var dataString = $(this).serialize();
			alert("test");
			$.ajax({
			  type: "POST",
			  url: "Jamakol_Chart.php",
			  data: dataString,
			  success: function () {
				// Display message back to the user here
			  }
					});
			 
				e.preventDefault();
		});
		
		$('nDate').on('change', function() {
			var dataString = $(this).serialize();
			alert("test");
			$.ajax({
			  type: "POST",
			  url: "Jamakol_Chart.php",
			  data: dataString,
			  success: function () {
				// Display message back to the user here
			  }
					});
			 
				e.preventDefault();
		});
		
		function showStarLordTable() {
			var x = document.getElementById("DasaMatable");
			var y = document.getElementById("BukthiMatable");
			var z1 = document.getElementById("starlordHeadMutable");
			var z2 = document.getElementById("starlordBodyMutable");
			var z3 = document.getElementById("starlordHeadMutable_boy");
			var z4 = document.getElementById("starlordBodyMutable_boy");
			var z5 = document.getElementById("d9_chart");
			var z6 = document.getElementById("kpHeadMutable");
			var z7 = document.getElementById("kpBodyMutable");
			
			if (z1.style.display === "none" && z2.style.display === "none") {
				z1.style.display = "table-cell";
				z2.style.display = "table-cell";
				x.style.display = "none";
				y.style.display = "none";
				if (z3) z3.style.display = "none";
				if (z4) z4.style.display = "none";
				z5.style.display = "none";
				z6.style.display = "table-cell";
				z7.style.display = "table-cell";
			  } else {
				z1.style.display = "none";
				z2.style.display = "none";
				z6.style.display = "none";
				z7.style.display = "none";
				x.style.display = "none";
				y.style.display = "none";
			  }
			  setDasaAccordionExpanded(false);
			
		}
		
		function showStarLordTable_transit() {
			var x = document.getElementById("DasaMatable_boy");
			var y = document.getElementById("BukthiMatable_boy");
			var z1 = document.getElementById("starlordHeadMutable_boy");
			var z2 = document.getElementById("starlordBodyMutable_boy");
			var z3 = document.getElementById("d9_chart");
			
			if (z1.style.display === "none" && z2.style.display === "none") {
				z1.style.display = "table-cell";
				z2.style.display = "table-cell";
				z3.style.display = "none";
				x.style.display = "none";
				y.style.display = "none";
			  } else {
				z1.style.display = "none";
				z2.style.display = "none";
				x.style.display = "none";
				y.style.display = "none";
			  }
		}
		
		function showDasaTable() {
			var x = document.getElementById("DasaMatable");
			var y = document.getElementById("BukthiMatable");
			var accordionContent = document.getElementById("dasaAccordionContent");
			var z1 = document.getElementById("starlordHeadMutable");
			var z2 = document.getElementById("starlordBodyMutable");
			var z3 = document.getElementById("starlordHeadMutable_boy");
			var z4 = document.getElementById("starlordBodyMutable_boy");
			var z5 = document.getElementById("d9_chart");
			
			var shouldExpand = accordionContent
				? accordionContent.hidden
				: x.style.display === "none" && y.style.display === "none";

			if (shouldExpand) {
				x.style.display = "block";
				y.style.display = "block";
				z1.style.display = "none";
				z2.style.display = "none";
				if (z3) z3.style.display = "none";
				if (z4) z4.style.display = "none";
				z5.style.display = "none";
			  } else {
				x.style.display = "none";
				y.style.display = "none";
				z1.style.display = "none";
				z2.style.display = "none";
			  }
			setDasaAccordionExpanded(shouldExpand);
		}
		
		function showNavamsam() {
			var x = document.getElementById("d9_chart");
			var y1 = document.getElementById("DasaMatable");
			var y2 = document.getElementById("BukthiMatable");
			var z1 = document.getElementById("starlordHeadMutable");
			var z2 = document.getElementById("starlordBodyMutable");
			var z3 = document.getElementById("starlordHeadMutable_boy");
			var z4 = document.getElementById("starlordBodyMutable_boy");
			
			if (x.style.display === "none") {
				x.style.display = "table";
				y1.style.display = "none";
				y2.style.display = "none";
				z1.style.display = "none";
				z2.style.display = "none";
				if (z3) z3.style.display = "none";
				if (z4) z4.style.display = "none";
			  } else {
				x.style.display = "none";
				y1.style.display = "none";
				y2.style.display = "none";
				z1.style.display = "none";
				z2.style.display = "none";
				if (z3) z3.style.display = "none";
				if (z4) z4.style.display = "none";
			  }
			setDasaAccordionExpanded(false);
		}
		
		function saveChart(regenerateAfterSave)
		{
			var name = document.getElementById("name").value;
			var sex = document.getElementById("sex").value;
			//var place = document.getElementById("nPlace").value;
			var place = document.getElementById("chartPlace").value;
			var date = document.getElementById("nDate").value;
			var time = document.getElementById("nTime").value;
			var notes = document.getElementById("notesTxt").innerHTML;
			
			var params = new URLSearchParams({
				name: name,
				place: place,
				date: date,
				time: time,
				phone: <?php echo json_encode((string)$phone); ?>,
				charttype: 'b',
				savemode: <?php echo json_encode((string)$saveMode); ?>,
				rowid: <?php echo json_encode((string)$g_rowid); ?>,
				sex: sex
			});
			if (regenerateAfterSave) {
				params.set('default_save', '1');
				params.set('transit_date', document.getElementById('nTrDate').value);
				params.set('transit_time', document.getElementById('nTrTime').value);
			}
			document.getElementById('saveForm').action = 'saveChartMultiple.php?' + params.toString();
			document.getElementById('hNotesTxt').value = notes;
		
			//alert(url);
			//window.open(url,'_self');
			document.getElementById("saveForm").submit();
		}
		
		function addDateTime()
		{
			if(timestamp_flag==0){
				//document.getElementById("notesTxt").value = document.getElementById("notesTxt").value + '\n' + Date(Date.now())+'\n';
				var notes = document.getElementById('notesTxt');
				notes.innerHTML = notes.innerHTML + "<BR>" + "<mark>" + Date(Date.now()) + "</mark><BR><BR>";
				notes.innerHTML.replace(/\\r\\n/g, "<br />");
				timestamp_flag = 1;
				
				notes.focus()
				window.getSelection().selectAllChildren(notes)
				window.getSelection().collapseToEnd()
			}
		}

		function displayAll()
		{
			
			document.getElementById("starlordHeadMutable").style.display='table';
			document.getElementById("starlordBodyMutable").style.display='table';
			document.getElementById("DasaMatable").style.display='table';
			document.getElementById("BukthiMatable").style.display='table';
			document.getElementById("starlordHeadMutable_transit").style.display='table';
			document.getElementById("starlordBodyMutable_transit").style.display='table';
			document.getElementById("thithiYogamKaranamHeadMutable").style.display='table';
			document.getElementById("thithiYogamKaranamBodyMutable").style.display='table';
			document.getElementById("abhijitHeadMutable").style.display='table';
			document.getElementById("abhijitBodyMutable").style.display='table';
			document.getElementById("kpHeadMutable").style.display='table';
			document.getElementById("kpBodyMutable").style.display='table';
			
			var btns = document.getElementById("buttons");
			
			if(btns)
				btns.style.display='table';
		}
		
		async function generatePDF() {
			await ensurePdfLibraries();

			// hide unncessary elements
			var ele = document.getElementById('column-menu');
			ele.style.display = 'none';
			
			displayAll();
			
			// Choose the element that our invoice is rendered in.
			const element = document.getElementById('chart');
			
			var opt = {
			  margin:       1,
			  filename:     'pkastro.pdf',
			  image:        { type: 'png', quality: 2.0 },
			  html2canvas:  { scale: 1 },
			  jsPDF:        { unit: 'in', format: 'A4', orientation: 'portrait' }
			};
			
			// Choose the element and save the PDF for our user.
			html2pdf().from(element).set(opt).save();
			
			//ele.style.display = 'block';
		}
		
		function showKaranamDiv() {
		  document.getElementById("karanamDiv").style.display = "block";
		}

		function hideKaranamDiv() {
		  document.getElementById("karanamDiv").style.display = "none";
		}
		
		var parigaaramDetailIds = [
			'nakDetailsDiv',
			'thithiDetailsDiv',
			'karanaDetailsDiv',
			'yogiDetailsDiv',
			'ayogiDetailsDiv',
			'mudakkuDetailsDiv',
			'kuberaDetailsDiv',
			'rasiDetailsDiv',
			'destinyPointDetailsDiv',
			'athrishtaPointDetailsDiv',
			'dhurathrishtaPointDetailsDiv',
			'sugaPointDetailsDiv'
		];
		var activeParigaaramDetail = null;
		var parigaaramDetailReturnFocus = null;

		function getParigaaramDetailBackdrop() {
			var backdrop = document.getElementById('parigaaramDetailBackdrop');
			if (!backdrop) {
				backdrop = document.createElement('div');
				backdrop.id = 'parigaaramDetailBackdrop';
				backdrop.className = 'parigaaram-detail-backdrop';
				backdrop.setAttribute('aria-hidden', 'true');
				backdrop.addEventListener('click', function() {
					hideDetailsDiv();
				});
				document.body.appendChild(backdrop);
			}
			return backdrop;
		}

		function prepareParigaaramDetailDialog(dialog) {
			if (dialog.dataset.parigaaramPrepared === 'true') return;

			var titleCell = dialog.querySelector('.parigaaram-grid-item-head');
			var title = titleCell ? titleCell.textContent.trim() : translateDynamic('பரிகாரம்');
			if (titleCell) titleCell.remove();
			dialog.querySelectorAll('.parigaaram-grid-item-head').forEach(function(cell) {
				if (cell.querySelector('button')) cell.remove();
			});

			dialog.removeAttribute('onclick');
			dialog.classList.add('parigaaram-detail-dialog');
			dialog.setAttribute('role', 'dialog');
			dialog.setAttribute('aria-modal', 'true');
			dialog.setAttribute('aria-hidden', 'true');
			dialog.setAttribute('tabindex', '-1');

			var header = document.createElement('header');
			header.className = 'parigaaram-detail-header';
			var heading = document.createElement('h2');
			heading.id = dialog.id + 'Title';
			heading.className = 'parigaaram-detail-title';
			heading.textContent = title;

			var closeButton = document.createElement('button');
			closeButton.type = 'button';
			closeButton.className = 'parigaaram-detail-close';
			closeButton.setAttribute('aria-label', 'Close');
			closeButton.textContent = '×';
			closeButton.addEventListener('click', function() {
				hideDetailsDiv();
			});

			header.appendChild(heading);
			header.appendChild(closeButton);

			var content = document.createElement('div');
			content.className = 'parigaaram-detail-content';
			while (dialog.firstChild) content.appendChild(dialog.firstChild);
			dialog.appendChild(header);
			dialog.appendChild(content);
			dialog.setAttribute('aria-labelledby', heading.id);
			dialog.dataset.parigaaramPrepared = 'true';
		}

		function handleParigaaramDetailKeydown(event) {
			var dialog = activeParigaaramDetail;
			if (!dialog) return;

			if (event.key === 'Escape') {
				event.preventDefault();
				hideDetailsDiv();
				return;
			}
			if (event.key !== 'Tab') return;

			var focusable = dialog.querySelectorAll('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');
			if (!focusable.length) {
				event.preventDefault();
				dialog.focus();
				return;
			}
			var first = focusable[0];
			var last = focusable[focusable.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}

		function showDetailsDiv(e, type) {
			var detailIdByType = {
				1: 'thithiDetailsDiv',
				2: 'karanaDetailsDiv',
				3: 'yogiDetailsDiv',
				31: 'kuberaDetailsDiv',
				4: 'ayogiDetailsDiv',
				5: 'nakDetailsDiv',
				6: 'mudakkuDetailsDiv',
				7: 'rasiDetailsDiv',
				8: 'destinyPointDetailsDiv',
				9: 'athrishtaPointDetailsDiv',
				10: 'dhurathrishtaPointDetailsDiv',
				11: 'sugaPointDetailsDiv'
			};
			var dialog = document.getElementById(detailIdByType[type]);
			if (!dialog) {
				console.error('Parigaaram detail could not be opened for type:', type);
				return;
			}

			var returnFocus = e && e.currentTarget ? e.currentTarget : document.activeElement;
			if (returnFocus && returnFocus.focus && returnFocus.tabIndex < 0 && !returnFocus.hasAttribute('tabindex')) {
				returnFocus.setAttribute('tabindex', '-1');
			}
			hideDetailsDiv(false);
			prepareParigaaramDetailDialog(dialog);
			parigaaramDetailReturnFocus = returnFocus;
			activeParigaaramDetail = dialog;

			var backdrop = getParigaaramDetailBackdrop();
			backdrop.style.display = 'block';
			dialog.style.display = 'flex';
			dialog.setAttribute('aria-hidden', 'false');
			document.body.classList.add('parigaaram-detail-open');
			document.addEventListener('keydown', handleParigaaramDetailKeydown);

			var closeButton = dialog.querySelector('.parigaaram-detail-close');
			if (closeButton) closeButton.focus();
			else dialog.focus();
		}
		
		function hideSookshmaDiv() {
			document.getElementById("sookshmaDiv").style.display = "none";
		}
		
		function hideAnthramDiv() {
			document.getElementById("anthramDiv").style.display = "none";
			
			const anthDiv = document.getElementById('jumpDropdown');
			anthDiv.style.display = 'flex';
		}
		
		function hidePranaDiv() {
			document.getElementById("pranaDiv").style.display = "none";
		}

		function hideDetailsDiv(restoreFocus) {
			var returnFocus = parigaaramDetailReturnFocus;
			parigaaramDetailIds.forEach(function(id) {
				var dialog = document.getElementById(id);
				if (!dialog) return;
				dialog.style.display = 'none';
				dialog.setAttribute('aria-hidden', 'true');
			});

			var backdrop = document.getElementById('parigaaramDetailBackdrop');
			if (backdrop) backdrop.style.display = 'none';
			document.body.classList.remove('parigaaram-detail-open');
			document.removeEventListener('keydown', handleParigaaramDetailKeydown);
			activeParigaaramDetail = null;
			parigaaramDetailReturnFocus = null;

			if (restoreFocus !== false && returnFocus && document.contains(returnFocus)) {
				returnFocus.focus();
			}
		}
		
		document.onreadystatechange = function() {
		
		if(document.getElementById('chart') != null){	//chart not loaded
			document.querySelector("#loader").style.display = "none";
			//document.querySelector("body").style.visibility = "visible";
			//document.getElementById("msg").style.visibility = "hidden";
		}
		else{
			//document.querySelector("body").style.visibility = "hidden";
			document.querySelector("#loader").style.visibility = "visible";
			//document.getElementById("msg").style.visibility = "visible";
		}
	};
	
	function genChart(form) {
		document.getElementById('chart').style.opacity=0.2;
		document.getElementById("loader").style.display = "block";
		
		form.submit();
	}

	function toggleChartEditor(button, fieldsId) {
		var fields = document.getElementById(fieldsId);
		var isExpanded = button.getAttribute('aria-expanded') === 'true';
		fields.hidden = isExpanded;
		button.setAttribute('aria-expanded', String(!isExpanded));
	}
	
	// ---------------------- Anthram ----------------------
	function generateAnthram(in_start, in_end, dasa, bukthi) {
	  var anthram_arr = {};
	  var count = 0;
	  var closePeriodLabel = <?php echo json_encode(__('close')); ?>;

	  var start = new Date(in_start);
	  var dasa_period = {'கே':7,'சுக்':20,'சூரி':6,'சந்':10,'செ':7,'ரா':18,'குரு':16,'சனி':19,'புத':17};
	  var index = Object.keys(dasa_period).indexOf(bukthi);
	  var curr_date = new Date();
	  var html_str = '<section class="dasa-period-dialog" aria-labelledby="anthramPeriodTitle">';

	  html_str += '<header class="dasa-period-dialog-header"><h2 id="anthramPeriodTitle">' + translateDynamic('அந்தரம்') + '</h2>';
	  html_str += '<button class="dasa-close-btn" aria-label="' + closePeriodLabel + '" onclick="hideAnthramDiv()">X</button></header>';
	  html_str += '<div class="dasa-period-table">';

	  // first pass (from bukthi index to end)
	  for (var i = index; i <= index + 8; i++) {
		if (i > 8) break;

		var no_of_secs = Math.round((dasa_period[dasa] * dasa_period[bukthi] * Object.values(dasa_period)[i]) / 14400 * 365.2425 * 24 * 60 * 60);
		var end = new Date(start.getTime() + no_of_secs * 1000);

		anthram_arr[Object.keys(dasa_period)[i]] = [start, end];

		let temp1 = new Date(start), temp2 = new Date(end);
		let s_date = String(temp1.getDate()).padStart(2,'0')+'-'+String(temp1.getMonth()+1).padStart(2,'0')+'-'+temp1.getFullYear();
		let e_date = String(temp2.getDate()).padStart(2,'0')+'-'+String(temp2.getMonth()+1).padStart(2,'0')+'-'+temp2.getFullYear();

		// 🔶 highlight current anthram (inclusive boundaries)
		var isCurrent = (curr_date.getTime() >= temp1.getTime() && curr_date.getTime() <= temp2.getTime());
		var cellClass = isCurrent ? 'divCurrAnthra' : 'divAnthra';
		var rowClass = isCurrent ? ' is-current-period' : '';

		// pass timestamps (ms) to avoid timezone issues with YYYY-MM-DD
		var startMs = start.getTime(), endMs = end.getTime();
		var anthramLord = Object.keys(dasa_period)[i];

		html_str += `<div class="divTableRow${rowClass}"
						onclick="generateSookshma(${startMs}, ${endMs}, '${dasa}', '${bukthi}', '${anthramLord}')">
					  <div class="divAnthraHeading">${translateDynamic(dasa)} / ${translateDynamic(bukthi)} / ${translateDynamic(anthramLord)}</div>
					  <div class="${cellClass}">${s_date}</div>
					  <div class="${cellClass}">${e_date}</div>
					</div>`;

		start = end;
		count++;
	  }

	  // second pass (wrap remaining planets)
	  for (var i = 0; i < 9 - count; i++) {
		var no_of_secs = Math.round((dasa_period[dasa] * dasa_period[bukthi] * Object.values(dasa_period)[i]) / 14400 * 365.2425 * 24 * 60 * 60);
		var end = new Date(start.getTime() + no_of_secs * 1000);

		if (i == 9 - count - 1) {
		  end = new Date(in_end);
		}

		anthram_arr[Object.keys(dasa_period)[i]] = [start, end];

		let temp1 = new Date(start), temp2 = new Date(end);
		let s_date = String(temp1.getDate()).padStart(2,'0')+'-'+String(temp1.getMonth()+1).padStart(2,'0')+'-'+temp1.getFullYear();
		let e_date = String(temp2.getDate()).padStart(2,'0')+'-'+String(temp2.getMonth()+1).padStart(2,'0')+'-'+temp2.getFullYear();

		var isCurrent = (curr_date.getTime() >= temp1.getTime() && curr_date.getTime() <= temp2.getTime());
		var cellClass = isCurrent ? 'divCurrAnthra' : 'divAnthra';
		var rowClass = isCurrent ? ' is-current-period' : '';

		var startMs = start.getTime(), endMs = end.getTime();
		var anthramLord = Object.keys(dasa_period)[i];

		html_str += `<div class="divTableRow${rowClass}"
						onclick="generateSookshma(${startMs}, ${endMs}, '${dasa}', '${bukthi}', '${anthramLord}')">
					  <div class="divAnthraHeading">${translateDynamic(dasa)} / ${translateDynamic(bukthi)} / ${translateDynamic(anthramLord)}</div>
					  <div class="${cellClass}">${s_date}</div>
					  <div class="${cellClass}">${e_date}</div>
					</div>`;

		start = end;
	  }

	  html_str += "</div></section>";
	  document.getElementById('anthramDiv').innerHTML = html_str;
	  document.getElementById('anthramDiv').style.display = 'block';
	  makePeriodRowsAccessible(document.getElementById('anthramDiv'));
	  
	  const anthDiv = document.getElementById('jumpDropdown');
	  anthDiv.style.display = 'none';

	  return anthram_arr;
	}


	// ---------------------- Sookshma ----------------------
	function generateSookshma(in_start_ms, in_end_ms, dasa, bukthi, anthram) {
		var start = new Date(Number(in_start_ms));
		var anthramEnd = new Date(Number(in_end_ms));
		var curr_date = new Date();

		var dasa_period = {'கே':7,'சுக்':20,'சூரி':6,'சந்':10,'செ':7,'ரா':18,'குரு':16,'சனி':19,'புத':17};
		var keys = Object.keys(dasa_period);

		var closePeriodLabel = <?php echo json_encode(__('close')); ?>;
		var html_str = '<section class="dasa-period-dialog" aria-labelledby="sookshmaPeriodTitle">';
		html_str += '<header class="dasa-period-dialog-header"><h2 id="sookshmaPeriodTitle">' + translateDynamic('சூட்சமம்') + '</h2>';
		html_str += "<button class='dasa-close-btn' aria-label='" + closePeriodLabel + "' onclick='hideSookshmaDiv()'>X</button></header>";
		html_str += '<div class="dasa-period-table">';

		var totalSecs = Math.max(0, Math.round((anthramEnd.getTime() - start.getTime()) / 1000));
		var accStart = new Date(start);

		var idx0 = keys.indexOf(anthram);
		if (idx0 === -1) idx0 = 0;

		for (var step = 0; step < 9; step++) {
			var k = keys[(idx0 + step) % 9];
			var sliceSecs = Math.round(totalSecs * (dasa_period[k] / 120));
			var end = (step === 8) ? new Date(anthramEnd) : new Date(accStart.getTime() + sliceSecs * 1000);

			let t1 = new Date(accStart);
			let t2 = new Date(end);
			let s_date = String(t1.getDate()).padStart(2, '0') + '-' + String(t1.getMonth()+1).padStart(2, '0') + '-' + t1.getFullYear();
			let e_date = String(t2.getDate()).padStart(2, '0') + '-' + String(t2.getMonth()+1).padStart(2, '0') + '-' + t2.getFullYear();

			var isCurrent = (curr_date.getTime() >= t1.getTime() && curr_date.getTime() <= t2.getTime());
			var cellClass = isCurrent ? 'divCurrSookshma' : 'divSookshma';
			var rowClass = isCurrent ? ' is-current-period' : '';

			// make row clickable to open Prana
			html_str += `<div class="divTableRow${rowClass}" onclick="generatePrana(${t1.getTime()}, ${t2.getTime()}, '${dasa}', '${bukthi}', '${anthram}', '${k}')">`;
			html_str += `<div class="divSookshmaHeading">${translateDynamic(dasa)} / ${translateDynamic(bukthi)} / ${translateDynamic(anthram)} / ${translateDynamic(k)}</div>`;
			html_str += `<div class="${cellClass}">${s_date}</div>`;
			html_str += `<div class="${cellClass}">${e_date}</div>`;
			html_str += '</div>';

			accStart = end;
		}

		html_str += '</div></section>';

		document.getElementById('sookshmaDiv').innerHTML = html_str;
		document.getElementById('sookshmaDiv').style.display = 'block';
		makePeriodRowsAccessible(document.getElementById('sookshmaDiv'));
	}




	// ---------------------- Prana ----------------------
	function generatePrana(in_start_ms, in_end_ms, dasa, bukthi, anthram, sookshma) {
		// Accept numbers or numeric strings
		var start = new Date(Number(in_start_ms));
		var sookshmaEnd = new Date(Number(in_end_ms));
		var curr_date = new Date();

		var dasa_period = {'கே':7,'சுக்':20,'சூரி':6,'சந்':10,'செ':7,'ரா':18,'குரு':16,'சனி':19,'புத':17};
		var keys = Object.keys(dasa_period);

		// Build markup similar to SookshmaDiv structure
		var closePeriodLabel = <?php echo json_encode(__('close')); ?>;
		var html_str = '<section class="dasa-period-dialog" aria-labelledby="pranaPeriodTitle">';
		html_str += '<header class="dasa-period-dialog-header"><h2 id="pranaPeriodTitle">' + translateDynamic('பிராணன்') + '</h2>';
		html_str += "<button class='dasa-close-btn' aria-label='" + closePeriodLabel + "' onclick='hidePranaDiv()'>X</button></header>";
		html_str += '<div class="dasa-period-table">';

		// total seconds in sookshma (to slice proportionally)
		var totalSecs = Math.max(0, Math.round((sookshmaEnd.getTime() - start.getTime()) / 1000));
		var accStart = new Date(start);

		// start index is the sookshma lord, then wrap through the 9 planets
		var idx0 = keys.indexOf(sookshma);
		if (idx0 === -1) idx0 = 0; // fallback

		for (var step = 0; step < 9; step++) {
			var k = keys[(idx0 + step) % 9];

			// proportional slice
			var sliceSecs = Math.round(totalSecs * (dasa_period[k] / 120));

			// last slice end = sookshmaEnd
			var end = (step === 8) ? new Date(sookshmaEnd) : new Date(accStart.getTime() + sliceSecs * 1000);

			// format dates like others
			let t1 = new Date(accStart);
			let t2 = new Date(end);
			let s_date = String(t1.getDate()).padStart(2, '0') + '-' + String(t1.getMonth()+1).padStart(2, '0') + '-' + t1.getFullYear();
			let e_date = String(t2.getDate()).padStart(2, '0') + '-' + String(t2.getMonth()+1).padStart(2, '0') + '-' + t2.getFullYear();

			var isCurrent = (curr_date.getTime() >= t1.getTime() && curr_date.getTime() <= t2.getTime());
			var cellClass = isCurrent ? 'divCurrPrana' : 'divPrana';
			var rowClass = isCurrent ? ' is-current-period' : '';

			html_str += `<div class="divTableRow${rowClass}">`;
			html_str += `<div class="divPranaHeading">${translateDynamic(dasa)} / ${translateDynamic(bukthi)} / ${translateDynamic(anthram)} / ${translateDynamic(sookshma)} / ${translateDynamic(k)}</div>`;
			html_str += `<div class="${cellClass}">${s_date}</div>`;
			html_str += `<div class="${cellClass}">${e_date}</div>`;
			html_str += '</div>';

			// move pointer
			accStart = end;
		}

		html_str += '</div></section>';

		document.getElementById('pranaDiv').innerHTML = html_str;
		document.getElementById('pranaDiv').style.display = 'block';

		// return if needed
		var prana_arr = {};
		return prana_arr;
	}



	
	function generateAnthramOrig(in_start, in_end, dasa, bukthi) {
       var anthram_arr = {};
       var count = 0;
 
       //var start = new Date(in_start).toLocaleDateString();
	   var start = new Date(in_start);
          
       var dasa_period = {'கே': 7, 'சுக்': 20, 'சூரி': 6, 'சந்': 10, 'செ': 7, 'ரா': 18, 'குரு': 16, 'சனி': 19, 'புத': 17};
       var index = Object.keys(dasa_period).indexOf(bukthi);
       var last_planet = '';
       var html_str='';
      
       //var link = document.createElement('link');
       //    link.rel = 'stylesheet';
        //   link.href = 'css/main.css';
        //   document.head.appendChild(link);
      
       html_str='<center><div class="divTable blueTable" style="width:80%;height:auto">';
	html_str=html_str+'<div class="divTableRow"><div class="divAnthraHeading" colspan="3">'+translateDynamic('அந்தரம்')+'</div></div></div>';
       html_str=html_str+'<center><div class="divTable blueTable" style="width:80%;height:auto">';
	   
	   curr_date = new Date();
       
       console.log("Anthram");
       //for (var i = index; i <= index + 7; i++) {
		for (var i = index; i <= index + 8; i++) {
           if (i > 8) {
             break;
           }
		   
		   console.log('i='+i);
		   
           //console.log(Object.keys(dasa_period)[i]);
           var no_of_days = Math.round((dasa_period[dasa] * dasa_period[bukthi] * Object.values(dasa_period)[i]) / 14400 * 365.2425 * 24 * 60 * 60);
           var end = new Date(new Date(start).getTime() + no_of_days * 1000);
          
           anthram_arr[Object.keys(dasa_period)[i]] = [start, end];
           //console.log(start + " - " + end);
          
           temp1=new Date(start);
           s_date = String(temp1.getDate()).padStart(2, '0')+'-'+String(temp1.getMonth()+1).padStart(2, '0')+'-'+temp1.getFullYear();
           temp2=new Date(end);
           e_date = String(temp2.getDate()).padStart(2, '0')+'-'+String(temp2.getMonth()+1).padStart(2, '0')+'-'+temp2.getFullYear();
		   
		   if(curr_date.getTime() > temp1.getTime() && curr_date.getTime() < temp2.getTime()){
			   html_str = html_str + '<div class="divTableRow"><div class="divAnthraHeading">'+dasa+' / '+bukthi+' / '+Object.keys(dasa_period)[i]+'</div><div class="divCurrAnthra">'+s_date+'</div><div class="divCurrAnthra">'+e_date+'</div></div>';
		   }
		   else{
			   html_str = html_str + '<div class="divTableRow"><div class="divAnthraHeading">'+dasa+' / '+bukthi+' / '+Object.keys(dasa_period)[i]+'</div><div class="divAnthra">'+s_date+'</div><div class="divAnthra">'+e_date+'</div></div>';
		   }
          
           //start = new Date(new Date(end).getTime() + 24 * 60 * 60 * 1000);
           start = end;
          
           count++;
           last_planet = Object.keys(dasa_period)[i];
       }
      
       
		//for (var i = 0; i < 9 - count; i++) {
			for (var i = 0; i < 9 - count; i++) {
           //console.log(Object.keys(dasa_period)[i]);
           var no_of_days = Math.round((dasa_period[dasa] * dasa_period[bukthi] * Object.values(dasa_period)[i]) / 14400 * 365.2425 * 24 * 60 * 60);
           var end = new Date(new Date(start).getTime() + no_of_days * 1000);
		   
			if(i==9-count-1)
		   { 
				end = new Date(in_end);
			}
			
			console.log('i='+i);
		   
           anthram_arr[Object.keys(dasa_period)[i]] = [start, end];
          
           temp1=new Date(start);
           s_date = String(temp1.getDate()).padStart(2, '0')+'-'+String(temp1.getMonth()+1).padStart(2, '0')+'-'+temp1.getFullYear();
           temp2=new Date(end);
           e_date = String(temp2.getDate()).padStart(2, '0')+'-'+String(temp2.getMonth()+1).padStart(2, '0')+'-'+temp2.getFullYear();
          
           if(curr_date.getTime() > temp1.getTime() && curr_date.getTime() < temp2.getTime()){
			   html_str = html_str + '<div class="divTableRow"><div class="divAnthraHeading">'+dasa+' / '+bukthi+' / '+Object.keys(dasa_period)[i]+'</div><div class="divCurrAnthra">'+s_date+'</div><div class="divCurrAnthra">'+e_date+'</div></div>';
		   }
		   else{
			   html_str = html_str + '<div class="divTableRow"><div class="divAnthraHeading">'+dasa+' / '+bukthi+' / '+Object.keys(dasa_period)[i]+'</div><div class="divAnthra">'+s_date+'</div><div class="divAnthra">'+e_date+'</div></div>';
		   }
          
           //start = new Date(new Date(end).getTime() + 24 * 60 * 60 * 1000);
           start = end;
          
           last_planet = Object.keys(dasa_period)[i];
       }
       //console.log(anthram_arr);
       
       html_str=html_str+"</div></center>";
      
       document.getElementById('anthramDiv').innerHTML = html_str;
       document.getElementById('anthramDiv').style.display = 'block';
      
       return anthram_arr;
     }
	
	function openWallpaper(){
		var x = document.getElementById("wallpaper");
		
		x.style.display='block';
		window.scrollTo(0, 0);
	}
	
	function closeWallpaper(){
		var x = document.getElementById("wallpaper");
		
		x.style.display='none';
	}
	
	function closeNotes(){
		var x = document.getElementById("divNotes");
		
		x.style.display='none';
	}
	
	async function downloadWallpaperPdf(button) {
		const isEnglish = typeof currentLanguage !== 'undefined' && currentLanguage === 'english';
		const originalLabel = button ? button.textContent : '';
		let pdfPage = null;
		const waitForImage = function(image) {
			return new Promise(function(resolve, reject) {
				const checkImage = function() {
					if (image.naturalWidth > 0) resolve(image);
					else reject(new Error('A wallpaper image could not be loaded.'));
				};
				if (image.complete) {
					checkImage();
					return;
				}
				image.addEventListener('load', checkImage, { once: true });
				image.addEventListener('error', function() {
					reject(new Error('A wallpaper image could not be loaded.'));
				}, { once: true });
			});
		};

		if (button) {
			button.disabled = true;
			button.setAttribute('aria-busy', 'true');
			button.textContent = isEnglish ? 'Preparing PDF...' : 'PDF தயாராகிறது...';
		}

		try {
			await ensurePdfLibraries();
			if (typeof generateAppPdf !== 'function') {
				await loadScriptOnce('pdf_bridge.js?v=<?php echo asset_version('pdf_bridge.js'); ?>');
			}
			if (typeof generateAppPdf !== 'function') {
				throw new Error('The shared PDF generator could not be loaded.');
			}
			if (document.fonts && document.fonts.load) {
				await document.fonts.load('8pt "Noto Sans Tamil"', 'தமிழ்');
				await document.fonts.ready;
			}

			const wallpaper = document.getElementById('wallpaper_container');
			if (!wallpaper) throw new Error('Wallpaper content is unavailable.');

			const wallpaperItems = Array.from(wallpaper.querySelectorAll('.wallpaper_item'));
			if (wallpaperItems.length === 0) throw new Error('Wallpaper content is unavailable.');

			await Promise.all(Array.from(wallpaper.querySelectorAll('img')).map(waitForImage));

			const summaryData = Array.from(document.querySelectorAll('.birth-chart-summary-item'))
				.map(function(item) {
					const label = item.querySelector('span');
					const value = item.querySelector('strong');
					return {
						label: label ? label.textContent.trim() : '',
						value: value ? value.textContent.trim() : ''
					};
				})
				.filter(function(item) {
					return item.label && item.value;
				});

			pdfPage = document.createElement('main');
			pdfPage.className = 'bc-page panchang-pdf-view wallpaper-pdf-page';
			pdfPage.setAttribute('aria-hidden', 'true');
			pdfPage.style.cssText = 'position:relative;left:0;top:0;z-index:998;width:210mm;height:297mm;overflow:hidden;padding:7mm 9mm 5mm;box-sizing:border-box;display:flex;flex-direction:column;gap:1.8mm;isolation:isolate;background:radial-gradient(circle at 8% 6%,rgba(255,170,110,.30),transparent 35%),radial-gradient(circle at 88% 16%,rgba(150,130,255,.20),transparent 34%),radial-gradient(circle at 58% 92%,rgba(60,200,220,.16),transparent 38%),linear-gradient(170deg,#fffaf0,#f6f1ff 53%,#eef6fb);color:#1d1b4b;font-family:"Noto Sans Tamil","Mukta Malar",system-ui,sans-serif;font-size:8.4pt;line-height:1.35;-webkit-print-color-adjust:exact;print-color-adjust:exact;pointer-events:none;';

			const header = document.createElement('header');
			header.style.cssText = 'display:flex;min-height:10mm;align-items:center;justify-content:space-between;gap:5mm;padding-bottom:2mm;border-bottom:.35mm solid rgba(184,121,31,.3);';
			const titleBlock = document.createElement('div');
			titleBlock.style.cssText = 'min-width:0;';
			const title = document.createElement('h1');
			title.textContent = isEnglish ? 'Birth Chart Wallpaper' : 'பிறப்பு ஜாதக வால்பேப்பர்';
			title.style.cssText = 'margin:0;color:#9a5b0f;font-size:20pt;font-weight:800;line-height:1.2;';
			const subtitle = document.createElement('p');
			subtitle.textContent = isEnglish ? 'Personalized birth-chart symbols' : 'உங்கள் பிறப்பு ஜாதகக் குறியீடுகள்';
			subtitle.style.cssText = 'margin:1mm 0 0;color:#6b6f93;font-size:7.4pt;line-height:1.35;';
			titleBlock.appendChild(title);
			titleBlock.appendChild(subtitle);
			const brand = document.createElement('div');
			brand.textContent = 'DSJV  |  PNK Astro Labs';
			brand.style.cssText = 'flex:0 0 auto;color:#8a5a10;font-size:9pt;font-weight:800;text-align:right;';
			header.appendChild(titleBlock);
			header.appendChild(brand);
			pdfPage.appendChild(header);

			if (summaryData.length > 0) {
				const metadata = document.createElement('div');
				metadata.style.cssText = 'display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:2mm;';
				summaryData.slice(0, 4).forEach(function(item) {
					const cell = document.createElement('div');
					cell.style.cssText = 'min-width:0;padding:2mm 2.5mm;border:.3mm solid rgba(160,115,40,.25);border-radius:2mm;background:rgba(255,255,255,.78);';
					const label = document.createElement('span');
					label.textContent = item.label;
					label.style.cssText = 'display:block;margin-bottom:1mm;color:#6b6f93;font-size:6.5pt;font-weight:600;';
					const value = document.createElement('strong');
					value.textContent = item.value;
					value.style.cssText = 'display:block;overflow:hidden;color:#1d1b4b;font-size:8pt;font-weight:700;text-overflow:ellipsis;white-space:nowrap;';
					cell.appendChild(label);
					cell.appendChild(value);
					metadata.appendChild(cell);
				});
				pdfPage.appendChild(metadata);
			}

			const sectionHeader = document.createElement('div');
			sectionHeader.style.cssText = 'display:flex;min-height:6mm;align-items:center;justify-content:space-between;color:#8a5a10;font-size:9pt;font-weight:800;';
			const sectionTitle = document.createElement('span');
			sectionTitle.textContent = isEnglish ? 'Birth-chart symbols' : 'பிறப்பு ஜாதகக் குறியீடுகள்';
			const itemCount = document.createElement('span');
			itemCount.textContent = isEnglish ? wallpaperItems.length + ' items' : wallpaperItems.length + ' குறியீடுகள்';
			itemCount.style.cssText = 'color:#6b6f93;font-size:7pt;font-weight:600;';
			sectionHeader.appendChild(sectionTitle);
			sectionHeader.appendChild(itemCount);
			pdfPage.appendChild(sectionHeader);

			const grid = document.createElement('section');
			grid.setAttribute('aria-label', sectionTitle.textContent);
			grid.style.cssText = 'display:grid;flex:1 1 auto;min-height:0;grid-template-columns:repeat(3,minmax(0,1fr));grid-template-rows:repeat(3,minmax(0,1fr));gap:2mm;';

			wallpaperItems.forEach(function(item) {
				const titleElement = item.querySelector('.wallpaper_item_title');
				const reasonElement = item.querySelector('.wallpaper_reason');
				const sourceImage = item.querySelector('img');
				if (!titleElement || !reasonElement || !sourceImage) {
					throw new Error('A wallpaper item is incomplete.');
				}

				const card = document.createElement('article');
				card.style.cssText = 'display:flex;min-width:0;min-height:0;flex-direction:column;align-items:center;gap:1mm;padding:2mm;border:.35mm solid rgba(160,115,40,.3);border-radius:2.5mm;background:rgba(255,255,255,.86);box-shadow:0 1mm 2mm rgba(80,60,120,.08);';
				const label = document.createElement('h2');
				label.textContent = titleElement.textContent.trim();
				label.style.cssText = 'display:flex;width:100%;min-height:9mm;margin:0;align-items:center;justify-content:center;color:#8a5a10;font-size:8pt;font-weight:800;line-height:1.25;text-align:center;';
				const image = sourceImage.cloneNode(true);
				image.alt = label.textContent;
				image.style.cssText = 'display:block;flex:1 1 auto;width:100%;min-height:0;max-height:66mm;padding:1mm;box-sizing:border-box;object-fit:contain;';
				const reason = document.createElement('p');
				reason.textContent = reasonElement.textContent.trim();
				reason.style.cssText = 'width:100%;margin:0;padding:1mm 1.5mm;border-left:.6mm solid #b8791f;border-radius:1mm;background:rgba(255,255,255,.72);color:#6b6f93;font-size:5.8pt;line-height:1.25;text-align:center;box-sizing:border-box;';
				card.appendChild(label);
				card.appendChild(image);
				card.appendChild(reason);
				grid.appendChild(card);
			});

			pdfPage.appendChild(grid);

			const footer = document.createElement('footer');
			footer.style.cssText = 'display:flex;min-height:3mm;align-items:center;justify-content:space-between;gap:3mm;border-top:.25mm solid rgba(184,121,31,.25);color:#6b6f93;font-size:6.8pt;';
			const footerBrand = document.createElement('span');
			footerBrand.textContent = 'DSJV & PNK Astro Labs';
			const footerTitle = document.createElement('span');
			footerTitle.textContent = isEnglish ? 'Birth Chart Wallpaper' : 'பிறப்பு ஜாதக வால்பேப்பர்';
			footer.appendChild(footerBrand);
			footer.appendChild(footerTitle);
			pdfPage.appendChild(footer);

			document.body.appendChild(pdfPage);
			await Promise.all(Array.from(grid.querySelectorAll('img')).map(waitForImage));
			await new Promise(function(resolve) {
				requestAnimationFrame(function() {
					requestAnimationFrame(resolve);
				});
			});

			const generated = await generateAppPdf('birth_wallpaper.pdf');
			if (!generated) throw new Error('Wallpaper PDF generation failed.');
		} catch (error) {
			console.error('Wallpaper PDF generation failed:', error);
			alert(isEnglish
				? 'The wallpaper PDF could not be downloaded. Please try again.'
				: 'வால்பேப்பர் PDF பதிவிறக்க முடியவில்லை. மீண்டும் முயற்சிக்கவும்.');
		} finally {
			if (pdfPage && pdfPage.parentNode) pdfPage.parentNode.removeChild(pdfPage);
			if (button) {
				button.disabled = false;
				button.removeAttribute('aria-busy');
				button.textContent = originalLabel;
			}
		}
	}
	
	function updateChartPicture(img1,img2,img3,img4) {
		document.getElementById("1").src = img1;
		document.getElementById("2").src = img2;
		document.getElementById("3").src = img3;
		document.getElementById("4").src = img4;
	}
	
	function showJamakolChart()
	{	
		document.getElementById("lang").value = 'Tamil';
		document.getElementById("in_degree").value = 1;
		
		document.getElementById("hiddenViewJamaChart").submit();
		
		$('#loader').show();
	}
	
	function showUpdateNotes()
	{
		const notes = document.getElementById('divNotes');
		rowid = '<?php ?>';
		notes.innerHTML = '<div class="x medium" style="z-index:100;text-align:right;color:blue;font-weight:bold"><A href="javascript:closeNotes()">&nbsp;CLOSE (X)&nbsp;</A></div>';
		notes.innerHTML = notes.innerHTML + '<object type="text/html" data="notesUpdate.php" width="100%" height="100%" style="overflow:hidden;"></object>';
		document.getElementById("divNotes").style.display = "block";
		window.scrollTo(0, document.body.scrollHeight);
	}
	
	function hide(){
		document.getElementById('anthramDiv').style.visibility='hidden';
	}
	
	function toggleLanguage() {
		if(document.getElementById('lang-toggle').innerText=='TAM'){
			document.getElementById('lang-toggle').innerText = 'ENG';	
			transliterateTamilToEnglish();
		} else {
			document.getElementById('lang-toggle').innerText = 'TAM';
			transliterateEnglishToTamil();
		}
	}
	
	function transliterateEnglishToTamil() {
		
		let tamilToEnglish;

		// Load the JSON file (example using fetch)
		fetch('tm_en.json')
			.then(response => response.json())
			.then(mappingObject => {
				// Access the mapping details
				tamilToEnglish = mappingObject; // Assuming the entire object is the mapping

				// Now that the data is available, proceed with the rest of your logic
				const divs = document.querySelectorAll("div");

				divs.forEach((div) => {
					const tamilText = div.innerHTML.trim();
					 //const pattern = new RegExp(Object.values(tamilToEnglish).join("|"), "gi");

					// Check if the div contains an image
					const isImage = div.querySelector("img") !== null;

					if (!isImage) {
						// Translate non-image div content
						const pattern = /(?<=>)[^<]*(?=<)/g; // Matches text between ">" and "<"
						div.innerHTML = tamilText.replace(pattern, (match) => {
							for (const key in tamilToEnglish) {
								if (tamilToEnglish[key] === match) {
									return key;
								}
							}
							return match;
						});
					}
				});
			})
			.catch(error => {
				console.error('Error loading translation mapping:', error);
			});
	}

	
	function transliterateTamilToEnglish() {
		let tamilToEnglish;

		// Load the JSON file (example using fetch)
		fetch('tm_en.json')
			.then(response => response.json())
			.then(mappingObject => {
				// Access the mapping details
				tamilToEnglish = mappingObject; // Assuming the entire object is the mapping

				// Now that the data is available, proceed with the rest of your logic
				const divs = document.querySelectorAll("div");

				divs.forEach((div) => {
					const tamilText = div.innerHTML.trim();

					// Check if the div contains an image
					const isImage = div.querySelector("img") !== null;

					if (!isImage) {
						// Translate non-image div content
						const pattern = new RegExp(Object.keys(tamilToEnglish).join("|"), "gi");
						div.innerHTML = tamilText.replace(pattern, (match) => tamilToEnglish[match] || match);
					}
				});
			})
			.catch(error => {
				console.error('Error loading translation mapping:', error);
			});
	}
	
	function updatePanchangData(in_datetime){
		//const t = new Date('<?php echo $chart_date." ".$chart_time; ?>');
		const t = in_datetime;
		
		newdate = new Date(t.getFullYear(),t.getMonth(),t.getDate(),t.getHours(),t.getMinutes()); 
		
		//newdate = changeTimezone(newdate,timezone);
		//alert('updatePanchangData: in_datetime='+in_datetime+' newdate='+newdate+' timezone='+timezone);
	
		panchang.calculate(newdate, function() {
			const nak = panchang.Nakshatra;

			// Save for button use
			currentNakshatraName = nak.name;
			currentNakshatraStart = nak.start;
			currentNakshatraEnd = nak.end;
			//document.writeln('<div class="divTableRow">');
			//	document.writeln('<div class="divTablePanchangMedium" style="width:80px">'+formatDate(newdate)+'</div>');
			//	document.writeln('<div class="divTablePanchangMedium" style="width:50px">'+panchang.Day.name+'</div>');
			//	document.writeln('<div class="divTablePanchangMedium" style="width:160px">'+panchang.Nakshatra.name+" "+formatDateTime(panchang.Nakshatra.end)+' வரை'+displayNextNak(newdate,panchang.Nakshatra)+'</div>');
			//	document.writeln('<div class="divTablePanchangMedium" style="width:160px">'+panchang.Tithi.name+' '+formatDateTime(panchang.Tithi.end)+' வரை'+displayNextThithi(newdate,panchang.Tithi)+'</div>');
			//	document.writeln('<div class="divTablePanchangMedium" style="width:160px">'+panchang.Karna.name+' '+formatDateTime(panchang.Karna.start)+" முதல் "+formatDateTime(panchang.Karna.end)+' வரை'+displayNextKar(newdate,panchang.Karna)+'</div>');
			//	document.writeln('<div class="divTablePanchangMedium" style="width:160px">'+panchang.Yoga.name+' '+formatDateTime(panchang.Yoga.start)+" முதல் "+formatDateTime(panchang.Yoga.end)+' வரை'+displayNextYoga(newdate,panchang.Yoga)+'</div>');
			//document.writeln('</div>');

			//alert(formatDateTime(changeTimezone(panchang.Yoga.start,timezone)));
			
			document.getElementById('thithi').innerHTML = translateDynamic(panchang.Tithi.name)+'<BR><div class="divSmall">'+formatDateTime(panchang.Tithi.start)+' '+mapIfEnglish('முதல்')+'<BR>'+formatDateTime(panchang.Tithi.end)+' '+mapIfEnglish('வரை')+'</div>';
			document.getElementById('nak').innerHTML = translateDynamic(panchang.Nakshatra.name)+document.getElementById('nak').innerHTML+'<BR><div class="divSmall">'+formatDateTime(panchang.Nakshatra.start)+' '+mapIfEnglish('முதல்')+'<BR>'+formatDateTime(panchang.Nakshatra.end)+' '+mapIfEnglish('வரை')+'</div>';
			document.getElementById('yogam').innerHTML = translateDynamic(panchang.Yoga.name)+'<BR><div class="divSmall">'+formatDateTime(panchang.Yoga.start)+' '+mapIfEnglish('முதல்')+'<BR>'+formatDateTime(panchang.Yoga.end)+' '+mapIfEnglish('வரை')+'</div>';
			document.getElementById('karanam').innerHTML = translateDynamic(panchang.Karna.name)+' ('+translateDynamic(getKaranaPlanet(panchang.Karna.name))+')'+'<BR><div class="divSmall">'+formatDateTime(panchang.Karna.start)+' '+mapIfEnglish('முதல்')+'<BR>'+formatDateTime(panchang.Karna.end)+' '+mapIfEnglish('வரை')+'</div>';
		});
	}

	
	function getKaranaPlanet(karan) {
		const karanaPlanetArray = {
			"பவ": "செவ்வாய்",
			"பாலவ": "ராகு",
			"கௌலவ": "சனி",
			"தைதுலை": "சுக்ரன்",
			"கரசை": "சந்திரன்",
			"வணிசை": "சூரியன்",
			"பத்தரை": "கேது",
			"சகுனி": "சனி",
			"சதுஷ்பாத": "குரு",
			"நாகவ": "ராகு",
			"கிம்ஸ்துக்கினம்": "புதன்"
		};

		return karanaPlanetArray[karan];
	}

	
	function showChart() {
		// Hide all charts first
		const charts = document.querySelectorAll('.varga-chart');
		charts.forEach(chart => chart.style.display = 'none');

		// Get selected value
		const dropdown = document.getElementById('vargaDropdown');
		const selectedChart = dropdown.value;
		const selectedOption = dropdown.options[dropdown.selectedIndex];
		const description = document.getElementById('vargaDescription');
		if (description) {
			const detail = selectedOption ? selectedOption.getAttribute('data-description') || '' : '';
			description.textContent = detail ? '(' + detail + ')' : '';
		}

		// Show the selected chart
		if (selectedChart) {
			document.getElementById(selectedChart).style.display = 'block';
		}
		
	}
	
	function showAshtaChart() {
		// Hide all charts first
		const charts = document.querySelectorAll('.ashtavarga-chart');
		charts.forEach(chart => chart.style.display = 'none');

		// Get selected value
		const selectedChart = document.getElementById('ashtaDropdown').value;

		// Show the selected chart
		if (selectedChart) {
			document.getElementById(selectedChart).style.display = 'block';
		}
		
	}
 
    // Execute the transliteration function once the page is loaded
    //window.addEventListener('load', transliterateTamilToEnglish);
	
	function openTab(tabId) {
	  var i, tabContent, tabButtons;
	  
	  // Hide all tab contents
	  tabContent = document.getElementsByClassName("tabContent");
	  for (i = 0; i < tabContent.length; i++) {
		tabContent[i].style.display = "none";
	  }
	  
	  // Remove 'active' class from all buttons
	  tabButtons = document.getElementsByClassName("tabButton");
	  for (i = 0; i < tabButtons.length; i++) {
		tabButtons[i].classList.remove("active");
	  }
	  
	  // Show selected tab and highlight the button
	  document.getElementById(tabId).style.display = "block";
	  
	  if(tabId=='chartTab'){
		  document.getElementById('detailsTab').style.display = "block";
	  }
	  
	  event.currentTarget.classList.add("active");
	}
	
	var birthChartTransitToggle = null;
	var birthChartTransitControl = null;
	var birthChartMainChart = null;
	var birthChartTransitOverlayOnLoad = false;
	var activeBirthChartView = DEFAULT_TAB;
	var birthChartDisclosureStateBeforePdf = null;
	var activeBirthChartSection = 'summary/panchang';

	function getBirthChartSections(includeExternal) {
		var sections = (birthChartSectionGroups || []).reduce(function(allSections, group) {
			return allSections.concat((group.sections || []).map(function(section) {
				return {
					id: section.id,
					label: section.label,
					contentKey: section.contentKey,
					groupId: group.id,
					groupLabel: group.label,
					routeKey: group.id + '/' + section.id,
					panelKey: group.id + '-' + section.id
				};
			}));
		}, []);
		return includeExternal
			? sections
			: sections.filter(function(section) { return section.contentKey !== 'remedies-notes'; });
	}

	function getBirthChartSection(sectionKey) {
		var normalizedKey = String(sectionKey || '').trim().replace(/^#/, '').replace(/^\/+/, '');
		if (normalizedKey.toLowerCase() === 'transit/positions') {
			birthChartTransitOverlayOnLoad = true;
		}
		var allSections = getBirthChartSections(true);
		var directSection = allSections.find(function(section) {
			return section.routeKey === normalizedKey;
		});
		if (directSection) return directSection;

		var legacyRoutes = {
			summary: 'summary/panchang',
			chart: 'charts/rasi',
			time: 'dasha/current',
			'birth-details': 'summary/birth',
			birthdetails: 'summary/birth',
			basic: 'summary/birth',
			panchang: 'planets/panchang',
			predict: 'dasha/all',
			charts: 'charts/rasi',
			horoscope: 'charts/rasi',
			'birth-chart': 'charts/rasi',
			'planet-sara': 'planets/positions',
			'planet-essence': 'planets/positions',
			'thithi-yogam': 'planets/panchang',
			vainasika: 'planets/vainasikam',
			'dasha-bhukti': 'dasha/all',
			dasa: 'dasha/all',
			gochara: 'transit/positions',
			transit: 'transit/positions',
			varga: 'charts/varga',
			ashtakavarga: 'charts/ashtaka',
			ashtavarga: 'charts/ashtaka',
			kp: 'planets/kp',
			'kp-details': 'planets/kp',
			notes: 'remedies/notes',
			remedies: 'remedies/list'
		};
		legacyRoutes['transit/chart'] = 'charts/rasi';
		var oldRoute = legacyRoutes[normalizedKey.toLowerCase()];
		if (normalizedKey.toLowerCase() === 'transit/chart') {
			birthChartTransitOverlayOnLoad = true;
		}
		if (oldRoute) {
			return allSections.find(function(section) {
				return section.routeKey === oldRoute;
			}) || null;
		}

		var pathParts = normalizedKey.split('/');
		if (pathParts.length > 1) {
			var legacySection = legacyRoutes[pathParts[pathParts.length - 1].toLowerCase()];
			if (legacySection) {
				return allSections.find(function(section) {
					return section.routeKey === legacySection;
				}) || null;
			}
		}

		return allSections.find(function(section) {
			return section.id === normalizedKey;
		}) || null;
	}

	function getBirthChartViewForSection(section) {
		if (!section) return DEFAULT_TAB;
		if (section.groupId === 'charts' || section.groupId === 'planets') return 'chart';
		if (section.groupId === 'dasha' || section.groupId === 'transit') return 'time';
		if (section.groupId === 'remedies') return 'remedies';
		return 'summary';
	}

	function normalizeBirthChartSectionId(sectionKey) {
		var section = getBirthChartSection(sectionKey);
		return section ? section.routeKey : '';
	}

	function updateBirthChartNavigation(section) {
		if (!section) return;
		activeBirthChartSection = section.routeKey;
		activeBirthChartView = getBirthChartViewForSection(section);
		document.querySelectorAll('.bc-view-tab').forEach(function(button) {
			var isActive = button.dataset.view === activeBirthChartView;
			button.setAttribute('aria-selected', isActive ? 'true' : 'false');
			button.tabIndex = isActive ? 0 : -1;
			if (isActive) {
				var viewport = button.closest('.bc-view-viewport');
				if (viewport) {
					var tabBounds = button.getBoundingClientRect();
					var viewportBounds = viewport.getBoundingClientRect();
					if (tabBounds.left < viewportBounds.left) {
						viewport.scrollLeft -= viewportBounds.left - tabBounds.left;
					} else if (tabBounds.right > viewportBounds.right) {
						viewport.scrollLeft += tabBounds.right - viewportBounds.right;
					}
				}
			}
		});
		document.querySelectorAll('.bc-view-panel').forEach(function(panel) {
			panel.hidden = panel.dataset.view !== activeBirthChartView;
		});
	}

	function writeBirthChartSectionUrl(section, replace, viewAlias) {
		var hash = viewAlias ? '#' + viewAlias : '#/' + section.routeKey;
		var url = window.location.pathname + window.location.search + hash;
		var method = replace ? 'replaceState' : 'pushState';
		window.history[method]({birthChartSection: true, section: section.routeKey}, '', url);
	}

	function getDefaultBirthChartSection() {
		return getBirthChartSection('summary/panchang');
	}

	function getInitialBirthChartSection() {
		var section = window.location.hash
			? getBirthChartSection(window.location.hash)
			: null;
		section = section || getDefaultBirthChartSection();
		return section;
	}

	function handleBirthChartTabKeydown(event, tabList) {
		var currentTab = event.target.closest('[role="tab"]');
		if (!currentTab) return;
		var tabs = Array.from(tabList.querySelectorAll('[role="tab"]'));
		var currentIndex = tabs.indexOf(currentTab);
		var nextIndex = currentIndex;
		if (event.key === 'ArrowRight') nextIndex = (currentIndex + 1) % tabs.length;
		else if (event.key === 'ArrowLeft') nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
		else if (event.key === 'Home') nextIndex = 0;
		else if (event.key === 'End') nextIndex = tabs.length - 1;
		else if (event.key === 'Enter' || event.key === ' ') {
			event.preventDefault();
			currentTab.click();
			return;
		} else return;

		event.preventDefault();
		tabs.forEach(function(tab, index) {
			tab.tabIndex = index === nextIndex ? 0 : -1;
		});
		tabs[nextIndex].focus();
	}

	function setupBirthChartNavigation() {
		var viewTabs = document.getElementById('bcViewTabs');
		if (!viewTabs) return;
		viewTabs.setAttribute('aria-label', birthChartViewTablistLabel);
		viewTabs.addEventListener('click', function(event) {
			var button = event.target.closest('[data-view]');
			if (button) activateBirthChartView(button.dataset.view, true);
		});
		viewTabs.addEventListener('keydown', function(event) {
			handleBirthChartTabKeydown(event, viewTabs);
		});
		updateBirthChartNavigation(getDefaultBirthChartSection());

		function syncSectionFromLocation() {
			var requestedRoute = window.location.hash;
			var section = getBirthChartSection(requestedRoute) || getDefaultBirthChartSection();
			showBirthReportSection(requestedRoute || section.routeKey, false, false);
		}
		window.addEventListener('popstate', syncSectionFromLocation);
		window.addEventListener('hashchange', syncSectionFromLocation);
		document.addEventListener('keydown', function(event) {
			if (event.key !== 'Escape' || activeBirthChartSection !== 'remedies/list' || activeParigaaramDetail) return;
			event.preventDefault();
			hideAllParigaaramDiv();
		});
	}

	function activateBirthChartView(viewId, pushHistory) {
		var routeByView = {
			summary: 'summary/panchang',
			chart: 'charts/rasi',
			time: 'dasha/current',
			remedies: 'remedies/list'
		};
		var section = getBirthChartSection(routeByView[viewId]);
		if (!section) {
			console.error('Birth chart view could not be selected:', viewId);
			return;
		}
		setBirthReportSection(section, false, false);
		var report = document.querySelector('.column-body');
		if (report) {
			var behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
			report.scrollTo({top: 0, behavior: behavior});
		}
		if (pushHistory && window.location.hash !== '#' + viewId) {
			writeBirthChartSectionUrl(section, false, viewId);
		}
	}

	function showAllContent() {
		if (!birthChartDisclosureStateBeforePdf) {
			birthChartDisclosureStateBeforePdf = Array.from(
				document.querySelectorAll('.bc-advanced-details')
			).map(function(disclosure) {
				return {element: disclosure, open: disclosure.open};
			});
		}
		document.querySelectorAll('.bc-view-panel').forEach(function(panel) {
			panel.hidden = false;
		});
		document.querySelectorAll('.bc-advanced-details').forEach(function(disclosure) {
			disclosure.open = true;
		});
		document.querySelectorAll('.birth-report-panel').forEach(function(panel) {
			panel.hidden = false;
		});
		  // Get all elements with the class "tabContent" and make them visible
		  var tabContent = document.getElementsByClassName("tabContent");
		  for (var i = 0; i < tabContent.length; i++) {
			tabContent[i].style.display = "block";
		  }

		  // Hide the entire tabs container if it exists
		  var tabsContainer = document.getElementById("tabsContainer"); // Assuming your tab buttons are in a div with id="tabsContainer"
		  if (tabsContainer) { // Check if the element exists before trying to hide it
			tabsContainer.style.display = "none";
		  }

		  // Although the container is hidden, it's good practice to clear active classes
		  // from buttons in case you re-enable them later or have other scripts
		  var tabButtons = document.getElementsByClassName("tabButton");
		  for (var i = 0; i < tabButtons.length; i++) {
			tabButtons[i].classList.remove("active");
		  }
		}

	function restoreBirthChartContentAfterPdf(sectionKey) {
		showBirthReportSection(sectionKey, false, false);
		if (!birthChartDisclosureStateBeforePdf) return;
		birthChartDisclosureStateBeforePdf.forEach(function(state) {
			if (document.contains(state.element)) state.element.open = state.open;
		});
		birthChartDisclosureStateBeforePdf = null;
	}
	
	document.addEventListener('DOMContentLoaded', function() {
		setupDasaAccordion();
		setupDasaBrowser();
		setupTransitDateRange(false);
		setupBirthReportSections();
		setupTransitLiveUpdates();
	  });

	function setDasaAccordionExpanded(isExpanded) {
		var panel = document.getElementById('dasaAccordionContent');
		if (!panel) return;

		panel.hidden = !isExpanded;
		var controls = [
			document.getElementById('dasaAccordionToggle'),
			document.getElementById('dasa')
		];
		controls.forEach(function(control) {
			if (control) control.setAttribute('aria-expanded', String(isExpanded));
		});
	}

	function makePeriodRowsAccessible(container) {
		if (!container) return;

		container.querySelectorAll('.divTableRow[onclick]').forEach(function(row) {
			if (row.dataset.keyboardReady === 'true') return;
			row.dataset.keyboardReady = 'true';
			row.setAttribute('role', 'button');
			row.setAttribute('tabindex', '0');
			var label = Array.from(row.children)
				.map(function(cell) { return cell.innerText.trim(); })
				.filter(Boolean)
				.join(', ');
			if (label) row.setAttribute('aria-label', label);
			row.addEventListener('keydown', function(event) {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					row.click();
				}
			});
		});
	}

	function setupDasaAccordion() {
		var dasaTable = document.getElementById('DasaMatable');
		var bukthiTable = document.getElementById('BukthiMatable');
		if (!dasaTable || !bukthiTable || document.getElementById('dasaAccordion')) return;

		var dasaWrapper = dasaTable.parentElement;
		var bukthiWrapper = bukthiTable.parentElement;
		if (!dasaWrapper || !bukthiWrapper || !dasaWrapper.parentNode) return;

		var accordionCopy = {
			title: <?php echo json_encode(__('btn_dasa_bukthi')); ?>,
			hint: <?php echo json_encode(__('dasa_drilldown_hint')); ?>,
			levels: <?php echo json_encode(array(__('menu_dasa'), __('antar'), __('sookshma'), __('prana'))); ?>
		};
		var accordion = document.createElement('section');
		accordion.className = 'dasa-accordion';
		accordion.id = 'dasaAccordion';

		var toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'dasa-accordion-toggle';
		toggle.id = 'dasaAccordionToggle';
		toggle.setAttribute('aria-expanded', 'false');
		toggle.setAttribute('aria-controls', 'dasaAccordionContent');
		toggle.textContent = accordionCopy.title;

		var levels = document.createElement('ol');
		levels.className = 'dasa-accordion-levels';
		accordionCopy.levels.forEach(function(label) {
			var item = document.createElement('li');
			item.textContent = label;
			levels.appendChild(item);
		});

		var panel = document.createElement('div');
		panel.className = 'dasa-accordion-content';
		panel.id = 'dasaAccordionContent';
		panel.hidden = true;

		var hint = document.createElement('p');
		hint.className = 'dasa-accordion-hint';
		hint.textContent = accordionCopy.hint;
		panel.appendChild(hint);

		dasaWrapper.parentNode.insertBefore(accordion, dasaWrapper);
		accordion.appendChild(toggle);
		accordion.appendChild(levels);
		accordion.appendChild(panel);
		panel.appendChild(dasaWrapper);
		if (bukthiWrapper !== dasaWrapper) panel.appendChild(bukthiWrapper);

		toggle.addEventListener('click', showDasaTable);
		makePeriodRowsAccessible(bukthiTable);
		setDasaAccordionExpanded(false);
	}

	function setupDasaBrowser() {
		var accordion = document.getElementById('dasaAccordion');
		var dasaTable = document.getElementById('DasaMatable');
		var bukthiTable = document.getElementById('BukthiMatable');
		if (!accordion || !dasaTable || !bukthiTable || accordion.dataset.browserReady === 'true') return;

		var dasaWrapper = dasaTable.parentElement;
		var bukthiWrapper = bukthiTable.parentElement;
		var oldPanel = document.getElementById('dasaAccordionContent');
		if (!dasaWrapper || !bukthiWrapper) return;

		accordion.className = 'dasa-browser';
		accordion.dataset.browserReady = 'true';
		var oldToggle = document.getElementById('dasaAccordionToggle');
		var oldLevels = accordion.querySelector('.dasa-accordion-levels');
		if (oldToggle) oldToggle.remove();
		if (oldLevels) oldLevels.remove();
		if (oldPanel) oldPanel.remove();

		var copy = {
			hint: <?php echo json_encode(__('dasa_choose_hint')); ?>,
			label: <?php echo json_encode(__('dasa_choose_period')); ?>,
			current: <?php echo json_encode(__('dasa_current_suffix')); ?>
		};

		var controls = document.createElement('div');
		controls.className = 'dasa-browser-controls';
		var label = document.createElement('label');
		label.className = 'dasa-browser-label';
		label.htmlFor = 'dasaPeriodSelect';
		label.textContent = copy.label;
		var select = document.createElement('select');
		select.id = 'dasaPeriodSelect';
		select.className = 'dasa-browser-select';
		select.setAttribute('aria-label', copy.label);
		controls.appendChild(label);
		controls.appendChild(select);

		var hint = document.createElement('p');
		hint.className = 'dasa-browser-hint';
		hint.textContent = copy.hint;

		var rows = Array.from(bukthiTable.children).filter(function(row) {
			return row.classList.contains('divTableRow');
		});
		var groups = [];
		rows.forEach(function(row, rowIndex) {
			var cells = Array.from(row.children);
			var isDasaRow = cells[0] && cells[0].classList.contains('divDasaHeading') &&
				cells[1] && cells[1].classList.contains('divDasa');
			var isBukthiRow = cells[0] && cells[0].classList.contains('divBukthiHeading');

			if (isDasaRow) {
				groups.push({heading: row, rows: []});
			} else if (isBukthiRow && groups.length) {
				groups[groups.length - 1].rows.push(row);
			} else if (rowIndex > 0) {
				row.hidden = true;
			}
		});

		if (!groups.length) {
			console.error('Birth chart Dasa rows could not be grouped.');
			return;
		}

		groups.forEach(function(group, index) {
			var cells = Array.from(group.heading.children);
			group.name = cells[0].innerText.trim();
			group.label = [group.name, cells[1].innerText.trim(), cells[2].innerText.trim()]
				.filter(Boolean)
				.join(' — ');
			var option = document.createElement('option');
			option.value = String(index);
			option.textContent = group.label;
			select.appendChild(option);
		});

		function selectDasaPeriod(index) {
			var activeGroup = groups[index];
			if (!activeGroup) return;
			groups.forEach(function(group) {
				group.heading.hidden = group !== activeGroup;
				group.rows.forEach(function(row) {
					row.hidden = group !== activeGroup;
				});
			});
			select.value = String(index);
		}

		var currentDasaGroup = groups.findIndex(function(group) {
			return group.rows.some(function(row) {
				return row.querySelector('.divCurrentBukthi');
			});
		});
		var currentGroup = currentDasaGroup;
		if (currentGroup < 0) {
			currentGroup = groups.findIndex(function(group) {
				return group.rows.some(function(row) {
					return row.querySelector('.divBirthBukthi');
				});
			});
		}
		if (currentGroup < 0) currentGroup = 0;
		if (currentDasaGroup >= 0) {
			select.options[currentDasaGroup].textContent += ' ' + copy.current;
		}
		select.addEventListener('change', function() {
			selectDasaPeriod(Number(select.value));
		});

		dasaTable.style.display = 'none';
		dasaWrapper.hidden = true;
		accordion.appendChild(controls);
		accordion.appendChild(hint);
		accordion.appendChild(dasaWrapper);
		if (bukthiWrapper !== accordion) accordion.appendChild(bukthiWrapper);
		bukthiTable.classList.add('birth-report-data-table', 'dasa-period-table');
		selectDasaPeriod(currentGroup);
		makePeriodRowsAccessible(bukthiTable);
	}

	function getReportCenter(id) {
		var element = document.getElementById(id);
		return element ? (element.closest('center') || element) : null;
	}

	function getBirthSummaryTables() {
		var tableByCategory = {};
		['birth', 'panchang', 'special', 'dosha', 'dashaCurrent', 'planetPositions'].forEach(function(category) {
			var table = document.createElement('div');
			table.className = 'divTable blueTable birth-summary-table';
			table.dataset.summaryCategory = category;
			tableByCategory[category] = table;
		});

		var currentPeriodLink = null;
		var source = document.getElementById('birthDetail');
		var labels = birthChartSummaryRowGroups || {};
		var categoryByLabel = {};
		function normalizeSummaryLabel(label) {
			return String(label || '')
				.replace(/<br\s*\/?>/gi, ' ')
				.replace(/<[^>]*>/g, ' ')
				.replace(/\s*\(\s*/g, ' (')
				.replace(/\s*\)/g, ')')
				.replace(/\s+/g, ' ')
				.trim();
		}
		Object.keys(labels).forEach(function(category) {
			(labels[category] || []).forEach(function(label) {
				categoryByLabel[normalizeSummaryLabel(label)] = category;
			});
		});
		var remedyKeyByLabel = {};
		Object.keys(birthChartRemedyRowLabels || {}).forEach(function(issueKey) {
			(birthChartRemedyRowLabels[issueKey] || []).forEach(function(label) {
				remedyKeyByLabel[normalizeSummaryLabel(label)] = issueKey;
			});
		});

		if (source) {
			Array.from(source.children).filter(function(child) {
				return child.classList.contains('divTableRow');
			}).forEach(function(row) {
				var heading = row.querySelector('.divPanchangHeading, .divPanchangHeadingRed');
				if (!heading) return;
				var label = normalizeSummaryLabel(heading.textContent);
				var category = categoryByLabel[label];
				if (!category) {
					console.warn('Birth chart summary row has no category:', label);
					category = 'birth';
				}

				var value = row.querySelector('.divPanchang');
				if (value) {
					if ((value.getAttribute('onclick') || '').indexOf('showDetailsDiv') !== -1) {
						value.removeAttribute('onclick');
						value.style.removeProperty('color');
						value.style.removeProperty('cursor');
					}
				}

				if (category === 'dashaCurrent') {
					if (label === birthChartCurrentDashaLabel && value) {
						var currentPeriod = value.textContent.trim()
							.replace(/\s*\d{1,2}-\d{1,2}-\d{4}.*$/i, '')
							.trim();
						currentPeriodLink = document.createElement('button');
						currentPeriodLink.type = 'button';
						currentPeriodLink.className = 'birth-chart-current-period';
						currentPeriodLink.textContent = birthChartCurrentPeriodTemplate.replace('%s', currentPeriod);
						currentPeriodLink.addEventListener('click', function() {
							window.nav.toDashaCurrent();
						});
					}
					tableByCategory.dashaCurrent.appendChild(row);
					return;
				}

				var issueKey = remedyKeyByLabel[label];
				if (issueKey && value) {
					var remedyLink = document.createElement('a');
					remedyLink.className = 'birth-chart-remedy-link';
					remedyLink.href = '#/remedies/list';
					remedyLink.textContent = birthChartSeeRemedyLabel;
					remedyLink.addEventListener('click', function(event) {
						event.preventDefault();
						window.nav.toRemedy(issueKey);
					});
					value.appendChild(document.createTextNode(' '));
					value.appendChild(remedyLink);
				}
				tableByCategory[category].appendChild(row);
			});
			source.querySelectorAll(
				'.thithiDetailsDiv, .nakDetailsDiv, .karanaDetailsDiv, .yogiDetailsDiv, ' +
				'.ayogiDetailsDiv, .mudakkuDetailsDiv, .kuberaDetailsDiv, .rasiDetailsDiv, ' +
				'.destinyPointDetailsDiv, .athrishtaPointDetailsDiv, .dhurathrishtaPointDetailsDiv, .sugaPointDetailsDiv'
			).forEach(function(detail) {
				detail.remove();
			});
		}

		var currentPeriodPanel = document.createElement('div');
		currentPeriodPanel.className = 'birth-dasha-current-content';
		currentPeriodPanel.appendChild(tableByCategory.dashaCurrent);
		var birthInfo = document.getElementById('birth_info');
		return {
			birth: [tableByCategory.birth, currentPeriodLink, birthInfo],
			panchang: [tableByCategory.panchang],
			special: [tableByCategory.special],
			dosha: [tableByCategory.dosha],
			dashaCurrent: [currentPeriodPanel],
			planetPositions: [tableByCategory.planetPositions]
		};
	}

	function setBirthChartTransitOverlayEnabled(enabled) {
		if (!birthChartTransitToggle || !birthChartTransitControl || !birthChartMainChart) return;
		var isEnabled = Boolean(enabled);
		birthChartTransitToggle.setAttribute('aria-pressed', String(isEnabled));
		birthChartTransitToggle.textContent = isEnabled
			? birthChartHideTransitLabel
			: birthChartShowTransitLabel;
		birthChartTransitControl.hidden = !isEnabled;
		birthChartMainChart.classList.toggle('transit-overlay-hidden', !isEnabled);
		birthChartMainChart.querySelectorAll('[data-transit-sign]').forEach(function(cell) {
			if (isEnabled) cell.removeAttribute('aria-hidden');
			else cell.setAttribute('aria-hidden', 'true');
		});
		if (isEnabled && transitPositionUpdater) transitPositionUpdater(true);
	}

	function splitPlanetStarTable(sourceTable) {
		if (!sourceTable) return null;
		var starTable = sourceTable.cloneNode(true);
		starTable.id = 'planetStarDetailsTable';
		var keepPositionColumns = [0, 1, 2, 3, 4, 7];
		var keepStarColumns = [0, 5, 6];
		var rows = Array.from(sourceTable.children).filter(function(row) {
			return row.classList.contains('divTableRow');
		});
		var starRows = Array.from(starTable.children).filter(function(row) {
			return row.classList.contains('divTableRow');
		});
		rows.forEach(function(row) {
			Array.from(row.children).forEach(function(cell, index) {
				if (keepPositionColumns.indexOf(index) === -1) cell.remove();
			});
		});
		starRows.forEach(function(row) {
			Array.from(row.children).forEach(function(cell, index) {
				if (keepStarColumns.indexOf(index) === -1) cell.remove();
			});
		});
		return starTable;
	}

	function setupBirthReportSections() {
		var report = document.querySelector('.column-body');
		if (!report || !birthChartSectionGroups || document.getElementById('birthReportPanels')) return;

		var detailsTab = document.getElementById('detailsTab');
		if (detailsTab) {
			detailsTab.hidden = true;
			detailsTab.setAttribute('aria-hidden', 'true');
		}
		var chart = document.getElementById('chart');
		var bhavaChart = document.getElementById('bhava_chart');
		var bhavaChartCenter = getReportCenter('bhava_chart');
		var bhavaChangeNote = bhavaChartCenter && bhavaChartCenter.nextElementSibling;
		var bhavaChartNodes = [bhavaChartCenter];
		if (bhavaChangeNote && bhavaChangeNote.tagName.toLowerCase() === 'center') {
			bhavaChartNodes.push(bhavaChangeNote);
		}
		var transitDateControl = document.getElementById('transitDateControl');
		var chartTitle = transitDateControl && transitDateControl.previousElementSibling;
		if (bhavaChart) {
			bhavaChart.querySelectorAll('[data-transit-sign]').forEach(function(cell) {
				cell.replaceChildren();
				cell.setAttribute('aria-hidden', 'true');
			});
		}
		var notes = document.getElementById('notes');
		var birthSummary = getBirthSummaryTables();
		var currentPeriodLink = birthSummary.birth[1];
		var birthDetailsNodes = birthSummary.birth.filter(function(node) {
			return node && node !== currentPeriodLink;
		});
		var planetTable = document.getElementById('starlordBodyMutable');
		var planetStars = splitPlanetStarTable(planetTable);
		if (planetStars) {
			var planetStarsWrapper = document.createElement('center');
			planetStarsWrapper.appendChild(planetStars);
		}
		var showTransitButton = document.createElement('button');
		showTransitButton.type = 'button';
		showTransitButton.className = 'birth-chart-show-transit hide-in-pdf';
		showTransitButton.id = 'birthChartTransitToggle';
		showTransitButton.setAttribute('aria-pressed', 'false');
		showTransitButton.setAttribute('aria-controls', 'transitDateControl chart');
		showTransitButton.style.gridColumn = '1 / -1';
		showTransitButton.textContent = birthChartShowTransitLabel;
		showTransitButton.addEventListener('click', function() {
			setBirthChartTransitOverlayEnabled(showTransitButton.getAttribute('aria-pressed') !== 'true');
		});
		birthChartTransitToggle = showTransitButton;
		birthChartTransitControl = transitDateControl;
		birthChartMainChart = chart;
		if (transitDateControl) transitDateControl.hidden = true;
		if (chart) {
			chart.classList.add('transit-overlay-hidden');
			chart.querySelectorAll('[data-transit-sign]').forEach(function(cell) {
				cell.setAttribute('aria-hidden', 'true');
			});
		}
		var miniChart = chart ? chart.cloneNode(true) : null;
		if (miniChart) {
			miniChart.removeAttribute('id');
			miniChart.querySelectorAll('[id]').forEach(function(element) {
				element.removeAttribute('id');
			});
			miniChart.querySelectorAll('[data-transit-sign]').forEach(function(cell) {
				cell.replaceChildren();
				cell.setAttribute('aria-hidden', 'true');
			});
			miniChart.classList.add('birth-report-chart');
			miniChart.setAttribute('aria-hidden', 'true');
		}
		var rendererByKey = {
			'summary-birth': {nodes: birthDetailsNodes},
			'summary-panchang': {nodes: birthSummary.panchang},
			'summary-special': {nodes: birthSummary.special},
			'summary-dosha': {nodes: birthSummary.dosha},
			'chart-rasi': {nodes: [showTransitButton, transitDateControl, chart]},
			'chart-navamsa': {nodes: [document.getElementById('d9_chart')]},
			'chart-bhava': {nodes: bhavaChartNodes},
			'chart-varga': {nodes: [document.getElementById('vargaDropdown'), document.getElementById('vargaDescription')].concat(Array.from(document.querySelectorAll('.varga-chart')))},
			'chart-ashtaka': {nodes: [document.getElementById('ashtaDropdown')].concat(Array.from(document.querySelectorAll('.ashtavarga-chart')))},
			'chart-nadi': {nodes: [document.querySelector('.divBNN')]},
			'planet-positions': {nodes: [getReportCenter('starlordHeadMutable'), getReportCenter('starlordBodyMutable'), birthSummary.planetPositions[0]]},
			'planet-stars': {nodes: [planetStarsWrapper || null]},
			'planet-panchang': {nodes: [getReportCenter('thithiYogamKaranamHeadMutable'), getReportCenter('thithiYogamKaranamBodyMutable')]},
			'planet-vainasikam': {nodes: [getReportCenter('abhijitHeadMutable'), getReportCenter('abhijitBodyMutable')]},
			'planet-kp': {nodes: [getReportCenter('kpHeadMutable'), getReportCenter('kpBodyMutable')]},
			'dasha-current': {nodes: birthSummary.dashaCurrent},
			'dasha-all': {nodes: [document.getElementById('dasaAccordion')]},
			'transit-positions': {nodes: [getReportCenter('starlordHeadMutable_transit'), getReportCenter('starlordBodyMutable_transit')]},
			'remedies-list': {nodes: [document.getElementById('allParigaaramDiv')]},
			'remedies-notes': {nodes: [notes ? notes.closest('center') : null]}
		};
		var allSections = getBirthChartSections(true);

		var oldTabs = document.getElementById('tabsContainer');
		if (oldTabs) oldTabs.remove();
		var legacyControls = document.getElementById('buttons_inner');
		if (legacyControls && legacyControls.parentElement) legacyControls.parentElement.hidden = true;

		var panels = document.createElement('div');
		panels.className = 'birth-report-panels';
		panels.id = 'birthReportPanels';
		var sectionPanels = {};
		allSections.forEach(function(section) {
			var definition = rendererByKey[section.contentKey];
			if (!definition) {
				console.error('Birth chart section configuration has no renderer:', section.contentKey);
				return;
			}
			var nodes = definition.nodes.filter(function(node, index, list) {
				return node && list.indexOf(node) === index;
			});

			var panel = document.createElement('section');
			panel.className = 'birth-report-panel';
			panel.id = 'birthReportPanel-' + section.panelKey;
			panel.dataset.sectionRoute = section.routeKey;
			panel.setAttribute('role', 'region');
			panel.tabIndex = -1;
			panel.setAttribute('aria-label', section.label);

			var heading = document.createElement('h2');
			heading.className = 'birth-report-panel-title';
			heading.textContent = section.label;
			panel.appendChild(heading);

			var content = document.createElement('div');
			content.className = 'birth-report-panel-content';
			if (section.contentKey.indexOf('chart-') === 0) {
				content.classList.add('birth-chart-stack');
			}
			panel.appendChild(content);
			if (!nodes.length) {
				console.error('Birth chart section content is unavailable:', section.contentKey);
				var unavailable = document.createElement('p');
				unavailable.className = 'birth-report-section-unavailable';
				unavailable.textContent = birthChartSectionUnavailableMessage;
				content.appendChild(unavailable);
			}
			nodes.forEach(function(node) {
				node.hidden = false;
				node.removeAttribute('aria-hidden');
				node.classList.remove('tabContent');
				node.style.removeProperty('display');
				node.querySelectorAll('.divTable').forEach(function(table) {
					table.style.removeProperty('display');
				});
				content.appendChild(node);
			});
			if (section.contentKey === 'remedies-notes') {
				var notesTitle = content.querySelector('#notes > .divTableRow');
				var notesBreak = content.querySelector('#notes > br');
				if (notesTitle) notesTitle.remove();
				if (notesBreak) notesBreak.remove();
			}
			prepareBirthReportTables(panel, section.contentKey);
			sectionPanels[section.routeKey] = panel;
		});

		function createView(viewId) {
			var view = document.createElement('section');
			view.className = 'bc-view-panel';
			view.id = 'birthReportView-' + viewId;
			view.dataset.view = viewId;
			view.setAttribute('role', 'tabpanel');
			view.setAttribute('aria-labelledby', 'bcViewTab-' + viewId);
			view.tabIndex = 0;
			view.hidden = viewId !== DEFAULT_TAB;
			panels.appendChild(view);
			return view;
		}

		function appendSection(view, routeKey) {
			var panel = sectionPanels[routeKey];
			if (!panel) {
				console.error('Birth chart section content is unavailable:', routeKey);
				return;
			}
			panel.hidden = false;
			view.appendChild(panel);
		}

		function appendDetails(view, label, routeKeys) {
			var disclosure = document.createElement('details');
			disclosure.className = 'bc-advanced-details';
			var summary = document.createElement('summary');
			summary.textContent = label;
			disclosure.appendChild(summary);
			routeKeys.forEach(function(routeKey) {
				appendSection(disclosure, routeKey);
			});
			view.appendChild(disclosure);
			return disclosure;
		}

		var summaryView = createView('summary');
		var hero = document.createElement('section');
		hero.className = 'bc-summary-hero';
		var heroCopy = document.createElement('div');
		heroCopy.className = 'bc-summary-copy';
		var heroTitle = document.createElement('h1');
		var birthName = document.getElementById('bcProfileCompact');
		var birthNameText = birthName && birthName.querySelector('strong')
			? birthName.querySelector('strong').textContent.trim()
			: '';
		heroTitle.textContent = birthNameText || birthChartViewLabels.birthTitle;
		var heroCaption = document.createElement('p');
		heroCaption.className = 'bc-summary-caption';
		heroCaption.textContent = birthChartViewLabels.birthTitle;
		heroCopy.appendChild(heroTitle);
		heroCopy.appendChild(heroCaption);

		var facts = document.createElement('div');
		facts.className = 'bc-summary-facts';
		function getSummaryValue(table, label) {
			if (!table) return '';
			var row = Array.from(table.children).find(function(candidate) {
				var heading = candidate.querySelector('.divPanchangHeading, .divPanchangHeadingRed');
				return heading && heading.textContent.replace(/\s+/g, ' ').trim() === label;
			});
			var value = row && row.querySelector('.divPanchang');
			return value ? value.textContent.replace(/\s+/g, ' ').trim() : '';
		}
		[
			{label: birthChartViewLabels.date, value: getSummaryValue(birthSummary.birth[0], birthChartViewLabels.date)},
			{label: birthChartViewLabels.timeLabel, value: getSummaryValue(birthSummary.birth[0], birthChartViewLabels.timeLabel)},
			{label: birthChartViewLabels.place, value: getSummaryValue(birthSummary.birth[0], birthChartViewLabels.place)},
			{label: birthChartViewLabels.lagna, value: getSummaryValue(birthSummary.birth[0], birthChartViewLabels.lagna)},
			{label: birthChartViewLabels.rasiLabel, value: getSummaryValue(birthSummary.birth[0], birthChartViewLabels.rasiLabel)}
		].forEach(function(fact) {
			if (!fact.value) return;
			var item = document.createElement('div');
			item.className = 'bc-summary-fact';
			var label = document.createElement('span');
			label.textContent = fact.label;
			var value = document.createElement('strong');
			value.textContent = fact.value;
			item.appendChild(label);
			item.appendChild(value);
			facts.appendChild(item);
		});
		heroCopy.appendChild(facts);
		if (currentPeriodLink) {
			var period = document.createElement('div');
			period.className = 'bc-summary-period';
			period.appendChild(currentPeriodLink);
			heroCopy.appendChild(period);
		}
		hero.appendChild(heroCopy);
		if (miniChart) {
			var miniChartFrame = document.createElement('div');
			miniChartFrame.className = 'bc-summary-chart-frame birth-chart-square-frame birth-chart-stack';
			miniChartFrame.appendChild(miniChart);
			hero.appendChild(miniChartFrame);
		}
		summaryView.appendChild(hero);
		appendSection(summaryView, 'summary/panchang');
		appendDetails(summaryView, birthChartViewLabels.moreBirth, ['summary/birth']);
		appendDetails(summaryView, birthChartViewLabels.moreSummary, ['summary/special', 'summary/dosha']);

		var chartView = createView('chart');
		appendSection(chartView, 'charts/rasi');
		appendSection(chartView, 'charts/navamsa');
		appendDetails(chartView, birthChartViewLabels.moreCharts, [
			'charts/bhava', 'charts/varga', 'charts/ashtaka', 'charts/nadi'
		]);
		appendDetails(chartView, birthChartViewLabels.planetDetails, [
			'planets/positions', 'planets/stars', 'planets/panchang', 'planets/vainasikam', 'planets/kp'
		]);

		var timeView = createView('time');
		appendSection(timeView, 'dasha/current');
		appendSection(timeView, 'dasha/all');
		appendSection(timeView, 'transit/positions');

		var remediesView = createView('remedies');
		appendSection(remediesView, 'remedies/list');
		var notesParking = document.createElement('div');
		notesParking.hidden = true;
		if (sectionPanels['remedies/notes']) notesParking.appendChild(sectionPanels['remedies/notes']);
		panels.appendChild(notesParking);

		var birthDetails = document.getElementById('birthdetails');
		if (birthDetails) birthDetails.remove();
		var horoscopeDetails = document.getElementById('horoDetailsTab');
		if (horoscopeDetails) horoscopeDetails.remove();
		var oldChartTab = document.getElementById('chartTab');
		if (oldChartTab) oldChartTab.remove();
		if (chartTitle && chartTitle.tagName.toLowerCase() === 'center') chartTitle.remove();

		Array.from(report.children).forEach(function(child) {
			if (child.matches('br, .html2pdf__page-break')) child.remove();
		});
		report.insertBefore(panels, report.firstChild);

		setupBirthChartStack(panels);
		setupBirthChartSwipe(panels);
		setupBirthChartNotesOverlay(panels);
		setupBirthChartNavigation();
		var initialSection = getInitialBirthChartSection();
		showBirthReportSection(initialSection.routeKey, Boolean(window.location.hash), false);
		setBirthChartTransitOverlayEnabled(birthChartTransitOverlayOnLoad);
		sizeBirthReportPanel();
		setupBirthChartCompactHeader(report);
		window.addEventListener('resize', sizeBirthReportPanel);
	}

	function setupBirthChartNotesOverlay(panels) {
		var notesPanel = document.getElementById('birthReportPanel-remedies-notes');
		if (!notesPanel) {
			console.error('Birth chart notes panel could not be found.');
			return;
		}

		var section = getBirthChartSection('remedies/notes');
		var overlay = document.createElement('div');
		overlay.className = 'custom-dialog birth-chart-notes-overlay';
		overlay.hidden = true;
		overlay.setAttribute('role', 'dialog');
		overlay.setAttribute('aria-modal', 'true');
		overlay.setAttribute('aria-labelledby', 'birthChartNotesOverlayTitle');

		var closeButton = document.createElement('button');
		closeButton.type = 'button';
		closeButton.className = 'birth-chart-notes-close';
		closeButton.textContent = '\u00d7';
		var isEnglish = /^en/i.test(document.documentElement.lang || '');
		closeButton.setAttribute('aria-label', isEnglish ? 'Close notes' : 'குறிப்புகளை மூடு');

		var title = notesPanel.querySelector('.birth-report-panel-title');
		if (title) {
			title.id = 'birthChartNotesOverlayTitle';
			notesPanel.insertBefore(closeButton, title);
		} else {
			notesPanel.insertBefore(closeButton, notesPanel.firstChild);
		}
		overlay.appendChild(notesPanel);
		document.body.appendChild(overlay);

		var previousFocus = null;
		function closeNotesOverlay(restoreFocus) {
			if (overlay.hidden) return;
			overlay.hidden = true;
			notesPanel.hidden = true;
			document.body.classList.remove('birth-chart-notes-open');
			if (normalizeBirthChartSectionId(window.location.hash) === 'remedies/notes' && section) {
				var remediesSection = getBirthChartSection('remedies/list');
				if (remediesSection) {
					setBirthReportSection(remediesSection, false, false);
					writeBirthChartSectionUrl(remediesSection, true);
				}
			}
			if (restoreFocus !== false && previousFocus && document.contains(previousFocus)) {
				previousFocus.focus();
			}
		}

		window.openBirthChartNotesOverlay = function() {
			if (!notesPanel || !document.contains(notesPanel)) {
				console.error('Birth chart notes panel is unavailable.');
				return;
			}
			var activePanel = panels.querySelector('.birth-report-panel:not([hidden])');
			if (!activePanel) {
				var defaultSection = getDefaultBirthChartSection();
				if (defaultSection) setBirthReportSection(defaultSection, false, false);
			}
			previousFocus = document.activeElement;
			overlay.hidden = false;
			notesPanel.hidden = false;
			document.body.classList.add('birth-chart-notes-open');
			var editor = notesPanel.querySelector('#notesTxt');
			if (editor) editor.focus();
		};
		window.closeBirthChartNotesOverlay = closeNotesOverlay;

		closeButton.addEventListener('click', function() {
			closeNotesOverlay(true);
		});
		overlay.addEventListener('click', function(event) {
			if (event.target === overlay) closeNotesOverlay(true);
		});
		overlay.addEventListener('keydown', function(event) {
			if (event.key === 'Escape') {
				event.preventDefault();
				closeNotesOverlay(true);
			} else if (event.key === 'Tab') {
				var focusable = Array.from(overlay.querySelectorAll(
					'button:not([disabled]), input:not([disabled]), textarea:not([disabled]), [contenteditable="true"], [tabindex]:not([tabindex="-1"])'
				)).filter(function(element) {
					return !element.hidden && element.getClientRects().length > 0;
				});
				if (!focusable.length) return;
				var first = focusable[0];
				var last = focusable[focusable.length - 1];
				if (event.shiftKey && document.activeElement === first) {
					event.preventDefault();
					last.focus();
				} else if (!event.shiftKey && document.activeElement === last) {
					event.preventDefault();
					first.focus();
				}
			}
		});
	}

	function sizeBirthReportPanel() {
		var panel = document.querySelector('.column-body');
		if (!panel) return;
		var panelTop = panel.getBoundingClientRect().top;
		var actionPanel = document.querySelector('.app-page-panel');
		var overlayHeight = 0;
		if (actionPanel) {
			var actionPanelRect = actionPanel.getBoundingClientRect();
			if (actionPanelRect.height > 0) {
				overlayHeight = Math.max(0, window.innerHeight - actionPanelRect.top);
			}
		}
		var availableHeight = Math.max(120, window.innerHeight - panelTop);
		panel.style.setProperty('--birth-chart-overlay-height', overlayHeight + 'px');
		panel.style.boxSizing = 'border-box';
		panel.style.height = availableHeight + 'px';
		panel.style.maxHeight = availableHeight + 'px';
		panel.style.overflowY = 'auto';
		panel.style.overscrollBehavior = 'contain';
	}

	function setupBirthChartCompactHeader(report) {
		var navigation = document.getElementById('jumpDropdown');
		if (!navigation || !report) return;
		var framePending = false;
		report.addEventListener('scroll', function() {
			if (framePending) return;
			framePending = true;
			window.requestAnimationFrame(function() {
				var isCompact = navigation.classList.contains('is-compact');
				if (!isCompact && report.scrollTop > 40) {
					navigation.classList.add('is-compact');
					sizeBirthReportPanel();
				} else if (isCompact && report.scrollTop < 10) {
					navigation.classList.remove('is-compact');
					sizeBirthReportPanel();
				}
				framePending = false;
			});
		}, {passive: true});
	}

	function setupBirthChartSwipe(panels) {
		panels.querySelectorAll('.birth-chart-stack, .varga-chart, .ashtakavarga-chart, .birth-report-data-table, .divTable.blueTable, table')
			.forEach(function(element) {
				element.setAttribute('data-no-swipe', '');
			});
		var report = document.querySelector('.column-body');
		if (!report) return;
		var touchStart = null;
		report.addEventListener('touchstart', function(event) {
			if (event.touches.length !== 1) {
				touchStart = null;
				return;
			}
			var target = event.target;
			if (target && target.closest && target.closest('a, button, input, select, textarea, [role="button"]')) {
				touchStart = null;
				return;
			}
			touchStart = {
				x: event.touches[0].clientX,
				y: event.touches[0].clientY,
				scrollTarget: target && target.closest ? target.closest('[data-no-swipe]') : null
			};
		}, {passive: true});
		report.addEventListener('touchend', function(event) {
			if (!touchStart || !event.changedTouches.length) return;
			var deltaX = event.changedTouches[0].clientX - touchStart.x;
			var deltaY = event.changedTouches[0].clientY - touchStart.y;
			var scrollTarget = touchStart.scrollTarget;
			touchStart = null;
			if (Math.abs(deltaX) <= 60 || Math.abs(deltaX) <= Math.abs(deltaY) * 1.5) return;
			if (scrollTarget && scrollTarget.scrollWidth > scrollTarget.clientWidth + 2) {
				var canScroll = deltaX < 0
					? scrollTarget.scrollLeft + scrollTarget.clientWidth < scrollTarget.scrollWidth - 2
					: scrollTarget.scrollLeft > 2;
				if (canScroll) return;
			}
			var tabs = Array.from(document.querySelectorAll('.bc-view-tab'));
			var currentIndex = tabs.findIndex(function(tab) {
				return tab.dataset.view === activeBirthChartView;
			});
			var nextTab = tabs[currentIndex + (deltaX < 0 ? 1 : -1)];
			if (currentIndex < 0 || !nextTab) return;
			activateBirthChartView(nextTab.dataset.view, true);
		}, {passive: true});
		report.addEventListener('touchcancel', function() {
			touchStart = null;
		}, {passive: true});
	}

	function prepareBirthReportTables(panel, contentKey) {
		if (contentKey.indexOf('summary-') === 0 || contentKey.indexOf('chart-') === 0) return;
		panel.querySelectorAll('.divTable.blueTable').forEach(function(table) {
			if (table.id === 'notes' || table.id === 'DasaMatable') return;
			table.classList.add('birth-report-data-table');
			var rows = Array.from(table.children).filter(function(child) {
				return child.classList.contains('divTableRow');
			});
			var columnCount = rows.reduce(function(max, row) {
				return Math.max(max, row.children.length);
			}, 1);
			var columnLabels = [];
			if (rows.length) {
				Array.from(rows[0].children).forEach(function(cell) {
					var label = cell.textContent.replace(/\s+/g, ' ').trim();
					var span = Math.max(1, Number(cell.getAttribute('colspan')) || 1);
					for (var i = 0; i < span; i++) columnLabels.push(label);
				});
				if (new Set(columnLabels.filter(Boolean)).size >= Math.min(3, columnCount)) {
					table.classList.add('birth-report-table-cards');
				}
			}
			table.style.setProperty('--birth-report-columns', String(columnCount));
			rows.forEach(function(row) {
				row.classList.add('birth-report-data-row');
				row.style.gridTemplateColumns = 'repeat(' + columnCount + ', minmax(88px, 1fr))';
				var columnIndex = 0;
				Array.from(row.children).forEach(function(cell) {
					var span = Number(cell.getAttribute('colspan'));
					if (span > 1) cell.style.gridColumn = 'span ' + span;
					if (row !== rows[0] && columnLabels[columnIndex] && !cell.hasAttribute('data-column-label')) {
						cell.setAttribute('data-column-label', columnLabels[columnIndex]);
					}
					columnIndex += Math.max(1, span || 1);
				});
			});
		});
	}

	function setupBirthChartStack(panels) {
		panels.querySelectorAll('#chart, #d9_chart, #bhava_chart, .varga-chart .divTable, .ashtavarga-chart .divTable')
			.forEach(function(chart) {
				chart.style.display = 'table';
				chart.classList.add('birth-report-chart');
				var parent = chart.parentElement;
				if (!parent) return;
				if (parent.tagName.toLowerCase() === 'center') {
					parent.classList.add('birth-chart-square-frame-parent');
				}
				if (!parent.classList.contains('birth-chart-square-frame')) {
					var frame = document.createElement('div');
					frame.className = 'birth-chart-square-frame';
					parent.insertBefore(frame, chart);
					frame.appendChild(chart);
				}
			});
	}

	function showBirthReportSection(sectionKey, shouldScroll, shouldPushHistory) {
		var section = getBirthChartSection(sectionKey);
		if (!section) {
			console.error('Birth chart section could not be selected:', sectionKey);
			return;
		}
		if (window.closeBirthChartNotesOverlay) window.closeBirthChartNotesOverlay(false);
		setBirthReportSection(section, shouldScroll, shouldPushHistory !== false);
		if (section.contentKey === 'remedies-notes') {
			window.openBirthChartNotesOverlay();
			return;
		}
		var normalizedRoute = String(sectionKey || '').trim().replace(/^#/, '').replace(/^\/+/, '').toLowerCase();
		if (normalizedRoute === 'transit/chart' || (normalizedRoute === 'transit/positions' && shouldPushHistory !== false)) {
			setBirthChartTransitOverlayEnabled(true);
		}
	}

	function setBirthReportSection(section, shouldScroll, shouldPushHistory) {
		if (!section) {
			console.error('Birth chart section could not be selected.');
			return;
		}
		if (activeParigaaramDetail) hideDetailsDiv(false);
		var target = document.getElementById('birthReportPanel-' + section.panelKey);
		if (!target) {
			console.error('Birth chart section could not be selected:', section.routeKey);
			return;
		}
		var details = target.closest('details');
		if (details) details.open = true;
		updateBirthChartNavigation(section);
		if (shouldPushHistory && window.location.hash !== '#/' + section.routeKey) {
			writeBirthChartSectionUrl(section, false);
		}

		if (shouldScroll && section.contentKey !== 'remedies-notes') {
			var scrollContainer = document.querySelector('.column-body');
			if (!scrollContainer) return;
			var top = target.getBoundingClientRect().top + scrollContainer.scrollTop - scrollContainer.getBoundingClientRect().top;
			var behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
			scrollContainer.scrollTo({top: Math.max(0, top - 12), behavior: behavior});
		}
	}

	var parigaaramPreviousSection = null;

	function showAllParigaaramDiv(shouldPushHistory) {
		if (activeBirthChartSection !== 'remedies/list') {
			parigaaramPreviousSection = activeBirthChartSection;
		}
		showBirthReportSection('remedies/list', true, shouldPushHistory !== false);
	}

	function hideAllParigaaramDiv() {
		var fallbackSection = getDefaultBirthChartSection();
		var targetSection = getBirthChartSection(
			parigaaramPreviousSection || (fallbackSection && fallbackSection.routeKey)
		);
		if (!targetSection) {
			console.error('The Birth Chart section could not be restored after closing remedies.');
			return;
		}
		parigaaramPreviousSection = null;
		showBirthReportSection(targetSection.routeKey, true, false);
		writeBirthChartSectionUrl(targetSection, true);
	}

	window.nav = {
		toDashaCurrent: function() {
			showBirthReportSection('dasha/current', true);
		},
		toTransit: function() {
			showBirthReportSection('charts/rasi', true);
			setBirthChartTransitOverlayEnabled(true);
		},
		toRemedy: function(issueKey) {
			showBirthReportSection('remedies/list', true);
			window.requestAnimationFrame(function() {
				var item = Array.from(document.querySelectorAll('#allParigaaramDiv [data-remedy-key]'))
					.find(function(element) {
						return element.dataset.remedyKey === issueKey;
					});
				if (!item) {
					console.error('The requested remedy could not be found:', issueKey);
					return;
				}
				var scrollContainer = document.querySelector('.column-body');
				if (scrollContainer) {
					var top = item.getBoundingClientRect().top + scrollContainer.scrollTop - scrollContainer.getBoundingClientRect().top;
					var behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
					scrollContainer.scrollTo({top: Math.max(0, top - 12), behavior: behavior});
				}
				item.setAttribute('tabindex', '-1');
				item.focus({preventScroll: true});
			});
		}
	};

	  function scrollToSection(id) {
		var sectionByAnchor = {
			birthHead: 'birth-details',
			chart: 'birth-chart',
			d9_chart: 'birth-chart',
			bhava_chart: 'birth-chart',
			starlordHeadMutable: 'planet-sara',
			thithiYogamKaranamHeadMutable: 'thithi-yogam',
			abhijitHeadMutable: 'vainasikam',
			kpHeadMutable: 'kp',
			divCurrentBukthi: 'dasha-bhukti',
			starlordHeadMutable_transit: 'gochara',
			vargaDropdown: 'varga',
			ashtaDropdown: 'ashtavarga',
		};
		if (id === "parigaaram") {
			showAllParigaaramDiv();
			return;
		}
		if (sectionByAnchor[id]) {
			showBirthReportSection(sectionByAnchor[id], true);
			return;
		}
		// Check for the specific option that needs a function call
		if (id === "wallpaper") {
			openWallpaper();
			return;
		}
		if (id === "top") {
			window.scrollTo({
				top: 0,
				behavior: "instant"
			});
		} else if (id) {
			const targetElement = document.getElementById(id);
			if (targetElement) {
				const navigation = document.getElementById('jumpDropdown');
				const headerHeight = (navigation ? navigation.getBoundingClientRect().height : 128) + 16;
				const elementPosition = targetElement.getBoundingClientRect().top + window.pageYOffset;
				const offsetPosition = elementPosition - headerHeight;

				window.scrollTo({
					top: offsetPosition,
					behavior: "instant"
				});
			}
		}
		
		hideDetailsDiv(false);
	}
	
function loadAstroReportPdfStylesheet() {
	const stylesheet = document.createElement('link');
	stylesheet.rel = 'stylesheet';
	stylesheet.href = 'css/astro-report-pdf.css?v=<?php echo asset_version('css/astro-report-pdf.css'); ?>';
	return new Promise(function(resolve, reject) {
		stylesheet.addEventListener('load', function() {
			resolve(stylesheet);
		}, { once: true });
		stylesheet.addEventListener('error', function() {
			reject(new Error('The shared PDF stylesheet could not be loaded.'));
		}, { once: true });
		document.head.appendChild(stylesheet);
	});
}

function loadBirthChartPdfStylesheet() {
	const stylesheet = document.createElement('link');
	stylesheet.rel = 'stylesheet';
	stylesheet.href = 'css/birthchart-pdf.css?v=<?php echo asset_version('css/birthchart-pdf.css'); ?>';
	return new Promise(function(resolve, reject) {
		stylesheet.addEventListener('load', function() {
			resolve(stylesheet);
		}, { once: true });
		stylesheet.addEventListener('error', function() {
			reject(new Error('The one-page birth chart PDF stylesheet could not be loaded.'));
		}, { once: true });
		document.head.appendChild(stylesheet);
	});
}

async function fetchFullBirthChartApiData() {
	const readValue = function(id) {
		const field = document.getElementById(id);
		return field ? String(field.value || '').trim() : '';
	};
	const params = new URLSearchParams({
		type: 'json',
		lang: currentLanguage === 'english' ? 'en' : 'ta',
		name: readValue('nName') || readValue('name'),
		sex: readValue('nSex') || readValue('sex'),
		date: readValue('nDate'),
		time: readValue('nTime'),
		place: readValue('nPlace') || readValue('chartPlace'),
		rowid: readValue('nRowid')
	});
	const apiUrl = new URL('Birth_Chart_API.php', window.location.href);
	apiUrl.search = params.toString();
	const response = await fetch(apiUrl.toString(), {
		credentials: 'same-origin',
		headers: { Accept: 'application/json' },
		cache: 'no-store'
	});
	if (!response.ok) {
		throw new Error('Birth chart data API returned HTTP ' + response.status + '.');
	}

	let data;
	try {
		data = await response.json();
	} catch (error) {
		throw new Error('Birth chart data API returned invalid JSON: ' + error.message);
	}
	if (!data || !data.charts || !data.charts.d1 || !data.charts.d9
		|| typeof data.charts.d1.svg !== 'string' || typeof data.charts.d9.svg !== 'string') {
		throw new Error('Birth chart data API did not return both chart diagrams.');
	}
	return data;
}

function createFullPdfApiChart(chart) {
	const svgDocument = new DOMParser().parseFromString(chart.svg, 'image/svg+xml');
	const svg = svgDocument.documentElement;
	if (svgDocument.querySelector('parsererror') || !svg || svg.localName !== 'svg'
		|| svg.namespaceURI !== 'http://www.w3.org/2000/svg') {
		throw new Error('Birth chart data API returned an invalid chart diagram.');
	}

	const article = document.createElement('article');
	article.className = 'bc-chart-card';
	const title = document.createElement('h2');
	title.className = 'bc-card-title';
	title.textContent = chart.title || '';
	article.appendChild(title);
	article.appendChild(document.importNode(svg, true));

	const wrapper = document.createElement('div');
	wrapper.className = 'bc-chart-wrap';
	wrapper.appendChild(article);
	return wrapper;
}

function insertFullPdfApiCharts(panel, chartData) {
	const rasiChart = panel.querySelector('#chart');
	if (!rasiChart) throw new Error('The Rasi chart panel is missing its chart layout.');

	const apiCharts = document.createElement('div');
	apiCharts.className = 'bc-charts full-birth-pdf-api-charts';
	apiCharts.style.gridColumn = '1 / -1';
	apiCharts.appendChild(createFullPdfApiChart(chartData.charts.d1));

	rasiChart.parentNode.insertBefore(apiCharts, rasiChart);
	rasiChart.remove();
}

async function downloadFullBirthChartPdf(button) {
	const originalMarkup = button ? button.innerHTML : '';
	let pdfPage = null;
	let pdfStyleLink = null;
	let birthChartPdfStyleLink = null;
	let addedPdfExportClass = false;

	const birthDate = document.getElementById('nDate');
	const birthTime = document.getElementById('nTime');
	const birthPlace = document.getElementById('chartPlace');
	if (!birthDate || !birthDate.value || !birthTime || !birthTime.value || !birthPlace || !birthPlace.value.trim()) {
		alert(fullBirthChartPdfCopy.missingBirthData);
		return;
	}

	try {
		const sections = getBirthChartSections(true);
		const sectionKeys = sections.map(function(section) {
			return section.contentKey;
		});
		if (!sectionKeys.length) throw new Error('The birth chart sections are unavailable.');
		const sourcePanels = sections.map(function(section) {
			return document.getElementById('birthReportPanel-' + section.panelKey);
		});
		if (!sourcePanels.length || sourcePanels.some(function(panel) { return !panel; })) {
			throw new Error('The full birth chart could not be assembled.');
		}

		if (button) {
			button.disabled = true;
			button.setAttribute('aria-busy', 'true');
			button.textContent = fullBirthChartPdfCopy.preparing;
		}

		const birthChartData = await fetchFullBirthChartApiData();
		await ensurePdfLibraries();
		if (typeof generateAppPdf !== 'function') {
			await loadScriptOnce('pdf_bridge.js?v=<?php echo asset_version('pdf_bridge.js'); ?>');
		}
		if (typeof generateAppPdf !== 'function') {
			throw new Error('The shared PDF generator could not be loaded.');
		}

		pdfStyleLink = await loadAstroReportPdfStylesheet();
		birthChartPdfStyleLink = await loadBirthChartPdfStylesheet();
		if (document.fonts && document.fonts.load) {
			await document.fonts.load('8pt "Noto Sans Tamil"', 'தமிழ்');
			await document.fonts.ready;
		}

		pdfPage = document.createElement('main');
		pdfPage.id = 'onepage';
		pdfPage.className = 'astro-pdf-report theme-panchang-light theme-bc-light bc-page birth-chart-full-report';
		pdfPage.lang = currentLanguage === 'english' ? 'en' : 'ta';
		pdfPage.setAttribute('aria-hidden', 'true');
		pdfPage.style.cssText = 'position:relative;z-index:998;pointer-events:none;';

		const header = document.createElement('header');
		header.className = 'bc-header full-birth-pdf-header';
		const heading = document.createElement('div');
		heading.className = 'full-birth-pdf-heading';
		const title = document.createElement('h1');
		title.textContent = fullBirthChartPdfCopy.title;
		heading.appendChild(title);
		const subtitle = document.createElement('p');
		subtitle.className = 'full-birth-pdf-subtitle';
		subtitle.textContent = fullBirthChartPdfCopy.subtitle;
		heading.appendChild(subtitle);

		const brand = document.createElement('div');
		brand.className = 'bc-brand full-birth-pdf-brand';
		const brandName = document.createElement('strong');
		brandName.textContent = 'DSJV';
		brand.appendChild(brandName);
		const brandAccent = document.createElement('span');
		brandAccent.textContent = 'PNK Astro Labs';
		brand.appendChild(brandAccent);
		header.appendChild(heading);
		header.appendChild(brand);
		pdfPage.appendChild(header);

		const metadata = document.createElement('div');
		metadata.className = 'bc-details full-birth-pdf-summary';
		Array.from(document.querySelectorAll('.birth-chart-summary-item')).forEach(function(item) {
			const label = item.querySelector('span');
			const value = item.querySelector('strong');
			if (!label || !value || !value.textContent.trim()) return;
			const summaryItem = document.createElement('div');
			summaryItem.className = 'bc-detail full-birth-pdf-summary-item';
			const summaryLabel = document.createElement('span');
			summaryLabel.className = 'bc-label';
			summaryLabel.textContent = label.textContent.trim();
			const summaryValue = document.createElement('strong');
			summaryValue.className = 'bc-value';
			summaryValue.textContent = value.textContent.trim();
			summaryItem.appendChild(summaryLabel);
			summaryItem.appendChild(summaryValue);
			metadata.appendChild(summaryItem);
		});
		const transitSummary = document.getElementById('transitDateSummary');
		if (transitSummary && transitSummary.textContent.trim()) {
			const transitLabel = document.querySelector('.transit-date-control-label');
			const transitItem = document.createElement('div');
			transitItem.className = 'bc-detail full-birth-pdf-summary-item';
			const transitItemLabel = document.createElement('span');
			transitItemLabel.className = 'bc-label';
			transitItemLabel.textContent = transitLabel
				? transitLabel.textContent.trim()
				: (currentLanguage === 'english' ? 'Transit date' : 'கோட்சார தேதி');
			const transitItemValue = document.createElement('strong');
			transitItemValue.className = 'bc-value';
			transitItemValue.textContent = transitSummary.textContent.trim();
			transitItem.appendChild(transitItemLabel);
			transitItem.appendChild(transitItemValue);
			metadata.appendChild(transitItem);
		}
		pdfPage.appendChild(metadata);

		const generatedOn = document.createElement('div');
		generatedOn.className = 'bc-footer full-birth-pdf-generated-on';
		generatedOn.textContent = (currentLanguage === 'english' ? 'Prepared on ' : 'தயாரித்த தேதி: ')
			+ new Intl.DateTimeFormat(currentLanguage === 'english' ? 'en-IN' : 'ta-IN', {
				day: 'numeric',
				month: 'short',
				year: 'numeric'
			}).format(new Date());
		pdfPage.appendChild(generatedOn);

		const bridgeHiddenIds = [
			'DasaMatable',
			'BukthiMatable',
			'starlordHeadMutable',
			'starlordBodyMutable',
			'thithiYogamKaranamHeadMutable',
			'thithiYogamKaranamBodyMutable',
			'abhijitHeadMutable',
			'abhijitBodyMutable',
			'kpHeadMutable',
			'kpBodyMutable',
			'starlordHeadMutable_transit',
			'starlordBodyMutable_transit',
			'starlordHeadMutable_boy',
			'starlordBodyMutable_boy',
			'DasaMatable_boy',
			'BukthiMatable_boy'
		];
		sourcePanels.forEach(function(sourcePanel, index) {
			const sectionKey = sectionKeys[index];
			const panel = sourcePanel.cloneNode(true);
			panel.id = 'full-pdf-panel-' + sectionKey;
			panel.hidden = false;
			panel.className = 'birth-chart-full-pdf-section';
			if (sectionKey === 'chart-rasi') {
				panel.classList.add('birth-chart-full-pdf-page-start');
			}
			panel.removeAttribute('tabindex');

			const content = panel.querySelector('.birth-report-panel-content');
			if (!content) throw new Error('A birth chart section has no report content.');
			if (sectionKey === 'remedies-notes') {
				const notesCloseButton = panel.querySelector('.birth-chart-notes-close');
				if (notesCloseButton) notesCloseButton.remove();
				const notesEditor = content.querySelector('#notes .editable');
				if (!notesEditor || (
					!notesEditor.textContent.trim() &&
					!notesEditor.querySelector('img, svg, table, canvas')
				)) {
					return;
				}
			}
			content.querySelectorAll('.html2pdf__page-break').forEach(function(pageBreak) {
				pageBreak.remove();
			});
			const panelTitle = panel.querySelector('.birth-report-panel-title');
			if (!panelTitle) throw new Error('A birth chart section has no title.');
			panelTitle.className = 'birth-chart-full-pdf-section-title';
			content.className = 'birth-chart-full-pdf-section-content';
			if (sectionKey === 'summary-birth') {
				const duplicateTitle = content.querySelector('#birthHead');
				if (duplicateTitle) duplicateTitle.remove();
			}

			const remediesOverlay = sectionKey === 'remedies-list'
				? content.querySelector('#allParigaaramDiv')
				: null;
			if (remediesOverlay) {
				remediesOverlay.style.display = 'block';
				remediesOverlay.style.position = 'static';
				remediesOverlay.style.width = '100%';
				remediesOverlay.style.height = 'auto';
				remediesOverlay.style.maxHeight = 'none';
				remediesOverlay.style.margin = '0';
				remediesOverlay.style.overflow = 'visible';
				remediesOverlay.style.transform = 'none';
				remediesOverlay.style.zIndex = 'auto';
				const overlayHeader = remediesOverlay.querySelector('.parigaaram-overlay-header');
				if (overlayHeader) overlayHeader.remove();
				const overlayContent = remediesOverlay.querySelector('.parigaaram-overlay-content');
				if (overlayContent) {
					overlayContent.style.maxHeight = 'none';
					overlayContent.style.overflow = 'visible';
				}
			}

			content.querySelectorAll(
				'.birth-edit-fields, .transit-date-range-row, .transit-direct-edit-fields, ' +
				'.transit-update-status, .dasa-browser-controls, .dasa-browser-hint, ' +
				'.parigaaram-overlay-backdrop, .close-btn, #buttons, #buttons_inner, #buttons_outer, ' +
				'button, input, select, textarea'
			).forEach(function(control) {
				control.remove();
			});
			content.querySelectorAll('.hide-in-pdf, .hidePdf1').forEach(function(element) {
				element.classList.remove('hide-in-pdf', 'hidePdf1');
			});
			bridgeHiddenIds.forEach(function(id) {
				content.querySelectorAll('#' + id).forEach(function(element) {
					element.id = 'full-pdf-' + id;
					element.style.removeProperty('display');
					element.removeAttribute('hidden');
					element.removeAttribute('aria-hidden');
				});
			});
			content.querySelectorAll('[hidden]').forEach(function(element) {
				element.removeAttribute('hidden');
				element.removeAttribute('aria-hidden');
			});
			content.querySelectorAll('[onclick]').forEach(function(element) {
				element.removeAttribute('onclick');
			});
			content.querySelectorAll('[contenteditable]').forEach(function(element) {
				element.removeAttribute('contenteditable');
			});
			if (sectionKey === 'chart-rasi') {
				insertFullPdfApiCharts(panel, birthChartData);
			}

			if (sectionKey === 'chart-varga' || sectionKey === 'chart-ashtaka') {
				content.classList.add('birth-chart-full-pdf-chart-grid');
			}
			content.querySelectorAll('.varga-chart, .ashtavarga-chart').forEach(function(chart) {
				chart.style.setProperty('display', 'block', 'important');
			});
			content.querySelectorAll('img').forEach(function(image) {
				image.loading = 'eager';
				image.removeAttribute('loading');
			});
			pdfPage.appendChild(panel);
		});

		const footer = document.createElement('footer');
		footer.className = 'full-birth-pdf-footer';
		footer.textContent = 'DSJV  |  PNK Astro Labs';
		pdfPage.appendChild(footer);
		if (!document.body.classList.contains('birth-chart-pdf-exporting')) {
			document.body.classList.add('birth-chart-pdf-exporting');
			addedPdfExportClass = true;
		}
		document.body.appendChild(pdfPage);

		await Promise.all(Array.from(pdfPage.querySelectorAll('img')).map(function(image) {
			return new Promise(function(resolve, reject) {
				const checkImage = function() {
					if (image.naturalWidth > 0) resolve(image);
					else reject(new Error('A birth chart image could not be loaded.'));
				};
				if (image.complete) {
					checkImage();
					return;
				}
				image.addEventListener('load', checkImage, { once: true });
				image.addEventListener('error', function() {
					reject(new Error('A birth chart image could not be loaded.'));
				}, { once: true });
			});
		}));
		await new Promise(function(resolve) {
			requestAnimationFrame(function() {
				requestAnimationFrame(resolve);
			});
		});

		const now = new Date();
		const dateTag = String(now.getFullYear())
			+ String(now.getMonth() + 1).padStart(2, '0')
			+ String(now.getDate()).padStart(2, '0');
		const generated = await generateAppPdf('birth_chart_full_' + dateTag + '.pdf');
		if (!generated) throw new Error('Full birth chart PDF generation failed.');
	} catch (error) {
		console.error('Full birth chart PDF download failed:', error);
		alert(fullBirthChartPdfCopy.error);
	} finally {
		if (pdfPage && pdfPage.parentNode) pdfPage.parentNode.removeChild(pdfPage);
		if (pdfStyleLink && pdfStyleLink.parentNode) pdfStyleLink.parentNode.removeChild(pdfStyleLink);
		if (birthChartPdfStyleLink && birthChartPdfStyleLink.parentNode) birthChartPdfStyleLink.parentNode.removeChild(birthChartPdfStyleLink);
		if (addedPdfExportClass) document.body.classList.remove('birth-chart-pdf-exporting');
		if (button) {
			button.disabled = false;
			button.removeAttribute('aria-busy');
			button.innerHTML = originalMarkup;
		}
	}
}

async function downloadAllParigaaramPdf(button) {
	const isEnglish = typeof currentLanguage !== 'undefined' && currentLanguage === 'english';
	const errorMessage = isEnglish
		? 'The Parigaaram PDF could not be downloaded. Please try again.'
		: 'பரிகாரங்கள் PDF பதிவிறக்க முடியவில்லை. மீண்டும் முயற்சிக்கவும்.';
	const originalMarkup = button ? button.innerHTML : '';
	let pdfPage = null;
	let pdfStyleLink = null;

	try {
		const source = document.querySelector('#allParigaaramDiv .parigaaram-overlay-content');
		if (!source) throw new Error('The Parigaaram list is unavailable.');

		const sourceSections = Array.from(source.children).filter(function(child) {
			return child.classList.contains('parigaaram-grid-container');
		});
		if (!sourceSections.length) throw new Error('The Parigaaram list is empty.');

		if (button) {
			button.disabled = true;
			button.setAttribute('aria-busy', 'true');
			button.textContent = isEnglish ? 'Preparing PDF...' : 'PDF தயாராகிறது...';
		}

		await ensurePdfLibraries();
		if (typeof generateAppPdf !== 'function') {
			await loadScriptOnce('pdf_bridge.js?v=<?php echo asset_version('pdf_bridge.js'); ?>');
		}
		if (typeof generateAppPdf !== 'function') {
			throw new Error('The shared PDF generator could not be loaded.');
		}
		pdfStyleLink = await loadAstroReportPdfStylesheet();
		if (document.fonts && document.fonts.load) {
			await document.fonts.load('8pt "Noto Sans Tamil"', 'தமிழ்');
			await document.fonts.ready;
		}

		pdfPage = document.createElement('main');
		pdfPage.id = 'onepage';
		pdfPage.className = 'astro-pdf-report theme-panchang-light bc-page parigaaram-pdf-report';
		pdfPage.lang = isEnglish ? 'en' : 'ta';
		pdfPage.setAttribute('aria-hidden', 'true');
		pdfPage.style.cssText = 'position:relative;z-index:998;pointer-events:none;';

		const summaryData = Array.from(document.querySelectorAll('.birth-chart-summary-item'))
			.map(function(item) {
				const label = item.querySelector('span');
				const value = item.querySelector('strong');
				return {
					label: label ? label.textContent.trim() : '',
					value: value ? value.textContent.trim() : ''
				};
			})
			.filter(function(item) {
				return item.label && item.value && !/not saved/i.test(item.value);
			});

		const header = document.createElement('header');
		header.className = 'header-box parigaaram-pdf-header';
		const brand = document.createElement('div');
		brand.className = 'header-top';
		brand.textContent = 'DSJV  |  PNK Astro Labs';
		header.appendChild(brand);

		const titleRow = document.createElement('div');
		titleRow.className = 'parigaaram-pdf-title-row';
		const title = document.createElement('h1');
		title.textContent = isEnglish ? 'Parigaaram' : 'பரிகாரங்கள்';
		const count = document.createElement('span');
		count.className = 'parigaaram-pdf-count';
		count.textContent = isEnglish
			? sourceSections.length + ' sections'
			: sourceSections.length + ' பரிகாரப் பகுதிகள்';
		titleRow.appendChild(title);
		titleRow.appendChild(count);
		header.appendChild(titleRow);

		const subtitle = document.createElement('p');
		subtitle.className = 'parigaaram-pdf-subtitle';
		subtitle.textContent = isEnglish
			? 'Personalized guidance from your birth chart'
			: 'உங்கள் பிறப்பு ஜாதக அடிப்படையிலான வழிகாட்டி';
		header.appendChild(subtitle);

		if (summaryData.length) {
			const metadata = document.createElement('div');
			metadata.className = 'parigaaram-pdf-summary';
			summaryData.slice(0, 4).forEach(function(item) {
				const cell = document.createElement('div');
				cell.className = 'parigaaram-pdf-summary-item';
				const label = document.createElement('span');
				label.textContent = item.label;
				const value = document.createElement('strong');
				value.textContent = item.value;
				cell.appendChild(label);
				cell.appendChild(value);
				metadata.appendChild(cell);
			});
			header.appendChild(metadata);
		}

		const generatedOn = document.createElement('div');
		generatedOn.className = 'parigaaram-pdf-generated-on';
		generatedOn.textContent = (isEnglish ? 'Prepared on ' : 'தயாரித்த தேதி: ')
			+ new Intl.DateTimeFormat(isEnglish ? 'en-IN' : 'ta-IN', {
				day: 'numeric',
				month: 'short',
				year: 'numeric'
			}).format(new Date());
		header.appendChild(generatedOn);
		pdfPage.appendChild(header);

		const cardList = document.createElement('section');
		cardList.className = 'parigaaram-pdf-card-list';
		sourceSections.forEach(function(sourceSection) {
			const sourceChildren = Array.from(sourceSection.children);
			const sourceHeading = sourceChildren.find(function(child) {
				return child.classList.contains('parigaaram-grid-item-head');
			});
			if (!sourceHeading) throw new Error('A Parigaaram section is missing its title.');

			const card = document.createElement('article');
			card.className = 'table-card parigaaram-pdf-card';
			const cardHeading = document.createElement('h2');
			cardHeading.className = 'section-title';
			cardHeading.textContent = sourceHeading.textContent.trim();
			card.appendChild(cardHeading);

			const table = document.createElement('table');
			table.className = 'parigaaram-pdf-table';
			const tableBody = document.createElement('tbody');
			for (let index = 0; index < sourceChildren.length; index++) {
				const labelSource = sourceChildren[index];
				if (!labelSource.classList.contains('parigaaram-grid-item-left')) continue;

				const valueSource = sourceChildren[index + 1];
				if (!valueSource || !valueSource.classList.contains('parigaaram-grid-item-right')) {
					throw new Error('A Parigaaram entry is missing its value.');
				}

				const row = document.createElement('tr');
				const label = document.createElement('th');
				label.scope = 'row';
				label.textContent = labelSource.textContent.trim();
				const value = document.createElement('td');
				Array.from(valueSource.childNodes).forEach(function(node) {
					value.appendChild(node.cloneNode(true));
				});
				value.querySelectorAll('[id]').forEach(function(node) {
					node.removeAttribute('id');
				});
				value.querySelectorAll('[onclick]').forEach(function(node) {
					node.removeAttribute('onclick');
				});
				value.querySelectorAll('button, input').forEach(function(node) {
					node.remove();
				});
				value.querySelectorAll('img, image').forEach(function(image) {
					if (!image.getAttribute('alt')) image.setAttribute('alt', label.textContent);
				});
				row.appendChild(label);
				row.appendChild(value);
				tableBody.appendChild(row);
				index++;
			}
			table.appendChild(tableBody);
			card.appendChild(table);
			cardList.appendChild(card);
		});
		pdfPage.appendChild(cardList);

		const footer = document.createElement('footer');
		footer.className = 'footer parigaaram-pdf-footer';
		footer.textContent = isEnglish
			? 'DSJV & PNK Astro Labs  ·  Full Parigaaram List'
			: 'DSJV & PNK Astro Labs  ·  முழு பரிகாரப் பட்டியல்';
		pdfPage.appendChild(footer);

		document.body.appendChild(pdfPage);
		const waitForImage = function(image) {
			return new Promise(function(resolve, reject) {
				const checkImage = function() {
					if (image.naturalWidth > 0) resolve(image);
					else reject(new Error('A Parigaaram image could not be loaded.'));
				};
				if (image.complete) {
					checkImage();
					return;
				}
				image.addEventListener('load', checkImage, { once: true });
				image.addEventListener('error', function() {
					reject(new Error('A Parigaaram image could not be loaded.'));
				}, { once: true });
			});
		};
		await Promise.all(Array.from(pdfPage.querySelectorAll('img, image')).map(waitForImage));
		await new Promise(function(resolve) {
			requestAnimationFrame(function() {
				requestAnimationFrame(resolve);
			});
		});

		const now = new Date();
		const dateTag = String(now.getFullYear())
			+ String(now.getMonth() + 1).padStart(2, '0')
			+ String(now.getDate()).padStart(2, '0');
		const generated = await generateAppPdf('parigaaram_' + dateTag + '.pdf');
		if (!generated) throw new Error('Parigaaram PDF generation failed.');
	} catch (error) {
		console.error('Parigaaram PDF download failed:', error);
		alert(errorMessage);
	} finally {
		if (pdfPage && pdfPage.parentNode) pdfPage.parentNode.removeChild(pdfPage);
		if (pdfStyleLink && pdfStyleLink.parentNode) pdfStyleLink.parentNode.removeChild(pdfStyleLink);
		if (button) {
			button.disabled = false;
			button.removeAttribute('aria-busy');
			button.innerHTML = originalMarkup;
		}
	}
}

async function generateOptimizedPDF() {
    try {
        await ensurePdfLibraries();
    } catch (error) {
        console.error("The PDF generation libraries failed to load.", error);
        alert("The PDF generation library could not be loaded. Please try again.");
        return;
    }

    var activeReportSection = activeBirthChartSection || 'birth-details';

    // Show loading indicator
    document.getElementById("loader").style.display = "block";

    // Show all content tabs to ensure all elements are in the DOM and visible for the PDF generation.
    showAllContent();

    // Hide any UI elements that should not be in the PDF.
    document.getElementById('column-menu').style.display = 'none';
    document.getElementById('jumpDropdown').style.display = 'none';

    // Helper function to convert a DOM node to an image
    const domToImage = async (node, title) => {
        if (!node) return null;
        try {
            const canvas = await html2canvas(node, { scale: 2, useCORS: true, backgroundColor: '#fff' });
            const img = document.createElement('img');
            img.src = canvas.toDataURL('image/jpeg', 0.98);
            img.style.width = '80%';
            img.style.display = 'block';
            img.style.breakInside = 'avoid';

            const container = document.createElement('div');
            container.style.breakInside = 'avoid';
            container.style.marginBottom = '15px';
            const titleElement = document.createElement('h4');
            titleElement.innerText = `-- ${title} --`;
            titleElement.style.textAlign = 'center';
            titleElement.style.margin = '10px 0';
            titleElement.style.fontSize = '12px';
            container.appendChild(titleElement);
            container.appendChild(img);
            return container;
        } catch (error) {
            console.error(`Failed to create image for "${title}":`, error);
            return null;
        }
    };

    // Helper function to convert div table to simple HTML table
    const convertDivTableToSimpleTable = (divTableElement, title) => {
        if (!divTableElement) return null;

        const container = document.createElement('div');
        container.style.breakInside = 'avoid';
        container.style.marginBottom = '15px';

        const titleElement = document.createElement('h4');
        titleElement.innerText = `-- ${title} --`;
        titleElement.style.textAlign = 'center';
        titleElement.style.margin = '10px 0';
        titleElement.style.fontSize = '12px';
        container.appendChild(titleElement);

        const table = document.createElement('table');
        table.style.width = '100%';
        table.style.borderCollapse = 'collapse';
        table.style.fontSize = '8px';
        table.style.border = '1px solid #000';

        const allRows = divTableElement.querySelectorAll('.divTableRow, .divTableHeading, .divTableHead, .divPanchangHeading');

        allRows.forEach((row) => {
            const tr = table.insertRow();
            const isHeader = row.classList.contains('divTableHeading') ||
                row.classList.contains('divTableHead') ||
                row.style.backgroundColor === 'gold' ||
                row.querySelector('.divPanchangHeading');

            const cells = row.querySelectorAll('div, td, th');
            let cellsProcessed = 0;

            cells.forEach(cell => {
                if (cell.querySelectorAll('div').length > 0 && !cell.textContent.trim()) return;
                if (!cell.textContent.trim()) return;
                if (cell.parentElement !== row && !cell.classList.contains('divTableCell') &&
                    !cell.classList.contains('divPanchang') && !cell.classList.contains('divPanchangHeading')) return;

                const cellElement = isHeader ? document.createElement('th') : document.createElement('td');
                cellElement.innerHTML = cell.innerHTML || cell.textContent;
                cellElement.style.border = '1px solid #000';
                cellElement.style.padding = '3px';
                cellElement.style.fontSize = '8px';

                if (isHeader) {
                    cellElement.style.backgroundColor = '#f0f0f0';
                    cellElement.style.fontWeight = 'bold';
                }

                tr.appendChild(cellElement);
                cellsProcessed++;
            });

            if (cellsProcessed === 0) {
                Array.from(row.children).forEach(child => {
                    if (child.textContent.trim()) {
                        const cellElement = isHeader ? document.createElement('th') : document.createElement('td');
                        cellElement.innerHTML = child.innerHTML || child.textContent;
                        cellElement.style.border = '1px solid #000';
                        cellElement.style.padding = '3px';
                        cellElement.style.fontSize = '8px';

                        if (isHeader) {
                            cellElement.style.backgroundColor = '#f0f0f0';
                            cellElement.style.fontWeight = 'bold';
                        }
                        tr.appendChild(cellElement);
                    }
                });
            }

            if (tr.cells.length === 0) {
                table.deleteRow(tr.rowIndex);
            }
        });

        container.appendChild(table);
        return container;
    };

    // Create main PDF container
    const pdfContainer = document.createElement('div');
    pdfContainer.style.width = '210mm';
    pdfContainer.style.boxSizing = 'border-box';
    pdfContainer.style.fontFamily = 'Arial, sans-serif';

    // ===== PAGE 1 =====
    const page1 = document.createElement('div');
    page1.style.width = '100%';
    page1.style.minHeight = '297mm';
    page1.style.padding = '5mm';
    page1.style.boxSizing = 'border-box';
    page1.style.display = 'flex';
    page1.style.gap = '10mm';
    // This is the only mandatory page break.
    //page1.style.pageBreakAfter = 'always';

    // Page 1 Left Column - Birth Details
    const page1Left = document.createElement('div');
    page1Left.style.flex = '1';
    page1Left.style.minWidth = '0';

    // Birth details section
    const birthInfoNode = document.getElementById('birth_info');
    if (birthInfoNode) {
        const birthSection = convertDivTableToSimpleTable(birthInfoNode, 'பிறப்பு விவரங்கள்');
        if (birthSection) page1Left.appendChild(birthSection);
    }

    // Page 1 Right Column - Main Charts
    const page1Right = document.createElement('div');
    page1Right.style.flex = '1';
    page1Right.style.minWidth = '0';
    page1Right.style.display = 'flex';
    page1Right.style.flexDirection = 'column';
    page1Right.style.gap = '10px';

    // Main charts as images - stacked vertically on right side
    const mainChartImage = await domToImage(document.getElementById('chart'), 'ஜாதக சக்கரம் (D1)');
    if (mainChartImage) page1Right.appendChild(mainChartImage);

    const navamsamChartImage = await domToImage(document.getElementById('d9_chart'), 'நவாம்சம்');
    if (navamsamChartImage) page1Right.appendChild(navamsamChartImage);

    const bhavaChartImage = await domToImage(document.getElementById('bhava_chart'), 'பாவ சக்கரம்');
    if (bhavaChartImage) page1Right.appendChild(bhavaChartImage);

    page1.appendChild(page1Left);
    page1.appendChild(page1Right);
    pdfContainer.appendChild(page1);

    // ===== PAGE 2 (conditional) =====
    const page2 = document.createElement('div');
    page2.style.width = '100%';
    page2.style.minHeight = '297mm';
    page2.style.padding = '5mm';
    page2.style.boxSizing = 'border-box';
    page2.style.display = 'flex';
    page2.style.gap = '10mm';
    // We remove the page break here, as the html2pdf library will handle it.

    // Page 2 Left Column
    const page2Left = document.createElement('div');
    page2Left.style.flex = '1';
    page2Left.style.minWidth = '0';
    page2Left.style.display = 'flex';
    page2Left.style.flexDirection = 'column';
    page2Left.style.gap = '8px';

    // Starlord (கிரக சாரம்)
    const starlordHead = document.getElementById('starlordHeadMutable');
    const starlordBody = document.getElementById('starlordBodyMutable');
    if (starlordHead && starlordBody) {
        const starlordContainer = document.createElement('div');
        //starlordContainer.appendChild(starlordHead.cloneNode(true));
        starlordContainer.appendChild(starlordBody.cloneNode(true));
        const starlordTable = convertDivTableToSimpleTable(starlordContainer, 'கிரக சாரம்');
        if (starlordTable) page2Left.appendChild(starlordTable);
    }

    // Gocharam (கோட்சாரம்)
    const gocharamHead = document.getElementById('starlordHeadMutable_transit');
    const gocharamBody = document.getElementById('starlordBodyMutable_transit');
    if (gocharamHead && gocharamBody) {
        const gocharamContainer = document.createElement('div');
        //gocharamContainer.appendChild(gocharamHead.cloneNode(true));
        gocharamContainer.appendChild(gocharamBody.cloneNode(true));
        const gocharamTable = convertDivTableToSimpleTable(gocharamContainer, 'கோட்சாரம்');
        if (gocharamTable) page2Left.appendChild(gocharamTable);
    }

    // Thithi Yogam (திதி/யோகம்)
    const thithiYogamKaranamHead = document.getElementById('thithiYogamKaranamHeadMutable');
    const thithiYogamKaranamBody = document.getElementById('thithiYogamKaranamBodyMutable');
    if (thithiYogamKaranamHead && thithiYogamKaranamBody) {
        const thithiContainer = document.createElement('div');
        //thithiContainer.appendChild(thithiYogamKaranamHead.cloneNode(true));
        thithiContainer.appendChild(thithiYogamKaranamBody.cloneNode(true));
        const thithiTable = convertDivTableToSimpleTable(thithiContainer, 'திதி/யோகம்');
        if (thithiTable) page2Left.appendChild(thithiTable);
    }

    // Page 2 Right Column
    const page2Right = document.createElement('div');
    page2Right.style.flex = '1';
    page2Right.style.minWidth = '0';
    page2Right.style.display = 'flex';
    page2Right.style.flexDirection = 'column';
    page2Right.style.gap = '8px';

    // Abhijit (வைநாசிகம்)
    const abhijitHead = document.getElementById('abhijitHeadMutable');
    const abhijitBody = document.getElementById('abhijitBodyMutable');
    if (abhijitHead && abhijitBody) {
        const abhijitContainer = document.createElement('div');
        //abhijitContainer.appendChild(abhijitHead.cloneNode(true));
        abhijitContainer.appendChild(abhijitBody.cloneNode(true));
        const abhijitTable = convertDivTableToSimpleTable(abhijitContainer, 'வைநாசிகம்');
        if (abhijitTable) page2Right.appendChild(abhijitTable);
    }

    // KP (KP விவரங்கள்)
    const kpHead = document.getElementById('kpHeadMutable');
    const kpBody = document.getElementById('kpBodyMutable');
    if (kpHead && kpBody) {
        const kpContainer = document.createElement('div');
        //kpContainer.appendChild(kpHead.cloneNode(true));
        kpContainer.appendChild(kpBody.cloneNode(true));
        const kpTable = convertDivTableToSimpleTable(kpContainer, 'KP விவரங்கள்');
        if (kpTable) page2Right.appendChild(kpTable);
    }

    // Check if there is any content on page 2 before adding it
    if (page2Left.children.length > 0 || page2Right.children.length > 0) {
        page2.appendChild(page2Left);
        page2.appendChild(page2Right);
        pdfContainer.appendChild(page2);
        // Add a page break after page 2 if it's present
        page2.style.pageBreakAfter = 'always';
    }

    // ===== REMAINING CONTENT (PAGE 3+) =====
    const remainingPages = document.createElement('div');
    remainingPages.style.width = '100%';
    remainingPages.style.padding = '10mm';
    remainingPages.style.boxSizing = 'border-box';
    remainingPages.style.columnCount = '2';
    remainingPages.style.columnGap = '15mm';
    remainingPages.style.columnFill = 'balance';

    // Dasa
    const dasaTable = document.getElementById('DasaMutable');
    if (dasaTable) {
        const dasaSimpleTable = convertDivTableToSimpleTable(dasaTable, 'தசா');
        if (dasaSimpleTable) {
            dasaSimpleTable.style.breakInside = 'avoid';
            remainingPages.appendChild(dasaSimpleTable);
        }
    }

    // Bukthi
    const bukthiTable = document.getElementById('BukthiMutable');
    if (bukthiTable) {
        const bukthiSimpleTable = convertDivTableToSimpleTable(bukthiTable, 'புக்தி');
        if (bukthiSimpleTable) {
            bukthiSimpleTable.style.breakInside = 'avoid';
            remainingPages.appendChild(bukthiSimpleTable);
        }
    }

    // Varga Charts
    const vargaCharts = [2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 16, 20, 24, 27, 30, 40, 45, 60];
    for (const d of vargaCharts) {
        const chartId = `D${d}`;
        const chartTitle = `வர்க சக்கரம் (D${d})`;
        const chartImage = await domToImage(document.getElementById(chartId), chartTitle);
        if (chartImage) {
            chartImage.style.breakInside = 'avoid';
            remainingPages.appendChild(chartImage);
        }
    }

    // Ashtavarga Charts
    const ashtaCharts = [1, 2, 3, 4, 5, 6, 7, 8, 9];
    const ashtaTitleMap = {
        1: 'சூரி', 2: 'சந்', 3: 'செ', 4: 'புத', 5: 'குரு',
        6: 'சுக்', 7: 'சனி', 8: 'லக்', 9: 'சர்வாஷ்டக வர்கம்'
    };
    for (const d of ashtaCharts) {
        const chartId = `a${d}`;
        const chartTitle = ashtaTitleMap[d] ? `${ashtaTitleMap[d]} பின்னாஷ்டக வர்கம்` : `அஷ்டவர்கம் (A${d})`;
        const chartImage = await domToImage(document.getElementById(chartId), chartTitle);
        if (chartImage) {
            chartImage.style.breakInside = 'avoid';
            remainingPages.appendChild(chartImage);
        }
    }

    // Parigaaram section
    const parigaaramSection = document.getElementById('allParigaaramDiv');
    if (parigaaramSection) {
        const parigaaramContainer = document.createElement('div');
        parigaaramContainer.style.breakInside = 'avoid';
        parigaaramContainer.style.marginBottom = '15px';
        const titleElement = document.createElement('h4');
        titleElement.innerText = `-- பரிகாரங்கள் --`;
        titleElement.style.textAlign = 'center';
        titleElement.style.margin = '10px 0';
        titleElement.style.fontSize = '12px';
        parigaaramContainer.appendChild(titleElement);
        const parigaaramClone = parigaaramSection.cloneNode(true);
        parigaaramClone.style.display = 'block';
        parigaaramClone.style.position = 'static';
        parigaaramClone.style.width = '100%';
        parigaaramClone.style.height = 'auto';
        parigaaramClone.style.maxHeight = 'none';
        parigaaramClone.style.margin = '0';
        parigaaramClone.style.overflow = 'visible';
        parigaaramClone.style.transform = 'none';
        parigaaramClone.style.zIndex = 'auto';
        const overlayHeader = parigaaramClone.querySelector('.parigaaram-overlay-header');
        if (overlayHeader) overlayHeader.remove();
        const overlayContent = parigaaramClone.querySelector('.parigaaram-overlay-content');
        if (overlayContent) overlayContent.style.overflow = 'visible';
        parigaaramClone.querySelectorAll('.close-btn').forEach(button => button.remove());
        parigaaramContainer.appendChild(parigaaramClone);
        remainingPages.appendChild(parigaaramContainer);
    }

    pdfContainer.appendChild(remainingPages);

    // Add to DOM for PDF generation
    document.body.appendChild(pdfContainer);

    const opt = {
        margin: 5,
        filename: 'birth_chart.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, backgroundColor: '#fff' },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
    };

    try {
        await html2pdf().set(opt).from(pdfContainer).save();
    } catch (error) {
        console.error("PDF generation failed:", error);
    }

    // Clean up
    document.body.removeChild(pdfContainer);
    document.getElementById("loader").style.display = 'none';

    document.getElementById('column-menu').style.display = 'block';
    document.getElementById('jumpDropdown').style.display = 'flex';
    if (activeReportSection) restoreBirthChartContentAfterPdf(activeReportSection);
}
				
	</script>
</head>
<?php

// ------- Swiss ephemeris // ------- 
$libPath = './sweph/';
putenv("PATH=$libPath");
// ------- Swiss ephemeris // ------- 

$_SESSION["date"] = date("d-m-Y",strtotime($chart_date));
$_SESSION["time"] = $chart_time;

$dayofweek = date('w', strtotime($chart_date));

//$onePageURL="onepage_birthchart.php?place=".$in_place."&name=".$in_name."&sex=".$in_sex.'&rowid='.$g_rowid.'&nDate='.$chart_date.'&nTime='.$chart_time;
$onePageURL="onepage_form.php?place=".$in_place."&name=".$in_name."&sex=".$in_sex.'&rowid='.$g_rowid.'&nDate='.$chart_date.'&nTime='.$chart_time;
$onePagePdfURL = 'onepage_birthchart_pdf.php?' . http_build_query(array(
	'place' => $in_place,
	'name' => $in_name,
	'sex' => $in_sex,
	'rowid' => $g_rowid,
	'nDate' => $chart_date,
	'nTime' => $chart_time,
	'download' => '1'
));
$onePagePdfURL = htmlspecialchars($onePagePdfURL, ENT_QUOTES, 'UTF-8');

?>

<script>
function downloadOnePageBirthChartPdf() {
	var existingFrame = document.getElementById('onePageBirthChartPdfFrame');
	if (existingFrame) return;

	var trigger = document.getElementById('birthChartPdfTrigger');
	var url = trigger && trigger.getAttribute('data-onepage-pdf-url');
	if (!url) {
		console.error('The one-page Birth Chart PDF URL is unavailable.');
		window.alert('The PDF could not be generated. Please try again.');
		return;
	}

	var frame = document.createElement('iframe');
	frame.id = 'onePageBirthChartPdfFrame';
	frame.title = 'Birth Chart PDF download';
	frame.tabIndex = -1;
	frame.setAttribute('aria-hidden', 'true');
	frame.style.cssText = 'position:fixed;left:-1200px;top:0;width:820px;height:1123px;border:0;opacity:0;pointer-events:none;';
	frame.pdfDownloadTimeout = window.setTimeout(function() {
		if (!frame.isConnected) return;
		frame.remove();
		window.alert('The PDF could not be generated. Please try again.');
	}, 90000);
	document.body.appendChild(frame);
	frame.src = url;
}

function dispatchBirthChartPdf(action, button) {
	if (action === 'birth_chart_full') {
		return downloadFullBirthChartPdf(button || document.querySelector('.birth-chart-full-pdf-button'));
	}
	if (action === 'birth_chart_wallpaper') {
		return downloadWallpaperPdf(button || document.querySelector('.wallpaper-download-button'));
	}
	if (action === 'birth_chart_parigaaram') {
		return downloadAllParigaaramPdf(button);
	}
	return downloadOnePageBirthChartPdf();
}

function requestBirthChartPdf(action, button) {
	if (window.FlutterPdfBridge) {
		window.__dsjvPendingBirthChartPdf = { action: action, button: button };
		window.FlutterPdfBridge.postMessage(JSON.stringify({
			type: 'open_pdf_options',
			filename: action === 'birth_chart_wallpaper' ? 'birth_wallpaper.pdf' : 'birth_chart.pdf',
			action: action
		}));
		return;
	}
	return dispatchBirthChartPdf(action, button);
}

// Older Flutter builds dispatch page-panel PDF requests through this hook.
window.displayOnePagePanchang = function() {
	var pending = window.__dsjvPendingBirthChartPdf;
	window.__dsjvPendingBirthChartPdf = null;
	return pending
		? dispatchBirthChartPdf(pending.action, pending.button)
		: downloadOnePageBirthChartPdf();
};

document.addEventListener('click', function(event) {
	var target = event.target && event.target.closest
		? event.target.closest('.app-panel-download')
		: null;
	if (target) window.__dsjvPendingBirthChartPdf = null;
}, true);

window.addEventListener('message', function(event) {
	if (event.origin !== window.location.origin || !event.data ||
		event.data.type !== 'one-page-birth-chart-pdf-complete') return;

	var frame = document.getElementById('onePageBirthChartPdfFrame');
	if (!frame || event.source !== frame.contentWindow) return;

	window.clearTimeout(frame.pdfDownloadTimeout);
	frame.remove();
	if (!event.data.success) {
		window.alert('The PDF could not be generated. Please try again.');
	}
});
</script>

<!-- <div class="container">
    <button class='actionBtn' id="lang-toggle" onclick="toggleLanguage()">ENG</button>
</div> -->

<body class="theme-landing theme-panchang-dark module-landing module-birth-chart" onLoad="init();">
<div id="karanamDiv" onclick="hide ()"><img src='images/karanam.png' width='100%' /></div>
<div class="anthramDiv" id="anthramDiv"></div>
<div class="sookshmaDiv" id="sookshmaDiv"></div>
<div class="pranaDiv" id="pranaDiv"></div>
<div id="loader" class="center"></div>

<?php

function isFilled($str)
{
	if(isset($str)) {
		echo "already has value";
		return 1;
	}
	else {
		return 0;
	}
}

function isPushkara($patham)
{	
	echo "<center><div class='divTable blueTable' style='height:40px;'>"; 
		echo "<div class='divTableRow'>";
			echo "<div class='divTableCell' colspan=3>";
					echo "<H6 style='font-weight:bold'>Thithi Soonyam/திதி சூன்யம்</H6>";
					echo "</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchang'>$thithi_arr[$thithi]</div>";
		echo "</div>";
	echo "</div></center>";
}


function updatePlanet_transit(array $planets,array $retro, $in_ragu_house)
{
	global $DEBUG,$planetDeg_transit;
	
	if($DEBUG==1) {
		echo "<BR>UPDATE PLANET before update</BR>";
		var_dump($planets);
		echo "<BR>UPDATE PLANET before update</BR>";
		var_dump($retro);
	}
	
	
	$out = str_replace('Sun','சூரி',$planets);
	
	$out = str_replace('Moon','சந்',$out);
	
	if($retro[4]==1){
		$out = str_replace('Mars','செ',$out);
	}else{
		$out = str_replace('Mars','<span class="retro">செ</span>',$out);
	}
	
	if($retro[3]==1){
		$out = str_replace('Venus','சுக்',$out);
	}else{
		$out = str_replace('Venus','<span class="retro">சுக்</span>',$out);
	}
	
	if($retro[2]==1){
		$out = str_replace('Mercury','புத',$out);
	}else{
		$out = str_replace('Mercury','<span class="retro">புத</span>',$out);
	}
	
	if($retro[5]==1){
		$out = str_replace('Jupiter','குரு',$out);
	}else{
		$out = str_replace('Jupiter','<span class="retro">குரு</span>',$out);
	}
	
	if($retro[6]==1){
		$out = str_replace('Saturn','சனி',$out);
	}else{
		$out = str_replace('Saturn','<span class="retro">சனி</span>',$out);
	}
	
	//$out = str_replace('true Node','ரா',$out);
	$out = str_replace('mean Node','ரா',$out);
	$out = str_replace('Ascendant','<span style="background-color:blue;color:white">லக்</span>',$out);
	
	//trim spaces
	$out = array_map('trim', $out);
	
	$Kethu_pos = findKethuPos($in_ragu_house);
	
	$out[$Kethu_pos] = 'கே ' . $out[$Kethu_pos];
	
	if($DEBUG==1) {
		
		echo "<BR>UPDATE PLANET after update</BR>";
		echo "<BR>KETHU position: ".$Kethu_pos . "</BR>";
		var_dump($out);
	}
	
	$planetDeg_transit['கே']=$planetDeg_transit['ரா'];
	asort($planetDeg_transit);
	
	return $out;
}

function updateMandhi_transit(array $out, array $in, $in_sun_degree, $in_day, $in_dayofweek,$in_sun_house)
{	
	global $transit_datetime,$transit_today_sunrise, $planetDeg_transit, $planetDeg_default_transit,$mandhi_degree_transit, $planetDeg_default;
	
	if(strtotime($transit_datetime) < strtotime($transit_today_sunrise)){
		$in_dayofweek = $in_dayofweek - 1;
		
		if($in_dayofweek < 0){
			$in_dayofweek = 6;
		}
	}
	
	$mandhi_house = targetHouse($in_sun_house,findMandhiHouse_transit($in_dayofweek,$in_sun_degree, $in_day));
	
	debug($mandhi_house);
	
	foreach ($in as $key => $value) {
		//mandhi house update
		if($key == $mandhi_house){
			$out[$key] = $out[$key] . " <span class='mandhi'>மா</span>";
			
			$planetDeg_transit["மா"] = ($mandhi_degree_transit % 30);
			$planetDeg_default_transit["மா"] = ($mandhi_degree_transit % 30);
		}
	}
	
	asort($planetDeg_transit);
	
	return $out;
}



function displayDegree_transit($in_sw_degree)
{
	global $out_planet_degree, $planetDeg_default_transit, $planetDeg_default, $planetDeg_transit;
	
	$txt="";
	$planet="";
	
	foreach ($in_sw_degree as $key => $val) {
		if($val!=null) {
			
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
				//case "true Node":
				case "mean Node":
					$planet="ரா/கே";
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
			
			$txt = $txt . " " . $planet . "-" . $val;
			
			//$planetDeg_default_transit[$planet] = $val;
			$planetDeg_default_transit[$planet] = $planetDeg_default_transit[$key][0];
			unset($planetDeg_default_transit[$key]);
		}
	}
		
	$txt = $txt . " " . "மா-" . $planetDeg_transit['மா']; 
	
	return $txt;
}


function findMandhiHouse_transit($in_dayofweek,$in_sun_degree,$in_day)
{
	global $mandhi_degree_transit;
	
	switch ($in_dayofweek) {
		case 0: //Sun
			if($in_day==1){
				$mandhi_degree_transit=$in_sun_degree+156;
			}
			else{
				$mandhi_degree_transit=$in_sun_degree+240;
			}
			break;
		case 1: //Mon
			if($in_day==1){
				$mandhi_degree_transit=$in_sun_degree+132;
			}
			else{
				$mandhi_degree_transit=$in_sun_degree+216;
			}
			break;
		case 2: //Tue
			if($in_day==1){
				$mandhi_degree_transit=$in_sun_degree+108;
			}
			else{
				$mandhi_degree_transit=$in_sun_degree+192;
			}
			break;
		case 3: //Wed
			if($in_day==1){
				$mandhi_degree_transit=$in_sun_degree+84;
			}
			else{
				$mandhi_degree_transit=$in_sun_degree+336;
			}
			
			debug ("(((((((((".$mandhi_degree_transit."))))))))");
			break;
		case 4: //Thur
			if($in_day==1){
				$mandhi_degree_transit=$in_sun_degree+60;
			}
			else{
				$mandhi_degree_transit=$in_sun_degree+312;
			}
			break;
		case 5: //Fri
			if($in_day==1){
				$mandhi_degree_transit=$in_sun_degree+36;
			}
			else{
				$mandhi_degree_transit=$in_sun_degree+288;
			}
			break;
		case 6:  //Sat
			if($in_day==1){
				$mandhi_degree_transit=$in_sun_degree+12;
			}
			else{
				$mandhi_degree_transit=$in_sun_degree+264;
			}
			break;
	  default:
		break;
	}
	
	$mandhi_house = (int)(($mandhi_degree_transit % 360)/30);
	
	debug("FINDMANDHI Transit - WEEK DAY=" . $in_dayofweek);
	debug("FINDMANDHI Transit - DAYTIME=" . $in_day);
	debug("FINDMANDHI Transit - MANDHI DEGREE=" . ($mandhi_degree_transit % 30));
	debug("FINDMANDHI Transit - SUN DEGREE=" . $in_sun_degree);
	debug("FINDMANDHI Transit - MANDHI DEGREE FROM SUN=" . $mandhi_degree_transit);
	debug("FINDMANDHI Transit - MANDHI HOUSE=" . $mandhi_house);
	
	//update mandhi degree in degree array
	$tr_sw_degree["mandhi"] = DECtoDMS($mandhi_degree_transit % 30);
	
	return $mandhi_house;
}

function old_sortDegree($inArray)
{
	global $planetDeg,$mandhi_degree;
	
	foreach ($planetDeg as $planet => $deg) {
		foreach ($inArray as $house => $inPlanet)
		{	
			//$inArray[$house] = str_replace($planet, $planet. " " . $planetDeg[$planet],$inArray[$house]);
			$inArray[$house] = str_replace($planet, $planet . "-". $planetDeg[$planet],$inArray[$house]);
				
			if(strpos($planet,"ரா")===0 and strpos($inPlanet,"கே")===0){
				//$inArray[$house] = str_replace($inPlanet, trim($inPlanet). "." . $planetDeg[$planet],$inArray[$house]);
				$inArray[$house] = substr_replace($inArray[$house], "-".$planetDeg[$planet],6,0);
				
			}
		}
	}
	
	$inArray = str_replace("மா", "மா". "-" . strval($mandhi_degree % 30.0),$inArray);
	
	return $inArray;
}

function getOtherPanchangamDetails()
{
	global $dayofweek,$otherPanchangDetails;
	
	$rahu_kaalam = array("மாலை 4:30-6:30","காலை 7:30-9:00","மதியம் 3:00-4:30","மதியம் 12:00-1:30","மதியம் 1:30-3:00","காலை 10:30-12:00","காலை 09:00-10:30");
	$kuligai_neram = array("மதியம் 3:00-4:30","மதியம் 1:30-3:00","மதியம்12:00-1:30","காலை 10:30-12:00","காலை 09:00-10:30","காலை 7:30-9:00","காலை 6:00-7:30");
	$yama_kantam = array("மதியம் 12:00-1:30","காலை 10:30-12:00","காலை 09:00-10:30","காலை 7:30-9:00","காலை 6:00-7:30","மதியம் 3:00-4:30","மதியம் 1:30-3:00");
	$vaara_soolai = array("மேற்கு","கிழக்கு","வடக்கு","வடக்கு","தெற்கு","மேற்கு","கிழக்கு");
	$parikaaram = array("வெல்லம் ","தயிர்","பால்","பால்","தைலம்","வெல்லம்","தயிர்");
	
	$otherPanchangDetails[0] = $rahu_kaalam[$dayofweek];
	$otherPanchangDetails[1] = $kuligai_neram[$dayofweek];
	$otherPanchangDetails[2] = $yama_kantam[$dayofweek];
	$otherPanchangDetails[3] = $vaara_soolai[$dayofweek];
	$otherPanchangDetails[4] = $parikaaram[$dayofweek];
	
	return $otherPanchangDetails;
}

function displayHoroDetails()
{
	global $panchang, $in_name, $chart_date, $chart_time, $g_dasaBalance, $place, $g_thithi_soonyam_matching_arr,$g_dasaCurrent, $transit_date, $lagna_house, $country,$yogi_arr, 
		$g_pancha_pakshi, $g_thithi, $g_paksham, $moon_house, $today_sunrise, $today_sunset, $otherPanchangDetails, $city,$g_nak, $g_thithi_idx, $g_yoga_idx, $in_place, $g_rowid, $in_sex,
		$g_lagnam, $g_rasi, $nak_pad_idx, $g_ucha_details, $g_neecha_details, $sun_house, $sun_degree, $g_tamil_date_arr, $g_vayadhotta_lagna, $g_age, $g_mudakku_detail,
		$current_dasa_bukthi,$planet_starlord, $g_padham,$lat,$lon;
	
	echo "<div id='birthdetails'><div class='divTable blueTable' style='height:40px;' id='birthHead'>";
		echo "<div class='divTableRow' style='background-color:rgba(0,0,0,0)'>";
				echo "<div class='divTableCell' colspan='3'>";
					echo "<H6 style='font-weight:bold;color:black'>" . __('menu_birth_details') . "</H6>";
				echo "</div>";
			echo "</div>";
	echo "</div>";
	
	//display panchang table 
	echo "<div class='divTable blueTable' style='height:40px;' id='birthDetail'>"; 
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('name') . "</div>";
			echo "<div class='divPanchang' style='font-weight:bold'>".$in_name."(id=$g_rowid)</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('gender') . "</div>";
			echo "<div class='divPanchang' style='font-weight:bold'>".translate_tamil_text($in_sex)."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			$g_age = round((strtotime($transit_date)-strtotime($chart_date))/(365*60*60*24),1);
			$vayadhotta_rasi = ceil($g_age) % 12;
			
			if($vayadhotta_rasi == 0){
				$vayadhotta_rasi = 12;
			}
			
			echo "<div class='divPanchangHeading'>" . __('birth_date') . "</div>";
			echo "<div class='divPanchang' style='font-weight:bold'>".date('d-M-Y',strtotime($chart_date))."<BR>($g_age " . __('age', 'வயது') . ")</div>";
		echo "</div>";
		
		//$g_tamil_date_arr = getTamilMonthDay($sun_house,$sun_degree);
		//$tamil_year = getTamilYear(date("Y",strtotime($chart_date)),$g_tamil_date_arr[0]);
		/*echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>தமிழ் தேதி</div>";
			//echo "<div class='divPanchang' style='font-weight:bold'>".$tamil_year.", ".$g_tamil_date_arr[0]." ".$g_tamil_date_arr[1]."</div>";
			echo "<div class='divPanchang' style='font-weight:bold'>".getTamilDate()."</div>";
		echo "</div>";
		*/
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('birth_time') . "</div>";
			echo "<div class='divPanchang'>".date('h:i:s a',strtotime($chart_time))."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('birth_place') . "</div>";
			echo "<div class='divPanchang' id='placename'>".$place."<BR>(".$lat."°, ".$lon."°)</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('weekday') . "</div>";
			echo "<div class='divPanchang'>".translate_tamil_text(explode('/',$panchang['vaaram'])[1])."</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
		echo "<div class='divPanchangHeading'>" . __('thithi') . "</div>";
		$g_thithi = explode('/',explode('[',$panchang['thithi'])[0])[1];
		
		if(strpos($panchang['thithi'],"Amavasya/அமாவாசை")===0 || strpos($panchang['thithi'],"Poornima/பௌர்ணமி")===0){
			$g_paksham = "";
			echo "<div class='divPanchang'  id='thithi' OnClick='showDetailsDiv(event,1)' style='color:blue;cursor:pointer'>".$g_thithi . $g_paksham . "<BR>". "</div>";
		}
		else{
			$g_paksham = rtrim(explode('/',$panchang['thithi'])[2],']');
			echo "<div class='divPanchang'  id='thithi' OnClick='showDetailsDiv(event,1)' style='color:blue;cursor:pointer'>".$g_thithi ." [". $g_paksham . "]" . "</div>";
		}
		echo "</div>";

		displayDetailsDiv('thi',$g_thithi_idx);
		
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('nakshatra') . "</div>";
			//echo "<div class='divPanchang'  id='nak' OnClick='showDetailsDiv(event,5)' style='color:blue;cursor:pointer'>".explode('/',$panchang['nak'])[1]."</div>";
			//echo "<div class='divPanchang'  id='nak' OnClick='showDetailsDiv(event,5)' style='color:blue;cursor:pointer'>(".(ceil($g_nak_idx/4/12)).")</div>";
			//$g_padham = explode(' ',explode('/',$panchang['nak'])[1])[1];
			echo "<div class='divPanchang'  id='nak' OnClick='showDetailsDiv(event,5)' style='color:blue;cursor:pointer'> (".($g_padham).")</div>";
		echo "</div>";
		displayDetailsDiv('nak',ceil($nak_pad_idx)/4);
		
		$yogi_arr = getYogi($panchang['yoga']);
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('yogam') . "</div>";
			echo "<div class='divPanchang' id='yogam' OnClick='showDetailsDiv(event, 3)' style='color:blue;cursor:pointer'>".$panchang['yoga']."</div>";
		echo "</div>";
		displayDetailsDiv('yogi',$g_yoga_idx);
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('karanam') . "</div>";
			$karan = explode('/',$panchang['karan'])[1];
			//echo "<div class='divPanchang' OnClick='showKaranamDiv(event)' style='color:blue;cursor:pointer'>".$karan."(".getKaranaPlanet($karan).")</div>";
			echo "<div class='divPanchang' id='karanam' OnClick='showDetailsDiv(event,2)' style='color:blue;cursor:pointer'>".$karan."(".getKaranaPlanet($karan).")</div>";
		echo "</div>";
		displayDetailsDiv('kar',$karan);
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('star_letters') . "</div>";
			echo "<div class='divPanchang'>".getStarLetters($g_nak)[0][0]."<BR>".getStarLetters($g_nak)[1][0]."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('lagna') . "</div>";
			$g_lagnam = getRasi($lagna_house-1);
			echo "<div class='divPanchang'>".translate_tamil_text($g_lagnam)."</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			if($g_age >= 0){
				$g_vayadhotta_lagna = getRasi(targetHouse($lagna_house,$vayadhotta_rasi-1));
			}
			else{
				$g_vayadhotta_lagna = __('not_applicable');
			}
			echo "<div class='divPanchangHeading'>" . __('vayadhotta_lagna') . "</div>";
			echo "<div class='divPanchang'>".translate_tamil_text($g_vayadhotta_lagna)."</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			$g_rasi = getRasi($moon_house-1);
			echo "<div class='divPanchangHeading'>" . __('rasi') . "</div>";
			echo "<div class='divPanchang' id='raasi'   OnClick='showDetailsDiv(event, 7)' style='color:blue;cursor:pointer'>" . translate_tamil_text($g_rasi) . "</div>";
		echo "</div>";
		displayDetailsDiv('rasi',"");
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('ucha') . "</div>";
			echo "<div class='divPanchang'>".translate_tamil_text($g_ucha_details)."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('neecham') . "</div>";
			echo "<div class='divPanchang'>".translate_tamil_text($g_neecha_details)."</div>";
		echo "</div>";
		$yogi_arr = getYogi($panchang['yoga']);
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('yogi_label') . "</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 3)' style='color:blue;cursor:pointer'>".translate_tamil_text($yogi_arr[1])." (".translate_tamil_text($yogi_arr[0]).")</div>";
		echo "</div>";
		displayDetailsDiv('yogi',$g_yoga_idx);
		
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('pancha_pakshi') . "</div>";
			$g_pancha_pakshi = getPanchaPakshi();
			echo "<div class='divPanchang'>".translate_tamil_text($g_pancha_pakshi)."</div>";
		echo "</div>";
		
		[$guberaStarPaadham,$guberaRasi,$guberaRasiHouse, $guberaStarIdx] = getKubera();  //$guberaRasiHouse not used as of now. It will be used if we need to show some symbold in chart
		echo "<div class='divTableRow' style='background-color:yellow'>";
			echo "<div class='divPanchangHeading'>" . __('kubera_point') . "</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 31)' style='color:blue;cursor:pointer'>" . translate_tamil_text($guberaStarPaadham) . "<BR>". translate_tamil_text($guberaRasi) . "</div>";
		echo "</div>";
		displayDetailsDiv('kubera',$guberaStarIdx);
		
		[$destiny_star, $star_idx] = calculateThalaivithiPulli($planet_starlord['சந்'][2],$planet_starlord['ரா'][2]);
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('destiny_point') . "</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 8)' style='color:blue;cursor:pointer'>" .translate_tamil_text($destiny_star) . "</div>";
			echo "</div>";
			displayDetailsDiv('destinyPoint',$star_idx);
		
		[$athrishta_star, $star_idx] = calculateAthrishtaPulli();
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('athrishta_point') . "</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 9)' style='color:blue;cursor:pointer'>" .translate_tamil_text($athrishta_star) . "</div>";
			echo "</div>";
			displayDetailsDiv('AthrishtaPoint',$star_idx);
		
		$sunPada = ceil($planet_starlord['சூரி'][2] / 3.333333);
		$moonPada = ceil($planet_starlord['சந்'][2] / 3.333333); 
		$lagnaPada = ceil($planet_starlord['லக்'][2] / 3.333333);
		
		[$star_idx,$sugaPaadham] = getSugaPaadham($sunPada, $moonPada, $lagnaPada);
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('suga_paadham') . "</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 11)' style='color:blue;cursor:pointer'>" .translate_tamil_text($sugaPaadham) . "</div>";
			echo "</div>";
			displayDetailsDiv('SugaPoint',$star_idx);
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('sunrise') . "</div>";
			echo "<div class='divPanchang'>".explode(' ',$today_sunrise)[1]."</div>";
			echo "</div>";
			echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('sunset') . "</div>";
			echo "<div class='divPanchang'>".explode(' ',$today_sunset)[1]."</div>";
			echo "</div>";
		
			echo "<div class='divTableRow'>";
				echo "<div class='divPanchangHeadingRed'>" . __('avayogi') . "</div>";
				echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 4)' style='color:blue;cursor:pointer'>".translate_tamil_text($yogi_arr[3])." (".translate_tamil_text($yogi_arr[2]).")</div>";
				echo "</div>";
			displayDetailsDiv('ayogi',$g_yoga_idx);
			echo "<div class='divTableRow'>";
				echo "<div class='divPanchangHeadingRed'>" . __('thithi_soonyam') . "</div>";
				echo "<div class='divPanchang'>".translate_tamil_text($g_thithi_soonyam_matching_arr[0])."</div>";
				echo "</div>";
		    $mudakku_star = getMudakku(1);
			$mudakku_rasi = getMudakku(2);
			$mudakku_star_idx = getMudakku(3);
						
			$mudakku_baavam = getBavam($mudakku_rasi);
			
			echo "<div class='divTableRow'>";
				echo "<div class='divPanchangHeadingRed'>" . __('mudakku') . "</div>";
				$g_mudakku_detail = translate_tamil_text($mudakku_star)." (".translate_tamil_text($mudakku_rasi).")<BR>".translate_tamil_text($mudakku_baavam)."";
				echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 6)' style='color:blue;cursor:pointer'>".$g_mudakku_detail."</div>";
				echo "</div>";
		displayDetailsDiv('mudakku',$mudakku_rasi.$mudakku_baavam);
		
		$g_asthangam_arr = getAsthangam();
			echo "<div class='divTableRow'>";
				echo "<div class='divPanchangHeadingRed'>" . __('asthangam') . "</div>";
				$asthangam_translated = array_map('translate_tamil_text', $g_asthangam_arr);
				echo "<div class='divPanchang'>".join(',',$asthangam_translated)."</div>";
				echo "</div>";
		/*echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>ராகு காலம்</div>";
			echo "<div class='divPanchang'>".$otherPanchangDetails[0]."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>எம கண்டம்</div>";
			echo "<div class='divPanchang'>".$otherPanchangDetails[2]."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>குளிகை நேரம்</div>";
			echo "<div class='divPanchang'>".$otherPanchangDetails[1]."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>வார சூலை</div>";
			echo "<div class='divPanchang'>".$otherPanchangDetails[3]."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>பரிகாரம்</div>";
			echo "<div class='divPanchang'>".$otherPanchangDetails[4]."</div>";
		echo "</div>";*/
			echo "<div class='divTableRow'>";
				echo "<div class='divPanchangHeadingRed'>" . __('chandra_ashtama_rasi') . "</div>";
				//echo "<div class='divPanchang'>".getRasi(targetHouse($moon_house,6)-1)."</div>";
				echo "<div class='divPanchang'>".translate_tamil_text(getRasi(targetHouse($moon_house-1,8)))."</div>";
				echo "</div>";
		
		[$bad_star, $remedy_star, $remedy_star_idx] = calculateDhurathrishtaPulli();
			echo "<div class='divTableRow'>";
				echo "<div class='divPanchangHeadingRed'>" . __('durathrishta_point') . "</div>";
				echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 10)' style='color:blue;cursor:pointer'>". translate_tamil_text($bad_star) . "<BR>" . __('remedy') . " - " . translate_tamil_text($remedy_star) . "</div>";
				echo "</div>";
		displayDetailsDiv('DhurathrishtaPoint',$remedy_star_idx);
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('birth_dasa') . "</div>";
			echo "<div class='divPanchang'>".map_display_text($g_dasaBalance[0])."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('current_dasa_bukthi') . "</div>";
			echo "<div class='divPanchang'>".map_display_text($g_dasaCurrent[0]) . "</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('current_dasa_influence') . "</div>";
			echo "<div class='divPanchang'>". map_display_text(getDasaInfluencers($current_dasa_bukthi['dasa'])) . "</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('current_bukthi_influence') . "</div>";
			echo "<div class='divPanchang'>". map_display_text(getDasaInfluencers($current_dasa_bukthi['bukthi'])) . "</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('birth_jamakol') . "</div>";
// prepare translated labels for heredoc interpolation
$lbl_req_gender = __('req_gender');
$opt_male = __('male','ஆண்');
$opt_female = __('female','பெண்');
$opt_other = __('other','மூன்றாம்');
$lbl_req_birth_date = __('req_birth_date');
$lbl_req_birth_time = __('req_birth_time');
$lbl_req_birth_place = __('req_birth_place');
$placeholder_search_place = __('search_place','Search place...');
$lbl_req_transit_date = __('req_transit_date');
$lbl_req_transit_time = __('req_transit_time');

// prepare translated menu labels and title for interpolation
$menu_top = __('menu_top');
$menu_birth_details = __('menu_birth_details');
$menu_d9_chart = __('menu_d9_chart');
$menu_bhava_chart = __('menu_bhava_chart');
$menu_planet_essence = __('menu_planet_essence');
$menu_thithi_yogam = __('menu_thithi_yogam');
$menu_vainasika = __('menu_vainasika');
$menu_kp_details = __('menu_kp_details');
$menu_dasa = __('menu_dasa');
$menu_transit = __('menu_transit');
$menu_varga = __('menu_varga');
$menu_ashtavarga = __('menu_ashtavarga');
$menu_wallpaper = __('menu_wallpaper');
$menu_remedies = __('menu_remedies');
$birth_horoscope = __('birth_horoscope');

echo <<<EOL
<form id="hiddenViewJamaChart" action="Jamakol_Chart.php" method="post" style="display:none;">
		  <input type="hidden" id="place" name="place" value="$in_place" required/>
		  <input type="hidden" id="question" name="question" value="$in_name Birth chart" required/>
		  <input type="hidden" id="analysis" name="analysis" value=" " required/>
		  <input type="hidden" id="in_date" name="in_date" value="$chart_date" required/>
		  <input type="hidden" id="in_time" name="in_time" value="$chart_time" required/>
		  <input type="hidden" id="lang" name="lang" required/>
		  <input type="hidden" id="in_degree" name="in_degree" required/>
		</form>
EOL;
			echo "<div class='divPanchang' OnClick='showJamakolChart();' style='color:blue;font-weight:bold;cursor:pointer'>".__('jamakol_generate')."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('birth_wallpaper') . "</div>";
			echo "<div class='divPanchang' OnClick='openWallpaper()' style='color:blue;font-weight:bold;cursor:pointer'>".__('menu_wallpaper')."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>" . __('calculation_method') . "</div>";
			echo "<div class='divPanchang'>".__('calculation_method')."</div>";
		echo "</div>";
	echo "</div></center>";
	echo "</div>";
	
}



function prepareWallpaper()
{
	global $panchang,$yogi_arr, $g_pancha_pakshi, $g_thithi, $g_paksham, $in_name;
	
	$nak = explode(' ',explode('/',$panchang['nak'])[1])[0];
	
	$target_nak = getTargetNak($nak,6); //sambaththu thaarai
	
	$karanam = explode('/',$panchang['karan'])[1];
	$yogi = $yogi_arr[1];
	$yogi_nak = $yogi_arr[0];
	
	
	$nak_sym = "images/star_symbols/".$target_nak.".jpg";
	$nak_temple = "images/star_temples/".$target_nak.".jpg";
	$nak_tree = "images/star_trees/".$target_nak.".jpg";
	
	$karanam_animal = "images/karanam_animals/".$karanam.".jpg";
	$karanam_god = "images/karanam_gods/".$karanam.".jpg";
	$yogi_planet = "images/yogi_planets/".$yogi.".png"; 
	
	$pancha_pakshi = "images/pancha_pakshi/".$g_pancha_pakshi.".jpg";
	
	if($g_paksham==""){
		$thithi_god = "images/thithi_god/".$g_thithi . ".jpg";
	}
	elseif(strpos("தேய்",$g_paksham)===0){
		$thithi_god = "images/thithi_god/".$g_thithi."_தேய்.jpg";
	}
	else{
		$thithi_god = "images/thithi_god/".$g_thithi."_வளர்.jpg";
	}
	
	if($g_paksham==""){
		$thithi_devi = "images/thithi_devi/".$g_thithi.".jpg";
	}
	elseif(strpos("தேய்",$g_paksham)===0){
		$thithi_devi = "images/thithi_devi/".$g_thithi."_தேய்.jpg";
	}
	else{
		$thithi_devi = "images/thithi_devi/".$g_thithi."_வளர்.jpg";
	}
	
	
	if(isMobileDevice())
		$requestor = "mobile";
	else
		$requestor = "desktop";

	$wallpaperTitleLabel = htmlspecialchars(__('birth_wallpaper'), ENT_QUOTES, 'UTF-8');
	$wallpaperDownloadLabel = get_current_language() === 'english' ? 'Download PDF' : 'PDF பதிவிறக்கம்';
	$wallpaperCloseLabel = get_current_language() === 'english' ? 'Close' : 'மூடு';
	$wallpaperReason = function($key, $values) {
		$values = array_map('translate_text', $values);
		return htmlspecialchars(vsprintf(__($key), $values), ENT_QUOTES, 'UTF-8');
	};
	$wallpaperReasonNakSymbol = $wallpaperReason('wallpaper_reason_nak_symbol', array($target_nak, $nak));
	$wallpaperReasonNakTemple = $wallpaperReason('wallpaper_reason_nak_temple', array($target_nak, $nak));
	$wallpaperReasonNakTree = $wallpaperReason('wallpaper_reason_nak_tree', array($target_nak, $nak));
	$wallpaperReasonKaranam = $wallpaperReason('wallpaper_reason_karanam', array($karanam));
	$wallpaperReasonYogi = $wallpaperReason('wallpaper_reason_yogi', array($yogi, $yogi_nak));
	$wallpaperReasonPakshi = $wallpaperReason('wallpaper_reason_pakshi', array($nak, $g_pancha_pakshi));
	$wallpaperReasonThithi = $wallpaperReason('wallpaper_reason_thithi', array($g_thithi));
	
echo <<<EOL
	
  
	<div class="wallpaper" id='wallpaper' role='dialog' aria-modal='true' aria-label='$wallpaperTitleLabel' style="display:none;position:fixed;margin:0px;top:0px;left:0px;background-color:white;z-index:999;width:100%;height:98%">
		<div class="x medium wallpaper-toolbar">
			<button type='button' class='wallpaper-download-button' data-app-pdf-trigger='exclude' onclick="requestBirthChartPdf('birth_chart_wallpaper', this)">$wallpaperDownloadLabel</button>
			<button type='button' class='wallpaper-close-button' onclick='closeWallpaper()'>$wallpaperCloseLabel</button>
		</div>
		<div class="wallpaper_container" id="wallpaper_container">
			<div class="wallpaper_item b"><span class="wallpaper_item_title">$target_nak குறியீடு</span><img class="wallpaper_img" src="$nak_sym" /><small class="wallpaper_reason">$wallpaperReasonNakSymbol</small></div>
			<div class="wallpaper_item b"><span class="wallpaper_item_title">$target_nak கோவில்</span><img class="wallpaper_img" src="$nak_temple" /><small class="wallpaper_reason">$wallpaperReasonNakTemple</small></div>
			<div class="wallpaper_item b"><span class="wallpaper_item_title">$target_nak மரம்</span><img class="wallpaper_img" src="$nak_tree" /><small class="wallpaper_reason">$wallpaperReasonNakTree</small></div>
			<div class="wallpaper_item b"><span class="wallpaper_item_title">$karanam கரண தெய்வம்</span><img class="wallpaper_img" src="$karanam_god" /><small class="wallpaper_reason">$wallpaperReasonKaranam</small></div>
			<div class="wallpaper_item b"><span class="wallpaper_item_title">$karanam கரண விலங்கு</span><img class="wallpaper_img" src="$karanam_animal" /><small class="wallpaper_reason">$wallpaperReasonKaranam</small></div>
			<div class="wallpaper_item b"><span class="wallpaper_item_title">யோகி $yogi ($yogi_nak)</span><img class="wallpaper_img" src="$yogi_planet" /><small class="wallpaper_reason">$wallpaperReasonYogi</small></div>
			<div class="wallpaper_item b"><span class="wallpaper_item_title">பஞ்ச பக்ஷி ($g_pancha_pakshi)</span><img class="wallpaper_img" src="$pancha_pakshi" /><small class="wallpaper_reason">$wallpaperReasonPakshi</small></div>
			<div class="wallpaper_item b"><span class="wallpaper_item_title">$g_thithi தேவதை</span><img class="wallpaper_img" src="$thithi_god" /><small class="wallpaper_reason">$wallpaperReasonThithi</small></div>
			<div class="wallpaper_item b"><span class="wallpaper_item_title">$g_thithi நித்யா தேவி</span><img class="wallpaper_img" src="$thithi_devi" /><small class="wallpaper_reason">$wallpaperReasonThithi</small></div>
		  </div>
	</div>
EOL;

	echo '<script type="text/javascript">updateChartPicture("'.$karanam_animal.'","'.$karanam_god.'","'.$yogi_planet.'","'.$pancha_pakshi.'");</script>';
}

function getTargetNak($inStar, $in_count){		
	$star_arr = array("அசுவினி","பரணி","கிருத்திகை","ரோகிணி","மிருகசிரீஷம்","திருவாதிரை","புனர்பூசம்","பூசம்","ஆயில்யம்","மகம்","பூரம்","உத்திரம்","ஹஸ்தம்","சித்திரை","சுவாதி","விசாகம்","அனுஷம்","கேட்டை","மூலம்","பூராடம்","உத்திராடம்","திருவோணம்","அவிட்டம்","சதயம்","பூரட்டாதி","உத்திரட்டாதி","ரேவதி");
		
	$start_pos = array_search($inStar,$star_arr);
	$target_pos = $start_pos+$in_count;
	
	/*
	if($start_pos > 1 && $start_pos>$target_pos){
		$target_star = $star_arr[27-$start_pos+$target_pos+1];
	}
	else{
		$target_star = $star_arr[$target_pos-$start_pos+1];
	}*/
	
	if($target_pos > 27){
		$final_pos = $target_pos - 27 - 1;
	}
	else{
		$final_pos = $target_pos - 1 ;
	}
	
	debug("start_pos=$start_pos   target_pos=$target_pos   final_pos=$final_pos");
	
	return $star_arr[$final_pos];
}

//This displays star lord button for transit planets
function displayTransitStartLordButton()
{	
	$class_name = 'actionBtnTransit';
	$starlord_function = 'showStarLordTable_transit()';

	echo "<center><div class='divTable blueTable' style='height:auto;display:none' id='buttons'>"; 
		echo "<div class='divTableRow'>";
			echo <<<EOL
				<div class="divMenu" style="width:50%">
					<button type="button" class='$class_name' id="starlord" name="starlord" onclick="$starlord_function">கோ நட் சாரம்</button>
				</div>
				<div class="divMenu" style="width:50%">
					<button type="button" class='$class_name' id="navamsam" name="navamsam" onclick="showNavamsam()">நவாம்சம்</button>
				</div>
EOL;
		echo "</div>";
	echo "</div>";
	
	displayStarLard_transit();
}



function displayNavamsam()
{
	global $g_navamsam_arr, $language;
	
	// prepare array for display; map Tamil tokens to English if needed
	$display_navamsam_arr = $g_navamsam_arr;
	if (isset($language) && $language === 'english') {
		for ($i = 0; $i < count($display_navamsam_arr); $i++) {
			if (!empty($display_navamsam_arr[$i])) {
				$display_navamsam_arr[$i] = map_display_text($display_navamsam_arr[$i]);
			}
		}
	}

	$navamsam_title = __('menu_d9_chart');
	echo <<<EOL
	<div class="divTable blueTable" id="d9_chart" style='display:table'>
		
		<div class="divTableBody">
			<div class="divTableRow">
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
			</div>
			<div class="divTableRow">
					<div class="divTableDummyCell"></div>
					<div class="divTableCell">$display_navamsam_arr[11]</div>
					<div class="divTableCell">$display_navamsam_arr[0]</div>
					<div class="divTableCell">$display_navamsam_arr[1]</div>
					<div class="divTableCell">$display_navamsam_arr[2]</div>
					<div class="divTableDummyCell"></div>
			</div>
			<div class="divTableRow">
					<div class="divTableDummyCell"></div>
					<div class="divTableCell">$display_navamsam_arr[10]</div>
					<div class="divTableCenterCell birth-chart-center-anchor"><span class="birth-chart-center-title">$navamsam_title</span></div>
					<div class="divTableCenterCell"></div>
					<div class="divTableCell">$display_navamsam_arr[3]</div>
					<div class="divTableDummyCell"></div>
			</div>
			<div class="divTableRow">
					<div class="divTableDummyCell"></div>
					<div class="divTableCell">$display_navamsam_arr[9]</div>
					<div class="divTableCenterCell"></div>
					<div class="divTableCenterCell"></div>
					<div class="divTableCell">$display_navamsam_arr[4]</div>
					<div class="divTableDummyCell"></div>
			</div>
			<div class="divTableRow">
					<div class="divTableDummyCell"></div>
					<div class="divTableCell">$display_navamsam_arr[8]</div>
					<div class="divTableCell">$display_navamsam_arr[7]</div>
					<div class="divTableCell">$display_navamsam_arr[6]</div>
					<div class="divTableCell">$display_navamsam_arr[5]</div>
					<div class="divTableDummyCell"></div>
			</div>
			<div class="divTableRow">
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
					<div class="divTableDummyCell"></div>
			</div>
		</div>	
	</div>

EOL;
}


function prepareBukthiTable(){
	global $dasa_lord, $g_dasaCurrent, $g_bukthi_arr;
	$bukthi_arr = array();
	
	$dasa_lord = explode('-',$g_dasaCurrent[0])[0];
	$dasa_lord = $dasa_lord . "/";

	foreach($g_bukthi_arr as $bukthi => $data){
	if(mb_strpos($bukthi,$dasa_lord)===0){
			$bukthi_arr[$bukthi] = $data;
		}
	}
	
	return $bukthi_arr;
}

$conn = dbConnect($conn);

startSqlTxn($conn);

if($DEBUG==0){
	try {
		$sql="CREATE TEMPORARY TABLE `input_data` (
		  `in_sunrise` datetime NOT NULL,
		  `in_sunset` datetime NOT NULL,
		  `in_sunrise_tom` datetime NOT NULL,
		  `in_sunset_prev` datetime NOT NULL,
		  `in_chart_date` date NOT NULL,
		  `in_chart_time` datetime NOT NULL,
		  `in_place` varchar(20) NOT NULL,
		  `in_timezone` time NOT NULL
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

		if($res=mysqli_query($conn, $sql)){
			if($DEBUG==1){ echo "CREATE TEMPORARY TABLE executed"; }
		} else{
			echo "ERROR: Could not able to execute $sql. " . mysqli_error($conn);
		}
		
		/* If code reaches this point without errors then commit the data in the database */
		commitSqlTxn($conn);	
	}catch (mysqli_sql_exception $exception) {
		mysqli_rollback($mysqli);

		throw $exception;
	}	

	try {
		$sql="CREATE TEMPORARY TABLE `temp_data` (
		  `house` tinyint(4) NOT NULL,
		  `outside` varchar(20) DEFAULT NULL,
		  `inside` varchar(250) DEFAULT NULL,
		  `start_time` datetime NOT NULL,
		  `end_time` datetime NOT NULL
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";


		if($res=mysqli_query($conn, $sql)){
			if($DEBUG==1){ echo "CREATE TEMPORARY TABLE executed"; }
		} else{
			echo "ERROR: Could not able to execute $sql. " . mysqli_error($conn);
		}
		
		/* If code reaches this point without errors then commit the data in the database */
		commitSqlTxn($conn);	
	}catch (mysqli_sql_exception $exception) {
		mysqli_rollback($mysqli);

		throw $exception;
	}
}


$sql = "SELECT Latitude, Longitude, GMT_offset, GMT_offset_dsl,country FROM world_cities WHERE Place="."'".$place."'"." AND TZ="."'".$TZ."'";

$result = $conn->query($sql);

if ($result === false) {
	error_log('Birth chart place lookup failed: ' . $conn->error);
	http_response_code(500);
	exit('Unable to load birth place details. Please try again later.');
}

if ($result->num_rows === 0) {
	http_response_code(422);
	exit('The selected birth place and time zone could not be found. Please select a place from the suggestions and submit again.');
}

while($row = $result->fetch_assoc()) {
	$lat = $row["Latitude"];
	$lon = $row["Longitude"];
	$gmt_offset = $row["GMT_offset"];
	$gmt_offset_dst=$row["GMT_offset_dsl"];
	$country=$row["country"];
}

try {
	new DateTimeZone($TZ);
} catch (Exception $exception) {
	http_response_code(422);
	exit('The selected birth place has an invalid time zone. Please select a place from the suggestions and submit again.');
}

$_SESSION['birth_chart_input'] = [
	'num' => $num,
	'nPlace' => $in_place,
	'nName' => $in_name,
	'nSex' => $in_sex,
	'nTime' => $chart_time,
	'nDate' => $chart_date,
	'nRowid' => $g_rowid,
	'hNotes' => $g_notes,
];
foreach (['nTrDate', 'nTrTime'] as $field) {
	if (isset($birth_chart_input[$field])) {
		$_SESSION['birth_chart_input'][$field] = $birth_chart_input[$field];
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
echo "Country:" . $country."<BR>";
echo "TZ: " . $TZ ."<BR>";
}

date_default_timezone_set($TZ);

if($default_save){ //save it to DB and show the chart
	//$url = 'saveChartMultiple.php?name=' . $in_name . '&place=' . $in_place . '&date=' . $chart_date . '&time=' . $chart_time . '&sex=' . $in_sex . '&phone=' . $phone . '&charttype=b&savemode=0&default_save=1';
	$url = 'saveChartMultiple.php?name=' . urlencode($in_name)
     . '&place=' . urlencode($in_place)
     . '&date=' . urlencode($chart_date)
     . '&time=' . urlencode($chart_time)
     . '&sex=' . urlencode($in_sex)
     . '&phone=' . urlencode($phone)
     . '&charttype=b&savemode=0&default_save=1';
	echo "<script>window.location='$url';</script>";
}

// Create a DateTime object for the chart date
$chart_date_obj = new DateTime($chart_date);

// Check if DST is active for the given date and timezone
if ($chart_date_obj->format('I') == 1) { // DST is active
    debug('<br>Picking daylight savings ' . $gmt_offset_dst);
    list($hour, $min) = explode(':', $gmt_offset_dst);
    $offset = (int)$hour + (int)$min / 60;
    $tz_offset = $gmt_offset_dst;
} else { // DST is not active
    list($hour, $min) = explode(':', $gmt_offset);
    $offset = (int)$hour + (int)$min / 60;
    $tz_offset = $gmt_offset;
}

// ------- Swiss ephemeris // ------- 

$date = date("d.m.Y",strtotime($chart_date));
$time = date("H:i:s",strtotime($chart_time));
$datetime = $date . " " . $time;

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

$next_day=date("Y-m-d",strtotime($chart_date. ' + 1 days'));
$previous_day=date("Y-m-d",strtotime($chart_date. ' - 1 days'));

$today_sunrise = $chart_date . " " . getSunrise(strtotime($chart_date),floatval($lat), floatval($lon));
$today_sunset = $chart_date . " " .  getSunset(strtotime($chart_date),floatval($lat), floatval($lon));
$tomo_sunrise = $next_day . " " .  getSunrise(strtotime($next_day),floatval($lat), floatval($lon));
$prev_sunset = $previous_day . " " .  getSunset(strtotime($previous_day),floatval($lat), floatval($lon));

debug("CHART date=".$chart_date);
debug("CHART TIME=".$chart_time);
debug("CHART SUNRISE=".date("H:i:s",strtotime($today_sunrise)));
debug("CHART SUNSET=".date("H:i:s",strtotime($today_sunset)));

// find if it's day or night for mandhi calculation
if(strtotime($datetime) >= strtotime($today_sunrise) && strtotime($datetime) <= strtotime($today_sunset)) {
	$day=1;
}else {
	$day=0;
}

debug("DAY=" . $day);

/*
Housing system options
A  equal\n\
B  Alcabitius\n\
C  Campanus\n\
D  equal / MC\n\
E  equal = A\n\
F  Carter poli-equatorial\n\
G  36 Gauquelin sectors\n\
H  horizon / azimuth\n\
I  Sunshine\n\
i  Sunshine alternative\n\
K  Koch\n\
L  Pullen S-delta\n\
M  Morinus\n\
N  Whole sign, Aries = 1st house\n\
O  Porphyry\n\
P  Placidus\n\
Q  Pullen S-ratio\n\
R  Regiomontanus\n\
S  Sripati\n\
T  Polich/Page (\"topocentric\")\n\
U  Krusinski-Pisa-Goelzer\n\
V  equal Vehlow\n\
W  equal, whole sign\n\
X  axial rotation system/ Meridian houses\n\
Y  APC houses\n\
*/

//$h_sys='P';
$h_sys='V';

/*-sid<option> ayanamsam
 number of ayanamsha method:\n\
0 for Fagan/Bradley\n\
1 for Lahiri\n\
2 for De Luce\n\
3 for Raman\n\
4 for Usha/Shashi\n\
5 for Krishnamurti\n\
6 for Djwhal Khul\n\
7 for Yukteshwar\n\
8 for J.N. Bhasin\n\
9 for Babylonian/Kugler 1\n\
10 for Babylonian/Kugler 2\n\
11 for Babylonian/Kugler 3\n\
12 for Babylonian/Huber\n\
13 for Babylonian/Eta Piscium\n\
14 for Babylonian/Aldebaran = 15 Tau\n\
15 for Hipparchos\n\
16 for Sassanian\n\
17 for Galact. Center = 0 Sag\n\
18 for J2000\n\
19 for J1900\n\
20 for B1950\n\
21 for Suryasiddhanta\n\
22 for Suryasiddhanta, mean Sun\n\
23 for Aryabhata\n\
24 for Aryabhata, mean Sun\n\
25 for SS Revati\n\
26 for SS Citra\n\
27 for True Citra\n\
28 for True Revati\n\
29 for True Pushya (PVRN Rao)\n\
30 for Galactic (Gil Brand)\n\
31 for Galactic Equator (IAU1958)\n\
32 for Galactic Equator\n\
33 for Galactic Equator mid-Mula\n\
34 for Skydram (Mardyks)\n\
35 for True Mula (Chandra Hari)\n\
36 Dhruva/Gal.Center/Mula (Wilhelm)\n\
37 Aryabhata 522\n\
38 Babylonian/Britton\n\
39 Vedic/Sheoran\n\
40 Cochrane (Gal.Center = 0 Cap)\n\
41 Galactic Equator (Fiorenza)\n\
42 Vettius Valens\n\
43 Lahiri 1940\n\
44 Lahiri VP285 (1980)\n\
45 Krishnamurti VP291\n\
46 Lahiri ICRC\n\

-p<planet bodies>
  single body numbers/letters:\n\
        0 Sun (character zero)\n\
        1 Moon (character 1)\n\
        2 Mercury\n\
        3 Venus\n\
        4 Mars\n\
        5 Jupiter\n\
        6 Saturn\n\
        7 Uranus\n\
        8 Neptune\n\
        9 Pluto\n\
        m mean lunar node\n\
        t true lunar node\n\
        n nutation\n\
        o obliquity of ecliptic\n\
	q delta t\n\
	y time equation\n\
	b ayanamsha\n\
        A mean lunar apogee (Lilith, Black Moon) \n\
        B osculating lunar apogee \n\
        c intp. lunar apogee \n\
        g intp. lunar perigee \n\
        C Earth (in heliocentric or barycentric calculation)\n\
*/

// Define file path to save output
$filePath = 'output.txt';

if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
	debug('RUNNING ON WINDOWS');
	
	//exec ("swetest -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $output);
	//64 version runs little faster
	//exec ("swetest64 -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $output);  // t - true node
	exec ("swetest64 -edir$libPath -b$date -ut$time -p0123456m -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $output); // m - mean node
	debug("<BR>swetest64 -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys</BR>");
} else {
	debug('RUNNING ON LINUX');
	
	//on linux
	//exec ("swetest -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $output);  // t - true node
	exec ("swetest -edir$libPath -b$date -ut$time -p0123456m -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $output); // m - mean node
	debug("<BR>swetest -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys</BR>");
}

debug("swetest64 -edir$libPath -b$date -ut$time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys");

# OUTPUT ARRAY
# Planet Name, Planet Degree, Planet Speed per day
 
if($DEBUG==1){ 
	var_dump($output);
}

planetSort($output);

$count=0;
foreach ($output as $key => $line)
  {
	global $ragu_house,$transit_sun_degree, $transit_sun_house;
	$count=$count+1;
    $row = explode(',',$line);
	
	if($DEBUG==1){ var_dump($row);}
    
	if($count>8 && $count!=21) {
		if($count > 8 and $count <= 20){
			$house = preg_replace('!\s+!', ' ', $row[0]);
			$house = preg_replace('!\s+!', ' ', $row[0]);
			$house = explode(' ',$house)[1];
			$g_bhava_arr[$house-1] = array(round((float)trim($row[1]),4),DECtoDMS(fmod($row[1],30.0)));
			array_push($g_bhava_arr[$house-1],"");
		}
		
		continue;
	}
	
	//$sw_planet[$key] = $row[0];
    $tot_degree[$key] = $row[1];
	
	$sw_house[$key] = (int)((float)$tot_degree[$key]/30.0);
	
	//$sw_degree[$key] = DECtoDMS(round($tot_degree[$key] - $sw_house[$key]*30,2));
	
	//$sw_degree[$row[0]] = DECtoDMS(round($tot_degree[$key] - $sw_house[$key]*30,2));
	$sw_degree[$row[0]] = round($tot_degree[$key] - $sw_house[$key]*30,2);
	
	$planetDeg_default[$row[0]][0] = (float)($row[2]);	
	
    if($count!=21){
		$sw_dir[$key] = ($row[2] > 0) - ($row[2] < 0);
	}
	
	if($sun_house==0 and strpos($row[0],'Sun')===0){
		$sun_house = (int)($tot_degree[$key]/30)+1;
		$sun_degree = getDegree(round(($tot_degree[$key] - $sw_house[$key]*30.0),2));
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
	//if(strpos($row[0],"true Node")===0){ // using === because this strpos returns 0 when true Node found and also false(0) when it's not found. So we need to use ===
	if(strpos($row[0],"mean Node")===0){ // using === because this strpos returns 0 when mean Node found and also false(0) when it's not found. So we need to use ===
		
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

$sw_planet = updatePlanet($sw_planet,$sw_dir, $ragu_house);

// ------- Swiss ephemeris -------------

if($DEBUG==1){
	echo "HOUR:" . $hour."<BR>";
	echo "MIN:" . $min."<BR>";
	echo "OFFSET:" . $offset."<BR>";
	echo "PLACE:" . $place."<BR>";
	echo "tz offset :" . $tz_offset."<BR>";
}

// Update Mandhi
$sw_planet = updateMandhi($sw_planet,$sw_planet,$sun_degree,$day,$dayofweek,$sun_house);

if($DEBUG==1){
	var_export($sw_planet);
}

$sw_planet = updateUpaGraha($sun_degree);

//Update planet symbol in Jama planets (tr_sw_planet)
//$tr_sw_planet = updateSymbols($tr_sw_planet);

//Update planet strengths
$sw_planet = updateStrength($sw_planet);

// Transit positions are calculated by transit_positions_api.php when the user shows transit.
$transit_date = date('Y-m-d');
$transit_time = date('H:i:s');
$Transit_Planet_degree = '';

$chartdate=date("d/m/Y",strtotime($chart_date));

$Planet_degree=displayDegree($sw_degree); 

//$sw_degree = sortDegree($sw_degree);
$sw_planet = sortDegree($sw_planet);

updateIndhuLagna();

/* panchang data creation 

$p = new Panchang();
$dd = date("d",strtotime($chart_date));
$mm = date("m",strtotime($chart_date));
$yy = date("Y",strtotime($chart_date));
$hh = date("H",strtotime($chart_time));
$mn = date("i",strtotime($chart_time));

//echo "$dd-$mm-$yy-$hh-$mn";

$temp = explode(":",$tz_offset,-1);

$zhh = $temp[0];
$zmn = $temp[1];

$hr = $hh + $mn/60.0;
$zhr = $zhh + $zmn/60.0;

$data = $p->calcPanchanga($dd, $mm, $yy, $hr, $zhr);

foreach($data as $key => $value){
	$panchang[$key] = $value;
}*/

calculatePanchang();
//calculateBirthPanchang();
$thithi_soonyam_arr = updateThithiSoonyam($panchang["thithi"]);

// Prepare translated display arrays for dynamic chart text (uses lang/translate_text)
$tr_sw_planet_disp = $tr_sw_planet;
$sw_planet_disp = $sw_planet;
$g_thithi_soonyam_arr_disp = $g_thithi_soonyam_arr;

// English-language support: convert Tamil planet abbreviations to short English forms
if (isset($language) && $language === 'english') {
    $planet_map = [
		'#அர்த' => '#Ar',
		'#தூம' => '#Dh',
		'#பரி' => '#Pa',
		'#கால' => '#Ka',
		'#மிரு' => '#Mr',
		'#உகே' => '#Uk',
		'#வியா' => '#Vy',
		'#இந்ர' => '#In',
        'சூரி' => 'Su',
        'சந்' => 'Mo',
        'செ' => 'Ma',
        'சுக்' => 'Ve',
        'புத' => 'Me',
        'குரு' => 'Ju',
        'சனி' => 'Sa',
        'ரா' => 'Ra',
        'கே' => 'Ke',
        'லக்' => 'Asc',
		'மா' => 'md'
		
    ];
    for ($i = 0; $i < count($sw_planet_disp); $i++) {
        // skip entries starting with '#' to prevent partial replacements
        if (!empty($sw_planet_disp[$i]) && $sw_planet_disp[$i][0] !== '#') {
            foreach ($planet_map as $tamil => $english) {
                $sw_planet_disp[$i] = str_replace($tamil, $english, $sw_planet_disp[$i]);
            }
            $sw_planet_disp[$i] = str_replace('(வ)', '(R)', $sw_planet_disp[$i]);
        }
        if (!empty($tr_sw_planet_disp[$i]) && $tr_sw_planet_disp[$i][0] !== '#') {
            foreach ($planet_map as $tamil => $english) {
                $tr_sw_planet_disp[$i] = str_replace($tamil, $english, $tr_sw_planet_disp[$i]);
            }
            $tr_sw_planet_disp[$i] = str_replace('(வ)', '(R)', $tr_sw_planet_disp[$i]);
        }
    }
} elseif (function_exists('map_display_text')) {
    // For display only: map Tamil tokens (from en.php) to short English abbreviations
    for ($i = 0; $i < 12; $i++) {
        if (isset($tr_sw_planet[$i])) $tr_sw_planet_disp[$i] = map_display_text($tr_sw_planet[$i]);
        if (isset($sw_planet[$i])) $sw_planet_disp[$i] = map_display_text($sw_planet[$i]);
        if (isset($g_thithi_soonyam_arr[$i])) $g_thithi_soonyam_arr_disp[$i] = map_display_text($g_thithi_soonyam_arr[$i]);
    }
} elseif (function_exists('translate_text')) {
    // Fallback to translate_text if map_display_text not available
    for ($i = 0; $i < 12; $i++) {
        if (isset($tr_sw_planet[$i])) $tr_sw_planet_disp[$i] = translate_text($tr_sw_planet[$i]);
        if (isset($sw_planet[$i])) $sw_planet_disp[$i] = translate_text($sw_planet[$i]);
        if (isset($g_thithi_soonyam_arr[$i])) $g_thithi_soonyam_arr_disp[$i] = translate_text($g_thithi_soonyam_arr[$i]);
    }
}

echo <<<EOL
	<div class="title"></div>
		<div class='column-menu' id='column-menu'>
EOL;
			displayUserInfo($_SESSION['userinfo']);
echo <<<EOL
			<div class='desktop'>
				<button type="button" class='menu' onClick='window.open("index.php","_self")'>Home</button>
				<button type="button" class='menu' onClick='window.open("Birth_input.php","_self")'>New Birth Chart</button>
				<button type="button" class='menu' onClick='window.open("birthChartDisplay.php","_self")'>Birth Chart history</button>
			</div>
			<div class='mobile'>
EOL;
			//displayUserInfoMobile($_SESSION['userinfo']);
			include "birthChartMenu_mobile.php";

			
			if(strcmp($in_sex,"ஆண்")==0){
				$m_selection="selected";
				$f_selection="";
				$o_selection="";
			}
			elseif(strcmp($in_sex,"பெண்")==0){
				$f_selection="selected";
				$m_selection="";
				$o_selection="";
			}
			elseif(strcmp($in_sex,"மூன்றாம்")==0){
				$f_selection="";
				$m_selection="";
				$o_selection="selected";
			}
			else{
				$m_selection="selected";
				$o_selection="";
				$f_selection="";
			}

$menu_jump_to_section = __('menu_jump_to_section');
$notes_label = translate_text('குறிப்புகள்');
$birth_chart_tablist_label = htmlspecialchars(__('birthchart_tablist_label'), ENT_QUOTES, 'UTF-8');
$birth_chart_tab_summary = htmlspecialchars(__('tab.summary'), ENT_QUOTES, 'UTF-8');
$birth_chart_tab_chart = htmlspecialchars(__('birthchart_tab_chart'), ENT_QUOTES, 'UTF-8');
$birth_chart_tab_time = htmlspecialchars(__('birthchart_tab_time'), ENT_QUOTES, 'UTF-8');
$birth_chart_tab_remedies = htmlspecialchars(__('tab.remedies'), ENT_QUOTES, 'UTF-8');
$birth_summary_name_label = __('name');
$birth_summary_date_label = __('birth_date');
$birth_summary_time_label = __('birth_time');
$birth_summary_place_label = __('birth_place');
$birth_summary_name = htmlspecialchars(trim((string)$in_name), ENT_QUOTES, 'UTF-8');
$birth_summary_date = htmlspecialchars(trim((string)$chart_date), ENT_QUOTES, 'UTF-8');
$birth_summary_time = htmlspecialchars(trim((string)$chart_time), ENT_QUOTES, 'UTF-8');
$birth_summary_place = htmlspecialchars(trim((string)$place), ENT_QUOTES, 'UTF-8');
$edit_birth_details_label = get_current_language() === 'english'
	? 'Edit birth details'
	: 'பிறப்பு விவரங்களைத் திருத்து';
$edit_transit_details_label = get_current_language() === 'english'
	? 'Edit transit date and time'
	: 'கோட்சார தேதி மற்றும் நேரத்தைத் திருத்து';
$transit_summary = htmlspecialchars(
	date('d-m-Y', strtotime((string)$transit_date)) . ' ' . date('h:i A', strtotime((string)$transit_time)),
	ENT_QUOTES,
	'UTF-8'
);
$transit_range_aria_label = get_current_language() === 'english'
	? 'Transit date, one year before to one year after, one-day steps'
	: 'கோட்சார தேதி: ஒரு ஆண்டு முன் முதல் ஒரு ஆண்டு பின் வரை, ஒரு நாள் நகர்வு';
$transit_range_aria_label = htmlspecialchars($transit_range_aria_label, ENT_QUOTES, 'UTF-8');
$transit_range_earlier_label = get_current_language() === 'english' ? '1 year earlier' : 'ஓராண்டு முன்';
$transit_range_later_label = get_current_language() === 'english' ? '1 year later' : 'ஓராண்டு பின்';
$transit_previous_day_label = get_current_language() === 'english' ? 'Previous day' : 'முந்தைய நாள்';
$transit_next_day_label = get_current_language() === 'english' ? 'Next day' : 'அடுத்த நாள்';
$transit_previous_day_label = htmlspecialchars($transit_previous_day_label, ENT_QUOTES, 'UTF-8');
$transit_next_day_label = htmlspecialchars($transit_next_day_label, ENT_QUOTES, 'UTF-8');
$transit_edit_label = htmlspecialchars($edit_transit_details_label, ENT_QUOTES, 'UTF-8');
$transit_date_value = htmlspecialchars((string)$transit_date, ENT_QUOTES, 'UTF-8');
$transit_time_value = htmlspecialchars((string)$transit_time, ENT_QUOTES, 'UTF-8');
$transit_api_latitude = htmlspecialchars((string)$lat, ENT_QUOTES, 'UTF-8');
$transit_api_longitude = htmlspecialchars((string)$lon, ENT_QUOTES, 'UTF-8');
$transit_api_timezone = htmlspecialchars((string)$TZ, ENT_QUOTES, 'UTF-8');
$full_pdf_label = htmlspecialchars(__('pdf_full_version'), ENT_QUOTES, 'UTF-8');
echo <<<EOL
			</div>
		</div>
		<nav class="birth-report-navigation" id="jumpDropdown" aria-label="$menu_jump_to_section">
			<div class="birth-chart-summary-wrap">
				<div class="birth-chart-summary" role="group" aria-label="$birth_horoscope" aria-hidden="true">
					<div class="birth-chart-summary-item"><span>$birth_summary_name_label</span><strong>$birth_summary_name</strong></div>
					<div class="birth-chart-summary-item"><span>$birth_summary_date_label</span><strong>$birth_summary_date</strong></div>
					<div class="birth-chart-summary-item"><span>$birth_summary_time_label</span><strong>$birth_summary_time</strong></div>
					<div class="birth-chart-summary-item"><span>$birth_summary_place_label</span><strong>$birth_summary_place</strong></div>
				</div>
				<div class="bc-profile-compact" id="bcProfileCompact" role="group" aria-label="$birth_horoscope">
					<strong aria-label="$birth_summary_name_label: $birth_summary_name" title="$birth_summary_name">$birth_summary_name</strong>
					<span aria-label="$birth_summary_date_label: $birth_summary_date, $birth_summary_time_label: $birth_summary_time, $birth_summary_place_label: $birth_summary_place" title="$birth_summary_date, $birth_summary_time, $birth_summary_place">$birth_summary_date, $birth_summary_time · $birth_summary_place</span>
				</div>
				<button type="button" class="birth-detail-edit-toggle" aria-label="$edit_birth_details_label" title="$edit_birth_details_label" aria-expanded="false" aria-controls="birthEditFields" onclick="toggleChartEditor(this, 'birthEditFields');">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path d="M12 20h9"></path>
						<path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path>
					</svg>
				</button>
				<div class="birth-edit-fields" id="birthEditFields" hidden>
					<div class="birth-edit-field">
						<label for="name">$lbl_req_name</label>
						<input type="text" name="name" id="name" form="updateChart" autocomplete="off" placeholder="Enter name..." onfocus="this.value='$in_name'" onblur="nameOnBlur();" value="$in_name">
					</div>
					<div class="birth-edit-field">
						<label for="sex">$lbl_req_gender</label>
						<select name="sex" id="sex" form="updateChart">
							<option value="ஆண்" $m_selection>&#128104;$opt_male</option>
							<option value="பெண்" $f_selection>&#128105;$opt_female</option>
							<option value="மூன்றாம்" $o_selection>$opt_other</option>
						</select>
					</div>
					<div class="birth-edit-field">
						<label for="nDate">$lbl_req_birth_date</label>
						<input type="date" id="nDate" name="nDate" form="updateChart" value="$chart_date">
					</div>
					<div class="birth-edit-field">
						<label for="nTime">$lbl_req_birth_time</label>
						<input type="time" id="nTime" name="nTime" form="updateChart" step="1" value="$chart_time">
					</div>
					<div class="birth-edit-field birth-edit-place-field">
						<label for="chartPlace">$lbl_req_birth_place</label>
						<div class="search-box">
							<input type="text" name="place" id="chartPlace" form="updateChart" autocomplete="off" placeholder="$placeholder_search_place" onfocus="this.value=''" onblur="placeOnBlur();" value="$in_place">
							<div class="result"></div>
						</div>
					</div>
					<div class="birth-edit-save-row">
						<button type="button" class="actionBtn" id="saveBirthDetails" onclick="saveChart(true);">$saveBtnTxt</button>
					</div>
				</div>
			</div>
			<div class="bc-nav" id="bcNav">
				<div class="bc-nav-group-row">
					<div class="bc-view-viewport">
						<div class="bc-view-tabs" id="bcViewTabs" role="tablist" aria-label="$birth_chart_tablist_label">
							<button type="button" class="bc-view-tab" id="bcViewTab-summary" role="tab" aria-selected="true" aria-controls="birthReportView-summary" data-view="summary" tabindex="0">$birth_chart_tab_summary</button>
							<button type="button" class="bc-view-tab" id="bcViewTab-chart" role="tab" aria-selected="false" aria-controls="birthReportView-chart" data-view="chart" tabindex="-1">$birth_chart_tab_chart</button>
							<button type="button" class="bc-view-tab" id="bcViewTab-time" role="tab" aria-selected="false" aria-controls="birthReportView-time" data-view="time" tabindex="-1">$birth_chart_tab_time</button>
							<button type="button" class="bc-view-tab" id="bcViewTab-remedies" role="tab" aria-selected="false" aria-controls="birthReportView-remedies" data-view="remedies" tabindex="-1">$birth_chart_tab_remedies</button>
						</div>
					</div>
					<button type="button" class="birth-chart-full-pdf-button hide-in-pdf" data-app-pdf-trigger="exclude" aria-label="$full_pdf_label" title="$full_pdf_label" onclick="downloadFullBirthChartPdf(this)">
						<i class="fa fa-file-pdf-o" aria-hidden="true"></i>
						<span>$full_pdf_label</span>
					</button>
				</div>
			</div>
		</nav>
		<div class='column-body'>
EOL;

echo <<<EOL
			<center><P style="color:#660000;font-weight:bold; font-size:16px; text-align:center; background-color:white;width:200px;margin-top: 50px;">$birth_horoscope</P></center>
			<div class="transit-date-control hide-in-pdf" id="transitDateControl">
				<div class="transit-date-control-header">
					<button type="button" class="transit-date-step" id="transitDatePrevious" aria-label="$transit_previous_day_label" onclick="stepTransitDate(-1)">−</button>
					<div class="transit-date-control-copy">
						<span class="transit-date-control-label">$menu_transit</span>
						<strong class="transit-date-control-value" id="transitDateSummary">$transit_summary</strong>
					</div>
					<button type="button" class="transit-date-step" id="transitDateNext" aria-label="$transit_next_day_label" onclick="stepTransitDate(1)">+</button>
					<button type="button" class="birth-detail-edit-toggle" aria-label="$transit_edit_label" title="$transit_edit_label" aria-expanded="false" aria-controls="transitEditFields" onclick="toggleChartEditor(this, 'transitEditFields');">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
							<path d="M12 20h9"></path>
							<path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path>
						</svg>
					</button>
				</div>
				<div class="transit-date-range-row">
					<span class="transit-date-range-endpoint">$transit_range_earlier_label</span>
					<input type="range" id="transitDateRange" min="-366" max="366" step="1" value="0" aria-label="$transit_range_aria_label" aria-valuetext="$transit_summary" oninput="updateTransitDateFromRange(this.value)">
					<span class="transit-date-range-endpoint">$transit_range_later_label</span>
				</div>
				<div class="transit-update-status" id="transitUpdateStatus" role="status" aria-live="polite" aria-atomic="true"></div>
				<div class="transit-direct-edit-fields" id="transitEditFields" hidden>
					<div class="transit-direct-field">
						<label for="nTrDate">$lbl_req_transit_date</label>
						<input type="date" id="nTrDate" name="nTrDate" form="updateChart" value="$transit_date_value" onchange="updateTransitDateFromEditor();">
					</div>
					<div class="transit-direct-field">
						<label for="nTrTime">$lbl_req_transit_time</label>
						<input type="time" id="nTrTime" name="nTrTime" form="updateChart" step="1" value="$transit_time_value" onchange="updateTransitDateFromEditor();">
					</div>
				</div>
			</div>
			<div id="detailsTab" class="tabContent">
			<div class="tableWrapper">		
					<center id="pdf" hidden><div class="divTable blueTable">
						<!-- <IMG SRC='images/ganpati2.jpg' width='10%' height='10%' />
						<center><P style="color:#660000;font-weight:bold; font-size:10px; text-align:center; background-color:white;width:200px;line-height: 20px;">பெரியநாயகி துணை</P></center> -->
								<div class="divTableRow" style="background-color:rgba(0,0,0,0)">
									<div class="divTableDummyCell" colspan=3 style="border-radius: 20px 20px 0 0;">		
										<form id='updateChart' name='updateChart' action='Birth_Chart.php' method='post'>
											<input type='hidden' id='nPlace' name='nPlace' value='$in_place'>
											<input type='hidden' id='nName' name='nName' value='$in_name'>
											<input type='hidden' id='nSex' name='nSex' value='$in_sex'>
											<input type='hidden' id='nNotes' name='hNotes' value='$g_notes'>
											<input type='hidden' id='nRowid' name='nRowid' value='$g_rowid'>
											<button type='button' id='birthChartPdfTrigger' aria-label='Download PDF' title='Download PDF' data-onepage-pdf-url='$onePagePdfURL' onclick='downloadOnePageBirthChartPdf();' hidden></button>
											
											<!-- <button type="button" class="actionBtn" value="DownloadFull" onClick="generateOptimizedPDF();">Full PDF</button>
											<button type="button" class="actionBtn" value="DownloadFull1" onClick="sendForServerPDFGeneration();">Full PDF php</button> -->

											
											<!-- <button type='button' id="showNadi" class="actionBtn">BN.NADI</button> -->
										</form>
											
										<!-- <button style="background-color:gold;color:#660000;font-weight:bold;font-size:10px;" onclick="generatePDF()">Download</button> -->
										<!-- </form> -->

										
									</div>
								</div>
							</div>
					<br>
					</div>
					</div>
					
					<div id="chartTab" class="tabContent">
					<div class="tableWrapper">
					<div class="divTable blueTable" id="chart" data-latitude="$transit_api_latitude" data-longitude="$transit_api_longitude" data-timezone="$transit_api_timezone">
						
						<div class="divTableBody">
							<div class="divTableRow">
							    <div class="divTableOuterCellLeftTop" data-transit-sign="11">$tr_sw_planet_disp[11]</div>
									<div class="divTableOuterCell" style='border-left:none'></div>
							    <div class="divTableOuterCell" data-transit-sign="0">$tr_sw_planet_disp[0]</div>
							    <div class="divTableOuterCell" data-transit-sign="1">$tr_sw_planet_disp[1]</div>
							    <div class="divTableOuterCell"  style='border-right:none'></div>
							    <div class="divTableOuterCellRightTop" data-transit-sign="2">$tr_sw_planet_disp[2]</div>
							</div>
							<div class="divTableRow">
									<div class="divTableOuterCell" style='border-top:none'></div>
							    <div class="divTableCell">$sw_planet_disp[11]<span class='symbol'>&#9795;</span>$g_thithi_soonyam_arr_disp[11]</div>
							    <div class="divTableCell">$sw_planet_disp[0]<span class='symbol'>&#9794;</span>$g_thithi_soonyam_arr_disp[0]</div>
							    <div class="divTableCell">$sw_planet_disp[1]<span class='symbol'>&#9792;</span>$g_thithi_soonyam_arr_disp[1]</div>
							    <div class="divTableCell">$sw_planet_disp[2]<span class='symbol'>&#9791;</span>$g_thithi_soonyam_arr_disp[2]</div>
									<div class="divTableOuterCell"  style='border-top:none'></div>
							</div>
							<div class="divTableRow">
							    <div class="divTableOuterCell" data-transit-sign="10">$tr_sw_planet_disp[10]</div>
							    <div class="divTableCell">$sw_planet_disp[10]<span class='symbol'>&#9796;</span>$g_thithi_soonyam_arr_disp[10]</div>
									<div class="divTableCenterCell1"><img class='centerImg' id='1' src='#'></div>
									<div class="divTableCenterCell2"><img class='centerImg' id='2' src='#'></div>
							    <div class="divTableCell">$sw_planet_disp[3]<span class='symbol'>&#9790;</span>$g_thithi_soonyam_arr_disp[3]</div>
							    <div class="divTableOuterCell" data-transit-sign="3">$tr_sw_planet_disp[3]</div>
							</div>
							<div class="divTableRow">
							    <div class="divTableOuterCell" data-transit-sign="9">$tr_sw_planet_disp[9]</div>
							    <div class="divTableCell">$sw_planet_disp[9]<span class='symbol'>&#9796;</span>$g_thithi_soonyam_arr_disp[9]</div>
									<div class="divTableCenterCell3"><img class='centerImg' id='3' src='#'></div>
									<div class="divTableCenterCell4"><img class='centerImg' id='4' src='#'></div>
							    <div class="divTableCell">$sw_planet_disp[4]<span class='symbol'>&#9737;</span>$g_thithi_soonyam_arr_disp[4]</div>
							    <div class="divTableOuterCell" data-transit-sign="4">$tr_sw_planet_disp[4]</div>
							</div>
							<div class="divTableRow">
									<div class="divTableOuterCell" style='border-bottom:none'></div>
							    <div class="divTableCell">$sw_planet_disp[8]<span class='symbol'>&#9795;</span>$g_thithi_soonyam_arr_disp[8]</div>
							    <div class="divTableCell">$sw_planet_disp[7]<span class='symbol'>&#9794;</span>$g_thithi_soonyam_arr_disp[7]</div>
							    <div class="divTableCell">$sw_planet_disp[6]<span class='symbol'>&#9792;</span>$g_thithi_soonyam_arr_disp[6]</div>
							    <div class="divTableCell">$sw_planet_disp[5]<span class='symbol'>&#9791;</span>$g_thithi_soonyam_arr_disp[5]</div>
									<div class="divTableOuterCell"  style='border-bottom:none'></div>
							</div>
							<div class="divTableRow">
							    <div class="divTableOuterCellLeftBottom" data-transit-sign="8">$tr_sw_planet_disp[8]</div>
							    <div class="divTableOuterCell" style='border-left:none'></div>
							    <div class="divTableOuterCell" data-transit-sign="7">$tr_sw_planet_disp[7]</div>
							    <div class="divTableOuterCell" data-transit-sign="6">$tr_sw_planet_disp[6]</div>
							    <div class="divTableOuterCell"  style='border-right:none'></div>
							    <div class="divTableOuterCellRightBottom" data-transit-sign="5">$tr_sw_planet_disp[5]</div>
							</div>
						</div>    
					</div>
EOL;
	
						/* Panchang display
						echo "<table>";
							echo "<TR>";
								echo "<TD>Thithi</TD><td>".$panchang['tithi']."</td>";
							echo "</TR>";
							echo "<TR>";
								echo "<TD>Paksha</TD><td>".$panchang['Paksha']."</td>";
							echo "</TR>";
							echo "<TR>";
								echo "<TD>Nakshatra</TD><td>".$panchang['nakshatra']."</td>";
							echo "</TR>";
							echo "<TR>";
								echo "<TD>Yoga</TD><td>".$panchang['yoga']."</td>";
							echo "</TR>";
							echo "<TR>";
								echo "<TD>Karana</TD><td>".$panchang['karana']."</td>";
							echo "</TR>";
							echo "<TR>";
								echo "<TD>Rashi</TD><td>".$panchang['rashi']."</td>";
							echo "</TR>";
						echo "</TABLE>"; */
echo <<<EOL
						
EOL;
								/*if($autoAnalysisMenu==1){
									echo "<div class='footer'>Scroll down for Auto Analysis details &#9660;</div>";
								}*/
								
										// --- Tab Buttons ---

					calculateStarLord();
					resortStarLordArray(true);  //this is to sort the planets in correct order
					displayBriguCombination();
					calculateNavamsam();
					displayNavamsam();
					displayBhavaChart();
					echo '</div>'; //chartTab end
					echo '</div>'; //chartTab end
					calculateBirthPanchang(false); // End time is unused here; calculating it launches five swetest processes.
					echo "<br><div id='birth_info' style='text-align: -webkit-center;'></div>";
					calculateVimDasaBalance($moon_degree,$moon_house,$chart_time,$chart_time,$panchang['nak'],$nak_pad_idx, true);
					displayButtons(true); //this will calculate star lord as well 
					if (count(array_filter($tr_sw_planet)) > 0) {
						displayStarLord_transit();
					} else {
						$transit_details_message = htmlspecialchars(__('transit_details_on_demand'), ENT_QUOTES, 'UTF-8');
						echo "<center><div class='divTable blueTable' id='starlordHeadMutable_transit' style='height:32px;display:none;margin-top:20px'><div class='divTableRow'><div class='divTableCell' colspan='3'><H6 style='font-weight:bold;color:black'>" . __('kot_planet_essence') . "</H6></div></div></div></center>";
						echo "<center><div class='divTable blueTable' id='starlordBodyMutable_transit' style='height:auto;display:none'><div class='divTableRow'><div class='divTableCell' colspan='5'>" . $transit_details_message . "</div></div></div></center>";
					}
					calculateCurrentDasaBukthi(true);
					
					echo "<div class='html2pdf__page-break'></div>";
					getOtherPanchangamDetails();
					echo '<div id="horoDetailsTab" class="tabContent">';
					echo '<div class="tableWrapper">';
						displayHoroDetails();
					echo "</div>";
					echo "</div>";


echo <<<EOL
					</div>
					
					</div>
					
					<div id='dummy'></div>
					
EOL;

//Log user acitivity
if(isset($_COOKIE["phone"])) {
	$activity = 'Birth|'.$place."|".$chart_date."|".$chart_time."|".$transit_date."|".$transit_time;
	logActivity($conn,$_COOKIE["phone"],$activity);
}

dbDisconnect($conn);

$backtrace = debug_backtrace();

if($num == 1){ //clicked numerology button in chart history	
	//$chartdata=join('|',$sw_planet);
	
	/*$cleaned = array_map(function($v) {
		// remove any word starting with #
		return preg_replace('/#\S+/u', '', $v);
	}, $sw_planet);

	$chartdata = join('|', $cleaned);*/
	
	$cleaned = array_map(function($v) {
		// remove the entire span with its content
		return preg_replace('/<span class=[\'"]ubagraha[\'"]>.*?<\/span>/u', '', $v);
	}, $sw_planet);

	$chartdata = join('|', $cleaned);
	
	// Create a DateTime object from the original date
	$dateObject = new DateTime($chart_date);

	// Format the date to DD-MM-YYYY
	$newDateFormat = $dateObject->format('d/M/Y');
	
	$url = "numerology.php?referrer=Birth_Chart.php&name=$in_name&dob=".$newDateFormat."&chartdata=".$chartdata;
	
	echo "<script>window.open(\"$url\",'_self')</script>";
}

$_POST["mTime"]="";
$_SESSION["charttime"]="";
$_SESSION["inside"]=$sw_planet;
$_SESSION["outside"]=$tr_sw_planet;
$_SESSION["planet_degree"]=$Planet_degree;
$_SESSION["transit_planet_degree"]=$Transit_Planet_degree;
$_SESSION["transit_date"]=$transit_date;
$_SESSION["transit_time"]=$transit_time;
$_SESSION["thithi_soonyam_arr"]=$g_thithi_soonyam_arr;
$_SESSION["navamsam_arr"] = $g_navamsam_arr;
$_SESSION["starlord_arr"] = $planet_starlord;
$_SESSION["planetKaranaLord"] = $g_planetKaranaLord;
$_SESSION["dasa"] = $g_dasa_arr;
$_SESSION["birth_date"] = date('d/M/Y',strtotime($chart_date));
$_SESSION["birth_time"] = date('h:i:s a',strtotime($chart_time));
$_SESSION["name"] = $in_name;
$_SESSION["sex"] = $in_sex;
$_SESSION["panchang"] = $panchang;
$_SESSION["karan"] = $g_karan;
$_SESSION["yogi"] = $yogi_arr[1]."(".$yogi_arr[0].")";
$_SESSION["ayogi"] = $yogi_arr[3]."(".$yogi_arr[2].")";
$_SESSION["bukthi"] = $g_bukthi_arr;
$_SESSION["curr_dasa"] = $current_dasa_bukthi['dasa'];
$_SESSION["bukthi_table"] = prepareBukthiTable();
$_SESSION["lagnam"] = $g_lagnam;
$_SESSION["rasi"] = $g_rasi;
$_SESSION["ppakshi"] = $g_pancha_pakshi;
$_SESSION["thithi_soonyam"] = $g_thithi_soonyam_matching_arr[0];
$_SESSION["dasa_balance"] = $g_dasaBalance[0];
$_SESSION["current_dasa"] = $g_dasaCurrent[0];
$_SESSION["sunrise"] = explode(' ',$today_sunrise)[1];
$_SESSION["sunset"] = explode(' ',$today_sunset)[1];
$_SESSION["in_place"] = $place;

$_SESSION["last_chart_summary"] = [
	"name" => $in_name,
	"sex" => $in_sex,
	"birth_date" => $chart_date,
	"birth_time" => $chart_time,
	"place" => $in_place,
	"latitude" => isset($lat) ? (float)$lat : null,
	"longitude" => isset($lon) ? (float)$lon : null,
	"lagna" => $g_lagnam,
	"rasi" => $g_rasi,
	"nakshatra" => $g_nak,
	"nakshatra_padam" => isset($nak_pad_idx) ? (int)$nak_pad_idx : null,
	"paksham" => isset($g_paksham) ? $g_paksham : null,
	"panchang" => isset($panchang) && is_array($panchang) ? $panchang : [],
	"pancha_pakshi" => $g_pancha_pakshi,
	"planet_degrees" => isset($planetDeg_default) && is_array($planetDeg_default) ? $planetDeg_default : [],
	"planet_rasi" => isset($sw_planet_disp) && is_array($sw_planet_disp) ? $sw_planet_disp : [],
	"navamsa_rasi" => isset($g_navamsam_arr) && is_array($g_navamsam_arr) ? $g_navamsam_arr : [],
	"retro_planets" => [],
	"ucham_neecham" => isset($g_ucha_details) ? $g_ucha_details : [],
	"dasa_balance" => isset($g_dasaBalance[0]) ? $g_dasaBalance[0] : '',
	"current_dasa" => isset($g_dasaCurrent[0]) ? $g_dasaCurrent[0] : '',
	"dasa_periods" => isset($g_dasa_arr) && is_array($g_dasa_arr) ? $g_dasa_arr : [],
	"bhukti_periods" => isset($g_bukthi_arr) && is_array($g_bukthi_arr) ? $g_bukthi_arr : [],
	"transit_date" => isset($transit_date) ? $transit_date : null,
	"transit_time" => isset($transit_time) ? $transit_time : null,
	"transit_planet_degrees" => isset($planetDeg_default_transit) && is_array($planetDeg_default_transit) ? $planetDeg_default_transit : [],
	"transit_rasi" => isset($tr_sw_planet_disp) && is_array($tr_sw_planet_disp) ? $tr_sw_planet_disp : [],
	"yogi" => isset($yogi_arr) && isset($yogi_arr[1]) ? $yogi_arr : [],
	"thithi_soonyam" => isset($g_thithi_soonyam_matching_arr[0]) ? $g_thithi_soonyam_matching_arr[0] : '',
	"age" => isset($g_age) ? $g_age : null,
	"vayadhotta_lagna" => isset($g_vayadhotta_lagna) ? $g_vayadhotta_lagna : null,
	"sunrise" => isset($today_sunrise) ? $today_sunrise : null,
	"sunset" => isset($today_sunset) ? $today_sunset : null,
	"thithi" => isset($g_thithi) ? $g_thithi : null,
	"karana" => isset($g_karan) ? $g_karan : null,
	"yogi" => isset($yogi_arr) && isset($yogi_arr[1]) ? ['planet'=>$yogi_arr[1],'nakshatra'=>$yogi_arr[0]] : [],
	"avayogi" => isset($yogi_arr) && isset($yogi_arr[3]) ? ['planet'=>$yogi_arr[3],'nakshatra'=>$yogi_arr[2]] : [],
	"ucham" => isset($g_ucha_details) ? $g_ucha_details : null,
	"neecham" => isset($g_neecha_details) ? $g_neecha_details : null,
	"mudakku" => isset($g_mudakku_detail) ? $g_mudakku_detail : null,
	"asthangam" => isset($g_asthangam_arr) ? $g_asthangam_arr : [],
	"bhava_chart" => isset($g_bhava_arr) ? $g_bhava_arr : [],
	"thithi_soonyam_houses" => isset($g_thithi_soonyam_arr) ? $g_thithi_soonyam_arr : [],
	"planet_nakshatra" => isset($planet_starlord) ? $planet_starlord : [],
	"planet_karana_lord" => isset($g_planetKaranaLord) ? $g_planetKaranaLord : [],
	"planet_thithi_lord" => isset($g_planetThithiLord) ? $g_planetThithiLord : [],
	"vainasiga_nakshatra" => isset($g_planetVainasigamNak) ? $g_planetVainasigamNak : [],
	"abhijit_nakshatra" => isset($g_planetAbhijitNak) ? $g_planetAbhijitNak : [],
	"other_panchang" => isset($otherPanchangDetails) ? $otherPanchangDetails : [],
	"remedies" => isset($g_all_parigaaram) ? $g_all_parigaaram : null,
	"notes" => isset($g_notes) ? $g_notes : null,
];

$birthPlanetsCompact = [];
$planetKeyMap = [
	'Sun' => 'sun', 'Moon' => 'moon', 'Mars' => 'mars', 'Mercury' => 'mercury',
	'Jupiter' => 'jupiter', 'Venus' => 'venus', 'Saturn' => 'saturn',
	'mean Node' => 'rahu', 'true Node' => 'rahu', 'Ascendant' => 'lagna'
];
foreach ($tot_degree as $englishKey => $absoluteLongitude) {
	if (!is_numeric($absoluteLongitude) || !is_string($englishKey)) continue;
	if (ctype_digit(trim((string)$englishKey))) continue;
	$compactKey = $planetKeyMap[$englishKey] ?? strtolower($englishKey);
	$longitude = fmod((float)$absoluteLongitude + 360.0, 360.0);
	$signIndex = (int)floor($longitude / 30.0);
	$retrograde = false;
	if (isset($sw_dir)) {
		$directionIndexByKey = ['Sun'=>0,'Moon'=>1,'Mercury'=>2,'Venus'=>3,'Mars'=>4,'Jupiter'=>5,'Saturn'=>6];
		if (isset($directionIndexByKey[$englishKey]) && isset($sw_dir[$directionIndexByKey[$englishKey]]) && (float)$sw_dir[$directionIndexByKey[$englishKey]] < 0) {
			$retrograde = true;
		}
	}
	$nak = isset($planet_starlord[$englishKey][0]) ? $planet_starlord[$englishKey][0] : null;
	$birthPlanetsCompact[] = [
		'p' => $compactKey,
		'si' => $signIndex,
		'r' => getRasi($signIndex),
		'h' => isset($lagna_house) ? ((($signIndex - ((int)$lagna_house - 1) + 12) % 12) + 1) : null,
		'd' => round(fmod($longitude, 30.0), 2),
		'lon' => round($longitude, 4),
		'nak' => $nak,
		'retro' => $retrograde,
	];
}
if (isset($ragu_house) && isset($planetDeg_default['ரா'])) {
	// Rahu/Ketu position is already represented from $tot_degree; keep Ketu derived here.
	$rahuLongitude = isset($tot_degree['mean Node']) ? (float)$tot_degree['mean Node'] : null;
	if ($rahuLongitude !== null) {
		$ketuLongitude = fmod($rahuLongitude + 180.0, 360.0);
		$ketuSign = (int)floor($ketuLongitude / 30.0);
		$birthPlanetsCompact[] = [
			'p' => 'ketu', 'si' => $ketuSign, 'r' => getRasi($ketuSign),
			'h' => isset($lagna_house) ? ((($ketuSign - ((int)$lagna_house - 1) + 12) % 12) + 1) : null,
			'd' => round(fmod($ketuLongitude, 30.0), 2), 'lon' => round($ketuLongitude, 4),
			'nak' => isset($planet_starlord['கே'][0]) ? $planet_starlord['கே'][0] : null, 'retro' => false,
		];
	}
}
$_SESSION["last_chart_summary"]["lagna_sign_index"] = isset($lagna_house) ? ((int)$lagna_house - 1) : null;
$_SESSION["last_chart_summary"]["birth_planets"] = $birthPlanetsCompact;

$retroPlanetNames = [];
$retroNameByKey = [2 => 'Mercury', 3 => 'Venus', 4 => 'Mars', 5 => 'Jupiter', 6 => 'Saturn'];
foreach ($retroNameByKey as $planetKey => $planetName) {
	if (isset($sw_dir[$planetKey]) && (float)$sw_dir[$planetKey] < 0) {
		$retroPlanetNames[] = $planetName;
	}
}
$_SESSION["retro_planet_names"] = $retroPlanetNames;
$_SESSION["last_chart_summary"]["retro_planets"] = $retroPlanetNames;


prepareWallpaper();

$g_divisional_arr = array_fill(0, 12, '');

$charts = [
    2 => calculateD2Chart(),
    3 => calculateD3Chart(),
    4 => calculateD4Chart(),
    5 => calculateD5Chart(),
    6 => calculateD6Chart(),
    7 => calculateD7Chart(),
    8 => calculateD8Chart(),
    9 => $g_navamsam_arr, // D-9 (Navamsa)
    10 => calculateD10Chart(),
    11 => calculateD11Chart(),
    12 => calculateD12Chart(),
    16 => calculateD16Chart(),
    20 => calculateD20Chart(),
    24 => calculateD24Chart(),
    27 => calculateD27Chart(),
    30 => calculateD30Chart(),
    40 => calculateD40Chart(),
    45 => calculateD45Chart(),
    60 => calculateD60Chart()
];

$divisionalChartsCompact = [];
foreach ($charts as $division => $chartData) {
	$chartRows = [];
	if (is_array($chartData)) {
		foreach (array_values($chartData) as $signIndex => $signContent) {
			$chartRows[] = [
				'si' => (int)$signIndex,
				'r' => getRasi((int)$signIndex),
				'data' => is_string($signContent) ? trim(strip_tags($signContent)) : $signContent,
			];
		}
	}
	$divisionalChartsCompact['D' . $division] = $chartRows;
}

$ashtavargaCompact = [];
foreach (['सूरி','சந்','செ','புத','குரு','சுக்','சனி','லக்'] as $planetIndex => $ashtaPlanet) {
	// Use actual chart abbreviations expected by calculateAshtavarga.
	$abbrMap = [1=>'சூரி',2=>'சந்',3=>'செ',4=>'புத',5=>'குரு',6=>'சுக்',7=>'சனி',8=>'லக்'];
	$abbr = $abbrMap[$planetIndex + 1] ?? $ashtaPlanet;
	if (function_exists('calculateAshtavarga')) {
		$ashtavargaCompact[$abbr] = calculateAshtavarga($abbr);
	}
}

$_SESSION["last_chart_summary"]["divisional_charts"] = $divisionalChartsCompact;
$_SESSION["last_chart_summary"]["ashtakavarga"] = [
	'binnashtaka' => $ashtavargaCompact,
	'sarvashtaka' => isset($g_astavargam_total_arr) ? $g_astavargam_total_arr : [],
];

$_SESSION["last_chart_summary"]["navamsa_rasi"] = $g_navamsam_arr;
$_SESSION["last_chart_summary"]["remedies"] = isset($g_all_parigaaram) ? $g_all_parigaaram : null;
$_SESSION["last_chart_summary"]["dosha"] = [
	'avayogi' => isset($yogi_arr) && isset($yogi_arr[3]) ? ['planet'=>$yogi_arr[3],'nakshatra'=>$yogi_arr[2]] : [],
	'mudakku' => isset($g_mudakku_detail) ? $g_mudakku_detail : null,
	'asthangam' => isset($g_asthangam_arr) ? $g_asthangam_arr : [],
	'thithi_soonyam' => isset($g_thithi_soonyam_matching_arr[0]) ? $g_thithi_soonyam_matching_arr[0] : null,
	'chandra_ashtama_rasi' => isset($moon_house) ? getRasi(targetHouse($moon_house - 1, 8)) : null,
];


?>

 <!-- Dropdown list -->
    <select id="vargaDropdown" onchange="showChart()">
        <?php
        $varga_descriptions = array();
        foreach ($charts as $key => $data) {
            $description = __('varga_' . $key . '_desc', $divisional_chartname_arr[$key][1]);
            $description = preg_replace('/<br\s*\/?>/i', ' ', $description);
            $varga_descriptions[$key] = trim(preg_replace('/\s+/', ' ', strip_tags($description)));
        }
        $selected_label = htmlspecialchars(__('varga_D2', $divisional_chartname_arr[2][0]), ENT_QUOTES, 'UTF-8');
        $selected_description = htmlspecialchars($varga_descriptions[2], ENT_QUOTES, 'UTF-8');
        echo "<option value=\"D2\" data-description=\"$selected_description\" selected>D2 - $selected_label</option>";
        foreach ($charts as $key => $data) {
            if ($key != 2) { // Skip D2 since it's already displayed
                $varga_key = 'varga_D' . $key;
                $label = htmlspecialchars(__($varga_key, $divisional_chartname_arr[$key][0]), ENT_QUOTES, 'UTF-8');
                $description = htmlspecialchars($varga_descriptions[$key], ENT_QUOTES, 'UTF-8');
                echo "<option value='D$key' data-description='$description'>D$key - $label</option>";
            }
        }
        ?>
    </select>
    <div id="vargaDescription" class="varga-chart-description" aria-live="polite">(<?php echo $selected_description; ?>)</div>

    <!-- Div containers for each chart -->
    <?php
    foreach ($charts as $key => $data) {
        echo "<div id='D$key' class='varga-chart'>";
        displayVarga($data, $key);
        echo "</div>";
    }
	?>

 <!-- Dropdown list -->
     <select id="ashtaDropdown" onchange="showAshtaChart()">
 		<?php
 		// Ashtavarga labels - use translation keys with Tamil defaults
 		$ashta_suffix = __('ashta_suffix', 'பின்னாஷ்டக வர்கம்');
 		$ashta_defaults = array(1=>'சூரி',2=>'சந்',3=>'செ',4=>'புத',5=>'குரு',6=>'சுக்',7=>'சனி',8=>'லக்',9=>'சர்வாஷ்டக வர்கம்');
 		foreach ($ashta_defaults as $key => $data) {
 			if ($key == 1) {
 				$label = __('ashta_1', $data) . ' - ' . $ashta_suffix;
 				echo "<option value='a$key' selected>$label</option>";
 				continue;
 			}
 			if ($key == 9) {
 				$label = __('ashta_9', $data);
 			} else {
 				$label = __('ashta_' . $key, $data) . ' - ' . $ashta_suffix;
 			}
 			echo "<option value='a$key'>$label</option>";
 		}
 		?>
 	</select>

    <!-- Div containers for each chart -->
    <?php
    foreach (array("dummy","சூரி","சந்","செ","புத","குரு","சுக்","சனி","லக்","All") as $key => $data) {
		if($key==0) continue;
        echo "<div id='a$key' class='ashtavarga-chart'>";
		
		if($key==9){
			displayAshtavargam($key, $data, $g_astavargam_total_arr,3);  //total or sarva ashtakavargam
		}
		else{
			$ashtavarga_arr = calculateAshtavarga($data);
			//displayAshtavargam($key, $data, $ashtavarga_arr,2); //display planets
			displayAshtavargam($key, $data, $ashtavarga_arr,1); //display only parals
		}
		
        echo "</div>";
    }
    
// prepare translated heading for notes
$notes_heading = translate_text('குறிப்புகள்');
echo<<<EOL
	<center><div class='divTable blueTable' style='height:auto;' id='notes'>
			<br>
		<div class='divTableRow'>
			<div class="divTableCell" colspan='2'>
				<H6 style='font-weight:bold;color:black'>$notes_heading</H6>
			</div>
		</div>
		<form id='saveForm' action='' method='post' style='width:inherit'>
			<input type="hidden" id="hNotesTxt" name="hNotesTxt" value="">
			<div class="editable" id="notesTxt" contenteditable="true" onClick='addDateTime();'>$g_notes</div>
			<input type='button' class='actionBtn' id='save' name='save' value='$saveBtnTxt' onClick='saveChart();'>
		</form> <!-- notes update form end tag -->
	</div>
	</center>
EOL;

displayAllParigaaramDiv();
	
/*$clubs = buildTriadClubsWithRetro($planet_starlord, $planetDeg_default);

foreach ($clubs as $label => $planets) {
    if (!$planets) continue;                          // skip empty triads
    #echo $label . ' : ' .
	echo '<BR><1/5/9> : ' .
         implode('+', array_column($planets, 'tag')) .
         PHP_EOL;
}

$pairs = buildSecondRasiPairs($planet_starlord, $planetDeg_default);

foreach ($pairs as $p) {
    echo '<BR><2/12>' . $p . PHP_EOL;
}

$sameRasi = buildSameRasiCombinations($planet_starlord, $planetDeg_default);

foreach ($sameRasi as $rasi => $pairs) {
    echo '<BR>Rasi '.$rasi.' : '.implode(' , ', $pairs).PHP_EOL;
}

// focus on Mercury (புத)
$combos = buildPlanetCentricCombinations('கே',
                                         $planet_starlord,
                                         $planetDeg_default);

foreach ($combos as $label => $items) {
    echo strtoupper($label).': '.implode(' , ', $items)."<br>\n";
}*/


//$allCombos = buildNaadiCombinations($planet_starlord, $planetDeg_default, $alwaysRetro, $allPlanets, $excludeTags, $fmt, $enemyMap);

?>
</body>
</html>
