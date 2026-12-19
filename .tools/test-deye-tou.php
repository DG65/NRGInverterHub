<?php
/**
 * Deye-Zeitfensterweg (IHUB_RemoteDeyeTou, 0.99.0) gegen ein nachgebildetes Gerät nach Herstellerdokument, nicht nach Messung.
 *   php .tools/test-deye-tou.php     # 0 = alle Prüfungen bestanden
 */
require_once __DIR__ . '/ref/harness.php';
require_once __DIR__ . '/../libs/IHUB_RemoteDeyeTou.php';
IHUB_RemoteControl::$noWait = true;
IHUB_RemoteDeyeTou::$readRetryPauseUs = 0;

$fail = 0;
function ok($c, $m) { global $fail; echo ($c ? 'OK   ' : 'FAIL ') . $m . "\n"; if (!$c) { $fail++; } }

class SimTou extends RefMb
{
    public function __construct()
    {
        parent::__construct(1);
        for ($a = 0; $a <= 700; $a++) { $this->regs[3][$a] = 0; }
        $this->regs[3][0] = 0x0500; $this->regs[3][20] = 0xD4C0; $this->regs[3][21] = 1;   // 120000 x 0,1 W = 12 kW
        $this->put(63, 0x0A09);                    // 09 Uhr -> Fenster 2 (08-12)
        $this->put(111, 1); $this->put(117, 20); $this->put(128, 40); $this->put(146, 0x0100);
        foreach ([100, 500, 900, 1300, 1700, 2100] as $i => $t) { $this->put(148 + $i, $t); $this->put(154 + $i, 5000); $this->put(166 + $i, 50); $this->put(172 + $i, 2); }
        $this->put(587, 5120); $this->put(588, 63);
    }
    public function put(int $a, int $v): void { $this->regs[3][$a] = $v; }
    public function get(int $a): int { return $this->regs[3][$a]; }
    public function writeMultiple($start, $values) { $this->lastError = ''; foreach (array_values($values) as $i => $v) { $this->regs[3][$start + $i] = $v; } $this->writes[] = [(int)$start, array_values($values)]; return true; }
    public function writeSingle($r, $v) { throw new RuntimeException('FC06 ist bei Deye nicht freigegeben'); }
}
class TouHub
{
    public $state = ''; public $vars = []; public $dry = false; public $log = [];
    public function GetPropBool($n) { return $n === 'DeyeTouDryRun' && $this->dry; }
    public function LogDryRun(array $l): void { $this->log = $l; }
    public function GetDeyeTouState(): string { return $this->state; }
    public function SetDeyeTouState(string $s): void { $this->state = $s; }
    public function GetVarInt($i) { return $this->vars[$i] ?? 0; }
}
function send($a, $mb, int $mode, int $watts = 0, int $socMin = 0, int $socMax = 0): array
{
    $n = count($mb->writes);
    $req = ['mode' => $mode, 'watts' => $watts, 'gridCharge' => 0, 'socMin' => $socMin, 'socMax' => $socMax, 'failsafeSec' => 0, 'ext' => []];
    $done = IHUB_RemoteControl::apply($a, $mb, $req, null, 0, $err);
    return [$done, $err, array_column(array_slice($mb->writes, $n), 0)];
}

foreach ([0x0500 => 0x0500, 0x0005 => 0x0500, 0x0600 => 0x0600, 0x0601 => 0x0600, 0x0006 => 0x0600] as $raw => $type) {
    ok(IHUB_RemoteDeyeTou::deviceType($raw) === $type, sprintf('Gerätetyp 0x%04X erkannt', $raw));
}
foreach ([0, 0x0003, 0x0200, 0x0300, 0x0800] as $raw) {
    ok(IHUB_RemoteDeyeTou::deviceType($raw) === null, sprintf('Gerätetyp 0x%04X abgelehnt', $raw));
}
$mbx = new SimTou(); $mbx->put(0, 0x0005); $hx = new TouHub();
[$d, $e] = send(new IHUB_RemoteDeyeTou($hx), $mbx, 2, 5120);
ok($d && $mbx->get(174) === 3 && $mbx->get(128) === 100, "Typ 0x0005: Netzladen wie 0x0500 (NV-Spannung) $e");

