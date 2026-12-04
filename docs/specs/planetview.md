# Spec: Planetenansicht (Planetview)

Status: `ready-for-agent`

## Problem Statement

Spieler sehen ihren Planeten heute nur als statisches, zufällig gewürfeltes 200×200-Foto in der Übersicht. Das Bild hat keinerlei Bezug zum Ausbaustand: Ein frisch kolonisierter Planet sieht genauso aus wie eine voll ausgebaute Heimatwelt mit Minen auf Stufe 30. Der Fortschritt, den Spieler über Wochen in ihre Planeten investieren, ist nirgends visuell erlebbar – nur in Zahlentabellen.

## Solution

Ein Klick auf das Planetenbild in der Übersicht öffnet ein Modal mit einer großen, illustrierten Planetenkugel. Die Kugel passt zum Biom des Planeten (Trocken, Wüste, Dschungel, Normal, Wasser, Eis, Gas) und ist eines von 2–3 Modellen pro Biom. Jedes Gebäude erscheint als **Megastruktur** (siehe `CONTEXT.md`): keine Einzelbauten, sondern planetengroße, leuchtende Infrastruktur im Stil von Coruscant. Bodengebundene Gebäude sind **Stadtknoten**: leuchtende Ring-Komplexe auf dunkler Stadtfläche, flach auf der Kugel und zum Rand hin perspektivisch gestaucht. Benachbarte gebaute Stadtknoten sind über **Netzlinien** verbunden. Raumgestützte Gebäude sind **Orbitalringe** um den Planeten, auf denen Lichtpunkte (Verkehr) kreisen. Größe, Komplexität und Helligkeit wachsen mit der Ausbaustufe (in Tiers). Gebäude zeigen beim Hovern Name und Stufe, sind klickbar (führt zur Bauseite), Gebäude im Bau sind markiert, und noch nicht gebaute, aber verfügbare Gebäude erscheinen als Bauplatz. Die Ansicht ist rein visuell – sie ändert keine Spielmechanik.

## User Stories

1. As a player, I want to click the planet image on the overview page, so that I can open a large visual view of my current planet.
2. As a player, I want the planet view to open as a modal, so that I don't lose my place on the overview page.
3. As a player, I want to close the modal with a close button, the Escape key, or a click outside, so that I can return quickly.
4. As a player, I want my planet's sphere to match its biome, so that a desert planet looks like a desert and an ice planet like ice.
5. As a player, I want planets of the same biome to look different from each other (2–3 models per biome), so that my colonies don't all look identical.
6. As a player, I want a planet to always show the same base model, so that it keeps a stable visual identity across visits.
7. As a player, I want existing planets to get a fitting model automatically, so that I don't need to do anything after the feature ships.
8. As a player, I want every building on my planet to appear at its own fixed surface slot or orbit, so that I learn where each building lives.
9. As a player, I want a building's megastructure to grow more impressive with higher levels, so that I can see my progress at a glance.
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
21. As a player, I want city nodes near the sphere's edge to be foreshortened with the curvature, so that they appear to lie on the planet's surface.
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
40. As a player, I want my buildings to appear as glowing planet-scale city nodes rather than individual building pictures, so that my planet reads as an ecumenopolis growing over time (like Coruscant).
41. As a player, I want city nodes to lie flat on the sphere and be foreshortened towards the edge, so that they look like part of the planet's surface.
42. As a player, I want built neighbouring city nodes to be connected by light lines, so that the network visibly densifies as I expand.
43. As a player, I want space-based buildings (solar plant, nanite factory, shipyard, alliance depot) to appear as glowing orbital rings with moving traffic lights, so that the view feels like a living star system.
44. As a player, I want orbital rings to be hidden behind the planet, so that the orbit feels spatially real.
45. As a player, I want all motion to pause while I hover or tap an orbital ring, so that I can read its tooltip and click it.
46. As a player who prefers reduced motion, I want traffic lights to stand still, so that the view does not distract me.
47. As a player, I want each building category to have its own glow colour and each building its own centre symbol, so that I can tell city nodes apart without hovering.
48. As a player, I want higher tiers to be larger, more intricate and brighter, so that progress is obvious at a glance.
49. As a player, I want an unbuilt but available building to show a faint dashed ring, so that I see where I could build next.

