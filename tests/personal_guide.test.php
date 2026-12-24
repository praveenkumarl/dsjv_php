<?php
require_once __DIR__ . '/../includes/personal_guide.php';

function pg_assert($condition, $message)
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

// same favourable set as the home card: taras 2, 4, 6, 8 and 9, never the 11th, 18th or 22nd star
$good = array();
for ($day = 1; $day <= 27; $day++) {
	if (pg_tara(1, $day, true)['good']) $good[] = $day;
}
pg_assert($good === array(2, 4, 6, 8, 9, 13, 15, 17, 20, 24, 26, 27), 'Favourable stars should match the home card.');
pg_assert(pg_tara(1, 11, true)['name'] === 'Community enemy', 'The 11th star keeps its special name.');
pg_assert(pg_moon(1, 8)['chandrashtama'] && !pg_moon(1, 7)['chandrashtama'], 'Chandrashtama is the eighth sign.');
pg_assert(pg_verdict(pg_tara(1, 2, true), pg_moon(1, 8)) === 'care', 'Chandrashtama always calls for care.');
pg_assert(pg_rasi_of_star(1, 1) === 1 && pg_rasi_of_star(3, 2) === 2 && pg_rasi_of_star(27, 4) === 12, 'Star and pada give the sign.');

$from = strtotime('2026-12-24 00:00:00 +05:30');
$timeline = pg_moon_timeline($from, $from + 61 * 86400);
pg_assert(pg_at($timeline['star'], strtotime('2026-12-24 06:27:00 +05:30'))['number'] === 6, 'Thiruvathirai at sunrise on 24 Dec 2026.');
foreach ($timeline as $segments) {
	for ($i = 1; $i < count($segments); $i++) {
		pg_assert($segments[$i]['start'] === $segments[$i - 1]['end'], 'Moon stretches should join up.');
	}
}

echo "Personal Guide tests passed.\n";

pg_assert(pg_yogi(1) === array('yogi' => 8, 'avayogi' => 22), 'Vishkambha gives Poosam and Thiruvonam.');
pg_assert(pg_yogi(7) === array('yogi' => 14, 'avayogi' => 1), 'Sukarma gives Chithirai and Aswini.');
pg_assert(pg_soonyam(30) === array() && pg_soonyam(16) === array(7, 10), 'Soonyam follows the tithi of either fortnight.');
$dasa = pg_dasa(0.0, 0, 8 * 31556952);
pg_assert($dasa[0]['lord'] === 'venus' && $dasa[1]['lord'] === 'venus', 'Ketu dasa of 7 years is followed by Venus.');
$facts = array('tithi' => 2, 'chandrashtama' => false, 'kari' => false, 'thaniya' => false, 'taraGood' => true,
	'moonQuality' => 'good', 'amirtha' => 'சித்த', 'yoga' => 2, 'karana' => 'bava');
pg_assert(pg_day_score($facts)['grade'] === 'good', 'A clean day rates good.');
pg_assert(pg_day_score(array_merge($facts, array('kari' => true)))['grade'] === 'care', 'Kari Naal is always bad.');
$windows = pg_windows(0, 300,
	array(array('start' => 0, 'end' => 300, 'good' => true, 'name' => 'G')),
	array(array('start' => 100, 'end' => 200, 'name' => 'R')),
	array(array('start' => 0, 'end' => 300, 'good' => true, 'name' => 'B')));
pg_assert(array_column($windows, 'grade') === array('good', 'care', 'good'), 'Avoid periods override good slots.');

echo "Personal Guide rating tests passed.\n";

$activity = pg_activities()['marriage'];
$day = array('star' => 4, 'rasi' => 2, 'weekday' => 4, 'tithi' => 2, 'yoga' => 2, 'karana' => 'bava');
$people = array(array('star' => 3, 'rasi' => 2));
pg_assert(pg_activity_reject($activity, $day, $people) === '', 'A clean day is offered.');
pg_assert(pg_activity_reject($activity, array_merge($day, array('star' => 6)), $people) === 'star', 'Unsuited stars are refused.');
pg_assert(pg_activity_reject($activity, array_merge($day, array('tithi' => 30)), $people) === 'tithi', 'Amavasai is refused.');
pg_assert(pg_activity_reject($activity, $day, array(array('star' => 3, 'rasi' => 7))) === 'chandrashtama', 'Chandrashtama is refused.');
pg_assert(pg_activity_reject($activity, $day, array_merge($people, array(array('star' => 2, 'rasi' => 1)))) === 'tara', 'Both people must be suited.');
$timeline = array('star' => array(array('number' => 4, 'start' => 0, 'end' => 500), array('number' => 6, 'start' => 500, 'end' => 2000)),
	'rasi' => array(array('number' => 2, 'start' => 0, 'end' => 2000)));
pg_assert(pg_suitable_until($activity, $people, $timeline, 100, 1000) === 500, 'Time stops when the star changes to an unsuited one.');

echo "Personal Guide search tests passed.\n";

pg_assert(!empty(pg_activities()['marriage']['couple']) && !empty(pg_activities()['engagement']['couple']) && empty(pg_activities()['vehicle']['couple']), 'Marriage and engagement pair a bride with a groom.');
pg_assert(pg_partner_allowed(pg_activities()['marriage'], 'ஆண்', 'பெண்') && !pg_partner_allowed(pg_activities()['marriage'], 'ஆண்', 'ஆண்'), 'A couple occasion takes the opposite gender only.');
pg_assert(!pg_partner_allowed(pg_activities()['naming'], 'ஆண்', 'பெண்'), 'An individual event takes no second person.');
pg_assert(pg_partner_allowed(pg_activities()['marriage'], '', 'ஆண்'), 'An unknown gender takes anyone on a couple event.');

echo "Personal Guide partner tests passed.\n";

foreach (pg_activities() as $key => $item) {
	pg_assert($item['stars'] && min($item['stars']) >= 1 && max($item['stars']) <= 27 && count($item['stars']) === count(array_unique($item['stars'])), "Stars of $key should be valid.");
	pg_assert(in_array($item['group'], array('wedding', 'child', 'home', 'work'), true), "Group of $key should be known.");
}

echo "Personal Guide event tests passed.\n";
