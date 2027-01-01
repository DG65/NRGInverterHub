# Changelog

## 0.99.20 (2027-01-01)

- **SMA: Hinweis bei ausbleibender Antwort.** Der Verbindungstest und das README nennen jetzt den hängenden Modbus-Dienst und den nötigen Neustart.

## 0.99.19 (2027-01-01)

- **Monats- und Jahreszähler blieben nach dem Wechsel auf dem alten Wert.** Der Zählerschutz verwarf die planmäßige 0 als Ausreißer und meldete das bei jeder Abfrage, bis die erste Energie erzeugt war (Fund dallard, Kostal). Jetzt gilt die 0, wenn sich der alte Stand zuletzt im Vormonat bzw. Vorjahr geändert hat. Bereits archivierte Werte ändert das Update nicht.

## 0.99.18 (2026-12-30)

- **Deye Fernmodus: Ein einzelner Lesefehler schaltet die Fernsteuerung nicht mehr ab.** Antwortete das Register 1100 einmal nicht, galt der schon erkannte Fernmodus bis zum nächsten langsamen Durchlauf als nicht vorhanden, und das Energiemanagement konnte nicht steuern. Jetzt bleibt der letzte Stand stehen.

## 0.99.17 (2026-12-26)

- **GoodWe: PV-Gesamtleistung 0, obwohl die Anlage erzeugt.** Meldet der Wechselrichter in der Gesamtleistung 0 und die MPPT liefern zusammen mindestens 50 W, gilt jetzt die Summe der drei MPPT. Die Energiezähler „PV heute“ und „PV gesamt“ kommen weiter vom Gerät.
- **GoodWe: Ein Lesefehler schreibt keine 0 W mehr in die PV-Gesamtleistung**, der letzte Wert bleibt stehen.

## 0.99.16 (2026-12-25)

- **GoodWe: Der Ladestand fiel zeitweise auf 0 %.** Ließ sich der Batterie-Block nicht lesen, schrieb das Modul 0 in Ladestand (gesamt, Batterie 1 und 2). Jetzt bleibt der letzte Wert stehen.
- **Zu kurze Antworten gelten als Lesefehler (alle Hersteller, direkte TCP-Verbindung).** Bisher wurden fehlende Register als 0 verarbeitet. Der Weg über das Symcon-Gateway ist unverändert.
- **GoodWe: Ein Backup-Block aus lauter 0xFFFF wird verworfen**, statt 6553,5 V und 655,35 Hz zu schreiben.
- Archivwerte, die bereits falsch gespeichert sind, ändert das Update nicht.

## 0.99.15 (2026-12-23)

- **Deye Hochvolt ab Firmware 1098: Die Energiezähler waren um den Faktor 10 zu klein.** Diese Geräte zählen in ganzen kWh (Register 15 nennt die Firmware). Ältere Firmware und Niedervolt bleiben bei 0,1 kWh. Ist Gerätetyp oder Firmware nicht lesbar, bleiben die Zähler stehen. Fund: slawa (Forum).
- Wichtig für betroffene Geräte: Die Zählerstände springen mit dem Update auf den richtigen Wert. Im Archiv bitte die alten Werte dieser Variablen korrigieren und neu aggregieren.

## 0.99.14 (2026-12-23)

- **Deye Hochvolt: Leistungen und Batteriespannung waren falsch.** Das Modul hat die Niedervolt-Skalierung verwendet. Hochvolt wird jetzt über Register 0 erkannt: PV- und Batterieleistung × 10, Batteriespannung in 0,1 V. Fund: slawa (Forum), SUN-15K-SG01HP3.
- **Deye: Die Gesamtzähler werden mit 32 Bit gelesen.** Bisher nur 16 Bit, sie wären bei 6553,5 kWh übergelaufen.
- Noch offen: Bei Hochvolt-Geräten ab Firmware 1098 liefern die Energiezähler ganze kWh und werden vom Modul noch um den Faktor 10 zu klein angezeigt.

## 0.99.13 (2026-12-23)

- **Fronius Verto Plus: Die Batterieleistung war falsch.** Das Modul hat in SunSpec Model 160 höchstens vier Module gelesen und Modul 3 als Laden, Modul 4 als Entladen genommen (Belegung des GEN24). Beim Verto Plus ist Modul 3 der dritte PV-Eingang: Die Ladeleistung erschien als Entladung, die Entladung fehlte. Jetzt werden bis zu fünf Module gelesen und Laden/Entladen am Modulnamen erkannt (`StCha`, `StDisCha`). Ohne diese Namen gilt die bisherige Belegung. Fund: micheljarre (Forum).
- Die PV-Gesamtleistung zählt jetzt alle PV-Module, also auch Tracker 3. Eigene Variablen für Tracker 3 gibt es noch nicht.

## 0.99.12 (2026-12-20)

- **Schlafende PV-Wechselrichter lösen keine Meldung „nicht erreichbar“ mehr aus.** Reine PV-Wechselrichter ohne Batterie antworten ohne Erzeugung oft nicht, nur Hybride mit Batterie bleiben ansprechbar. Seit 0.99.6 stand die Instanz deshalb jeden Abend auf Status 201 mit der Meldung „Hat sich die Adresse geändert?“ (Rückmeldung sieckendieck, Growatt). Jetzt bleibt es still, wenn das Gerät keine Batterie meldet (kein SOC über 0), der letzte PV-Wert höchstens 100 W betrug und überhaupt schon einmal ein PV-Wert gelesen wurde. „connected“ steht in dieser Zeit auf „falsch“, die Messwerte bleiben auf dem letzten Stand.
- **Das Schweigen hat eine Grenze:** Antwortet das Gerät länger als 20 Stunden nicht, meldet das Modul wie bisher (Status 201 und Meldung). Ein Ausfall mitten am Tag (letzter PV-Wert über 100 W), ein Hybrid mit Batterie und eine neue Instanz ohne Messwert melden unverändert nach drei Fehlzyklen.
- Grenze, offen benannt: Ändert sich die Adresse am Abend, bei geringer Erzeugung, erscheint die Meldung erst nach bis zu 20 Stunden.

## 0.99.11 (2026-12-20)

- **Deye: Die Batterietemperatur war um 100 °C zu hoch.** Register 586 liefert 0,1 °C mit Offset 1000 (1000 = 0 °C, Bereich 0 bis 3000, wie bei den anderen Temperaturen des Geräts). Das Modul hat den Rohwert nur durch 10 geteilt: 1190 wurde als 119 °C gemeldet statt als 19 °C. Jetzt wird 1000 abgezogen, auch Werte unter 0 °C stimmen. Fund: boni127 (Forum).

## 0.99.10 (2026-12-20)

- **Deye Fernmodus: Ziel-SOC.** Im Modus 2 („Akku ±W“) schreibt das Modul jetzt die Akku-Regelung 1105 = 5 („Leistung bis zum Ziel-SOC“) und das Ziel in Register 1110 (0,1 %), wenn eine SOC-Grenze gesetzt ist: beim Laden gilt die obere Grenze (1 bis 99 %), beim Entladen die untere (1 bis 100 %). Ohne passende Grenze bleibt es bei 1105 = 2. „Halten“ ignoriert die Grenzen. Das Ziel wird vor der Regelart geschrieben, der Fernmodus (1100) zuletzt; das Rücklesen prüft 1105 und 1110.
- Von Hand am Gerät bestätigt (Stefan, Forum): Laden (1109 = −100: 1,19 kW) und Entladen (+100: 1,2 kW), 1105 = 3 und 5 mit Ziel-SOC in 1110 (870 = 87 %). Über das Modul selbst ist der neue Weg noch nicht gefahren. Die Regelart 1105 = 3 (nur Ziel-SOC, Leistung aus den Gerätegrenzen 108/109) wird nicht geschrieben.
- Unbekannt: was das Gerät tut, wenn das Ziel auf der „falschen“ Seite des aktuellen SOC liegt (Laden mit Ziel unter dem Ladestand). Bitte zuerst mit einem sinnvollen Ziel testen.
- Texte im Adapter nachgezogen: Vorzeichen und Einheit von Register 1109 sind am Gerät bestätigt (Stefan, Detlev).

## 0.99.9 (2026-12-19)

- **Deye Zeitfenster: Beim Ausschalten wird nur zurückgeschrieben, was noch von uns stammt.** Die Sicherung merkt sich jetzt zusätzlich die Werte, die das Modul selbst gesetzt hat. Register, die seitdem am Gerät geändert wurden (Anzeige, eigenes Skript), bleiben unangetastet und werden im Meldungsfenster genannt. Bisher hätte das Modul den alten Stand überschrieben (Fund: boni127, Zeitplan von 01:00 und 12000 W gegen 01:30 und 1000 W am Gerät).
- Eine Sicherung aus 0.99.0 bis 0.99.8 enthält diese Angabe nicht: Sie schreibt nichts zurück, wird aufgelöst und das steht im Meldungsfenster.
- Der Probelauf meldet die übersprungenen Register ebenfalls.
- Rückmeldung: boni127 (Forum).
- Deye Fernmodus: Hinweis ergänzt, dass die Register 1104, 1105 und 1109 nach dem Ende des Fernmodus ihre Werte behalten (Beobachtung power1625 am 19.12.2026). Das Modul schreibt beim Einschalten ohnehin alle neu, zuerst den Watchdog (1101) und zuletzt 1100; am Verhalten ändert sich nichts.

## 0.99.8 (2026-12-18)

- **Deye: Register 1100 mit dem Wert 65535 (0xFFFF) gilt jetzt als „Fernmodus vorhanden, noch nie eingeschaltet“.** Bisher galt er als „nicht vorhanden“. Nach dem Bericht im Akkudoktor-Forum (SUN-12K-SG04LP3-EU, LV-Firmware 1151 und 1172, HV 1077) zeigt 0xFFFF, dass die Funktion da ist; nur 0x0500 heißt „fehlt“ (LV 1135 und 1147). Alles andere über 3 bleibt ungültig.
- Ein Gerät, das die Zeitfenster schon verwaltet, bleibt dort. Es springt nicht von selbst auf den Fernmodus. Wer den Fernmodus ausprobieren will, schaltet „Zeitfenster durch EMS verwalten“ aus.
- Das Vorzeichen von Register 1109 (negativ = Laden) ist jetzt durch eine zweite Quelle gestützt (Herstellerbeschreibung „EMS控制“ in einer Übersetzung). Am eigenen Gerät ist es noch nicht geprüft. Kommentare im Adapter entsprechend berichtigt; der Netzsollwert (1111) und die PV-Grenze (1115) sind dort vermerkt, aber noch nicht gebaut.
- Der Probelauf gilt unverändert auch für den Fernmodus.
- Rückmeldung: boni127 (Forum).

## 0.99.7 (2026-12-15)

- **Deye Zeitfenster: Das Lesen der Einstellungen wird bei einem Fehlschlag wiederholt** (bis zu dreimal je Leseblock). Der LAN-Stick verliert gelegentlich eine Antwort, dann brach das Einrichten mit „Einstellungen waren nicht lesbar“ ab (mehrmals am Tag gemeldet).
- Die Meldung nennt jetzt das Register, das nicht antwortete.
- Es wird weiterhin nichts geschrieben, solange die Einstellungen nicht vollständig gelesen sind.
- Wunsch: boni127 (Forum).

## 0.99.6 (2026-12-14)

- **Nicht erreichbare Geräte werden sichtbar** (direkte Verbindung über IP): Nach drei Fehlzyklen in Folge geht die Instanz auf Status 201, meldet das einmal mit Adresse im Meldungsfenster und zeigt im Formular, seit wann, mit Hinweis auf eine feste Adresse im Router. Beim ersten Erfolg geht sie zurück auf „aktiv“. Die Messwerte bleiben auf dem letzten Stand, „connected“ steht auf „falsch“. Bisher blieb die Instanz „aktiv“ und der Test-Knopf meldete „Verbindung ok“.
- Geräte, die nachts abschalten, stehen in dieser Zeit ebenfalls auf 201.

## 0.99.5 (2026-12-13)

- **Deye: Der Probelauf gilt jetzt auch für den Fernmodus ab Register 1100.** Bisher wäre dort trotz Haken geschrieben worden.

## 0.99.4 (2026-12-13)

- **Deye Zeitfenster: Leistung je Fenster (154 bis 159) bleibt erhalten.** Sie wird nur noch gesetzt, wenn dort 0 oder ein zu hoher Wert steht (über der Nennleistung und über 8000). Bisher wurde beim Einrichten auf höchstens 8000 begrenzt.
- **Zurückschreiben wird geprüft:** Das Modul liest nach, versucht es einmal erneut und löscht die Sicherung erst, wenn das Gerät übereinstimmt. Nach drei vergeblichen Durchläufen schreibt es nicht weiter.
- Der SOC je Fenster liegt immer über der Abschaltschwelle (Register 115).
- Neue Variable „Schreibvorgänge an den Deye (Register)“ (Bereich Steuerung): zählt jedes gesendete Register, auch Wiederholungen; der Probelauf zählt nicht. Wunsch: boni127.
- Hinweis im Formular: „Wechselrichter Ein/Aus“ kann auch Lastausgang und Notstrom abschalten.
- Am Gerät noch nicht erprobt. Rückmeldung: power1625 (Forum).

## 0.99.3 (2026-12-13)

- **Deye: Probelauf.** Neuer Schalter bei „Steuerung“: „Probelauf: nichts senden, Befehle nur in die Meldungen schreiben“. Das Modul liest wie sonst, sendet aber keinen Schreibbefehl; jeder geplante Befehl steht mit Funktion, Register, neuem und bisherigem Wert in den Meldungen. Gilt für die Zeitfenster (auch das Zurückschreiben des gesicherten Zeitplans) und für Ein/Aus. Dieselbe Liste wird nicht wiederholt. Das Energiemanagement erfährt vom Probelauf nichts.
- Wunsch: boni127 (Forum).

## 0.99.2 (2026-12-12)

- **Wichtig: Schreiben über das ModBus Gateway schrieb falsche Werte.** Statt der Registerwerte kam der Anfang ihres Base64-Textes im Gerät an (aus 0 wurde 16705). Betroffen war jeder Schreibzugriff jedes Herstellers über den Verbindungsweg „ModBus Gateway (Symcon)“, das Lesen nicht und der direkte Weg über Modbus TCP nicht. Wer über das Gateway gesteuert hat, prüft bitte die Einstellungen am Wechselrichter.
- Die Korrektur ist noch an keinem Gerät bestätigt. Deye mit Zeitfenstern: nach dem Update die Option einmal ausschalten (der gesicherte Zeitplan wird zurückgeschrieben), fünf bis sechs Minuten warten, wieder einschalten.
- Rückmeldung: boni127 (Forum).

## 0.99.1 (2026-12-12)

- **Deye Zeitfenster: Gerätetyp 0x0005 wird erkannt.** Ein dreiphasiger Niedervolt-Deye meldet in Register 0 nicht 0x0500, sondern 0x0005. Bisher wurde der Zeitfensterweg dort nicht angeboten, und es passierte nichts. 0x0006 gilt entsprechend als Hochvolt (nicht am Gerät belegt).
- **Keine stille Ablehnung mehr:** Passt der Gerätetyp nicht, steht jetzt eine Warnung mit dem gelesenen Wert in den Meldungen.
- Rückmeldung: boni127 (Forum).

## 0.99.0 (2026-12-10)

- **Deye ohne Fernmodus: Steuerung über die Zeitfenster (ungetestet, ab Werk aus).** Für dreiphasige Geräte, die die Register 1100 ff. nicht haben, kann das Energiemanagement Netzladen und Halten über die sechs Zeitfenster steuern. Dafür bei „Steuerung“ die Option „Zeitfenster durch das EMS verwalten“ einschalten. Dein Zeitplan wird dabei durch sechs Fenster zu je 4 Stunden ersetzt, vorher gesichert und beim Ausschalten zurückgeschrieben. Geschrieben wird nur, was sich ändert (die Register liegen dauerhaft im Gerät).
- **Grenzen:** nur Laden aus dem Netz und Halten, kein gezieltes Entladen oder Einspeisen. Es gibt keinen Totmann: Fällt Symcon aus, während Netzladen gesetzt ist, wiederholt der Wechselrichter das täglich in diesem Fenster. Die Batterie muss am Gerät nach Kapazität (SOC) geführt sein. Nur nach Herstellerdokument gebaut, an keinem Gerät geprüft.
- **Deye:** Fehlt Register 1100 (Ausnahme), meldet das Modul jetzt „nicht verfügbar“ statt „keine Antwort“.
- **Vertrag `IHUB_GetFunctions` 1.11 → 1.12 (additiv):** `remoteControl.dischargeID` (Variable `rc_discharge`, fehlt = Entladen möglich), `failsafeMode` `tou_window` beim Zeitfensterweg.

## 0.98.1 (2026-12-09)

- **RCT Power: Werte des zweiten Batterieturms erst ab zwei Türmen.** Mit nur einem Turm liefert das Gerät für Turm 2 Scheinwerte (gemeldet: 399,9 V und SoC 95 %). Die fünf Variablen von Turm 2 (Spannung, Strom, Leistung, SoC, Gesundheitszustand) werden jetzt erst angelegt und beschrieben, wenn das Gerät mindestens zwei Türme meldet. Bereits vorhandene Variablen werden nicht gelöscht; bei einem Turm bleiben sie auf dem letzten Stand stehen und können von Hand ausgeblendet werden. Rückmeldung: daniel81w1 (Forum), bei dem zwei Türme laufen und Anzahl sowie Vorzeichen passen.

## 0.98.0 (2026-12-06)

