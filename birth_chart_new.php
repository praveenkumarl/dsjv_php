<!DOCTYPE html>
<?php
include_once "lib.php";

if (!function_exists('bc_e')) {
	function bc_e($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	}
}

if (!function_exists('bc_json')) {
	function bc_json($value) {
		return htmlspecialchars(
			json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
			ENT_QUOTES,
			'UTF-8'
		);
	}
}

if (!function_exists('bc_js')) {
	function bc_js($value) {
		return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
	}
}

// Keep the city field clean in the modern editor. When the city was not
// changed, the timezone travels in its own hidden field and is re-attached
// here before any of the existing chart calculations run.
if (isset($_POST["place_tz"]) && isset($_POST["place"]) && strpos($_POST["place"], "|") === false) {
	$_POST["place"] .= "|" . $_POST["place_tz"];
}

$num = isset($_POST["num"]) ? $_POST["num"] : 0;

$phone = isset($_COOKIE["phone"]) ? $_COOKIE["phone"] : 1;

$in_place = isset($_POST["place"]) ? $_POST["place"] : $_POST["nPlace"];
$in_name = isset($_POST["name"]) ? $_POST["name"] : $_POST["nName"];
$in_sex = isset($_POST["sex"]) ? $_POST["sex"] : $_POST["nSex"];

$chart_time = isset($_POST["nTime"]) ? $_POST["nTime"] : $_POST["in_time"];
$chart_date = isset($_POST["nDate"]) ? $_POST["nDate"] : $_POST["in_date"];

$default_save = isset($_POST["birthsave"]) ? $_POST["birthsave"] : 0; //should we save it by default?

$place=strtok($in_place,"|");
$TZ=strtok("|");

$_SESSION["place"]=$place;

if(isset($_POST["nRowid"])){
	$g_rowid = isset($_POST["rowid"]) ? $_POST["rowid"] : $_POST["nRowid"]; //rowid will be posted in case it's called from birthChartDisplay or transit changed
}
else{
	$g_rowid = isset($_POST["rowid"]) ? $_POST["rowid"] : "Not saved";
}

//disabling this place cookie. This interferes with Jamakol place whenever we generate birth chart
$cookie_name = "place";
$cookie_value = $in_place;
setcookie($cookie_name, $cookie_value, time() + (86400 * 30), "/"); // 86400 = 1 day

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
$g_notes=isset($_POST["notes"]) ? $_POST["notes"] : (isset($_POST["hNotes"]) ? $_POST["hNotes"] : "");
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

