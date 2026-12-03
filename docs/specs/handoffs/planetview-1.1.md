# Handoff: Planetview Slice 1.1 – PlanetView-Service + Tests

Spec: `docs/specs/planetview.md` (lies sie vollständig, besonders „Implementation Decisions“ und „Testing Decisions“).
Branch: `feature/planetview` (bereits ausgecheckt). **Nicht committen** – der Orchestrator entscheidet über Commits.

## Ziel

Reiner PHP-Service (keine DB, kein Smarty, kein Dateisystem), der aus Planeten-Eingaben das View-Model der Planetenansicht berechnet, plus Config und PHPUnit-Setup. Dies ist die einzige automatisierte Test-Seam des Features.

## Kontext aus dem Repo

- PHP 8.4 und Composer sind lokal verfügbar (Herd). `composer.json` existiert, hat aber keine Abhängigkeiten; es gibt kein `vendor/` und keine PHP-Tests (`tests/run.js` ist nur ein PhantomJS-Stub).
- Planetenbildnamen entstehen in `PlayerUtil::createPlanet` (`includes/classes/PlayerUtil.class.php` ~Z. 246) aus `includes/PlanetData.php`: Format `<biom>planet<NN>`, z. B. `trockenplanet07`, `dschjungelplanet10`. Biome: `trocken`, `wuesten`, `dschjungel`, `normaltemp`, `wasser`, `eis`, `gas`.
- Klassen liegen unter `includes/classes/` (Konvention `Name.class.php` bzw. `class.Name.php`), Configs z. B. in `includes/`. Wähle einen Ort, der zur Konvention passt; der Service darf keine globalen Spiel-Bootstrap-Abhängigkeiten haben, damit PHPUnit ihn direkt laden kann.
- Gebäude-IDs (Planet): 1, 2, 3, 4, 6, 12, 14, 15, 21, 22, 23, 24, 31, 33, 34, 44.

## Aufgaben

1. PHPUnit als `require-dev` via Composer einrichten, `phpunit.xml(.dist)` anlegen, `vendor/` in `.gitignore` (prüfen, ob schon drin).
2. Config: Slot-Layout (ID → x %, y % – plausible Platzhalterwerte auf der sichtbaren Halbkugel, alle innerhalb eines Kreises), Standard-Tier-Schwellen [1, 5, 10, 15, 20], Overrides für 6, 15, 33 (niedriger), Modelle pro Biom (2–3), Asset-Namenskonvention gemäß Spec.
3. Service mit der im Spec beschriebenen Eingabe/Ausgabe (Asset-Katalog als injizierte Abhängigkeit, z. B. Interface + In-Memory-Implementierung für Tests + Verzeichnis-Implementierung für Produktion; Caching der Produktionsvariante darf in 1.2 erfolgen).
4. Alle Testfälle aus „Testing Decisions“ abdecken.

## Arbeitsweise

Nutze den Skill `mattpocock-skills:tdd` (Skill-Tool) und arbeite strikt red-green-refactor. Tests nur gegen das öffentliche Verhalten des Services.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` läuft grün.
- Keine Änderung an Spiellogik, DB-Schema oder bestehenden Templates.

## Übergabe an Slice 1.2

Wenn fertig: Fülle den Abschnitt „Status von Slice 1.1“ in `docs/specs/handoffs/planetview-1.2.md` aus (erstellte Dateien, öffentliche API des Services mit Signaturen, Config-Ort und -Format, Test-Kommando, Abweichungen von der Spec, offene Punkte/Risiken). Kurz und präzise.
