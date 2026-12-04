# Planetview – Asset-Styleguide

Gilt für die Planetenansicht (`game.php?page=planetview`). Spec: `docs/specs/planetview.md`, Glossar: `CONTEXT.md`, Entscheidung: `docs/adr/0001-procedural-svg-megastructures.md`.

Die einzigen Bild-Assets sind die **Kugeln**. Megastrukturen (Stadtknoten, Netzlinien, Orbitalringe) werden prozedural als SVG gezeichnet (`scripts/game/overview.js`); alle Zahlen zu Slots, Ringen, Farben und Durchmessern stehen in `includes/planetview.config.php`.

## Kugeln

### Ablage, Format

- Ort: `styles/resource/images/planetview/` (themeunabhängig, flach, keine Unterordner). Dort liegen **nur** Kugeln (`tests/php/PlanetViewAssetsTest.php` prüft das).
- Format: **WebP** mit Alphakanal, Qualität ~80, **1200×1200 px**, Kugel zentriert, Durchmesser ca. 94 % der Fläche, Rest transparent. In der Szene wird die Kugel auf `scene.sphereDiameter` (70 %) der Szenenbreite skaliert.

### Namenskonvention

| Asset | Dateiname | Beispiel |
|---|---|---|
| Kugel | `{biom}_{modell}.webp`, Modell **0-basiert** (`0 … modelsPerBiome-1`) | `wasser_0.webp` |
| Generische Kugel | `sphere_generic.webp` (`PlanetView::GENERIC_SPHERE`) | |

Biome: `trocken, wuesten, dschjungel, normaltemp, wasser, eis, gas`. Ein Planet mit Bild `{biom}planetNN` nutzt Modell `(NN-1) % modelsPerBiome[biom]`.

### Licht und Bildsprache

- Licht fest von oben links, weiches Hauptlicht, leichtes Randlicht rechts, dezente Atmosphäre am Rand.
- Frontal, orthografisch wirkend, keine Weitwinkelverzerrung. Keine Schrift, kein Rahmen, kein Sternenfeld (den Hintergrund liefert die Szene).
- **Keine Städte, Lichter oder Strukturen einbacken** – die Besiedlung zeichnet die Szene darüber. Die Oberfläche sollte mittlere Helligkeit haben; sehr helle Kugeln (Eis, Wüste) schwächen das additive Leuchten.

### Prompt-Vorlage

> Planet seen from space for a sci-fi strategy game, {biom-beschreibung}, natural untouched surface, no cities, no lights, no structures, soft light from the top left with subtle rim light on the right, thin atmosphere glow at the edge, centred, the planet fills about 94 % of the image, orthographic, transparent background, no stars, no text, 1:1

Beispiele: eis = „frozen ice world with glaciers and thin clouds“, wuesten = „arid desert world with dunes and canyons“, gas = „gas giant with banded storms“.

### Fallback

- Fehlt `{biom}_{modell}.webp` → `{biom}_0.webp` → `sphere_generic.webp` → keine Kugel. Der Browser sieht nie eine 404.
- Kugeln können einzeln ausgetauscht werden (gleicher Dateiname), ohne Code-Änderung.

### Cache-Invalidierung (wichtig)

Die Liste vorhandener Dateien wird im Datei-Cache gehalten und **nicht automatisch** invalidiert. Nach jedem Hinzufügen, Entfernen oder Umbenennen:

```sh
rm -f cache/cache.planetviewAssets.php
```

(oder `Cache::get()->flush('planetviewAssets')`; der Generator macht es selbst). Reines Ersetzen einer Datei gleichen Namens braucht keinen Cache-Flush, ggf. aber Browser-Cache leeren.

### Platzhalter und Slot-Schablone generieren

```sh
php tools/generate-planetview-placeholders.php                                 # Schablone + fehlende Kugeln
php tools/generate-planetview-placeholders.php --only=template                 # nur Slot-Schablone
php tools/generate-planetview-placeholders.php --only=spheres --force-spheres  # Kugeln überschreiben (Vorsicht!)
```

**Schutz der Kugeln:** Vorhandene Kugeln (echte Kunst) werden nie überschrieben, außer mit `--force-spheres`. Vorher/nachher `git diff --stat styles/resource/images/planetview/` prüfen (muss leer bleiben). Benötigt PHP-GD mit WebP-Support.

## Megastrukturen: visuelles Vokabular

Stilreferenz: Coruscant (fein, „eingraviert“, warme Palette). Ziel: viele dünne, halbtransparente Linien mit wenig Glow statt HUD-Overlay.

