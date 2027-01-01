# Helper Vendor Sync – einmalige Einrichtung

Der automatische Vendor-Sync wird ausschließlich aus `Burki24/Symcon_ModuleHelper` gesteuert. Die Consumer-Repositories enthalten nur ihre Subscription (`.helper-sync.json`), ein lokales Helper-Manifest und Integritätsprüfungen.

## 1. GitHub App anlegen

Unter **GitHub → Settings → Developer settings → GitHub Apps → New GitHub App** eine App anlegen, zum Beispiel `Burki24 Helper Sync`.

Empfohlene Einstellungen:

- Webhook: deaktiviert
- Repository permissions:
  - **Contents: Read and write**
  - **Pull requests: Read and write**
- Installation: nur für den eigenen Account

Danach einen Private Key erzeugen und die App für diese Repositories installieren:

- `Symcon_ModuleHelper` (für Übersetzungs-PRs und den geschützten Fast-Forward von `dev`)
- `LMNB`
- `OpenCalendar`
- `OpenHomeAlarm`
- `WolfWSR`
- `OpenHotWaterCirculationControl`
- `OpenShutterButtonControl`
- `IPSViewAssistant`
- `JSLive`
- `SymconiCloud` (Zielbranch `dev`; vorhandene `.helper-sync.json`)
- `Symcon_Z2MAutomations` (Zielbranch `dev`; die weiterhin benötigten Helper sind über
  `.helper-sync.json` abonniert; keine IPSView-Administration)

Die Umbenennung von `Z2MAutomations` in `Symcon_Z2MAutomations` ist lokal
vorbereitet. Den geänderten Consumer-Eintrag erst nach der tatsächlichen
GitHub-Umbenennung nach `main` freigeben und verteilen. Davor laufende
Verteilungsläufe abschließen lassen; danach App-Zugriff und das neue
Repositoryziel prüfen. Eine HTTP-Weiterleitung ersetzt nicht den richtigen
Namen: Der Workflow erzeugt das App-Token für die konfigurierten Namen, und
der Sync vergleicht beim Auto-Merge `head.repo.full_name` exakt mit dem
Consumer-Eintrag. Zielbranch `dev`, Subscription und Helperpaket bleiben
unverändert. Kein zweiter Consumer-Eintrag unter dem alten Namen.

## 2. Symcon_ModuleHelper konfigurieren

Unter **Symcon_ModuleHelper → Settings → Secrets and variables → Actions** anlegen:

### Variable

`HELPER_SYNC_APP_CLIENT_ID`

Wert: die **Client ID** der GitHub App.

### Secret

`HELPER_SYNC_APP_PRIVATE_KEY`

Wert: der vollständige Inhalt der erzeugten `.pem`-Datei einschließlich BEGIN/END-Zeilen.

## 3. Funktionsweise

`manifest.json` enthält für jeden Helper die Upstream-Version und den SHA-256-Hash. Ab Schema 2 können zusätzlich Helper-Abhängigkeiten und zugehörige Assets wie Übersetzungskataloge deklariert werden.

Jedes Consumer-Repository beschreibt in `.helper-sync.json`, welche Helper es verwendet und wohin diese kopiert werden. Der maßgebliche Zielbranch wird zentral pro Consumer in `.github/helper-consumers.json` über `branch` festgelegt. Dasselbe Repository kann dort mehrfach mit unterschiedlichen Zielbranches eingetragen werden, wenn mehrere Entwicklungsstände parallel versorgt werden sollen. Eine zusätzliche Angabe `base_branch` in `.helper-sync.json` ist optional; wenn sie vorhanden ist, muss sie exakt mit dem zentral konfigurierten Zielbranch übereinstimmen. Bei einem Widerspruch bricht der Sync für diesen Consumer ab.

Bei einer Änderung unter `src/` oder an `manifest.json`:

1. prüft der zentrale Workflow das Manifest,
2. liest die Subscription der Consumer aus dem jeweils in `.github/helper-consumers.json` konfigurierten Zielbranch,
3. überspringt nicht abonnierte oder bereits aktuelle Helper,
4. bündelt die ausgewählten abonnierten Helper pro Consumer und Zielbranch unabhängig von Auto-Merge in höchstens einem Pull Request und erzeugt dafür einen Branch `helper-sync/...`; für den normalen `dev`-Zielbranch bleibt das bisherige Namensschema unverändert, zusätzliche Zielbranches erhalten einen eigenen Branch-Pfad wie `helper-sync/dev-9-1/...`, damit parallele Syncs desselben Repositories nicht kollidieren,
5. schreibt das vollständige Helper-Bundle einschließlich Abhängigkeiten und Assets sowie `libs/helper/manifest.json` und `libs/helper/README.md` in einem Commit,
6. dokumentiert transitive Abhängigkeiten innerhalb des abonnierten Helper-Eintrags, sodass `.helper-sync.json` ausschließlich die bewusst abonnierten Helper enthält,
7. eröffnet einen Pull Request gegen den zentral konfigurierten Zielbranch,
8. prüft bei vorhandenem `base_branch` in `.helper-sync.json`, dass dieser mit dem zentralen Zielbranch übereinstimmt,
9. prüft Bot-Autor, `helper-sync/`-Branch, Zielbranch und den tatsächlichen Dateiumfang,
10. aktiviert bei einem reinen Helper-PR automatisch Squash-Auto-Merge.

