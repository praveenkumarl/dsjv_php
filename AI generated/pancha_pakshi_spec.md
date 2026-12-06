# Pancha Pakshi (பஞ்ச பட்சி) — Technical Specification

Audience: a code assistant / developer implementing the Pancha Pakshi module of a Vedic astrology app.
Source: user-supplied PDF (handwritten notes, printed "தொழில் முறை சக்கரம்" tables, and an Excel summary).
Language-agnostic. Code samples are TypeScript-style pseudocode. All user-facing strings must support Tamil (primary) and English.

---

## 0. How to read this document

1. Sections 1–4 define the domain, the data (source of truth) and the algorithm.
2. Section 5 gives golden test vectors verified against the printed tables.
3. Section 6 lists **data discrepancies found in the source PDF** and the decision taken for each. Implement the decisions as defaults but keep the affected data in config so they can be changed without code changes.
4. Section 7 covers data model, API, and project structure.

---

## 1. Concept overview

Pancha Pakshi ("five birds") is a Tamil timing system. Five birds each perform one of five activities at any moment. The activity of a person's **birth bird** (பிறந்த பட்சி) at a given time indicates how favourable that time is.

Feature goal: given a user's birth bird, a date/time and a location, return:

- The bird's **main activity** (தொழில்) for the current *yama* (யாமம், ≈2h24m slot), and its **sub-activity** (சூட்சும தொழில்) timeline inside that yama.
- A day/night timeline of all five yamas for that bird.
- The day's **ruling bird** (அதிகாரப் பட்சி) and **dying bird** (படுபட்சி).
- Strength % of each activity, and bird friend/enemy relations.

### 1.1 Glossary / enums

| Enum | Tamil | English |
|---|---|---|
| `VALLURU` | வல்லூறு | Vulture / Hawk |
| `ANDHAI` | ஆந்தை | Owl |
| `KAAGAM` | காகம் | Crow |
| `KOZHI` | கோழி | Cock |
| `MAYIL` | மயில் | Peacock |

| Activity enum | Tamil | English | Strength % (see §6, item 7) |
|---|---|---|---|
| `ARASU` | அரசு | Ruling | 100 |
| `OON` | ஊண் | Eating | 80 |
| `NADAI` | நடை | Walking | 60 |
| `THUYIL` | துயில் | Sleeping | 40 |
| `SAAVU` | சாவு | Dying | 20 |

| Term | Tamil | Meaning |
|---|---|---|
| Waxing | வளர்பிறை / பூர்வபக்ஷம் | Shukla paksha (tithi 1–15) |
| Waning | தேய்பிறை / அமரபக்ஷம் | Krishna paksha (tithi 16–30) |
| Day / Night | பகல் / இரவு | sunrise→sunset / sunset→next sunrise |
| Yama | யாமம் / ஜாமம் | One of 5 equal slots of the day or night (2h24m if 12h) |
| Nazhigai | நாழிகை | 24 minutes. Source tables show durations in nazhigai (1¼ = 30 min) |
| Ruling bird | அதிகாரப் பட்சி | Bird that "starts" the day/night cycle |
| Dying bird | படுபட்சி | Bird inauspicious for that weekday |

Weekdays (Tamil): ஞாயிறு SUN, திங்கள் MON, செவ்வாய் TUE, புதன் WED, வியாழன் THU, வெள்ளி FRI, சனி SAT.

### 1.2 Letter ↔ bird mapping (அட்சரம், printed in table headers)

| Letter | Waxing bird | Waning bird |
|---|---|---|
| அ | VALLURU | KOZHI |
| இ | ANDHAI | VALLURU |
| உ | KAAGAM | ANDHAI |
| எ | KOZHI | MAYIL |
| ஒ | MAYIL | KAAGAM |

These letters label the columns in the printed tables. They are display metadata only.

---

## 2. Core data (source of truth)

Four **contexts** exist: `WAXING_DAY`, `WAXING_NIGHT`, `WANING_DAY`, `WANING_NIGHT`.

### 2.1 Bird cycle order (per paksha)

Bird columns in every printed table run in this cyclic order, **starting from the ruling bird** and wrapping around.

```
WAXING (day and night): VALLURU → ANDHAI → KAAGAM → KOZHI → MAYIL → (back to VALLURU)
WANING (day and night): KOZHI   → KAAGAM → ANDHAI → VALLURU → MAYIL → (back to KOZHI)
```

Example: waxing, ruling = KAAGAM → column order `[KAAGAM, KOZHI, MAYIL, VALLURU, ANDHAI]`.
Waning, ruling = MAYIL → `[MAYIL, KOZHI, KAAGAM, ANDHAI, VALLURU]`.

### 2.2 Activity sequence (per context)

The activity sequence `A` is the activity of the **ruling bird across yamas 1…5**, and also the activity of the 1st…5th bird in the cycle during yama 1.

