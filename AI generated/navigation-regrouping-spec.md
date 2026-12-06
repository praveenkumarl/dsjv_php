# Navigation Regrouping Spec (Tabs and Sub-tabs, English + Tamil)

**Scope:** information architecture, labels (EN/TA), content mapping, behaviour. Companion to `app-wide-ui-refinement-spec.md` (visual rules, tab/chip components in sections 4.2 and 4.3).
**Out of scope:** colours and themes. Use existing `--theme-*` tokens only.

## 0. Goals
1. Group by user job: Summary → Charts → Planets → Dasha → Transit → Remedies.
2. One home for each piece of content (no duplicates across tabs).
3. Everyday items first; technical items (Nadi, KP, Vainasikam, Planet Panchang) last in each tab.
4. Short labels (1–2 words) so the tab row fits 360px with minimal scrolling.
5. Every label available in English and Tamil, stored as i18n keys, not hard-coded.

## 1. Structure

### Level 1: main tabs
| Order | Key | English | தமிழ் |
|---|---|---|---|
| 1 | `tab.summary` | Summary | சுருக்கம் |
| 2 | `tab.charts` | Charts | கட்டங்கள் |
| 3 | `tab.planets` | Planets | கிரகங்கள் |
| 4 | `tab.dasha` | Dasha | தசா புக்தி |
| 5 | `tab.transit` | Transit | கோட்சாரம் |
| 6 | `tab.remedies` | Remedies | பரிகாரம் |

Default tab on opening a chart: `charts` (Rasi Chart). Configurable via one constant `DEFAULT_TAB`.

### Level 2: sub-tabs (chips)

**1. Summary · சுருக்கம்**
| Key | English | தமிழ் | Contains |
|---|---|---|---|
| `sub.summary.birth` | Birth Details | பிறப்பு விவரங்கள் | Name, gender, birth date, time, age, place, coordinates, calculation method, wallpaper, sunrise/sunset, lagna, rasi |
| `sub.summary.panchang` | Panchang at Birth | பிறந்த நாள் பஞ்சாங்கம் | Weekday, thithi, nakshatra and pada, star syllables, yogam, karanam |
| `sub.summary.special` | Special Points | சிறப்பு அம்சங்கள் | Yogi/Avayogi, Pancha Pakshi, Kubera, destiny, fortune, suga points |
| `sub.summary.dosha` | Doshas & Alerts | தோஷம் & எச்சரிக்கை | Thithi soonyam, mudakku, asthangam, Chandrashtama rasi, misfortune points |

**2. Charts · கட்டங்கள்**
| Key | English | தமிழ் | Contains |
|---|---|---|---|
| `sub.charts.rasi` | Rasi Chart | ராசி கட்டம் | Birth chart (default view) |
| `sub.charts.navamsa` | Navamsa | நவாம்சம் | D9 |
| `sub.charts.bhava` | Bhava | பாவ கட்டம் | Bhava chart |
| `sub.charts.varga` | Other Charts | மற்ற வர்க்கங்கள் | D2, D3, D4, D5, D6, D7, D8, D10, D11, D12, D16, D20, D24, D27, D30, D40, D45, D60 |
| `sub.charts.ashtaka` | Ashtakavarga | அஷ்டவர்க்கம் | Bhinna (Sun, Moon, Mars, Mercury, Jupiter, Venus, Saturn, Lagna) and Sarvashtakavarga |
| `sub.charts.nadi` | Nadi | நாடி | Bhrigu Nandi Nadi combinations |

**3. Planets · கிரகங்கள்**
| Key | English | தமிழ் | Contains |
|---|---|---|---|
| `sub.planets.positions` | Planet Positions | கிரக நிலை | Degree, rasi, nakshatra and pada, exalted/debilitated status |
| `sub.planets.stars` | Star Details | நட்சத்திர சாரம் | Tara and Sookshma Tara per planet |
| `sub.planets.panchang` | Planet Panchang | கிரக பஞ்சாங்கம் | Per-planet thithi lord, yogam lord, karana lord |
| `sub.planets.vainasikam` | Vainasikam | வைநாசிகம் | Vainasika star, nivarthi star, Abhijit |
| `sub.planets.kp` | KP | கே.பி. | Planet, degree, star/pada, SL, SSL |

**4. Dasha · தசா புக்தி**
| Key | English | தமிழ் | Contains |
|---|---|---|---|
| `sub.dasha.current` | Current Period | நடப்பு தசா | Current Dasha/Bhukti, their influences, Dasha balance at birth |
| `sub.dasha.all` | All Periods | அனைத்து தசா | Dasha list with dates; tap a Dasha to show its Bhukti periods |

**5. Transit · கோட்சாரம்**
| Key | English | தமிழ் | Contains |
|---|---|---|---|
| `sub.transit.chart` | Transit Chart | கோட்சார கட்டம் | Transit chart + date/time controls (stepper) |
| `sub.transit.positions` | Transit Positions | கோட்சார நிலை | Planet, nakshatra, nakshatra lord table |

