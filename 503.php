<?php
// Shown while the app is being updated.
require __DIR__ . '/includes/error_guard.php';

header('Retry-After: 3600');
app_show_failure(503, app_error_language() === 'english'
	? 'The app is being updated. Please try again in a little while.'
	: 'ஆப் புதுப்பிக்கப்படுகிறது. சிறிது நேரம் கழித்து மீண்டும் முயற்சிக்கவும்.');