| Context | A[0] | A[1] | A[2] | A[3] | A[4] |
|---|---|---|---|---|---|
| WAXING_DAY | OON | NADAI | ARASU | THUYIL | SAAVU |
| WAXING_NIGHT | OON | ARASU | SAAVU | NADAI | THUYIL |
| WANING_DAY | OON | SAAVU | THUYIL | ARASU | NADAI |
| WANING_NIGHT | OON | THUYIL | NADAI | SAAVU | ARASU |

### 2.3 Sub-activity durations (minutes, per context; each row totals 144)

| Context | OON | NADAI | ARASU | THUYIL | SAAVU |
|---|---|---|---|---|---|
| WAXING_DAY | 30 | 36 | 48 | 18 | 12 |
| WAXING_NIGHT | 30 | 36 | 48 | 18 | 12 |
| WANING_DAY | 48 | 36 | 18 | 12 | 30 |
| WANING_NIGHT | 42 | 42 | 18 | 18 | 24 |

In nazhigai (handwritten p.4): waxing day 1¼ / 1½ / 2 / ¾ / ½; waxing night 1¼ / 1½ / 2 / ¾ / ½ (printed tables; the alternative `NOTES_AND_EXCEL` profile is 1¼ / 1¼ / 1 / 1 / 1½); waning day 2 / 1½ / ¾ / ½ / 1¼; waning night 1¾ / 1¾ / ¾ / ¾ / 1.
Store minutes as integers; store the fraction `minutes / 144` for scaled mode (§3.3).
**Decision (product owner): the printed tables are used for WAXING_NIGHT.** The alternative `NOTES_AND_EXCEL` profile (30/30/24/24/36) stays selectable as a setting. See §6, item 1.

### 2.4 Ruling bird by weekday

| Weekday | WAXING_DAY | WAXING_NIGHT | WANING_DAY | WANING_NIGHT |
|---|---|---|---|---|
| SUN | VALLURU | KAAGAM | KOZHI | VALLURU |
| MON | ANDHAI | KOZHI | MAYIL | KOZHI |
| TUE | VALLURU | KAAGAM | KOZHI | VALLURU |
| WED | ANDHAI | KOZHI | KAAGAM | ANDHAI |
| THU | KAAGAM | MAYIL | ANDHAI | KAAGAM |
| FRI | KOZHI | VALLURU | VALLURU | MAYIL |
| SAT | MAYIL | ANDHAI | MAYIL | KOZHI |

### 2.5 Dying bird (படுபட்சி) by weekday

Identical for day and night within a paksha.

| Weekday | Waxing | Waning |
|---|---|---|
| SUN | ANDHAI | KAAGAM |
| MON | KAAGAM | ANDHAI |
| TUE | KOZHI | VALLURU |
| WED | MAYIL | MAYIL |
| THU | VALLURU | KOZHI |
| FRI | ANDHAI | MAYIL |
| SAT | VALLURU | KOZHI |

### 2.6 Friend / enemy birds (சத்ரு – மித்ரு), from the Excel summary

| Bird | Waxing enemies | Waxing friends | Waning enemies | Waning friends |
|---|---|---|---|---|
| VALLURU | KAAGAM, KOZHI | MAYIL, ANDHAI | ANDHAI, KOZHI | MAYIL, KAAGAM |
| ANDHAI | MAYIL, KOZHI | VALLURU, KAAGAM | VALLURU, MAYIL | KOZHI, KAAGAM |
| KAAGAM | VALLURU, MAYIL | KOZHI, ANDHAI | MAYIL, KOZHI | ANDHAI, VALLURU |
| KOZHI | VALLURU, ANDHAI | MAYIL, KAAGAM | KAAGAM, VALLURU | MAYIL, ANDHAI |
| MAYIL | ANDHAI, KAAGAM | VALLURU, KOZHI | ANDHAI, KAAGAM | VALLURU, KOZHI |

Relations are symmetric in both tables. Add a unit test asserting this.

### 2.7 Reference config (JSON, load at startup)

