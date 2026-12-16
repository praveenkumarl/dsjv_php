# Technical Specification, Part 2: Completion of Remaining Modules

**Extends:** `Tamil_Panchang_Extension_Spec.md` (Part 1)
**Stack:** PHP 8.x, MySQL 8.x, Swiss Ephemeris
**Audience:** Coding agent (GitHub Copilot)
**Decisions already made by the owner:** Reference calendar = Thirukanitha / Drik. Ekadasi = Smartha. Muhurtham rules = general rules from the spec, marked unverified.

This part covers the six items Part 1 left unimplemented:

| ID | Module |
|---|---|
| L | Lunar-calendar calculations (new moons, lunar months, Adhika/Kshaya) |
| K | Kala-based lunar festival resolution |
| T | Gowri, Nalla Neram, Varjyam, Amrit Kalam (plus final Durmuhurtham table) |
| B | Chandrashtama, Chandra Balam, Tara Balam |
| M | Muhurtham finder |
| E | Month and year exports |

---

## 0. Instructions to the Agent

1. **Where Part 2 conflicts with Part 1, Part 2 wins.** Section 1 lists the corrections.
2. **Never present unverified data as authoritative.** Every seeded reference row carries a `reference_status` (section 1.2). Any output derived from a row whose status is not `verified` must carry a warning (section 1.3).
3. Do not invent table values. Where a table is marked `NEEDS_CALIBRATION`, implement the loader, the calibration script and the tests, and leave the rows empty or flagged. Do not fill them from memory.
4. All new rules and tables are data (DB rows or seed files), not hard-coded constants.
5. All astronomical work stays in Julian Day/UT; convert to local time only at output.
6. Build in the order in section 9. Each module needs its golden tests passing before the next starts.

---

## 1. Corrections to Part 1 and Reference Status Register

### 1.1 Corrections (override Part 1)

| Part 1 section | Correction |
|---|---|
| 8.2 Kala definitions | **Madhyahna is the 3rd fifth of the day and Aparahna the 4th fifth** (not "3rd to 4th"). The day (sunrise to sunset) is divided into 5 equal parts: Pratahkala (1st), Sangava (2nd), Madhyahna (3rd), Aparahna (4th), Sayahna (5th). Use section 3.1 as the only definition. |
| 8.2 Nishita | Nishita = the 8th of 15 equal muhurtas of the night (sunset to next sunrise). |
| 6.4 Abhijit | Abhijit = the 8th of 15 equal daytime muhurtas (sunrise to sunset). Ignore the Wednesday remark in Part 1; add config `abhijit_skip_wednesday` (default `false`). |
| 6.5 Gowri | The seed tables are now fully specified in section 4.1 and verified against published daily output. `gowri_rules` has 7 weekdays x 2 (day/night) x 8 = **112 rows**. |
| 6.3 Varjyam | Duration is 4 ghatis = **4/60 of the running nakshatra's span**, located by Moon longitude (not by clock time). The per-nakshatra start table is now provided (section 4.2). |
| 6.3 Durmuhurtham | The weekday slot table is "corroborated, not verified" (section 4.4). Sources disagree; the agent must run the golden test before enabling it by default. |
| 8.4 Ekadasi | **Smartha rule = Ekadasi prevailing at sunrise; if it prevails at two sunrises, take the first day.** The Dashami/Arunodaya test belongs to the Vaishnava option only. |
| 7 Muhurtham | Replaced by section 6. |

### 1.2 `reference_status` values (add to every seeded rule/reference table)

| Value | Meaning |
|---|---|
| `verified` | Checked against Drik Panchang published values or primary table; golden test exists. |
| `corroborated` | Matches more than one secondary source but not checked against Drik; golden test required before release. |
| `unverified` | General or traditional rule with no source check. Output must warn. |
| `needs_calibration` | Table values deliberately not seeded; must be derived by the calibration procedure. |

### 1.3 Warning propagation

Every computed object that depends on a non-`verified` reference row includes:

```json
"reference_status": "unverified",
"warnings": ["Uses unverified rule set: MARRIAGE v0 (general)"]
```

The month/year exports (section 7) must show a footnote marker for such items.

### 1.4 Schema deltas

```sql
ALTER TABLE period_rules     ADD COLUMN reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified', ADD COLUMN source VARCHAR(255) NULL;
ALTER TABLE gowri_rules      ADD COLUMN reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified', ADD COLUMN source VARCHAR(255) NULL;
ALTER TABLE festival_rules   ADD COLUMN reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified', ADD COLUMN source VARCHAR(255) NULL;
ALTER TABLE muhurtham_rules  ADD COLUMN reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified', ADD COLUMN source VARCHAR(255) NULL;
```

---

## 2. Module L: Lunar-Calendar Calculations

### 2.1 Tables

```sql
-- Sun ingress (Sankranti) instants, one row per rasi ingress
CREATE TABLE sankrantis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year SMALLINT NOT NULL,                  -- Gregorian year of the instant (local)
  rasi_idx TINYINT NOT NULL,               -- 1=Mesha .. 12=Meena (rasi entered)
  jd_ut DOUBLE NOT NULL,
  utc_dt DATETIME NOT NULL,
  engine_version VARCHAR(20) NOT NULL,
  UNIQUE KEY (jd_ut)
);

-- New moons and lunar month assignment (location-independent)
CREATE TABLE lunations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  new_moon_jd DOUBLE NOT NULL UNIQUE,
  new_moon_utc DATETIME NOT NULL,
  full_moon_jd DOUBLE NOT NULL,            -- full moon inside this lunation
  sun_rasi_start TINYINT NOT NULL,         -- sidereal rasi of Sun at this new moon
  sun_rasi_end TINYINT NOT NULL,           -- sidereal rasi of Sun at next new moon
  lunar_month_idx TINYINT NOT NULL,        -- 1=Chaitra .. 12=Phalguna
  is_adhika TINYINT(1) NOT NULL DEFAULT 0,
  skips_month TINYINT(1) NOT NULL DEFAULT 0,   -- Kshaya marker (see 2.3)
  engine_version VARCHAR(20) NOT NULL
);
```

Seed `ref_lunar_months` with: 1 Chaitra, 2 Vaishakha, 3 Jyeshtha, 4 Ashadha, 5 Shravana, 6 Bhadrapada, 7 Ashwayuja, 8 Kartika, 9 Margashirsha, 10 Pushya, 11 Magha, 12 Phalguna (add Tamil-script names).

### 2.2 Algorithm: new moons and full moons

Define elongation `E(jd) = (moonLong(jd) - sunLong(jd)) mod 360` (sidereal or tropical, same result).

```
newMoons(fromJd, toJd):
    # mean lunation = 29.530588 days
    jd = fromJd - 30
    loop:
        bracket [jd, jd+3]: find t where E(t) crosses 0° (wrap-aware: use signed difference ((E+180) mod 360) - 180)
        root-find (Brent or bisection to < 1 second; Newton helps because E' is about 12.2°/day)
        emit t; next search start = t + 25
```

