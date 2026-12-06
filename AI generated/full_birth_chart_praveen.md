# Birth Chart Report (PDF) — Modernization Technical Spec

**Project:** pkastro_test (PHP/MySQL, Hostinger shared hosting, Android WebView wrapper)
**Scope:** Replace the current 15-page `birth_chart_full_*.pdf` with a compact, consistent 5-page (+1 optional) A4 report in the style of the single-page sample.
**Constraints:** No Composer/SDK dependencies on the hosting side. Tamil-first. Same output in browser, WebView and PDF.
**Status:** Draft v1 · Test fixture: Praveen (id=3753), 17-Jul-1976 14:14:23, Chennai.

---

## 1. Audit of the current PDF

Findings are from `birth_chart_full_20261204.pdf` (15 pages). Page 1 is the only page worth keeping visually.

| # | Page | Defect | Likely root cause | Fix (section) |
|---|---|---|---|---|
| D1 | 1–2 | Details grid overflows; page 2 is ~90% blank | No page budget; cards are `break-inside: auto` | Page budget + fixed `.pg` frames (§4, §7) |
| D2 | 1 | Empty dark-navy bar under "பிறப்பு விவரங்கள்" | Leftover container/heading with background and no content | Remove |
| D3 | 1 | Name / DOB / time / place appear twice (header strip and grid); "WALLPAPER" card is meaningless in print | Grid renders all DB fields | Drop duplicates, hide non-print fields (§7.1) |
| D4 | 1 | Subtitle under title renders broken Tamil ("இந்த பிறப்பு ஜாதகத்தின் அன… த்து பகுதிகளும்") | `letter-spacing` on Tamil text breaks conjunct shaping | `letter-spacing: 0` on all Tamil text (§3.3) |
| D5 | 3 | The planet-sequence strip above the big chart is unreadable (glyph-corrupted label row) | Same letter-spacing / tiny font issue | Re-render as labelled chips (§7.2) |
| D6 | 3–4 | Bhava chart is a full page and is identical to the Rasi chart ("*பாவக மாற்றம்" with no changes) | Always rendered | Render only when it differs from Rasi; otherwise one-line note (§6.3) |
| D7 | 4, 5 | In the "கிரக சாரம்" and KP tables, dark-navy blocks cover the cell text in the Tara columns and the Nakshatra column for Lagna, Sun, Venus, #Arda, #Kaala | The "(புஷ்)" flag (Pushkara) is rendered as a 2-line block with a dark background and a green top border. The text is black on navy and unreadable | Render as an inline pill next to the value (§6.5) |
| D8 | 4–5 | Tables split mid-page: Vainasikam header at the bottom of p4 with its rows on p5; dasha table cut mid-row between p6/p7 | No `thead` repeat, no `break-inside: avoid` | Print CSS (§3.4) |
| D9 | 6–7 | 75-row single dasha table, no highlight of the running dasha/bhukti | Raw dump | Timeline + current/next + compact grid (§7.3) |
| D10 | 7–11 | Divisional charts: heavy yellow (#FFE44D) fills, 2-per-row, each chart cut across page breaks (D2, D9, D20, Ashtavarga) | No `break-inside: avoid` on chart cards | 18 mini SVG charts on one page (§7.4) |
| D11 | 12–15 | Parikaram: dark-navy container, cyan headers, huge images, "google Map" links (dead in print), duplicated "யோகி விவரங்கள்" block, empty "பரிகாரம்" rows, raster images containing text (Avayogi, Mudakku) that is blurry | Card-per-item template | Single compact table, text instead of images (§7.5) |
| D12 | 3 vs 4 | Same planet shows different minutes in the chart and the table: Lagna 0°57' vs 0°56', Mercury 3°25' vs 3°24', Venus 9°24' vs 9°23', Saturn 11°27' vs 11°26', Jupiter 1°35' vs 1°34', Mars 12°47' vs 12°46', Rahu 15°14' vs 15°13' | The chart rounds minutes; the table truncates (or the two use different code paths) | One DMS function used everywhere (§5.2) |
| D13 | 3, 8 | D5 (Panchamsa) and D30 (Trimsamsa) show identical placements for all 10 points | Possible calculation bug (both charts are different divisions, identical output is highly unlikely) | Data QA task (§9.3) |
| D14 | all | Three date formats on one report: `1976-07-17`, `17-Jul-1976`, `19-04-1966`; birth time shown as `14:14:23` and `02:14:23 pm` | Each section formats independently | Single formatter (§5.3) |

---

## 2. Target report structure

| Page | Content | Replaces |
|---|---|---|
| **P1 Summary** | Header, identity strip, grouped detail cards (all fields from the current p1, minus duplicates), **D1 + D9 side-by-side**, current dasha/bhukti strip | Current p1–3 |
| **P2 Planets** | Graha table (position, nakshatra-pada, KP star/sub/sub-sub, Tara, Pushkara flag) for 11 grahas + 8 upagrahas, Gochara table, Bhrigu-Nandi planet chain strip | Current p4–5, p7 (gochara) |
| **P3 Dasha & Ashtakavarga** | 100-year Maha-dasha timeline, running + next Maha-dasha bhukti tables, compact full bhukti grid, BAV heat-map (8×12) + SAV row | Current p6–7, p11–12 |
| **P4 Divisional charts** | 18 mini SVG charts (D2…D60 excluding D9), 4 per row | Current p7–11 |
| **P5 Parikaram** | One compact table of remedies (tithi, nakshatra, yogi, karana, rasi, kubera, thalaivithi, athirshta, suga, avayogi, mudakku, thuradhirshta) | Current p12–15 |
| **P6 (optional appendix)** | Vainasikam table, Tithi/Yoga/Karana per graha | Current p4 (bottom), p5 |

Result: 5 pages by default (6 with appendix), down from 15. Every page is a fixed 210 × 297 mm frame, so nothing flows across a page boundary by accident.

---

## 3. Design system

### 3.1 Tokens (keep the existing page-1 look; remove cyan/navy/yellow)

```css
:root{
  /* surfaces */
  --bg:#fdf8f1;  --paper:#ffffff;  --cell:#f6f0e2;  --cell-mid:#fffdf6;
  /* text */
  --ink:#1a1a3a; --ink-2:#44486a; --muted:#777b8c;
  /* brand */
  --brand:#8a5a14; --brand-2:#b07a22; --gold:#c9953a;
  --indigo:#1a1040;                 /* platform dark indigo, for rare dark elements */
  /* lines */
  --line:#e6d5b5; --line-2:#c8b48c;
  /* semantic */
  --danger:#a02020; --danger-bg:#fdeaea;
  --good:#1f7a4d;   --good-bg:#e4f4ea;
  --now-bg:#fff3c4; --lagna:#1d3fd1; --lagna-cell:#dff0f2;
}
/* planet colours (chart text + chips) */
--p-sun:#c26a00; --p-moon:#5a6b8c; --p-mars:#c62828; --p-mercury:#1b8a5a;
--p-jupiter:#b8860b; --p-venus:#c2418a; --p-saturn:#2a56c6;
--p-rahu:#6b3fa0; --p-ketu:#8e44ad; --p-maandhi:#6b6b6b; --p-upagraha:#777b8c;
```

Rules: no dark full-width bars, no cyan header cells, no yellow chart fills. Dark indigo (`--indigo`) is reserved for the Lagna corner marker and the cover/footer only.

### 3.2 Components

| Component | Spec |
|---|---|
| `.card` (kv) | White, 1px `--line`, 2px left border `--gold`, radius 2mm, padding 1.4mm 2mm. Label 34% width in `--ink-2`, value bold `--ink`. Cautions: `.card.red` label in `--danger` |
| `.pill` | Inline, radius 1mm, padding 0 1.2mm, 6.5pt. Variants: `good`, `bad`, `neutral`, `pushkara` |
| `.tbl` | Header `#f0e6d0` text `--brand`; rows zebra `#fffdf6` / `#fbf5e8`; row height 6.2mm; numerics right-aligned with `font-variant-numeric: tabular-nums` |
| `.chart` | Inline SVG (§6) |
| `.sec-h` | 10.5pt `--brand-2`, 1px bottom border `--line`, margin 4mm 0 1.5mm |

### 3.3 Typography

- **Font:** Noto Sans Tamil (OFL), self-hosted woff2 subset (Tamil + Latin + digits + `°'″→←`), weights 400/600/700, in `assets/fonts/`. Do not rely on system fonts: WebView, Windows and Chromium otherwise pick different fallbacks.
- **`letter-spacing: 0` on every element that may contain Tamil.** Never apply tracking/uppercase transforms to Tamil.
- Scale (print): title 20pt · section 10.5pt · body 8.6pt · table 7.8pt · chart labels ≥ 6.5pt · footnotes 6.5pt. Nothing below 6.5pt.
- Line-height 1.3 (Tamil ascenders/descenders need more than 1.15).

### 3.4 Print CSS (mandatory rules)

```css
@page { size: A4; margin: 0; }
html,body{ -webkit-print-color-adjust:exact; print-color-adjust:exact; background:var(--bg); }
.pg{ width:210mm; height:297mm; padding:10mm 11mm; position:relative;
     overflow:hidden; break-after:page; break-inside:avoid; }
.pg:last-child{ break-after:auto; }
.card,.tbl tr,.chart-card,.mini{ break-inside:avoid; }
.tbl thead{ display:table-header-group; }
a[href]::after{ content:none !important; }          /* no URL printing */
.screen-only{ display:none !important; }            /* map links, buttons */
*{ box-shadow:none !important; }                    /* shadows rasterize badly */
```

`overflow:hidden` on `.pg` is deliberate: a layout bug should clip visibly in QA (and be caught by the overflow check in §9) rather than silently push content to a new page.

---

## 4. Rendering architecture

### 4.1 Options

| Option | How | Pros | Cons |
|---|---|---|---|
| **A. HTML + print CSS (recommended, Phase 1)** | One PHP template renders A4 `.pg` sections. Browser: `window.print()`. Android: `WebView.createPrintDocumentAdapter()` | Zero server dependencies; identical to what the sample PDF was built from; works on Hostinger | User sees the system print dialog ("Save as PDF"); output depends on WebView's Chromium version |
| **B. Headless Chromium on AWS Lambda (Phase 2, optional)** | PHP posts the report URL (signed, short-lived token) to a Lambda running headless Chromium; returns PDF bytes | One-tap "Download/Share PDF" (WhatsApp, e-mail), identical output on every device, cached by chart hash | Needs AWS infra, cold starts (~2–5 s), a cost per render. Report URL must be reachable (token) |
| C. mPDF/TCPDF vendored by hand | Server-side PDF in PHP | No external service | Tamil conjunct shaping and CSS support (no grid/flex) are weak; SVG limited. **Not recommended** |

Recommendation: ship **A** first (the same HTML is also the on-screen report, so there is no second renderer to maintain). Add **B** only if one-tap sharing is needed.

### 4.2 File layout (no Composer)

```
/report/
  index.php                 # controller: ?id=&mode=screen|print&lang=ta|en|both&gochara=now|YYYY-MM-DD HH:MM
  vm/build_report_vm.php    # builds the view-model array (§5)
  lib/fmt.php               # fmt_dms(), fmt_date(), fmt_time()  (single formatting source)
  lib/svg_south_chart.php   # south_chart_svg($chart,$opts)  (§6)
  lib/planets.php           # planet meta: id, ta, en, short, color
  lib/i18n.php  + i18n/ta.php, i18n/en.php
  tpl/page_summary.php  page_planets.php  page_dasha.php  page_varga.php  page_parikaram.php  page_appendix.php
  assets/report.css  report-print.css  fonts/NotoSansTamil-{400,600,700}.woff2
```

### 4.3 Request flow

```
index.php → build_report_vm($person_id, $gochara_dt, $lang)
          → validate invariants (§5.4); on failure log + render a visible "data warning" footer
          → include tpl/page_*.php (pure view; no calculations in templates)
          → mode=print adds <body class="print"> and, after fonts load, calls window.print()
```

Print trigger must wait for fonts, otherwise the first printout falls back to a system font:

```js
document.fonts.ready.then(() => { if (location.search.includes('autoprint=1')) window.print(); });
```

The generation timestamp ("தயாரித்த தேதி") and Gochara time are captured **once per request** in IST and passed through the VM; templates never call `date()`.

---

## 5. Data contract

### 5.1 View-model (JSON-shaped PHP array)

```jsonc
{
  "meta": {
    "person": {"id":3753,"name":"Praveen","gender":"M"},
    "birth": {"date":"1976-07-17","time":"14:14:23","place":"Chennai","lat":13.0878,"lon":80.2785,"age_years":50.4},
    "gochara_at": "2026-12-04T19:01:00+05:30",
    "generated_at": "2026-12-04T19:01:12+05:30",
    "ayanamsa": "Lahiri", "calc": "Thirukanitham", "lang": "ta"
  },
  "panchanga": {
    "vara":"சனி",
    "tithi":{"name":"சஷ்டி","paksha":"கிரு","from":"2026-.."},   // times kept as ISO; formatted in view
    "nakshatra":{"name":"உத்திரட்டாதி","pada":3,"from":"..","to":".."},
    "yoga":{...}, "karana":{...}, "sunrise":"05:50:33", "sunset":"18:39:22"
  },
  "points": {                                   // "special points" cards
    "lagna":"விருச்சிகம்","vayathotta_lagna":"மகரம்","rasi":"மீனம்",
    "ucham":null,"neecham":null,"yogi":{"graha":"சந்திரன்","nakshatra":"ஹஸ்தம்"},
    "pancha_pakshi":"மயில்",
    "kubera":{"nakshatra":"சுவாதி","pada":2,"sign":"துலாம்"},
    "thalaivithi":{"nakshatra":"திருவாதிரை","pada":2},
    "athirshta":{"nakshatra":"ரேவதி","pada":2},
    "suga_padham":{"nakshatra":"திருவோணம்","pada":4},
    "avayogi":{"graha":"புதன்","nakshatra":"ரேவதி"},
    "tithi_shunya":["மேஷம்","சிம்மம்"],
    "mudakku":{"nakshatra":"மிருகசீரிஷம்","sign":"ரிஷபம்","pada":7},
    "asthangam":["புத","சுக்","சனி"],
    "chandrashtama_rasi":"துலாம்",
    "thuradhirshta":{"nakshatra":"விசாகம்","pada":3,"parikara":{"nakshatra":"கிருத்திகை","pada":1}},
    "name_letters":{"ta":["து","ஞ","ச","ஸ்ரீ"],"en":["DHU","GNA","SA","SRI"]},
    "jamakkol":"உருவாக்கு"
  },
  "dasha": {
    "balance_at_birth":{"lord":"சனி","y":8,"m":9,"d":2},
    "mahadasha":[{"lord":"SA","from":"1966-04-19","to":"1985-04-19","bhukti":[{"lord":"SA","from":"..","to":".."}]}],
    "current":{"maha":"SU","bhukti":"ME","from":"2025-04-18","to":"2028-02-16"},
    "palan":{"dasha":{"bodhaka":"GU","vedhaka":"SA","paasaka":"ME","karaka":"SU"},
             "bhukti":{"bodhaka":"GU","vedhaka":"MA","paasaka":"MO","karaka":"VE"}}
  },
  "grahas": [   // 11 grahas + 8 upagrahas, same row shape
    {"id":"LG","kind":"lagna","lon":210.9333,"sign":8,"nak":"விசாகம்","pada":4,
     "star_lord":"JU","sub_lord":"MA","sub_sub":"..","tara":"பகை","sook_tara":"வதை","pushkara":true,"retro":false}
  ],
  "gochara":[ /* same shape as grahas, + "retro" */ ],
  "charts": {
    "D1":  {"lagna_sign":8,"cells":{"1":{"g":[{"id":"KE","d":"15°13′"}],"u":["உகே"]}, "...":{}}},
    "D9":  {...}, "D2":{...}, "D60":{...},
    "bhava": {"differs_from_rasi":false}
  },
  "ashtakavarga": {"bav":{"SU":[5,5,3,2,5,4,4,2,3,6,4,5],"...":[]},"sav":[32,40,22,18,26,32,22,31,28,27,28,31]},
  "parikaram": [{"key":"tithi","title":"திதி","star":"சஷ்டி","lord":null,"temple":"…","deity_img":"…","map":"https://…"}],
  "appendix": {"vainasikam":[...],"tithi_yoga_karana":[...]}
}
```

Sign index convention everywhere: **Aries = 1 … Pisces = 12**. Chart cell keys are sign numbers, never grid positions.

### 5.2 Degree/minute formatting (fixes D12)

Store longitude as a float once. Format through one function; never round independently per view:

```php
function fmt_dms(float $deg, bool $withSec=false): string {
    $sec = (int) round($deg * 3600);          // round ONCE, at seconds
    $d = intdiv($sec, 3600); $m = intdiv($sec % 3600, 60); $s = $sec % 60;
    return $withSec ? "{$d}°{$m}′{$s}″" : "{$d}°{$m}′";   // minutes are truncated, never rounded up
}
function in_sign(float $lon): float { return fmod($lon, 30.0); }
```

Use `′` (U+2032) in print for the minutes mark; keep a straight `'` in data/JSON.

### 5.3 Date/time formats

| Use | Format | Example |
|---|---|---|
| Dates everywhere (header, dasha, panchanga) | `DD-MM-YYYY` | 17-07-1976 |
| Date with month name (header only, optional) | `DD-MMM-YYYY` | 17-Jul-1976 |
| Birth time | `hh:mm:ss AM/PM` | 02:14:23 PM |
| Panchanga ranges | `DD-MMM hh:mm AM/PM` | 16-Jul 06:29 PM |
| Sunrise/sunset | `HH:MM:SS` | 05:50:33 |

### 5.4 Invariants to assert in `build_report_vm()` (log, don't crash)

| Check | Rule |
|---|---|
| BAV totals | Sun 48, Moon 49, Mars 39, Mercury 54, Jupiter 56, Venus 52, Saturn 39 (fixed for every chart). Lagna BAV varies |
| SAV total | 337, sum of the 12 SAV values |
| Varga completeness | Each varga contains 9 grahas + Lagna exactly once |
| Lagna sign | `D1.lagna_sign` equals the sign derived from lagna longitude |
| Minute consistency | Chart minutes == table minutes (same `fmt_dms` output) |
| Dasha continuity | Each Maha-dasha `from` equals the previous `to` (+1 day, as the current data does); bhukti list covers the full Maha-dasha |
| Current dasha | `current` is contained in the Maha-dasha/bhukti covering `gochara_at` |

---

## 6. SVG chart component

South-Indian charts are rendered as inline SVG (crisp at any size, identical in print, WebView and Lambda).

### 6.1 Sign → grid position

```
col→   0       1        2        3
row0   Pisces  Aries    Taurus   Gemini        (12, 1, 2, 3)
row1   Aquar.  [center 2×2]      Cancer        (11 … 4)
row2   Capric. [center 2×2]      Leo           (10 … 5)
row3   Sagitt. Scorpio  Libra    Virgo         (9, 8, 7, 6)
```
```php
const SIGN_POS = [12=>[0,0], 1=>[0,1], 2=>[0,2], 3=>[0,3], 4=>[1,3], 5=>[2,3],
                  6=>[3,3], 7=>[3,2], 8=>[3,1], 9=>[3,0], 10=>[2,0], 11=>[1,0]];
```

### 6.2 Sizes

| Variant | viewBox | Cell | Rendered | Labels |
|---|---|---|---|---|
| `L` (D1, D9 on P1) | 0 0 400 400 | 100 | 88 × 88 mm | planet + degree, one planet per line, 13 units (≈ 8 pt) |
| `M` (bhava / transit overlay) | 0 0 460 460 (30-unit gutter) | 100 | 88 mm | as `L` + transit chips in the gutter |
| `S` (varga grid, P4) | 0 0 200 200 | 50 | 44 × 44 mm | planet short names only, 2–3 per line |

### 6.3 Drawing rules

- Cell: fill `--cell`, stroke `--line-2` 1 unit. Center block: fill `--cell-mid`, title (e.g. "ராசி", "(D1)") in `--brand`; decorative dashed ring only on `L`/`M`.
- **Lagna cell:** fill `--lagna-cell`, 14-unit corner triangle in `--brand` at the top-left, label `லக்` in a `--lagna` pill (white text) plus its degree on `L`. Mark Lagna **by sign**, not by a position in the planet list.
- Optional small sign name (e.g. "கடகம்") at the top-left of each cell in 9-unit `--muted` text (`show_sign_names`, default on for `L`/`M`, off for `S`).
- Planet text is colored by planet token (§3.1). Retrograde: append `(வ)`. Combust: dashed underline. Pushkara: small green dot.
- Upagrahas (`#உகே`, `#கால`, …): `--p-upagraha`, 11 units, listed after grahas.
- Indu Lagna: `இந்` in `--good`.
- Bhava chart: render only if `bhava.differs_from_rasi`; otherwise show the line "பாவ சக்கரம் ராசி சக்கரத்தைப் போலவே" under the D1 chart (fixes D6).
- Transit overlay (`M`): chips are placed in the gutter on the outward side of the sign: top-row signs → above, bottom row → below, left column → left, right column → right. Corner cells use the top/bottom gutter. Retrograde chips use `--danger`.

### 6.4 Text-fit algorithm (needed for D2, where Cancer holds 10 points)

```
n = number of entries in the cell (grahas + upagrahas)
per_line = (variant == S) ? 2 : 1
font = base_font                                   // L:13, S:11
lines = ceil(n / per_line)
while (lines * font * 1.2 > cell_height - 14 and font > min_font):   // min_font: L:9, S:7
    font -= 0.5
if still overflowing and per_line < 3: per_line += 1; recompute lines; reset font = base_font
```
Acceptance: D2 (10 points in Cancer) and D1 Cancer (5 grahas with degrees + 1 upagraha) must render without clipping. These are fixture cases (§9).

### 6.5 Tara / Pushkara / badge colours (graha table)

| Item | Colour |
|---|---|
| Tara: ஜென்ம, விபத்து, பிரத்யக், வதை | `bad` (pink, `--danger-bg`, `--danger`) |
| Tara: சம்பத், க்ஷேமம், சாதக, மைத்ர, பரம மைத்ர | `good` (`--good-bg`, `--good`) |
| Pushkara flag (current "(புஷ்)") | `pushkara` pill, green, text "புஷ்கரம்" (or "புஷ்" at ≤ 7pt) next to the nakshatra-pada; never a block element |

The good/bad grouping follows the colouring of the current PDF; confirm against your tara rules before release.

---

## 7. Page specifications (A4, content area 188 × 277 mm)

### 7.1 P1 — Summary

```
┌───────────────────────────────────────────────┐
│ Title (20pt brand)                 DSJV PNK Astro Labs │  22 mm
│ Identity strip: name · DOB · time · place · gochara    │  14 mm
├───────────────────────────────────────────────┤
│ Detail cards, 3 columns, grouped:                      │  ~92 mm
│  Panchanga: வாரம் / திதி / நட்சத்திரம் / யோகம் / கரணம்  │
│  Lagna & Rasi: லக்கினம் / வயதோட்ட லக்னம் / ராசி / உச்சம் / நீசம் │
│  Special points: யோகி / பஞ்ச பக்ஷி / குபேர / தலைவிதி / அதிர்ஷ்ட / சுக பாதம் / சூரிய உதயம், அஸ்தமனம் │
│  Cautions (red): அவயோகி / திதி சூன்யம் / முடக்கு / அஸ்தங்கம் / சந்திராஷ்டம ராசி / துரதிர்ஷ்ட புள்ளி │
│  Name letters · ஜாமக்கோள் · கணக்கீட்டு முறை            │
├───────────────────────────────────────────────┤
│ D1 (88 mm)            │ D9 (88 mm)             │  ~92 mm
├───────────────────────────────────────────────┤
│ Dasha strip: balance at birth · current dasha-bhukti with dates · palan │  ~28 mm
└───────────────────────────────────────────────┘
Footer: DSJV | PNK Astro Labs · page n/5
```

- Remove from the grid: name, DOB, time, place (already in the identity strip), "WALLPAPER" card (D3), the empty navy bar (D2).
- Card text sizes: label 7.6pt, value 8.6pt bold. Time ranges (tithi/nakshatra/yoga/karana) in a second 6.8pt line.
- Dasha palan (போதகன்/வேதகன்/பாசகன்/காரகன்) shown as four small chips with planet colors for both dasha and bhukti.
- Cautions group uses `.card.red` labels; "சிம்மம்" is no longer highlighted with a solid red fill — use `.pill.bad` only for values that are actually flagged by logic.

### 7.2 P2 — Planets

1. **Graha table** (`.tbl`, row 6.2 mm, 19 rows + header ≈ 130 mm):
   `கிரகம் | ராசி | பாகை | ராசி பாகை | நட்சத்திரம்-பாதம் | ந.அ. | உ.அ. | உ.உ.அ. | தாரை | சூ. தாரை`
   - Grahas first (லக், சூரி, சந், செ, புத, குரு, சுக், சனி, ரா, கே, மா), then a subdued separator row "உப கிரகங்கள்" and 8 upagrahas.
   - Pushkara pill in the nakshatra cell; tara cells are pills (§6.5).
   - The KP table is merged into this table (it repeated the same longitude and nakshatra columns).
2. **Gochara table** (11 rows ≈ 70 mm): `கிரகம் | ராசி | நட்சத்திரம்-பாதம் | ந.அ. | பாகை | ராசி பாகை`; retrograde row marked `(வ)` with `--danger`. Subtitle shows the Gochara date/time.
3. **Planet-chain strip** (the arrow row currently unreadable): chips `செ ← கே → குரு ← ரா → சூரி → புத → சுக் → சந் → சனி → செ`, with the arrow direction taken from the data (right-arrow for forward, left-arrow for the red `←`). Planet-colored chips, 7.6pt, caption in Tamil (confirm the exact caption of this strip — in the current PDF it is unreadable).

### 7.3 P3 — Dasha & Ashtakavarga

1. **Maha-dasha timeline** (188 × 16 mm): horizontal bar 1966 → 2070, each Maha-dasha a segment proportional to years, colored by planet at 25% tint with the planet short name. Markers: birth (1976) and today (04-12-2026, `--brand` line with label). Under it the 8 date ranges in 6.8pt.
2. **Running + next** (two `.tbl` side by side, 90 mm each): bhuktis of சுக் (running) and சூரி (next) with `from → to`; the running bhukti row uses `.now` (`--now-bg`, bold) — currently சுக்/புத 18-04-2025 → 16-02-2028.
3. **Compact full grid:** remaining Maha-dashas (சனி, புத, கே, சந், செ, ரா) as mini-tables in a 3 × 2 grid (each 9 rows: bhukti + end date, row 4.6 mm, 6.8pt).
4. **Ashtakavarga (BAV heat-map):** table 8 rows (சூரி, சந், செ, புத, குரு, சுக், சனி, லக்) × 12 sign columns (மே…மீ) + `மொத்தம்`; Lagna's sign column outlined in `--lagna`. Shading: value ≥ 5 `--good-bg`, 4 transparent, ≤ 2 `--danger-bg`. Final row **SAV** with total 337: ≥ 30 `--good-bg`, < 25 `--danger-bg`.
5. Optional: a small SAV South-chart (`S`) beside the heat-map if space remains.

### 7.4 P4 — Divisional charts

- Page title "வர்க்க சக்கரங்கள்" + one-line note "(கிரகங்கள் உள்ள ராசிகள் மட்டும்)" is not needed anymore because full charts are drawn.
- Grid: 4 columns × 5 rows = 20 slots, 18 used (D2, D3, D4, D5, D6, D7, D8, D10, D11, D12, D16, D20, D24, D27, D30, D40, D45, D60). Slot: 44 × 49 mm (5 mm caption + 44 mm chart). The two spare slots hold a legend card (colors, Pushkara, retrograde, Lagna marker) and the BAV/SAV note.
- Caption: Tamil name + code, e.g. `ஹோரா · D2`, subtitle in 6.5pt `--muted` (varga topic, see Appendix B).
- Each slot is `.mini { break-inside: avoid }`; if the config disables a varga, remaining slots reflow, never overflow.

### 7.5 P5 — Parikaram

| வகை | நட்சத்திரம் / விவரம் | அதிபதி | கோவில் | |
|---|---|---|---|---|

- One row per item in the current PDF: திதி (சஷ்டி), நட்சத்திரம், யோகி, கரணம், ராசி, குபேரம், தலைவிதி, அதிர்ஷ்டம், சுகம், அவயோகி, முடக்கு, துரதிர்ஷ்ட பரிகாரம்.
- **Remove** the duplicate "யோகி விவரங்கள்" block (D11), rows with empty parikaram, the dark container and cyan headers.
- Deity images only for திதி தெய்வம் and கரண பரிகாரம் (Nandeeswarar): 16 × 20 mm thumbnails in the rightmost column. Compress to ≤ 20 KB each (WebP in screen mode, JPEG in print).
- **Avayogi and Mudakku currently ship as raster images containing text:** retype into the database as text (blurry in print, not searchable, not translatable).
- `google Map` link: show as an icon button in screen mode (`.screen-only`); in print, hide (or print a QR code if you decide to add one — optional).
- Row height flexible, `break-inside: avoid`. Expected total height ≈ 150 mm.

### 7.6 P6 — Appendix (optional, `?appendix=1`)

- **Vainasikam:** 19 rows × (கிரகம், வைநா, நிவர்த்தி, அபிஜித்) in a two-block layout (grahas left, upagrahas right).
- **Tithi/Yoga/Karana per graha:** same two-block layout. Use `தேய்/வளர்` as a small pill.

---

## 8. Android WebView and sharing

```java
// Print / Save as PDF from the WebView wrapper
PrintManager pm = (PrintManager) getSystemService(Context.PRINT_SERVICE);
PrintDocumentAdapter adapter = webView.createPrintDocumentAdapter("birth_chart_" + personId);
PrintAttributes attrs = new PrintAttributes.Builder()
        .setMediaSize(PrintAttributes.MediaSize.ISO_A4)
        .setMinMargins(PrintAttributes.Margins.NO_MARGINS)
        .build();
pm.print("birth_chart_" + personId, adapter, attrs);
```

Notes (verify on your device matrix):
- Load the report URL with `?mode=print`, wait for `document.fonts.ready` (expose a JS interface or `onPageFinished` + a 300 ms delay) before calling print.
- Use no WebView-level zoom; set `setTextZoom(100)` so text scaling does not change page layout.
- Test on at least: Android 10, 12, 14; WebView/Chrome versions pinned in your test notes. `@page { margin:0 }` and `.pg` padding are used because some WebView versions ignore `@page` margins.
- If "Save as PDF" through the system dialog is too many taps, move to Option B (§4.1) and use `DownloadManager`/share intent with the returned PDF.

---

## 9. Quality gates

### 9.1 Automated checks (run locally on XAMPP/Windows with Node + Playwright, or in CI)

| Check | Method | Pass |
|---|---|---|
| Page count | `pdfinfo` | 5 (6 with appendix) |
| No clipped content | In-page script: for each `.pg`, `el.scrollHeight <= el.clientHeight` and no child with `getBoundingClientRect().bottom > pg bottom` | All true |
| No split rows | CSS audit + visual check | No `tr` crosses a page boundary |
| Text presence | `pdftotext -layout` contains every expected Tamil label and value from the VM | 100% |
| Fonts embedded | `pdffonts` | Only Noto Sans Tamil (+ Latin subset); no fallback face |
| Visual regression | `pdftoppm -r 80` + pixel diff against approved golden PNGs (threshold 0.5%) | Pass |
| Invariants | §5.4 assertions on 3+ fixtures | Pass |

### 9.2 Fixtures

1. Praveen (id=3753): reference chart; expected `lagna=Scorpio 0°56′`, SAV total 337, BAV totals 48/49/39/54/56/52/39 (+49 Lagna), current dasha சுக்/புத.
2. Dense chart: ≥ 5 grahas in one sign across D1 and D2 (fit algorithm).
3. Retrograde + combust + Pushkara flags on multiple grahas.
4. Chart with `bhava.differs_from_rasi = true`.
5. Long place name, English mode (`lang=en`), missing optional data (no Mudakku, no Ucham/Neecham).

### 9.3 Data QA tasks (not rendering issues)

- **D5 vs D30:** the current PDF shows identical placements for both. Verify both calculations against a trusted reference (Parashara schemes differ: D5 uses 5 equal parts, D30 uses the unequal 5/5/8/7/5 scheme).
- **Minute mismatch** (D12): verify the chart code path and the table code path read the same longitude; after §5.2, expected Lagna minutes = 0°56′ in both.
- Cross-check Tara and Pushkara computation for the five flagged rows (Lagna, Sun, Venus, #Arda, #Kaala).

---

## 10. Implementation plan (rough estimates)

| Phase | Work | Est. |
|---|---|---|
| 0 | Data fixes: `fmt_dms`, date formatter, invariants, D5/D30 check, Avayogi/Mudakku text | 1 day |
| 1 | Tokens, fonts, print CSS, `.pg` frame, P1 (cards + D1/D9 via `south_chart_svg`) | 2–3 days |
| 2 | Graha/Gochara tables (P2), Dasha + Ashtakavarga (P3) | 2 days |
| 3 | Varga grid (P4), Parikaram (P5), appendix (P6) | 2 days |
| 4 | QA harness, fixtures, Android WebView print testing | 1–2 days |
| 5 (optional) | Lambda/Chromium renderer, signed URL, caching, share intent | 2 days |

Phases 1–3 can ship behind a flag (`?v=2`) while the old PDF remains, so you can compare side by side with Praveen's fixture.

Reuse note: the same view-model and components can drive the in-app birth chart screen (grouped, sticky tab strip). Suggested tab-to-page mapping: Summary → P1, Planets → P2, Dasha & Ashtakavarga → P3, Vargas → P4, Parikaram → P5.

---

## 11. Open questions

1. Should the report be bilingual (Tamil + English labels) or switchable (`lang=ta|en`)? The spec assumes switchable, Tamil default.
2. Is the planet-chain strip (செ ← கே → குரு …) a Bhrigu-Nandi-Nadi sequence? Confirm the correct caption and whether it should link to the BNN predictions.
3. Do you want a transit (Gochara) overlay on D1 (in place of the full-page bhava chart), or Gochara only in the table?
4. Confirm the Tara good/bad grouping (§6.5) and the Pushkara label wording.
5. Keep Vainasikam and per-graha Tithi/Yoga/Karana (appendix), or retire them?
6. One-tap PDF share (Option B) needed in the first release, or is system print/Save as PDF acceptable?

---

## Appendix A — Planet metadata

| id | Tamil short | Full | Colour token |
|---|---|---|---|
| LG | லக் | லக்னம் | `--lagna` pill |
| SU | சூரி | சூரியன் | `--p-sun` |
| MO | சந் | சந்திரன் | `--p-moon` |
| MA | செ | செவ்வாய் | `--p-mars` |
| ME | புத | புதன் | `--p-mercury` |
| JU | குரு | குரு | `--p-jupiter` |
| VE | சுக் | சுக்கிரன் | `--p-venus` |
| SA | சனி | சனி | `--p-saturn` |
| RA | ரா | ராகு | `--p-rahu` |
| KE | கே | கேது | `--p-ketu` |
| MN | மா | மாந்தி | `--p-maandhi` |

Upagrahas: அர்த, தூம, பரி, கால, மிரு, உகே, வியா, இந்ர (`--p-upagraha`).

## Appendix B — Varga configuration (data-driven)

```php
$VARGAS = [
 'D2'=>['ta'=>'ஹோரா','topic'=>'செல்வம், குடும்பம்'],
 'D3'=>['ta'=>'திரேக்காணம்'],      'D4'=>['ta'=>'சதுர்த்தாம்சம்'],
 'D5'=>['ta'=>'பஞ்சாம்சம்'],      'D6'=>['ta'=>'ஷஷ்டாம்சம்'],
 'D7'=>['ta'=>'சப்தாம்சம்'],      'D8'=>['ta'=>'அஷ்டாம்சம்'],
 'D10'=>['ta'=>'தசாம்சம்'],       'D11'=>['ta'=>'ருத்ராம்சம்'],
 'D12'=>['ta'=>'துவாதசாம்சம்'],   'D16'=>['ta'=>'ஷோடசாம்சம்'],
 'D20'=>['ta'=>'விம்சாம்சம்'],    'D24'=>['ta'=>'சித்தாம்சம்'],
 'D27'=>['ta'=>'சப்தவிம்சாம்சம்'], 'D30'=>['ta'=>'த்ரிம்சாம்சம்'],
 'D40'=>['ta'=>'காவேடாம்சம்'],    'D45'=>['ta'=>'அக்ஷவேதாம்சம்'],
 'D60'=>['ta'=>'ஷஷ்டியாம்சம்'],
];
```
Only D2 has a topic subtitle in the current PDF. Add subtitles for the others from your own content (they are optional and shown only if set). `enabled` flags per varga let you drop any chart without breaking the grid.

## Appendix C — CSS skeleton for a page

```html
<section class="pg" data-page="summary">
  <header class="rep-h">…</header>
  <div class="grid3">…cards…</div>
  <div class="charts2"><figure class="chart-card">{svg D1}</figure><figure class="chart-card">{svg D9}</figure></div>
  <div class="dasha-strip">…</div>
  <footer class="rep-f">DSJV | PNK Astro Labs · 1/5</footer>
</section>
```
```css
.rep-f{ position:absolute; left:0; right:0; bottom:6mm; text-align:center; font-size:6.5pt; color:var(--muted); }
.grid3{ display:grid; grid-template-columns:repeat(3,1fr); gap:1.6mm 3mm; }
.charts2{ display:grid; grid-template-columns:1fr 1fr; gap:4mm; }
.chart-card svg{ width:100%; height:auto; display:block; }
```
