<?php
session_start();
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/lang/lang.php';

$key = $_COOKIE['key'] ?? ($_GET['key'] ?? '');
// the app's phone is known by its key; a browser sign-in only has what the home page put in the session
$found = $key !== '' ? getUserInfo_mobile($key) : null;
$userInfo = $found ?: (isset($_SESSION['userinfo']) && is_array($_SESSION['userinfo']) ? $_SESSION['userinfo'] : array());
$userType = trim((string)($userInfo['user_type'] ?? '')) ?: 'FREE';
if ($found) $_SESSION['user_type'] = $userType;

$language = isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english' ? 'english' : 'tamil';
init_language($language);
$english = $language === 'english';
$t = function ($en, $ta) use ($english) { return $english ? $en : $ta; };
$e = function ($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); };

// shown so a screenshot of this page tells the admin which phone it is
$helpInfo = array('device-id' => $key,
	'Source Platform' => $_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? '',
	'Memory content' => $_SERVER['HTTP_COOKIE'] ?? '',
	'Requested key' => $_SERVER['QUERY_STRING'] ?? '');

$adminPhone = getAdminPhone();
// a phone that is not registered yet has no package, so no module is offered to open
$visible = appVisibleModules($userType);
$catalog = getApplicationFavoriteModules($language);

// picture, what it is for, and what you can do in it
$modules = array(
	'guide' => array('personal_guide', $t('Is today good for you, and when?', 'இன்று உங்களுக்கு எப்படி? எந்த நேரம் நல்லது?'), array(
		$t('Day: good, average or avoid, with the reasons and the best times.', 'நாள்: நல்லது, சுமார், தவிர்க்கவும் என்ற குறியீடு, காரணங்கள், சிறந்த நேரங்கள்.'),
		$t('Month: the next 30 days, best days, days to avoid and Chandrashtama.', 'மாதம்: அடுத்த 30 நாட்கள், சிறந்த நாட்கள், தவிர்க்க வேண்டிய நாட்கள், சந்திராஷ்டமம்.'),
		$t('Search: find a good day for marriage, naming, house warming, a new job and more.', 'தேடு: திருமணம், பெயர் சூட்டுதல், கிரகப்பிரவேசம், புதிய வேலை போன்றவற்றுக்கு நல்ல நாள்.'),
		$t('Chart: birth details, running dasa, major transits and planet strength.', 'ஜாதகம்: பிறப்பு விவரங்கள், நடப்பு தசா, கோசாரம், கிரக பலம்.'))),
	'panchang' => array('panchang', $t('The almanac for any day and place.', 'எந்த நாளுக்கும் எந்த ஊருக்கும் பஞ்சாங்கம்.'), array(
		$t('Tithi, star, yogam and karanam, with sunrise and sunset.', 'திதி, நட்சத்திரம், யோகம், கரணம், சூரிய உதயம், அஸ்தமனம்.'),
		$t('Gowri Panchangam, Rahu Kalam, Yamagandam, Kuligai and the current hora.', 'கௌரி பஞ்சாங்கம், ராகு காலம், எமகண்டம், குளிகை, நடப்பு ஓரை.'),
		$t('Monthly Panchangam PDF for one, several or all months.', 'ஒன்று, பல அல்லது எல்லா மாதங்களுக்கும் மாதப் பஞ்சாங்க PDF.'))),
	'jamakol' => array('jamakol', $t('The Jamakol chart for the moment a question is asked.', 'கேள்வி கேட்ட நேரத்தின் ஜாமக்கோள் கட்டம்.'), array(
		$t('Choose the date, time and place of the question.', 'கேள்வியின் தேதி, நேரம், இடத்தைத் தேர்ந்தெடுக்கவும்.'),
		$t('Earlier charts are kept in history.', 'முன்பு பார்த்த கட்டங்கள் வரலாற்றில் இருக்கும்.'))),
	'pancha_pakshi' => array('pancha_pakshi', $t('Daily timing from the five birds.', 'ஐந்து பட்சிகளின் தினசரி கால வழிகாட்டி.'), array(
		$t('Your birth bird from a saved chart, birth details or your own choice.', 'சேமித்த ஜாதகம், பிறப்பு விவரம் அல்லது நேரடித் தேர்வு மூலம் பிறப்புப் பட்சி.'),
		$t('What your bird is doing now, and good times by day and night.', 'பட்சியின் தற்போதைய தொழில், பகல் / இரவு நல்ல நேரங்கள்.'),
		$t('Friends, enemies and Padu (dying) bird days.', 'நட்பு, பகைப் பட்சிகள், படுபட்சி நாட்கள்.'))),
	'birth' => array('birth', $t('A full horoscope from the date, time and place of birth.', 'பிறந்த தேதி, நேரம், இடத்திலிருந்து முழு ஜாதகம்.'), array(
		$t('Rasi and Navamsam charts, summary, Nadi and Shadbala strength.', 'ராசி, நவாம்சக் கட்டங்கள், சுருக்கம், நாடி, ஷட்பலம்.'),
		$t('Move the transit date to see the planets on your chart.', 'கோட்சார தேதியை மாற்றி கிரக நிலையைப் பார்க்கலாம்.'),
		$t('Remedies, a wallpaper, and one-page or full PDF.', 'பரிகாரங்கள், வால்பேப்பர், ஒரு பக்க / முழு PDF.'),
		$t('Save charts and open them again from history.', 'ஜாதகங்களைச் சேமித்து வரலாற்றிலிருந்து திறக்கலாம்.'))),
	'matching' => array('matching', $t('Marriage matching of two horoscopes.', 'இரு ஜாதகங்களின் திருமணப் பொருத்தம்.'), array(
		$t('Enter the bride and groom details.', 'மணமகள், மணமகன் விவரங்களை உள்ளிடவும்.'),
		$t('Porutham results with both charts, one at a time or together.', 'பொருத்தம் விவரங்கள், இரு கட்டங்களும் தனியாக அல்லது சேர்த்து.'),
		$t('Download the report as PDF and find it again in history.', 'அறிக்கையை PDF ஆக பதிவிறக்கலாம்; வரலாற்றில் மீண்டும் பார்க்கலாம்.'))),
	'numerology' => array('numerology', $t('What your name and birth numbers say.', 'பெயர் எண் மற்றும் பிறந்த எண் கணிப்பு.'), array(
		$t('Check a name together with the date of birth.', 'பிறந்த தேதியுடன் பெயரைச் சரிபார்க்கலாம்.'))),
	'tara' => array('thaara_palan', $t('Tara Balam for a birth star.', 'ஜென்ம நட்சத்திரத்திற்கான தாராபலம்.'), array(
		$t('Pick a star, date and time to see the result.', 'நட்சத்திரம், தேதி, நேரம் தேர்ந்தெடுத்து பலன் காணவும்.'),
		$t('Shows the stars to avoid for that star.', 'அந்த நட்சத்திரத்திற்கு தவிர்க்க வேண்டிய நட்சத்திரங்கள்.'))),
	'hora' => array('hora', $t('The planetary hour (hora) through the day.', 'நாள் முழுவதும் கிரக ஓரைகள்.'), array(
		$t('Choose a place and date to see each hora and its planet.', 'இடம், தேதி தேர்ந்தெடுத்து ஒவ்வொரு ஓரையையும் காணவும்.'))),
	'prasannam' => array('prasannam', $t('A live reading for a question, by five methods.', 'கேள்விக்கு நேரடி பிரசன்னம், ஐந்து முறைகளில்.'), array(
		implode(', ', array(__('prasannam_lagna_menu'), __('prasannam_clock_title'), __('prasannam_rasi_title'), __('prasannam_paadha_title'), __('prasannam_horai_title'))))),
	'planet' => array('planet_kaaragam', $t('What each of the nine planets stands for.', 'ஒன்பது கிரகங்களின் காரகத்துவம்.'), array(
		$t('Browse planet by planet, or search a word such as father, job or gold.', 'கிரக வாரியாகப் பார்க்கலாம், அல்லது தந்தை, தொழில், தங்கம் போன்ற சொல்லைத் தேடலாம்.'))),
);

