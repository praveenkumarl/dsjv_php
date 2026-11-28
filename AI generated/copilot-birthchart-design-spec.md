# Copilot Instructions — Modern Birth Chart (பிறப்பு ஜாதகம்) Page

Paste into Copilot Chat or save as `docs/birthchart-design.md` and reference with `#file`.
Reference renders: `birth_chart_Praveen_modern_light.pdf`, `_dark.pdf`, `_print.pdf` (attach all three).
This spec shares the design system of the Panchang page (`copilot-panchang-design-spec.md`); if both exist, **reuse the same token names and shared components**.

## 0. Goal & constraints

Re-skin the existing Birth Chart (Janma Jathagam) screen/report of my Vedic astrology Android app (WebView, HTML/CSS/JS) into a single **A4 portrait page**, replacing the current 2-page cream/beige layout (the old layout overflows onto a second page).

- **Do not change calculations, data field names or Tamil wording.** Only markup + CSS (+ small pure rendering helpers).
- Works in **Android WebView (Chromium)** and print-to-PDF. No CDN/network. Bundle **Noto Sans Tamil** locally (`font-display: swap`, fallback `'Mukta Malar', system-ui, sans-serif`). Set `lang="ta"`. No zero-width-character hacks.
- Every colour comes from `--theme-*` custom properties. Three theme classes: `.theme-bc-light`, `.theme-bc-dark`, `.theme-bc-print` (put the class on `.bc-page`). Components never hard-code colours.
- Prefix new classes with `bc-` (or the short names below inside `.bc-page`) to avoid clashing with existing styles.
- Hide fields whose value is empty (father's name, mother's name, "பிரிவு" are blank in the sample) — do not render empty cards.

## 1. Data shape to bind (names illustrative — map to the app's real fields)

```ts
type Birth = { name:string; id?:string|number; gender:string; dob:string; time:string; place:string; age:number;
  lagna:string; rasi:string; nakshatra:string /* e.g. "உத்திரட்டாதி 3" */; vayathottaLagna:string };
type Panchang = { vaaram:string; thithi:string; yogam:string; karanam:string; yogi:string; kuberaPulli:string; panchaPakshi:string };
type Flags = { uccham:string; neecham:string; asthangam:string; chandrashtamaRasi:string; avayogi:string;
  thithiShunyam:{signs:string[]; highlight?:string[]}; mudakku:string };
type Calc = { sunrise:string; sunset:string; lat:number; lon:number; tz:string; method:string };
type Planet = { key:'la'|'su'|'mo'|'ma'|'bu'|'ju'|'ve'|'sa'|'ra'|'ke'|'mn'; abbr:string; nakshatra:string; lord:string; longitude:string; karanam:string; signDeg:number /* 0–29 */ };
type Dasha = { lord:string; key:string; start:string /*DD-MM-YYYY*/; end:string };
type Bhukti = { label:string /* "சுக்/புத" */; start:string; end:string };
type Chart = { cells: Record<`${0|1|2|3},${0|1|2|3}`, {abbr:string; key:string; deg?:string}[]>; lagnaCell:[number,number] };
```

## 2. Theme tokens

Define the same names on each theme class (values for light / dark / print):

| Token | Light | Dark | Print |
|---|---|---|---|
| `--theme-bg-1/2/3` | `#fffaf0` `#f6f1ff` `#eef6fb` | `#0a0b26` `#141042` `#0b1233` | `#fff` ×3 |
| `--theme-glow-warm/cool/teal` | `rgba(255,170,110,.30)` `rgba(150,130,255,.20)` `rgba(60,200,220,.16)` | `rgba(255,138,91,.28)` `rgba(110,80,255,.30)` `rgba(40,200,220,.18)` | `transparent` |
| `--theme-card` | `rgba(255,255,255,.80)` | `rgba(255,255,255,.055)` | `#fff` |
| `--theme-card-border` | `rgba(160,115,40,.30)` | `rgba(232,193,112,.22)` | `#444` |
| `--theme-card-shadow` | `0 1px 6px rgba(80,60,120,.10)` | `none` | `none` |
| `--theme-gold / -gold-strong / -title` | `#b8791f / #8a5a10 / #9a5b0f` | `#e8c170 / #ffe3a3 / #f6d98f` | `#000` |
| `--theme-text / -text-2 / -muted` | `#1d1b4b / #4a4e7a / #6b6f93` | `#eef0ff / #d6dbf5 / #9ea6cf` | `#000 / #000 / #333` |
| `--theme-bad`, `--theme-accent` | `#d64545`, `#e0663a` | `#ff7a7a`, `#ff9a6b` | `#000`, `#000` |
| `--theme-row-alt` | `rgba(184,121,31,.06)` | `rgba(255,255,255,.03)` | `transparent` |
| `--theme-hero` | gold→peach 135° gradient (.45/.15 alpha) | gold→coral (.20/.08) | `#fff` |
| `--theme-pill-bg / -text` | `#b8791f / #fff` | `#e8c170 / #1a1240` | `#000 / #fff` |
| `--theme-chart-fill / -lagna / -mid` | `rgba(255,255,255,.55)` / `rgba(10,157,176,.12)` / `rgba(184,121,31,.06)` | `rgba(255,255,255,.03)` / `rgba(92,225,230,.10)` / `rgba(232,193,112,.05)` | `#fff` ×3 |