## Implementation Decisions

### Phasen

**Phase 1 – Kern (dieser Spec-Umfang), in vertikalen Slices:**

- **1.1 PlanetView-Service + Tests.** Reiner PHP-Service mit Config (Slot-Layout, Tier-Schwellen, Modelle pro Biom). Liefert das komplette View-Model. Vollständig unit-getestet.
- **1.2 AJAX-Seite + Template.** Neue Game-Page `planetview` im AJAX-Window-Modus: Zugriffsprüfung, Datensammlung aus dem aktuellen Planeten, Aufruf des Services, Rendering der gestapelten Ebenen.
- **1.3 Modal-Integration.** Planetenbild in der Übersicht öffnet die Seite per Fancybox; Tooltips (vorhandene Tooltip-Lib), Touch-Verhalten, Klick-Navigation, Bau-Markierung, prozentuale Skalierung.
- **1.4 Platzhalter-Assets + Styleguide.** Generierte Platzhalter (1 Kugel pro Biom, einfache Tier-Icons mit Nummer pro Slot, 1 Bauplatz-Marker) und das Asset-Styleguide-Dokument.

**Phase 1b – Megastrukturen (Revision 2026-12-03, ersetzt die Darstellung aus 1.2–1.4):**

- **1b.1 Service + Config.** Slot-Typen (Oberfläche/Orbit), Größe pro Tier, Neigung der Oberflächen-Slots, Bahnparameter der Orbit-Slots, Orbital-Bauplatz. Vollständig unit-getestet.
- **1b.2 Szene.** Template, CSS und JS: größere Szene, kleinere Kugel, Oberflächen-Megastrukturen mit Neigung, animierte Orbits mit Verdeckung, Bahnlinie, Pause bei Hover/Tap, reduzierte Bewegung.
- **1b.3 Platzhalter + Styleguide.** Neue Platzhalter (512 px, je eine Silhouette für Oberfläche und Orbit, Orbital-Marker), überarbeiteter Styleguide mit Megastruktur-Prompts. Die finalen Bilder werden extern erzeugt und ohne Code-Änderung eingespielt.

Umgesetzt und committet (`4fe3e3f`); die Gebäudebilder werden durch Phase 1c ersetzt.

**Phase 1c – Coruscant-Stil (Revision 2026-12-04, ersetzt die Gebäudedarstellung aus 1b):**

- **1c.1 Service + Config.** Gebäude-Bilder entfallen aus dem View-Model. Neu: Kategorie, Projektion der Stadtknoten (Stauchung, Drehung), Durchmesser pro Tier, Orbitalring-Parameter pro Gebäude, Netzlinien aus Config-Nachbarschaften. Vollständig unit-getestet.
- **1c.2 Szene (SVG).** Prozedurales Zeichnen von Stadtknoten, Netzlinien und Orbitalringen mit Verkehr; Interaktion (Tooltip, Klick, Touch, Pause), Bau-/Bauplatz-Darstellung, reduzierte Bewegung.
- **1c.3 Feinschliff + Aufräumen.** Slot-Layout und Farben visuell abstimmen (alle Biome), Gebäude-Assets und Generator-Teile entfernen, Styleguide und Slot-Schablone aktualisieren, Gesamtstatus.

Umgesetzt und committet (`babf6f2`).

**Phase 1d – Urbanisierung (Revision 2026-12-04):**

- **1d.1 Service + Config + Seite.** Urbanisierungsgrad aus Feldern, Wachstumskurve, deterministische Nebenknoten und feines Liniennetz mit Häufung um gebaute Stadtknoten, Gas-Sonderfall, Bebauung im Modal-Titel. Vollständig unit-getestet.
- **1d.2 Szene + Feinschliff + Doku.** Stadt-Tönung, Nebenknoten, Liniennetz, Lichterteppich zeichnen; visuell auf allen Biomen bei niedriger, mittlerer und voller Urbanisierung abstimmen; Doku und Status.

