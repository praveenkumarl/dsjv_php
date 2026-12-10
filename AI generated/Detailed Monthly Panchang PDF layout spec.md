# Spec: compact monthly panchang PDF (one row per day)

Implement a PDF renderer for a detailed monthly panchang using **jsPDF** (already in use). Output must read well on a **colour printer and on a black-and-white laser printer**. Replace the current 8-column table plus 7-column sub-strip per day with the layout below.

## 1. Goals

- One table row per day, two text lines per row. About 16-18 days per page, so a 31-day month takes 2 pages.
- Every piece of information that carries meaning in colour must also be distinguishable without colour (weight, style, shading, symbol).
- Minimum printed font size 7 pt. No text smaller than that.
- Deterministic output: same input gives the same PDF.

## 2. Page setup

| Item | Value |
|---|---|
| Size | A4 landscape, 297 x 210 mm |
| Margins | 8 mm all sides, so usable area is 281 x 194 mm |
| Unit | mm (`new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' })`) |
| Font | built-in Helvetica (regular, bold, italic). Latin characters only. **Do not use** glyphs outside WinAnsi (no arrows, check marks, crosses). Use `>` for "next". |
| Page header | 14 mm tall. Repeated on every page |
| Table header | 6 mm tall. Repeated on every page |
| Page footer | 6 mm tall. Repeated on every page |
| Row height | 13 mm (main table) |

Pagination: **chunk rows manually and balance them**. `pages = ceil(days / 12)`, then split days as evenly as possible (31 days gives 11 + 10 + 10). Do not fill the first page and leave a few orphan rows on the next.

## 3. Page header (14 mm)

- Left: brand text `PNK ASTRO` (bold 11 pt), second line `DSJV` (7 pt grey).
- Centre: `Detailed Monthly Panchang` (bold 14 pt), second line `December 2026` (9 pt).
- Right: `Place` label (7 pt grey) above the city name (bold 10 pt), then `Asia/Kolkata` (7 pt).
- Thin rule (0.4 pt, black) under the header.
- No filled background, so ink use stays low.

## 4. Main table columns

Widths sum to 281 mm.

| # | Column | Width (mm) | Contents |
|---|---|---|---|---|
| 1 | Date / Details | 60 | `DD Ddd` bold 8 pt + short Tamil date + Kari Naal; paired 6.5 pt lines for sunrise/sunset and Nethram/Jeevan, followed by full-width Nakshatra direction and Thithi Soonyam |
| 2 | Star | 38 | star name (bold 8 pt) + end time (regular 7 pt grey); `> ` next star below |
| 3 | Thithi | 39 | thithi name with paksha (bold) + end time; `> ` next thithi below |
| 4 | Karanam | 26 | karanam name bold; end time below |
| 5 | Yogam | 38 | yogam name (bold) + end time; `> ` next yogam below |
| 6 | Rahu / Ema | 26 | Rahu Kaalam range; Ema Kantam range below |
| 7 | Kuligai / Abhijit | 29 | Kuligai range; Abhijit range below |
| 8 | Other | 25 | Amirthathi yogam (e.g. `Chitha`); Chandraashtamam rasi (e.g. `Capricorn`) below |

The date/details block uses compact paired lines and reduced padding; other columns retain 1.5 mm left/right and 1 mm top/bottom padding.

### 4.1 Time and text formatting rules

- 12-hour format, no leading zero, lowercase single letter suffix: `9:00a`, `11:13p`, `12:21p`.
- Ranges use an en dash: `2:49-4:14p` rendered as `2:49–4:14p`. If both ends share am/pm, show the suffix once at the end. If they differ, show both: `11:57a–1:22p`.
- If a transition falls on the **next calendar day**, append `+1`, e.g. `12:52a+1`. If it started on the **previous day**, do not show the start. Show only the end time.
- If an element changes twice within the day (rare), line 2 lists all later values: `> B 9:00a > C`.
- Text must never wrap. Measure with `doc.getTextWidth()`. If the text overflows its cell, reduce font size in 0.25 pt steps down to 6.5 pt, then truncate with `...`.
- Keep original spelling of names exactly as provided by the data.

### 4.2 Sunday and special-day rows

- Sunday rows: light grey fill `#EFEFEF` across the whole row, and the date text in bold. (Greyscale-safe, cheap on ink.)
- Optional (behind a flag `markSpecialDays`): rows where thithi is Amavasya, Pournami or Ekadashi get a 1.2 mm solid black bar at the left edge of the row. Off by default.

## 5. Colour and black-and-white design

Rule: **colour is a bonus, never the only signal.** All text colours below are dark enough (luminance under about 25%) to stay legible when converted to greyscale. Rendering is the same file for both printers. No mode switch needed, but expose `printMode: 'color' | 'bw'` for users who want pure black.