Planet tokens `--theme-planet-{ra,ke,ve,ju,ma,la,su,sa,mo,mn,bu,in,ts}`:

| key | Light | Dark | Print |
|---|---|---|---|
| ra (ரா) | `#6b57e0` | `#9b8cff` | `#000` |
| ke (கே) | `#8a55d8` | `#b08cff` | `#000` |
| ve (சுக்) | `#d6458f` | `#ff9ecb` | `#000` |
| ju (குரு) | `#c98400` | `#ffd166` | `#000` |
| ma (செ) | `#d63a3a` | `#ff6b6b` | `#000` |
| la (லக்) | `#0a9db0` | `#5ce1e6` | `#000` |
| su (சூரி) | `#e06a00` | `#ff9a3c` | `#000` |
| sa (சனி) | `#3b63d9` | `#7aa2ff` | `#000` |
| mo (சந்) | `#5b6280` | `#e8eefc` | `#000` |
| mn (மா) | `#7b8197` | `#c0c6d4` | `#000` |
| bu (புத) | `#14a06a` | `#6ee7a8` | `#000` |
| in (இந்) | `#b57a00` | `#ffd98a` | `#000` |
| ts (தி.சு) | `#d64545` | `#ff8a8a` | `#000` |

Typography (print pt, scale ×1.333 for CSS px on screen): base 8.4pt; page title 23pt/800; person name 19pt/800; big-three value 12.4pt/800; detail value 8.8pt/800; labels 7–7.2pt muted; table 7.6pt; headers 7pt. Card radius 3.4mm, small cells 2.4mm, pills 20mm. Page padding `7mm 9mm 5mm`; block gap `2.2mm`.

## 3. Page background & decor
`.bc-page`: 210×297mm, `overflow:hidden`, four stacked backgrounds (3 radial glows + 170° linear gradient, same recipe as the Panchang page using the `--theme-glow-*` / `--theme-bg-*` tokens). Zodiac ring SVG (concentric circles + 12 spokes, stroke `--theme-gold` 0.4, opacity .45) top-right, 170mm, partly off-page, `pointer-events:none`. Dark theme only: ~90 tiny white star dots. Print theme: no ring, no stars, no gradients. Content wrapper `.content` is a flex column with `gap:2.2mm; height:100%; position:relative; z-index:2`.

## 4. Layout (top → bottom)

1. **Header**: left `பிறப்பு ஜாதகம்` (h1) + tiny letter-spaced subtitle `BIRTH CHART · ஜன்ம பத்ரிகா`; right `PNK ASTRO` (ASTRO in `--theme-accent`) + phone. (Bind brand/phone to app config.)
2. **Mantra line**: centered 7.4pt muted, wraps to ≤2 lines: `ஜனனி ஜன்ம சௌக்யானாம் … ஜன்ம பத்ரிகா !` (keep original text).
3. **Hero row** (`grid 1.25fr 2fr; gap 2.6mm`):
   - Name card (gold-tinted `--theme-hero`, gold border): name 19pt/800 + muted `(id)`; line `DD-Mon-YYYY · hh:mm:ss am/pm · Place`; two pills: gender, `வயது N`.
   - **Big-three** (3 equal cards, 2.2pt gold top border): `லக்னம்`, `ராசி`, `நட்சத்திரம்` — value 12.4pt/800 `--theme-gold-strong`.
