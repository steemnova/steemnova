# Planetview – Status Phase 1

Stand: Slices 1.1–1.4 erledigt, alles uncommittet auf `feature/planetview`.
`tests/vendor/bin/phpunit`: **OK (63 Tests, 308 Assertions)**.

## Fertig

| Slice | Inhalt | Wichtige Dateien |
|---|---|---|
| 1.1 | PlanetView-Service (View-Model, Tiers, Fallbacks, z-Order), Asset-Katalog, Config, PHPUnit-Setup | `includes/classes/PlanetView.class.php`, `PlanetViewAssetCatalog.class.php`, `includes/planetview.config.php`, `tests/php/*`, `phpunit.xml.dist`, `composer.json` |
| 1.2 | Seite `game.php?page=planetview` (AJAX), Zugriffsprüfung, Eingabe-Aufbereitung, gecachter Katalog, Template/CSS, Sprachschlüssel | `includes/pages/game/ShowPlanetviewPage.class.php`, `includes/classes/PlanetViewInput.class.php`, `includes/classes/cache/builder/PlanetviewAssetBuildCache.class.php`, `styles/templates/game/page.planetview.default.tpl`, `styles/resource/css/ingame/planetview.css`, `language/*/INGAME.php` |
| 1.3 | Modal in der Übersicht (Fancybox), Tooltips, Touch (Tap = Tooltip, 2. Tap = Navigation), „Im Bau“-Puls, Bauplatz-Optik | `page.overview.default.tpl`, `scripts/game/overview.js`, Template/CSS |
| 1.4 | Platzhalter-Generator, 100 Platzhalter-Assets (WebP), Slot-Schablone, Styleguide, Abdeckungstest | `tools/generate-planetview-placeholders.php`, `styles/resource/images/planetview/*.webp`, `docs/planetview-assets.md`, `docs/planetview-slot-template.png`, `tests/php/PlanetViewAssetsTest.php` |

Assets (1.4): 18 Biom-Kugeln (Modelle 0-basiert) + `sphere_generic.webp` (je 1200×1200) + 80 Overlays (16 Gebäude × 5 Tiers, 256×256) + `construction_site.webp` = 100 Dateien, ca. 730 KB gesamt. GD hatte WebP-Support, daher keine Alternative nötig.

## Manuelle Prüfung

1. `(cd tests && composer install) && tests/vendor/bin/phpunit` → grün.
2. Falls Assets fehlen: `php tools/generate-planetview-placeholders.php` (leert den Cache selbst), sonst `rm -f cache/cache.planetviewAssets.php`.
3. Einloggen, Übersicht eines **Planeten** öffnen, Planetenbild klicken → Modal mit Kugel (Biomfarbe/Modell beschriftet) und Overlays (ID + Tier) für gebaute Gebäude.
4. Schließen per Button, Esc, Klick aufs Overlay.
5. Hover über Gebäude → Tooltip „Name (Stufe N)“ über dem Modal; Klick → Gebäudeseite.
6. Gebäude in Bauschleife setzen → Ebene pulsiert; nicht gebautes, baubares Gebäude → gelber Bauplatz-Marker.
7. Mond auswählen → Bild nicht klickbar; `game.php?page=planetview&planetID=<fremde ID>` → Fehlermeldung.
8. Mobilgerät: erster Tap Tooltip, zweiter Tap navigiert.
9. Themes EpicBlueXIII, gow, nova durchklicken.
10. Asset einzeln löschen (z. B. `1_t5.webp`), Cache leeren → Stufe-20-Mine zeigt `1_t4.webp`.

Bisher nur per Unit-Tests und Smarty-Render-Smoketests mit Dummydaten geprüft – **Schritte 3–10 wurden noch nie im laufenden Spiel ausgeführt** (kein lokaler Server/DB).

## Offene Punkte / Risiken

- **Keine Browser-/Spielprüfung** bisher (s. o.): Fancybox-Größe/Zentrierung, Tooltip-z-Index, Touch, Theme-Darstellung.
- **Asset-Cache wird nicht automatisch invalidiert**; nach Asset-Änderungen `cache/cache.planetviewAssets.php` löschen (dokumentiert im Styleguide, Generator macht es selbst).
- **Slot-Positionen sind Platzhalter**: bei 16 % Overlay-Breite überlappen sich viele Slots stark (siehe Slot-Schablone); mit echten Assets Positionen/Größe nachjustieren.
- Generator überschreibt vorhandene Dateien – nicht laufen lassen, wenn schon echte Kunst im Ordner liegt (oder vorher sichern).
- `styles/resource/images/planetview/` war in 1.2 untracked; beim Commit Assets mit aufnehmen. `tools/` ist neu; das Skript bricht bei Nicht-CLI ab, liegt aber im Webroot.
- Bei Nicht-AJAX-Aufruf der Seite läuft die Ressourcenberechnung der Basisklasse (wie bei anderen AJAX-Seiten).

## Abweichungen von der Spec (alle Slices)

- 1.1: Bauplatz auch bei Stufe 0 in der Bauschleife ohne erfüllte Voraussetzungen; ungültige Bildnamen → `normaltemp`, Modell 0; zusätzliches `sphere.zIndex`.
- 1.1/1.4: Kugelmodelle sind **0-basiert** (`{biom}_0.webp` …); Spec-Namenskonvention nennt keine Basis.
- 1.2: CSS wird vom Fragment per `<link>` eingebunden statt im Header.
- 1.3: Tooltip über vorhandenes `tooltip.js`, `title` → `aria-label`. TDD nicht angewendet (keine testbare PHP-Logik, keine JS-Testinfrastruktur).
- 1.4: Overlays haben feste 256×256-Leinwand; „Größe wächst mit Tier“ wird innerhalb der Leinwand umgesetzt, weil das CSS alle Ebenen auf gleiche Breite skaliert. Zusätzlich zur Spec ein Test, der die echte Asset-Abdeckung prüft (liest das Dateisystem, nicht nur die Service-Seam). Spec nennt „1 Kugel pro Biom“ im Slice-Text, umgesetzt sind alle Modelle laut Config (18).

## Nachtrag: lokale Testumgebung

- `tools/dev-setup.sh` startet PHP 7.3 + Apache (offizielles `php:7.3-apache`) und MariaDB 11.4 (offizielles Image) per `docker-compose.dev.yml`, installiert das Spiel automatisch (Login `admin`/`admin`) unter http://127.0.0.1:8000. `seed` setzt Gebäudestufen auf Planet 1, `reset` installiert neu, `stop` hält an.
- PHPUnit liegt jetzt als 9.6 in einem eigenen Composer-Projekt unter `tests/`. Grund: `includes/common.php` lädt `vendor/autoload.php`, wodurch PHPUnit 11 (PHP ≥ 8.2) im Root-`vendor/` das Spiel auf PHP 7.3 lahmgelegt hätte. Tests laufen auf Host (8.4) und Container (7.3) grün.
- Smoke-Test per curl bestanden: Übersicht mit Modal-Link, `planetview` liefert Kugel + Ebenen mit korrekten Tiers, fremde Planeten-ID wird abgelehnt. Browser-Prüfung (Modal, Tooltips, Touch, Themes) steht weiterhin aus.
