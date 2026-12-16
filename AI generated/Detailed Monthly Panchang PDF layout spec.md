# Spec: compact monthly panchang PDF (one row per day)

Render a detailed monthly Panchang through the existing `html2pdf`/jsPDF export pipeline. Keep one row per day and place the supplementary daily values together in the final column. Output must read well on a **colour printer and on a black-and-white laser printer**.

## 1. Goals

- One table row per day. Main columns use two or three lines; the final details column uses comfortably spaced stacked lines. Seven days per page gives a balanced five-page report for a 31-day month.
- Every piece of information that carries meaning in colour must also be distinguishable without colour (weight, style, shading, symbol).
- Minimum printed font size 6.5 pt. No text smaller than that.
- Deterministic output: same input gives the same PDF.

## 2. Page setup

| Item | Value |
|---|---|
| Size | A4 landscape, 297 x 210 mm |
| Margins | 6 mm top/bottom, 8 mm left/right, so usable area is 281 x 198 mm |
| Unit | mm, A4 landscape |
| Font | Arial/Helvetica for Latin text and Noto Sans Tamil for Tamil text. Use `>` for "next". |
| Page header | 14 mm tall. Repeated on every page |
| Table header | 6 mm tall. Repeated on every page |
| Page footer | 6 mm tall. Repeated on every page |
| Row height | 23 mm (main table) |

Pagination: **chunk rows manually and balance them**. `pages = ceil(days / 7)`, then split days as evenly as possible (31 days gives 7 + 6 + 6 + 6 + 6). Do not fill the first page and leave a few orphan rows on the next.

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
| 1 | Date | 30 | `DD` and localized weekday abbreviation in bold 8 pt; full Tamil month/day and Tamil year on separate lines below |
| 2 | Star | 37 | star name (bold 8 pt) + end time (regular 7 pt grey); `> ` next star below |
| 3 | Thithi | 38 | thithi name with paksha (bold) + end time; `> ` next thithi below |
| 4 | Karanam | 25 | karanam name bold; localized end-time label below |
| 5 | Yogam | 37 | yogam name (bold) + end time; `> ` next yogam below |
| 6 | Rahu / Ema | 25 | Rahu Kaalam range; Ema Kantam range below |
| 7 | Kuligai / Abhijit | 26 | Kuligai range; Abhijit range below |
| 8 | Additional details | 63 | Sunrise/sunset, Nethram/Jeevan, Nakshatra direction, Rasi, Kari Naal, Thaniya Naal, Chandraashtamam, Thithi Soonyam, and Amirthathi yogam |

The additional-details column uses spaced paired lines and reduced padding; Tamil detail lines use 1.2 line-height. Other columns retain 1.5 mm left/right and 1 mm top/bottom padding.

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

Lines: row separators 0.2 pt `#999999`. Column separators after `Date` and before `Additional details` (0.2 pt `#999999`). Table outer border 0.4 pt black. Header bottom rule 0.5 pt black.

## 6. Table header row (6 mm)

Fill `#E5E5E5`, text bold 8 pt black, left aligned with the same 1.5 mm padding. Labels: `Date`, `Star`, `Thithi`, `Karanam`, `Yogam`, `Rahu / Ema`, `Kuligai / Abhijit`, `Additional details`.

## 7. Page footer (6 mm)

- Left: legend in 7 pt. `Italic = avoid (Rahu, Ema, Kuligai) | Bold boxed = Abhijit | > = next | +1 = after midnight | Additional details include Amirthathi yogam / Chandraashtamam`
- Right: `Page n of N` in English and `பக்கம் n / N` in Tamil.
- Rule 0.2 pt above.

## 8. Additional details column

Put sunrise, sunset, Nethram, Jeevan, Nakshatra direction, Rasi, Kari Naal, Thaniya Naal, Thithi Soonyam, Chandraashtamam, and Amirthathi yogam together in the final column. Pair sunrise/sunset and Nethram/Jeevan; place Nakshatra direction and Rasi together on a full-width line, then show Kari Naal and Thaniya Naal in separate, wider status columns. Use full-width lines for Chandraashtamam, Thithi Soonyam, and Amirthathi yogam. Use `-` only when a value is absent, and show sunrise/sunset in 24-hour `HH:MM`. Display Kari Naal and Thaniya Naal as `Yes`/`No` in English and `ஆம்`/`இல்லை` in Tamil.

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

1. A 31-day month produces 5 main-table pages (7 + 6 + 6 + 6 + 6 rows) with no appendix.
2. No cell text is unintentionally truncated or clipped. The date column uses separate lines for the date/weekday, Tamil month/day, and Tamil year. Smallest rendered font is 6.5 pt or more, and only on a fit-text fallback.
3. Convert the output to greyscale (e.g. `pdftoppm -gray -r 150 -png out.pdf page`) and check that avoid times (italic) and Abhijit (bold + box) are still obvious, and that no text is hard to read.
4. Page header, table header and footer repeat on every page.
5. `printMode: 'bw'` output contains no colour operators other than black and greys.
6. Time formatting matches section 4.1 for these cases: start on the previous day, end after midnight, same-suffix range, mixed-suffix range.

## 12. Worked example (1 Dec 2026, expected rendering)

| Column | Contents |
|---|---|
| Date | **01 செவ்**; கார்த்திகை 14; பராபவ |
| Star | **Magha** 9:00a; > Purva Phalguni |
| Thithi | **Ashtami (Kri)** 11:13p; > Navami |
| Karanam | **Baalaava**; till 11:38a |
| Yogam | **Vaidhriti** 12:13p; > Vishkambham |
| Rahu / Ema | *2:49–4:14p*; *9:06–10:31a* |
| Kuligai / Abhijit | *11:57a–1:22p*; **[11:33a–12:21p]** (boxed) |
| Additional details | Sunrise: 06:15 · Sunset: 17:40; Nethram: Half Life(1) · Jeevan: Half Life (½); Nakshatra direction: Downward Aspect · Rasi: Leo; Kari Naal: No · Thaniya Naal: Yes; Chandraashtamam: Capricorn; Thithi Soonyam: Gemini, Virgo; Amirthathi: Chitha |
