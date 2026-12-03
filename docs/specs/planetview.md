# Spec: Planetenansicht (Planetview)

Status: `ready-for-agent`

## Problem Statement

Spieler sehen ihren Planeten heute nur als statisches, zufällig gewürfeltes 200×200-Foto in der Übersicht. Das Bild hat keinerlei Bezug zum Ausbaustand: Ein frisch kolonisierter Planet sieht genauso aus wie eine voll ausgebaute Heimatwelt mit Minen auf Stufe 30. Der Fortschritt, den Spieler über Wochen in ihre Planeten investieren, ist nirgends visuell erlebbar – nur in Zahlentabellen.

## Solution

Ein Klick auf das Planetenbild in der Übersicht öffnet ein Modal mit einer großen, illustrierten Planetenkugel. Die Kugel passt zum Biom des Planeten (Trocken, Wüste, Dschungel, Normal, Wasser, Eis, Gas) und ist eines von 2–3 Modellen pro Biom. Auf der Kugel sitzen an festen Plätzen alle Gebäude des Planeten als Bild-Ebenen; ihr Aussehen wächst mit der Ausbaustufe (in Tiers). Gebäude zeigen beim Hovern Name und Stufe, sind klickbar (führt zur Bauseite), Gebäude im Bau sind markiert, und noch nicht gebaute, aber verfügbare Gebäude erscheinen als Bauplatz. Die Ansicht ist rein visuell – sie ändert keine Spielmechanik.

## User Stories

1. As a player, I want to click the planet image on the overview page, so that I can open a large visual view of my current planet.
2. As a player, I want the planet view to open as a modal, so that I don't lose my place on the overview page.
3. As a player, I want to close the modal with a close button, the Escape key, or a click outside, so that I can return quickly.
4. As a player, I want my planet's sphere to match its biome, so that a desert planet looks like a desert and an ice planet like ice.
5. As a player, I want planets of the same biome to look different from each other (2–3 models per biome), so that my colonies don't all look identical.
6. As a player, I want a planet to always show the same base model, so that it keeps a stable visual identity across visits.
7. As a player, I want existing planets to get a fitting model automatically, so that I don't need to do anything after the feature ships.
8. As a player, I want every building on my planet to appear at its own fixed spot on the sphere, so that I learn where each building lives.
9. As a player, I want a building's image to grow more impressive with higher levels, so that I can see my progress at a glance.
10. As a player, I want buildings at level 0 to not appear as built structures, so that the view reflects reality.
11. As a player, I want unbuilt buildings whose requirements I meet to show a construction-site marker, so that I see what I could build next.
12. As a player, I want unbuilt buildings whose requirements I don't meet to be hidden, so that the view isn't cluttered with things I can't use.
13. As a player, I want to hover a building and see its name and current level, so that I can identify it precisely.
14. As a player, I want to click a building to go to the buildings page, so that I can upgrade it directly.
15. As a player, I want buildings currently in the build queue to be visibly marked, so that I know what's under construction.
16. As a player, I want building names in the tooltip in my chosen language, so that the view is consistent with the rest of the game.
17. As a player on a touch device, I want the first tap on a building to show its tooltip and a second tap to navigate, so that I can use the view without hover.
18. As a player on a small screen, I want the sphere and all buildings to scale down proportionally, so that the view fits my screen without misplaced buildings.
19. As a player on a high-DPI screen, I want sharp images, so that the view looks good.
20. As a player, I want buildings further back on the sphere to be drawn behind buildings in front, so that the scene looks spatially correct.
21. As a player, I want buildings near the sphere's edge to look perspectively correct, so that they appear to sit on the surface.
22. As a player, I want the view to work in every game theme, so that switching themes doesn't break it.
23. As a player, I want the view to load quickly, so that opening it feels instant.
24. As a player, I want to never see broken-image icons, so that the view looks finished even while assets are still being produced.
25. As a player, I want the view of a planet I switched to (planet selector) to show that planet, so that the view always matches the current planet.
26. As a player, I want no planet view for moons for now, so that the moon image behaves as before.
27. As a player, I want the existing planet images elsewhere (overview, planet list, galaxy, planet selector) to remain unchanged, so that nothing else in the UI shifts.
28. As a player, I want other players to be unable to open the view of my planet, so that it can't be used as free espionage.
29. As a player, I want the university, nanite factory and terraformer to show visible progress even at their typically low levels, so that these expensive buildings feel rewarding.
30. As a game operator, I want per-building tier thresholds in a config, so that I can tune when a building's appearance changes without code changes.
31. As a game operator, I want slot positions per building in a config, so that I can adjust the layout without code changes.
32. As a game operator, I want the feature to need no database migration, so that deployment is low-risk.
33. As a game operator, I want images to be theme-independent and stored once, so that asset effort is not tripled.
34. As an asset creator, I want a style guide with light direction, camera angle, prompt templates, slot template and naming convention, so that AI-generated assets stay consistent and reproducible.
35. As an asset creator, I want to drop new tier images in place one at a time, so that I can replace placeholders incrementally.
36. As an asset creator, I want missing tiers to fall back to the highest available lower tier, so that partial asset sets still look sensible.
37. As a developer, I want the core mapping logic in a pure, dependency-free service, so that it can be unit-tested without database, Smarty or filesystem.
38. As a developer, I want placeholder assets shipped with phase 1, so that the feature is testable before real art exists.
39. As a developer, I want the view content served by its own AJAX page, so that it can later be opened from other places (planet list, etc.).

