# Handoff: Planetview Slice 1b.3 – Megastruktur-Platzhalter + Styleguide

Spec: `docs/specs/planetview.md` (Phase 1b, „Megastrukturen: Bildsprache“, „Further Notes“).
Glossar: `CONTEXT.md`. ADR: `docs/adr/0001-2d-layers-with-animated-orbits.md`.
Branch: `feature/planetview`. **Nicht committen.**

## Ziel

Die Szene aus 1b.2 ist mit Platzhaltern in der richtigen Megastruktur-Silhouette sofort benutzbar, und der Styleguide erlaubt die externe Produktion der finalen Megastruktur-Bilder ohne Code-Änderung.

## Kontext aus dem Repo – WICHTIG

- `styles/resource/images/planetview/` enthält **echte, generierte Kunst** (Commit `56bb343`): 12 Biom-Kugeln (trocken, wuesten, dschjungel, eis, gas) und 80 Gebäudebilder im alten Diorama-Stil (256×256). `normaltemp_*` und `wasser_*` sind noch Platzhalter.
- **Die Kugeln dürfen nicht überschrieben werden.** Der Generator `tools/generate-planetview-placeholders.php` überschreibt heute alles. Baue ihn so um, dass Kugeln standardmäßig nicht angefasst werden (z. B. Teilmengen per Argument, oder nur fehlende Dateien schreiben) und prüfe per `git status`/`git diff --stat` vorher und nachher, dass keine Kugel verändert wurde.
- Die 80 alten Gebäudebilder werden durch Megastruktur-Platzhalter **ersetzt** (die finalen Megastrukturen kommen extern). Das ist gewollt.
- Styleguide: `docs/planetview-assets.md`. Slot-Schablone: `docs/planetview-slot-template.png` (vom Generator aus der Config erzeugt).
- Asset-Katalog-Cache nach Änderungen leeren (`cache/cache.planetviewAssets.php`; Generator macht es selbst).

## Aufgaben

1. Generator: Megastruktur-Platzhalter 512×512 für alle 16 Gebäude × 5 Tiers, getrennte Silhouetten für Oberflächen- und Orbit-Megastrukturen (Oberfläche: hohe, harte, künstliche Form mit Fundament und Kontaktschatten, Leuchtpunkte; Orbit: Station/Ring/Segel schwebend, ohne Schatten). T1 = Kern/Gerüst, T5 = vollendet – derselbe Bau erkennbar. ID + Tier lesbar beschriftet. Ankerpunkt/Leinwand-Nutzung exakt so, wie 1b.2 die Bilder positioniert (siehe Status unten).
2. Bauplatz-Marker (Oberfläche, Gerüst) und **Orbital-Marker** (holografischer Umriss im All) unter den Namen, die der Service erwartet.
3. Slot-Schablone neu erzeugen: Szene mit 70-%-Kugel, Oberflächen-Slots (mit T1- und T5-Größe), Bahnen als Ellipsen mit Orbit-Slot-Phasen.
4. Styleguide `docs/planetview-assets.md` überarbeiten: Megastruktur-Bildsprache (kein Geländesockel, künstliche Fundamente, harte Silhouette, Leuchtakzente, Kontaktschatten nur Oberfläche), Licht/Kamera, Leinwand 512×512 und Ankerpunkt, Größe pro Tier aus der Config, **Prompt-Vorlagen** für Oberflächen-Megastruktur, Orbit-Megastruktur, beide Marker (Tier-Beschreibungen T1 Kern/Gerüst … T5 vollendet und leuchtend; Hinweis: alle Tiers eines Gebäudes mit gleichem Seed/Referenzbild bzw. als Atlas), Zuordnung Gebäude → Slot-Typ, Generator-Aufruf (inkl. Schutz der Kugeln), Fallback und Cache-Invalidierung.
5. `PlanetViewAssetsTest` um den Orbital-Marker ergänzen (falls 1b.1 das offengelassen hat).
6. **Ergänzung Orchestrator:** Die Szene steht im Modal auf weißem Fancybox-Hintergrund – Megastrukturen und Bahnlinien brauchen Weltall. Gib der Szene (bzw. dem Fancybox-Inhalt für die Planetview) einen dunklen Weltraum-Hintergrund (CSS, z. B. dunkler radialer Verlauf + dezente Sterne per CSS, keine neue Bild-Abhängigkeit nötig) und entferne den hellen Rand/Schattenstreifen, soweit er von der Planetview-Box kommt. Bahnlinien müssen darauf sichtbar, aber dezent bleiben. Prüfe im Browser (Playwright-Setup aus 1b.2 liegt unter `/tmp/pvpw`).

## Arbeitsweise

`mattpocock-skills:tdd`, wo sinnvoll (Asset-Abdeckung, Generator-Teilmengen). Ergebnis visuell prüfen: einige erzeugte PNG/WebP ansehen (z. B. per `dwebp` nach PNG konvertieren und mit dem Read-Tool öffnen) und – falls Dev-Umgebung/Browser verfügbar – die Szene mit den neuen Platzhaltern ansehen.

## Abnahmekriterien

- Alle erwarteten Assets existieren und werden vom Service gefunden (Test), `tests/vendor/bin/phpunit` grün.
- Keine Kugel-Datei verändert (`git diff --stat styles/resource/images/planetview/` zeigt nur Gebäude-/Marker-Dateien).

## Abschluss

