# Handoff: Planetview Slice 1d.2 – Urbanisierung zeichnen, Feinschliff, Doku

Spec: `docs/specs/planetview.md` (Phase 1d, „Urbanisierung“, „Megastrukturen: Bildsprache (Coruscant)“).
Glossar: `CONTEXT.md`. ADR: `docs/adr/0001-procedural-svg-megastructures.md`.
Stilreferenz: `~/Downloads/Coruscant-EotE.webp` (per `dwebp` in ein eigenes Temp-Verzeichnis konvertieren, mit dem Read-Tool ansehen). Charakteristisch: dunkle, bräunlich-schwarze Stadtoberfläche mit feinem rötlich-amber Lichterteppich, viele kleine und wenige große Ring-Komplexe, feine gerade Lichtlinien, Wolkenbänder schimmern durch, heller Atmosphärenrand.
Branch: `feature/planetview`. **Nicht committen.**

## Ziel

Die Szene zeichnet die Urbanisierung aus dem View-Model (1d.1): Stadt-Tönung, Nebenknoten, feines Liniennetz, Lichterteppich – so, dass ein voll urbanisierter Planet deutlich nach der Coruscant-Referenz aussieht, ein frischer Planet schon erste Stadt um seine Knoten zeigt, und Stadtknoten/Netzlinien/Orbitalringe die hellsten Elemente bleiben.

## Kontext aus dem Repo

- Renderer `PlanetviewScene` in `scripts/game/overview.js` (SVG-Ebenen `.planetview-svg-back/-city/-glow/-hit`, Clip `#planetview-sphere-clip`, Tier-Regeln `PLANETVIEW_TIERS`, Glyphen `PLANETVIEW_GLYPHS`, Filter in `defineFilters`), Template `styles/templates/game/page.planetview.default.tpl` (View-Model als JSON in `data-scene`), CSS `styles/resource/css/ingame/planetview.css`. ES5, jQuery 1.8 (Klassen-Selektoren greifen nicht auf SVG).
- Dev-Umgebung `tools/dev-setup.sh`; Skripte `/tmp/pvpw/seed.sh`, `snap.sh`, `pv.js`, `touch.js` (siehe Status 1c bzw. 1d.1 unten).

## Aufgaben

1. **Zeichnen** (Reihenfolge von unten nach oben, alles auf die Kugel geclippt außer Gas-Lichtclustern, falls sinnvoll): Stadt-Tönung (nicht deckend, Atmosphärenrand frei, Wolken schimmern durch – z. B. `multiply`/dunkler Verlauf mit weichen Kanten aus der Nebenknoten-Dichte), Lichterteppich (feines Funkeln, statisch oder sehr ruhig; `prefers-reduced-motion` → statisch), Liniennetz, Nebenknoten – alles unterhalb der Stadtknoten und deutlich schwächer. Gas-Modus ohne Tönung. Performance: kein Ruckeln der Verkehrs-Animation (Urbanisierung nicht pro Frame neu zeichnen).
2. **Visuelle Abstimmung** auf allen 7 Biomen bei ca. 5 %, 40 % und 100 % Bebauung (Seed-Skript nutzen), Screenshots mit dem Read-Tool ansehen und mit der Referenz vergleichen; Config-Werte (Exponent, Anzahl, Helligkeiten, Tönungsstärke) und Renderer iterativ anpassen. Bei 100 % nur minimale Natur sichtbar; helle Biome (eis, wuesten) sollen genauso „städtisch“ wirken wie dunkle.
3. **Doku:** Spec knapp nachziehen, falls Verhalten abweicht; ADR um einen Absatz ergänzen (Urbanisierung prozedural, Service berechnet Verteilung); Styleguide `docs/planetview-assets.md` um das Urbanisierungs-Vokabular und die Config-Stellschrauben ergänzen; Slot-Schablone nur neu erzeugen, falls sie davon profitiert.

## Arbeitsweise

PHP-Änderungen per `mattpocock-skills:tdd`. UI manuell und so echt wie möglich (Playwright gegen Dev-Umgebung). Bestehende Interaktion (Tooltip, Klick, Touch, Pause, reduzierte Bewegung, Mehrfachöffnen) danach mit `pv.js`/`touch.js` erneut prüfen.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün, `php -l`, `node --check` sauber, keine JS-/HTTP-Fehler.
- Screenshots: alle Biome bei 5/40/100 % (Kontaktbogen), Pfade im Status.
- Keine Kugel-Datei verändert.

## Abschluss

Schreibe `docs/specs/handoffs/planetview-1d-status.md` mit dem Gesamtstatus von Phase 1d (Format wie `planetview-1c-status.md`): was fertig ist, wie man es manuell prüft, was tatsächlich geprüft wurde (Screenshot-Pfade), offene Punkte/Risiken, Abweichungen von der Spec.

---

## Status von Slice 1d.1

**Fertig, nicht committet.** `tests/vendor/bin/phpunit`: OK (108 Tests), `php -l` und `node --check` sauber, `pv.js` ohne Fehler, Modal-Titel per Playwright geprüft (`/tmp/pvpw/out/1d1-title.png`).