- **Neue Steuerhoheit „Extern, EMS als Rückfall“** (Auftrag EMS, 06.12.2026, Anlass: Tibber steuert den Hausakku dauerhaft und schreibt 4 Sekunden nach jeder Änderung zurück). Sie verhält sich im Normalfall wie „Extern“: jeder Schreibzugriff wird abgelehnt. Das Energiemanagement kann mit `IHUB_RequestFallback($id, $grund, $bis)` ausdrücklich eine Übernahme anfordern; bis zur genannten Unixzeit sind Schreibzugriffe erlaubt, danach gilt automatisch wieder „Extern“. Abgelehnt wird die Anforderung bei fremder Steuerhoheit, ohne Steuerpunkte, ohne Grund, mit Endzeit in der Vergangenheit oder weiter in der Zukunft als die neue Einstellung „Rückfall-Übernahme: längste Dauer (Stunden)“ (Vorgabe 12) erlaubt. `IHUB_ReleaseFallback($id)` beendet früher. Die Steuerhoheit bleibt Eigentum des Nutzers, die Übernahme ist ein Laufzeitzustand (kein `IPS_SetProperty`); ein voller Modul-Reload beendet sie.
- **Sichtbar und nachvollziehbar:** Jede Übernahme steht im Meldungsprotokoll, im Formular (laufende und die letzten fünf) und in den neuen Variablen `fb_active`, `fb_since`, `fb_until`, `fb_reason`. **Wer die Funktion aufruft, ist in Symcon nicht erkennbar**: der Schutz besteht aus der gewählten Steuerhoheit, der begrenzten Dauer und dem Protokoll mit Grund, nicht aus einer technischen Prüfung des Aufrufers.
- **Abgelehnte Befehle erkennbar:** `IPS_RequestAction` meldet bei einem wegen der Steuerhoheit abgelehnten Befehl weiter `true` (`RequestAction` hat keinen Rückgabewert). Neu: `IHUB_CanWrite($id)` fragt vorab, und `ctl_write_denied_count`/`ctl_write_denied_time` zählen abgelehnte Befehle.
- **Vertrag `IHUB_GetFunctions` 1.10 → 1.11 (additiv):** `controlAuthority` meldet die wirksame Steuerhoheit (bei „Extern, EMS als Rückfall“ `external`, während einer aktiven Übernahme `ems`), damit bestehende Konsumenten nichts Neues kennen müssen. Neu: `controlAuthorityConfigured` (eingestellter Wert) und `fallback` (`supported`, `active`, `since`, `until`, `reason`, `maxHours`).
- **Umbenennung:** Der Verbindungsweg „Symbox-Gateway (eingebauter RS485-Port, Beta)“ heißt jetzt „ModBus Gateway (Symcon)“, weil er über jedes native ModBus Gateway von Symcon läuft, nicht nur über den Port der Symbox. Gespeicherter Wert und Verhalten bleiben unverändert; der Schreibweg über das Gateway ist weiter nicht an Geräten bestätigt (Hinweis im Formular).
- Neue Prüfstände `.tools/test-fallback.php` und `.tools/mutate-fallback.php` (38 Mutationen, alle erkannt). Fund und Auftrag: EMS-Sitzung; Umbenennung: Forum-Thread 144915 (boni127).

## 0.97.4 (2026-12-02)

- **Deye: „Netzstrom L1 bis L3“ zeigte Watt statt Ampere.** Die Variablen lasen die Register 616 bis 618, laut Deye-Protokoll V104.1/V105.1 die Leistungen je Phase am externen Stromwandler. Die Ströme stehen in 613 bis 615 (0,01 A) und werden jetzt gelesen. Bereits archivierte Werte davor sind keine Ströme.
- **Deye: neue Variable „Netzleistung (Zähler)“ (`meter_total`) aus Register 625**, im Vertragsvorzeichen + = Einspeisung, als Darstellung mit Symcon-Vorlage „Leistung“ (kein eigenes Profil). Damit meldet `IHUB_GetFunctions` bei Deye `gridPowerID` (Gruppe „Netz“ eingeschaltet). **Das Vorzeichen ist nicht am Gerät belegt** (angenommen: Deye + = Bezug); stimmt es nicht, hilft „Netzleistung umkehren“. `grid_total` (Register 619, externer Wandler) bleibt unverändert, wer es im Dashboard von Hand gewählt und umgekehrt hat, wird nicht doppelt gedreht.
- **Vertrag: `mpptPowerIDs` (mit Strom und Spannung) greift auf `pvN_*` zurück**, wenn ein Treiber keine `mpptN_power` hat (Deye, Growatt, SolaX, Kostal, Hoymiles MS-A2). Treiber mit `mpptN_power` sind unverändert; es wird nie gemischt. Kein neues Feld, Vertrag bleibt 1.10.
- **Lesbare Modulnamen in der Typ-Spalte** (Verbund-Regel 24.11.2026): `locale.json` übersetzt die sieben Modulnamen; `module.json` bleibt unverändert.
- Fund: Dashboard-Sitzung, Forum-Thread 144915 (boni127). Neuer Prüfstand `.tools/test-deye-grid.php`.

## 0.97.3 (2026-12-01)

- **GoodWe: absurde Leistungswerte aus einem Lesefehler werden verworfen.** Im Archiv von `bat_total_pwr` stand am 24.11.2026 ein Wert von 8.430.365 W (Anlage Privat, Fund aus der EMS-Sitzung); das Höherwort des 32-Bit-Registers war 0x0080 statt 0xFFFF, also ein verrutschter Lesevorgang. Die EMS-Bilanz rechnete daraus 80 kWh Entladung. Jetzt schreibt der Treiber `bat_total_pwr`, `bat1_pwr`, `bat2_pwr` und `ac_power` nicht, wenn der Betrag das Dreifache der Nennleistung des Wechselrichters übersteigt (Register 35001, `dev_rated_w`, vom Gerät, keine feste Anlagengröße); der alte Stand bleibt stehen, eine Debug-Meldung kommt bei jedem Fall, ins Meldungsfenster höchstens einmal je Stunde und Größe. Ohne bekannte Nennleistung (bis zum ersten langsamen Zyklus) gilt keine Grenze. **Grenze:** Ein Lesefehler mit kleinerem Betrag (zum Beispiel 65 kW bei 29,9 kW Nennleistung bleibt knapp unter der Grenze von 89,7 kW) wird so nicht erkannt. Die Ursache des verrutschten Lesens ist nicht geklärt. Andere Hersteller und `pv_total`, `meter_total` sind nicht angefasst.

## 0.97.2 (2026-11-22)

- **GoodWe: Gesamt-SOC bei nur einer Batterie.** Eine Installation mit einer Batterie zeigte im InverterHub 31 % statt 62 % SOC: Bei eingeschalteter Gruppe „Batterie 2“ wurde der Gesamt-SOC als Mittelwert beider Batterien gebildet, die nicht vorhandene zweite lieferte überall 0 und halbierte den Wert. Die zweite Batterie zählt jetzt nur noch, wenn sie vorhanden ist (BMS-Spannung 47924 oder DSP-Spannung 35262 größer 0); sonst gilt Batterie 1 allein. Bei zwei vorhandenen Batterien bleibt es der Mittelwert, ungewichtet, weil die Kapazitäten nicht lesbar sind. Neuer Prüfstand `.tools/test-goodwe-soc.php`. Die Werte `bat2_soc` und die übrigen Batterie-2-Werte ändern sich nicht.

## 0.97.1 (2026-11-20)

- **Victron: Regelkreis für Halten und Akku ±W läuft in der Instanz (über Modbus, ungetestet).** Der Adapter rechnete den Netzsollwert (Vorsteuerung aus Last und PV, Rückführung über Netz und Akkuleistung) nur beim Schreiben von `ctl_rc_mode`; das Energiemanagement schreibt höchstens alle 30 bis 60 s nach, die Regelung war dann entsprechend grob (Hinweis EMS, 20.11.2026). Jetzt rechnet und schreibt die Instanz in ihrem schnellen Zyklus alle 10 s selbst, mit den gemerkten Vorgaben. **Nur bis 90 s nach dem letzten Modus-Befehl von außen**: bleibt der aus, endet auch der Regelkreis, und der Zeitgeber von hub4control (180 bis 300 s) holt Victron zurück; der Totmann liegt also weiter beim Gerät. Gilt nicht für Modus 0 und 3 (feste Vorgabe) und nicht mit dem MQTT-Weg (feste Overrides).
- Der gemeldete Totmann (`rc_failsafe_eff_sec`, Vertragsfeld `failsafeSec`) ist für Halten und Akku ±W über Modbus jetzt 270 s (90 s Regelkreis plus 180 s hub4control), sonst unverändert 180 s.
- Neue Prüfungen (11) und Mutationsproben (5) für den Regelkreis; 154 von 154 Mutationen erkannt.

## 0.97.0 (2026-11-20)

- **Victron: Fernsteuerung über MQTT für Halten und Akku ±W (ungetestet).** Zwei neue Einstellungen an der Instanz: die MQTT-Brücke (`InverterHubMqttBridge`, übergeordnet der MQTT-Client von Symcon zum GX) und die Portal-ID des GX. Sind beide gesetzt, schreibt die gemeinsame Fernsteuerung die Overrides so, wie es Victrons Dynamic ESS selbst macht (Quellcode `venus-dynamicess`, Recherche Runde 4, „Weg B-MQTT“): `W/<Portal-ID>/hub4/0/Overrides/{ForceCharge, MaxChargePower, MaxDischargePower, FeedInExcess, Setpoint}`, der Setpoint zuletzt. **Halten** = MaxDischargePower auf die DC-PV begrenzt (mindestens 1 W), **Laden P** = ForceCharge 1 und MaxChargePower = P/0,95 − 0,98·PV_DC, **Entladen P** = MaxDischargePower (P + PV_DC)·0,95 und Setpoint −40000 W, **Modus 3** = Setpoint (+ Einspeisung), **Modus 0** = alle Overrides frei (JSON null, eine echte Freigabe statt des Spiegelns von 2700 über Modbus). Ohne Brücke oder Portal-ID bleibt alles wie in 0.95.0 (Netzsollwert 2716 über Modbus mit dem Regelkreis).
- **Grenzen, offen benannt:** Gelesen wird weiter über Modbus; zurückgelesen wird nur der Setpoint (2716), die anderen Overrides haben kein Modbus-Register und sind nicht prüfbar. Der Wirkungsgrad 95 % in den Formeln ist eine Näherung. Dynamic ESS aktiv oder ESS-Modus 3 werden weiterhin abgelehnt. Das GX braucht „MQTT on LAN“; der MQTT-Client von Symcon muss mit dem GX verbunden sein und `N/<Portal-ID>/#` abonnieren (Schreiben geht auch ohne Abo, die Brücke erwartet aber einen aktiven Parent). Ob die Brücke an einem MQTT-Client statt am MQTT-Server hängen darf, ist nicht am Gerät geprüft. Der Zeitgeber von hub4control (180 bis 300 s) gilt auch hier; das EMS schreibt alle 5 bis 10 s.
- Prüfstand `test-remote-control` (402 Prüfungen, neun neue für den MQTT-Weg) und Mutationsproben (149, fünf neue) grün. Die Brückenseite (`IHUBM_Publish`) ist nur als Stub geprüft.

## 0.96.2 (2026-11-20)

- **Erster langsamer Zyklus kurz nach dem Anwenden der Instanz.** Nach einem Update, einem Neustart oder „Änderungen übernehmen“ kam der langsame Zyklus erst nach dem eingestellten Intervall (Vorgabe 5 Minuten). Bis dahin standen Werte, die nur dort gesetzt werden, auf dem Anfangswert, zum Beispiel die neue Totmannzeit `rc_failsafe_decl_sec` (Vertrag 1.10): Das Energiemanagement sperrte die Fernsteuerung (Befund Paul, Solis, 20.11.2026, EMS 0.111.0). Jetzt läuft der erste langsame Zyklus nach etwa 8 Sekunden, danach gilt wieder das eingestellte Intervall (auch wenn der erste Lauf scheitert). Neuer Prüfstand `.tools/test-slow-first.php`.

## 0.96.1 (2026-11-20)

- **Kostal-HTTP: Anmeldefehler nennen jetzt Status und Geräte-Meldung.** „Kostal auth/start failed“ sagte nicht, warum das Gerät die Anmeldung ablehnt (Rückmeldung Dirk Allard, 20.11.2026, nach 0.96.0). Die Meldungen von `auth/start`, `auth/finish` und `create_session` hängen jetzt „(HTTP <Status>: <kurze Meldung des Geräts>)“ an; die Meldung wird auf druckbare Zeichen und 80 Zeichen begrenzt. Das Verhalten ist sonst unverändert (Sitzung nach 4xx verwerfen und neu anmelden bleibt aus 0.96.0).

## 0.96.0 (2026-11-20)

- **Fremdanbindung: Vertrag `IHUB_GetFunctions` 1.10 (EMS-Rundschreiben 20.11.2026, Dietmar: „Wir machen die Fremdanbindung komplett für alle Elemente“).** Neu und rein additiv: `contractType` = `'inverter'`, `failsafeSec` (Sekunden, 0 = kein Totmann bekannt) und `failsafeMode` = `'deadman'`, ebenso in `remoteControl`. Der Wert kommt aus dem Adapter (neue Variable `rc_failsafe_decl_sec`, im langsamen Zyklus gesetzt, das, was der Adapter für den ersten angebotenen Modus ins Gerät schreibt): Solis, FoxESS, Deye, SolaX, Fronius, Huawei (Zwangsladen), Sungrow, Victron und SMA mit Totmann; **Kostal meldet 0** (Zeitgeber nur in der Weboberfläche, über Modbus weder les- noch setzbar), das EMS gibt ohne bekannten Totmann nichts frei. Kein Feld entfernt oder umgedeutet.
- **Öffentliche Anleitung:** `EIGENES_WECHSELRICHTER_MODUL.md` und `.en.md` in der Repo-Wurzel (Pflichtfelder, Vorzeichen, Totmann, Reihenfolge der Steuerpunkte).
- **Kostal-HTTP: Sitzung nach HTTP 400 verworfen (Rückmeldung Dirk Allard, 20.11.2026).** Dauerhaft „Kostal HTTP 400 for processdata“ mit Status „Fehler“, bis „Änderungen übernehmen“: Eine gespeicherte Sitzung wurde nur bei 401/403 verworfen, jeder andere 4xx-Fehler ließ sie im Attribut und jeder Takt benutzte sie erneut. Jetzt verwirft jeder 4xx-Fehler die Sitzung und der Client meldet sich neu an; 5xx bleibt ein Fehler ohne Neuanmeldung. Zwei neue Prüfungen (400 und 503), die Probe mit dem alten Code schlägt an.
- Referenzen `.tools/ref/treiber.json` und `fronius.json` nur erweitert (die neue Variable), keine Zeile entfernt.

## 0.95.0 (2026-11-20)

