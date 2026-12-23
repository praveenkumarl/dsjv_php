<?php
/*
 * Database migrations. Command line only.
 *
 *   php scripts/migrate.php                     report only, changes nothing
 *   php scripts/migrate.php --apply             back up, then run pending files
 *   php scripts/migrate.php --baseline=FILE     mark FILE as already applied, without running it
 *   php scripts/migrate.php --baseline=all      same, for every pending file
 *   --allow-risky                               with --apply: also run files that drop, delete or alter columns
 *
 * Files are migrations/YYYYMMDD_name.sql, run in name order. Sub-folders are ignored.
 */
if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit('Command line only.');
}
mysqli_report(MYSQLI_REPORT_OFF);

function stop($message)
{
	fwrite(STDERR, "STOPPED: $message\n");
	exit(1);
}

$options = getopt('', array('apply', 'allow-risky', 'baseline:'));
foreach (array_slice($argv, 1) as $argument) {
	// a mistyped option must never fall through to doing something
	if (!preg_match('/^--(apply|allow-risky|baseline=.+)$/', $argument)) {
		stop("unknown option $argument");
	}
}
$apply = isset($options['apply']);
$baseline = isset($options['baseline']) ? $options['baseline'] : null;
if ($apply && $baseline !== null) {
	stop('use --apply or --baseline, not both');
}

$root = dirname(__DIR__);
if (!is_file("$root/db_config.php")) {
	stop('db_config.php not found');
}
require "$root/db_config.php";
$link = @new mysqli($servername, $username, $password, $db);
if ($link->connect_errno) {
	stop('cannot connect: ' . $link->connect_error);
}
$link->set_charset('utf8mb4');
echo "Database: $db on $servername\n";

$files = array();
foreach (glob("$root/migrations/*.sql") as $path) {
	if (preg_match('/^\d{8}_[\w.-]+\.sql$/', basename($path))) {
		$files[basename($path)] = $path;
	}
}
ksort($files, SORT_STRING);
$checksum = function ($path) {
	return hash('sha256', str_replace("\r\n", "\n", file_get_contents($path)));
};

$done = array();
$found = $link->query("SHOW TABLES LIKE 'schema_migrations'");
if ($found && $found->num_rows) {
	$rows = $link->query('SELECT filename, checksum FROM schema_migrations') or stop($link->error);
	while ($row = $rows->fetch_assoc()) {
		$done[$row['filename']] = $row['checksum'];
	}
}
foreach ($done as $name => $hash) {
	if (isset($files[$name]) && $checksum($files[$name]) !== $hash) {
		echo "WARNING: $name was edited after it was applied. Add a new file instead.\n";
	}
}

/* statements that can lose data or change existing columns */
$risks = function ($path) {
	$sql = preg_replace(array('~/\*.*?\*/~s', '~^\s*(--|#).*$~m'), ' ', file_get_contents($path));
	$found = array();
	$patterns = array(
		'DROP' => '/\bDROP\s+(?!PREPARE)\w+/i',
		'TRUNCATE' => '/\bTRUNCATE\b/i',
		'DELETE' => '/\bDELETE\s+(\w+\s+)?FROM\b/i',
		'RENAME' => '/\bRENAME\b/i',
		'MODIFY/CHANGE column' => '/\b(MODIFY|CHANGE)\s+(COLUMN\s+)?`?\w+`?\s+`?\w+/i',
		'REPLACE INTO' => '/\bREPLACE\s+INTO\b/i',
	);
	foreach ($patterns as $label => $pattern) {
		if (preg_match($pattern, $sql)) {
			$found[] = $label;
		}
	}
	return $found;
};

$pending = array_diff_key($files, $done);
if (!$pending) {
	echo "Up to date. Nothing pending.\n";
	exit(0);
}
echo count($pending) . " pending:\n";
foreach ($pending as $name => $path) {
	$flags = $risks($path);
	echo "  $name" . ($flags ? '   [risky: ' . implode(', ', $flags) . ']' : '') . "\n";
}
if (!$apply && $baseline === null) {
	echo "Report only: the database was not changed.\n";
	exit(0);
}

