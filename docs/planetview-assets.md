# Planetview – Asset-Styleguide

Gilt für alle Bilder der Planetenansicht (`game.php?page=planetview`). Spec: `docs/specs/planetview.md`, Glossar: `CONTEXT.md`, Entscheidung: `docs/adr/0001-2d-layers-with-animated-orbits.md`. Alle Zahlen zu Slots, Bahnen und Größen stehen in `includes/planetview.config.php` – dieses Dokument nennt nur die Standardwerte.

## Ablage, Format

- Ort: `styles/resource/images/planetview/` (themeunabhängig, flach, keine Unterordner).
- Format: **WebP** mit Alphakanal (transparenter Hintergrund), Qualität ~80.
- **Kugeln:** 1200×1200 px, Kugel zentriert, Durchmesser ca. 94 % der Fläche, Rest transparent. In der Szene wird die Kugel auf `scene.sphereDiameter` (70 %) der Szenenbreite skaliert.
- **Megastrukturen und Marker:** **512×512 px**, quadratisch, transparent. Die Leinwand wird in der Szene auf die Größe des Tiers skaliert (Breite = Höhe = `size` % der Szene).

## Namenskonvention

| Asset | Dateiname | Beispiel |
|---|---|---|
| Kugel | `{biom}_{modell}.webp`, Modell **0-basiert** (`0 … modelsPerBiome-1`) | `wasser_0.webp` |
| Megastruktur | `{gebaeude_id}_t{tier}.webp`, Tier 1–5 | `21_t3.webp` |
| Bauplatz-Marker (Oberfläche) | `construction_site.webp` (`PlanetView::CONSTRUCTION_SITE`) | |
| Orbital-Marker (Orbit-Bauplatz) | `orbital_construction_site.webp` (`PlanetView::ORBITAL_CONSTRUCTION_SITE`) | |
| Generische Kugel | `sphere_generic.webp` (`PlanetView::GENERIC_SPHERE`) | |

Biome: `trocken, wuesten, dschjungel, normaltemp, wasser, eis, gas`. Ein Planet mit Bild `{biom}planetNN` nutzt Modell `(NN-1) % modelsPerBiome[biom]`.

## Zuordnung Gebäude → Slot-Typ

| Slot-Typ | Gebäude (ID) |
|---|---|
| **Oberfläche** | Metallmine (1), Kristallmine (2), Deuteriumsynthetisierer (3), Universität (6), Fusionskraftwerk (12), Roboterfabrik (14), Metallspeicher (22), Kristallspeicher (23), Deuteriumtank (24), Forschungslabor (31), Terraformer (33), Raketensilo (44) |
| **Orbit, innere Bahn** | Solarkraftwerk (4, als Orbital-Solarsegel), Nanitenfabrik (15) |
| **Orbit, äußere Bahn** | Werft (21), Allianzdepot (34) |

## Megastrukturen: Bildsprache

- **Kein Geländesockel.** Oberflächen-Megastrukturen stehen auf künstlichen Fundamenten (Metallplattform, Hex-Fundament); Orbit-Megastrukturen schweben frei (Station, Ring, Segel).
- **Harte, künstliche Silhouette:** Metall, klare Kanten, hoher Hell-Dunkel-Kontrast – unabhängig vom Biom gut lesbar (auch auf Eis und Gas).
- **Leuchtakzente:** Fenster, Positionslichter, Energieadern; sie müssen auf jeder Kugel herausstechen.
- **Kontaktschatten nur Oberfläche:** eingebackener weicher Schatten unter dem Fundament. Orbit-Megastrukturen werfen keinen Schatten.
- **Tiers:** derselbe Bau, erkennbar von T1 bis T5. T1 = Kern/Gerüst, T2 = Kern mit ersten Modulen, T3 = halb fertig, T4 = fast vollständig, T5 = vollendet und leuchtend.
- Ein neutraler Stil für alle Biome. Keine Schrift, kein Rahmen, kein Sternenfeld, kein Hintergrund (den liefert die Szene).

## Licht, Kamera, Leinwand und Ankerpunkt

- **Licht** fest von oben links, weiches Hauptlicht, leichtes Randlicht rechts (wie die Kugeln).
- **Kamera** von vorne-oben (ca. 20–30° über dem Horizont), orthografisch wirkend, keine Weitwinkelverzerrung. Bildoberseite = vom Planeten weg.
- **Oberflächen-Megastruktur / Bauplatz-Marker:** Ankerpunkt = **Mitte der Unterkante** der Leinwand. Dieser Punkt sitzt auf dem Slot; das Bild wächst nach oben und wird um diesen Punkt um die gedämpfte Neigung des Slots gedreht. Fundament und Kontaktschatten liegen also unten mittig an der Bildkante, der Bau steht nach oben. Leinwand oben/seitlich darf transparent bleiben; den Bau nicht unten „schweben“ lassen.
- **Orbit-Megastruktur / Orbital-Marker:** Ankerpunkt = **Leinwandmitte** auf der Bahnposition, keine Drehung. Die Station mittig auf der Leinwand. Hinter der Kugel wird sie von der Szene auf 0,85 skaliert und abgedunkelt – nicht ins Bild einbacken.
- Etwas Rand lassen (ca. 4 % der Leinwand), damit Leuchten nicht abgeschnitten wird.

## Größe pro Tier

Gerenderte Breite in % der Szenenbreite (`sizes` in der Config):

| | T1 | T2 | T3 | T4 | T5 | Bauplatz |
|---|---|---|---|---|---|---|
| Oberfläche | 12 | 14,5 | 17 | 19,5 | 22 | 12 |
| Orbit | 10 | 12 | 14 | 16 | 18 | 12 |

