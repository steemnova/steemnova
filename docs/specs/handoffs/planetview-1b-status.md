# Planetview – Status Phase 1b

Stand: Slices 1b.1–1b.3 erledigt, alles uncommittet auf `feature/planetview`.
`tests/vendor/bin/phpunit`: **OK (89 Tests, 546 Assertions)**. `php -l` und `node --check scripts/game/overview.js` sauber.

## Fertig

| Slice | Inhalt | Wichtige Dateien |
|---|---|---|
| 1b.1 | Neues View-Model: Szene, Oberflächen- und Orbit-Slots, Bahnen, Größe pro Tier, Neigung, Bauplatz/Orbital-Marker; neues Config-Format | `includes/classes/PlanetView.class.php`, `includes/planetview.config.php`, `includes/pages/game/ShowPlanetviewPage.class.php`, `tests/php/PlanetView*Test.php` |
| 1b.2 | Szene im Modal: 70-%-Kugel, Bahnlinien (SVG, vorne/hinten), Oberflächen-Megastrukturen (Ankerpunkt unten mittig, geneigt), kreisende Orbit-Megastrukturen (rAF, Pause bei Hover/Tap, reduzierte Bewegung), feste Fancybox-Größe | `page.planetview.default.tpl`, `planetview.css`, `scripts/game/overview.js` |
| 1b.3 | Megastruktur-Platzhalter 512×512 (16 × 5, getrennte Oberflächen-/Orbit-Silhouetten, T1 Kern/Gerüst … T5 vollendet), Bauplatz- und Orbital-Marker, neue Slot-Schablone, Generator mit Gruppen und Kugel-Schutz, Styleguide mit Prompt-Vorlagen, dunkler Weltraum-Hintergrund | `tools/generate-planetview-placeholders.php`, `styles/resource/images/planetview/*_t*.webp`, `construction_site.webp`, `orbital_construction_site.webp`, `docs/planetview-slot-template.png`, `docs/planetview-assets.md`, `planetview.css`, `overview.js`, `tests/php/PlanetViewAssetsTest.php` |

## Manuelle Prüfung

1. `tests/vendor/bin/phpunit` → grün.
2. `git diff --stat styles/resource/images/planetview/` → nur `*_tN.webp` und Marker, keine Kugel.
3. `tools/dev-setup.sh` (+ `seed`), http://127.0.0.1:8000, admin/admin, Übersicht → Planetenbild anklicken.
4. Erwartet: Modal (760 px bzw. ≤ 90 % Viewport) mit dunklem Weltraum (Verlauf + einzelne Sterne), kein weißer Rand, kein Schattenstreifen; Bahnlinien dezent sichtbar.
5. Oberflächen-Platzhalter stehen mit dem Fundament auf dem Slot und neigen sich zur Seite; Beschriftung „ID Tn“ oben.
6. Orbit-Stationen kreisen, verschwinden oben hinter der Kugel; Hover stoppt, Maus raus läuft weiter; Schließen stoppt die Animation und entfernt die Klasse `planetview-modal` von `#fancybox-wrap`.
7. Gebäude mit Stufe 0 auf einem Orbit-Slot (Seed: Allianzdepot 34) → holografischer Orbital-Marker kreist mit.
8. Generator: `php tools/generate-planetview-placeholders.php --only=bogus` → Fehler, Exit 1; ohne Argumente → „kept 19 existing spheres“.

## Tatsächlich geprüft (1b.3)

- Generator gelaufen (alle Gruppen, dann `--only=buildings,markers`); vorher sauberes `git status` im Asset-Ordner, danach nur 80 Gebäudebilder + `construction_site.webp` geändert, `orbital_construction_site.webp` neu, **keine Kugel verändert**; ungültige Gruppe → Exit 1.
- Platzhalter visuell per `dwebp` → PNG geprüft (Kontaktbogen: 1_t1/t3/t5, 2/14/12_t5, 4_t1/t5, 21_t3/t5, beide Marker) und die Slot-Schablone.
- Playwright/Chromium 1280×1000 gegen den Dev-Container: Modal mit dunklem Hintergrund, alle Layer laden 512er Bilder, Orbital-Marker für 34 wird gerendert, Klasse wird beim Schließen entfernt, keine JS-Fehler, keine HTTP-Fehler. Screenshot: `/tmp/pvpw/out/final.png`.
- 1b.2-Prüfungen (Bewegung, Hover-Pause, Touch, reduzierte Bewegung, iPhone 12) wurden in 1b.3 **nicht** wiederholt; nur `overview.js`-Hooks `onStart`/`onClosed` kamen dazu.

## Offene Punkte / Risiken

- Platzhalter sind bewusst schlicht (GD-Zeichnungen); finale Megastrukturen kommen extern nach `docs/planetview-assets.md`. **Danach den Generator nur noch mit `--only=template` o. Ä. laufen lassen**, `buildings` überschreibt sonst die finalen Bilder.
- `normaltemp_*` und `wasser_*` sind weiter Platzhalter-Kugeln.
- Planetview-CSS wird erst mit dem AJAX-Fragment geladen: beim allerersten Öffnen kann der weiße Fancybox-Rahmen kurz aufblitzen, bis `planetview.css` da ist.
- Oberflächen-Slots überlappen sich bei T5 stark (siehe Slot-Schablone, z. B. 1/2/3 oben, 31/6) – mit den echten Bildern Positionen/Größen nachjustieren.
- Fancybox-Titel bleibt im Standard-Stil (Pille unter dem Modal).
- Asset-Cache wird nicht automatisch invalidiert (Generator leert ihn; sonst `rm -f cache/cache.planetviewAssets.php`).
- Nicht geprüft: echtes Touchgerät, Firefox/Safari, Orbit-Bauplatz „Im Bau“-Puls.

## Abweichungen von der Spec (alle 1b-Slices)

- 1b.1: Orbit-Größen 10–18 % (kleiner als Oberfläche 12–22 %), damit nichts abgeschnitten wird; Neigung nur aus horizontalem Versatz.
- 1b.2: Bahnradien 38/41 statt 42/48; Fancybox-Größe in `overview.js` berechnet; Pause verschiebt die Zeitbasis; Tap außerhalb einer Station hebt die Pause auf.
- 1b.3: Generator schreibt Kugeln nur, wenn sie fehlen (`--force-spheres` zum Überschreiben), Teilmengen per `--only=`. Der dunkle Rahmen wird über eine Klasse `planetview-modal` an `#fancybox-wrap` gesteuert (gesetzt in `onStart`, entfernt in `onClosed`) statt die globale Fancybox-CSS zu ändern. Platzhalter-Tiers unterscheiden sich durch Bau-Fortschritt (Gerüst → gefüllte Blöcke → Leuchten), nicht durch Leinwand-Nutzung; die Größe wächst über `sizes`.
