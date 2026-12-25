<?php
// GoodWe: Gesamt-SOC bei fehlender zweiter Batterie (Fund 22.11.2026: eine Batterie mit 62 % zeigte 31 %, weil die abwesende
// Batterie 2 als 0 % mitgemittelt wurde, sobald die Gruppe "Batterie 2" an war).
$fail = 0;
function ok($c, $m) { global $fail; if ($c) { echo "  ok   $m\n"; } else { echo "  FAIL $m\n"; $fail++; } }
require_once __DIR__ . '/ih-source.inc.php';
$src = ih_source();
if (!preg_match('/(class IHUB_GoodweDriver implements IHUB_InverterDriverInterface\s*\{.*?\n\})\n\n\/\/ -{20,}\n\/\/ IHUB_SungrowDriver/s', $src, $m)) { echo "FAIL Treiberklasse nicht gefunden\n"; exit(1); }
define('VARIABLETYPE_FLOAT', 2); define('VARIABLETYPE_INTEGER', 1);
interface IHUB_InverterDriverInterface {}
eval($m[1]);
ok(IHUB_GoodweDriver::totalSoc(62, 0, false) === 62, 'eine Batterie (Batterie 2 abwesend): 62 % bleiben 62 %, nicht 31 %');
ok(IHUB_GoodweDriver::totalSoc(62, 0, true) === 31, 'zwei vorhandene Batterien: Mittelwert (Batterie 2 wirklich bei 0 %)');
ok(IHUB_GoodweDriver::totalSoc(80, 60, true) === 70, 'zwei Batterien: Mittelwert 70 %');
ok(IHUB_GoodweDriver::totalSoc(81, 60, true) === 71, 'Mittelwert wird gerundet');
// Der Treiber entscheidet über Anwesenheit an der Spannung (BMS 47924 oder DSP 35262), nicht an der Gruppe allein.
ok(strpos($src, "\$hub->SetVarInt('soc', self::totalSoc(\$soc1, \$soc2, \$bat2Active && \$v2 > 0));") !== false, 'readFast übergibt Anwesenheit: Gruppe an UND Spannung der zweiten Batterie > 0');
ok(strpos($src, '$mb->u16($bms, 24)') !== false && strpos($src, '$mb->u16($bat2blk, 0)') !== false, 'Anwesenheit aus BMS-Spannung 47924 oder DSP-Spannung 35262');
// Fehlt der BMS-Block, wird kein Ladestand geschrieben (sonst 0 % im Archiv, Fund ArchivDoktor 25.12.2026)
ok(preg_match_all('/if \(\$bms !== null\) \{\s*\$hub->SetVarInt\(\'(soc|bat1_soc|bat2_soc)\'/', $src) === 3, 'soc, bat1_soc und bat2_soc werden nur mit BMS-Block geschrieben');
// Leistung: Lesefehler (Höherwort verrutscht) wird verworfen, Grenze = 3 × Nennleistung des Geräts (dev_rated_w)
class PHub { public $v = []; public $out = []; public $rated = 0; function GetVarInt($i) { return $i === 'dev_rated_w' ? $this->rated : 0; } function SetVarFloat($i, $x) { $this->v[$i] = $x; } function NoteOutlier($i, $x, $l) { $this->out[] = [$i, $x, $l]; } }
$d = new IHUB_GoodweDriver; $rm = new ReflectionMethod($d, 'setPower');
$h = new PHub; $h->rated = 29900; $rm->invoke($d, $h, 'bat_total_pwr', 8430365.0);
ok($h->v === [] && count($h->out) === 1 && $h->out[0][2] === 89700, '8.430.365 W bei 29,9 kW Nennleistung: verworfen (Grenze 89,7 kW), alter Stand bleibt');
$h = new PHub; $h->rated = 29900; $rm->invoke($d, $h, 'bat_total_pwr', -22000.0); $rm->invoke($d, $h, 'ac_power', 29000.0);
ok($h->v['bat_total_pwr'] === -22000.0 && $h->v['ac_power'] === 29000.0 && $h->out === [], 'echte Werte (Netzladen 22 kW, 29 kW) werden geschrieben');
$h = new PHub; $h->rated = 29900; $rm->invoke($d, $h, 'bat_total_pwr', -89700.0);
ok($h->v['bat_total_pwr'] === -89700.0, 'genau auf der Grenze: noch gültig');
$h = new PHub; $h->rated = 0; $rm->invoke($d, $h, 'bat_total_pwr', 8430365.0);
ok($h->v['bat_total_pwr'] === 8430365.0 && $h->out === [], 'Nennleistung noch nicht gelesen: keine Grenze, nichts verworfen');
$h = new PHub; $h->rated = 29900; $rm->invoke($d, $h, 'bat_total_pwr', 3000000.0); $rm->invoke($d, $h, 'bat_total_pwr', -3000000.0);
ok($h->v === [] && count($h->out) === 2, 'auch negative Ausreißer werden verworfen');
ok(strpos($src, "\$this->setPower(\$hub, 'bat_total_pwr', (float)(\$b1p + \$b2p));") !== false && strpos($src, "\$this->setPower(\$hub, 'ac_power',") !== false, 'bat_total_pwr, bat1_pwr, bat2_pwr und ac_power laufen über setPower');
echo $fail === 0 ? "ALLES OK\n" : "$fail FEHLER\n"; exit($fail === 0 ? 0 : 1);
