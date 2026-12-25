# Gemeinsame Kartenebene für Leaflet

## Entscheidung

OpenWoIst und iCloud Services verwenden dieselbe Darstellung in Kachel und
IPSView. Beide abonnieren MapVisualizationHelper zusätzlich zu OpenFreeMapHelper.
Eine PHP-Schnittstelle bündelt Designerfelder, Farbkarten und Ressourcen.
Zwei unabhängig prüfbare Skripte trennen die Kartenebene von der Listenbedienung.
Der Vektorstil, das Laden des Renderers und der Sitzungsspeicher bleiben bei
OpenFreeMapHelper. Die bestehenden HTML-Seiten, Frame-Loader, WebHooks und
Aktionsprotokolle bleiben in den Libraries.

## Vergleich vor der Umstellung

| Bereich | OpenWoIst | iCloud Services | Gemeinsamer Vertrag |
| --- | --- | --- | --- |
| Darstellung | DivIcon, SVG, Kontrast aus Hintergrund, Durchmesser 18–96 px | CircleMarker, Tooltip, Modellzuordnung, Radius 4–48 px, Auswahl vergrößert | DivIcon mit Durchmesser in Pixeln, Text oder SVG, Status und optionaler Vergrößerung |
| Überlagerung | Transitive Gruppen, Kreis, Raster, kürzere Linien, gemessene Attribution, auswählbarer Zähler | Kreis mit Drehversuchen, pauschal 24 px Reserve, Gruppenpopup am ersten Gerät | Gruppierung in Bildschirmkoordinaten nach OpenWoIst mit gemessenen Bedienelementen und Quellenangaben |
| Zonen | Dauerhafte Kreise, gemessene Labels, Hindernisfläche um den Fächer | Farben je Zone, geschätzte Textbreite, Stichproben auf Linien, verknüpfte Anwesenheit | Sichtbare Kreise mit Meterradius, gemessenen Labels und reservierten Flächen |
| Liste | Quelle, Positionsstatus, HTML-Drag, Sortieraktion | Konto, Erreichbarkeit und GPS getrennt, Pointer-Drag mit Scrollen | Gemeinsame Bedienelemente, Filterwerte und Reihenfolgeaktionen aus dem Modul |
| Zustand | Gespeicherte Ansicht und Auswahl, Quellenfilter | Zusätzlich Popup, Kontofilter, Genauigkeitskreis am Messpunkt | Kamera und Objektidentität bleiben im Modul. Aktualisierungen passen den Ausschnitt nicht neu ein. |

## Grenzen

Die Karte erhält nur darstellbare Daten, stabile IDs und Auswahlfunktionen.
Das Modul kennt Modellnamen, fachlichen Status, Geofences, Verweildauer,
Konten, Quellen, Adressauflösung und Speicherung. Eine ausgeblendete Zone
wirkt weiterhin auf die fachliche Auswertung. Verschobene Symbole ändern nur
die Leaflet-Ebene. Originalpositionen bestimmen Auswahl, Genauigkeit und
Kartenausschnitt. Bestehende Properties, Standardwerte und gespeicherte
Reihenfolgen benötigen keine Migration.
