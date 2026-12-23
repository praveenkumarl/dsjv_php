<?php
session_start();
include_once "lib.php";

$conn = "";
$phone = isset($_SESSION["phone"]) ? $_SESSION["phone"] : 1;
$chartInfo = array();
$totalRecords = 0;

function getChartDetails()
{
	global $conn, $chartInfo, $phone, $totalRecords;

	$conn = dbConnect($conn);
	if ($phone == 0) {
		dbDisconnect($conn);
		return;
	}

	try {
		$sql = "SELECT rowid, phone, g_name, g_place, g_birth_date, g_birth_time,
				b_name, b_place, b_birth_date, b_birth_time, mark
				FROM matching_chart
				WHERE phone='$phone'
				ORDER BY rowid DESC";

		if ($result = mysqli_query($conn, $sql)) {
			$totalRecords = mysqli_num_rows($result);
			$index = 0;
			while ($row = $result->fetch_assoc()) {
				$chartInfo["rowid"][$index] = (int)$row["rowid"];
				$chartInfo["phone"][$index] = $row["phone"];
				$chartInfo["g_name"][$index] = $row["g_name"];
				$chartInfo["g_place"][$index] = $row["g_place"];
				$chartInfo["g_birth_date"][$index] = $row["g_birth_date"];
				$chartInfo["g_birth_time"][$index] = $row["g_birth_time"];
				$chartInfo["b_name"][$index] = $row["b_name"];
				$chartInfo["b_place"][$index] = $row["b_place"];
				$chartInfo["b_birth_date"][$index] = $row["b_birth_date"];
				$chartInfo["b_birth_time"][$index] = $row["b_birth_time"];
				$chartInfo["mark"][$index] = $row["mark"];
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
getChartDetails();

$escape = function($value) {
	return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
$title = $isEnglish ? "Saved matches" : "சேமித்த பொருத்தங்கள்";
$subtitle = $isEnglish
	? "Choose a saved match to reopen its details."
	: "விவரங்களை மீண்டும் திறக்க சேமித்த பொருத்தத்தைத் தேர்ந்தெடுக்கவும்.";
$newChartLabel = $isEnglish ? "New match" : "புதிய பொருத்தம்";
$downloadLabel = $isEnglish ? "Download list" : "பட்டியலைப் பதிவிறக்கு";
$searchLabel = $isEnglish ? "Search names, places, or score" : "பெயர், இடம் அல்லது மதிப்பெண்ணைத் தேடுங்கள்";
$searchPlaceholder = $isEnglish ? "Type a name, place, or score" : "பெயர், இடம் அல்லது மதிப்பெண்ணை உள்ளிடவும்";
$openLabel = $isEnglish ? "Open match" : "பொருத்தத்தைத் திற";
$deleteLabel = $isEnglish ? "Delete match" : "பொருத்தத்தை நீக்கு";
$emptyTitle = $isEnglish ? "No saved matches yet" : "சேமித்த பொருத்தங்கள் எதுவும் இல்லை";
$emptyDescription = $isEnglish
	? "Create a match to see it here."
	: "புதிய பொருத்தத்தை உருவாக்கினால் அது இங்கே தோன்றும்.";
$countLabel = $isEnglish ? "matches" : "பொருத்தங்கள்";
$womanLabel = $isEnglish ? "Bride" : "பெண்";
$manLabel = $isEnglish ? "Groom" : "ஆண்";
$placeLabel = $isEnglish ? "Place" : "இடம்";
$birthLabel = $isEnglish ? "Birth" : "பிறப்பு";
$scoreLabel = $isEnglish ? "Score" : "மதிப்பெண்";
$previousLabel = $isEnglish ? "Previous" : "முந்தைய";
$nextLabel = $isEnglish ? "Next" : "அடுத்து";
$noResultsLabel = $isEnglish ? "No matches found for your search." : "இந்தத் தேடலுக்கு பொருத்தங்கள் இல்லை.";
$deleteConfirm = $isEnglish ? "Delete this match?" : "இந்தப் பொருத்தத்தை நீக்கவா?";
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
		var matchingHistoryMessages = {
			deleteConfirm: <?php echo json_encode($deleteConfirm, JSON_UNESCAPED_UNICODE); ?>,
			language: <?php echo json_encode($languageValue); ?>,
			phone: <?php echo json_encode((string)$phone); ?>
		};

		function openMatchingChart(rowId) {
			var card = document.querySelector('[data-matching-chart-row="' + rowId + '"]');
			if (!card) return;

			document.getElementById('matchingGirlName').value = card.getAttribute('data-g-name') || '';
			document.getElementById('matchingGirlPlace').value = card.getAttribute('data-g-place') || '';
			document.getElementById('matchingGirlDate').value = card.getAttribute('data-g-date') || '';
			document.getElementById('matchingGirlTime').value = card.getAttribute('data-g-time') || '';
			document.getElementById('matchingBoyName').value = card.getAttribute('data-b-name') || '';
			document.getElementById('matchingBoyPlace').value = card.getAttribute('data-b-place') || '';
			document.getElementById('matchingBoyDate').value = card.getAttribute('data-b-date') || '';
			document.getElementById('matchingBoyTime').value = card.getAttribute('data-b-time') || '';
			document.getElementById('matchingMark').value = card.getAttribute('data-mark') || '';
			document.getElementById('matchingLanguage').value = matchingHistoryMessages.language;
			document.getElementById('matchingRowId').value = rowId;
			document.getElementById('hiddenViewMatchingChart').submit();
			document.getElementById('loader').hidden = false;
		}

		function deleteMatchingChart(rowId) {
			AppUI.confirm(matchingHistoryMessages.deleteConfirm, { danger: true, okLabel: AppUI.isEnglish() ? 'Delete' : 'நீக்கு' }).then(function(confirmed) {
				if (confirmed) window.location.assign('deleteChart.php?rowid=' + encodeURIComponent(rowId) + '&charttype=m');
			});
		}

		function exportMatchingCharts() {
			window.location.assign('exportChartData.php?charttype=m&phone=' + encodeURIComponent(matchingHistoryMessages.phone));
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

			Array.prototype.forEach.call(document.querySelectorAll('[data-open-matching-chart]'), function(button) {
				button.addEventListener('click', function() {
					openMatchingChart(button.closest('.birth-chart-card').getAttribute('data-matching-chart-row'));
				});
			});
			Array.prototype.forEach.call(document.querySelectorAll('[data-delete-matching-chart]'), function(button) {
				button.addEventListener('click', function() {
					deleteMatchingChart(button.closest('.birth-chart-card').getAttribute('data-matching-chart-row'));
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
	</script>
<script src="js/date-display.js?v=1"></script>
<script src="js/pdf-loader.js?v=5"></script>
</head>
<body class="module-landing module-history module-matching-history">
<div id="loader" class="center" hidden></div>
<div class="column-menu">
	<?php displayUserInfo($_SESSION["userinfo"]); ?>
</div>
<main class="column-body">
	<form id="hiddenViewMatchingChart" action="Matching_Chart.php" method="post" hidden>
		<input type="hidden" id="matchingGirlPlace" name="nPlace_girl">
		<input type="hidden" id="matchingBoyPlace" name="nPlace_boy">
		<input type="hidden" id="matchingGirlName" name="nGirlName">
		<input type="hidden" id="matchingBoyName" name="nBoyName">
		<input type="hidden" id="matchingGirlDate" name="in_date_girl">
		<input type="hidden" id="matchingGirlTime" name="in_time_girl">
		<input type="hidden" id="matchingBoyDate" name="in_date_boy">
		<input type="hidden" id="matchingBoyTime" name="in_time_boy">
		<input type="hidden" id="matchingMark" name="mark">
		<input type="hidden" id="matchingLanguage" name="lang">
		<input type="hidden" id="matchingRowId" name="rowid">
	</form>

	<section class="birth-history-page" aria-labelledby="matchingHistoryTitle">
		<header class="birth-history-heading">
			<div class="birth-history-heading-copy">
				<h1 id="matchingHistoryTitle"><?php echo $escape($title); ?></h1>
				<p><?php echo $escape($subtitle); ?></p>
			</div>
			<div class="birth-history-heading-actions">
				<a class="birth-history-button birth-history-button-primary" href="Matching_input.php">
					<i class="fa fa-plus" aria-hidden="true"></i><span><?php echo $escape($newChartLabel); ?></span>
				</a>
				<?php if ($totalRecords > 0) { ?>
					<button class="birth-history-button birth-history-button-secondary" type="button" onclick="exportMatchingCharts()">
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
				<p class="birth-history-count"><strong id="chartCount"><?php echo (int)$totalRecords; ?></strong> <span><?php echo $escape($countLabel); ?></span></p>
			</div>

			<div class="birth-chart-list" id="chart_table">
				<?php for ($index = 0; $index < count($chartInfo["rowid"]); $index++) {
					$rowId = (int)$chartInfo["rowid"][$index];
					$girlName = trim((string)$chartInfo["g_name"][$index]);
					$girlPlace = (string)$chartInfo["g_place"][$index];
					$girlDate = (string)$chartInfo["g_birth_date"][$index];
					$girlTime = (string)$chartInfo["g_birth_time"][$index];
					$boyName = trim((string)$chartInfo["b_name"][$index]);
					$boyPlace = (string)$chartInfo["b_place"][$index];
					$boyDate = (string)$chartInfo["b_birth_date"][$index];
					$boyTime = (string)$chartInfo["b_birth_time"][$index];
					$mark = (string)$chartInfo["mark"][$index];
					$girlPlaceParts = explode("|", $girlPlace);
					$boyPlaceParts = explode("|", $boyPlace);
					$girlCity = trim($girlPlaceParts[0]);
					$boyCity = trim($boyPlaceParts[0]);
					$displayGirlName = $girlName !== "" ? $girlName : ($isEnglish ? "Unnamed bride" : "பெயரிடப்படாத பெண்");
					$displayBoyName = $boyName !== "" ? $boyName : ($isEnglish ? "Unnamed groom" : "பெயரிடப்படாத ஆண்");
					$separator = $isEnglish ? " & " : " மற்றும் ";
					$displayNames = $displayGirlName . $separator . $displayBoyName;
					$searchText = implode(" ", array($displayGirlName, $girlPlace, $girlDate, $girlTime, $displayBoyName, $boyPlace, $boyDate, $boyTime, $mark));
				?>
					<article class="birth-chart-card"
						data-matching-chart-row="<?php echo $rowId; ?>"
						data-g-name="<?php echo $escape($girlName); ?>"
						data-g-place="<?php echo $escape($girlPlace); ?>"
						data-g-date="<?php echo $escape($girlDate); ?>"
						data-g-time="<?php echo $escape($girlTime); ?>"
						data-b-name="<?php echo $escape($boyName); ?>"
						data-b-place="<?php echo $escape($boyPlace); ?>"
						data-b-date="<?php echo $escape($boyDate); ?>"
						data-b-time="<?php echo $escape($boyTime); ?>"
						data-mark="<?php echo $escape($mark); ?>"
						data-search="<?php echo $escape($searchText); ?>">
						<div class="birth-chart-identity">
							<div>
								<h2><?php echo $escape($displayNames); ?></h2>
								<p><?php echo $isEnglish ? "Match" : "பொருத்தம்"; ?> #<?php echo $rowId; ?></p>
							</div>
							<span class="birth-chart-sex" aria-label="<?php echo $escape($scoreLabel); ?>">
								<?php echo $escape($scoreLabel); ?>: <?php echo $escape($mark !== "" ? $mark : "-"); ?>
							</span>
						</div>
						<dl class="birth-chart-details matching-chart-details">
							<div>
								<dt><?php echo $escape($womanLabel); ?></dt>
								<dd><?php echo $escape($girlCity !== "" ? $girlCity : "-"); ?><br><?php echo $escape($birthLabel); ?>: <?php echo $escape(trim($girlDate . " " . $girlTime) !== "" ? trim($girlDate . " " . $girlTime) : "-"); ?></dd>
							</div>
							<div>
								<dt><?php echo $escape($manLabel); ?></dt>
								<dd><?php echo $escape($boyCity !== "" ? $boyCity : "-"); ?><br><?php echo $escape($birthLabel); ?>: <?php echo $escape(trim($boyDate . " " . $boyTime) !== "" ? trim($boyDate . " " . $boyTime) : "-"); ?></dd>
							</div>
						</dl>
						<div class="birth-chart-actions">
							<button class="birth-history-button birth-history-button-primary" type="button" data-open-matching-chart>
								<i class="fa fa-eye" aria-hidden="true"></i><span><?php echo $escape($openLabel); ?></span>
							</button>
							<button class="birth-history-button birth-history-button-delete" type="button" data-delete-matching-chart
								aria-label="<?php echo $escape($deleteLabel . ": " . $displayNames); ?>" title="<?php echo $escape($deleteLabel); ?>">
								<i class="fa fa-trash" aria-hidden="true"></i>
							</button>
						</div>
					</article>
				<?php } ?>
			</div>
			<p class="birth-history-no-results" id="noChartResults" hidden><?php echo $escape($noResultsLabel); ?></p>
			<nav class="birth-history-pagination" id="chartPagination" aria-label="<?php echo $escape($isEnglish ? "Match pages" : "பொருத்தப் பக்கங்கள்"); ?>" hidden>
				<button class="birth-history-page-button" type="button" id="prevButton"><?php echo $escape($previousLabel); ?></button>
				<span id="pageIndicator" aria-live="polite"></span>
				<button class="birth-history-page-button" type="button" id="nextButton"><?php echo $escape($nextLabel); ?></button>
			</nav>
		<?php } else { ?>
			<div class="birth-history-empty">
				<span class="birth-history-empty-icon" aria-hidden="true"><i class="fa fa-book"></i></span>
				<h2><?php echo $escape($emptyTitle); ?></h2>
				<p><?php echo $escape($emptyDescription); ?></p>
				<a class="birth-history-button birth-history-button-primary" href="Matching_input.php">
					<i class="fa fa-plus" aria-hidden="true"></i><span><?php echo $escape($newChartLabel); ?></span>
				</a>
			</div>
		<?php } ?>
	</section>
</main>
</body>
</html>
