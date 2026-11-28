# Task: Restyle the Marriage Matching (திருமணம் பொருத்தம்) PDF to the new reference format

You are updating the existing PDF generator for the Tamil marriage-matching report. **Change presentation only.** Do not alter the matching/astrology calculation logic, scoring, or data model unless a field listed below is missing. Reference: the attached sample PDF (`Periyanayaki Astro`, single A4 page).

## 0. Before you start

1. Locate the current PDF generation code (HTML/CSS template + PDF renderer, or a direct PDF library script).
2. Identify the data object that already holds: bride/groom details, the 12 porutham results, score, both rasi charts, and the panchang/dasha table.
3. Render the current output once so you can diff against the reference after changes.
4. **Rendering requirement:** the report is Tamil. Use a renderer with proper complex-script shaping (Chromium/Playwright/Puppeteer, or WeasyPrint with HarfBuzz). Avoid ReportLab/FPDF without a shaping engine, because Tamil ligatures break (e.g. "பெ ண்" instead of "பெண்", "செ /செ" instead of "செ/செ"). Embed the fonts so the PDF is portable.

## 1. Page setup

- Size: **A4 portrait**, single page. Margins about 14 mm. Everything must fit on one page.
- Background: very soft diagonal gradient, light lavender/pink at the top-left to pale blue at the bottom-right (approx `#fbf4fb → #f1f3fb → #e8f3fa`).
- Faint zodiac-wheel line-art watermark (thin gold/grey lines, ~6–8% opacity) behind the top-right/center area. Decorative only; it must not reduce text legibility.
- All cards: white or lightly tinted fill, 1px soft border, border-radius about 12px, subtle drop shadow.

## 2. Fonts and palette (approximate; match by eye to the reference)

- Tamil headings/body: **Noto Sans Tamil** (semi-bold/bold for headings). The main title may use **Noto Serif Tamil** bold.
- Latin text (brand, times, abbreviations): a clean sans (Inter / Noto Sans).
- Colors:
  - Navy text / headings: `#1f2250`
  - Title gold-brown: `#9a5a12`
  - Accent orange (section bar, ASTRO): `#e8742f`
  - Female accent (pink/magenta): `#d6478f`
  - Male accent (blue): `#3f67d6`
  - Pass green: `#17a05d` (tint `#eaf7ef`)
  - Fail red: `#d9434a` (tint `#fdeef0`)
  - Average amber: `#e8a400`
  - Muted grey text: `#6b6f85`

## 3. Header

- **Left:** two interlocking circles logo (gold/orange outline) → title **`திருமணம் பொருத்தம்*`** in large bold gold-brown (about 30–34 px). Under it, small letter-spaced caps in grey: `MARRIAGE MATCHING · திருமண பொருத்தம்`.
- **Right (right-aligned):** `PERIYANAYAKI` in bold navy, letter-spaced, followed by `ASTRO` in bold orange on the same line. Under it, the phone number `7010996514` in small grey.
- **Tagline** centered under the header, small grey italic text (the Sanskrit verse in Tamil script):
  `ஜனனி ஜன்ம சௌக்யானாம் வர்தநீ குலஸம்பதாம் பதவி பூர்வ புண்யானாம் லிக்யதே ஜன்ம பத்திரிகா !`

## 4. Top row: three cards side by side (grid ~ 1fr / 1.15fr / 1fr)

### 4a. Bride card (left) and Groom card (right)

- 3px colored top border: pink for bride, blue for groom.
- Top line: filled pill (white text) `♀ பெண்` (pink) / `♂ ஆண்` (blue); at the far right small grey `வயது <n>`.
- Name in large bold navy (about 34 px).
- DOB line: `15-Nov-2024 (2 வயது)`; below it, `06:25 PM · Chennai` (time · place).
- Bottom: three mini columns, each with a 2px left border in the person's accent color and a small label above a bold navy value:
  - `லக்னம்` → e.g. `ரிஷபம்`
  - `ராசி` → e.g. `மேஷம்`
  - `நட்சத்திரம்` → e.g. `பரணி 4` (nakshatra + pada)

### 4b. Score gauge card (center)

