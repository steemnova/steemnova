# Handoff: Planetview Slice 1d.3 – Feinschliff Urbanisierung bei niedriger/mittlerer Bebauung

Spec: `docs/specs/planetview.md` („Urbanisierung“). Glossar: `CONTEXT.md`. ADR: `docs/adr/0001-procedural-svg-megastructures.md`.
Vorheriger Stand: `docs/specs/handoffs/planetview-1d-status.md` (Commit `f13a762`) – lies ihn vollständig (Renderer `drawUrbanization` in `scripts/game/overview.js`, Config `urbanization`, Skripte `/tmp/pvpw/shoot.sh`, `sheet.js`, `pv.js`, `touch.js`).
Stilreferenz: `~/Downloads/Coruscant-EotE.webp` (per `dwebp` in ein eigenes Temp-Verzeichnis konvertieren, mit dem Read-Tool ansehen).
Branch: `feature/planetview`. **Nicht committen.**

## Problem (Sichtung Orchestrator, `/tmp/pvpw/out/sheet.png`)

- Bei 5–40 % wirkt die Stadt-Tönung wie **graue, wolkige Kleckse** (große weiche dunkle Flecken mit klaren Umrissen), nicht wie Stadt – besonders auf hellen Biomen (Eis, Wüste) und den Platzhalter-Kugeln. Die Referenz zeigt Stadt als **feine Körnung**: dichter, rötlich-amber Lichterteppich, feine Linien, dunkle Grundtönung nur dort, wo es dicht ist, mit ausfransenden, körnigen Rändern statt glatter Blob-Konturen.
- Eis bei 100 %: Naturflecken erscheinen als helle, verwaschene Inseln.
- 100 % sieht gut aus und soll im Wesentlichen so bleiben.

## Ziel

Niedrige und mittlere Bebauung lesen sich als **wachsende Stadt** (Lichter und Körnung zuerst, Tönung erst mit Dichte), Ränder der urbanisierten Fläche sind körnig/ausfransend, Naturflecken bei 100 % wirken natürlich (kleiner, weniger leuchtend, ggf. weniger). 100 % bleibt so überzeugend wie jetzt.

## Hinweise (keine Pflicht)

- Tönungs-Deckkraft stärker an lokale Dichte und `strength` koppeln (bei niedriger Stärke kaum Tönung, Lichter dominieren); kleinere Tönungsflecken in größerer Zahl statt weniger großer; Rauschen/Körnung über ein SVG-`feTurbulence`-Mask oder viele kleine Punkte am Rand.
- Lichterteppich: dichter und clumpiger (Referenz hat rötliche Ballungen), bei niedriger Stärke um die Stadtknoten konzentriert.
- Performance im Blick behalten (einmal zeichnen, nicht pro Frame; Anzahl Elemente moderat).
- Änderungen an der Verteilung im Service nur per `mattpocock-skills:tdd`.

## Abnahmekriterien

- `tests/vendor/bin/phpunit` grün, `php -l`, `node --check` sauber, `pv.js`/`touch.js` ohne Fehler.
- Neuer Kontaktbogen alle 7 Biome × 5/40/100 %, mit dem Read-Tool vor/nach verglichen; Pfade im Status.
- Keine Kugel-Datei verändert.

## Abschluss

Ergänze `docs/specs/handoffs/planetview-1d-status.md` um einen Abschnitt „Nachtrag 1d.3“ (Änderungen, Screenshot-Pfade, offene Punkte). Styleguide/Spec nur nachziehen, falls sich Config-Stellschrauben oder Verhalten ändern.
