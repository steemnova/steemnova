# Handoff: Planetview Slice 1.3 – Modal-Integration in der Übersicht

Spec: `docs/specs/planetview.md` (Abschnitt „Modul: Übersicht / Modal“, User Stories 1–3, 13–18).
Branch: `feature/planetview`. **Nicht committen.**

## Ziel

Klick auf das Planetenbild in der Übersicht öffnet die Seite `planetview` (aus 1.2) per Fancybox als Modal, inklusive Tooltips, Touch-Verhalten, Klick-Navigation und Bau-Markierung.

## Kontext aus dem Repo

- Übersicht: `includes/pages/game/ShowOverviewPage.class.php`, Template `styles/templates/game/page.overview.default.tpl` (Planetenbild ~Z. 100; Mondbild ~Z. 96 bleibt unverändert).
- Bereits eingebunden: `scripts/base/jquery.fancybox.js`, `jquery.ui.js`, `tooltip.js` (prüfe in `styles/templates/game/main.header.tpl`, wie Fancybox/Tooltips bisher benutzt werden, und folge dem Muster). Seiten-JS liegt unter `scripts/game/` (z. B. `overview.js`).
- Monde (`planet_type = 3`) bekommen keinen Klick-Handler.

## Aufgaben

1. Planetenbild in der Übersicht klickbar machen (nur bei Planeten), Fancybox lädt die AJAX-Seite. Schließen per Button, Escape, Klick außerhalb.
2. CSS-Datei aus 1.2 einbinden, falls nötig.
3. Tooltips (Name + Stufe) mit vorhandener Lib; Touch: erster Tap Tooltip, zweiter Tap navigiert.
4. „Im Bau“-Hervorhebung per CSS (z. B. Puls/Rahmen), Bauplatz-Marker-Darstellung.
5. In allen drei Themes (`EpicBlueXIII`, `gow`, `nova`) prüfen, dass nichts kaputtgeht (Template-Overrides pro Theme? prüfen).

## Arbeitsweise

Nutze den Skill `mattpocock-skills:tdd` dort, wo testbare Logik entsteht; UI-Verhalten ist laut Spec manuell zu prüfen – beschreibe die manuelle Prüfung, die du gemacht hast bzw. die noch nötig ist (falls kein lokaler Server läuft, sag das ehrlich). Bestehende Tests grün halten.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün, `php -l` sauber.
- Moon- und sonstige Übersichtselemente unverändert.

## Übergabe an Slice 1.4

Fülle „Status von Slice 1.3“ in `docs/specs/handoffs/planetview-1.4.md` aus: geänderte Dateien, wie das Modal geöffnet wird, manuelle Prüfung (gemacht / offen), Abweichungen, offene Punkte.

---

## Status von Slice 1.2

**Erledigt, `tests/vendor/bin/phpunit` grün (59 Tests, 190 Assertions).** `php -l` sauber auf allen neuen/geänderten PHP-Dateien. Nichts committet, Übersicht unverändert.

Dateien:
- `includes/pages/game/ShowPlanetviewPage.class.php` – Page (AJAX-Window, Konstanten `ASSET_DIRECTORY = 'styles/resource/images/planetview'`, `CACHE_KEY = 'planetviewAssets'`). Lädt die PlanetView-Klassen per `require_once`. Keine Registrierung nötig (`game.php` löst `page=planetview` → `ShowPlanetviewPage` automatisch auf).
- `includes/classes/PlanetViewInput.class.php` – reine Logik, test-first: `canView($planet, $userId)`, `queuedElementIds($serializedQueue)`, `fromPlanet($planet, $resource, $elementIds, callable $isAccessible)`. Tests: `tests/php/PlanetViewInputTest.php` (Bootstrap erweitert).
- `includes/classes/cache/builder/PlanetviewAssetBuildCache.class.php` – Builder für den vorhandenen `Cache` (Datei-Cache `cache.planetviewAssets.php`), liefert `DirectoryAssetCatalog::fileNames()`; die Page baut daraus `ArrayAssetCatalog`.
- `styles/templates/game/page.planetview.default.tpl`, `styles/resource/css/ingame/planetview.css`.
- `language/*/INGAME.php` – Sprachschlüssel (s. u.).
- `styles/resource/images/planetview/` lokal angelegt, aber leer (von git nicht getrackt; 1.4 legt Dateien hinein).