- **Fronius: Fernsteuerung des Speichers über die gemeinsame Schicht (ungetestet).** Neuer Adapter `IHUB_RemoteFronius` für GEN24 und Tauro mit Speicher, SunSpec „Basic Storage Control“ (Model 124, Länge 24), Quelle Fronius-Dokument 42,0410,2649 (28.09.2026) und die Projekte evcc, nilseckert/gen24_battery_control (Symo GEN24 10.0, Firmware 1.41.11-1) und knackerbrot/fronius-modbus-control (Firmware 1.39.5-1). Modi 0 (aus = Automatik), 1 (halten) und 2 (Akku ±W, einheitliches Vorzeichen: + Laden); kein Modus 3 (Model 124 kennt keinen Netzsollwert). Die Gruppe „Fernsteuerung“ startet aus, `rc_tested` = false.
- **So wird geschrieben:** Die Modellfolge wird ab 40002 durchlaufen und Model 124 gesucht (die Adressen ändern sich je Firmware). WChaMax (Bezugswert), alle Skalierungsfaktoren und die aktuellen Werte werden gelesen. Die Grenzen sind Prozent von WChaMax: Halten = Laden- und Entladegrenze 0 %, Laden mit C = InWRte +C und OutWRte −C, Entladen mit D = InWRte −D und OutWRte +D, jeweils mit StorCtl_Mod = 3 (Doku-Beispiele 3, 5 und 6); die Fenster, die das Fronius-Dokument bei den Beispielen 5 bis 7 ausdruckt, haben das falsche Vorzeichen, die Einstellungen sind widerspruchsfrei. **Beide Grenzen gehen immer in einem Block** (nie getrennt), zuletzt StorCtl_Mod, nur bei Abweichung. Modus 0 stellt beide Grenzen auf 100 % und StorCtl_Mod auf 0.
- **Totmann beim Gerät, aber ab Werk aus:** Die Rückfallzeit InOutWRte_RvrtTms (0 bis 28800 s, Vorgabe des Adapters 120 s) ist ab Werk 0 = kein Rückfall. Der Adapter schreibt sie nur bei Abweichung und liest sie zurück; der Grenzenblock geht in jedem Zyklus (Fronius: jede Modbus-Nachricht startet den Zeitgeber neu). Zwei unabhängige Projekte haben den Rückfall in den Automatikbetrieb am Gerät beobachtet. **Offen:** ob schon ein lesender Zugriff den Zeitgeber neu startet (dann deckt der Totmann nur den Ausfall der ganzen Instanz, nicht den des Energiemanagements).
- **Bewusst nicht geschrieben:** ChaGriSet (ein evcc-Beitragender berichtet, dass es die Laderegeln der Weboberfläche außer Kraft setzte) und MinRsvPct.
- **Grenzen, offen benannt:** Der Wechselrichter behält seine eigene Eigenverbrauchsregelung (nicht abschaltbar) und darf von den Empfehlungen abweichen; Solar.web zeigt dann „Erzwungene Nachladung“ oder „Energiesparmodus“. Ein Projekt meldet, dass StorCtl_Mod 3 auf der Firmware 1.41.11-1 eine negative Entladegrenze mit Exception 3 ablehnt: dann gehen nur Halten und Aus. Ein evcc-Beitragender berichtet, Fronius habe die zeitliche Abfolge der Rückfallzeit-Befehle als Ursache eines Spannungsfehlers genannt, evcc hat sie deshalb entfernt; andere Projekte nutzen sie weiter. Die Weboberfläche muss „Wechselrichter-Steuerung über Modbus“ eingeschaltet haben, sonst endet jeder Schreibzugriff mit einer Exception.
- Referenz `.tools/ref/fronius.json` bewusst nur erweitert (neue `rc_*`-Variablen im langsamen Zyklus, keine Zeile entfernt oder geändert).
- **Kostal: Fernsteuerung des Speichers über die gemeinsame Schicht (ungetestet).** Neuer Adapter `IHUB_RemoteKostal` für PLENTICORE (Modbus TCP Port 1502, Unit-ID 71) mit „externem Batteriemanagement über Modbus“, Quelle KOSTAL MODBUS/SunSpec Interface Description Rev. 2.7 (20.11.2025), Kapitel 3.4, und die Projekte evcc, OpenEMS, mbuhansen/kostal_plenticore_battery_control sowie TCzerny/ha-modbus-manager (Issue 145, PLENTICORE G3 M, Firmware 3.07.03.27599, am Gerät gemessen). Modi 0 (aus), 1 (halten = 0 W) und 2 (Akku ±W über den DC-Sollwert 1034, einheitliches Vorzeichen: + Laden, auf die Akkugrenzen 1076/1078 begrenzt, Float-Wortreihenfolge nach der Instanz-Einstellung). Gruppe „Fernsteuerung“ startet aus, `rc_tested` = false.
- **Freischaltung wird vor jedem Schreiben geprüft:** Ist Register 1080 nicht 2 (externes Batteriemanagement über Modbus), ignoriert der Wechselrichter jeden Schreibzugriff **still**. Der Adapter schreibt dann nichts und meldet es mit dem Hinweis, es in der Weboberfläche mit dem Installateurcode einzuschalten.
- **Totmann beim Gerät, aber nicht über Modbus einstellbar:** Das Gerät hat einen gemeinsamen Zeitgeber für die Register 1024 bis 1044 (gemessen: jeder Schreibzugriff startet ihn neu, Lesen nicht; Weboberfläche 30 s). Läuft er ab, kehrt der Wechselrichter in seine eigene Regelung zurück. Die Dauer stellt der Installateur in der Weboberfläche ein und sie ist über Modbus weder lesbar noch setzbar: `rc_failsafe_eff_sec` bleibt deshalb 0 (unbekannt), das EMS muss in jedem Zyklus schreiben (mindestens alle halbe Dauer; gemessen waren 15 bis 25 s bei 30 s). Modus 0 hört nur auf zu schreiben.
- **Bewusst nicht benutzt:** Register 1280 bis 1288 („Battery limitation“, G3 ab Software 03.05, mit Rückfallgrenzen und Zeit 30 bis 10800 s): sie begrenzen nur die Leistung; wäre die Rückfallgrenze 0, bliebe der Speicher nach einem Ausfall dauerhaft gesperrt, wäre sie offen, schützte sie nichts. Das Minimum-SOC 1042 (ein Wert über dem aktuellen SOC hat in einem Bericht den Akku getrennt und eine Batteriestörung ausgelöst) und die Grenzen 1038/1040 werden nicht geschrieben.
- **Grenzen, offen benannt:** `rc_active` sagt nur, dass das externe Management über Modbus eingeschaltet ist, nicht dass der Sollwert befolgt wird. Der Sollwert 1034 behält nach dem Zeitgeber seinen letzten Wert und kann den Rückfall nicht anzeigen (nur 1038/1040 lesen die wirksame Grenze). Bei Halten (0 W) kommt der Eigenverbrauch des Wechselrichters (etwa 170 bis 260 W) weiter aus dem Akku. Nur ein Modbus-Client darf steuern (Kostal Smart Energy Meter, evcc, anderes EMS). In Dänemark und in Österreich (Gradientenfall) sind die DC-Register nicht dauerhaft beschreibbar.
- **Huawei, Sungrow und Victron: Fernsteuerung des Speichers über die gemeinsame Schicht (ungetestet).** Drei neue Adapter nach tiefer Recherche (Beleg-Auswertungen in `Hersteller-Doku/Recherche-<Hersteller>-Fernsteuerung-Runde3.md`), jeweils in einer eigenen, standardmäßig ausgeschalteten Gruppe; `rc_tested` = false.
- **Huawei SUN2000 mit LUNA2000** (`IHUB_RemoteHuawei`, Zwangsladen/-entladen): Modi 0, 1 und 2, Netzladen (47087, 47242/47244) über `ctl_rc_grid_charge`. Leistung in 47247 (Laden) bzw. 47249 (Entladen), Richtung in 47100, alle 32-Bit-Register nur mit Funktion 0x10, auf das Systemmaximum 37046/37048 begrenzt. **Totmann ist die Dauer 47083 in vollen Minuten** (aufgerundet), nach Ablauf stoppt der Zwangsmodus von selbst; 47083 und 47100 gehen in jedem Zyklus, alles andere nur bei Abweichung. **Halten hat keinen Totmann** (sperrt 47075/47077 auf 0 dauerhaft; Modus 0 hebt die Sperre nur auf, wenn sie 0 ist). Vor einem Richtungswechsel wird gestoppt. Kein Modus 3 (Huawei hat keinen Netzsollwert); die Drittanbieter-Register 47321/47589 sind ohne Beleg und werden nicht benutzt.
- **Sungrow SH-RS/RT/T** (`IHUB_RemoteSungrow`): externer EMS-Modus 13050 = 3 mit Heartbeat 13080 (Totmann, Vorgabe des Geräts 20 s, setzbar 1 bis 1000 s, Rückfall in den Eigenverbrauch; ältere Dokumentfassung: „PCS will stop running“). Befehl 13051 (0xAA laden, 0xBB entladen, 0xCC stopp) und Leistung 13052 in W, auf die BDC-Nennleistung (5628) begrenzt; **Halten hat den Totmann auch** (0xCC im externen Modus). 13050 wird nur bei Abweichung geschrieben (vermutlich dauerhaft gespeichert), im Zyklus nur 13051/13052 und 13080. **Adressversatz:** Das Sungrow-Dokument verlangt „Nummer minus eins“, der bestehende Treiber liest die Dokumentnummern direkt; der Adapter stellt den Versatz am Gerätetypcode bei 5000 oder 4999 fest. Der Zwangsbetrieb (13050 = 2) hat keinen Totmann und wird nicht benutzt; 33047/33048, SOC-Grenzen und Einspeisegrenze werden nie geschrieben.
- **GoodWe: bewusst kein Adapter** (Entscheidung Dietmar 20.11.2026): GoodWe wird weiter über den gemessenen alten Weg gesteuert (`ctl_ems_*`, `svc_*`); ein zweiter Pfad über `ctl_rc_*` brächte keine neue Funktion und mit 47505 := 1 (Totmann scharf) ein anderes Verhalten als der alte Weg (47505 := 0, hält ohne Totmann). Die Recherche liegt in `Hersteller-Doku/Recherche-GoodWe-Fernsteuerung-Runde3.md` (u. a. neue Doku V1.2 mit Flash-Spalte: 47511/47512 kein Flash, 47505 Flash; 47117/47118 „API Timeout“ in Minuten passen nicht zu den gemessenen 30 bis 120 s).
- **Victron GX** (`IHUB_RemoteVictron`): Modus 3 und 0 über den Netzsollwert-Override 2716/2717, Modus 1 (Halten) und 2 (Akku ±W) als Näherung über einen Regelkreis auf 2716 (ungetestet) (Unit 100, flüchtig, ab Venus OS 3.50). **Totmann ist ein absichtlicher Zeitgeber von hub4control** (Victron: „has its own timeout built in“, „5 minute timeout is intentional“; nach einem Neustart sind alle Overrides weg); gemessen etwa 180 bis 300 s, die Dauer ist undokumentiert, `rc_failsafe_eff_sec` meldet 180 s; danach regelt Victron selbst (Netzsollwert 2700), kein Passthru. Das EMS muss alle 5 bis 10 s schreiben. **Ein Schreiben von 0 gibt den Override NICHT frei** (Quellcode `dbus_modbustcp`: Modbus kennt kein „null“, 0 ist ein echter Override von 0 W Netzbezug und „kein Override“ liest ebenfalls 0): 0 W wird als 0 gesendet, und Modus 0 spiegelt den Netzsollwert 2700 einmal (damit das System sofort wie ohne EMS regelt) und schweigt dann. Kein Schreiben bei aktivem Dynamic ESS (5400) oder ESS-Modus 3 (2902). Auf einem neu eingerichteten GX ist Modbus TCP standardmäßig nur lesend. **Halten und Akku ±W** gibt es bei Victron per Modbus nicht als Register (die Overrides ForceCharge, MaxChargePower, MaxDischargePower und FeedInExcess, mit denen Victrons eigenes Dynamic ESS das macht, haben **kein Modbus-Register**, nur D-Bus und MQTT). Der Adapter bildet sie deshalb über einen Regelkreis ab: Zielleistung des Akkus T (+ = Laden, Halten = 0), Vorsteuerung N_vor = T + Last − PV (AC-PV 808 bis 816, DC-PV 850, Verbrauch 817 bis 819), Rückführung über Netz 820 bis 822 und Akkuleistung 842, begrenzt auf N_vor ± 800 W (Anti-Windup: folgt der Akku nicht, etwa bei Mindest-SOC, BMS-Grenze oder Sustain, schaukelt der Sollwert nicht auf). Verluste und das Einschwingen (30 bis 60 s) sind nicht modelliert, ein MQTT-Zugang wäre der belegte Weg. **Nicht gebaut** und im Adapter-Kopf begründet: ESS-Modus 3 mit VE.Bus-Register 37/38/39 (Totmann 60 s laut Wiki, in einem Bericht von 2026 etwa 10 s, fällt in Passthru, braucht die VE.Bus-Unit-ID und das Umstellen des ESS-Modus im Flash) und die Multi-RS-Wege. Recherche: `Hersteller-Doku/Recherche-Victron-Fernsteuerung-Runde3.md` und `-Runde4.md`.
- **Gemeinsame Änderungen:** Gruppe `GroupRemote` für Hersteller, die schon eine eigene Gruppe „Steuerung“ haben (Sungrow) oder keine (Victron); `controllable` im Vertrag ist auch bei vorhandener `GroupRemote` wahr, das Feld „Steuerhoheit“ erscheint dort bei der Fernsteuerungsgruppe, wenn es keine `GroupControl` gibt. Referenz `.tools/ref/treiber.json` bewusst nur erweitert (neue `rc_*`-Variablen und zusätzliche Lesezugriffe im langsamen Zyklus, kein Wert geändert). Prüfstand `.tools/test-remote-control.php` jetzt 371 Prüfungen, Mutationsproben 143.

## 0.94.0 (2026-11-19)

- **Enthält den SolaX-Adapter aus 0.93.0** (ungetestet, Gruppe „Fernsteuerung“ startet aus; Totmann im Gerät nur teilweise belegt, siehe CLAUDE.md).
- **SMA: Fernsteuerung des Speichers über die gemeinsame Schicht (ungetestet), drei Geräteklassen.** Neuer Adapter `IHUB_RemoteSma`, gewählt über die neue Eigenschaft `SmaControlType` (nur bei SMA sichtbar): **0 Sunny Tripower Smart Energy / Sunny Boy Storage (STP SE, SBS)** mit Sollwert 40149 (S32, W) und 40151 (802 aktiv / 803 inaktiv); **1 Sunny Island** (Parallelbetrieb, SI-Modbus-BA-en-12) und **2 Sunny Tripower Storage X / Sunny Island X** (TI-en-11) mit dem Fenster Höchst-/Mindestleistung in Prozent der Nennleistung (44039/44041 bzw. 44449/44451, S32 mit zwei Nachkommastellen, beide Grenzen gleich gesetzt, Nennleistung aus Register 33019). Modi 0 (aus), 1 (halten) und 2 (Akku ±W, einheitliches Vorzeichen: + Laden); kein Modus 3 (SMA regelt dort den Akku, nicht den Netzanschlusspunkt). Gruppe „Fernsteuerung“ startet aus, `rc_tested` = false.
- **Totmann beim Gerät, aber ab Werk aus:** Timeout 41195 (5 bis 1800 s, Vorgabe 60 s) und Ausfallverhalten 41193. SMA liefert 41193 mit 2506 „Werte halten“ aus, dann gäbe es keinen Totmann; der Adapter stellt es auf 2507 „Rückfallwerte“ und liest es zurück. Die Rückfallwerte der STPS X (FlbWMaxNom/FlbWMinNom = 0) haben in der Doku keine Registeradresse und bleiben Sache des Installateurs.
- **Flash-Schutz:** SMA warnt, dass zyklisches Ändern der RW-Parameter den Speicher zerstört. Neu in der Basis: optionale Schnittstelle `IHUB_RemotePreparing` (`prepare()`), die Basis ruft sie nach der Fähigkeitsprüfung auf. Der SMA-Adapter liest damit 40210, 41193, 41195, 44029 (Sunny Island auch 40075) und schreibt nur, was abweicht; im laufenden Betrieb gehen nur die flüchtigen Sollwerte ans Gerät.
- **Grenzen, offen benannt:** Die Sollwerte sind write-only und lesen sich als NaN zurück, geprüft wird deshalb nur die Konfiguration, nicht der Sollwert. Beim Sunny Island verlangt 40210 = 1079 den Grid-Guard-Code: der Adapter schreibt es nie, prüft es nur und lehnt sonst mit Hinweis ab. Ohne lesbare Nennleistung (33019) sind bei Sunny Island und STPS X nur Halten und Aus möglich. Für die STP SE belegen nur OpenEMS und Forenberichte, dass 40149/40151 den Akku steuert (Vorzeichen: negativ = laden); dort berichten Nutzer außerdem von einem auf 30 Minuten zurückgesetzten Timeout, einem kurzen Ladepeak am Ende der Vorgabe und überschreibenden Sunny-Home-Manager-Einstellungen. Das Verhalten des Akkus nach dem Timeout ist für die STP SE nicht dokumentiert.
- **Unit-ID:** Die Steuerregister liegen auf der Geräte-Unit-ID (SMA-Werksvorgabe 3), nicht auf der SunSpec-Kennung (+123); der Treiber sondiert sie über Register 40210 und stellt die Einstellung danach zurück. Neu im Hauptmodul: `GetPropInt()`.
- Prüfstand `.tools/test-remote-control.php` jetzt 185 Prüfungen (derselbe Vertragstest für alle drei SMA-Klassen plus SMA-Fälle), Mutationsproben 70.

## 0.93.0 (2026-11-19, nur als Teil von 0.94.0 ausgeliefert)

- **SolaX: Fernsteuerung über die gemeinsame Schicht (ungetestet).** Neuer Adapter `IHUB_RemoteSolax` für SolaX Hybrid Gen4 und neuer (VPP-Modus 8, „PV&BAT Individual Setting“, Register 0x00A0-0x00A7, Rücklesen 0x01A0). Modi 0 (aus), 1 (halten = Akkuleistung 0 W, PV unbegrenzt) und 2 (Akku ±W, einheitliches Vorzeichen: + Laden). Kein Modus 3 (die Schnittstelle kennt keine Regelung am Netzanschlusspunkt), kein Netzladen, kein SOC-Fenster. Ein FC16-Block, 32-Bit-Werte mit niederwertigem Wort zuerst. Die Gruppe „Steuerung“ startet bei SolaX ausgeschaltet.
- **Widerspruch Dokument gegen Community-Code, offen benannt:** Die offizielle Doku (V001.02, an der PDF-Seite gelesen) hat in Modus 8 kein Register für die Dauer, 0xA6 ist dort WaitTimeout und 0xA7 NextMotion; nach der Doku hätte der Modus keinen Totmann. Die HA-Integration schreibt 0xA6 = Dauer, 0xA7 = Timeout. Auf Dietmars Entscheidung (19.11.2026) nach dem Community-Code gebaut: 0xA6 = Dauer in s (= Totmann, 10 bis 60000 s, Vorgabe 60 s), 0xA7 = 0xA0. Dieser Wert ist in beiden Lesarten gültig (Timeout 160 s bzw. NextMotion „Arbeitsmodus des Nutzers“). Das Rücklesen kann die Lesarten nicht unterscheiden. `rc_failsafe_eff_sec` meldet Dauer + 160 s. Ob das Gerät nach der Dauer wirklich aussteigt, zeigt nur ein Test am Gerät.
- Referenz Solax: `.tools/ref/treiber.json` bewusst nur erweitert (neue `rc_*`-Variablen und ein zusätzlicher Lesezugriff auf 0x01A0 im langsamen Zyklus, nur Zeilen hinzugefügt). Prüfstand `.tools/test-remote-control.php` jetzt 110 Prüfungen, Mutationsproben 49.

## 0.92.0 (2026-11-19)

- **Gemeinsame Fernsteuerung für Hybrid-Wechselrichter, eine Schicht für alle Hersteller.** Neu: `IHUB_RemoteControl` (Basis) und `IHUB_RemoteAdapter` (Schnittstelle). Die Basis übernimmt Fähigkeitsprüfung, Merken der Vorgaben, Schreiben in der Reihenfolge des Adapters mit Abständen, Rücklesen, einen zweiten Gesamtversuch und die Warnung mit Grund (zählt in `ctl_write_fail_*`). Ein Hersteller liefert nur noch einen Adapter mit Registern, Skalierung, Vorzeichen und dem Setzen des Totmanns. Adapter: **Solis** (`IHUB_RemoteSolis`, der bisherige Dispatch von 0.91.0, Verhalten unverändert: alle 68 Prüfungen des Dispatch-Prüfstands laufen unverändert durch die neue Schicht), **FoxESS** (`IHUB_RemoteFoxEss`, H3-Pro und H3-Smart, Register 46001 ff., **ungetestet**) und **Deye** (`IHUB_RemoteDeye`, dreiphasig, Register 1100 ff., **ungetestet**).
- **Einheitliche Variablen in der Steuerungsgruppe** (Idents für alle Hersteller gleich): `ctl_rc_mode` (0 aus, 1 halten, 2 Akku ±W, 3 Netzanschlusspunkt ±W; **Schreiben sendet alles**, alle anderen werden nur gemerkt), `ctl_rc_w`, `ctl_rc_grid_charge`, `ctl_rc_soc_min`/`ctl_rc_soc_max`, `ctl_rc_failsafe_sec`; nur lesend: `rc_available`, `rc_version`, `rc_status` (Rohstatus), `rc_active`, `rc_vendor` (Hersteller und Dokument), `rc_tested` (am Gerät bestätigt ja/nein), `rc_modes`, `rc_failsafe_eff_sec`, `rc_rated_w`. **Einheitliches Vorzeichen:** Modus 2 + Akku laden / − Akku entladen, Modus 3 + Einspeisung / − Bezug; die Adapter rechnen um (Modus 2 ist gegenläufig zu `bat_power`, wo + Entladen ist). Ein Hersteller bietet nur an, was er kann (`rc_modes`); Netzladen und SOC-Fenster werden bei Geräten ohne diese Fähigkeit **abgelehnt statt still ignoriert**.
- **Vertrag `IHUB_GetFunctions` 1.8 → 1.9 (additiv):** neues Feld `remoteControl` mit den Variablen-IDs (`availableID`, `versionID`, `statusID`, `activeID`, `vendorID`, `testedID`, `modesID`, `modeID`, `powerID`, `gridChargeID`, `socMinID`, `socMaxID`, `failsafeSecID`, `failsafeEffID`, `ratedWID`), leer ohne Fernsteuerung. Das Feld `dispatch` (1.8) und die Variablen `ctl_dispatch_*` bei Solis bleiben unverändert erhalten.
- **FoxESS (ungetestet):** nur nach dem Herstellerdokument V1.05.03.00. Modi 0, 2 und 3 (Ziel Akku/Netz laut Bitdefinition, am Gerät nicht belegt). Bewusst **kein Modus „halten“**: Fernleistung 0 W drosselt bei H3-Pro/H3-Smart die PV. Kein Netzladen und kein SOC-Fenster (Max-SOC wird beim Fernladen nicht beachtet). Fernsteuerung wird nur ausgeschaltet, wenn wir sie selbst eingeschaltet haben (die Strategien der FoxESS-App nutzen dasselbe Register). Die Gruppe „Steuerung“ startet bei FoxESS **ausgeschaltet** (neue Gruppen-Eigenschaft `default`).
- **Deye (ungetestet):** nur nach dem Herstellerdokument V105.4. Modi 0, 1 und 2. Der Watchdog (Register 1101) ist ab Werk aus (0xFFFF) und wird immer gesetzt und zurückgelesen; die Sollwerte stehen in 0,1 % der Nennleistung, die aus Register 20/21 gelesen wird (ohne Nennleistung wird Modus 2 nicht geschrieben). Das Vorzeichen von Register 1109 steht nicht im Dokument und ist aus einer einzigen Quelle übernommen (negativ = Laden). Kein Modus 3: das Dokument nennt das Register des Netzsollwerts nicht. Nur FC16.
- **Referenz Deye:** `.tools/ref/treiber.json` wurde bewusst erweitert (nur Zeilen hinzugefügt: die neuen `rc_*`-Variablen und der zusätzliche Lesezugriff auf 1100 im langsamen Zyklus), kein bestehender Wert hat sich geändert.
- Prüfstände neu: `.tools/test-remote-control.php` (84 Prüfungen, derselbe Vertragstest für alle drei Adapter gegen ein nachgebildetes Gerät je Hersteller) und `.tools/mutate-remote-control.php` (39 Mutationsproben); `.tools/mutate-solis-dispatch.php` auf die neuen Stellen umgestellt (26 Mutationsproben).
- Release nur auf Beta; Stable erst nach Live-Tests je Adapter (FoxESS und Deye: kein Testgerät vorhanden).

