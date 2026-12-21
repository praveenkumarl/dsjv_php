<?php
/**
 * api_graha_karaka.php
 * --------------------
 * Serves data from graha_karaka_detail (new rich tables) for planet_kaaragam.php.
 *
 * Actions:
 *   action=planets         → List all grahas with metadata
 *   action=categories      → List all karaka_category groups
 *   action=planet_summary  → Full karagam summary for a graha (graha_id required)
 *   action=search          → Search items by keyword (term required)
 *   action=bhava_karakas   → Bhava karaka mapping table
 *   action=nakshatra_lords → Nakshatra list with lords
 *   action=relations       → Graha relations (natus/enemy/neutral)
 *   action=dignity         → Graha dignity (ucham, neecham, etc.)
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

$conn = dbConnect("");

if (!($conn instanceof mysqli)) {
    http_response_code(503);
    echo json_encode(['error' => true, 'message' => 'Database connection is unavailable']);
    exit;
}

try {
$action   = trim($_GET['action'] ?? 'planets');
$grahaId  = intval($_GET['graha_id'] ?? 0);
$term     = trim($_GET['term'] ?? '');
$catId    = intval($_GET['category_id'] ?? 0);

// ─── Planet emoji map ───────────────────────────────────────────────
$emojiMap = [1=>'☀️',2=>'🌙',3=>'🔥',4=>'🎓',5=>'👑',6=>'💎',7=>'🪐',8=>'🐉',9=>'☄️'];
$colorMap = [
    1 => ['bg'=>'#fff7ed','border'=>'#fdba74','text'=>'#c2410c','badge'=>'#ea580c'],
    2 => ['bg'=>'#f0f9ff','border'=>'#7dd3fc','text'=>'#0369a1','badge'=>'#0284c7'],
    3 => ['bg'=>'#fff1f2','border'=>'#fda4af','text'=>'#be123c','badge'=>'#e11d48'],
    4 => ['bg'=>'#f0fdf4','border'=>'#86efac','text'=>'#15803d','badge'=>'#16a34a'],
    5 => ['bg'=>'#fefce8','border'=>'#fde047','text'=>'#854d0e','badge'=>'#ca8a04'],
    6 => ['bg'=>'#fdf4ff','border'=>'#e879f9','text'=>'#86198f','badge'=>'#a21caf'],
    7 => ['bg'=>'#f8fafc','border'=>'#94a3b8','text'=>'#475569','badge'=>'#64748b'],
    8 => ['bg'=>'#faf5ff','border'=>'#c084fc','text'=>'#7e22ce','badge'=>'#9333ea'],
    9 => ['bg'=>'#ecfdf5','border'=>'#6ee7b7','text'=>'#065f46','badge'=>'#059669'],
];

// ─── action=planets ─────────────────────────────────────────────────
if ($action === 'planets') {
    $sql = "SELECT id, name_en, name_ta, name_sa, nature_ta, gender_ta, tattva_ta, direction_ta, day_ta, dasa_years FROM graha ORDER BY id";
    $result = mysqli_query($conn, $sql);
    $planets = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $id = (int)$row['id'];
        $row['emoji'] = $emojiMap[$id] ?? '🪐';
        $row['colors'] = $colorMap[$id] ?? ['bg'=>'#fff','border'=>'#ddd','text'=>'#333','badge'=>'#555'];
        $planets[] = $row;
    }
    echo json_encode(['planets' => $planets]);
    dbDisconnect($conn);
    exit;
}

// ─── action=categories ──────────────────────────────────────────────
if ($action === 'categories') {
    $sql = "SELECT id, code, name_ta, name_en, group_ta FROM karaka_category ORDER BY id";
    $result = mysqli_query($conn, $sql);
    $cats = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $cats[] = $row;
    }
    echo json_encode(['categories' => $cats]);
    dbDisconnect($conn);
    exit;
}

// ─── action=planet_summary ──────────────────────────────────────────
if ($action === 'planet_summary' && $grahaId > 0) {
    // Get planet info
    $stmt = mysqli_prepare($conn, "SELECT g.*, gd.aatchi_ta, gd.moolathrikona_ta, gd.ucham_ta, gd.neecham_ta FROM graha g LEFT JOIN graha_dignity gd ON gd.graha_id=g.id WHERE g.id=? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $grahaId);
    mysqli_stmt_execute($stmt);
    $planet = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$planet) {
        echo json_encode(['error' => true, 'message' => 'Planet not found']);
        dbDisconnect($conn);
        exit;
    }
    $planet['emoji']  = $emojiMap[$grahaId] ?? '🪐';
    $planet['colors'] = $colorMap[$grahaId] ?? [];

    // Get all karagam items grouped by category
    $stmt2 = mysqli_prepare($conn,
        "SELECT kc.id AS cat_id, kc.code, kc.name_ta AS cat_ta, kc.name_en AS cat_en, kc.group_ta,
                d.item_ta, d.sort_order
         FROM graha_karaka_detail d
         JOIN karaka_category kc ON kc.id = d.category_id
         WHERE d.graha_id = ?
         ORDER BY kc.id, d.sort_order"
    );
    mysqli_stmt_bind_param($stmt2, 'i', $grahaId);
    mysqli_stmt_execute($stmt2);
    $res2 = mysqli_stmt_get_result($stmt2);

    $categorized = [];
    while ($row = mysqli_fetch_assoc($res2)) {
        $catKey = $row['code'];
        if (!isset($categorized[$catKey])) {
            $categorized[$catKey] = [
                'cat_id'   => $row['cat_id'],
                'code'     => $row['code'],
                'cat_ta'   => $row['cat_ta'],
                'cat_en'   => $row['cat_en'],
                'group_ta' => $row['group_ta'],
                'items'    => [],
            ];
        }
        $categorized[$catKey]['items'][] = $row['item_ta'];
    }
    mysqli_stmt_close($stmt2);

    // Get bhava karaka roles for this graha
    $stmt3 = mysqli_prepare($conn, "SELECT b.id AS bhava, b.name_ta, bk.role_ta FROM bhava_karaka bk JOIN bhava b ON b.id=bk.bhava_id WHERE bk.graha_id=? ORDER BY b.id");
    mysqli_stmt_bind_param($stmt3, 'i', $grahaId);
    mysqli_stmt_execute($stmt3);
    $res3 = mysqli_stmt_get_result($stmt3);
    $bhavaRoles = [];
    while ($row = mysqli_fetch_assoc($res3)) {
        $bhavaRoles[] = $row;
    }
    mysqli_stmt_close($stmt3);

    // Get relations
    $stmt4 = mysqli_prepare($conn, "SELECT g.name_en, g.name_ta, gr.relation_ta FROM graha_relation gr JOIN graha g ON g.id=gr.other_graha_id WHERE gr.graha_id=? ORDER BY g.id");
    mysqli_stmt_bind_param($stmt4, 'i', $grahaId);
    mysqli_stmt_execute($stmt4);
    $res4 = mysqli_stmt_get_result($stmt4);
    $relations = [];
    while ($row = mysqli_fetch_assoc($res4)) {
        $relations[] = $row;
    }
    mysqli_stmt_close($stmt4);

    echo json_encode([
        'planet'       => $planet,
        'categories'   => array_values($categorized),
        'bhava_roles'  => $bhavaRoles,
        'relations'    => $relations,
    ]);
    dbDisconnect($conn);
    exit;
}

// ─── action=search ──────────────────────────────────────────────────
if ($action === 'search') {
    // English-to-Tamil keyword dictionary for instant multi-language search
    $enToTaMap = [
        'father' => 'தந்தை',
        'mother' => 'தாய்',
        'marriage' => 'திருமணம்',
        'career' => 'தொழில்',
        'job' => 'தொழில்',
        'profession' => 'தொழில்',
        'work' => 'வேலை',
        'business' => 'வியாபாரம்',
        'money' => 'பணம்',
        'wealth' => 'செல்வம்',
        'gold' => 'தங்கம்',
        'silver' => 'வெள்ளி',
        'iron' => 'இரும்பு',
        'copper' => 'செம்பு',
        'land' => 'பூமி',
        'property' => 'சொத்து',
        'house' => 'வீடு',
        'vehicle' => 'வாகனம்',
        'car' => 'வாகனம்',
        'heart' => 'இதயம்',
        'blood' => 'ரத்தம்',
        'bone' => 'எலும்பு',
        'eye' => 'கண்',
        'mind' => 'மனம்',
        'brain' => 'மூளை',
        'education' => 'கல்வி',
        'health' => 'ஆரோக்கியம்',
        'disease' => 'நோய்',
        'wife' => 'மனைவி',
        'husband' => 'கணவன்',
        'children' => 'குழந்தை',
        'son' => 'மகன்',
        'daughter' => 'மகள்',
        'brother' => 'சகோதர',
        'sister' => 'சகோதரி',
        'king' => 'அரசு',
        'government' => 'அரசு',
        'sun' => 'சூரியன்',
        'moon' => 'சந்திரன்',
        'mars' => 'செவ்வாய்',
        'mercury' => 'புதன்',
        'jupiter' => 'குரு',
        'venus' => 'சுக்கிரன்',
        'saturn' => 'சனி',
        'rahu' => 'ராகு',
        'ketu' => 'கேது',
        'lion' => 'சிங்கம்',
        'spirituality' => 'ஆன்மிகம்',
        'god' => 'தெய்வம்',
    ];

    $conditions = [];
    $types = '';
    $params = [];

    if (strlen($term) >= 1) {
        $like = '%' . $term . '%';
        $lowerTerm = strtolower($term);
        $mappedTa = $enToTaMap[$lowerTerm] ?? '';

        if ($mappedTa !== '') {
            $mappedLike = '%' . $mappedTa . '%';
            $conditions[] = "(d.item_ta LIKE ? OR d.item_ta LIKE ? OR kc.name_ta LIKE ? OR kc.name_en LIKE ? OR kc.group_ta LIKE ? OR g.name_en LIKE ? OR g.name_ta LIKE ?)";
            $types .= 'sssssss';
            $params[] = $like;
            $params[] = $mappedLike;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        } else {
            $conditions[] = "(d.item_ta LIKE ? OR kc.name_ta LIKE ? OR kc.name_en LIKE ? OR kc.group_ta LIKE ? OR g.name_en LIKE ? OR g.name_ta LIKE ?)";
            $types .= 'ssssss';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
    }

    if ($grahaId > 0) {
        $conditions[] = "d.graha_id = ?";
        $types .= 'i';
        $params[] = $grahaId;
    }

    if ($catId > 0) {
        $conditions[] = "d.category_id = ?";
        $types .= 'i';
        $params[] = $catId;
    }

    if (count($conditions) === 0) {
        echo json_encode(['results' => [], 'total' => 0]);
        dbDisconnect($conn);
        exit;
    }

    $where = 'WHERE ' . implode(' AND ', $conditions);
    $sql = "SELECT g.id AS graha_id, g.name_en, g.name_ta AS graha_ta,
                   kc.name_ta AS cat_ta, kc.name_en AS cat_en, kc.group_ta,
                   d.item_ta
            FROM graha_karaka_detail d
            JOIN graha g ON g.id = d.graha_id
            JOIN karaka_category kc ON kc.id = d.category_id
            $where
            ORDER BY g.id, kc.id, d.sort_order
            LIMIT 150";

    $stmt = mysqli_prepare($conn, $sql);
    if ($types) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $results = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $id = (int)$row['graha_id'];
        $row['emoji']  = $emojiMap[$id] ?? '🪐';
        $row['colors'] = $colorMap[$id] ?? [];
        $results[] = $row;
    }
    mysqli_stmt_close($stmt);
    echo json_encode(['results' => $results, 'total' => count($results)]);
    dbDisconnect($conn);
    exit;
}

// ─── action=nakshatra_lords ──────────────────────────────────────────
if ($action === 'nakshatra_lords') {
    $sql = "SELECT n.id, n.name_ta, n.name_en, g.name_ta AS lord_ta, g.name_en AS lord_en, n.rasi_ta FROM nakshatra n JOIN graha g ON g.id=n.lord_id ORDER BY n.id";
    $result = mysqli_query($conn, $sql);
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = $row;
    }
    echo json_encode(['nakshatras' => $list]);
    dbDisconnect($conn);
    exit;
}

// ─── action=bhava_karakas ────────────────────────────────────────────
if ($action === 'bhava_karakas') {
    $sql = "SELECT b.id AS bhava, b.name_ta, b.significations_ta, g.name_en, g.name_ta AS graha_ta, bk.role_ta FROM bhava b JOIN bhava_karaka bk ON bk.bhava_id=b.id JOIN graha g ON g.id=bk.graha_id ORDER BY b.id, g.id";
    $result = mysqli_query($conn, $sql);
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = $row;
    }
    echo json_encode(['bhava_karakas' => $list]);
    dbDisconnect($conn);
    exit;
}

echo json_encode(['error' => true, 'message' => 'Unknown action: ' . htmlspecialchars($action)]);
dbDisconnect($conn);
} catch (mysqli_sql_exception $exception) {
    dbDisconnect($conn);
    error_log('api_graha_karaka: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => true, 'message' => 'Planet-karaka data could not be loaded. Check the required graha-karaka tables.']);
}