- Gold/amber 1px border, white fill.
- Semicircular gauge with three arc segments: **red (0–40)**, **amber (40–60)**, **green (60–100)**. Dark navy needle with a round hub; small `0` and `100` labels at the ends.
- Large bold percentage under the gauge, colored by band (e.g. `42%` amber) with a small `*` superscript.
- Band label in an outlined pill (gold border): `சராசரி` (average). The band text: `தவிர்க்க` (<40, red), `சராசரி` (40–60, amber), `உத்தமம்` (≥60, green).
- Legend row beneath: `✕ தவிர்க்க (0-40)` (red) · `◐ சராசரி (40-60)` (bold) · `✓ உத்தமம் (60-100)` (green).
- Needle angle = score/100 × 180° across the arc.

## 5. Section: `பொருத்த விவரங்கள்*`

- Section heading with a short vertical **orange bar** at the left, bold navy text.
- Below it, a **3-column grid** of 12 cards (gap about 12 px). Order is row-wise 1→12.
- Each card: a circular status icon at the left (green circle with white ✓ for pass, red circle with white ✕ for fail), bold navy title `N. <name>`, followed by smaller grey/navy detail lines.
- **Pass cards:** 3px green left border, faint green-to-white gradient tint.
- **Fail cards:** 3px red left border, faint pink-to-white gradient tint.
- Detail text is rendered exactly as the calculation provides it; examples from the reference are listed below.

| # | Title | Reference example detail | Status |
|---|-------|--------------------------|--------|
| 1 | லக்கினம் | `1/1` | ✓ |
| 2 | ராசி/சந்திரன் | `பெண்-ஆண்/ஆண்-ஆண்` | ✓ |
| 3 | கரணம் | `செ/செ` | ✓ |
| 4 | ஆண்/பெண் (லக்/செவ்/சுக்/2/7) | `லக்கினம் 1/1`, `பெண் லக்கினாதிபதி & ஆண் சுக் (1)`, `ஆண் லக்கினாதிபதி & பெண் செ 6/8` | ✕ |
| 5 | செ/சனி பார்வை (5/7) | `பெண்-இல்லை · ஆண்-இல்லை` | ✓ |
| 6 | வீடுகள் | `பெண் இல்லை · ஆண் இல்லை` | ✓ |
| 7 | பாதிக்கப்பட்ட வீடுகள் (2/5/7) | `பாதிப்பு - 7`, `பெண் செ(6-9-10) சனி(12-4-7) ரா(1-9) கே(7-3)`, `ஆண் செ(6-9-10) சனி(12-4-7) ரா(1-9) கே(7-3)` (**பெண்** / **ஆண்** labels bold in their accent colors) | ✕ |
| 8 | ரஜ்ஜு பொருத்தம் (வேதை நட்) | `ஒரே ரஜ்ஜு`, `பெண் - தொடை · ஆண் - தொடை` | ✕ |
| 9 | சூரி/சந் நிலை | `பெண்-சூரி-6` | ✕ |
| 10 | தசா பொருத்தம் | `சுக்/சுக் - ஒரே தசா` | ✕ |
| 11 | தோஷங்கள் | `பெண்--புத்திர`, `ஆண்--புத்திர` | ✕ |
| 12 | நட்சத்திர பொருத்தம் (5/11) | two-column mini checklist (see below) | ✕ |

**Card 12 mini checklist** (two columns, small text, each with a green ✓ or red ✕ prefix):
- Column 1: ✕ தினம், ✕ மகேந்திரம், ✓ யோனி, ✓ ராசி அதிபதி, ✕ ரஜ்ஜு, ✓ நாடி
- Column 2: ✓ கணம், ✕ ஸ்திரீ தீர்க்கம், ✓ ராசி, ✕ வசியம், ✕ வேதை

Layout notes: rows 1–3 are compact (about 70–110 px tall); the last row (10, 11, 12) is taller. Pass/fail is driven by the existing logic; do not hardcode.

## 6. Bottom row: charts and info table (grid ~ 1fr / 1fr / 0.9fr)

### 6a. Two rasi charts (bride left, groom center)

- Card with 3px top border in pink / blue. Title `♀ பெண் · <name>` / `♂ ஆண் · <name>` in bold, accent colored.
- **South-Indian style 4×4 grid** (12 outer house cells, 2×2 center merged). Thin warm-gold cell borders, cream background.
- Center merged cell: a circled label `பெண்` / `ஆண்` with small `ராசி` underneath.
- **Lagna cell** has a light teal tint and a small dark-teal triangle marker in its top-left corner.
- Each planet appears inside its house as `abbr-degree°` in a small colored font. Examples: `ரா-9°`, `சந்-24°`, `லக்-12°`, `குரு(வ)-24°`, `சனி(வ)-18°`, `செ-9°`, `மா-17°`, `சுக்-10°`, `புத-21°`, `சூரி-29°`, `கே-9°`. `(வ)` marks retrograde. Use consistent colors per planet in both charts. Use `இந்` only if the data has it (it is a marker in the sample).
- House positions are determined by the existing chart code (fixed rasi positions: Pisces top-left … as in the existing chart); keep the existing placement logic and just restyle.

