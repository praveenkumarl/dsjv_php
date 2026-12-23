<?php
session_start();
include_once "lib.php";

$conn = "";
$phone = isset($_SESSION["phone"]) ? $_SESSION["phone"] : 1;
$page = max(1, isset($_GET["page"]) ? (int)$_GET["page"] : 1);
$recordsPerPage = 10;
$chartInfo = array();
$totalRecords = 0;
$totalPages = 0;

function getChartDetails(&$page, $recordsPerPage)
{
	global $conn, $chartInfo, $phone, $totalRecords, $totalPages;

	$conn = dbConnect($conn);
	if ($phone == 1) {
		dbDisconnect($conn);
		return;
	}

	try {
		$countResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM jama_chart WHERE phone='$phone'");
		if ($countResult) {
			$countRow = mysqli_fetch_assoc($countResult);
			$totalRecords = (int)$countRow["total"];
		}

		$totalPages = (int)ceil($totalRecords / $recordsPerPage);
		if ($totalPages > 0) {
			$page = min($page, $totalPages);
		}

		$offset = ($page - 1) * $recordsPerPage;
		$sql = "SELECT rowid, phone, question, analysis, place, birth_date, birth_time
				FROM jama_chart
				WHERE phone='$phone'
				ORDER BY rowid DESC
				LIMIT $offset, $recordsPerPage";

		if ($result = mysqli_query($conn, $sql)) {
			$index = 0;
			while ($row = $result->fetch_assoc()) {
				$chartInfo["rowid"][$index] = (int)$row["rowid"];
				$chartInfo["phone"][$index] = $row["phone"];
				$chartInfo["question"][$index] = $row["question"];
				$chartInfo["analysis"][$index] = $row["analysis"];
				$chartInfo["place"][$index] = $row["place"];
				$chartInfo["birth_date"][$index] = $row["birth_date"];
				$chartInfo["birth_time"][$index] = $row["birth_time"];
				$index++;
			}
		}
	} catch (mysqli_sql_exception $exception) {
		mysqli_rollback($conn);
		throw $exception;
	}

	dbDisconnect($conn);
}

$isEnglish = isset($_COOKIE["language"]) && strtolower($_COOKIE["language"]) === "english";
getChartDetails($page, $recordsPerPage);