## Implementation Decisions

### Phasen

**Phase 1 – Kern (dieser Spec-Umfang), in vertikalen Slices:**

- **1.1 PlanetView-Service + Tests.** Reiner PHP-Service mit Config (Slot-Layout, Tier-Schwellen, Modelle pro Biom). Liefert das komplette View-Model. Vollständig unit-getestet.
- **1.2 AJAX-Seite + Template.** Neue Game-Page `planetview` im AJAX-Window-Modus: Zugriffsprüfung, Datensammlung aus dem aktuellen Planeten, Aufruf des Services, Rendering der gestapelten Ebenen.
- **1.3 Modal-Integration.** Planetenbild in der Übersicht öffnet die Seite per Fancybox; Tooltips (vorhandene Tooltip-Lib), Touch-Verhalten, Klick-Navigation, Bau-Markierung, prozentuale Skalierung.
- **1.4 Platzhalter-Assets + Styleguide.** Generierte Platzhalter (1 Kugel pro Biom, einfache Tier-Icons mit Nummer pro Slot, 1 Bauplatz-Marker) und das Asset-Styleguide-Dokument.

**Phase 2 – Erweiterungen (außerhalb dieses Specs, siehe Out of Scope):** Mondansicht, schwebende Plattformen für Gas, Basiskugeln ersetzen die alten JPGs, Wolken-Animation, echte KI-Assets ersetzen Platzhalter (laufend, kein Code nötig).

### Darstellung

- Statische Kugel, keine Rotation, kein WebGL. Gestapelte, absolut positionierte Bild-Ebenen per CSS in einem quadratischen Container.
- Darstellungsgröße 600×600 px, maximal 90 vw; alle Positionen in Prozent, damit die Szene proportional skaliert.
- Assets werden in 1200×1200 (Kugel) bzw. passend skaliert (Overlays) erzeugt und als WebP ausgeliefert.
- Assets sind themeunabhängig und liegen an einem gemeinsamen Ort unterhalb der Ressourcen, nicht in den Theme-Ordnern.

### Biome und Modelle

- Die 7 vorhandenen Biome werden übernommen: `trocken`, `wuesten`, `dschjungel`, `normaltemp`, `wasser`, `eis`, `gas`. Die bestehende Zuordnung Position → Biom bei der Planetenerstellung bleibt unverändert.
- Keine Schema-Änderung. Biom und Modell werden aus dem bereits gespeicherten Bildnamen des Planeten abgeleitet (Format `<biom>planet<NN>`):
  - Biom = Präfix vor `planet`
  - Modell = `(NN − 1) mod Anzahl_Modelle_des_Bioms`
- Die Anzahl Modelle pro Biom (2–3) ist konfigurierbar.
- Unbekannter/ungültiger Bildname → definierter Fallback (z. B. Biom `normaltemp`, Modell 0), keine Exception.

### Gebäude, Slots und Tiers