Architektur-Entscheidung zur Darstellungstechnik: `docs/adr/0001-procedural-svg-megastructures.md`.

**Phase 2 – Erweiterungen (außerhalb dieses Specs, siehe Out of Scope):** Mondansicht, Basiskugeln ersetzen die alten JPGs, Wolken-Animation.

### Darstellung

- Statische Kugel, keine Rotation, kein WebGL. Die Kugel ist ein Bild; alle Megastrukturen werden clientseitig **prozedural als SVG** über der Kugel gezeichnet (siehe ADR). Nur der Verkehr auf den Orbitalringen bewegt sich.
- Darstellungsgröße 760×760 px, maximal 90 vw und 90 vh; alle Positionen und Größen in Prozent bzw. SVG-ViewBox-Einheiten, damit die Szene proportional skaliert.
- Die Kugel ist zentriert und füllt ca. 70 % der Szene; der Rand gehört den Orbitalringen. Dunkler Weltraum-Hintergrund.
- Bild-Assets gibt es nur noch für Kugeln (1200×1200 WebP mit Alphakanal), themeunabhängig unter den Ressourcen.

### Megastrukturen: Bildsprache (Coruscant)

- **Keine Gebäude, keine Silhouetten, keine Höhe.** Megastrukturen sind Licht und Geometrie auf bzw. um den Planeten.
- **Stadtknoten:** dunkle, versiegelte Stadtfläche (weicher, halbtransparenter dunkler Fleck) mit leuchtendem Ring-Komplex darauf – konzentrische Ringe, Speichen, Bogensegmente, Kernpunkt und ein gebäudespezifisches Symbol im Zentrum. Flach auf der Kugel: als Ellipse projiziert, deren kurze Achse radial zur Kugelmitte zeigt und mit dem Abstand zur Mitte schrumpft (Stauchung = √(1 − r²), r = Abstand/Kugelradius).
- **Netzlinien:** dünne Lichtlinien zwischen benachbarten gebauten Stadtknoten (Nachbarschaften in der Config), leicht gekrümmt der Kugel folgend, schwächer als die Knoten.
- **Orbitalringe:** pro Orbit-Gebäude ein eigener leuchtender, gestauchter Ring um den Planeten (eigener Radius, leicht unterschiedliche Neigung), hinterer Teil von der Kugel verdeckt; Lichtpunkte (Verkehr) wandern auf dem Ring. Äußere Ringe (Radius > 43) sind strichpunktiert, damit Ringe gleicher Farbe unterscheidbar bleiben.
- **Farbe nach Kategorie** (warme Grundpalette, kein Regenbogen): Rohstoffe amber, Energie blassgelb, Lager gedämpftes Amber, Produktion orange-rot, Forschung cyan, Militär rot, Allianz violett. Leuchten per Glow (SVG-Filter) und additivem Blending, damit es auch auf hellen Biomen (Eis, Wüste) liest.
- **Tier-Progression:** Durchmesser wächst (konfigurierbar, ca. T1 6 % → T5 13 % der Szene; voll ausgebaut überlappen Komplexe höchstens leicht), Komplexität wächst (T1: zwei Ringe + Kern; T5: mehrere konzentrische Ringe, Speichen, Bogensegmente). Linien bleiben fein und dezent („eingraviert“, wenig Glow), Symbole klein und halbtransparent. Orbitalringe: Helligkeit, Strichstärke und Anzahl der Verkehrs-Lichtpunkte wachsen mit dem Tier.
- **Bauplatz:** schwacher, gestrichelter Ring (Stadtknoten bzw. Orbitalring), keine Stadtfläche, kein Glow.
- **Im Bau:** pulsierender Ring.
- Ein Stil für alle Biome, auch für Gas. Die Basiskugeln bleiben unverändert.
### Megastrukturen: Bildsprache

