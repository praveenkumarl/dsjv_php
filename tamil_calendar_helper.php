<?php
class PNKAstroCalendar {
    
    private $tamilYearsEn = [
        "Prabhava", "Vibhava", "Sukla", "Pramodoota", "Prajotpatti", "Aangeerasa", 
        "Sreemukha", "Bhaava", "Yuva", "Dhaatu", "Eesvara", "Bahudhanya", "Pramaathi", 
        "Vikrama", "Vrusha", "Chitrabhaanu", "Subhaanu", "Taarana", "Paarthiva", "Vyaya", 
        "Sarvajittu", "Sarvadhaari", "Virodhi", "Vikruti", "Khara", "Nandana", "Vijaya", 
        "Jaya", "Manmatha", "Durmukhi", "Hevilambi", "Vilambi", "Vikari", "Sarvari", 
        "Plava", "Subhakrutu", "Sobhakrutu", "Krodhi", "Visvaavasu", "Paraabhava", 
        "Plavanga", "Keelaka", "Saumya", "Saadharana", "Virodhikrutu", "Paridhaavi", 
        "Pramaadee", "Aananda", "Raakshasa", "Nala", "Pingala", "Kaalayukti", "Siddhaarthi", 
        "Raudri", "Durmati", "Dundubhi", "Rudhirodgaari", "Raktaakshi", "Krodhana", "Akshaya"
    ];

    private $tamilYearsTa = [
        "பிரபவ", "விபவ", "சுக்ல", "பிரமோதூத", "பிரஜோற்பத்தி", "ஆங்கீரஸ", 
        "ஸ்ரீமுக", "பவ", "யுவ", "தாது", "ஈஸ்வர", "பகுதானிய", "பிரமாதி", 
        "விக்ரம", "விஷு", "சித்திரபானu", "சுபானு", "தாரண", "பார்த்திப", "விய", 
        "சர்வஜித்", "சர்வதாரி", "விரோதி", "விக்ருதி", "கர", "நந்தன", "விஜய", 
        "ஜெய", "மன்மத", "துன்முகi", "ஹேவிளம்பி", "விளம்பி", "விகாரி", "சார்வரி", 
        "பிலவ", "சுபகிருது", "சோபகிருது", "க்ரோதி", "விசுவாவசு", "பராபவ", 
        "பிலவங்க", "கீலக", "சௌமிய", "சாதாரண", "விரோதிகிருது", "பரிதாபி", 
        "பிரமாதீச", "ஆனந்த", "ராட்சச", "நள", "பிங்கள", "காளயுக்தி", "சித்தார்த்தி", 
        "ரௌத்திரி", "துன்மதி", "துந்துபி", "ருத்ரோத்காரி", "ரக்தாட்சி", "க்ரோதன", "அட்சய"
    ];

    private $tamilMonthsEn = [
        "Chithirai", "Vaikasi", "Aani", "Aadi", "Avani", "Purattasi", 
        "Aippasi", "Karthikai", "Margazhi", "Thai", "Masi", "Panguni"
    ];

    private $tamilMonthsTa = [
        "சித்திரை", "வைகாசி", "ஆனி", "ஆடி", "ஆவணி", "புரட்டாசி", 
        "ஐப்பசி", "கார்த்திகை", "மார்கழி", "தை", "மாசி", "பங்குனி"
    ];

    private static $months = array();

    // Reference location for Sunrise/Sunset (Chennai, Tamil Nadu)
    private $lat = 13.0827;
    private $lon = 80.2707;

    public function __construct($lat = 13.0827, $lon = 80.2707) {
        $this->lat = (float)$lat;
        $this->lon = (float)$lon;
    }

    private function getSwetestPath() {
        $exe = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') ? 'swetest64.exe' : 'swetest';
        $paths = [
            __DIR__ . '/' . $exe,
            __DIR__ . '/sweph/' . $exe,
            dirname(__DIR__) . '/sweph/' . $exe,
            './sweph/' . $exe,
            './' . $exe
        ];
        foreach ($paths as $path) {
            if (file_exists($path) && is_executable($path)) {
                return str_replace('\\', '/', $path);
            }
        }
        return $exe;
    }

    private function getLibPath() {
        $dirs = [
            __DIR__ . '/sweph/',
            __DIR__ . '/',
            dirname(__DIR__) . '/sweph/',
            './sweph/',
            './'
        ];
        foreach ($dirs as $dir) {
            if (is_dir($dir) && file_exists($dir . 'sepl_18.se1')) {
                return str_replace('\\', '/', $dir);
            }
        }
        return './sweph/';
    }

    private function tsToJD($ts) {
        return 2440587.5 + ($ts / 86400.0);
    }

