# Handoff: Planetview Slice 1c.2 – Szene: Stadtknoten, Netzlinien, Orbitalringe (SVG)

Spec: `docs/specs/planetview.md` (Phase 1c, „Darstellung“, „Megastrukturen: Bildsprache (Coruscant)“, „Orbit-Animation“, „Modul: Übersicht / Modal“).
Glossar: `CONTEXT.md`. ADR: `docs/adr/0001-procedural-svg-megastructures.md`.
Stilreferenz: `~/Downloads/Coruscant-EotE.webp` (per `dwebp` nach PNG in ein eigenes Temp-Verzeichnis konvertieren und mit dem Read-Tool ansehen): leuchtende, konzentrische Ring-Komplexe mit Speichen und Bogensegmenten, flach auf der Oberfläche, verbunden durch feine Lichtlinien, warme amber/orange Töne auf dunkler Stadtfläche.
Branch: `feature/planetview`. **Nicht committen.**

## Ziel

Template, CSS und JS zeichnen das View-Model aus 1c.1 prozedural als SVG über der Kugel: Stadtknoten (Stadtfläche + Ring-Komplex + Symbol, projiziert), Netzlinien, Orbitalringe mit wanderndem Verkehr – mit Tooltip, Klick zur Bauseite, Touch, Pause, Bau-Puls, Bauplatz und reduzierter Bewegung. Das Ergebnis soll im Browser deutlich nach der Coruscant-Referenz aussehen.

## Kontext aus dem Repo

- Template `styles/templates/game/page.planetview.default.tpl`, CSS `styles/resource/css/ingame/planetview.css`, JS `scripts/game/overview.js` (enthält `PlanetviewScene` aus 1b: rAF-Loop, Pause bei Hover/Tap, reduzierte Bewegung, Start in Fancybox `onComplete`, Stopp in `onClosed`, Fancybox-Größe explizit, Klasse `planetview-modal` für dunklen Rahmen). Wiederverwenden, was passt; Sprite-spezifisches entfernen.
- jQuery 1.8.3, Fancybox 1.3.4, Tooltips über `scripts/base/tooltip.js` (Klasse `tooltip`, `data-tooltip-content`). ES5-kompatibel bleiben. SVG-Elemente: jQuery 1.8 hat Grenzen bei `addClass` auf SVG – ggf. `setAttribute` nutzen; prüfen, dass `tooltip.js` auf SVG-Elementen bzw. auf einem `<a>`-Wrapper funktioniert.
- Zahlen im Template mit `%F` o. Ä. ausgeben (deutsche Locale macht sonst Kommas – Lehre aus 1b.2).
- Dev-Umgebung: `tools/dev-setup.sh` (+ `seed`), http://127.0.0.1:8000, admin/admin. Playwright/Chromium-Setup aus 1b liegt unter `/tmp/pvpw` (Skripte dort anpassen).

## Entscheidungen (verbindlich)