- Kein Geländesockel. Megastrukturen stehen auf künstlichen Fundamenten (Metallplattform, Hex-Fundament) oder schweben im Orbit.
- Harte, künstliche Silhouette: Metall, klare Kanten, hoher Hell-Dunkel-Kontrast unabhängig vom Biom.
- Leuchtakzente (Fenster, Positionslichter, Energieadern), die auf jeder Kugel herausstechen.
- Oberflächen-Megastrukturen haben einen eingebackenen Kontaktschatten auf dem Planeten. Orbit-Megastrukturen werfen keinen Schatten.
- Schon Tier 1 ist erkennbar derselbe Großbau wie Tier 5: T1 = Kern/Gerüst, T5 = vollendet und leuchtend.
- Die Basiskugeln bleiben unverändert.
- Assets sind themeunabhängig und liegen an einem gemeinsamen Ort unterhalb der Ressourcen, nicht in den Theme-Ordnern.

### Biome und Modelle

- Die 7 vorhandenen Biome werden übernommen: `trocken`, `wuesten`, `dschjungel`, `normaltemp`, `wasser`, `eis`, `gas`. Die bestehende Zuordnung Position → Biom bei der Planetenerstellung bleibt unverändert.
- Keine Schema-Änderung. Biom und Modell werden aus dem bereits gespeicherten Bildnamen des Planeten abgeleitet (Format `<biom>planet<NN>`):
  - Biom = Präfix vor `planet`
  - Modell = `(NN − 1) mod Anzahl_Modelle_des_Bioms`
- Die Anzahl Modelle pro Biom (2–3) ist konfigurierbar.
- Unbekannter/ungültiger Bildname → definierter Fallback (z. B. Biom `normaltemp`, Modell 0), keine Exception.

### Urbanisierung

- **Urbanisierungsgrad** (siehe `CONTEXT.md`) = belegte Felder ÷ maximale Felder (`field_current` ÷ `CalculateMaxPlanetFields()`, inkl. Terraformer), begrenzt auf 0..1. Ein neuer Terraformer-Level darf den Grad leicht senken.
- Darstellungsstärke = Grad hoch Exponent (Config, z. B. 0,5 – Wurzelkurve), damit schon wenige belegte Felder sichtbar Stadt zeigen.
- Elemente, alle mit der Darstellungsstärke skaliert:
  1. **Stadt-Tönung:** dunkle, bräunliche, nicht deckende Abdunklung der Oberfläche in den urbanisierten Bereichen; Atmosphärenrand bleibt hell, Wolken schimmern durch.
  2. **Nebenknoten:** viele kleine, schwach leuchtende Ringe/Punkte, nicht interaktiv, ohne Gebäude.
  3. **Feines Liniennetz:** dünne Linien zwischen Nebenknoten und zu benachbarten Stadtknoten.
  4. **Lichterteppich:** feines Funkeln (Stadtlichter) auf urbanisierter Fläche.
- **Verteilung:** wächst von den gebauten Stadtknoten aus – Nebenknoten häufen sich um sie und breiten sich mit steigendem Grad in die Fläche aus. Deterministisch pro Planet (Seed = Planeten-ID), stabil zwischen Aufrufen.
- **Voll urbanisiert (100 %):** ~90–95 % der sichtbaren Oberfläche bedeckt, minimale Natur bleibt sichtbar (Ökumenopolis).
- **Gasriesen:** keine Stadt-Tönung; nur schwebende Lichtcluster (Elemente 2–4) in schwächerer Ausprägung.
- Stadtknoten, Netzlinien und Orbitalringe bleiben die hellsten Elemente; die Urbanisierung ist Hintergrund.
- **Anzeige:** Modal-Titel „Planetenansicht: {Name} · Bebauung {N} %“ (Sprachschlüssel de/en, übrige Fallback).
- Der Service berechnet Grad, Darstellungsstärke, Nebenknoten (Position, Größe, Helligkeit) und Linien; der Client zeichnet nur.
- **Darstellung (1d.2):** Die Tönung entsteht im Client aus vielen kleinen Ballungen um die Nebenknoten (keine eigenen Tönungsdaten im View-Model), die per SVG-Filter gegen feines Rauschen geschwellt werden: dicht → geschlossen dunkel, Ränder körnig ausfransend; Deckkraft und Fleckgröße wachsen mit der Darstellungsstärke (1d.3), ab hoher Stärke dämpft ein Schleier die Naturflecken; Maske zum Atmosphärenrand. Lichterteppich = rötlich-amber Lichtpunkte, in den Ballungen verdichtet, langsam funkelnd (reduzierte Bewegung → statisch). Nebenknoten werden wie Stadtknoten zum Rand gestaucht. Alles wird einmal beim Öffnen gezeichnet, nicht pro Frame.

