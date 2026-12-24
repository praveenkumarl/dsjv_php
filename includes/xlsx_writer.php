<?php
/*
 * A small .xlsx writer for the reports: several sheets, a styled and frozen header,
 * filters and a totals row with real SUM formulas. It builds the zip itself, because
 * PHP's zip extension is not enabled everywhere. Text is written as inline strings,
 * so a name starting with "=" stays text and is never run as a formula.
 */

function xlsx_column($index)
{
	$name = '';
	for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) $name = chr(65 + ($n - 1) % 26) . $name;
	return $name;
}

function xlsx_text($value)
{
	return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string)$value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

// styles: 0 plain, 1 header, 2 number, 3 total label, 4 total number
function xlsx_cell($ref, $value, $style)
{
	if (is_int($value) || is_float($value)) return "<c r=\"$ref\" s=\"$style\"><v>$value</v></c>";
	return "<c r=\"$ref\" s=\"$style\" t=\"inlineStr\"><is><t xml:space=\"preserve\">" . xlsx_text($value) . '</t></is></c>';
}

function xlsx_sheet(array $sheet)
{
	$columns = $sheet['columns'];
	$last = xlsx_column(count($columns) - 1);
	$widths = array();
	foreach (array_merge(array($columns), $sheet['rows']) as $row) {
		foreach (array_values($row) as $i => $value) $widths[$i] = max($widths[$i] ?? 8, min(36, mb_strlen((string)$value) + 3));
	}
	$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
		. '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
	foreach ($widths as $i => $width) $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . "\" width=\"$width\" customWidth=\"1\"/>";
	$xml .= '</cols><sheetData><row r="1">';
	foreach ($columns as $i => $title) $xml .= xlsx_cell(xlsx_column($i) . '1', $title, 1);
	$xml .= '</row>';
	$number = 1;
	foreach ($sheet['rows'] as $row) {
		$number++;
		$xml .= "<row r=\"$number\">";
		foreach (array_values($row) as $i => $value) $xml .= xlsx_cell(xlsx_column($i) . $number, $value, is_float($value) ? 2 : 0);
		$xml .= '</row>';
	}
	$end = $number;
	if ($sheet['rows'] && !empty($sheet['sum'])) {
		$number++;
		$xml .= "<row r=\"$number\">" . xlsx_cell("A$number", 'TOTAL', 3);
		foreach ($sheet['sum'] as $i) {
			$column = xlsx_column($i);
			$total = array_sum(array_column($sheet['rows'], $i));
			$xml .= "<c r=\"$column$number\" s=\"4\"><f>SUM({$column}2:$column$end)</f><v>$total</v></c>";
		}
		$xml .= '</row>';
	}
	return $xml . "</sheetData><autoFilter ref=\"A1:$last$end\"/><pageSetup orientation=\"landscape\" paperSize=\"9\" fitToHeight=\"0\"/></worksheet>";
}

function xlsx_zip(array $files)
{
	$body = $directory = '';
	foreach ($files as $name => $data) {
		$packed = gzdeflate($data);
		$info = pack('vvvVVVVv', 20, 0, 8, 0x5A210000, crc32($data), strlen($packed), strlen($data), strlen($name)) . pack('v', 0);
		$directory .= "PK\x01\x02" . pack('v', 20) . $info . pack('vvvVV', 0, 0, 0, 0, strlen($body)) . $name;
		$body .= "PK\x03\x04" . $info . $name . $packed;
	}
	return $body . $directory . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($directory), strlen($body), 0);
}

function xlsx_build(array $sheets)
{
	$head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
	$main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
	$relation = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
	$type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
	$overrides = $list = $rels = '';
	$files = array();
	foreach (array_values($sheets) as $i => $sheet) {
		$n = $i + 1;
		$files["xl/worksheets/sheet$n.xml"] = xlsx_sheet($sheet);
		$overrides .= "<Override PartName=\"/xl/worksheets/sheet$n.xml\" ContentType=\"$type.worksheet+xml\"/>";
		$list .= '<sheet name="' . xlsx_text(mb_substr(preg_replace('#[\\\\/?*\[\]:]#', ' ', $sheet['name']), 0, 31)) . "\" sheetId=\"$n\" r:id=\"rId$n\"/>";
		$rels .= "<Relationship Id=\"rId$n\" Type=\"$relation/worksheet\" Target=\"worksheets/sheet$n.xml\"/>";
	}
	$styleId = count($sheets) + 1;
	$border = '<border><left style="thin"><color rgb="FFBFC8D6"/></left><right style="thin"><color rgb="FFBFC8D6"/></right>'
		. '<top style="thin"><color rgb="FFBFC8D6"/></top><bottom style="thin"><color rgb="FFBFC8D6"/></bottom><diagonal/></border>';
	$xf = function ($font, $fill, $format) { return "<xf numFmtId=\"$format\" fontId=\"$font\" fillId=\"$fill\" borderId=\"1\" xfId=\"0\" applyNumberFormat=\"1\" applyFont=\"1\" applyFill=\"1\" applyBorder=\"1\"/>"; };
	$files['xl/styles.xml'] = $head . "<styleSheet xmlns=\"$main\">"
		. '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
		. '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
		. '<fill><patternFill patternType="solid"><fgColor rgb="FF5B2245"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFBEFD5"/></patternFill></fill></fills>'
		. "<borders count=\"2\"><border/>$border</borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs>"
		. '<cellXfs count="5">' . $xf(0, 0, 0) . $xf(1, 2, 0) . $xf(0, 0, 3) . $xf(2, 3, 0) . $xf(2, 3, 3) . '</cellXfs></styleSheet>';
	$files['[Content_Types].xml'] = $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
		. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
		. "<Override PartName=\"/xl/workbook.xml\" ContentType=\"$type.sheet.main+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"$type.styles+xml\"/>$overrides</Types>";
	$files['_rels/.rels'] = $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. "<Relationship Id=\"rId1\" Type=\"$relation/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>";
	$files['xl/workbook.xml'] = $head . "<workbook xmlns=\"$main\" xmlns:r=\"$relation\"><sheets>$list</sheets></workbook>";
	$files['xl/_rels/workbook.xml.rels'] = $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. "$rels<Relationship Id=\"rId$styleId\" Type=\"$relation/styles\" Target=\"styles.xml\"/></Relationships>";
	return xlsx_zip($files);
}
