<?php
/*
 * Shadbala (six-fold planetary strength), Parasara method as laid out in
 * B.V. Raman's "Graha and Bhava Balas". Unit: virupa (60 virupas = 1 rupa).
 * Planetary-war (yuddha) adjustment is not applied.
 * Planet order everywhere: Sun, Moon, Mars, Mercury, Jupiter, Venus, Saturn.
 */

const SHADBALA_REQUIRED = array(390, 360, 300, 420, 390, 330, 300);

/* sidereal (Lahiri) longitude, declination and speed, plus Ascendant, MC and ayanamsa */
function shadbalaPositions($utDate, $utTime, $lat, $lon)
{
	// by full path: Linux does not look in the current folder, and not every caller adds it to PATH
	$root = dirname(__DIR__);
	$swetest = escapeshellarg($root . (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? '/swetest64.exe' : '/swetest'));
	$when = ' ' . escapeshellarg('-edir' . $root . '/sweph/') . ' -b' . escapeshellarg($utDate) . ' -ut' . escapeshellarg($utTime) . ' -p0123456 -eswe -g, -head ';
	$sidereal = array();
	$tropical = array();
	exec($swetest . $when . '-sid1 -fPlds -house' . (float)$lon . ',' . (float)$lat . ',V', $sidereal);
	exec($swetest . $when . '-fPl', $tropical);

	$names = array('Sun' => 0, 'Moon' => 1, 'Mars' => 2, 'Mercury' => 3, 'Jupiter' => 4, 'Venus' => 5, 'Saturn' => 6);
	$data = array('planets' => array(), 'asc' => null, 'mc' => null);
	foreach ($sidereal as $line) {
		$row = array_map('trim', explode(',', $line));
		if (isset($names[$row[0]], $row[3])) {
			$data['planets'][$names[$row[0]]] = array('lon' => (float)$row[1], 'dec' => (float)$row[2], 'speed' => (float)$row[3]);
		} elseif ($row[0] === 'Ascendant') {
			$data['asc'] = (float)$row[1];
		} elseif ($row[0] === 'MC') {
			$data['mc'] = (float)$row[1];
		}
	}
	foreach ($tropical as $line) {
		$row = array_map('trim', explode(',', $line));
		if (isset($names[$row[0]], $row[1], $data['planets'][$names[$row[0]]])) {
			$data['planets'][$names[$row[0]]]['tropical'] = (float)$row[1];
		}
	}
	if (count($data['planets']) !== 7 || $data['asc'] === null || $data['mc'] === null) {
		return null;
	}
	ksort($data['planets']);
	return $data;
}

function shadbalaArc($a, $b)
{
	$d = fmod(abs($a - $b), 360.0);
	return $d > 180 ? 360 - $d : $d;
}

function shadbalaVargaSign($lon, $varga)
{
	$sign = (int)floor($lon / 30) % 12;
	$deg = fmod($lon, 30.0);
	$odd = $sign % 2 === 0; /* Aries is index 0 and an odd sign */
	switch ($varga) {
		case 2: return ($deg < 15) === $odd ? 4 : 3;
		case 3: return ($sign + 4 * (int)floor($deg / 10)) % 12;
		case 7: return ($sign + ($odd ? 0 : 6) + (int)floor($deg * 7 / 30)) % 12;
		case 9: return (int)floor($lon * 9 / 30) % 12;
		case 12: return ($sign + (int)floor($deg / 2.5)) % 12;
		case 30:
			$parts = $odd
				? array(array(5, 0), array(10, 10), array(18, 8), array(25, 2), array(30, 6))
				: array(array(5, 1), array(12, 5), array(20, 11), array(25, 9), array(30, 7));
			foreach ($parts as $part) {
				if ($deg < $part[0]) return $part[1];
			}
			return $parts[4][1];
		default: return $sign;
	}
}