## 0.91.0 (2026-11-19)

- **Solis: Fernsteuerung („Remote Dispatch“, Solis Smart Control V1.0) für das EMS.** Neue Steuerpunkte in der Gruppe „Steuerung“: `ctl_dispatch_mode` (0 aus, 1 Standby, 2 Batterie, 3 Netzanschlusspunkt, 4 AC-Netzanschluss), `ctl_dispatch_w` (Leistung in W, Modus 2: + Laden / − Entladen, Modus 3 und 4: − Bezug / + Einspeisung), `ctl_dispatch_grid_charge` (0 unverändert, 1 erlaubt, 2 nicht erlaubt), `ctl_dispatch_pv_shutdown` (0 unverändert, 1 PV an, 2 PV abgeschaltet), `ctl_dispatch_soc_min`/`ctl_dispatch_soc_max` (Bereich in %, Obergrenze 0 gilt als 100), `ctl_dispatch_failsafe_min` (Totmann in Minuten, 0 gilt als 5), `ctl_dispatch_import_limit_w`/`ctl_dispatch_export_limit_w` (Grenzen in W, 0 = keine). Dazu drei nur lesende Variablen: `dispatch_available` (Gerät meldet 0xAA55 in Register 34502), `dispatch_version` (34503) und `dispatch_status` (34504: 0 läuft nicht, 1 Standby, 2 Echtzeit, 3 Zeitplan).
- **So wird geschrieben:** Alle Vorgaben außer dem Modus werden nur gemerkt. Erst das Schreiben von `ctl_dispatch_mode` sendet alles in zwei Befehlsblöcken ans Gerät, zuerst System (44100-44104), nach mindestens 700 ms Echtzeit (44105-44110), liest zurück (44100-44110 und 34504) und wiederholt bei Abweichung einmal den ganzen Ablauf. Mit Modus 0 wird nur der Hauptschalter 44100 auf 0 gestellt. Ohne Antwort auf 34502 oder ohne 0xAA55 wird nichts geschrieben (Warnung), die bisherigen Wege (Zwangsmodus, Speicherbetrieb) bleiben unverändert für Geräte ohne Dispatch.
- **Totmann beim Gerät, nichts Dauerhaftes:** Die Register werden im Gerät nicht gespeichert. Ohne neuen Befehl verlässt das Gerät den Dispatch nach der Totmannzeit (Register 44101, Vorgabe 5 min) und kehrt zu seiner eigenen Logik zurück (bei Pauls Solis am 19.11.2026 gemessen). Der InverterHub hält selbst nichts: wer den Dispatch halten will, schreibt `ctl_dispatch_mode` vor Ablauf der Zeit neu (das EMS in jedem 30-s-Zyklus). Es wird nie 0xFFFF in ein Register geschrieben (der Systemblock mit 0xFFFF wurde am Gerät nicht übernommen).
- **Vertrag `IHUB_GetFunctions` 1.7 → 1.8 (additiv):** neues Feld `dispatch` mit den Variablen-IDs `availableID`, `versionID`, `statusID`, `modeID`, `powerID`, `gridChargeID`, `pvShutdownID`, `socMinID`, `socMaxID`, `failsafeMinID`, `importLimitID`, `exportLimitID` (0 = Variable fehlt); leeres Feld bei Treibern ohne Dispatch. Ob das Gerät Dispatch kann, steht in der Variable `dispatch_available`.
- **Aufbau:** Die Logik liegt in einer eigenen Klasse `IHUB_SolisDispatch` (`libs/IHUB_SolisDispatch.php`), der Solis-Treiber reicht nur durch; die Modbus-Zugriffe laufen über die gemeinsame Bibliothek NRGModbus (0.90.0). Prüfstand `.tools/test-solis-dispatch.php` (67 Prüfungen, nachgebildetes Gerät) und `.tools/mutate-solis-dispatch.php` (27 Mutationsproben).
- **Noch nicht am Gerät belegt:** Das Halten einer Vorgabe unter voller Last (bei Pauls Test war Haus ≈ PV) und Echtzeit-Modus 3 und 4. Release deshalb nur auf Beta; Stable erst nach den Live-Tests je Modus.

## 0.90.1 (2026-11-18)

- **Gerätesuche: Typangaben an der öffentlichen Funktion `IHUBD_StartMigration`.** Symcon meldet beim Laden der Bibliothek, dass die Parameter `resultIndex` und `legacyInstanceID` keinen Datentyp haben (Befund von EMS im Systemprotokoll nach dem Update auf 0.90.0, die Funktion ist seit 0.77.0 so). Beide sind jetzt `int`, der Aufruf der Schaltfläche übergibt schon Zahlen. Keine Änderung am Verhalten.
- Neuer Prüfer `.tools/check-public-types.php` (alle öffentlichen Funktionen aller Modulklassen; Fehlprobe erkannt).

## 0.90.0 (2026-11-18)