Bleibt nach dem Ende eines Abos ein Bundle im Consumer erhalten, aktualisiert der Sync darin bestehende Abhängigkeitsverweise nur bei gleichem Helper-Namen und identischem Zielpfad im aktuellen Lieferumfang. Das gilt auch für transitiv gelieferte Dateien. Version, Prüfsummen und Asset-Liste folgen der gelieferten Datei. Bei unverändertem Inhalt bleibt die bisherige `source_sha` erhalten. Der Sync reaktiviert dabei kein Abo und löscht keine Dateien.

GitHub führt den PR bei konfigurierten Branch-Protection-Regeln oder Rulesets erst zusammen, wenn die vorgeschriebenen Bedingungen erfüllt sind. Kann Auto-Merge nicht aktiviert werden, weil GitHub den PR bereits als `clean` meldet oder keine Branch-Protection-Regel vorhanden ist, darf der Sync nur den zuvor vollständig validierten Helper-PR direkt zusammenführen. Dabei werden Bot-Autor, Ziel- und Quellbranch, erwarteter Head-SHA, Merge-Methode und tatsächlicher Dateiumfang erneut geprüft. Sobald eine nicht zum erzeugten Helper-Bundle gehörende Datei im PR auftaucht, wird Auto-Merge beziehungsweise der direkte Fallback-Merge verweigert.

### Erforderliche Consumer-Einstellungen

In jedem Consumer-Repository:

1. **Settings → General → Pull Requests → Allow auto-merge** aktivieren.
2. **Allow squash merging** aktiviert lassen.
3. Für jeden in `.github/helper-consumers.json` konfigurierten Zielbranch eine Branch Protection Rule oder ein Ruleset mit den gewünschten **Required status checks** einrichten.

### Übernommene Helper-Branches bereinigen

Setze in `.github/helper-consumers.json` für jeden gewünschten Zielbranch
`"cleanup_merged_branches": true`. Ohne diese ausdrückliche Auswahl bleibt
die Bereinigung aus. Die repositoryweite GitHub-Option **Automatically delete
head branches** ist dafür nicht erforderlich und würde auch andere PRs betreffen.

**Clean merged helper branches** läuft auf `main` täglich um 00:23, 06:23,
12:23 und 18:23 UTC. Bei Änderungen am Bereinigungsskript, Workflow oder der
Consumer-Liste auf `main` läuft eine Vorschau. Ein manueller Lauf zeigt
standardmäßig ebenfalls nur die Vorschau. Erst die Option `apply` aktiviert
das Löschen bei einem manuellen Lauf.

Die bestehende GitHub App erhält für diesen Lauf nur die ausgewählten
Repositories mit Lesezugriff auf Pull Requests und Schreibzugriff auf Inhalte.
Geprüft werden ausschließlich ungeschützte `helper-sync/`-Branches. Der
übernommene PR muss zum Zielbranch und zum generierten Branchnamen passen.
PR und einziger Commit müssen von `burki24-helper-sync[bot]` stammen und
der PR darf nur Dateien in `libs/helper/` ändern. Offene PRs mit diesem
Branch als Quelle oder Ziel verhindern die Löschung.

