# App-Wide UI Refinement Spec (Generic, All Screens)

**Scope:** layout, spacing, typography, sizing, states and behaviour for every screen.
**Out of scope:** theme and colours. No new colours. All colours come from the existing `--theme-*` tokens and existing chart/menu/button vars. Existing theme classes (e.g. `.theme-rose-gold`), light/dark and print-safe themes must keep working unchanged.

Target: Android WebView, 360–412px width. Test at 360px.

---

## 0. Rules for the code assistant

1. Zero new hex/rgb/hsl values (only a neutral black `rgba` for shadows is allowed).
2. Do not rename existing classes or tokens. Add modifier classes (`.is-active`, `.is-compact`).
3. Build shared components once (section 4) and reuse them on every screen. Do not restyle screen by screen.
4. Migrate screen by screen (section 12), not all at once.
5. Tamil text: `line-height ≥ 1.5`, no `letter-spacing`, weight 500+ on dark backgrounds, nothing under 11px.
6. Every interactive element: min 44×44px hit area, `aria-label` if icon-only, visible `:focus-visible`.

---

## 1. Colour alias layer (the only colour step; do once)

Map UI roles to tokens that already exist. Fill the right side with your real token names. All new CSS uses only `--ui-*`.

```css
:root {
  --ui-bg-app:          var(--theme-/* app background */);
  --ui-bg-panel:        var(--theme-/* dark panel / header */);
  --ui-bg-card:         var(--theme-/* content card */);
  --ui-bg-card-alt:     var(--theme-/* subtle row/stripe on card */);
  --ui-text-on-dark:    var(--theme-/* text on panels */);
  --ui-text-muted-dark: var(--theme-/* secondary text on panels */);
  --ui-text-on-card:    var(--theme-/* body text on card */);
  --ui-text-muted-card: var(--theme-/* secondary text on card */);
  --ui-accent:          var(--theme-/* main accent (selected state) */);
  --ui-on-accent:       var(--theme-/* text on accent */);
  --ui-border:          var(--theme-/* panel/chip border */);
  --ui-border-card:     var(--theme-/* card/table line */);
  --ui-status-good:     var(--theme-/* positive/auspicious, reuse existing */);
  --ui-status-warn:     var(--theme-/* caution, reuse existing */);
  --ui-status-bad:      var(--theme-/* negative/retrograde, reuse existing */);
  --ui-highlight:       var(--theme-/* existing highlight (e.g. lagna cell) */);
  /* gradient / glass screens (section 14) */
  --ui-bg-glass:        var(--theme-/* existing translucent dark panel used over the gradient */);
  --ui-bg-glass-strong: var(--theme-/* same panel, more opaque (nav, sheets, text-over-image strips) */);
  --ui-border-glass:    var(--theme-/* existing hairline border on glass panels */);
}
```

No matching token for a role? Reuse the closest existing one. Do not invent a colour.
Print-safe themes: the aliases must still resolve under the greyscale and B&W themes; never rely on colour alone (see section 9).

---

## 2. Non-colour design tokens (new)

```css
:root {
  /* spacing (4px grid) */
  --sp-1:4px; --sp-2:8px; --sp-3:12px; --sp-4:16px; --sp-5:20px; --sp-6:24px;
  /* radius */
  --radius-chip:999px; --radius-card:18px; --radius-ctl:12px; --radius-sm:8px;
  /* sizing */
  --touch-min:44px; --chip-h:36px; --nav-h:64px; --header-h:56px;
  /* type scale */
  --fs-xs:11px; --fs-sm:12px; --fs-md:14px; --fs-lg:16px;
  --fs-h2:18px; --fs-title:22px;
  --lh-tamil:1.55; --lh-tight:1.35;
  /* motion */
  --dur:150ms; --ease:ease-out;
  /* elevation (neutral) */
  --shadow-card:0 -2px 18px rgba(0,0,0,.25);
  --shadow-sheet:0 -6px 24px rgba(0,0,0,.35);
}
@media (prefers-reduced-motion: reduce){ :root{ --dur:0ms; } }
```

---

## 3. Screen shell (every screen uses this)

