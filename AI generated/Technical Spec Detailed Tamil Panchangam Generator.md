# Technical Spec: Detailed Tamil Panchangam Generator

Dec 1, 2026 · @Praveen

## Scope

This spec describes a system that produces a daily Tamil panchangam like [Vaani Panchangam](https://vaanipanchangam.com/index.html?d=2026-12-01), for any date and any place, in both Vakya and Thirukanitha methods.

- **Reference:** the page for Tuesday 1 Dec 2026, Chennai, Vakya method, in Tamil.
- **Readable from the page:** the main panchangam table, sun/moon times, kala nerams (auspicious and inauspicious periods), special day, and the names of the other sections.
- **Not readable (loaded by script):** the contents of Hora, Nalla Neram/Gowri tables, Tara Balam, Graha Nilai (planet positions) and Lagna. Their algorithms below follow standard panchangam practice, not the site's own output.
- **Assumption:** times are local civil time (IST), 12-hour format, and the panchangam day runs sunrise to next sunrise, while the site's summary covers 00:00 to 23:59.

## Feature inventory

The reference page has 17 daily fields, 7 further sections or controls and 7 linked tools; all are required.

### A. Daily data (visible on the page)

| Group | Field (Tamil / English) | Sample, 1 Dec 2026 |
| --- | --- | --- |
| Date | Tamil date, paksha (தமிழ் தேதி) | Karthigai 15, Theipirai (waning) |
| Year | Samvatsara, ayanam, ritu (ஆண்டு, அயனம், ருது) | Parabhava, Dakshinayanam, Sarad |
| Panchanga | Tithi (திதி) | Saptami until 06:08 AM, then Ashtami |
| Panchanga | Nakshatra (நட்சத்திரம்) | Magam until 02:55 PM, then Pooram |
| Panchanga | Yogam, day-quality (யோகம்) | Maranayogam until 06:19 AM, then Siddhayogam |
| Panchanga | Nama yoga, the 27 yogas (நாமயோகம்) | Vaidhriti until 06:11 PM, then Vishkambha |
| Panchanga | Karanam (கரணம்) | Bavam until 06:08 AM, Balavam until 05:22 PM, then Kaulavam |
| Panchanga | Chandrashtamam (சந்திராஷ்டமம்) | Uthiradam until 02:55 PM, then Thiruvonam |
| Panchanga | Nethram (நேத்திரம்) | Oru kan (one eye) |
| Panchanga | Jeevan (ஜீவன்) | Arai jeevan (half) |
| Sun and Moon | Sunrise, sunset | 06:19 AM, 05:37 PM |
| Sun and Moon | Moonrise, moonset | No moonrise today, moonset 12:16 PM |
| Kala neram | Nalla neram morning, evening | 08:04-09:04 AM, 05:04-06:04 PM |
| Kala neram | Gowri nalla neram morning, evening | 11:04 AM-12:04 PM, 07:49-08:49 PM |
| Kala neram | Rahu kalam, Yemagandam, Kuligai | 02:47-04:12 PM, 09:08-10:33 AM, 11:58 AM-01:22 PM |
| Kala neram | Sulam and parigaram (direction, remedy) | North, milk |
| Special day | Vratham, festival | Kalashtami / Bhairava Jayanti |

### B. Sections named on the page (content not readable)

- Hora, with auspicious horas (Jupiter, Venus, Mercury, Moon) marked green.
- Graha Nilai, planet positions: Lagna, Sun, Moon, Mars, Mercury, Jupiter, Venus, Saturn, Rahu, Ketu.
- Tara Balam for the displayed day.
- Nazhigai toggle, which shows times in nazhigai-vinazhigai instead of clock time.
- Share button, previous/next day, month calendar.
- Method toggle: Vakya or Thirukanitha.
- Place selector (default Chennai; page states values are per district).

### C. Linked tools (separate pages)

1. Birth-star birthday finder (jenma nakshatra).
2. Vastu compass.
3. Shraddha tithi finder for annual rites.
4. Shannavathi shraddham (tarpana days).
5. Grahanam: eclipse timings and parihara.
6. Month calendar.
7. Annual panchangam PDF download (Plavanga year 2027-28), plus iOS and Android apps.

## Calculation engine

Build two interchangeable engines behind one interface, because Vakya and Thirukanitha give different tithi, nakshatra and yoga end times for the same day.

| Aspect | Thirukanitha (Drik) engine | Vakya engine |
| --- | --- | --- |
| Basis | Modern astronomy: true positions of Sun and Moon from an ephemeris | Traditional Vakya sentence tables: mean motions plus fixed corrections |
| Zodiac | Sidereal, Lahiri (Chitrapaksha) ayanamsa by default, configurable | Built into the tables; no ayanamsa input |
| Inputs | Date, latitude, longitude, elevation, time zone | Date and place offset from the table's reference meridian |
| Data needed | An ephemeris library or file | The published Vakya tables, digitised and checked against a printed almanac |
| Output precision | Seconds; the UI rounds to the minute | Minutes, as published |
| Effort | Moderate | High, mostly in sourcing and verifying tables |

### Decisions to make early

1. **Ephemeris:** use a JPL DE-series ephemeris through a permissively licensed library, or Swiss Ephemeris. Swiss Ephemeris is AGPL, so closed-source or hosted commercial use needs its paid licence.
2. **Ayanamsa:** default Lahiri; store the choice in each response so results are reproducible.
3. **Which Vakya tradition:** Tamil almanacs follow specific Vakya sources and the output depends on that choice. Pick one and name it in the UI.
4. **Sunrise definition:** upper limb of the Sun at the horizon with standard refraction, or the centre; the choice shifts all kala nerams by about a minute.
5. **Time zone:** treat IST as fixed (UTC+05:30) and carry no daylight saving logic.

## Algorithms per element

Let S and M be the sidereal longitudes of Sun and Moon in degrees. Every element below is a function of S, M, the weekday and the sunrise and sunset times, so the engine only has to supply those; end times are found by solving for the instant the value crosses a boundary.

| Element | Rule | Check against sample |
| --- | --- | --- |
| Tithi | n = floor(((M - S) mod 360) / 12) + 1; 30 tithis; 1-15 waxing, 16-30 waning | Tithi 22 = waning Saptami |
| Nakshatra | floor(M / 13.3333) + 1; 27 stars | Magam = star 10 |
| Nama yogam | floor(((S + M) mod 360) / 13.3333) + 1; 27 yogas | Vaidhriti = yoga 27 |
| Karanam | Half a tithi (6 degrees); karana k = 1..60. Fixed karanas: Kimstughna at k=1, Shakuni, Chatushpada, Naga at k=58-60; the 7 movable ones (Bava to Vishti) repeat across k=2..57 | Second half of Saptami (k=44) = Bava |
| Yogam (day quality) | Lookup table: weekday x nakshatra gives Amrita, Siddha or Marana (or none) | Tuesday + Magam = Marana; Tuesday + Pooram = Siddha |
| Chandrashtamam | Nakshatra index of the Moon + 11, wrapped to 1-27 | Fits both sample values: Magam (10) gives Uthiradam (21); Pooram (11) gives Thiruvonam (22). Confirm on other dates |
| Sunrise, sunset | Standard solar-position solve for the place; upper limb, refraction 34 arcmin | 06:19 AM, 05:37 PM for Chennai |
| Moonrise, moonset | Same solve for the Moon; return none when no event occurs in the civil day | No moonrise on 1 Dec; moonset 12:16 PM |
| Rahu kalam, Yemagandam, Kuligai | Divide daytime (sunrise to sunset) into 8 equal parts; pick the part by weekday | See check below |
| Nalla neram, Gowri nalla neram | Weekday-based table, 1-hour windows; rule not stated on the page | Windows begin at :04 and :49 past the hour; derive from several dates |
| Sulam, parigaram | Weekday: Sun, Fri west; Mon, Sat east; Tue, Wed north; Thu south. Remedy by direction: east curd, north milk, south oil, west jaggery | Tuesday = north, milk |
| Hora | 12 day and 12 night parts; the first is ruled by the weekday lord, then the order Sun, Venus, Mercury, Moon, Saturn, Jupiter, Mars | Page marks Jupiter, Venus, Mercury, Moon as good |
| Lagna | Ascendant from local sidereal time and latitude; list the sign changes through the day with entry times | Page legend lists lagna as a chart point |
| Graha nilai | Sidereal longitude, sign and star of Sun, Moon, Mars, Mercury, Jupiter, Venus, Saturn, Rahu, Ketu; Ketu = Rahu + 180; mean or true node as a setting | Page abbreviates the 9 planets and lagna |
| Tara balam | Count from birth star to the day's star, modulo 9, giving 9 taras (Janma, Sampat, Vipat, Kshema, Pratyak, Sadhaka, Vadha, Mitra, Param Mitra); show good or bad for all 27 birth stars | Page shows it for the displayed day only |
| Tamil date | Month by the Sun's sidereal sign; day number counted from the sankranti day, using the sunset rule | Karthigai 1 = 17 Nov (counted back) gives day 15 on 1 Dec |
| Samvatsara | 60-year cycle name; the year runs from Tamil new year | 2026-27 = Parabhava (40th) |
| Ayanam, ritu | Dakshinayanam from Karka to Makara sankranti, else Uttarayanam; ritu = 2 Tamil months each from Chithirai (Vasanta) | Karthigai = Sarad |
| Nethram, jeevan | Small lookup rules (values 0 to 2) from the almanac tradition; source the exact rule | Oru kan, Arai jeevan |
| Special days | Rule engine: vratham and festivals from tithi, star and month; plus a curated data file for exceptions | Kalashtami / Bhairava Jayanti |

### Worked check: kala nerams

Daytime is 06:19 to 17:37, or 678 minutes. One of 8 parts is 84.75 minutes. Rahu kalam on Tuesday is the 7th part: starts 06:19 + 6 x 84.75 = 14:47, ends 16:12. Yemagandam is the 3rd part (09:08 to 10:33) and Kuligai the 5th (11:58 to 13:22). All three match the page, so the part order by weekday is: Rahu Sun 8, Mon 2, Tue 7, Wed 5, Thu 6, Fri 4, Sat 3; Yama Sun 5, Mon 4, Tue 3, Wed 2, Thu 1, Fri 7, Sat 6; Kuligai Sun 7, Mon 6, Tue 5, Wed 4, Thu 3, Fri 2, Sat 1.

## Data model and API

Expose one read endpoint that returns a full day as language-neutral codes; the client translates them, so Tamil, English and other languages need no server change.

- `GET /v1/panchangam?date=2026-12-01&place=chennai&method=vakya` (method: `vakya` or `thirukanitha`; or pass `lat`, `lon`, `tz` instead of `place`).
- `GET /v1/panchangam/month?month=2026-12&place=chennai` returns compact data for the month calendar.
- `GET /v1/tara-balam?date=...` returns all 27 birth stars; `GET /v1/grahanam?year=2026` returns eclipses.
- `GET /v1/places` returns the place list with coordinates, time zone and, for Vakya, the meridian offset.

Each changing element is a list of segments, so "until 06:08 then Ashtami" is data, not text:

```json
{
  "date": "2026-12-01", "weekday": 2, "method": "vakya",
  "place": {"id": "chennai", "lat": 13.08, "lon": 80.27, "tz": "Asia/Kolkata"},
  "ayanamsa": "lahiri",
  "tamil": {"month": 8, "day": 15, "paksha": "krishna", "samvatsara": 40, "ayana": "dakshina", "ritu": "sarad"},
  "tithi": [{"id": 22, "to": "2026-12-01T06:08"}, {"id": 23, "to": "2026-12-02T..."}],
  "nakshatra": [{"id": 10, "to": "2026-12-01T14:55"}, {"id": 11, "to": "..."}],
  "yoga": [{"id": 27, "to": "2026-12-01T18:11"}, {"id": 1, "to": "..."}],
  "karana": [{"id": 44, "to": "06:08"}, {"id": 45, "to": "17:22"}, {"id": 46, "to": "..."}],
  "dayYogam": [{"id": "marana", "to": "06:19"}, {"id": "siddha", "to": null}],
  "chandrashtamam": [{"nakshatra": 21, "to": "14:55"}, {"nakshatra": 22, "to": null}],
  "sun": {"rise": "06:19", "set": "17:37"},
  "moon": {"rise": null, "set": "12:16"},
  "periods": {"rahu": ["14:47", "16:12"], "yama": ["09:08", "10:33"], "kuligai": ["11:58", "13:22"],
              "nallaNeram": [["08:04", "09:04"], ["17:04", "18:04"]],
              "gowri": [["11:04", "12:04"], ["19:49", "20:49"]]},
  "sulam": {"direction": "north", "remedy": "milk"},
  "nethram": 1, "jeevan": 0.5,
  "hora": [{"planet": "mars", "from": "06:19", "to": "07:15"}],
  "lagna": [{"rasi": 8, "from": "06:19", "to": "..."}],
  "grahas": [{"id": "sun", "rasi": 8, "deg": 14.7, "nakshatra": 17, "retro": false}],
  "specialDays": [{"id": "kalashtami"}, {"id": "bhairava_jayanti"}]
}
```

The values above are taken from the reference page; the hora, lagna and graha entries are placeholders showing the shape only. Time strings are local civil time; segments past midnight carry the next date. Lookup tables (names in each language, yogam, tara, sulam remedies, festival rules) live in versioned data files, not code.

## Architecture, UI and localization

Precompute and store whole years, because a day's panchangam never changes once verified.

1. **Core library** (Python or TypeScript): ephemeris wrapper, root-finder for boundary times, the two method engines, rule tables. No network or UI code.
2. **Batch job:** runs the library for every place and day for the next 5 to 10 years, writes one JSON file per place per month, and runs the checks in the test plan.
3. **Static hosting plus CDN:** the API above is served from those files; only rare custom places need live calculation.
4. **Web and mobile clients:** read the JSON, translate codes to text, render. The reference site also ships iOS and Android apps, so keep the client logic in a shared module.
5. **Admin tool:** edit the festival and special-day data file, with review before publish.

### UI requirements

- Day page with previous and next day, and a month calendar with tithi, star and festival markers.
- Vakya and Thirukanitha toggle, place selector, and a toggle for nazhigai display (1 nazhigai = 24 minutes counted from sunrise; 60 per day).
- Good periods and bad periods visually separated; green for the auspicious horas.
- Planet positions drawn as a South Indian rasi chart with lagna marked (assumed layout; confirm).
- Share as image or link, print layout, and a downloadable yearly PDF.

### Localization

- Tamil first, then English and other Indian languages, all through string tables keyed by the IDs in the API.
- Show "until" times as local 12-hour time; label times after midnight with the next day, and show "none today" for a missing moonrise.
- Use a Unicode Tamil font stack and test line breaks on small screens.

## Validation and test plan

The first test is that the engine reproduces the reference page's values for 1 Dec 2026, Chennai, Vakya; the rest widens that check.

| Test | Pass condition |
| --- | --- |
| Golden day | All 17 daily fields for 1 Dec 2026 match the table in this spec, with times within 1 minute |
| Golden year | Compare a full year of one method with a printed almanac or the reference site, sampled across 365 days; tithi, star and yoga end times within 2 minutes, with every mismatch logged |
| Identities | Tithi, nakshatra, yoga and karana segments tile the day without gaps; the 3 kala nerams do not overlap sunrise or sunset boundaries; Ketu = Rahu + 180 |
| Edge days | Skipped and doubled tithis, days with no moonrise or moonset, tithi ending exactly near sunrise, month changes, leap-day, and times after midnight |
| Places | Chennai, Tiruchirappalli, Madurai, a high-latitude city and a city across the date line; sunrise checked against an independent source |
| Regression | Every release re-runs the golden year and fails if more than 0.1% of fields change |
| Localization | Each string key exists in every language; no raw IDs shown in the UI |

## Gaps, risks and open questions

- **Unseen sections:** Hora, Graha Nilai, Tara Balam, Lagna and the Nalla Neram tables loaded by script and were not readable, so their layout and exact rules need a browser inspection of the live page.
- **Vakya source:** the Vakya tables and corrections are the largest piece of work and the main accuracy risk; a licensed or traditional source must be chosen.
- **Unstated rules:** Nalla neram, Gowri nalla neram, Nethram and Jeevan rules are not on the page; derive them from several dates and an almanac, then confirm.
- **Licence:** Swiss Ephemeris needs a commercial licence for closed or hosted use; the reference site's data and design are its own and must not be copied.
- **Day boundary:** the site's summary covers 00:00 to 23:59, while traditional practice runs sunrise to sunrise; decide which one the UI follows.
- **Festival data:** festivals vary by tradition and local custom, so they need a curated, reviewable data file, not pure calculation.