/* Parasara aspect strength for the angle from the aspecting to the aspected planet */
function shadbalaDrishti($planet, $angle)
{
	$d = fmod($angle + 360, 360.0);
	if ($d >= 30 && $d < 60) $value = ($d - 30) / 2;
	elseif ($d >= 60 && $d < 90) $value = $d - 45;
	elseif ($d >= 90 && $d < 120) $value = (120 - $d) / 2 + 30;
	elseif ($d >= 120 && $d < 150) $value = 150 - $d;
	elseif ($d >= 150 && $d < 180) $value = ($d - 150) * 2;
	elseif ($d >= 180 && $d < 300) $value = (300 - $d) / 2;
	else $value = 0;

	if ($planet === 6 && (($d >= 60 && $d < 90) || ($d >= 270 && $d < 300))) $value += 45;
	if ($planet === 2 && (($d >= 90 && $d < 120) || ($d >= 210 && $d < 240))) $value += 15;
	if ($planet === 4 && (($d >= 120 && $d < 150) || ($d >= 240 && $d < 270))) $value += 30;
	return min($value, 60);
}

/*
 * $positions from shadbalaPositions(); $utc and $local are Unix timestamps of the
 * same moment read with gmdate(), so the server's own time zone does not matter.
 */
function shadbalaCalculate(array $positions, $utc, $local, $lat, $lon)
{
	$p = $positions['planets'];
	$sun = $p[0]['lon'];
	$lordOfSign = array(2, 5, 3, 1, 0, 3, 5, 2, 4, 6, 6, 4);

	/* local apparent time and sunrise on the same clock */
	$dayOfYear = (int)gmdate('z', $utc) + 1;
	$b = 2 * M_PI * ($dayOfYear - 81) / 364;
	$equation = 9.87 * sin(2 * $b) - 7.53 * cos($b) - 1.5 * sin($b);
	$apparent = $utc + (int)round($lon * 240 + $equation * 60);
	$clock = gmdate('G', $apparent) + gmdate('i', $apparent) / 60 + gmdate('s', $apparent) / 3600;
	$cosHour = (sin(deg2rad(-0.833)) - sin(deg2rad($lat)) * sin(deg2rad($p[0]['dec'])))
		/ (cos(deg2rad($lat)) * cos(deg2rad($p[0]['dec'])));
	$halfDay = rad2deg(acos(max(-1, min(1, $cosHour)))) / 15;
	$sunrise = 12 - $halfDay;
	$sunset = 12 + $halfDay;
	$isDay = $clock >= $sunrise && $clock < $sunset;

	$vedicDay = $clock < $sunrise ? $local - 86400 : $local;
	$weekdayLords = array(0, 1, 2, 3, 4, 5, 6);
	$dayLord = $weekdayLords[(int)gmdate('w', $vedicDay)];
	/* lord of the weekday on which the Sun entered sidereal Aries / the current sign */
	$rate = max(0.95, $p[0]['speed']);
	$yearLord = $weekdayLords[(int)gmdate('w', $local - (int)($sun / $rate * 86400))];
	$monthLord = $weekdayLords[(int)gmdate('w', $local - (int)(fmod($sun, 30.0) / $rate * 86400))];
	$horaOrder = array(0, 5, 3, 1, 6, 4, 2);
	$hours = (int)floor(fmod($clock - $sunrise + 24, 24));
	$horaLord = $horaOrder[(array_search($dayLord, $horaOrder) + $hours) % 7];
	if ($isDay) {
		$part = min(2, (int)floor(($clock - $sunrise) / (2 * $halfDay / 3)));
		$partLords = array(3, 0, 6);
	} else {
		$part = min(2, (int)floor(fmod($clock - $sunset + 24, 24) / ((24 - 2 * $halfDay) / 3)));
		$partLords = array(1, 5, 2);
	}
	$partLord = $partLords[$part];

	/* benefic and malefic planets for this chart */
	$elongation = fmod($p[1]['lon'] - $sun + 360, 360.0);
	$withMercury = 0;
	foreach (array(0, 2, 6) as $malefic) {
		if ((int)($p[$malefic]['lon'] / 30) === (int)($p[3]['lon'] / 30)) $withMercury++;
	}
	$benefic = array(false, $elongation < 180, false, $withMercury === 0, true, true, false);

	$natural = array(
		array(0 => 0, 1 => 1, 2 => 1, 3 => 0, 4 => 1, 5 => -1, 6 => -1),
		array(0 => 1, 1 => 0, 2 => 0, 3 => 1, 4 => 0, 5 => 0, 6 => 0),
		array(0 => 1, 1 => 1, 2 => 0, 3 => -1, 4 => 1, 5 => 0, 6 => 0),
		array(0 => 1, 1 => -1, 2 => 0, 3 => 0, 4 => 0, 5 => 1, 6 => 0),
		array(0 => 1, 1 => 1, 2 => 1, 3 => -1, 4 => 0, 5 => -1, 6 => 0),
		array(0 => -1, 1 => -1, 2 => 0, 3 => 1, 4 => 0, 5 => 0, 6 => 1),
		array(0 => -1, 1 => -1, 2 => -1, 3 => 1, 4 => 0, 5 => 1, 6 => 0),
	);
	$relationScore = array(-2 => 1.875, -1 => 3.75, 0 => 7.5, 1 => 15, 2 => 22.5);
	/* moolatrikona: sign, from degree, to degree */
	$mool = array(array(4, 0, 20), array(1, 4, 30), array(0, 0, 12), array(5, 16, 20), array(8, 0, 10), array(6, 0, 15), array(10, 0, 20));
	$debilitation = array(190, 213, 118, 345, 275, 177, 20);
	$weakPoint = array(
		fmod($positions['mc'] + 180, 360.0), $positions['mc'], fmod($positions['mc'] + 180, 360.0),
		fmod($positions['asc'] + 180, 360.0), fmod($positions['asc'] + 180, 360.0), $positions['mc'], $positions['asc']
	);
	$naisargika = array(60, 51.43, 17.14, 25.70, 34.28, 42.85, 8.57);
	/* mean tropical longitudes (J2000) for the motional strength */
	$centuries = ($utc - gmmktime(12, 0, 0, 1, 1, 2000)) / (86400 * 36525);
	$mean = function ($start, $rate) use ($centuries) {
		return fmod(fmod($start + $rate * $centuries, 360.0) + 360, 360.0);
	};
	$meanSun = $mean(280.46646, 36000.76983);
	$meanOwn = array(2 => $mean(355.4330, 19140.2993), 3 => $mean(252.2509, 149472.6749), 4 => $mean(34.3515, 3034.9057), 5 => $mean(181.9798, 58517.8156), 6 => $mean(50.0774, 1222.1138));

	$result = array();
	for ($i = 0; $i < 7; $i++) {
		$long = $p[$i]['lon'];
		$sign = (int)($long / 30) % 12;
		$deg = fmod($long, 30.0);
		$house = ($sign - (int)($positions['asc'] / 30) + 12) % 12;

		/* 1. positional */
		$sthana = shadbalaArc($long, $debilitation[$i]) / 3;
		foreach (array(1, 2, 3, 7, 9, 12, 30) as $varga) {
			$vSign = shadbalaVargaSign($long, $varga);
			$lord = $lordOfSign[$vSign];
			if ($varga === 1 && $sign === $mool[$i][0] && $deg >= $mool[$i][1] && $deg < $mool[$i][2]) {
				$sthana += 45;
			} elseif ($lord === $i) {
				$sthana += 30;
			} else {
				$apart = ((int)($p[$lord]['lon'] / 30) - $sign + 12) % 12;
				$temporal = in_array($apart, array(1, 2, 3, 9, 10, 11), true) ? 1 : -1;
				$sthana += $relationScore[$natural[$i][$lord] + $temporal];
			}
		}
		$wantsEven = ($i === 1 || $i === 5);
		foreach (array($sign, shadbalaVargaSign($long, 9)) as $check) {
			if (($check % 2 === 1) === $wantsEven) $sthana += 15;
		}
		$sthana += array(60, 30, 15)[$house % 3];
		$decanate = (int)floor($deg / 10);
		$wantedDecanate = in_array($i, array(0, 2, 4), true) ? 0 : (in_array($i, array(3, 6), true) ? 1 : 2);
		if ($decanate === $wantedDecanate) $sthana += 15;

		/* 2. directional */
		$dig = shadbalaArc($long, $weakPoint[$i]) / 3;

		/* 3. temporal */
		$fromMidnight = min($clock, 24 - $clock) / 12; /* 0 at midnight, 1 at noon */
		if ($i === 3) $kala = 60;
		elseif (in_array($i, array(0, 4, 5), true)) $kala = 60 * $fromMidnight;
		else $kala = 60 * (1 - $fromMidnight);
		$paksha = shadbalaArc($p[1]['lon'], $sun) / 3;
		if (!$benefic[$i]) $paksha = 60 - $paksha;
		if ($i === 1) $paksha *= 2;
		$kala += $paksha;
		if ($i === $partLord) $kala += 60;
		if ($i === 4) $kala += 60;
		if ($i === $yearLord) $kala += 15;
		if ($i === $monthLord) $kala += 30;
		if ($i === $dayLord) $kala += 45;
		if ($i === $horaLord) $kala += 60;
		$dec = $p[$i]['dec'];
		if ($i === 3) $dec = abs($dec);
		elseif ($i === 1 || $i === 6) $dec = -$dec;
		$ayana = max(0, min(60, (24 + $dec) / 48 * 60));
		$kala += $i === 0 ? $ayana * 2 : $ayana;

		/* 4. motional */
		if ($i === 0) $cheshta = $ayana;
		elseif ($i === 1) $cheshta = shadbalaArc($p[1]['lon'], $sun) / 3;
		else {
			$inner = ($i === 3 || $i === 5);
			$seeghrocha = $inner ? $meanOwn[$i] : $meanSun;
			$meanPlanet = $inner ? $meanSun : $meanOwn[$i];
			$true = $p[$i]['tropical'];
			$average = $meanPlanet + (fmod($true - $meanPlanet + 540, 360.0) - 180) / 2;
			$cheshta = shadbalaArc($seeghrocha, fmod($average + 360, 360.0)) / 3;
		}

		/* 6. aspectual */
		$drik = 0;
		for ($j = 0; $j < 7; $j++) {
			if ($j === $i) continue;
			$value = shadbalaDrishti($j, $long - $p[$j]['lon']);
			$drik += ($benefic[$j] ? $value : -$value) / 4;
		}

		$parts = array(
			'sthana' => $sthana, 'dig' => $dig, 'kala' => $kala,
			'cheshta' => $cheshta, 'naisargika' => $naisargika[$i], 'drik' => $drik
		);
		$total = array_sum($parts);
		$result[$i] = array(
			'parts' => $parts,
			'total' => $total,
			'required' => SHADBALA_REQUIRED[$i],
			'ratio' => $total / SHADBALA_REQUIRED[$i]
		);
	}
	return $result;
}