### Gebäude, Slots und Tiers

- Alle 16 Planetengebäude erhalten genau einen Slot, entweder einen Oberflächen-Slot (Stadtknoten) oder einen Orbit-Slot (Orbitalring):
  - **Oberfläche (12):** Metallmine (1), Kristallmine (2), Deuteriumsynthetisierer (3), Universität (6), Fusionskraftwerk (12), Roboterfabrik (14), Metall-/Kristall-/Deuteriumspeicher (22–24), Forschungslabor (31), Terraformer (33), Raketensilo (44).
  - **Orbit (4):** Solarkraftwerk (4), Nanitenfabrik (15), Werft (21), Allianzdepot (34) – je ein eigener Orbitalring.
- **Kategorien:** Rohstoffe (1, 2, 3), Energie (4, 12), Lager (22, 23, 24), Produktion (14, 15, 21, 33), Forschung (6, 31), Militär (44), Allianz (34). Zuordnung und Farben in der Config.
- Ein globales Slot-Layout für alle Biome und Modelle in der Config.
- **Oberflächen-Slots:** Gebäude-ID → (x %, y %) innerhalb der Kugel. Der Service liefert die Projektion (Stauchung und Drehwinkel der Ellipse) und den z-Index (aus y). Stadtknoten dürfen sich überlappen.
- **Orbit-Slots:** Gebäude-ID → Ring mit Radius (% der Szene), Stauchung (Höhe/Breite, ~0,35–0,4), Neigung (Drehung der Ellipse in Grad, leicht unterschiedlich pro Ring), Umlaufzeit des Verkehrs und Phasenversatz. Ringe dürfen nicht aus der Szene ragen.
- **Netz:** Liste von Nachbarschaften (Paare von Oberflächen-Gebäude-IDs) in der Config. Der Service liefert nur die Netzlinien, deren beide Enden gebaut sind (Stufe ≥ 1).
- **Größe pro Tier:** Durchmesser der Stadtknoten in % der Szene pro Tier (und für den Bauplatz), konfigurierbar.
- 5 Tiers pro Gebäude. Standard-Schwellen: Tier 1 ab Stufe 1, Tier 2 ab 5, Tier 3 ab 10, Tier 4 ab 15, Tier 5 ab 20. Schwellen pro Gebäude überschreibbar; Universität, Nanitenfabrik und Terraformer bekommen niedrigere Schwellen.
- Stufe 0:
  - Voraussetzungen erfüllt (oder in der Bauschleife) → Bauplatz.
  - Voraussetzungen nicht erfüllt → nichts (weder Knoten noch Ring noch Netzlinie).
- Asset-Namenskonvention (nur Kugeln): `{biom}_{modell}.webp`, Fallback `sphere_generic.webp`.
### Orbit-Animation

- Auf jedem Orbitalring wandern Lichtpunkte (Anzahl nach Tier) mit der konfigurierten Umlaufzeit. Die Startphase ergibt sich aus der Uhrzeit (Phasenversatz + Zeit / Umlaufzeit).
- Der hintere Teil jedes Rings und die Lichtpunkte darauf sind von der Kugel verdeckt; vorne liegen sie über Kugel und Stadtknoten.
- Hover über einen Orbitalring (breite, unsichtbare Trefferfläche entlang der Linie, nur vorderer Teil) pausiert **alle** Bewegungen, bis die Maus die Szene verlässt. Touch: Der erste Tap pausiert und zeigt den Tooltip, der zweite navigiert.
- `prefers-reduced-motion`: Lichtpunkte stehen still.
- Animation per `requestAnimationFrame`, stoppt beim Schließen des Modals.
### Fallback bei fehlenden Assets

