# Tech Spec: Birth Chart Screen — Grouped Sticky Tab Strip

| | |
|---|---|
| **Project** | pkastro_test (PHP/MySQL Vedic astrology platform) |
| **Screen** | Birth chart (`பிறப்பு விவரங்கள்` and related sections) |
| **Status** | Draft v1 |
| **Stack constraints** | Plain PHP, vanilla JS, vanilla CSS. No Composer, no npm runtime deps. Must run on Hostinger shared hosting and inside the Android WebView wrapper. |

---

## 1. Problem

The birth chart screen has 12 sub-sections, currently picked through a native `<select>` dropdown.

- Sections are hidden behind one tap, so users cannot see what exists.
- The native dropdown looks dated and clashes with the purple/gold theme.
- Showing everything on one page makes a very long scroll and a slow initial load.

## 2. Goals

1. Make all sections discoverable at a glance, with one-tap access.
2. Show one section at a time, so the screen stays short.
3. Feel native on mobile (swipe, smooth transitions, Back button works).
4. Reduce initial page weight by lazy-loading section content.
5. Keep the existing theme and the Tamil-first approach.

## 3. Non-Goals

- No changes to the bottom navigation (5 items stay as is).
- No changes to the calculation engines or section content.
- No new frameworks or build step.
- No redesign of the section content cards (separate task).

---

## 4. Information Architecture

12 sections grouped into 5 categories. Section IDs are used in URLs, API calls and DOM IDs.

| Group ID | Group label (Tamil) | Section ID | Section label (Tamil) |
|---|---|---|---|
| `basic` | அடிப்படை | `birth-details` | பிறப்பு விவரங்கள் |
| | | `birth-chart` | பிறப்பு ஜாதகம் |
| | | `planet-sara` | கிரக சாரம் |
| `panchang` | பஞ்சாங்கம் | `thithi-yogam` | திதி/யோகம் |
| | | `vainasikam` | வைநாசிகம் |
| `predict` | பலன் | `dasha-bhukti` | தசாபுக்தி |
| | | `gochara` | கோட்சாரம் |
| `charts` | சார்ட்கள் | `varga` | வர்க சக்ரம் |
| | | `ashtakavarga` | அஷ்டவர்கம் |
| | | `kp` | KP விவரம் |
| `notes` | குறிப்புகள் & பரிகாரம் | `notes` | குறிப்புகள் |
| | | `remedies` | பரிகாரங்கள் |

**Default section:** `birth-details`.

The grouping lives in one config array (PHP, server-side). The server renders the strip HTML and also exposes the config to JS as JSON. This keeps labels, order and icons in one place.

```php
// includes/birthchart_sections.php
return [
  ['id' => 'basic', 'label' => 'அடிப்படை', 'icon' => 'user', 'sections' => [
      ['id' => 'birth-details', 'label' => 'பிறப்பு விவரங்கள்'],
      ['id' => 'birth-chart',   'label' => 'பிறப்பு ஜாதகம்'],
      ['id' => 'planet-sara',   'label' => 'கிரக சாரம்'],
  ]],
  // ... remaining groups
];
```

---

## 5. UI Layout

```
┌──────────────────────────────────────────┐
│ Profile header (collapses on scroll)     │  sticky, z-index 30
├──────────────────────────────────────────┤
│ [அடிப்படை][பஞ்சாங்கம்][பலன்][சார்ட்கள்][குறிப்புகள்…] │  Level 1: group tabs
│ ● பிறப்பு விவரங்கள்  ○ ஜாதகம்  ○ கிரக சாரம் →     │  Level 2: sub-chips
├──────────────────────────────────────────┤
│                                          │
│   Section content (one section only)     │  scrolls
│                                          │
├──────────────────────────────────────────┤
│ Bottom nav (existing, 5 items)           │  fixed
└──────────────────────────────────────────┘
```

### 5.1 Components

| Component | Behavior |
|---|---|
| **Profile header** | Existing bar (name, DOB, time, place, edit, PDF). Full height at scroll top, collapses to a single compact line after ~40px scroll. |
| **Group tabs (Level 1)** | 5 tabs, horizontally scrollable if they overflow. Active tab has gold underline and gold text. Tapping a group activates its first section (or the last-visited section of that group). |
| **Sub-chips (Level 2)** | Pill chips for the sections in the active group. Horizontally scrollable with edge fade. Active chip is gold-filled. |
| **Content panel** | One `<section>` per section ID. Only the active panel is visible. |
| **Loading skeleton** | Shimmer placeholder shown while a section loads. |
| **Error state** | Message plus Retry button if the section fetch fails. |