4. **Details grid** (`grid 4 cols; gap 1.8mm`): cells = label (7pt muted) over value (8.8pt/800), 2px gold left border. Order & spans:
   - Row 1: வாரம் | திதி | யோகம் | கரணம்
   - Row 2: யோகி | குபேர புள்ளி | பஞ்ச பக்ஷி | வயதோட்ட லக்னம்
   - Row 3: உச்சம் | நீசம் | அஸ்தங்கம் | உங்கள் சந்திராஷ்டம ராசி
   - Row 4: அவயோகி | திதி சூன்யம் | முடக்கு (**span 2**)
   - Row 5: சூரிய உதயம் | சூரிய அஸ்தமனம் | அட்சரேகை/தீர்க்கரேகை | நேரம் மண்டலம்
   - Row 6: பிறப்பு தசா இருப்பு (**span 2**) | கணக்கீட்டு முறை (**span 2**)
   - Emphasised sign in திதி சூன்யம் (source shows `சிம்மம்*` in red bold): render as `.hl` → `--theme-bad`; print theme: underline instead of colour.
5. **Dasha journey** card (NEW; title `தசா பயணம்`; right-aligned outlined chip `தற்போதைய தசா புக்தி <b>சுக்->புத</b> · 18-04-2025 to 16-02-2028`):
   - Track is **position:absolute segments in %**, not flex (so the "today" marker is exact). `total = lastEnd − birthDate` (days); each segment `left=(start−birth)/total`, `width=(nextStart−start)/total` (last segment ends at last `end`).
   - Segment: 1px card border, a `::before` fill using `--c: var(--theme-planet-<key>)` at `opacity:.24`; label = planet abbr, 8pt/800. Current Mahadasha: `1.6px` `--theme-gold-strong` border, fill opacity .55, `z-index:1`.
   - **Today marker**: vertical 1.4px line + downward triangle + label `இன்று DD-MM-YYYY` in `--theme-bad`, left = `(today−birth)/total`. Use real `Date.now()`.
   - Year ticks under the track at each segment start (7pt muted) and the end year right-aligned.
   - Pure function `layoutDashaTrack(dashas, birthDate, today) → {segments:[{left,width,...}], nowLeft}`; unit-test it (Venus dasha must start at ≈ 34.9% in the sample and the today marker at ≈ 53.7% for 28-11-2026).
6. **Charts row** (`grid 1fr 1fr; gap 2.8mm`): two cards, each title (`ராசி`, `நவாம்சம்`) + 73mm-square inline **South-Indian chart SVG** (see §5).
7. **Tables row** (`grid 1.32fr .8fr .98fr; gap 2.6mm; flex:1; min-height:0`) — three cards (see §6).
8. **Footer** (6.8pt muted): left `நாடி சக்கரம் & Periyanayaki Astro Solutions`, right generation timestamp (`Saturday, 28 November 2026 at 11:39:15 am` format).

## 5. Chart SVG (`renderChart(chart, {title, sub})`)

`viewBox 0 0 384 384`, cell 96. Fixed sign layout (clockwise from top-left): Meena, Mesha, Rishabha, Mithuna (top, L→R); Karka, Simha (right, top→bottom); Kanya, Tula, Vrischika, Dhanu (bottom, R→L); Kumbha, Makara (left, bottom→top). Cell key `"row,col"`. Use CSS classes (not fill attributes) so themes switch:

`.c-outer .c-cell .c-lag .c-tri .c-mid .c-ring1 .c-ring2 .c-title .c-sub .pl .pl-<key>`.