- Megastrukturen brauchen keine Assets.
- Fehlt eine Basiskugel, wird Modell 0 des Bioms verwendet, sonst eine generische Platzhalterkugel, sonst keine Kugel.
- Die Existenzprüfung erfolgt serverseitig über den **Asset-Katalog** (Menge vorhandener Dateinamen, gecacht). Der Browser sieht nie eine 404.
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
  - Szene: Kugeldurchmesser
  - Liste der Megastrukturen (nur sichtbare: gebaut oder Bauplatz), je: Gebäude-ID, Slot-Typ (Oberfläche/Orbit), Kategorie, Stufe, Tier, `underConstruction`, `constructionSite`
    - Stadtknoten zusätzlich: x %, y %, Durchmesser %, Stauchung (0..1), Drehwinkel (Grad), z-Index
    - Orbitalring zusätzlich: Radius, Stauchung, Neigung, Umlaufzeit, Phasenversatz, Anzahl Verkehrs-Lichtpunkte
  - Liste der Netzlinien: Paare von Gebäude-IDs (beide gebaut)
  - Kategorien: Name → Farbe
  - Urbanisierung: Grad (0..1), Darstellungsstärke, Gas-Modus, Liste der Nebenknoten (x, y, Größe, Helligkeit), Liste der Linien (Endpunkte)
- Kein Wissen über Templates oder HTML.

### Modul: AJAX-Seite `planetview`

- Neue Game-Page im AJAX-Window-Modus (wie bestehende AJAX-Seiten).
- Zeigt den aktuellen Planeten oder eine übergebene Planeten-ID.
- Zugriff nur, wenn der Planet dem eingeloggten Spieler gehört **und** `planet_type = 1` ist; sonst Fehlerantwort ohne Planetendaten.
- Sammelt die Eingaben aus den vorhandenen Strukturen: Gebäudestufen aus den Planetendaten, Bauschleife aus der serialisierten Gebäude-Queue des Planeten, Voraussetzungen über die vorhandene Prüfung auf Technologie-Zugänglichkeit, Gebäudenamen aus den Sprachdateien.
- Rendert ein eigenes Smarty-Template mit Container, Kugel-Bild und SVG-Ebene mit Megastrukturen inkl. Tooltip-Daten und Link zur Bauseite.

### Modul: Übersicht / Modal

- Das bestehende Planetenbild in der Übersicht wird klickbar und öffnet die AJAX-Seite per Fancybox (bereits eingebunden). Das Bild selbst bleibt unverändert.
- Tooltips über die vorhandene Tooltip-Bibliothek; Touch: erster Tap zeigt Tooltip, zweiter navigiert.
- „Im Bau“ wird als pulsierender Ring dargestellt (CSS/SVG), kein Asset.
- Zeichnen der Megastrukturen und die Verkehrs-Animation laufen clientseitig auf Basis der Parameter aus dem View-Model; die Gebäude-Symbole sind im Client definiert.
- Neue Sprachschlüssel für Modal-Titel und Tooltip-Format in allen vorhandenen Sprachen (mindestens de/en, übrige mit englischem Fallback).

### Abhängigkeiten

- Neue Dev-Abhängigkeit: PHPUnit via Composer (`require-dev`). Keine neuen Laufzeit-Abhängigkeiten.

## Testing Decisions

