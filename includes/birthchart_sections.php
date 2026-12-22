<?php

return [
	[
		'id' => 'summary',
		'label_key' => 'tab.summary',
		'sections' => [
			['id' => 'birth', 'label_key' => 'sub.summary.birth', 'content_key' => 'summary-birth'],
			['id' => 'panchang', 'label_key' => 'sub.summary.panchang', 'content_key' => 'summary-panchang'],
			['id' => 'strength', 'label_key' => 'sub.summary.strength', 'content_key' => 'summary-strength'],
			['id' => 'special', 'label_key' => 'sub.summary.special', 'content_key' => 'summary-special'],
			['id' => 'dosha', 'label_key' => 'sub.summary.dosha', 'content_key' => 'summary-dosha'],
		],
	],
	[
		'id' => 'charts',
		'label_key' => 'tab.charts',
		'sections' => [
			['id' => 'rasi', 'label_key' => 'sub.charts.rasi', 'content_key' => 'chart-rasi'],
			['id' => 'navamsa', 'label_key' => 'sub.charts.navamsa', 'content_key' => 'chart-navamsa'],
			['id' => 'bhava', 'label_key' => 'sub.charts.bhava', 'content_key' => 'chart-bhava'],
			['id' => 'varga', 'label_key' => 'sub.charts.varga', 'content_key' => 'chart-varga'],
			['id' => 'ashtaka', 'label_key' => 'sub.charts.ashtaka', 'content_key' => 'chart-ashtaka'],
			['id' => 'nadi', 'label_key' => 'sub.charts.nadi', 'content_key' => 'chart-nadi'],
		],
	],
	[
		'id' => 'planets',
		'label_key' => 'tab.planets',
		'sections' => [
			['id' => 'positions', 'label_key' => 'sub.planets.positions', 'content_key' => 'planet-positions'],
			['id' => 'shadbala', 'label_key' => 'sub.planets.shadbala', 'content_key' => 'planet-shadbala'],
			['id' => 'stars', 'label_key' => 'sub.planets.stars', 'content_key' => 'planet-stars'],
			['id' => 'panchang', 'label_key' => 'sub.planets.panchang', 'content_key' => 'planet-panchang'],
			['id' => 'vainasikam', 'label_key' => 'sub.planets.vainasikam', 'content_key' => 'planet-vainasikam'],
			['id' => 'kp', 'label_key' => 'sub.planets.kp', 'content_key' => 'planet-kp'],
		],
	],
	[
		'id' => 'dasha',
		'label_key' => 'tab.dasha',
		'sections' => [
			['id' => 'current', 'label_key' => 'sub.dasha.current', 'content_key' => 'dasha-current'],
			['id' => 'all', 'label_key' => 'sub.dasha.all', 'content_key' => 'dasha-all'],
		],
	],
	[
		'id' => 'transit',
		'label_key' => 'tab.transit',
		'sections' => [
			['id' => 'positions', 'label_key' => 'sub.transit.positions', 'content_key' => 'transit-positions'],
		],
	],
	[
		'id' => 'remedies',
		'label_key' => 'tab.remedies',
		'sections' => [
			['id' => 'list', 'label_key' => 'sub.remedies.list', 'content_key' => 'remedies-list'],
			['id' => 'notes', 'label_key' => 'sub.remedies.notes', 'content_key' => 'remedies-notes'],
		],
	],
];