- Centre 2×2 merged block: title (22px/800, `--theme-gold-strong`) + sub `D1`/`D9`; two concentric rings (outer dashed).
- Each planet is a centered stacked line `abbr-deg°` (D1) or `abbr` (D9), 14px/700, 16px line-height, colour `.pl-<key>`; vertically centre the stack in the cell (up to 5 lines fit).
- `தி.சு` entries use `.pl-ts`; `இந்` uses `.pl-in`.
- **Lagna cell**: `.c-lag` fill `--theme-chart-lagna` + top-left filled triangle `.c-tri` (24px). D1 lagna is in Vrischika cell `(3,1)`; D9 lagna cell is where `லக்` appears (sample `(1,3)`).
- **Use the same degree/minute formatting as the planet table.** In the sample app output the D1 lagna was printed `0°6'` while the table says longitude `210°56'` (= 0°56' in Vrischika) — fix the formatter so it prints `0°56'` (probable bug when degree is 0: minutes digits are dropped). Same bug previously seen on the Panchang chart for Rahu/Ketu.

## 6. Tables

Common: card padding `2mm 2.6mm`, title (8.6pt, `--theme-gold`), header 7pt `--theme-gold` with 1px bottom border, rows `nowrap`, 7.6pt, zebra via `--theme-row-alt`, row separators `rgba(120,110,160,.14)`; table `flex:1` to fill card height.

1. **`நட் சாரம்`** — cols `கிரகம் | நட் பாதம் | நட் அதிபதி | பாகை | கரணம்`; first col = 1.9mm dot (`--theme-planet-<key>`) + bold abbr. Keep source order: லக், சூரி, சந், செ, புத, குரு, சுக், சனி, ரா, கே, மா.
2. **`தசா அட்டவணை`** — cols `கிரகம் | ஆரம்பம் | முடிவு`; dot + lord. The **current** Mahadasha row: bold, `--theme-gold-strong`, 2px inset left bar. (Sample lists சனி…ரா only; do not invent a Jupiter row — render whatever the data contains.)
3. **`தசா/புக்தி அட்டவணை`** — cols `தசா/புக்தி | ஆரம்பம் | முடிவு`; current bhukti (`சுக்/புத`) highlighted the same way. Highlight by comparing `today` with start/end, not by hard-coding.

Dates are `DD-MM-YYYY`, never wrapped.

## 7. Print/PDF rules (all themes)
```css
@page{size:A4;margin:0} html,body{width:210mm;height:297mm}
body{-webkit-print-color-adjust:exact;print-color-adjust:exact}
```
Exactly one page; if content grows, shrink paddings/gaps first, never text below 6.8pt (7pt in print theme). `break-inside:avoid` on cards. No `backdrop-filter`.

## 8. `.theme-bc-print` (colour + greyscale + B/W safe)
Colour must never carry meaning alone; no grey fills under text (they halftone into dots on laser printers).
- Pure white page, no gradients/glows/shadows/ring/stars; cards `0.6pt solid #444`; details cells `0.6pt #444` + `2.2pt solid #000` left border.
- Muted text `#333`, min size 7pt.
- Pills solid black / white text. Current-dasha chip `1.4pt solid #000`.
- **Dasha track:** segments white with `0.8pt` black border and black labels; **current Mahadasha = solid black with white label**; today marker black (triangle + line + label). Remove the `::before` colour fill.
- **Tables:** all planet dots black; current rows bold + underlined + `2.4pt` black inset left bar; no zebra; separators `0.5pt #999`; header bottom `1pt solid #000`.
- **Charts:** all text black; strokes `#333`; lagna cell = **black corner triangle + 3-unit black stroke** (no tint); `தி.சு`, `இந்` stay as text.
- `திதி சூன்யம்` emphasis = underline (not red).

## 9. Acceptance checklist
- [ ] Switching only the theme class (`light` ↔ `dark` ↔ `print`) restyles everything; no hard-coded colours in component CSS.
- [ ] All Tamil labels/values identical to the source data; empty fields hidden.
- [ ] Renders as exactly one A4 page in Android WebView and in PDF export.
- [ ] Dasha timeline is data-driven; today marker position verified by a unit test; current dasha/bhukti highlighted automatically.
- [ ] Chart degrees equal table degrees (including 0° cases).
- [ ] Greyscale and 1-bit screenshots: current dasha, lagna cell, flagged sign and current table rows are still identifiable without colour.
- [ ] Body text contrast ≥ 4.5:1 in light/dark; Tamil renders with proper modern letterforms (Noto Sans Tamil).
- [ ] No network requests; fonts bundled.

## 10. Suggested implementation order for Copilot
1. Tokens + `.bc-page` background; 2. header/hero/details grid; 3. `layoutDashaTrack()` + unit tests; 4. `renderChart()`; 5. three tables; 6. print theme + `@page`; 7. screenshot-compare against the three reference PDFs and fix diffs.