- **Interner Umbau: die beiden Modbus-Clients sitzen jetzt auf der gemeinsamen Bibliothek NRGModbus.** `IHUB_ModbusTcpClient` und `IHUB_ModbusGatewayClient` sind dünne Anpassungsklassen, die Übertragung, Batch, Prüfung der Transaktions-ID und Dekodierung kommen aus `libs/NRGModbus/` (unveränderte Kopie, Namensraum `IHUB\NRGModbus`). Die Treiber bleiben unverändert und sehen dieselben Methoden und Felder wie vorher.
- **Verhalten bleibt gleich:** Geschrieben wird weiter auf einer eigenen Verbindung (zwei Verbindungsversuche mit 1,5 s Pause), die Antwort wird dabei wie bisher ohne Prüfung der Transaktions-ID angenommen, ein laufender Batch bleibt unberührt. Lesen liefert bei jedem Fehler `null`, `lastError` bleibt der Klartext des letzten Schreibzugriffs, Gateway-Antworten werden nicht gekürzt. Alle Referenzläufe (`.tools/ref/*.json`) bleiben unverändert.
- **Eine Abweichung, bewusst:** Kommt die Antwort auf einen Schreibzugriff in mehreren Stücken an, galt sie bisher als „keine Antwort“ (der alte Client las sie mit einem einzigen Lesevorgang). Der neue Client liest sie exakt nach Frame-Länge und wertet sie richtig aus. Bei Geräten, die vollständig antworten, ändert sich nichts.
- Prüfstände neu: `.tools/test-modbus-adapter.php` (36 Prüfungen), `.tools/mutate-modbus-adapter.php` (21 Mutationsproben), `.tools/test-modbus-vergleich.php` (Gegenlauf alter gegen neuer Client über neun Servermodi und sieben Gateway-Antworten), `.tools/check-modbus-lib.php` (Kopie gleich der Quelle).
- Release nur auf Beta, mindestens 5 Tage keine Stable (der Schreibweg ist betroffen); Live-Prüfung je 24 h an Dietmars GoodWe (#52838) und an Pauls Solis (#11535).

## 0.89.1 (2026-11-18)

- **Gerätesuche: Geschwister-Abfrage nicht mehr in `ApplyChanges`, sondern erst beim Öffnen des Formulars.** Hinweis des Store-Gutachters zu 0.88.0: Gibt es mehrere Instanzen der Gerätesuche, werden sie bei einem Update oder beim Neustart von Symcon nacheinander initialisiert. Fragte die zuerst initialisierte Instanz in `AdoptDismissFromSibling` die noch nicht initialisierte ab, scheiterte das mit einer Warnung, die der vorhandene `try/catch` nicht fängt, und die zuerst initialisierte Instanz blieb im falschen Zustand. Jetzt läuft der Abgleich des gemeinsamen Ausblendens (Einleitung, Review-Hinweis, „Was ist neu“) erst, wenn jemand das Formular öffnet; dann ist das System vollständig initialisiert. Das Hauptmodul macht es seit 0.77 genauso.
- Wirkung für dich: Ausgeblendete Hinweise der Gerätesuche werden jetzt beim Öffnen des Formulars von einer Geschwisterinstanz übernommen und nicht schon beim Übernehmen. Sonst keine Änderung.
- Prüfstand `.tools/test-zweisprachig.php` um zwei Prüfungen für die Gerätesuche erweitert (Mutationsprobe erkannt).

## 0.89.0 (2026-11-18)

- **Neues Vertragsfeld `phaseCurrentIDs` in `IHUB_GetFunctions` (Vertrag 1.6 → 1.7, additiv).** Liste mit genau drei Variablen-IDs `[L1, L2, L3]` (Strom in A) am Netzanschlusspunkt, gemessen vom **Zähler**, nicht am Wechselrichter-Ausgang. Anlass ist der Phasenwächter im EMS (0.107.0) nach dem Ausfall vom 15.11.2026 (L1 mit 57,7 A an einem 50-A-Lasttrennschalter). Quellen: Solis (Register 33252/33254/33256, ÷100) und GoodWe (Register 36055-36057, ÷10) über die schon vorhandenen Variablen `mt_l1_curr` bis `mt_l3_curr`, Fronius über `meter_l1_curr` bis `meter_l3_curr` (SunSpec-Zähler). Die AC-Ströme des Wechselrichters (`grid_l1_curr` bei Solis 33076, Kostal, Deye, Solax) zählen bewusst nicht. Fehlt eine der drei Phasen oder die Zählergruppe, bleibt das Feld leer.
- **Voraussetzung:** Die Zählerströme liegen in der optionalen Gruppe „Smart Meter (Spannung, Strom je Phase)“ (Solis), „Smart Meter (Leistung, Spannung, Strom je Phase)“ (GoodWe) bzw. „Smart Meter je Phase (Spannung/Strom/Leistung)“ (Fronius). Ohne diese Gruppe bleibt das Feld leer, das EMS nutzt dann seine manuelle Zuordnung. Die Werte werden in jedem schnellen Lesezyklus gesetzt, auch unverändert.
- Keine neuen Variablen, keine Änderung an Lesen und Schreiben. Prüfstand `.tools/test-phase-currents.php` (13 Prüfungen, drei Mutationsproben).

## 0.88.0 (2026-11-18)

- **Interner Umbau ohne Verhaltensänderung: die Treiber liegen jetzt je Klasse in einer eigenen Datei.** `InverterHub/module.php` hatte 9.809 Zeilen mit allen 17 Treibern, den Modbus-Clients und den Hilfsklassen; jetzt enthält sie nur noch die Modulklasse (rund 2.800 Zeilen). Die übrigen 23 Klassen und die Schnittstelle liegen unverändert (wörtlich verschoben) in `libs/<Klassenname>.php` und werden von `module.php` per `require_once` geladen. Grund: Die Datei war kaum noch zu überblicken, ein Textersatz konnte die falsche, wortgleiche Stelle treffen (so kam der Fehler in den Builds 145/146 zustande), und die Prüfstände mussten Klassen per regulärem Ausdruck herausschneiden.
- **Nachweis:** Setzt man die 23 Dateien an der Stelle der `require_once`-Zeilen wieder ein, ergibt sich byte-gleich der frühere Text (SHA-256 `decf78ac…` der Fassung 0.87.1), bis auf den neu formulierten Kopfkommentar von `module.php` (fünf statt zwei Zeilen). Zeilenvergleich in beide Richtungen: keine Zeile neu, keine verloren. Alle 32 Prüfstände einschließlich der Referenzläufe liefern byte-gleiche Ausgabe wie vor dem Umbau (nur die beiden Prüfer melden mehr Dateien). Migrationsvergleich ohne Bruch, geprüft am wieder zusammengesetzten Text (das Werkzeug liest bisher nur `module.php` und hielte die ausgelagerten Profile und Idents sonst für entfallen). Mutationsproben in den ausgelagerten Dateien werden erkannt.
- Für Nutzer ändert sich nichts: keine neuen Variablen, keine geänderten Idents, Eigenschaften oder Verträge, keine Änderung an Lesen und Schreiben.
- Wer die Dateien von Hand ins Modulverzeichnis kopiert, braucht jetzt auch den Ordner `libs/` neben `InverterHub/` (über den Module Store oder Git kommt er automatisch mit).

## 0.87.1 (2026-11-18)

- **Fronius: Isolationswiderstand wird nicht mehr in jedem schnellen Zyklus gelesen.** Ursache: Im schnellen Zyklus entscheidet der Betriebszustand des Wechselrichters, ob der Isolationswiderstand (SunSpec-Modell 122) gelesen wird, nämlich nur wenn der Wechselrichter nicht einspeist (Status ungleich 4 und 5); im Betrieb genügt die Auffrischung im langsamen Zyklus. Die dafür verwendete Variable wurde aber nie mit dem gelesenen Status belegt und stand deshalb immer auf 0, die Bedingung war immer erfüllt. Wirkung: Bei jedem schnellen Zyklus kamen eine Modellsuche und ein Block von 44 Registern dazu, also mehr Modbus-Verkehr als vorgesehen; der Wert selbst war richtig. Jetzt wird der Status aus dem Wechselrichterblock übernommen (Float-Modell Offset 46, Int+SF-Modell Offset 36), sodass der Isolationswiderstand im Betrieb nur noch im langsamen Zyklus aktualisiert wird und im Stillstand und beim Anlauf weiterhin in jedem schnellen Zyklus.
- Nur eine Änderung am Lesepfad, keine neuen Variablen, keine Änderung am Schreiben. Alle übrigen Werte bleiben gleich (Referenzlauf: im Vergleich zu 0.87.0 ändert sich ausschließlich `riso` im schnellen Zyklus bei Status 4 und 5).
- Neu: Referenzläufe für GoodWe, SMA, Fronius und acht weitere Treiber (`.tools/test-ref-*.php`, nur Prüfwerkzeuge).

## 0.87.0 (2026-11-17)

- **GoodWe: zwei belastbare Batteriezähler aus dem BMS.** Neue Variablen `bms_e_charge_total` („Batterie geladen gesamt (BMS)“) und `bms_e_disch_total` („Batterie entladen gesamt (BMS)“) aus den Registern 37056/37057 und 37058/37059 (U32, 0,1 kWh), archiviert als Zähler, in der Gruppe Energiezähler. Grund: Die Wechselrichter-Gesamtzähler 35206/35209 sind in jeder Messung exakt das Doppelte der BMS-Zähler (Messung 07.11.2026: 8669,7 und 8429,7 kWh gegen 17339,4 und 16859,4 kWh), weshalb sich daraus kein Rundwirkungsgrad bestimmen lässt. Ungültige Werte (0xFFFFFFFF) werden nicht übernommen, der alte Stand bleibt stehen. Die bisherigen Zähler bleiben unverändert (Archiv, Verknüpfungen).
- **Vertrag `IHUB_GetFunctions` 1.5 → 1.6 (additiv):** neue Felder `batteryChargeEnergyID` und `batteryDischargeEnergyID` mit den Variablen-IDs dieser Zähler, 0 bei Treibern ohne belastbare Batteriezähler. Anlass: EMS-Wunsch zur Bestimmung des Rundwirkungsgrads.
- Prüfstand `.tools/test-goodwe-energy-sentinel.php` um die BMS-Zähler erweitert (Werte, Ungültig-Wert, keine Antwort).

## 0.86.1 (2026-11-16)

- **FoxESS (H3 Smart und verwandte Reihen): Hausleistung in W.** Neue Variable `house_load_total` („Hauslast (Leistung)“) aus den Registern 39225/39226 (I32, W), im schon gelesenen Leistungsblock. Bisher gab es nur den Hausverbrauch als Energie (kWh). Anlass: Ein Nutzer wollte den Hausverbrauch in einem virtuellen MeterHub-Zähler abziehen. Die Register stammen aus der Home-Assistant-Integration (`load_power`), am Gerät noch nicht bestätigt: Wert und Vorzeichen bitte mit „Gesamt Home“ in der Fox-App vergleichen. Die Variable ist zugleich der `houseLoadID` im Vertrag `IHUB_GetFunctions`.
- Nur additiv: eine neue Variable bei bestehenden Instanzen des Smart-Treibers; der ältere FoxESS-Treiber (Register 10000/11000) bleibt unverändert.
- Prüfstand `.tools/test-foxess-smart.php` um die Hausleistung erweitert.

## 0.86.0 (2026-11-15)

- **Schreibbefehle kommen zuverlässiger an.** Auslöser war ein Solis mit Datenlogger, der nur eine Verbindung gleichzeitig zulässt: Über einen Vormittag scheiterten 30 Schreibbefehle mit „keine Verbindung“, während das Lesen weiterlief. Befund aus dem Code: Der Lesezyklus (beim Solis vier bis fünf frisch geöffnete Verbindungen je Takt) und ein Schreibbefehl liefen gleichzeitig, jeder mit eigener Verbindung.
- **Sperre je Instanz für alle Hersteller und Verbindungsarten.** Lesezyklen (schnell und langsam) und Schreibbefehle laufen nicht mehr gleichzeitig. Die Sperre hat ein Zeitlimit: Ein Lesezyklus wartet bis zu 8 s und lässt sonst diesen Takt aus; ein Schreibbefehl wartet bis zu 20 s und wird danach trotzdem geschrieben (mit Warnung), damit ein hängender Lesezyklus nie einen Befehl verhindert. Hält ein Lauf die Sperre länger als 45 s, gilt sie als verwaist und wird ignoriert.
- **Solis liest über eine gemeinsame Verbindung** (statt vier bis fünf je Zyklus), wie GoodWe und Sungrow.
- **Wiederholung mit Pause.** Scheitert das Öffnen der Verbindung für einen Schreibbefehl, wartet das Modul 1,5 s und versucht es einmal erneut (alle Hersteller mit Modbus-TCP-Weg). Beim Solis liegt außerdem 1,5 s zwischen dem ersten und dem zweiten Versuch des geprüften Schreibens.
- **Fehlernummer in der Meldung.** „keine Verbindung (111 Connection refused)“ statt nur „keine Verbindung“; so ist erkennbar, ob die Verbindung abgelehnt wurde oder ein Zeitlimit lief. `writeMultiple` meldet jetzt ebenfalls Fehlertext.
- **Neue Variablen für nicht angekommene Befehle** (nur bei Instanzen mit Steuerpunkten, Gruppe „Diagnose“, nur lesend, nicht archiviert): `ctl_write_fail_count` (Anzahl der Schreibbefehle, die nach beiden Versuchen nicht angekommen sind), `ctl_write_fail_time` (Zeitpunkt des letzten), `ctl_write_fail_text` (Ident und Grund des letzten Fehlers), `ctl_write_ok_time` (Zeitpunkt des letzten Befehls ohne Warnung). Ein Befehl gilt als nicht ausgeführt, sobald der Treiber dabei eine Warnung meldet.
- Das Modul wiederholt weiterhin selbst nichts über den Befehl hinaus und hat keinen Totmann (Architekturentscheidung 29.08.2026): Das Neuschreiben bleibt Sache des EMS.
- Prüfstand `.tools/test-write-lock.php` (Wiederholung mit Pause gegen einen echten Server, Sperre mit Wiedereintritt, Zeitlimit und verwaister Sperre, Fehlerverfolgung); `.tools/test-solis.php` um das Batch-Lesen erweitert.

## 0.85.1 (2026-11-10)

- **Kostal HTTP: „Passwort speichern“ übernimmt die Instanz jetzt selbst.** Da das Passwort ein Attribut und keine Eigenschaft ist, blieb „Übernehmen“ im Formular ausgegraut, und man musste erst eine andere Einstellung ändern (Rückmeldung Dirk Allard, Test an einem PLENTICORE plus 7.0 G2: Installation, Anmeldung und Werte laufen, Abfrage ohne Auffälligkeiten). Der Knopf wendet die Instanz nun selbst an; an den Eigenschaften wird nichts geändert.
- Namensnennung im Changelog und README: Dirk Allard.

## 0.85.0 (2026-11-10)

- **Kostal PLENTICORE plus Generation 2 über die HTTP-Schnittstelle (nur Lesen, Vorabversion).** Neue Verbindungsart „Kostal HTTP-Schnittstelle v1“ beim Hersteller Kostal: nur IP/Hostname, Benutzer („user“) und das Anwenderpasswort, kein Modbus (der Wechselrichter lässt nur eine Modbus-Verbindung zu, die bei vielen schon die Wallbox belegt). Der Treiber bleibt derselbe, die Werte kommen über die processdata-Schnittstelle des Geräts auf dieselben Variablen wie bei Modbus. Die Batterietemperatur liefert die Schnittstelle nicht. Ein Schalter „PV3 ist der Batterieanschluss“ lässt die PV3-Werte weg.
- Beitrag von Dirk Allard (Forum), vom Ausgangsstand 0.84.0 übernommen und angepasst. Der Client schreibt nichts (Schreibzugriffe lösen eine Ausnahme aus), die Anmeldung läuft über das SCRAM-Verfahren des Geräts, das Passwort geht nie im Klartext über die Leitung.
- **Zugangsdaten nach Verbund-Konvention:** Das Passwort liegt als Attribut, nicht als Eigenschaft; Eingabe über ein eigenes maskiertes Feld und den Knopf „Passwort speichern“. Die Sitzungskennung liegt ebenfalls als Attribut und ist nicht über eine öffentliche Funktion erreichbar. Nach einer Neuinstallation des Moduls muss das Passwort wieder eingegeben werden (Attribute überstehen sie nicht).
- Texte englisch mit deutscher Übersetzung (Store-Punkt 25); bestehende Variablen werden nicht versteckt (Store-Punkt 28), eine nicht mehr aktualisierte Variable bleibt einfach stehen.
- Fehlt in einem Registerblock nur ein Punkt, bleiben die übrigen Werte des Blocks erhalten; der fehlende Wert trägt die Marke „nicht belegt“ und wird nie zu 0. Die Wh-in-kWh-Umrechnung des Kostal-Treibers lässt diese Marke unverändert.
- Korrektur: Die Sichtbarkeit der Formularfelder beim Wechsel der Verbindungsart benutzte `$gateway` vor der Zuweisung.
- Prüfstand `.tools/test-kostal-http.php` (Abbildung, Einheiten, fehlende Werte, PV3, nur Lesen, Sitzung, Anmeldung gegen eine unabhängige Python-Berechnung).
- Offen (am Gerät zu bestätigen): Vorzeichen von Batterie und Zähler gegenüber der Kostal-Oberfläche, Anlagen ohne Batterie oder Zähler, Abfragelast am Wechselrichter (pro Lauf rund zehn Anfragen).

## 0.84.0 (2026-11-08)

- **RCT Power, Stufe 2a (nur Lesen, Vorabversion).** Drei neue optionale Gruppen, standardmäßig aus: „Batterietürme“ (Turm 2 mit Spannung, Strom, Leistung und SOC, Gesamtspannung und Gesamtstrom, Gesundheitszustand je Turm, Anzahl der Türme), „Batteriezustand“ (Betriebszustand, war leer, war voll) und „Steuerungszustand“ (SOC-Strategie, Warnvariable „Externe Steuerung aktiv“ bei Strategie 2, externe Sollleistung, Netzbezug erlaubt, Mindest-SOC). Der Treiber schreibt weiterhin nichts an den Wechselrichter.
- Anlass: Ein Neustart-Test an einem Storage DC 10.0 zeigte, dass die externe Strategie (2) einen Neustart übersteht. Der Ist-Zustand der Steuerung muss sichtbar sein, bevor eine Steuerung gebaut wird.
- Adressen aus dem Master von IPSCoyote/RCT-Power (Version 2.3, Adresskommentare); Typen und Skalierung noch nicht am Gerät geprüft. Ganzzahlen werden nach Antwortlänge (1, 2 oder 4 Byte) gelesen, Anteile außerhalb 0..1 verworfen. Die Vorzeichen der berechneten Turm-Leistungen (Spannung × Strom) sind unbestätigt.
- Offen: Ob die Adressen 0x65EED11B/0x21961B58 („Bat. Spannung/Strom“) bei zwei Türmen nur Turm 1 liefern. Die neuen Gesamtwerte (0xA7FA5C5D/0xB408E40A) stehen zum Vergleich daneben.
- Prüfstand `.tools/test-rct.php` um 3b erweitert (neue Gruppen, Grenzfälle, „Steuer-Objekte nur lesen“).

## 0.83.0 (2026-11-07)

- **Store-Punkt 28: Profil nur beim Anlegen, über `RegisterVariable*`.** Das Profil (Standarddarstellung) wird beim Anlegen einer Variablen als Parameter von `RegisterVariable*` mitgegeben, nicht mehr nachträglich per `IPS_SetVariableCustomProfile`. Neue Messvariablen werden ebenfalls über `RegisterVariable*` angelegt (bisher roh über `IPS_CreateVariable`); bestehende Variablen behalten ihre ID. Ausnahme bleibt der Schalter „Energie in Wh statt kWh“: Er setzt das Profil bestehender Energie-Variablen um, weil der Nutzer das im Formular ausdrücklich wählt.
- **Store-Punkt 29: Archiv des Nutzers nie von selbst anfassen.** Die Archiv-Verdichtung läuft nicht mehr bei jedem „Übernehmen“, sondern nur noch auf den neuen Knopf „Verdichtung jetzt anwenden“ (Vorgabe jetzt Aus). Bestehende Variablen werden im Archiv nicht mehr angefasst: weder Verdichtung noch Aggregationstyp (die einmalige Korrektur vom 24.07.2026 entfällt). Bereits gesetzte Verdichtungsregeln der laufenden Installationen bleiben im Archiv bestehen; das Modul pflegt sie nur nicht mehr nach, etwa wenn sich das Abfrageintervall ändert. „Archivierung jetzt einrichten“ und das angehakte Auto-Archivieren beim Anlegen bleiben (setzen Archivierung und Aggregationstyp, keine Verdichtung mehr).
- Prüfstand `.tools/test-store-28-29.php`.

## 0.82.0 (2026-11-07)

- **Zweisprachig, Stufe 2 (Treiber).** Variablennamen, Gruppen-Beschriftungen im Formular, Status-Auswahllisten (Betriebsmodi, Netzstatus, Batteriestatus …), Fehlerdetails, Registerhinweise und Treiber-Fehlertexte sind englisch im Quelltext und werden über `locale.json` ins Deutsche übersetzt (rund 770 Texte). Idents bleiben unverändert.
- **Namen nur noch beim Anlegen.** Der Variablenname wird beim Anlegen in der Sprache der Konsole gesetzt und danach nie mehr überschrieben (bisher bei jedem „Übernehmen“). Bestehende Variablen behalten ihren Namen, selbst vergebene Namen bleiben erhalten. Auswahllisten (Profile) und Registerhinweise folgen weiter der Sprache.
- Prüfstand `.tools/test-zweisprachig.php` prüft jetzt die ganze Datei und jede Variablenbeschriftung.

## 0.81.0 (2026-11-07)

- **Zweisprachig, Stufe 1 (Formular und Meldungen).** Die Quelltexte sind jetzt englisch, das Deutsche steht in `locale.json` (je Modul: InverterHub, InverterHubDiscovery, InverterHubBridge, InverterHubMqttBridge). Formular, Statuszeilen, Brücken-Meldungen, Protokolleinträge, Warnungen der Treiber und die „Neu in diesem Modul“-Liste erscheinen in der Sprache der Konsole. Meldungen sind ganze Sätze mit Platzhaltern. Die Beschriftungen der Variablen je Treiber folgen in Stufe 2.
- **Store-Punkt 26:** Variablen werden über `UnregisterVariable()` entfernt statt über `IPS_DeleteVariable()` (Hilfsfunktion `DropVariable()`, Reste aus den früheren Unterordnern werden dafür zuerst eine Ebene hochgehängt).
- **Store-Punkt 27:** Der Abgleich des Ausblendens mit Geschwister-Instanzen läuft nicht mehr in `ApplyChanges()`, sondern beim Öffnen des Formulars.
- Prüfstand `.tools/test-zweisprachig.php` (jeder Text in `locale.json`, Platzhalter gleich, nichts Deutsches im Code, Punkt 26/27); die übrigen Prüfstände laden die Textschicht über `.tools/ihub-text.inc.php`.

## 0.80.2 (2026-11-07)

- **GoodWe: ungültige Zählerwerte (0xFFFF) landen nicht mehr im Archiv.** Liefert das Gerät für einen Energiezähler 0xFFFF (16 Bit) oder 0xFFFFFFFF (32 Bit), bedeutet das
  „ungültig“. Bei Dietmars Anlage stand dadurch am 01.11.2026 ein Tageszähler von 6553,5 kWh im Archiv. Solche Werte werden jetzt verworfen, der alte Stand bleibt stehen; eine echte 0
  (Tagesbeginn) wird weiter geschrieben. Betrifft die Zähler PV, Verkauf, Bezug, Last, Batterie Laden und Entladen (Tag und Gesamt). Prüfstand `.tools/test-goodwe-energy-sentinel.php`.
- **Hinweis (Messung an Dietmars Anlage, 31.10. bis 07.11.2026):** Die GoodWe-Gesamtzähler „Bat. Laden Gesamt“ und „Bat. Entl. Gesamt“ (Register 35206 und 35209) laufen in jedem
  Messtag exakt doppelt so schnell wie die BMS-Zähler 37056 und 37058 und etwa doppelt so schnell wie das Leistungsintegral. Sie zählen vermutlich beide Batterietürme, obwohl das Gerät
  nur eine Anlage meldet. Für Auswertungen eignet sich „Gesamt geteilt durch zwei“ oder das Integral der Batterieleistung. Das Modul rechnet die Werte nicht um.

## 0.80.1 (2026-11-07)

- **RCT Power Storage DC: Werte und Vorzeichen bestätigt.** daniel81w1 (Forum) hat an einem RCT Power Storage DC 10.0 (Firmware 2.3.5689) bestätigt, dass SOC, PV,
  Netz- und Batterieleistung samt Vorzeichen mit der RCT-App übereinstimmen (Netz + = Einspeisung, Batterie + = Entladen) und dass App und Home Assistant
  parallel zum Modul laufen. Die Hinweise „Vorzeichen ungeprüft“ in den Variablennamen, im Formular, im „Neu“-Eintrag und in der README entfallen. Weiterhin
  nur Lesen; Steuern ist nicht enthalten.

## 0.80.0 (2026-11-05)

- **SMA: DC-Leistung je PV-Eingang A und B (neue Gruppe „PV-Eingänge A und B“).** Bisher legte der SMA-Treiber nur die Summe ab, obwohl er die beiden
  Eingänge (Register 30773 und 30961) ohnehin liest. Jetzt stehen sie einzeln als `mppt1_power` und `mppt2_power` zur Verfügung, etwa für ein Diagramm
  Ost gegen West (Forum thorsten1, Sunny Tripower 10.0). Meldet das Gerät „nicht verfügbar“ (nachts oder Eingang nicht belegt), steht 0 W; antwortet es
  gar nicht, bleibt der alte Wert stehen. Die Summe `pv_total` ist unverändert. Spannung und Strom je Eingang gibt es noch nicht (Register und
  Skalierung nicht am Gerät geprüft). Prüfstand `.tools/test-sma-mppt.php`.

## 0.79.0 (2026-11-04)

- **Neu: RCT Power Storage DC (Stufe 1, nur Lesen, Vorabversion ohne Gerätetest).** RCT veröffentlicht keine Modbus-Register, sondern spricht ein
  eigenes TCP-Protokoll (Port 8899). Der Treiber liest Batterie-SOC, Batterieleistung, Netz, AC-Leistung und die beiden PV-Generatoren, optional
  Batteriespannung, -strom, -temperatur, -status, die Gesamtenergien und die Seriennummer. Protokoll (Rahmen, CRC16 mit Auffüllbyte, Maskierung von
  „+“ und „-“) und Objekt-IDs sind nach der öffentlichen Beschreibung selbst nachgebaut; es wurde kein Code aus rctclient (GPL-3.0) oder
  evcc-io/rct (LGPL-2.1) übernommen. Der Treiber enthält bewusst keinerlei Schreibbefehle und keine Steuer-OIDs. Die Abfrage läuft höchstens
  alle 30 Sekunden, damit RCT-App oder Home Assistant parallel nicht verdrängt werden. Antwortet das Gerät nicht oder mit fehlerhafter
  Prüfsumme, bleiben alte Werte stehen und die Verbindung gilt als gestört. **Die Vorzeichen von Netz (+ Einspeisung) und Batterie (+ Entladen)
  sind nicht am Gerät geprüft** (die Quellen geben sie nur indirekt her); bitte gegen die RCT-App abgleichen. `controllable` ist `false`.
  Prüfstand `.tools/test-rct.php` (simulierter RCT-Server, inkl. Maskierung, ungerader Länge, führendem Nullbyte, zerstückelten und
  fremden Antworten) mit Mutationsprobe `--mutations`.

## 0.78.0 (2026-10-30)

- **Keine Kategorien mehr unter der Instanz (Symcon-Store-Review).** Alle Variablen liegen jetzt direkt unter der Instanz; die Unterordner
  (PV / MPPT, Batterie, Netz, EMS-Steuerung usw.) entfallen, weil Kategorien unter Instanzen nicht vorgesehen sind und von der
  Visualisierung nicht unterstützt werden. Beim Übernehmen hängt das Modul bestehende Variablen einmalig herauf und löscht die leeren
  Ordner. Variablen-IDs, Archivdaten, Verknüpfungen und WebFront-Verweise bleiben erhalten (der Elternwechsel ändert die ID nicht).
  Die Reihenfolge entspricht weiter der bisherigen Gruppenreihenfolge. Der Umweg beim Verdrahten der Steuervariablen (kurz zur Instanz
  hängen, binden, zurückhängen) entfällt. Prüfstand `.tools/test-flat-idents.php`: Idents sind je Treiber über alle Gruppen eindeutig.

## 0.77.1 (2026-10-28)

- **SMA: Modell und Seriennummer fehlten bei eingetragener Geräte-Unit-ID.** Die Geräteinfo wird einmalig vor dem ersten Lesen geholt und
  suchte die SunSpec-Kette nur unter der eingetragenen Unit-ID. Bei SMA liegt sie aber auf Unit-ID + 123 (z. B. 3 → 126). Der Rückfall,
  den das Lesen der Messwerte längst hatte, gilt jetzt auch dort (Forum brdiver677, SB 5000TL-21 und 8.0-AV3-40).
- **SMA: Batterietemperatur 214748364,8 °C bei Geräten ohne Batterie.** Diese Geräte melden „nicht verfügbar" als 0x7FFFFFFF; der Wert
  wird jetzt (auch bei der Batteriespannung) verworfen.
- **Kein Fehler mehr beim Übernehmen, wenn ein gleichnamiges Profil anderen Typs existiert.** Statt „Variablentyp und Profiltyp stimmen
  nicht überein" wird das Profil nicht zugewiesen und eine Warnung ins Protokoll geschrieben.

## 0.77.0 (2026-10-27)

- **Erste stabile Fassung.** Inhaltlich gleich 0.77.0-beta.52; der Beta-Zusatz entfällt, der Zweig `main` wird angelegt.
  Der Zweig `ems-integration` entfällt, `beta` und `main` stehen gleich.

## 0.77.0-beta.52 (2026-10-27)

- **Gerätesuche: SMA-Geräte, die nur über SunSpec antworten, werden jetzt gefunden.** Die Suche prüfte bei SMA bisher nur das
  SMA-eigene Statusregister (30200/30201). Ein Sunny Boy SB2.0-1VL-40 (Forum richimaint, 27.10.2026) lief als manuelle Instanz
  einwandfrei, wurde von der Suche aber nicht erkannt. Neu: Liefert das eigene Statusregister nichts, prüft die Suche zusätzlich
  die SunSpec-Kennung (Marker „SunS" und Herstellername im Common Block, der mit dem Wort „SMA" beginnen muss, also nicht
  „Smartgrid" o. Ä.). Dadurch ein paar zusätzliche Leseversuche je Gerät und Unit-ID; die Erkennung der anderen Hersteller ist unverändert.

## 0.77.0-beta.51 (2026-10-26)

- **Hoymiles MS-A2: Erweiterungspacks nur noch auf Wunsch, Notstrom- und Steckdosen-Energien neu.** (1) Die Variablen „Pack 1
  bis 4" (SOC, Temperatur) liegen jetzt in einer eigenen Gruppe „Erweiterungspacks (nur wenn angebaut)", Vorgabe **aus**. Ein MS-A2
  ohne Erweiterung meldet keine Packs und hatte bisher acht dauerhaft leere Variablen. Bestehende Instanzen: Beim nächsten
  „Übernehmen" verschwinden die Pack-Variablen; wer Erweiterungspacks betreibt, setzt das Häkchen „Erweiterungspacks (nur wenn
  angebaut)" wieder. (2) Neue Tagesenergien aus `system/state`: Steckdose Bezug (`plug_in_e`), Steckdose Abgabe (`plug_out_e`), Notstrom
  Eingang (`eps_in_e`) und Ausgang (`eps_out_e`), je Wh → kWh. Die Notstromleistung (`sys_eps_p`) wurde schon gelesen. Anlass: Mitschnitt
  von AKL (Forum, 26.10.2026, Firmware V01.07.02 und neuer). Die Debug-Anzeige von Symcon kürzt `device/state` auf rund 590 Zeichen; die Werte kommen
  vollständig an (Spannung und Temperatur aus derselben Meldung waren am 23.10. im Treiber vorhanden).

## 0.77.0-beta.50 (2026-10-25)

- **Solis: Netzladen (`svc_grid_charge_w`) stellt jetzt „Netzladen erlaubt" (Bit 5 im Speicherbetrieb, Register 43110) selbst sicher.**
  Anlass: An Pauls Anlage setzte der Solis das Zwangsladen mit 17 kW nicht um, solange der Speicherbetrieb auf 1 (Eigenverbrauch
  ohne Netzladen) stand; der Akku entlud sogar für den Hausbedarf. Nach dem Schreiben von 33 lud er sofort mit rund 17,4 kW aus
  dem Netz (gemessen 25.10.2026). Jetzt liest der Treiber vor dem Zwangsladen 43110; fehlt Bit 5, schreibt er den passenden Wert
  mit Bit 5 (1 → 33, 3 → 35, 64 → 96, 17 → 33, nie 49/51) und merkt den bisherigen Wert in der neuen Anzeigevariable
  `svc_prev_grid_storage`. `svc_release` (und Netzladen 0 W) schreibt den gemerkten Wert zurück, aber nur, wenn das Gerät noch
  auf dem von uns gesetzten Wert steht. Kann Bit 5 nicht gesetzt werden, wird das Zwangsladen nicht geschrieben (Warnung). Ist
  Bit 5 schon gesetzt, wird 43110 nicht angefasst. Einspeisen aus der Batterie bleibt unberührt. Keine Vertragsänderung.

## 0.77.0-beta.49 (2026-10-23)

- **GoodWe-Schnellladung gemessen (Dietmars Anlage, nachts, SOC 71 %, Ziel 80 %, EMS aus).** Netzleistung 10 % ergab 3,0 kW
  Laden aus dem Netz, 30 % ergaben 9,0 kW (rund 300 W je Prozent); Ausschalten: Ruhelast binnen 15 s; die Schnellladung lud auch
  bei Modus 8 (Bereitschaft) mit voller Leistung weiter. Ungeklärt: Modus 1 (Automatik) wurde im zweiten Lauf nicht übernommen
  (Register blieb auf 8), das erste Schreiben des Ziel-SOC ging einmal verloren. Vorrang gegenüber anderen Modi als 8 nicht gemessen.
  Nur Beschriftungen/Doku, kein Funktionsunterschied.

## 0.77.0-beta.48 (2026-10-22)

- **GoodWe: Schnellladung (Vorabversion, am Gerät nicht erprobt).** Neue Steuervariablen `ctl_fastcharge_enable` (47545),
  `ctl_fastcharge_soc` (47546, 1 bis 100 %) und `ctl_fastcharge_pct` (47603, erlaubte Netzladeleistung in %, Standard 100) nach dem
  GoodWe-Protokoll „Third-Party EMS Modbus V1.1.1". Die Werte werden langsam zurückgelesen. Die genaue Wirkung (Zusammenspiel mit
  `ctl_ems_mode`) ist aus der Registerliste nicht ersichtlich und noch zu messen. Die EMS-Modi 4 (Import-AC) und 5 (Export-AC) waren
  über `ctl_ems_mode` schon bisher schreibbar.