- Alle 16 Planetengebäude erhalten einen Slot: Metallmine (1), Kristallmine (2), Deuteriumsynthetisierer (3), Solarkraftwerk (4), Universität (6), Fusionskraftwerk (12), Roboterfabrik (14), Nanitenfabrik (15), Werft (21), Metall-/Kristall-/Deuteriumspeicher (22–24), Forschungslabor (31), Terraformer (33), Allianzdepot (34), Raketensilo (44).
- Ein globales Slot-Layout für alle Biome und Modelle: Config-Map Gebäude-ID → (x %, y %). Der z-Index wird aus y abgeleitet (weiter unten = weiter vorne).
- Overlays werden pro Slot generiert (Perspektive/Stauchung am Kugelrand ist eingebacken) und gelten für alle Biome/Modelle. Basiskugeln werden so erzeugt, dass Slot-Bereiche ruhiges Gelände sind.
- Ein neutraler Gebäudestil für alle Biome, auch für Gas.
- 5 Tiers pro Gebäude. Standard-Schwellen: Tier 1 ab Stufe 1, Tier 2 ab 5, Tier 3 ab 10, Tier 4 ab 15, Tier 5 ab 20. Schwellen pro Gebäude überschreibbar; Universität, Nanitenfabrik und Terraformer bekommen niedrigere Schwellen.
- Stufe 0:
  - Voraussetzungen erfüllt → gemeinsamer Bauplatz-Marker (ein Asset für alle Slots).
  - Voraussetzungen nicht erfüllt → Slot leer.
- Asset-Namenskonvention: `{gebaeude_id}_t{tier}.webp`; Kugeln `{biom}_{modell}.webp`; Bauplatz-Marker ein fester Name.

### Fallback bei fehlenden Assets

- Fehlt das Bild für das berechnete Tier, wird das höchste vorhandene niedrigere Tier verwendet; existiert keins, bleibt der Slot leer.
- Fehlt eine Basiskugel, wird Modell 0 des Bioms verwendet, sonst eine generische Platzhalterkugel.
- Die Existenzprüfung erfolgt serverseitig. Der Service erhält dafür einen **Asset-Katalog** (Menge vorhandener Dateinamen) als Abhängigkeit; die Produktionsimplementierung liest das Asset-Verzeichnis einmal und cacht das Ergebnis über den vorhandenen Cache-Mechanismus. Der Browser sieht nie eine 404.

### Modul: PlanetView-Service (einzige Test-Seam)

- Reine PHP-Klasse ohne DB-, Smarty- oder Dateisystemzugriff.
- Eingaben:
  - gespeicherter Bildname des Planeten
  - Map Gebäude-ID → Stufe
  - Menge der Gebäude-IDs in der Bauschleife
  - Menge der Gebäude-IDs mit erfüllten Voraussetzungen
  - Asset-Katalog
  - Config (Slots, Schwellen, Modelle pro Biom)
- Ausgabe (View-Model):
  - Basiskugel: Biom, Modell, Bild
  - Liste der Ebenen, je: Gebäude-ID, Bild (oder keins), x %, y %, z-Index, Stufe, Tier, `underConstruction`, `constructionSite`
- Kein Wissen über Templates oder HTML.

### Modul: AJAX-Seite `planetview`

- Neue Game-Page im AJAX-Window-Modus (wie bestehende AJAX-Seiten).
- Zeigt den aktuellen Planeten oder eine übergebene Planeten-ID.
- Zugriff nur, wenn der Planet dem eingeloggten Spieler gehört **und** `planet_type = 1` ist; sonst Fehlerantwort ohne Planetendaten.
- Sammelt die Eingaben aus den vorhandenen Strukturen: Gebäudestufen aus den Planetendaten, Bauschleife aus der serialisierten Gebäude-Queue des Planeten, Voraussetzungen über die vorhandene Prüfung auf Technologie-Zugänglichkeit, Gebäudenamen aus den Sprachdateien.
- Rendert ein eigenes Smarty-Template mit Container, Kugel-Ebene und Gebäude-Ebenen inkl. Tooltip-Daten und Link zur Bauseite.

### Modul: Übersicht / Modal

