<?php
// Guards against outside values being written straight into SQL text.
// Reads source files only; the optional escaping check connects but runs no query.
require_once __DIR__ . '/../includes/sql_safe.php';

function check($condition, $message)
{
	if (!$condition) {
		fwrite(STDERR, "FAIL: $message\n");
		exit(1);
	}
}

// Variables that may appear inside SQL text because the code itself produces them.
const SAFE_IN_SQL = array(
	'*' => array('$limitStart', '$limitCount', '$offset', '$recordsPerPage', '$records_per_page', '$validity_days'),
	'api_graha_karaka.php' => array('$where'), // built from fixed text with ? placeholders
	// computed from the ephemeris, never taken from the request
	'Jamakol_Chart.php' => array('$sun_house', '$sun_degree'),
	'pmr_Jamakol_Chart.php' => array('$sun_house', '$sun_degree'),
	'userInfo.php' => array('$select', '$term'), // fixed text, and an escaped value
);

// Returns the variables interpolated into, or joined onto, strings that hold SQL.
function raw_sql_variables($source)
{
	$sql = '/\bSELECT\s[\s\S]*?\bFROM\b|\bINSERT\s[\s\S]*?\bINTO\b|\bUPDATE\s+[`\w]+\s+SET\b|\bDELETE\s+FROM\b|\bWHERE\s+[`\w.]+\s*(=|<|>|LIKE\b|IN\b)|\bcall\s+\w+\(|getMaxBirthRowId/i';
	$found = array();
	$text = '';
	$vars = array();
	$inString = false;
	$chain = false;
	$joined = false;
	foreach (token_get_all($source) as $token) {
		$id = is_array($token) ? $token[0] : null;
		$value = is_array($token) ? $token[1] : $token;
		if ($value === '"' || $id === T_START_HEREDOC || $id === T_END_HEREDOC) {
			if ($inString) {
				if (preg_match($sql, $text)) $found = array_merge($found, $vars);
			}
			$inString = !$inString;
			$text = '';
			$vars = array();
		} elseif ($inString) {
			if ($id === T_VARIABLE) $vars[] = $value;
			else $text .= $value;
		} elseif ($id === T_CONSTANT_ENCAPSED_STRING) {
			// a plain string holding SQL starts a chain of joined values to watch
			if (preg_match($sql, $value)) $chain = true;
			$joined = false;
		} elseif ($value === '.') {
			$joined = true;
		} elseif ($chain && $joined && $id === T_VARIABLE) {
			$found[] = $value;
			$joined = false;
		} elseif ($id !== T_WHITESPACE) {
			$chain = false;
			$joined = false;
		}
	}
	return $found;
}

check(raw_sql_variables('<?php $q = "DELETE FROM user where phone=\'$phone\'";') === array('$phone'), 'scanner misses interpolation');
check(raw_sql_variables('<?php $q = "SELECT a FROM t WHERE p="."\'".$place."\'";') === array('$place'), 'scanner misses concatenation');
check(raw_sql_variables('<?php $q = "SELECT a FROM t WHERE p=\'" . sql_escape($c, $p) . "\'";') === array(), 'scanner flags escaped values');

$root = dirname(__DIR__);
$skip = '#^(vendor|AI generated|tests|scripts)[\\\\/]#';
$problems = array();
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
	$path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
	if ($file->getExtension() !== 'php' || preg_match($skip, $path) || strpos($path, '.claude/') === 0) continue;
	$allowed = array_merge(SAFE_IN_SQL['*'], SAFE_IN_SQL[$path] ?? array());
	// lines that are escaped just before the query
	if ($path === 'athenticate.php') $allowed[] = '$phone';
	if ($path === 'athenticate_mobile.php') $allowed[] = '$key';
	if ($path === 'set_user_lang.php') array_push($allowed, '$lang_safe', '$phone_safe');
	if ($path === 'app_home_widget.php') $allowed[] = '$safeKey';
	if ($path === 'lib.php') array_push($allowed, '$safePhone', '$safeKey');
	if ($path === 'db.php') array_push($allowed, '$phone', '$activity');
	$source = file_get_contents($file->getPathname());
	$exempt = array();
	// getUserInfo_web and getUserInfo_mobile are being fixed separately: only they may use these two
	if ($path === 'lib.php') {
		$pattern = '/^function getUserInfo_(web|mobile)\b.*?^}/ms';
		preg_match_all($pattern, $source, $lookups);
		$source = preg_replace($pattern, '', $source);
		$exempt = array_diff(raw_sql_variables('<?php ' . implode("\n", $lookups[0])), $allowed, array('$phone', '$key'));
	}
	$raw = array_merge($exempt, array_diff(raw_sql_variables($source), $allowed));
	if ($raw) $problems[] = "$path: " . implode(', ', array_unique($raw));
}
check(!$problems, "raw variables in SQL:\n  " . implode("\n  ", $problems));

foreach (array('5' => '5', ' 12 ' => '12', '+919445321790' => '+919445321790', '-3.5' => '-3.5', '1 OR 1=1' => 'NULL',
	'rowid' => 'NULL', '' => 'NULL', '0x1A' => 'NULL', "5\n;" => 'NULL', '1e3' => 'NULL') as $in => $out) {
	check(sql_number((string)$in) === $out, 'sql_number(' . json_encode((string)$in) . ')');
}
check(sql_number(null) === 'NULL' && sql_number(array('1')) === 'NULL', 'sql_number non-text');

// escaping needs a live connection for its character set; skip where there is none
$config = $root . '/db_config.php';
if (is_file($config)) {
	include $config;
	mysqli_report(MYSQLI_REPORT_OFF);
	$link = @mysqli_connect($servername, $username, $password, $db);
}
if (!empty($link)) {
	check(sql_escape($link, "x' OR '1'='1") === "x\\' OR \\'1\\'=\\'1", 'quotes escaped');
	check(sql_escape($link, array('a')) === '' && sql_escape($link, null) === '', 'non-text becomes empty');
	mysqli_close($link);
} else {
	echo "note: no database, escaping check skipped\n";
}

echo "sql-injection tests passed\n";
