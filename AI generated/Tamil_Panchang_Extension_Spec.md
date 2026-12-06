# Technical Specification: Tamil Panchang Extension (Daily Muhurtham, Tamil Calendar and Festival Engine)

**Target stack:** PHP 8.x, MySQL 8.x, Swiss Ephemeris (existing panchang engine)
**Audience:** Coding agent (GitHub Copilot) extending an existing panchang program
**Goal:** Generate a Tamil-calendar-style daily/monthly panchang with auspicious and inauspicious timings, Tamil date/month/year, and festival/vratham dates (Thai Poosam, Aadi Krithigai, Karthigai Deepam, Pongal, Deepavali, etc.).

---

## 0. Instructions to the Agent

1. **Do not rewrite the existing engine.** Discover and reuse existing functions for tithi, nakshatra, yoga, karana, sunrise/sunset, and Swiss Ephemeris wrappers. Wrap them behind the interfaces in section 4 rather than duplicating them.
2. All rule data (weekday tables, muhurtham rules, festival rules) must live in **database tables or JSON config**, not hard-coded in PHP. Seed data goes in migration/seed files.
3. All astronomical times are computed in **UT/Julian Day**, converted to local time (IANA timezone) only at the output boundary.
4. Where this spec says "verify against reference," write a **golden-data test** against a published Tamil calendar (Drik Panchang or Tamil Nadu government calendar) and flag mismatches. Do not silently trust seed data.
5. Work in the phases listed in section 12. Each phase must be independently testable.

---

## 1. Scope

### 1.1 In scope
| Module | Description |
|---|---|
| A. Tamil calendar | Tamil year (60-year cycle), Tamil month, Tamil day-of-month, Tamil era years |
| B. Daily timings | Rahu Kalam, Yamagandam, Kuligai, Durmuhurtham, Varjyam, Amrit Kalam, Abhijit, Brahma Muhurtham, Gowri Panchangam, Nalla Neram, Hora, Chandrashtama, Soolam |
| C. Muhurtham finder | Rule-based auspicious-time search for events (marriage, griha pravesam, etc.) |
| D. Festival engine | Rule-driven festival/vratham date computation for a year |
| E. Monthly/yearly output | Month grid, yearly festival list, JSON/HTML/PDF-ready exports |

### 1.2 Out of scope (for now)
Horoscope/birth chart matching (porutham), dasha computation, regional calendars other than Tamil Nadu convention (keep config hooks).

---

## 2. Configuration (global settings table or config file)

| Key | Default | Notes |
|---|---|---|
| `ayanamsa` | `SE_SIDM_LAHIRI` | Use `swe_set_sid_mode`. Make configurable. |
| `calc_flags` | `SEFLG_SWIEPH \| SEFLG_SIDEREAL \| SEFLG_SPEED` | |
| `sunrise_definition` | `upper_limb_with_refraction` | Alternative: `center_of_disc`. Affects timings by about 1 to 2 minutes; make switchable. |
| `tamil_month_rule` | `sankranti_before_sunset` | If Sun enters a new rasi **before local sunset**, the Tamil month begins that civil day; otherwise the next day. Keep configurable (`before_sunset`, `after_sunset`, `midnight`). |
| `lunar_month_system` | `amanta` | Tamil festivals using lunar months follow amanta (new-moon-ending) months. |
| `default_location` | Chennai (13.0827, 80.2707, 6 m) | Per-request override required. |
| `timezone` | `Asia/Kolkata` | Use IANA names; never hard-code +5:30. |
| `day_start` | `sunrise` | Panchang day runs sunrise to next sunrise; civil day label is the sunrise date. |

---

## 3. Data Model (MySQL DDL)