$faqs = array(
	array($t('Why can\'t I see some modules?', 'சில பகுதிகள் ஏன் தெரியவில்லை?'), $t('The modules shown depend on your package. Contact the admin to change it.', 'உங்கள் தொகுப்பைப் பொறுத்து பகுதிகள் காட்டப்படும். மாற்ற அட்மினைத் தொடர்பு கொள்ளவும்.')),
	array($t('How do I change the language or letter size?', 'மொழி அல்லது எழுத்து அளவை மாற்றுவது எப்படி?'), $t('Use the த / E and A buttons in the top bar.', 'மேல் பட்டையில் உள்ள த / E மற்றும் A பொத்தான்களைப் பயன்படுத்தவும்.')),
	array($t('How do I find one chart among many?', 'பல ஜாதகங்களில் ஒன்றைக் கண்டுபிடிப்பது எப்படி?'), $t('On the home page or in the Muhurtham Guide, tap the chart box and type a name, birth date or place.', 'முகப்பு அல்லது முகூர்த்த வழிகாட்டியில் ஜாதகப் பெட்டியைத் தொட்டு பெயர், பிறந்த தேதி அல்லது ஊரைத் தட்டச்சு செய்யவும்.')),
	array($t('What do good, average and avoid mean?', 'நல்லது, சுமார், தவிர்க்கவும் என்றால் என்ன?'), $t('They weigh panchangam rules such as Tara Bala, Chandrashtama and Kari Naal against your birth details. They are general guidance; confirm important muhurthams with your astrologer.', 'தாராபலம், சந்திராஷ்டமம், கரி நாள் போன்ற பஞ்சாங்க விதிகளை உங்கள் பிறப்பு விவரங்களுடன் ஒப்பிட்ட மதிப்பீடு. பொதுவான வழிகாட்டல் மட்டுமே; முக்கிய முகூர்த்தங்களை உங்கள் ஜோதிடரிடம் உறுதி செய்யவும்.')),
	array($t('What should I do when there is an issue?', 'பிரச்சனை வந்தால் என்ன செய்வது?'), $t('Contact the DSJV admin and send a screenshot of this Help page with your device details open.', 'DSJV அட்மினைத் தொடர்பு கொள்ளவும். கைபேசி விவரங்களைத் திறந்து, இந்த உதவிப் பக்கத்தின் screenshot-ஐ அனுப்பவும்.'), 'contact' => true),
	array($t('How do I download charts?', 'ஜாதகங்களைப் பதிவிறக்குவது எப்படி?'), $t('Use the download button wherever it is shown.', 'பதிவிறக்கப் பொத்தான் உள்ள இடங்களில் அதைப் பயன்படுத்தவும்.')),
	array($t('Can I store my charts?', 'ஜாதகங்களைச் சேமிக்க முடியுமா?'), $t('Yes, use the save button.', 'ஆம், சேமி பொத்தானைப் பயன்படுத்தவும்.')),
	array($t('Can I use this app on multiple phones?', 'பல கைபேசிகளில் பயன்படுத்த முடியுமா?'), $t('No. It is activated for one phone. If you install it on another phone, the existing phone will not work.', 'இல்லை. ஒரு கைபேசிக்கு மட்டுமே இயக்கப்படும். வேறு கைபேசியில் நிறுவினால் பழையது இயங்காது.')),
	array($t('Can I use this app without internet?', 'இணையம் இல்லாமல் பயன்படுத்த முடியுமா?'), $t('No. It needs an internet connection.', 'இல்லை. இணைய இணைப்பு தேவை.')),
	array($t('Will I get future updates?', 'புதிய வசதிகள் கிடைக்குமா?'), $t('Yes. New features will be added.', 'ஆம். புதிய வசதிகள் சேர்க்கப்படும்.')),
);