```json
{
  "birds": ["VALLURU", "ANDHAI", "KAAGAM", "KOZHI", "MAYIL"],
  "cycle": {
    "WAXING": ["VALLURU", "ANDHAI", "KAAGAM", "KOZHI", "MAYIL"],
    "WANING": ["KOZHI", "KAAGAM", "ANDHAI", "VALLURU", "MAYIL"]
  },
  "activitySequence": {
    "WAXING_DAY":   ["OON", "NADAI", "ARASU", "THUYIL", "SAAVU"],
    "WAXING_NIGHT": ["OON", "ARASU", "SAAVU", "NADAI", "THUYIL"],
    "WANING_DAY":   ["OON", "SAAVU", "THUYIL", "ARASU", "NADAI"],
    "WANING_NIGHT": ["OON", "THUYIL", "NADAI", "SAAVU", "ARASU"]
  },
  "defaultDurationProfile": "PRINTED_TABLES",
  "durationMinutes": {
    "PRINTED_TABLES": {
      "WAXING_DAY":   {"OON": 30, "NADAI": 36, "ARASU": 48, "THUYIL": 18, "SAAVU": 12},
      "WAXING_NIGHT": {"OON": 30, "NADAI": 36, "ARASU": 48, "THUYIL": 18, "SAAVU": 12},
      "WANING_DAY":   {"OON": 48, "NADAI": 36, "ARASU": 18, "THUYIL": 12, "SAAVU": 30},
      "WANING_NIGHT": {"OON": 42, "NADAI": 42, "ARASU": 18, "THUYIL": 18, "SAAVU": 24}
    },
    "NOTES_AND_EXCEL": {
      "WAXING_DAY":   {"OON": 30, "NADAI": 36, "ARASU": 48, "THUYIL": 18, "SAAVU": 12},
      "WAXING_NIGHT": {"OON": 30, "NADAI": 30, "ARASU": 24, "THUYIL": 24, "SAAVU": 36},
      "WANING_DAY":   {"OON": 48, "NADAI": 36, "ARASU": 18, "THUYIL": 12, "SAAVU": 30},
      "WANING_NIGHT": {"OON": 42, "NADAI": 42, "ARASU": 18, "THUYIL": 18, "SAAVU": 24}
    }
  },
  "rulingBird": {
    "WAXING_DAY":   {"SUN":"VALLURU","MON":"ANDHAI","TUE":"VALLURU","WED":"ANDHAI","THU":"KAAGAM","FRI":"KOZHI","SAT":"MAYIL"},
    "WAXING_NIGHT": {"SUN":"KAAGAM","MON":"KOZHI","TUE":"KAAGAM","WED":"KOZHI","THU":"MAYIL","FRI":"VALLURU","SAT":"ANDHAI"},
    "WANING_DAY":   {"SUN":"KOZHI","MON":"MAYIL","TUE":"KOZHI","WED":"KAAGAM","THU":"ANDHAI","FRI":"VALLURU","SAT":"MAYIL"},
    "WANING_NIGHT": {"SUN":"VALLURU","MON":"KOZHI","TUE":"VALLURU","WED":"ANDHAI","THU":"KAAGAM","FRI":"MAYIL","SAT":"KOZHI"}
  },
  "dyingBird": {
    "WAXING": {"SUN":"ANDHAI","MON":"KAAGAM","TUE":"KOZHI","WED":"MAYIL","THU":"VALLURU","FRI":"ANDHAI","SAT":"VALLURU"},
    "WANING": {"SUN":"KAAGAM","MON":"ANDHAI","TUE":"VALLURU","WED":"MAYIL","THU":"KOZHI","FRI":"MAYIL","SAT":"KOZHI"}
  },
  "activityStrengthPercent": {"ARASU": 100, "OON": 80, "NADAI": 60, "THUYIL": 40, "SAAVU": 20},
  "birthBirdByNakshatra": [
    {"nakshatras": [1,2,3,4,5],          "WAXING": "VALLURU", "WANING": "MAYIL"},
    {"nakshatras": [6,7,8,9,10,11],      "WAXING": "ANDHAI",  "WANING": "KOZHI"},
    {"nakshatras": [12,13,14,15,16],     "WAXING": "KAAGAM",  "WANING": "KAAGAM"},
    {"nakshatras": [17,18,19,20,21],     "WAXING": "KOZHI",   "WANING": "ANDHAI"},
    {"nakshatras": [22,23,24,25,26,27],  "WAXING": "MAYIL",   "WANING": "VALLURU"}
  ],
  "relations": {
    "WAXING": {
      "VALLURU": {"enemies": ["KAAGAM","KOZHI"], "friends": ["MAYIL","ANDHAI"]},
      "ANDHAI":  {"enemies": ["MAYIL","KOZHI"],  "friends": ["VALLURU","KAAGAM"]},
      "KAAGAM":  {"enemies": ["VALLURU","MAYIL"],"friends": ["KOZHI","ANDHAI"]},
      "KOZHI":   {"enemies": ["VALLURU","ANDHAI"],"friends": ["MAYIL","KAAGAM"]},
      "MAYIL":   {"enemies": ["ANDHAI","KAAGAM"],"friends": ["VALLURU","KOZHI"]}
    },
    "WANING": {
      "VALLURU": {"enemies": ["ANDHAI","KOZHI"], "friends": ["MAYIL","KAAGAM"]},
      "ANDHAI":  {"enemies": ["VALLURU","MAYIL"],"friends": ["KOZHI","KAAGAM"]},
      "KAAGAM":  {"enemies": ["MAYIL","KOZHI"],  "friends": ["ANDHAI","VALLURU"]},
      "KOZHI":   {"enemies": ["KAAGAM","VALLURU"],"friends": ["MAYIL","ANDHAI"]},
      "MAYIL":   {"enemies": ["ANDHAI","KAAGAM"],"friends": ["VALLURU","KOZHI"]}
    }
  }
}
```