```sql
-- 3.1 Locations
CREATE TABLE locations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  latitude DECIMAL(9,6) NOT NULL,
  longitude DECIMAL(9,6) NOT NULL,
  altitude_m DECIMAL(7,2) DEFAULT 0,
  timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Kolkata'
);

-- 3.2 Computed daily panchang cache (one row per location per civil date)
CREATE TABLE daily_panchang (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  location_id INT NOT NULL,
  greg_date DATE NOT NULL,
  weekday TINYINT NOT NULL,                -- 0=Sunday
  sunrise DATETIME NOT NULL,               -- local time
  sunset DATETIME NOT NULL,
  moonrise DATETIME NULL,
  moonset DATETIME NULL,
  next_sunrise DATETIME NOT NULL,
  tamil_year_idx TINYINT NOT NULL,         -- 1..60
  tamil_month_idx TINYINT NOT NULL,        -- 1..12 (1=Chithirai)
  tamil_day TINYINT NOT NULL,              -- 1..32
  lunar_month_idx TINYINT NOT NULL,        -- 1..12 amanta
  is_adhika TINYINT(1) NOT NULL DEFAULT 0,
  paksha ENUM('shukla','krishna') NOT NULL,
  data_json JSON NOT NULL,                 -- full detail (see section 9)
  engine_version VARCHAR(20) NOT NULL,
  generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_loc_date (location_id, greg_date)
);

-- 3.2a Panchang element segments (a day can contain 2 or more tithis/nakshatras/etc.)
CREATE TABLE panchang_segments (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  daily_id BIGINT NOT NULL,
  element ENUM('tithi','nakshatra','yoga','karana') NOT NULL,
  index_no TINYINT NOT NULL,               -- tithi 1..30, nakshatra 1..27, yoga 1..27, karana 1..60
  pada TINYINT NULL,                       -- nakshatra pada 1..4
  start_dt DATETIME NOT NULL,
  end_dt DATETIME NOT NULL,
  FOREIGN KEY (daily_id) REFERENCES daily_panchang(id) ON DELETE CASCADE,
  KEY (daily_id, element)
);

-- 3.3 Weekday-based period rules (Rahu, Yama, Kuligai, Durmuhurtham, etc.)
CREATE TABLE period_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rule_code VARCHAR(40) NOT NULL,          -- 'RAHU','YAMA','KULIGAI','DURMUHURTHAM'
  weekday TINYINT NOT NULL,                -- 0..6
  divisor TINYINT NOT NULL,                -- 8 (day split into 8) or 15 (muhurtas)
  segment_no TINYINT NOT NULL,             -- 1-based segment of the day (or night when is_night=1)
  is_night TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY (rule_code, weekday, segment_no, is_night)
);

-- 3.4 Gowri Panchangam
CREATE TABLE gowri_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  weekday TINYINT NOT NULL,
  is_night TINYINT(1) NOT NULL,
  segment_no TINYINT NOT NULL,             -- 1..8
  gowri_name VARCHAR(20) NOT NULL,         -- Uthi, Amirdha, Rogam, Laabam, Dhanam, Sugam, Soram, Visham
  quality ENUM('good','neutral','bad') NOT NULL,
  UNIQUE KEY (weekday, is_night, segment_no)
);

-- 3.5 Master reference data
CREATE TABLE ref_tamil_months   (idx TINYINT PRIMARY KEY, name_ta VARCHAR(40), name_en VARCHAR(40), sun_rasi TINYINT);
CREATE TABLE ref_tamil_years    (idx TINYINT PRIMARY KEY, name_ta VARCHAR(40), name_en VARCHAR(40));
CREATE TABLE ref_lunar_months   (idx TINYINT PRIMARY KEY, name_sa VARCHAR(40), name_en VARCHAR(40));
CREATE TABLE ref_nakshatras     (idx TINYINT PRIMARY KEY, name_ta VARCHAR(40), name_en VARCHAR(40), lord VARCHAR(20));
CREATE TABLE ref_tithis         (idx TINYINT PRIMARY KEY, name_ta VARCHAR(40), name_en VARCHAR(40), paksha ENUM('shukla','krishna'), nature VARCHAR(20));
CREATE TABLE ref_yogas          (idx TINYINT PRIMARY KEY, name_ta VARCHAR(40), name_en VARCHAR(40), quality ENUM('good','neutral','bad'));
CREATE TABLE ref_karanas        (idx TINYINT PRIMARY KEY, name_ta VARCHAR(40), name_en VARCHAR(40), is_vishti TINYINT(1));

-- 3.6 Festival rules
CREATE TABLE festival_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL UNIQUE,
  name_ta VARCHAR(120) NOT NULL,
  name_en VARCHAR(120) NOT NULL,
  category ENUM('major','vratham','monthly','tamil_special','national','jayanthi') NOT NULL,
  rule_type ENUM('SOLAR_DAY','TITHI','NAKSHATRA','TITHI_NAK','VARA_TITHI','VARA_NAK','SANKRANTI','CUSTOM') NOT NULL,
  month_system ENUM('tamil','lunar','none') NOT NULL DEFAULT 'none',
  month_idx TINYINT NULL,                  -- NULL = every month (monthly vratham)
  tithi_idx TINYINT NULL,                  -- 1..30
  nakshatra_idx TINYINT NULL,
  weekday TINYINT NULL,
  tamil_day TINYINT NULL,                  -- for SOLAR_DAY
  kala ENUM('sunrise','madhyahna','aparahna','pradosham','sunset','moonrise','nishita','arunodaya','any_day','full_day') NOT NULL DEFAULT 'sunrise',
  tie_break_json JSON NULL,                -- ordered fallback rules (section 8.4)
  duration_days TINYINT NOT NULL DEFAULT 1,
  active TINYINT(1) NOT NULL DEFAULT 1,
  notes TEXT NULL
);

-- 3.7 Computed festival occurrences
CREATE TABLE festival_occurrences (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  festival_id INT NOT NULL,
  location_id INT NOT NULL,
  greg_date DATE NOT NULL,
  day_no TINYINT NOT NULL DEFAULT 1,       -- for multi-day festivals
  start_dt DATETIME NULL,
  end_dt DATETIME NULL,
  note VARCHAR(255) NULL,
  UNIQUE KEY (festival_id, location_id, greg_date),
  FOREIGN KEY (festival_id) REFERENCES festival_rules(id)
);

-- 3.8 Muhurtham rule sets
CREATE TABLE muhurtham_event_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) UNIQUE,                 -- 'MARRIAGE','GRIHA_PRAVESAM','NAMAKARANAM','UPANAYANAM','VEHICLE','BUSINESS_START',...
  name_ta VARCHAR(100), name_en VARCHAR(100)
);
CREATE TABLE muhurtham_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_type_id INT NOT NULL,
  factor ENUM('tithi','nakshatra','weekday','yoga','karana','tamil_month','lunar_month','lagna','special') NOT NULL,
  value_idx INT NOT NULL,
  effect ENUM('allow','prefer','avoid','forbid') NOT NULL,
  weight SMALLINT NOT NULL DEFAULT 0,      -- used for score: prefer>0, avoid<0; forbid = hard reject
  notes VARCHAR(255) NULL,
  FOREIGN KEY (event_type_id) REFERENCES muhurtham_event_types(id)
);
```

