# Planetview – Offene Punkte

Stand: 2026-12-04, Branch `feature/planetview`, nach Commit `308f0e8`. Konsolidiert aus den Status-Dateien unter `docs/specs/handoffs/` (Phase 1 bis 1d.3) und der Sichtung durch den Orchestrator. Erledigte und durch spätere Phasen überholte Punkte (Gebäudebilder, Marker, Slot-Überlappung von Sprites) sind entfernt.

Spec: `docs/specs/planetview.md` · Glossar: `CONTEXT.md` · ADR: `docs/adr/0001-procedural-svg-megastructures.md`

## Assets

- **Wasser-Kugeln fehlen.** `wasser_0..2.webp` sind Platzhalter (blaue Scheibe mit eingebackener Beschriftung „wasser N“). Der einzige Ozean-Planet im vorhandenen Atlas (`~/Downloads/planetview-split/atlas2_08.png`) wird links von seinem Nachbarn verdeckt. Wenn man den Rand durch Spiegeln ergänzt, bleibt eine sichtbare Naht. **Nächster Schritt:** einen neuen Atlas mit 3 Ozeanwelten erzeugen, deren Kugeln sich **nicht berühren** (Prompt siehe unten), zuschneiden und `modelsPerBiome.wasser` prüfen.
- **normaltemp hat nur 2 Modelle** (`normaltemp_0` erdähnlich, `normaltemp_1` grüne Flusswelt aus Atlas 2). Ein drittes Modell braucht neue Kunst; danach `modelsPerBiome.normaltemp` auf 3 setzen.
- **Die Kugeln sind hochskaliert.** Die Atlas-Kacheln haben nur ~290–420 px und wurden auf 1200 px vergrößert. Auf hochauflösenden Bildschirmen und in großen Modals wirkt das leicht weich.
- **Asset-Cache wird nicht automatisch invalidiert.** Nach dem Hinzufügen, Entfernen oder Umbenennen von Kugeln `rm -f cache/cache.planetviewAssets.php` ausführen (der Generator macht das selbst).
- **Prompt für den Ozean-Atlas** (Styleguide-konform):
  > Three stylized sci-fi ocean world planets side by side in one row, clearly separated with wide empty space between them, spheres must not touch or overlap. Each: ocean world with small islands and archipelagos, turquoise shallows, deep blue oceans, light clouds, each planet visibly different. Perfect spheres, seen slightly from above, soft key light from the top left, subtle blue rim light, painterly game art, high detail, transparent background, no stars, no text.

## Darstellung

- **Graustich bei 100 % Bebauung.** Der Schleier über der Scheibe ist schwarz. Ein wärmerer, bräunlicher Ton käme näher an die Coruscant-Referenz.
- **Eis bei 5 % Bebauung.** Die Körnung wirkt leicht grau-braun, weil die Lichter auf Weiß kaum sichtbar sind und die Tönung den Kontrast tragen muss.
- **Lichterteppich.** Er ist gleichmäßiger und weniger rötlich geklumpt als in der Referenz.
- **Biome bei voller Bebauung.** Bei 100 % sehen alle Biome fast gleich aus. Das ist für eine Planetenstadt gewollt, sollte aber bewusst bestätigt werden.
- **Weißer Rahmen beim ersten Öffnen.** Das CSS der Planetenansicht kommt erst mit dem AJAX-Fragment. Bis es geladen ist, kann der weiße Fancybox-Rahmen kurz aufblitzen.
- **Modal-Titel.** Kurz nach dem Öffnen steht dort nur „Planetenansicht: Name“. Erst nach dem Laden ersetzt `overview.js` ihn durch die Fassung „· Bebauung N %“. Der Titel selbst ist weiterhin die Fancybox-Standard-Pille.
- **Die Stadt verschiebt sich beim Bau eines neuen Stadtknotens.** Das ändert die Wachstumsreihenfolge der Nebenknoten, und die Verteilung verschiebt sich leicht. Steigt dagegen nur die Bebauung, kommen neue Nebenknoten hinzu, ohne dass sich vorhandene verschieben.
- **Terraformer.** Ein neuer Terraformer-Level erhöht die Maximalfelder, dadurch sinkt die Bebauung kurz leicht. Das ist laut Spec gewollt, für Spieler aber eventuell überraschend.

## Technik und Risiken

- **Tooltips.** `tooltip.js` greift nicht auf SVG-Elementen, weil die Klassen-Selektoren von jQuery 1.8 SVG nicht treffen. `overview.js` enthält deshalb ein eigenes, gleich aussehendes Tooltip-Handling. Ändert sich `tooltip.js`, muss dieser Code mitgezogen werden.
- **Performance.** Pro Szene werden ~180 Nebenknoten, Tönungsflecken mit Turbulenz-Filter, Glow-Filter und eine rAF-Animation gezeichnet. Beim Hover über einen Stadtknoten rechnet der Browser den Körnungsfilter neu. Auf Desktop-Chromium ruckelt nichts, auf schwachen Geräten ist es **nicht gemessen**.
- **Generator im Webroot.** `tools/generate-planetview-placeholders.php` liegt im Webroot. Bei einem Aufruf außerhalb der CLI bricht das Skript ab, liegt aber trotzdem öffentlich.
- **Nicht-AJAX-Aufruf.** Wird `game.php?page=planetview` ohne `ajax=1` aufgerufen, läuft die Ressourcenberechnung der Basisklasse, wie bei anderen AJAX-Seiten auch.
- **Bauseite stürzt bei ungültiger Bauschleife ab** (vorbestehend, nicht Teil der Planetenansicht). Liegt in `b_building_id` ein Gebäude, dessen Voraussetzungen fehlen, endet `game.php?page=buildings` mit `Undefined offset` (`BuildInfoList[$ID]` im Template). Im normalen Spiel ist das nicht erreichbar, wohl aber über manipulierte oder Seed-Daten. Robust wäre eine `isset`-Prüfung im Template oder Controller.
- **Test-Infrastruktur liegt außerhalb des Repos.** Seed-, Screenshot- und Playwright-Skripte (`seed.sh`, `shoot.sh`, `snap.sh`, `pv.js`, `touch.js`, `sheet.js`) liegen nur unter `/tmp/pvpw` und gehen beim Neustart verloren. Falls sie dauerhaft gebraucht werden: nach `tools/` übernehmen und Playwright als Dev-Abhängigkeit aufnehmen.

## Nicht geprüft

- Firefox, Safari, echtes Touch-Gerät; bisher nur Chromium mit Desktop- und iPhone-12-Emulation.
- Die Themes EpicBlueXIII, gow und nova mit der neuen Szene.
- Ein Orbitalring im Zustand „Im Bau“ bzw. als Bauplatz im Zusammenspiel mit hoher Bebauung.
- Performance auf schwachen Geräten (siehe oben).

## Organisatorisch

- Commit `308f0e8` (normaltemp-Kugeln) ist **noch nicht gepusht**.
- Es gibt noch keinen PR von `feature/planetview` nach `master`.
- Die historischen Handoffs (`docs/specs/handoffs/planetview-1*.md`) beschreiben teils überholte Stände (Gebäudebilder, Marker). Das ist bewusst so belassen; maßgeblich sind die Spec und dieses Dokument.

## Spätere Phasen (Out of Scope laut Spec)

Mondansicht, Ersatz der alten Planeten-JPGs außerhalb der Planetenansicht, Wolken-Animation, biomspezifische Stile der Megastrukturen.