```
[ App header ]            sticky, --header-h
[ Level-1 tabs ]          optional, sticky under header
[ Level-2 chips ]         optional
[ Content card(s) ]       scrolls, radius-top --radius-card
[ Bottom nav ]            fixed, --nav-h + safe area
```

- The app background (including any gradient) is set ONCE on the body/app root with `--ui-bg-app` (or the existing gradient rule). Components never set their own background gradient. See section 14 for gradient screens.
- Content area scrolls; header, tabs and bottom nav do not.
- Bottom padding of the scroll area = `var(--nav-h) + env(safe-area-inset-bottom) + var(--sp-4)` so nothing hides behind the nav.
- Horizontal page padding: `var(--sp-3)` (12px) everywhere. No screen-specific paddings.
- Never allow horizontal page scroll. Wide content (tables, charts) scrolls inside its own `overflow-x:auto` box or scales to fit.
- Optional collapse-on-scroll: hide profile line and settings row when scrolling down; show on scroll up. Tabs stay sticky.

---

## 4. Shared components

### 4.1 App header
- Left: logo/avatar + app name (+ PRO badge). Right: settings icon button, language toggle.
- Height `--header-h`. Icon buttons 44px. Language toggle: 32px visual, 44px hit area.
- Remove debug/test strings (e.g. "TEST Desktop") from production builds.
- Profile/context strip (when a person is selected): ONE line `Name · DOB · Place`, ellipsis on overflow, edit icon button 44px at the right.

### 4.2 Level-1 tabs (main sections)
- Text-only, 3px bottom border on the active tab (`--ui-accent`), gap `--sp-5`.
- `overflow-x:auto; scrollbar-width:none; white-space:nowrap`.
- Right-edge fade (44px gradient from transparent to `--ui-bg-panel`) + chevron when more content is scrollable; hide at the end of scroll (`scrollLeft + clientWidth >= scrollWidth - 2`).
- On select: `scrollIntoView({inline:'center', behavior:'smooth'})`.

### 4.3 Level-2 chips (sub sections / filters)
- Pill, `min-height:var(--chip-h)`, padding `0 14px`, 1px `--ui-border`.
- Active: `--ui-accent` background, `--ui-on-accent` text, weight 700.
- Same fade and auto-scroll as 4.2.
- Rule: one selected style per level; do not use the filled-accent style for level-1 tabs.

### 4.4 Content card
- Background `--ui-bg-card`, radius `--radius-card`, padding `--sp-3`, shadow `--shadow-card`.
- Heading `h1` `--fs-title`, optional one-line subtitle `--fs-sm` in `--ui-text-muted-card`.
- Stacked cards: gap `--sp-3`. Inner section heading `--fs-h2`.

### 4.5 Buttons
| Type | Spec |
|---|---|
| Primary | `--ui-accent` bg, `--ui-on-accent` text, min-height 44, radius `--radius-ctl`, weight 700 |
| Secondary | transparent bg, 1px `--ui-border`, text `--ui-text-on-card` or `--ui-text-on-dark` |
| Icon button | 44×44, `aria-label` required |
| Destructive | reuse `--ui-status-bad` border/text only |
- States: pressed `transform:scale(.97)`; disabled `opacity:.5` + `pointer-events:none`; focus `outline:2px solid var(--ui-accent); outline-offset:2px`.
- Max one primary button per view section.

### 4.6 Stepper / date-time control
`[ − ] [ label + value ] [ + ] [ edit ]`, each 44px. Long-press repeats (400ms delay, 100ms interval). Tap value opens the picker. Edit icon must differ from the profile edit icon. Any slider sits below the row, full width, 28px thumb with a 44px hit area.

### 4.7 List row
- Min-height 56px, padding `--sp-3`, leading icon 24px, title `--fs-md` 600, subtitle `--fs-sm` muted, trailing chevron/value.
- Divider: 1px `--ui-border-card`. Stripe optional with `--ui-bg-card-alt`.
- Whole row is the tap target.