---

## 3. Algorithm

### 3.1 Inputs

```ts
interface PanchaPakshiRequest {
  birthBird: Bird;            // see §3.6 for how to derive it (out of scope here)
  at: ISODateTime;            // the instant to evaluate (with timezone)
  latitude: number;
  longitude: number;
  options?: {
    timeMode?: "SUNRISE_SUNSET" | "FIXED_0600_1800";  // user-configurable, default SUNRISE_SUNSET
    pakshaAt?: "SUNRISE_OF_VEDIC_DAY" | "QUERY_TIME"; // default SUNRISE_OF_VEDIC_DAY (confirmed)
    durationProfile?: "PRINTED_TABLES" | "NOTES_AND_EXCEL"; // default PRINTED_TABLES (§6 item 1)
    locale?: "ta" | "en";
  };
}
```

**Settings.** `timeMode`, `pakshaAt` and `durationProfile` must be exposed as app/user settings and as optional request parameters. Request values override the user setting, and the user setting overrides the system default. Changing a setting must not require a code change or a data migration.

### 3.2 Step 1 — Vedic day, weekday, paksha, period

1. Compute sunrise `S0` and sunset `S1` for the date at the given location, and next sunrise `S2`.
2. **Vedic day rule:** the day runs sunrise → next sunrise. If `at < sunrise(today)`, the Vedic day is *yesterday*, and the period is NIGHT of yesterday's weekday.
3. `weekday` = weekday of the Vedic day's sunrise date.
4. `period` = DAY if `S0 <= at < S1`, else NIGHT.
5. `paksha`: tithi 1–15 → WAXING, 16–30 → WANING. Tithi is taken at sunrise of the Vedic day (default) or at `at`. Use the app's existing panchang/tithi service. If none exists, compute via Swiss Ephemeris (Sun–Moon longitude difference ÷ 12°).
6. `context = paksha + "_" + period`.

In `FIXED_0600_1800` mode use `S0 = 06:00`, `S1 = 18:00`, `S2 = 06:00 next day`. The source Excel assumes this mode.

### 3.3 Step 2 — Yama window

```
window = period == DAY ? [S0, S1] : [S1, S2]
yamaLen = (window.end - window.start) / 5       // = 144 min when 12h
y = floor((at - window.start) / yamaLen)        // 0..4
yamaStart = window.start + y * yamaLen
```

Scaling: all minute durations in §2.3 are defined for a 144-minute yama. For any other yama length use `subLen = yamaLen * (minutes / 144)`.

### 3.4 Step 3 — Main activity of the bird in this yama

```
ruling = rulingBird[context][weekday]
cyc    = rotate(cycle[paksha], startAt = ruling)   // ruling bird first
pos    = indexOf(cyc, birthBird)                    // 0..4
A      = activitySequence[context]
mainActivity = A[(pos + y) % 5]
```

Check: the ruling bird (`pos = 0`) in yama 1 (`y = 0`) always gets `A[0] = OON`, and moves one step along `A` each yama. The bird at `pos` in yama 1 gets `A[pos]`. This reproduces every printed table (see §5).

### 3.5 Step 4 — Sub-activity timeline within the yama

```
k   = indexOf(A, mainActivity)
seq = rotate(A, startAt = k)           // main activity first, then continue the cycle
cursor = yamaStart
for act in seq:
    len = yamaLen * durationMinutes[durationProfile][context][act] / 144
    emit { activity: act, start: cursor, end: cursor + len }
    cursor += len
```

The sub-activity whose interval contains `at` is the current sub-activity. Show it as `main/sub` (e.g. `துயில் / ஊண்`), as in the "சூட்சும தொழில் நேரம்" table.
Each sub-interval's duration depends on the sub-activity itself, not on its position. The Excel's left-hand time columns are layout placeholders and must not be copied (§6 item 4).

### 3.6 Birth bird (nakshatra-based, confirmed by product owner)

The birth bird is derived from the **birth nakshatra** and the **paksha at the moment of birth**. Your PDF has no legible table for this, so the table below follows the grouping that most published Pancha Pakshi sources agree on. These are consistent with each other: the Spiritual Madurai, ClickAstro, AstroGiva and Hindu Blog tables. A few sites give variants (one regroups the nakshatras, another lists Crow/Owl for Anuradha–Uttarashada). Those are treated as outliers. **Verify this table against your own source text before release.** It lives in config (§2.7), so corrections need no code change.

