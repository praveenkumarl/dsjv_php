const assert = require('assert');
const { layoutDashaTrack } = require('../js/birthchart-pdf.js');

const start = Date.UTC(2020, 0, 1);
const offsetDate = days => new Date(start + days * 86400000).toISOString().slice(0, 10);
const layout = layoutDashaTrack([
	{ lord: 'Ketu', key: 'ke', start: offsetDate(-100), end: offsetDate(348) },
	{ lord: 'Venus', key: 've', start: offsetDate(349), end: offsetDate(1000) }
], offsetDate(0), offsetDate(537));

const venus = layout.segments.find(segment => segment.lord === 'Venus');
assert(venus, 'Venus dasha should be present');
assert(Math.abs(venus.left - 34.9) < 0.01, 'Venus dasha should start at 34.9%');
assert(Math.abs(layout.nowLeft - 53.7) < 0.01, 'today marker should be at 53.7%');