---

## 4. Code Architecture (PHP)

Suggested namespace `App\Panchang\` (adapt to the existing project layout).

```
src/Panchang/
  Core/              # EXISTING engine adapters
    EphemerisInterface.php     # sunLongitude(jd), moonLongitude(jd), riseTrans(...)
    PanchangEngineAdapter.php  # wraps existing tithi/nakshatra/yoga/karana code
    RootFinder.php             # bisection/Newton on angular functions
  Tamil/
    TamilCalendar.php          # month/year/day mapping
    SankrantiFinder.php
  Timings/
    DayPartitioner.php         # day/night divisions
    PeriodCalculator.php       # Rahu, Yama, Kuligai, Durmuhurtham
    GowriCalculator.php
    HoraCalculator.php
    VarjyamAmritaCalculator.php
    AbhijitBrahmaCalculator.php
    ChandrashtamaCalculator.php
  Festivals/
    FestivalEngine.php
    Resolvers/ (SolarDayResolver, TithiResolver, NakshatraResolver, ... )
  Muhurtham/
    MuhurthamFinder.php
    RuleLoader.php
  Export/
    JsonExporter.php, MonthGridBuilder.php, PdfDataBuilder.php
  Repository/              # PDO repositories
  Cli/                     # generate:month, generate:year, festivals:year