Full moons: same with target 180°. Store one `full_moon_jd` per lunation (the full moon between the two new moons).

### 2.3 Algorithm: amanta lunar month naming (Adhika/Kshaya)

For each lunation i with Sun's sidereal rasi `r_i` at its new moon and `r_{i+1}` at the next:

```
lunar_month_idx = (r_i mod 12) + 1        # r=12 (Meena) -> 1 Chaitra; r=1 (Mesha) -> 2 Vaishakha
is_adhika       = (r_i == r_{i+1})        # no Sankranti inside the lunation
skips_month     = ((r_{i+1} - r_i) mod 12) == 2   # two Sankrantis inside: a month name is skipped (Kshaya)
```

Rules:
- An Adhika lunation takes the **same index as the Nija (regular) lunation that follows it** (they share `r_i`). Mark the first as `is_adhika = 1`, the second as `is_adhika = 0` (the Nija month).
- Kshaya months are rare (about once in 19 to 141 years); detect and log them with a warning, and verify by hand. Do not silently renumber.
- Compare each year's computed month boundaries with the reference calendar (golden test L-3).

### 2.4 Mapping a civil date to its lunar month

The lunar month for a given civil date at sunrise = the lunation where `new_moon_jd <= sunrise_jd < next_new_moon_jd`. Store `lunar_month_idx` and `is_adhika` on `daily_panchang` (columns already exist in Part 1). Paksha comes from the tithi at sunrise (tithi 1..15 Shukla, 16..30 Krishna).

**Important:** a tithi can start in one lunar month and end in the next only around new-moon (Amavasai) boundaries. Always classify by the lunation containing the instant being tested (the kala instant), not by the civil date's sunrise, when a festival rule specifies a kala other than sunrise.

### 2.5 Tamil solar month to lunar month cross-reference (for display)

Expose a helper `lunarMonthFor(date, kala='sunrise')` and `tamilMonthFor(date)` so festival resolvers can ask either question. Include a config flag `adhika_festival_policy`: `nija_only` (default) or `both`.

### 2.6 Acceptance tests (L)

| ID | Test |
|---|---|
| L-1 | New moon and full moon instants for 2026 match the reference within 2 minutes. |
| L-2 | Every Tamil year (Chithirai 1 to Panguni end) has between 12 and 13 lunations; Adhika flags appear exactly where the reference calendar shows an Adhika month. |
| L-3 | `lunar_month_idx` for the 1st of each Gregorian month, 2024 to 2030, matches the reference calendar. |
| L-4 | Sankranti times for all 12 ingresses in 2026 match the reference within 1 minute. |
| L-5 | A synthetic test with injected `r_i == r_{i+1}` produces `is_adhika=1`, and the following lunation has the same index with `is_adhika=0`. |

---

## 3. Module K: Kala-Based Festival Resolution (Lunar and Solar)

### 3.1 Kala window definitions (single source of truth)

Compute per location per day: `sunrise`, `sunset`, `next_sunrise`, `dinamana = sunset - sunrise`, `ratrimana = next_sunrise - sunset`.

| Kala | Window |
|---|---|
| `sunrise` | the instant of sunrise |
| `pratahkala` | dinamana part 1 of 5 |
| `sangava` | dinamana part 2 of 5 |
| `madhyahna` | dinamana part 3 of 5 |
| `aparahna` | dinamana part 4 of 5 |
| `sayahna` | dinamana part 5 of 5 |
| `sunset` | the instant of sunset |
| `pradosha` | config `pradosha_mode`. Default `sunset_plus_3_night_muhurtas`: from sunset to sunset + 3 x (ratrimana/15). Alternative `tamil_traditional`: sunset - 90 min to sunset + 90 min. `reference_status = unverified`; settle by golden test K-4 |
| `nishita` | 8th of 15 equal night muhurtas (ratrimana/15 each) |
| `arunodaya` | sunrise - 96 min to sunrise (config `arunodaya_minutes`, default 96) |
| `brahma_muhurta` | sunrise - 96 min to sunrise - 48 min |
| `moonrise` | the instant of moonrise (`swe_rise_trans`, Moon) |
| `full_day` | sunrise to sunset |

Implement as a pure function `KalaWindows::for(DayContext $d): array` returning `[start, end]` pairs (instants collapse to zero-length).

### 3.2 Primitives

```php
// Duration of a panchang element inside a window, in seconds
function overlap(Segment $s, Window $w): int;
// Is element running at an instant?
function prevailsAt(Segment[] $segs, int $idx, Instant $t): bool;
// All civil dates (location-local) in a range with their DayContext
function days(Range $r, Location $l): iterable;
```

Tithi, nakshatra, yoga and karana segments come from the existing engine (Part 1 adapter). Cache them in `panchang_segments`.

### 3.3 Generic resolver

```
resolve(rule, year, location):
    months = candidate month ranges
        if rule.month_system == 'tamil':  Tamil month index range (from sankrantis)
        if rule.month_system == 'lunar':  lunations with lunar_month_idx == rule.month_idx and is_adhika == 0 (policy 2.5)
        if rule.month_idx is NULL:        every month
    candidates = []
    for each civil date d in months:
        W = KalaWindows::for(d)[rule.kala]
        match = tithi/nakshatra/vara conditions at/in W   # prevailsAt() for instants, overlap()>0 for windows
        if match: candidates.add({d, overlap_seconds, prevails_at_sunrise, ...})
    apply rule.tie_break_json in order (3.4) until exactly one remains per month-occurrence
    emit occurrences (+ duration_days expansion)
```

Group candidates into *occurrences* first (a monthly vratham has one per lunar month; a yearly festival has one). Tie-break picks one candidate **per occurrence**.

### 3.4 Tie-break vocabulary (`tie_break_json` is an ordered list)

| Token | Meaning |
|---|---|
| `prevails_at_kala` | keep days where the element prevails at the kala instant or overlaps the window |
| `max_overlap` | keep the day with the greatest overlap with the kala window |
| `first_day` | keep the earlier date |
| `second_day` | keep the later date |
| `prefer_nakshatra:<idx>` | prefer the day where the given nakshatra also overlaps the window |
| `prefer_tithi:<idx>` | prefer the day where the given tithi also overlaps the window |
| `prefer_prev_tithi_absent_at_arunodaya` | used by the Vaishnava Ekadasi option only |
| `fallback_next_dawn` | if nothing prevails at the kala, use the day on which the element begins |
| `log_note:<text>` | write the fallback reason to `festival_occurrences.note` |

Every fallback taken must write a `note` (for example "Tithi kshaya: no sunrise with Ekadasi; used madhyahna rule").

### 3.5 Seed rules (resolved using the engine above)

All rows below are `reference_status = unverified` until the golden tests in 3.7 pass; set to `corroborated` or `verified` only after a passing test against the reference calendar.

**Solar-calendar (Tamil month) festivals**