## 0.77.0-beta.47 (2026-10-22)

- **Archiv: Verdichtung nur noch bei Abweichung schreiben.** Bei jedem „Übernehmen" und jedem Modul-Update setzte der InverterHub
  für alle bereits archivierten Variablen die Verdichtungsregeln (`AC_SetCompaction`) erneut, auch wenn sich nichts geändert hatte.
  Jetzt werden sie zuerst mit `AC_GetCompaction` verglichen und nur bei Abweichung geschrieben (Lesefehler oder unbekanntes Format:
  wie bisher schreiben). Hintergrund: Anfrage Dashboard / Meldung „N Variablen benötigen eine Reaggregation" (Stefan, somm). Ob das
  Neusetzen unveränderter Regeln diese Meldung tatsächlich auslöst, ist nicht belegt; die Änderung beseitigt die Möglichkeit.

## 0.77.0-beta.46 (2026-10-22)

- **GoodWe: Flash-Register schonen.** Laut GoodWe-Protokoll (Third-Party EMS Modbus V1.1.1) sind 47509/47510 (Einspeisebegrenzung)
  und 45356 (SOC Min.) „einmal schreiben". Der Treiber liest den Registerwert jetzt vor dem Schreiben und schreibt nur, wenn er
  abweicht (Lesefehler: wie bisher schreiben). Das EMS schrieb die Einspeisebegrenzung bei aktiver Vorgabe in jedem Durchlauf.

## 0.77.0-beta.45 (2026-10-22)

- **Neu (Vorabversion, am Gerät nicht erprobt): Hoymiles MS-A2 per MQTT.** Neuer Hersteller „Hoymiles MS-A2" mit neuem
  Verbindungsweg „MQTT" und neuem Zusatzmodul „NRG-Stack InverterHub Brücke (MQTT)" (`InverterHubMqttBridge`, Präfix `IHUBM`).
  Das Gerät sendet an den MQTT-Server von Symcon; die Brücke (Kind des MQTT-Servers) filtert nach der Geräte-ID (z. B.
  `MSA-280520260806`) und reicht die Nachrichten an die InverterHub-Instanz weiter (`IHUB_MqttReceive`). Nur die Brücke trägt die
  MQTT-Schnittstellen in `module.json`; das Hauptmodul bekommt keine Pflicht-Elterninstanz, bestehende Instanzen bleiben
  unberührt. Treiber `IHUB_HoymilesMsa2Driver`: liest `quick/state` (1 s), `device/state` und `system/state` (5 min). Zuordnung nach dem
  Quellcode von Lin071/ha und dem Mitschnitt von AKL (Firmware V01.07.02): Batterie `sys_bat_p`/`bat_p` (< 0 Laden, > 0 Entladen =
  InverterHub-Konvention), Netz `meter_total` = −`sys_grid_p` (Hoymiles: + = Bezug), PV gesamt = `sys_pv_p` + `sys_pv2_p`
  (der am MS-A2 angehängte Wechselrichter läuft über `sys_pv2_p`), SOC `soc`, Last `sys_load_p`, Tagesenergien aus `system/state`.
  „Verbunden" heißt: es kommen noch Nachrichten (nicht älter als 120 s). Steuerung (nur Befehle, kein Rücklesen): EMS-Modus
  `general`/`mqtt_ctrl`/`tou_plan` (belegt) und Leistungsvorgabe `power_ctrl` (Einheit und Vorzeichen NICHT belegt, nur durchgereicht).
  Sende- und Empfangsformat (`DataID {043EA491-…}`, PacketType 3, `utf8_encode`/`utf8_decode`) am Referenzmodul Schnittcher/IPS-Zigbee2MQTT
  gelesen, nicht am Gerät erprobt. Prüfstand `.tools/test-msa2.php`. Hinweis: Der Wh-Schalter und die übrigen Hauptmodul-Funktionen
  gelten unverändert; `IHUB_GetFunctions` (Vertrag 1.5) liefert die Idents `pv_total`, `bat_power`, `bat_soc`, `meter_total`, `connected`.

## 0.77.0-beta.44 (2026-10-22)