```

**Interfaces the agent must expose**

```php
interface DailyPanchangService {
    public function getDay(string $date, int $locationId): DailyPanchang;
    public function getMonth(int $year, int $month, int $locationId): array;
}
interface FestivalService {
    public function getFestivalsForYear(int $year, int $locationId): array;
    public function getFestivalsForDate(string $date, int $locationId): array;
}
interface MuhurthamService {
    public function find(string $eventCode, string $fromDate, string $toDate, int $locationId, array $opts = []): array;
}
```

---

## 5. Module A: Tamil Calendar

### 5.1 Tamil month
- Compute the **sidereal Sun longitude** (`swe_calc_ut`, sidereal flag). Tamil month index = sidereal rasi of the Sun: Mesha=Chithirai(1), Rishabha=Vaikasi(2), Mithuna=Aani(3), Kataka=Aadi(4), Simha=Aavani(5), Kanya=Purattasi(6), Tula=Aippasi(7), Vrischika=Karthigai(8), Dhanus=Margazhi(9), Makara=Thai(10), Kumbha=Maasi(11), Meena=Panguni(12).
- Find the exact **Sankranti** instant (Sun longitude crossing a multiple of 30°) by root-finding to a precision of 1 second or better.
- **Civil-day rule (Tamil Nadu):** if the Sankranti instant falls **before sunset** on a civil date, that date is day 1 of the new month; otherwise day 1 is the next civil date. Implement as a pluggable strategy per `tamil_month_rule`.
- Tamil day number = (civil date − date of day 1) + 1. Months may have 29 to 32 days.

### 5.2 Tamil year (60-year Prabhava cycle)
- Year changes on **Chithirai 1** (Mesha Sankranti, ~14 April).
- `index = ((G - 1987) mod 60) + 1`, where G is the Gregorian year in which Chithirai 1 falls (index 1 = Prabhava). Check: 2025 gives 39 (Vishvavasu); 2026 gives 40 (Parabhava).
- For dates before Chithirai 1 in a Gregorian year, use the previous Tamil year.
- Seed `ref_tamil_years` with the 60 names:
  1 Prabhava, 2 Vibhava, 3 Shukla, 4 Pramodoota, 5 Prajotpatti, 6 Angirasa, 7 Srimukha, 8 Bhava, 9 Yuva, 10 Dhatu, 11 Eeswara, 12 Bahudhanya, 13 Pramathi, 14 Vikrama, 15 Vishu, 16 Chitrabhanu, 17 Subhanu, 18 Tharana, 19 Parthiba, 20 Viya, 21 Sarvajit, 22 Sarvadhari, 23 Virodhi, 24 Vikruti, 25 Khara, 26 Nandana, 27 Vijaya, 28 Jaya, 29 Manmatha, 30 Durmukhi, 31 Hevilambi, 32 Vilambi, 33 Vikari, 34 Sarvari, 35 Plava, 36 Subakrith, 37 Sobakrith, 38 Krodhi, 39 Vishvavasu, 40 Parabhava, 41 Plavanga, 42 Keelaka, 43 Saumya, 44 Sadharana, 45 Virodhikrithu, 46 Paridhabi, 47 Pramadhicha, 48 Aanandha, 49 Rakshasa, 50 Nala, 51 Pingala, 52 Kalayukthi, 53 Siddharthi, 54 Raudhri, 55 Durmathi, 56 Dundubhi, 57 Rudhirotgari, 58 Raktakshi, 59 Krodhana, 60 Akshaya.
  (Add Tamil-script names in `name_ta`.)
- Also output: Thiruvalluvar Aandu (Gregorian year + 31, changing at Thai 1 per Tamil Nadu government convention, make configurable), and Saka/Kali year as optional extras.

### 5.3 Lunar month (amanta)
- Determine by new-moon to new-moon cycles. A lunar month takes the name of the rasi the Sun enters **during** that month (Chaitra for Mesha-Sankranti within the month, etc.).
- Detect **Adhika masa** (a lunar month with no Sankranti) and **Kshaya masa** (rare). Mark `is_adhika`; festival rules fall in the Nija (regular) month by default.
- Required for lunar-month-based festivals (Vinayaka Chaturthi, Krishna Jayanthi, Navaratri, Maha Shivaratri, etc.).

---

## 6. Module B: Daily Timings

### 6.1 Panchang day segmentation
- `day_length = sunset - sunrise`; `night_length = next_sunrise - sunset`. Use these real values (not fixed 12 hours).

### 6.2 Rahu Kalam, Yamagandam, Kuligai (day split into 8 equal parts, 1-indexed from sunrise)

| Weekday | Rahu Kalam | Yamagandam | Kuligai |
|---|---|---|---|
| Sunday | 8th | 5th | 7th |
| Monday | 2nd | 4th | 6th |
| Tuesday | 7th | 3rd | 5th |
| Wednesday | 5th | 2nd | 4th |
| Thursday | 6th | 1st | 3rd |
| Friday | 4th | 7th | 2nd |
| Saturday | 3rd | 6th | 1st |

Seed these into `period_rules`. Segment length = `day_length / 8`.

### 6.3 Durmuhurtham, Varjyam, Amrit Kalam
- **Durmuhurtham:** day split into 15 muhurtas (`day_length/15`, about 48 minutes). Weekday lookup stored in `period_rules` (`divisor=15`). Commonly cited segments: Sun 14; Mon 9, 12; Tue 4 (plus a night variant in some traditions); Wed 8; Thu 6, 12; Fri 4, 9; Sat 1. **Verify against reference** and keep configurable.
- **Varjyam (Thyajyam):** for the running nakshatra, take its start offset from a lookup table (a fixed ghati offset within the nakshatra, defined per nakshatra). Window length = 1/15 of the nakshatra's duration (about 96 minutes at average length, i.e. 4 ghatis). Provide as `ref_nakshatra_varjyam(nakshatra_idx, ghati_offset)` seed data; flag as "verify against reference."
- **Amrit Kalam:** similar per-nakshatra offset table. Same approach as Varjyam.
- Both can span two civil days; emit as datetime ranges and attach them to the sunrise-date day that contains the start.

### 6.4 Abhijit Muhurtham and Brahma Muhurtham
- **Abhijit:** the 8th of 15 day muhurtas (local solar noon centered, about 48 min). Not recommended on Wednesday? No: it is generally considered auspicious; mark nothing special except a note that some traditions skip it on Wednesdays. Make this rule-configurable.
- **Brahma Muhurtham:** starts 96 minutes before sunrise, lasts 48 minutes.

### 6.5 Gowri Panchangam
- Day (sunrise to sunset) and night (sunset to next sunrise) each divided into 8 equal segments.
- Each segment is assigned one of: Uthi, Amirdha, Rogam, Laabam, Dhanam, Sugam, Soram, Visham, determined by weekday and day/night via `gowri_rules` (64 rows plus night = 112 rows; 7 weekdays x 16 segments).
- **Quality mapping (seed):** Amirdha, Laabam, Dhanam, Sugam, Uthi = good; Rogam, Soram, Visham = bad.
- Seed table must be **verified against a published Gowri Panchangam**. Provide a golden test for at least one day per weekday.

### 6.6 Nalla Neram (auspicious windows)
Derived output for each day:
1. Start from the Gowri "good" segments.
2. Subtract overlaps with Rahu Kalam, Yamagandam, Kuligai, Durmuhurtham, Varjyam.
3. Keep results of at least 20 minutes; output as a list of `{start, end, label}`.
4. Also include fixed traditional "Nalla Neram" windows if the user wants Tamil-calendar-style output (configurable: `nalla_neram_mode = gowri | fixed_weekday_table`).

### 6.7 Hora
- 24 horas: 12 day, 12 night (each unequal, `day_length/12`, `night_length/12`).
- First hora of the day = weekday lord; subsequent horas follow the Chaldean order: Sun, Venus, Mercury, Moon, Saturn, Jupiter, Mars (repeat).
- Output start/end and lord, mark Jupiter/Venus/Mercury/Moon as generally benefic and Saturn/Mars/Sun as neutral-to-malefic (configurable).

### 6.8 Chandrashtama, Tara Balam, Chandra Balam
- **Chandrashtama:** the Moon is in the 8th rasi from a person's birth rasi. Output, for each of 12 rasis, the time ranges during the day when Chandrashtama applies (Moon transit through each rasi, computed from sidereal Moon longitude crossing 30° boundaries).
- **Tara Balam:** for each of the 27 birth stars, whether the current nakshatra gives good/bad tara (count from birth star; 3, 5, 7 = bad). Output as a 27-element array.
- Provide both as lookup arrays in `data_json` to keep the output compact.

### 6.9 Soolam (directional inauspiciousness)
Weekday to direction lookup (verify and seed): Sun-West, Mon-East, Tue-North, Wed-North, Thu-South, Fri-West, Sat-East. Include the traditional parihara (remedy) food item as an optional text field.

### 6.10 Other fields to display
Sunrise/sunset/moonrise/moonset, tithi (with end time), nakshatra (with end time), yoga, karana (both halves), Chandra rasi (with transition time), paksha, weekday names in Tamil and English, Tamil date string, and "Sun in nakshatra" (Suryan star). Also note Pirai (paksha) day number, Amavasai/Pournami flags and Shubha/Ashubha day summary.

---

## 7. Module C: Muhurtham Finder

### 7.1 Algorithm
```
input: eventCode, dateRange, location, options (preferred weekdays, excluded months, bride/groom stars optional)
for each day in range:
    hard-reject if any 'forbid' rule matches (tithi/nakshatra/weekday/yoga/karana/month)
    compute score = sum(weights of matching prefer/avoid rules)
    determine candidate windows = Nalla Neram windows (section 6.6)
    optionally intersect with Lagna windows (see 7.3)
    emit {date, score, windows[], reasons[], warnings[]}
