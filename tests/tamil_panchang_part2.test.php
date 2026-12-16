<?php
require_once __DIR__ . '/../includes/tamil_panchang_part2.php';

function tpp_assert($condition, $message)
{
	if (!$condition) throw new RuntimeException($message);
}

tpp_assert(tpp_is_thaniya_naal('மார்கழி',8)
	&& tpp_is_thaniya_naal('மார்கழி',26)
	&& !tpp_is_thaniya_naal('மார்கழி',7)
	&& !tpp_is_thaniya_naal('Unknown',8),
	'Thaniya Naal dates must use the selected Tamil month and day.');
tpp_assert(tpp_is_kari_naal('மார்கழி',9)
	&& !tpp_is_kari_naal('மார்கழி',8),
	'Kari Naal must use the selected Tamil month and day.');

$fallbackReferences = tpp_export_reference_names(null);
tpp_assert(tpp_export_name($fallbackReferences,'tithi',23,'ta') === 'அஷ்டமி'
	&& tpp_export_name($fallbackReferences,'tithi',23,'en') === 'Ashtami',
	'Missing reference tables must still return localized tithi names.');
tpp_assert(tpp_export_name($fallbackReferences,'nakshatra',10,'ta') === 'மகம்'
	&& tpp_export_name($fallbackReferences,'nakshatra',10,'en') === 'Magha',
	'Missing reference tables must still return localized nakshatra names.');

$sequences = tpp_gowri_sequences();
tpp_assert(count($sequences['day']) === 7 && count($sequences['night']) === 7, 'Gowri sequences must contain 7 weekdays.');
$gowri = tpp_gowri(2, strtotime('2026-01-06 06:00:00 UTC'), strtotime('2026-01-06 18:00:00 UTC'), strtotime('2026-01-07 06:00:00 UTC'));
tpp_assert(count($gowri) === 16, 'Gowri must emit 8 day and 8 night segments.');
foreach (array(0,1,2,3,4,5,6) as $weekday) {
	tpp_assert(in_array('Visham', $sequences['day'][$weekday], true), 'Visham must exist in every day sequence.');
}

$windows = tpp_kala_windows(strtotime('2026-01-06 06:00:00 UTC'), strtotime('2026-01-06 18:00:00 UTC'), strtotime('2026-01-07 06:00:00 UTC'));
tpp_assert($windows['nishita'][1] - $windows['nishita'][0] === (int)((43200)/15), 'Nishita must use the eighth of fifteen night muhurtas.');
tpp_assert(abs((($windows['madhyahna'][1]-$windows['madhyahna'][0]) / 43200) - 0.2) < 0.01, 'Madhyahna must use one-fifth of the daytime.');
$traditionalPradosha = tpp_kala_windows(1000,5000,14000,null,array('pradosha_mode'=>'tamil_traditional'));
tpp_assert($traditionalPradosha['pradosha'] === array(-400,10400), 'Tamil traditional Pradosha must extend 90 minutes on either side of sunset.');

$aswini = tpp_varjyam_windows_for_nakshatra(1);
tpp_assert(abs($aswini['start_longitude'] - (11 + 6/60 + 40/3600)) < 1/3600, 'Aswini Varjyam start longitude fixture failed.');
$moolam = tpp_varjyam_windows_for_nakshatra(19);
tpp_assert(abs($moolam['start_longitude'] - (18*13.333333333333334 + 56*13.333333333333334/60)) < 0.0001, 'Moolam Varjyam start calculation failed.');

$syntheticLunations = array(
	array('new_moon_jd'=>100.0,'lunar_month_idx'=>1,'is_adhika'=>1),
	array('new_moon_jd'=>129.0,'lunar_month_idx'=>1,'is_adhika'=>0)
);
$firstLunation = tpp_lunar_month_from_records(110.0,$syntheticLunations);
$secondLunation = tpp_lunar_month_from_records(130.0,$syntheticLunations);
tpp_assert($firstLunation['is_adhika'] === true && $secondLunation['lunar_month_idx'] === 1
	&& $secondLunation['is_adhika'] === false,'Adhika and Nija lunations must share the month index.');

