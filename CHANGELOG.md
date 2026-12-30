# Unveröffentlicht

## Neu

- Der Formularhelper verbindet Farbrollen, übersetzte Feldnamen und nummerierte Beispielgrafiken. Blue Iris ist für die Helper-Verteilung auf `dev` eingetragen.

- Kachel- und IPSView-Designer können dieselbe Abschnittsfolge verwenden.
  Module wählen ihre sichtbaren Farbrollen. Beim Kopieren eines Stils
  bleiben ausgeblendete Farbwerte erhalten.
- `MapVisualizationHelper` bündelt Marker, Gruppenauswahl, Zonenkreise,
  Listenbedienung und Designerfelder für Leaflet-Karten in Kachel und IPSView.
  Gespeicherte Radien und Durchmesser behalten ihre bisherige Bedeutung.
- `VariablePresentationNormalizationHelper` ergänzt lesende, verlustbewusste Schnappschüsse
  nativer Darstellungen und Legacy-Profile für JSLive und SymconECharts. Native
  Definitionen erhalten Formatierung, Zustände, Icons und Farben; unbekannte
  Regeln bleiben mit vollständigem Original blockiert. Bestehende Variablen,
  Darstellungen, Actions und Werte werden nicht verändert.

## Fixes

- Geofencing, Adressauflösung und deren JSON-Cache lassen sich aus mehreren
  gleichzeitig geladenen Modulbibliotheken nutzen.

- Die gemeinsame Mausradsteuerung gibt Eingaben an Scrollgrenzen an den nächsten
  beweglichen Bereich weiter, auch an den Dokument-Viewport in verschachtelten
  Kacheln. Ein bereits bewegter Bereich wird nicht doppelt gescrollt; offene
  Dialoge schützen weiterhin ihren Hintergrund. Regressionen prüfen obere,
  untere und horizontale Grenzen sowie echte Browser-Mausradaktionen.
  Beim Laden nennt der vorhandene native Debugkanal die verwendete Ressource
  und ihre Inhaltskennung, ohne Mausbewegungen oder Formulareingaben zu übertragen.

- Der Deklarationsschutz der acht gemeinsamen JSLive-/SymconECharts-Helper
  umfasst jetzt die Trait-/Klassendefinition selbst. Dadurch verhindert er auch
  bei bereits im OPcache geladenen Bibliothekskopien erneute Deklarationen.
  Regressionstests prüfen getrenntes Vorladen und wiederholtes gemeinsames Laden
  in beiden Reihenfolgen über einen aktiven PHP-Testserver. Öffentliche APIs,
  Ressourcenauflösung und bestehende Consumer-Konfigurationen bleiben erhalten.

- Die gemeinsamen Helper von JSLive und SymconECharts lassen sich im selben
  PHP-Aufruf aus getrennten Bibliotheksverzeichnissen laden, ohne Traits oder
  Klassen erneut zu deklarieren. Beide Libraries benötigen das aktualisierte
  Bundle. Katalogbesitzende Helper behalten ihre eigenen Übersetzungsverzeichnisse;
  bestehende APIs, Quellen und Darstellungen bleiben erhalten. Regressionstests
  prüfen beide Ladereihenfolgen, wiederholtes Laden und getrennte Katalog-Caches.

- `VariablePresentationNormalizationHelper` erhält die von Symcon 9.1 gemeinsam
  gelieferten Felder `DISPLAY_TYPE`, `PREVIEW_STYLE` und `SHOW_PREVIEW` mit ihren
  nativen Typen. Der vollständige beobachtete Parametersatz, SDK-Rundlauf,
  Feldbilanz und explizite Null-/False-Werte sind durch Regressionstests
  abgesichert; bestehende Formatierung und Prozentregeln bleiben erhalten.

- `VariablePresentationNormalizationHelper` erhält das von Symcon 9.1 gelieferte
  ganzzahlige `CONTENT_COLOR` unabhängig von `COLOR`. Gültige Farbangaben
  blockieren den JSLive-Export nicht mehr; Originaldaten, native Parameter,
  SDK-Ausgabe und Feldbilanz bleiben vollständig erhalten. Ungültige Typen
  und weiterhin unbekannte Parameter werden unverändert abgewiesen.

- `ResponsiveVisualizationHelper` berücksichtigt den nativen Maximieren-Button
  unabhängig von der Kachelüberschrift. Bei verborgenem Titel hält eine optional
  markierte obere Bedienleiste rechts Platz frei; die übrige Fläche bleibt frei.
  Sichtbarer Titel, ausgeblendeter Button und IPSView behalten ihre Abstände.