Schreibe `docs/specs/handoffs/planetview-1b-status.md` mit dem Gesamtstatus von Phase 1b (Format wie `planetview-status.md`): was fertig ist, wie man es manuell prüft (Schritte), was tatsächlich geprüft wurde, offene Punkte/Risiken, Abweichungen von der Spec über alle 1b-Slices hinweg.

---

## Status von Slice 1b.2

**Fertig (nicht committet).** `tests/vendor/bin/phpunit` → OK (87 tests, 461 assertions); `php -l` und `node --check scripts/game/overview.js` sauber.

**Geänderte Dateien**
- `includes/pages/game/ShowPlanetviewPage.class.php` – reicht zusätzlich `scene` und `orbits` ans Template.
- `includes/planetview.config.php` – Bahnradien inner 42→**38**, outer 48→**41** (Größen unverändert); Docblock beschreibt die Platzierung.
- `tests/php/PlanetViewConfigTest.php` – neuer Test `testLargestMegastructuresStayInsideTheScene` (Bahnradius + halbe max. Orbit-Größe ≤ 50; Oberfläche: x ± size/2 in 0..100, y − size ≥ 0).
- `styles/templates/game/page.planetview.default.tpl` – Szene mit Kugel, Bahnlinien (SVG), Oberflächen- und Orbit-Megastrukturen.
- `styles/resource/css/ingame/planetview.css` – Szenenlayout, z-Ebenen, Bodenring nur Oberfläche.
- `scripts/game/overview.js` – Fancybox-Größe explizit, `PlanetviewScene` (rAF-Animation, Pause, reduzierte Bewegung), Start in `onComplete`, Stopp in `onClosed`, Tap auf Orbit pausiert.

**Asset-Positionierung (verbindlich für den Generator)**
- Alle Megastruktur-/Marker-Bilder **quadratisch** (512×512), gerenderte Breite = Höhe = `size` % der Szene.
- **Oberfläche:** Ankerpunkt = **Mitte der Unterkante** der Leinwand. Dieser Punkt liegt auf dem Slot (x/y); das Bild wächst nach oben (`translate(-50%,-100%)`) und wird um diesen Punkt um `tilt` gedreht. Fundament/Kontaktschatten also unten mittig an die Bildkante, Bau nach oben; Leinwand oben/seitlich darf transparent sein. Kamera blickt von vorne-oben, Bildoberseite = vom Planeten weg.
- **Orbit:** Ankerpunkt = **Leinwandmitte** auf der Bahnposition, keine Drehung; hinten skaliert 0,85 und abgedunkelt (brightness 0,55), vorne 1,0. Station mittig auf der Leinwand, kein Schatten.
- Bauplatz-Marker (Oberfläche) gleiche Konvention wie Oberfläche (Bodenring liegt unten am Bild); Orbital-Marker wie Orbit.
- Kugel: zentriert, Breite `sphereDiameter` (70 %) der Szene.
- z-Ebenen in der Szene: hintere Bahnlinie −2, Orbit hinten −1, Kugel 0, vordere Bahnlinie 1, Oberfläche `zIndex` (≥ 281), Orbit vorne 5000.

**Manuell prüfen:** `tools/dev-setup.sh` (+ `seed`), http://127.0.0.1:8000, admin/admin, Übersicht → Planetenbild anklicken. Erwartet: Modal 760 px (bzw. ≤ 90 % des Viewports), Stationen kreisen und verschwinden oben hinter der Kugel, Hover über Station stoppt alle Bahnen bis die Maus die Szene verlässt, Schließen stoppt die Animation (`planetviewScene === null`).

**Tatsächlich geprüft** (Playwright/Chromium gegen Dev-Container, Skript außerhalb des Repos): Screenshots Desktop 1280×1000 und iPhone 12; Bewegung zwischen zwei Messungen; Hover → Positionen eingefroren + Tooltip sichtbar; Maus raus → läuft weiter; Schließen → Szene-Objekt entfernt; zweimal öffnen/schließen ohne JS-Fehler; keine HTTP-Fehler (kein 404); `reducedMotion: reduce` → Positionen statisch; Touch-Tap auf Orbit → pausiert, Tooltip, keine Navigation. Alle Layer liegen innerhalb der 760er-Szene. Nicht geprüft: Bauplatz/„Im Bau“ im Orbit (Seed-Daten haben keinen), echtes Touchgerät, Firefox/Safari.

**Abweichungen**
- Bahnradien 38/41 statt 42/48, damit T5 (18 %) nicht abgeschnitten wird; `overflow: hidden` bleibt.
- Fancybox misst AJAX-Inhalt bevor das Fragment-CSS geladen ist (Box war 63 px breit) → Größe wird in `overview.js` berechnet (`autoDimensions: false`, 760 / 90 % Viewport abzüglich Padding/Margin/Titel); `.planetview` füllt die Box.
- Pause verschiebt die Zeitbasis (kontinuierlich weiter statt Sprung zur Uhrzeitposition).
- Touch: Tap außerhalb einer Station in der Szene hebt die Pause auf.

**Offene Punkte / Risiken**
- Orbit-Bauplatz ohne Bild wird weiterhin nicht gerendert (Seite filtert `image === null`); sobald `orbital_construction_site.webp` existiert, erscheint er automatisch.
- Fancybox-Theme: weißer Hintergrund und Schatten-Streifen rechts (bestehendes Fancybox-Styling) – ggf. dunkler Szenenhintergrund in späterem Slice.
- `filter` auf Orbit-Elementen in sehr alten Browsern wirkungslos (nur Optik).