// Probelauf: nichts senden, Befehle melden, Zustand und Sicherung unberührt (auch mit altem, halb eingerichtetem Zustand)
$mbd = new SimTou(); $hd = new TouHub(); $hd->dry = true; $ad = new IHUB_RemoteDeyeTou($hd);
$hd->state = $old = (string)json_encode(['setup' => true, 'mode' => 0, 'slot' => 2, 'backup' => [148 => 2305, 166 => 33], 'written' => [148 => 100, 166 => 50]]);
$regsBefore = $mbd->regs[3];
[$d, $e] = send($ad, $mbd, 2, 5120);
ok($d && $mbd->writes === [] && $mbd->regs[3] === $regsBefore && $hd->state === $old, "Probelauf sendet nichts $e");
ok(count(preg_grep('/register 174 = 3 /', $hd->log)) === 1 && count(preg_grep('/register 148 = 0 /', $hd->log)) === 1, 'Probelauf meldet Register und Wert');
$hd->log = [];
ok($ad->restore($mbd, $e) && $mbd->writes === [] && $hd->state === $old && count(preg_grep('/register 148 = 2305 /', $hd->log)) === 1, 'Probelauf Zurückschreiben nur gemeldet, Sicherung bleibt');

$mb = new SimTou(); $before = $mb->regs[3]; $hub = new TouHub(); $a = new IHUB_RemoteDeyeTou($hub);
[$d, $e] = send($a, $mb, 0);
ok($d, "Einrichten gelingt $e");
ok([$mb->get(148), $mb->get(149), $mb->get(153)] === [0, 400, 2000], 'sechs feste Fenster');
ok($mb->get(146) === 0x01FF && $mb->get(130) === 1, 'TOU alle Tage an (Bit8 bleibt), Netzladen frei');
ok($mb->get(154) === 5000 && $mb->get(166) === 20 && $mb->get(172) === 2, 'Leistung begrenzt, neutral = Low-Batt-SOC, Generator-Bit bleibt');
[$d, , $w] = send($a, $mb, 0);
ok($d && $w === [], 'gleicher Befehl: kein Schreibzugriff');
[$d, $e, $w] = send($a, $mb, 2, 5120);
ok($d && $mb->get(174) === 3 && $mb->get(168) === 100 && $mb->get(128) === 100, "Netzladen: nur Fenster 2, 100 A $e");
ok($mb->get(172) === 2 && $mb->get(166) === 20, 'andere Fenster unverändert');
[, , $w] = send($a, $mb, 2, 5180);
ok($w === [], 'Abweichung bis 2 A: kein Schreibzugriff');
send($a, $mb, 1);
ok($mb->get(168) === 63 && $mb->get(174) === 2, 'Halten: SOC = aktueller SOC, Netzladen aus');
$mb->put(588, 70); [, , $w] = send($a, $mb, 1);
ok($w === [] && $mb->get(168) === 63, 'Halten wird nicht nachgeführt');
send($a, $mb, 2, 5120);
$mb->put(63, 0x0A0C);                       // 12 Uhr -> Fenster 3
$n = count($mb->writes); $a->maintain($mb, ['available' => true, 'version' => 2, 'status' => 1], $e);
ok($mb->get(174) === 2 && $mb->get(168) === 20 && count($mb->writes) > $n, 'Fensterwechsel: altes Fenster neutral');
$n = count($mb->writes); $a->maintain($mb, ['available' => true, 'version' => 2, 'status' => 1], $e);
ok(count($mb->writes) === $n, 'danach Ruhe');
ok(!in_array(178, array_column($mb->writes, 0), true), 'Register 178 nie');
$mb->put(148, 100); [$d, , $w] = send($a, $mb, 1);
ok(!$d && $w === [], 'am Gerät geänderte Zeiten: abgelehnt');
$mb->put(148, 0);
$ok = $a->restore($mb, $e);
$same = true; foreach (array_merge([128, 130, 146], range(148, 159), range(166, 177)) as $r) { $same = $same && $mb->get($r) === $before[$r]; }
ok($ok && $same && $hub->state === '', 'Ausschalten stellt den alten Zeitplan her');
[$d, , $w] = send($a, $mb, 2, -1000);
ok(!$d && $w === [], 'Entladen abgelehnt');
$mb->put(111, 0); [$d, , $w] = send($a, $mb, 1);
ok(!$d && $w === [], 'Betrieb nach Spannung: abgelehnt');
$mb->put(111, 1); $mb->put(0, 0x0300); [$d, , $w] = send($a, $mb, 1);
ok(!$d && $w === [], 'einphasig: abgelehnt');
$mb = new SimTou(); $mb->put(0, 0x0600); $mb->put(587, 4000); $a = new IHUB_RemoteDeyeTou(new TouHub());
$mb->put(154, 18480);
send($a, $mb, 2, 8000);
ok($mb->get(128) === 20 && $mb->get(154) === 1200, 'HV: 400 V und Leistung in 10 W');
$mb = new SimTou(); $mb->noRead = [1100];
$c = (new IHUB_RemoteDeye())->capability($mb);
ok($c !== null && $c['available'] === false, '1100 mit Ausnahme, Register 0 antwortet: Fernmodus nicht vorhanden');
$mb->silent = true;
ok((new IHUB_RemoteDeye())->capability($mb) === null, 'keine Antwort bleibt keine Antwort');
// Leistung je Fenster, Abschalt-SOC, Zurücklesen beim Wiederherstellen (seit 0.99.4)
$mb = new SimTou(); $mb->put(154, 12000); $mb->put(155, 0); $mb->put(156, 18480); $mb->put(115, 25);
send(new IHUB_RemoteDeyeTou(new TouHub()), $mb, 0);
ok([$mb->get(154), $mb->get(155), $mb->get(156)] === [12000, 8000, 8000], '12000 W bleibt, 0 und 18480 werden gesetzt');
ok($mb->get(166) === 26, 'SOC je Fenster über der Abschaltschwelle');
class SimStuck extends SimTou
{
    public function writeMultiple($start, $values) { if ($start === 149 && $this->stuck) { $this->writes[] = [149, $values]; return true; } return parent::writeMultiple($start, $values); }
    public $stuck = false;
}
$mb = new SimStuck(); $hs = new TouHub(); $as = new IHUB_RemoteDeyeTou($hs);
send($as, $mb, 0);
$mb->stuck = true;
ok(!$as->restore($mb, $e) && $hs->state !== '' && strpos($e, '149') !== false, "Zurücklesen: nicht übernommen, Sicherung bleibt ($e)");
$as->restore($mb, $e); $as->restore($mb, $e); $n = count($mb->writes); $as->restore($mb, $e);
ok(count($mb->writes) === $n && $hs->state !== '', 'nach drei Versuchen kein weiteres Schreiben');
$mb->put(149, 500);
ok($as->restore($mb, $e) && $hs->state === '', 'von Hand korrigiert: Sicherung wird aufgelöst');

