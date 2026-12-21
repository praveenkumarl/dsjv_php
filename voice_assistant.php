<?php
/**
 * voice_assistant.php — AI Q&A for the DSJV voice assistant
 * Receives POST: query, locale, key, current_url, lat, lon
 * Returns: { "reply": "...", "navigate_to": "...", "action": "navigate|answer|none" }
 */
require_once __DIR__ . '/webview_only.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '')) {
    http_response_code(405);
    echo json_encode(['error' => 'POST required'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- input validation ----
$query = trim((string)($_POST['query'] ?? ''));
if (empty($query)) {
    http_response_code(400);
    echo json_encode(['error' => 'Query is empty'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (mb_strlen($query) > 500) {
    http_response_code(400);
    echo json_encode(['error' => 'Query too long'], JSON_UNESCAPED_UNICODE);
    exit;
}

// locale: 'ta' / 'ta-in' / 'tamil' → tamil, anything else → english
$locale = strtolower(trim((string)($_POST['locale'] ?? '')));
$locale = (str_starts_with($locale, 'ta') || 'tamil' === $locale) ? 'tamil' : 'english';

// key: validate format only — never log or echo the raw value
$key = (string)($_POST['key'] ?? '');
if (!preg_match('/^[A-Za-z0-9_\-]{8,64}$/', $key)) {
    $key = ''; // silently ignore malformed key
}

// lat/lon: numeric + in range; ignore if invalid (but accept for context)
$lat = (float)($_POST['lat'] ?? 0);
$lon = (float)($_POST['lon'] ?? 0);
$hasLocation = is_numeric($lat) && is_numeric($lon) && $lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180;

// current_url, screen_context, and optional server-side chart summary
$currentUrl = (string)($_POST['current_url'] ?? '');
$screenContext = trim((string)($_POST['screen_context'] ?? ''));
if (mb_strlen($screenContext) > 3000) {
    $screenContext = mb_substr($screenContext, 0, 3000);
}

$serverChartContext = '';
if (!empty($_SESSION['last_chart_summary'])) {
    $encodedChart = json_encode($_SESSION['last_chart_summary'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encodedChart !== false) {
        $serverChartContext = mb_substr($encodedChart, 0, 50000);
    }
}

$postedChart = '';
foreach (['chart_data', 'birth_chart_data', 'chart_summary', 'chart_json', 'screen_chart', 'chart_context'] as $field) {
    if (isset($_POST[$field]) && trim((string)$_POST[$field]) !== '') {
        $candidate = trim((string)$_POST[$field]);
        if (mb_strlen($candidate) > 50000) {
            $candidate = mb_substr($candidate, 0, 50000);
        }
        $decoded = json_decode($candidate, true);
        $postedChart = is_array($decoded)
            ? json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : $candidate;
        break;
    }
}
if ($postedChart !== '') {
    $serverChartContext = $serverChartContext !== ''
        ? mb_substr($serverChartContext . "\nPOSTED CHART DATA: " . $postedChart, 0, 50000)
        : mb_substr($postedChart, 0, 50000);
}

function compactVoiceChartContext($serverContext, $postedContext) {
    $combined = [];
    if (strpos($serverContext, "\nPOSTED CHART DATA: ") !== false) {
    	$parts = explode("\nPOSTED CHART DATA: ", $serverContext, 2);
    	$serverContext = $parts[0];
    }
    if ($serverContext !== '') {
        $decodedServer = json_decode($serverContext, true);
        if (is_array($decodedServer)) {
        	$combined = $decodedServer;
        }
    }
    if ($postedContext !== '') {
        $decodedPosted = json_decode($postedContext, true);
        if (is_array($decodedPosted)) {
        	$combined = array_replace_recursive($combined, $decodedPosted);
        }
    }
    if (empty($combined)) {
        return '';
    }

    $birthPlanets = [];
    if (!empty($combined['birth_planets']) && is_array($combined['birth_planets'])) {
        foreach (array_slice($combined['birth_planets'], 0, 30) as $planet) {
        	if (!is_array($planet)) continue;
        	$lagnaSignIndex = isset($combined['lagna_sign_index'])
        		? (int)$combined['lagna_sign_index']
        		: null;
        	if (!isset($planet['si']) && isset($planet['r']) && is_string($planet['r'])) {
        		$rasiNamesIndex = array('மேஷம்'=>0,'ரிஷபம்'=>1,'மிதுனம்'=>2,'கடகம்'=>3,'சிம்மம்'=>4,'கன்னி'=>5,'துலாம்'=>6,'விருச்சிகம்'=>7,'தனுசு'=>8,'மகரம்'=>9,'கும்பம்'=>10,'மீனம்'=>11);
        		$planet['si'] = $rasiNamesIndex[$planet['r']] ?? null;
        	}
        	if (!isset($planet['h']) && $lagnaSignIndex !== null && isset($planet['si'])) {
        		$planet['h'] = ((($planet['si'] - $lagnaSignIndex + 12) % 12) + 1);
        	}
        	$birthPlanets[] = $planet;
        }
    } elseif (!empty($combined['planets']) && is_array($combined['planets'])) {
        $rasiNames = ['மேஷம்','ரிஷபம்','மிதுனம்','கடகம்','சிம்மம்','கன்னி','துலாம்','விருச்சிகம்','தனுசு','மகரம்','கும்பம்','மீனம்'];
        $lagnaSignIndex = null;
        if (isset($combined['lagna_sign_index'])) {
        	$lagnaSignIndex = (int)$combined['lagna_sign_index'];
        }
        foreach (array_slice($combined['planets'], 0, 20) as $planet) {
        	$signIndex = (int)($planet['rasi_index'] ?? floor(((float)($planet['norm'] ?? 0)) / 30));
        	$key = strtolower((string)($planet['eng'] ?? $planet['key'] ?? ''));
        	$key = str_replace(['mean node','true node','ascendant'], ['rahu','rahu','lagna'], $key);
        	$birthPlanets[] = [
        		'p' => $key,
        		'si' => $signIndex,
        		'r' => $rasiNames[$signIndex] ?? ($planet['rasi'] ?? ''),
        		'h' => $lagnaSignIndex !== null ? ((($signIndex - $lagnaSignIndex + 12) % 12) + 1) : null,
        		'd' => round(fmod((float)($planet['norm'] ?? $planet['deg'] ?? 0), 30.0), 2),
        		'lon' => round((float)($planet['norm'] ?? $planet['deg'] ?? 0), 4),
        		'retro' => (bool)($planet['retro'] ?? false),
        		'nak' => null,
        	];
        }
    }

    $transitPlanets = [];
    if (!empty($combined['transit']['planets']) && is_array($combined['transit']['planets'])) {
        foreach (array_slice($combined['transit']['planets'], 0, 30) as $planet) {
        	if (!is_array($planet)) continue;
        	$lagnaSignIndex = isset($combined['lagna_sign_index'])
        		? (int)$combined['lagna_sign_index']
        		: null;
        	if (!isset($planet['si']) && isset($planet['r']) && is_string($planet['r'])) {
        		$rasiNamesIndex = array('மேஷம்'=>0,'ரிஷபம்'=>1,'மிதுனம்'=>2,'கடகம்'=>3,'சிம்மம்'=>4,'கன்னி'=>5,'துலாம்'=>6,'விருச்சிகம்'=>7,'தனுசு'=>8,'மகரம்'=>9,'கும்பம்'=>10,'மீனம்'=>11);
        		$planet['si'] = $rasiNamesIndex[$planet['r']] ?? null;
        	}
        	if (!isset($planet['h']) && $lagnaSignIndex !== null && isset($planet['si'])) {
        		$planet['h'] = ((($planet['si'] - $lagnaSignIndex + 12) % 12) + 1);
        	}
        	$transitPlanets[] = $planet;
        }
    } elseif (!empty($combined['transit_positions']) && is_array($combined['transit_positions'])) {
        foreach (array_slice($combined['transit_positions'], 0, 30) as $planet) {
        	if (is_array($planet)) {
        		$normalizedTransit = $planet;
        		if (!isset($normalizedTransit['si']) && isset($normalizedTransit['sign_index'])) {
        			$normalizedTransit['si'] = (int)$normalizedTransit['sign_index'];
        		}
        		$lagnaSignIndex = isset($combined['lagna_sign_index'])
        			? (int)$combined['lagna_sign_index']
        			: null;
        		if (!isset($normalizedTransit['h']) && $lagnaSignIndex !== null && isset($normalizedTransit['si'])) {
        			$normalizedTransit['h'] = ((($normalizedTransit['si'] - $lagnaSignIndex + 12) % 12) + 1);
        		}
        		$transitPlanets[] = $normalizedTransit;
        	}
        }
    }

    $dasha = $combined['dasha'] ?? $combined['dasa'] ?? [];
    if (is_array($dasha)) {
        foreach (['mahadashas','periods','bhukti','bukthi'] as $dashaKey) {
        	if (isset($dasha[$dashaKey]) && is_array($dasha[$dashaKey])) {
        		$dasha[$dashaKey] = array_slice($dasha[$dashaKey], 0, 12);
        	}
        }

        $navamsa = $combined['navamsa_rasi'] ?? [];
        if (empty($navamsa) && !empty($combined['divisional_charts']['D9'])) {
        	$navamsa = $combined['divisional_charts']['D9'];
        }
        $divisionalCharts = $combined['divisional_charts'] ?? [];
        $ashtakavarga = $combined['ashtakavarga'] ?? [];
        $starLords = $combined['planet_nakshatra'] ?? ($combined['starlord_full'] ?? ($combined['starlord'] ?? []));
        $bhavaChart = $combined['bhava_chart'] ?? [];
        $birthSummary = $combined['birth_summary'] ?? [];
        $dosha = [
        	'avayogi' => $combined['avayogi'] ?? null,
        	'thithi_soonyam' => $combined['thithi_soonyam'] ?? null,
        	'mudakku' => $combined['mudakku'] ?? null,
        	'asthangam' => $combined['asthangam'] ?? [],
        	'thithi_soonyam_houses' => $combined['thithi_soonyam_houses'] ?? [],
        	'chandra_ashtama_rasi' => $combined['chandra_ashtama_rasi'] ?? null,
        ];
        $remedies = [
        	'all_parigaaram' => $combined['remedies'] ?? null,
        	'remedy_details' => $combined['remedy_details'] ?? [],
        ];
    }

    $compact = [
        'birth' => [
        	'name' => $combined['name'] ?? ($combined['meta']['name'] ?? null),
        	'dob' => $combined['birth_date'] ?? ($combined['meta']['date'] ?? null),
        	'time' => $combined['birth_time'] ?? ($combined['meta']['time'] ?? null),
        	'place' => $combined['place'] ?? ($combined['meta']['place'] ?? null),
        	'lat' => $combined['latitude'] ?? ($combined['meta']['latitude'] ?? null),
        	'lon' => $combined['longitude'] ?? ($combined['meta']['longitude'] ?? null),
        	'lagna' => $combined['lagna'] ?? ($combined['meta']['lagnam'] ?? null),
        	'rasi' => $combined['rasi'] ?? ($combined['meta']['rasi'] ?? null),
        	'nak' => $combined['nakshatra'] ?? ($combined['panchang']['nakshatra'] ?? null),
        	'pada' => $combined['nakshatra_padam'] ?? null,
        	'panchang' => $combined['panchang'] ?? null,
        	'lagna_sign_index' => $combined['lagna_sign_index'] ?? null,
        	'house_from_lagna' => $combined['lagna_sign_index'] !== null
        		? 'h=1..12 means the house counting from this Lagna sign; h=1 is Lagna.'
        		: 'House number unavailable',
        ],
        'birth_planets' => $birthPlanets,
        'retro' => $combined['retro_planets'] ?? [],
        'dasha' => $dasha,
        'navamsa' => $navamsa,
        'divisional_charts' => $divisionalCharts,
        'ashtakavarga' => $ashtakavarga,
        'starlords' => $starLords,
        'bhava_chart' => $bhavaChart,
        'birth_summary' => $birthSummary,
        'dosha' => $dosha,
        'remedies' => $remedies,
    ];
    if (!empty($transitPlanets)) {
        $compact['transit'] = [
        	'date' => $combined['transit']['date'] ?? ($combined['transit_date'] ?? null),
        	'time' => $combined['transit']['time'] ?? ($combined['transit_time'] ?? null),
        	'planets' => $transitPlanets,
        ];
    }
    if (!empty($combined['charts']['d9']['cells'])) {
        $compact['d9_signs'] = array_slice($combined['charts']['d9']['cells'], 0, 12);
    }

    $fullDetails = $combined;
    unset(
        $fullDetails['svg'], $fullDetails['d1Svg'], $fullDetails['d9Svg'],
        $fullDetails['sw_planet'], $fullDetails['navamsam']
    );
    if (isset($fullDetails['charts']) && is_array($fullDetails['charts'])) {
        foreach (['d1', 'd9'] as $chartKey) {
            if (isset($fullDetails['charts'][$chartKey]['svg'])) {
                unset($fullDetails['charts'][$chartKey]['svg']);
            }
        }
    }
    $compact['full_chart'] = $fullDetails;

    $encoded = json_encode($compact, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $encoded !== false ? mb_substr($encoded, 0, 100000) : '';
}

$compactChartContext = compactVoiceChartContext(
    $serverChartContext,
    $postedChart
);
$serverChartContext = $compactChartContext;

// ---- load DeepInfra key (also supports deepseek_api_key.txt if already created) ----
$apiKey = getenv('DEEPINFRA_API_KEY') ?: getenv('DEEPSEEK_API_KEY');
if (!$apiKey) {
    foreach (['deepinfra_api_key.txt', 'deepseek_api_key.txt'] as $file) {
        $keyFile = __DIR__ . '/' . $file;
        if (file_exists($keyFile)) {
            $apiKey = trim((string)file_get_contents($keyFile));
            if ($apiKey !== '') break;
        }
    }
}
if (!$apiKey) {
    error_log('voice_assistant: no DeepInfra API key available');
    http_response_code(500);
    echo json_encode(['error' => 'AI service unavailable'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- load voice_routes whitelist from app_ui_config.php ----
$voiceRoutes = [];
$configFile = __DIR__ . '/app_ui_config.php';
if (is_file($configFile)) {
    ob_start();
    include $configFile;
    $configJson = ob_get_clean();
    $config = json_decode((string)$configJson, true);
    if (is_array($config) && isset($config['voice_routes']) && is_array($config['voice_routes'])) {
        $voiceRoutes = $config['voice_routes'];
    }
}

// ---- build system prompt for the AI ----
$routeList = empty($voiceRoutes) ? 'none' : implode(', ', array_keys($voiceRoutes));
$systemMessage = 'You are the DSJV in-app voice assistant. Respond ONLY in JSON: {"reply":"...","navigate_to":"<route_key or empty>","action":"answer|navigate|none"}. ' .
    'Language: ' . ($locale === 'tamil' ? 'Tamil' : 'English') . '. Keep reply to <=3 short spoken sentences with no markdown. ' .
    'STRICT RULES: ' .
    '1) You may answer from the SERVER CHART DATA or CURRENT SCREEN CONTENT below, OR navigate to one of these allowed routes: ' . $routeList . '. ' .
    'The SERVER CHART DATA includes full_chart data for the open birth chart: birth/Panchang details, D1/D9/divisional charts, Bhava chart, Ashtakavarga, planet Nakshatra/star lords, Dasa/Bhukthi, special points, dosha/caution fields, and available remedies. Use this detailed data for predictions instead of relying only on visible screen text. ' .
    'Named chart sections: birth contains birth/Panchang data; birth_planets contains exact birth positions; transit.planets contains exact transit positions; navamsa and divisional_charts contain Navamsa and D2-D60 data; ashtakavarga contains Binnashtaka/Sarvashtakavarga; starlords contains Nakshatra and star-lord data; bhava_chart contains Bhava contents; dosha contains dosha/caution fields; remedies contains full remedy/parigaaram content. ' .
    '2) For chart questions, provide concise Vedic astrology predictions grounded in the supplied D1/D9 chart, Lagna, Rasi, Nakshatra, Vimshottari Dasa/Bhukthi, retrograde planets, and transit data. ' .
    'HOUSE RULE: birth_planets[].h and transit[].planets[].h are the explicit house numbers from the natal Lagna. h=1 means Lagna/1st house, h=2 means 2nd house, h=12 means 12th house. Do not recalculate or guess the house. Also use birth_planets[].r and birth_planets[].si for the exact Rasi; si=0 Aries, 1 Taurus, 2 Gemini, 3 Cancer, 4 Leo, 5 Virgo, 6 Libra, 7 Scorpio, 8 Sagittarius, 9 Capricorn, 10 Aquarius, 11 Pisces. ' .
    'When asked about a planet, first state its Rasi, degree, Nakshatra if supplied, and exact h house from Lagna. Never give a different house for the same planet. Use traditional Vedic interpretation and state probable/conditional results rather than certainty. ' .
    '3) Do not invent missing houses, planets, degrees, Dasa dates, yogas, or temples. If the chart data is insufficient for a prediction, say that briefly and ask for the missing detail. Never present Vedic astrology as medical, financial, legal, or guaranteed advice. ' .
    '4) If the user asks to open/go to a page matching an allowed route, set action="navigate" and navigate_to to that exact route key. ' .
    '5) If the user asks a general/external question NOT answered by the CHART DATA or SCREEN CONTENT and NOT a navigation request, set action="none", navigate_to="", and politely say you can answer only about the open chart or navigate within DSJV. ' .
    'CURRENT SCREEN URL: ' . $currentUrl . "\n" .
    ($serverChartContext !== '' ? 'SERVER CHART DATA: ' . $serverChartContext . "\n" : '') .
    'CURRENT SCREEN CONTENT: ' . ($screenContext !== '' ? $screenContext : '(no screen text available)');

// ---- call DeepInfra via native PHP cURL ----
try {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is not enabled');
    }

    $payload = json_encode([
        //'model' => 'deepseek-ai/DeepSeek-V4.1-Flash-1214',
        'model' => 'deepseek-ai/DeepSeek-V3',
        
        'messages' => [
            ['role' => 'system', 'content' => $systemMessage],
            ['role' => 'user', 'content' => $query],
        ],
        'response_format' => ['type' => 'json_object'],
        'temperature' => 0.3,
        'max_tokens' => 300,
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init('https://api.deepinfra.com/v1/openai/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => $payload,
    ]);

    $rawResp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($rawResp === false || $httpCode < 200 || $httpCode >= 300) {
        throw new RuntimeException('DeepInfra HTTP ' . $httpCode . ' ' . $curlErr);
    }

    $body = json_decode((string)$rawResp, true);
    $rawContent = trim((string)($body['choices'][0]['message']['content'] ?? ''));

    $parsed = json_decode($rawContent, true);
    if (is_array($parsed) && isset($parsed['reply'])) {
        $aiReply = trim((string)$parsed['reply']);
        $aiNavKey = isset($parsed['navigate_to']) ? strtolower(trim((string)$parsed['navigate_to'])) : '';
        $aiAction = isset($parsed['action']) ? trim((string)$parsed['action']) : 'answer';
    } else {
        $aiReply = $rawContent !== '' ? $rawContent : 'Sorry, I could not form a response.';
        $aiNavKey = '';
        $aiAction = 'answer';
    }

    $replySnippet = mb_substr($aiReply, 0, 300);

    // Resolve navigation ONLY when the AI explicitly chose action="navigate"
    $navigateTo = null;
    $action = ($aiAction === 'navigate' || $aiAction === 'none') ? $aiAction : 'answer';

    if ($action === 'navigate' && $aiNavKey !== '') {
        foreach ($voiceRoutes as $routeKey => $routePath) {
            if (mb_strtolower(trim((string)$routeKey), 'UTF-8') === mb_strtolower($aiNavKey, 'UTF-8')) {
                $navigateTo = $routePath;
                break;
            }
        }
    }
    if ($action === 'navigate' && $navigateTo === null) {
        $action = 'answer';
    }

    $response = [
        'reply' => $replySnippet,
        'navigate_to' => $navigateTo,
        'action' => $action,
    ];
} catch (Exception $e) {
    error_log('voice_assistant: DeepSeek error: ' . $e->getMessage());
    $response = [
        'reply' => ($locale === 'tamil' ? 'மன்னிக்கவும், AI கேளிமாற்றத்தில் அச்சம் பட்டது.' : 'Sorry, the AI service is momentarily unavailable.'),
        'navigate_to' => null,
        'action' => 'none',
    ];
}

// ---- output ----
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);