- Eine SVG-Ebene über der Kugel (ViewBox 0..100), Orbitalring-Hinterteile unter der Kugel (eigene Ebene oder Clip), Vorderteile darüber.
- Stadtknoten: dunkle Stadtfläche (weicher, halbtransparenter Fleck), darüber Ring-Komplex in Kategoriefarbe mit Glow (SVG-Filter) und additivem Blending (`mix-blend-mode: screen` o. Ä.), Symbol pro Gebäude im Zentrum (einfache Glyphen im Client definieren, z. B. Spitzhacke/Kristall/Tropfen/Blitz/Atom/Zahnrad/Buch/Fass/Rakete/Flagge …). Projektion: Gruppe mit Drehung + Stauchung aus dem View-Model.
- Tier-Komplexität prozedural: T1 ein Ring + Kern; mit jedem Tier mehr konzentrische Ringe, Speichen, Bogensegmente, mehr Glow/Helligkeit. Deterministisch pro Gebäude (keine Zufallsänderung zwischen Aufrufen; ggf. Seed = Gebäude-ID).
- Netzlinien: dünne Lichtlinien, leicht gekrümmt der Kugel folgend, schwächer als die Knoten, unter den Knoten.
- Orbitalringe: Ring in Kategoriefarbe, Helligkeit/Strichstärke nach Tier, Lichtpunkte (Anzahl aus View-Model) wandern mit Umlaufzeit; Startphase aus Uhrzeit; hinterer Teil inkl. Lichtpunkten verdeckt.
- Interaktion: Stadtknoten-Trefferfläche = projizierte Ellipse; Orbitalring-Trefferfläche = breiter unsichtbarer Strich am vorderen Teil. Hover über Orbitalring pausiert alle Bewegungen bis die Maus die Szene verlässt. Touch: erster Tap Tooltip (+ Pause), zweiter navigiert zur Bauseite. Hover-Hervorhebung (heller).
- Bauplatz: schwacher, gestrichelter Ring ohne Stadtfläche/Glow. Im Bau: pulsierender Ring (`prefers-reduced-motion` → kein Puls, keine Bewegung).
- Animation per `requestAnimationFrame`, stoppt beim Schließen; mehrfaches Öffnen ohne Leak.

## Arbeitsweise

PHP-Logik (falls nötig) per `mattpocock-skills:tdd`. UI manuell prüfen – so echt wie möglich: Playwright-Screenshots gegen die Dev-Umgebung, Seed mit verschiedenen Stufen (inkl. Bauplatz, Bauschleife, Tier 1 und Tier 5), mindestens ein heller (eis/wuesten) und ein dunkler Biom. **Sieh dir die Screenshots mit dem Read-Tool an und vergleiche mit der Referenz**; iteriere, bis es überzeugend aussieht.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün, `php -l` sauber, `node --check scripts/game/overview.js` sauber.
- Szene zeigt Stadtknoten (projiziert, Tier sichtbar unterscheidbar, Kategoriefarben), Netzlinien nur zwischen gebauten Knoten, Orbitalringe mit Verkehr und Verdeckung; Tooltip/Klick/Touch/Pause/reduzierte Bewegung funktionieren; keine JS- oder HTTP-Fehler.

## Übergabe an Slice 1c.3

Wenn fertig: Fülle den Abschnitt „Status von Slice 1c.2“ in `docs/specs/handoffs/planetview-1c.3.md` aus (geänderte Dateien, wie die Szene aufgebaut ist (Ebenen, Parameter, wo Farben/Glyphen/Tier-Regeln definiert sind), wie man manuell prüft, was tatsächlich geprüft wurde inkl. Screenshot-Pfaden, Abweichungen, offene Punkte – insbesondere visuelle Schwächen, die 1c.3 abstimmen soll). Kurz und präzise.

---

## Status von Slice 1c.1

Umgesetzt, nicht committet.

**Geänderte Dateien:** `includes/classes/PlanetView.class.php`, `includes/planetview.config.php`, `includes/pages/game/ShowPlanetviewPage.class.php`, `styles/templates/game/page.planetview.default.tpl` (Zwischenstand), `styles/resource/css/ingame/planetview.css` (nur `.planetview-placeholder` angehängt), `tests/php/PlanetViewTest.php`, `tests/php/PlanetViewConfigTest.php`, `tests/php/PlanetViewAssetsTest.php`. `scripts/game/overview.js` unverändert (findet keine `.planetview-orbit` mehr → keine Animation, keine Fehler).

**View-Model** (`PlanetView::build()`; alle Längen in % der Szene = SVG-ViewBox `0 0 100 100`):