$videos = array(
	array('DSJV app - குருஜி Dr.சாஸ்தா ந.மணிகண்டராஜ் ஐயாவின் விளக்கம்', 'https://www.youtube.com/embed/HE9tqAjKYZs?si=rfS5aPL1viQUuOAJ'),
	array('DSJV Mobile App-ன் பயன்களும், அம்சங்களும் - வாராவாரம் ஆரவாரம் 153வது நிகழ்ச்சி', 'https://www.youtube.com/embed/TVAHUfLiEmc?si=8zKRVeN0BwsH-b_R'),
	array('DSJV app பயன்பாட்டு காணொளிகள்', 'https://www.youtube.com/embed/QfBBAE30sY0?si=9bR16OTnP6oaQB50'),
	array('DSJV App - வருடம் எவ்வாறு மாற்ற வேண்டும்', 'https://www.youtube.com/embed/rC26eJzLIt0?si=QFHZjYVBRj5cyuGi'),
	array('DSJV App - பிறந்த தேதி மற்றும் நேரம் எவ்வாறு உள்ளீடு செய்வது', 'https://www.youtube.com/embed/M-D-liXzH-0?si=IJeqtlgPUHm4twwD'),
	array('DSJV App - இடத்தை தேர்வு செய்யும் சரியான முறை', 'https://www.youtube.com/embed/Lz08Ibk-7KY?si=K7dXtBGVmuE-euAc'),
	array('DSJV App -  கிரக காரகம் எவ்வாறு பார்ப்பது', 'https://www.youtube.com/embed/MkdHsVMvBWI?si=vJSY9T1h6gHyvqJA'),
	array('DSJV App - மாத பஞ்சாங்கம் கணிக்கும் முறை', 'https://www.youtube.com/embed/vbeL6cQO4vs?si=UKEmoWBgbUSI8RMX'),
	array('DSJV App - 9 Nov 2024 Numerology feature update', 'https://www.youtube.com/embed/Nr7ikPlR_zY'),
);
?>
<!DOCTYPE html>
<html lang="<?php echo $english ? 'en' : 'ta'; ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo $e($t('Help', 'உதவி')); ?> · PNK Astro Labs</title>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<link rel="stylesheet" href="css/main.css?v=<?php echo filemtime(__DIR__ . '/css/main.css'); ?>">
	<link rel="stylesheet" href="css/module-landing.css?v=<?php echo filemtime(__DIR__ . '/css/module-landing.css'); ?>">
	<link rel="stylesheet" href="css/modules-modern.css?v=<?php echo filemtime(__DIR__ . '/css/modules-modern.css'); ?>">
	<link rel="stylesheet" href="css/client_theme_css.php">
	<link rel="stylesheet" href="css/help.css?v=<?php echo filemtime(__DIR__ . '/css/help.css'); ?>">