### 4.8 Key-value rows (details, panchang, profile data)
- Two-column grid `grid-template-columns: minmax(96px,38%) 1fr`; label `--fs-sm` muted, value `--fs-md` 600.
- Long Tamil values wrap, never truncate.

### 4.9 Data table
- Wrapper `overflow-x:auto`; first column sticky if > 3 columns.
- Header cell `--fs-sm` weight 700; body `--fs-md`; row min-height 44; borders `--ui-border-card`.
- Numbers right-aligned, labels left-aligned. Zebra via `--ui-bg-card-alt`.

### 4.10 Chart / grid
- Responsive: `width:100%`, no clipping, fits 360px.
- In-cell text: name `--fs-sm` 700, secondary values `--fs-xs` 500 muted. Never below 11px.
- Status by dot/icon + legend, not by mixed background highlights. Highlight cell (e.g. lagna) uses `--ui-highlight` plus a text label.
- Extra detail (tags, sub-info) opens in a bottom sheet on tap; not crammed inside cells.

### 4.11 Bottom sheet / dialog
- Radius top `--radius-card`, shadow `--shadow-sheet`, drag handle 36×4, max-height 85vh, scrollable body.
- Close by: handle swipe, close button (44px), scrim tap. Trap focus; return focus on close.
- Confirm dialogs: title, one line body, secondary + primary buttons.

### 4.12 Bottom navigation
- 5 items max. Item `min-width:64px; min-height:48px`, icon 22px, label `--fs-xs`, one line (ellipsis).
- Short labels; full text in `aria-label`. Active: accent icon + label, weight 700, 28×3px indicator above, filled icon if available.
- FAB-style centre/end item allowed, label max one short word (e.g. "PDF").
- `padding-bottom:max(14px, env(safe-area-inset-bottom))`.

### 4.13 Form fields
- Label above field `--fs-sm`; field min-height 44, radius `--radius-ctl`, 1px `--ui-border-card`; focus ring as 4.5.
- Helper/error text `--fs-xs` under the field; error uses `--ui-status-bad` plus an icon (never colour alone).
- Use proper `type`/`inputmode`; `autocomplete` where relevant.

### 4.14 Empty / loading / error states
- Loading: skeleton blocks (shape only, neutral token fill), never a blank screen.
- Empty: icon + one-line message + one primary action.
- Error: message + Retry button. Offline: inline banner at the top of the content card.

---

## 5. Typography rules

- Keep the current font stack.
- Scale: body `--fs-md`, secondary `--fs-sm`, captions `--fs-xs` (absolute minimum).
- Headings: screen title `--fs-title`/700, section `--fs-h2`/600.
- Tamil: `line-height:var(--lh-tamil)`; English-only labels may use `--lh-tight`.
- Numerals: use `font-variant-numeric: tabular-nums` for dates, degrees and tables.
- No all-caps or letter-spacing on Tamil.

## 6. Spacing and layout

- Use only the 4px scale tokens. No ad-hoc paddings or margins.
- Vertical rhythm: section gap `--sp-4`, card inner gap `--sp-3`, label-to-value gap `--sp-1`.
- Max content width on tablets: 640px, centred.
- Landscape: header and nav stay; content scrolls; chart keeps aspect ratio.

## 7. Motion

- `transition` limited to `background-color, color, border-color, transform, opacity` at `--dur var(--ease)`.
- Sheet open/close 200ms slide. Tab change: no content animation (instant).
- All motion off under `prefers-reduced-motion`.

## 8. Theming compatibility

- All themes (including light, dark, print-safe colour/greyscale/B&W) must render without layout change.
- No component may hard-code a colour; QA by switching every theme on each migrated screen.
- Print views: hide nav, tabs, buttons; remove shadows; keep borders from `--ui-border-card`.

## 9. Accessibility

- Contrast: existing token pairs at 4.5:1 (small) and 3:1 (large). A failing pair is REPORTED to the owner, not fixed by changing colour.
- Colour is never the only signal: pair status colours with a dot/icon/text label (required for greyscale and B&W print).
- Touch targets ≥ 44×44. Visible focus. Icon-only buttons have `aria-label`. Language attribute `lang="ta"` on Tamil blocks.
- Support system font scaling up to 130% without clipping (use `min-height`, not fixed `height`, for text containers).