**6. Remedies · பரிகாரம்**
| Key | English | தமிழ் | Contains |
|---|---|---|---|
| `sub.remedies.list` | Remedies | பரிகாரங்கள் | Remedies per thithi, nakshatra, karana, yogi, avayogi, mudakku, Kubera, rasi, destiny, fortune, misfortune, suga |
| `sub.remedies.notes` | My Notes | என் குறிப்புகள் | Editable saved notes |

## 2. Old → new mapping (migration)

| Old location | New location |
|---|---|
| Basic > Birth Details | Summary (split: Birth Details, Panchang at Birth, Special Points, Doshas & Alerts) |
| Basic > Birth Details: Dasa balance, current Dasa/Bhukti, influences | Dasha > Current Period |
| Basic > Birth Details: remedy-related points | Issue stays in Summary; remedy text lives in Remedies |
| Basic > Birth Horoscope: birth chart | Charts > Rasi Chart |
| Basic > Birth Horoscope: Navamsa, Bhava | Charts > Navamsa, Charts > Bhava |
| Basic > Birth Horoscope: Bhrigu Nandi Nadi | Charts > Nadi |
| Basic > Birth Horoscope: transit chart and date controls | Transit > Transit Chart |
| Basic > Stellar Positions | Planets > Planet Positions + Planets > Star Details |
| Panchang > Thithi/Yogam | Planets > Planet Panchang |
| Panchang > Vainasikam | Planets > Vainasikam |
| Predictions > Dasa/Bukthi | Dasha > All Periods |
| Predictions > Transit | Transit > Transit Positions |
| Charts > Varga Chart | Charts > Other Charts |
| Charts > Ashtakavarga | Charts > Ashtakavarga |
| Charts > KP Details | Planets > KP |
| Notes & Remedies > Notes | Remedies > My Notes |
| Notes & Remedies > Remedies | Remedies > Remedies |

## 3. Single-home rules (no duplicated content)
1. **Dasha:** full data only in the Dasha tab. Summary may show one read-only chip, "Current: {Dasha}–{Bhukti}", that navigates to `dasha.current`.
2. **Transit:** the transit date control exists only in Transit > Transit Chart. The Rasi Chart may offer a "Show transit" toggle that navigates to the Transit tab; it must not carry its own date control.
3. **Remedies:** other tabs show the issue (e.g. Mudakku) and a "See remedy →" link (`nav.toRemedy(<issueKey>)`) that opens Remedies scrolled to that item.
4. **Panchang** is no longer a top-level tab. Birth values live in Summary; per-planet tables live in Planets.

## 4. Behaviour
- **Deep links:** every sub-tab has a route `#/<tab>/<sub>` (e.g. `#/charts/navamsa`). Cross-links in section 3 use these routes. Keep the back button working: each sub-tab change pushes history state; tab change restores the last sub-tab used in that tab.
- **Persistence:** remember the last tab and sub-tab per profile for the session (in-memory); on app restart open `DEFAULT_TAB`.
- **Order inside each tab:** common items first, technical last (as listed above). Do not reorder per user.
- **Scrolling:** tabs and chips follow `app-wide-ui-refinement-spec.md` 4.2/4.3 (fade hint, auto-scroll active into view, single active style per level).
- **Empty sub-tab:** if a sub-tab has no data for this chart (e.g. an unsupported varga), show the empty state with a reason; never hide a sub-tab dynamically (keeps positions stable).
- **Pro gating:** if any sub-tab is PRO-only, show a small lock icon plus the text "PRO" in the chip; tapping opens the upgrade sheet. Do not remove it from the row.

## 5. Labels and i18n
- All labels via keys above (`tab.*`, `sub.*`). Add to both language files; no hard-coded strings.
- Tamil labels must not wrap inside a tab or chip: `white-space:nowrap`. Max length target: tab ≤ 12 characters, chip ≤ 18 characters.
- Each tab and chip gets `aria-label` using the full name (e.g. `aria-label="தசா புக்தி"`) and `role="tab"` / `role="tablist"` with `aria-selected`.
- Provide a short-label option per key (`*.short`) only if a label overflows at 360px; default to the label in the tables.
- Tooltips/help text (optional, one line each) for the technical items: Nadi, KP, Vainasikam, Planet Panchang, Star Details, e.g. EN "Advanced: used in KP astrology".