- `DebugFlowHelper` ergänzt einen rückgabewert- und ausnahmetreuen Callback-Ablauf
  mit ausgeglichenen Start-/Endereignissen. Fachliche Boolean-Erklärungen und
  optionale sichere Schreibmetadaten wie Einheiten bleiben beim Consumer.
  Native Debugfehler verändern keine Verarbeitung; einzelne Ereignisse erhalten
  auch außerhalb eines aktiven Ablaufs eine Vorgangskennung.

- Debug-Ausgaben maskieren nun auch deutsche Passwortfelder und vollständig zitierte oder unzitierte Geheimnisse mit Leerzeichen. Zusätzliche sensible Feldnamen schützen auch Freitext-Zuweisungen; bei Fehlern der Musterprüfung werden betroffene Texte zurückgehalten. Regressionstests sichern verschachtelte Daten, JSON, Base64, URLs, Anführungszeichen und unveränderte Statusfelder ab.

# Changelog

- `ChunkedJsonTransferHelper` 1.1.0 verhindert die Überschreitung des gesamten Symcon-Instanzbufferlimits durch verschlüsselte temporäre Transferdateien, eine instanzweite Bufferbudgetprüfung und synchronisierte Metadatenpflege. Regressionstests prüfen große parallele Transfers, Datenintegrität, Ablaufbereinigung, Neustart, Quoten und bestehende Buffertransfers.

- `IPSViewHTMLPageHelper` 1.5.0 speichert die Objekt-IDs seiner WebContent-Ausgaben dauerhaft. Verschobene oder umbenannte Variablen werden weiter aktualisiert und neu generiert, ohne Duplikate anzulegen. Bestehende direkte Kindvariablen werden übernommen; die explizite Löschaktion berücksichtigt auch verschobene Ausgaben. Bereits verwaiste Ausgaben werden nicht global anhand ihres Namens gesucht.

- `IPSViewStyleConfigurationHelper` 1.0.6 erlaubt Modulen, die im Konfigurationsformular sichtbaren nativen IPSView-Familien über einen neutralen Hook einzuschränken.
- `IPSViewHTMLPageHelper` 1.4.1 liefert die gemeinsame Neugenerierungsaktion als einzelnen, von normalen Symcon-Buttons unterstützten `onClick`-String aus.
- `IPSViewHTMLPageHelper` 1.4.0 zentralisiert den Formularbutton und die Action zur manuellen Neugenerierung registrierter IPSView-WebContent-Seiten.

## Unreleased

### Fixed

- `OpenFreeMapHelper` bietet einen validierten, tabgebundenen Sitzungsspeicher für Kartenmittelpunkt, Zoom, Auswahl und Popup über den Neuaufbau eines nativen Kachel-iframes hinweg. Scope-Trennung, Ablaufzeit, beschädigte Daten und gesperrter Browser-Speicher sind abgesichert.

- `OpenFreeMapHelper` deklariert Abhängigkeiten mit dem vom Vendor-Sync ausgewerteten Feld `dependencies`. Die CI prüft das vollständige eigenständige Kartenbundle einschließlich transitiver Helper und aller Ressourcen; der Manifestvalidator lehnt das irrtümliche Feld `requires` ausdrücklich ab.

- `VisualizationAssetHelper` bietet einen überschreibbaren Asset-Verzeichnispfad für synthetische Klassen-Dateinamen im Symcon-WebHook-Kontext. Der zentrale Browser-Baustein `visualization/http-origin.js` ermittelt den HTTP(S)-Ursprung eingebetteter Visualisierungen über eigene Adresse, Elternfenster, Vorfahren oder Referrer.

- Der Helper-Sync bündelt ausgewählte Helper auch bei Auto-Merge pro Consumer-Zielbranch, serialisiert Verteilungsläufe und dedupliziert die Repository-Liste für das App-Token. Consumer-Fehler werden isoliert und abschließend sichtbar zusammengefasst. Das Wartefenster für instabile PR-Status umfasst rund sechs Minuten; erwarteter Head und Dateiumfang bleiben bei Wiederholungen geprüft.

- `IPSViewHTMLPageHelper` ersetzt Template-Platzhalter nur einmal und prüft unbekannte Platzhalter vor dem Einsetzen der Daten. Gleich aussehende Texte in Gerätebezeichnungen und anderen Nutzdaten bleiben unverändert.

### Added

- Nominatim und Geoapify verwenden dieselbe kompakte Adressdarstellung aus strukturierten Feldern: Straße/Hausnummer, PLZ/Ort und Land. Zusätzliche Verwaltungsebenen entfallen; die Genauigkeitsstufen bleiben erhalten. Alte formatierte Cachetexte werden schrittweise neu aufgelöst, ohne das Geoapify-Tagesbudget zurückzusetzen.

