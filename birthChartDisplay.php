<?php 
session_start();
include_once "lib.php";

$conn="";
$phone=isset($_SESSION["phone"]) ? $_SESSION["phone"] : 1;
$usertype = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : FREE;

$chartInfo=array();

$totalRecs=0;

function getChartDetails()
{
	global $conn,$chartInfo, $phone, $totalRecs;
	
	$cnt=0;
	
	$conn = dbConnect($conn);
	
	if($phone==0){
		echo "ERROR: Missing phone number";
		return;
	}

	try {
		
		$sql = "SELECT rowid, phone, name, sex, place, birth_date, birth_time, notes FROM birth_chart WHERE phone='$phone' ORDER BY rowid DESC "; 
	
		if(($result = mysqli_query($conn, $sql))){
			$count = mysqli_num_rows($result);
			
			$totalRecs = $count;

			if($count>0){
				
				 while($row = $result->fetch_assoc()) {
					$chartInfo["rowid"][$cnt] = intval($row["rowid"]);
					$chartInfo["phone"][$cnt] = $row["phone"];
					$chartInfo["name"][$cnt]= $row["name"];
					$chartInfo["sex"][$cnt] = $row["sex"];
					$chartInfo["place"][$cnt] = $row["place"];
					$chartInfo["birth_date"][$cnt] = $row["birth_date"];
					$chartInfo["birth_time"][$cnt] = $row["birth_time"];
					$chartInfo["notes"][$cnt] = $row["notes"];
					
					$cnt = $cnt + 1;
				  }
			}
		}
		
	} catch (mysqli_sql_exception $exception) {
		mysqli_rollback($conn);

		throw $exception;
	}
	
	dbDisconnect($conn);
}

