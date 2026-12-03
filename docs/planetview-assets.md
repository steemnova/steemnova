# Planetview – Asset-Styleguide

Gilt für alle Bilder der Planetenansicht (`game.php?page=planetview`). Spec: `docs/specs/planetview.md`.

## Ablage, Format, Auflösung

- Ort: `styles/resource/images/planetview/` (themeunabhängig, flach, keine Unterordner).
- Format: **WebP** mit Alphakanal (transparenter Hintergrund), Qualität ~80.
- Kugeln: **1200×1200 px**, Kugel zentriert, Durchmesser ca. 94 % der Fläche, Rest transparent.
- Gebäude-Overlays und Bauplatz-Marker: **256×256 px**, quadratisch, transparent. Das Overlay wird in der Szene auf 16 % der Szenenbreite skaliert (`planetview.css`) und **mittig** auf die Slot-Koordinate gesetzt. Höhere Tiers füllen mehr der Fläche aus (Größe wächst mit Tier), die Leinwand bleibt 256×256.

## Namenskonvention

| Asset | Dateiname | Beispiel |
|---|---|---|
| Kugel | `{biom}_{modell}.webp`, Modell **0-basiert** (`0 … modelsPerBiome-1`) | `wasser_0.webp` |
| Gebäude | `{gebaeude_id}_t{tier}.webp`, Tier 1–5 | `21_t3.webp` |
| Bauplatz-Marker | `construction_site.webp` (`PlanetView::CONSTRUCTION_SITE`) | |
| Generische Kugel | `sphere_generic.webp` (`PlanetView::GENERIC_SPHERE`) | |

Biome: `trocken, wuesten, dschjungel, normaltemp, wasser, eis, gas`. Ein Planet mit Bild `{biom}planetNN` nutzt Modell `(NN-1) % modelsPerBiome[biom]` (z. B. `eisplanet03` bei 2 Modellen → `eis_0.webp`). Gebäude-IDs und Modellanzahl: `includes/planetview.config.php`.

## Licht und Kamera

- **Licht fest von oben links** (Schlagschatten nach unten rechts), weiches Hauptlicht, leichtes Randlicht (Rim) rechts.
- **Kamera**: Blick auf die Kugel leicht von oben (ca. 20–25° über dem Äquator), orthografisch wirkend, keine Weitwinkelverzerrung. Gebäude in derselben Perspektive (isometrisch-ähnlich, ca. 30° von oben), aufrecht, Standfläche unten in der Bildmitte.
- Kein Hintergrund, kein Sternenfeld, keine Schrift, keine Rahmen.

## Prompt-Vorlagen

Kugel pro Biom:
> Stylized sci-fi planet, {biom-beschreibung}, perfect sphere centered, seen slightly from above, soft key light from the top left, subtle rim light on the right, painterly game art, high detail, transparent background, no stars, no text, 1:1

Biom-Beschreibungen: trocken = „dry rocky brown steppe“, wuesten = „sandy desert with dunes“, dschjungel = „dense green jungle with rivers“, normaltemp = „temperate continents and oceans, light clouds“, wasser = „ocean world with small islands“, eis = „frozen ice world, white and pale blue“, gas = „gas giant with purple and orange bands“.

Gebäude pro Tier:
> Stylized sci-fi {gebaeude} building for a strategy game, tier {tier} of 5 ({tier-beschreibung}), isometric view from about 30° above, light from the top left, compact footprint, centered, transparent background, no ground plane, no text, consistent style with previous tiers, 1:1

Tier-Beschreibung: 1 = „small prototype outpost“, 2 = „small facility“, 3 = „expanded complex“, 4 = „large industrial complex“, 5 = „massive advanced megastructure“. Pro Gebäude alle Tiers mit demselben Seed/Referenzbild erzeugen, damit sie erkennbar dasselbe Gebäude bleiben.

Bauplatz-Marker:
> Small construction site marker, scaffolding and holographic outline on the ground, isometric, light from the top left, transparent background, no text, 1:1

## Slot-Schablone

`docs/planetview-slot-template.png` (1200×1200): generische Kugel mit allen Slot-Mittelpunkten (rote Punkte, Gebäude-ID) und der Overlay-Fläche (rotes Quadrat, 16 % der Szene). Zum Prüfen von Größe/Überlappung neue Gebäudebilder darüberlegen. Wird vom Generator aus der Config neu erzeugt – nach Änderung von `slots` neu generieren.

## Platzhalter generieren

```sh
php tools/generate-planetview-placeholders.php
```

Erzeugt alle Kugeln, Overlays, Marker, die generische Kugel und die Slot-Schablone (überschreibt vorhandene Dateien!) und leert den Asset-Katalog-Cache. Benötigt PHP-GD mit WebP-Support. Abdeckung prüft `tests/php/PlanetViewAssetsTest.php` (`tests/vendor/bin/phpunit`).

## Fallback-Verhalten

- Fehlt ein Tier, wird das höchste vorhandene niedrigere Tier desselben Gebäudes genutzt; fehlen alle, wird nichts gezeichnet.
- Fehlt `{biom}_{modell}.webp` → `{biom}_0.webp` → `sphere_generic.webp` → keine Kugel.
- Fehlt der Bauplatz-Marker, wird kein Bauplatz gezeichnet. Der Browser sieht nie eine 404.
- Assets können daher einzeln ausgetauscht werden (gleicher Dateiname), ohne Code-Änderung.

## Cache-Invalidierung (wichtig)

Die Liste vorhandener Dateien wird im Datei-Cache gehalten und **nicht automatisch** invalidiert. Nach jedem Hinzufügen, Entfernen oder Umbenennen von Assets:

```sh
rm -f cache/cache.planetviewAssets.php
```

(oder im Code `Cache::get()->flush('planetviewAssets')`). Reines Ersetzen einer bestehenden Datei gleichen Namens braucht keinen Cache-Flush, ggf. aber Browser-Cache leeren.
