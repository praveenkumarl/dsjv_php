<?php
include 'lib.php';
require_once __DIR__ . '/includes/business_page.php';

$store = biz_db();
$kind = ($_GET['report'] ?? '') === 'renewal' ? 'renewal' : 'new';
$year = (int)($_GET['year'] ?? date('Y'));
if ($year < 2020 || $year > 2100) $year = (int)date('Y');
$fileName = ($kind === 'new' ? 'Subscriptions' : 'Renewals') . "-$year";

if (($_GET['download'] ?? '') === 'xlsx' && biz_ready($store)) {
	require_once __DIR__ . '/includes/xlsx_writer.php';
	$file = xlsx_build(biz_report($store, $kind, $year));
	logActivity($store, biz_actor_phone(), "Report|$fileName");
	// drop what lib.php has already printed, or the file would be damaged
	while (ob_get_level()) ob_end_clean();
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header("Content-Disposition: attachment; filename=\"$fileName.xlsx\"");
	header('Content-Length: ' . strlen($file));
	header('Cache-Control: no-store');
	echo $file;
	exit;
}

biz_page_start('Reports', 'reports');
echo '<form method="get" class="biz-fields biz-filter"><label>Report<select name="report"><option value="new"' . ($kind === 'new' ? ' selected' : '') . '>Subscriptions (yearly)</option><option value="renewal"' . ($kind === 'renewal' ? ' selected' : '') . '>Renewals (yearly)</option></select></label>';
echo '<label>Year<select name="year">';
for ($y = (int)date('Y') + 1; $y >= 2024; $y--) echo '<option' . ($y === $year ? ' selected' : '') . ">$y</option>";
echo '</select></label><button type="submit" class="biz-primary">Show</button></form>';
echo '<p class="biz-actions"><a class="biz-primary" href="?report=' . $kind . "&amp;year=$year&amp;download=xlsx\"><i class=\"fa fa-file-excel-o\" aria-hidden=\"true\"></i> Excel</a>"
	. '<button type="button" class="biz-primary" id="pdfButton"><i class="fa fa-file-pdf-o" aria-hidden="true"></i> PDF</button></p>';

