<?php
/**
 * Deye: Netzleistung/Netzstrom und mpptPowerIDs-Rückfall (0.97.4, Fund Dashboard-Sitzung 02.12.2026).
 *   php .tools/test-deye-grid.php    # 0 = alle Pruefungen bestanden
 */
require_once __DIR__ . '/ref/harness.php';

// Nachgebildeter Objektbaum: eine Instanz (ID 1) mit Variablen direkt darunter
$GLOBALS['TREE'] = [];
function IPS_GetChildrenIDs($p) { return $p === 1 ? array_values(array_map(function ($v) { return $v[0]; }, $GLOBALS['TREE'])) : []; }
function IPS_GetObject($id) { foreach ($GLOBALS['TREE'] as $ident => $v) { if ($v[0] === $id) { return ['ObjectIdent' => $ident, 'ObjectType' => 2]; } } return ['ObjectIdent' => '', 'ObjectType' => 2]; }

class GfHub extends InverterHub
{
    public $maker = 'solis';
    public function __construct() { $this->InstanceID = 1; }
    public function ReadPropertyString($n) { return $n === 'Manufacturer' ? $this->maker : 'ems'; }
    public function ReadAttributeString($n) { return ''; }
    public function ReadPropertyBoolean($n) { return false; }
    public function ReadPropertyInteger($n) { return 0; }
}
function idents(array $names): void { $GLOBALS['TREE'] = []; $i = 100; foreach ($names as $n) { $GLOBALS['TREE'][$n] = [$i++]; } }
function fn_ids(string $maker, array $names): array
{
    idents($names);
    $h = new GfHub(); $h->maker = $maker;
    return $h->GetFunctions();
}
function idOf(string $ident): int { return $GLOBALS['TREE'][$ident][0]; }

echo "Deye: Register 613-615 Ströme, 619 grid_total, 625 meter_total\n";
$d = new IHUB_DeyeDriver; $mb = new RefMb(1); $mb->auto = 'pos';
$mb->set(3, 613, [1234, 65336 /* -2,00 A */, 50, 700, 800, 900, 2400]); $mb->set(3, 625, [1500]);
$hub = new RefHub(); $d->readFast($mb, $hub);
ref_ok(abs($hub->vars['grid_l1_curr'][1] - 12.34) < 1e-9 && abs($hub->vars['grid_l2_curr'][1] + 2.0) < 1e-9 && abs($hub->vars['grid_l3_curr'][1] - 0.5) < 1e-9, 'Netzströme aus 613-615 in 0,01 A, mit Vorzeichen (nicht die Watt-Werte aus 616-618)');
ref_ok($hub->vars['grid_total'][1] === 2400.0, 'grid_total bleibt Register 619, unverändert im Vorzeichen');
ref_ok($hub->vars['meter_total'][1] === -1500.0, 'meter_total = Register 625 im Vertragsvorzeichen (+ Bezug am Gerät -> − im Vertrag)');
$mb->set(3, 625, [65036]); $hub = new RefHub(); $d->readFast($mb, $hub);
ref_ok($hub->vars['meter_total'][1] === 500.0, 'Einspeisung am Gerät (−500 W) = +500 W im Vertrag');
$hub = new RefHub(['GroupGrid' => false]); $d->readFast($mb, $hub);
ref_ok(!isset($hub->vars['meter_total']), 'ohne Gruppe Netz: nichts geschrieben');

echo "Deye: Batterietemperatur 586 mit Offset 1000\n";
foreach ([[1190, 19.0], [1000, 0.0], [850, -15.0], [1253, 25.3]] as [$raw, $want]) {
    $mb = new RefMb(1); $mb->auto = 'pos'; $mb->set(3, 586, [$raw, 5200, 55, 0, 100, 0]);
    $hub = new RefHub(); $d->readFast($mb, $hub);
    ref_ok(abs($hub->vars['bat_temp'][1] - $want) < 1e-9, "Rohwert $raw = $want °C (Offset 1000, nicht Rohwert/10)");
}

echo "GetFunctions: gridPowerID und mpptPowerIDs\n";
$r = fn_ids('deye', ['meter_total', 'pv1_power', 'pv2_power', 'pv1_curr', 'pv2_curr', 'pv1_volt', 'pv2_volt']);
ref_ok($r['gridPowerID'] === idOf('meter_total'), 'Deye: gridPowerID = meter_total');
ref_ok($r['mpptPowerIDs'] === [idOf('pv1_power'), idOf('pv2_power')] && $r['mpptCurrentIDs'] === [idOf('pv1_curr'), idOf('pv2_curr')] && $r['mpptVoltageIDs'] === [idOf('pv1_volt'), idOf('pv2_volt')], 'Deye: ohne mpptN_power zählen die pvN-Werte');
$r = fn_ids('solis', ['mppt1_power', 'pv1_power', 'pv2_power']);
ref_ok($r['mpptPowerIDs'] === [idOf('mppt1_power')], 'mit mpptN_power: keine Mischung mit pvN');
$r = fn_ids('growatt', ['pv1_power']);
ref_ok($r['mpptPowerIDs'] === [idOf('pv1_power')] && $r['gridPowerID'] === 0, 'Growatt: pv1_power, ohne Zähler keine gridPowerID');
$r = fn_ids('foxess', []);
ref_ok($r['mpptPowerIDs'] === [], 'ohne pvN/mpptN: leer');

ref_finish('Deye Netz und MPPT');