```php
array(
  'scene'          => array('sphereDiameter' => 70),
  'sphere'         => array('biome' => 'eis', 'model' => 1, 'image' => 'eis_1.webp' /* oder null */, 'zIndex' => 0),
  'categories'     => array('resources' => '#ffb02e', 'energy' => '#fff2b8', /* … */),
  'megastructures' => array(   // nur sichtbare (gebaut oder Bauplatz), Reihenfolge: Oberfläche, dann Orbit
    array('elementId' => 1, 'slotType' => 'surface', 'category' => 'resources', 'level' => 12, 'tier' => 3,
          'underConstruction' => false, 'constructionSite' => false,
          'x' => 36, 'y' => 34, 'diameter' => 13, 'squash' => 0.7944, 'rotation' => -131.19, 'zIndex' => 341),
    array('elementId' => 21, 'slotType' => 'orbit', 'category' => 'production', 'level' => 0, 'tier' => 0,
          'underConstruction' => true, 'constructionSite' => true,
          'radius' => 45, 'squash' => 0.37, 'tilt' => -3, 'period' => 70, 'phase' => 0.6, 'traffic' => 0),
  ),
  'network'        => array(array(1, 2), array(1, 31)),   // Netzlinien: Paare von elementIds, beide Stufe >= 1
)
```

Die Seite reicht `megastructures` zusätzlich mit `name` (Sprachdatei) ans Template (`$megastructures`, `$categories`, `$scene`, `$sphere`); `network` wird noch **nicht** ans Template übergeben – in 1c.2 ergänzen.

**Projektions-Konvention (Stadtknoten):** Ellipse mit Durchmesser `diameter`; die kurze Achse zeigt radial von der Kugelmitte weg und ist auf `diameter * squash` gestaucht, `squash = √(1 − r²)`, r = Abstand/Kugelradius (Mitte → 1, Rand → 0). `rotation` = Richtung der kurzen Achse in **Grad**, Bildschirmkoordinaten (y nach unten), `atan2(dy, dx)`: 0 = rechts der Mitte, 90 = unterhalb, −90 = oberhalb, 180 = links; Kugelmitte → 0. SVG: `translate(x y) rotate(rotation) scale(squash 1)` auf einen Kreis. `zIndex = 1 + round(y·10)` (Kugel 0). Orbitalring: Ellipse um 50/50 mit `rx = radius`, `ry = radius·squash`, gedreht um `tilt` Grad (`rotate(tilt 50 50)`); Verkehr: `traffic` Lichtpunkte, Winkel = 2π·(phase + t/period). Bauplatz: `diameter` = Bauplatz-Durchmesser bzw. `traffic = 0`.

**Config-Format** (`includes/planetview.config.php`, Docblock): `scene.sphereDiameter`, `categories` (Name → `#rrggbb`), `surfaceSlots` (id → x, y, category), `orbitSlots` (id → category, radius, squash, tilt, period, phase), `network` (Liste von id-Paaren), `nodeDiameters` (`tiers` [6, 9.5, 13, 16.5, 20], `site` 7), `traffic` [1, 2, 3, 5, 8], `tierThresholds`, `tierOverrides`, `modelsPerBiome`. Entfallen: `orbits`, `sizes`, `scene.tiltDamping`, Marker-Konstanten `CONSTRUCTION_SITE`/`ORBITAL_CONSTRUCTION_SITE`.

**Tests:** `tests/vendor/bin/phpunit` → OK (87 tests, 419 assertions). Seite `game.php?page=planetview` gegen Dev-Docker per curl gerendert: HTTP 200, keine PHP-Fehler, Kugel + 14 Platzhalter-Ellipsen.

**Abweichungen:** keine inhaltlichen. Template ist ein Zwischenstand: Kugel + Umriss-Ellipsen (Stadtknoten projiziert, Orbitalringe vollständig, Bauplatz gestrichelt, Titel als SVG-`<title>`), keine Links/Tooltips/Netzlinien/Animation.

**Offene Punkte:** `tools/generate-planetview-placeholders.php` liest noch `sizes`/Gebäude-Assets und läuft gegen die neue Config nicht mehr (Aufräumen in 1c.3); `docs/planetview-assets.md` veraltet (1c.3); alte 1b-CSS-Regeln (`.planetview-layer`, `.planetview-orbit*`, Bahnlinien) und JS-Orbit-Animation in `overview.js` sind tot und werden in 1c.2 ersetzt.