- `ReverseGeocodingHelper` unterstützt Geoapify mit festem HTTPS-Endpunkt, API-Key, Genauigkeitsstufen und persistentem UTC-Tagesbudget je Instanz. Cachetreffer sind budgetfrei; HTTP-Fehler zählen mit. Deaktivieren, Schlüsselwechsel und Neustart setzen den Verbrauch nicht zurück. Bestehende Nominatim-Aufrufe bleiben kompatibel; gemeinsame HTTP- und Cachelogik wird wiederverwendet.

- `ReverseGeocodingHelper` begrenzt Nominatim-Adressdetails nach Standortgenauigkeit: Gebäude bis einschließlich 20 m, Straße bis 100 m, Gebiet bis 1000 m und sonst Ort. Unbekannte Genauigkeit erlaubt nur Ortsangaben. Detailgetrennte Cache-Schlüssel und gefilterte strukturierte Antworten verhindern die Wiederverwendung zu genauer Hausadressen; bestehende Aufrufer bleiben kompatibel.

- `OpenFreeMapHelper` zentralisiert unabhängige Kartenprofile, übersetzte Designer-Menüs, Hell-/Dunkel-Automatik, Stile, HTTPS-Stil-URLs, Kartendetails, Sprache und Farbpaletten. MapLibre und Leaflet-Anbindung werden mit Lizenzen und Hashes gebündelt; der Renderer wird gzip-komprimiert über den Consumer ausgeliefert. Der Controller erhält eine Karteninstanz und die vom Consumer verwaltete Ansicht bei Design- und Datenupdates.

- `SymconiCloud` nimmt mit Zielbranch `dev` und seiner vorhandenen Helper-Subscription an der automatischen Verteilung teil.

- `ResponsiveVisualizationHelper` zentralisiert die Erkennung sichtbarer nativer Kachelüberschriften einschließlich des 58-Pixel-Abstands und bietet einen optionalen bildschirmfüllenden Flex-Rahmen für Karten und Diagramme. Bestehende CSS-Aufrufe bleiben unverändert.

- `VariableSearchHelper` stellt eine begrenzte, typgefilterte Variablensuche mit ID-basierter Ausschlussliste und erneuter serverseitiger Auswahlprüfung für Konfigurationsformulare bereit.
- `ConfigurationFormHelper` kann die Sichtbarkeit benannter Formularfelder auch in verschachtelten Layouts zentral setzen; Tests sichern unveränderte Eingaben und wiederholte Aufrufe ab.
- `ChunkedJsonTransferHelper` für kurzlebige, größenbegrenzte JSON-Seiten bei mehrstufigen Symcon-Modultransfers.
- Bufferseiten mit standardmäßig 192 KiB, Transfer-Token, Ablaufzeit, explizitem Abschluss und Cleanup verwaister Transfers vermeiden das 1-MiB-Ausgabelimit, ohne das Buffer-Softlimit von 256 KiB auszureizen.
- Regressionstests für Aufteilung nach tatsächlicher Bytegröße, Reihenfolge, Unicode, Metadaten, Ablauf, Cleanup und fehlerhafte Transferdaten.
- Reine, von der Helper-Sync-App erzeugte Vendor-PRs können automatisch per Squash-Merge zusammengeführt werden, sobald alle vorgeschriebenen Repository-Prüfungen erfolgreich sind.
- Vor dem Aktivieren von Auto-Merge werden Bot-Autor, Helper-Branch, Zielbranch und der vollständige Dateiumfang des Pull Requests geprüft; fremde Modul- oder Workflow-Dateien verhindern den automatischen Merge.
- Automatische semantische Versionierung für das Helper-Repository und alle direkt geänderten Helper.
- Repository-Build und Änderungsdatum werden aus dem auslösenden Commit erzeugt.
- Helper-Versionen, `@version`-Marker und SHA-256-Prüfsummen werden nach Änderungen automatisch synchronisiert.
- Tests und Consumer-Sync arbeiten bereits vor dem Metadaten-Commit mit dem generierten konsistenten Manifeststand.

### Changed

- Consumer-Liste, Einrichtungsdokumentation und Auto-Merge-Regressionstest verwenden die endgültigen Repositorynamen `LMNB`, `WolfWSR`, `OpenHotWaterCirculationControl` und `OpenShutterButtonControl`.

### Fixed