### i18n starter (JSON)
```json
{
  "en": {
    "tab.summary": "Summary", "tab.charts": "Charts", "tab.planets": "Planets",
    "tab.dasha": "Dasha", "tab.transit": "Transit", "tab.remedies": "Remedies",
    "sub.summary.birth": "Birth Details", "sub.summary.panchang": "Panchang at Birth",
    "sub.summary.special": "Special Points", "sub.summary.dosha": "Doshas & Alerts",
    "sub.charts.rasi": "Rasi Chart", "sub.charts.navamsa": "Navamsa", "sub.charts.bhava": "Bhava",
    "sub.charts.varga": "Other Charts", "sub.charts.ashtaka": "Ashtakavarga", "sub.charts.nadi": "Nadi",
    "sub.planets.positions": "Planet Positions", "sub.planets.stars": "Star Details",
    "sub.planets.panchang": "Planet Panchang", "sub.planets.vainasikam": "Vainasikam", "sub.planets.kp": "KP",
    "sub.dasha.current": "Current Period", "sub.dasha.all": "All Periods",
    "sub.transit.chart": "Transit Chart", "sub.transit.positions": "Transit Positions",
    "sub.remedies.list": "Remedies", "sub.remedies.notes": "My Notes"
  },
  "ta": {
    "tab.summary": "சுருக்கம்", "tab.charts": "கட்டங்கள்", "tab.planets": "கிரகங்கள்",
    "tab.dasha": "தசா புக்தி", "tab.transit": "கோட்சாரம்", "tab.remedies": "பரிகாரம்",
    "sub.summary.birth": "பிறப்பு விவரங்கள்", "sub.summary.panchang": "பிறந்த நாள் பஞ்சாங்கம்",
    "sub.summary.special": "சிறப்பு அம்சங்கள்", "sub.summary.dosha": "தோஷம் & எச்சரிக்கை",
    "sub.charts.rasi": "ராசி கட்டம்", "sub.charts.navamsa": "நவாம்சம்", "sub.charts.bhava": "பாவ கட்டம்",
    "sub.charts.varga": "மற்ற வர்க்கங்கள்", "sub.charts.ashtaka": "அஷ்டவர்க்கம்", "sub.charts.nadi": "நாடி",
    "sub.planets.positions": "கிரக நிலை", "sub.planets.stars": "நட்சத்திர சாரம்",
    "sub.planets.panchang": "கிரக பஞ்சாங்கம்", "sub.planets.vainasikam": "வைநாசிகம்", "sub.planets.kp": "கே.பி.",
    "sub.dasha.current": "நடப்பு தசா", "sub.dasha.all": "அனைத்து தசா",
    "sub.transit.chart": "கோட்சார கட்டம்", "sub.transit.positions": "கோட்சார நிலை",
    "sub.remedies.list": "பரிகாரங்கள்", "sub.remedies.notes": "என் குறிப்புகள்"
  }
}
```

## 6. Implementation guide
1. **Config-driven nav:** define one `NAV` array (tab key → ordered sub keys → renderer function). Tabs, chips, routes and i18n all derive from it. No per-screen hard-coded tab markup.
```js
const NAV = [
  { key: 'summary',  subs: ['birth','panchang','special','dosha'] },
  { key: 'charts',   subs: ['rasi','navamsa','bhava','varga','ashtaka','nadi'] },
  { key: 'planets',  subs: ['positions','stars','panchang','vainasikam','kp'] },
  { key: 'dasha',    subs: ['current','all'] },
  { key: 'transit',  subs: ['chart','positions'] },
  { key: 'remedies', subs: ['list','notes'] }
];
```
2. **Move content, don't rewrite it:** reuse existing render functions; only change which tab/sub-tab calls them. Split Birth Details into four renderers by field groups (table in section 1).
3. **Keep old routes working:** map old tab/sub-tab IDs to new routes (section 2) for saved state, shortcuts and any external links.
4. **Visuals:** apply `app-wide-ui-refinement-spec.md` for tabs, chips, cards and tokens. No colour changes.

## 7. Acceptance checklist
- [ ] 6 top-level tabs with the exact EN/TA labels in section 1
- [ ] Every old item reachable via the section 2 mapping; nothing lost
- [ ] Dasha, Transit and Remedies content each exist in one place only
- [ ] Cross-links (Summary → Dasha, Doshas → Remedies, Rasi → Transit) work, back button returns correctly
- [ ] Language toggle switches all tab and chip labels instantly
- [ ] No tab or chip label wraps at 360px; fade hint shown when scrollable
- [ ] Technical items are last in each tab
- [ ] Default opens Charts > Rasi Chart
- [ ] `aria` roles and labels present; keyboard/TalkBack navigation works
- [ ] Old saved state / links redirect to the new locations
- [ ] No new colours in the diff

## 8. Prompt to paste into the code assistant
> Implement `navigation-regrouping-spec.md` in the app. Build a config-driven `NAV`, add the i18n keys (EN/TA), move existing render functions to the new tabs/sub-tabs per the mapping table, add the cross-links and old-route redirects, and follow `app-wide-ui-refinement-spec.md` for visuals. Do not change any colour or theme token. Return the diff and the completed section 7 checklist.
