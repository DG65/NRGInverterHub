# InverterHub

[English version: README.en.md](README.en.md)

![Symcon](https://img.shields.io/badge/Symcon-PHP--Modul-blue)
![Modul Version](https://img.shields.io/badge/Version-0.99.20-informational)
![Symcon Version](https://img.shields.io/badge/Symcon-%E2%89%A5%209.0-orange)
![License](https://img.shields.io/badge/License-PolyForm%20Noncommercial%201.0.0-lightgrey)
[![PayPal](https://img.shields.io/badge/PayPal-Spenden-blue?logo=paypal)](https://paypal.me/DietmarGureth)

Symcon-Modul, das Wechselrichter verschiedener Hersteller direkt per **Modbus TCP** ausliest
und steuert — ein generisches Treiber-Framework statt eines Moduls pro Hersteller.

**Status: Beta.** Die Register-Zuordnungen basieren auf den öffentlich verfügbaren
Modbus-Protokolldokumenten der Hersteller und wurden, soweit möglich, gegen reale Anlagen
geprüft (GoodWe live verifiziert; Fronius, SolarEdge, Kostal, Victron und Huawei durch
Beta-Tester an realen Anlagen erprobt) sowie gegen unabhängige Quellen gegengeprüft — die
Referenzimplementierung [OpenEMS](https://github.com/OpenEMS/openems) für Register-/
Feldoffsets (GoodWe, Fronius, SMA), die Register-Definitionen der `huawei-solar-lib` sowie
von echten Nutzern im
[Symcon-Forum](https://community.symcon.de/c/symcon/vorlagen-modbus/86) geteilte
Modbus-Vorlagen (GoodWe, SolaX, SolarEdge, Deye, Solplanet, Kostal, Victron, Huawei). Rückmeldungen zu
falschen/fehlenden Werten sind willkommen — bitte mit Hersteller, Modell und betroffenem
Register melden.

Das Modul ist zweisprachig: Die Konsole zeigt Formular, Meldungen, Variablennamen und Auswahllisten
auf Deutsch oder Englisch, je nach Sprache der Konsole. Variablennamen werden beim Anlegen gesetzt und
danach nie überschrieben, du kannst sie also umbenennen.

## Unterstützte Hersteller

| Hersteller | Umfang | Anmerkung |
|---|---|---|
| **GoodWe** | PV (3 MPPT-Tracker), Netz, Batterie 1+2, Meter, Energie, Backup/Insel, EMS-Steuerung | Live verifiziert, produktiv im Einsatz |
| **Sungrow** | PV (4 MPPT), Netz, Batterie, Meter, Energie, Backup, Start/Stop | SH-Hybrid-Serie |
| **Solis** | PV (4 Strings), Netz, Batterie, Meter, Energie | Nur Hybrid-Serie (33000er-Register); reine String-Wechselrichter (3000er) noch nicht unterstützt |
| **Growatt** | PV (3 Strings), Netz, Energie, Temperatur, Fehlercodes | Deckt den über TL-X/TL3-X/MOD/MIX/SPH/WIT gemeinsamen Basisregisterbereich ab |
| **SolaX** | PV (6 Strings), Netz ein-/dreiphasig, Batterie-Systemwerte, Meter/CT | **Wichtig:** Der Wechselrichter spricht nur Modbus RTU. Modbus TCP läuft ausschließlich über ein zusätzliches SolaX-Monitoring-Modul (Pocket WiFi/LAN) als Gateway — dessen IP-Adresse eintragen, nicht die des Wechselrichters |
| **SolarEdge** | PV Gesamtleistung, Netz, Meter (inkl. Bezug/Einspeisung kWh), Energie, Temperatur, Status, StorEdge-Batterie (SOC/Leistung/Spannung/Strom/Temperatur/SOH/Zustand), berechnete PV-Erzeugung, Gerätename/Seriennummer | Reines SunSpec (Integer-Modell 103 mit Skalierungsfaktoren), dieselbe Laufzeit-Discovery wie Fronius/SMA. Der StorEdge-Batterieblock (ab 0xE100) nutzt eine abweichende Byte-Reihenfolge (CDAB), was das Modul automatisch berücksichtigt. Auf StorEdge-Anlagen spiegelt das DC-Register nicht die reine PV wider – dafür die optionale Gruppe „PV-Erzeugung berechnet" aktivieren. |
| **Deye** | PV (2 Strings), Netz, Batterie, Hausverbrauch, Energie, Start/Stop-Steuerung | SG04LP3-Serie, Vorlage von einem 8K-SG04LP3 getestet |
| **Solplanet / AISWEI** | PV (3 Strings), Batterie, Temperatur, Energie | ASW-Gen-Serie |
| **Kostal** | PV (3 DC-Eingänge), Netz, Batterie, Meter, Hausverbrauch nach Quelle, Energie | **Modbus TCP:** nur PLENTICORE plus Generation 1 getestet — andere Generationen/Leistungsklassen ungeprüft. **Wichtig:** Kostal nutzt standardmäßig Port **1502**, nicht 502 — beim Anlegen der Instanz ggf. manuell eintragen. **HTTP-Schnittstelle (ab 0.85.0, nur Lesen):** für PLENTICORE plus Generation 2, Verbindungsart „Kostal HTTP-Schnittstelle“; getestet mit PLENTICORE plus 7.0 G2, Firmware 02.20.21395. Kein Modbus nötig (der Wechselrichter lässt nur eine Modbus-Verbindung zu); Benutzer „user“ und das Anwenderpasswort, die Batterietemperatur liefert diese Schnittstelle nicht. Beitrag von Dirk Allard. |
| **SMA** | PV Gesamtleistung, Netz, Meter, Energie, Temperatur, Status, Gerätename/Seriennummer | Reine SunSpec-Implementierung mit Laufzeit-Discovery, wie von OpenEMS für SMA Sunny Tripower verwendet |
| **Fronius** | PV (MPPT: Spannung/Strom/Leistung je String), Netz, Meter (Gesamt + optional je Phase U/I/P), Energie, Batterie (GEN24-Hybrid: SOC als Float, Leistung, Spannung), Status, Gerätename/Seriennummer | Reine SunSpec-Implementierung mit Laufzeit-Discovery (keine festen Registeradressen, siehe unten). Der Smart Meter ist ein eigenes Modbus-Gerät mit eigener Unit-ID („Smart-Meter-Adresse", Vorgabe 200, je nach Konfiguration z. B. 240 — im Datenpunkte-Panel einstellbar). Im Wechselrichter muss der Modbus-Server (TCP) aktiviert sein; „Steuerung erlauben" ist nicht nötig, das Modul liest nur. |
| **Victron GX** | PV (DC + AC-gekoppelt, optional je Solarladeregler/MPPT), Netz, Batterie (SOC/Leistung/Spannung/Strom/Zustand), Hausverbrauch, Netz-Quelle | Liest den aggregierten Systemdienst `com.victronenergy.system` (Cerbo GX / Venus OS). **Wichtig:** Unit-ID ist bei Victron ein Geräte-Selektor — der Systemdienst liegt fest auf **100**, das Modul spricht diese automatisch an (die im Formular gesetzte Unit-ID wird bei Victron ignoriert). Port **502**. Im GX unter Einstellungen → Services → Modbus TCP aktivieren. Von Beta-Testern an realen Anlagen erprobt (Hauslast stimmt mit der VictronConnect-App überein; mehrere PV-Wechselrichter im System werden summiert). Nur lesend, keine Steuerung. Vorzeichen von Netz/Batterie ggf. per Invers-Schalter anpassen. |
| **Huawei SUN2000** | PV (DC-Eingang), Netz, Wirkleistung, Temperatur, Status, Energie, Smart Meter (DTSU666), Batterie (LUNA2000: SOC/Leistung/Spannung/Strom/Temperatur/Zustand) | Native Huawei-Registermap (kein SunSpec), Register/Gain aus `huawei-solar-lib`. Unit-ID des Wechselrichters ist meist **1** (je nach Konfiguration auch 0/16 — im Wechselrichter unter Modbus TCP einstellbar), Port **502**. Modbus TCP muss im Gerät aktiviert sein. Live an einer echten Anlage bestätigt. Vorzeichen von Netz/Batterie ggf. per Invers-Schalter anpassen. |
| **RCT Power Storage DC** | Batterie-SOC und -leistung, Netz, AC-Leistung, PV-Generator A/B, optional Batteriewerte und Gesamtenergien | **Vorabversion, nur Lesen; Werte und Vorzeichen an einem RCT Power Storage DC 10.0 (Firmware 2.3.5689) gegen die RCT-App bestätigt.** Eigenes TCP-Protokoll auf **Port 8899** statt Modbus (RCT veröffentlicht keine Register). Abfrage höchstens alle 30 s. Steuern ist nicht enthalten. |

Registeradressen stehen im **Beschreibungsfeld** jeder Variable (Objekt-Manager, Spalte
„Beschreibung") — praktisch zum Abgleich mit dem Herstellerhandbuch oder für eigene Skripte.

## Module in diesem Repository

### InverterHub

Die eigentliche Datenauslese-Instanz. Ein Modul, ein `Manufacturer`-Auswahlfeld — je nach
gewähltem Hersteller werden die passenden Datenpunkt-Gruppen (Checkboxen) und Register
freigeschaltet. Architektur:

- **`ModbusTcpClient`** — gemeinsame Modbus-TCP-Grundfunktionen (Read Holding/Input Register,
  Write Single/Multiple, Datentyp-Hilfsfunktionen), von allen Treibern genutzt.
- **`InverterDriverInterface`** — Vertrag, den jeder Hersteller-Treiber erfüllt (Basisvariablen,
  optionale Gruppen, Profile, `readFast`/`readSlow`/`readDeviceInfo`/`writeControl`).
- **Ein Treiber je Hersteller** (`GoodweDriver`, `SungrowDriver`, `SolisDriver`, `GrowattDriver`,
  `SolaxDriver`, `SmaDriver`, `FroniusDriver`, `SolarEdgeDriver`, `DeyeDriver`, `SolplanetDriver`,
  `KostalDriver`, `VictronDriver`, `HuaweiDriver`) — kapselt die herstellerspezifischen
  Registeradressen, Skalierungsfaktoren und Eigenheiten.

Einrichtung: Instanz anlegen, Hersteller wählen, IP-Adresse (und bei Bedarf Port/Unit-ID)
eintragen, gewünschte Datenpunkt-Gruppen aktivieren, übernehmen.

**Externer Hauslastzähler — Eingang (optional):** Unter „Externer Hauslastzähler — Eingang
(optional)" lässt sich eine bereits vorhandene Variable mit real gemessener Hauslast auswählen
(z. B. ein Shelly am Hausanschluss). Wichtig: hier einen echten Verbrauchszähler wählen (immer
positiv), keinen Netz-/Einspeisezähler.

**Energie-Einheit (kWh/Wh):** Standardmäßig werden Energiewerte in kWh ausgegeben. Der Schalter
„Energie in Wh statt kWh ausgeben" (im Datenpunkte-Panel) stellt sie auf die Basiseinheit Wh um
— konsistent zur Leistung (W); die neue Symcon-Darstellung skaliert dann selbst auf
Wh/kWh/MWh. Bestehende Instanzen bleiben ohne Umschalten bei kWh (kein Sprung in der Historie).

**Invers-Schalter:** Je nach Verdrahtung/gewünschter Konvention lassen sich Netz-Leistung
(Meter) und Batterie-Leistung per Schalter invertieren. Der angezeigte Datenpunkt folgt dann
der gewählten Konvention.

**Steuerhoheit „Extern, EMS als Rückfall“:** Bei Instanzen mit Steuerpunkten legt der Nutzer fest, wer schreiben darf
(„EMS“, „Extern“, „Keine“ oder „Extern, EMS als Rückfall“). Bei „Extern, EMS als Rückfall“ gilt wie bei „Extern“: jeder
Schreibzugriff wird abgelehnt. Nur wenn das Energiemanagement ausdrücklich eine Übernahme anfordert
(`IHUB_RequestFallback($id, $grund, $bis)`, `$bis` als Unixzeit, höchstens so viele Stunden in der Zukunft, wie in der
Instanz eingestellt sind, Vorgabe 12), darf es bis zu dieser Zeit schreiben; danach gilt wieder „Extern“. Mit
`IHUB_ReleaseFallback($id)` wird früher beendet, `IHUB_CanWrite($id)` fragt vorab, ob ein Befehl durchkäme
(`IPS_RequestAction` meldet auch bei einem abgelehnten Befehl `true`). Jede Übernahme steht im Meldungsprotokoll, im
Formular (letzte fünf) und in den Variablen `fb_active`, `fb_since`, `fb_until`, `fb_reason`; abgelehnte Befehle zählen
`ctl_write_denied_count` und `ctl_write_denied_time`. Die Steuerhoheit selbst wird dabei nie verändert. Wer die Funktion
aufruft, ist in Symcon nicht erkennbar: Schutz sind die vom Nutzer gewählte Steuerhoheit, die begrenzte Dauer und das
sichtbare Protokoll mit Grund.

### InverterHubDiscovery

Ein **Configurator**-Modul, das einen IP-Bereich im lokalen Netz nach Wechselrichtern auf
Modbus-TCP-Port 502 durchsucht:

1. Start- und End-IP eintragen (wird beim Anlegen anhand des eigenen Netzwerks vorbelegt,
   bleibt aber änderbar), optional eine Namens-Vorlage für neu anzulegende Instanzen.
2. „Netzwerk durchsuchen" klicken — nicht-blockierender Parallel-Scan auf Port 502.
3. Für jede offene IP wird der Hersteller anhand weniger dokumentierter Standard-Unit-IDs und
   eines charakteristischen Registers pro Hersteller erkannt (kein voller 1-247-Scan).
4. Treffer erscheinen in der Ergebnistabelle — Klick auf „Erstellen" legt eine
   `InverterHub`-Instanz mit vorausgefüllter IP-Adresse, Unit-ID und Hersteller an.

**IPs ignorieren:** Adressen in dieser Liste werden beim Scan komplett übersprungen — gedacht
für RTU/TCP-Konverter und andere Modbus-Geräte, die sonst fälschlich als Wechselrichter in
der Ergebnisliste erscheinen (solche Geräte leiten Modbus-Anfragen an den dahinterliegenden
Bus weiter und antworten daher mit plausiblen Werten; zuverlässig unterscheiden lässt sich
das nicht). Mehrere IPs Komma-getrennt.

**Namens-Vorlage:** leer lassen für den Standard „Hersteller + laufende Nummer" (z. B.
„GoodWe 1", „GoodWe 2"), oder ein eigenes Muster mit den Platzhaltern `{hersteller}` `{ip}`
`{unitid}` `{nr}` eintragen (z. B. `{hersteller} Dach ({ip})`).

**Bekannte Einschränkung:** Filter/Aktualisieren (oberhalb) und Erstellen/Alle erstellen/
Zielkategorie-Auswahl (unterhalb) der Ergebnistabelle sind fester Bestandteil der nativen
Symcon-Konfigurator-Ansicht — ihre Position und ein „einzeln als gesehen markieren" lassen
sich modulseitig nicht beeinflussen bzw. ergänzen (Symcon-API-Grenze, keine Dokumentation
dafür vorhanden).

### InverterHubMqttBridge (Hoymiles MS-A2 per MQTT, Vorabversion)

Kleines Zusatzmodul („NRG-Stack InverterHub Brücke (MQTT)“), das InverterHub-Instanzen mit dem **MQTT-Server von Symcon**
verbindet. Der Hoymiles MS-A2 (Speicher) spricht kein Modbus, sondern sendet per MQTT.

Einrichtung in der InverterHub-Instanz: Hersteller **„Hoymiles MS-A2“** und Verbindungsweg **„MQTT“** wählen, die
**Geräte-ID** des MS-A2 eintragen (z. B. `MSA-280520260806`, = Präfix und Seriennummer), den MQTT-Server von Symcon
auswählen, **„MQTT-Brücke anlegen und verbinden“** klicken, danach **Übernehmen**. Das Gerät muss an den MQTT-Server der
Symcon-Maschine senden (Zugang und Port am Gerät einstellen).

- **Nur lesen und wenig steuern:** Gelesen werden PV (inkl. angehängtem Wechselrichter über `sys_pv2_p`), Batterie, SOC, Netz,
  Last und Tagesenergien. Steuerbar sind der EMS-Modus (`general`, `mqtt_ctrl`, `tou_plan`) und eine Leistungsvorgabe,
  deren Einheit und Vorzeichen nicht belegt sind (nur durchgereicht).
- **Stand:** Zuordnung nach dem Quellcode von Lin071/ha und einem Mitschnitt (Firmware V01.07.02), **am Gerät nicht
  erprobt**. Bitte Rückmeldung im Forum.
- **Warum eine eigene Instanz:** Wie bei der Gateway-Brücke trägt nur die Brücke die MQTT-Schnittstellen, das Hauptmodul bleibt
  ohne Pflicht-Elterninstanz.

### InverterHubBridge (ModBus Gateway von Symcon)

Kleines Zusatzmodul („NRG-Stack InverterHub Brücke (ModBus-Gateway)“), das eine InverterHub-
Instanz mit einem **nativen ModBus-Gateway** von Symcon verbindet, etwa dem eingebauten RS485-Port
der Symbox. Externe RTU-zu-TCP-Gateways (z. B. Waveshare/USR) brauchen sie nicht, sie laufen weiter
über „Direkt“ mit IP-Adresse und Port.

Einrichtung in der InverterHub-Instanz: Verbindungsweg **„ModBus Gateway (Symcon)“** wählen, das
ModBus-Gateway auswählen, **„Brücke anlegen und verbinden“** klicken (legt die Brücke an,
verbindet sie mit dem Gateway und trägt sie ein), danach **Übernehmen**. Eine vorhandene Brücke am
selben Gateway wird wiederverwendet.

- **Eine Brücke bedient genau ein Gerät.** Die Geräteadresse (Unit ID) steht am Gateway als
  „Geräte-ID“, deshalb entfallen IP-Adresse, Port und Unit ID in der InverterHub-Instanz. Ein zweites
  Gerät am selben Bus braucht ein zweites Gateway und eine zweite Brücke.
- **Warum eine eigene Instanz:** Nur die Brücke trägt die Gateway-Schnittstellen. Am Hauptmodul
  löste das bei jeder Direktverbindung den Hinweis „benötigt eine übergeordnete Instanz“ aus.
- **Status:** Bleiben Werte aus, zeigt die Instanz Status 201 und nennt den Grund: keine Brücke
  gewählt, Brücke ohne Gateway, Gateway inaktiv oder keine Antwort (dann Geräte-ID am Gateway
  prüfen). Die Brücke zeigt in ihrem Formular die gelesene Geräte-ID.
- **Stand:** Lesen ist nach dem Schema von Symcons Referenzmodul umgesetzt, aber noch nicht
  breit an echter Hardware bestätigt. Schreiben (Steuerbefehle) ist ungetestet.
- **Nicht nutzbar im Gateway-Modus:** Treiber, die für Zusatzgeräte eine eigene Direktverbindung
  aufbauen (Zähler bei Fronius, SMA und SolarEdge, Victron).

### Kacheln (`InverterHubTile`, `InverterHubEnergy`, `InverterHubMonitor`) — abgelöst

Die Aufgabe der Visualisierung (Stromfluss-Kachel, Sankey-Diagramm, Monitoring/Diagnostik)
übernimmt jetzt [NRGDashboard](https://github.com/DG65/NRGDashboard). Die drei Module bleiben auf
`beta`/`main` bestehen, damit vorhandene Instanzen weiterlaufen. Ihre volle Dokumentation bleibt
in der Git-Historie dieses Repositories erhalten.

## Fronius und SMA: Hinweis zur SunSpec-Discovery

Beide Hersteller sprechen den offenen SunSpec-Standard statt eigener Register (bei Fronius
von Fronius selbst so dokumentiert — Registeradressen sind **nicht konstant** und hängen von
der jeweiligen Modellkette ab; bei SMA folgt dieses Modul dem Vorbild von OpenEMS, das den
SMA Sunny Tripower ebenfalls rein über SunSpec anspricht). `FroniusDriver` und `SmaDriver`
durchlaufen deshalb bei jedem Lesezyklus die Modellkette ab Basisregister 40000 (Common Block,
dann Model-ID + Länge je Block), statt feste Adressen zu verwenden. Das ist etwas langsamer als
bei den anderen Herstellern, aber der zuverlässigste Weg.

## SMA: Wechselrichter antwortet nicht mehr

Antwortet ein SMA-Wechselrichter nicht mehr, obwohl seine Weboberfläche läuft, hängt oft sein
Modbus-Dienst. Ein Neustart hilft. Bei Hybrid- und Batterie-Wechselrichtern wird die Batterie dann
nicht mehr angesteuert und tut nichts mehr; sie müssen für den Neustart 15 bis 20
Minuten auf AC- und DC-Seite spannungsfrei sein. Beim Abschalten die Reihenfolge aus der
Anleitung des Geräts einhalten.

## Verwandte Projekte

Teil des **NRG-Stack** — dem Energie-Modulverbund von DG65.

### EnergiePrognose (PV- und Verbrauchsprognose)

**[Prognose](https://github.com/DG65/NRGPrognose)** liefert die Prognosen, gegen die dieses
Projekt die Messwerte stellt. Genutzt wird davon das Modul **PV-Prognose** (Präfix `PVF`):

- Der **InverterHubMonitor** (Genutzt auf `main`/`beta`, früher auf `ems-integration` entfernt —
  Aufgabe jetzt bei NRGDashboard) berechnete aus den dort gepflegten Generatorparametern (kWp
  je Generator, Performance-Ratio) zusammen mit einem Einstrahlungssensor **Erwartungswerte**
  und stellte sie dem gemessenen Ertrag gegenüber. Damit lassen sich Verschmutzung und Defekte
  erkennen (Soll/Ist-Vergleich).
- Ist das Prognose-Modul nicht installiert, entfallen die Erwartungswerte; alles andere
  funktioniert unverändert.

### MeterHub (Energiezähler)

**[MeterHub](https://github.com/DG65/NRGMeterHub)** ist das Schwester-Repository dieses Projekts:
dasselbe Framework-Prinzip, aber für **Energiezähler** statt Wechselrichter (Modbus TCP, z. B.
Siemens PAC2200, Janitza UMG604/UMG800). Beide Projekte sind eigenständig nutzbar und ergänzen
sich, wo beide installiert sind:

- **Gerätesuche:** Der `InverterHubDiscovery` findet auf Wunsch in einem Durchlauf sowohl
  Wechselrichter als auch Zähler und legt Zähler direkt als MeterHub-Instanzen an. Ist MeterHub
  nicht installiert, werden gefundene Zähler übersprungen.

Die Kopplung ist optional: Keines der Module setzt das andere voraus.

## Installation

Über die Symcon-Modulverwaltung „Hinzufügen" mit der URL dieses Repositories:

```
https://github.com/DG65/NRGInverterHub
```

Für den Beta-Kanal den Zweig `beta` auswählen.

### Zusammenspiel mit den anderen Modulen: wie sie sich finden

Alle Kopplungen sind **optional** — kein Modul setzt ein anderes voraus. Fehlt ein Partner,
entfallen nur dessen Zusatzfunktionen.

| Kopplung | Wie sie zustande kommt |
|---|---|
| Gerätesuche → **MeterHub** | **automatisch**: gefundene Zähler werden als MeterHub-Instanzen angelegt |

### Empfohlene Reihenfolge

Die Reihenfolge ist nicht zwingend (nichts geht kaputt), erspart aber Nacharbeit:

1. **InverterHub** installieren, Wechselrichter anlegen — oder von der **Gerätesuche** finden lassen
2. **MeterHub**, falls Energiezähler vorhanden
3. **NRGDashboard**, für die Visualisierung (Stromfluss, Sankey, Monitoring/Diagnostik)

### Wie viele Instanzen?

- **Wechselrichter und Zähler:** beliebig viele — je Gerät eine Instanz.
- **EMS:** genau **eine**. Es ist die einzige Stelle, die steuernd auf die Batterie zugreift;
  eine zweite Instanz würde gegen die erste arbeiten.

## Mitwirken / Fehler melden

Rückmeldungen zu falschen Registerwerten, fehlenden Datenpunkten oder neuen unterstützten
Modellen gerne als Issue auf GitHub. Besonders hilfreich: Hersteller, Modellbezeichnung,
betroffenes Register/Ident und beobachteter vs. erwarteter Wert.

## Lizenz

PolyForm Noncommercial 1.0.0, siehe [LICENSE](LICENSE). Privat und nicht-kommerziell frei nutzbar, für den gewerblichen Einsatz braucht es eine gesonderte Lizenz.