| Meaning | Colour (`printMode: 'color'`) | Non-colour cue (always applied) |
|---|---|---|
| Avoid times (Rahu, Ema, Kuligai) | text `#9B1C1C` | **italic** text |
| Favourable time (Abhijit) | text `#146C43` | **bold** text, plus the range is wrapped in a 0.3 pt box |
| Secondary info (end times, next values) | `#555555` | smaller size (7 pt) |
| Primary info | `#000000` | bold 8 pt |
| Table header fill | `#E5E5E5` | (light grey, black text) |
| Sunday row fill | `#EFEFEF` | bold date |

`printMode: 'bw'` sets every text colour to `#000000` for primary and `#444444` for secondary, and keeps italic/bold/box cues. Do **not** use dark filled bands or reverse (white on black) text anywhere.

Lines: row separators 0.2 pt `#999999`. Column separator only before the `Other` column and after `Date / Details` (0.2 pt `#999999`). Table outer border 0.4 pt black. Header bottom rule 0.5 pt black.

## 6. Table header row (6 mm)

Fill `#E5E5E5`, text bold 8 pt black, left aligned with the same 1.5 mm padding. Labels: `Date / Details`, `Star`, `Thithi`, `Karanam`, `Yogam`, `Rahu / Ema`, `Kuligai / Abhijit`, `Other`.

## 7. Page footer (6 mm)

- Left: legend in 7 pt. `Italic = avoid (Rahu, Ema, Kuligai) | Bold boxed = Abhijit | > = next | +1 = after midnight | Other = Amirthathi yogam / Chandraashtamam`
- Right: `Page n of N`.
- Rule 0.2 pt above.

## 8. Date and daily details block

Include sunrise, sunset, Nethram, Jeevan, Nakshatra direction, Thithi Soonyam, and Kari Naal inside one compact block in the first column alongside the date. Pair sunrise/sunset and Nethram/Jeevan; give Nakshatra direction and Thithi Soonyam full-width lines. Keep date, short Tamil date, and Kari Naal on the first line. Use `-` only when a value is absent, and show sunrise/sunset in 24-hour `HH:MM`. There is no separate appendix table.

## 9. Data model

```ts
interface Transition { name: string; endsAt: string; }   // endsAt: ISO 8601 with offset

interface PanchangDay {
  date: string;                 // "2026-12-01"
  weekday: string;              // "Tuesday"
  tamilDate: { month: string; day: number; year: string }; // Karthigai, 14, Parabhava
  star:     { current: Transition; next: Transition[] };
  thithi:   { current: Transition; next: Transition[] };  // name includes paksha e.g. "Ashtami(Kri)"
  karanam:  { current: Transition; startsAt?: string };
  yogam:    { current: Transition; next: Transition[] };
  rasi: string;
  rahuKaalam:   { start: string; end: string };
  emaKantam:    { start: string; end: string };
  kuligai:      { start: string; end: string };
  abhijit:      { start: string; end: string };
  amirthathiYogam: string;      // "Chitha" | "Amirtha" | "Marana" | "Prabalaarishta"
  chandraashtamam: string;
  nethram: string;              // "Half Life(1)"
  jeevan: string;
  nakshatraDirection: string;
  thithiSoonyam: string;
  kariNaal: string;             // "-" when none
  sunrise: string;
  sunset: string;
}
```

Short Tamil month for column 1: first three letters of the month name (`Kar`, `Mar`, ...).

## 10. Rendering

- Render balanced, fixed-size HTML pages through the existing `html2pdf` export pipeline.
- Keep sizes and widths in one `LAYOUT` constant.
- Fit text within cells without wrapping or truncation.

## 11. Acceptance criteria

1. A 31-day month produces 3 main-table pages (11 + 10 + 10 rows) with no appendix.
2. No cell text overflows or wraps. Smallest rendered font is 6.5 pt or more, and only on a fit-text fallback.
3. Convert the output to greyscale (e.g. `pdftoppm -gray -r 150 -png out.pdf page`) and check that avoid times (italic) and Abhijit (bold + box) are still obvious, and that no text is hard to read.
4. Page header, table header and footer repeat on every page.
5. `printMode: 'bw'` output contains no colour operators other than black and greys.
6. Time formatting matches section 4.1 for these cases: start on the previous day, end after midnight, same-suffix range, mixed-suffix range.

## 12. Worked example (1 Dec 2026, expected rendering)

| Column | Contents |
|---|---|
| Date / Details | **01 Tue** · Kar 14 · Kari Naal: -; Sunrise: 06:15 · Sunset: 17:40; Nethram: Half Life(1) · Jeevan: Half Life (½); Nakshatra direction: Downward Aspect; Thithi Soonyam: Gemini, Virgo |
| Star | **Magha** 9:00a; > Purva Phalguni |
| Thithi | **Ashtami (Kri)** 11:13p; > Navami |
| Karanam | **Baalaava**; till 11:38a |
| Yogam | **Vaidhriti** 12:13p; > Vishkambham |
| Rahu / Ema | *2:49–4:14p*; *9:06–10:31a* |
| Kuligai / Abhijit | *11:57a–1:22p*; **[11:33a–12:21p]** (boxed) |
| Other | Chitha; Capricorn |