- `IPSViewFontCatalogHelper` 1.1.0 liefert die festen IPSView-Schriften einschließlich Segment7 als synchronisierte Assets aus; `IPSViewStyleHelper` 1.6.8 bettet den ausgewählten Schriftschnitt als offline-fähige `@font-face`-Regel in eigenständige HTML-Seiten ein, statt eine Browser-Ersatzschrift anzuzeigen.
- Der Consumer-Sync wartet nach dem Aktualisieren eines Helper-Branches auf die dazugehörige PR-Head-SHA und wiederholt ausschließlich den SHA-gesicherten Merge bei GitHubs kurzzeitigem HTTP-409-Propagationzustand.
- Der Consumer-Sync führt vollständig geprüfte Helper-PRs direkt und an die geprüfte Head-SHA gebunden zusammen, wenn GitHub Auto-Merge wegen Status `clean` oder fehlender Branch-Protection nicht anbietet.
- `IPSViewHTMLPageHelper` 1.3.0 löscht bestätigte, zurückbehaltene Variablen über eine Helper-Aktion, ohne Benutzer-Properties per `IPS_SetProperty` und `IPS_ApplyChanges` zu verändern.
- `DateHelper` verwendet für externe Datumsstrings nun den nicht werfenden Parser `date_create_immutable()`. Ungültige Werte bleiben dadurch auch unter PHP 8.5 und aktivierter Debug-Erweiterung zuverlässig unverändert erhalten.
- StylePHP-konforme Klammerposition der anonymen Fehlerbehandlungsfunktion im `IPSViewHTMLPageHelper`-Test.
- Die Metadaten-Versionierung benötigt keine Installation der Helper-Sync-App im Helper-Repository mehr; der Metadaten-Commit nutzt `GITHUB_TOKEN` und startet den Consumer-Sync anschließend explizit per `workflow_dispatch`.

## 3.4.1 - 2026-07-30

### Fixed

- `IPSViewStyleHelper` auf Version 1.4.1 angehoben.
- Benutzerdefinierte Primär-, Aktiv-, Inaktiv- und Label-Schriftfarben werden nun unverändert ausgegeben und nicht mehr durch eine automatische Kontrastkorrektur ersetzt.
- Sekundäre und dezente Schrift behalten die RGB-Werte der Primärschrift und werden ausschließlich über 72 beziehungsweise 52 Prozent Deckkraft abgestuft.
- Zwischenwerte der Flächendeckkraft werden in den CSS-Variablen als prozentuale Alphaangaben ausgegeben; 90 Prozent entsprechen dadurch zuverlässig 90 Prozent Deckkraft statt einer clientabhängigen Dezimalinterpretation.
- Kompatibilitätsaliasse verweisen nun auf die kanonischen CSS-Variablen, sodass Rollen- und Alt-Tokens identische Farben und Deckkraftwerte verwenden.
- Regressionstests sichern frei gewählte Schriftfarben und Zwischenwerte der Flächendeckkraft.

Alle relevanten Änderungen an den Helpern werden in dieser Datei dokumentiert.

## 3.4.0 - 2026-07-30

### Changed

- `IPSViewStyleHelper` auf Version 1.4.0 erweitert.
- Verbindliche `--ipsview-role-*`-Tokens definieren nun dieselbe semantische Farb- und Flächenzuordnung für alle Consumer.
- Primär-, Aktiv-, Inaktiv-, Label-, Sekundär- und Faint-Text sowie neutrale Icons, View-/Seitenflächen, Steuerelemente, Popups, Rahmen, Linien und Statusrollen sind zentral dokumentiert.
- Bestehende `--ipsview-*`-Tokens und Kompatibilitätsaliasse bleiben unverändert erhalten; Consumer können schrittweise auf den neuen Rollenvertrag wechseln.
- Regressionstests sichern den vollständigen Rollenvertrag einschließlich der positiven Statusrahmenfarbe.

## 3.3.1 - 2026-07-30

### Fixed

- `IPSViewHTMLPageHelper` auf Version 1.2.1 angehoben.
- Die Existenzprüfung optionaler IPSView-Variablen unterdrückt nun die von Symcon vorgesehene Warnung, wenn ein Ident noch nicht vorhanden ist. Dadurch lässt sich das Konfigurationsformular auch bei deaktivierter IPSView-Ausgabe und noch nicht angelegter Variable fehlerfrei laden.
- Regressionstest für den Fallback über `GetIDForIdent()` ergänzt.

## 3.3.0 - 2026-07-30

### Changed