sort by score desc, then by date
```

### 7.2 Seed rule sets (examples; **requires subject-expert review**, keep editable)
- **Marriage:** prefer nakshatras Rohini, Mrigashira, Magha, Uthiram (Uttara Phalguni), Hastham, Swathi, Anuradha, Moolam, Uthiradam, Uthirattathi, Revathi; prefer Shukla paksha and tithis 2, 3, 5, 7, 10, 11, 12, 13; forbid Amavasai and Chaturthi/Navami/Chaturdashi; avoid Rahu/Yama windows; avoid Chandrashtama of bride/groom if stars given. Months: Tamil months commonly preferred are Thai, Maasi, Panguni, Vaikasi, Aavani, Aippasi, Karthigai (Margazhi, Aadi, Purattasi, Chithirai are often avoided; make this a per-family/user toggle).
- **Griha Pravesam:** prefer Thai, Vaikasi, Aavani, Aippasi, Karthigai; nakshatras Rohini, Mrigashira, Uthiram, Hastham, Swathi, Anuradha, Uthiradam, Dhanishta, Satabhisha, Uthirattathi, Revathi; weekdays Mon, Wed, Thu, Fri.
- **Namakaranam (naming ceremony), Annaprasana, Karna Vedha, Upanayanam, Vahana (vehicle) purchase, Business start, Land purchase, Seemantham, Vidyarambham:** create the event types and rule scaffolding; seed with reviewer-supplied rules only.

### 7.3 Lagna windows (optional phase 2)
- Compute the ascendant (`swe_houses` with sidereal mode) across the day; output time windows where the Lagna is in a configured favorable set (e.g. Rishabha, Mithuna, Kataka, Simha, Tula, Dhanus, Meena for marriage) and no malefic occupies the 7th/8th house. Include as an `opts['use_lagna']` switch.

### 7.4 Output
Each result includes human-readable `reasons[]` (e.g. "Nakshatra Hastham: preferred", "Tithi Chaturthi: forbidden") so users can understand the decision.

---

## 8. Module D: Festival Engine

### 8.1 Rule types and resolution

| rule_type | Meaning | Resolution |
|---|---|---|
| `SOLAR_DAY` | Fixed Tamil month and day | Date where `tamil_month == m AND tamil_day == d` (Pongal = Thai 1, Tamil New Year = Chithirai 1, Aadi Perukku = Aadi 18). |
| `SANKRANTI` | Sun enters a rasi | Same as SOLAR_DAY with `tamil_day = 1`. |
| `TITHI` | Tithi in a given (lunar or Tamil) month | Day where the tithi is prevailing at the configured `kala`. |
| `NAKSHATRA` | Nakshatra in a given Tamil/lunar month | Day where the nakshatra prevails at sunrise (or configured kala). |
| `TITHI_NAK` | Both together | Tithi rule first; verify the nakshatra; fall back per tie-break. |
| `VARA_TITHI` / `VARA_NAK` | Weekday + tithi/nakshatra | e.g. Sankatahara Chaturthi on Tuesday is not a rule; Tuesday Chaturthi is a flag. |
| `CUSTOM` | Dedicated PHP resolver class | For Deepavali, Maha Shivaratri, Navaratri, Vinayaka Chaturthi, etc. |

### 8.2 Kala (time-of-day) definitions
- `sunrise`: prevailing at sunrise instant.
- `madhyahna`: midday window = 3rd to 4th of 5 equal parts of daytime (11.6 to 13.0 on a 12-hour day).
- `aparahna`: 4th of 5 parts (afternoon).
- `pradosham`: from sunset to sunset + 2 ghatis (about 48 minutes); some traditions use 1.5 hours either side. Make the window configurable.
- `nishita`: midnight window (8th of 15 night muhurtas).
- `moonrise`: prevailing at moonrise (Sankatahara Chaturthi).
- `arunodaya`: 96 minutes before sunrise (Deepavali oil bath, Naraka Chaturdashi).
- `any_day`: any time during the day; pick the day when the tithi covers more of the sunrise-to-sunset window.

### 8.3 Month matching
- If `month_system = tamil`, match on Tamil month index at the **resolution instant** (not at midnight).
- If `month_system = lunar`, match on amanta lunar month index (Nija month; skip Adhika unless `notes` says otherwise).
- `month_idx = NULL` means a monthly recurring festival (Pradosham, Ekadasi, Sashti, Amavasai, Pournami, Sankatahara Chaturthi, Karthigai nakshatra day, Thiruvonam monthly, etc.).

### 8.4 Tie-break and edge cases (critical for correctness)
Store ordered rules in `tie_break_json`, e.g. `["prevails_at_kala","covers_more_of_kala_window","earlier_date"]`. The engine must handle:
1. **Tithi spans two sunrises (Vriddhi):** choose per rule (usually the second day for sunrise-based fasts; first day if the tithi starts before and covers the target kala on day 1).
2. **Tithi missing at any sunrise (Kshaya):** assign to the day on which it is prevailing at the target kala; if none, the day it begins.
3. **Ekadasi:** Smartha vs Vaishnava conventions (add `tradition` option: `smartha` default, `vaishnava`) using Dashami/Arunodaya overlap rules.
4. **Nakshatra festivals** (Thai Poosam, Aadi Krithigai, Panguni Uthiram, Vaikasi Visakam): nakshatra at sunrise; if the nakshatra does not touch sunrise in that month, use the day where it prevails during the day for the longest duration; document the fallback in `note`.
5. **Midnight-spanning festivals** (Maha Shivaratri, Krishna Jayanthi): resolve at `nishita`.
6. **Multi-day festivals** (Navaratri 9 nights, Deepavali 3 to 5 days, Pongal 4 days): store each day in `festival_occurrences` with `day_no`.
7. **Time zone and location:** results differ by location; always compute per location.

### 8.5 Seed festival list (`festival_rules`)

Mark each row for **reference verification** against a published Tamil calendar. Names in Tamil to be added in `name_ta`.

**Tamil solar-calendar festivals**
| Festival | Rule |
|---|---|
| Tamil New Year (Puthandu) | Chithirai 1 (SOLAR_DAY) |
| Aadi Perukku | Aadi 18 |
| Aadi Pirappu | Aadi 1 |
| Aavani 1 / Karthigai 1 / Margazhi 1 / Thai 1 ... | Tamil Pirappu (monthly, SANKRANTI) |
| Bhogi | Day before Thai 1 (Margazhi last day) |
| Thai Pongal / Makara Sankranti | Thai 1 |
| Mattu Pongal | Thai 2 |
| Kaanum Pongal | Thai 3 |
| Vishu | Chithirai 1 (Kerala observance; optional) |
| Dakshinayana Punyakalam / Uttarayana Punyakalam | Aadi 1 / Thai 1 |

**Nakshatra-based festivals**
| Festival | Rule |
|---|---|
| Thai Poosam | Poosam (Pushya, idx 8) nakshatra in Thai, typically with Pournami; `kala=sunrise`, tie-break: Pournami tithi preferred |
| Aadi Krithigai | Krithigai (Krittika, idx 3) in Aadi |
| Karthigai Deepam | Krithigai nakshatra in Karthigai month, with Pournami; evening Tiruvannamalai lamp at Pradosha/sunset: use `kala=pradosham` |
| Panguni Uthiram | Uthiram (Uttara Phalguni, idx 12) in Panguni, with Pournami |
| Vaikasi Visakam | Visakam (Vishakha, idx 16) in Vaikasi |
| Maasi Magam | Magam (Magha, idx 10) in Maasi |
| Arudra Darshan (Thiruvathirai) | Thiruvathirai (Ardra, idx 6) in Margazhi |
| Aadi Pooram | Pooram (Purva Phalguni, idx 11) in Aadi |
| Aavani Avittam | Avittam (Dhanishta, idx 23) with Shravana Pournami in Aavani |
| Thiruvonam (Onam, if required) | Thiruvonam (Shravana, idx 22) in Aavani |
| Monthly Karthigai Viratham | Krithigai nakshatra every month |
| Monthly Pooram / Uthiram / Thiruvonam markers | optional, nakshatra monthly |

**Tithi-based festivals**
| Festival | Rule |
|---|---|
| Vinayaka Chaturthi | Shukla Chaturthi in Aavani/Bhadrapada, `kala=madhyahna` |
| Sankatahara Chaturthi | Krishna Chaturthi, monthly, `kala=moonrise` |
| Krishna Jayanthi (Gokulashtami) | Krishna Ashtami in Aavani (with Rohini if applicable), `kala=nishita` |
| Sri Rama Navami | Shukla Navami in Panguni/Chaitra, `kala=madhyahna` |
| Maha Shivaratri | Krishna Chaturdashi in Maasi/Magha, `kala=nishita` |
| Pradosham | Trayodashi, monthly (both pakshas), `kala=pradosham` |
| Ekadasi / Vaikunta Ekadasi | Ekadasi monthly; Vaikunta Ekadasi = Shukla Ekadasi in Margazhi |
| Sashti / Skanda Sashti | Sashti monthly; Soorasamharam = Shukla Sashti in Aippasi (Kantha Sashti) |
| Amavasai | New moon monthly (flag specifically Aadi Amavasai, Thai Amavasai, Mahalaya Amavasai in Purattasi) |
| Pournami / Chitra Pournami | Full moon monthly; Chitra Pournami in Chithirai |
| Navaratri / Saraswathi Pooja / Vijayadasami | Shukla Prathama to Dasami in Purattasi/Aippasi (Ashwayuja); Saraswathi Pooja = Navami, Vijayadasami = Dasami |
| Deepavali | Naraka Chaturdashi (Krishna Chaturdashi in Aippasi, `kala=arunodaya`, oil bath); Lakshmi Puja on Amavasai evening where applicable |
| Mahalaya Paksham | Krishna paksha of Purattasi (15 days) |
| Varalakshmi Viratham | Friday before Shravana Pournami in Aadi/Aavani (VARA_TITHI) |
| Aadi Velli / Aadi Chevvai | Fridays/Tuesdays in Aadi (flag by weekday + Tamil month) |
| Purattasi Saturdays | Saturdays in Purattasi |

**Jayanthi and others** (low priority, same engine): Hanuman Jayanthi (Margazhi Amavasai with Moolam), Ramanuja Jayanthi, Adi Shankara Jayanthi, Thiruvalluvar Day, Pongal holidays, Tamil Nadu government holidays (CUSTOM, seeded from the official list).

### 8.6 Engine pseudo-flow
```
for each rule in active festival_rules:
    candidate_days = scan_days(year, rule)       # filter by month, then match tithi/nakshatra/vara
    for each candidate:
        choose_day = apply_kala_and_tiebreak(candidate_days, rule)
        write festival_occurrences (multi-day expansion per duration_days)
