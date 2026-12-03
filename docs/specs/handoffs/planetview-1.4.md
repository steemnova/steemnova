# Handoff: Planetview Slice 1.4 – Platzhalter-Assets + Styleguide

Spec: `docs/specs/planetview.md` (Abschnitte „Gebäude, Slots und Tiers“, „Further Notes“).
Branch: `feature/planetview`. **Nicht committen.**

## Ziel

Die Ansicht ist ohne echte Kunst sofort benutzbar: generierte Platzhalter-Assets für alle Biome/Modelle, alle 16 Gebäude × 5 Tiers und den Bauplatz-Marker, plus ein Styleguide für die KI-Asset-Produktion.

## Aufgaben

1. Ein reproduzierbares Generator-Skript (z. B. PHP mit GD, falls verfügbar mit WebP-Support; sonst begründete Alternative), das alle Platzhalter in die vom Service erwartete Struktur/Namenskonvention unter `styles/resource/images/planetview/` schreibt:
   - Kugeln: je Biom und Modell ein Kreis mit biomtypischer Farbe und Modellnummer, 1200×1200, transparenter Hintergrund.
   - Overlays: pro Gebäude und Tier ein einfaches Icon mit Gebäude-ID und Tier-Nummer (Größe wächst mit Tier).
   - Bauplatz-Marker.
   - Ggf. generische Platzhalterkugel für den Fallback.
2. Styleguide `docs/planetview-assets.md`: Lichtrichtung (oben links), Kamerawinkel, Prompt-Vorlagen (Kugel pro Biom, Gebäude pro Tier), Slot-Schablone (generiertes PNG mit markierten Slot-Positionen aus der Config), Namenskonvention, Auflösung/Format, Hinweis auf Fallback-Verhalten und Cache-Invalidierung des Asset-Katalogs.
3. Cache des Asset-Katalogs nach dem Generieren berücksichtigen (dokumentieren, wie er geleert wird).

## Arbeitsweise

Nutze den Skill `mattpocock-skills:tdd`, wo sinnvoll (z. B. ein Test, dass für jede Config-Kombination ein Asset gemäß Namenskonvention erzeugt bzw. vorhanden ist). Bestehende Tests grün halten.

## Abnahmekriterien

- Alle erwarteten Assets existieren und werden vom Service gefunden (Test).
- `tests/vendor/bin/phpunit` grün.

## Abschluss

Schreibe `docs/specs/handoffs/planetview-status.md` mit dem Gesamtstatus von Phase 1: was fertig ist, wie man es manuell prüft (Schritte), offene Punkte/Risiken, Abweichungen von der Spec über alle Slices hinweg.

---

## Status von Slice 1.3

**Erledigt, `tests/vendor/bin/phpunit` grün (59 Tests, 190 Assertions – unverändert, 1.3 hat keine neue PHP-Logik).** `php -l` sauber, `overview.js` per `node` syntaxgeprüft. Nichts committet.

Geänderte Dateien:
- `styles/templates/game/page.overview.default.tpl` – nur bei `$planet_type == 1` wird das Planetenbild in `<a href="game.php?page=planetview&amp;ajax=1" class="planetview-open" data-title="…">` gewickelt; Bild selbst, Mond-Block und Rest unverändert.
- `scripts/game/overview.js` – Klick auf `a.planetview-open` → `$.fancybox({type:'ajax', …})` (Fancybox 1.3.4; Schließen per Button, Escape, Overlay-Klick; Titel aus `data-title`, per `.text()` HTML-escaped, weil Fancybox den Titel als HTML rendert). `onClosed` blendet `#tooltip` aus. Touch: `touchstart` auf `.planetview-layer` merkt Zeitstempel; folgt innerhalb 1 s ein Klick, zeigt der erste Tap den Tooltip (`.planetview-tapped`), der zweite Tap auf dieselbe Ebene navigiert.
- `styles/templates/game/page.planetview.default.tpl` – Ebenen haben Klasse `tooltip` (vorhandene `scripts/base/tooltip.js`, liest `data-tooltip-content`); `title` durch `aria-label` ersetzt (sonst doppelter Tooltip).
- `styles/resource/css/ingame/planetview.css` – `#tooltip.tip` z-index 1110 (über Fancybox 1101), Hover-Aufhellung, Puls-Animation für `planetview-under-construction` (mit `prefers-reduced-motion`), Bauplatz: `opacity .8` + gestrichelter Bodenring (`::after`).

Wie das Modal geöffnet wird: Übersicht eines Planeten → Klick aufs Planetenbild → AJAX-GET `game.php?page=planetview&ajax=1`, Fragment wird in die Fancybox im Übersichts-DOM eingefügt (kein iframe; Ebenen-Links navigieren daher die Hauptseite). CSS bleibt per `<link>` im Fragment (nicht in `main.header.tpl`).

Manuelle Prüfung:
- Gemacht: Smarty-Render-Smoketest der Übersicht (Original vs. neu, `planet_type` 1 und 3: Link nur bei 1, Bild-Markup identisch) und der Planetview-Seite mit Dummydaten. Themes: Übersichts-Template existiert nur einmal (`styles/templates/game/`), keine Theme-Overrides; einzige theme-spezifische Regel `.planeth img` (nova) greift weiterhin.
- Offen (kein lokaler Server/DB): Modal im Browser öffnen/schließen (Button, Esc, Overlay), Größe/Zentrierung der Fancybox (autoDimensions bei 600px-Szene, Mobile 90vw), Tooltip-Position/Sichtbarkeit über dem Modal, Touch-Verhalten auf echtem Gerät, Puls/Bauplatz-Optik (erst mit Assets aus 1.4 sinnvoll sichtbar), Darstellung in EpicBlueXIII/gow/nova.

Abweichungen: keine funktionalen. TDD-Loop nicht angewandt, da keine testbare PHP-Logik entstand und das Repo keine JS-Testinfrastruktur hat (Spec: UI manuell).

Offene Punkte:
- Bei leerem Asset-Ordner ist die Szene leer – Modal zeigt dann nur eine leere 600px-Fläche (wird durch 1.4 gelöst). Asset-Cache danach leeren (`cache/cache.planetviewAssets.php`)!
- Fancybox misst Inhalt beim Einfügen; da Bilder nachladen, aber die Szene per `padding-top:100%` feste Höhe hat, sollte das passen – im Browser bestätigen.
- `.live`/`.on` mit jQuery 1.8.3 – kompatibel.