Die GitHub-Mutation [updateRefs](https://docs.github.com/en/graphql/reference/git#updaterefs)
bindet das Löschen über `beforeOid` an die geprüfte Commit-ID. Bei einem
Fehler prüft der Lauf weitere Kandidaten und meldet den Fehler abschließend.
Der nächste Lauf prüft verbliebene Branches erneut. Einträge im Protokoll
lauten `kept`, `would delete` oder `deleted`. Lokale Branches bleiben erhalten.

### Auto-Merge konfigurieren

Die globale Vorgabe steht in `.github/helper-consumers.json`:

```json
"auto_merge": {
  "enabled": true,
  "merge_method": "SQUASH"
}
```

Ein einzelner Consumer kann Auto-Merge mit `"auto_merge": false` deaktivieren oder über `"merge_method"` eine andere im Repository erlaubte Methode wählen. Der Eintrag `branch` im selben Consumer-Objekt ist die zentrale Branch-Vorgabe für Subscription, Helper-Branch-Basis und Pull-Request-Ziel. Für parallele Zielbranches desselben Repositories empfiehlt sich während einer Migration, Auto-Merge auf dem zusätzlichen Entwicklungsbranch zunächst zu deaktivieren und die erzeugten Helper-PRs bewusst zu prüfen.

## 4. Manueller Lauf

### Große Assets und unveränderte Pakete

GitHub liefert bei Dateien über 1 MiB über die Contents-API keinen eingebetteten
Base64-Inhalt, sondern `encoding: none`. Der Sync liest diese Dateien über die
Git-Blob-API nach und prüft Dateigröße und Git-Blob-SHA. Ein ausgelassener Inhalt
darf nicht als leere Datei gelten; tatsächlich leere Dateien bleiben unterstützt.
Das betrifft insbesondere den mit OpenFreeMap verteilten MapLibre-Renderer.

Bereits identische Pakete werden übersprungen. Zusätzlich wird vor dem Anlegen
eines Commits der erzeugte Git-Baum mit dem aktuellen Zielbaum verglichen. Ist
er identisch, entstehen weder Commit noch Branch-Änderung oder Pull Request.
Die Auto-Merge-Prüfung bleibt unverändert streng: Ein vorhandener leerer PR
oder ein PR mit fremden Dateien wird weiterhin nicht automatisch gemergt.
`tests/helper_sync_content.py` prüft diese Fälle einschließlich des echten
großen MapLibre-Assets; der Test ist Teil der CI.

### Workflow starten

Unter **Symcon_ModuleHelper → Actions → Sync Helpers to Consumers → Run workflow** kann der Sync jederzeit manuell gestartet werden.

Als Helper kann entweder ein konkreter Name, zum Beispiel `VariablePresentationHelper`, oder `all` angegeben werden.

Direkt nach der Einrichtung sollte ein Lauf mit `all` keine Änderungen erzeugen, sofern alle Consumer bereits auf dem aktuellen Stand sind.


## 5. Automatische Helper-Übersetzungen

Der Workflow **Update Helper Translations** verwendet GitHub Models mit dem repository-eigenen `GITHUB_TOKEN`. Dafür ist keine zusätzliche Übersetzungs-API oder ein weiteres Secret nötig; der Workflow benötigt lediglich die Berechtigung `models: read`. Für das Schreiben des Pull Requests wird bevorzugt die vorhandene Helper-Sync-App verwendet. Ist sie nicht auf `Symcon_ModuleHelper` installiert, fällt der Workflow auf das `GITHUB_TOKEN` zurück.

Neue sichtbare Helper-Texte werden in einer `_TRANSLATION_SOURCES`-Konstanten als englische Quelle hinterlegt. Nach einem Push auf `main`:

1. werden neue oder geänderte Quelltexte erkannt,
2. fehlende deutsche Übersetzungen über GitHub Models erzeugt,
3. nur die Katalogdateien in einem Bot-Branch aktualisiert,
4. ein Pull Request zur sprachlichen Kontrolle erstellt,
5. nach dem Merge der normale Helper-Sync für die betroffenen Consumer ausgelöst.

Vor der Verteilung validiert die CI, dass alle Pflichtsprachen und Platzhalter vollständig und synchron sind.


## Automatische Metadaten-Versionierung

Nach jedem fachlichen Push auf `main` aktualisiert der Workflow
`update-helper-metadata.yml` zunächst Repository-Version, Build, Datum,
betroffene Helper-Versionen und SHA-256-Prüfsummen. Erst der anschließend
erzeugte Commit `CHORE: Update helper metadata ...` wird mit dem
repository-eigenen `GITHUB_TOKEN` geschrieben. Anschließend startet der
Workflow den Consumer-Sync ausdrücklich per `workflow_dispatch`. Die
Helper-Sync-App benötigt für den anschließenden Abgleich in `Symcon_ModuleHelper`
ein auf dieses Repository beschränktes Token mit `Contents: write`. Nur für den
Fast-Forward auf `dev` verwendet dieser Workflow die App. Nach der lokalen
Abstammungsprüfung erzwingt die GitHub-API mit `force=false` erneut einen
Fast-Forward. Die PR- und Prüfpflicht auf `dev` erlaubt dafür eine Ausnahme für
die App. Der Lösch- und Force-Push-Schutz gilt auch für sie.
Automatische Helper-PRs erhalten immer einen konsistenten, bereits
versionierten Manifeststand.

## Fehler und Wiederholung

Verteilungsläufe laufen über eine gemeinsame Concurrency-Gruppe nacheinander. Mehrere Zielbranches desselben Repositories werden für das App-Token nur einmal als Repository angefordert. Die Verarbeitung erfolgt je Consumer und Zielbranch; ein Fehler wird protokolliert und hält die übrigen Ziele nicht auf. Abschließend stehen die Ergebnisse in der Actions-Zusammenfassung, und offene Fehler lassen den Lauf sichtbar fehlschlagen.

GitHub kann während noch laufender Consumer-Prüfungen die Aktivierung von Auto-Merge mit `unstable status` ablehnen. Der Sync wiederholt den Versuch bis zu 72-mal mit fünf Sekunden Abstand und prüft dabei erneut den erwarteten Head und den zulässigen Dateiumfang. Bleibt der Status instabil, enthält die Fehlermeldung den betroffenen PR-Link. Nach Prüfung des Consumers kann der Workflow mit `all` wiederholt werden. Bestehende PRs desselben Helper-/Bundle-Versionsbranches werden aktualisiert und bereits aktuelle Bundles übersprungen. Bereits offene Einzel-PRs aus älteren Läufen werden nicht automatisch geschlossen.
