# பஞ்ச பட்சி — தொழில்நுட்ப விவரக்குறிப்பு (Technical Specification)

பயன்படுத்துவோர்: ஜோதிட செயலியின் பஞ்ச பட்சி பகுதியை உருவாக்கும் code assistant / டெவலப்பர்.
மூலம்: பயனர் வழங்கிய PDF (கையெழுத்துக் குறிப்புகள், அச்சிட்ட "தொழில் முறை சக்கரம்" அட்டவணைகள், Excel சுருக்கம்).
நிரலாக்க மொழி சார்பற்றது. குறியீட்டு எடுத்துக்காட்டுகள் TypeScript பாணி pseudocode. பயனருக்குக் காட்டும் அனைத்து உரைகளும் தமிழ் (முதன்மை), ஆங்கிலம் இரண்டையும் ஆதரிக்க வேண்டும்.

> குறிப்பு: குறியீட்டு அடையாளங்கள் (enum பெயர்கள், JSON keys, SQL பெயர்கள்) ஆங்கிலத்திலேயே இருக்க வேண்டும். விளக்கங்கள் மட்டும் தமிழில் உள்ளன.

---

## 0. இந்த ஆவணத்தை எப்படிப் படிப்பது

1. பிரிவுகள் 1–4: துறை (domain), தரவு (உண்மை மூலம்), கணக்கீட்டு வழிமுறை.
2. பிரிவு 5: அச்சிட்ட அட்டவணைகளுடன் சரிபார்க்கப்பட்ட test vectors.
3. பிரிவு 6: **PDF-இல் கண்டறிந்த தரவு முரண்பாடுகளும் எடுத்த முடிவுகளும்**. அவற்றை இயல்புநிலையாகச் செயல்படுத்துங்கள்; பாதிக்கப்பட்ட தரவை config-இல் வைத்திருங்கள், அப்போது code மாற்றாமல் மாற்றலாம்.
4. பிரிவு 7: தரவு மாதிரி, API, project அமைப்பு.

---

## 1. கருத்து விளக்கம்

பஞ்ச பட்சி ("ஐந்து பறவைகள்") ஒரு தமிழ் நேரக் கணிப்பு முறை. ஐந்து பறவைகளும் ஒவ்வொரு நேரத்திலும் ஐந்து தொழில்களில் ஒன்றைச் செய்யும். ஒருவரின் **பிறந்த பட்சி**யின் தொழில், குறிப்பிட்ட நேரம் எவ்வளவு சாதகம் என்பதைக் காட்டும்.

நோக்கம்: பயனரின் பிறந்த பட்சி, தேதி/நேரம், இடம் ஆகியவற்றைக் கொடுத்தால் பின்வருவனவற்றைத் தர வேண்டும்:

- தற்போதைய *யாமத்தில்* (யாமம், ≈2 மணி 24 நிமிட பகுதி) பட்சியின் **முதன்மைத் தொழில்**, அந்த யாமத்துக்குள் **சூட்சும தொழில்** வரிசை.
- அந்தப் பட்சிக்கான பகல்/இரவு முழு நேர அட்டவணை.
- அந்நாளின் **அதிகாரப் பட்சி**, **படுபட்சி**.
- ஒவ்வொரு தொழிலின் வலிமை சதவீதம், பட்சிகளின் நட்பு/பகை உறவுகள்.

### 1.1 சொற்களஞ்சியம் / Enum

| Enum | தமிழ் | ஆங்கிலம் |
|---|---|---|
| `VALLURU` | வல்லூறு | Vulture / Hawk |
| `ANDHAI` | ஆந்தை | Owl |
| `KAAGAM` | காகம் | Crow |
| `KOZHI` | கோழி | Cock |
| `MAYIL` | மயில் | Peacock |

| தொழில் enum | தமிழ் | ஆங்கிலம் | வலிமை % (பிரிவு 6, உருப்படி 7) |
|---|---|---|---|
| `ARASU` | அரசு | Ruling | 100 |
| `OON` | ஊண் | Eating | 80 |
| `NADAI` | நடை | Walking | 60 |
| `THUYIL` | துயில் | Sleeping | 40 |
| `SAAVU` | சாவு | Dying | 20 |

| சொல் | தமிழ் | பொருள் |
|---|---|---|
| Waxing | வளர்பிறை / பூர்வபக்ஷம் | சுக்ல பட்சம் (திதி 1–15) |
| Waning | தேய்பிறை / அமரபக்ஷம் | கிருஷ்ண பட்சம் (திதி 16–30) |
| Day / Night | பகல் / இரவு | சூரியோதயம்→சூரிய அஸ்தமனம் / அஸ்தமனம்→அடுத்த உதயம் |
| Yama | யாமம் / ஜாமம் | பகல் அல்லது இரவின் 5 சம பகுதிகளில் ஒன்று (12 மணி நேரமெனில் 2 மணி 24 நிமிடம்) |
| Nazhigai | நாழிகை | 24 நிமிடம். மூல அட்டவணைகளில் கால அளவு நாழிகையில் உள்ளது (1¼ = 30 நிமிடம்) |
| Ruling bird | அதிகாரப் பட்சி | அந்தப் பகல்/இரவின் சுழற்சியைத் தொடங்கும் பறவை |
| Dying bird | படுபட்சி | அந்த வாரநாளுக்கு அசுபமான பறவை |

வாரநாட்கள்: ஞாயிறு SUN, திங்கள் MON, செவ்வாய் TUE, புதன் WED, வியாழன் THU, வெள்ளி FRI, சனி SAT.

### 1.2 எழுத்து ↔ பட்சி இணைப்பு (அட்சரம், அட்டவணைத் தலைப்புகளில் அச்சிடப்பட்டது)

