# Handoff: Planetview Slice 1d.1 – Urbanisierung: Service, Config, Seite

Spec: `docs/specs/planetview.md` (lies sie vollständig, besonders Phase 1d, „Urbanisierung“, „Modul: PlanetView-Service“, „Testing Decisions“).
Glossar: `CONTEXT.md` (Urbanisierungsgrad, Nebenknoten, Stadtknoten, Netzlinie – konsequent verwenden).
ADR: `docs/adr/0001-procedural-svg-megastructures.md`.
Vorheriger Stand: `docs/specs/handoffs/planetview-1c-status.md` (Commit `babf6f2`).
Branch: `feature/planetview`. **Nicht committen** – der Orchestrator entscheidet über Commits.

## Ziel

Der reine PHP-Service `PlanetView` liefert zusätzlich die Urbanisierung: Grad, Darstellungsstärke, Gas-Modus, deterministische Nebenknoten und feines Liniennetz mit Häufung um gebaute Stadtknoten. Die Seite liest die Felddaten ein und zeigt „Bebauung N %“ im Modal-Titel. Das Zeichnen ist 1d.2 – die Szene darf die neuen Daten vorerst ignorieren, muss aber fehlerfrei bleiben.

## Kontext aus dem Repo

- Service `includes/classes/PlanetView.class.php` (`build(...)` → `scene`, `sphere`, `categories`, `megastructures`, `network`), Eingabe-Aufbereitung `includes/classes/PlanetViewInput.class.php`, Seite `includes/pages/game/ShowPlanetviewPage.class.php` (`loadPlanet` liefert die Planetenzeile inkl. `id`, `field_current`, `field_max`), Config `includes/planetview.config.php`.
- Maximalfelder: `CalculateMaxPlanetFields($planet)` in `includes/GeneralFunctions.php` (inkl. Terraformer/Mondbasis, nutzt `global $resource`). Der Service darf keine Spiel-Globals nutzen → Maximalfelder in der Seite/Input berechnen und als Zahl übergeben.
- Modal-Titel: entsteht heute aus `data-title` im Template (`$LNG.pv_title`: Planetenname) und wird in `scripts/game/overview.js` per `.text()` in die Fancybox gesetzt. Sprachdateien `language/*/INGAME.php` (Schlüssel `pv_*`; de/en pflegen, übrige mit englischem Text).
- Tests: `tests/php/PlanetView*Test.php`, Kommando `tests/vendor/bin/phpunit`. Code muss auf PHP 7.3 laufen. Dev-Umgebung `tools/dev-setup.sh` (http://127.0.0.1:8000, admin/admin); Seed-/Screenshot-Skripte unter `/tmp/pvpw` (`seed.sh`, `snap.sh`, `pv.js`) – ggf. `seed.sh` so erweitern, dass `field_current` passend gesetzt wird.

## Entscheidungen (verbindlich, siehe Spec)

- Grad = `field_current / maxFields`, auf 0..1 begrenzt; `maxFields <= 0` → 0.
- Darstellungsstärke = Grad ^ Exponent (Config, Standard 0,5).
- Nebenknoten: Anzahl wächst monoton mit der Darstellungsstärke (Maximum in Config, so wählen, dass SVG performant bleibt – Richtwert ≤ ~200); jeder mit x, y (% der Szene, innerhalb der Kugel), Größe, Helligkeit. Verteilung wächst von gebauten Stadtknoten aus (Häufung um sie, mit steigender Stärke Ausbreitung in die Fläche); bei 100 % ~90–95 % der sichtbaren Kugel abgedeckt, kleine Naturflecken bleiben (z. B. über ein deterministisches „Natur-Ausschluss“-Muster).
- Liniennetz: dünne Linien zwischen nahen Nebenknoten und zu benachbarten Stadtknoten (Endpunkte im View-Model).
- Stadt-Tönung: Der Service liefert, was der Client für die Tönung braucht (z. B. Stärke + die Nebenknoten als Dichtequelle, oder eigene Tönungs-Flecken) – du entscheidest und dokumentierst es.
- Determinismus: eigener, seedbarer PRNG (z. B. mulberry32/xorshift in PHP, nicht `mt_rand` mit globalem Zustand); Seed = Planeten-ID. Gleiche Eingaben → identisches Ergebnis; Nebenknoten bei höherem Grad sollten die bei niedrigerem Grad möglichst enthalten (Stadt wächst, springt nicht) – mindestens anstreben, ideal testen.
- Gasriesen (Biom `gas`): Gas-Modus, keine Tönung, Nebenknoten/Linien schwächer (Faktor in Config).
- Ohne gebaute Stadtknoten, aber mit Grad > 0 (z. B. nur Orbit-Gebäude): Urbanisierung trotzdem um die Kugelmitte bzw. deterministische Startpunkte wachsen lassen.
- Titel: „Planetenansicht: {Name} · Bebauung {N} %“ (gerundet), neuer Sprachschlüssel.

Konkretes Feld-/Config-Format entscheidest du; halte es einfach und dokumentiere es im Config-Docblock. Service-Signatur darf erweitert werden (z. B. Planeten-ID, belegte/maximale Felder als zusätzliche Parameter oder ein Eingabe-Array) – `PlanetViewInput` entsprechend anpassen und testen.

## Arbeitsweise

Nutze den Skill `mattpocock-skills:tdd` (Skill-Tool) und arbeite strikt red-green-refactor. Tests nur gegen öffentliches Verhalten. Testfälle aus „Testing Decisions“ (Urbanisierung) abdecken.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün, `php -l` sauber, `node --check scripts/game/overview.js` sauber.
- Seite `planetview` rendert ohne Fehler (curl gegen Dev-Umgebung), Modal-Titel zeigt Bebauung.
- Keine Änderung an Spiellogik oder DB-Schema.

## Übergabe an Slice 1d.2

Wenn fertig: Fülle den Abschnitt „Status von Slice 1d.1“ in `docs/specs/handoffs/planetview-1d.2.md` aus (geänderte Dateien, **exaktes View-Model-Format der Urbanisierung mit Beispiel**, wie die Tönung gedacht ist, Config-Format, Seed-Skript-Änderungen, Test-Ergebnis, Abweichungen, offene Punkte). Kurz und präzise.