| Code | Rule | kala | tie-break |
|---|---|---|---|
| TAMIL_NEW_YEAR | SOLAR_DAY, tamil month 1, day 1 | sunrise | n/a |
| PONGAL | SOLAR_DAY, month 10 (Thai), day 1 | sunrise | n/a |
| BHOGI | day before PONGAL | sunrise | n/a |
| MATTU_PONGAL, KAANUM_PONGAL | PONGAL +1, +2 | sunrise | n/a |
| AADI_PERUKKU | SOLAR_DAY, month 4, day 18 | sunrise | n/a |
| AADI_PIRAPPU etc. | SANKRANTI, each month day 1 | sunrise | n/a |

**Nakshatra festivals (Tamil month)**

| Code | Month | Nakshatra | kala | tie-break |
|---|---|---|---|---|
| THAI_POOSAM | Thai (10) | Pushya (8) | sunrise | `prevails_at_kala`, `prefer_tithi:15`, `max_overlap`, `first_day` |
| AADI_KRITHIGAI | Aadi (4) | Krittika (3) | sunrise | `prevails_at_kala`, `max_overlap`, `first_day` |
| PANGUNI_UTHIRAM | Panguni (12) | Uttara Phalguni (12) | sunrise | `prevails_at_kala`, `prefer_tithi:15`, `max_overlap` |
| VAIKASI_VISAKAM | Vaikasi (2) | Vishakha (16) | sunrise | `prevails_at_kala`, `max_overlap` |
| MAASI_MAGAM | Maasi (11) | Magha (10) | sunrise | `prevails_at_kala`, `prefer_tithi:15`, `max_overlap` |
| ARUDRA_DARSHAN | Margazhi (9) | Ardra (6) | sunrise | `prevails_at_kala`, `max_overlap` |
| AADI_POORAM | Aadi (4) | Purva Phalguni (11) | sunrise | `prevails_at_kala`, `max_overlap` |
| KARTHIGAI_DEEPAM | Karthigai (8) | Krittika (3) | sayahna/sunset | `prevails_at_kala`, `prefer_tithi:15`, `max_overlap`, `fallback_next_dawn`, `log_note` |
| KARTHIGAI_MONTHLY | every Tamil month | Krittika (3) | sunrise | `prevails_at_kala`, `max_overlap` |

When a nakshatra prevails at sunrise on two days in the same Tamil month (possible when the month has 30 or more days), emit both unless `duration_days = 1` and the rule says otherwise. If a Tamil-month nakshatra never touches sunrise, use `fallback_next_dawn` and log.

**Lunar-month tithi festivals**

| Code | Lunar month (amanta) | Tithi | kala | tie-break |
|---|---|---|---|---|
| VINAYAKA_CHATURTHI | Bhadrapada (6) | Shukla 4 | madhyahna | `prevails_at_kala`, `first_day` |
| GOKULASHTAMI (Smartha) | Shravana (5) | Krishna 8 (idx 23) | nishita | `prevails_at_kala`, `max_overlap`, `first_day` |
| SRI_JAYANTHI (Vaishnava, optional) | Shravana (5) | Krishna 8 with Rohini | nishita | `prevails_at_kala`, `prefer_nakshatra:4`, `max_overlap` |
| SRI_RAMA_NAVAMI | Chaitra (1) | Shukla 9 | madhyahna | `prevails_at_kala`, `max_overlap` |
| MAHA_SHIVARATRI | Magha (11) | Krishna 14 (idx 29) | nishita | `prevails_at_kala`, `max_overlap`, `first_day` |
| NAVARATRI_START | Ashwayuja (7) | Shukla 1 | sunrise | `prevails_at_kala`, `first_day` |
| SARASWATHI_POOJA | Ashwayuja (7) | Shukla 9 | aparahna | `prevails_at_kala`, `max_overlap` |
| VIJAYADASAMI | Ashwayuja (7) | Shukla 10 | aparahna | `prevails_at_kala`, `prefer_nakshatra:22`, `max_overlap` |
| VAIKUNTA_EKADASI | Margashirsha (9) | Shukla 11 | sunrise | Smartha Ekadasi rule (3.6) |
| SOORASAMHARAM / SKANDA_SASHTI | Kartika (8) or Ashwayuja (7), per Tamil usage; resolve by Tamil month Aippasi | Shukla 6 | madhyahna | `prevails_at_kala`, `prefer_tithi:5`, `max_overlap` |
| CHITRA_POURNAMI | Chaitra (1) | Pournami (15) | sunrise | `prevails_at_kala`, `max_overlap` |

Tithi indices are 1..30 (1 to 15 Shukla, 16 to 30 Krishna; Pournami = 15, Amavasai = 30). Nakshatra index 4 = Rohini, 22 = Shravana (Thiruvonam).

**Deepavali set (multi-day)**

| Code | Rule | kala | tie-break |
|---|---|---|---|
| NARAKA_CHATURDASHI (Tamil Deepavali day, oil bath) | Krishna 14 (idx 29) in Aippasi/Ashwayuja | arunodaya | `prevails_at_kala`, `first_day`, `log_note` |
| LAKSHMI_PUJA (optional) | Amavasai (30) | pradosha | `prevails_at_kala`, `max_overlap` |
| DEEPAVALI_DAY | Tamil Deepavali = NARAKA_CHATURDASHI day | | |

The agent must keep `DEEPAVALI_DAY` configurable (`tamil_deepavali = naraka_chaturdashi | amavasai`) because calendars disagree in some years; mark `unverified`.

**Monthly vrathams**

| Code | Rule | kala | tie-break |
|---|---|---|---|
| PRADOSHAM | Tithi 13 and 28 (both pakshas) | pradosha | `prevails_at_kala`, `max_overlap`, `first_day` |
| SANKATAHARA_CHATURTHI | Tithi 19 (Krishna Chaturthi) | moonrise | `prevails_at_kala`, `max_overlap`, `first_day` |
| EKADASI | Tithi 11 and 26 | sunrise | Smartha Ekadasi rule (3.6) |
| SASHTI | Tithi 6 and 21 | madhyahna | `prevails_at_kala`, `prefer_tithi:5` for Shukla, `max_overlap` |
| AMAVASAI / POURNAMI | Tithi 30 / 15 | sunrise (flag only) | `prevails_at_kala`, `max_overlap`; also record exact tithi start/end |
| SIVARATHIRI_MONTHLY | Tithi 29 | nishita | `prevails_at_kala`, `max_overlap` |
| SPECIAL AMAVASAI | AADI_AMAVASAI (Aadi), THAI_AMAVASAI (Thai), MAHALAYA_AMAVASAI (Purattasi) | sunrise | `prevails_at_kala`, `max_overlap` |

### 3.6 Ekadasi rules (`tradition` option)

```
smartha (default):
    candidates = days where Ekadasi (tithi 11 or 26) prevails at sunrise
    if 2 candidates: take the first
    if 0 candidates: fallback -> day on which Ekadasi overlaps madhyahna the most; log_note "kshaya"

vaishnava (option):
    reject any candidate where Dashami (tithi 10 or 25) is still running at arunodaya start..end
    # If Dashami overlaps arunodaya on day D, observe the next day (Dwadashi-day fast)
    if the Ekadasi-prevailing day is rejected: next day, log_note "dashami viddha"
```