| # | Nakshatra (enum) | தமிழ் | Born in waxing (வளர்பிறை) | Born in waning (தேய்பிறை) |
|---|---|---|---|---|
| 1 | ASHWINI | அசுவினி | VALLURU | MAYIL |
| 2 | BHARANI | பரணி | VALLURU | MAYIL |
| 3 | KRITTIKA | கார்த்திகை | VALLURU | MAYIL |
| 4 | ROHINI | ரோகிணி | VALLURU | MAYIL |
| 5 | MRIGASHIRA | மிருகசீரிடம் | VALLURU | MAYIL |
| 6 | ARDRA | திருவாதிரை | ANDHAI | KOZHI |
| 7 | PUNARVASU | புனர்பூசம் | ANDHAI | KOZHI |
| 8 | PUSHYA | பூசம் | ANDHAI | KOZHI |
| 9 | ASHLESHA | ஆயில்யம் | ANDHAI | KOZHI |
| 10 | MAGHA | மகம் | ANDHAI | KOZHI |
| 11 | PURVA_PHALGUNI | பூரம் | ANDHAI | KOZHI |
| 12 | UTTARA_PHALGUNI | உத்திரம் | KAAGAM | KAAGAM |
| 13 | HASTA | அஸ்தம் | KAAGAM | KAAGAM |
| 14 | CHITRA | சித்திரை | KAAGAM | KAAGAM |
| 15 | SWATI | சுவாதி | KAAGAM | KAAGAM |
| 16 | VISHAKHA | விசாகம் | KAAGAM | KAAGAM |
| 17 | ANURADHA | அனுஷம் | KOZHI | ANDHAI |
| 18 | JYESHTHA | கேட்டை | KOZHI | ANDHAI |
| 19 | MOOLA | மூலம் | KOZHI | ANDHAI |
| 20 | PURVASHADHA | பூராடம் | KOZHI | ANDHAI |
| 21 | UTTARASHADHA | உத்திராடம் | KOZHI | ANDHAI |
| 22 | SHRAVANA | திருவோணம் | MAYIL | VALLURU |
| 23 | DHANISHTA | அவிட்டம் | MAYIL | VALLURU |
| 24 | SHATABHISHA | சதயம் | MAYIL | VALLURU |
| 25 | PURVABHADRA | பூரட்டாதி | MAYIL | VALLURU |
| 26 | UTTARABHADRA | உத்திரட்டாதி | MAYIL | VALLURU |
| 27 | REVATI | ரேவதி | MAYIL | VALLURU |

Pattern: the five groups are Vulture / Owl / Crow / Cock / Peacock for waxing, in nakshatra order. The waning column is the same grouping with the birds in reverse order (Peacock, Cock, Crow, Owl, Vulture), which matches the reversed waning bird cycle in §2.1. Group sizes are 5, 6, 5, 5, 6.

```ts
interface BirthBirdResolver { resolve(profile: UserProfile): Bird }

// NakshatraBirthBirdResolver
nakshatraNo = floor(moonSiderealLongitudeAtBirth / (360 / 27)) + 1   // 1..27
birthPaksha = paksha of the tithi at the exact birth moment          // not sunrise
birthBird   = birthBirdByNakshatra[nakshatraNo][birthPaksha]
```

Rules:
- The birth bird is **permanent** for a person. It does not change with the paksha at evaluation time. Only the day's context (§2.2) changes.
- The birth paksha is taken at the exact birth moment, as in the sources above. The "paksha at sunrise" decision (§3.1 `pakshaAt`) applies only to evaluating a day, not to finding the birth bird.
- Use the 27 equal nakshatras. Abhijit is not used.
- Reuse the app's existing sidereal setup (default Lahiri ayanamsa, configurable) for the Moon longitude.
- If the Moon is within a small margin of a nakshatra or tithi boundary (suggest 0.05°), show a warning that birth time accuracy matters and offer a manual override.
- Always allow the user to choose the bird manually.

### 3.7 Output

```ts
interface PanchaPakshiResult {
  context: "WAXING_DAY" | "WAXING_NIGHT" | "WANING_DAY" | "WANING_NIGHT";
  weekday: Weekday;
  vedicDate: string;
  rulingBird: Bird;
  dyingBird: Bird;
  isBirthBirdDying: boolean;            // birthBird === dyingBird
  relationToRulingBird: "SELF" | "FRIEND" | "ENEMY" | "NEUTRAL";
  yama: { index: 1|2|3|4|5; start: ISO; end: ISO };
  current: {
    mainActivity: Activity;
    subActivity: Activity;
    subStart: ISO; subEnd: ISO;
    strengthPercent: { main: number; sub: number };
  };
  yamaTimeline: Array<{ activity: Activity; start: ISO; end: ISO }>;   // 5 sub-periods
  dayTimeline: Array<{ yamaIndex: number; start: ISO; end: ISO; mainActivity: Activity }>;  // 5 yamas
  warnings: string[];                   // e.g. location polar edge cases, data-profile notes
}
```

