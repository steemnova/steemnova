# Planetview – Status Phase 1d (Urbanisierung)

Stand: Slices 1d.1 und 1d.2 erledigt, alles uncommittet auf `feature/planetview`.
`tests/vendor/bin/phpunit`: **OK (108 Tests, 3127 Assertions)**. `node --check scripts/game/overview.js` sauber. In 1d.2 kein PHP geändert.

## Fertig

| Slice | Inhalt | Wichtige Dateien |
|---|---|---|
| 1d.1 | Urbanisierungsgrad aus Feldern, Darstellungsstärke, deterministische Nebenknoten + Liniennetz (Seed = Planeten-ID), Gas-Modus, Titel „Bebauung N %“ | `includes/classes/PlanetView.class.php`, `PlanetViewInput.class.php`, `ShowPlanetviewPage.class.php`, `includes/planetview.config.php`, `language/*/INGAME.php`, `tests/php/PlanetViewUrbanizationTest.php` |
| 1d.2 | Szene zeichnet Urbanisierung (`drawUrbanization`, einmal beim Öffnen): Stadt-Tönung (weiche dunkelbraune Flecken pro Nebenknoten, Randmaske, Ebene `city`), Lichterteppich (3 Punkt-Pfade, CSS-Funkeln, reduzierte Bewegung statisch), Liniennetz, Nebenknoten (zum Rand gestaucht wie Stadtknoten); Gas ohne Tönung, Licht × 0,5. Doku: Spec, ADR, Styleguide | `scripts/game/overview.js`, `styles/resource/css/ingame/planetview.css`, `docs/specs/planetview.md`, `docs/adr/0001-procedural-svg-megastructures.md`, `docs/planetview-assets.md` |

## Manuelle Prüfung

1. `tests/vendor/bin/phpunit` → grün.
2. `tools/dev-setup.sh`; Szenario `/tmp/pvpw/seed.sh full|fresh|mid <bild> <prozent>` (z. B. `full eisplanet01 100`, `fresh wuestenplanet04 5`); Screenshot in einem Schritt: `/tmp/pvpw/shoot.sh <zustand> <bild> <prozent> <name>` → `/tmp/pvpw/out/<name>.png`. Kontaktbogen: `node /tmp/pvpw/sheet.js` (liest `u-{5,40,100}-<bild>.png`).
3. Erwartet: 5 % → dunkle Stadtflecken mit Lichtpunkten um die gebauten Knoten; 40 % → großer Teil bedeckt, Natur dazwischen; 100 % → dunkelbraune Ökumenopolis mit amber-rotem Lichterteppich, wenige Naturflecken, heller Atmosphärenrand; Stadtknoten/Orbitalringe bleiben am hellsten. Gas: keine Tönung, nur schwache Lichter/Nebenknoten.
4. Interaktion: `node /tmp/pvpw/pv.js <name> [reduced]`, `node /tmp/pvpw/touch.js`.

## Tatsächlich geprüft (1d.2)

- Playwright/Chromium 1280×1000, 7 Biome × 5/40/100 %: `/tmp/pvpw/out/u-<prozent>-<bild>.png`, Kontaktbogen `/tmp/pvpw/out/sheet.png`. Mit `~/Downloads/Coruscant-EotE.webp` verglichen.
  - 100 % hell: `/tmp/pvpw/out/u-100-eisplanet01.png`, `/tmp/pvpw/out/u-100-wuestenplanet04.png`; dunkel: `/tmp/pvpw/out/u-100-dschjungelplanet03.png`; Gas: `/tmp/pvpw/out/u-100-gasplanet01.png`.
  - 5 %: `/tmp/pvpw/out/u-5-wuestenplanet04.png`; 40 %: `/tmp/pvpw/out/u-40-eisplanet01.png`.
- `pv.js` (voll, eis, 100 %) normal und `reduced`: Bewegung, Tooltip, Hover, Orbit-Pause/Resume, Link, Mehrfachöffnen – keine JS-/HTTP-Fehler (`/tmp/pvpw/out/u-final.png`). `touch.js`: Tap 1 Tooltip + Pause, Tap 2 navigiert.
- Keine Kugel-Datei verändert (`git status styles/resource/images` leer).
- Planet 1 steht danach auf `full eisplanet01 100`.

