# Panchang Festival Icons: Specification

Prepared for Praveen · pkastro\_test Panchang module

## 1. Goal

Show a small, beautiful icon beside each festival or observance in the Panchang so that a user can recognise the festival type at a glance. The icons must look identical on every Android WebView and browser, and must never be the only way to understand an entry.

## 2. Design principles

1. **Icon plus text, always.** The icon supports the festival name and never replaces it. This is what makes icons easily understandable.
2. **One visual family.** All icons share one grid, one stroke or fill style, and one corner style. Mixing PNG, emoji and line art is not allowed.
3. **Deity-first meaning.** Icons are based on the symbol people already associate with the festival: Ganesha for Chaturthi, vel for Murugan festivals, trishul for Shiva festivals, lamp for Deepam, and so on.
4. **Few, strong categories.** Use about 14 icons for the whole Panchang. More icons mean less recognition.
5. **Colour supports meaning but is not required for it.** The icon shape must be clear in a single colour.
6. **No dependency on the phone's emoji font.** Everything is self-hosted SVG.

## 3. Icon set (v1)

| Key | Symbol | Used for | Accent colour |
| --- | --- | --- | --- |
| ganesha | Ganesha face silhouette | Vinayaka Chaturthi, Sankatahara Chaturthi | #E8590C (saffron) |
| vel | Vel (spear) | Sashti, Soorasamharam, Thai Poosam, Krithigai, Visakam, Panguni Uthiram | #C92A2A (red) |
| trishul | Trishul with damaru | Pradosham, Maha Shivaratri, monthly Shivaratri | #5F3DC4 (indigo) |
| newmoon | Filled crescent or dark disc | Amavasai | #495057 (slate) |
| fullmoon | Full disc with rays | Pournami | #F59F00 (gold) |
| lamp | Agal lamp with flame | Deepavali, Karthigai Deepam | #E67700 (amber) |
| lotus | Lotus | Ekadasi, Pooja days, Lakshmi festivals | #D6336C (pink) |
| feather | Peacock feather | Gokulashtami, Sri Jayanthi | #0B7285 (teal) |
| sun | Sun with rays | Tamil New Year, Pongal, Sankranti, Pirappu | #F08C00 (orange) |
| pongal | Pot with rice overflowing | Pongal | #2F9E44 (green) |
| bow | Bow and arrow | Ram Navami | #A61E4D (maroon) |
| gada | Mace | Hanuman Jayanti | #E8590C (saffron) |
| kalasam | Pot with coconut and leaves | Navaratri, Varalakshmi Viratham | #C92A2A (red) |
| star | Simple star | Default for any unmapped festival | #868E96 (grey) |

Grouping rule: festivals of the same deity or type always share one icon. A user learns the icon once and recognises it for the rest of the year.

## 4. Artwork requirements

- Format: SVG, one `<symbol>` per icon in a single sprite file, `images/festival-icons.svg`.
- Canvas: 24 × 24 viewBox, 2 px safe padding, so the visible shape lives in a 20 × 20 area.
- Style: solid filled silhouette with at most one internal cut-out detail (eye, flame, rays). No gradients, no thin hairlines under 1.5 px, no text in icons.
- Colour: `fill: currentColor` so colour is controlled by CSS only.
- Weight: each symbol under 1 KB. The whole sprite under 15 KB.
- Readability test: each icon must be recognisable at 16 px on a 320 px wide phone.
- Ganesha: redraw the current PNG as an SVG silhouette so it matches the others. Do not keep a PNG in the set.
- Licensing: draw your own, or use Apache 2.0 or CC0 sources (for example Noto Emoji shapes redrawn as flat silhouettes). Record the source of every icon in `images/ICON_CREDITS.md`.

## 5. Layout and sizing

| Context | Icon size | Placement |
| --- | --- | --- |
| Daily Panchang festival list | 20 px | Left of festival name, vertically centred with the first line of text |
| Monthly calendar cell | 14 px | Inline before the name, or alone as a badge if the cell is narrow |
| Festival detail page header | 40 px | Above or left of the title, on a soft tinted circle |
| Notification or share image | 48 px | Inside a tinted circle |

Rules:

