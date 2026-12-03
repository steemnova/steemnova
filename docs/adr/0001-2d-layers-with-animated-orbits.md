# 2D-Bild-Ebenen mit animierten Orbits statt WebGL

Die Planetenansicht soll wie *Sins of a Solar Empire* wirken: Megastrukturen auf der Oberfläche und Stationen, die um den Planeten kreisen. Wir bleiben trotzdem bei gestapelten, prozentual positionierten 2D-Bild-Ebenen (CSS) mit statischer Kugel. Nur die Orbit-Megastrukturen bewegen sich per JS auf gestauchten Ellipsen, und eine z-Index-Umschaltung lässt sie hinter der Kugel verschwinden.

## Considered Options

- **2D-Ebenen, statisch:** am einfachsten, aber ohne lebendige Orbits fehlt der Sins-Charakter.
- **2D-Ebenen mit animierten Orbits (gewählt):** Die bestehende KI-Bild-Pipeline (ein Sprite pro Gebäude und Tier, austauschbar ohne Code), der reine PHP-Service und das Theme-unabhängige Asset-Verzeichnis bleiben nutzbar. Es kommt keine Laufzeit-Abhängigkeit hinzu.
- **WebGL (z. B. three.js):** drehbare Kugel und an der Kugelnormalen ausgerichtete Bauten wirken am echtesten. Dafür bräuchte es aber 3D-Modelle oder Billboards statt KI-Bilder, eine neue Laufzeit-Abhängigkeit und deutlich mehr Aufwand. Die gesamte Asset-Produktion müsste neu aufgesetzt werden.

## Consequences

- Sprites zeigen immer dieselbe Ansicht. Eine Station sieht auf der Rückseite der Bahn genauso aus wie vorne, die Tiefe wird nur über Größe und Helligkeit angedeutet.
- Die Ausrichtung auf der Kugel wird über eine gedämpfte CSS-Rotation angenähert, nicht echt projiziert.
- Wer später auf WebGL umsteigen will, muss alle Megastruktur-Assets neu produzieren. Die Spielmechanik, der Service-Vertrag (Slots, Tiers, Bahnparameter) und die Config lassen sich weiterverwenden.