echo '<div id="report"><h2 class="biz-report-title">' . h(($kind === 'new' ? 'Subscription' : 'Renewal') . " report $year") . '</h2>';
foreach (biz_report($store, $kind, $year) as $sheet) {
	echo '<h3>' . h($sheet['name']) . '</h3>';
	if (!$sheet['rows']) { echo '<p class="biz-hint">No entries.</p>'; continue; }
	echo '<div class="biz-scroll"><table class="biz-table biz-report' . (count($sheet['columns']) > 10 ? ' is-wide' : '') . '"><thead><tr>';
	foreach ($sheet['columns'] as $column) echo '<th>' . h($column) . '</th>';
	echo '</tr></thead><tbody>';
	foreach ($sheet['rows'] as $row) {
		echo '<tr>';
		// money, and the counts that are totalled below, line up on the right
		foreach ($row as $i => $value) echo is_float($value) || in_array($i, $sheet['sum'], true) ? '<td class="num">' . number_format($value) . '</td>' : '<td>' . h($value) . '</td>';
		echo '</tr>';
	}
	echo '<tr class="biz-total">';
	foreach (array_keys($sheet['columns']) as $i) {
		echo in_array($i, $sheet['sum'], true) ? '<td class="num">' . number_format(array_sum(array_column($sheet['rows'], $i))) . '</td>' : '<td>' . ($i === 0 ? 'TOTAL' : '') . '</td>';
	}
	echo '</tr></tbody></table></div>';
}
echo '</div>';
?>
<script src="html2pdf.bundle.min.js"></script>
<script src="js/pdf-loader.js?v=5"></script>
<script>
var pdfBrandLine = 'தர்ம சாஸ்தா ஜோதிட வித்யாலயா & PNK Astro Labs';
var pdfPreparedOn = <?php echo json_encode('Prepared on ' . date('d-m-Y')); ?>;
// The PDF is laid out on pages of its own, so no row is ever cut in two and headings repeat.
function reportPages() {
	var report = document.getElementById('report'), host = document.createElement('div'), pages = [], page;
	host.className = 'pdf-host';
	document.body.appendChild(host);
	function make(tag, text, parent, className) {
		var node = document.createElement(tag);
		if (text) node.textContent = text;
		if (className) node.className = className;
		if (parent) parent.appendChild(node);
		return node;
	}
	function newPage() {
		page = make('div', '', host, 'pdf-page');
		var head = make('div', '', page, 'pdf-head');
		make('div', 'DSJV Financial report', head, 'pdf-title');
		make('div', report.querySelector('.biz-report-title').textContent, head, 'pdf-subtitle');
		page.body = make('div', '', page);
		pages.push(page);
	}
	function full() { return page.body.offsetTop + page.body.offsetHeight > page.clientHeight - 26; }
	newPage();
	report.querySelectorAll('h3').forEach(function (heading) {
		var next = heading.nextElementSibling, source = next.querySelector('table');
		if (!source) {
			make('h3', heading.textContent, page.body);
			make('p', next.textContent, page.body);
			if (full()) { page.body.lastChild.remove(); page.body.lastChild.remove(); newPage(); make('h3', heading.textContent, page.body); make('p', next.textContent, page.body); }
			return;
		}
		var head = source.tHead.rows[0], rows = Array.prototype.slice.call(source.tBodies[0].rows);
		// leave out columns that are empty all the way down
		var keep = Array.prototype.map.call(head.cells, function (cell, i) {
			return rows.some(function (row) { return row.cells[i].textContent !== ''; });
		});
		function copy(row, target) {
			var line = make('tr', '', target, row.className);
			Array.prototype.forEach.call(row.cells, function (cell, i) {
				if (keep[i]) make(cell.tagName.toLowerCase(), cell.textContent, line, cell.className);
			});
			return line;
		}
		var body;
		function start(title) {
			make('h3', title, page.body);
			var table = make('table', '', page.body, keep.filter(Boolean).length > 10 ? 'is-wide' : '');
			copy(head, make('thead', '', table));
			body = make('tbody', '', table);
		}
		start(heading.textContent);
		// a short table, such as one month, stays together on one page
		if (rows.length <= 30) {
			rows.forEach(function (row) { copy(row, body); });
			if (full()) {
				var table = body.parentNode, title = table.previousSibling;
				newPage();
				page.body.append(title, table);
			}
			return;
		}
		rows.forEach(function (row) {
			var line = copy(row, body);
			if (!full()) return;
			line.remove();
			var continued = body.rows.length > 0;
			if (!continued) { body.parentNode.previousSibling.remove(); body.parentNode.remove(); }
			newPage();
			start(heading.textContent + (continued ? ' (continued)' : ''));
			copy(row, body);
		});
	});
	pages.forEach(function (one, i) {
		var foot = make('div', '', one, 'pdf-foot');
		make('span', pdfBrandLine, foot);
		make('span', pdfPreparedOn + '  •  Page ' + (i + 1) + ' of ' + pages.length, foot);
	});
	return { host: host, pages: pages };
}
function reportPdf() {
	var built = reportPages(), options = {
		margin: 8, filename: <?php echo json_encode("$fileName.pdf"); ?>,
		image: { type: 'jpeg', quality: 0.95 }, html2canvas: { scale: 2, backgroundColor: '#ffffff', scrollX: 0, scrollY: 0 },
		jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' }, pagebreak: { mode: [] }
	};
	var work = html2pdf().set(options).from(built.pages[0]).toPdf();
	built.pages.slice(1).forEach(function (page) {
		work = work.get('pdf').then(function (pdf) { pdf.addPage(); }).from(page).toContainer().toCanvas().toPdf();
	});
	return { worker: work, built: built };
}
document.getElementById('pdfButton').addEventListener('click', function () {
	var button = this;
	button.disabled = true;
	PdfLoader.show();
	var made;
	// give the loader a moment to appear before the pages are laid out
	setTimeout(function () {
		try {
			made = reportPdf();
			made.worker.save().then(done, failed);
		} catch (error) {
			failed(error);
		}
	}, 100);
	function done() {
		if (made) made.built.host.remove();
		PdfLoader.hide();
		button.disabled = false;
	}
	function failed(error) {
		console.error(error);
		done();
		alert('The PDF could not be made. Please try again.');
	}
});
</script>
<?php
biz_page_end();