`relationToRulingBird` uses §2.6: enemy list → ENEMY, friend list → FRIEND, same → SELF, otherwise NEUTRAL (every bird is either friend or enemy of the other four in the table, so NEUTRAL should be unreachable. Keep it as a safe fallback).

---

## 4. Edge cases

- **Before sunrise:** belongs to previous Vedic day's night (weekday and paksha of the previous day).
- **Night crossing midnight:** timelines for night yamas span two calendar dates. Keep `Date` objects, never `HH:mm` strings, internally.
- **Paksha change mid-day:** default is paksha at sunrise of the Vedic day. Expose the option in §3.1.
- **Polar or extreme latitudes:** if sunrise or sunset cannot be computed, fall back to `FIXED_0600_1800` and add a `warnings` entry.
- **DST / time zones:** compute in UTC internally, convert for display using the location's IANA zone.
- **Boundary instants:** intervals are half-open `[start, end)`.
- **Rounding:** do not round sub-period boundaries in calculation; round only for display (to the minute).

---

## 5. Golden test vectors

Fixed-time mode (06:00 / 18:00), paksha and weekday given directly. "Printed table check" refers to the matching "தொழில் முறை சக்கரம்" page in the PDF.

| # | Context | Weekday | Bird | At | Ruling | Yama | Main | Sub timeline (sub in bold at `At`) |
|---|---|---|---|---|---|---|---|---|
| 1 | WAXING_DAY | TUE | KAAGAM | 09:00 | VALLURU | 2 | THUYIL | THUYIL 08:24–08:42, SAAVU 08:42–08:54, **OON 08:54–09:24**, NADAI 09:24–10:00, ARASU 10:00–10:48 |
| 2 | WAXING_NIGHT | THU | MAYIL | 23:30 | MAYIL | 3 | SAAVU | SAAVU 22:48–23:00, **NADAI 23:00–23:36**, THUYIL 23:36–23:54, OON 23:54–00:24, ARASU 00:24–01:12 |
| 3 | WANING_DAY | WED | KOZHI | 14:00 | KAAGAM | 4 | THUYIL | THUYIL 13:12–13:24, ARASU 13:24–13:42, **NADAI 13:42–14:18**, OON 14:18–15:06, SAAVU 15:06–15:36 |
| 4 | WANING_NIGHT | SAT | VALLURU | 03:00 (Sun calendar date, belongs to Sat night) | KOZHI | 4 | THUYIL | THUYIL 01:12–01:30, NADAI 01:30–02:12, SAAVU 02:12–02:36, ARASU 02:36–02:54, **OON 02:54–03:36** |
| 5 | WANING_NIGHT | FRI | KOZHI | 21:00 | MAYIL | 2 | NADAI | **NADAI 20:24–21:06**, SAAVU 21:06–21:30, ARASU 21:30–21:48, OON 21:48–22:30, THUYIL 22:30–22:48 |

Printed table checks for the main activity:
- #1: Sun–Tue waxing day, row 2: வல்லூறு நடை, ஆந்தை அரசு, காகம் துயில், கோழி சாவு, மயில் ஊண்.
- #2: Thursday waxing night, row 3: மயில் சாவு.
- #3: Wednesday waning day, row 4: கோழி துயில்.
- #4: Mon–Sat waning night, row 4: வல்லூறு துயில்.
- #5: Friday waning night, row 2: கோழி நடை.

Test #2 uses the default `PRINTED_TABLES` durations. Add a second test #2b with the `NOTES_AND_EXCEL` profile. The main activity is the same (SAAVU) and the sub timeline becomes SAAVU 22:48–23:24, **NADAI 23:24–23:54**, THUYIL 23:54–00:18, OON 00:18–00:48, ARASU 00:48–01:12.

Additional required tests:
1. **Full-table regression:** for all 4 contexts × 5 ruling birds × 5 yamas × 5 birds, generate the grid and assert each yama row is a cyclic shift of the previous one (activity moves one step along `A`).
2. **Row-1 invariant:** in yama 1 the activity of the k-th bird in the cycle equals `A[k]`.
3. **Duration totals:** every duration row sums to 144.
4. **Symmetry:** the friend/enemy tables are symmetric.
5. **Dying bird is a bird:** every dying-bird entry exists in the bird list. Use it to catch typos.
6. **Boundary tests:** 05:59 vs 06:00, 17:59 vs 18:00, and exactly at each yama boundary.
7. **Birth bird table:** all 27 nakshatras are present in each paksha. Group sizes are 5/6/5/5/6. Spot checks: Ashwini waxing = VALLURU, Ashwini waning = MAYIL, Magha waxing = ANDHAI, Magha waning = KOZHI, Uttara Phalguni both = KAAGAM, Anuradha waxing = KOZHI, Anuradha waning = ANDHAI, Revati waxing = MAYIL, Revati waning = VALLURU.

