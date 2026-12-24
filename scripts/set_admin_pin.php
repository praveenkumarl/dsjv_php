<?php
// Sets or changes the admin PIN. Command line only:  php scripts/set_admin_pin.php
// The PIN is typed at the prompt, never passed as an argument, and only its hash is stored.
if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}
require_once __DIR__ . '/../includes/admin_pin.php';

function read_hidden($prompt)
{
	fwrite(STDOUT, $prompt);
	$terminal = function_exists('stream_isatty') && stream_isatty(STDIN);
	if ($terminal && DIRECTORY_SEPARATOR === '\\') {
		$command = 'powershell -NoProfile -Command "$s = Read-Host -AsSecureString; '
			. '[Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($s))"';
		return trim((string)shell_exec($command));
	}
	if ($terminal) shell_exec('stty -echo');
	$value = trim((string)fgets(STDIN));
	if ($terminal) {
		shell_exec('stty echo');
		fwrite(STDOUT, "\n");
	}
	return $value;
}

$pin = read_hidden('New admin PIN (6 to 12 digits): ');
if (!admin_pin_valid_format($pin)) {
	fwrite(STDERR, "The PIN must be 6 to 12 digits. Nothing was changed.\n");
	exit(1);
}
if (read_hidden('Type it again: ') !== $pin) {
	fwrite(STDERR, "The two entries differ. Nothing was changed.\n");
	exit(1);
}
if (!admin_pin_save($pin)) {
	fwrite(STDERR, 'Could not write ' . admin_pin_file() . "\n");
	exit(1);
}
@unlink(admin_pin_attempts_file()); // a new PIN also clears any lockout
fwrite(STDOUT, 'PIN saved in ' . admin_pin_file() . "\n");