| Was | Wo | Ändern |
|---|---|---|
| Farben pro Kategorie | Config `categories` (`#rrggbb`), Kategorie je Gebäude in `surfaceSlots`/`orbitSlots` | Hex-Wert ändern; Zuordnung Gebäude → Kategorie ist durch `PlanetViewConfigTest` fixiert |
| Stadtknoten-Positionen | Config `surfaceSlots` (x, y in % der Szene, innerhalb der Kugel; Kugelmitte 50/50, Radius 35) | Slots nahe am Rand werden stark elliptisch (Stauchung √(1 − r²)); Abstand benachbarter Slots ≥ ~T5-Durchmesser halten |
| Durchmesser pro Tier | Config `nodeDiameters` (`tiers` T1–T5, `site` Bauplatz), derzeit 6 / 7,5 / 9,5 / 11,5 / 13, Bauplatz 5 | muss mit dem Tier wachsen (Test) |
| Netz-Nachbarschaften | Config `network` (Paare von Stadtknoten, je Knoten 1–3 Nachbarn) | Test prüft Gültigkeit; gezeichnet nur, wenn beide gebaut sind |
| Orbitalringe | Config `orbitSlots` (radius ≤ 48, squash 0,35–0,4, eigene Neigung ≤ 15°, period, phase) | Ringe mit Radius > 43 werden strichpunktiert und etwas heller gezeichnet (Unterscheidung gleicher Farben) |
| Verkehr | Config `traffic` (Lichtpunkte pro Tier) | |
| Tier-Regeln der Knoten | `PLANETVIEW_TIERS` in `overview.js`: Ringradien (Anteil des Knotenradius), Speichen, Bogensegmente, Lichtpunkte, Glow-Stärke (`stdDeviation`), Deckkraft | Strichstärke Knoten `0.07 + tier·0.012`, Netzlinien `0.1`, Orbitalringe `0.05 + tier·0.015` (Einheiten der ViewBox 0..100) |
| Glow | `defineFilters` in `overview.js` (`planetview-glow-1..5`, `-line`, `-light`) | wenig Glow halten; zu viel Glow wirkt wie HUD |
| Stadtfläche | Verlauf `#planetview-city` in `overview.js` (Radius 1,3 × Knotenradius) | Deckkraft vorsichtig: auf hellen Biomen sonst harte Flecken |
| Glyphen | `PLANETVIEW_GLYPHS` in `overview.js` (Pfade in −1..1, je Gebäude-ID, 0 = Fallback), Größe 0,13 × Knotenradius (min. 0,55), Deckkraft 0,6 | Symbole: 1 Spitzhacke, 2 Kristall, 3 Tropfen, 6 Buch, 12 Blitz, 14 Zahnrad, 22 Kiste, 23 Würfel, 24 Fass, 31 Kolben, 33 Globus, 44 Rakete |

Bauplatz: gestrichelter Ring ohne Stadtfläche/Glow; im Bau: zusätzlicher pulsierender Ring (CSS `planetview-pulse` in `styles/resource/css/ingame/planetview.css`). Zufällige Details sind deterministisch pro Gebäude (`planetviewRandom(elementId)`).

### Urbanisierung

Vokabular (siehe `CONTEXT.md`): **Urbanisierungsgrad** (belegte ÷ maximale Felder), **Darstellungsstärke** (Grad^Exponent), **Nebenknoten** (kleine nicht interaktive Ringe), **Liniennetz** (feine gerade Linien), **Stadt-Tönung** (dunkle, bräunliche Abdunklung), **Lichterteppich** (feine amber-rote Lichtpunkte). Reihenfolge von unten: Tönung (Ebene `city`, normale Mischung) < Lichterteppich < Liniennetz < Nebenknoten (Ebene `glow`, `screen`) < Netzlinien < Stadtknoten. Gasriesen: ohne Tönung, Licht × 0,5.

| Was | Wo | Ändern |
|---|---|---|
| Menge, Verteilung | Config `urbanization`: `exponent`, `maxNodes`, `coverage`, `natureSpots`, `natureRadius` | mehr Natur bei 100 %: `natureSpots`/`natureRadius` erhöhen |
| Nebenknoten | Config `nodeSize`, `nodeBrightness`; Form in `drawUrbanization` (`overview.js`) | Helligkeit deutlich unter den Stadtknoten halten |
| Liniennetz | Config `lineLength`, `linesPerNode`; Deckkraft `0,3 + 0,3 × Stärke` in `drawUrbanization` | |
| Stadt-Tönung | `drawUrbanization`: 1–3 Ballungen je Nebenknoten (Radius `0,9–2,5 + 0,6 × Größe`), Fleck `r × (1 + 1,2 × Stärke) + 3 × Stärke³` mit Verlauf `#planetview-urban-spot`; Filter `#planetview-urban-grain`: Ränder per `feDisplacementMap` ausgefranst, Alpha `(1,2 + 1,4 × Stärke) × Dichte − 0,6 × Rauschen` (feTurbulence) → körnig, Farbe `#1a0c06`; Gruppen-Deckkraft `min(0,95; 0,3 + 0,65 × Stärke)`; ab Stärke 0,75 Schleier über die ganze Scheibe (dämpft Naturflecken); Randmaske `#planetview-urban-rim` (0,86–0,985 Kugelradius) | auf hellen Biomen (eis, wuesten) prüfen: zu wenig Deckkraft wirkt milchig-grau |
| Lichterteppich | `drawUrbanization`: `10 + 22 × Helligkeit + 10 × Stärke` Punkte je Ballung (jeder 4. im 1,8-fachen Radius, jeder 5. als kurzer Strich), drei Töne `#e0401e`/`#ff6a2a`/`#ff9a4a`, Deckkraft 0,8 (Gas × 0,5); Funkeln CSS `planetview-twinkle` | Funkeln ruhig halten |
| Gas | Config `gasFactor` (Service) bzw. Faktor 0,5 im Client für Linien/Licht | |

### Slot-Schablone

`docs/planetview-slot-template.png` (1200×1200 = 100 % Szene): generische Kugel bei 70 %, Stadtknoten-Slots als projizierte Ellipsen (gestrichelt T1, durchgezogen T5, Farbe der Kategorie), Netzlinien, Orbitalringe (gestrichelt = äußere Ringe) mit Radius. Nach Änderung von Slots, Durchmessern, Netz oder Ringen mit `--only=template` neu erzeugen und im Browser prüfen.