| எழுத்து | வளர்பிறை பட்சி | தேய்பிறை பட்சி |
|---|---|---|
| அ | VALLURU (வல்லூறு) | KOZHI (கோழி) |
| இ | ANDHAI (ஆந்தை) | VALLURU (வல்லூறு) |
| உ | KAAGAM (காகம்) | ANDHAI (ஆந்தை) |
| எ | KOZHI (கோழி) | MAYIL (மயில்) |
| ஒ | MAYIL (மயில்) | KAAGAM (காகம்) |

இந்த எழுத்துகள் அச்சிட்ட அட்டவணைகளின் நெடுவரிசைகளுக்கான குறியீடுகள். இவை காட்சிக்கான metadata மட்டுமே.

---

## 2. மைய தரவு (உண்மை மூலம்)

நான்கு **சூழல்கள்** (contexts) உள்ளன: `WAXING_DAY` (வளர்பிறை பகல்), `WAXING_NIGHT` (வளர்பிறை இரவு), `WANING_DAY` (தேய்பிறை பகல்), `WANING_NIGHT` (தேய்பிறை இரவு).

### 2.1 பட்சி சுழற்சி வரிசை (பட்சத்துக்கு ஒன்று)

எல்லா அச்சிட்ட அட்டவணைகளிலும் பட்சி நெடுவரிசைகள் இந்த வட்ட வரிசையில் வரும்; **அதிகாரப் பட்சியில் தொடங்கி** சுற்றி வரும்.

```
வளர்பிறை (பகல், இரவு): VALLURU → ANDHAI → KAAGAM → KOZHI → MAYIL → (மீண்டும் VALLURU)
தேய்பிறை (பகல், இரவு): KOZHI   → KAAGAM → ANDHAI → VALLURU → MAYIL → (மீண்டும் KOZHI)
```

எ.கா.: வளர்பிறை, அதிகாரப் பட்சி = KAAGAM → நெடுவரிசை வரிசை `[KAAGAM, KOZHI, MAYIL, VALLURU, ANDHAI]`.
தேய்பிறை, அதிகாரப் பட்சி = MAYIL → `[MAYIL, KOZHI, KAAGAM, ANDHAI, VALLURU]`.

### 2.2 தொழில் வரிசை (சூழலுக்கு ஒன்று)

தொழில் வரிசை `A` என்பது **அதிகாரப் பட்சியின் தொழில் யாமம் 1…5 முழுவதும்** என்பதையும், யாமம் 1-இல் சுழற்சியின் 1…5-ஆம் பட்சியின் தொழிலையும் குறிக்கும்.

| சூழல் | A[0] | A[1] | A[2] | A[3] | A[4] |
|---|---|---|---|---|---|
| WAXING_DAY | OON (ஊண்) | NADAI (நடை) | ARASU (அரசு) | THUYIL (துயில்) | SAAVU (சாவு) |
| WAXING_NIGHT | OON (ஊண்) | ARASU (அரசு) | SAAVU (சாவு) | NADAI (நடை) | THUYIL (துயில்) |
| WANING_DAY | OON (ஊண்) | SAAVU (சாவு) | THUYIL (துயில்) | ARASU (அரசு) | NADAI (நடை) |
| WANING_NIGHT | OON (ஊண்) | THUYIL (துயில்) | NADAI (நடை) | SAAVU (சாவு) | ARASU (அரசு) |

### 2.3 சூட்சும தொழில் கால அளவு (நிமிடங்கள்; ஒவ்வொரு வரிசையும் மொத்தம் 144)

| சூழல் | OON | NADAI | ARASU | THUYIL | SAAVU |
|---|---|---|---|---|---|
| WAXING_DAY | 30 | 36 | 48 | 18 | 12 |
| WAXING_NIGHT | 30 | 36 | 48 | 18 | 12 |
| WANING_DAY | 48 | 36 | 18 | 12 | 30 |
| WANING_NIGHT | 42 | 42 | 18 | 18 | 24 |

நாழிகையில் (கையெழுத்துக் குறிப்பு ப.4): வளர்பிறை பகல் 1¼ / 1½ / 2 / ¾ / ½; வளர்பிறை இரவு 1¼ / 1½ / 2 / ¾ / ½ (அச்சிட்ட அட்டவணை; மாற்று `NOTES_AND_EXCEL` profile: 1¼ / 1¼ / 1 / 1 / 1½); தேய்பிறை பகல் 2 / 1½ / ¾ / ½ / 1¼; தேய்பிறை இரவு 1¾ / 1¾ / ¾ / ¾ / 1.
நிமிடங்களை முழு எண்ணாகச் சேமிக்கவும்; scaled mode-க்காக (பிரிவு 3.3) `minutes / 144` பின்னத்தையும் சேமிக்கவும்.
**முடிவு (தயாரிப்பு உரிமையாளர்): WAXING_NIGHT-க்கு அச்சிட்ட அட்டவணைகளே பயன்படுத்தப்படும்.** மாற்று `NOTES_AND_EXCEL` profile (30/30/24/24/36) ஒரு அமைப்பாகத் தேர்ந்தெடுக்கக் கிடைக்கும். பிரிவு 6, உருப்படி 1-ஐப் பாருங்கள்.

### 2.4 வாரநாள் வாரியான அதிகாரப் பட்சி