Both flagged `unverified` until golden test K-5 passes.

### 3.7 Tests (K)

| ID | Test |
|---|---|
| K-1 | For the chosen reference year, every row in the "major festivals" list (Puthandu, Pongal, Thai Poosam, Maha Shivaratri, Panguni Uthiram, Chitra Pournami, Vaikasi Visakam, Aadi Perukku, Aadi Krithigai, Varalakshmi Viratham, Vinayaka Chaturthi, Gokulashtami, Navaratri start, Saraswathi Pooja, Vijayadasami, Deepavali, Karthigai Deepam, Vaikunta Ekadasi, Arudra Darshan) matches the reference date. |
| K-2 | All Pradosham and Ekadasi dates for one full year match the reference. |
| K-3 | Edge tests: tithi vriddhi (tithi prevailing at two sunrises), tithi kshaya (prevailing at none), nakshatra not at sunrise, festival near an Adhika month. Each must produce a `note` explaining the fallback used. |
| K-4 | Pradosha window calibration: for 12 Pradosham dates where candidates differ under the two `pradosha_mode` values, record which mode agrees with the reference; set the default accordingly and update `reference_status`. |
| K-5 | Smartha Ekadasi matches the reference for all 24 Ekadasis of a year. |
| K-6 | Determinism: running `festivals:year` twice produces identical output (idempotent upsert). |

Any mismatch is reported in a diff file (`tests/reports/festival_diff_<year>.csv`) rather than failing silently.

---

## 4. Module T: Gowri, Nalla Neram, Varjyam, Amrit Kalam, Durmuhurtham

### 4.1 Gowri Panchangam (status: `verified` against Drik daily output)

**Division:** day = sunrise to sunset in 8 equal parts; night = sunset to next sunrise in 8 equal parts. Every segment has a name and a quality.

**Names and quality**

| Name | Quality label | Good/bad |
|---|---|---|
| Uthi | Good | good |
| Amirdha | Best | good |
| Rogam | Evil | bad |
| Laabam | Gain | good |
| Dhanam | Wealth | good |
| Sugam | Good | good |
| Soram | Bad | bad |
| Visham | Bad | bad |

**Day sequences (segments 1 to 8, from sunrise)**

| Weekday | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 |
|---|---|---|---|---|---|---|---|---|
| Sunday | Uthi | Amirdha | Rogam | Laabam | Dhanam | Sugam | Soram | Visham |
| Monday | Amirdha | Visham | Rogam | Laabam | Dhanam | Sugam | Soram | Uthi |
| Tuesday | Rogam | Laabam | Dhanam | Sugam | Soram | Uthi | Visham | Amirdha |
| Wednesday | Laabam | Dhanam | Sugam | Soram | Visham | Uthi | Amirdha | Rogam |
| Thursday | Dhanam | Sugam | Soram | Uthi | Amirdha | Visham | Rogam | Laabam |
| Friday | Sugam | Soram | Uthi | Visham | Amirdha | Rogam | Laabam | Dhanam |
| Saturday | Soram | Uthi | Visham | Amirdha | Rogam | Laabam | Dhanam | Sugam |

**Night sequences (segments 1 to 8, from sunset)**

| Weekday | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 |
|---|---|---|---|---|---|---|---|---|
| Sunday | Dhanam | Sugam | Soram | Visham | Uthi | Amirdha | Rogam | Laabam |
| Monday | Sugam | Soram | Uthi | Amirdha | Visham | Rogam | Laabam | Dhanam |
| Tuesday | Soram | Uthi | Visham | Amirdha | Rogam | Laabam | Dhanam | Sugam |
| Wednesday | Uthi | Amirdha | Rogam | Laabam | Dhanam | Sugam | Soram | Visham |
| Thursday | Amirdha | Visham | Rogam | Laabam | Dhanam | Sugam | Soram | Uthi |
| Friday | Rogam | Laabam | Dhanam | Sugam | Soram | Uthi | Visham | Amirdha |
| Saturday | Laabam | Dhanam | Sugam | Soram | Uthi | Visham | Amirdha | Rogam |

**Structural observations the agent can use as sanity checks (not as the source of the data):**
- In every day sequence, **Visham falls in the Rahu Kalam segment** (Sunday 8th, Monday 2nd, Tuesday 7th, Wednesday 5th, Thursday 6th, Friday 4th, Saturday 3rd). Add a unit test asserting this for all 7 days.
- Ignoring Visham, the remaining 7 names follow the weekday-lord order Uthi (Sun), Amirdha (Moon), Rogam (Mars), Laabam (Mercury), Dhanam (Jupiter), Sugam (Venus), Soram (Saturn), starting from the weekday's own lord for the day sequence.

**Source status per cell group**

| Group | Status |
|---|---|
| All 7 day sequences | `verified` (multiple published days per weekday) |
| Night: Monday, Tuesday, Friday, Saturday, Thursday | `verified` (published days; remaining tail cells follow the cycle) |
| Night: Sunday | `corroborated` (first five segments published on two dates; last three follow the cycle) |
| Night: Wednesday | `corroborated` (one source; matches the weekday-lord start rule) |

Seed exactly as above. After seeding, the golden test (4.6) will confirm or flag the corroborated rows.

**Implementation**

```php
function gowri(DayContext $d): array {
    $dayLen   = ($d->sunset - $d->sunrise) / 8;
    $nightLen = ($d->nextSunrise - $d->sunset) / 8;
    // rows from gowri_rules where weekday = $d->weekday
    // emit 16 segments {period, no, name, quality, start, end}
}
```

Night segments belong to the sunrise-date's panchang day and run past midnight into the next civil date; tag them `crosses_midnight` where applicable.

### 4.2 Varjyam / Nakshatra Thyajyam (status: `verified`, Drik primary table)