- `IPSViewHTMLPageHelper` auf Version 1.2.0 erweitert.
- Das Deaktivieren der IPSView-Ausgabe löscht vorhandene IPSView-Variablen nicht mehr automatisch; die Variablen bleiben mit Objekt-ID, Inhalt und bestehenden Verknüpfungen erhalten und werden lediglich nicht mehr aktualisiert.
- Bei deaktivierter IPSView-Ausgabe bietet das Konfigurationsformular für vorhandene Variablen eine explizite Löschaktion mit Bestätigungsdialog und Auflistung der betroffenen Variablen an.
- Eine bestätigte Löschung wird als einmaliger Auftrag verarbeitet, sodass später neu angelegte IPSView-Variablen ohne erneute Bestätigung nicht versehentlich entfernt werden.
- Die neuen Formulartexte und Bestätigungen werden weiterhin vollständig über den zentralen Helper-Übersetzungskatalog verteilt.

## 3.2.0 - 2026-07-30

### Added

- `IPSViewHTMLPageHelper` Version 1.1.0 registriert die gemeinsame, standardmäßig deaktivierte Eigenschaft `EnableIPSView`.
- Zentral übersetzte Formularelemente ermöglichen die optionale Bereitstellung eigenständiger IPSView-HTML-Ausgaben ohne zusätzliche Consumer-Übersetzungen.
- Zusätzliche IPSView-Seiten werden zentral als String-Variablen mit nativer WebContent-Darstellung angelegt, initialisiert, aktualisiert und beim Deaktivieren wieder entfernt.
- Native Symcon-Kacheln und deren HTML-Ausgaben bleiben dabei ausdrücklich getrennt von den optionalen IPSView-Variablen.
- Der Helper-Sync verteilt die benötigten Abhängigkeiten und den neuen Übersetzungskatalog automatisch mit.

## 3.1.0 - 2026-07-30

### Changed

- `IPSViewStyleHelper` auf Version 1.3.0 erweitert.
- Verschachtelte Formular-Marker können nun zentral durch die vollständigen, helper-eigenen, übersetzten IPSView-Stileinstellungen ersetzt werden.
- Die aus Basisschriftgröße und Skalierung berechnete Root-Schriftgröße für eigenständige IPSView-HTML-Seiten wird nun direkt vom Helper bereitgestellt.
- Consumer benötigen dadurch keine lokalen Wrapper mehr für Formulareinbindung, Root-Schriftgröße oder den bereits zentral vorhandenen CSS-Variablenblock.

## 3.0.0 - 2026-07-29

### Added

- `HelperTranslationHelper` Version 1.0.0 für helper-eigene Übersetzungen ohne Nachträge in den `locale.json`-Dateien der Consumer-Module.
- Zentraler JSON-Übersetzungskatalog für `IPSViewStyleHelper` mit vollständigen englischen und deutschen Formulartexten.
- Automatischer Übersetzungsworkflow über GitHub Models: Neue oder geänderte englische Helper-Texte werden als deutscher Übersetzungs-PR vorgeschlagen.
- CI-Prüfung auf fehlende, veraltete oder nicht synchronisierte Übersetzungsschlüssel sowie abweichende Platzhalter.
- Manifest-Unterstützung für Helper-Abhängigkeiten und zusätzliche Assets wie Übersetzungskataloge.

### Fixed

- Abhängige Helper werden im Consumer-Manifest nun innerhalb des abonnierten Helper-Bundles dokumentiert, statt als zusätzliche Subscription aufzutauchen. Dadurch bleiben bestehende Integritätsprüfungen mit exakter Subscription-/Manifest-Zuordnung gültig.
- Änderungen an der Sync-Logik lösen automatisch einen erneuten Abgleich der Consumer aus, sodass fehlerhafte Bot-PRs ohne manuelle Änderungen in den Ziel-Repositories aktualisiert werden.

### Changed

- `IPSViewStyleHelper` auf Version 1.2.0 erweitert und vollständig auf helper-eigene Übersetzungen umgestellt.
- Der automatische Vendor-Sync verteilt nun benötigte Helper-Abhängigkeiten und Übersetzungsdateien gemeinsam mit dem abonnierten Helper.
- Änderungen am zentralen Übersetzungskatalog lösen automatisch eine Aktualisierung der betroffenen Consumer aus.

## 2.9.0 - 2026-07-29

### Changed

- `IPSViewStyleHelper` auf Version 1.1.0 erweitert.
- Benutzerdefinierte Stile unterstützen nun getrennte Deckkraftwerte für View-, Seiten-, Label-, normale/aktive/inaktive Steuerelement-, Popup-, Rahmen-, Linien- und Popup-Rahmenfarben.
- Schatten und Popup-Schatten besitzen eigene zentral verwaltete Deckkraftwerte; die bisherigen Standardwerte von 24 % beziehungsweise 32 % bleiben kompatibel erhalten.
- Die resultierenden RGBA-Farben und alle aufgelösten Deckkraftwerte werden als gemeinsame `--ipsview-*`-CSS-Variablen ausgegeben.
- Importierte IPSView-Standardstile behalten weiterhin ihre in der `.ipsView`-Datei gespeicherten Alpha-Werte und werden nicht durch benutzerdefinierte Deckkraftwerte überschrieben.
- Regressionstests für Standardwerte, Formularfelder, RGBA-Ausgabe, vollständige Transparenz, CSS-Tokens und IPSView-Alpha-Import ergänzt.