| வாரநாள் | WAXING_DAY | WAXING_NIGHT | WANING_DAY | WANING_NIGHT |
|---|---|---|---|---|
| SUN | VALLURU | KAAGAM | KOZHI | VALLURU |
| MON | ANDHAI | KOZHI | MAYIL | KOZHI |
| TUE | VALLURU | KAAGAM | KOZHI | VALLURU |
| WED | ANDHAI | KOZHI | KAAGAM | ANDHAI |
| THU | KAAGAM | MAYIL | ANDHAI | KAAGAM |
| FRI | KOZHI | VALLURU | VALLURU | MAYIL |
| SAT | MAYIL | ANDHAI | MAYIL | KOZHI |

### 2.5 வாரநாள் வாரியான படுபட்சி

ஒரு பட்சத்துக்குள் பகல், இரவு இரண்டிலும் ஒன்றே.

| வாரநாள் | வளர்பிறை | தேய்பிறை |
|---|---|---|
| SUN | ANDHAI | KAAGAM |
| MON | KAAGAM | ANDHAI |
| TUE | KOZHI | VALLURU |
| WED | MAYIL | MAYIL |
| THU | VALLURU | KOZHI |
| FRI | ANDHAI | MAYIL |
| SAT | VALLURU | KOZHI |

### 2.6 நட்பு / பகை பட்சிகள் (சத்ரு – மித்ரு), Excel சுருக்கத்திலிருந்து

| பட்சி | வளர்பிறை பகை | வளர்பிறை நட்பு | தேய்பிறை பகை | தேய்பிறை நட்பு |
|---|---|---|---|---|
| VALLURU | KAAGAM, KOZHI | MAYIL, ANDHAI | ANDHAI, KOZHI | MAYIL, KAAGAM |
| ANDHAI | MAYIL, KOZHI | VALLURU, KAAGAM | VALLURU, MAYIL | KOZHI, KAAGAM |
| KAAGAM | VALLURU, MAYIL | KOZHI, ANDHAI | MAYIL, KOZHI | ANDHAI, VALLURU |
| KOZHI | VALLURU, ANDHAI | MAYIL, KAAGAM | KAAGAM, VALLURU | MAYIL, ANDHAI |
| MAYIL | ANDHAI, KAAGAM | VALLURU, KOZHI | ANDHAI, KAAGAM | VALLURU, KOZHI |

இரண்டு அட்டவணைகளிலும் உறவுகள் சமச்சீரானவை (symmetric). இதை உறுதிசெய்ய ஒரு unit test சேர்க்கவும்.

### 2.7 குறிப்பு config (JSON, தொடக்கத்தில் ஏற்றவும்)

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

## 3. கணக்கீட்டு வழிமுறை (Algorithm)

### 3.1 உள்ளீடுகள்

```ts
interface PanchaPakshiRequest {
  birthBird: Bird;            // பிறந்த பட்சியைப் பெறுவது பிரிவு 3.6 (இங்கு வரம்புக்கு வெளியே)
  at: ISODateTime;            // கணிக்க வேண்டிய நேரம் (time zone உடன்)
  latitude: number;
  longitude: number;
  options?: {
    timeMode?: "SUNRISE_SUNSET" | "FIXED_0600_1800";  // பயனர் மாற்றக்கூடியது, இயல்பு SUNRISE_SUNSET
    pakshaAt?: "SUNRISE_OF_VEDIC_DAY" | "QUERY_TIME"; // இயல்பு SUNRISE_OF_VEDIC_DAY (உறுதிசெய்யப்பட்டது)
    durationProfile?: "PRINTED_TABLES" | "NOTES_AND_EXCEL"; // இயல்பு PRINTED_TABLES (பிரிவு 6 உருப்படி 1)
    locale?: "ta" | "en";
  };
}
```

**அமைப்புகள் (Settings).** `timeMode`, `pakshaAt`, `durationProfile` ஆகியவற்றைச் செயலி/பயனர் அமைப்புகளாகவும், விருப்ப request அளவுருக்களாகவும் வழங்க வேண்டும். request மதிப்பு பயனர் அமைப்பை மீறும்; பயனர் அமைப்பு கணினி இயல்பை மீறும். அமைப்பை மாற்ற code மாற்றமோ தரவு migration-ஓ தேவைப்படக் கூடாது.

### 3.2 படி 1 — வேத நாள், வாரநாள், பட்சம், பகல்/இரவு

1. கொடுக்கப்பட்ட இடத்தில் அந்தத் தேதிக்கான சூரியோதயம் `S0`, அஸ்தமனம் `S1`, அடுத்த நாள் உதயம் `S2` ஆகியவற்றைக் கணக்கிடுங்கள்.
2. **வேத நாள் விதி:** நாள் சூரியோதயத்தில் தொடங்கி அடுத்த சூரியோதயம் வரை. `at < sunrise(today)` எனில் வேத நாள் *நேற்று*; காலம் நேற்றைய வாரநாளின் இரவு.
3. `weekday` = வேத நாளின் உதயத் தேதியின் வாரநாள்.
4. `period` = `S0 <= at < S1` எனில் DAY, இல்லையெனில் NIGHT.
5. `paksha`: திதி 1–15 → WAXING, 16–30 → WANING. திதி, வேத நாளின் சூரியோதயத்தில் (இயல்பு) அல்லது `at`-இல் எடுக்கப்படும். செயலியில் ஏற்கனவே உள்ள பஞ்சாங்க/திதி சேவையைப் பயன்படுத்துங்கள். இல்லையெனில் Swiss Ephemeris மூலம் (சூரிய–சந்திர தீர்க்கரேகை வேறுபாடு ÷ 12°) கணக்கிடுங்கள்.
6. `context = paksha + "_" + period`.

`FIXED_0600_1800` முறையில் `S0 = 06:00`, `S1 = 18:00`, `S2 = அடுத்த நாள் 06:00`. மூல Excel இந்த முறையையே கருதுகிறது.