Die Größe wächst also schon über die Skalierung; innerhalb der Leinwand sollte jeder Tier sie ähnlich ausnutzen (T1 darf schlanker sein, weil nur Kern/Gerüst).

## Prompt-Vorlagen

Platzhalter in `{…}`. Alle Tiers eines Gebäudes **mit demselben Seed bzw. demselben Referenzbild** erzeugen (oder als Atlas mit 5 Stufen nebeneinander in einem Bild und danach zerschneiden), damit es erkennbar derselbe Bau bleibt.

Tier-Beschreibungen: T1 = „bare structural core and scaffolding, first lights“, T2 = „core with first modules attached“, T3 = „half finished, main volumes in place“, T4 = „nearly complete, most panels and lights installed“, T5 = „complete and glowing, fully lit, finest detail“.

Oberflächen-Megastruktur:
> Sci-fi megastructure {gebaeude-beschreibung} for a space strategy game, tier {tier} of 5 ({tier-beschreibung}), standing on an artificial hexagonal metal foundation, hard metallic silhouette with clean edges, high contrast, glowing windows and energy lines in {akzentfarbe}, soft baked contact shadow under the foundation, seen from the front and slightly above (about 25°), orthographic, light from the top left with subtle rim light on the right, the foundation touches the bottom centre of the image and the structure rises upward, no terrain, no ground plane beyond the shadow, transparent background, no text, 1:1

Orbit-Megastruktur:
> Sci-fi orbital megastructure {gebaeude-beschreibung} floating in space for a space strategy game, tier {tier} of 5 ({tier-beschreibung}), station / ring / sail shape centred in the image, hard metallic silhouette, high contrast, glowing position lights and energy lines in {akzentfarbe}, seen from the front and slightly above (about 25°), orthographic, light from the top left, no shadow, no planet, no stars, transparent background, no text, 1:1

Bauplatz-Marker (Oberfläche):
> Construction site for a sci-fi megastructure, empty hexagonal metal foundation with yellow scaffolding and a small crane, warning lights, soft contact shadow, the foundation touches the bottom centre of the image, seen from the front and slightly above, light from the top left, transparent background, no text, 1:1

Orbital-Marker (Orbit-Bauplatz):
> Holographic blueprint outline of an orbital space station, cyan dashed wireframe ring and hub, translucent glow, floating, centred in the image, no solid material, no shadow, no stars, transparent background, no text, 1:1

Beispiel-Beschreibungen: Metallmine = „deep-core mining spire with drill towers“, Werft = „orbital shipyard with docking gantries“, Solarkraftwerk = „orbital solar sail array“, Allianzdepot = „orbital supply depot with cargo pods“.

## Slot-Schablone

`docs/planetview-slot-template.png` (1200×1200 = 100 % Szene): dunkler Hintergrund, generische Kugel mit 70 % Durchmesser, Oberflächen-Slots (roter Punkt = Ankerpunkt, gestrichelt T1-, durchgezogen T5-Quadrat, um die Slot-Neigung gedreht), Bahnen als Ellipsen und Orbit-Slots an ihrer Phase (orange, T5-Quadrat zentriert). Neue Bilder zum Prüfen von Größe/Überlappung darüberlegen. Wird vom Generator aus der Config erzeugt – nach Änderung von Slots, Bahnen oder Größen neu generieren (`--only=template`).

## Platzhalter generieren

```sh
php tools/generate-planetview-placeholders.php                         # alles; Kugeln nur, wenn sie fehlen
php tools/generate-planetview-placeholders.php --only=buildings,markers # nur Megastrukturen und Marker
php tools/generate-planetview-placeholders.php --only=template          # nur Slot-Schablone
php tools/generate-planetview-placeholders.php --only=spheres --force-spheres  # Kugeln überschreiben (Vorsicht!)
```

Gruppen: `buildings` (80 Megastruktur-Platzhalter, überschreibt), `markers` (beide Marker, überschreibt), `template` (Slot-Schablone), `spheres` (Kugeln). **Schutz der Kugeln:** Vorhandene Kugeln (echte Kunst) werden nie überschrieben, außer mit `--force-spheres`. Vorher/nachher prüfen:

```sh
git diff --stat styles/resource/images/planetview/   # darf nur _tN.webp und Marker zeigen
```

Achtung: `buildings` überschreibt auch finale Megastruktur-Bilder – nach Lieferung der echten Bilder nicht mehr ohne `--only` laufen lassen. Benötigt PHP-GD mit WebP-Support. Abdeckung (inkl. 512×512 und beider Marker) prüft `tests/php/PlanetViewAssetsTest.php` (`tests/vendor/bin/phpunit`).

## Fallback-Verhalten

- Fehlt ein Tier, wird das höchste vorhandene niedrigere Tier desselben Gebäudes genutzt (Größe folgt dem tatsächlich genutzten Tier); fehlen alle, wird nichts gezeichnet.
- Fehlt `{biom}_{modell}.webp` → `{biom}_0.webp` → `sphere_generic.webp` → keine Kugel.
- Fehlt der passende Marker, wird kein Bauplatz gezeichnet. Der Browser sieht nie eine 404.
- Assets können daher einzeln ausgetauscht werden (gleicher Dateiname), ohne Code-Änderung.

## Cache-Invalidierung (wichtig)

Die Liste vorhandener Dateien wird im Datei-Cache gehalten und **nicht automatisch** invalidiert. Nach jedem Hinzufügen, Entfernen oder Umbenennen von Assets:

```sh
rm -f cache/cache.planetviewAssets.php
```

(oder im Code `Cache::get()->flush('planetviewAssets')`; der Generator macht es selbst). Reines Ersetzen einer bestehenden Datei gleichen Namens braucht keinen Cache-Flush, ggf. aber Browser-Cache leeren.