for ($birthRasi=1;$birthRasi<=12;$birthRasi++) {
	tpp_assert(in_array(tpp_chandra_balam($birthRasi,1),array('good','bad','neutral'),true), 'Chandra Balam result must be classified.');
}
$tara = tpp_tara_balam(21,1);
tpp_assert($tara['count'] === 8 && $tara['tara_no'] === 8 && $tara['quality'] === 'good', 'Specified Tara Balam example failed.');
$tara2 = tpp_tara_balam(1,21);
tpp_assert($tara2['tara_no'] === 3 && $tara2['quality'] === 'bad', 'Second Tara Balam example failed.');

$monthGrid = tpp_month_grid(2027,2,array(
	'name'=>'Chennai','latitude'=>13.0827,'longitude'=>80.2707,'timezone'=>'Asia/Kolkata'
));
tpp_assert(count($monthGrid['weeks']) >= 4, 'Month grid must contain at least four weeks.');
$firstGridDay = null;
foreach ($monthGrid['weeks'] as $week) {
	foreach ($week as $day) {
		if ($day !== null) {
			$firstGridDay = $day;
			break 2;
		}
	}
}
tpp_assert($firstGridDay['date'] === '2027-02-01'
	&& $firstGridDay['tithi']['idx'] > 0
	&& $firstGridDay['nakshatra']['idx'] > 0
	&& isset($firstGridDay['kari_naal'])
	&& is_bool($firstGridDay['kari_naal'])
	&& isset($firstGridDay['thaniya_naal'])
	&& is_bool($firstGridDay['thaniya_naal'])
	&& !empty($firstGridDay['segments']['tithi'])
	&& isset($firstGridDay['rahu_kalam'],$firstGridDay['durmuhurtham']),
	'Month grid must contain computed Panchang elements, segments, and periods.');
$festivalGrid = tpp_month_grid(2027,4,array(
	'name'=>'Chennai','latitude'=>13.0827,'longitude'=>80.2707,'timezone'=>'Asia/Kolkata'
));
$tamilNewYear = null;
foreach ($festivalGrid['weeks'] as $week) {
	foreach ($week as $day) {
		if ($day === null) continue;
		foreach ($day['festivals'] as $festival) {
			if ($festival['code'] === 'TAMIL_NEW_YEAR') $tamilNewYear = $festival;
		}
	}
}
tpp_assert($tamilNewYear !== null
	&& $tamilNewYear['name_en'] === 'Tamil New Year'
	&& $tamilNewYear['name_ta'] === 'தமிழ் புத்தாண்டு'
	&& $tamilNewYear['icon_key'] === 'sun',
	'Month grid must merge configured localized festivals and icon keys.');
$csv = tpp_month_csv($monthGrid);
tpp_assert(strpos($csv,'date,weekday') === 0 && strpos($csv,'2027-02-') !== false
	&& strpos($csv,'Dashami') !== false && strpos($csv,'rahu') !== false,
	'CSV export must contain the header, computed elements, periods, and dates.');
$monthHtml = tpp_month_html($monthGrid,'en');
tpp_assert(strpos($monthHtml,'Dashami') !== false && strpos($monthHtml,'</body></html>') !== false,
	'HTML export must render Panchang data and a complete document body.');
$localDate = DateTimeImmutable::createFromFormat('!Y-m-d','2027-02-01',new DateTimeZone('Asia/Kolkata'));
$localSun = tpp_date_sun_info($localDate->getTimestamp(),13.0827,80.2707,'Asia/Kolkata');
tpp_assert((new DateTimeImmutable('@'.$localSun['sunrise']))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('Y-m-d') === '2027-02-01',
	'Local sunrise calculation must use the requested civil date timezone.');