---

## 6. Data discrepancies in the source PDF and the decisions taken

| # | Finding | Decision |
|---|---|---|
| 1 | **Waxing night durations.** The printed Pūrvapaksha *night* tables use the same durations as the day tables (ஊண் 1¼, நடை 1½, அரசு 2, துயில் ¾, சாவு ½). The handwritten notes (p.4) and the Excel duration summary both give 30 / 30 / 24 / 24 / 36 min. The three other contexts are consistent across all sources. | **Resolved by the product owner:** use the printed tables (`PRINTED_TABLES`, default). `NOTES_AND_EXCEL` stays available as an alternative profile. |
| 2 | **Excel master table ("பஞ்ச பட்சி தொழில் அட்டவணை") disagrees with the printed tables for waxing night, waning day and waning night.** Its column order and some cells differ (e.g. waning day, ruling KOZHI, yama 1: Excel gives ஆந்தை சாவு / மயில் துயில; printed gives காகம் சாவு / ஆந்தை துயில்). It matches the printed tables for waxing day only. | The printed tables are canonical. The handwritten p.3 notes independently confirm the waning day and waning night bird order and activity sequences. Do not import the Excel master grid. |
| 3 | Handwritten p.3 waxing-night bird order looks different from the printed one, but the handwriting is ambiguous. | Printed tables (five different weekday pages agree with each other) win. |
| 4 | The Excel "சூட்சும தொழில் நேரம்" (sub-activity) tables reuse the same left-hand clock times (6:00–6:30, 8:24–9:00 …) for all four contexts. | Compute sub-intervals from §2.3 durations. Ignore those clock columns. The rotate-from-main rule is confirmed for waxing day and waning day. For the two night contexts the Excel header order is hard to read. The same rule is assumed. **Verify with the content owner.** |
| 5 | The Excel assumes a fixed 06:00–18:00 day. | **Resolved:** both modes are configurable (`timeMode`). Default is real sunrise/sunset; the fixed mode matches the PDF. |
| 6 | A single printed page (Pūrvapaksha night, Tue/Wed) has a circled cell (அரசு 2). It has no effect on the data. | Ignored. |
| 7 | Strength percentages come from a handwritten line (p.2). The order is read as ARASU 100, OON 80, NADAI 60, THUYIL 40, SAAVU 20, which matches the usual tradition. | Stored in config, flagged "medium confidence". |
| 8 | Handwritten pages 1–3 also hold items that are not reliably legible: a letter→bird mapping for name-based birth bird, a planet→bird association list, per-activity interpretive text, and a mantra section. | **Partly resolved:** birth bird by nakshatra is now specified (§3.6, verify the table). Still not implemented: name-letter mapping, planet→bird list, interpretation text and mantras. Provide `interpretation` content as separate data once the owner supplies a clean copy. |

---

## 7. Implementation guidance

### 7.1 Suggested module layout

```
pancha-pakshi/
  config/pancha_pakshi.json      # §2.7, data only, no logic
  domain/types.ts                # enums and interfaces
  domain/context.ts              # vedic day, weekday, paksha, period resolution (§3.2)
  domain/engine.ts               # §3.3–3.5 pure functions, no I/O
  domain/relations.ts            # friend/enemy and dying-bird checks
  domain/birthBird.ts            # nakshatra → birth bird (§3.6)
  services/sun.ts               # sunrise/sunset provider (interface + adapter)
  services/tithi.ts             # tithi provider (interface + adapter to existing panchang code)
  api/handlers.ts               # HTTP layer
  i18n/ta.json, en.json         # names and labels
  tests/                        # §5
```

Keep the engine **pure and deterministic**: inputs are sunrise, sunset, next sunrise, weekday, paksha, bird, instant. That makes the golden tests trivial.

### 7.2 API

```
POST /api/v1/pancha-pakshi/evaluate
  body: PanchaPakshiRequest        → PanchaPakshiResult

GET  /api/v1/pancha-pakshi/day?date=YYYY-MM-DD&lat=..&lon=..&bird=KAAGAM
  → { day: PanchaPakshiResult-like timeline for the 5 day yamas, night: same for 5 night yamas }

GET  /api/v1/pancha-pakshi/reference
  → static tables from §2 (birds, activities, ruling/dying birds, relations) with ta/en labels
```

### 7.3 Relational schema (generic SQL, adapt to your DB)

The app already keeps karaka datasets as SQL files, so the reference data fits the same style.