- Das bestehende Planetenbild in der Übersicht wird klickbar und öffnet die AJAX-Seite per Fancybox (bereits eingebunden). Das Bild selbst bleibt unverändert.
- Tooltips über die vorhandene Tooltip-Bibliothek; Touch: erster Tap zeigt Tooltip, zweiter navigiert.
- „Im Bau“ wird per CSS-Klasse auf der Ebene dargestellt (z. B. Puls/Rahmen), kein eigenes Asset nötig.
- Neue Sprachschlüssel für Modal-Titel und Tooltip-Format in allen vorhandenen Sprachen (mindestens de/en, übrige mit englischem Fallback).

### Abhängigkeiten

- Neue Dev-Abhängigkeit: PHPUnit via Composer (`require-dev`). Keine neuen Laufzeit-Abhängigkeiten.

## Testing Decisions

- Gute Tests prüfen nur externes Verhalten des PlanetView-Services: gegebene Eingaben → erwartetes View-Model. Keine Tests auf private Methoden, interne Hilfsstrukturen oder exakte Reihenfolge, sofern sie nicht Teil des Vertrags ist (z-Index ist Vertrag).
- Getestet wird ausschließlich der **PlanetView-Service** (einzige Seam), mit In-Memory-Asset-Katalog und Test-Config. Abzudecken:
  - Bildname → Biom/Modell für alle 7 Biome, inklusive Modulo-Verteilung und ungültiger Bildnamen.
  - Stufe → Tier an allen Schwellen (Grenzwerte: 0, 1, 4, 5, 9, 10, 19, 20, 255), inklusive gebäudespezifischer Schwellen.
  - Fallback: fehlendes Tier → nächstniedrigeres vorhandenes; keins vorhanden → leer; fehlende Kugel → Modell 0 → generischer Platzhalter.
  - Stufe 0 mit/ohne erfüllte Voraussetzungen → Bauplatz bzw. leer.
  - Gebäude in der Bauschleife → `underConstruction`, auch bei Stufe 0 (erstes Bauen).
  - z-Index-Ordnung folgt der y-Position.
- Nicht automatisiert getestet (manuelle Prüfung): AJAX-Seite inkl. Zugriffsprüfung, Template, Modal, Tooltips, Touch, Skalierung.
- Prior Art: Im Repo gibt es keine nutzbare PHP-Testinfrastruktur (nur ein PhantomJS-Stub). Die PHPUnit-Einrichtung ist Teil von Slice 1.1 und setzt das Muster für künftige Tests.

## Out of Scope

- Mondansicht (Mondbasis, Phalanx, Sprungtor) – Phase 2.
- Biom-spezifische Gebäudestile, z. B. schwebende Plattformen auf Gasplaneten – Phase 2.
- Ersetzen der alten Planeten-JPGs in Übersicht, Planetenliste, Galaxie und Planetenauswahl – Phase 2.
- Animationen (Wolken, Rotationsillusion, rauchende Schlote) – Phase 2.
- Drehbarer 3D-Globus / WebGL.
- Zoom und Pan.
- Ansicht fremder Planeten (würde Spionage ersetzen).
- Darstellung von Flotten, Verteidigung oder Forschung.
- Jegliche Änderung an Spielmechanik, Planetenerstellung oder Datenbankschema.
- Produktion der finalen KI-Assets (läuft parallel, außerhalb des Codes; Austausch ohne Code-Änderung).

## Further Notes

- Asset-Volumen Phase 1 (final): 7 Biome × 2–3 Kugeln (14–21) + 16 Gebäude × 5 Tiers (80) + 1 Bauplatz-Marker.
- Der Styleguide für Assets ist Teil von Slice 1.4 und enthält: feste Lichtrichtung (oben links), Kamerawinkel, Prompt-Vorlagen, Slot-Schablone (PNG mit markierten Slot-Positionen) und Namenskonvention.
- Die Universität ist sehr teuer und erreicht praktisch nur Stufe 1–3; ihre Schwellen sollen entsprechend niedrig sein, damit Fortschritt sichtbar bleibt. Gleiches gilt abgeschwächt für Nanitenfabrik und Terraformer.
- Biomnamen folgen der bestehenden (deutschen, teils historisch geschriebenen) Konvention im Code, z. B. `dschjungel`, damit die Ableitung aus dem gespeicherten Bildnamen ohne Mapping-Tabelle funktioniert.