$targets = $pending;
if ($baseline !== null && $baseline !== 'all') {
	if (!isset($pending[$baseline])) {
		stop("$baseline is not a pending file");
	}
	$targets = array($baseline => $pending[$baseline]);
}
if ($apply && !isset($options['allow-risky'])) {
	foreach ($targets as $name => $path) {
		if ($risks($path)) {
			stop("$name is marked risky. Read it first, then add --allow-risky. Nothing was run.");
		}
	}
}
foreach ($targets as $name => $path) {
	if ($apply && preg_match('/^\s*DELIMITER\b/im', file_get_contents($path))) {
		stop("$name uses DELIMITER, which this runner cannot run. Nothing was run.");
	}
}

echo ($apply ? 'About to RUN ' : 'About to MARK as applied ') . count($targets) . " file(s).\n";
echo "Type the database name to continue: ";
if (trim((string)fgets(STDIN)) !== $db) {
	stop('name did not match. Nothing was changed.');
}

$lock = $link->query("SELECT GET_LOCK('dsjv_migrate', 0)")->fetch_row();
if ((int)$lock[0] !== 1) {
	stop('another migration is running');
}

if ($apply) {
	// full backup outside the web folder before anything is changed
	$home = getenv('HOME') ?: getenv('USERPROFILE');
	$folder = $home . '/db_backups';
	if (!$home || (!is_dir($folder) && !mkdir($folder, 0700, true))) {
		stop('cannot create the backup folder');
	}
	$dump = getenv('MYSQLDUMP') ?: (is_file('C:/xampp/mysql/bin/mysqldump.exe') ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump');
	$file = $folder . '/' . $db . '_' . date('Ymd_His') . '.sql';
	// the password goes in a private temporary file, not on the command line
	$config = tempnam(sys_get_temp_dir(), 'mig');
	$quote = function ($value) {
		return '"' . addcslashes($value, "\\\"") . '"';
	};
	file_put_contents($config, "[client]\nhost=" . $quote($servername) . "\nuser=" . $quote($username) . "\npassword=" . $quote($password) . "\n");
	exec(escapeshellarg($dump) . ' ' . escapeshellarg("--defaults-extra-file=$config")
		. ' --single-transaction --no-tablespaces --default-character-set=utf8mb4 '
		. escapeshellarg("--result-file=$file") . ' ' . escapeshellarg($db), $output, $status);
	unlink($config);
	clearstatcache();
	$tail = is_file($file) ? file_get_contents($file, false, null, max(0, filesize($file) - 200)) : '';
	if ($status !== 0 || strpos($tail, 'Dump completed') === false) {
		stop('backup failed, so nothing was run');
	}
	@chmod($file, 0600);
	echo "Backup: $file\n";
}

$link->query('CREATE TABLE IF NOT EXISTS schema_migrations (
	filename VARCHAR(190) PRIMARY KEY,
	checksum CHAR(64) NOT NULL,
	applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
)') or stop($link->error);
$record = $link->prepare('INSERT INTO schema_migrations (filename, checksum) VALUES (?, ?)');

foreach ($targets as $name => $path) {
	if ($apply) {
		echo "Running $name ... ";
		$ok = $link->multi_query(file_get_contents($path));
		while ($ok) {
			if ($result = $link->store_result()) {
				$result->free();
			}
			if (!$link->more_results()) {
				break;
			}
			$ok = $link->next_result();
		}
		if (!$ok || $link->errno) {
			echo "FAILED\n";
			stop($link->error . "\n$name may be partly applied. Fix it or restore the backup. Later files were not run.");
		}
		echo "ok\n";
	}
	$hash = $checksum($path);
	$record->bind_param('ss', $name, $hash);
	$record->execute() or stop($record->error);
}
echo $apply ? "Done.\n" : "Marked as applied. No SQL was run.\n";