## 10. Performance (WebView)

- No layout shift on tab change; reserve heights for charts and images.
- Lazy-render off-screen tabs; render the active tab only.
- Use CSS transforms for animation; avoid animating `height`/`top`.
- Images: explicit width/height, `loading="lazy"`.

## 11. Per-screen checklist (copy for each screen)

- [ ] Uses the shared shell (header, tabs/chips if needed, card, bottom nav)
- [ ] No new colours; works in all themes incl. print-safe
- [ ] Side padding = `--sp-3`; only scale spacing tokens
- [ ] All text ≥ 11px; Tamil line-height ≥ 1.5
- [ ] Tabs/chips: fade hint, auto-scroll, single active style per level
- [ ] All tap targets ≥ 44px; icon buttons labelled
- [ ] Tables/charts fit 360px or scroll inside their own box
- [ ] Status shown by dot/icon + legend (not colour only)
- [ ] Empty, loading and error states present
- [ ] Content not hidden behind bottom nav; safe-area respected
- [ ] No horizontal page scroll at 360px
- [ ] Contrast issues reported (not fixed with new colours)
- [ ] Gradient screens: text checked against the lightest gradient area behind each panel (section 14)
- [ ] Last card scrolls fully clear of the bottom nav

## 12. Rollout plan

1. **Foundation PR:** add section 1 aliases, section 2 tokens, base resets. No visual change yet.
2. **Shell PR:** header, tabs, chips, card, bottom nav as shared components.
3. **Pilot screen:** Birth chart (Janma Jathagam). Verify in every theme, then freeze components.
4. **Home screen** right after the pilot (it validates the glass surfaces in section 14), then **rollout in this order:** Panchang → Basic details → Predictions/Palan → Planet strength/Saram → Saved charts → New chart form → Remedies → Settings → PDF/export views.
5. **Cleanup:** delete old per-screen CSS once a screen is migrated; no duplicate styles.
6. **QA gate per screen:** section 11 checklist + screenshots at 360px in each theme.

## 13. Instructions to paste into the code assistant

> Apply `app-wide-ui-refinement-spec.md` to the screen named below. Do not change any colour or theme token. Use only the `--ui-*` aliases and the spacing/type tokens from the spec. Reuse the shared components; do not create screen-specific styles. Return a diff plus a completed section 11 checklist. Report (do not fix) any contrast failures.

---

## 14. Gradient background and glass surfaces (Home screen and any gradient screen)

The gradient is the app background and is NOT changed by this spec. Panels float on top of it.

### 14.1 Rules
1. Gradient lives only on the app root (`--ui-bg-app` / your existing gradient rule). No component sets its own gradient or full-bleed colour.
2. Panels over the gradient use `--ui-bg-glass` (cards, banners, chips) or `--ui-bg-glass-strong` (bottom nav, sheets, text-over-image strips), with `1px solid var(--ui-border-glass)` and `--radius-card`.
3. Use the existing token's alpha. Do not add `backdrop-filter: blur` unless it already exists in your CSS (performance on older WebViews). If it exists, keep it identical.
4. Panels must be mostly opaque so text contrast does not depend on the gradient position: target an effective background that gives 4.5:1 for body text against the LIGHTEST point of the gradient behind the panel. If a pair fails, report it; do not change colours.
5. Fix `background-attachment`: keep the gradient fixed or sized to the viewport so it does not stretch or reset when the content scrolls (`min-height:100dvh` on the root, gradient on the root, not on the scrolling child).
6. Secondary text on glass (labels like திதி / நட்சத்திரம்) uses `--ui-text-muted-dark`, minimum `--fs-sm` (12px), weight 500+.

### 14.2 Home screen structure (top to bottom)
```
[ App header ]                      sticky
[ Today card ]                      date, weekday, sunrise/sunset, location pill
[ Panchang strip ]                  inside Today card, 2x2 key-value grid
[ Inauspicious-time row ]           inside Today card, expandable
[ Personal insight banner ]         single tappable row (nakshatra → tarabalam / chandrashtama)
[ Quick-access chips ]              horizontal scroll with fade hint
[ Feature cards ]                   image cards, 2-column grid
[ Bottom nav ]                      fixed, strong glass
```
Scroll padding-bottom: `calc(var(--nav-h) + env(safe-area-inset-bottom) + var(--sp-4))` so the last row of cards is fully visible above the nav.