## 2.8.0 - 2026-07-29

### Added

- `IPSViewHTMLPageHelper` Version 1.0.0 für eine gemeinsame technische Erzeugung nativer HTML-SDK- und eigenständiger IPSView-Seiten.
- Einheitlicher Asset-Vertrag aus `visualization/index.html`, `style.css` und `app.js` sowie validierte zentrale Template-Platzhalter.
- Gemeinsamer Bootstrap-Vertrag mit Version, Modus, Zustand, Laufzeitkonfiguration, Übersetzungen und Optionen.
- Sichere JSON-Einbettung mit HTML-Schutzflags, Unicode-/Slash-Erhalt und bewahrten Float-Nachkommastellen.
- Gemeinsame Sprach-, Viewport-, Klassen- und Schriftgrößenbehandlung für native und IPSView-Darstellungen.
- Wiederverwendbare Übersetzungserzeugung aus der `locale.json` sowie strikte Prüfung unbekannter Konfigurationswerte und nicht aufgelöster Platzhalter.
- Regressionstests für beide Darstellungsmodi, Asset-Einbettung, Bootstrap, JSON-Sicherheit, Übersetzungen und Fehlerfälle.

## 2.7.0 - 2026-07-29

### Added

- `IPSViewStyleHelper` Version 1.0.0 als universelles Stilsystem für eigenständige IPSView-HTML-Seiten.
- Zentrale Stilquellen für benutzerdefinierte Werte, helles und dunkles Preset sowie den globalen Standardstil aus einem ausgewählten `.ipsView`-Medienobjekt.
- Whitelist-basierter Import von IPSView-Seiten-, Label-, Steuerelement-, Text-, Icon-, Rahmen-, Linien-, Popup-, Schrift- und Schattenwerten ohne Übernahme sonstiger View-Daten.
- Universelle semantische Rollen für Akzent, Information, positiv, Warnung und kritisch einschließlich Kontrastfarben, Softfarben und zentral erzeugter Verläufe.
- Gemeinsame Typografie-, Rahmen-, Linien-, Schatten-, Opacity- und Verlaufseinstellungen, sodass Consumer keine eigenen Stilwerte mehr vorgeben müssen.
- Aktualisierungsüberwachung für ausgewählte IPSView-Medienobjekte und kompatible Alias-Tokens für bestehende Consumer.
- Regressionstests für Registrierung, Formularstruktur, Presets, Medienimport, Favoritenfarben, Typografie, Schatten, Base64-Dokumente, CSS-Ausgabe und Medienupdates.

### Changed

- `IPSViewColorPaletteHelper` bleibt als kompatibler Vorgänger erhalten; neue Consumer sollen auf `IPSViewStyleHelper` migriert werden.

## 2.6.0 - 2026-07-29

### Added

- `IPSViewColorPaletteHelper` Version 1.0.0 für wiederverwendbare IPSView-Farbkonfigurationen in eigenständigen HTML-Seiten.
- Neun `SelectColor`-kompatible Integer-Properties und dynamisch einbindbare Formularelemente für Seiten-, Flächen-, Text-, Akzent- und Statusfarben.
- Gemeinsame Kontrastberechnung für abgestufte Flächen sowie primäre, sekundäre und dezente Schriftfarben.
- Wiederverwendbare `--ipsview-*`-CSS-Variablen mit transparentem Hintergrundmodus, Rahmen- und Softfarben.
- Regressionstests für Registrierung, Formularstruktur, Farbnormalisierung, Kontrast, CSS-Ausgabe und ungültige Eingaben.

## 2.5.0 - 2026-07-28

### Added

- `VisualizationThemeHelper` Version 1.0.0 für ein gemeinsames Symcon-nahes Design von HTML-SDK-Visualisierungen.
- Native Symcon-Farbvariablen mit Light-/Dark-Fallbacks sowie wiederverwendbare Tokens für Oberflächen, Rahmen, Statusfarben, Radien und Fokusdarstellung.
- Regressionstests für die zentralen Theme-Tokens und die Anbindung an Symcon-Farbvariablen.

## 2.4.0 - 2026-07-28

### Added