- Use a 6 to 8 px gap between icon and text.
- When a name wraps to two lines, the icon stays aligned to the first line.
- Show at most 2 icons in a calendar cell. If there are more festivals, show the first icon and a "+N" count.
- Minimum tap target for any icon that is interactive: 44 × 44 px.

## 6. Colour and theming

- Each icon uses its accent colour from section 3 in light mode.
- In dark mode, use a lighter tint of the same hue (about 20 to 30 percent lighter) so contrast stays at 4.5:1 or better against the background.
- Define colours as CSS variables, for example `--fi-vel`, `--fi-lamp`, so a theme change needs no JS change.
- Optional polish: place each icon on a circle tinted at 12 percent of its accent colour. This makes the set feel designed and keeps small icons visible on busy backgrounds.
- Auspicious versus restricted days: do not use red for auspicious festivals only. Use a separate small dot badge if you need to mark inauspicious periods, so icon colour never carries that meaning alone.

## 7. Data model

1. Add a nullable `icon_key VARCHAR(24)` column to the festival table. Values must be from the set in section 3.
2. The API returns `icon_key` for each festival.
3. Resolution order in the front end:
   1. `icon_key` from the API, if it exists in the sprite.
   2. Mapping by festival `code`.
   3. Keyword match on name (English and Tamil). Keep Tamil patterns specific. Do not match bare nakshatra names such as உத்திரம் or விசாகம் on their own, because these also name stars.
   4. Fallback to `star`.
4. The sprite is the single source of truth. If a key is not in the sprite, use `star`.

## 8. Rendering behaviour

- Render with `<svg><use href="images/festival-icons.svg#key"/></svg>`.
- Add `aria-hidden="true"` when the festival name is shown next to the icon.
- If an icon appears without text (for example a compact calendar badge), set `role="img"` and an `aria-label` with the festival name.
- Long press or tap on a compact icon shows a tooltip with the festival name.
- Preload the sprite once and rely on browser caching. Use a versioned file name, for example `festival-icons.v1.svg`, so updates are not stuck in the WebView cache.
- Fallback if the sprite fails to load: show the festival name only, with no broken image box.

## 9. Making icons understandable

1. Always show the name beside the icon in lists and detail pages.
2. Add a small "Festival icons" legend screen, reachable from the Panchang menu, showing every icon with its meaning in English and Tamil. A single screen of 14 rows is enough.
3. Use the same icon for the same festival type everywhere in the app: Panchang, calendar, reminders, notifications.
4. Never reuse one icon for two unrelated meanings.
5. Do not add a new icon for a one-off festival. Map it to the nearest existing deity or type, or use `star`.

## 10. Performance and compatibility

- No Composer packages, icon fonts or JS libraries. Plain SVG and CSS only, which suits Hostinger shared hosting.
- Must render correctly in Android WebView (including older versions), Chrome, Safari and Firefox.
- No emoji characters in the icon path, because older WebViews show an empty box for newer emoji.
- No layout shift: the icon box has a fixed width and height in CSS.

## 11. Acceptance criteria

1. Every festival in the database shows an icon from the sprite, or the star fallback.
2. No emoji, PNG or Font Awesome icon remains in festival rendering.
3. All icons are recognisable at 16 px on a 320 px wide screen.
4. Light and dark mode both pass 4.5:1 contrast.
5. Changing a festival's icon requires only a database edit.
6. The legend screen lists every icon and meaning in English and Tamil.
7. The sprite is under 15 KB and loads once per session.
8. A user testing with 3 to 5 people can name the festival type for at least 10 of 14 icons without the label. Use the result to redraw the weakest ones.

## 12. Delivery plan

1. Finalise the 14 icon names and accent colours, and add the `icon_key` column.
2. Draw the sprite on a 24 × 24 grid and review it at 16 px.
3. Replace `festivalIconKind` and `createFestivalIcon` with the resolver and `<use>` renderer.
4. Add CSS variables for light and dark mode.
5. Build the legend screen.
6. Run the QA checks in section 11, then release.

## 13. Out of scope for v1

- Animated icons.
- Per-festival custom artwork.
- Regional variants for other languages beyond Tamil and English labels.