### 6b. Details table (right)

- Card with a two-column header: `♀ பெண்` (pink) and `♂ ஆண்` (blue) at the top right, right-aligned over the value column. When both values are equal, show **one centered value spanning both**, as in the reference.
- Rows (label in the left column, value in the right), alternating soft row tint:
  - `வயதோட்ட லக்னம்` → `மிதுனம்`
  - `வாரம்` → `வெள்ளிக்கிழமை`
  - `திதி` → `பௌர்ணமி(வளர்)`
  - `யோகம்` → `வரீயான்`
  - `கரணம்` → `பவ(செவ்வாய்)`
  - `திதி சூன்யம்` → `இல்லை`
  - `பிறப்பு தசா இருப்பு` → `சுக்ர தசை 3 வருடம் 3 மாதம் 6 நாள்`
  - `தற்போதைய தசா புக்தி` → `சுக்->புத` / `17-02-2024 to 17-12-2026` (**highlighted row**, light gold tint, two lines)
  - `யோகி` → `பூரட்டாதி (குரு)`
  - `அவயோகி` → `உத்திரம் (சூரியன்)`
  - `வைநாசிகம்` → `சதயம் 3`

## 7. Footer

- Thin divider line, then small grey text on one line:
  - Left: `தர்ம சாஸ்தா ஜோதிட வித்யாலயா & Periyanayaki Astro Solutions`
  - Right (right-aligned): generation timestamp, format `Saturday, 28 November 2026 at 02:28:57 pm` (weekday, day, month, year, `at` hh:mm:ss am/pm, in the user's local time).
- The `*` after the title and `பொருத்த விவரங்கள்` indicates the reference's disclaimer. Keep it as-is. Do not invent a footnote text unless one already exists in the code.

## 8. Data mapping (fields the template needs)

Ensure the template receives these (map from existing fields; add only if missing):

- `bride`/`groom`: name, age (years), DOB, birth time, birth place, lagna, rasi, nakshatra + pada, chart planets with degree and retrograde flag, lagna house.
- `score` (0–100) and derived `band` (தவிர்க்க / சராசரி / உத்தமம்).
- `poruthams[1..12]`: `pass: boolean`, title, detail lines; item 12 includes the 11 sub-checks and a `5/11` count.
- `panchang`: age-based lagna, weekday, tithi, yoga, karana, tithi shunya, birth dasha balance, current dasha-bhukti with date range, yogi, avayogi, vainasika.
- Same values for both people are displayed once (centered); different values are displayed as two lines labelled `♀` / `♂`.

## 9. Behaviour rules

- Do not hardcode the sample's names, dates or results; they are only for reference.
- Long values must wrap inside their card without overflow. If a card overflows, reduce the font size by 1px steps (minimum 9 px) before expanding the card.
- Keep the page to exactly one A4 page. Fonts embedded. Text must be selectable and Tamil shaping must be correct.
- Preserve any existing options (language toggles, hidden sections, etc.) that are not shown in the reference.

## 10. Acceptance checklist

Render the PDF with the sample data (Bride `t`, Groom `f`, both born 15-Nov-2024 06:25 PM Chennai) and verify visually against the reference:

- [ ] A4 portrait, single page, gradient background and faint zodiac watermark
- [ ] Header: logo, gold title with `*`, brand block on the right, tagline
- [ ] Bride/groom cards with pills, age, DOB/time/place, and 3 mini columns
- [ ] Gauge with 3 colored arcs, needle at 42%, `42%*` in amber, `சராசரி` pill, legend
- [ ] `பொருத்த விவரங்கள்*` heading with orange bar; 12 cards in a 3×4 grid, correct green/red styling and icons
- [ ] Card 12 two-column sub-checklist shows the correct ✓/✕
- [ ] Two rasi charts with lagna triangle, centered label, and colored planet text
- [ ] Details table with highlighted current dasha row
- [ ] Footer with institute names and generation timestamp
- [ ] No broken Tamil ligatures or missing glyphs (e.g. `பெண்`, `செ/செ`, `ரா`, `சுக்` all render correctly)
- [ ] Existing calculation outputs are unchanged versus the previous version of the report

When done, summarize which files you changed and attach before/after PDFs.