**Geänderte Dateien:** `includes/classes/PlanetView.class.php` (Urbanisierung + PRNG-Klasse `PlanetViewRandom` in derselben Datei), `includes/classes/PlanetViewInput.class.php`, `includes/pages/game/ShowPlanetviewPage.class.php`, `includes/planetview.config.php`, `styles/templates/game/page.planetview.default.tpl` (`data-title` = `$planetTitle`), `scripts/game/overview.js` (nur Titel-Übernahme in `onComplete`), `language/*/INGAME.php` (`pv_title_built`), Tests `tests/php/PlanetViewUrbanizationTest.php` (neu), `PlanetViewInputTest.php`, `PlanetViewTest.php` (Test-Config um `urbanization` ergänzt).

**Signatur:** `build($imageName, $levels, $queued, $accessible, array $urbanization = array())` mit `planetId`, `fieldsUsed`, `fieldsMax`. `PlanetViewInput::fromPlanet(..., $fieldsMax = 0)` liefert `urbanization` (planetId aus `id`, fieldsUsed aus `field_current`); die Seite übergibt `CalculateMaxPlanetFields($planet)`.

**View-Model** `urbanization` (auch in `sceneJson` → `data-scene`, Schlüssel `urbanization`), alle Längen in % der Szene:
```json
{"degree":0.01,"strength":0.1,"gas":true,"tint":false,
 "nodes":[{"x":47.86,"y":37.4,"size":1.44,"brightness":0.268}, ...],
 "lines":[{"x1":47.86,"y1":37.4,"x2":44.69,"y2":37.47}, ...]}
```
- `degree` 0..1 (Grad), `strength` = degree^exponent, `gas` (Biom gas), `tint` = !gas.
- `nodes`: x/y Mittelpunkt, `size` = Durchmesser, `brightness` = Deckkraft 0..1 (bei Gas bereits × gasFactor). Reihenfolge = Wachstumsreihenfolge (nahe Stadtknoten zuerst).
- `lines`: Endpunkte; Nebenknoten ↔ nächste Nachbarn und Nebenknoten ↔ nächster gebauter Stadtknoten, jeweils ≤ `lineLength`. Keine eigene Helligkeit – Client leitet sie z. B. aus `strength` ab (bei Gas × gasFactor selbst anwenden, `gas`-Flag nutzen).
- Mengen (Standard-Config): 5 % → 40 Knoten/68 Linien, 40 % → 114/162, 100 % → 180/245.

**Tönung:** keine eigenen Flecken. Gedacht: Client zeichnet bei `tint` pro Nebenknoten einen großen weichen dunklen Fleck (z. B. Radius 4–6 % mit radialem Verlauf, Deckkraft ∝ `strength`) in eine eigene, auf die Kugel geclippte Gruppe – die Nebenknoten sind die Dichtequelle. Die Naturflecken bleiben frei, weil dort keine Nebenknoten liegen.

**Algorithmus:** xorshift32, Seed = Planeten-ID. Feste Kandidatenmenge (`maxNodes` Punkte gleichverteilt in der Scheibe mit Radius `coverage`·Kugelradius, ohne `natureSpots` Naturflecken), sortiert nach Abstand zum nächsten gebauten Stadtknoten (ohne gebaute: Kugelmitte) + Jitter; `round(maxNodes·strength)` Kandidaten werden genommen. Dadurch: höherer Grad enthält alle Knoten des niedrigeren (getestet); Bau eines neuen Stadtknotens ändert die Reihenfolge (Stadt „springt“ dann leicht).

**Config** `urbanization`: `exponent` 0.5, `maxNodes` 180, `coverage` 0.96, `natureSpots` 5, `natureRadius` 0.12 (Anteil Kugelradius), `nodeSize` [0.5, 1.6], `nodeBrightness` [0.2, 0.6], `lineLength` 8, `linesPerNode` 2, `gasFactor` 0.5 – dokumentiert im Config-Docblock.

**Seed-Skript:** `/tmp/pvpw/seed.sh full|fresh|mid <image> [prozent]` setzt jetzt `field_current` (Summe der Gebäudestufen oder `prozent` von `field_max`; Terraformer-Bonus ignoriert, daher Anzeige leicht abweichend, z. B. 40 → „Bebauung 40 %“). `/tmp/pvpw/curl1d1.sh` (curl-Login + Seite), `/tmp/pvpw/title.js` (Modal-Titel).

**Abweichungen:** Titel kommt aus der geladenen Seite: `overview.js` ersetzt in `onComplete` den vorläufigen Titel des Übersichts-Links (nur Name) durch `data-title` der Seite – kurz sichtbar ist zuerst „Planetenansicht: Name“. Englisch: „Built-up N %“.

**Offen:** Abdeckung 90–95 % nur grob getestet (Raster, Nebenknoten-Radius 6 → > 85 % und < 100 %); visuell in 1d.2 mit Tönungsradius abstimmen. `degree`/`strength` ungerundet im JSON. Szene ignoriert `urbanization` noch.