function shadbalaHtml($result, $english)
{
	if (!$result) return '';
	$t = function ($ta, $en) use ($english) { return $english ? $en : $ta; };
	$planets = array(
		array($t('சூரியன்', 'Sun'), $t('தன்னம்பிக்கை, தந்தை, அதிகாரம்', 'Confidence, father, authority')),
		array($t('சந்திரன்', 'Moon'), $t('மனம், தாய், மன அமைதி', 'Mind, mother, calm')),
		array($t('செவ்வாய்', 'Mars'), $t('தைரியம், சகோதரம், நிலம்', 'Courage, siblings, land')),
		array($t('புதன்', 'Mercury'), $t('அறிவு, பேச்சு, வியாபாரம்', 'Intellect, speech, business')),
		array($t('குரு', 'Jupiter'), $t('ஞானம், குழந்தை, செல்வம்', 'Wisdom, children, wealth')),
		array($t('சுக்கிரன்', 'Venus'), $t('திருமணம், சுகம், கலை', 'Marriage, comfort, arts')),
		array($t('சனி', 'Saturn'), $t('உழைப்பு, ஆயுள், பொறுமை', 'Work, longevity, patience')),
	);
	$balas = array(
		'sthana' => array($t('ஸ்தான பலம்', 'Positional'), $t('எந்த ராசியில் உள்ளது', 'The signs it occupies')),
		'dig' => array($t('திக் பலம்', 'Directional'), $t('எந்தத் திசையில் உள்ளது', 'The direction it sits in')),
		'kala' => array($t('கால பலம்', 'Time'), $t('பிறந்த நேரம் தரும் பலம்', 'Help from the birth time')),
		'cheshta' => array($t('சேஷ்டா பலம்', 'Motion'), $t('கிரகத்தின் நகர்வு', 'How the planet is moving')),
		'naisargika' => array($t('நைசர்கிக பலம்', 'Natural'), $t('இயல்பான பலம்', 'Its built-in strength')),
		'drik' => array($t('திருக் பலம்', 'Aspect'), $t('மற்ற கிரகங்களின் பார்வை', 'Aspects from other planets')),
	);
	$order = array_keys($result);
	usort($order, function ($a, $b) use ($result) { return $result[$b]['ratio'] <=> $result[$a]['ratio']; });
	$level = function ($ratio) use ($t) {
		if ($ratio >= 1.2) return array('strong', '✓✓', $t('பலம் மிக்கது', 'Strong'));
		if ($ratio >= 1) return array('fair', '✓', $t('போதுமான பலம்', 'Adequate'));
		return array('weak', '✕', $t('பலம் குறைவு', 'Weak'));
	};
	$scale = max(1.6, ceil($result[$order[0]]['ratio'] * 10) / 10);
	$percent = function ($value) use ($scale) { return round(max(0, min(1, $value / $scale)) * 100, 1); };

	$html = '<div class="sb">';
	$html .= '<p class="sb-intro">' . $t(
		'ஒவ்வொரு கிரகமும் தன் பலனைத் தர எவ்வளவு வலிமையுடன் உள்ளது என்பதே ஷட்பலம். கோடு (100%) என்பது தேவையான குறைந்தபட்ச பலம்.',
		'Shadbala shows how much strength each planet has to deliver its results. The line marks the minimum needed (100%).'
	) . '</p><div class="sb-highlights">';
	foreach (array(array($order[0], $t('மிக வலிமையான கிரகம்', 'Strongest planet')), array($order[6], $t('கவனம் தேவைப்படும் கிரகம்', 'Needs the most support'))) as $k => $pick) {
		$i = $pick[0];
		$html .= '<div class="sb-highlight ' . ($k === 0 ? 'sb-top' : 'sb-low') . '"><span>' . $pick[1] . '</span><strong>' . $planets[$i][0]
			. ' · ' . round($result[$i]['ratio'] * 100) . '%</strong><small>' . $planets[$i][1] . '</small></div>';
	}
	$html .= '</div><div class="sb-bars">';
	foreach ($order as $i) {
		$row = $result[$i];
		$tone = $level($row['ratio']);
		$html .= '<div class="sb-row sb-' . $tone[0] . '"><div class="sb-name"><strong>' . $planets[$i][0] . '</strong><small>' . $planets[$i][1] . '</small></div>'
			. '<div class="sb-track"><i style="width:' . $percent($row['ratio']) . '%"></i><b style="left:' . $percent(1) . '%"></b></div>'
			. '<div class="sb-score"><strong>' . round($row['ratio'] * 100) . '%</strong><small>' . $tone[1] . ' ' . $tone[2] . '</small></div></div>';
	}
	$html .= '</div><div class="sb-sub">' . $t('ஆறு வகை பலங்கள்', 'The six strengths') . '</div><div class="sb-grid"><div class="sb-head"></div>';
	$short = $english ? array('Sun', 'Moon', 'Mars', 'Merc', 'Jup', 'Ven', 'Sat') : array('சூரி', 'சந்', 'செவ்', 'புத', 'குரு', 'சுக்', 'சனி');
	foreach ($short as $name) $html .= '<div class="sb-head">' . $name . '</div>';
	foreach ($balas as $key => $bala) {
		$max = 0;
		foreach ($result as $row) $max = max($max, abs($row['parts'][$key]));
		$html .= '<div class="sb-label"><strong>' . $bala[0] . '</strong><small>' . $bala[1] . '</small></div>';
		foreach ($result as $row) {
			$value = $row['parts'][$key];
			$html .= '<div class="sb-cell"><span>' . (int)round($value) . '</span><i class="' . ($value < 0 ? 'sb-minus' : '') . '" style="width:'
				. ($max > 0 ? round(abs($value) / $max * 100) : 0) . '%"></i></div>';
		}
	}
	foreach (array(
		array($t('மொத்தம் (ரூபம்)', 'Total (rupas)'), 'total'),
		array($t('தேவை (ரூபம்)', 'Needed (rupas)'), 'required'),
	) as $line) {
		$html .= '<div class="sb-label sb-total"><strong>' . $line[0] . '</strong></div>';
		foreach ($result as $row) $html .= '<div class="sb-cell sb-total"><span>' . number_format($row[$line[1]] / 60, 1) . '</span></div>';
	}
	$html .= '</div><p class="sb-note">' . $t(
		'பராசர முறைப்படி கணிக்கப்பட்டது. ராகு, கேதுவுக்கு ஷட்பலம் இல்லை. கிரக யுத்தத் திருத்தம் சேர்க்கப்படவில்லை.',
		'Calculated by the Parasara method. Rahu and Ketu have no Shadbala. The planetary-war adjustment is not included.'
	) . '</p></div>';
	return $html;
}
