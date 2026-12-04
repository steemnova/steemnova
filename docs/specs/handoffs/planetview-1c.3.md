# Handoff: Planetview Slice 1c.3 – Feinschliff, Aufräumen, Styleguide

Spec: `docs/specs/planetview.md` (Phase 1c, „Megastrukturen: Bildsprache (Coruscant)“, „Further Notes“).
Glossar: `CONTEXT.md`. ADR: `docs/adr/0001-procedural-svg-megastructures.md`.
Stilreferenz: `~/Downloads/Coruscant-EotE.webp` (per `dwebp` in ein eigenes Temp-Verzeichnis konvertieren, mit dem Read-Tool ansehen).
Branch: `feature/planetview`. **Nicht committen.**

## Ziel

Die Coruscant-Darstellung sieht auf allen Biomen überzeugend aus, Altlasten der Gebäudebilder sind entfernt, und die Dokumentation beschreibt den neuen Stand.

## Aufgaben

1. **Visuelle Abstimmung** (Playwright gegen Dev-Umgebung `tools/dev-setup.sh`, Setup unter `/tmp/pvpw`): Slot-Layout, Durchmesser pro Tier, Netz-Nachbarschaften, Farben/Glow-Stärke, Ringradien/-neigungen so abstimmen, dass
   - die Szene bei voll ausgebautem Planeten (alle T5) dicht, aber lesbar ist und bei frischem Planeten (wenige T1) nicht leer wirkt,
   - Stadtknoten auf hellen (eis, wuesten) und dunklen (dschjungel, gas, trocken) Biomen klar leuchten,
   - Orbitalringe sich nicht verwirren und nicht aus der Szene ragen.
   Screenshots aller Biome mindestens in den Zuständen „frisch“ und „voll ausgebaut“ ansehen (Read-Tool) und mit der Referenz vergleichen. Config-Tests grün halten (ggf. anpassen, wenn Invarianten sich ändern).
   **Ergänzung Orchestrator (nach Sichtung von `mid-wuesten.png`/`full-eis.png` gegen die Referenz):**
   - Wirkt derzeit eher wie ein HUD-Overlay als wie Coruscant. Die Referenz ist **feiner und subtiler**: dünnere Linien, geringere Deckkraft, weniger Glow; die Ringe sind in die Oberfläche „eingraviert“, nicht darübergelegt. Strichstärken und Glow deutlich reduzieren, besonders bei T4/T5.
   - Projektion zum Rand hin ist kaum sichtbar – Knoten wirken fast kreisrund. Prüfen, ob Stauchung/Drehung korrekt angewendet werden; am Rand müssen die Ringe deutlich elliptisch sein.
   - T5-Durchmesser deutlich kleiner (Richtwert ≤ 14) bzw. Slots spreizen, sodass voll ausgebaut Komplexe nur leicht überlappen und Netzlinien sichtbar bleiben. In der Referenz gibt es viele kleine und wenige große Knoten.
   - Glyphen dezenter (kleiner, geringere Deckkraft) – sie sollen bei Hover/genauem Hinsehen helfen, nicht dominieren.
   - Orbitalringe: Energie-Ring nicht weiß-dominant; Ringe gleicher Kategorie (15/21) über Helligkeit/Strichart/Radius unterscheidbar; insgesamt dünner.
2. **Aufräumen:** die 80 Gebäudebilder `styles/resource/images/planetview/*_t[1-5].webp`, `construction_site.webp`, `orbital_construction_site.webp` löschen (per `git rm`); Generator `tools/generate-planetview-placeholders.php` auf Kugeln (geschützt wie bisher) + Slot-Schablone reduzieren; nicht mehr genutzte Konstanten/Code in Service, Template, CSS, JS entfernen; Asset-Katalog-Cache leeren. **Keine Kugel-Datei verändern** (`git diff --stat` vorher/nachher).
3. **Slot-Schablone** `docs/planetview-slot-template.png` neu erzeugen: Kugel bei 70 %, Stadtknoten-Slots mit T1-/T5-Durchmesser (projiziert), Netz-Nachbarschaften, Orbitalringe.
4. **Styleguide** `docs/planetview-assets.md` umschreiben: nur noch Kugel-Assets (Prompt-Vorlagen, Licht, Format, Namenskonvention, Fallback, Cache) plus das visuelle Vokabular der Megastrukturen (wo Farben, Tier-Regeln, Glyphen, Durchmesser, Netz und Ringe definiert und wie sie zu ändern sind). Gebäude-Prompts entfernen.
5. Abweichungen zwischen Spec und Umsetzung, die sich aus 1c ergeben, in der Spec nachziehen, falls sie Verhalten betreffen (knapp).