Both strips sit in one sticky container (`.bc-nav`) directly below the profile header.

### 5.2 Visual Spec

Uses the existing platform palette.

| Token | Value | Use |
|---|---|---|
| `--bc-bg` | `#1a1040` | Strip background (dark indigo) |
| `--bc-gold` | `#FFD700` | Active tab/chip, underline |
| `--bc-chip-bg` | `rgba(255,255,255,0.08)` | Inactive chip |
| `--bc-chip-text` | `rgba(255,255,255,0.85)` | Inactive chip text |
| `--bc-active-text` | `#1a1040` | Text on gold active chip |

- Group tab height: 44px (touch target minimum).
- Chip height: 36px, horizontal padding 14px, border-radius 999px, gap 8px.
- Font: existing Tamil-capable font stack; chip font-size 14px, group tab 15px.
- Optional small icon (16px, inline SVG) before each group label.
- Right and left edge fade (24px linear-gradient mask) to hint at scrollability.
- Strip gets a subtle bottom shadow when the page is scrolled.

---

## 6. Behavior

### 6.1 State

Single source of truth in JS:

```js
const state = {
  group: 'basic',
  section: 'birth-details',
  loaded: {},          // sectionId -> true once rendered
  lastInGroup: {}      // groupId -> last visited sectionId
};
```

### 6.2 Navigation rules

1. Tap a **group tab**: switch to `lastInGroup[group]` or the group's first section.
2. Tap a **chip**: activate that section within the current group.
3. **Swipe left/right** on the content area: move to the next/previous section in the flattened order. Crossing a group boundary also switches the active group.
4. **Hash routing:** URL hash is `#<sectionId>`, for example `#dasha-bhukti`.
   - Activating a section sets `location.hash` using `history.pushState` (or `location.hash =`), so Back moves to the previous section.
   - On load and on `hashchange`, the section named in the hash is shown. If the hash is missing or unknown, show the default.
   - Keep to plain `#name` only. No query strings in the hash.
5. **Persistence:** store the last opened section in `sessionStorage` (per chart). Used only when there is no hash.

### 6.3 Auto-scroll active items into view

```js
function centerInto(el) {
  el.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
}
```

Call it for both the active group tab and the active chip on every change.

### 6.4 Swipe handling

- Listen to `touchstart` / `touchend` on the content container (passive listeners).
- Trigger when `|dx| > 60px` and `|dx| > 1.5 * |dy|` (horizontal intent only).
- Ignore swipes that start inside horizontally scrollable content (wide tables, chart canvases, the Varga/Ashtakavarga grids). Mark those with `data-no-swipe`.
- Respect Tamil/LTR layout: swipe left goes to the next section.

### 6.5 Header collapse

- A passive `scroll` listener toggles `.is-compact` on the profile header when `scrollTop > 40`, with hysteresis (expand again below 10) to prevent flicker.
- Use `requestAnimationFrame` throttling.
- In compact mode, show name and place/DOB on one line, and keep the PDF and edit buttons visible.

### 6.6 Lazy loading

- Only the default section is rendered with the page (server-side) so first paint is fast.
- Other sections are fetched on first activation, then cached in the DOM (`state.loaded[id] = true`).
- Prefetch the next section in the flattened order when the browser is idle (`requestIdleCallback`, fallback `setTimeout`), but skip on `navigator.connection.saveData`.
- Abort a pending fetch (`AbortController`) if the user switches away before it finishes, but still allow it to be retried.

---

## 7. API

New endpoint returning an HTML fragment for one section.

```
GET /api/birthchart_section.php?chart_id={id}&section={sectionId}&lang=ta
```

| Param | Notes |
|---|---|
| `chart_id` | Birth chart record ID (as already used on the screen). |
| `section` | One of the section IDs in §4. Validate against a whitelist. |
| `lang` | Language code, default `ta`. |

**Response (200):** HTML fragment, `Content-Type: text/html; charset=utf-8`.