$ics = tpp_ics_events(2027,array(array('date'=>'2027-02-01','code'=>'TEST','name_en'=>'Test','reference_status'=>'unverified')));
tpp_assert(strpos($ics,'BEGIN:VCALENDAR') === 0 && strpos($ics,'UID:TEST-20270201@dsjv') !== false, 'ICS export UID failed.');
$timedIcs = tpp_ics_events(2027,array(array(
	'date'=>'2027-02-01','code'=>'TIMED','name_en'=>'Timed event',
	'start_dt'=>'2027-02-01 09:00:00','end_dt'=>'2027-02-01 10:00:00'
)),'en','Asia/Kolkata');
tpp_assert(strpos($timedIcs,'DTSTART:20270201T033000Z') !== false
	&& strpos($timedIcs,'DTEND:20270201T043000Z') !== false,
	'ICS timed event must convert the location-local interval to UTC.');
$invalidTimedIcsRejected = false;
try {
	tpp_ics_events(2027,array(array('date'=>'2027-02-01','start_dt'=>'2027-02-01 09:00:00')));
} catch (InvalidArgumentException $exception) {
	$invalidTimedIcsRejected = true;
}
tpp_assert($invalidTimedIcsRejected,'ICS timed events must reject an incomplete interval.');

$syntheticDays = array(
	array(
		'date'=>'2027-02-01','weekday'=>1,
		'windows'=>array('sunrise'=>array(100,100),'arunodaya'=>array(0,50)),
		'segments'=>array('tithi'=>array(array('idx'=>11,'start'=>90,'end'=>110,'period_id'=>77)))
	),
	array(
		'date'=>'2027-02-02','weekday'=>2,
		'windows'=>array('sunrise'=>array(200,200),'arunodaya'=>array(150,190)),
		'segments'=>array('tithi'=>array(array('idx'=>11,'start'=>180,'end'=>220,'period_id'=>77)))
	)
);
$resolved = tpp_resolve_festival_rule(array(
	'code'=>'TEST_EKADASI','element'=>'tithi','indices'=>array(11),'kala'=>'sunrise',
	'tie_break'=>array('prevails_at_kala','first_day'),'reference_status'=>'unverified'
),$syntheticDays);
tpp_assert(count($resolved) === 1 && $resolved[0]['date'] === '2027-02-01'
	&& count($resolved[0]['warnings']) === 1,'Festival resolver tie-break and warning propagation failed.');
$fallbackDays = array(
	array(
		'date'=>'2027-02-01','weekday'=>1,'sunrise'=>90,'next_sunrise'=>190,
		'windows'=>array('sunrise'=>array(100,100)),
		'segments'=>array('tithi'=>array(array('idx'=>11,'start'=>90,'end'=>110,'period_id'=>77)))
	),
	array(
		'date'=>'2027-02-02','weekday'=>2,'sunrise'=>190,'next_sunrise'=>290,
		'windows'=>array('sunrise'=>array(200,200)),
		'segments'=>array('tithi'=>array(array('idx'=>11,'start'=>250,'end'=>280,'period_id'=>78)))
	)
);
$fallbackResolved = tpp_resolve_festival_rule(array(
	'code'=>'TEST_FALLBACK','element'=>'tithi','indices'=>array(11),'kala'=>'sunrise',
	'tie_break'=>array('prevails_at_kala','fallback_next_dawn'),'reference_status'=>'unverified'
),$fallbackDays);
tpp_assert(count($fallbackResolved) === 2 && $fallbackResolved[1]['date'] === '2027-02-02'
	&& strpos($fallbackResolved[1]['note'],'day it began') !== false,
	'Festival fallback must be applied and documented independently for each occurrence.');
$fixedNallaFallback = tpp_nalla_neram(1,0,43200,86400,array(),20,'fixed_weekday_table',array());
tpp_assert(!empty($fixedNallaFallback) && !empty($fixedNallaFallback[0]['warnings']),
	'Missing fixed Nalla Neram rows must fall back with a warning.');

