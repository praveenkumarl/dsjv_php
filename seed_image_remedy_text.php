<?php
if (PHP_SAPI !== 'cli') {
	require_once __DIR__ . '/includes/admin_pin.php';
	admin_require();
}
require __DIR__ . '/db.php';

$conn = dbConnect("");
if (!($conn instanceof mysqli)) {
    fwrite(STDERR, "Database connection failed\n");
    exit(1);
}

$migration = __DIR__ . '/migrations/kaaragam/remedy_text_tables.sql';
$sql = file_get_contents($migration);
if ($sql === false) {
    fwrite(STDERR, "Migration file not found\n");
    exit(1);
}

$conn->set_charset('utf8mb4');
if (!$conn->multi_query($sql)) {
    fwrite(STDERR, 'Migration failed: ' . $conn->error . "\n");
    dbDisconnect($conn);
    exit(1);
}
do {
    if ($result = $conn->store_result()) {
        $result->free();
    }
} while ($conn->more_results() && $conn->next_result());

$mudakkuDir = __DIR__ . '/images/mudakku_parigaaram';
$subjectEnglish = [
    'மேஷம்' => 'Aries',
    'ரிஷபம்' => 'Taurus',
    'மிதுனம்' => 'Gemini',
    'கடகம்' => 'Cancer',
    'சிம்மம்' => 'Leo',
    'கன்னி' => 'Virgo',
    'துலாம்' => 'Libra',
    'விருச்சிகம்' => 'Scorpio',
    'தனுசு' => 'Sagittarius',
    'மகரம்' => 'Capricorn',
    'கும்பம்' => 'Aquarius',
    'மீனம்' => 'Pisces',
    'ராகு' => 'Rahu',
    'கேது' => 'Ketu',
];

$inserted = 0;
$files = glob($mudakkuDir . '/*.png');
sort($files);
foreach ($files as $file) {
    $filename = basename($file);
    if (!preg_match('/^(.*?)(\d+)\.png$/u', $filename, $matches)) continue;
    $subject = trim($matches[1]);
    $house = (int)$matches[2];
    if ($subject === '' || $house < 1 || $house > 12) continue;

    $relativePath = 'images/mudakku_parigaaram/' . $filename;
    $subjectEn = $subjectEnglish[$subject] ?? null;
    $stmt = $conn->prepare(
        'INSERT INTO mudakku_remedy
            (subject_ta, subject_en, house_no, image_path)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE subject_en=VALUES(subject_en), image_path=VALUES(image_path)'
    );
    $stmt->bind_param('ssis', $subject, $subjectEn, $house, $relativePath);
    $stmt->execute();
    $stmt->close();
    $inserted++;
}

echo "Mudakku indexed: {$inserted}\n";
dbDisconnect($conn);