**Errors:**

| Code | Meaning |
|---|---|
| 400 | Missing or unknown `section` |
| 401/403 | Not logged in, or chart does not belong to the user |
| 404 | Chart not found |
| 500 | Calculation or render failure (return a short Tamil error fragment) |

**Server rules:**

- Authorize the chart against the session user on every call.
- Whitelist `section` and map it to an existing render function or include file. Never build file paths from raw input.
- Use prepared statements (PDO/mysqli) for `chart_id`.
- Reuse the existing section renderers, so the output matches what the dropdown currently shows.
- Add `Cache-Control: private, max-age=300` where the section is deterministic for a given chart. Sections tied to the current date (**கோட்சாரம்**, current dasha highlight) must use `no-store`.

---

## 8. Markup Skeleton

```html
<div class="bc-nav" id="bcNav" role="navigation" aria-label="Birth chart sections">
  <div class="bc-groups" role="tablist" aria-label="Section groups">
    <button role="tab" id="grp-basic" aria-selected="true" data-group="basic">அடிப்படை</button>
    <!-- more groups -->
  </div>
  <div class="bc-chips" role="tablist" aria-label="Sections" data-for="basic">
    <button role="tab" id="tab-birth-details" aria-selected="true"
            aria-controls="panel-birth-details" data-section="birth-details">
      பிறப்பு விவரங்கள்
    </button>
    <!-- more chips for the active group -->
  </div>
</div>

<main id="bcContent">
  <section role="tabpanel" id="panel-birth-details"
           aria-labelledby="tab-birth-details" data-section="birth-details">
    <!-- server-rendered default section -->
  </section>
  <section role="tabpanel" id="panel-dasha-bhukti" hidden data-section="dasha-bhukti"></section>
  <!-- one empty panel per section -->
</main>
```

Chips are re-rendered (or shown/hidden) when the active group changes. All 12 panels exist in the DOM, empty and hidden until loaded.

---

## 9. CSS Notes

```css
.bc-nav {
  position: sticky;
  top: var(--header-h, 56px);   /* updated by JS when header collapses */
  z-index: 20;
  background: var(--bc-bg);
}
.bc-groups, .bc-chips {
  display: flex;
  overflow-x: auto;
  scroll-snap-type: x proximity;
  scrollbar-width: none;
  -webkit-overflow-scrolling: touch;
}
.bc-groups::-webkit-scrollbar,
.bc-chips::-webkit-scrollbar { display: none; }
.bc-chips {
  gap: 8px;
  padding: 8px 12px;
  -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 16px, #000 calc(100% - 24px), transparent);
          mask-image: linear-gradient(90deg, transparent 0, #000 16px, #000 calc(100% - 24px), transparent);
}
.bc-chips button[aria-selected="true"] {
  background: var(--bc-gold);
  color: var(--bc-active-text);
}
[role="tabpanel"][hidden] { display: none; }
.bc-skeleton { /* shimmer animation */ }

@media (prefers-reduced-motion: reduce) {
  * { scroll-behavior: auto !important; transition: none !important; animation: none !important; }
}
```

Use `100dvh`-safe layouts and account for the bottom nav height (padding-bottom on the content panel) so the last card is never hidden.

---

## 10. Android WebView Considerations

- **Back button:** because sections use hash history, Android Back first walks back through sections, then leaves the screen. Confirm the wrapper calls `webView.canGoBack()` before closing the activity.
- **Touch conflicts:** make sure the WebView's parent does not intercept horizontal gestures (e.g. a `SwipeRefreshLayout`). Test swipe on a real device.
- **No hover states:** all feedback must use `:active` and `:focus-visible`.
- **Scrollbar hiding:** `scrollbar-width: none` is not supported on older WebViews, so keep the `::-webkit-scrollbar` rule too.
- **`scrollIntoView` options:** the smooth/inline options need a recent Chromium WebView. Provide a fallback that sets `scrollLeft` manually.
- **Safe areas:** respect `env(safe-area-inset-bottom)` for gesture-nav phones.

---

## 11. Accessibility

