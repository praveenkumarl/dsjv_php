<?php
require_once __DIR__ . '/../birthchart_pdf_components.php';

$cases = array(
	array(0.1, "0°06'"),
	array(0.933333, "0°56'"),
	array(210.933333, "210°56'"),
	array(29.999, "30°00'"),
	array(null, '')
);

foreach ($cases as $case) {
	$actual = birthChartPdfFormatDegreesMinutes($case[0]);
	if ($actual !== $case[1]) {
		throw new RuntimeException('Expected ' . $case[1] . ', got ' . $actual);
	}
}

$detailCell = birthChartPdfDetailCell('Label', 'Value');
if (strpos($detailCell, 'class="bc-detail"') === false
	|| strpos($detailCell, 'class="bc-label"') === false
	|| strpos($detailCell, 'class="bc-value"') === false) {
	throw new RuntimeException('Birth detail cells should use the Birth Chart report styles.');
}

$degreeCell = birthChartPdfDegreeCell(210.933333, 0.933333);
if (strpos($degreeCell, '210°56&#039;') === false || strpos($degreeCell, '(0°56&#039;)') === false) {
	throw new RuntimeException('The longitude cell should show both full and in-sign degrees.');
}

if (birthChartPdfPlainText('Mula <BR> 4th House') !== 'Mula · 4th House') {
	throw new RuntimeException('Line breaks should keep adjacent birth details separated.');
}
if (birthChartPdfPlainText('First line\\nSecond line') !== 'First line Second line') {
	throw new RuntimeException('The mantra should render as one line instead of showing a literal slash-n.');
}
if (birthChartPdfPlainText('Sun(Uttara Phalguni)') !== 'Sun (Uttara Phalguni)') {
	throw new RuntimeException('Birth detail labels should include spacing before parenthetical values.');
}
if (birthChartPdfDasaBalance('சந்திர தசை<BR>6 வருடம்<BR>3 மாதம்<BR>23 நாள்', 2)
	!== 'Moon தசை<BR>6 வருடம்<BR>3 மாதம்<BR>23 நாள்') {
	throw new RuntimeException('English birth Dasa details should translate the full planet name safely.');
}
if (birthChartPdfPlainText('Moon Dasa<BR>6 Year(s)<BR>3 Month(s)<BR>23 Day(s)')
	!== 'Moon Dasa · 6 Year(s) · 3 Month(s) · 23 Day(s)') {
	throw new RuntimeException('Birth Dasa values should have visible spacing between duration parts.');
}

$chart = birthChartPdfRenderChart(
	'ராசி',
	array(7 => 'லக்'),
	array('லக்' => array('', '', 210.933333, 0.933333)),
	7,
	true
);
if (strpos($chart, 'லக்-0°56&#039;') === false) {
	throw new RuntimeException('The chart should show zero-padded local degrees.');
}
$chartSvg = birthChartPdfRenderChartSvg('ராசி', array(7 => 'லக்', 8 => 'சூரி'), array(), 7, true);
if (strpos($chartSvg, '<svg xmlns="http://www.w3.org/2000/svg" class="bc-chart-svg"') !== 0) {
	throw new RuntimeException('The reusable chart renderer should return a standalone SVG.');
}
if (strpos($chartSvg, 'fill="rgba(10,157,176,0.12)"') === false
	|| strpos($chartSvg, 'fill="rgba(255,255,255,0.55)"') === false
	|| strpos($chartSvg, 'fill="#8a5a10"') === false
	|| strpos($chartSvg, 'fill="#e06a00"') === false) {
	throw new RuntimeException('The chart should retain fallback colors when PDF rendering omits stylesheet rules.');
}
if (strpos($chart, '>D1</text>') !== false
	|| strpos($chart, 'dominant-baseline="central"') === false
	|| strpos($chart, 'width="384" height="384"') === false) {
	throw new RuntimeException('The chart title should be centered without a division label and render with explicit SVG dimensions.');
}

echo "Birth Chart PDF degree formatting tests passed.\n";