// Zurückschreiben nur, was noch von uns stammt (seit 0.99.9)
$mb = new SimTou(); $hm = new TouHub(); $am = new IHUB_RemoteDeyeTou($hm);
send($am, $mb, 0);
$st = json_decode($hm->state, true);
ok(($st['written'][149] ?? null) === 400 && ($st['written'][148] ?? null) === 0, 'Sicherung merkt die eigenen Werte');
$mb->put(149, 530); $mb->put(155, 1000);                 // am Gerät nach dem Einrichten verstellt
$mb->put(148, 0);
ok($am->restore($mb, $e) && $hm->state === '', "Fremdes bleibt stehen, Sicherung aufgelöst $e");
ok($mb->get(149) === 530 && $mb->get(155) === 1000, 'Fremd geänderte Register unangetastet');
ok($mb->get(148) === 100 && $mb->get(150) === 900, 'eigene Register zurückgeschrieben');
$ms = new SimTou(); $hl = new TouHub(); $al = new IHUB_RemoteDeyeTou($hl);
send($al, $ms, 0);
$leg = json_decode($hl->state, true); unset($leg['written']); $hl->state = (string)json_encode($leg);   // Sicherung aus 0.99.0 bis 0.99.8
$ms->writes = [];
ok($al->restore($ms, $e) && $ms->writes === [] && $hl->state === '' && count($hl->log) === 1, 'Sicherung ohne Angabe: nichts zurückgeschrieben, gemeldet');

// Probelauf im Fernmodus 1100 (seit 0.99.5)
$mb = new SimTou(); $hr = new TouHub(); $hr->dry = true;
$cap = ['available' => true, 'version' => 1, 'status' => 0, 'ratedW' => 12000];
$done = IHUB_RemoteControl::apply(new IHUB_RemoteDeye($hr), $mb, ['mode' => 2, 'watts' => 3000, 'gridCharge' => 0, 'socMin' => 0, 'socMax' => 0, 'failsafeSec' => 0, 'ext' => []], $cap, 0, $e);
ok($done && $mb->writes === [] && count(preg_grep('/register 1100 = 1$/', $hr->log)) === 1, "Probelauf Fernmodus sendet nichts $e");