```sql
CREATE TABLE pp_bird (
  code        VARCHAR(16) PRIMARY KEY,
  name_ta     VARCHAR(32) NOT NULL,
  name_en     VARCHAR(32) NOT NULL,
  letter_waxing_ta VARCHAR(4) NOT NULL,
  letter_waning_ta VARCHAR(4) NOT NULL
);

CREATE TABLE pp_activity (
  code        VARCHAR(16) PRIMARY KEY,
  name_ta     VARCHAR(32) NOT NULL,
  name_en     VARCHAR(32) NOT NULL,
  strength_percent SMALLINT NOT NULL
);

-- Birth bird by birth nakshatra (see section 3.6)
CREATE TABLE pp_nakshatra_bird (
  nakshatra_no SMALLINT PRIMARY KEY CHECK (nakshatra_no BETWEEN 1 AND 27),
  code         VARCHAR(24) NOT NULL,
  name_ta      VARCHAR(32) NOT NULL,
  bird_waxing  VARCHAR(16) NOT NULL REFERENCES pp_bird(code),
  bird_waning  VARCHAR(16) NOT NULL REFERENCES pp_bird(code)
);

-- context: WAXING_DAY | WAXING_NIGHT | WANING_DAY | WANING_NIGHT
CREATE TABLE pp_activity_sequence (
  context     VARCHAR(16) NOT NULL,
  seq_index   SMALLINT NOT NULL CHECK (seq_index BETWEEN 0 AND 4),
  activity    VARCHAR(16) NOT NULL REFERENCES pp_activity(code),
  duration_min SMALLINT NOT NULL,
  duration_profile VARCHAR(24) NOT NULL DEFAULT 'PRINTED_TABLES',
  PRIMARY KEY (context, seq_index, duration_profile)
);

CREATE TABLE pp_cycle (
  paksha      VARCHAR(8) NOT NULL,          -- WAXING | WANING
  position    SMALLINT NOT NULL CHECK (position BETWEEN 0 AND 4),
  bird        VARCHAR(16) NOT NULL REFERENCES pp_bird(code),
  PRIMARY KEY (paksha, position)
);

CREATE TABLE pp_ruling_bird (
  context     VARCHAR(16) NOT NULL,
  weekday     VARCHAR(3)  NOT NULL,         -- SUN..SAT
  bird        VARCHAR(16) NOT NULL REFERENCES pp_bird(code),
  PRIMARY KEY (context, weekday)
);

CREATE TABLE pp_dying_bird (
  paksha      VARCHAR(8)  NOT NULL,
  weekday     VARCHAR(3)  NOT NULL,
  bird        VARCHAR(16) NOT NULL REFERENCES pp_bird(code),
  PRIMARY KEY (paksha, weekday)
);

CREATE TABLE pp_bird_relation (
  paksha      VARCHAR(8)  NOT NULL,
  bird        VARCHAR(16) NOT NULL REFERENCES pp_bird(code),
  other_bird  VARCHAR(16) NOT NULL REFERENCES pp_bird(code),
  relation    VARCHAR(8)  NOT NULL CHECK (relation IN ('FRIEND','ENEMY')),
  PRIMARY KEY (paksha, bird, other_bird)
);
```

Seed the tables from the JSON in §2.7 (generate the INSERT statements with a script rather than by hand). Seed both duration profiles; they differ only for WAXING_NIGHT.

### 7.4 UI suggestions

- Day view: two rows of five yama blocks (day and night), each coloured by the bird's main activity. Tap a block to see the five sub-periods.
- "Now" card: main/sub activity, time remaining in the sub-period, strength %, and a badge if today's dying bird equals the user's bird.
- Settings screen: a switch for time mode (sunrise/sunset or fixed 06:00–18:00) and, optionally, the duration profile.
- Always show the paksha, weekday and ruling bird used, so users can audit the result.
- Add a "Data source / calculation mode" footnote (sunrise-based or fixed 6–6), since traditional charts differ.

### 7.5 Non-functional

- Pure engine functions, no network calls. Cache sunrise/sunset per (date, lat, lon).
- All reference data comes from config or DB, not hard-coded in logic, so the §6 decisions can be flipped without a release.
- Localise all labels. Use Tamil names from §1.1 as `name_ta`.
- Log the config version (`durationProfile`, data checksum) in every API response for traceability.

---

## 8. Open questions for the product owner

1. *(Resolved)* Waxing-night durations follow the printed tables.
2. *(Resolved)* Birth bird is nakshatra-based (§3.6). Please verify the table against your own source text.
3. Provide interpretation text for each of the 5 activities (and any sub-activity combinations) if the app should show predictions.
4. *(Resolved)* Sunrise-based and fixed 06:00–18:00 timing are both configurable; default is sunrise-based.
5. *(Resolved)* Paksha is taken at sunrise of the Vedic day (default `pakshaAt`).
