<?php
// Helpers for putting outside values into SQL text. Loaded by db.php.
// New queries should use prepared statements (see db_helpers.php) instead.

// For a value written between quotes: '" . sql_escape($conn, $value) . "'
function sql_escape($conn, $value)
{
	// ?name[]=x arrives as an array, which is never a meaningful value here
	return mysqli_real_escape_string($conn, is_scalar($value) ? (string)$value : '');
}

// For a value written without quotes, as in rowid=... Anything that is not a
// plain number becomes NULL, which matches no row.
function sql_number($value)
{
	$text = is_scalar($value) ? trim((string)$value) : '';
	return preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)$/D', $text) ? $text : 'NULL';
}