URL: `game.php?page=planetview` (aktueller Planet) bzw. `game.php?page=planetview&planetID=<id>`. Zugriff nur bei eigenem Planeten mit `planet_type = 1` (fremde ID per SQL mit `id_owner`, `planet_type = 1`, `destruyed = 0`); sonst `printMessage($LNG['pv_not_available'])` → `error.default.tpl` im AJAX-Layout, ohne Planetendaten. Ist der aktuelle Planet ein Mond, gibt es ebenfalls die Fehlerantwort.

Gerendertes HTML (Fragment, `layout.ajax.tpl`, kein `<html>`):
```html
<link rel="stylesheet" href="./styles/resource/css/ingame/planetview.css">
<div class="planetview" data-title="Planetenansicht: <Planetname>">
  <div class="planetview-scene">
    <img class="planetview-sphere" src="styles/resource/images/planetview/<sphere>" style="z-index:0" data-biome=".." data-model="..">   <!-- nur wenn Bild vorhanden -->
    <a href="game.php?page=buildings" class="planetview-layer [planetview-under-construction] [planetview-construction-site]"
       style="left:X%;top:Y%;z-index:Z" data-element-id data-name data-level data-tier data-tooltip-content="Name (Stufe N)" title="Name (Stufe N)">
      <img src="styles/resource/images/planetview/<datei>" alt="Name">
    </a> ...
  </div>
</div>
```
- Ebenen mit `image === null` werden serverseitig weggelassen (keine kaputten Bilder bei leerem Ordner – dann ist die Szene leer).
- x/y = Mittelpunkt des Slots (`transform: translate(-50%,-50%)`), Ebenenbreite pauschal 16 % der Szene.
- CSS: Container 600px, `max-width: 90vw`, quadratisch per `padding-top:100%`. „Im Bau“ derzeit nur gestrichelte Outline, Bauplatz `opacity: .8` – 1.3 soll das ausbauen (Puls etc.).

Sprachschlüssel (alle 8 Sprachen; de deutsch, sonst englisch): `pv_title` (Planetenansicht / Planet view), `pv_tooltip` (`'%s (Stufe %d)'` / `'%s (Level %d)'`, im Template per `sprintf`), `pv_not_available`.

Abweichungen/Entscheidungen:
- CSS liegt unter `styles/resource/css/ingame/planetview.css` und wird vom Template selbst per `<link>` eingebunden (nicht im Header) – 1.3 kann es stattdessen in `main.header.tpl` aufnehmen.
- Tooltip steht in `title` + `data-tooltip-content`; 1.3 entscheidet, welche Tooltip-Lib-Konvention genutzt wird.
- Modal-Titel liegt als `data-title` am Container.

Offene Punkte:
- **Asset-Cache wird nie automatisch invalidiert.** Nach dem Hinzufügen/Ersetzen von Assets (1.4!) muss `cache/cache.planetviewAssets.php` gelöscht werden (bzw. `Cache::get()->flush('planetviewAssets')`). Sonst bleibt ein früher leerer Katalog bestehen.
- Seite nur per Smarty-Render-Smoketest mit Dummydaten geprüft; kein Test im laufenden Spiel (kein lokaler Server/DB). Zugriffsprüfung im echten Spiel manuell prüfen.
- Bei Nicht-AJAX-Aufruf läuft wie bei `ShowFleetAjaxPage` die Ressourcenberechnung des aktuellen Planeten (Konstruktor der Basisklasse).