// über den Treiber: Auswahl des Adapters, Einrichten im langsamen Zyklus, Zurückschreiben
$drv = new IHUB_DeyeDriver();
$mb = new SimTou(); $mb->noRead = [1100]; $before = $mb->regs[3];
$hub = new RefHub(['DeyeTouManage' => false]);
$drv->readSlow($mb, $hub);
ok($mb->writes === [] && $hub->vars['rc_available'][1] === false, 'Option aus: nichts geschrieben, keine Fernsteuerung');
$hub = new RefHub(['DeyeTouManage' => true]);
$drv->readSlow($mb, $hub);
ok($hub->vars['rc_version'][1] === 2 && $hub->vars['rc_discharge'][1] === false && $hub->vars['rc_failsafe_decl_sec'][1] === 14400, 'Option an: Zeitfenster-Fähigkeit gemeldet');
$hub->seed['rc_version'] = 2;
$drv->readSlow($mb, $hub);
ok($mb->get(149) === 400 && $hub->touState !== '', 'langsamer Zyklus richtet die Fenster ein');
$hub->props['DeyeTouManage'] = false;
$drv->readSlow($mb, $hub);
ok($mb->get(149) === $before[149] && $mb->get(146) === $before[146] && $hub->touState === '', 'Option aus: alter Zeitplan zurück');
ok(!in_array(1100, array_column($mb->writes, 0), true), 'nie nach 1100 geschrieben');
$sent = 0; foreach ($mb->writes as $w) { $sent += count((array)$w[1]); }
ok($sent > 0 && ($hub->vars['deye_write_count'][1] ?? 0) === $sent, "Schreibzähler zählt jedes Register ($sent)");

// Register 1100 liest 0xFFFF (seit 0.99.8): Funktion vorhanden, nie eingeschaltet (Akkudoktor-Thread, Firmware 1151/1172)
$mb = new SimTou(); $mb->put(1100, 0xFFFF);
$hub = new RefHub(['DeyeTouManage' => false]); $drv->readSlow($mb, $hub);
ok($hub->vars['rc_available'][1] === true && $hub->vars['rc_version'][1] === 1 && $hub->vars['rc_status'][1] === 0 && $hub->vars['rc_active'][1] === false && $hub->vars['rc_discharge'][1] === true && $mb->writes === [], '1100 = 0xFFFF, Option aus: Fernmodus vorhanden, aus, nichts geschrieben');
$hub = new RefHub(['DeyeTouManage' => true]); $drv->readSlow($mb, $hub);
ok($hub->vars['rc_version'][1] === 1 && $hub->vars['rc_discharge'][1] === true, '1100 = 0xFFFF, Option an, Weg noch unbekannt: Fernmodus bevorzugt');
$hub = new RefHub(['DeyeTouManage' => true]); $hub->seed['rc_version'] = 2; $drv->readSlow($mb, $hub);
ok($hub->vars['rc_version'][1] === 2 && $hub->vars['rc_discharge'][1] === false && !in_array(1100, array_column($mb->writes, 0), true), '1100 = 0xFFFF, Zeitfensterweg läuft schon: bleibt dort, nie nach 1100 geschrieben');
$mb = new SimTou(); $mb->put(1100, 0x0500); $hub = new RefHub(['DeyeTouManage' => true]); $drv->readSlow($mb, $hub);
ok($hub->vars['rc_version'][1] === 2, '1100 = 0x0500: nicht vorhanden, Zeitfenster');
$mb = new SimTou(); $mb->put(1100, 7); $hub = new RefHub(['DeyeTouManage' => false]); $drv->readSlow($mb, $hub);
ok($hub->vars['rc_available'][1] === false, '1100 = 7: ungültiger Wert, nicht vorhanden');

// Verlorene Antworten des Sticks (seit 0.99.7): Lesen wird wiederholt, die Meldung nennt das Register
class SimFlaky extends SimTou
{
    public $failOnce = [];
    public function readHolding($a, $n) { if (!empty($this->failOnce[$a])) { $this->failOnce[$a]--; return null; } return parent::readHolding($a, $n); }
}
$mb = new SimFlaky(); $mb->failOnce = [0 => 1, 146 => 2, 117 => 2, 587 => 1];
$t = new IHUB_RemoteDeyeTou(new TouHub());
$c = $t->prepare($mb, []);
ok(isset($c['regs']) && $t->validate(['mode' => 0], $c) === '', 'ein paar verlorene Antworten: Einstellungen werden trotzdem gelesen');
$mb = new SimFlaky(); $mb->failOnce = [117 => 99];
$c = $t->prepare($mb, []);
$msg = $t->validate(['mode' => 0], $c);
ok(!isset($c['regs']) && ($c['failedReg'] ?? 0) === 117 && strpos($msg, '117') !== false, "dauerhaft kein Register 117: nichts geschrieben, Meldung nennt es ($msg)");
$mb = new SimFlaky(); $mb->failOnce = [0 => 99];
$c = $t->prepare($mb, []);
ok(($c['failedReg'] ?? -1) === 0 && $t->capabilityError($t->capability($mb)) !== '' && strpos($t->capabilityError($t->capability($mb)), '(register 0)') !== false, 'Gerät antwortet gar nicht: Meldung nennt Register 0');
exit($fail ? 1 : 0);