    // Lahiri longitude of the sun every six hours from $startTs, in one Swiss Ephemeris run.
    private function sunLongitudes($startTs, $count) {
        $output = array();
        if (function_exists('exec')) {
            // a Julian day avoids the old/new calendar switch of 1582
            $command = implode(' ', array_map('escapeshellarg', array(
                $this->getSwetestPath(),
                '-edir' . $this->getLibPath(),
                '-bj' . sprintf('%.6F', $this->tsToJD($startTs)),
                '-ut', '-p0', '-n' . (int)$count, '-s0.25', '-sid1', '-eswe', '-fl', '-head'
            )));
            @exec($command, $output);
        }
        $longitudes = array();
        foreach ($output as $line) {
            if (is_numeric(trim($line))) $longitudes[] = (float)trim($line);
        }
        if (count($longitudes) === (int)$count) return $longitudes;

        error_log('tamil_calendar_helper: Swiss Ephemeris gave no usable answer, using the approximate formula. ' . substr(implode(' | ', $output), 0, 200));
        $longitudes = array();
        for ($i = 0; $i < $count; $i++) {
            $longitudes[] = $this->approximateLongitude($this->tsToJD($startTs + $i * 21600));
        }
        return $longitudes;
    }

    private function approximateLongitude($jd) {
        $T = ($jd - 2451545.0) / 36525.0;
        $L0 = fmod(280.46646 + 36000.76983 * $T + 0.0003032 * pow($T, 2), 360);
        $M = fmod(357.52911 + 35999.05029 * $T - 0.0001537 * pow($T, 2), 360);
        $C = (1.914602 - 0.004817 * $T - 0.000014 * pow($T, 2)) * sin(deg2rad($M))
           + (0.019993 - 0.000101 * $T) * sin(deg2rad(2 * $M))
           + 0.000289 * sin(deg2rad(3 * $M));
        $omega = 125.04 - 1934.136 * $T;
        $lambda = $L0 + $C - 0.00569 - 0.00478 * sin(deg2rad($omega));
        $longitude = fmod($lambda - (23.858833 + 1.3961666 * $T), 360);
        return $longitude < 0 ? $longitude + 360 : $longitude;
    }

    /*
     * The Tamil months in use from one civil date to another, oldest first. Every Tamil date
     * in the app comes from here. The Tamil Nadu (Thirukanitha) rule: a month begins on the
     * day the sun enters the sign if that is before sunset, else on the next day. Chennai is
     * the reference for everyone, so one civil date has one Tamil date.
     * Each entry: rasi (0 = Chithirai), start ('Y-m-d'), year (in which its Chithirai 1 fell).
     */
    public function getMonths($fromDate, $toDate) {
        $from = strtotime($fromDate . ' 00:00:00 UTC');
        $to = strtotime($toDate . ' 00:00:00 UTC');
        if ($from === false || $to === false || $to < $from) {
            throw new InvalidArgumentException('Enter a valid date range.');
        }
        $key = $from . ':' . $to;
        if (isset(self::$months[$key])) return self::$months[$key];

        $first = $from - 34 * 86400; // the longest Tamil month has 32 days
        $longitudes = $this->sunLongitudes($first, (int)(($to + 2 * 86400 - $first) / 21600) + 1);
        $months = array();
        for ($i = 1; $i < count($longitudes); $i++) {
            $before = $longitudes[$i - 1];
            $after = $longitudes[$i];
            if ((int)floor($before / 30) === (int)floor($after / 30)) continue;
            if ($after < $before) $after += 360;
            $boundary = floor($after / 30) * 30;
            $ingress = (int)round($first + ($i - 1 + ($boundary - $before) / ($after - $before)) * 21600);
            $date = gmdate('Y-m-d', $ingress + 19800); // Indian time
            $sun = date_sun_info(strtotime($date . ' 06:30:00 UTC'), $this->lat, $this->lon);
            $start = strtotime($date . ' 00:00:00 UTC') + ($ingress < $sun['sunset'] ? 0 : 86400);
            if ($start > $to) break;
            // months already over when the range begins are not wanted
            if ($start <= $from) $months = array();
            $rasi = (int)($boundary / 30) % 12;
            $months[] = array(
                'rasi' => $rasi,
                'start' => gmdate('Y-m-d', $start),
                'year' => (int)gmdate('Y', $start - (int)($rasi * 30.4375 * 86400))
            );
        }
        if (!$months || $months[0]['start'] > gmdate('Y-m-d', $from)) {
            throw new RuntimeException('Unable to work out the Tamil month for ' . $fromDate . '.');
        }
        return self::$months[$key] = $months;
    }

    // $conn is no longer needed; it stays so older callers keep working.
    public function getTamilDate($dateString, $conn = null) {
        $months = $this->getMonths($dateString, $dateString);
        $month = $months[count($months) - 1];
        $target = strtotime($dateString . ' 00:00:00 UTC');
        $yearIndex = (($month['year'] - 1987) % 60 + 60) % 60;

        return [
            'english_date' => gmdate('Y-m-d', $target),
            'tamil_day' => (int)round(($target - strtotime($month['start'] . ' 00:00:00 UTC')) / 86400) + 1,
            'tamil_month' => [
                'en' => $this->tamilMonthsEn[$month['rasi']],
                'ta' => $this->tamilMonthsTa[$month['rasi']]
            ],
            'tamil_year' => [
                'en' => $this->tamilYearsEn[$yearIndex],
                'ta' => $this->tamilYearsTa[$yearIndex]
            ],
            'month_start_date' => $month['start'],
            'rasi_index' => $month['rasi'],
            'chithirai_year' => $month['year']
        ];
    }
}