<html lang="ta" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#35101f">
    <meta name="color-scheme" content="light">
    <title><?php echo bc_e($in_name); ?> · ஜாதகம் | PK Astro</title>
    <meta name="description" content="One stop website for astrology">
	
	<style id="bc-modern-ui">
		:root {
			color-scheme: light;
			--bg: #f4efe6;
			--bg-deep: #ebe2d4;
			--surface: #fffdf9;
			--surface-soft: #fbf6ee;
			--surface-warm: #f6ecdf;
			--ink: #2b1d25;
			--ink-soft: #544149;
			--muted: #817076;
			--line: rgba(93, 52, 62, .13);
			--line-strong: rgba(93, 52, 62, .24);
			--maroon-950: #2b0d1c;
			--maroon-900: #3c1226;
			--maroon-800: #531b31;
			--maroon-700: #6c2338;
			--saffron: #e78a2f;
			--saffron-strong: #c46a16;
			--gold: #f3c36a;
			--gold-soft: #fce7bd;
			--accent: #b3443c;
			--accent-soft: #fbe4dd;
			--teal: #1a6a62;
			--shadow-sm: 0 1px 2px rgba(43, 13, 28, .04), 0 5px 14px -8px rgba(43, 13, 28, .16);
			--shadow-md: 0 2px 6px rgba(43, 13, 28, .04), 0 20px 48px -28px rgba(43, 13, 28, .36);
			--radius-lg: 26px;
			--radius-md: 18px;
			--radius-sm: 12px;
			--topbar-h: 68px;
			--toc-h: 52px;
			--font-sans: "Inter", "Noto Sans Tamil", "Nirmala UI", "Latha", "Segoe UI", system-ui, -apple-system, sans-serif;
		}

		* { box-sizing: border-box; }
		html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; scroll-behavior: smooth; }
		body.bc-app {
			margin: 0;
			min-height: 100vh;
			min-height: 100dvh;
			overflow-x: hidden;
			color: var(--ink);
			font-family: var(--font-sans);
			font-size: 15px;
			line-height: 1.5;
			-webkit-font-smoothing: antialiased;
			-moz-osx-font-smoothing: grayscale;
			background-color: var(--bg);
			background-image:
				radial-gradient(900px 520px at 88% -8%, rgba(231, 138, 47, .13), transparent 64%),
				radial-gradient(800px 500px at -8% 18%, rgba(83, 27, 49, .08), transparent 62%);
			background-attachment: fixed;
		}
		body.modal-open { overflow: hidden; }
		button, input, select, textarea { font: inherit; }
		button { cursor: pointer; }
		a { color: inherit; text-decoration: none; }
		img, svg { max-width: 100%; }
		::selection { background: var(--gold-soft); color: var(--maroon-950); }
		:focus-visible { outline: 3px solid rgba(231, 138, 47, .65); outline-offset: 2px; }
		[hidden] { display: none !important; }
		.sr-only { position: absolute !important; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
		.icon { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; flex: none; }
		.icon--solid { fill: currentColor; stroke: none; }
		.mobile-only { display: none !important; }

		/* ---------- App bar ---------- */
		.site-header {
			position: sticky;
			top: 0;
			z-index: 70;
			padding-top: env(safe-area-inset-top, 0px);
			background: rgba(250, 246, 239, .9);
			-webkit-backdrop-filter: saturate(170%) blur(20px);
			backdrop-filter: saturate(170%) blur(20px);
			border-bottom: 1px solid var(--line);
		}
		.topbar { height: var(--topbar-h); max-width: 1240px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; gap: 14px; }
		.brand { display: inline-flex; align-items: center; gap: 11px; color: var(--maroon-900); min-width: 0; flex: none; }
		.brand-mark { width: 38px; height: 38px; border-radius: 13px; flex: none; display: grid; place-items: center; color: var(--gold); background: linear-gradient(145deg, var(--maroon-700), var(--maroon-950)); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .13), 0 7px 15px -7px rgba(43, 13, 28, .55); }
		.brand-mark .icon { width: 22px; height: 22px; }
		.brand-copy { display: flex; flex-direction: column; line-height: 1.05; }
		.brand-name { font-size: 17px; font-weight: 800; letter-spacing: -.02em; }
		.brand-sub { margin-top: 3px; font-size: 9px; line-height: 1; font-weight: 750; letter-spacing: .18em; text-transform: uppercase; color: var(--saffron-strong); }
		.topbar-spacer { flex: 1; }
		.topbar-links { display: flex; align-items: center; gap: 2px; }
		.topbar-link { display: inline-flex; align-items: center; gap: 7px; padding: 9px 13px; border-radius: 999px; color: var(--ink-soft); font-size: 13px; font-weight: 620; transition: background .18s ease, color .18s ease; }
		.topbar-link:hover { background: var(--surface); color: var(--maroon-900); }
		.topbar-back { display: none; }
		.topbar .btn { flex: none; }

		/* ---------- Buttons ---------- */
		.btn {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 8px;
			min-height: 44px;
			padding: 0 17px;
			border: 1px solid var(--line-strong);
			border-radius: 999px;
			background: var(--surface);
			color: var(--ink);
			font-family: var(--font-sans);
			font-size: 13px;
			font-weight: 650;
			line-height: 1.1;
			white-space: nowrap;
			text-align: center;
			box-shadow: var(--shadow-sm);
			-webkit-appearance: none;
			appearance: none;
			transition: transform .18s ease, box-shadow .18s ease, background .18s ease, border-color .18s ease, color .18s ease;
		}
		.btn:hover { transform: translateY(-1px); background: #fff; box-shadow: 0 10px 22px -14px rgba(43, 13, 28, .4); }
		.btn:active { transform: translateY(0); }
		.btn .icon { width: 17px; height: 17px; }
		.btn--primary { background: linear-gradient(135deg, var(--maroon-800), #7a263b); color: #fff; border-color: transparent; box-shadow: 0 13px 26px -15px rgba(60, 18, 38, .95); }
		.btn--primary:hover { background: linear-gradient(135deg, #5f2037, #8a2e44); color: #fff; }
		.btn--accent { background: linear-gradient(135deg, #f6c36c, #ea963d); color: var(--maroon-950); border-color: transparent; box-shadow: 0 11px 24px -15px rgba(196, 106, 22, .85); }
		.btn--accent:hover { background: linear-gradient(135deg, #f9cc7e, #f1a24d); color: var(--maroon-950); }
		.btn--ghost { background: transparent; border-color: transparent; box-shadow: none; }
		.btn--ghost:hover { background: var(--surface); box-shadow: none; }
		.btn--small { min-height: 38px; padding: 0 14px; font-size: 12px; }
		.btn--icon { width: 40px; min-height: 40px; padding: 0; border-radius: 50%; }
		.btn--block { width: 100%; }
		.icon-btn { display: inline-grid; place-items: center; width: 42px; height: 42px; padding: 0; border: 1px solid var(--line); border-radius: 50%; background: var(--surface); color: var(--ink); flex: none; transition: background .18s ease, transform .18s ease; }
		.icon-btn:hover { background: var(--surface-soft); transform: rotate(4deg); }

		/* ---------- Page frame / hero ---------- */
		.page-container { width: 100%; max-width: 1228px; margin: 0 auto; padding: 0 24px; }
		.hero {
			position: relative;
			isolation: isolate;
			overflow: hidden;
			margin-top: 24px;
			padding: 32px 36px 28px;
			border-radius: 32px;
			color: #fff;
			background-color: var(--maroon-900);
			background-image:
				radial-gradient(circle at 12% 22%, rgba(255, 255, 255, .55) 0 1px, transparent 1.7px),
				radial-gradient(circle at 68% 36%, rgba(255, 255, 255, .38) 0 1px, transparent 1.7px),
				radial-gradient(circle at 38% 78%, rgba(243, 195, 106, .6) 0 1px, transparent 1.8px),
				radial-gradient(circle at 86% 14%, rgba(255, 255, 255, .35) 0 1px, transparent 1.7px),
				radial-gradient(720px 420px at 92% -18%, rgba(243, 195, 106, .32), transparent 64%),
				linear-gradient(135deg, #2a0c1c 0%, #431329 46%, #6d2336 100%);
			background-size: 170px 170px, 210px 210px, 260px 260px, 310px 310px, auto, auto;
			box-shadow: 0 34px 66px -34px rgba(43, 13, 28, .68), inset 0 1px 0 rgba(255, 255, 255, .13);
		}
		.hero::before { content: ""; position: absolute; width: 460px; height: 460px; right: -150px; top: -190px; border-radius: 50%; border: 1px solid rgba(243, 195, 106, .16); box-shadow: 0 0 0 54px rgba(243, 195, 106, .045), 0 0 0 110px rgba(243, 195, 106, .025); z-index: -1; pointer-events: none; }
		.hero-watermark { position: absolute; right: 36px; bottom: -58px; z-index: -1; color: rgba(255, 255, 255, .055); font-size: 210px; font-weight: 700; line-height: 1; pointer-events: none; user-select: none; }
		.hero-top { position: relative; z-index: 1; display: flex; align-items: flex-start; justify-content: space-between; gap: 24px; }
		.hero-identity { display: flex; align-items: center; gap: 18px; min-width: 0; }
		.hero-avatar { width: 68px; height: 68px; flex: none; display: grid; place-items: center; border-radius: 50%; background: linear-gradient(145deg, #f8d58f, #e39238); color: var(--maroon-950); font-size: 29px; font-weight: 800; line-height: 1; box-shadow: inset 0 0 0 3px rgba(255, 255, 255, .26), 0 14px 28px -12px rgba(0, 0, 0, .45); }
		.hero-copy { min-width: 0; }
		.hero-eyebrow { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin: 0 0 7px; color: var(--gold-soft); font-size: 10.5px; font-weight: 750; letter-spacing: .14em; text-transform: uppercase; }
		.hero-eyebrow .sep { width: 4px; height: 4px; border-radius: 50%; background: var(--gold); }
		.hero h1 { margin: 0; color: #fff; font-size: clamp(28px, 3.4vw, 42px); font-weight: 800; line-height: 1.2; letter-spacing: -.01em; overflow-wrap: anywhere; }
		.hero-submeta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 8px; color: rgba(255, 255, 255, .64); font-size: 12px; font-weight: 500; }
		.hero-submeta .meta-dot { width: 3px; height: 3px; border-radius: 50%; background: rgba(255, 255, 255, .35); }
		.hero-badge { flex: none; display: flex; align-items: flex-start; gap: 9px; padding: 11px 14px; border: 1px solid rgba(255, 255, 255, .15); border-radius: 16px; background: rgba(255, 255, 255, .075); color: rgba(255, 255, 255, .9); font-size: 11.5px; line-height: 1.35; -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px); }
		.hero-badge .icon { width: 18px; height: 18px; margin-top: 1px; color: var(--gold); }
		.hero-badge strong { display: block; color: #fff; font-size: 12px; font-weight: 700; }
		.hero-badge small { display: block; margin-top: 2px; color: rgba(255, 255, 255, .54); font-size: 10.5px; }
		.hero-facts { position: relative; z-index: 1; display: grid; grid-template-columns: 1fr 1fr 1.25fr; margin: 28px 0 0; padding: 18px 0 0; border-top: 1px solid rgba(255, 255, 255, .14); }
		.hero-fact { display: flex; align-items: flex-start; gap: 11px; min-width: 0; padding: 0 22px; border-left: 1px solid rgba(255, 255, 255, .12); }
		.hero-fact:first-child { padding-left: 0; border-left: 0; }
		.fact-icon { width: 33px; height: 33px; flex: none; display: grid; place-items: center; border-radius: 11px; background: rgba(255, 255, 255, .08); color: var(--gold); }
		.fact-icon .icon { width: 16px; height: 16px; }
		.fact-body { min-width: 0; }
		.fact-label { display: block; margin-bottom: 3px; color: rgba(255, 255, 255, .52); font-size: 9.5px; font-weight: 750; letter-spacing: .11em; line-height: 1.3; text-transform: uppercase; }
		.fact-value { display: block; color: #fff; font-size: 14px; font-weight: 650; line-height: 1.45; overflow-wrap: anywhere; }
		.fact-sub { display: block; margin-top: 1px; color: rgba(255, 255, 255, .5); font-size: 11px; font-weight: 500; line-height: 1.45; }
		.hero-insights { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: 8px; margin-top: 20px; }
		.insight-pill { display: inline-flex; align-items: center; gap: 7px; min-height: 34px; padding: 7px 12px 7px 11px; border: 1px solid rgba(255, 255, 255, .12); border-radius: 999px; background: rgba(255, 255, 255, .085); color: #fff; font-size: 12px; line-height: 1.2; }
		.insight-dot { width: 5px; height: 5px; flex: none; border-radius: 50%; background: var(--gold); box-shadow: 0 0 0 3px rgba(243, 195, 106, .14); }
		.insight-label { color: rgba(255, 255, 255, .58); font-size: 10px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
		.insight-pill strong { color: #fff; font-size: 12.5px; font-weight: 700; }

		.action-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; margin: 18px 0 14px; }
		.action-bar .action-spacer { flex: 1; }
		.action-bar .btn { min-height: 43px; }

		/* ---------- Sticky section navigation ---------- */
		.section-nav-wrap {
			position: sticky;
			top: calc(var(--topbar-h) + env(safe-area-inset-top, 0px));
			z-index: 55;
			display: flex;
			margin: 0 -24px 24px;
			padding: 0 24px;
			background: linear-gradient(180deg, rgba(244, 239, 230, .985) 0%, rgba(244, 239, 230, .96) 72%, rgba(244, 239, 230, 0) 100%);
		}
		.section-nav {
			display: flex;
			flex: 1 1 auto;
			min-width: 0;
			gap: 7px;
			overflow-x: auto;
			padding: 8px 2px 12px;
			scrollbar-width: none;
			-ms-overflow-style: none;
			-webkit-overflow-scrolling: touch;
		}
		.section-nav::-webkit-scrollbar { display: none; }
		.section-nav a { flex: none; display: inline-flex; align-items: center; gap: 6px; min-height: 34px; padding: 7px 13px; border: 1px solid var(--line); border-radius: 999px; background: rgba(255, 253, 249, .88); color: var(--ink-soft); font-size: 12px; font-weight: 650; line-height: 1.2; white-space: nowrap; transition: background .18s ease, color .18s ease, border-color .18s ease, box-shadow .18s ease; }
		.section-nav a:hover { background: #fff; color: var(--maroon-900); border-color: var(--line-strong); }
		.section-nav a.is-active { background: var(--maroon-900); color: #fff; border-color: var(--maroon-900); box-shadow: 0 8px 18px -11px rgba(60, 18, 38, .8); }
		#buttons_inner, #buttons, #tabsContainer { display: none !important; }

		/* ---------- Sections and cards ---------- */
		.page-main { padding-bottom: 12px; }
		.page-section { margin-bottom: 38px; scroll-margin-top: calc(var(--topbar-h) + var(--toc-h) + env(safe-area-inset-top, 0px) + 22px); }
		.section-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 15px; padding: 0 3px; }
		.section-heading-copy { min-width: 0; }
		.section-kicker { display: flex; align-items: center; gap: 7px; margin: 0 0 5px; color: var(--saffron-strong); font-size: 10px; font-weight: 750; letter-spacing: .14em; line-height: 1.3; text-transform: uppercase; }
		.section-kicker::before { content: ""; width: 17px; height: 1.5px; border-radius: 2px; background: var(--saffron); flex: none; }
		.section-heading h2 { margin: 0; color: var(--maroon-950); font-size: clamp(22px, 2.5vw, 28px); font-weight: 800; line-height: 1.25; letter-spacing: -.015em; }
		.section-sub { margin: 5px 0 0; max-width: 640px; color: var(--muted); font-size: 13px; line-height: 1.55; }
		.section-badge { flex: none; display: inline-flex; align-items: center; gap: 6px; min-height: 29px; padding: 5px 11px; border: 1px solid var(--line); border-radius: 999px; background: rgba(255, 253, 249, .7); color: var(--muted); font-size: 10.5px; font-weight: 650; white-space: nowrap; }
		.section-badge .icon { width: 13px; height: 13px; color: var(--saffron-strong); }
		.content-card { position: relative; margin: 0 auto; padding: 24px; border: 1px solid var(--line); border-radius: var(--radius-lg); background: var(--surface); box-shadow: var(--shadow-md); }

		/* ---------- D1 chart ---------- */
		.chart-card { max-width: 840px; padding: 22px 22px 18px; background: linear-gradient(180deg, #fffdf9 0%, #fbf5ea 100%); overflow: hidden; }
		.chart-card::before { content: ""; position: absolute; width: 280px; height: 280px; right: -150px; top: -170px; border-radius: 50%; background: radial-gradient(circle, rgba(243, 195, 106, .22), transparent 68%); pointer-events: none; }
		.chart-stage { max-width: 650px; margin: 0 auto; }
		.chart-board { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); grid-template-rows: repeat(6, minmax(0, 1fr)); width: 100%; aspect-ratio: 1 / 1; overflow: hidden; border-radius: 20px; background: #fff8eb; box-shadow: 0 0 0 1px rgba(120, 68, 45, .25), 0 16px 36px -24px rgba(60, 18, 38, .46); }
		.chart-cell { position: relative; display: flex; flex-wrap: wrap; align-content: center; align-items: center; justify-content: center; gap: 0 .2em; min-width: 0; padding: 4px; overflow: hidden; color: var(--maroon-700); background: var(--surface); font-family: var(--font-sans); font-size: clamp(10.5px, 1.85vw, 16px); font-weight: 750; line-height: 1.28; text-align: center; overflow-wrap: anywhere; box-shadow: inset 0 0 0 .5px rgba(117, 63, 52, .22); }
		.chart-cell--house { padding: 6px 4px; background: linear-gradient(180deg, #fffdf8 0%, #fbf3e4 100%); }
		.chart-cell--outer { color: #7c5750; background: rgba(235, 221, 202, .55); font-size: clamp(9px, 1.5vw, 12.5px); font-weight: 650; }
		.chart-cell--empty { background: #f2e8d8; }
		.chart-cell--center { padding: 0; overflow: hidden; background: #fbf2e2; box-shadow: inset 0 0 0 .75px rgba(117, 63, 52, .28); }
		.chart-cell--center .centerImg { display: block; width: 100% !important; height: 100% !important; max-width: none; object-fit: cover; opacity: 1 !important; }
		.retro { color: #bd4137 !important; }
		.chart-cell .retro, .blueTable .retro { font-weight: 800; }
		.thithi_soonyam, .thithi_soonyam_main { display: inline-flex; align-items: center; justify-content: center; margin: 1px 1px 0 2px; padding: 2px 4px; border-radius: 4px; font-size: 8px; font-weight: 700; line-height: 1; vertical-align: middle; white-space: nowrap; }
		.thithi_soonyam { color: var(--accent) !important; background: rgba(179, 68, 60, .1); }
		.thithi_soonyam_main { color: #fff !important; background: var(--accent); }
		.lagna { display: inline-block; padding: 0 4px; border-radius: 4px; background: var(--teal) !important; color: #fff !important; font-size: .78em; line-height: 1.4; vertical-align: middle; }
		.ubagraha { color: #8c6e73 !important; font-size: .68em; font-weight: 600; letter-spacing: -.02em; opacity: .9; }
		.mandhi { display: inline-block; padding: 0 4px; border-radius: 4px; background: #c44a3e !important; color: #fff !important; font-size: .74em; font-weight: 700; line-height: 1.4; vertical-align: middle; }
		.moon { display: inline-block; padding: 0 3px; border-radius: 4px; background: #197f7e !important; color: #fff !important; font-size: .85em; line-height: 1.4; vertical-align: middle; }
		.indhu { display: inline-block; padding: 0 3px; border-radius: 4px; background: #2d7965 !important; color: #fff !important; font-size: .74em; font-weight: 700; line-height: 1.4; vertical-align: middle; }
		.symbol { display: none !important; }
		.chart-legend { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 7px 18px; max-width: 680px; margin: 18px auto 0; padding-top: 14px; border-top: 1px solid var(--line); color: var(--muted); font-size: 11px; font-weight: 550; line-height: 1.4; }
		.legend-item { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
		.legend-swatch { width: 12px; height: 12px; flex: none; border-radius: 4px; box-shadow: inset 0 0 0 1px rgba(117, 63, 52, .25); background: #fbf3e4; }
		.legend-swatch--outer { background: #ebddca; }
		.legend-swatch--tag { width: auto; height: auto; padding: 2px 5px; border-radius: 4px; background: var(--accent); color: #fff; box-shadow: none; font-size: 8px; font-weight: 700; }
		.legend-swatch--retro { width: auto; height: auto; background: transparent; box-shadow: none; color: #bd4137; font-weight: 800; }

		/* ---------- Naadi + secondary charts ---------- */
		.naadi-card { max-width: 840px; margin-top: 18px; padding: 18px 22px; }
		.divBNN { display: flex; flex-direction: column; align-items: center; width: 100%; margin: 0; padding: 0; border: 0; background: transparent; color: var(--ink); font-size: 11px; font-weight: 600; }
		.divBNN .bnn-title { margin-bottom: 13px; color: var(--saffron-strong); font-size: 10px; font-weight: 750; letter-spacing: .13em; text-align: center; text-transform: uppercase; }
		.divBNN > div:last-child { display: flex; flex-wrap: wrap; justify-content: center; gap: 7px 10px !important; }
		.divBNN > div:last-child > div { min-width: 42px; padding: 6px 8px; border: 1px solid var(--line); border-radius: 10px; background: var(--surface-soft); }
		.divBNN > div:last-child > div > span:first-child { display: block; margin-bottom: 2px; font-size: 10px !important; line-height: 1; }
		.divBNN > div:last-child > div > span:last-child { font-size: 11px !important; font-weight: 700 !important; }
		.chart-secondary-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; gap: 18px; max-width: 1040px; margin: 18px auto 0; }
		.mini-chart-card { width: 100%; min-width: 0; margin: 0; padding: 20px 20px 16px; }
		.mini-chart-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 15px; }
		.mini-chart-title { margin: 0; color: var(--maroon-950); font-size: 17px; font-weight: 800; line-height: 1.3; letter-spacing: -.01em; }
		.mini-chart-sub { margin: 3px 0 0; color: var(--muted); font-size: 11.5px; line-height: 1.45; }
		.mini-chart-tag { flex: none; padding: 4px 9px; border-radius: 999px; background: var(--gold-soft); color: var(--saffron-strong); font-size: 10px; font-weight: 750; letter-spacing: .04em; line-height: 1.3; }
		.mini-board { max-width: 420px; margin: 0 auto; }
		.mini-board > center { display: block; text-align: center; }
		.mini-board > center > center { display: inline-block; }

		/* ---------- Legacy chart grids (D9, Bhava, Varga, Ashtavarga) ---------- */
		#d9_chart, #bhava_chart, .varga-chart .blueTable, .ashtavarga-chart .blueTable {
			display: grid !important;
			grid-template-columns: repeat(6, minmax(0, 1fr));
			grid-template-rows: repeat(6, minmax(0, 1fr));
			width: 100% !important;
			max-width: 460px;
			height: auto !important;
			aspect-ratio: 1 / 1;
			margin: 0 auto !important;
			padding: 0 !important;
			overflow: hidden;
			border: 0 !important;
			border-radius: 18px;
			background: #fff8eb !important;
			box-shadow: 0 0 0 1px rgba(120, 68, 45, .24), 0 15px 32px -24px rgba(60, 18, 38, .45) !important;
			text-align: center;
		}
		#d9_chart > .divTableBody, #bhava_chart > .divTableBody, .varga-chart .blueTable > .divTableBody, .ashtavarga-chart .blueTable > .divTableBody { display: contents !important; }
		#d9_chart .divTableRow, #bhava_chart .divTableRow, .varga-chart .blueTable .divTableRow, .ashtavarga-chart .blueTable .divTableRow { display: contents !important; }
		#d9_chart .divTableCell, #d9_chart .divTableCenterCell, #bhava_chart .divTableCell, #bhava_chart .divTableCenterCell1, .varga-chart .blueTable .divTableCell, .varga-chart .blueTable .divTableCenterCell, .ashtavarga-chart .blueTable .divTableCell, .ashtavarga-chart .blueTable .divTableCenterCell {
			display: flex !important;
			flex-wrap: wrap;
			align-content: center;
			align-items: center;
			justify-content: center;
			gap: 0 .16em;
			min-width: 0;
			min-height: 0;
			width: auto !important;
			height: auto !important;
			padding: 4px !important;
			overflow: hidden;
			border: 0 !important;
			background: linear-gradient(180deg, #fffdf8 0%, #fbf3e4 100%) !important;
			color: var(--maroon-700) !important;
			box-shadow: inset 0 0 0 .5px rgba(117, 63, 52, .22);
			font-family: var(--font-sans);
			font-size: clamp(10.5px, 2.3vw, 15px) !important;
			font-weight: 750 !important;
			line-height: 1.25;
			text-align: center;
			overflow-wrap: anywhere;
		}
		#d9_chart .divTableCenterCell, #bhava_chart .divTableCenterCell1, .varga-chart .blueTable .divTableCenterCell, .ashtavarga-chart .blueTable .divTableCenterCell { background: #fbf1df !important; color: var(--saffron-strong) !important; font-size: clamp(10px, 2.15vw, 14px) !important; font-weight: 800 !important; letter-spacing: .03em; }
		#d9_chart .divTableDummyCell, #bhava_chart .divTableDummyCell, .varga-chart .blueTable .divTableDummyCell, .ashtavarga-chart .blueTable .divTableDummyCell { display: block !important; padding: 0 !important; border: 0 !important; background: transparent !important; box-shadow: none !important; }
		/* D9, varga and ashtavarga charts have an empty dummy frame in the legacy markup. Remove it and let the real 4x4 Parashara grid fill the card. */
		#d9_chart, .varga-chart .blueTable, .ashtavarga-chart .blueTable { grid-template-columns: repeat(4, minmax(0, 1fr)); grid-template-rows: repeat(4, minmax(0, 1fr)); max-width: 480px; }
		#d9_chart .divTableDummyCell, .varga-chart .blueTable .divTableDummyCell, .ashtavarga-chart .blueTable .divTableDummyCell { display: none !important; }
		#bhava_chart .divTableOuterCell, #bhava_chart .divTableOuterCellLeftTop, #bhava_chart .divTableOuterCellRightTop, #bhava_chart .divTableOuterCellLeftBottom, #bhava_chart .divTableOuterCellRightBottom { display: flex !important; align-items: center; justify-content: center; min-width: 0; min-height: 0; padding: 4px !important; overflow: hidden; border: 0 !important; background: rgba(235, 221, 202, .55) !important; color: #7c5750 !important; box-shadow: inset 0 0 0 .5px rgba(117, 63, 52, .22); font-size: clamp(9px, 1.7vw, 12px) !important; font-weight: 650 !important; line-height: 1.25; text-align: center; overflow-wrap: anywhere; }

		/* ---------- Details (legacy rendered rows) ---------- */
		#birthHead { display: none !important; }
		#birthdetails { display: block; }
		#birthDetail {
			display: grid !important;
			grid-template-columns: repeat(2, minmax(0, 1fr));
			column-gap: 36px;
			width: 100% !important;
			max-width: none;
			height: auto !important;
			margin: 0 !important;
			padding: 10px 24px !important;
			overflow: visible;
			border: 1px solid var(--line);
			border-radius: var(--radius-lg);
			background: var(--surface) !important;
			box-shadow: var(--shadow-md);
			text-align: left;
		}
		#birthDetail > .divTableRow { display: flex; align-items: baseline; gap: 12px; min-width: 0; min-height: 46px; padding: 10px 1px; border: 0; border-bottom: 1px solid var(--line); background: transparent !important; }
		#birthDetail > .divTableRow > .divPanchangHeading, #birthDetail > .divTableRow > .divPanchangHeadingRed { display: block; flex: 0 0 42%; max-width: 42%; width: auto; height: auto !important; margin: 0; padding: 0; border: 0; background: transparent !important; color: var(--muted) !important; font-size: 12px; font-weight: 600; line-height: 1.5; text-align: left; }
		#birthDetail > .divTableRow > .divPanchangHeadingRed { color: var(--accent) !important; }
		#birthDetail > .divTableRow > .divPanchang { display: block; flex: 1 1 0; min-width: 0; width: auto; height: auto !important; margin: 0; padding: 0; border: 0; background: transparent !important; color: var(--ink) !important; font-size: 13.5px !important; font-weight: 650 !important; line-height: 1.55; text-align: left; overflow-wrap: anywhere; }
		#birthDetail > .divTableRow > [onclick] { color: var(--maroon-700) !important; cursor: pointer; text-decoration: underline; text-decoration-color: rgba(108, 35, 56, .25); text-decoration-thickness: 1px; text-underline-offset: 3px; }
		#birthDetail > .divTableRow > [onclick]:hover { color: var(--saffron-strong) !important; text-decoration-color: currentColor; }
		#birthDetail .divSmall { display: block; margin-top: 4px; color: var(--muted); font-size: 10.5px; font-weight: 500; line-height: 1.5; }
		#birthDetail a { color: var(--maroon-700); text-decoration: underline; text-underline-offset: 2px; }
		#birthDetail mark { padding: 0 3px; border-radius: 3px; background: var(--gold-soft); color: var(--maroon-950); }
		#birthDetail br { line-height: 1; }

		/* ---------- Legacy reading tables and data cards ---------- */
		.blueTable {
			display: block;
			width: 100% !important;
			height: auto !important;
			margin: 0 auto 10px;
			padding: 4px 10px;
			overflow: hidden;
			border: 1px solid var(--line);
			border-radius: 18px;
			background: var(--surface);
			box-shadow: var(--shadow-sm);
			color: var(--ink);
			font-family: var(--font-sans);
			font-size: 13px;
			text-align: left;
		}
		.blueTable .divTableRow { display: flex; align-items: stretch; width: 100%; min-height: 44px; border: 0; border-bottom: 1px solid var(--line); }
		.blueTable .divTableRow:last-child { border-bottom: 0; }
		.blueTable .divTableRow > * { flex: 1 1 0; display: flex; align-items: center; min-width: 0; padding: 10px 9px; border: 0 !important; background: transparent !important; color: inherit; font-size: 12.5px; line-height: 1.5; font-weight: 500; text-align: left; overflow-wrap: anywhere; }
		.blueTable .divTableRow > .divPanchangHeadingSmall { color: var(--maroon-800); font-weight: 750; }
		.blueTable .divTableRow > .divPanchangSmall { color: var(--ink-soft); font-weight: 550; }
		.blueTable .divTableRow > .divPanchangSmallGreen { color: var(--teal); font-weight: 650; }
		.blueTable .divThaaraPalanWhite { display: flex; align-items: center; justify-content: center; color: var(--ink-soft); font-size: 11.5px; font-weight: 600; text-align: center; }
		#graha .blueTable, #gocharam .blueTable { max-width: 940px; }
		#graha > center, #gocharam > center { display: block; text-align: left; }
		#graha .blueTable .divTableRow:nth-child(even):not(:first-child), #gocharam .blueTable .divTableRow:nth-child(even):not(:first-child) { background: rgba(251, 246, 238, .5); }
		#graha .blueTable .divTableRow[onclick], #bukthiMatable .divTableRow[onclick] { cursor: pointer; }
		#graha .blueTable .divTableRow[onclick]:hover { background: var(--surface-warm); }
		#starlordBodyMutable, #starlordBodyMutable_transit { padding-top: 0; padding-bottom: 1px; }
		#starlordBodyMutable > .divTableRow:first-child, #thithiYogamKaranamBodyMutable > .divTableRow:first-child, #abhijitBodyMutable > .divTableRow:first-child, #kpBodyMutable > .divTableRow:first-child, #starlordBodyMutable_transit > .divTableRow:first-child, #BukthiMatable > .divTableRow:first-child { background: var(--surface-soft); }
		#starlordBodyMutable > .divTableRow:first-child > *, #thithiYogamKaranamBodyMutable > .divTableRow:first-child > *, #abhijitBodyMutable > .divTableRow:first-child > *, #kpBodyMutable > .divTableRow:first-child > *, #starlordBodyMutable_transit > .divTableRow:first-child > *, #BukthiMatable > .divTableRow:first-child > * { color: var(--muted); font-size: 10.5px; font-weight: 700; letter-spacing: .04em; line-height: 1.4; text-transform: uppercase; }
		#starlordBodyMutable > .divTableRow:not(:first-child) > *:first-child, #starlordBodyMutable_transit > .divTableRow:not(:first-child) > *:first-child { flex: 0 0 62px; color: var(--maroon-800); font-weight: 750; }
		#thithiYogamKaranamBodyMutable .divTableRow > *, #abhijitBodyMutable .divTableRow > *, #kpBodyMutable .divTableRow > * { text-align: center; justify-content: center; }

		/* Titles rendered by the legacy reading functions */
		.blueTable[id$="HeadMutable"], #DasaMatable {
			display: block !important;
			width: auto !important;
			max-width: 940px;
			height: auto !important;
			margin: 28px auto 10px;
			padding: 0 4px;
			overflow: visible;
			border: 0 !important;
			border-radius: 0;
			background: transparent !important;
			box-shadow: none !important;
		}
		.blueTable[id$="HeadMutable"] > .divTableRow, #DasaMatable > .divTableRow { display: block; min-height: 0; border: 0; }
		.blueTable[id$="HeadMutable"] > .divTableRow > *, #DasaMatable > .divTableRow > * { display: block; width: auto; padding: 0; }
		.blueTable[id$="HeadMutable"] h6, #DasaMatable h6 { display: flex; align-items: center; gap: 9px; margin: 0; color: var(--maroon-950) !important; font-family: var(--font-sans); font-size: 17px; font-weight: 800; line-height: 1.35; letter-spacing: -.01em; }
		.blueTable[id$="HeadMutable"] h6::before, #DasaMatable h6::before { content: ""; width: 5px; height: 18px; flex: none; border-radius: 4px; background: linear-gradient(180deg, var(--saffron), var(--maroon-700)); }
		#DasaMatable { margin-top: 28px; }

		/* Dasa / Bukthi table */
		#BukthiMatable { max-height: min(60vh, 560px); padding: 0 10px 4px; overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: rgba(120, 70, 80, .35) transparent; -webkit-mask-image: linear-gradient(to bottom, #000 calc(100% - 20px), transparent 100%); mask-image: linear-gradient(to bottom, #000 calc(100% - 20px), transparent 100%); }
		#BukthiMatable::-webkit-scrollbar { width: 6px; }
		#BukthiMatable::-webkit-scrollbar-thumb { border-radius: 999px; background: rgba(120, 70, 80, .3); }
		#BukthiMatable > .divTableRow:first-child { position: sticky; top: 0; z-index: 3; background: var(--surface-soft) !important; box-shadow: 0 1px 0 var(--line); }
		#BukthiMatable .divTableRow { cursor: pointer; transition: background .15s ease; }
		#BukthiMatable .divTableRow:not(:first-child):hover { background: var(--surface-warm); }
		#BukthiMatable .divTableRow > .divDasaHeading, #BukthiMatable .divTableRow > .divDasa { font-variant-numeric: tabular-nums; }
		#BukthiMatable .divTableRow > .divDasaHeading { color: var(--maroon-800); font-weight: 750; }
		#BukthiMatable .divTableRow:not(:first-child) > .divDasaHeading:not(:first-child) { color: var(--ink-soft); font-weight: 600; }
		#BukthiMatable .divTableRow > .divBukthiHeading { color: var(--maroon-800); font-weight: 700; }
		#BukthiMatable .divTableRow:has(.divCurrentBukthi) { background: #fff3d6 !important; }
		#BukthiMatable .divTableRow > .divCurrentBukthi, #BukthiMatable .divTableRow > .divBukthi, #BukthiMatable .divTableRow > .divBirthBukthi { color: var(--ink-soft); font-size: 12px; font-variant-numeric: tabular-nums; }
		#BukthiMatable .divTableRow > .divBukthiHeading[id="divCurrentBukthi"], #BukthiMatable .divTableRow > .divCurrentBukthi[id="divCurrentBukthi"] { color: var(--saffron-strong); font-weight: 800; }

		/* ---------- Chart pickers / varga / ashtavarga ---------- */
		.picker-card { max-width: 940px; padding: 22px 24px 20px; }
		.chart-picker { display: flex; flex-direction: column; gap: 8px; max-width: 500px; margin-bottom: 18px; }
		.chart-picker label { color: var(--muted); font-size: 10.5px; font-weight: 750; letter-spacing: .1em; text-transform: uppercase; }
		.select-control { position: relative; }
		.select-control select { width: 100%; min-height: 50px; padding: 0 46px 0 16px; border: 1px solid var(--line-strong); border-radius: 14px; background-color: var(--surface); color: var(--ink); font-family: var(--font-sans); font-size: 14px; font-weight: 650; cursor: pointer; -webkit-appearance: none; appearance: none; box-shadow: var(--shadow-sm); background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%236b4a56' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 15px center; background-size: 18px; transition: border-color .18s ease, box-shadow .18s ease; }
		.select-control select:hover { border-color: var(--saffron); }
		.select-control select:focus { outline: none; border-color: var(--saffron); box-shadow: 0 0 0 4px rgba(231, 138, 47, .16); }
		.varga-chart, .ashtavarga-chart { display: none; }
		.varga-chart.is-active, .ashtavarga-chart.is-active { display: block; animation: bcFadeUp .28s ease both; }
		.varga-chart > center, .ashtavarga-chart > center { display: block; text-align: center; }
		.varga-chart > center > p, .ashtavarga-chart > center > p { max-width: 460px; margin: 0 auto 15px; color: var(--muted); font-size: 12.5px; font-weight: 550; line-height: 1.6; text-align: center; }
		.varga-chart > center > center, .ashtavarga-chart > center > center { display: block; }
		@keyframes bcFadeUp { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

		/* ---------- Notes ---------- */
		.notes-card { max-width: 940px; padding: 24px; }
		.notes-card form { width: 100%; margin: 0; }
		.editable { width: 100%; min-height: 132px; margin: 0 0 14px; padding: 15px 16px; border: 1px solid var(--line); border-radius: 16px; outline: none; background: var(--surface-soft); color: var(--ink); font-family: var(--font-sans); font-size: 14px; line-height: 1.75; text-align: left; overflow-wrap: anywhere; transition: border-color .18s ease, box-shadow .18s ease, background .18s ease; }
		.editable:hover { border-color: var(--line-strong); }
		.editable:focus { border-color: var(--saffron); background: #fff; box-shadow: 0 0 0 4px rgba(231, 138, 47, .12); }
		.editable:empty::before { content: "இங்கே உங்கள் குறிப்புகளை எழுதலாம்…"; color: var(--muted); pointer-events: none; }
		.editable mark { padding: 1px 4px; border-radius: 4px; background: var(--gold-soft); color: var(--maroon-950); }
		.notes-foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
		.notes-hint { margin: 0; color: var(--muted); font-size: 11.5px; line-height: 1.5; }

		/* ---------- Footer ---------- */
		.app-footer { margin-top: 20px; padding: 26px 24px calc(30px + env(safe-area-inset-bottom, 0px)); border-top: 1px solid var(--line); color: var(--muted); text-align: center; }
		.footer-brand { display: inline-flex; align-items: center; gap: 8px; color: var(--maroon-800); font-size: 14px; font-weight: 800; letter-spacing: -.01em; }
		.footer-brand .icon { width: 17px; height: 17px; color: var(--saffron-strong); }
		.footer-note { margin: 6px 0 0; font-size: 11px; line-height: 1.6; }

		/* ---------- Birth details editor ---------- */
		.editor-overlay { position: fixed; inset: 0; z-index: 150; display: flex; align-items: center; justify-content: center; padding: 24px; background: rgba(29, 12, 22, .6); -webkit-backdrop-filter: blur(5px); backdrop-filter: blur(5px); animation: bcFadeIn .2s ease both; }
		.editor-sheet { width: min(100%, 690px); max-height: calc(100vh - 48px); max-height: calc(100dvh - 48px); overflow-y: auto; padding: 26px 28px 24px; border: 1px solid rgba(255, 255, 255, .4); border-radius: 26px; background: var(--surface); box-shadow: 0 34px 90px -24px rgba(15, 5, 12, .65); animation: bcSheetIn .26s ease both; -webkit-overflow-scrolling: touch; }
		.editor-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
		.editor-head .section-kicker { margin-bottom: 4px; }
		.editor-head h2 { margin: 0; color: var(--maroon-950); font-size: 22px; font-weight: 800; line-height: 1.3; letter-spacing: -.015em; }
		.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
		.field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
		.field--full { grid-column: 1 / -1; }
		.field > span, .field > label { color: var(--ink-soft); font-size: 11.5px; font-weight: 700; letter-spacing: .02em; line-height: 1.4; }
		.field em { color: var(--accent); font-style: normal; }
		.field input, .field select { width: 100%; min-height: 47px; padding: 0 13px; border: 1px solid var(--line-strong); border-radius: 12px; background: var(--surface-soft); color: var(--ink); font-family: var(--font-sans); font-size: 16px; font-weight: 550; line-height: 1.3; -webkit-appearance: none; appearance: none; transition: border-color .18s ease, box-shadow .18s ease, background .18s ease; }
		.field select { padding-right: 36px; cursor: pointer; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%236b4a56' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; background-size: 17px; }
		.field input:hover, .field select:hover { border-color: rgba(196, 106, 22, .55); }
		.field input:focus, .field select:focus { outline: none; border-color: var(--saffron); background-color: #fff; box-shadow: 0 0 0 4px rgba(231, 138, 47, .14); }
		.field input::placeholder { color: #a39197; }
		.field .field-hint { color: var(--muted); font-size: 10.5px; line-height: 1.45; }
		.search-box { position: relative; }
		.search-box .result { position: absolute; left: 0; right: 0; top: calc(100% + 5px); z-index: 20; max-height: 220px; overflow-y: auto; border: 1px solid var(--line-strong); border-radius: 12px; background: var(--surface); box-shadow: 0 18px 40px -18px rgba(43, 13, 28, .45); }
		.search-box .result:empty { display: none; }
		.search-box .result div, .search-box .result p { padding: 11px 13px !important; margin: 0 !important; border: 0 !important; border-bottom: 1px solid var(--line) !important; background: transparent !important; color: var(--ink) !important; font-family: var(--font-sans); font-size: 13px !important; font-weight: 600 !important; line-height: 1.45; cursor: pointer; }
		.search-box .result div:last-child, .search-box .result p:last-child { border-bottom: 0 !important; }
		.search-box .result div:hover, .search-box .result p:hover { background: var(--surface-soft) !important; }
		.editor-divider { display: flex; align-items: center; gap: 10px; margin: 20px 0 14px; color: var(--saffron-strong); font-size: 10px; font-weight: 750; letter-spacing: .12em; text-transform: uppercase; }
		.editor-divider::before, .editor-divider::after { content: ""; height: 1px; flex: 1; background: var(--line); }
		.editor-actions { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 9px; margin-top: 22px; padding-top: 18px; border-top: 1px solid var(--line); }
		@keyframes bcFadeIn { from { opacity: 0; } to { opacity: 1; } }
		@keyframes bcSheetIn { from { opacity: 0; transform: translateY(10px) scale(.985); } to { opacity: 1; transform: translateY(0) scale(1); } }

		/* ---------- Detail sheets and remedial overlay ---------- */
		.thithiDetailsDiv, .nakDetailsDiv, .karanaDetailsDiv, .yogiDetailsDiv, .ayogiDetailsDiv, .mudakkuDetailsDiv, .kuberaDetailsDiv, .rasiDetailsDiv, .destinyPointDetailsDiv, .athrishtaPointDetailsDiv, .dhurathrishtaPointDetailsDiv, .sugaPointDetailsDiv {
			position: fixed !important;
			inset: 0 !important;
			z-index: 140 !important;
			display: none;
			align-items: center;
			justify-content: center;
			width: 100% !important;
			height: 100% !important;
			padding: 20px;
			overflow-y: auto;
			background: rgba(29, 12, 22, .6) !important;
			-webkit-backdrop-filter: blur(5px);
			backdrop-filter: blur(5px);
		}
		.thithiDetailsDiv .parigaaram-grid-container, .nakDetailsDiv .parigaaram-grid-container, .karanaDetailsDiv .parigaaram-grid-container, .yogiDetailsDiv .parigaaram-grid-container, .ayogiDetailsDiv .parigaaram-grid-container, .mudakkuDetailsDiv .parigaaram-grid-container, .kuberaDetailsDiv .parigaaram-grid-container, .rasiDetailsDiv .parigaaram-grid-container, .destinyPointDetailsDiv .parigaaram-grid-container, .athrishtaPointDetailsDiv .parigaaram-grid-container, .dhurathrishtaPointDetailsDiv .parigaaram-grid-container, .sugaPointDetailsDiv .parigaaram-grid-container, .allParigaaramDiv .parigaaram-grid-container {
			display: grid;
			grid-template-columns: minmax(120px, .78fr) minmax(0, 1.35fr);
			width: min(100%, 640px);
			max-height: calc(100vh - 40px);
			max-height: calc(100dvh - 40px);
			margin: 0 auto;
			padding: 0;
			overflow-y: auto;
			gap: 0;
			align-content: start;
			border: 1px solid var(--line);
			border-radius: 24px;
			background: var(--surface) !important;
			box-shadow: 0 34px 90px -24px rgba(15, 5, 12, .7);
			color: var(--ink);
			text-align: left;
		}
		.parigaaram-grid-item { display: flex; align-items: center; justify-content: flex-start; min-width: 0; min-height: 48px; height: auto !important; padding: 12px 18px; border: 0; border-bottom: 1px solid var(--line); background: var(--surface) !important; color: var(--ink) !important; font-family: var(--font-sans); font-size: 13px; font-weight: 500; line-height: 1.55; text-align: left; overflow-wrap: anywhere; }
		.parigaaram-grid-item-head { grid-column: 1 / -1; justify-content: center; padding: 20px 54px 20px 20px; border-bottom: 0; border-radius: 24px 24px 0 0; background: linear-gradient(135deg, var(--maroon-900), var(--maroon-700)) !important; color: #fff !important; font-size: 16px; font-weight: 750; text-align: center; }
		.parigaaram-grid-item-left { justify-content: flex-start; border-right: 1px solid var(--line); background: var(--surface-soft) !important; color: var(--muted) !important; font-size: 12px; font-weight: 650; }
		.parigaaram-grid-item-right { justify-content: flex-start; background: var(--surface) !important; color: var(--ink) !important; font-weight: 550; }
		.parigaaram-grid-item-right a { color: var(--maroon-700) !important; font-weight: 650; text-decoration: underline; text-underline-offset: 3px; }
		.parigaaram-grid-item-right img { max-width: 100% !important; height: auto; max-height: 190px; object-fit: contain; border-radius: 12px; }
		.parigaaram-grid-container .actionBtn { display: none !important; }
		.sheet-close { position: fixed; top: max(18px, env(safe-area-inset-top, 18px)); right: 18px; z-index: 2; display: grid; place-items: center; width: 42px; height: 42px; padding: 0; border: 1px solid rgba(255, 255, 255, .25); border-radius: 50%; background: rgba(43, 13, 28, .72); color: #fff; font-size: 24px; line-height: 1; -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
		.sheet-close:hover { background: var(--maroon-700); }
		.allParigaaramDiv { position: fixed !important; inset: 0 !important; z-index: 135 !important; display: none; width: 100% !important; height: 100% !important; margin: 0 !important; padding: calc(74px + env(safe-area-inset-top, 0px)) 24px 50px; overflow-y: auto; background: var(--bg) !important; background-image: radial-gradient(900px 520px at 88% -8%, rgba(231, 138, 47, .13), transparent 64%); }
		.allParigaaramDiv .close-btn { position: fixed; top: max(18px, env(safe-area-inset-top, 18px)); right: 18px; z-index: 2; display: grid; place-items: center; width: 44px; height: 44px; padding: 0; border: 0; border-radius: 50%; background: var(--maroon-900); color: #fff; font-size: 22px; font-weight: 600; box-shadow: 0 10px 24px -10px rgba(43, 13, 28, .7); }
		.allParigaaramDiv .parigaaram-grid-container { width: min(100%, 620px); max-height: none; margin: 0 auto 20px !important; box-shadow: var(--shadow-md); }
		.allParigaaramDiv > br { display: none; }
		/* Legacy pages call this overlay with its old close button; make it sticky on desktop too */
		@media (min-width: 900px) { .allParigaaramDiv { padding-left: 36px; padding-right: 36px; } .allParigaaramDiv .parigaaram-grid-container { display: inline-grid; width: calc(50% - 14px); margin: 0 12px 20px 0 !important; vertical-align: top; } }

		/* ---------- Wallpaper ---------- */
		.wallpaper { background: #1e0a16 !important; background-image: radial-gradient(800px 500px at 85% 0%, rgba(231, 138, 47, .22), transparent 60%), linear-gradient(150deg, #210a17, #3d1128 60%, #5a1c30) !important; height: 100vh !important; height: 100dvh !important; overflow-y: auto; padding: env(safe-area-inset-top, 0px) 0 env(safe-area-inset-bottom, 0px); }
		.wallpaper > .x { position: sticky; top: 12px; z-index: 3; display: flex; justify-content: flex-end; padding: 4px 20px 8px; }
		.wallpaper > .x a { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 0 16px; border: 1px solid rgba(255, 255, 255, .25) !important; border-radius: 999px; background: rgba(20, 5, 14, .55); color: #fff !important; font-family: var(--font-sans); font-size: 11px; font-weight: 700; letter-spacing: .06em; -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
		.wallpaper_container { display: grid !important; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; width: min(100%, 1180px) !important; height: auto !important; margin: 0 auto; padding: 0 20px 28px; }
		.wallpaper_item { display: flex; flex-direction: column; align-items: stretch; justify-content: flex-start; gap: 0; min-width: 0; min-height: 0; height: auto !important; padding: 14px 14px 0 !important; overflow: hidden; border: 1px solid rgba(255, 255, 255, .1) !important; border-radius: 18px; background: rgba(255, 255, 255, .06) !important; color: rgba(255, 255, 255, .82) !important; font-family: var(--font-sans); font-size: 11.5px; font-weight: 600; line-height: 1.45; text-align: center; }
		.wallpaper_img { width: 100%; height: auto; aspect-ratio: 1 / 1; margin-top: 10px; padding: 0 4% 4%; object-fit: contain; border-radius: 0 0 14px 14px; background: rgba(255, 255, 255, .04); }

		/* ---------- Anthram / sookshma / prana drill-down overlays ---------- */
		.anthramDiv, .sookshmaDiv, .pranaDiv { position: fixed !important; inset: 0; z-index: 160; display: none; width: 100%; height: 100%; padding: 26px 16px; overflow-y: auto; background: rgba(24, 9, 18, .74) !important; -webkit-backdrop-filter: blur(5px); backdrop-filter: blur(5px); }
		.anthramDiv > center, .sookshmaDiv > center, .pranaDiv > center { display: block; }
		.anthramDiv .blueTable, .sookshmaDiv .blueTable, .sookshmaDiv .greenTable, .pranaDiv .blueTable, .pranaDiv .greenTable, .pranaDiv .divTable { display: block !important; width: min(100%, 560px) !important; max-width: 560px !important; height: auto !important; margin: 0 auto 10px !important; padding: 4px 8px; border: 1px solid var(--line); border-radius: 18px; background: var(--surface) !important; box-shadow: 0 28px 70px -22px rgba(0, 0, 0, .65); color: var(--ink) !important; font-family: var(--font-sans); font-size: 12px; text-align: left; overflow: hidden; }
		.anthramDiv .divTableRow, .sookshmaDiv .divTableRow, .pranaDiv .divTableRow { display: flex; align-items: stretch; width: 100%; border-bottom: 1px solid var(--line); cursor: pointer; }
		.anthramDiv .divTableRow:last-child, .sookshmaDiv .divTableRow:last-child, .pranaDiv .divTableRow:last-child { border-bottom: 0; }
		.anthramDiv .divTableRow:hover, .sookshmaDiv .divTableRow:hover, .pranaDiv .divTableRow:hover { background: var(--surface-soft); }
		.anthramDiv .divTableRow > div, .sookshmaDiv .divTableRow > div, .pranaDiv .divTableRow > div { flex: 1 1 0; display: flex; align-items: center; justify-content: center; min-width: 0; padding: 11px 8px; border: 0; background: transparent; color: var(--ink); font-size: 11.5px; font-weight: 600; line-height: 1.4; text-align: center; }
		.anthramDiv .divTableRow > div:first-child, .sookshmaDiv .divTableRow > div:first-child, .pranaDiv .divTableRow > div:first-child { flex: 1.5 1 0; color: var(--maroon-800); font-weight: 750; }
		.anthramDiv .divTableRow:first-child > div, .sookshmaDiv .divTableRow:first-child > div, .pranaDiv .divTableRow:first-child > div { justify-content: center; background: var(--maroon-900); color: #fff; font-size: 14px; font-weight: 750; letter-spacing: .02em; }
		.anthramDiv .divCurrAnthra, .sookshmaDiv .divCurrSookshma, .pranaDiv .divCurrPrana { background: #fff0cc !important; color: var(--saffron-strong) !important; font-weight: 800 !important; }
		.dasa-close-btn { position: fixed !important; top: max(20px, env(safe-area-inset-top, 20px)) !important; right: 20px !important; z-index: 5; display: grid; place-items: center; width: 44px !important; height: 44px !important; padding: 0 !important; border: 1px solid rgba(255, 255, 255, .3) !important; border-radius: 50% !important; background: rgba(43, 13, 28, .82) !important; color: #fff !important; font-size: 22px !important; font-weight: 500 !important; line-height: 1; opacity: 1 !important; -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
		.dasa-close-btn:hover { background: var(--maroon-700) !important; }

		/* ---------- Loader & legacy hidden leftovers ---------- */
		#karanamDiv, #divNotes { display: none; }
		#loader { display: none; position: fixed; top: 50%; left: 50%; z-index: 200; width: 46px; height: 46px; margin: -23px 0 0 -23px; border: 3px solid rgba(255, 255, 255, .35); border-top-color: var(--saffron); border-radius: 50%; background: transparent; animation: bcSpin .8s linear infinite; }
		@keyframes bcSpin { to { transform: rotate(360deg); } }

		/* ---------- Responsive ---------- */
		@media (max-width: 900px) {
			.grid, .chart-secondary-grid { grid-template-columns: 1fr; max-width: 540px; }
			.hero { padding: 28px 26px 24px; border-radius: 28px; }
			.hero h1 { font-size: clamp(27px, 4vw, 36px); }
			#birthDetail { column-gap: 26px; }
		}
		@media (max-width: 720px) {
			:root { --topbar-h: 60px; }
			.topbar { padding: 0 15px; gap: 9px; }
			.topbar-links { display: none; }
			.topbar-back { display: inline-grid; place-items: center; width: 36px; height: 36px; flex: none; border: 1px solid var(--line); border-radius: 50%; background: var(--surface); color: var(--maroon-900); }
			.topbar-back .icon { width: 18px; height: 18px; }
			.brand { gap: 9px; }
			.brand-mark { width: 34px; height: 34px; border-radius: 11px; }
			.brand-mark .icon { width: 19px; height: 19px; }
			.brand-name { font-size: 16px; }
			.brand-sub { font-size: 8px; }
			.topbar .btn--accent { min-height: 36px; padding: 0 12px; font-size: 11.5px; gap: 6px; }
			.topbar .btn--accent .icon { width: 15px; height: 15px; }
			.mobile-only { display: inline-flex !important; }
			.desktop-only { display: none !important; }
			.page-container { padding: 0 15px; }
			.hero { margin-top: 15px; padding: 22px 19px 20px; border-radius: 24px; }
			.hero-top { gap: 12px; }
			.hero-identity { gap: 13px; align-items: flex-start; }
			.hero-avatar { width: 52px; height: 52px; font-size: 22px; box-shadow: inset 0 0 0 2px rgba(255, 255, 255, .26), 0 10px 20px -10px rgba(0, 0, 0, .45); }
			.hero-eyebrow { margin-bottom: 5px; font-size: 9px; letter-spacing: .1em; gap: 6px; }
			.hero h1 { font-size: clamp(25px, 7.4vw, 34px); }
			.hero-submeta { margin-top: 5px; font-size: 11px; gap: 6px; }
			.hero-badge { display: none; }
			.hero-watermark { right: 10px; bottom: -32px; font-size: 150px; }
			.hero-facts { grid-template-columns: 1fr 1fr; gap: 14px 0; margin-top: 20px; padding-top: 16px; }
			.hero-fact { padding: 0 12px; gap: 9px; }
			.hero-fact:nth-child(3) { grid-column: 1 / -1; padding: 13px 0 0; border-left: 0; border-top: 1px solid rgba(255, 255, 255, .1); }
			.hero-fact:nth-child(2) { border-left: 1px solid rgba(255, 255, 255, .12); }
			.fact-icon { width: 29px; height: 29px; border-radius: 9px; }
			.fact-icon .icon { width: 14px; height: 14px; }
			.fact-label { font-size: 8.5px; }
			.fact-value { font-size: 12.5px; }
			.fact-sub { font-size: 10px; }
			.hero-insights { flex-wrap: nowrap; overflow-x: auto; margin: 16px -19px 0; padding: 0 19px 3px; scrollbar-width: none; }
			.hero-insights::-webkit-scrollbar { display: none; }
			.insight-pill { flex: none; min-height: 32px; padding: 6px 10px; font-size: 11px; }
			.insight-label { font-size: 9px; }
			.insight-pill strong { font-size: 11.5px; }
			.action-bar { flex-wrap: nowrap; overflow-x: auto; margin: 14px -15px 10px; padding: 0 15px 4px; gap: 8px; scrollbar-width: none; }
			.action-bar::-webkit-scrollbar { display: none; }
			.action-bar .btn { flex: none; min-height: 40px; padding: 0 14px; font-size: 12px; }
			.action-bar .action-spacer { display: none; }
			.section-nav-wrap { margin: 0 -15px 20px; padding: 0 15px; }
			.section-nav { padding-top: 6px; padding-bottom: 10px; }
			.page-section { margin-bottom: 30px; }
			.section-heading { align-items: flex-start; margin-bottom: 12px; }
			.section-heading h2 { font-size: 22px; }
			.section-sub { font-size: 12px; }
			.section-badge { display: none; }
			.content-card { padding: 16px; border-radius: 22px; }
			.chart-card { padding: 13px 12px 13px; border-radius: 22px; }
			.chart-board { border-radius: 15px; }
			.chart-cell { font-size: clamp(9px, 2.7vw, 14px); padding: 3px; }
			.chart-cell--outer { font-size: clamp(8px, 2.1vw, 11px); }
			.chart-cell--house { padding: 4px 2px; }
			.thithi_soonyam, .thithi_soonyam_main { font-size: 6.5px; padding: 1px 2px; margin-left: 1px; }
			.chart-legend { gap: 6px 12px; margin-top: 13px; padding-top: 11px; font-size: 10px; }
			.naadi-card { margin-top: 12px; padding: 14px; }
			.divBNN > div:last-child { gap: 6px 7px !important; }
			.divBNN > div:last-child > div { min-width: 36px; padding: 5px 6px; }
			.chart-secondary-grid { gap: 12px; margin-top: 12px; max-width: 500px; }
			.mini-chart-card { padding: 15px 13px 12px; border-radius: 22px; }
			.mini-chart-head { margin-bottom: 12px; }
			.mini-chart-title { font-size: 16px; }
			.mini-chart-sub { font-size: 10.5px; }
			#d9_chart, #bhava_chart, .varga-chart .blueTable, .ashtavarga-chart .blueTable { border-radius: 15px; }
			#d9_chart .divTableCell, #d9_chart .divTableCenterCell, #bhava_chart .divTableCell, #bhava_chart .divTableCenterCell1, .varga-chart .blueTable .divTableCell, .varga-chart .blueTable .divTableCenterCell, .ashtavarga-chart .blueTable .divTableCell, .ashtavarga-chart .blueTable .divTableCenterCell { font-size: clamp(9px, 2.9vw, 14px) !important; padding: 3px !important; }
			#bhava_chart .divTableOuterCell, #bhava_chart .divTableOuterCellLeftTop, #bhava_chart .divTableOuterCellRightTop, #bhava_chart .divTableOuterCellLeftBottom, #bhava_chart .divTableOuterCellRightBottom { font-size: clamp(8px, 2.25vw, 11px) !important; padding: 3px !important; }
			#birthDetail { grid-template-columns: 1fr; padding: 6px 16px !important; border-radius: 22px; }
			#birthDetail > .divTableRow { min-height: 42px; padding: 9px 0; }
			#birthDetail > .divTableRow > .divPanchangHeading, #birthDetail > .divTableRow > .divPanchangHeadingRed { flex-basis: 41%; max-width: 41%; font-size: 11.5px; }
			#birthDetail > .divTableRow > .divPanchang { font-size: 13px !important; }
			.blueTable { padding: 3px 6px; border-radius: 16px; }
			.blueTable .divTableRow > * { padding: 9px 6px; font-size: 11.5px; }
			#starlordBodyMutable > .divTableRow:not(:first-child) > *:first-child, #starlordBodyMutable_transit > .divTableRow:not(:first-child) > *:first-child { flex-basis: 48px; }
			#starlordBodyMutable > .divTableRow:first-child > *, #thithiYogamKaranamBodyMutable > .divTableRow:first-child > *, #abhijitBodyMutable > .divTableRow:first-child > *, #kpBodyMutable > .divTableRow:first-child > *, #starlordBodyMutable_transit > .divTableRow:first-child > *, #BukthiMatable > .divTableRow:first-child > * { font-size: 9px; letter-spacing: 0; }
			#BukthiMatable .divTableRow > .divCurrentBukthi, #BukthiMatable .divTableRow > .divBukthi, #BukthiMatable .divTableRow > .divBirthBukthi { font-size: 11px; }
			.blueTable[id$="HeadMutable"] h6, #DasaMatable h6 { font-size: 16px; }
			.picker-card { padding: 16px 14px 15px; }
			.chart-picker { margin-bottom: 12px; }
			.notes-card { padding: 16px; }
			.editable { min-height: 110px; padding: 12px 13px; font-size: 13.5px; }
			.editor-overlay { align-items: flex-end; padding: 0; }
			.editor-sheet { width: 100%; max-height: 94vh; max-height: 94dvh; padding: 19px 17px calc(16px + env(safe-area-inset-bottom, 0px)); border-radius: 26px 26px 0 0; animation-name: bcMobileSheetIn; }
			.editor-head { margin-bottom: 14px; }
			.editor-head h2 { font-size: 20px; }
			.editor-overlay .form-grid { gap: 10px 12px; }
			.editor-overlay .field input, .editor-overlay .field select { min-height: 44px; }
			.editor-overlay .editor-divider { margin: 14px 0 11px; }
			.editor-overlay .editor-actions { margin-top: 14px; padding-top: 12px; }
			.wallpaper_container { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; padding: 0 12px 24px; }
			.wallpaper_item { padding: 10px 8px 0 !important; border-radius: 14px; font-size: 10px; }
			.wallpaper_img { margin-top: 7px; border-radius: 0 0 10px 10px; }
			.allParigaaramDiv { padding: calc(66px + env(safe-area-inset-top, 0px)) 14px 40px; }
			.allParigaaramDiv .parigaaram-grid-container { width: 100%; }
			.thithiDetailsDiv, .nakDetailsDiv, .karanaDetailsDiv, .yogiDetailsDiv, .ayogiDetailsDiv, .mudakkuDetailsDiv, .kuberaDetailsDiv, .rasiDetailsDiv, .destinyPointDetailsDiv, .athrishtaPointDetailsDiv, .dhurathrishtaPointDetailsDiv, .sugaPointDetailsDiv { padding: 13px; }
			.parigaaram-grid-item { padding: 11px 12px; font-size: 12px; }
			.parigaaram-grid-item-head { padding: 17px 48px 17px 14px; font-size: 14.5px; }
			.parigaaram-grid-item-left { font-size: 11px; }
			.anthramDiv, .sookshmaDiv, .pranaDiv { padding: 74px 10px 20px; }
			.anthramDiv .divTableRow > div, .sookshmaDiv .divTableRow > div, .pranaDiv .divTableRow > div { font-size: 10.5px; padding: 10px 5px; }
		}
		@keyframes bcMobileSheetIn { from { opacity: .5; transform: translateY(35px); } to { opacity: 1; transform: translateY(0); } }
		@media (max-width: 360px) {
			.brand-copy { display: none; }
			.topbar { gap: 8px; }
			.topbar .btn--accent { padding: 0 10px; }
		}
		@media (max-width: 400px) {
			.form-grid { grid-template-columns: 1fr; gap: 12px; }
			.field--full { grid-column: auto; }
			.hero { padding: 19px 15px 17px; }
			.hero-avatar { width: 46px; height: 46px; font-size: 20px; }
			.hero-facts { gap: 12px 0; }
			.hero-fact { padding: 0 8px; gap: 7px; }
			.fact-icon { width: 26px; height: 26px; border-radius: 8px; }
			.fact-icon .icon { width: 13px; height: 13px; }
			.fact-value { font-size: 11.5px; }
			.hero-insights { margin-left: -15px; margin-right: -15px; padding-left: 15px; padding-right: 15px; }
			.section-badge { display: none; }
			.wallpaper_container { grid-template-columns: 1fr 1fr; }
		}
		@media (prefers-reduced-motion: reduce) {
			html { scroll-behavior: auto; }
			*, *::before, *::after { animation-duration: .001ms !important; animation-iteration-count: 1 !important; transition-duration: .001ms !important; }
		}
	</style>
	
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.2/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <script src="script.js"></script>
	<script src="panchang.js?<?php echo date('ymdhis'); ?>"></script>
	<script src="my_panchang.js?<?php echo date('ymdhis'); ?>"></script>
	<script src="send_pdf_data.js?<?php echo date('ymdhis'); ?>"></script>
    <script type="text/javascript">
	var timezone = '<?php echo $TZ; ?>';
	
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
				document.getElementById('place').value=inputVal;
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
			
			const datetime = new Date('<?php echo $chart_date." ".$chart_time; ?>');
			updatePanchangData(datetime);
			if (typeof showChart === 'function') { showChart(); }
			if (typeof showAshtaChart === 'function') { showAshtaChart(); }
			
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
		  
		  p = document.getElementById("place").value;
		  if (p == "") {
			document.getElementById("error").innerHTML = "Place must be filled out";
			document.getElementById('place').style.borderColor = "red";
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
			let place = document.getElementById("place").value;
			
			if(place==""){
				document.getElementById('place').value = <?php echo bc_js($place); ?>;
				var tzField = document.getElementById('place_tz');
				if (tzField) { tzField.value = <?php echo bc_js($TZ); ?>; }
			}
		}

		function nameOnBlur() {
			let name = document.getElementById("name").value;
			
			if(name==""){
				document.getElementById('name').value = <?php echo bc_js($in_name); ?>;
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
				z3.style.display = "none";
				z4.style.display = "none";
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
			var z1 = document.getElementById("starlordHeadMutable");
			var z2 = document.getElementById("starlordBodyMutable");
			var z3 = document.getElementById("starlordHeadMutable_boy");
			var z4 = document.getElementById("starlordBodyMutable_boy");
			var z5 = document.getElementById("d9_chart");
			
			if (x.style.display === "none" && y.style.display === "none") {
				x.style.display = "block";
				y.style.display = "block";
				z1.style.display = "none";
				z2.style.display = "none";
				z3.style.display = "none";
				z4.style.display = "none";
				z5.style.display = "none";
			  } else {
				x.style.display = "none";
				y.style.display = "none";
				z1.style.display = "none";
				z2.style.display = "none";
			  }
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
				z3.style.display = "none";
				z4.style.display = "none";
			  } else {
				x.style.display = "none";
				y1.style.display = "none";
				y2.style.display = "none";
				z1.style.display = "none";
				z2.style.display = "none";
				z3.style.display = "none";
				z4.style.display = "none";
			  }
		}
		
		function saveChart()
		{
			var name = document.getElementById("name").value;
			var sex = document.getElementById("sex").value;
			//var place = document.getElementById("nPlace").value;
			var place = document.getElementById("place").value;
			if (place.indexOf("|") === -1) {
				var tzField = document.getElementById("place_tz");
				place = place + "|" + (tzField ? tzField.value : <?php echo bc_js($TZ); ?>);
			}
			var date = document.getElementById("nDate").value;
			var time = document.getElementById("nTime").value;
			var notes = document.getElementById("notesTxt").innerHTML;
			
			//var url = 'saveChartMultiple.php?name=' + name + '&place=' + place + '&date=' + date + '&time=' + time + '&phone=' +'<?php echo $phone; ?>' + '&charttype=b' + '&savemode=' +'<?php echo $saveMode;?>' + '&rowid=' +'<?php echo $g_rowid;?>' + '&notes=' + notes;
			var url = 'saveChartMultiple.php?name=' + name + '&place=' + place + '&date=' + date + '&time=' + time + '&phone=' +'<?php echo $phone; ?>' + '&charttype=b' + '&savemode=' +'<?php echo $saveMode;?>' + '&rowid=' +'<?php echo $g_rowid;?>' + '&sex=' + sex;
			document.getElementById('saveForm').action = url;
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
			var tables = document.querySelectorAll('#graha .blueTable, #gocharam .blueTable');
			for (var i = 0; i < tables.length; i++) {
				tables[i].style.removeProperty('display');
			}
		}
		
		function generatePDF() {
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
		
		function showDetailsDiv(e,type) {
			switch(type){
				case 1:
					divName = "thithiDetailsDiv";
					break;
				case 2:
					divName = "karanaDetailsDiv";
					break;
				case 3:
					divName = "yogiDetailsDiv";
					break;
				case 31:
					divName = "kuberaDetailsDiv";
					break;
				case 4:
					divName = "ayogiDetailsDiv";
					break;
				case 5:
					divName = "nakDetailsDiv";
					break;
				case 6:
					divName = "mudakkuDetailsDiv";
					break;
				case 7:
					divName = "rasiDetailsDiv";
					break;
				case 8:
					divName = "destinyPointDetailsDiv";
					break;
				case 9:
					divName = "athrishtaPointDetailsDiv";
					break;
				case 10:
					divName = "dhurathrishtaPointDetailsDiv";
					break;
				case 11:
					divName = "sugaPointDetailsDiv";
					break;
					
			}
			
			var detailPopup = document.getElementById(divName);
			if (!detailPopup) return;
			detailPopup.style.display = "block";
			clearTimeout(window.bcDetailPopupTimer);
			window.bcDetailPopupTimer = setTimeout(function () {
				if (detailPopup) detailPopup.style.display = "none";
			}, 8000);
			
			//var left  = e.clientX - 100 + "px";
			//var top  = e.clientY  + "px";
			//var left  = e.pageX - 50 + "px";
			var left = e.ScreenX/2 + "px";
			var top  = e.pageY  + "px";
		
			var div = document.getElementById(divName);

			//div.style.left = left;
			//div.style.top = top;
			div.style.left = 0;
			div.style.top = 0;
			//div.style.position = absolute;
			//div.style.left = (e.screenX + window.scrolLeft);
			//div.style.top = (e.screenY + window.scrolTop);
		  
		  //document.getElementById("detailsDiv").style.top = 0;
		  //document.getElementById("detailsDiv").style.left = 0;
		  //document.getElementById("detailsDiv").style. = 0;
		}
		
		function showAllParigaaramDiv() {
			document.getElementById("allParigaaramDiv").style.display = "block";
			
			const anthDiv = document.getElementById('jumpDropdown');
			anthDiv.style.display = 'none';
			
			// Get a reference to your select dropdown
			var dropdown = document.getElementById("birthSectionNav"); // Use your dropdown's ID here

			// Change the selected option back to the first one (index 0)
			dropdown.selectedIndex = 0;
		}
		
		function hideAllParigaaramDiv() {
			document.getElementById("allParigaaramDiv").style.display = "none";
			
			const anthDiv = document.getElementById('jumpDropdown');
			anthDiv.style.display = 'flex';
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

		function hideDetailsDiv() {
			var sheets = document.querySelectorAll('.thithiDetailsDiv, .nakDetailsDiv, .karanaDetailsDiv, .yogiDetailsDiv, .ayogiDetailsDiv, .mudakkuDetailsDiv, .kuberaDetailsDiv, .rasiDetailsDiv, .destinyPointDetailsDiv, .athrishtaPointDetailsDiv, .dhurathrishtaPointDetailsDiv, .sugaPointDetailsDiv');
			for (var i = 0; i < sheets.length; i++) { sheets[i].style.display = 'none'; }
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
	
	// ---------------------- Anthram ----------------------
	function generateAnthram(in_start, in_end, dasa, bukthi) {
	  var anthram_arr = {};
	  var count = 0;

	  var start = new Date(in_start);
	  var dasa_period = {'கே':7,'சுக்':20,'சூரி':6,'சந்':10,'செ':7,'ரா':18,'குரு':16,'சனி':19,'புத':17};
	  var index = Object.keys(dasa_period).indexOf(bukthi);
	  var html_str = "";
	  var curr_date = new Date();

	  html_str += '<center><div class="divTable blueTable" style="width:100%;height:auto">';
	  html_str += '<button class="dasa-close-btn" onclick="hideAnthramDiv()">X</button><div class="divTableRow"><div class="divAnthraHeading" colspan="3">அந்தரம்</div></div></div>';
	  html_str += '<center><div class="divTable blueTable" style="width:100%;height:auto">';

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

		// pass timestamps (ms) to avoid timezone issues with YYYY-MM-DD
		var startMs = start.getTime(), endMs = end.getTime();
		var anthramLord = Object.keys(dasa_period)[i];

		html_str += `<div class="divTableRow"
						onclick="generateSookshma(${startMs}, ${endMs}, '${dasa}', '${bukthi}', '${anthramLord}')">
					  <div class="divAnthraHeading">${dasa} / ${bukthi} / ${anthramLord}</div>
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

		var startMs = start.getTime(), endMs = end.getTime();
		var anthramLord = Object.keys(dasa_period)[i];

		html_str += `<div class="divTableRow"
						onclick="generateSookshma(${startMs}, ${endMs}, '${dasa}', '${bukthi}', '${anthramLord}')">
					  <div class="divAnthraHeading">${dasa} / ${bukthi} / ${anthramLord}</div>
					  <div class="${cellClass}">${s_date}</div>
					  <div class="${cellClass}">${e_date}</div>
					</div>`;

		start = end;
	  }

	  html_str += "</div></center>";
	  document.getElementById('anthramDiv').innerHTML = html_str;
	  document.getElementById('anthramDiv').style.display = 'block';
	  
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

		var html_str = "<button class='dasa-close-btn' onclick='hideSookshmaDiv()'>X</button>";
		html_str += '<center><div class="divTable greenTable" style="width:100%;height:auto">';
		html_str += '<div class="divTableRow"><div class="divSookshmaHeading" colspan="3">சூட்சமம்</div></div></div>';
		html_str += '<center><div class="divTable greenTable" style="width:100%;height:auto">';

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

			// make row clickable to open Prana
			html_str += `<div class="divTableRow" onclick="generatePrana(${t1.getTime()}, ${t2.getTime()}, '${dasa}', '${bukthi}', '${anthram}', '${k}')">`;
			html_str += `<div class="divSookshmaHeading">${dasa} / ${bukthi} / ${anthram} / ${k}</div>`;
			html_str += `<div class="${cellClass}">${s_date}</div>`;
			html_str += `<div class="${cellClass}">${e_date}</div>`;
			html_str += '</div>';

			accStart = end;
		}

		html_str += '</div></center>';

		document.getElementById('sookshmaDiv').innerHTML = html_str;
		document.getElementById('sookshmaDiv').style.display = 'block';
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
		var html_str = "<button class='dasa-close-btn' onclick='hidePranaDiv()'>X</button>";
		html_str += '<center><div class="divTable pranaTable" style="width:100%;height:auto">';
		html_str += '<div class="divTableRow"><div class="divPranaHeading" colspan="3">பிராணன்</div></div></div>';
		html_str += '<center><div class="divTable pranaTable" style="width:100%;height:auto">';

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

			html_str += '<div class="divTableRow">';
			html_str += `<div class="divPranaHeading">${dasa} / ${bukthi} / ${anthram} / ${sookshma} / ${k}</div>`;
			html_str += `<div class="${cellClass}">${s_date}</div>`;
			html_str += `<div class="${cellClass}">${e_date}</div>`;
			html_str += '</div>';

			// move pointer
			accStart = end;
		}

		html_str += '</div></center>';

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
       html_str=html_str+'<div class="divTableRow"><div class="divAnthraHeading" colspan="3">அந்தரம்</div></div></div>';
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
		
		// Get a reference to your select dropdown
		var dropdown = document.getElementById("birthSectionNav"); // Use your dropdown's ID here

		// Change the selected option back to the first one (index 0)
		dropdown.selectedIndex = 0;
	}
	
	function closeWallpaper(){
		var x = document.getElementById("wallpaper");
		
		x.style.display='none';
	}
	
	function closeNotes(){
		var x = document.getElementById("divNotes");
		
		x.style.display='none';
	}
	
	function downloadWallpaper(name) {
		/*var container = document.getElementById("image-wrap");*/ /*specific element on page*/
		var container = document.getElementById("wallpaper_container"); /* full page */
		html2canvas(container, { allowTaint: true }).then(function (canvas) {
			
			var link = document.createElement("a");
			document.body.appendChild(link);
			link.download = name+"_birth_wallpaper.jpg";
			link.href = canvas.toDataURL();
			link.target = '_blank';
			link.click();
		});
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
			
			document.getElementById('thithi').innerHTML = panchang.Tithi.name+'<BR><div class="divSmall">'+formatDateTime(panchang.Tithi.start)+' முதல்<BR>'+formatDateTime(panchang.Tithi.end)+' வரை</div>';
			document.getElementById('nak').innerHTML = panchang.Nakshatra.name+document.getElementById('nak').innerHTML+'<BR><div class="divSmall">'+formatDateTime(panchang.Nakshatra.start)+' முதல்<BR>'+formatDateTime(panchang.Nakshatra.end)+' வரை</div>';
			document.getElementById('yogam').innerHTML = panchang.Yoga.name+'<BR><div class="divSmall">'+formatDateTime(panchang.Yoga.start)+' முதல்<BR>'+formatDateTime(panchang.Yoga.end)+' வரை</div>';
			document.getElementById('karanam').innerHTML = panchang.Karna.name+' ('+getKaranaPlanet(panchang.Karna.name)+')'+'<BR><div class="divSmall">'+formatDateTime(panchang.Karna.start)+' முதல்<BR>'+formatDateTime(panchang.Karna.end)+' வரை</div>';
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
		const picker = document.getElementById('vargaDropdown');
		if (!picker) return;
		const selectedChart = picker.value;
		document.querySelectorAll('.varga-chart').forEach(function(panel) {
			panel.classList.toggle('is-active', panel.id === 'vargaPanel-' + selectedChart);
		});
	}
	
	function showAshtaChart() {
		const picker = document.getElementById('ashtaDropdown');
		if (!picker) return;
		const selectedChart = picker.value;
		document.querySelectorAll('.ashtavarga-chart').forEach(function(panel) {
			panel.classList.toggle('is-active', panel.id === 'ashtaPanel-' + selectedChart);
		});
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
	
	function showAllContent() {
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
	
	document.addEventListener('DOMContentLoaded', function() {
		showAllContent();
	  });
	  
	  
	  function scrollToSection(id) {
		if (id === "wallpaper") { openWallpaper(); }
		else if (id === "parigaaram") { showAllParigaaramDiv(); }
		else if (id === "top") { window.scrollTo({ top: 0, behavior: "smooth" }); }
		else if (id) {
			const targetElement = document.getElementById(id);
			if (targetElement) {
				const header = document.getElementById("siteHeader");
				const nav = document.querySelector(".section-nav-wrap");
				const offset = (header ? header.offsetHeight : 68) + (nav ? nav.offsetHeight : 52) + 12;
				const elementPosition = targetElement.getBoundingClientRect().top + window.pageYOffset;
				window.scrollTo({ top: Math.max(0, elementPosition - offset), behavior: "smooth" });
			}
		}
		hideDetailsDiv();
	}
	
async function generateOptimizedPDF() {
    // Check if html2canvas is available.
    if (typeof html2canvas === 'undefined' || typeof html2pdf === 'undefined') {
        console.error("The PDF generation libraries are not loaded.");
        alert("The PDF generation library is not loaded. Please try refreshing the page.");
        return;
    }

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
        parigaaramContainer.appendChild(parigaaramSection.cloneNode(true));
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

?>

<!-- <div class="container">
    <button class='actionBtn' id="lang-toggle" onclick="toggleLanguage()">ENG</button>
</div> -->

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
			$out[$key] = $out[$key] . " மா";
			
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
					echo "<H6 style='font-weight:bold;color:black'>விவரங்கள்</H6>";
				echo "</div>";
			echo "</div>";
	echo "</div>";
	
	//display panchang table 
	echo "<div class='divTable blueTable' style='height:40px;' id='birthDetail'>"; 
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>பெயர்</div>";
			echo "<div class='divPanchang' style='font-weight:bold'>".$in_name."(id=$g_rowid)</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>பாலினம்</div>";
			echo "<div class='divPanchang' style='font-weight:bold'>".$in_sex."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			$g_age = round((strtotime($transit_date)-strtotime($chart_date))/(365*60*60*24),1);
			$vayadhotta_rasi = ceil($g_age) % 12;
			
			if($vayadhotta_rasi == 0){
				$vayadhotta_rasi = 12;
			}
			
			echo "<div class='divPanchangHeading'>பிறந்த தேதி</div>";
			echo "<div class='divPanchang' style='font-weight:bold'>".date('d-M-Y',strtotime($chart_date))."<BR>($g_age வயது)</div>";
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
			echo "<div class='divPanchangHeading'>பிறந்த நேரம்</div>";
			echo "<div class='divPanchang'>".date('h:i:s a',strtotime($chart_time))."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>பிறந்த இடம்</div>";
			echo "<div class='divPanchang' id='placename'>".$place."<BR>(".$lat."°, ".$lon."°)</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>வாரம்</div>";
			echo "<div class='divPanchang'>".explode('/',$panchang['vaaram'])[1]."</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
		echo "<div class='divPanchangHeading'>திதி</div>";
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
			echo "<div class='divPanchangHeading'>நட்சத்திரம்</div>";
			//echo "<div class='divPanchang'  id='nak' OnClick='showDetailsDiv(event,5)' style='color:blue;cursor:pointer'>".explode('/',$panchang['nak'])[1]."</div>";
			//echo "<div class='divPanchang'  id='nak' OnClick='showDetailsDiv(event,5)' style='color:blue;cursor:pointer'>(".(ceil($g_nak_idx/4/12)).")</div>";
			//$g_padham = explode(' ',explode('/',$panchang['nak'])[1])[1];
			echo "<div class='divPanchang'  id='nak' OnClick='showDetailsDiv(event,5)' style='color:blue;cursor:pointer'> (".($g_padham).")</div>";
		echo "</div>";
		displayDetailsDiv('nak',ceil($nak_pad_idx)/4);
		
		$yogi_arr = getYogi($panchang['yoga']);
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>யோகம்</div>";
			echo "<div class='divPanchang' id='yogam' OnClick='showDetailsDiv(event, 3)' style='color:blue;cursor:pointer'>".$panchang['yoga']."</div>";
		echo "</div>";
		displayDetailsDiv('yogi',$g_yoga_idx);
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>கரணம்</div>";
			$karan = explode('/',$panchang['karan'])[1];
			//echo "<div class='divPanchang' OnClick='showKaranamDiv(event)' style='color:blue;cursor:pointer'>".$karan."(".getKaranaPlanet($karan).")</div>";
			echo "<div class='divPanchang' id='karanam' OnClick='showDetailsDiv(event,2)' style='color:blue;cursor:pointer'>".$karan."(".getKaranaPlanet($karan).")</div>";
		echo "</div>";
		displayDetailsDiv('kar',$karan);
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>நக்ஷத்ர நாம எழுத்து </div>";
			echo "<div class='divPanchang'>".getStarLetters($g_nak)[0][0]."<BR>".getStarLetters($g_nak)[1][0]."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>லக்னம்</div>";
			$g_lagnam = getRasi($lagna_house-1);
			echo "<div class='divPanchang'>".$g_lagnam."</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			if($g_age >= 0){
				$g_vayadhotta_lagna = getRasi(targetHouse($lagna_house,$vayadhotta_rasi-1));
			}
			else{
				$g_vayadhotta_lagna = "சாத்தியம் இல்லை";
			}
			echo "<div class='divPanchangHeading'>வயதோட்ட லக்னம்</div>";
			echo "<div class='divPanchang'>".$g_vayadhotta_lagna."</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			$g_rasi = getRasi($moon_house-1);
			echo "<div class='divPanchangHeading'>ராசி</div>";
			//echo "<div class='divPanchang'>".$g_rasi."</div>";
			echo "<div class='divPanchang' id='raasi'   OnClick='showDetailsDiv(event, 7)' style='color:blue;cursor:pointer'>" . $g_rasi . "</div>";
		echo "</div>";
		displayDetailsDiv('rasi',"");
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>உச்சம்</div>";
			echo "<div class='divPanchang'>".$g_ucha_details."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>நீசம்</div>";
			echo "<div class='divPanchang'>".$g_neecha_details."</div>";
		echo "</div>";
		$yogi_arr = getYogi($panchang['yoga']);
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>யோகி</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 3)' style='color:blue;cursor:pointer'>".$yogi_arr[1]." (".$yogi_arr[0].")</div>";
		echo "</div>";
		displayDetailsDiv('yogi',$g_yoga_idx);
		
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>பஞ்ச பக்ஷி</div>";
			$g_pancha_pakshi = getPanchaPakshi();
			echo "<div class='divPanchang'>".$g_pancha_pakshi."</div>";
		echo "</div>";
		
		[$guberaStarPaadham,$guberaRasi,$guberaRasiHouse, $guberaStarIdx] = getKubera();  //$guberaRasiHouse not used as of now. It will be used if we need to show some symbold in chart
		echo "<div class='divTableRow' style='background-color:yellow'>";
			echo "<div class='divPanchangHeading'>குபேர புள்ளி</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 31)' style='color:blue;cursor:pointer'>" . $guberaStarPaadham . "<BR>". $guberaRasi . "</div>";
		echo "</div>";
		displayDetailsDiv('kubera',$guberaStarIdx);
		
		[$destiny_star, $star_idx] = calculateThalaivithiPulli($planet_starlord['சந்'][2],$planet_starlord['ரா'][2]);
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>தலைவிதி புள்ளி</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 8)' style='color:blue;cursor:pointer'>" .$destiny_star . "</div>";
			//echo "<div class='divPanchang'>" . $destiny_star . "</div>";
		echo "</div>";
		displayDetailsDiv('destinyPoint',$star_idx);
		
		[$athrishta_star, $star_idx] = calculateAthrishtaPulli();
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>அதிர்ஷ்ட புள்ளி</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 9)' style='color:blue;cursor:pointer'>" .$athrishta_star . "</div>";
			//echo "<div class='divPanchang'>" . $athrishta_star . "</div>";
		echo "</div>";
		displayDetailsDiv('AthrishtaPoint',$star_idx);
		
		$sunPada = ceil($planet_starlord['சூரி'][2] / 3.333333);
		$moonPada = ceil($planet_starlord['சந்'][2] / 3.333333); 
		$lagnaPada = ceil($planet_starlord['லக்'][2] / 3.333333);
		
		[$star_idx,$sugaPaadham] = getSugaPaadham($sunPada, $moonPada, $lagnaPada);
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>சுக பாதம்</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 11)' style='color:blue;cursor:pointer'>" .$sugaPaadham . "</div>";
			//echo "<div class='divPanchang'>" . $athrishta_star . "</div>";
		echo "</div>";
		displayDetailsDiv('SugaPoint',$star_idx);
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>சூரிய உதயம்</div>";
			echo "<div class='divPanchang'>".explode(' ',$today_sunrise)[1]."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>சூரிய அஸ்தமனம்</div>";
			echo "<div class='divPanchang'>".explode(' ',$today_sunset)[1]."</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeadingRed'>அவயோகி</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 4)' style='color:blue;cursor:pointer'>".$yogi_arr[3]." (".$yogi_arr[2].")</div>";
		echo "</div>";
		displayDetailsDiv('ayogi',$g_yoga_idx);
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeadingRed'>திதி சூன்யம்</div>";
			echo "<div class='divPanchang'>".$g_thithi_soonyam_matching_arr[0]."</div>";
		echo "</div>";
		    $mudakku_star = getMudakku(1);
			$mudakku_rasi = getMudakku(2);
			$mudakku_star_idx = getMudakku(3);
						
			$mudakku_baavam = getBavam($mudakku_rasi);
			
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeadingRed'>முடக்கு</div>";
			$g_mudakku_detail = $mudakku_star." (".$mudakku_rasi.")<BR>".$mudakku_baavam."ஆம் வீடு";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 6)' style='color:blue;cursor:pointer'>".$g_mudakku_detail."</div>";
		echo "</div>";
		displayDetailsDiv('mudakku',$mudakku_rasi.$mudakku_baavam);
		
		$g_asthangam_arr = getAsthangam();
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeadingRed'>அஸ்தங்கம்</div>";
			//echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 6)' style='color:blue;cursor:pointer'>".join(',',$g_asthangam_arr)."</div>";
			echo "<div class='divPanchang'>".join(',',$g_asthangam_arr)."</div>";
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
			echo "<div class='divPanchangHeadingRed'>உங்கள் சந்திராஷ்டம ராசி</div>";
			//echo "<div class='divPanchang'>".getRasi(targetHouse($moon_house,6)-1)."</div>";
			echo "<div class='divPanchang'>".getRasi(targetHouse($moon_house-1,8))."</div>";
		echo "</div>";
		
		[$bad_star, $remedy_star, $remedy_star_idx] = calculateDhurathrishtaPulli();
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeadingRed'>துரதிர்ஷ்ட புள்ளி</div>";
			echo "<div class='divPanchang' OnClick='showDetailsDiv(event, 10)' style='color:blue;cursor:pointer'>". $bad_star . "<BR>பரிகாரம் - " . $remedy_star . "</div>";
			//echo "<div class='divPanchang'>" . $bad_star . "<BR>பரிகாரம் - " . $remedy_star . "</div>";
		echo "</div>";
		displayDetailsDiv('DhurathrishtaPoint',$remedy_star_idx);
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>பிறப்பு தசா இருப்பு</div>";
			echo "<div class='divPanchang'>".$g_dasaBalance[0]."</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>தற்போதைய தசா புக்தி</div>";
			echo "<div class='divPanchang'>".$g_dasaCurrent[0] . "</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>தற்போதைய தசா பலன்</div>";
			echo "<div class='divPanchang'>". getDasaInfluencers($current_dasa_bukthi['dasa']) . "</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>தற்போதைய புக்தி பலன்</div>";
			echo "<div class='divPanchang'>". getDasaInfluencers($current_dasa_bukthi['bukthi']) . "</div>";
		echo "</div>";
		
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>பிறப்பு ஜாமக்கோள்</div>";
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
			echo "<div class='divPanchang' OnClick='showJamakolChart();' style='color:blue;font-weight:bold;cursor:pointer'>Generate</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>உங்கள் பிறப்பு ஜாதக WALLPAPER</div>";
			echo "<div class='divPanchang' OnClick='openWallpaper()' style='color:blue;font-weight:bold;cursor:pointer'>Click here</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>உங்கள் பரிகாரங்கள்</div>";
			echo "<div class='divPanchang' OnClick='showAllParigaaramDiv()' style='color:blue;font-weight:bold;cursor:pointer'>Click here</div>";
		echo "</div>";
		echo "<div class='divTableRow'>";
			echo "<div class='divPanchangHeading'>கணக்கீட்டு முறை</div>";
			echo "<div class='divPanchang'>திருக்கணிதம்<BR>(லஹரி அயனாம்சம்)</div>";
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
	
echo <<<EOL
	
  
	<div class="wallpaper" id='wallpaper' style="display:none;position:fixed;margin:0px;top:0px;left:0px;background-color:white;z-index:999;width:100%;height:98%">
		<div class="x medium" style="z-index:100;text-align:right;color:blue;font-weight:bold">
			<!-- <A href="javascript:downloadWallpaper('$in_name')">&nbsp;Download&nbsp;</a> -->
			<A href="javascript:closeWallpaper()">&nbsp;CLOSE (X)&nbsp;</A>
		</div>
		<div class="wallpaper_container" id="wallpaper_container">
			<div class="wallpaper_item b">$target_nak குறியீடு<img class="wallpaper_img" src="$nak_sym" /></div>
			<div class="wallpaper_item b">$target_nak கோவில்<img class="wallpaper_img" src="$nak_temple" /></div>
			<div class="wallpaper_item b">$target_nak மரம்<img class="wallpaper_img" src="$nak_tree" /></div>
			<div class="wallpaper_item b">$karanam கரண தெய்வம் <img class="wallpaper_img" src="$karanam_god" /></div>
			<div class="wallpaper_item b">$karanam கரண விலங்கு <img class="wallpaper_img" src="$karanam_animal" /></div>
			<div class="wallpaper_item b">யோகி $yogi ($yogi_nak)<img class="wallpaper_img" src="$yogi_planet" /></div>
			<div class="wallpaper_item b">பஞ்ச பக்ஷி ($g_pancha_pakshi)<img class="wallpaper_img" src="$pancha_pakshi" /></div>
			<div class="wallpaper_item b">$g_thithi தேவதை<img class="wallpaper_img" src="$thithi_god" /></div>
			<div class="wallpaper_item b">$g_thithi நித்யா தேவி<img class="wallpaper_img" src="$thithi_devi" /></div>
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
	global $g_navamsam_arr;
	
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
					<div class="divTableCell">$g_navamsam_arr[11]</div>
					<div class="divTableCell">$g_navamsam_arr[0]</div>
					<div class="divTableCell">$g_navamsam_arr[1]</div>
					<div class="divTableCell">$g_navamsam_arr[2]</div>
					<div class="divTableDummyCell"></div>
			</div>
			<div class="divTableRow">
					<div class="divTableDummyCell"></div>
					<div class="divTableCell">$g_navamsam_arr[10]</div>
					<div class="divTableCenterCell" style='font-size:10px'>நவாம்சம்</div>
					<div class="divTableCenterCell"></div>
					<div class="divTableCell">$g_navamsam_arr[3]</div>
					<div class="divTableDummyCell"></div>
			</div>
			<div class="divTableRow">
					<div class="divTableDummyCell"></div>
					<div class="divTableCell">$g_navamsam_arr[9]</div>
					<div class="divTableCenterCell"></div>
					<div class="divTableCenterCell" style='font-size:10px'>D9</div>
					<div class="divTableCell">$g_navamsam_arr[4]</div>
					<div class="divTableDummyCell"></div>
			</div>
			<div class="divTableRow">
					<div class="divTableDummyCell"></div>
					<div class="divTableCell">$g_navamsam_arr[8]</div>
					<div class="divTableCell">$g_navamsam_arr[7]</div>
					<div class="divTableCell">$g_navamsam_arr[6]</div>
					<div class="divTableCell">$g_navamsam_arr[5]</div>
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

if ($result->num_rows > 0) {
  // output data of each row
  while($row = $result->fetch_assoc()) {
    $lat = $row["Latitude"];
    $lon = $row["Longitude"];
    $gmt_offset = $row["GMT_offset"];
    $gmt_offset_dst=$row["GMT_offset_dsl"];
	$country=$row["country"];
  }
} else {
  echo "0 results";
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

//Get transit data (outside)

$transit_date = isset($_POST['nTrDate']) ? $_POST['nTrDate'] : date('Y-m-d');
$transit_time = isset($_POST['nTrTime']) ? $_POST['nTrTime'] : date('H:i:s');

$date = date("d.m.Y",strtotime($transit_date));
$time = date("H:i:s",strtotime($transit_time));

$transit_datetime = $date . " " . $time;

$transitTimestamp = strtotime($transit_datetime);
$utcTimestamp = $transitTimestamp - $offset * (60 * 60);

$currUTC_date = date('d.m.Y', $utcTimestamp);
$currUTC_time = date('H:i:s', $utcTimestamp);

$transit_dayofweek = date('w', strtotime($transit_date));

$transit_next_day=date("Y-m-d",strtotime($transit_date. ' + 1 days'));
$transit_previous_day=date("Y-m-d",strtotime($transit_date. ' - 1 days'));

$transit_today_sunrise = $transit_date . " " . getSunrise(strtotime($transit_date),floatval($lat), floatval($lon));
$transit_today_sunset = $transit_date . " " .  getSunset(strtotime($transit_date),floatval($lat), floatval($lon));
$transit_tomo_sunrise = $transit_next_day . " " .  getSunrise(strtotime($transit_next_day),floatval($lat), floatval($lon));
$transit_prev_sunset = $transit_previous_day . " " .  getSunset(strtotime($transit_previous_day),floatval($lat), floatval($lon));

debug("TRANSIT DATE=".$transit_date);
debug("TRANSIT TIME=".$transit_time);
debug("TRANSIT TODAY SUNRISE=".date("H:i:s",strtotime($transit_today_sunrise)));
debug("TRANSIT TODAY SUNSET=".date("H:i:s",strtotime($transit_today_sunset)));

// find if it's day or night for mandhi calculation
if(strtotime($transit_datetime) >= strtotime($transit_today_sunrise) && strtotime($transit_datetime) <= strtotime($transit_today_sunset)) {
	$transit_day=1;
}else {
	$transit_day=0;
}

debug("TRANSIT DAY=" . $transit_day);

if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
	debug('RUNNING ON WINDOWS');
	
	//exec ("swetest -edir$libPath -b$currUTC_date -ut$currUTC_time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $transit);
	//64 version runs little faster
	//exec ("swetest64 -edir$libPath -b$currUTC_date -ut$currUTC_time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $transit); // t - true node
	exec ("swetest64 -edir$libPath -b$currUTC_date -ut$currUTC_time -p0123456m -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $transit);   // m - mean node
	debug("<BR>swetest64 -edir$libPath -b$currUTC_date -ut$currUTC_time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys</BR>");
} else {
	debug('RUNNING ON LINUX');
	
	//on linux
	//exec ("swetest -edir$libPath -b$currUTC_date -ut$currUTC_time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $transit); // t - true node
	exec ("swetest -edir$libPath -b$currUTC_date -ut$currUTC_time -p0123456m -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys", $transit); // m - mean node
	debug("<BR>swetest -edir$libPath -b$currUTC_date -ut$currUTC_time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys</BR>");
}

debug("swetest64 -edir$libPath -b$currUTC_date -ut$currUTC_time -p0123456t -n1 -sid1 -eswe -fPls -g, -head -house$lon,$lat,$h_sys");

planetSort_transit($transit);

$count=0;
foreach ($transit as $key => $line)
  {
	global $tr_ragu_house,$transit_sun_degree, $transit_sun_house;
	$count=$count+1;
    $row = explode(',',$line);
	
	if($DEBUG==1){ var_dump($row);}
    
	if($count>8 && $count!=21) {continue;}
	//$sw_planet[$key] = $row[0];
    $tot_degree_tr[$key] = $row[1];
	
	$tr_sw_house[$key] = (int)((float)$tot_degree_tr[$key]/30.0);
	
	//$tr_sw_degree[$key] = DECtoDMS(round($tot_degree_tr[$key] - $sw_house[$key]*30,2));
	
	//$tr_sw_degree[$row[0]] = DECtoDMS(round($tot_degree_tr[$key] - $tr_sw_house[$key]*30,2));
	$tr_sw_degree[$row[0]] = round($tot_degree_tr[$key] - $sw_house[$key]*30,2);
	
	$planetDeg_default_transit[$row[0]][0] = (float)($row[2]);
	
    if($count!=21){
		$tr_sw_dir[$key] = ($row[2] > 0) - ($row[2] < 0);
	}
	
	if($transit_sun_house==0 and strpos($row[0],'Sun')===0){
		$transit_sun_house = (int)($tot_degree_tr[$key]/30)+1;
		$transit_sun_degree = getDegree(round($tot_degree_tr[$key] - $tr_sw_house[$key]*30,2)); 
	}
	
	if($transit_moon_house==0 and strpos($row[0],'Moon')===0){
		$transit_moon_house = (int)($tot_degree_tr[$key]/30)+1;
		$transit_moon_degree = getDegree(round($tot_degree_tr[$key] - $tr_sw_house[$key]*30,2));
	}
	
	if($transit_lagna_house==0 and strpos($row[0],'Ascendant')===0){
		$transit_lagna_house = (int)($tot_degree_tr[$key]/30)+1;
	}
	
	$tr_sw_planet[$tr_sw_house[$key]] = $tr_sw_planet[$tr_sw_house[$key]]." ".$row[0];
	
	$tot_degree_tr[$row[0]] = $row[1];
	
	// Store ragu house position for future use to find kethu position.
	//if(strpos($row[0],"true Node")===0){ // using === because this strpos returns 0 when true Node found and also false(0) when it's not found. So we need to use ===
	if(strpos($row[0],"mean Node")===0){ // using === because this strpos returns 0 when mean Node found and also false(0) when it's not found. So we need to use ===
		
		$tr_ragu_house = $tr_sw_house[$key];
		if($DEBUG==1){ echo "tr_ragu_house=" . $tr_sw_house[$key]."<br>";}
	}
		
	//if($DEBUG==1 && $count!=21){ echo $row[0] ."|".$tr_sw_planet[$key]."|".$tr_sw_planet[$key]."|".$tr_sw_degree[$key]."|".$tr_sw_dir[$key]."|"."<br>";}
  }
  
if($DEBUG==1){ 
  echo "<br>Transit[".$sw_planet[0]."]</br>";
  var_dump($tr_sw_planet);
  var_dump($tr_sw_degree);
  var_dump($tr_sw_dir);
}
  $tr_sw_planet = updatePlanet_transit($tr_sw_planet,$tr_sw_dir, $tr_ragu_house);

// ------- Swiss ephemeris -------------

if($DEBUG==1){
	echo "HOUR:" . $hour."<BR>";
	echo "MIN:" . $min."<BR>";
	echo "OFFSET:" . $offset."<BR>";
	echo "PLACE:" . $place."<BR>";
	echo "tz offset :" . $tz_offset."<BR>";
}

// Update Mandhi
$tr_sw_planet = updateMandhi_transit($tr_sw_planet,$tr_sw_planet,$transit_sun_degree,$transit_day,$transit_dayofweek,$transit_sun_house);

if($DEBUG==1){
	var_export($tr_sw_planet);
	var_export($sw_planet);
}

//Update planet symbol in Jama planets (tr_sw_planet)
//$tr_sw_planet = updateSymbols($tr_sw_planet);

//Update planet strengths
//$tr_sw_planet = updateStrength($tr_sw_planet);

$chartdate=date("d/m/Y",strtotime($chart_date));

$Planet_degree=displayDegree($sw_degree); 

$Transit_Planet_degree=displayDegree_transit($tr_sw_degree);

//$sw_degree = sortDegree($sw_degree);
$sw_planet = sortDegree($sw_planet);


$tr_sw_planet = sortDegree_transit($tr_sw_planet);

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

/*
 * Modern presentation layer.
 * The existing calculation / renderer functions are kept intact; their HTML
 * fragments are captured so they can be placed in the new responsive layout.
 */
calculateStarLord();
resortStarLordArray(true);
ob_start(); displayBriguCombination(); $bc_frag['brigu'] = ob_get_clean();
calculateNavamsam();
ob_start(); displayNavamsam(); $bc_frag['navamsam'] = ob_get_clean();
ob_start(); displayBhavaChart(); $bc_frag['bhava'] = ob_get_clean();
calculateBirthPanchang();
calculateVimDasaBalance($moon_degree, $moon_house, $chart_time, $chart_time, $panchang['nak'], $nak_pad_idx, true);
ob_start(); displayButtons(true); $bc_frag['graha'] = ob_get_clean();
// Legacy reading fragments start hidden; in the new layout they are visible cards.
$bc_frag['graha'] = str_replace('display:none', '', $bc_frag['graha']);
ob_start(); displayStarLord_transit(); $bc_frag['transit'] = ob_get_clean();
$bc_frag['transit'] = str_replace('display:none', '', $bc_frag['transit']);
calculateCurrentDasaBukthi(true);
getOtherPanchangamDetails();
ob_start(); displayHoroDetails(); $bc_frag['details'] = ob_get_clean();
// Remove the internal upagraha marker and the raw database id marker from what users see.
$bc_frag['graha'] = preg_replace('/>#(உகே|வியா|இந்ர|அர்த|தூம|பரி|கால|மிரு)/u', '>$1', $bc_frag['graha']);
$bc_frag['transit'] = preg_replace('/>#(உகே|வியா|இந்ர|அர்த|தூம|பரி|கால|மிரு)/u', '>$1', $bc_frag['transit']);
$bc_frag['details'] = preg_replace('/>#(உகே|வியா|இந்ர|அர்த|தூம|பரி|கால|மிரு)/u', '>$1', $bc_frag['details']);
$bc_frag['details'] = preg_replace('/\(id=[^)]*\)/u', '', $bc_frag['details'], 1);

/* View-model values for the new shell (all derived from existing calculations). */
$bc_name = trim((string) $in_name);
if ($bc_name === '') { $bc_name = 'ஜாதகம்'; }
$bc_initial = function_exists('mb_substr') ? mb_substr($bc_name, 0, 1, 'UTF-8') : substr($bc_name, 0, 1);
$bc_lagna = !empty($g_lagnam) ? $g_lagnam : (($lagna_house !== null && $lagna_house !== 0) ? getRasi($lagna_house - 1) : '—');
$bc_rasi = !empty($g_rasi) ? $g_rasi : (($moon_house > 0) ? getRasi($moon_house - 1) : '—');
$bc_nak = '';
if (isset($panchang['nak']) && strpos($panchang['nak'], '/') !== false) {
	$bc_nak = trim(explode('/', $panchang['nak'])[1]);
} elseif (!empty($g_nak)) {
	$bc_nak = trim((string) $g_nak);
}
if ($bc_nak === '') { $bc_nak = '—'; }
$bc_age = isset($g_age) && $g_age !== '' ? (int) round((float) $g_age) : (int) round((strtotime($transit_date) - strtotime($chart_date)) / (365 * 60 * 60 * 24));
if ($bc_age < 0) { $bc_age = 0; }
$bc_sex = trim((string) $in_sex);
$bc_weekday = '';
if (isset($panchang['vaaram']) && strpos($panchang['vaaram'], '/') !== false) {
	$bc_weekday = trim(explode('/', $panchang['vaaram'])[1]);
}
$bc_birth_date_label = date('d M Y', strtotime($chart_date));
$bc_birth_time_label = date('h:i A', strtotime($chart_time));
$bc_transit_date_label = date('d M Y', strtotime($transit_date));
$bc_place_label = trim((string) $place);
if ($bc_place_label === '') { $bc_place_label = '—'; }
$bc_coords = '';
if (trim((string) $lat) !== '' && trim((string) $lon) !== '') {
	$bc_coords = trim((string) $lat) . '°, ' . trim((string) $lon) . '°';
}
$bc_chart_id = ((string) $g_rowid !== '' && (string) $g_rowid !== 'Not saved' && (string) $g_rowid !== '-1') ? 'ID #' . $g_rowid : 'புதிய ஜாதகம்';
$bc_save_label = ($saveMode == 1) ? 'புதுப்பி' : 'சேமி';
$bc_one_page_js = bc_json($onePageURL);

/* Log activity and keep the same session contract as the original screen. */
if (isset($_COOKIE["phone"])) {
	$activity = 'Birth|' . $place . "|" . $chart_date . "|" . $chart_time . "|" . $transit_date . "|" . $transit_time;
	logActivity($conn, $_COOKIE["phone"], $activity);
}

dbDisconnect($conn);
$backtrace = debug_backtrace();

if ($num == 1) { // clicked numerology button in chart history
	$cleaned = array_map(function ($v) {
		return preg_replace('/<span class=[\'"]ubagraha[\'"]>.*?<\/span>/u', '', $v);
	}, $sw_planet);
	$chartdata = join('|', $cleaned);
	$dateObject = new DateTime($chart_date);
	$newDateFormat = $dateObject->format('d/M/Y');
	$url = "numerology.php?referrer=Birth_Chart.php&name=$in_name&dob=" . $newDateFormat . "&chartdata=" . $chartdata;
	echo "<script>window.open(\"$url\",'_self')</script>";
}

$_POST["mTime"] = "";
$_SESSION["charttime"] = "";
$_SESSION["inside"] = $sw_planet;
$_SESSION["outside"] = $tr_sw_planet;
$_SESSION["planet_degree"] = $Planet_degree;
$_SESSION["transit_planet_degree"] = $Transit_Planet_degree;
$_SESSION["transit_date"] = $transit_date;
$_SESSION["transit_time"] = $transit_time;
$_SESSION["thithi_soonyam_arr"] = $g_thithi_soonyam_arr;
$_SESSION["navamsam_arr"] = $g_navamsam_arr;
$_SESSION["starlord_arr"] = $planet_starlord;
$_SESSION["planetKaranaLord"] = $g_planetKaranaLord;
$_SESSION["dasa"] = $g_dasa_arr;
$_SESSION["birth_date"] = date('d/M/Y', strtotime($chart_date));
$_SESSION["birth_time"] = date('h:i:s a', strtotime($chart_time));
$_SESSION["name"] = $in_name;
$_SESSION["sex"] = $in_sex;
$_SESSION["panchang"] = $panchang;
$_SESSION["karan"] = $g_karan;
$_SESSION["yogi"] = $yogi_arr[1] . "(" . $yogi_arr[0] . ")";
$_SESSION["ayogi"] = $yogi_arr[3] . "(" . $yogi_arr[2] . ")";
$_SESSION["bukthi"] = $g_bukthi_arr;
$_SESSION["curr_dasa"] = $current_dasa_bukthi['dasa'];
$_SESSION["bukthi_table"] = prepareBukthiTable();
$_SESSION["lagnam"] = $g_lagnam;
$_SESSION["rasi"] = $g_rasi;
$_SESSION["ppakshi"] = $g_pancha_pakshi;
$_SESSION["thithi_soonyam"] = $g_thithi_soonyam_matching_arr[0];
$_SESSION["dasa_balance"] = $g_dasaBalance[0];
$_SESSION["current_dasa"] = $g_dasaCurrent[0];
$_SESSION["sunrise"] = explode(' ', $today_sunrise)[1];
$_SESSION["sunset"] = explode(' ', $today_sunset)[1];
$_SESSION["in_place"] = $place;

$g_divisional_arr = array_fill(0, 12, '');
$charts = [
	2 => calculateD2Chart(),
	3 => calculateD3Chart(),
	4 => calculateD4Chart(),
	5 => calculateD5Chart(),
	6 => calculateD6Chart(),
	7 => calculateD7Chart(),
	8 => calculateD8Chart(),
	9 => $g_navamsam_arr,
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
?>
<svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden">
	<symbol id="i-brand" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M18.7 5.3l-2.1 2.1M7.4 16.6l-2.1 2.1"/></symbol>
	<symbol id="i-arrow-left" viewBox="0 0 24 24"><path d="M19 12H5M11 18l-6-6 6-6"/></symbol>
	<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
	<symbol id="i-edit" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4L16.5 3.5Z"/></symbol>
	<symbol id="i-download" viewBox="0 0 24 24"><path d="M12 3v12M7 10l5 5 5-5M4 20h16"/></symbol>
	<symbol id="i-bookmark" viewBox="0 0 24 24"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1Z"/></symbol>
	<symbol id="i-sparkles" viewBox="0 0 24 24"><path d="M12 3l1.7 4.8L18.5 9.5l-4.8 1.7L12 16l-1.7-4.8L5.5 9.5l4.8-1.7L12 3Z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15Z"/></symbol>
	<symbol id="i-image" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 15l-5-5L5 20"/></symbol>
	<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/></symbol>
	<symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M16 3v4M8 3v4M3 10h18"/></symbol>
	<symbol id="i-pin" viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.6"/></symbol>
	<symbol id="i-history" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></symbol>
	<symbol id="i-home" viewBox="0 0 24 24"><path d="M3 10.5L12 3l9 7.5"/><path d="M5.5 9.5V20h13V9.5M9.5 20v-6h5v6"/></symbol>
	<symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></symbol>
	<symbol id="i-gem" viewBox="0 0 24 24"><path d="M6 3h12l3 6-9 12L3 9l3-6Z"/><path d="M3 9h18M9 3l3 6 3-6M9 9l3 12 3-12"/></symbol>
</svg>

<body class="bc-app" onLoad="init();">
<div id="karanamDiv" onclick="hide()"><img src="images/karanam.png" width="100%" alt="" /></div>
<div class="anthramDiv" id="anthramDiv"></div>
<div class="sookshmaDiv" id="sookshmaDiv"></div>
<div class="pranaDiv" id="pranaDiv"></div>
<div id="loader" class="center" role="status" aria-label="ஜாதகம் உருவாக்கப்படுகிறது"></div>

<header class="site-header" id="siteHeader">
	<div class="topbar">
		<a class="topbar-back" href="birthChartDisplay.php" aria-label="சேமித்த ஜாதகங்களுக்குத் திரும்பு"><svg class="icon" aria-hidden="true"><use href="#i-arrow-left"></use></svg></a>
		<a class="brand" href="index.php" aria-label="PK Astro முகப்பு">
			<span class="brand-mark"><svg class="icon" aria-hidden="true"><use href="#i-brand"></use></svg></span>
			<span class="brand-copy"><span class="brand-name">PK Astro</span><span class="brand-sub">Vedic Jyotish</span></span>
		</a>
		<span class="topbar-spacer"></span>
		<nav class="topbar-links" aria-label="முதன்மை வழிசெலுத்தல்">
			<a class="topbar-link" href="index.php"><svg class="icon" aria-hidden="true"><use href="#i-home"></use></svg>முகப்பு</a>
			<a class="topbar-link" href="birthChartDisplay.php"><svg class="icon" aria-hidden="true"><use href="#i-history"></use></svg>சேமித்த ஜாதகங்கள்</a>
		</nav>
		<a class="btn btn--accent btn--small" href="Birth_input.php"><svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg><span>புதிய ஜாதகம்</span></a>
	</div>
</header>

<div class="page-container">
	<section class="hero" aria-labelledby="chartTitle">
		<span class="hero-watermark" aria-hidden="true">ॐ</span>
		<div class="hero-top">
			<div class="hero-identity">
				<div class="hero-avatar" aria-hidden="true"><?php echo bc_e($bc_initial); ?></div>
				<div class="hero-copy">
					<p class="hero-eyebrow"><span>பிறப்பு ஜாதகம்</span><span class="sep"></span><span>Birth Chart</span></p>
					<h1 id="chartTitle"><?php echo bc_e($bc_name); ?></h1>
					<div class="hero-submeta">
						<?php if ($bc_sex !== '') : ?><span><?php echo bc_e($bc_sex); ?></span><span class="meta-dot"></span><?php endif; ?>
						<span><?php echo bc_e($bc_chart_id); ?></span>
						<span class="meta-dot"></span>
						<span>திருக்கணிதம்</span>
					</div>
				</div>
			</div>
			<div class="hero-badge">
				<svg class="icon" aria-hidden="true"><use href="#i-gem"></use></svg>
				<span><strong>திருக்கணித ஜாதகம்</strong><small>லஹரி அயனாம்சம்</small></span>
			</div>
		</div>

		<div class="hero-facts">
			<div class="hero-fact">
				<span class="fact-icon"><svg class="icon" aria-hidden="true"><use href="#i-calendar"></use></svg></span>
				<div class="fact-body">
					<span class="fact-label">பிறந்த தேதி</span>
					<span class="fact-value"><?php echo bc_e($bc_birth_date_label); ?></span>
					<?php if ($bc_weekday !== '') : ?><span class="fact-sub"><?php echo bc_e($bc_weekday); ?> கிழமை</span><?php endif; ?>
				</div>
			</div>
			<div class="hero-fact">
				<span class="fact-icon"><svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg></span>
				<div class="fact-body">
					<span class="fact-label">பிறந்த நேரம்</span>
					<span class="fact-value"><?php echo bc_e($bc_birth_time_label); ?></span>
					<span class="fact-sub">உள்ளூர் நேரம்</span>
				</div>
			</div>
			<div class="hero-fact">
				<span class="fact-icon"><svg class="icon" aria-hidden="true"><use href="#i-pin"></use></svg></span>
				<div class="fact-body">
					<span class="fact-label">பிறந்த இடம்</span>
					<span class="fact-value"><?php echo bc_e($bc_place_label); ?></span>
					<?php if ($bc_coords !== '') : ?><span class="fact-sub"><?php echo bc_e($bc_coords); ?></span><?php endif; ?>
				</div>
			</div>
		</div>

		<div class="hero-insights" aria-label="ஜாதகச் சுருக்கம்">
			<span class="insight-pill"><span class="insight-dot"></span><span class="insight-label">லக்னம்</span><strong><?php echo bc_e($bc_lagna); ?></strong></span>
			<span class="insight-pill"><span class="insight-dot"></span><span class="insight-label">ராசி</span><strong><?php echo bc_e($bc_rasi); ?></strong></span>
			<span class="insight-pill"><span class="insight-dot"></span><span class="insight-label">நட்சத்திரம்</span><strong><?php echo bc_e($bc_nak); ?></strong></span>
			<span class="insight-pill"><span class="insight-dot"></span><span class="insight-label">வயது</span><strong><?php echo (int) $bc_age; ?> வயது</strong></span>
		</div>
	</section>

	<div class="action-bar" role="group" aria-label="ஜாதகச் செயல்கள்">
		<button type="button" class="btn btn--primary" data-open-editor><svg class="icon" aria-hidden="true"><use href="#i-edit"></use></svg>விவரங்களை மாற்று</button>
		<button type="button" class="btn" onclick="saveChart();"><svg class="icon" aria-hidden="true"><use href="#i-bookmark"></use></svg><?php echo bc_e($bc_save_label); ?></button>
		<button type="button" class="btn" onclick="loadOnePage(<?php echo $bc_one_page_js; ?>)"><svg class="icon" aria-hidden="true"><use href="#i-download"></use></svg>PDF</button>
		<span class="action-spacer"></span>
		<button type="button" class="btn" onclick="showAllParigaaramDiv();"><svg class="icon" aria-hidden="true"><use href="#i-sparkles"></use></svg>பரிகாரங்கள்</button>
		<button type="button" class="btn" onclick="openWallpaper();"><svg class="icon" aria-hidden="true"><use href="#i-image"></use></svg>வால்பேப்பர்</button>
	</div>

	<div id="editorOverlay" class="editor-overlay" hidden>
		<div class="editor-sheet" id="editorSheet" role="dialog" aria-modal="true" aria-labelledby="editorTitle">
			<div class="editor-head">
				<div>
					<p class="section-kicker">Birth details</p>
					<h2 id="editorTitle">பிறப்பு விவரங்களை மாற்று</h2>
				</div>
				<button type="button" class="icon-btn" data-close-editor aria-label="மூடு"><svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg></button>
			</div>
			<form name="updateChart" id="updateChart" action="birth_chart_new.php" method="post">
				<input type="hidden" id="nPlace" name="nPlace" value="<?php echo bc_e($in_place); ?>">
				<input type="hidden" id="nName" name="nName" value="<?php echo bc_e($in_name); ?>">
				<input type="hidden" id="nSex" name="nSex" value="<?php echo bc_e($in_sex); ?>">
				<input type="hidden" id="nNotes" name="hNotes" value="<?php echo bc_e($g_notes); ?>">
				<input type="hidden" id="nRowid" name="nRowid" value="<?php echo bc_e($g_rowid); ?>">
				<input type="hidden" id="place_tz" name="place_tz" value="<?php echo bc_e($TZ); ?>">
				<div class="form-grid">
					<label class="field field--full" for="name">
						<span>பெயர் <em>*</em></span>
						<input type="text" name="name" id="name" autocomplete="off" required placeholder="பெயரை உள்ளிடவும்…" value="<?php echo bc_e($in_name); ?>">
					</label>
					<div class="field">
						<label for="sex">பாலினம்</label>
						<select name="sex" id="sex">
							<option value="ஆண்" <?php if (strcmp($in_sex, "ஆண்") === 0) { echo "selected"; } ?>>ஆண்</option>
							<option value="பெண்" <?php if (strcmp($in_sex, "பெண்") === 0) { echo "selected"; } ?>>பெண்</option>
							<option value="மூன்றாம்" <?php if (strcmp($in_sex, "மூன்றாம்") === 0) { echo "selected"; } ?>>மூன்றாம்</option>
						</select>
					</div>
					<div class="field">
						<label for="nDate">பிறந்த தேதி <em>*</em></label>
						<input type="date" id="nDate" name="nDate" required value="<?php echo bc_e($chart_date); ?>">
					</div>
					<div class="field">
						<label for="nTime">பிறந்த நேரம் <em>*</em></label>
						<input type="time" id="nTime" name="nTime" step="1" required value="<?php echo bc_e($chart_time); ?>">
					</div>
					<div class="field field--full search-box">
						<label for="place">பிறந்த இடம் <em>*</em></label>
						<input type="text" name="place" id="place" autocomplete="off" required placeholder="நகரத்தைத் தேடுங்கள்…" value="<?php echo bc_e($place); ?>" onblur="placeOnBlur();">
						<div class="result"></div>
						<span class="field-hint">இரண்டு எழுத்துகளுக்கு மேல் தட்டச்சு செய்து நகரத்தைத் தேர்வு செய்யவும்.</span>
					</div>
				</div>
				<div class="editor-divider"><span>கோட்சாரம் · Transit</span></div>
				<div class="form-grid">
					<div class="field">
						<label for="nTrDate">கோட்சார தேதி</label>
						<input type="date" id="nTrDate" name="nTrDate" value="<?php echo bc_e($transit_date); ?>" onchange="validateTransitDate();">
					</div>
					<div class="field">
						<label for="nTrTime">கோட்சார நேரம்</label>
						<input type="time" id="nTrTime" name="nTrTime" step="1" value="<?php echo bc_e($transit_time); ?>">
					</div>
				</div>
				<div class="editor-actions">
					<button type="button" class="btn btn--ghost" data-close-editor>ரத்து</button>
					<button type="button" class="btn btn--primary" id="submit1" value="Submit" onclick="return genChart(this.form);"><svg class="icon" aria-hidden="true"><use href="#i-sparkles"></use></svg>ஜாதகம் உருவாக்கு</button>
				</div>
			</form>
		</div>
	</div>

	<div class="section-nav-wrap" id="jumpDropdown">
		<nav class="section-nav" id="sectionNav" aria-label="ஜாதகப் பிரிவுகள்">
			<a href="#chartTab" class="is-active">ஜாதகம்</a>
			<a href="#detailsTab">விவரங்கள்</a>
			<a href="#graha">கிரகம் &amp; தசா</a>
			<a href="#gocharam">கோட்சாரம்</a>
			<a href="#vargas">வர்க சக்ரம்</a>
			<a href="#ashtavargam">அஷ்டவர்கம்</a>
			<a href="#notes">குறிப்புகள்</a>
		</nav>
		<select id="birthSectionNav" class="sr-only" tabindex="-1" aria-hidden="true" onchange="scrollToSection(this.value)">
			<option value="top">மேலே</option>
			<option value="chartTab">ஜாதகம்</option>
			<option value="detailsTab">விவரங்கள்</option>
			<option value="graha">கிரகம் &amp; தசா</option>
			<option value="gocharam">கோட்சாரம்</option>
			<option value="vargas">வர்க சக்ரம்</option>
			<option value="ashtavargam">அஷ்டவர்கம்</option>
			<option value="notes">குறிப்புகள்</option>
			<option value="wallpaper">வால்பேப்பர்</option>
			<option value="parigaaram">பரிகாரங்கள்</option>
		</select>
	</div>

	<main class="page-main" id="mainContent">
		<section class="page-section" id="chartTab" aria-labelledby="chartHeading">
			<div class="section-heading">
				<div class="section-heading-copy">
					<p class="section-kicker">D1 · Rasi chart</p>
					<h2 id="chartHeading">ராசி சக்கரம்</h2>
					<p class="section-sub">உள்ளே பிறப்பு கிரகங்கள் · வெளியே தற்போதைய கோட்சாரக் கிரகங்கள்</p>
				</div>
				<span class="section-badge"><svg class="icon" aria-hidden="true"><use href="#i-calendar"></use></svg>கோட்சாரம் <?php echo bc_e($bc_transit_date_label); ?></span>
			</div>
			<div class="content-card chart-card">
				<div class="chart-stage">
					<div class="chart-board" id="chart" role="group" aria-label="ராசி சக்கரம். பிறப்பு மற்றும் கோட்சாரக் கிரகங்கள்.">
						<?php
						$bc_d1_layout = [
							['o', 11], ['blank'], ['o', 0], ['o', 1], ['blank'], ['o', 2],
							['blank'], ['h', 11], ['h', 0], ['h', 1], ['h', 2], ['blank'],
							['o', 10], ['h', 10], ['c', 1], ['c', 2], ['h', 3], ['o', 3],
							['o', 9], ['h', 9], ['c', 3], ['c', 4], ['h', 4], ['o', 4],
							['blank'], ['h', 8], ['h', 7], ['h', 6], ['h', 5], ['blank'],
							['o', 8], ['blank'], ['o', 7], ['o', 6], ['blank'], ['o', 5]
						];
						$bc_chart_content = function ($html) {
							return preg_replace("/<span class='ubagraha'>#([^<]*)<\\/span>/u", '<span class="ubagraha">$1</span>', (string) $html);
						};
						foreach ($bc_d1_layout as $bc_cell) {
							$bc_type = $bc_cell[0];
							if ($bc_type === 'blank') {
								echo '<div class="chart-cell chart-cell--outer chart-cell--empty" aria-hidden="true"></div>';
							} elseif ($bc_type === 'o') {
								$bc_idx = (int) $bc_cell[1];
								$bc_content = isset($tr_sw_planet[$bc_idx]) ? (string) $tr_sw_planet[$bc_idx] : '';
								echo '<div class="chart-cell chart-cell--outer">' . $bc_chart_content($bc_content) . '</div>';
							} elseif ($bc_type === 'h') {
								$bc_idx = (int) $bc_cell[1];
								$bc_content = isset($sw_planet[$bc_idx]) ? (string) $sw_planet[$bc_idx] : '';
								$bc_content .= isset($g_thithi_soonyam_arr[$bc_idx]) ? (string) $g_thithi_soonyam_arr[$bc_idx] : '';
								echo '<div class="chart-cell chart-cell--house">' . $bc_chart_content($bc_content) . '</div>';
							} else {
								$bc_img = (int) $bc_cell[1];
								echo '<div class="chart-cell chart-cell--center"><img class="centerImg" id="' . $bc_img . '" src="images/ganpati2.jpg" alt="" onerror="this.style.visibility=\'hidden\'"></div>';
							}
						}
						?>
					</div>
				</div>
				<div class="chart-legend" aria-label="விளக்கம்">
					<span class="legend-item"><span class="legend-swatch"></span>பிறப்பு கிரகங்கள்</span>
					<span class="legend-item"><span class="legend-swatch legend-swatch--outer"></span>கோட்சாரக் கிரகங்கள்</span>
					<span class="legend-item"><span class="legend-swatch legend-swatch--tag">தி.சூ</span>திதி சூன்யம்</span>
					<span class="legend-item"><span class="legend-swatch legend-swatch--retro">(வ)</span>வக்ரம்</span>
				</div>
			</div>
			<div class="content-card naadi-card">
				<?php echo $bc_frag['brigu']; ?>
			</div>
			<div class="chart-secondary-grid">
				<section class="content-card mini-chart-card" aria-labelledby="navamsaHeading">
					<div class="mini-chart-head">
						<div><h3 class="mini-chart-title" id="navamsaHeading">நவாம்சம்</h3><p class="mini-chart-sub">D9 · திருமணம், தர்மம் &amp; உறவுகள்</p></div>
						<span class="mini-chart-tag">D9</span>
					</div>
					<div class="mini-board"><?php echo $bc_frag['navamsam']; ?></div>
				</section>
				<section class="content-card mini-chart-card" aria-labelledby="bhavaHeading">
					<div class="mini-chart-head">
						<div><h3 class="mini-chart-title" id="bhavaHeading">பாவ சக்கரம்</h3><p class="mini-chart-sub">பாவக மாற்றம் · வீட்டு நிலைகள்</p></div>
						<span class="mini-chart-tag">Bhava</span>
					</div>
					<div class="mini-board"><?php echo $bc_frag['bhava']; ?></div>
				</section>
			</div>
		</section>

		<section class="page-section" id="detailsTab" aria-labelledby="detailsHeading">
			<div class="section-heading">
				<div class="section-heading-copy">
					<p class="section-kicker">Birth profile</p>
					<h2 id="detailsHeading">ஜாதக விவரங்கள்</h2>
					<p class="section-sub">பஞ்சாங்கம், லக்னம், நட்சத்திரம் மற்றும் ஜோதிடக் குறியீடுகள்</p>
				</div>
				<span class="section-badge">விரிவான விவரங்கள்</span>
			</div>
			<?php echo $bc_frag['details']; ?>
		</section>

		<section class="page-section" id="graha" aria-labelledby="grahaHeading">
			<div class="section-heading">
				<div class="section-heading-copy">
					<p class="section-kicker">Planetary positions &amp; periods</p>
					<h2 id="grahaHeading">கிரகம் &amp; தசா</h2>
					<p class="section-sub">கிரக சாரம், விம்சோத்தரி தசாபுக்தி, கிரக திதி/யோக/கரணம், வைநாசிகம் மற்றும் KP விவரங்கள்</p>
				</div>
				<span class="section-badge">விரிவான கணிப்பு</span>
			</div>
			<?php echo $bc_frag['graha']; ?>
		</section>

		<section class="page-section" id="gocharam" aria-labelledby="gocharamHeading">
			<div class="section-heading">
				<div class="section-heading-copy">
					<p class="section-kicker">Transit readings</p>
					<h2 id="gocharamHeading">கோட்சாரம்</h2>
					<p class="section-sub"><?php echo bc_e($bc_transit_date_label); ?> நாளின் கோட்சாரக் கிரக சாரம்</p>
				</div>
				<span class="section-badge"><svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg>Transit</span>
			</div>
			<?php echo $bc_frag['transit']; ?>
		</section>

		<section class="page-section" id="vargas" aria-labelledby="vargasHeading">
			<div class="section-heading">
				<div class="section-heading-copy">
					<p class="section-kicker">Divisional charts</p>
					<h2 id="vargasHeading">வர்க சக்ரம்</h2>
					<p class="section-sub">வேறுவேறு வாழ்க்கைப் பிரிவுகளுக்கான வர்க ஜாதகங்கள்</p>
				</div>
				<span class="section-badge"><?php echo count($charts); ?> வர்கங்கள்</span>
			</div>
			<div class="content-card picker-card">
				<div class="chart-picker">
					<label for="vargaDropdown">வர்க சக்ரத்தைத் தேர்வு செய்யுங்கள்</label>
					<div class="select-control">
						<select id="vargaDropdown" onchange="showChart()">
							<?php foreach ($charts as $key => $data) : ?>
								<option value="D<?php echo (int) $key; ?>"<?php echo ($key === 2 ? ' selected' : ''); ?>>D<?php echo (int) $key; ?> — <?php echo bc_e($divisional_chartname_arr[$key][0]); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<?php foreach ($charts as $key => $data) : ?>
					<div id="vargaPanel-D<?php echo (int) $key; ?>" class="varga-chart<?php echo ($key === 2 ? ' is-active' : ''); ?>">
						<?php displayVarga($data, $key); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="page-section" id="ashtavargam" aria-labelledby="ashtaHeading">
			<div class="section-heading">
				<div class="section-heading-copy">
					<p class="section-kicker">Ashtakavarga</p>
					<h2 id="ashtaHeading">அஷ்டவர்கம்</h2>
					<p class="section-sub">கிரக பலத்தை அறிய பின்னாஷ்டக மற்றும் சர்வாஷ்டக வர்கங்கள்</p>
				</div>
				<span class="section-badge">9 வர்கங்கள்</span>
			</div>
			<div class="content-card picker-card">
				<div class="chart-picker">
					<label for="ashtaDropdown">அஷ்டவர்கத்தைத் தேர்வு செய்யுங்கள்</label>
					<div class="select-control">
						<select id="ashtaDropdown" onchange="showAshtaChart()">
							<?php
							$bc_ashta_planets = [1 => "சூரி", 2 => "சந்", 3 => "செ", 4 => "புத", 5 => "குரு", 6 => "சுக்", 7 => "சனி", 8 => "லக்", 9 => "All"];
							foreach ($bc_ashta_planets as $key => $data) {
								$label = ($key === 9) ? "சர்வாஷ்டக வர்கம்" : $data . " — பின்னாஷ்டக வர்கம்";
								echo '<option value="a' . $key . '"' . ($key === 1 ? ' selected' : '') . '>' . bc_e($label) . '</option>';
							}
							?>
						</select>
					</div>
				</div>
				<?php
				$bc_ashta_data = [1 => "சூரி", 2 => "சந்", 3 => "செ", 4 => "புத", 5 => "குரு", 6 => "சுக்", 7 => "சனி", 8 => "லக்", 9 => "All"];
				foreach ($bc_ashta_data as $key => $data) {
					echo '<div id="ashtaPanel-a' . $key . '" class="ashtavarga-chart' . ($key === 1 ? ' is-active' : '') . '">';
					if ($key === 9) {
						displayAshtavargam($key, $data, $g_astavargam_total_arr, 3);
					} else {
						$ashtavarga_arr = calculateAshtavarga($data);
						displayAshtavargam($key, $data, $ashtavarga_arr, 1);
					}
					echo '</div>';
				}
				?>
			</div>
		</section>

		<section class="page-section" id="notes" aria-labelledby="notesHeading">
			<div class="section-heading">
				<div class="section-heading-copy">
					<p class="section-kicker">Personal notes</p>
					<h2 id="notesHeading">குறிப்புகள்</h2>
					<p class="section-sub">உங்கள் ஜாதகம் பற்றிய தனிப்பட்ட குறிப்புகளைச் சேமித்து வைக்கவும்</p>
				</div>
			</div>
			<div class="content-card notes-card">
				<form id="saveForm" action="" method="post">
					<input type="hidden" id="hNotesTxt" name="hNotesTxt" value="">
					<div class="editable" id="notesTxt" contenteditable="true" role="textbox" aria-multiline="true" aria-label="ஜாதகக் குறிப்புகள்" onClick="addDateTime();"><?php echo $g_notes; ?></div>
					<div class="notes-foot">
						<p class="notes-hint">குறிப்புகள் ஜாதகத்துடன் சேமிக்கப்படும்.</p>
						<button type="button" class="btn btn--primary" id="saveNoteBtn" onclick="saveChart();"><svg class="icon" aria-hidden="true"><use href="#i-bookmark"></use></svg><?php echo bc_e($bc_save_label); ?></button>
					</div>
				</form>
			</div>
		</section>
	</main>
</div>

<footer class="app-footer">
	<span class="footer-brand"><svg class="icon" aria-hidden="true"><use href="#i-brand"></use></svg>PK Astro</span>
	<p class="footer-note">திருக்கணித ஜாதகம் · லஹரி அயனாம்சம் · பாரம்பரிய வேத ஜோதிடக் கணிப்பு</p>
</footer>
<?php
prepareWallpaper();
displayAllParigaaramDiv();
?>
<script>
(function () {
	'use strict';

	var doc = document;
	var body = doc.body;
	var editorOverlay = doc.getElementById('editorOverlay');
	var editorSheet = doc.getElementById('editorSheet');

	function openEditor() {
		if (!editorOverlay) return;
		editorOverlay.hidden = false;
		body.classList.add('modal-open');
		if (editorSheet) editorSheet.scrollTop = 0;
		var firstField = editorOverlay.querySelector('input[name="name"]');
		if (firstField) { setTimeout(function () { firstField.focus(); }, 60); }
	}
	function closeEditor() {
		if (!editorOverlay) return;
		editorOverlay.hidden = true;
		body.classList.remove('modal-open');
	}
	window.bcOpenEditor = openEditor;
	window.bcCloseEditor = closeEditor;

	doc.querySelectorAll('[data-open-editor]').forEach(function (button) {
		button.addEventListener('click', openEditor);
	});
	doc.querySelectorAll('[data-close-editor]').forEach(function (button) {
		button.addEventListener('click', closeEditor);
	});
	if (editorOverlay) {
		editorOverlay.addEventListener('click', function (event) {
			if (event.target === editorOverlay) closeEditor();
		});
	}

	/* Choose an autocomplete place without showing the internal "|timezone|country" suffix. */
	doc.addEventListener('click', function (event) {
		var item = event.target && event.target.closest ? event.target.closest('.result div') : null;
		if (!item) return;
		var box = item.parentElement;
		var searchInput = box && box.parentElement ? box.parentElement.querySelector('input[type="text"]') : null;
		if (!searchInput) return;
		event.preventDefault();
		event.stopPropagation();
		var parts = (item.textContent || '').split('|');
		var city = (parts[0] || '').trim();
		var tz = (parts[1] || '').trim();
		if (city) searchInput.value = city;
		var tzField = doc.getElementById('place_tz');
		if (tzField && tz) tzField.value = tz;
		box.innerHTML = '';
		searchInput.focus();
	}, true);

	/* Close the empty autocomplete box when focus leaves the search field. */
	var placeInput = doc.getElementById('place');
	if (placeInput) {
		placeInput.addEventListener('blur', function () {
			setTimeout(function () {
				var result = placeInput.parentElement.querySelector('.result');
				if (result) result.innerHTML = '';
			}, 180);
		});
	}

	/* Sticky section navigation: highlight the section currently in view. */
	var nav = doc.getElementById('sectionNav');
	var tocLinks = nav ? Array.prototype.slice.call(nav.querySelectorAll('a[href^="#"]')) : [];
	var sections = tocLinks.map(function (link) { return doc.getElementById(link.getAttribute('href').slice(1)); }).filter(Boolean);
	function setActiveSection(id) {
		tocLinks.forEach(function (link) {
			var active = link.getAttribute('href') === '#' + id;
			link.classList.toggle('is-active', active);
			if (active) { link.setAttribute('aria-current', 'true'); } else { link.removeAttribute('aria-current'); }
		});
	}
	tocLinks.forEach(function (link) {
		link.addEventListener('click', function () { setActiveSection(link.getAttribute('href').slice(1)); });
	});
	if ('IntersectionObserver' in window && sections.length) {
		var visibleSections = {};
		var sectionObserver = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) { visibleSections[entry.target.id] = entry.isIntersecting; });
			for (var i = 0; i < sections.length; i++) {
				if (visibleSections[sections[i].id]) { setActiveSection(sections[i].id); break; }
			}
		}, { rootMargin: '-34% 0px -54% 0px', threshold: 0 });
		sections.forEach(function (section) { sectionObserver.observe(section); });
	}

	/* The legacy detail popups close on click; add an explicit close button and keep inner clicks useful. */
	doc.querySelectorAll('.thithiDetailsDiv, .nakDetailsDiv, .karanaDetailsDiv, .yogiDetailsDiv, .ayogiDetailsDiv, .mudakkuDetailsDiv, .kuberaDetailsDiv, .rasiDetailsDiv, .destinyPointDetailsDiv, .athrishtaPointDetailsDiv, .dhurathrishtaPointDetailsDiv, .sugaPointDetailsDiv').forEach(function (sheet) {
		if (!sheet.querySelector('.sheet-close')) {
			var close = doc.createElement('button');
			close.type = 'button';
			close.className = 'sheet-close';
			close.setAttribute('aria-label', 'மூடு');
			close.innerHTML = '&times;';
			close.addEventListener('click', function (event) {
				event.stopPropagation();
				sheet.style.display = 'none';
			});
			sheet.appendChild(close);
		}
		var panel = sheet.querySelector('.parigaaram-grid-container');
		if (panel) {
			panel.addEventListener('click', function (event) { event.stopPropagation(); });
		}
	});

	doc.addEventListener('keydown', function (event) {
		if (event.key !== 'Escape') return;
		if (editorOverlay && !editorOverlay.hidden) { closeEditor(); return; }
		var wp = doc.getElementById('wallpaper');
		if (wp && wp.style.display === 'block') { if (typeof closeWallpaper === 'function') closeWallpaper(); return; }
		var par = doc.getElementById('allParigaaramDiv');
		if (par && par.style.display === 'block') { if (typeof hideAllParigaaramDiv === 'function') hideAllParigaaramDiv(); return; }
		var openDetailSheet = doc.querySelector('.thithiDetailsDiv[style*="block"], .nakDetailsDiv[style*="block"], .karanaDetailsDiv[style*="block"], .yogiDetailsDiv[style*="block"], .ayogiDetailsDiv[style*="block"], .mudakkuDetailsDiv[style*="block"], .kuberaDetailsDiv[style*="block"], .rasiDetailsDiv[style*="block"], .destinyPointDetailsDiv[style*="block"], .athrishtaPointDetailsDiv[style*="block"], .dhurathrishtaPointDetailsDiv[style*="block"], .sugaPointDetailsDiv[style*="block"]');
		if (openDetailSheet) { if (typeof hideDetailsDiv === 'function') hideDetailsDiv(); return; }
		var sook = doc.getElementById('sookshmaDiv');
		if (sook && sook.style.display === 'block') { if (typeof hideSookshmaDiv === 'function') hideSookshmaDiv(); return; }
		var prana = doc.getElementById('pranaDiv');
		if (prana && prana.style.display === 'block') { if (typeof hidePranaDiv === 'function') hidePranaDiv(); return; }
		var anthra = doc.getElementById('anthramDiv');
		if (anthra && anthra.style.display === 'block') { if (typeof hideAnthramDiv === 'function') hideAnthramDiv(); }
	});

	/* Keep the legacy chart pickers and progress ring in sync after the new DOM is ready. */
	setTimeout(function () {
		if (typeof showChart === 'function') showChart();
		if (typeof showAshtaChart === 'function') showAshtaChart();
	}, 0);
})();
</script>
</body>
</html>