### 3.3 படி 2 — யாம சாளரம்

```
window = period == DAY ? [S0, S1] : [S1, S2]
yamaLen = (window.end - window.start) / 5       // 12 மணி நேரமெனில் 144 நிமிடம்
y = floor((at - window.start) / yamaLen)        // 0..4
yamaStart = window.start + y * yamaLen
```

அளவுமாற்றம்: பிரிவு 2.3-இல் உள்ள நிமிடக் கால அளவுகள் 144 நிமிட யாமத்துக்கானவை. வேறு யாம நீளத்துக்கு `subLen = yamaLen * (minutes / 144)` எனப் பயன்படுத்துங்கள்.

### 3.4 படி 3 — இந்த யாமத்தில் பட்சியின் முதன்மைத் தொழில்

```
ruling = rulingBird[context][weekday]
cyc    = rotate(cycle[paksha], startAt = ruling)   // அதிகாரப் பட்சி முதலில்
pos    = indexOf(cyc, birthBird)                    // 0..4
A      = activitySequence[context]
mainActivity = A[(pos + y) % 5]
```

சரிபார்ப்பு: அதிகாரப் பட்சி (`pos = 0`) யாமம் 1-இல் (`y = 0`) எப்போதும் `A[0] = OON` பெறும்; ஒவ்வொரு யாமத்திலும் `A`-இல் ஒரு படி நகரும். `pos` இடத்தில் உள்ள பட்சி யாமம் 1-இல் `A[pos]` பெறும். இது அச்சிட்ட எல்லா அட்டவணைகளையும் மீண்டும் உருவாக்கும் (பிரிவு 5).

### 3.5 படி 4 — யாமத்துக்குள் சூட்சும தொழில் வரிசை

```
k   = indexOf(A, mainActivity)
seq = rotate(A, startAt = k)           // முதன்மைத் தொழில் முதலில், பிறகு சுழற்சி தொடரும்
cursor = yamaStart
for act in seq:
    len = yamaLen * durationMinutes[durationProfile][context][act] / 144
    emit { activity: act, start: cursor, end: cursor + len }
    cursor += len
```

`at` நேரத்தைக் கொண்ட துணை இடைவெளியின் தொழிலே தற்போதைய சூட்சும தொழில். "சூட்சும தொழில் நேரம்" அட்டவணையில் உள்ளபடி `முதன்மை/சூட்சுமம்` என்று காட்டுங்கள் (எ.கா. `துயில் / ஊண்`).
ஒவ்வொரு துணை இடைவெளியின் கால அளவும் அந்தத் தொழிலைப் பொறுத்தது; அதன் இடத்தைப் பொறுத்தது அல்ல. Excel-இன் இடப்பக்க நேர நெடுவரிசைகள் வெறும் அமைப்பு placeholder-கள்; அவற்றை நகலெடுக்கக் கூடாது (பிரிவு 6 உருப்படி 4).

### 3.6 பிறந்த பட்சி (நட்சத்திர அடிப்படை, தயாரிப்பு உரிமையாளரால் உறுதிசெய்யப்பட்டது)

பிறந்த பட்சி **பிறந்த நட்சத்திரம்**, **பிறந்த நேரத்தில் உள்ள பட்சம்** ஆகியவற்றிலிருந்து பெறப்படுகிறது. உங்கள் PDF-இல் இதற்குத் தெளிவாகப் படிக்கக்கூடிய அட்டவணை இல்லை; எனவே கீழுள்ள அட்டவணை வெளியிடப்பட்ட பெரும்பாலான பஞ்ச பட்சி மூலங்கள் ஏற்கும் தொகுப்பைப் பின்பற்றுகிறது. Spiritual Madurai, ClickAstro, AstroGiva, Hindu Blog அட்டவணைகள் ஒன்றோடொன்று ஒத்துப்போகின்றன. சில தளங்கள் மாறுபாடுகளைத் தருகின்றன (ஒன்று நட்சத்திரங்களை வேறு விதமாகத் தொகுக்கிறது; இன்னொன்று அனுஷம்–உத்திராடத்துக்குக் காகம்/ஆந்தை எனத் தருகிறது). அவை விலகல்களாகக் கருதப்படுகின்றன. **வெளியிடும் முன் இந்த அட்டவணையை உங்கள் சொந்த நூலுடன் சரிபார்க்கவும்.** இது config-இல் (பிரிவு 2.7) இருப்பதால் திருத்தத்துக்கு code மாற்றம் தேவையில்லை.

| # | நட்சத்திரம் (enum) | தமிழ் | வளர்பிறையில் பிறந்தால் | தேய்பிறையில் பிறந்தால் |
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

அமைப்பு: வளர்பிறைக்கு நட்சத்திர வரிசையில் ஐந்து தொகுப்புகள் முறையே வல்லூறு / ஆந்தை / காகம் / கோழி / மயில். தேய்பிறை நெடுவரிசை அதே தொகுப்புகளைப் பறவைகளின் தலைகீழ் வரிசையில் (மயில், கோழி, காகம், ஆந்தை, வல்லூறு) தருகிறது; இது பிரிவு 2.1-இல் உள்ள தலைகீழ் தேய்பிறை சுழற்சியுடன் ஒத்துப்போகிறது. தொகுப்பு அளவுகள் 5, 6, 5, 5, 6.

```ts
interface BirthBirdResolver { resolve(profile: UserProfile): Bird }

// NakshatraBirthBirdResolver
nakshatraNo = floor(moonSiderealLongitudeAtBirth / (360 / 27)) + 1   // 1..27
birthPaksha = பிறந்த சரியான நேரத்தில் உள்ள திதியின் பட்சம்          // சூரியோதயம் அல்ல
birthBird   = birthBirdByNakshatra[nakshatraNo][birthPaksha]
```