$escape = function($value) {
	return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
$title = $isEnglish ? "Saved Jamakol charts" : "சேமித்த ஜாமக்கோள் ஜாதகங்கள்";
$subtitle = $isEnglish
	? "Choose a saved question to reopen its chart."
	: "சேமித்த கேள்வியைத் தேர்ந்தெடுத்து ஜாதகத்தை மீண்டும் திறக்கவும்.";
$newChartLabel = $isEnglish ? "New Jamakol chart" : "புதிய ஜாமக்கோள்";
$downloadLabel = $isEnglish ? "Download list" : "பட்டியலைப் பதிவிறக்கு";
$searchLabel = $isEnglish ? "Search question or place" : "கேள்வி அல்லது இடத்தைத் தேடுங்கள்";
$searchPlaceholder = $isEnglish ? "Type a question or place" : "கேள்வி அல்லது இடத்தை உள்ளிடவும்";
$openLabel = $isEnglish ? "Open chart" : "ஜாதகத்தைத் திற";
$deleteLabel = $isEnglish ? "Delete chart" : "ஜாதகத்தை நீக்கு";
$emptyTitle = $isEnglish ? "No saved Jamakol charts yet" : "சேமித்த ஜாமக்கோள் ஜாதகங்கள் எதுவும் இல்லை";
$emptyDescription = $isEnglish
	? "Create a Jamakol chart to see it here."
	: "புதிய ஜாமக்கோள் ஜாதகத்தை உருவாக்கினால் அது இங்கே தோன்றும்.";
$countLabel = $isEnglish ? "saved charts" : "சேமித்த ஜாதகங்கள்";
$analysisLabel = $isEnglish ? "Analysis" : "கணிப்பு";
$placeLabel = $isEnglish ? "Place" : "இடம்";
$dateLabel = $isEnglish ? "Question date" : "கேள்வி தேதி";
$timeLabel = $isEnglish ? "Question time" : "கேள்வி நேரம்";
$previousLabel = $isEnglish ? "Previous" : "முந்தைய";
$nextLabel = $isEnglish ? "Next" : "அடுத்து";
$noResultsLabel = $isEnglish ? "No charts match your search." : "இந்தத் தேடலுக்கு ஜாதகம் இல்லை.";
$deleteConfirm = $isEnglish ? "Delete this Jamakol chart?" : "இந்த ஜாமக்கோள் ஜாதகத்தை நீக்கவா?";
$languageValue = $isEnglish ? "English" : "Tamil";
?>
<!doctype html>
<html lang="<?php echo $isEnglish ? "en" : "ta"; ?>" class="no-js">
<head>
	<meta charset="utf-8">
	<meta http-equiv="x-ua-compatible" content="ie=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo $escape($title); ?> | PNK Astro</title>
	<meta name="description" content="<?php echo $escape($subtitle); ?>">

	<link rel="stylesheet" href="css/main.css?<?php echo date("ymdhis"); ?>">
	<link rel="stylesheet" href="css/birth_chart_style.css?<?php echo date("ymdhis"); ?>">
	<link rel="stylesheet" href="style.css?<?php echo date("ymdhis"); ?>">
	<link rel="stylesheet" href="css/module-landing.css?<?php echo date("ymdhis"); ?>">
	<link rel="stylesheet" href="css/modules-modern.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<script src="script.js"></script>
	<script>
		var jamaHistoryMessages = {
			deleteConfirm: <?php echo json_encode($deleteConfirm, JSON_UNESCAPED_UNICODE); ?>,
			language: <?php echo json_encode($languageValue); ?>,
			phone: <?php echo json_encode((string)$phone); ?>
		};

		function openJamaChart(rowId) {
			var card = document.querySelector('[data-jama-chart-row="' + rowId + '"]');
			if (!card) return;

			document.getElementById('jamaPlace').value = card.getAttribute('data-place') || '';
			document.getElementById('jamaQuestion').value = card.getAttribute('data-question') || '';
			document.getElementById('jamaAnalysis').value = card.getAttribute('data-analysis') || '';
			document.getElementById('jamaDate').value = card.getAttribute('data-date') || '';
			document.getElementById('jamaTime').value = card.getAttribute('data-time') || '';
			document.getElementById('jamaLanguage').value = jamaHistoryMessages.language;
			document.getElementById('jamaDegree').value = '1';
			document.getElementById('jamaRowId').value = rowId;
			document.getElementById('hiddenViewJamaChart').submit();
			document.getElementById('loader').hidden = false;
		}

		function deleteJamaChart(rowId) {
			AppUI.confirm(jamaHistoryMessages.deleteConfirm, { danger: true, okLabel: AppUI.isEnglish() ? 'Delete' : 'நீக்கு' }).then(function(confirmed) {
				if (confirmed) window.location.assign('deleteChart.php?rowid=' + encodeURIComponent(rowId) + '&charttype=j');
			});
		}

		function exportJamaCharts() {
			window.location.assign('exportChartData.php?charttype=j&phone=' + encodeURIComponent(jamaHistoryMessages.phone));
		}

		document.addEventListener('DOMContentLoaded', function() {
			var cards = Array.prototype.slice.call(document.querySelectorAll('.birth-chart-card'));
			var search = document.getElementById('name-filter');
			var noResults = document.getElementById('noChartResults');

			Array.prototype.forEach.call(document.querySelectorAll('[data-open-jama-chart]'), function(button) {
				button.addEventListener('click', function() {
					openJamaChart(button.closest('.birth-chart-card').getAttribute('data-jama-chart-row'));
				});
			});
			Array.prototype.forEach.call(document.querySelectorAll('[data-delete-jama-chart]'), function(button) {
				button.addEventListener('click', function() {
					deleteJamaChart(button.closest('.birth-chart-card').getAttribute('data-jama-chart-row'));
				});
			});

			if (!search || !noResults) return;
			search.addEventListener('input', function() {
				var query = search.value.trim().toLocaleLowerCase();
				var visibleCount = 0;
				cards.forEach(function(card) {
					var matches = (card.getAttribute('data-search') || '').toLocaleLowerCase().indexOf(query) !== -1;
					card.hidden = !matches;
					if (matches) visibleCount++;
				});
				noResults.hidden = visibleCount !== 0;
			});
		});
	</script>
<script src="js/pdf-loader.js?v=5"></script>
</head>
<body class="module-landing module-history module-jama-history">
<div id="loader" class="center" hidden></div>
<div class="column-menu">
	<?php displayUserInfo($_SESSION["userinfo"]); ?>
</div>
<main class="column-body">
	<form id="hiddenViewJamaChart" action="Jamakol_Chart.php" method="post" hidden>
		<input type="hidden" id="jamaPlace" name="place">
		<input type="hidden" id="jamaQuestion" name="question">
		<input type="hidden" id="jamaAnalysis" name="analysis">
		<input type="hidden" id="jamaDate" name="in_date">
		<input type="hidden" id="jamaTime" name="in_time">
		<input type="hidden" id="jamaLanguage" name="lang">
		<input type="hidden" id="jamaDegree" name="in_degree" value="1">
		<input type="hidden" id="jamaRowId" name="rowid">
	</form>

	<section class="birth-history-page" aria-labelledby="jamaHistoryTitle">
		<header class="birth-history-heading">
			<div class="birth-history-heading-copy">
				<h1 id="jamaHistoryTitle"><?php echo $escape($title); ?></h1>
				<p><?php echo $escape($subtitle); ?></p>
			</div>
			<div class="birth-history-heading-actions">
				<a class="birth-history-button birth-history-button-primary" href="Jamakol_input.php">
					<i class="fa fa-plus" aria-hidden="true"></i><span><?php echo $escape($newChartLabel); ?></span>
				</a>
				<?php if ($totalRecords > 0) { ?>
					<button class="birth-history-button birth-history-button-secondary" type="button" onclick="exportJamaCharts()">
						<i class="fa fa-download" aria-hidden="true"></i><span><?php echo $escape($downloadLabel); ?></span>
					</button>
				<?php } ?>
			</div>
		</header>

		<?php if ($totalRecords > 0 && isset($chartInfo["rowid"])) { ?>
			<div class="birth-history-toolbar">
				<label class="birth-history-search" for="name-filter">
					<span><?php echo $escape($searchLabel); ?></span>
					<input id="name-filter" type="search" placeholder="<?php echo $escape($searchPlaceholder); ?>" autocomplete="off">
				</label>
				<p class="birth-history-count"><strong><?php echo (int)$totalRecords; ?></strong> <span><?php echo $escape($countLabel); ?></span></p>
			</div>

			<div class="birth-chart-list" id="chart_table">
				<?php for ($index = 0; $index < count($chartInfo["rowid"]); $index++) {
					$rowId = (int)$chartInfo["rowid"][$index];
					$question = (string)$chartInfo["question"][$index];
					$analysis = (string)$chartInfo["analysis"][$index];
					$place = (string)$chartInfo["place"][$index];
					$placeParts = explode("|", $place);
					$city = trim($placeParts[0]);
					$date = (string)$chartInfo["birth_date"][$index];
					$time = (string)$chartInfo["birth_time"][$index];
					$displayQuestion = trim($question) !== "" ? $question : ($isEnglish ? "Untitled question" : "பெயரிடப்படாத கேள்வி");
					$searchText = implode(" ", array($displayQuestion, $analysis, $city, $date, $time));
				?>
					<article class="birth-chart-card"
						data-jama-chart-row="<?php echo $rowId; ?>"
						data-question="<?php echo $escape($question); ?>"
						data-analysis="<?php echo $escape($analysis); ?>"
						data-place="<?php echo $escape($place); ?>"
						data-date="<?php echo $escape($date); ?>"
						data-time="<?php echo $escape($time); ?>"
						data-search="<?php echo $escape($searchText); ?>">
						<div class="birth-chart-identity">
							<div>
								<h2><?php echo $escape($displayQuestion); ?></h2>
								<p><?php echo $isEnglish ? "Jamakol chart" : "ஜாமக்கோள் ஜாதகம்"; ?> #<?php echo $rowId; ?></p>
							</div>
						</div>
						<dl class="birth-chart-details jama-chart-details">
							<div><dt><?php echo $escape($analysisLabel); ?></dt><dd><?php echo $escape($analysis !== "" ? $analysis : "-"); ?></dd></div>
							<div><dt><?php echo $escape($placeLabel); ?></dt><dd><?php echo $escape($city !== "" ? $city : "-"); ?></dd></div>
							<div><dt><?php echo $escape($dateLabel); ?></dt><dd><?php echo $escape($date !== "" ? $date : "-"); ?></dd></div>
							<div><dt><?php echo $escape($timeLabel); ?></dt><dd><?php echo $escape($time !== "" ? $time : "-"); ?></dd></div>
						</dl>
						<div class="birth-chart-actions">
							<button class="birth-history-button birth-history-button-primary" type="button" data-open-jama-chart>
								<i class="fa fa-eye" aria-hidden="true"></i><span><?php echo $escape($openLabel); ?></span>
							</button>
							<button class="birth-history-button birth-history-button-delete" type="button" data-delete-jama-chart
								aria-label="<?php echo $escape($deleteLabel . ": " . $displayQuestion); ?>" title="<?php echo $escape($deleteLabel); ?>">
								<i class="fa fa-trash" aria-hidden="true"></i>
							</button>
						</div>
					</article>
				<?php } ?>
			</div>
			<p class="birth-history-no-results" id="noChartResults" hidden><?php echo $escape($noResultsLabel); ?></p>

			<?php if ($totalPages > 1) { ?>
				<nav class="birth-history-pagination" aria-label="<?php echo $escape($isEnglish ? "Chart pages" : "ஜாதகப் பக்கங்கள்"); ?>">
					<?php if ($page > 1) { ?>
						<a class="birth-history-page-button" href="?page=<?php echo $page - 1; ?>"><?php echo $escape($previousLabel); ?></a>
					<?php } else { ?>
						<button class="birth-history-page-button" type="button" disabled><?php echo $escape($previousLabel); ?></button>
					<?php } ?>
					<span><?php echo $isEnglish ? "Page" : "பக்கம்"; ?> <?php echo (int)$page; ?> / <?php echo (int)$totalPages; ?></span>
					<?php if ($page < $totalPages) { ?>
						<a class="birth-history-page-button" href="?page=<?php echo $page + 1; ?>"><?php echo $escape($nextLabel); ?></a>
					<?php } else { ?>
						<button class="birth-history-page-button" type="button" disabled><?php echo $escape($nextLabel); ?></button>
					<?php } ?>
				</nav>
			<?php } ?>
		<?php } else { ?>
			<div class="birth-history-empty">
				<span class="birth-history-empty-icon" aria-hidden="true"><i class="fa fa-book"></i></span>
				<h2><?php echo $escape($emptyTitle); ?></h2>
				<p><?php echo $escape($emptyDescription); ?></p>
				<a class="birth-history-button birth-history-button-primary" href="Jamakol_input.php">
					<i class="fa fa-plus" aria-hidden="true"></i><span><?php echo $escape($newChartLabel); ?></span>
				</a>
			</div>
		<?php } ?>
	</section>
</main>
</body>
</html>
