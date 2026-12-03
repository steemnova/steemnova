# Handoff: Planetview Slice 1.2 – AJAX-Seite `planetview` + Template

Spec: `docs/specs/planetview.md` (Abschnitte „Modul: AJAX-Seite“, „Fallback bei fehlenden Assets“, „Darstellung“).
Branch: `feature/planetview`. **Nicht committen.**

## Ziel

Neue Game-Page `planetview` im AJAX-Window-Modus, die den PlanetView-Service aus 1.1 mit echten Planetendaten füttert und die gestapelten Bild-Ebenen als HTML-Fragment rendert.

## Kontext aus dem Repo

- Game-Pages: `includes/pages/game/Show*Page.class.php`, Basisklasse `AbstractGamePage`. AJAX-Modus über `$this->setWindow('ajax')` (Beispiel: `ShowFleetAjaxPage`, `ShowMessagesPage`). Prüfe, ob neue Seiten irgendwo registriert/erlaubt werden müssen (z. B. in `game.php`).
- Templates: `styles/templates/game/page.*.tpl` (Smarty).
- Bauschleife: `$PLANET['b_building_id']` ist ein serialisiertes Array von `[elementId, level, time, endTime, mode]` (siehe `ShowBuildingsPage::getQueueData`).
- Voraussetzungen: `BuildFunctions::isTechnologieAccessible($USER, $PLANET, $Element)`.
- Gebäudenamen: `$LNG['tech'][$id]`. Sprachdateien unter `language/<lang>/`.
- Assets themeunabhängig unter `styles/resource/images/planetview/` (Ordner anlegen; Platzhalter kommen erst in 1.4 – die Seite muss mit leerem Ordner ohne kaputte Bilder funktionieren).
- Vorhandener Cache-Mechanismus: `includes/classes/Cache*` – für den Asset-Katalog nutzen oder eine einfache, begründete Alternative wählen.

## Aufgaben

1. Produktions-Asset-Katalog (Verzeichnis lesen, gecacht).
2. Page-Klasse: Zugriffsprüfung (eigener Planet, `planet_type = 1`, optionaler Planet-ID-Parameter, sonst aktueller Planet), Eingaben sammeln, Service aufrufen, Template rendern. Fehlerfall ohne Planetendaten.
3. Template: quadratischer Container, Kugel-Ebene, Gebäude-Ebenen absolut in %, z-Index aus View-Model, Daten für Tooltip (Name + Stufe), Link zu `game.php?page=buildings`, CSS-Klasse für „im Bau“ und „Bauplatz“. Minimales CSS (Skalierung bis 90vw) in einer eigenen CSS-Datei unter `styles/resource/css/`.
4. Sprachschlüssel (mind. de/en; andere Sprachen mit englischem Text).

## Arbeitsweise

Nutze den Skill `mattpocock-skills:tdd`. Die Seite selbst ist laut Spec nicht automatisiert getestet; reine Logik, die hier entsteht (z. B. Queue-Parsing, Mapping Planetendaten → Service-Eingaben), soll als testbare Funktion test-first entstehen. Bestehende Tests müssen grün bleiben.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün.
- `php -l` auf allen neuen/geänderten PHP-Dateien fehlerfrei.
- Die Übersicht ist noch nicht verändert (das macht 1.3).

## Übergabe an Slice 1.3

Fülle „Status von Slice 1.2“ in `docs/specs/handoffs/planetview-1.3.md` aus: URL/Parameter der Seite, Struktur des gerenderten HTML (Klassen, data-Attribute), CSS-Datei, Sprachschlüssel, Abweichungen, offene Punkte.

---

## Status von Slice 1.1

**Erledigt, `tests/vendor/bin/phpunit` grün (54 Tests, 176 Assertions).** Nichts committet.

Dateien:
- `includes/classes/PlanetView.class.php` – Service (keine DB/Smarty/FS, kein Bootstrap nötig).
- `includes/classes/PlanetViewAssetCatalog.class.php` – `interface PlanetViewAssetCatalog { has($fileName) }`, `ArrayAssetCatalog(array $fileNames)` (+ `fileNames(): string[]`), `DirectoryAssetCatalog($directory) extends ArrayAssetCatalog` (liest Verzeichnis per `scandir` einmal pro Instanz, **ungecacht**; fehlendes Verzeichnis → leerer Katalog).
- `includes/planetview.config.php` – `return array(...)`; per `require` laden.
- `tests/php/PlanetViewTest.php`, `tests/php/PlanetViewConfigTest.php`, `tests/php/bootstrap.php` (lädt nur die zwei Klassen-Dateien), `phpunit.xml.dist`, `.gitignore` (neu: `vendor/`, `.phpunit.cache/`), `composer.json`/`composer.lock` (`require-dev` phpunit/phpunit ^11).

API:
```php
$service = new PlanetView(array $config, PlanetViewAssetCatalog $catalog);
$view = $service->build($imageName, array $levels /* id => level */, array $queuedElementIds, array $accessibleElementIds);
// $view = [
//   'sphere' => ['biome' => string, 'model' => int, 'image' => ?string, 'zIndex' => 0],
//   'layers' => [ ['elementId' => int, 'image' => ?string, 'x' => num, 'y' => num, 'zIndex' => int,
//                  'level' => int, 'tier' => int(0-5), 'underConstruction' => bool, 'constructionSite' => bool], ... ],
// ]
```
- Eine Ebene pro konfiguriertem Slot (immer alle 16); `image === null` → nichts rendern. Reihenfolge = Config-Reihenfolge, nicht nach z sortiert.
- `zIndex = 1 + round(y*10)`, Kugel hat 0.
- Konstanten: `PlanetView::CONSTRUCTION_SITE = 'construction_site.webp'`, `PlanetView::GENERIC_SPHERE = 'sphere_generic.webp'`, `PlanetView::FALLBACK_BIOME = 'normaltemp'`.
- Bilder sind reine Dateinamen (ohne Pfad); 1.2 muss den Pfad `styles/resource/images/planetview/` voranstellen.

Config-Format: `slots` (id => `['x'=>%, 'y'=>%]`, Platzhalterwerte), `tierThresholds` `[1,5,10,15,20]`, `tierOverrides` (6: `[1,2,3,5,8]`, 15/33: `[1,2,4,6,10]`), `modelsPerBiome` (2–3 je Biom).

Test-Kommando: `tests/vendor/bin/phpunit` (vorher `cd tests && composer install`).

Abweichungen/Entscheidungen:
- Bauplatz auch bei Stufe 0 **in der Bauschleife**, selbst wenn das Gebäude nicht in `accessibleElementIds` steht (`constructionSite = level==0 && (queued || accessible)`).
- Bauplatz ohne Marker-Asset → `image = null` (keine 404). Fehlt auch die generische Kugel → `sphere.image = null`.
- Ungültiger Bildname (auch `NN < 1`, unbekanntes Biom, Großschreibung, Nicht-String) → `normaltemp`, Modell 0.
- Zusätzlich `sphere.zIndex` im View-Model (nicht im Spec, hilfreich fürs Template).

Offen für 1.2: Caching des `DirectoryAssetCatalog` (z. B. `fileNames()` cachen und `ArrayAssetCatalog` daraus bauen); Klassen-Dateien müssen im Spiel per `require` geladen werden (kein Autoloader).
