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
echo $fail === 0 ? "ALLES OK\n" : "$fail FEHLER\n"; exit($fail === 0 ? 0 : 1);