### 14.3 Header
- App name gets `flex:1; min-width:0` with ellipsis; settings button and language toggle are fixed width. Never truncate the first word; if the full name does not fit, show a shorter label via a short-name string, full name in `aria-label`.
- Remove debug text (e.g. "TEST Desktop") in production.

### 14.4 Today card
- Big date numeral: `font-variant-numeric: tabular-nums`, size set by token, not by viewport units.
- Weekday `--fs-title`, sub-line (paksha, month, day) `--fs-md` muted.
- Sunrise / sunset rows: icon 20px + label + time (`tabular-nums`), each row min-height 36px.
- Location pill: min-height 36px, 44px hit area, `--ui-border-glass`.

### 14.4a Panchang strip (திதி / நட்சத்திரம் / யோகம் / கரணம்)
- Replace the 4 narrow columns with a **2×2 grid** of key-value cells: `grid-template-columns: 1fr 1fr; gap: var(--sp-2)`.
- Label `--fs-xs`/`--fs-sm` muted, value `--fs-md` 600, `line-height: var(--lh-tamil)`.
- Values wrap on word boundaries. Never break a Tamil word mid-word: use `word-break: normal; overflow-wrap: break-word; hyphens: manual`. Only if a single word is still wider than the cell, fall back to `overflow-wrap: anywhere`.
- Allow the cell to grow in height; never fixed heights.

### 14.4b Inauspicious-time row
- One row: heading, one-line status, chevron. Tap expands (accordion) to show the detail; the chevron rotates 180° (`--dur`). Chevron button 44px.

### 14.5 Personal insight banner
- One row: leading icon tile (44px), two text lines (caption `--fs-sm` muted, title `--fs-md` 600), trailing chevron. Entire banner is one tap target, min-height 64px.

### 14.6 Quick-access chips
- Same spec as 4.3, single row, `overflow-x:auto`, fade hint on the right, auto-scroll active into view.
- Star/favourite buttons: visible size can stay small but hit area is 44×44. Filled state uses an existing accent token plus a filled icon (not colour alone).

### 14.7 Feature (image) cards
- 2-column grid, `gap: var(--sp-3)`, equal heights (`grid-auto-rows: 1fr`), image area `aspect-ratio: 4/3`, `object-fit: cover`, explicit width/height and `loading="lazy"`.
- Title sits in its own strip below the image using `--ui-bg-glass-strong`. Text never sits directly on the photo.
- If an overlay badge/star sits on the photo, give it `--ui-bg-glass-strong` and a 44px hit area.
- Card min-height reserved to avoid layout shift while images load.

### 14.8 Bottom nav on a gradient
- Fixed, `--ui-bg-glass-strong`, top border `--ui-border-glass`, radius on top corners only if floating; if floating, inset `--sp-3` from sides and add the safe-area offset to `bottom`.
- Because it can overlap content, always apply the scroll padding in 14.2. Do not rely on the nav being transparent.
- Active item as in 4.12.

### 14.9 Print-safe and theme checks for gradient screens
- Print/greyscale/B&W themes may remove the gradient: layouts must not depend on it (no text that is only readable on the gradient).
- Test each theme at the top, middle and bottom scroll positions of the home screen.

### 14.10 Home-screen acceptance checklist
- [ ] Gradient unchanged and set only on the app root
- [ ] No new colours; all panels use `--ui-bg-glass*` aliases
- [ ] Header title not truncated at 360px
- [ ] Panchang values never break mid-word
- [ ] Chip row shows fade hint; star buttons have 44px hit area
- [ ] Image cards have text in a strip, not on the photo
- [ ] Last card fully visible above bottom nav at 360px
- [ ] Contrast checked against the lightest gradient area behind each panel
- [ ] All themes checked at top, middle and bottom of scroll