## Arbeitsweise

`mattpocock-skills:tdd`, wo PHP-Verhalten oder Config-Invarianten berührt werden. Bestehende Tests grün halten.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün, `php -l`, `node --check` sauber.
- Keine Gebäude-/Marker-WebPs mehr im Repo, keine toten Referenzen darauf (`grep -rn "_t1.webp\|construction_site" --include=*.php --include=*.tpl --include=*.js --include=*.css --include=*.md`).
- Keine Kugel-Datei verändert.
- Screenshots: mindestens je ein „voll ausgebaut“ auf hellem und dunklem Biom, Pfade im Status.

## Abschluss

Schreibe `docs/specs/handoffs/planetview-1c-status.md` mit dem Gesamtstatus von Phase 1c (Format wie `planetview-1b-status.md`): was fertig ist, wie man es manuell prüft, was tatsächlich geprüft wurde (Screenshot-Pfade), offene Punkte/Risiken, Abweichungen von der Spec über alle 1c-Slices.

---

## Status von Slice 1c.2

Umgesetzt, nicht committet.

**Geänderte Dateien:** `includes/pages/game/ShowPlanetviewPage.class.php` (pro Megastruktur `tooltip`; `network` und `sceneJson` ans Template), `styles/templates/game/page.planetview.default.tpl` (nur noch Kugel + 4 leere SVG-Ebenen, View-Model als JSON in `data-scene`), `styles/resource/css/ingame/planetview.css` (1b-Regeln für `.planetview-layer`/`-orbit`/Bahnlinien/Platzhalter entfernt; neue Ebenen-, Hover-, Puls-Regeln), `scripts/game/overview.js` (Sprite-Animation ersetzt durch SVG-Renderer `PlanetviewScene`). Keine PHP-Logik im Service geändert.

**Aufbau der Szene** (alles in `scripts/game/overview.js`, ViewBox 0..100):
- Ebenen (z-index): `.planetview-svg-back` (-1, `screen`): ganze Orbitalringe + hintere Lichtpunkte, unter der Kugel → Kugel verdeckt den hinteren Teil; Kugel-`img` (0); `.planetview-svg-city` (1, normale Mischung): dunkle Stadtflächen (radialer Verlauf `#planetview-city`); `.planetview-svg-glow` (2, `mix-blend-mode: screen`): Netzlinien, Ring-Komplexe, vordere Ringhälften + vordere Lichtpunkte; `.planetview-svg-hit` (3): unsichtbare Trefferflächen in SVG-`<a href>`. Stadtflächen, Netzlinien und Knoten sind auf die Kugelscheibe geclippt (`#planetview-sphere-clip`).
- Farben: aus Config `categories` (über JSON). Tier-Regeln: `PLANETVIEW_TIERS` (Ringradien als Anteil des Knotenradius, Speichen, Bogensegmente, Lichtpunkte in der Stadtfläche, Glow-Stärke, Deckkraft); Strichstärke `0.1 + tier·0.02`, ab T3 `tier−2` versetzte Satellitenringe. Glyphen: `PLANETVIEW_GLYPHS` (Pfade in −1..1, je Gebäude-ID; 0 = Fallback), gegenrotiert, damit sie projiziert aufrecht stehen. Glow-Filter `planetview-glow-1..5`, `-line`, `-light` in `defineFilters`. Zufall deterministisch (`planetviewRandom(elementId)`).
- Netzlinien: quadratische Kurve, Kontrollpunkt 18 % von der Kugelmitte weg nach außen gewölbt, gestrichelt, Farbe des ersten Knotens.
- Orbitalringe: Strich `0.1 + tier·0.04`, Deckkraft `0.35 + tier·0.09`, ab T3 Begleitspur außen; Verkehr = `traffic` Lichtpunkte gleichverteilt, Winkel `2π·(phase + i/n + t/period)`; Sichtbarkeit back/front nach `sin(angle)`.
- Bauplatz: gestrichelter Ring ohne Stadtfläche/Glow; im Bau: zusätzlicher pulsierender Ring (Klasse `planetview-pulse`, Bauplatz/Orbitalring pulsiert selbst); `prefers-reduced-motion`: kein Puls, kein rAF (Lichtpunkte stehen an ihrer Uhrzeit-Position).
- Interaktion: jQuery 1.8 matcht Klassen-Selektoren nicht auf SVG-Elementen (`className` ist `SVGAnimatedString`) → `tooltip.js` greift nicht; Delegation über `[data-planetview-hit]` (`node`/`orbit`) mit eigenem Tooltip-Handling im Stil von `tooltip.js`. Hover hebt Knoten (CSS `brightness`) bzw. Ring (`stroke-opacity: 1`) hervor; Hover über Orbitalring pausiert alles bis Mouseleave der Szene (`data-paused` am Szenen-Div). Touch: erster Tap Tooltip + Hervorhebung + Pause (`data-tapped`), zweiter navigiert (`game.php?page=buildings`), Tap ins Leere setzt zurück.