function displayHistory()
{
	global $chartInfo, $totalRecs, $usertype;
	$isEnglish = isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english';
	$escape = function($value) {
		return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	};

	getChartDetails();


	$title = $isEnglish ? 'Saved birth charts' : 'சேமித்த ஜாதகங்கள்';
	$subtitle = $isEnglish
		? 'Choose a chart, then select Open chart to view its details.'
		: 'விவரங்களைப் பார்க்க ஒரு ஜாதகத்தைத் தேர்ந்தெடுத்து ஜாதகத்தைத் திற என்பதை அழுத்தவும்.';
	$newChartLabel = $isEnglish ? 'New birth chart' : 'புதிய ஜாதகம்';
	$searchLabel = $isEnglish ? 'Search name or place' : 'பெயர் அல்லது இடத்தைத் தேடுங்கள்';
	$searchPlaceholder = $isEnglish ? 'Type a name or place' : 'பெயர் அல்லது இடத்தை உள்ளிடவும்';
	$openLabel = $isEnglish ? 'Open chart' : 'ஜாதகத்தைத் திற';
	$emptyTitle = $isEnglish ? 'No saved birth charts yet' : 'சேமித்த ஜாதகங்கள் எதுவும் இல்லை';
	$emptyDescription = $isEnglish
		? 'Create a birth chart to see it here.'
		: 'புதிய ஜாதகத்தை உருவாக்கினால் அது இங்கே தோன்றும்.';
	$downloadLabel = $isEnglish ? 'Download list' : 'பட்டியலைப் பதிவிறக்கு';
	$chartCountLabel = $isEnglish ? 'charts' : 'ஜாதகங்கள்';
	$previousLabel = $isEnglish ? 'Previous' : 'முந்தைய';
	$nextLabel = $isEnglish ? 'Next' : 'அடுத்து';
	$noResultsLabel = $isEnglish ? 'No charts match your search.' : 'இந்தத் தேடலுக்கு ஜாதகம் இல்லை.';
	$birthDateLabel = $isEnglish ? 'Birth date' : 'பிறந்த தேதி';
	$birthTimeLabel = $isEnglish ? 'Birth time' : 'பிறந்த நேரம்';
	$birthPlaceLabel = $isEnglish ? 'Birth place' : 'பிறந்த இடம்';
	$deleteLabel = $isEnglish ? 'Delete chart' : 'ஜாதகத்தை நீக்கு';
	$matchLabel = $isEnglish ? 'Match charts' : 'ஜாதகப் பொருத்தம்';
	$numerologyLabel = $isEnglish ? 'Numerology' : 'எண் கணிதம்';
	$allowedToMatch = in_array($usertype, array(PAID, MATCHING, BIRTHMATCH, BIRTHPANCHMATCH, SUPER, ADMIN), true);
	$allowedNumerology = in_array($usertype, array(PAID, ADMIN, SUPER), true);

	echo "<section class='birth-history-page' aria-labelledby='birthHistoryTitle'>";
	echo "<header class='birth-history-heading'><div class='birth-history-heading-copy'>";
	echo "<h1 id='birthHistoryTitle'>" . $escape($title) . "</h1>";
	echo "<p>" . $escape($subtitle) . "</p></div>";
	echo "<div class='birth-history-heading-actions'>";
	echo "<a class='birth-history-button birth-history-button-primary' href='Birth_input.php'><i class='fa fa-plus' aria-hidden='true'></i><span>" . $escape($newChartLabel) . "</span></a>";
	if ($totalRecs > 0) {
		echo "<button class='birth-history-button birth-history-button-secondary' type='button' onclick='exportBirthCharts()'><i class='fa fa-download' aria-hidden='true'></i><span>" . $escape($downloadLabel) . "</span></button>";
	}
	if ($allowedToMatch && $totalRecs > 0) {
		echo "<a class='birth-history-button birth-history-button-secondary' href='matchBirthChart.php'><i class='fa fa-link' aria-hidden='true'></i><span>" . $escape($matchLabel) . "</span></a>";
	}
	echo "</div></header>";

	if ($totalRecs > 0 && isset($chartInfo['rowid'])) {
		echo "<div class='birth-history-toolbar'><label class='birth-history-search' for='name-filter'><span>" . $escape($searchLabel) . "</span><input id='name-filter' type='search' placeholder='" . $escape($searchPlaceholder) . "' autocomplete='off'></label>";
		echo "<p class='birth-history-count'><strong id='chartCount'>" . intval($totalRecs) . "</strong> <span>" . $escape($chartCountLabel) . "</span></p></div>";
		echo "<div class='birth-chart-list' id='chart_table'>";

		for ($i = 0; $i < $totalRecs; $i++) {
			$rowId = intval($chartInfo['rowid'][$i]);
			$name = (string)$chartInfo['name'][$i];
			$sex = (string)$chartInfo['sex'][$i];
			$place = (string)$chartInfo['place'][$i];
			$cityParts = explode('|', $place);
			$city = trim($cityParts[0]);
			$date = (string)$chartInfo['birth_date'][$i];
			$time = (string)$chartInfo['birth_time'][$i];
			$notes = (string)$chartInfo['notes'][$i];
			$displayName = trim($name) !== '' ? $name : ($isEnglish ? 'Unnamed chart' : 'பெயரிடப்படாத ஜாதகம்');
			$searchText = implode(' ', array($displayName, $sex, $city, $date, $time));

			echo "<article class='birth-chart-card' data-birth-chart-row='" . $rowId . "' data-name='" . $escape($name) . "' data-sex='" . $escape($sex) . "' data-place='" . $escape($place) . "' data-date='" . $escape($date) . "' data-time='" . $escape($time) . "' data-notes='" . $escape($notes) . "' data-search='" . $escape($searchText) . "'>";
			echo "<div class='birth-chart-identity'><div><h2>" . $escape($displayName) . "</h2><p>" . ($isEnglish ? 'Chart' : 'ஜாதகம்') . " #" . $rowId . "</p></div><span class='birth-chart-sex'>" . $escape($sex) . "</span></div>";
			echo "<dl class='birth-chart-details'>";
			echo "<div><dt>" . $escape($birthPlaceLabel) . "</dt><dd>" . $escape($city !== '' ? $city : '-') . "</dd></div>";
			echo "<div><dt>" . $escape($birthDateLabel) . "</dt><dd>" . $escape($date !== '' ? $date : '-') . "</dd></div>";
			echo "<div><dt>" . $escape($birthTimeLabel) . "</dt><dd>" . $escape($time !== '' ? $time : '-') . "</dd></div>";
			echo "</dl><div class='birth-chart-actions'>";
			echo "<button class='birth-history-button birth-history-button-primary' type='button' data-open-birth-chart><i class='fa fa-eye' aria-hidden='true'></i><span>" . $escape($openLabel) . "</span></button>";
			echo "<button class='birth-history-button birth-history-button-secondary' type='button' data-chart-pdf data-app-pdf-trigger='exclude' aria-label='" . $escape('PDF: ' . $displayName) . "'><i class='fa fa-file-pdf-o' aria-hidden='true'></i><span>PDF</span></button>";
			if ($allowedNumerology) {
				echo "<button class='birth-history-button birth-history-button-secondary' type='button' data-open-numerology><i class='fa fa-calculator' aria-hidden='true'></i><span>" . $escape($numerologyLabel) . "</span></button>";
			}
			echo "<button class='birth-history-button birth-history-button-delete' type='button' data-delete-birth-chart aria-label='" . $escape($deleteLabel . ': ' . $displayName) . "' title='" . $escape($deleteLabel) . "'><i class='fa fa-trash' aria-hidden='true'></i></button>";
			echo "</div></article>";
		}

		echo "</div>";
		echo "<p class='birth-history-no-results' id='noChartResults' hidden>" . $escape($noResultsLabel) . "</p>";
		echo "<nav class='birth-history-pagination' id='chartPagination' aria-label='" . $escape($isEnglish ? 'Chart pages' : 'ஜாதகப் பக்கங்கள்') . "' hidden>";
		echo "<button class='birth-history-page-button' type='button' id='prevButton'>" . $escape($previousLabel) . "</button>";
		echo "<span id='pageIndicator' aria-live='polite'></span>";
		echo "<button class='birth-history-page-button' type='button' id='nextButton'>" . $escape($nextLabel) . "</button></nav>";
	} else {
		echo "<div class='birth-history-empty'><span class='birth-history-empty-icon' aria-hidden='true'><i class='fa fa-book'></i></span><h2>" . $escape($emptyTitle) . "</h2><p>" . $escape($emptyDescription) . "</p><a class='birth-history-button birth-history-button-primary' href='Birth_input.php'><i class='fa fa-plus' aria-hidden='true'></i><span>" . $escape($newChartLabel) . "</span></a></div>";
	}
	echo "</section>";
}