- `SymconOAuthHelper` Version 1.0.0 für zentral registrierte OAuth-Anbieter über den Symcon-OAuth-Dienst.
- Generierung der lizenzbezogenen Autorisierungs-URL ohne Offenlegung zentraler Client-Zugangsdaten.
- Austausch von Autorisierungscodes und Refresh-Tokens mit Validierung von HTTP-, JSON-, Bearer- und Ablaufzeitdaten.
- Transportinjektion für die Wiederverwendung vorhandener, modulspezifisch abgesicherter HTTP-Clients.
- Regressionstests für Autorisierung, Tokenaustausch, Tokenrotation, Fehlerantworten und ungültige Transportdaten.

### Fixed

- Ungültiges JSON in der Consumer-Liste des automatischen Helper-Syncs korrigiert.
- `OpenHomeAlarm` in die Repository-Berechtigungen des Helper-Sync-Workflows aufgenommen.

## 2.3.0 - 2026-07-26

### Added

- `DataFlowHelper` Version 1.0.0 für einheitliche JSON-Transportpakete im Symcon-Datenfluss.
- `EncodeDataFlowMessage()` erzeugt Nachrichten mit einer zentral verwalteten `DataID`, Unicode-/Slash-Erhalt und `JSON_PRESERVE_ZERO_FRACTION`.
- `DecodeDataFlowMessage()` validiert JSON-Objekt, `DataID` und optional die erwartete `DataID` und liefert verschachtelte Objekte als assoziative Arrays.
- Regressionstests für Encoding, Decoding, DataID-Validierung, ungültige JSON-Wurzeln und doppelte DataID-Felder.

## 2.2.0 - 2026-07-26

### Changed

- `VariableHelper` auf Version 1.2.0 erweitert.
- Sichere Werteleser lösen Variablen weiterhin per Ident und optionaler Parent-ID auf und liefern bei fehlenden oder typinkompatiblen Werten definierte Standardwerte.

### Added

- `GetVariableValueByIdent()` für typunveränderte Rohwerte.
- `GetBooleanVariableValueByIdent()` für native Boolean- sowie numerische 0/1-Zustände.
- `GetFloatVariableValueByIdent()` für Integer-/Float-Werte mit Normalisierung auf Float.
- `GetIntegerVariableValueByIdent()` und `GetStringVariableValueByIdent()` für typsichere Zugriffe ohne implizite Konvertierung.
- Regressionstests für Defaultwerte, Typprüfung, numerische Boolean-Zustände und explizite Parent-IDs.

## 2.1.0 - 2026-07-26

- Add a machine-readable helper manifest.
- Add centralized vendor synchronization for subscribed consumer repositories.
- Create/update pull requests against consumer `dev` branches when helper sources change.
- Validate helper versions and SHA-256 hashes in CI.

## 2.0.0 - 2026-07-26

### Changed

- `VariablePresentationHelper` auf Version 2.0.0 erweitert und mit den allgemein nutzbaren Darstellungsfunktionen aus `WolfWSR` zusammengeführt.
- Bestehende API für Boolean, Text, WebContent und DateTime vollständig beibehalten.
- Geräte-, Expose-, Feature-, Preset- und Property-spezifische Logik bewusst nicht in den zentralen Helper übernommen.

### Added

- Generische numerische `ValuePresentation()` sowie Komfortmethoden für Temperatur, Prozent, Drehzahl, Integer und Dezimalwerte.
- Native Slider-Darstellung einschließlich Gradient, Usage-Type, Einheiten, Stellenzahl und Intervallen.
- Komfortdarstellungen für Helligkeit und Kelvin-Farbtemperatur mit automatisch erzeugtem Warm-/Kalt-Gradienten.
- Native Darstellungen für Farbe, Dauer, Schalter, Rollladen und Aufzählungen.
- `OptionsPresentation()` für read-only Boolean-/String-Zustände mit frei definierbaren Optionslisten.
- Umfangreiche Regressionstests für die neuen Darstellungen, Standardwerte, JSON-Daten und Parameter-Validierung.

## 1.9.1 - 2026-07-26

### Changed

- Test-Runner bereinigt: `PersistentJsonCacheHelper` besitzt jetzt wie alle anderen Helper eine eigene Testdatei.
- Gemeinsame Test-Assertions nach `tests/bootstrap.php` ausgelagert und alle acht Helper-Testgruppen explizit im zentralen Runner registriert.
- GitHub Actions um die Symcon-PHP-Style-Prüfung mit `symcon/action-style@v3` ergänzt.
- Checkout-Action des bestehenden PHP-Testworkflows auf `actions/checkout@v6` aktualisiert.

## 1.9.0 - 2026-07-26

### Added