**Rule:** For each nakshatra, Varjyam is 4 ghatis (= 4/60 of the nakshatra's angular span = 0°53'20") starting at ghati `g` (1-indexed from the nakshatra's start). Locate it by **Moon longitude**, not by clock time:

```
nakshatraSpan   = 13°20' = 13.333333…°
start_long(n)   = (n-1) * nakshatraSpan + (g_n - 1) * (nakshatraSpan / 60)
end_long(n)     = start_long(n) + 4 * (nakshatraSpan / 60)      # = +0°53'20"
```

Find the instants when the sidereal Moon crosses `start_long` and `end_long` with the root finder. A sunrise-to-next-sunrise panchang day can contain two windows; emit all windows whose start falls inside `[sunrise, next_sunrise)`. A window that begins before sunrise and ends after it belongs to the previous panchang day if it started there (do not split it).

**Seed `ref_nakshatra_varjyam` (nakshatra idx, start ghati `g`):**

| idx | Nakshatra (Tamil name per Drik) | g | idx | Nakshatra | g |
|---|---|---|---|---|---|
| 1 | Aswini | 51 | 15 | Swaathi | 15 |
| 2 | Bharani | 25 | 16 | Visaakam | 15 |
| 3 | Karthigai | 31 | 17 | Anusham | 11 |
| 4 | Rohini | 41 | 18 | Kettai | 15 |
| 5 | Mrigasheersham | 15 | 19 | Moolam | 57 |
| 6 | Thiruvaathirai | 22 | 20 | Pooraadam | 25 |
| 7 | Punarpoosam | 31 | 21 | Uthiraadam | 21 |
| 8 | Poosam | 21 | 22 | Thiruvonam | 11 |
| 9 | Aayilyam | 33 | 23 | Avittam | 11 |
| 10 | Makam | 31 | 24 | Chathayam | 19 |
| 11 | Pooram | 21 | 25 | Poorattathi | 17 |
| 12 | Uthiram | 19 | 26 | Uthirattathi | 25 |
| 13 | Hastham | 22 | 27 | Revathi | 31 |
| 14 | Chithirai | 21 | | | |

(Table values are the first number of Drik's "Tyajya Ghatis" ranges; each window is 4 ghatis, so Aswini is "51 to 54", Moolam is "57 to 60".)

**Self-check test (T-1):** for each nakshatra, the computed `start_long` must equal Drik's published "Moon Zodiac Begins" within 1 arc-second. Examples: Aswini 11°06'40" Aries; Bharani 18°40'00" Aries; Karthigai 03°20'00" Taurus; Revathi 23°20'00" Pisces. Note that Drik's printed "Moon Zodiac Ends" for Uthirattathi (09°33'40") looks like a typo; the computed value is 09°33'20". Compute the end, do not copy it.

### 4.3 Amrit Kalam (status: `needs_calibration`)

I could not obtain a reliable per-nakshatra Amrit Kalam table, and the secondary sources conflict (window lengths of 48, 90 and 96 minutes are all quoted). **Do not seed values from memory.**

Implement the same Moon-longitude mechanism as Varjyam with a separate table:

```sql
CREATE TABLE ref_nakshatra_amrit (
  nakshatra_idx TINYINT PRIMARY KEY,
  start_ghati TINYINT NULL,            -- 1-indexed, NULL until calibrated
  length_ghatis TINYINT NOT NULL DEFAULT 4,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'needs_calibration',
  calibration_samples INT NOT NULL DEFAULT 0,
  source VARCHAR(255) NULL
);
```

**Calibration procedure (`bin/panchang calibrate:amrit --csv=samples.csv`)**

1. The owner supplies `samples.csv` with columns: `date, location, nakshatra_idx, nak_start_local, nak_end_local, amrit_start_local, amrit_end_local` taken from the chosen reference calendar (at least 3 samples per nakshatra, 81+ rows; use the reference for validation, do not redistribute it).
2. For each sample compute `fraction = (amrit_start - nak_start) / (nak_end - nak_start)` and `ghati = round(fraction * 60) + 1`.
3. For each nakshatra, require all samples to agree within +/-1 ghati; otherwise report the nakshatra as `inconsistent` and leave it uncalibrated.
4. Write the agreed `start_ghati`, measure `length_ghatis` from `(amrit_end - amrit_start)/(nak_end - nak_start) * 60` (round; expect 4), and set `reference_status = verified` with `calibration_samples`.
5. Until a nakshatra is calibrated, the daily output omits Amrit Kalam for that nakshatra and adds `"amrit_kalam": null, "warnings": ["Amrit Kalam table not calibrated"]`.

### 4.4 Durmuhurtham (status: `corroborated` for the proposed table)

Two web sources disagree:
- A fixed-clock traditional table (Sunday ~4:00 PM, Monday ~12:00 PM, Tuesday ~8:00 AM and ~11:00 PM, Wednesday ~11:00 AM, Thursday ~9:30 AM and ~2:30 PM, Friday ~8:00 AM, Saturday ~7:30 AM) is consistent with the slot table below (approximate clock values for a 6:00 to 18:00 day).
- An AI-generated SEO site claims a different slot table (Sunday 6th; Monday 7th and 15th; Tuesday 7th; and so on) that **contradicts** the fixed-clock table and the traditional Tamil practice, and quotes the same slots for different weekdays inconsistently. **Do not use it.**

Default seed (`period_rules.rule_code = 'DURMUHURTHAM'`, `divisor = 15`, slot counted from sunrise, `reference_status = corroborated`):

| Weekday | Day slots (of 15) |
|---|---|
| Sunday | 14 |
| Monday | 9, 12 |
| Tuesday | 4 |
| Wednesday | 8 |
| Thursday | 6, 12 |
| Friday | 4, 9 |
| Saturday | 1 |

Tuesday night variant: **do not seed** (leave out until a reference confirms it).

Test T-4 must compare computed Durmuhurtham windows with the reference calendar for at least 3 dates per weekday (21 dates). Any weekday that fails keeps `reference_status = unverified` and is flagged in outputs.

### 4.5 Nalla Neram

Two modes via `nalla_neram_mode`:

**`gowri_derived` (default):**
```
good   = day and night Gowri segments with quality 'good'
exclude = Rahu Kalam, Yamagandam, Kuligai, Durmuhurtham, Varjyam
windows = good minus exclude  (interval subtraction)
drop windows shorter than nalla_neram_min_minutes (default 20)
label each with the Gowri name it came from
```
Because Visham always falls inside Rahu Kalam, Rahu rarely removes anything else. Yamagandam, Kuligai and Varjyam will.

**`fixed_weekday_table`:** traditional Tamil calendars print a fixed clock table of Nalla Neram windows per weekday (for example, Monday morning and evening windows). **Do not invent this table.** Create the empty table below, implement the loader and the mode switch, and have the owner populate it from the chosen reference calendar:

```sql
CREATE TABLE nalla_neram_fixed (
  weekday TINYINT NOT NULL,
  is_night TINYINT(1) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'needs_calibration',
  source VARCHAR(255) NULL,
  PRIMARY KEY (weekday, is_night, start_time)
);
```

If the mode is `fixed_weekday_table` and the table has no rows for a weekday, fall back to `gowri_derived` and add a warning.

### 4.6 Tests (T)

| ID | Test |
|---|---|
| T-1 | Varjyam start longitudes for all 27 nakshatras match Drik's "Moon Zodiac Begins" within 1 arc-second. |
| T-2 | Gowri name-sequence golden tests (table below); times must equal exactly 1/8 of the real day or night length. |
| T-3 | Structural test: Visham occupies the Rahu Kalam segment in all 7 day sequences. |
| T-4 | Durmuhurtham: 21 reference dates (3 per weekday) compared with the reference calendar. |
| T-5 | Varjyam daily windows for 30 consecutive days compared with the reference within 2 minutes. |
| T-6 | Nalla Neram windows never overlap Rahu, Yama, Kuligai, Durmuhurtham or Varjyam. |
| T-7 | Amrit Kalam: calibration script runs on a sample CSV; uncalibrated nakshatras yield `null` plus a warning. |

**Gowri golden fixtures (compare the sequence of names; clock times differ by location)**

| Date | Weekday | Day sequence checked | Night sequence checked |
|---|---|---|---|
| 2025-04-01 | Tue | all 8 | all 8 |
| 2025-11-25 | Tue | all 8 | all 8 |
| 2026-03-06 | Fri | all 8 | all 8 |
| 2026-04-06 | Mon | all 8 | all 8 |
| 2026-08-24 | Mon | segments 2 to 8 | segments 1 to 6 |
| 2026-01-03 | Sat | all 8 | segments 1 to 7 |
| 2027-01-31 | Sun | all 8 | segments 1 to 5 |
| 2026-11-12 | Thu | segment 1 | segments 1 to 6 |
| 2025-04-02 | Wed | all 8 | not checked |

---

## 5. Module B: Chandrashtama, Chandra Balam, Tara Balam

### 5.1 Chandra (Moon) rasi transitions

Store the instants when the sidereal Moon enters each rasi.

```sql
CREATE TABLE chandra_transitions (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  jd_ut DOUBLE NOT NULL UNIQUE,
  utc_dt DATETIME NOT NULL,
  rasi_idx TINYINT NOT NULL,            -- rasi entered, 1=Mesha..12=Meena
  engine_version VARCHAR(20) NOT NULL
);
```

Generate by root-finding Moon longitude crossing multiples of 30° (about 13 ingresses per sidereal month). For any panchang day (sunrise to next sunrise) derive `moon_rasi_segments = [{rasi_idx, start, end}]` (one or two entries).

### 5.2 Chandrashtama

The Moon is in the 8th rasi counted from the person's birth rasi (Moon sign).

```
chandrashtama_birth_rasi(moon_rasi) = ((moon_rasi - 1 - 7) mod 12) + 1        # equivalently (moon_rasi + 4) mod 12 + 1
```
Check: Moon in Scorpio (8) gives birth rasi 1 (Aries), since Aries + 7 = Scorpio.

Daily output:
```json
"chandrashtama": [
  {"birth_rasi": 1, "from": "...", "to": "..."},
  {"birth_rasi": 2, "from": "...", "to": "..."}
]
```
(One entry per Moon-rasi segment in the panchang day.)

### 5.3 Chandra Balam

For birth rasi `b` and Moon rasi `m`: `house = ((m - b) mod 12) + 1`.

Config (`reference_status = corroborated`; the classical rule):

| Setting | Default |
|---|---|
| `chandra_balam_good_houses` | 1, 3, 6, 7, 10, 11 |
| `chandra_balam_bad_houses` | 4, 8, 12 |
| `chandra_balam_neutral_houses` | 2, 5, 9 |
| `chandra_balam_neutral_good_in_shukla` | false |

Daily output: for each of the 12 birth rasis, a time-segmented list `[{house, quality, from, to}]`. Compute from `moon_rasi_segments`; no extra astronomy is needed.

### 5.4 Tara Balam

For birth nakshatra `b` (1..27) and current nakshatra `c` (1..27):

```
count   = ((c - b) mod 27) + 1               # 1..27, counting the birth star as 1
tara_no = ((count - 1) mod 9) + 1            # 1..9
```

| tara_no | Name | Default quality |
|---|---|---|
| 1 | Janma | bad (config `tara_janma_quality`, default `bad`) |
| 2 | Sampat | good |
| 3 | Vipat | bad |
| 4 | Kshema | good |
| 5 | Pratyak | bad |
| 6 | Sadhana | good |
| 7 | Naidhana (Vadha) | bad |
| 8 | Mitra | good |
| 9 | Parama Mitra | good |

The published rule used here: remainder 2, 4, 6, 8, 9 (or 0) is good; 1, 3, 5, 7 is bad. `reference_status = corroborated`.

Daily output: for each nakshatra segment in the day, emit the 27-element array `tara_by_birth_star[27] = {tara_no, quality}`. Do not persist the 27x segments per day in the DB (derive on demand from `panchang_segments`).

### 5.5 API

```
GET /api/v1/balam?date=YYYY-MM-DD&location_id=&birth_rasi=&birth_nakshatra=
```
Returns the Chandrashtama, Chandra Balam and Tara Balam segments for that person for the day; `birth_rasi` and `birth_nakshatra` are optional, and without them the endpoint returns the all-12 and all-27 tables.

### 5.6 Tests (B)

| ID | Test |
|---|---|
| B-1 | Moon ingress times for one month match the reference within 2 minutes. |
| B-2 | Chandrashtama mapping test over all 12 Moon rasis. |
| B-3 | Chandra Balam table for 5 reference dates matches the reference calendar's Chandrabalam page. |
| B-4 | Tara Balam: worked examples. Birth star Uttara Ashadha (21), current Ashwini (1): count = ((1-21) mod 27)+1 = 8, tara 8 (Mitra, good). Birth star Ashwini (1), current Uttara Ashadha (21): count 21, tara_no 3 (Vipat, bad). |
| B-5 | When a day has two nakshatras, the Tara arrays carry two time segments each. |

---

## 6. Module M: Muhurtham Finder

### 6.1 Scope and honesty

All event rule sets below are general traditional rules and are seeded with `reference_status = unverified` per the owner's decision. The finder must always surface `warnings` that say so, and must not describe a result as "recommended by tradition" without that warning.

### 6.2 Schema additions

```sql
ALTER TABLE muhurtham_rules
  ADD COLUMN scope ENUM('day','window') NOT NULL DEFAULT 'day',
  ADD COLUMN tradition VARCHAR(40) NOT NULL DEFAULT 'general';

CREATE TABLE muhurtham_event_config (
  event_type_id INT PRIMARY KEY,
  min_window_minutes SMALLINT NOT NULL DEFAULT 30,
  allow_adhika TINYINT(1) NOT NULL DEFAULT 0,
  use_balam TINYINT(1) NOT NULL DEFAULT 1,           -- Chandra/Tara balam when birth data supplied
  use_lagna TINYINT(1) NOT NULL DEFAULT 0,
  rule_set_version VARCHAR(20) NOT NULL DEFAULT 'general-0',
  FOREIGN KEY (event_type_id) REFERENCES muhurtham_event_types(id)
);

CREATE TABLE muhurtham_blackouts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_type_id INT NULL,                -- NULL = applies to all events
  name VARCHAR(100) NOT NULL,
  rule_type ENUM('tamil_month','date_range_by_sun_nakshatra','lunar_month','adhika','custom') NOT NULL,
  params_json JSON NOT NULL,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified'
);
```

### 6.3 Input and output

```php
find(string $eventCode, string $from, string $to, int $locationId, array $opts = []): MuhurthamResult[]
// $opts: birth_rasi_1, birth_nakshatra_1, birth_rasi_2, birth_nakshatra_2 (e.g. bride/groom),
//        allowed_weekdays[], excluded_tamil_months[], earliest_time, latest_time,
//        use_lagna (bool), tradition ('general'), include_unverified (default true)
```

```json
{
  "date": "2027-02-10",
  "score": 74,
  "windows": [{"start": "...", "end": "...", "labels": ["Gowri Amirdha","Abhijit"]}],
  "reasons":   ["Nakshatra Hastham: preferred (+10)", "Weekday Wednesday: preferred (+6)"],
  "penalties": ["Tithi Ashtami: avoided (-8)"],
  "hard_rejects": [],
  "warnings": ["Uses unverified rule set: MARRIAGE general-0"],
  "reference_status": "unverified"
}
```

### 6.4 Algorithm

```
for each day d in range (location-local, sunrise-based):
    ctx = DailyPanchang + segments + timings

    # 1. Day-level hard gates (any failure -> reject with reason)
    - lunar month is Adhika and event.allow_adhika == 0
    - blackout rules (6.6) match
    - any rule with effect 'forbid' matches the day's governing elements (see 6.5)
    - if balam enabled and birth data supplied: Chandra Balam bad AND Tara Balam bad for the candidate window -> window rejected (day kept if other windows remain)

    # 2. Day score
    score = sum(weight of matching 'prefer'/'avoid' rules)  (prefer > 0, avoid < 0)

    # 3. Windows
    candidates = Nalla Neram windows (4.5)
    remove: Rahu, Yama, Kuligai, Durmuhurtham, Varjyam
    optionally add bonus windows: Abhijit (+), Amrit Kalam (+, only if calibrated)
    if balam supplied: remove spans where Chandra/Tara balam is bad (for each supplied person)
    if lagna enabled: intersect with favourable Lagna spans (6.7)
    drop windows < min_window_minutes
    if none remain: day rejected ('no clean window')

    # 4. Emit
sort by score desc, then date asc
```

### 6.5 Which element governs the day

Because tithi and nakshatra change during a day, evaluate each rule against the **elements prevailing during the candidate window**, not only at sunrise. Implement `elementsDuring(Window)` returning the list of tithi/nakshatra/yoga/karana segments overlapping the window. A `forbid` rule rejects only the sub-window where the forbidden element is running; the rest of the day can still qualify. `scope='day'` rules (weekday, Tamil month, lunar month) apply to the whole day.

### 6.6 Seed event rule sets (all `unverified`, `tradition = 'general'`)

Seed exactly these and no more; additional traditions come from CSV imports (6.8).

**MARRIAGE (Vivaha)**
- Prefer nakshatras: Rohini (4), Mrigashira (5), Magha (10), Uttara Phalguni (12), Hasta (13), Swati (15), Anuradha (17), Moola (19), Uttara Ashadha (21), Uttara Bhadrapada (26), Revati (27). Weight +10 each.
- Prefer tithis: 2, 3, 5, 7, 10, 11, 13 and their Krishna equivalents where applicable (indices 2, 3, 5, 7, 10, 11, 13 in Shukla; 17, 18, 20, 22, 25, 26, 28 in Krishna). Weight +6 for Shukla, +3 for Krishna.
- Forbid: Amavasai (tithi 30). Avoid (not forbid): Rikta tithis 4, 9, 14 and 19, 24, 29 at weight -10; Ashtami (8, 23) at weight -8. Pournami (15) is neutral.
- Prefer weekdays: Monday, Wednesday, Thursday, Friday (+6); Saturday neutral; Sunday and Tuesday avoid (-6).
- Avoid yogas flagged bad in `ref_yogas` (weight -8); avoid Vishti karana (-10).
- Blackout: Adhika masa (forbid). Tamil-month policy defaults: avoid Aadi, Purattasi and Margazhi (weight -15 each, `avoid`, not forbid); all other months neutral. Make this a per-request override (`opts.excluded_tamil_months`).

**GRIHA_PRAVESAM**
- Prefer nakshatras: Rohini (4), Mrigashira (5), Uttara Phalguni (12), Chitra (14), Anuradha (17), Uttara Ashadha (21), Dhanishta (23), Shatabhisha (24), Uttara Bhadrapada (26), Revati (27). +10 each.
- Prefer tithis: 2, 3, 5, 7, 10, 11, 13 (+6); avoid Rikta tithis (-10) and Amavasai (-10).
- Prefer weekdays: Monday, Wednesday, Thursday, Friday (+6); avoid Tuesday, Saturday, Sunday (-6).
- Blackout: Adhika masa (forbid). Avoid Aadi, Purattasi, Margazhi (-15).

**NAMAKARANAM, ANNAPRASANA, KARNA_VEDHA, UPANAYANAM, VEHICLE, BUSINESS_START, LAND_PURCHASE, SEEMANTHAM, VIDYARAMBHAM, TRAVEL_START**
- Create the event types and an empty rule set, plus a shared "baseline" rule group applied to every event: avoid Rikta tithis (-6), avoid Amavasai (-8), avoid Vishti karana (-10), prefer Monday/Wednesday/Thursday/Friday (+4), avoid bad yogas (-6), Adhika masa avoid (-10, not forbid, for these minor events).
- The result `warnings` for these events must say: "No event-specific rules loaded; baseline rules only."

### 6.7 Lagna windows (optional, `use_lagna`)

Compute the ascendant sign through the day with `swe_houses` (sidereal), giving Lagna ingress instants per sign (12 spans, 1.5 to 2.5 hours each at Tamil latitudes). A configurable per-event favourable Lagna set (`lagna_prefer` rules) selects windows. Default for MARRIAGE (`unverified`): Rishabha, Mithuna, Kataka, Simha, Tula, Dhanus, Meena. Optionally reject a window if a malefic (Sun, Mars, Saturn, Rahu, Ketu) occupies the 8th house from the Lagna; this needs planetary positions and is a phase-2 option (`use_8th_house_check`, default `false`).

### 6.8 Importing other traditions

Provide `bin/panchang import:muhurtham-rules --csv=file.csv` with columns `event_code, tradition, factor, value_idx, effect, weight, scope, source, reference_status`. The importer validates indexes (nakshatra 1..27, tithi 1..30, weekday 0..6, month 1..12), refuses unknown event codes, and writes `reference_status` exactly as provided (default `unverified`). The finder accepts `opts.tradition` and loads only that tradition's rules.

### 6.9 Tests (M)

| ID | Test |
|---|---|
| M-1 | A synthetic day with an Amavasai tithi for MARRIAGE with Adhika masa forbids as expected and returns `hard_rejects`. |
| M-2 | Windows never overlap Rahu, Yamagandam, Kuligai, Durmuhurtham or Varjyam. |
| M-3 | If a tithi changes mid-day from allowed to avoided, the window is cut at the transition. |
| M-4 | With birth data supplied, windows where both Chandra and Tara Balam are bad are removed; with no birth data, no balam filtering happens. |
| M-5 | Output always contains `warnings` and `reference_status = unverified` for seeded rules; importing a CSV row marked `verified` changes the status for results that depend only on verified rules. |
| M-6 | Scoring determinism: same input yields identical ordered output. |
| M-7 | Performance: a 365-day search with 2 birth profiles runs in under 5 seconds with a warm cache. |

---

## 7. Module E: Month and Year Exports

### 7.1 Data builders

```
MonthGridBuilder::build(year, month, locationId, options): MonthGrid
YearBuilder::build(tamilOrGregorianYear, locationId, options): YearData
```

`options`: `lang` (`ta`, `en`, `both`), `calendar` (`gregorian` or `tamil`), `include` (list of `tithi`, `nakshatra`, `rahu`, `gowri`, `festivals`, `muhurtham_days`), `week_start` (`sun` or `mon`).

**MonthGrid JSON contract**

```json
{
  "meta": {"month": 12, "year": 2026, "tamil_months": ["Karthigai","Margazhi"], "tamil_year": "Parabhava", "location": {...}, "engine_version": "...", "config_hash": "...", "generated_at": "..."},
  "weeks": [
    [ {"date": "2026-12-06", "tamil_date": {"month": "Karthigai", "day": 21},
       "tithi": {"name": "...", "end": "..."}, "nakshatra": {"name": "...", "end": "..."},
       "rahu_kalam": {"start": "...", "end": "..."},
       "festivals": [{"code": "...", "name_ta": "...", "name_en": "...", "reference_status": "unverified"}],
       "flags": ["amavasai","pournami","ekadasi","pradosham","muhurtham_day"],
       "footnotes": [1]
     }, ... ]
  ],
  "footnotes": [{"no": 1, "text": "Festival date uses an unverified rule."}]
}
```

### 7.2 Formats

| Format | Implementation |
|---|---|
| JSON | `JsonExporter` writes the contracts above. Stable key order; UTF-8; Tamil in `name_ta`. |
| CSV | One row per day: date, weekday, Tamil date, tithi, nakshatra, yoga, karana, sunrise, sunset, Rahu, Yama, Kuligai, Durmuhurtham, Varjyam, festivals (joined with ` | `). Header row in the chosen language. |
| ICS | RFC 5545 all-day `VEVENT`s for festivals; optional timed events for Pradosham and Rahu Kalam. `UID = <festival_code>-<date>@<your-domain>` (stable across regenerations). `SUMMARY` in Tamil or English per `lang`. Add `X-REFERENCE-STATUS`. Include `CALSCALE:GREGORIAN`, `X-WR-TIMEZONE`. |
| HTML | Server-rendered month grid (Tamil-calendar style: large Gregorian date, Tamil date in the corner, tithi/nakshatra lines, festival text, Rahu Kalam). Print CSS for A4 landscape. |
| PDF | Feed `PdfDataBuilder` output to a PHP library (mPDF or TCPDF). Embed **Noto Sans Tamil** (or equivalent) and verify Tamil shaping renders correctly (conjuncts, vowel signs). One page per month plus a festivals summary page. |

### 7.3 CLI and API

```
php bin/panchang export:month --year=2026 --month=12 --location=1 --format=html|json|csv|pdf --lang=ta
php bin/panchang export:year  --year=2027 --calendar=tamil|gregorian --location=1 --format=json|csv|ics|pdf
php bin/panchang export:ics   --year=2027 --location=1 --include=festivals,pradosham,ekadasi

GET /api/v1/export/month?year=&month=&location_id=&format=&lang=
GET /api/v1/export/year?year=&calendar=&location_id=&format=
```

Year definition: `calendar=tamil` runs Chithirai 1 to the last day of Panguni of the given Tamil year; `calendar=gregorian` runs 1 January to 31 December.

### 7.4 Caching and invalidation

- Cache key: `(location_id, year, month, format, lang, include_hash, engine_version, config_hash)`.
- `config_hash` = hash of all settings in Part 1 section 2 plus `tradition` and `pradosha_mode`; changing any setting invalidates caches.
- A year export must complete in under 60 seconds cold and under 3 seconds from a warm `daily_panchang` cache for one location.

### 7.5 Footnote rule

If any displayed item has `reference_status` other than `verified`, mark it with a footnote and list the reason at the bottom of the page (HTML/PDF) and in `meta.warnings` (JSON/CSV/ICS description).

### 7.6 Tests (E)

| ID | Test |
|---|---|
| E-1 | JSON schema validation for month and year outputs (JSON Schema files in `tests/schemas/`). |
| E-2 | CSV opens correctly in a spreadsheet with Tamil characters (UTF-8 with BOM option `--bom`). |
| E-3 | ICS validates with an RFC 5545 validator; re-exporting yields identical UIDs. |
| E-4 | PDF snapshot test: Tamil text present and not replaced by boxes (check embedded font and extracted text). |
| E-5 | Month boundaries: a month that spans two Tamil months shows the correct Tamil date on every day, including the sankranti day. |
| E-6 | Unverified items always carry footnotes in HTML/PDF. |

---

## 8. Cross-Module Acceptance Checklist

| Check | Pass condition |
|---|---|
| Part 1 phases 1 to 3 | Already implemented per owner; regression tests green. |
| L | Tests L-1 to L-5 pass. |
| K | K-1 to K-6 pass; mismatch report generated for all remaining differences. |
| T | T-1 to T-7 pass; `reference_status` updated for every seeded row. |
| B | B-1 to B-5 pass. |
| M | M-1 to M-7 pass; every result carries warnings. |
| E | E-1 to E-6 pass; all five formats generated for one month and one year. |
| Docs | `docs/reference_status.md` lists every table, its status, source and date checked. |
| Idempotency | All generators re-runnable with upsert semantics. |

---

## 9. Delivery Order

1. **Schema deltas and `reference_status` plumbing** (section 1), warning propagation.
2. **Module L** (lunations, sankrantis, lunar month index), since K and M depend on it.
3. **Module T** (Gowri, Varjyam, Durmuhurtham seed + tests, Nalla Neram derived mode, Amrit calibration tooling).
4. **Module B** (Moon ingresses, Chandrashtama, Chandra and Tara Balam).
5. **Module K** (kala windows, generic resolver, tie-breaks, seed rules, golden tests, diff reports).
6. **Module M** (rule loader, scoring, windows, balam filtering, CSV importer).
7. **Module E** (builders, five formats, caching, footnotes).
8. **Hardening:** performance, documentation, final `reference_status` review.

---

## 10. Items Requiring Owner Action (the agent cannot resolve these)

1. Provide reference-calendar dates for the golden tests (section 3.7, 4.6): one year of festival dates, 21 Durmuhurtham dates, 30 days of Varjyam, 81+ Amrit Kalam samples.
2. Populate `nalla_neram_fixed` if the fixed-weekday Nalla Neram display is wanted.
3. Decide `pradosha_mode` after test K-4, and the `tamil_deepavali` convention.
4. Review and approve (or replace) the Muhurtham general rule sets before turning off the unverified warnings.
5. Confirm Chandra Balam neutral houses (2, 5, 9) policy if the reference calendar counts them as good in Shukla paksha.
