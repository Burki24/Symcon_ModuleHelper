# Visu Toolkit – Technische Abschlussdokumentation und Kompatibilitätsmatrix

**Stand 1. Januar 2027 · Phase 6.8**

Acht Bibliotheken nutzen die gemeinsame Gestaltungsquelle. Die automatischen
Tests prüfen 83 Designer-Ausgaben auf neun Entwicklungsständen. Im Praxistest
auf Symcon 10.0 mit Visu Toolkit 1.5 folgten alle 50 eingebundenen Ausgaben dem
Wechsel der Akzentfarbe und der Rückkehr zur Ausgangsfarbe. Für OpenCalendar 2.1
steht der Systemtest noch aus.

## Kompatibilitätsmatrix

Die Mindestversion stammt aus `compatibility.version` der jeweiligen
`library.json`. Die Versionslinks führen zu den geprüften Quellständen.
Bei OpenCalendar steht der Build hinter der Version. Ein Strich kennzeichnet
eine Linie ohne produktiven Testlauf in dieser Abnahme.

| Bibliothek | Branch | Symcon ab | Entwicklung | Designer K / I | Praxistest | Live K / I |
|---|---|---:|---|---:|---|---:|
| OpenWoIst | `dev` | 9.0 | [1.15](https://github.com/Burki24/OpenWoIst/tree/6456aae26f2412dea798d9a00bfcf0b65bf9e99e) | 1 / 1 | [1.13](https://github.com/Burki24/OpenWoIst/tree/0695bf5a1c90f0939944ee92540dee9a251ce5ff) | 1 / 1 |
| iCloud Services | `dev` | 9.0 | [0.94](https://github.com/Burki24/iCloudServices/tree/80a37c757f959d2cde731b22e43b0cbde1c3e90c) | 4 / 3 | [0.92](https://github.com/Burki24/iCloudServices/tree/89ed0fb08a93ec575f6988c8eacc473b2f328645) | 7 / 4 |
| OpenHomeAlarm | `dev` | 9.0 | [1.468](https://github.com/Burki24/OpenHomeAlarm/tree/cdb5b14bfb2fcfbab1103ac8843bd870edc375c0) | 1 / 1 | [1.466](https://github.com/Burki24/OpenHomeAlarm/tree/8a067197126d7665504bd0f3ac708a984d7466af) | 1 / 1 |
| OpenCalendar | `dev` | 9.0 | [2.1 / 1296](https://github.com/Burki24/OpenCalendar/tree/3267ae8abf22f233083b41050ddfc22ee1e766ab) | 1 / 1 | offen | – |
| OpenCalendar | `dev_9.1` | 9.1 | [3.0 / 1399](https://github.com/Burki24/OpenCalendar/tree/79c87b2a6d645c35e3f626ba4055e67db84c863a) | 1 / 1 | [3.0 / 1395](https://github.com/Burki24/OpenCalendar/tree/bbd9731f7bf47ec5b9d3858fe7e6ea1d1434f959) | 1 / 1 |
| BlueIris | `dev` | 9.0 | [3.36](https://github.com/Burki24/BlueIris/tree/c358bd7558b556c64dc964e1cac8cc59d801ccb0) | 2 / 1 | [3.34](https://github.com/Burki24/BlueIris/tree/d6d623742b99127552025b3ea61fd6279fefd42f) | 2 / 1 |
| eCharts | `dev` | 9.0 | [1.463](https://github.com/Burki24/eCharts/tree/a7c1fa3ff35824fbc4be894ff88ee26d83352849) | 30 / 30 | [1.461](https://github.com/Burki24/eCharts/tree/e3d20f26c17624ebebf5b2dc7900a3a9039ecc78) | 6 / 6 |
| LMNB | `dev` | 9.0 | [3.58](https://github.com/Burki24/LMNB/tree/dd1457c3b51c5a8ca043881000ec135c997ba4bd) | 2 / 2 | [3.56](https://github.com/Burki24/LMNB/tree/11b1b9a26c8a3186e32f362ded1dcffb4a08dc7f) | 9 / 8 |
| Z2MAutomations | `dev` | 9.0 | [0.244](https://github.com/Burki24/Symcon_Z2MAutomations/tree/fd4f3e26179078a981e55c8b2a1135ff7175f8e6) | 1 / 0 | [0.242](https://github.com/Burki24/Symcon_Z2MAutomations/tree/c22ff6e876dc388381a88d97d245cfc42cdd72aa) | 1 / 0 |
| **Gesamt** | | | | **43 / 40** | | **28 / 22** |

**K / I** steht für Kachel und IPSView. Zur Kachelseite gehört auch die
HTML-Box **Letzte Alarme** der BlueIris-Kamera. Die Spalte **Designer** zählt die
geprüften Kombinationen aus Modulklasse und Ausgabe je Entwicklungslinie.
**Live** zählt die tatsächlich eingebundenen Ziele. Ein Designer kann mehrere
Ansichten steuern. Beispielsweise teilen sich die beiden Anwesenheitsvarianten
eine IPSView-Quelle. Umgekehrt waren von 30 Diagrammtypen sechs im Einsatz.
Die beiden Summen sind daher keine Abdeckungsquote.

Die acht produktiv geprüften Versionsstände enthalten dieselben Laufzeitquellen
wie die jeweils verlinkten Entwicklungsstände. Die zwischenzeitlichen Änderungen
betreffen Dokumentation, Prüfungen, Workflows und Metadaten. Die Tabelle
dokumentiert den Prüfstand und trifft keine Aussage zur Store-Freigabe.

## Was die einzelnen Designer steuern

| Modul | Umfang und Besonderheiten |
|---|---|
| OpenWoIst | Kachel und IPSView haben eigene Gestaltungsquellen. Die Karte berechnet den Textkontrast im Client auf der tatsächlich dargestellten Auswahlfläche. |
| iCloud Services | WoIst, Anwesenheit und Fotos unterstützen beide Ausgaben. Beim Gerät gilt die Auswahl nur für die Kachel. Vier Gerätekacheln waren eingebunden. Die Übernahme der Karteneinstellungen in WoIst koppelt die Farbquellen nicht. |
| OpenHomeAlarm | Die Gestaltungsquelle gilt für das Dashboard. Die Sperre der Designer bei scharfer Anlage bleibt wirksam. Die produktive Prüfung erfolgte im unscharfen Zustand. |
| OpenCalendar | Beide Entwicklungslinien besitzen einen Designer für die Kalenderansicht je Ausgabe. Nach der Initialisierung auch den Inhalt der eingebetteten IPSView-Ansicht prüfen. |
| BlueIris | Die Ansicht unterstützt beide Ausgaben. Die HTML-Box **Letzte Alarme** folgt dem Kameradesigner. Normaler Clip-Link und fokussierter Link liegen auf unterschiedlichen Flächen. |
| eCharts | Bei **Kacheldesign verwenden** übernimmt IPSView die Quelle und die Kontrastoption der Kachel. Individuelle Diagrammfarben behalten Vorrang. Progress und RadarHistory behalten die Farben der importierten JSLive-Modelle und zählen nicht zu den 30 regulären Typen. |
| LMNB | Station und Übersicht haben getrennte Designer für beide Ausgaben. Im Praxistest waren die Stationskachel, zwei Stationsansichten und sechs Ausgaben der temporären Übersicht eingebunden. |
| Z2MAutomations | Die Gestaltungsquelle betrifft die äußere Bedienleiste der nativen Kachel. Getestet wurde eine isolierte Instanz ohne MQTT-Verbindung. |

Die sechs produktiv geprüften eCharts-Typen waren `EChartsCandlestick`,
`EChartsBarPolar`, `EChartsBarHistory`, `EChartsTimeSeries`, `EChartsBarCategory`
und `EChartsGaugeSingle`. Für alle sechs wurden auch die Farben der laufenden
IPSView-Datenabfrage mit der ausgelieferten Ansicht verglichen.

## Kompatibilität bestehender Installationen

Die Anbindung bleibt optional. Der [VisuToolkitHelper](../README.md#visutoolkithelper)
liest `WWXVT_GetColors` der gewählten Visu Zentrale. Welche Werte zur Verfügung
stehen, hängt von der Installation und der Antwort der Zentrale ab.

| Voraussetzung | Verfügbare Gestaltung |
|---|---|
| Ohne Toolkit oder ohne verfügbare Funktion | Lokale Gestaltung und gespeicherte Einstellungen bleiben nutzbar. |
| Visu Toolkit ab 1.3, aktive Zentrale, gültiges Schema 1 | Das Modul verwendet die gelieferten Rollen und die verfügbaren Palettenfarben. |
| Visu Toolkit ab 1.5 und zugeordnete Kachelvisualisierung mit eigenem Design | Zusätzlich können bis zu 16 Designwerte übernommen werden. |
| Zentrale mit leerem `design` | Die gültigen Farben bleiben verfügbar, etwa bei individuellen Benutzereinstellungen der Kachelvisualisierung. |

| Gespeicherte Auswahl | Wirkung beim Laden und nach Updates |
|---|---|
| `VisuToolkitColorSource = -1` | Standard für bestehende Instanzen. Eine frühere Zuordnung über `VisuToolkitInstance` liefert weiterhin Statusfarben. Ohne Zuordnung bleibt die lokale Gestaltung aktiv. |
| `VisuToolkitColorSource = 0` | Eigene Gestaltung, auch wenn eine frühere Instanz-ID gespeichert ist. |
| Positive ID und `VisuToolkitUseDesign = false` | Die gültigen, im Modul zugeordneten Rollen und Palettenfarben gelten. Dies bleibt die Vorgabe für bisherige Farbquellen. |
| Positive ID und `VisuToolkitUseDesign = true` | Zusätzlich greifen die verfügbaren Designwerte. Der Design-Akzent hat bei Auswahl und Fokus Vorrang. |
| Fehlendes oder unvollständiges Design | Gültige Farbzuordnungen bleiben wirksam. Für offene Felder gelten die lokalen Einstellungen. |
| Fehlende Zentrale oder ungültige Antwort | Die lokale Gestaltung greift. Der gespeicherte Bezug bleibt abwählbar. Es gibt keinen automatischen Wechsel auf eine andere Zentrale. |

Für die unabhängige IPSView-Auswahl heißen die Eigenschaften
`IPSViewVisuToolkitInstance`, `IPSViewVisuToolkitColorSource` und
`IPSViewVisuToolkitUseDesign`. Bei Vorlagen, Profilen oder Medien ruht die Auswahl für den eigenen
Stil. Der Designer sperrt nur tatsächlich übernommene Farbfelder. Beim
Zurückschalten sind die gespeicherten lokalen Werte wieder verfügbar.

### Datenfluss und Kontrast

1. Die Zentrale liefert bis zu acht Rollen, acht Palettenfarben und 16
   [Designparameter](../README.md#optionales-design-der-kachelvisualisierung).
   Der Helper prüft die Werte einzeln. Eine Radiusstufe von null ist gültig.
   Die Fehlerfläche `design.errorColor` bleibt von der Rolle `roles.error`
   getrennt. Titelwerte bleiben Indizes.
2. Der Helper beobachtet die gewählte Zentrale und bei Designübernahme auch
   deren Kachelvisualisierung. Die Kachel ersetzt die bisherige CSS-Schicht.
   Fehlt das Feld `design` in einer Aktualisierungsnachricht, bleibt das Design
   erhalten. Ein leeres Objekt entfernt es. Zusätzliche Ausgaben werden über
   `RefreshVisuToolkitPages` aktualisiert.
3. Der [eigene IPSView-Stil](../README.md#gestaltung-von-kachel-und-ipsview)
   berücksichtigt die Designwerte vor der Ableitung weiterer Farben.
   Lokale Optionen wie Deckkraft, Schatten und Rahmenbreite bleiben erhalten.
4. `TileAutoSelectionContrast` und `IPSViewAutoSelectionContrast` sind
   standardmäßig aus. Bei aktivierter Korrektur und einem Kontrast unter
   4,5 zu 1 wählt der gemeinsame Helper Schwarz oder Weiß. Für die gemischte
   Kachelauswahl gelten 18 Prozent Akzent auf der Kartenfarbe. Auf dem
   Vollton in IPSView zählt die Akzentschrift. Ein geerbtes Kacheldesign
   übernimmt auch die Auswahlgestaltung.

## Abnahme und verbleibende Nachweise

Die technische Gesamtabnahme umfasste 19 vorhandene und zwei temporäre
Instanzen. Geprüft wurden lokale Werte, reine Farben, vollständiges Design,
Kontrast aus und ein, der Wechsel zu einer zweiten Zentrale ohne eigenes
Design und der Rückfall bei einer fehlenden Quelle. Eine unbelegte ID
simulierte den Ausfall. Beide Zentralen blieben in Betrieb.

Für die Live-Prüfung wechselte ausschließlich die Akzentfarbe des Testdesigns
von `#00CDAB` auf `#164377` und wieder zurück. Zwischen den Messpunkten
wurden die Modulkonfigurationen nicht erneut übernommen. Geprüft wurden
Kachelsnapshot, IPSView-Einbindungen, HTML, CSS und nachgeladene Daten.
Die clientseitige Korrektur von OpenWoIst wurde zusätzlich mit synthetischen
Daten in Chromium geprüft. Die ursprüngliche IPSView-Datei wurde bytegenau
wiederhergestellt. Die abschließenden Konfigurationsvergleiche waren ohne
Abweichung.

Bei OpenCalendar waren die IPSView-Werte erst nach Abschluss der
Initialisierung aktuell. Bei OpenHomeAlarm wich ein zusammengefasster
Diagnoseprüfwert kurz ab. Die Ursache blieb offen. Wiederholte Kontrollen
bestätigten den Ausgangswert einschließlich Ereignisliste und Alarmspeicher.

| Offener Nachweis | Prüfumfang |
|---|---|
| OpenCalendar 2.1 auf Symcon 9.0 | Beide Ausgaben vom lokalen Modus über Farb- und Designübernahme bis zum Ausfall und zur Rückkehr prüfen. |
| OpenCalendar 3.0 auf Symcon 9.1 | Die Abnahme auf 10.0 durch einen separaten Lauf auf der Mindestversion ergänzen. |
| Nativer IPSView-Client | Darstellung und Bedienung direkt am Endgerät prüfen, insbesondere Auswahl, Fokus und Kontrast nach einem Live-Wechsel. |

## Pflege bei Änderungen

Der geprüfte [Helper-Stand](https://github.com/Burki24/Symcon_ModuleHelper/blob/be396d1a6e7fbfa10d1218796fc104ac77b64b3e/manifest.json) ist `Symcon_ModuleHelper` 3.35.0
mit `VisuToolkitHelper` 1.3.0. Helper und Übersetzungskatalog stimmten auf
allen neun Linien mit den Prüfsummen im Manifest überein.

- Änderungen am Vertrag mit [den zentralen Tests](../tests/visu-toolkit.php)
  und `php tests/run.php` prüfen. Bestehende Statuszuordnungen, teilweise
  Antworten und die Rückkehr zur lokalen Gestaltung einbeziehen.
- Für jede neue Ausgabe die erzeugten Formulare und die wirksame Darstellung
  im Modul testen. Die geprüften Linien verwenden
  [Symcon_ModuleCI v1.3.0](https://github.com/Burki24/Symcon_ModuleCI/tree/v1.3.0#visu-toolkit-designer-checks).
  `VisuToolkitCheck::form` prüft die Bedienelemente. `VisuToolkitCheck::colors`
  vergleicht feste Farbwerte mit `tests/visu-colors.txt`. Geänderte Werte
  vor der Übernahme fachlich prüfen und begründen.
- Beim Fortschreiben der Matrix Mindestversion, Entwicklungsstand und
  tatsächlich getestete Systemversion getrennt erfassen. Nur durchgeführte
  Systemtests in die Live-Spalte aufnehmen. Installationsdaten und einzelne
  Objektkennungen verbleiben im lokalen Prüfprotokoll.