## Abweichungen von der Spec

- Tönung hat keine eigenen Daten im View-Model; der Client leitet sie aus den Nebenknoten ab (wie im 1d.1-Status vorgeschlagen).
- Gas-Faktor für Linien/Lichterteppich ist im Client fest 0,5 (nicht aus Config `gasFactor` gelesen, der nur im Service auf die Nebenknoten-Helligkeit wirkt).
- Verteilung der Kandidaten unverändert gleichverteilt in der projizierten Scheibe; nur die Darstellung (Nebenknoten, Tönungsflecken, Lichterteppich) wird zum Rand gestaucht.

## Offene Punkte / Risiken

- `normaltemp*`/`wasser*` zeigten im Test Platzhalter-Kugeln (Asset-Auswahl, unabhängig von 1d); Urbanisierung dort nur auf Platzhalter geprüft.
- Lichterteppich ist recht gleichmäßig verteilt; die Referenz hat stärker geklumpte, rötliche Flecken – ggf. später verfeinern.
- Bei 100 % bleiben die Naturflecken teils als helle, unscharfe Inseln (eis); Abdeckung über `natureSpots`/`natureRadius` steuerbar.
- Performance: ca. 180 Nebenknoten-Gruppen + 180 Tönungsflecken + 3 Pfade, einmal gezeichnet; Funkeln als CSS-Opacity auf 3 Pfaden. Kein Ruckeln beobachtet, nicht auf schwachen Geräten gemessen.
- Slot-Schablone nicht neu erzeugt (profitiert nicht davon).

## Nachtrag 1d.3 (Feinschliff niedrige/mittlere Bebauung)

Nur Client geändert (`scripts/game/overview.js`, `drawUrbanization`), kein PHP, kein Service, keine Kugel-Datei. `tests/vendor/bin/phpunit` OK (108 Tests, 3127 Assertions), `node --check` sauber, `pv.js` (normal + `reduced`) und `touch.js` ohne Fehler.

- **Ballungen:** je Nebenknoten 1–3 kleine Ballungen (mehr bei höherer Stärke/Helligkeit); Tönung und Lichter hängen daran statt an einem großen Fleck pro Knoten.
- **Körnige Tönung:** ein Filter `#planetview-urban-grain` (feTurbulence + feDisplacementMap + arithmetische Schwelle gegen feines Rauschen) über der Tönungsgruppe – dichte Bereiche geschlossen dunkel, Ränder körnig/ausfransend. Deckkraft `0,3 + 0,65 × Stärke`, Fleckgröße wächst mit Stärke; ab Stärke 0,75 Schleier über die Scheibe → Naturflecken bei 100 % klein und gedämpft.
- **Lichterteppich:** in den Ballungen verdichtet, drei rötlich-amber Töne, teils kurze Striche, Deckkraft konstant 0,8 (Gas × 0,5).
- Doku nachgezogen: `docs/planetview-assets.md` (Tabelle Tönung/Lichterteppich), `docs/specs/planetview.md` (Darstellung).

Screenshots: neu `/tmp/pvpw/out/sheet.png` und `/tmp/pvpw/out/u-<prozent>-<bild>.png`; vorher (1d.2) gesichert in `/tmp/pvpw/before/sheet-1d2.png` bzw. `/tmp/pvpw/before/u-*.png`.

Offene Punkte:
- Auf sehr hellem Eis wirkt die Körnung bei 5 % leicht grau-braun (Screen-Lichter sind auf Weiß kaum sichtbar, daher ist etwas Tönung nötig).
- Filter wird bei Hover auf Stadtknoten (Ebene `city`) neu gerastert; kein Ruckeln beobachtet, nicht auf schwachen Geräten gemessen.
- Bei 100 % etwas grauer als in 1d.2 (Schleier schwarz statt braun) – ggf. Schleierfarbe wärmer.