?>

<!doctype html>
<html lang="<?php echo isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english' ? 'en' : 'ta'; ?>" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english' ? 'Saved birth charts | PNK Astro' : 'சேமித்த ஜாதகங்கள் | PNK Astro'; ?></title>
    <meta name="description" content="<?php echo isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english' ? 'Find and open your saved birth charts.' : 'சேமித்த ஜாதகங்களைத் தேடி திறக்கவும்.'; ?>">
	
	<link rel="stylesheet" href="css/main.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/birth_chart_style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="style.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/module-landing.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="css/modules-modern.css?<?php echo date('ymdhis'); ?>">
	<link href='https://fonts.googleapis.com/css?family=Julius Sans One' rel='stylesheet'>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <script src="script.js"></script>
    <script type="text/javascript">

	var birthHistoryMessages = {
		deleteConfirm: <?php echo json_encode(isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english' ? 'Delete this birth chart?' : 'இந்த ஜாதகத்தை நீக்கவா?', JSON_UNESCAPED_UNICODE); ?>,
		language: <?php echo json_encode(isset($_COOKIE['language']) && strtolower($_COOKIE['language']) === 'english' ? 'English' : 'Tamil'); ?>
	};

	function showChart(rownum, openNumerologyView, targetAction) {
		var card = document.querySelector('[data-birth-chart-row="' + rownum + '"]');
		if (!card) return;

		document.getElementById('birthPlace').value = card.getAttribute('data-place') || '';
		document.getElementById('birthName').value = card.getAttribute('data-name') || '';
		document.getElementById('birthSex').value = card.getAttribute('data-sex') || '';
		document.getElementById('birthDate').value = card.getAttribute('data-date') || '';
		document.getElementById('birthTime').value = card.getAttribute('data-time') || '';
		document.getElementById('birthLanguage').value = birthHistoryMessages.language;
		document.getElementById('birthRowId').value = rownum;
		document.getElementById('birthNotes').value = card.getAttribute('data-notes') || '';
		document.getElementById('birthNumerology').value = openNumerologyView ? '1' : '0';
		var form = document.getElementById('hiddenViewBirthChart');
		form.action = targetAction || 'Birth_Chart.php';
		form.submit();
		document.getElementById('loader').hidden = false;
	}

	function deleteRecord(rownum) {
		AppUI.confirm(birthHistoryMessages.deleteConfirm, { danger: true, okLabel: AppUI.isEnglish() ? 'Delete' : 'நீக்கு' }).then(function(confirmed) {
			if (confirmed) window.location.assign('deleteChart.php?rowid=' + encodeURIComponent(rownum) + '&charttype=b');
		});
	}

	document.addEventListener('DOMContentLoaded', function() {
		var cards = Array.prototype.slice.call(document.querySelectorAll('.birth-chart-card'));
		var search = document.getElementById('name-filter');
		var count = document.getElementById('chartCount');
		var pagination = document.getElementById('chartPagination');
		var pageIndicator = document.getElementById('pageIndicator');
		var noResults = document.getElementById('noChartResults');
		var previousButton = document.getElementById('prevButton');
		var nextButton = document.getElementById('nextButton');
		var currentPage = 1;
		var pageSize = 10;

		Array.prototype.forEach.call(document.querySelectorAll('[data-open-birth-chart]'), function(button) {
			button.addEventListener('click', function() {
				showChart(button.closest('.birth-chart-card').getAttribute('data-birth-chart-row'), false, 'Birth_Chart.php');
			});
		});
		Array.prototype.forEach.call(document.querySelectorAll('[data-open-numerology]'), function(button) {
			button.addEventListener('click', function() {
				showChart(button.closest('.birth-chart-card').getAttribute('data-birth-chart-row'), true);
			});
		});
		Array.prototype.forEach.call(document.querySelectorAll('[data-delete-birth-chart]'), function(button) {
			button.addEventListener('click', function() {
				deleteRecord(button.closest('.birth-chart-card').getAttribute('data-birth-chart-row'));
			});
		});

		if (!cards.length || !search || !count || !pagination) return;
		function updateList() {
			var query = search.value.trim().toLocaleLowerCase();
			var matches = cards.filter(function(card) {
				return (card.getAttribute('data-search') || '').toLocaleLowerCase().indexOf(query) !== -1;
			});
			var pageCount = Math.max(1, Math.ceil(matches.length / pageSize));
			currentPage = Math.min(currentPage, pageCount);
			var visibleCards = matches.slice((currentPage - 1) * pageSize, currentPage * pageSize);

			cards.forEach(function(card) {
				card.hidden = visibleCards.indexOf(card) === -1;
			});
			count.textContent = matches.length;
			noResults.hidden = matches.length !== 0;
			pagination.hidden = matches.length <= pageSize;
			pageIndicator.textContent = currentPage + ' / ' + pageCount;
			previousButton.disabled = currentPage === 1;
			nextButton.disabled = currentPage === pageCount;
		}

		search.addEventListener('input', function() {
			currentPage = 1;
			updateList();
		});
		previousButton.addEventListener('click', function() {
			currentPage--;
			updateList();
		});
		nextButton.addEventListener('click', function() {
			currentPage++;
			updateList();
		});
		updateList();
	});

	function exportBirthCharts() {
		var phone = <?php echo json_encode((string)$phone); ?>;
		var a = document.createElement('a');
		a.href = 'exportChartData.php?charttype=b&phone=' + encodeURIComponent(phone);
		a.download = 'birth_charts.csv';
		document.body.appendChild(a);
		a.click();
		a.remove();
	}

		
    </script>
<script src="js/date-display.js?v=1"></script>
<link rel="stylesheet" href="css/birth-history-pdf.css?v=1">
<script src="js/pdf-loader.js?v=5" defer></script>
<script src="js/birth-download-menu.js?v=2" defer></script>
<script src="js/birth-history-pdf.js?v=1" defer></script>
</head>

<body class="module-landing module-history module-birth-history">
<div id="loader" class="center" hidden></div>

<div class="column-menu">
	<?php displayUserInfo($_SESSION['userinfo']); ?>
</div>
<main class="column-body">
	<form id="hiddenViewBirthChart" action="Birth_Chart.php" method="post" hidden>
		<input type="hidden" id="birthPlace" name="place">
		<input type="hidden" id="birthName" name="name">
		<input type="hidden" id="birthSex" name="sex">
		<input type="hidden" id="birthDate" name="in_date">
		<input type="hidden" id="birthTime" name="in_time">
		<input type="hidden" id="birthLanguage" name="lang">
		<input type="hidden" id="birthRowId" name="rowid">
		<input type="hidden" id="birthNotes" name="notes">
		<input type="hidden" id="birthNumerology" name="num" value="0">
	</form>
	<?php displayHistory(); ?>
</main>
</body>

</html>