- **Solis: generische Netzdienst-Fähigkeiten wie beim GoodWe (Vertrag bleibt 1.5, additiv je Instanz).** Neue Steuerpunkte
  `svc_grid_charge_w` (Netzladen mit W, 0 = Freigabe), `svc_discharge_to_grid_w` (Entladen auf Vorgabe W, 0 = Freigabe) und
  `svc_release` (Zwangsmodus aus und „Akku halten" zurück). `IHUB_GetFunctions` meldet damit beim Solis zusätzlich
  `gridCharge`, `dischargeToGrid` und `release` (bisher nur `dischargeInhibit`); `chargeInhibit` („Laden sperren, Überschuss
  ins Netz") gibt es beim Solis NICHT (nicht gemessen). Intern: Zwangsladen 43136/43135 = 1 bzw. Zwangsentladen 43129/43135 = 2,
  jeweils Leistung vor Modus und mit Zurücklesen; ein laufender anderer Zwangsmodus wird vorher auf Aus gesetzt. Gemessen an
  Pauls Anlage: Zeitlimit ca. 182 s, Neuschreiben alle <= 60 s hält den Modus (Aufrufer/EMS), Entladen über Hausbedarf
  speist ins Netz ein (die Einspeisebegrenzung des WR greift nicht), Leistungstreue 96-98 % (bei sehr niedrigem SOC ca. 70 %).
  Wie bisher keine Wiederholung und kein Totmann im InverterHub. Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.43 (2026-10-21)

- **Solis: Schreibzugriffe auf die Steuerregister werden zurückgelesen und bei Abweichung einmal neu geschrieben.** An Pauls
  Anlage kamen Schreibbefehle gelegentlich nicht an, ohne dass der Treiber eine Meldung schrieb (Speicherbetrieb 43110 zwei von
  vier Versuchen, Zwangsladen einmal von zwei, Zwangsentladen zweimal von zwei nicht; das Gerät bestätigte den Befehl, übernahm
  den Wert aber nicht). Betroffen sind jetzt `ctl_force_w`, `ctl_force_mode` (Leistungsregister vor dem Modus, Modus 0 ebenfalls),
  `ctl_storage_mode`/`svc_discharge_inhibit` und die Stromgrenzen. Jede Meldung nennt jetzt die Antwort des Geräts
  (Ausnahmecode oder „keine Antwort"), `IHUB_ModbusTcpClient` hat dafür `lastError`. Zwischen Schreiben und Zurücklesen liegen
  0,4 s. Die Variable ändert sich weiter nur bei bestätigter Übernahme. Ursache der verlorenen Befehle ungeklärt (Vermutung: das
  WLAN-Modul des Wechselrichters verwirft Schreibbefehle, wenn es gerade beschäftigt ist). Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.42 (2026-10-20)

- **Vertrag `IHUB_GetFunctions` 1.4 -> 1.5 (additiv): neue Netzdienst-Fähigkeit `dischargeInhibit` („Entladen sperren / Akku halten").**
  Wunsch EMS. Wird wie die übrigen Fähigkeiten über das Vorhandensein des Idents `svc_discharge_inhibit` erkannt, derzeit nur
  beim Solis-Treiber. Solis: `true` schreibt den Speicherbetrieb 43110 auf 17 (Reserve OHNE Netzladen; am 20.10.2026 an der
  Anlage gemessen: Batterie ruht, Haus läuft aus dem Netz, kein Laden aus dem Netz), merkt sich vorher den bisherigen
  Speicherbetrieb in `svc_prev_storage`; `false` schreibt ihn zurück. Das Register wird nach dem Schreiben zurückgelesen
  und bei Abweichung einmal neu geschrieben (an der Anlage kam ein Schreibbefehl zweimal von vier nicht an). Nur bei Werten
  aus der erlaubten Auswahl (kein Inselbetrieb, kein Batterie-Wecken); der Wert ist fest gespeichert, nicht zyklisch schreiben.
  Wie bisher keine Wiederholung und kein Totmann im InverterHub; das Merken des Nutzerwerts und die Wiederherstellung bei
  Ausfall liegen beim EMS. Achtung: Mit 17 entfällt ein eingestelltes Zeitladen/-entladen, bis zurückgestellt wird.
  Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.41 (2026-10-19)

- **Solis: mögliche Lade-/Entladeleistung nach Spannungskennlinie.** „Bat. max. Ladeleistung" und „Bat. max. Entladeleistung"
  rechneten bisher nur BMS-Grenzstrom × Spannung (bei Dietmars Anlage rund 60 kW). Der Wechselrichter begrenzt den Strom je
  Batterieeingang aber zusätzlich nach der Batteriespannung (Solis-Handbuch S6-EH3P(29.9-50)K-H, Kapitel 3.13: 150 V → 30 A,
  310 V → 56 A, 320 bis 500 V → 70 A, 800 V → 44 A, linear dazwischen). Der Treiber nimmt jetzt je Eingang das Minimum aus
  BMS-Grenze und Kennlinie. Gemessen: bei etwa 216 V lädt der Wechselrichter mit 41,8 A je Akku, zusammen 18,06 kW, genau
  der Kennlinienwert (rechnerisch rund 41 A). Die Kennlinie gilt laut Handbuch für das Laden; für das Entladen ist sie
  angenommen (gleiche Leistungsstufe). Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.40 (2026-10-19)

- **Solis: Stromgrenzen schreibbar.** Neue Steuerpunkte „Max. Ladestrom (A)" (`ctl_max_charge_a`, Register 43012) und
  „Max. Entladestrom (A)" (`ctl_max_disch_a`, 43013), je 0 bis 200 A in 0,1-A-Schritten. Hintergrund: Beim 29.9K meldet
  das Gerät nur 50 A, die Hardware kann 2 x 70 A. Das Register ist fest gespeichert (EEPROM) und wird nur geschrieben,
  wenn der zuletzt gelesene Wert abweicht; nicht für zyklisches Nachführen gedacht. **Vorsicht:** Die Grenze muss zur
  Batterie passen (BMS-Werte in „Bat. max. Lade-/Entladestrom"); die Registerbelegung 43012/43013 stammt aus
  Community-Quellen und ist an Dietmars Anlage noch nicht bestätigt (gelesen werden sie bereits als `cfg_max_*_a`).
  Neu: `GetVarFloat()` am Hauptmodul für Treiber.

## 0.77.0-beta.39 (2026-10-19)

- **Solis: Zwangsleistung bis 30 kW.** Die Obergrenze von „Zwangsleistung (W)" lag bei 9900 W (vorsichtig gewählt,
  die Quellen kennen keine feste Grenze) und bremste damit größere Wechselrichter, z. B. den S6-EH3P29.9K-H mit
  bis zu 140 A (2 × 70 A) Lade-/Entladestrom. Jetzt 30000 W; den tatsächlichen Wert begrenzt der Wechselrichter
  selbst (Strombegrenzung, BMS). **Achtung:** Zwangsladen aus dem Netz mit großer Leistung belastet den
  Netzanschluss — Hausanschluss und Absicherung beachten (Aufgabe des Aufrufers/EMS). Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.38 (2026-10-19)

- **Solis: Gesamtverbrauch als Leistung.** Neue berechnete Variable „Last gesamt (Netz + Backup)"
  (`house_load_total`, Summe aus „Last am Netzanschluss" und „Last am Notstromausgang", archiviert). Solis versorgt
  das Haus teils oder ganz über den Backup-Ausgang; ein einzelner Messwert für den Gesamtverbrauch fehlte bisher.
  **Verbundvertrag `IHUB_GetFunctions` 1.3 → 1.4 (additiv):** neues Feld `houseLoadID` (ID der Variable
  `house_load_total`, 0 bei Treibern ohne diesen Wert); bisher nur Solis. Nichts entfernt oder umgedeutet, Major
  bleibt 1. Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.37 (2026-10-19)

- **Archivierung nachträglich einrichten (Schaltfläche).** Seit der Store-Review-Änderung (AutoArchive-Vorgabe
  „aus", 0.77.0-beta.23) archivieren neu angelegte Instanzen keine Messwerte mehr. Dashboard und EMS brauchen aber
  Archivwerte (z. B. Tages-/Verlaufsanzeigen: bei einer neuen Solis-Instanz blieb „heute" leer). Der Hinweis im
  Formular behauptete zudem, die Archivierung sei nur für Migrationen ausgeschaltet. Jetzt: ehrlicher Hinweistext
  und eine Schaltfläche **„Archivierung jetzt für alle empfohlenen Messwerte einrichten"**: Sie schaltet das
  Archiv für alle Variablen ein, die der Treiber als archivierungswürdig kennzeichnet und die noch nicht
  archiviert werden (inkl. Verdichtung wie sonst), und setzt das Häkchen „Messwerte automatisch archivieren" im offenen
  Formular (danach „Übernehmen"). Die Vorgabe bleibt aus (Store-Vorgabe); es geschieht nur auf ausdrücklichen Klick.
  Prüfstand `.tools/test-archive-now.php`.

## 0.77.0-beta.36 (2026-10-18)

- **Solis: Leistung je MPPT.** Der Solis meldet je Eingang nur Spannung und Strom (33049-33056) und
  gesamt die DC-Leistung (33057), aber keine Leistung je MPPT. Neu: „MPPT1-4 Leistung" als berechneter
  Wert (Spannung × Strom, in der Gruppe „PV-Details"). Damit findet auch der Verbundvertrag
  `IHUB_GetFunctions` (Felder `mpptPowerIDs`/`mpptCurrentIDs`/`mpptVoltageIDs`, z. B. für die MPPT-Tabelle im
  Dashboard) bei Solis jetzt die Stränge: Strom und Spannung nimmt er dafür aus den vorhandenen
  Variablen „PV1-4 Strom/Spannung" — nur wenn zu dem Strang eine MPPT-Leistung existiert, damit andere
  Treiber unberührt bleiben. Bestehende Variablen unverändert. Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.35 (2026-10-18)

- **Solis: Steuerung (Vorabversion, nur durchreichen).** Neue Gruppe „Steuerung" mit drei Schreibpunkten:
  „Zwangsladen/-entladen" (Register 43135: Aus, Laden, Entladen), „Zwangsleistung (W)" (43136 beim Laden,
  43129 beim Entladen, in Schritten zu 10 W, 0 bis 9900 W) und „Speicherbetrieb" (43110, nur ausgewählte
  Betriebsarten: Eigenverbrauch, Zeitladen, Backup/Reserve, Einspeisevorrang — **nicht** Inselbetrieb und
  Batterie-Wecken). Geschrieben wird nur, wenn die Steuerhoheit der Instanz auf „EMS" steht, wie bei den anderen
  Treibern. Gilt wie überall bei InverterHub: **keine eigene Wiederholung und kein Totmann** — wer
  Zwangsladen/-entladen dauerhaft halten will, schreibt regelmäßig neu (Aufgabe des EMS). Der Solis hat
  nach bisheriger Einschätzung (Dietmar) wie GoodWe einen Totmann: Der Zwangsmodus fällt vermutlich nach einiger Zeit ohne
  erneutes Schreiben zurück, die Dauer ist unbestätigt (Hinweis: Zeitlimit-Register 43282, in der Gruppe „Einstellungen"
  lesbar). Ohne Zeitlimit bliebe der Modus stehen, bis die SOC-Grenzen des Wechselrichters greifen. **Noch an keiner Solis-Anlage erprobt.** Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.34 (2026-10-18)

- **Solis: Aufbau wie bei GoodWe (Stufe 2).** Neu: Leistung und Strom je Phase am Smart Meter
  (Register 33252/33254/33256 und 33257-33262), Spannung und Strom je Phase am Notstromausgang (Gruppe
  „Backup / Insel", Register 33137/33138 und 33153-33156), Betriebsstatus (Stopp, Leerlauf, Sanftanlauf,
  Netzbetrieb, Inselbetrieb, Übergang, Backup-Bypass, Generatorbetrieb; Register 33287 laut Solis-Doku),
  BMS-Status (33111), Fehlercodes (33116-33120, 33124-33125, als erster Code und als Text) sowie
  Firmware-Stände DSP und HMI (33001/33002). Neue Gruppen „Backup / Insel" und „Status und Fehler"
  (abschaltbar). Bestehende Variablen unverändert. Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.33 (2026-10-18)

- **Solis: Aufbau wie bei GoodWe (Stufe 1).** Die Ordner entsprechen jetzt dem GoodWe-Treiber:
  „Batterie 1", „Batterie 2", „Batterie (gemeinsam)", „Netz", „Smart Meter", „Backup / Insel",
  „Energiezähler", „Wechselrichter / Gerät" und neu „Einstellungen". **Idents und Variablen-IDs der
  bisherigen Variablen bleiben unverändert** (Archive, Dashboard und EMS bleiben gültig), nur Ordner und
  Namen ändern sich. Neu je Akku (Gruppen „Batterie" und „Akku 2"): SOC, Leistung, Modus
  (Standby/Laden/Entladen), Temperatur, BMS-Spannung und -Strom, maximale Lade-/Entladeströme.
  „Bat. Leistung" und „Bat. SOC" liegen in „Batterie (gemeinsam)": Leistung als Summe, SOC als Mittelwert
  beider Akkus (bei nur einem Akku unverändert). Neu gerechnet wie bei GoodWe: maximale Lade- und
  Entladeleistung (BMS-Grenzstrom × Spannung) und Netzmodus (Einspeisung/Bezug aus dem Vorzeichen der
  Netzleistung). Die erst gestern eingeführten „Akku 2"-Variablen (`bat_b_*`) heißen jetzt `bat2_*`; die
  alten werden automatisch entfernt. Verbrauchszähler heißen „Last Heute/Gesamt (Netz + Backup)". Prüfstand
  `.tools/test-solis.php`.

## 0.77.0-beta.32 (2026-10-18)

- **Solis: Gruppe „Einstellungen" (nur lesen).** Vorbereitung für eine spätere Steuerung: Die
  Einstellungs-Register des Wechselrichters werden als Anzeige-Variablen gelesen (Speicherbetrieb 43110,
  erzwungenes Laden/Entladen 43135 mit Leistungen 43136/43129, Leistungsgrenzen 43130/43131, Netzabgleich
  43132, SOC-Grenzen 43010/43011/43018/43024, Lade-/Entladestrom 43012/43013, Fernsteuer-Zeitlimit 43282).
  Es wird **nichts geschrieben**. Die Register stammen aus der Home-Assistant-Integration
  `Pho3niX90/solis_modbus`, dem Plugin von wills106 und einer Abschrift der Solis-Dokumentation; die
  Gruppe wird einmal je langsamem Lesezyklus gelesen und lässt sich im Formular abschalten. Ob die Werte
  zum Portal passen, ist noch nicht bestätigt. Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.31 (2026-10-18)

- **Solis: zweiter Akku in der Gesamtleistung, Ordner und Namen aufgeräumt.** Die Register des
  zweiten Akkus (34275-34291, Funktionsbit 33097 Bit 6 „unabhängig") sind inzwischen auch aus einer
  weiteren, unabhängigen Quelle bestätigt (Projekt `glenmo/microgrid_remote_monitor`, abgeleitet vom
  Solis-Protokolldokument, dort „nur Modelle mit zwei Akkuanschlüssen"). „Bat. Leistung" ist deshalb
  jetzt bei zwei unabhängigen Akkus die **Summe beider Akkus** (die Leistung von Akku 2 ist
  Spannung × Strom, ein eigenes Register gibt es nicht); bei einem Akku ändert sich nichts.
  **Ordner und Namen (nur Solis, Variablen-IDs, Idents und Archive bleiben):** Akku 2 liegt im Ordner
  „Batterie 2"; „Hausverbrauch" (Register 33147) heißt jetzt „Last am Netzanschluss" und liegt unter
  Netz, „Backup-Last" heißt „Last am Notstromausgang (Backup)" und liegt unter „Backup / Insel";
  die Verbrauchszähler heißen „Verbrauch Heute/Gesamt (Netz + Backup)"; Netz- und Meterleistung
  tragen die Vorzeichenregel in der Bezeichnung. Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.30 (2026-10-18)

- **Solis: zweiter Akku als Vorabversion (nur Anzeige).** Bei Anlagen mit zwei unabhängig
  arbeitenden Akkus (Funktionsregister 33097, Bit 6) las InverterHub bisher nur Akku 1 und zeigte
  deshalb etwa die Hälfte der Akkuleistung. Neue, getrennte Variablen „Akku 2" (Spannung, Strom,
  SOC, berechnete Leistung) aus den Registern 34278 und 34289 bis 34291, abgeleitet aus einem
  Registerabzug und der Energiebilanz — **noch nicht am Portal bestätigt**. Die bisherige
  „Bat. Leistung" bleibt bewusst unverändert (nur Akku 1), bis der Abgleich mit dem Portal stimmt.
  Die neue Gruppe „Akku 2" lässt sich im Formular abschalten. Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.29 (2026-10-18)

- **Solis: Hausverbrauch als Energiezähler ergänzt** („Hausverbrauch Gesamt/Heute", Register
  33177-33180, wie Bezug/Einspeisung aufgebaut). Neue Variablen, bestehende bleiben unberührt.
  Hinweis: Der Wechselrichter bildet diesen Zähler als Restgröße (alles, was die übrigen Zähler nicht
  erklären) — er ist deshalb kein eigener Messwert. Prüfstand `.tools/test-solis.php` erweitert.

## 0.77.0-beta.28 (2026-10-17)

- **Solis: Batterieleistung hatte das falsche Vorzeichen, die Gesamtzähler waren um den Faktor 10
  zu klein.** Abgleich einer Solis-Anlage mit dem Solis-Portal: InverterHub zeigte beim Entladen
  −2900 W, bei Home-Assistant-Integration, evcc und openHAB ist der Rohwert in 33149/33150
  vorzeichenbehaftet mit positiv = Laden. Jetzt gilt wie überall bei InverterHub **+ = Entladen,
  − = Laden**; bei Firmware mit vorzeichenlosem Betrag entscheidet das Richtungsregister 33135.
  Der Batteriestrom folgt demselben Vorzeichen. **Gesamtzähler** (PV, Laden, Entladen, Bezug,
  Einspeisung) haben bei Solis 1 kWh Auflösung und wurden fälschlich durch 10 geteilt — sie
  springen damit einmalig auf das Zehnfache; im Archiv erscheint für diesen Zeitraum ein
  entsprechender Sprung. Die Tageswerte (0,1 kWh) waren richtig. **Hinweis:** Wer den
  Batterie-Invers-Schalter nur zum Ausgleich dieses Fehlers eingeschaltet hatte, muss ihn jetzt
  wieder ausschalten. Prüfstand `.tools/test-solis.php`.

## 0.77.0-beta.27 (2026-10-13)

- **Gerätetausch (vormals MigrationsHub/Vormund): Funktionspräfix `MIGHUB_` → `GTAUSCH_`.** Die
  Gerätesuche ruft beim Prüfen auf ältere Instanzen und beim Vorbereiten der Migration jetzt
  zuerst `GTAUSCH_FindLegacyCandidates()` bzw. `GTAUSCH_PrefillMigration()` auf, der alte Präfix
  bleibt als Rückfall (Parameter unverändert). Die Anzeigetexte nennen das Modul „Gerätetausch".
  Ohne das Partnermodul bleibt alles unverändert lauffähig. Der Eigenständigkeitsprüfer kennt
  beide Präfixe.

## 0.77.0-beta.26 (2026-10-12)

- **Store-Review-Fund (Checkliste Punkt 15):** Die Schreibpfad-Warnung des Symbox-Gateway-Clients
  nutzte `IPS_LogMessage()`. Sie läuft jetzt über `$this->LogMessage()` der Modulinstanz
  (Rückruf an die Hilfsklasse). Im Modul steht kein `IPS_LogMessage(` mehr; Prüfstand
  `.tools/test-gateway-client.php` um zwei Tests ergänzt. Keine Funktionsänderung für Nutzer.

## 0.77.0-beta.25 (2026-10-05)

- **Neuer Treiber: FoxESS H3 Smart / H3 Pro / KH (Read-Only-Vorabversion, Beta).** Forum-Meldung
  (hbraun, 05.10.2026): Ein H3 Smart wurde weder gefunden noch ausgelesen. Ursache: Diese Geräte
  sprechen nicht die Registerbelegung 10000/11000 (FC04) des bisherigen FoxESS-Treibers, sondern
  Holding-Register (FC03) im Bereich 37xxx/38xxx/39xxx. Registerbelegung, Skalierung und
  Wortreihenfolge an der Home-Assistant-Integration `nathanmarlor/foxess_modbus` abgeglichen
  (Profil H3_SMART). Neuer Hersteller „FoxESS H3 Smart / H3 Pro / KH"; der bisherige Eintrag
  „FoxESS H1/H3" bleibt unverändert. Geliefert werden PV-Leistung und -Strings, Netzleistung
  (Netzmesspunkt), Batterieleistung/SOC/BMS-Werte, Netzspannung/-frequenz, Temperatur und
  Energiezähler (Tag/Gesamt). Keine Steuerung. **Noch nicht an echter Hardware bestätigt** —
  Rückmeldungen im Forum willkommen.
- **Gerätesuche:** erkennt den H3 Smart jetzt über Netzspannung (39123) und Netzfrequenz (39139).
  Prüfstand `.tools/test-foxess-smart.php`.

## 0.77.0-beta.24 (2026-09-28)

- **Store-Review-Fund 9m (HeishaMon-Sitzung):** `IPS_SetPosition()` setzte bei jeder Variable
  bei **jedem** `ApplyChanges()` die feste, treiberdefinierte Reihenfolge durch — zog ein Nutzer
  eine Variable im Objektbaum manuell an eine andere Stelle, warf ihn der nächste
  „Übernehmen"-Klick kommentarlos wieder in die Ursprungsreihenfolge zurück. Die Position wird
  jetzt nur noch beim erstmaligen Anlegen einer Variable gesetzt, danach bleibt eine manuelle
  Umsortierung erhalten. Kategorie/Name werden weiterhin bei jedem Durchlauf durchgesetzt (z. B.
  nötig bei einem Wechsel der Steuerhoheit). Prüfstand `.tools/test-varposition-guard.php`.

## 0.77.0-beta.23 (2026-09-28)

- **Store-Review-Fund (HeishaMon-Sitzung, Symcon lehnte deren v1.33.0 aus demselben Grund ab):**
  „Messwerte automatisch archivieren" stand standardmäßig auf AN. Ein Nutzer soll die
  automatische Archivierung bewusst einschalten, nicht nachträglich abwählen müssen — der
  Standard ist jetzt AUS. Ändert nur den Vorschlagswert für **neu angelegte** Instanzen,
  bestehende Instanzen behalten ihren gespeicherten Wert unverändert.

## 0.77.0-beta.22 (2026-09-23)

- **Fix: Tageszähler blieben nach dem morgendlichen Aufwecken stundenlang auf dem Vortageswert
  stehen** (Fund Dietmar, eigene Anlage #52838, 23.09.2026): Der Zählerschutz vom 17.09.2026
  (0.77.0-beta.4) sollte nur echte Ausreißer bei kumulativen Summenzählern verwerfen, erkannte
  aber jeden `e_*`-Ident pauschal als schützenswert — auch Tageszähler wie `e_pv_day` oder
  `e_charge_day`, die täglich legitim auf 0 zurückspringen. Dadurch wurde der morgendliche
  Reset selbst als Ausreißer gewertet und dauerhaft verworfen, bis der Wechselrichter wieder
  einen Wert über 0,001 kWh lieferte — bei `e_charge_day` (erst ab der ersten Ladung des Tages)
  teils den ganzen Vormittag. Tageszähler (Endung `_day`, herstellerunabhängig) sind jetzt vom
  Zählerschutz ausgenommen, Summenzähler bleiben wie zuvor geschützt. Regressionstest
  `.tools/test-energy-guard.php` um sieben Tageszähler-Fälle erweitert.

## 0.77.0-beta.21 (2026-09-21)

- **Fix: „The float -3.4028234663852886E+38 is not representable as an int“ im FastTimer**
  (Forum-Beta-Tester somm, SolarEdge, Screenshot vom 21.09.2026): SolarEdge meldet nicht belegte
  Float32-Register als −3,4028235E+38 (kleinster Float32-Wert, 0xFF7FFFFF). Der StorEdge-
  Batterieblock wandelte SOC und SOH mit `(int)round(...)` um, das erzeugt eine PHP-Warnung und
  einen Zufallswert; dieselbe Umwandlung gab es beim Kostal-SOC. Sie ist jetzt abgesichert, ein
  unbrauchbarer Wert wird nicht geschrieben, der alte Stand bleibt stehen. Zusätzlich verwirft
  `SetVarFloat()` zentral jeden Wert ab 3,0E+38 im Betrag (auch nach einer Vorzeichenumkehr im
  Treiber, dann +3,4E+38): Temperatur, Spannung, Strom und Leistung der Batterie gingen bisher
  ungefiltert in Variable und Archiv, das erklärt vermutlich auch die früher gemeldeten
  unmöglichen Einzelwerte. Die Marke wird einmal je Messgröße im Meldungsfenster genannt, nicht bei
  jedem Lesezyklus. Echte Werte, auch sehr große (29,9 kW), sind nicht betroffen. Prüfstand
  `.tools/test-float-sentinel.php`.

## 0.77.0-beta.20 (2026-09-21)

- **Verbindungen im Formular sichtbar machen** (neue Verbund-Konvention, SUITE.md 21.09.2026: „woher
  soll ich wissen, ob die Verbindung zustande gekommen ist?“): Jede Verbindung zeigt jetzt eine live
  berechnete Statuszeile, nicht nur einen statischen Doku-Satz.
  - **Gerätesuche:** neues Panel „Verbundene Module“ mit je einer Zeile für MeterHub und MigrationsHub:
    ✅ installiert (Version, Anzahl bzw. ID der Instanzen, was die Verbindung bewirkt) oder ℹ️ nicht
    installiert (und was dann gilt: nur Wechselrichter bzw. keine Prüfung auf ältere Instanzen). Die
    Zeilen legen nie eine Instanz an, auch nicht die von MigrationsHub.
  - **Symbox-Gateway (InverterHub):** unter der Brückenauswahl steht eine Zeile zur gewählten
    Brücke: ✅ Brücke und Gateway mit gelesener Geräte-ID, ⚠️ Brücke ohne Gateway, Gateway inaktiv oder
    Brücken-Modul veraltet, ℹ️ keine Brücke gewählt. Sie wird beim Öffnen berechnet, beim
    Auswahlwechsel und nach „Brücke anlegen und verbinden“ sofort nachgeführt und mit dem
    Verbindungsweg ein- und ausgeblendet.
  - Der Kern von InverterHub hat sonst keine automatische Verbindung zu anderen Modulen (Kopplungen
    laufen über die Verträge der Partner, nicht über Auswahlfelder hier).
  - Prüfstand `.tools/test-link-status.php`: alle Zustände je Zeile und dass jede Zeile als Element in
    den ausgelieferten Formularen steht.

## 0.77.0-beta.19 (2026-09-20)

- **Anzeigenamen vereinheitlicht: genau EIN Alias je Modul** (Forum-Feedback Mstaudi, Abgleich mit
  MeterHub): Jeder Alias in `module.json` erscheint in „Instanz hinzufügen“ als eigener Eintrag und
  ist der vorgeschlagene Instanzname, mehrere Aliase wirkten wie Duplikate. Jetzt: „NRG-Stack
  InverterHub“, „NRG-Stack InverterHub Suche“, „NRG-Stack InverterHub Brücke (ModBus-Gateway)“; die
  entfallenen Kachel-Module heißen „NRG-Stack InverterHub Kachel/Monitoring/Energiefluss
  (entfallen)“. Modulname, GUID und Präfix sind unverändert, bestehende Instanzen behalten ihren
  Namen. Nachteil: Die Suchbegriffe der entfernten Aliase (z. B. „Wechselrichter“) finden die Module
  in der Schnellsuche nicht mehr.
- **Statuszeile 104 in jedem Verbindungsweg neutral:** „Bitte Verbindung einstellen.“ Die Zeile folgt
  dem gespeicherten Stand und lässt sich im offenen Formular nicht live umschalten (Mstaudi wechselte
  im offenen Formular von Symbox auf Direkt und sah weiter den Brücken-Text). Status 201 bleibt je
  Verbindungsweg (Gateway: „keine Antwort über die Brücke …“, Direkt: „Wechselrichter nicht
  erreichbar“), er tritt nur bei laufender Instanz auf. Test `.tools/test-create-bridge.php` prüft
  Alias und Statuszeilen.

## 0.77.0-beta.18 (2026-09-19)

- **Gateway-Modus: einheitliche Wörter und passende Statuszeile** (Feedback Forum-Tester Mstaudi,
  Abgleich mit MeterHub und ChargerHub): Die Statuszeile ganz oben nannte im Gateway-Modus
  „Wechselrichter nicht erreichbar“ bzw. eine IP-Adresse. Sie zeigt jetzt Status 104 „Bitte die
  Brücke zum ModBus Gateway eintragen (Gateway wählen, „Brücke anlegen und verbinden“,
  übernehmen)“ und 201 „Verbindungsfehler – keine Antwort über die Brücke: Brücke und ModBus
  Gateway prüfen (Unit ID = Geräte-ID am Gateway)“. Im Direktmodus bleibt alles unverändert.
  Ohne gewählte Brücke steht die Instanz im Gateway-Modus auf 104 mit gestoppten Timern (statt
  auf 201 mit laufendem Lesezyklus). Feldnamen vereinfacht: „ModBus Gateway zum Gerät“ und
  „NRG-Stack Brücke zum ModBus Gateway“ (der längere Name wurde abgeschnitten), der Knopf heißt
  „Brücke anlegen und verbinden“. Die Texte in Doku-Panel, News, README und Formularhinweis sind
  angeglichen. Prüfstand `.tools/test-create-bridge.php` um diese Wörter und die Bereitschaft
  erweitert.

## 0.77.0-beta.17 (2026-09-19)

- **Symbox-Gateway läuft jetzt über eine eigene Brücke: neues Modul „NRG-Stack InverterHub
  Brücke (ModBus-Gateway)“ (`InverterHubBridge`, Prefix `IHUBB`)** (Entscheidung Dietmar,
  Abstimmung mit MeterHub/ChargerHub, gleicher Vertrag in allen drei Brücken). Ursache:
  `parentRequirements`/`implemented` in `InverterHub/module.json` ließen bei JEDER
  Direkt-Instanz den Hinweis „benötigt eine übergeordnete Instanz“ erscheinen. Diese
  Schnittstellen trägt jetzt nur noch die Brücke, die `module.json` des Hauptmoduls ist wieder
  leer — im selben Release, damit bestehende Gateway-Instanzen nicht ohne Alternative
  wegbrechen. Wer den Gateway-Modus nutzt: Brücke anlegen, in ihr das ModBus-Gateway wählen,
  in der InverterHub-Instanz die Brücke auswählen (Eigenschaft `BridgeInstanceID`). Eine
  Brücke bedient genau ein Gerät (Geräte-ID am Gateway). Vertrag der Brücke: `Forward(json)`
  liefert immer JSON mit `ok` und `data` (Base64) oder `ok=false` und `error` (`not_connected`,
  `parent_inactive`, `no_response`), `GetState()` liefert Verbindungs- und Gateway-Status. Die
  Statustexte des Hubs (201) nennen jetzt den Grund: keine Brücke gewählt, Brücke ohne Gateway,
  Gateway inaktiv, keine Antwort. Tests `.tools/test-bridge.php` und erweiterter
  `.tools/test-gateway-client.php` (rohe Bytes wie 0xFFFF hin und zurück über die Brücke).
  Direktverbindungen sind nicht betroffen. Noch nicht am echten Gateway geprüft; der
  Schreibpfad (FC6/FC16) bleibt eine ungetestete Ableitung.

  Zusätzlich (Abgleich mit MeterHub): Im Formular wählt man das ModBus-Gateway und klickt „… und
  Brücke anlegen und verbinden“ (`CreateBridge()`): legt die Brücke neben der Instanz an, verbindet
  sie, nutzt eine vorhandene Brücke am selben Gateway wieder und trägt sie ins offene Formular ein
  (danach „Übernehmen“). Es wird nie automatisch in `ApplyChanges()` angelegt. Gateway-Auswahl, Knopf
  und Brückenauswahl sind nur im Verbindungsweg „Symbox-Gateway“ sichtbar. Dokumentation:
  Doku-Panel, Formularhinweise mit den Schritten, README-Abschnitt und News-Eintrag inklusive Hinweis
  für alle, die den Gateway-Weg mit früheren Beta-Ständen direkt an der Instanz eingerichtet hatten
  (Instanz und Historie bleiben, Gateway wählen, Knopf klicken, übernehmen). Test
  `.tools/test-create-bridge.php` (Anlegen, Verbinden, Wiederverwenden, Fehlerfälle, beide
  `module.json`, Sichtbarkeit der Felder).

## 0.77.0-beta.16 (2026-09-19)

- **Fehler im Timer-Lauf landen jetzt im Meldungsfenster** (Forum-Beta-Tester Mstaudi: „meldet
  alles ok, aktualisiert aber nicht“): `ReadFast()` fing Fehler ab und gab den Text nur als
  Rückgabewert zurück, den der Timer verwirft — ein scheiternder Lesezyklus (z. B. „Call to
  undefined method“) blieb unsichtbar, nur der Knopf „Daten sofort lesen“ zeigte ihn. Fehler
  sowie die Gateway-Warnungen „Kein Gateway verbunden“ und „Gateway antwortet nicht“ werden
  jetzt als Fehler protokolliert, einmalig statt alle paar Sekunden (erneut erst bei geändertem
  Text), und beim Wiederanlaufen kommt genau eine Meldung „Lesezyklus läuft wieder“. Test
  `.tools/test-read-problem-log.php`. Gilt für alle Verbindungswege, am Datenpfad ändert sich
  nichts.

## 0.77.0-beta.15 (2026-09-19)

- **Symbox-Gateway-Modus: Unit ID ausgeblendet, Status bei ausbleibender Antwort**
  (MeterHub-Hinweis nach Forum-Rückmeldung Mstaudi): Die Nutzlast an das native Gateway enthält
  keine Unit-ID, unser Feld wurde dort nie gesendet und täuschte eine Wirkung vor. Im Gateway-
  Modus ist „Unit ID“ jetzt ausgeblendet, der Formulartext verweist auf die Geräte-ID der
  Gateway-Instanz (Herleitung aus dem Referenzprotokoll von Symcons Modul EM24-DIN, nicht am
  echten Gateway geprüft). „Verbindung aktiv“ sagte bisher nichts über echte Antworten: Der
  Lesezyklus setzt im Gateway-Modus jetzt Status 201, wenn kein Gateway verbunden ist oder das
  Gateway nicht antwortet, und wieder 102 bei Antworten; der Knopf „Daten sofort lesen“ nennt
  die Ursache. `unitId` im Gateway-Client ist schreibbar, damit Treiber, die `$mb->unitId`
  umsetzen (SunSpec, Victron), nicht an einem privaten Feld mit Fatal Error scheitern. Test
  erweitert. Der Direktweg ist unverändert.

## 0.77.0-beta.14 (2026-09-19)

- **Fix Symbox-Gateway-Modus: Lesezugriff brach mit „Call to undefined method" ab** (Forum-Beta-
  Tester Mstaudi, Growatt: „Aktualisieren tut es auch noch nicht"): Alle Treiber rufen am Client
  `u16`, `s16`, `u32`, `s32`, `readStr` und `readFloat32` auf. `IHUB_ModbusGatewayClient` hatte
  sie nicht, der erste Lesezugriff endete deshalb in einem Fatal Error, obwohl das Formular
  „Verbindung aktiv" zeigte. Die Dekodier-Hilfen sind jetzt auch dort vorhanden,
  `setFloatWordSwap()` (Kostal) wirkt statt ein No-Op zu sein. Neuer Regressionstest in
  `.tools/test-gateway-client.php`: jede Methode, die Treiber am Client aufrufen, muss im
  Gateway-Client existieren, und die Hilfen dekodieren wie beim Direktweg. Der Direktweg ist
  unverändert.
- **Bekannte Einschränkung, nicht behoben:** Die Nutzlast an das native Gateway enthält keine
  Unit-ID (Schema von Symcons Referenzmodul); ob das Feld „Unit ID" im Gateway-Modus wirkt oder
  im Gateway selbst eingestellt wird, ist ungeklärt. Treiber, die für Zusatzgeräte einen eigenen
  Direkt-Client mit `$mb->host` anlegen (Zähler bei Fronius/SMA/SolarEdge, Victron), sind im
  Gateway-Modus nicht nutzbar.

## 0.77.0-beta.13 (2026-09-19)

- **Fix GoodWe: `ctl_ems_enable=true` schreibt jetzt 1 statt 2 in Register 47505** (EMS-Live-Test
  19.09.2026 an der Anlage, Register per FC6 direkt geschrieben): Der bisherige Wert 2 (Erbe des
  GoodweET-Ports, ohne dokumentierten Grund) erzeugte eine langsame Rampe — ~15 s Anlauf, dann
  +250 W je 6 s, bei Modus 9 lud nur ein Turm. Mit 1 lag die volle Leistung (23,9 kW, beide Türme
  je ~11,8 kW) schon ~1 s nach dem Schreiben an und hielt ohne Rückfall. `false` schreibt
  weiterhin 0. Das Register wird nicht zurückgelesen, die Anzeige bleibt unverändert.
  Regressionstest `.tools/test-goodwe-enable.php`. Betrifft nur GoodWe-Instanzen, die
  EMS-Steuerung mit `enable=true` nutzen.

## 0.77.0-beta.12 (2026-09-19)

- **Fix Symbox-Gateway-Modus: Instanz blieb auf Status 104** (MeterHub-Fund, Forum-Beta-Tester):
  Im Gateway-Modus ist `Host` leer, `ApplyChanges()` verlangte aber immer einen Host, setzte
  Status 104 und stellte alle Timer auf 0 — die Instanz las nie, egal ob ein Gateway verbunden
  war. Die Host-Pflicht gilt jetzt nur noch im Direktmodus. `ForwardToGateway()` sendet ohne
  verbundenes Gateway (`ConnectionID <= 0`) nichts mehr, statt bei jedem Takt Symcons Warnung
  „Keine übergeordnete Instanz ist konfiguriert" zu erzeugen. Im Formular sind Host und Port im
  Gateway-Modus ausgeblendet (Umschalten ohne Übernehmen über `RequestAction`), der veraltete
  Platzhaltertext „liefert aktuell keine Werte" ist durch eine zutreffende Beschreibung
  ersetzt: Lesen ist umgesetzt, Schreiben ungetestet. Regressionstest um den Fall ohne Gateway
  erweitert. Direktverbindungen sind nicht betroffen.

## 0.77.0-beta.11 (2026-09-19)

- **Symbox-Gateway: `implemented` in `module.json` ergänzt** (MeterHub-Fund, live am nativen
  „ModBus Gateway" per `IPS_GetModule()` gelesen): Das Gateway akzeptiert nur Kinder, die die
  Schnittstelle `{77B31ABB-18FA-4B91-BB63-E5B2AB5588F4}` in `implemented` führen — `parentRequirements`
  allein (0.77.0-beta.9) reichte nicht, die Konsole zeigte keine Auswahl. Symcons Referenzmodul
  (SymconBC EM24-DIN) trägt beides. Rein deklarativ, keine Laufzeitänderung. Ob der
  Anlege-Ablauf bestehender Direktverbindungs-Instanzen dadurch berührt wird, ist unverifiziert;
  die Entscheidung Schwestermodul ja/nein (wie WPModbusHubGateway) liegt bei Dietmar.

## 0.77.0-beta.10 (2026-09-18)

- **Log-Rauschen behoben: „Der zu löschende Verdichtungseintrag wurde nicht gefunden"**
  (Screenshot Dietmar, Statusdialog): Die automatische Archiv-Verdichtung setzt eine
  deaktivierte Stufe aktiv auf Typ -1 (löschen), damit alte Regeln verschwinden. Existiert
  keine Regel, warnt Symcon bei jedem Übernehmen für jede Variable — harmlos, aber
  irreführend im Protokoll. Die Warnung wird jetzt nur für diesen Lösch-Fall unterdrückt;
  echte Fehler beim Setzen einer Regel bleiben sichtbar.

## 0.77.0-beta.9 (2026-09-18)

- **Fix: `parentRequirements` fehlte für den Symbox-Gateway-Modus** (MeterHub-Fund, live gegen
  den Solarpark verifiziert): Symcons natives „ModBus Gateway"-Modul implementiert die
  Splitter-Schnittstelle `{E310B701-4AE7-458E-B618-EC13A1A6F6A8}` (dieselbe GUID, die wir
  bereits als `DataID` in `SendDataToParent()` verwenden). Ohne diesen Eintrag in
  `InverterHub/module.json` zeigt die Symcon-Konsole gar keine Verbindungsmöglichkeit zu einem
  passenden Gateway an, unabhängig davon, ob eines existiert — genau das von einem
  Beta-Tester bei MeterHub gemeldete „will keine Verbindung aufbauen". Jetzt ergänzt:
  `"parentRequirements": ["{E310B701-4AE7-458E-B618-EC13A1A6F6A8}"]`. Rein deklarativ, keine
  Laufzeitänderung, keine Auswirkung auf bestehende Direktverbindungs-Instanzen — eine Instanz
  wird künftig über das 🔌-Symbol am Kopf der Instanzkonfiguration manuell an ein natives
  Gateway angebunden, keine Sonderfunktion nötig.

## 0.77.0-beta.8 (2026-09-18)

- **Fix: `ForwardToGateway()` konnte gepackte Registerbytes lautlos verschlucken**
  (MeterHub-Fund 18.09.2026): rohe Registerbytes (z. B. `0xFFFF`) sind meist kein gültiges
  UTF-8, `json_encode()` scheitert dabei **still** (liefert `false` statt Fehler/Warnung) —
  ohne Gegenmaßnahme wäre ein solcher Schreibwert unbemerkt gar nicht verschickt worden.
  `Data` wird jetzt vor dem `json_encode()` base64-kodiert, zusätzlich bricht
  `ForwardToGateway()` bei einem `json_encode()`-Fehlschlag sauber mit `false` ab statt einen
  kaputten String zu senden. Regressionstest `.tools/test-gateway-client.php` um einen
  Testfall mit `0xFFFF` (statt eines zufällig UTF-8-verträglichen Werts) erweitert, der den
  Fehler zuverlässig fängt. Betrifft ausschließlich den ohnehin als ungetestet markierten
  Symbox-Gateway-Schreibpfad.

## 0.77.0-beta.7 (2026-09-18)

- **Symbox-Gateway-Lesepfad implementiert (SUITE.md 9j):** `IHUB_ModbusGatewayClient` liest
  jetzt echt über `SendDataToParent()`/`ForwardData()`, nach dem von MeterHub direkt am Rohcode
  des offiziellen SymconBC-Referenzmoduls (`EM24-DIN`) verifizierten Payload-Schema
  (`Function`/`Address`/`Quantity`/`Data` als JSON, Antwort roh mit FC+ByteCount-Präfix,
  danach 16-Bit-Register big-endian). Neue öffentliche `ForwardToGateway()`-Methode am
  Hauptmodul, da `SendDataToParent()` in der IPSModule-Basisklasse `protected` ist und von der
  Client-Hilfsklasse nicht direkt aufgerufen werden kann. Regressionstest
  `.tools/test-gateway-client.php`. Der Schreibpfad (`writeSingle`/`writeMultiple`, FC6/FC16)
  ist weiterhin eine **ungetestete Ableitung** aus demselben Schema — im SymconBC-
  Referenzmodul gibt es dafür kein Beispiel, es ist ein reiner Lese-Zähler. Formular und Log
  weisen weiterhin klar darauf hin. Bewusst KEIN `ConnectParent()` in `Create()` ergänzt — das
  würde jede der ~240 bestehenden Instanzen zwingen, einen nativen Gateway-Parent im
  Objektbaum zu haben, und damit den bisherigen Direktverbindungs-Betrieb brechen.

## 0.77.0-beta.6 (2026-09-18)

- **Fassade für Symbox-Gateway-Anbindung ergänzt (SUITE.md 9j, noch nicht funktionsfähig):**
  neue Property „Verbindungsweg" (Direkt/Symbox-Gateway) im Panel „Verbindung".
  `GetModbusClient()` wählt danach `IHUB_ModbusTcpClient` (bisheriger Weg) oder die neue
  `IHUB_ModbusGatewayClient` — dieselben vier Methoden (`readHolding`/`readInput`/
  `writeSingle`/`writeMultiple`), damit Treiber unverändert bleiben. Mit MeterHub/ChargerHub
  abgestimmtes gemeinsames Interface für die künftige `SendDataToParent()`/`ForwardData()`-
  Anbindung an den eingebauten RS485-Port. Der Gateway-Client ist bewusst nur ein Stub (liefert
  `null`/`false` + einmaligen Log-Hinweis) — das native `ForwardData()`-Payload-Schema ist
  nirgends öffentlich dokumentiert, wird erst mit echter Symbox-Hardware oder einer
  Forum-Antwort geklärt. Formular warnt deutlich, dass „Symbox-Gateway" aktuell keine Werte
  liefert; externe RTU-zu-TCP-Gateways funktionieren unverändert über „Direkt".

## 0.77.0-beta.5 (2026-09-17)

- **Plausibilitätsschutz für SOC/SOH ergänzt** (Folgefund Stefan/somm, SolarEdge): Batterie-
  Ladezustand und -Gesundheit sind immer 0–100 % — ein einzelner Lesezyklus außerhalb dieser
  Grenze wird jetzt verworfen (alter Stand bleibt stehen), statt als Ausreißer ins Archiv zu
  gelangen. Betrifft nur Idents, die auf `_soc`/`_soh` enden (Steuer-Sollwerte wie
  `ctl_soc_min`/`ctl_soc_max` sind nicht betroffen). Regressionstest
  `.tools/test-percent-guard.php`. Für die von Stefan zusätzlich gemeldeten PV-Leistungs-
  Abweichungen fehlt noch eine belastbare Grenze (Leistung skaliert mit der Anlagengröße,
  ein fester Wert würde bei anderen Nutzern echte Werte verwerfen) — hier warten wir auf
  weitere Details.

Ältere Versionen: [CHANGELOG-Archiv.md](CHANGELOG-Archiv.md)