- ARIA tabs pattern: `role="tablist"`, `role="tab"`, `role="tabpanel"`, with `aria-selected`, `aria-controls`, `aria-labelledby`.
- Roving `tabindex`: the active tab is `0`, the others `-1`. Left/Right arrows move focus, Home/End jump to first/last, Enter/Space activates.
- Move focus to the panel heading (or the panel with `tabindex="-1"`) after load only for keyboard users, not on swipe.
- Contrast: gold on indigo and indigo on gold both pass AA at the sizes above. Verify the inactive chip text.
- Touch targets are at least 44×44px for group tabs and 36px high chips with 8px spacing.
- Announce loading and errors with `aria-live="polite"` on the content container.

---

## 12. Performance Budget

| Metric | Target |
|---|---|
| Initial birth chart HTML | Default section only (reduces current payload substantially) |
| Section fetch (cached DB, typical) | < 300 ms server time |
| JS added | < 6 KB minified, no libraries |
| CSS added | < 3 KB minified |
| Layout shift on tab switch | None (skeleton matches the card's min-height) |

Notes for shared hosting:

- Enable gzip/brotli on the fragment endpoint (the Hostinger default is usually fine).
- Avoid recomputing the chart on every section call. Persist the computed chart (or planet positions) per `chart_id` and reuse it across section requests. Cache in the DB or as a session-scoped value.

---

## 13. Edge Cases

| Case | Handling |
|---|---|
| Unknown or stale hash | Fall back to the default section |
| Offline / network failure | Error state with Retry; already loaded sections keep working |
| Section calculation fails | Show a Tamil error fragment; other sections are unaffected |
| User switches fast | Abort the older request; ignore late responses (check `state.section`) |
| Very small screens (<340px) | Chips keep their size and scroll; group tabs may scroll |
| Language switch | Reload the strip labels and clear the section cache |
| Chart edited (the edit icon in the header) | Clear `state.loaded` and the session cache, then reload the active section |
| PDF button | Unchanged; must include all sections regardless of which are loaded |

---

## 14. Implementation Plan

| Step | Task | Output |
|---|---|---|
| 1 | Add the section config file and whitelist | `includes/birthchart_sections.php` |
| 2 | Add the fragment endpoint reusing existing renderers | `api/birthchart_section.php` |
| 3 | Refactor the birth chart page: render the strip + default panel, empty panels for the rest | page PHP |
| 4 | Add the CSS (strip, chips, skeleton, header-compact) | `css/birthchart_nav.css` |
| 5 | Add the JS (state, hash routing, lazy load, swipe, header collapse, a11y keys) | `js/birthchart_nav.js` |
| 6 | Remove the old dropdown and its handler | cleanup |
| 7 | Test on Chrome mobile emulation, then the real Android WebView build | test report |

Rough effort: 1.5–2 days including WebView testing.

---

## 15. Test Checklist

**Functional**
- [ ] All 12 sections load, in both direct tap and swipe navigation
- [ ] Group tab selection restores the last visited section of that group
- [ ] Deep link `#gochara` opens the correct section and group
- [ ] Back/Forward move between sections; Back from the first section leaves the screen
- [ ] Re-opening a loaded section does not refetch
- [ ] Date-dependent sections (கோட்சாரம், தசாபுக்தி) are fresh on reload
- [ ] PDF export still includes everything

**UI**
- [ ] Active group and chip auto-scroll into view
- [ ] Edge fade shows on scrollable strips
- [ ] Header collapses and expands without flicker
- [ ] No horizontal page scroll; the last card is not hidden by the bottom nav

**Device**
- [ ] Android WebView (low-end and recent device)
- [ ] Chrome Android, Safari iOS (for web users)
- [ ] Small (320px) and large phone widths
- [ ] Swipe does not break horizontal scrolling inside wide tables/charts

**Accessibility**
- [ ] Keyboard navigation (arrows, Home/End)
- [ ] Screen reader announces the tab selection and loading
- [ ] Reduced motion setting respected

---

## 16. Open Questions

1. Should the user's last section persist across visits (`localStorage`) or only within the session?
2. Should **குறிப்புகள்** and **பரிகாரங்கள்** stay as two chips, or merge into one section?
3. Should a section badge show for date-sensitive items (e.g. a dot on கோட்சாரம் when it has fresh data)?
4. Is any section too heavy to render within the shared-hosting time limits on the first request (candidates: வர்க சக்ரம், அஷ்டவர்கம்)?
