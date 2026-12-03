# Handoff: Planetview Slice 1b.1 – Service + Config für Megastrukturen

Spec: `docs/specs/planetview.md` (lies sie vollständig, besonders Phase 1b, „Megastrukturen: Bildsprache“, „Gebäude, Slots und Tiers“, „Orbit-Animation“, „Modul: PlanetView-Service“, „Testing Decisions“).
Glossar: `CONTEXT.md` (verwende die Begriffe Megastruktur, Oberflächen-Slot, Orbit-Slot, Tier, Bauplatz konsequent in Code-Kommentaren und Tests).
ADR: `docs/adr/0001-2d-layers-with-animated-orbits.md`.
Phase-1-Stand: `docs/specs/handoffs/planetview-status.md`.
Branch: `feature/planetview`. **Nicht committen** – der Orchestrator entscheidet über Commits.

## Ziel

Der reine PHP-Service `PlanetView` liefert das erweiterte View-Model für Megastrukturen: Slot-Typ (Oberfläche/Orbit), Größe pro Tier, Neigung der Oberflächen-Slots, Bahnparameter der Orbit-Slots, Orbital-Bauplatz. Config entsprechend umbauen. Kein Template/CSS/JS in diesem Slice (das ist 1b.2) – aber das View-Model muss alles enthalten, was 1b.2 zum Rendern und Animieren braucht.

## Kontext aus dem Repo

- Service: `includes/classes/PlanetView.class.php` (Methode `build($imageName, $levels, $queuedElementIds, $accessibleElementIds)` → `['sphere' => …, 'layers' => […]]`). Katalog: `PlanetViewAssetCatalog.class.php`. Eingabe-Aufbereitung: `PlanetViewInput.class.php`. Seite: `includes/pages/game/ShowPlanetviewPage.class.php`.
- Config: `includes/planetview.config.php` (heute `slots` = ID → x/y, `tierThresholds`, `tierOverrides`, `modelsPerBiome`).
- Tests: `tests/php/PlanetViewTest.php`, `PlanetViewConfigTest.php`, `PlanetViewInputTest.php`, `PlanetViewAssetsTest.php`. Kommando: `tests/vendor/bin/phpunit` (ggf. vorher `(cd tests && composer install)`). Code muss auf PHP 7.3 laufen (Spiel-Runtime), Tests laufen auf Host 8.4.
- Template `styles/templates/game/page.planetview.default.tpl` nutzt heute `layer.x/y/zIndex`. Wenn du Felder umbenennst/entfernst, halte das Template **minimal** lauffähig (keine neue Optik – 1b.2 baut es ohnehin neu), oder behalte die Felder für Oberflächen-Slots bei.
- `PlanetViewAssetsTest` prüft echte Asset-Abdeckung im Dateisystem. Der neue Orbital-Marker existiert noch nicht (kommt in 1b.3) – lass den Test für diesen einen Namen vorerst nicht rot werden (z. B. Prüfung erst in 1b.3 ergänzen) und notiere das in der Übergabe.

## Entscheidungen (aus dem Design-Interview, verbindlich)

- Zuordnung: Oberfläche = 1, 2, 3, 6, 12, 14, 22, 23, 24, 31, 33, 44. Orbit = 4 und 15 (innere Bahn), 21 und 34 (äußere Bahn).
- Kugel ~70 % der Szene, zentriert (Wert in Config, damit 1b.2 ihn nutzt). Oberflächen-Slots liegen innerhalb dieser kleineren Kugel – Slot-Positionen neu verteilen (sichtbare Halbkugel, wenig Überlappung bei T1, Platz für T5).
- Größe pro Tier in % der Szenenbreite, konfigurierbar (Standard ca. T1 12 % … T5 22 %), ggf. getrennt für Oberfläche/Orbit. Die Größe folgt dem **tatsächlich verwendeten** Bild (Fallback-Tier) bzw. hat einen eigenen Wert für Bauplatz-Marker.
- Neigung Oberflächen-Slot: aus Position relativ zur Kugelmitte, gedämpft (Faktor ~0,5, konfigurierbar), in Grad; Mitte → 0, links/rechts entgegengesetztes Vorzeichen.
- Orbit: gemeinsame Bahnebene, Ellipse gestaucht (Höhe ≈ 0,35–0,4 × Breite, konfigurierbar), zwei Bahnen mit Radius (% der Szene) und Umlaufzeit (innen ~50 s, außen ~75 s); pro Orbit-Slot ein Phasenversatz. Startphase aus Uhrzeit berechnet der Client – der Service liefert nur die Parameter (keine Zeitabhängigkeit im Service!).
- Bauplatz: Oberfläche → `construction_site.webp`, Orbit → eigener Orbital-Marker (fester Name als Konstante, z. B. `orbital_construction_site.webp`), gleiche Fallback-Logik (fehlt das Asset → kein Bild).
- Für die Bahnlinien braucht 1b.2 die Liste der Bahnen (auch wenn auf einer Bahn noch kein Bau steht) – liefere sie im View-Model.
- Asset-Leinwand der Megastrukturen wird 512×512 (betrifft 1b.3; Service ist davon unabhängig).

Konkretes Feld-/Config-Format entscheidest du; halte es einfach und dokumentiere es im Config-Docblock.

## Arbeitsweise

Nutze den Skill `mattpocock-skills:tdd` (Skill-Tool) und arbeite strikt red-green-refactor. Tests nur gegen das öffentliche Verhalten des Services (und Config-Invarianten in `PlanetViewConfigTest`). Testfälle aus „Testing Decisions“ der Spec abdecken, bestehende Tests anpassen statt löschen, wo sie noch gültiges Verhalten prüfen.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün.
- Config-Test: jedes der 16 Gebäude hat genau einen Slot; Oberflächen-Slots liegen innerhalb der 70-%-Kugel; Orbit-Slots referenzieren existierende Bahnen.
- Seite `planetview` rendert weiterhin ohne Fehler (`php -l`, ggf. Smarty-Smoketest oder curl gegen die Dev-Umgebung `tools/dev-setup.sh`, falls Docker läuft).
- Keine Änderung an Spiellogik oder DB-Schema.

## Übergabe an Slice 1b.2

Wenn fertig: Fülle den Abschnitt „Status von Slice 1b.1“ in `docs/specs/handoffs/planetview-1b.2.md` aus (geänderte Dateien, **exaktes View-Model-Format mit Beispiel**, Config-Format, Test-Kommando + Ergebnis, Abweichungen von der Spec, offene Punkte/Risiken). Kurz und präzise.