- `DateHelper` zum einheitlichen Formatieren von Datumswerten aus APIs und Konfigurationsquellen.
- Standardausgabe im Format `d.m.Y` mit optional frei wählbarem `DateTime`-Ausgabeformat.
- Unveränderte Rückgabe nicht interpretierbarer Datumsstrings sowie leerer Rückgabewert für leere oder Nicht-String-Werte.
- Tests für Standardformat, benutzerdefiniertes Format und Fallback-Verhalten.

## 1.8.0 - 2026-07-26

### Changed

- `VariableHelper` auf Version 1.1.0 erweitert.
- `GetVariableIDByIdent()` und `VariableExists()` unterstützen jetzt optional eine explizite Parent-ID für Variablen unterhalb anderer Symcon-Objekte.
- Gefundene Objekt-IDs werden zusätzlich mit `IPS_VariableExists()` validiert, sodass nur echte Variablen zurückgegeben werden.
- Tests für explizite Parent-IDs und gleichnamige Nicht-Variablen ergänzt.

## 1.7.0 - 2026-07-26

### Added

- `VariableHelper` zum einheitlichen Auflösen von Variablen über ihren Ident relativ zur aktuellen Symcon-Modulinstanz.
- Normalisierung fehlgeschlagener `IPS_GetObjectIDByIdent()`-Lookups auf die ID `0`.
- Existenzprüfung für Variablen ohne wiederholte direkte Objekt-Lookups im aufrufenden Modul.
- Tests für vorhandene, fehlende und ungültige Variablen-IDs sowie unterschiedliche Modulinstanzen.

## 1.6.0 - 2026-07-26

### Added

- `HttpResponseHelper` 1.1.0 mit sicher maskierten HTML-Text-Antworten für OAuth-Callbacks und ähnliche HTTP-Endpunkte.
- Gemeinsame interne Response-Basis für Klartext- und HTML-Text-Antworten mit identischen Sicherheits- und Cache-Headern.
- Tests für HTML-Escaping, Unicode, Statuscodes und beide unterstützten Content-Types.

## 1.5.0 - 2026-07-26

### Added

- `HttpResponseHelper` für kleine HTTP-/WebHook-Antworten aus Symcon-Modulen.
- Klartext-Antworten mit explizitem HTTP-Status, UTF-8-Content-Type, Cache-Schutz und `nosniff`-Header.
- Tests für Antworttext, Statuscode und die vorgesehenen HTTP-Header.

## 1.4.0 - 2026-07-26

### Added

- `VisualizationAssetHelper` zum Laden modulspezifischer Dateien aus dem `visualization`-Verzeichnis.
- Reflection-basierte Auflösung des Verzeichnisses der konkreten Symcon-Modulklasse.
- Debug-Ausgabe und leerer Rückgabewert für nicht lesbare Assets.
- Tests für erfolgreiches Laden, fehlende Dateien und Debug-Ausgabe.

## 1.3.0 - 2026-07-26

### Added

- `ParentConnectionHelper` zum Auslesen der physisch verbundenen Parent-Instanz eines Symcon-Moduls.
- Prüfung, ob die konfigurierte Parent-Instanz tatsächlich noch existiert.
- Tests für gültige, fehlende und nicht mehr vorhandene Parent-Verbindungen.

## 1.2.0 - 2026-07-26

### Added

- `VariablePresentationHelper` für wiederverwendbare native Symcon-Darstellungen ohne Legacy-Profile.
- Hilfen für Boolean-Beschriftungen, Text, Webinhalt und Datum/Uhrzeit einschließlich nativer DateTime-Templates.
- Parametrisierbare WebContent- und DateTime-Darstellungen mit Validierung der Symcon-Wertebereiche.
- Tests für Standardwerte, optionale Parameter, Unicode und ungültige Darstellungswerte.

## 1.1.0 - 2026-07-25

### Added

- `ConfigurationFormHelper` zum sicheren Laden und Serialisieren dynamischer Symcon-Konfigurationsformulare.
- Reflection-basierte Auflösung der `form.json` relativ zur konkreten Modulklasse.
- Validierung, dass die Konfigurationsform an der JSON-Wurzel ein Objekt enthält.
- Tests für fehlende Dateien, ungültiges JSON, ungültige Wurzeltypen, leere Formulare und Round-Trips.

## 1.0.0 - 2026-07-25

### Added

- `PersistentJsonCacheHelper` zum persistenten Speichern strukturierter Array-Daten in Symcon-Attributen.
- Änderungserkennung, damit identische Inhalte nicht erneut geschrieben werden.
- Tests für Registrierung, Lesen, Schreiben, Löschen, Unicode, Float-Erhalt und ungültige JSON-Daten.
- GitHub-Actions-Testlauf mit PHP 8.5.
