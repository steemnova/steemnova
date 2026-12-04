# Planetview – Status Phase 1c

Stand: Slices 1c.1–1c.3 erledigt, alles uncommittet auf `feature/planetview`.
`tests/vendor/bin/phpunit`: **OK (88 Tests, 420 Assertions)**. `php -l` (Config, Generator) und `node --check scripts/game/overview.js` sauber.

## Fertig

| Slice | Inhalt | Wichtige Dateien |
|---|---|---|
| 1c.1 | View-Model ohne Gebäudebilder: Kategorie, Projektion der Stadtknoten (Stauchung √(1 − r²), Drehung, z-Index), Durchmesser pro Tier, Orbitalring-Parameter pro Gebäude, Netzlinien aus Config | `includes/classes/PlanetView.class.php`, `includes/planetview.config.php`, `includes/pages/game/ShowPlanetviewPage.class.php`, `tests/php/PlanetView*Test.php` |
| 1c.2 | SVG-Szene (4 Ebenen um die Kugel): Stadtflächen, Ring-Komplexe mit Glyphen, Netzlinien, Orbitalringe mit Verkehr; Tooltip, Klick, Touch, Pause, Bau-/Bauplatz-Darstellung, reduzierte Bewegung | `scripts/game/overview.js`, `page.planetview.default.tpl`, `planetview.css` |
| 1c.3 | Visuelle Abstimmung (feiner, weniger Glow, Slots bis an den Rand → deutlich elliptisch, T5 = 13, Minen zentral), 82 Gebäude-/Marker-WebPs gelöscht, Generator auf Kugeln + Slot-Schablone reduziert, neue Slot-Schablone, Styleguide neu, Spec nachgezogen, Test „Asset-Ordner enthält nur Kugeln“ | `includes/planetview.config.php`, `scripts/game/overview.js`, `tools/generate-planetview-placeholders.php`, `docs/planetview-slot-template.png`, `docs/planetview-assets.md`, `docs/specs/planetview.md`, `tests/php/PlanetViewAssetsTest.php` |

## Manuelle Prüfung

1. `tests/vendor/bin/phpunit` → grün.
2. `git diff --stat styles/resource/images/planetview/` → nur gelöschte `*_tN.webp` und Marker, keine Kugel; `ls styles/resource/images/planetview` → 19 Kugeln.
3. `php tools/generate-planetview-placeholders.php` → „kept 19 existing spheres“, schreibt nur `docs/planetview-slot-template.png`; `--only=bogus` → Exit 1.
4. `tools/dev-setup.sh`, Szenario per `/tmp/pvpw/seed.sh full|fresh|mid <bild>` (z. B. `full eisplanet01`), http://127.0.0.1:8000, admin/admin, Übersicht → Planetenbild. Schnell-Screenshot: `/tmp/pvpw/snap.sh <zustand> <bild> <name>` → `/tmp/pvpw/out/<name>.png`; Interaktion: `node /tmp/pvpw/pv.js <name>`, `node /tmp/pvpw/touch.js`.
5. Erwartet: feine, halbtransparente Ring-Komplexe auf dunklen Stadtflächen, Randknoten stark elliptisch, Netzlinien sichtbar, voll ausgebaut nur leichte Überlappung (24/44); Orbitalringe dünn, äußere (21, 34) strichpunktiert, nichts ragt aus der Szene.

## Tatsächlich geprüft (1c.3)

- Playwright/Chromium 1280×1000, alle 7 Biome (`*planet01`) jeweils „voll ausgebaut“ und „frisch“: `/tmp/pvpw/out/full-<biom>.png`, `/tmp/pvpw/out/fresh-<biom>.png` (Kontaktbögen `/tmp/pvpw/out/sheet-full.png`, `/tmp/pvpw/out/sheet-fresh.png`), gemischt `/tmp/pvpw/out/mid-wuesten.png`. Mit der Coruscant-Referenz verglichen.
  - Voll ausgebaut hell: `/tmp/pvpw/out/full-eis.png`, `/tmp/pvpw/out/full-wuesten.png`; dunkel: `/tmp/pvpw/out/full-dschjungel.png`, `/tmp/pvpw/out/full-gas.png`, `/tmp/pvpw/out/full-trocken.png`.
  - Frisch: `/tmp/pvpw/out/fresh-eis.png`, `/tmp/pvpw/out/fresh-trocken.png` u. a.
- `pv.js` auf voll ausgebautem Eis (`/tmp/pvpw/out/final-full-eis.png`): Bewegung, Tooltip, Hover-Klassen, Orbit-Pause/Resume, Link, Szene nach Schließen entfernt, dreimal geöffnet – keine JS-/HTTP-Fehler. `touch.js`: Tap 1 Tooltip + Pause, Tap 2 navigiert.
- Generator gelaufen (alle Gruppen und `--only=template`): keine Kugel verändert. Asset-Cache geleert.
- Planet 1 steht danach auf `mid wuestenplanet04`.

## Offene Punkte / Risiken

- Frischer Planet bleibt naturgemäß spärlich (2–3 kleine T1-Knoten, Bauplätze dezent); die allgemeine dunkle „Stadt“-Tönung der Referenz fehlt (Phase 2 / Urbanisierungsgrad).
- Auf sehr hellen Biomen (Eis, Wüste) wirkt das additive Leuchten schwächer; die dunkle Stadtfläche trägt den Kontrast.
- Die Referenz hat viele kleine Nebenknoten; wir zeichnen nur die 12 Gebäude-Knoten (ggf. später dekorative Kleinknoten).
- `normaltemp_*` und `wasser_*` sind weiter Platzhalter-Kugeln (mit eingebackener Beschriftung).
- Historische Handoffs (`docs/specs/handoffs/planetview-1*.md`) erwähnen noch Gebäudebilder/Marker – bewusst nicht geändert.
- Nicht geprüft: echtes Touchgerät, Firefox/Safari, Performance auf schwachen Geräten (SVG-Filter).

## Abweichungen von der Spec (alle 1c-Slices)

- 1c.2: `tooltip.js` wird nicht genutzt (jQuery 1.8 matcht keine Klassen auf SVG), eigenes gleichwertiges Tooltip-Handling; erster Tap pausiert auch bei Stadtknoten; Netzlinien in der Farbe eines Endknotens.
- 1c.3: Durchmesser T1 6 → T5 13 statt bis 20 (Spec angepasst); Energie-Farbe blassgelb `#ffd86b` statt gelb-weiß (Spec angepasst); äußere Orbitalringe (Radius > 43) strichpunktiert zur Unterscheidung gleicher Farben (Spec ergänzt); T1 hat zwei Ringe statt einem (Spec angepasst). Slot-Layout neu: Minen zentral (frischer Planet wirkt nicht leer), übrige Knoten am Rand.