விதிகள்:
- பிறந்த பட்சி ஒருவருக்கு **நிரந்தரம்**. மதிப்பீட்டு நேரத்தின் பட்சத்தால் மாறாது; நாளின் சூழல் (பிரிவு 2.2) மட்டுமே மாறும்.
- பிறந்த பட்சம் மேற்கண்ட மூலங்களின்படி பிறந்த சரியான நேரத்தில் எடுக்கப்படும். "சூரியோதயத்தில் பட்சம்" முடிவு (பிரிவு 3.1 `pakshaAt`) ஒரு நாளை மதிப்பிடுவதற்கு மட்டுமே; பிறந்த பட்சியைக் கண்டறிய அல்ல.
- 27 சம நட்சத்திரங்களைப் பயன்படுத்துங்கள். அபிஜித் பயன்படுத்தப்படாது.
- சந்திரன் தீர்க்கரேகைக்குச் செயலியில் ஏற்கனவே உள்ள நிராயண (sidereal) அமைப்பைப் பயன்படுத்துங்கள் (இயல்பு Lahiri அயனாம்சம், மாற்றக்கூடியது).
- சந்திரன் நட்சத்திர அல்லது திதி எல்லைக்கு மிக அருகில் (பரிந்துரை 0.05°) இருந்தால், பிறந்த நேர துல்லியம் முக்கியம் என்ற எச்சரிக்கையைக் காட்டி கைமுறை மாற்றத்தை வழங்குங்கள்.
- பயனர் பட்சியைக் கைமுறையாகத் தேர்ந்தெடுக்கவும் எப்போதும் அனுமதியுங்கள்.

