# 2D-Szene mit prozeduralen SVG-Megastrukturen statt WebGL oder Gebäudebildern

Die Planetenansicht zeigt Gebäude als planetengroße, leuchtende Infrastruktur im Stil von Coruscant: Stadtknoten auf der Oberfläche, Netzlinien und Orbitalringe mit Verkehr. Wir bleiben bei einer 2D-Szene mit statischer Kugel (ein Bild pro Biom). Die Megastrukturen zeichnet der Client **prozedural als SVG** aus den Parametern des View-Models (Position, Tier, Kategorie, Bahn). Bilder pro Gebäude gibt es nicht mehr.

## Considered Options

- **Gebäudebilder pro Gebäude und Tier (KI-generiert, Phase 1/1b):** Sie verschmolzen mit dem Gelände bzw. wirkten wie aufgeklebte Einzelbauten. Dazu kamen 80+ Assets, eine externe Produktion und schwer zu haltende Stilkonsistenz.
- **Prozedurales SVG (gewählt):** Ringe, Speichen, Linien und Glow sind reine Geometrie. Tiers sind Parameter statt Dateien, die Darstellung bleibt bei jeder Größe scharf, und die Projektion auf die Kugel (Stauchung zum Rand) lässt sich als Ellipsen-Transformation berechnen. Es gibt keine Asset-Pipeline für Gebäude und keine neue Laufzeit-Abhängigkeit.
- **WebGL (z. B. three.js):** Eine echte Projektion auf eine drehbare Kugel wäre möglich, kostet aber eine neue Laufzeit-Abhängigkeit und deutlich mehr Aufwand. Bei einer statischen Kugel bringt das keinen sichtbaren Mehrwert.

## Consequences

- Die Kugel bleibt statisch. Die Projektion ist eine Näherung (Ellipse pro Stadtknoten, abhängig vom Abstand zur Kugelmitte), keine echte Kugelabbildung.
- Das Aussehen der Megastrukturen ist Code (Template/JS/CSS), nicht Kunst. Änderungen am Stil erfordern Code-Änderungen statt neuer Bilder.
- Nur die Kugeln bleiben Bild-Assets, mit der bestehenden Pipeline und Fallback-Logik.
- Die Gebäudebilder aus Phase 1b sind im Git-Verlauf erhalten (Commit `4fe3e3f`).
- **Urbanisierung (Phase 1d)** folgt demselben Muster: Der Service berechnet deterministisch (Seed = Planeten-ID) Grad, Darstellungsstärke, Nebenknoten und Linien; der Client zeichnet Stadt-Tönung, Lichterteppich, Liniennetz und Nebenknoten prozedural als SVG daraus. Es gibt keine Stadt-Texturen oder Overlay-Bilder; die Kugelbilder bleiben unverändert und werden nur abgedunkelt.