$muhurtham = tpp_muhurtham_find('MARRIAGE','2027-02-10','2027-02-12',array(
	'name'=>'Chennai','latitude'=>13.0827,'longitude'=>80.2707,'timezone'=>'Asia/Kolkata'
));
tpp_assert(is_array($muhurtham), 'Muhurtham finder must return an array.');
foreach ($muhurtham as $result) {
	tpp_assert($result['reference_status'] === 'unverified' && count($result['warnings']) > 0, 'Muhurtham output must carry warning status.');
}
$muhurthamCell = array(
	'weekday'=>3,
	'tamil_date'=>array('month_idx'=>4),
	'lunar'=>array('month_idx'=>11,'is_adhika'=>true),
	'segments'=>array(
		'tithi'=>array(array('idx'=>30,'start'=>'@100','end'=>'@160')),
		'moon_rasi'=>array(array('idx'=>8,'start'=>'@100','end'=>'@200')),
		'nakshatra'=>array(array('idx'=>3,'start'=>'@100','end'=>'@200'))
	)
);
$adhikaForbid = tpp_muhurtham_rule_matches(
	array('factor'=>'lunar_month','value_code'=>'adhika'),$muhurthamCell,array(),100,200
);
$amavasaiWindow = tpp_muhurtham_rule_matches(
	array('factor'=>'tithi','value_idx'=>30),$muhurthamCell['segments'], $muhurthamCell['segments'],100,200
);
tpp_assert($adhikaForbid && $amavasaiWindow === array(array(100,160)),
	'Muhurtham day gates and timed element matching must honor Adhika and Amavasai spans.');
$cutWindow = tpp_subtract_windows(array(array(100,200)),$amavasaiWindow);
tpp_assert($cutWindow === array(array(160,200)),
	'Window-scoped forbidden elements must remove only their active span.');
$badBalam = tpp_muhurtham_balam_blackouts(
	array('start'=>100,'end'=>200),$muhurthamCell['segments'],
	array('birth_rasi_1'=>1,'birth_nakshatra_1'=>1)
);
tpp_assert($badBalam === array(array(100,200)),
	'Candidate spans with both Chandra and Tara Balam bad must be removed.');
$adhikaBlackout = tpp_muhurtham_blackout_reasons(
	array(array('name'=>'Adhika','rule_type'=>'adhika','params'=>array())),
	$muhurthamCell,'2027-02-01'
);
tpp_assert($adhikaBlackout === array('Adhika blackout'),
	'Adhika blackouts must be surfaced as explicit rejection reasons.');

$sampleCsv = tempnam(sys_get_temp_dir(),'amrit');
file_put_contents($sampleCsv,"date,location,nakshatra_idx,nak_start_local,nak_end_local,amrit_start_local,amrit_end_local\n"
	."2027-02-01,Chennai,1,2027-02-01 06:00,2027-02-01 18:00,2027-02-01 07:00,2027-02-01 07:40\n"
	."2027-02-02,Chennai,1,2027-02-02 06:00,2027-02-02 18:00,2027-02-02 07:00,2027-02-02 07:40\n"
	."2027-02-03,Chennai,1,2027-02-03 06:00,2027-02-03 18:00,2027-02-03 07:00,2027-02-03 07:40\n");
$calibration = tpp_calibrate_amrit_csv($sampleCsv);
unlink($sampleCsv);
tpp_assert($calibration[1]['status'] === 'verified' && $calibration[2]['status'] === 'insufficient_samples', 'Amrit calibration status behavior failed.');

for ($moonRasi=1;$moonRasi<=12;$moonRasi++) {
	$chandrashtama = tpp_chandrashtama_birth_rasis($moonRasi);
	$expectedBirthRasi = (($moonRasi+4)%12)+1;
	tpp_assert($chandrashtama['birth_rasis'][0] === $expectedBirthRasi, 'Chandrashtama mapping failed for Moon rasi '.$moonRasi.'.');
}

echo "Tamil Panchang Part 2 tests passed.\n";