```
Years are generated as Tamil-year ranges (Chithirai 1 to Panguni end) and Gregorian-year ranges; exports can filter by either.

---

## 9. Output Format

### 9.1 Daily JSON (`daily_panchang.data_json`, API response)
```json
{
  "date": "2026-12-06",
  "weekday": {"idx": 0, "ta": "ஞாயிறு", "en": "Sunday"},
  "tamil_date": {"year": {"idx": 40, "name": "Parabhava"}, "month": {"idx": 8, "name": "Karthigai"}, "day": 21},
  "lunar": {"month": "...", "paksha": "krishna", "is_adhika": false},
  "sun": {"rise": "06:20:11", "set": "17:44:03"},
  "moon": {"rise": "...", "set": "..."},
  "tithi":     [{"idx": 0, "name": "...", "start": "...", "end": "..."}],
  "nakshatra": [{"idx": 0, "name": "...", "pada": 2, "start": "...", "end": "..."}],
  "yoga":      [{"...": "..."}],
  "karana":    [{"...": "..."}],
  "rahu_kalam":   {"start": "16:15", "end": "17:44"},
  "yamagandam":   {"start": "12:..", "end": "13:.."},
  "kuligai":      {"start": "15:..", "end": "16:.."},
  "durmuhurtham": [{"start": "..", "end": ".."}],
  "varjyam":      [{"start": "..", "end": ".."}],
  "amrit_kalam":  [{"start": "..", "end": ".."}],
  "abhijit":      {"start": "..", "end": ".."},
  "brahma_muhurtham": {"start": "..", "end": ".."},
  "gowri": {"day": [{"name": "Amirdha", "quality": "good", "start": "..", "end": ".."}], "night": []},
  "nalla_neram": [{"start": "..", "end": "..", "label": "Gowri Amirdha"}],
  "hora": [{"lord": "Sun", "start": "..", "end": ".."}],
  "chandrashtama": {"rasi_idx": 0, "from": "..", "to": ".."},
  "soolam": {"direction": "West"},
  "festivals": [{"code": "...", "name_ta": "...", "name_en": "..."}]
}
```
(The example values above are structural only; the sample numbers are not real computed data.)

### 9.2 Interfaces
- **CLI:** `php bin/panchang generate:month --year=2026 --month=12 --location=1`, `generate:year`, `festivals:year --year=2026`.
- **REST (optional):** `GET /api/v1/panchang/day?date=&location_id=`, `/month`, `/festivals?year=`, `/muhurtham?event=&from=&to=`.
- **Month grid builder:** returns a 7-column calendar grid, each cell containing Tamil date, tithi, nakshatra, festival short names, and Rahu Kalam, suitable for rendering a "Tamil calendar" page or PDF.
- **Localization:** all names output in `ta` and `en` (`lang` parameter); store Tamil strings in UTF-8 (`utf8mb4`).

---

## 10. Algorithms and Implementation Notes

1. **Time-based angular functions** (all via Swiss Ephemeris, sidereal):
   - Tithi = floor(((moon - sun) mod 360) / 12) + 1
   - Nakshatra = floor(moon / 13.3333) + 1; pada = floor((moon mod 13.3333) / 3.3333) + 1
   - Yoga = floor(((sun + moon) mod 360) / 13.3333) + 1
   - Karana = half-tithi index (60 karanas; fixed ones at the end of Krishna paksha)
2. **Boundary times:** use a bracketing + bisection/Newton root finder on the angular function (tolerance ~1 second). Moon speed changes, so bracket by ±1.5 days and iterate; never assume linear motion over a whole tithi.
3. **Sunrise/sunset:** `swe_rise_trans` with the configured disc definition and refraction, atmospheric pressure/temperature defaults 1013.25 hPa / 15 °C. Handle high latitudes (no rise/set) by returning null and skipping dependent calculations with a warning.
4. **Caching:** pre-generate months and store in `daily_panchang`; invalidate by `engine_version` and config hash. Generation of one year per location should complete in under 60 seconds.
5. **Precision and time zones:** use `DateTimeImmutable` with IANA zones; store local datetimes plus the offset or UTC alongside. Watch for DST locations outside India.
6. **Ephemeris files:** ensure `swe_set_ephe_path` is set; fall back to the Moshier ephemeris if files are missing, and record which was used.
7. **Idempotency:** generation commands must be re-runnable (upsert on unique keys).
8. **Logging:** log every fallback decision (tithi vriddhi/kshaya resolution) so festival dates can be audited.

---

## 11. Testing and Validation

| Test type | Description |
|---|---|
| Unit | Weekday tables (Rahu/Yama/Kuligai), hora sequence, Tamil year index formula, Tamil month rule with synthetic sankranti times |
| Astronomical | Compare tithi/nakshatra end times with the existing engine and with reference values within ±2 minutes |
| Golden calendar | Load a CSV of reference dates (Tamil New Year, Pongal, Thai Poosam, Karthigai Deepam, Aadi Krithigai, Deepavali, Maha Shivaratri, Vinayaka Chaturthi, Pradosham for one full year) from a published Tamil calendar; test asserts exact date match; report mismatches rather than fail silently |
| Edge cases | Vriddhi/Kshaya tithi, nakshatra not at sunrise, Adhika masa year, sankranti near sunset, leap days, DST/other time zones |
| Regression | Snapshot a generated month to JSON and diff on changes |

Acceptance criterion: at least 99% match with the reference calendar on festival dates for the sample years chosen, with all differences documented in `notes`.

---

## 12. Delivery Phases

1. **Phase 1: Foundation.** Config, DDL migrations, reference tables seeded, adapter around the existing engine, root finder.
2. **Phase 2: Tamil calendar.** Sankranti finder, Tamil month/year/day, lunar month and Adhika detection, CLI.
3. **Phase 3: Daily timings.** Rahu/Yama/Kuligai, Durmuhurtham, Abhijit, Brahma, Gowri, Nalla Neram, Hora, Chandrashtama, Soolam, Varjyam/Amrit; daily JSON output; month grid.
4. **Phase 4: Festival engine.** Rule schema, resolvers, tie-breaks, seed major festivals, then monthly vrathams, then yearly list export.
5. **Phase 5: Muhurtham finder.** Event types, rule loader, scoring, reasons output; Lagna windows as a follow-up.
6. **Phase 6: Hardening.** Golden-data tests, caching, performance, API, export (JSON/HTML/PDF data), documentation.

---

## 13. Open Questions to Resolve Before or During Implementation

1. Which regional convention is the reference: Tamil Nadu Government Panchangam, Thirukanitha (Drik) or Vakya? Results differ by up to a day for some festivals. Pick one as the golden source.
2. Gowri, Durmuhurtham, Varjyam and Amrit Kalam seed tables need verification by a domain expert before release.
3. Smartha versus Vaishnava Ekadasi convention default.
4. Whether Tamil Nadu government holidays should be included as `national` category.
5. Whether Muhurtham rule sets should follow a specific almanac tradition (e.g. Vakya vs Thirukanitha preferences, family-specific month restrictions).
