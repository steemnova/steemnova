# Handoff: Planetview Slice 1b.2 – Szene: Megastrukturen, Orbits, Animation

Spec: `docs/specs/planetview.md` (Phase 1b, „Darstellung“, „Megastrukturen: Bildsprache“, „Orbit-Animation“, „Modul: Übersicht / Modal“).
Glossar: `CONTEXT.md`. ADR: `docs/adr/0001-2d-layers-with-animated-orbits.md`.
Branch: `feature/planetview`. **Nicht committen.**

## Ziel

Template, CSS und JS der Planetenansicht rendern das neue View-Model aus 1b.1: größere Szene, kleinere Kugel, geneigte Oberflächen-Megastrukturen mit Größe pro Tier, animierte Orbit-Megastrukturen mit Verdeckung hinter der Kugel, Bahnlinien, Pause bei Hover/Tap, reduzierte Bewegung.

## Kontext aus dem Repo

- Template: `styles/templates/game/page.planetview.default.tpl`; CSS: `styles/resource/css/ingame/planetview.css` (per `<link>` im Fragment); Modal/Touch-Logik: `scripts/game/overview.js` (Fancybox 1.3.4, jQuery 1.8.3 – kein modernes JS-Tooling, ES5-kompatibel bleiben oder bewusst prüfen, was die Zielbrowser können). Tooltips: `scripts/base/tooltip.js` (Klasse `tooltip`, `data-tooltip-content`).
- Fragment wird per AJAX in die Fancybox im Übersichts-DOM eingefügt (kein iframe). Inline-`<script>` im Fragment oder Initialisierung in `overview.js` nach dem Laden – wähle, was mit Fancybox sauber funktioniert (Animation beim Schließen stoppen, kein Leak bei mehrfachem Öffnen).
- Dev-Umgebung: `tools/dev-setup.sh` (Docker, http://127.0.0.1:8000, `admin`/`admin`, `seed` setzt Gebäudestufen). Nutze sie für einen echten Test, falls Docker verfügbar ist.

## Entscheidungen (verbindlich)

- Szene 760×760 px, max. 90 vw **und** 90 vh, quadratisch, alles in Prozent. Kugel zentriert in der im View-Model/Config gelieferten Größe (~70 %).
- Oberflächen-Megastrukturen: mittig auf den Slot (bzw. Standfläche auf den Slot – entscheide anhand der Asset-Konvention aus 1b.1/Styleguide und dokumentiere es), Breite = Größe pro Tier, CSS-Rotation = gelieferte Neigung, z-Index aus View-Model. Dürfen über die Kugelsilhouette ragen; Szene darf Megastrukturen nicht abschneiden, die innerhalb der Szene liegen.
- Orbit: Position auf gestauchter Ellipse pro Bahn, Phase = Phasenversatz + (aktuelle Zeit / Umlaufzeit) – also beim nächsten Öffnen woanders. Hinter der Kugel (obere Ellipsenhälfte) z-Index unter der Kugel, nicht klickbar (`pointer-events: none`), leicht kleiner und dunkler; vorne über Kugel und Oberflächen-Megastrukturen. Kontinuierlicher Übergang der Skalierung/Helligkeit.
- Bahnlinie: dünne, halbtransparente Ellipse pro Bahn (auch ohne Bau), hinterer Teil von der Kugel verdeckt (z. B. zwei Hälften mit unterschiedlichem z-Index, SVG oder CSS – deine Wahl).
- Hover über eine Orbit-Megastruktur pausiert **alle** Bahnen bis die Maus die Szene verlässt. Touch: erster Tap pausiert + Tooltip, zweiter Tap navigiert (bestehende Touch-Logik erweitern). Tooltip darf beim Pausieren nicht springen.
- `prefers-reduced-motion: reduce` → Bahnen stehen still an der aus der Uhrzeit berechneten Position.
- Bauplatz im Orbit: Orbital-Marker-Bild aus dem View-Model; „Im Bau“-Puls und Bauplatz-Optik aus Phase 1 auf beide Slot-Typen anwenden (Bodenring nur für Oberfläche).
- Animation per `requestAnimationFrame`, stoppt beim Schließen des Modals.
- Keine Schatten für Orbit-Megastrukturen (Spec Out of Scope).

## Arbeitsweise

PHP-Logik (falls du welche hinzufügst) per `mattpocock-skills:tdd`. UI wird laut Spec manuell geprüft – führe so viel echte Prüfung durch wie möglich (Dev-Umgebung, curl, Smarty-Smoketest; falls ein Browser-/Playwright-Tool verfügbar ist, nutze es für Screenshot + Hover-Test). Bestehende Tests grün halten.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün, `php -l` sauber, JS syntaxgeprüft (`node --check`).
- Modal öffnet, Szene zeigt Kugel, Oberflächen-Megastrukturen (geneigt, Größe nach Tier) und kreisende Orbit-Megastrukturen mit Verdeckung und Bahnlinien; Hover pausiert; Schließen stoppt die Animation.
- Mit aktuellen Assets (alte 256er-Gebäudebilder, Orbital-Marker fehlt noch) darf nichts kaputt aussehen (kein 404, kein Layout-Bruch).

## Übergabe an Slice 1b.3

Wenn fertig: Fülle den Abschnitt „Status von Slice 1b.2“ in `docs/specs/handoffs/planetview-1b.3.md` aus (geänderte Dateien, wie die Szene Assets positioniert – **Ankerpunkt, Leinwandgröße, welche Bildfläche wohin zeigt**, wie man die Szene manuell prüft, was tatsächlich geprüft wurde, Abweichungen, offene Punkte/Risiken). Kurz und präzise.

---

## Status von Slice 1b.1

**Fertig (nicht committet).** `tests/vendor/bin/phpunit` → OK (86 tests, 381 assertions). Service mit der echten Config auch im Dev-Container (PHP 7.3.33) geprüft; `game.php?page=planetview&ajax=1` liefert 200 ohne Fehler.

**Geänderte Dateien**
- `includes/classes/PlanetView.class.php` – neues View-Model, Konstanten `ORBITAL_CONSTRUCTION_SITE = 'orbital_construction_site.webp'`, `SLOT_SURFACE = 'surface'`, `SLOT_ORBIT = 'orbit'`.
- `includes/planetview.config.php` – neues Format (siehe unten), Oberflächen-Slots in der 70-%-Kugel neu verteilt.
- `includes/pages/game/ShowPlanetviewPage.class.php` – Gebäude-IDs jetzt `array_keys(surfaceSlots + orbitSlots)`; reicht weiterhin nur `sphere` und `layers` (ohne Bild) ans Template; `scene`/`orbits` muss 1b.2 noch zuweisen.
- `styles/templates/game/page.planetview.default.tpl` – nur Minimal-Fix: rendert ausschließlich `slotType == 'surface'` (Orbit-Layer haben kein x/y).
- `tests/php/PlanetViewTest.php`, `PlanetViewConfigTest.php`, `PlanetViewAssetsTest.php` – angepasst/erweitert.

**View-Model** (`PlanetView::build()`); alle Längen in % der quadratischen Szene:
```php
array(
  'scene'  => array('sphereDiameter' => 70),            // Kugel zentriert bei 50/50
  'sphere' => array('biome' => 'eis', 'model' => 1, 'image' => 'eis_1.webp', 'zIndex' => 0),
  'orbits' => array(                                    // alle Bahnen, auch ohne Bau (Bahnlinien)
    array('name' => 'inner', 'radius' => 42, 'squash' => 0.38, 'period' => 50),
    array('name' => 'outer', 'radius' => 48, 'squash' => 0.38, 'period' => 75),
  ),
  'layers' => array(                                    // genau ein Eintrag je Gebäude (16), auch ohne Bild
    array('elementId' => 1, 'slotType' => 'surface', 'image' => '1_t3.webp', 'size' => 17,
          'level' => 12, 'tier' => 3, 'underConstruction' => false, 'constructionSite' => false,
          'x' => 36, 'y' => 34, 'zIndex' => 341, 'tilt' => -11.79),
    array('elementId' => 15, 'slotType' => 'orbit', 'image' => null, 'size' => null,
          'level' => 0, 'tier' => 0, 'underConstruction' => false, 'constructionSite' => true,
          'orbit' => 'inner', 'radius' => 42, 'squash' => 0.38, 'period' => 50, 'phase' => 0.5),
  ),
)
```
- `size`: gerenderte Breite der Megastruktur; folgt dem tatsächlich verwendeten Bild (Fallback-Tier) bzw. dem Bauplatz-Wert; `null`, wenn `image` `null` ist.
- `tilt`: Grad, negativ links / positiv rechts der Kugelmitte, `asin((x-50)/35) * tiltDamping`.
- `zIndex`: nur Oberflächen-Slots (`1 + round(y*10)`, Kugel = 0). Orbit-Layer haben **keinen** z-Index – Vorne/Hinten bestimmt der Client.
- Orbit: `radius` = horizontale Halbachse, vertikale Halbachse = `radius * squash`; `phase` = Anteil einer Umdrehung (0..1). Position zur Zeit t: Winkel = 2π·(phase + t/period). Keine Zeitabhängigkeit im Service.
- Bauplatz im Orbit: `image = 'orbital_construction_site.webp'`, sonst `null` (Asset fehlt noch → aktuell immer `null`).

**Config-Format** (Docblock in `includes/planetview.config.php`): `scene` (`sphereDiameter` 70, `tiltDamping` 0.5), `surfaceSlots` (ID → x/y), `orbits` (Name → radius/squash/period), `orbitSlots` (ID → orbit/phase), `sizes` (`surface`/`orbit` → `tiers` [5 Werte], `site`), unverändert `tierThresholds`, `tierOverrides`, `modelsPerBiome`. Werte: Oberfläche 12/14.5/17/19.5/22, Bauplatz 12; Orbit 10/12/14/16/18, Orbital-Marker 12; Phasen 4→0, 15→0.5, 21→0.25, 34→0.75.

**Abweichungen von der Spec**
- Orbit-Megastrukturen etwas kleiner als Oberfläche (10–18 %), damit sie am Szenenrand (Radius 48 %) nicht abgeschnitten werden – in 1b.2 visuell prüfen.
- Neigung nur aus horizontalem Versatz (Rollwinkel), y fließt nicht ein.

**Offene Punkte / Risiken**
- Template zeigt bis 1b.2 keine Orbit-Megastrukturen.
- `PlanetViewAssetsTest` prüft `ORBITAL_CONSTRUCTION_SITE` noch nicht – in 1b.3 ergänzen, sobald das Asset existiert.
- Ein T5-Bau am Bahnrand (48 % + 9 %) ragt über die Szene; ggf. Szene `overflow: visible` oder Radien anpassen.
- Bestehende Tier-Assets sind noch die alten Phase-1-Platzhalter (neu in 1b.3).