### 3.7 வெளியீடு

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
  yamaTimeline: Array<{ activity: Activity; start: ISO; end: ISO }>;   // 5 துணை காலங்கள்
  dayTimeline: Array<{ yamaIndex: number; start: ISO; end: ISO; mainActivity: Activity }>;  // 5 யாமங்கள்
  warnings: string[];                   // எ.கா. துருவப் பகுதி சிக்கல்கள், தரவு profile குறிப்புகள்
}
```

`relationToRulingBird` பிரிவு 2.6-ஐப் பயன்படுத்தும்: பகை பட்டியலில் இருந்தால் ENEMY, நட்பில் இருந்தால் FRIEND, அதே பட்சி எனில் SELF, இல்லையெனில் NEUTRAL (அட்டவணையில் மற்ற நான்கு பட்சிகளும் நட்பு அல்லது பகை என்பதால் NEUTRAL வரக்கூடாது; பாதுகாப்பு fallback ஆக வைத்திருங்கள்).

---

## 4. விளிம்பு நிலைகள் (Edge cases)

- **சூரியோதயத்துக்கு முன்:** முந்தைய வேத நாளின் இரவுக்குச் சொந்தம் (முந்தைய நாளின் வாரநாள், பட்சம்).
- **நள்ளிரவைக் கடக்கும் இரவு:** இரவு யாமங்கள் இரண்டு நாட்காட்டித் தேதிகளில் பரவும். உள்ளே `HH:mm` சரங்களை அல்ல, `Date` பொருள்களையே வைத்திருங்கள்.
- **நாளின் நடுவே பட்சம் மாறுதல்:** இயல்பு, வேத நாளின் சூரியோதயத்தில் உள்ள பட்சம். பிரிவு 3.1-இல் option உள்ளது.
- **துருவ / தீவிர அட்சரேகைகள்:** உதயம்/அஸ்தமனம் கணக்கிட முடியாவிட்டால் `FIXED_0600_1800`-க்கு மாறி `warnings`-இல் குறிப்பிடுங்கள்.
- **DST / நேர மண்டலம்:** உள்ளே UTC-யில் கணக்கிட்டு, இடத்தின் IANA மண்டலத்தில் காட்டுங்கள்.
- **எல்லை நேரங்கள்:** இடைவெளிகள் half-open `[start, end)`.
- **முழுமையாக்கம்:** துணை கால எல்லைகளைக் கணக்கீட்டில் முழுமையாக்காதீர்கள்; காட்சிக்கு மட்டும் நிமிடத்துக்கு முழுமையாக்குங்கள்.

---

## 5. Golden test vectors

நிலையான நேர முறை (06:00 / 18:00); பட்சம், வாரநாள் நேரடியாகக் கொடுக்கப்பட்டவை. "அச்சிட்ட அட்டவணை சரிபார்ப்பு" என்பது PDF-இல் உள்ள தொடர்புடைய "தொழில் முறை சக்கரம்" பக்கம்.

| # | சூழல் | வாரநாள் | பட்சி | நேரம் | அதிகாரம் | யாமம் | முதன்மை | சூட்சும வரிசை (`நேரம்` உள்ளது தடித்து) |
|---|---|---|---|---|---|---|---|---|
| 1 | WAXING_DAY | TUE | KAAGAM | 09:00 | VALLURU | 2 | THUYIL | THUYIL 08:24–08:42, SAAVU 08:42–08:54, **OON 08:54–09:24**, NADAI 09:24–10:00, ARASU 10:00–10:48 |
| 2 | WAXING_NIGHT | THU | MAYIL | 23:30 | MAYIL | 3 | SAAVU | SAAVU 22:48–23:00, **NADAI 23:00–23:36**, THUYIL 23:36–23:54, OON 23:54–00:24, ARASU 00:24–01:12 |
| 3 | WANING_DAY | WED | KOZHI | 14:00 | KAAGAM | 4 | THUYIL | THUYIL 13:12–13:24, ARASU 13:24–13:42, **NADAI 13:42–14:18**, OON 14:18–15:06, SAAVU 15:06–15:36 |
| 4 | WANING_NIGHT | SAT | VALLURU | 03:00 (ஞாயிறு நாட்காட்டித் தேதி, சனி இரவுக்குச் சொந்தம்) | KOZHI | 4 | THUYIL | THUYIL 01:12–01:30, NADAI 01:30–02:12, SAAVU 02:12–02:36, ARASU 02:36–02:54, **OON 02:54–03:36** |
| 5 | WANING_NIGHT | FRI | KOZHI | 21:00 | MAYIL | 2 | NADAI | **NADAI 20:24–21:06**, SAAVU 21:06–21:30, ARASU 21:30–21:48, OON 21:48–22:30, THUYIL 22:30–22:48 |

முதன்மைத் தொழிலுக்கான அச்சிட்ட அட்டவணை சரிபார்ப்பு:
- #1: ஞாயிறு–செவ்வாய் வளர்பிறை பகல், வரிசை 2: வல்லூறு நடை, ஆந்தை அரசு, காகம் துயில், கோழி சாவு, மயில் ஊண்.
- #2: வியாழன் வளர்பிறை இரவு, வரிசை 3: மயில் சாவு.
- #3: புதன் தேய்பிறை பகல், வரிசை 4: கோழி துயில்.
- #4: திங்கள்–சனி தேய்பிறை இரவு, வரிசை 4: வல்லூறு துயில்.
- #5: வெள்ளி தேய்பிறை இரவு, வரிசை 2: கோழி நடை.

சோதனை #2 இயல்பான `PRINTED_TABLES` கால அளவுகளைப் பயன்படுத்துகிறது. `NOTES_AND_EXCEL` profile-க்கு இரண்டாவது சோதனை #2b சேர்க்கவும். முதன்மைத் தொழில் அதேதான் (SAAVU); சூட்சும வரிசை SAAVU 22:48–23:24, **NADAI 23:24–23:54**, THUYIL 23:54–00:18, OON 00:18–00:48, ARASU 00:48–01:12 ஆக இருக்கும்.

கூடுதல் கட்டாயச் சோதனைகள்:
1. **முழு அட்டவணை regression:** 4 சூழல் × 5 அதிகாரப் பட்சி × 5 யாமம் × 5 பட்சி அனைத்துக்கும் grid உருவாக்கி, ஒவ்வொரு யாம வரிசையும் முந்தையதன் வட்டமாற்றம் (தொழில் `A`-இல் ஒரு படி நகர்வு) என உறுதிசெய்யுங்கள்.
2. **வரிசை-1 மாறிலி:** யாமம் 1-இல் சுழற்சியின் k-ஆம் பட்சியின் தொழில் `A[k]` ஆக இருக்க வேண்டும்.
3. **கால அளவு மொத்தம்:** ஒவ்வொரு கால அளவு வரிசையும் 144.
4. **சமச்சீர்மை:** நட்பு/பகை அட்டவணைகள் symmetric.
5. **படுபட்சி செல்லுபடி:** ஒவ்வொரு படுபட்சி பதிவும் பட்சி பட்டியலில் இருக்க வேண்டும் (எழுத்துப்பிழை பிடிக்க).
6. **எல்லைச் சோதனைகள்:** 05:59 vs 06:00, 17:59 vs 18:00, ஒவ்வொரு யாம எல்லையிலும்.
7. **பிறந்த பட்சி அட்டவணை:** ஒவ்வொரு பட்சத்திலும் 27 நட்சத்திரங்களும் இருக்க வேண்டும். தொகுப்பு அளவுகள் 5/6/5/5/6. மாதிரிச் சரிபார்ப்புகள்: அசுவினி வளர்பிறை = VALLURU, அசுவினி தேய்பிறை = MAYIL, மகம் வளர்பிறை = ANDHAI, மகம் தேய்பிறை = KOZHI, உத்திரம் இரண்டிலும் = KAAGAM, அனுஷம் வளர்பிறை = KOZHI, அனுஷம் தேய்பிறை = ANDHAI, ரேவதி வளர்பிறை = MAYIL, ரேவதி தேய்பிறை = VALLURU.

---

## 6. மூல PDF-இல் உள்ள தரவு முரண்பாடுகளும் எடுத்த முடிவுகளும்

| # | கண்டறிதல் | முடிவு |
|---|---|---|
| 1 | **வளர்பிறை இரவு கால அளவுகள்.** அச்சிட்ட பூர்வபக்ஷ *இரவு* அட்டவணைகள் பகல் அட்டவணைகளின் அதே கால அளவுகளைப் பயன்படுத்துகின்றன (ஊண் 1¼, நடை 1½, அரசு 2, துயில் ¾, சாவு ½). கையெழுத்துக் குறிப்பு (ப.4), Excel கால அளவு சுருக்கம் இரண்டும் 30 / 30 / 24 / 24 / 36 நிமிடம் எனக் கூறுகின்றன. மற்ற மூன்று சூழல்கள் எல்லா மூலங்களிலும் ஒத்துப்போகின்றன. | **தயாரிப்பு உரிமையாளர் முடிவு:** அச்சிட்ட அட்டவணைகளைப் பயன்படுத்தவும் (`PRINTED_TABLES`, இயல்பு). `NOTES_AND_EXCEL` மாற்று profile ஆகக் கிடைக்கும். |
| 2 | **Excel முதன்மை அட்டவணை ("பஞ்ச பட்சி தொழில் அட்டவணை") வளர்பிறை இரவு, தேய்பிறை பகல், தேய்பிறை இரவு ஆகியவற்றில் அச்சிட்ட அட்டவணைகளுடன் முரண்படுகிறது.** நெடுவரிசை வரிசையும் சில கட்டங்களும் வேறுபடுகின்றன (எ.கா. தேய்பிறை பகல், அதிகாரம் கோழி, யாமம் 1: Excel ஆந்தை சாவு / மயில் துயில் எனத் தருகிறது; அச்சிட்டதில் காகம் சாவு / ஆந்தை துயில்). வளர்பிறை பகலில் மட்டுமே அச்சிட்டதுடன் ஒத்துப்போகிறது. | அச்சிட்ட அட்டவணைகளே ஆதாரம். கையெழுத்துக் குறிப்பு ப.3 தேய்பிறை பகல், இரவு பட்சி வரிசை, தொழில் வரிசைகளைத் தனியாக உறுதிப்படுத்துகிறது. Excel முதன்மை grid-ஐ இறக்குமதி செய்ய வேண்டாம். |
| 3 | கையெழுத்துக் குறிப்பு ப.3-இல் வளர்பிறை இரவு பட்சி வரிசை அச்சிட்டதிலிருந்து வேறுபடுவது போலத் தெரிகிறது; ஆனால் கையெழுத்து தெளிவில்லை. | அச்சிட்ட அட்டவணைகள் (ஐந்து வெவ்வேறு வாரநாள் பக்கங்கள் ஒன்றுக்கொன்று ஒத்துப்போகின்றன) வெல்லும். |
| 4 | Excel "சூட்சும தொழில் நேரம்" அட்டவணைகள் நான்கு சூழல்களுக்கும் ஒரே இடப்பக்க நேரங்களை (6:00–6:30, 8:24–9:00 …) மீண்டும் பயன்படுத்துகின்றன. | துணை இடைவெளிகளைப் பிரிவு 2.3 கால அளவுகளிலிருந்து கணக்கிடுங்கள். அந்த நேர நெடுவரிசைகளைப் புறக்கணியுங்கள். "முதன்மையிலிருந்து சுழற்று" விதி வளர்பிறை பகல், தேய்பிறை பகலுக்கு உறுதியானது. இரு இரவு சூழல்களுக்கு Excel தலைப்பு வரிசையைப் படிப்பது கடினம்; அதே விதி கருதப்பட்டுள்ளது. **உள்ளடக்க உரிமையாளரிடம் சரிபார்க்கவும்.** |
| 5 | Excel நிலையான 06:00–18:00 பகலைக் கருதுகிறது. | **தீர்க்கப்பட்டது:** இரு முறைகளும் மாற்றக்கூடியவை (`timeMode`). இயல்பு உண்மையான சூரியோதய/அஸ்தமனம்; நிலையான முறை PDF-உடன் பொருந்தும். |
| 6 | ஒரு அச்சிட்ட பக்கத்தில் (பூர்வபக்ஷ இரவு, செவ்வா/புதன்) ஒரு கட்டம் (அரசு 2) வட்டமிடப்பட்டுள்ளது. தரவில் விளைவு இல்லை. | புறக்கணிக்கப்பட்டது. |
| 7 | வலிமை சதவீதங்கள் கையெழுத்து வரியிலிருந்து (ப.2). வரிசை ARASU 100, OON 80, NADAI 60, THUYIL 40, SAAVU 20 எனப் படிக்கப்பட்டது; இது வழக்கமான மரபுடன் ஒத்துப்போகிறது. | config-இல் சேமிக்கவும்; "நடுத்தர நம்பிக்கை" எனக் குறிக்கவும். |
| 8 | கையெழுத்துப் பக்கங்கள் 1–3-இல் நம்பகமாகப் படிக்க முடியாத உருப்படிகளும் உள்ளன: பெயர் அடிப்படையிலான பிறந்த பட்சிக்கான எழுத்து→பட்சி இணைப்பு, கிரகம்→பட்சி தொடர்பு பட்டியல், ஒவ்வொரு தொழிலுக்கான விளக்க உரை, மந்திரப் பகுதி. | **ஓரளவு தீர்க்கப்பட்டது:** நட்சத்திரம் மூலம் பிறந்த பட்சி இப்போது வரையறுக்கப்பட்டுள்ளது (பிரிவு 3.6, அட்டவணையைச் சரிபார்க்கவும்). இன்னும் செயல்படுத்தப்படாதவை: பெயர் எழுத்து இணைப்பு, கிரகம்→பட்சி பட்டியல், விளக்க உரை, மந்திரங்கள். உரிமையாளர் தெளிவான நகலைத் தந்ததும் `interpretation` உள்ளடக்கத்தைத் தனி தரவாகச் சேர்க்கவும். |

---

## 7. செயல்படுத்தும் வழிகாட்டல்

### 7.1 பரிந்துரைக்கப்படும் module அமைப்பு

```
pancha-pakshi/
  config/pancha_pakshi.json      # பிரிவு 2.7, தரவு மட்டும், logic இல்லை
  domain/types.ts                # enums, interfaces
  domain/context.ts              # வேத நாள், வாரநாள், பட்சம், பகல்/இரவு (பிரிவு 3.2)
  domain/engine.ts               # பிரிவு 3.3–3.5 pure functions, I/O இல்லை
  domain/relations.ts            # நட்பு/பகை, படுபட்சி சோதனைகள்
  domain/birthBird.ts            # நட்சத்திரம் → பிறந்த பட்சி (பிரிவு 3.6)
  services/sun.ts               # சூரியோதய/அஸ்தமன provider (interface + adapter)
  services/tithi.ts             # திதி provider (தற்போதைய பஞ்சாங்க code-க்கான adapter)
  api/handlers.ts               # HTTP அடுக்கு
  i18n/ta.json, en.json         # பெயர்கள், லேபிள்கள்
  tests/                        # பிரிவு 5
