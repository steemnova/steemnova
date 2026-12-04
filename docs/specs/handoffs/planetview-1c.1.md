# Handoff: Planetview Slice 1c.1 – Service + Config für den Coruscant-Stil

Spec: `docs/specs/planetview.md` (lies sie vollständig, besonders Phase 1c, „Megastrukturen: Bildsprache (Coruscant)“, „Gebäude, Slots und Tiers“, „Orbit-Animation“, „Modul: PlanetView-Service“, „Testing Decisions“).
Glossar: `CONTEXT.md` (Stadtknoten, Orbitalring, Netzlinie, Kategorie, Bauplatz – konsequent in Code-Kommentaren und Tests verwenden).
ADR: `docs/adr/0001-procedural-svg-megastructures.md`.
Vorheriger Stand: `docs/specs/handoffs/planetview-1b-status.md` (Commit `4fe3e3f`).
Branch: `feature/planetview`. **Nicht committen** – der Orchestrator entscheidet über Commits.

## Ziel

Der reine PHP-Service `PlanetView` liefert das View-Model für prozedural gezeichnete Megastrukturen: keine Gebäudebilder mehr, stattdessen Kategorie, Projektion der Stadtknoten, Durchmesser pro Tier, Orbitalring-Parameter pro Gebäude, Netzlinien und Kategorie-Farben. Kein Neu-Design von Template/CSS/JS (das ist 1c.2) – aber das View-Model muss alles enthalten, was 1c.2 zum Zeichnen braucht.

## Kontext aus dem Repo

- Service: `includes/classes/PlanetView.class.php`, Katalog `PlanetViewAssetCatalog.class.php` (bleibt für Kugeln), Eingabe `PlanetViewInput.class.php`, Seite `includes/pages/game/ShowPlanetviewPage.class.php` (filtert heute Layer mit `image === null` heraus – das muss weg, Layer haben kein Bild mehr).
- Config: `includes/planetview.config.php` (aktuelles 1b-Format: `scene`, `surfaceSlots`, `orbits`, `orbitSlots`, `sizes`, `tierThresholds`, `tierOverrides`, `modelsPerBiome`; Docblock beschreibt es).
- Tests: `tests/php/PlanetViewTest.php`, `PlanetViewConfigTest.php`, `PlanetViewInputTest.php`, `PlanetViewAssetsTest.php`. Kommando: `tests/vendor/bin/phpunit`. Code muss auf PHP 7.3 laufen, Tests laufen auf Host 8.4.
- `PlanetViewAssetsTest` prüft heute Gebäude-/Marker-Bilder. Gebäude-Assets entfallen – entferne die Gebäude-/Marker-Prüfungen (Kugel-Prüfungen bleiben). **Die WebP-Dateien selbst und den Generator nicht anfassen** (Aufräumen ist 1c.3).
- Template `styles/templates/game/page.planetview.default.tpl` + `scripts/game/overview.js` erwarten heute Bild-Layer. Halte die Seite **minimal lauffähig** (darf vorübergehend nur Kugel + ggf. einfache Platzhalter-Kreise zeigen; keine PHP-/JS-Fehler) – 1c.2 baut die Szene neu.

## Entscheidungen (verbindlich, siehe Spec)

- Oberfläche (Stadtknoten): 1, 2, 3, 6, 12, 14, 22, 23, 24, 31, 33, 44. Orbit (je ein eigener Orbitalring): 4, 15, 21, 34.
- Kategorien + Farben in der Config: Rohstoffe (1, 2, 3) amber, Energie (4, 12) gelb-weiß, Lager (22–24) gedämpftes Amber, Produktion (14, 15, 21, 33) orange-rot, Forschung (6, 31) cyan, Militär (44) rot, Allianz (34) violett. Warme Grundpalette, Hex-Werte wählst du.
- Stadtknoten: Durchmesser pro Tier in % der Szene (ca. T1 6 → T5 20) und für den Bauplatz; Projektion: Stauchung = √(1 − r²) mit r = Abstand zur Kugelmitte / Kugelradius, Drehwinkel radial (Konvention wählen, dokumentieren, testen); z-Index aus y.
- Orbitalring pro Gebäude: Radius (% der Szene, Ring darf nicht aus der Szene ragen, außerhalb der Kugel), Stauchung (~0,35–0,4), Neigung (Grad, leicht unterschiedlich je Ring), Umlaufzeit, Phasenversatz, Anzahl Verkehrs-Lichtpunkte pro Tier (aus Config).
- Netz: Nachbarschaftspaare in der Config (sinnvolles Netz über die 12 Oberflächen-Slots, jedes Gebäude mit 1–3 Nachbarn); Ausgabe nur Paare, deren beide Enden Stufe ≥ 1 haben.
- Sichtbarkeit: Stufe 0 ohne erfüllte Voraussetzungen und nicht in der Bauschleife → **keine** Megastruktur im View-Model. Stufe 0 mit Voraussetzungen oder in der Bauschleife → Bauplatz. Bauschleife → `underConstruction`.
- Kugel-Logik (Biom/Modell/Fallback/Asset-Katalog) bleibt unverändert.
- Slot-Positionen dürfen bleiben oder neu verteilt werden (Überlappung ist erlaubt, Feinabstimmung macht 1c.3 visuell).

Konkretes Feld-/Config-Format entscheidest du; halte es einfach und dokumentiere es im Config-Docblock.

## Arbeitsweise

Nutze den Skill `mattpocock-skills:tdd` (Skill-Tool) und arbeite strikt red-green-refactor. Tests nur gegen das öffentliche Verhalten des Services (und Config-Invarianten in `PlanetViewConfigTest`). Testfälle aus „Testing Decisions“ der Spec abdecken; obsolete Tests (Gebäudebilder, Tier-Bild-Fallback, Marker, Neigung) entfernen bzw. ersetzen.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün.
- Config-Test: jedes der 16 Gebäude hat genau einen Slot und eine Kategorie; Stadtknoten liegen in der Kugel; Orbitalringe liegen außerhalb der Kugel und innerhalb der Szene; Netzpaare referenzieren nur Oberflächen-Gebäude.
- Seite `planetview` rendert ohne PHP-Fehler (curl gegen Dev-Umgebung `tools/dev-setup.sh`, falls Docker läuft, sonst Smarty-Smoketest).
- Keine Änderung an Spiellogik oder DB-Schema.

## Übergabe an Slice 1c.2

Wenn fertig: Fülle den Abschnitt „Status von Slice 1c.1“ in `docs/specs/handoffs/planetview-1c.2.md` aus (geänderte Dateien, **exaktes View-Model-Format mit Beispiel**, Projektions-Konvention (Einheit/Richtung des Drehwinkels), Config-Format, Test-Kommando + Ergebnis, Abweichungen, offene Punkte). Kurz und präzise.