- Gute Tests prüfen nur externes Verhalten des PlanetView-Services: gegebene Eingaben → erwartetes View-Model. Keine Tests auf private Methoden, interne Hilfsstrukturen oder exakte Reihenfolge, sofern sie nicht Teil des Vertrags ist (z-Index ist Vertrag).
- Getestet wird ausschließlich der **PlanetView-Service** (einzige Seam), mit In-Memory-Asset-Katalog und Test-Config. Abzudecken:
  - Bildname → Biom/Modell für alle 7 Biome, inklusive Modulo-Verteilung und ungültiger Bildnamen.
  - Stufe → Tier an allen Schwellen (Grenzwerte: 0, 1, 4, 5, 9, 10, 19, 20, 255), inklusive gebäudespezifischer Schwellen.
  - Fallback Kugel: fehlende Kugel → Modell 0 → generischer Platzhalter → keine.
  - Stufe 0 mit/ohne erfüllte Voraussetzungen → Bauplatz bzw. keine Megastruktur; Bauschleife → `underConstruction`, auch bei Stufe 0.
  - Slot-Typ, Kategorie und Ring-Parameter je Gebäude gemäß Config.
  - Durchmesser pro Tier bzw. Bauplatz gemäß Config; Verkehrs-Lichtpunkte pro Tier.
  - Projektion: Slot in Kugelmitte → Stauchung 1; Stauchung nimmt mit dem Abstand zur Mitte ab; Drehwinkel zeigt radial (z. B. Slot rechts der Mitte → 0°/180°, darüber/darunter → ±90°, je nach gewählter Konvention).
  - z-Index-Ordnung folgt der y-Position.
  - Netzlinien: nur Paare mit beiden Enden gebaut; Bauplätze und ungebaute Gebäude erzeugen keine Linie.
  - Urbanisierung: Grad aus Feldern (0, Teilwert, voll, > voll → 1, Maximalfelder 0 → 0); Kurve gemäß Exponent; gleiche Eingaben + gleiche Planeten-ID → identische Nebenknoten, andere ID → andere; Anzahl/Fläche wächst monoton mit dem Grad; Nebenknoten liegen in der Kugel und häufen sich um gebaute Stadtknoten; Gas → keine Tönung.
- Nicht automatisiert getestet (manuelle Prüfung): AJAX-Seite inkl. Zugriffsprüfung, Template, SVG-Darstellung, Modal, Tooltips, Touch, Skalierung, Verkehrs-Animation, Verdeckung, Pause, reduzierte Bewegung, Lesbarkeit auf allen Biomen.
- Prior Art: Im Repo gibt es keine nutzbare PHP-Testinfrastruktur (nur ein PhantomJS-Stub). Die PHPUnit-Einrichtung ist Teil von Slice 1.1 und setzt das Muster für künftige Tests.

## Out of Scope

- Mondansicht (Mondbasis, Phalanx, Sprungtor) – Phase 2.
- Biom-spezifische Stile der Megastrukturen – Phase 2.
- Ersetzen der alten Planeten-JPGs in Übersicht, Planetenliste, Galaxie und Planetenauswahl – Phase 2.
- Animationen außer dem Verkehr auf den Orbitalringen und dem Bau-Puls (Wolken, Rotationsillusion) – Phase 2.
- Überarbeitung der Basiskugeln (z. B. Nachtseite mit Stadtlichtern).
- Drehbarer 3D-Globus / WebGL.
- Zoom und Pan.
- Ansicht fremder Planeten (würde Spionage ersetzen).
- Darstellung von Flotten, Verteidigung oder Forschung.
- Jegliche Änderung an Spielmechanik, Planetenerstellung oder Datenbankschema.
- Bild-Assets für Gebäude (entfallen durch Phase 1c).

## Further Notes

- Offene Punkte, Risiken und nicht Geprüftes: `docs/specs/planetview-open-points.md`.

- Asset-Volumen (final): nur Kugeln – 7 Biome × 2–3 Modelle (14–21) + generische Kugel. Megastrukturen sind Code.
- Der Styleguide `docs/planetview-assets.md` beschreibt die Kugel-Assets sowie das visuelle Vokabular der Megastrukturen (Farben, Tiers, Slot-Schablone).
- Die Universität ist sehr teuer und erreicht praktisch nur Stufe 1–3; ihre Schwellen sollen entsprechend niedrig sein, damit Fortschritt sichtbar bleibt. Gleiches gilt abgeschwächt für Nanitenfabrik und Terraformer.
- Biomnamen folgen der bestehenden (deutschen, teils historisch geschriebenen) Konvention im Code, z. B. `dschjungel`, damit die Ableitung aus dem gespeicherten Bildnamen ohne Mapping-Tabelle funktioniert.