```

**engine-ஐ pure ஆகவும் நிர்ணயமாகவும்** வைத்திருங்கள்: உள்ளீடுகள் சூரியோதயம், அஸ்தமனம், அடுத்த உதயம், வாரநாள், பட்சம், பட்சி, நேரம். இதனால் golden test-கள் எளிது.

### 7.2 API

```
POST /api/v1/pancha-pakshi/evaluate
  body: PanchaPakshiRequest        → PanchaPakshiResult

GET  /api/v1/pancha-pakshi/day?date=YYYY-MM-DD&lat=..&lon=..&bird=KAAGAM
  → { day: 5 பகல் யாமங்களுக்கான timeline, night: 5 இரவு யாமங்களுக்கான timeline }

GET  /api/v1/pancha-pakshi/reference
  → பிரிவு 2-இன் நிலையான அட்டவணைகள் (பட்சிகள், தொழில்கள், அதிகார/படுபட்சி, உறவுகள்) ta/en லேபிள்களுடன்
```

### 7.3 உறவுநிலை schema (பொது SQL, உங்கள் DB-க்கு ஏற்ப மாற்றவும்)

செயலி ஏற்கனவே karaka தரவை SQL கோப்புகளாக வைத்திருப்பதால், இந்தக் குறிப்புத் தரவும் அதே பாணியில் பொருந்தும்.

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

பிரிவு 2.7-இன் JSON-இலிருந்து அட்டவணைகளுக்கு seed தரவை ஏற்றுங்கள் (INSERT கூற்றுகளைக் கையால் எழுதாமல் ஒரு script மூலம் உருவாக்குங்கள்). இரு கால அளவு profile-களையும் seed செய்யுங்கள்; அவை WAXING_NIGHT-இல் மட்டுமே வேறுபடுகின்றன.

### 7.4 UI பரிந்துரைகள்

- நாள் காட்சி: இரண்டு வரிசைகள் (பகல், இரவு), ஒவ்வொன்றிலும் ஐந்து யாமத் தொகுதிகள்; தொகுதியின் நிறம் பட்சியின் முதன்மைத் தொழிலைக் குறிக்கட்டும். தொகுதியைத் தொட்டால் ஐந்து சூட்சும காலங்கள் தெரியட்டும்.
- "இப்போது" அட்டை: முதன்மை/சூட்சும தொழில், சூட்சும காலத்தில் மீதமுள்ள நேரம், வலிமை %, இன்றைய படுபட்சி பயனரின் பட்சியாக இருந்தால் ஒரு badge.
- அமைப்புகள் திரை: நேர முறைக்கான (சூரியோதய/அஸ்தமனம் அல்லது நிலையான 06:00–18:00) மாற்றி; விருப்பமாக கால அளவு profile.
- பயன்படுத்திய பட்சம், வாரநாள், அதிகாரப் பட்சி ஆகியவற்றை எப்போதும் காட்டுங்கள்; பயனர்கள் முடிவைச் சரிபார்க்க முடியும்.
- பாரம்பரிய அட்டவணைகள் வேறுபடுவதால், "தரவு மூலம் / கணக்கீட்டு முறை" (சூரியோதய அடிப்படை அல்லது நிலையான 6–6) என்ற அடிக்குறிப்பைச் சேர்க்கவும்.

### 7.5 செயல்பாடு சாராத தேவைகள்

- engine செயல்பாடுகள் pure; network அழைப்புகள் இல்லை. (தேதி, lat, lon) வாரியாக சூரியோதய/அஸ்தமனத்தை cache செய்யுங்கள்.
- எல்லாக் குறிப்புத் தரவும் config அல்லது DB-யிலிருந்து வர வேண்டும்; logic-இல் hard-code செய்யாதீர்கள். அப்போது பிரிவு 6 முடிவுகளை release இல்லாமல் மாற்றலாம்.
- எல்லா லேபிள்களையும் மொழிபெயர்ப்பு செய்யுங்கள். பிரிவு 1.1 தமிழ்ப் பெயர்களை `name_ta` ஆகப் பயன்படுத்துங்கள்.
- ஒவ்வொரு API பதிலிலும் config பதிப்பை (`durationProfile`, தரவு checksum) பதிவு செய்யுங்கள்.

---

## 8. தயாரிப்பு உரிமையாளருக்கான திறந்த கேள்விகள்

1. *(தீர்க்கப்பட்டது)* வளர்பிறை இரவு கால அளவுகள் அச்சிட்ட அட்டவணைகளைப் பின்பற்றும்.
2. *(தீர்க்கப்பட்டது)* பிறந்த பட்சி நட்சத்திர அடிப்படையிலானது (பிரிவு 3.6). அட்டவணையை உங்கள் சொந்த நூலுடன் சரிபார்க்கவும்.
3. செயலி பலன்களைக் காட்ட வேண்டுமெனில், 5 தொழில்கள் ஒவ்வொன்றுக்கும் (தேவையெனில் சூட்சும சேர்க்கைகளுக்கும்) விளக்க உரையை வழங்கவும்.
4. *(தீர்க்கப்பட்டது)* சூரியோதய அடிப்படை, நிலையான 06:00–18:00 இரண்டும் மாற்றக்கூடியவை; இயல்பு சூரியோதய அடிப்படை.
5. *(தீர்க்கப்பட்டது)* பட்சம் வேத நாளின் சூரியோதயத்தில் எடுக்கப்படும் (இயல்பு `pakshaAt`).