**Manuell prüfen:** `tools/dev-setup.sh`, Szenarien per `/tmp/pvpw/seed.sh full|fresh|mid <bildname>` (z. B. `full eisplanet02`, `fresh dschjungelplanet03`, `mid wuestenplanet04`; full/fresh setzen eine Bauschleife), dann `node /tmp/pvpw/pv.js <name> [reduced]` (Screenshot `/tmp/pvpw/out/<name>.png` + `-hover.png`, prüft Bewegung, Tooltip, Hover-Klassen, Orbit-Pause/Resume, Link, Mehrfachöffnen, JS-/HTTP-Fehler) und `node /tmp/pvpw/touch.js` (Tap 1 Tooltip+Pause, Tap 2 navigiert). Planet 1 steht danach auf `mid wuestenplanet04`.

**Geprüft:** phpunit OK (87 tests, 419 assertions), `php -l`, `node --check` sauber. Playwright: Eis voll ausgebaut (alle T5, Metallmine/Silo in Bauschleife) `/tmp/pvpw/out/full-eis.png`; Dschungel frisch (T1, Bauplätze, Deut-Synth/Werft im Bau) `/tmp/pvpw/out/fresh-dsch.png`; Wüste gemischt T1–T5 `/tmp/pvpw/out/mid-wuesten.png` (bester Gesamteindruck) + Hover/Tooltip Orbitalring `/tmp/pvpw/out/mid-wuesten-hover.png`; reduzierte Bewegung (keine Bewegung) `/tmp/pvpw/out/mid-reduced.png`. Keine JS-/HTTP-Fehler, Szene nach Schließen entfernt, `planetviewScene` null, dreimal geöffnet ohne Fehler.

**Abweichungen:** `tooltip.js` wird nicht genutzt (siehe oben), Verhalten gleich. Erster Tap pausiert auch bei Stadtknoten (nicht nur bei Orbitalringen). Netzlinien in der Farbe nur eines Endknotens.

**Offene Punkte für 1c.3 (visuell):**
- Voll ausgebaut ist die Kugel zu voll: T5-Durchmesser 20 bei Slot-Abständen von ~14 → Komplexe überlappen stark, Netzlinien gehen unter (`full-eis.png`). Durchmesser T4/T5 verkleinern oder Slots spreizen; ggf. `PLANETVIEW_TIERS` (Ringanzahl/Bogensegmente) ausdünnen.
- Stadtflächen bei T1 wirken als harte dunkle Flecken auf hellen Biomen; Größe/Deckkraft des Verlaufs abstimmen. Referenz hat zusätzlich eine allgemeine dunkle „Stadt“-Tönung, die fehlt (wäre Phase 2/Urbanisierungsgrad).
- Energie-Ring (`#fff2b8`) wirkt bei hohem Tier fast weiß und dominiert; Orbitalringe 15/21 (beide orange-rot) nahe beieinander schwer unterscheidbar.
- Glyphen sind bei T1 (~1 Einheit) klein; Zuordnung Glyphe ↔ Gebäude ggf. in den Styleguide.
- Gas-, Trocken-, Wasser-, Normal-Biome nicht geprüft.