</head>
<body class="module-landing help-page">
<?php displayUserInfo($userInfo); ?>
<main class="hp">
	<nav class="hp-tabs" role="tablist">
		<button type="button" role="tab" data-tab="guide" aria-selected="true"><i class="fa fa-book" aria-hidden="true"></i> <?php echo $e($t('Guide & FAQ', 'வழிகாட்டி')); ?></button>
		<button type="button" role="tab" data-tab="videos" aria-selected="false"><i class="fa fa-play-circle" aria-hidden="true"></i> <?php echo $e($t('Videos', 'காணொளிகள்')); ?></button>
	</nav>

	<div data-panel="guide">
		<details data-assistant-skip class="hp-card"<?php echo $userType === 'FREE' ? ' open' : ''; ?>>
			<summary><?php echo $e($t('Your device details (for support)', 'உங்கள் கைபேசி விவரங்கள் (உதவிக்கு)')); ?></summary>
			<dl class="hp-device">
				<?php foreach ($helpInfo as $heading => $value) { ?><dt><?php echo $e($heading); ?></dt><dd><?php echo $e($value); ?></dd><?php } ?>
				<dt>Screen(W,H)</dt><dd id="sw"></dd>
			</dl>
		</details>

		<section class="hp-card">
			<h2><?php echo $e($t('Getting started', 'தொடங்குவது எப்படி')); ?></h2>
			<ol>
				<li><?php echo $e($t('Install the app.', 'ஆப்பை நிறுவவும்.')); ?></li>
				<li><?php echo $e($t('Register with your name and phone number.', 'உங்கள் பெயர், கைபேசி எண்ணுடன் பதிவு செய்யவும்.')); ?></li>
				<li><?php echo $e($t('After registering, contact the admin.', 'பதிவு செய்தபின் அட்மினைத் தொடர்பு கொள்ளவும்.')); ?></li>
				<li><?php echo $e($t('The admin checks and activates your ID (it works on one phone only).', 'அட்மின் சரிபார்த்து உங்கள் ID-ஐ இயக்குவார் (ஒரு கைபேசியில் மட்டுமே).')); ?></li>
				<li><?php echo $e($t('Close the app and open it again.', 'ஆப்பை மூடி மீண்டும் திறக்கவும்.')); ?></li>
			</ol>
		</section>

		<h2 class="hp-heading"><?php echo $e($t('What each module does', 'ஒவ்வொரு பகுதியும் என்ன செய்யும்')); ?></h2>
		<?php foreach ($modules as $id => $module) { if (!isset($catalog[$id])) continue; $mine = in_array($id, $visible, true); ?>
		<details class="hp-card hp-module">
			<summary>
				<img src="images/<?php echo $module[0]; ?>.jpg" alt="" loading="lazy">
				<span><strong><?php echo $e($catalog[$id]['label']); ?></strong><small><?php echo $e($module[1]); ?></small></span>
			</summary>
			<ul><?php foreach ($module[2] as $point) { ?><li><?php echo $e($point); ?></li><?php } ?></ul>
			<?php if ($mine) { ?><a class="hp-open" href="<?php echo $e($catalog[$id]['href']); ?>"><?php echo $e($t('Open', 'திற')); ?> <i class="fa fa-chevron-right" aria-hidden="true"></i></a>
			<?php } else { ?><p class="hp-locked"><i class="fa fa-lock" aria-hidden="true"></i> <?php echo $e($t('Not in your package', 'உங்கள் தொகுப்பில் இல்லை')); ?></p><?php } ?>
		</details>
		<?php } ?>

		<h2 class="hp-heading"><?php echo $e($t('Frequently asked questions', 'அடிக்கடி கேட்கப்படும் கேள்விகள்')); ?></h2>
		<?php foreach ($faqs as $faq) { ?>
		<details class="hp-card hp-faq"><summary><?php echo $e($faq[0]); ?></summary><p><?php echo $e($faq[1]); ?></p><?php if (!empty($faq['contact'])) { ?><a class="hp-open" href="tel:<?php echo $e($adminPhone['dial']); ?>"><i class="fa fa-phone" aria-hidden="true"></i> <?php echo $e($adminPhone['shown']); ?></a><?php } ?></details>
		<?php } ?>
	</div>

	<div data-panel="videos" hidden>
		<?php // Embedded players do not play reliably inside the app, so each video opens in YouTube.
		$inApp = strpos($_SERVER['HTTP_USER_AGENT'] ?? '', '; wv)') !== false;
		foreach ($videos as $video) {
			$videoId = basename(parse_url($video[1], PHP_URL_PATH));
			// the app hands a vnd.youtube link to the YouTube app; a browser needs the web address
			$watch = $inApp ? 'vnd.youtube:' . $videoId : 'https://www.youtube.com/watch?v=' . $videoId; ?>
		<a class="hp-card hp-video" href="<?php echo $e($watch); ?>"<?php echo $inApp ? '' : ' target="_blank" rel="noopener"'; ?>>
			<span class="hp-thumb"><img src="https://i.ytimg.com/vi/<?php echo $e($videoId); ?>/hqdefault.jpg" alt="" loading="lazy"><i class="fa fa-youtube-play" aria-hidden="true"></i></span>
			<strong><?php echo $e($video[0]); ?></strong>
		</a>
		<?php } ?>
	</div>
</main>
<script src="script.js"></script>
<script>
(function () {
	document.getElementById('sw').textContent = screen.width + ', ' + screen.height;
	var tabs = document.querySelectorAll('[data-tab]');
	function show(name) {
		tabs.forEach(function (tab) { tab.setAttribute('aria-selected', String(tab.dataset.tab === name)); });
		document.querySelectorAll('[data-panel]').forEach(function (panel) { panel.hidden = panel.dataset.panel !== name; });
	}
	tabs.forEach(function (tab) { tab.addEventListener('click', function () { show(tab.dataset.tab); window.scrollTo(0, 0); }); });
}());
</script>
</body>
</html>
