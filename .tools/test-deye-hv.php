<?php
// Deye: Hochvolt-Skalierung (Register 0) und 32-Bit-Gesamtzähler.
require_once __DIR__ . '/../libs/IHUB_InverterDriverInterface.php';
require_once __DIR__ . '/../libs/IHUB_RemoteAdapter.php';
require_once __DIR__ . '/../libs/IHUB_RemoteControl.php';
require_once __DIR__ . '/../libs/IHUB_RemoteDeye.php';
require_once __DIR__ . '/../libs/IHUB_RemoteDeyeTou.php';
require_once __DIR__ . '/../libs/IHUB_DeyeDriver.php';

class Mb
{
    public $r = [];
    public function readHolding($a, $n)
    {
        if ($a === 0 && !isset($this->r[0])) { return null; }
        $o = [];
        for ($i = 0; $i < $n; $i++) { $o[] = $this->r[$a + $i] ?? 0; }
        return $o;
    }
    public function u16($b, $i) { return $b[$i]; }
    public function s16($b, $i) { return $b[$i] > 32767 ? $b[$i] - 65536 : $b[$i]; }
}
class Hub
{
    public $v = [];
    public function SetVarBool($i, $x) { $this->v[$i] = $x; }
    public function SetVarInt($i, $x) { $this->v[$i] = $x; }
    public function SetVarFloat($i, $x) { $this->v[$i] = $x; }
    public function GetPropBool($p) { return in_array($p, ['GroupPV', 'GroupBat', 'GroupEnergy'], true); }
    public function GetDeyeTouState() { return ''; }
}

$fails = 0;
$check = function ($label, $want, $got) use (&$fails) {
    $ok = $want === $got;
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok ? '' : ' ' . var_export($got, true)) . "\n";
    $fails += $ok ? 0 : 1;
};
$run = function (?int $type) {
    $mb = new Mb();
    if ($type !== null) { $mb->r[0] = $type; }
    $mb->r += [672 => 120, 673 => 30, 587 => 2640, 590 => 65520];
    $hub = new Hub();
    (new IHUB_DeyeDriver())->readFast($mb, $hub);
    return $hub->v;
};

$hv = $run(0x0006);
$check('HV PV ×10', 1500.0, $hv['pv_total']);
$check('HV Batterieleistung ×10', -160.0, $hv['bat_power']);
$check('HV Batteriespannung 0,1 V', 264.0, $hv['bat_volt']);
$lv = $run(0x0005);
$check('LV PV unverändert', 150.0, $lv['pv_total']);
$check('LV Batterieleistung unverändert', -16.0, $lv['bat_power']);
$check('LV Batteriespannung 0,01 V', 26.4, $lv['bat_volt']);
$none = $run(null);
$check('Register 0 ohne Antwort: kein PV-Wert', false, isset($none['pv_total']));

$mb = new Mb();
$mb->r = [0 => 5, 534 => 15550, 522 => 10, 523 => 1];
$hub = new Hub();
(new IHUB_DeyeDriver())->readSlow($mb, $hub);
$check('PV gesamt', 1555.0, $hub->v['e_pv_total']);
$check('32 Bit, niederes Wort zuerst', 6554.6, $hub->v['e_buy_total']);
$energy = function (int $type, ?int $fw) {
    $mb = new Mb();
    $mb->r = [0 => $type, 534 => 15550, 529 => 12];
    if ($fw !== null) { $mb->r[15] = $fw; }
    $hub = new Hub();
    (new IHUB_DeyeDriver())->readSlow($mb, $hub);
    return [$hub->v['e_pv_total'] ?? null, $hub->v['e_pv_day'] ?? null];
};
$check('HV ab 1098: ganze kWh', [15550.0, 12.0], $energy(6, 0x1098));
$check('HV vor 1098: 0,1 kWh', [1555.0, 1.2], $energy(6, 0x1077));
$check('LV: 0,1 kWh auch bei Firmware 1151', [1555.0, 1.2], $energy(5, 0x1151));
exit($fails ? 1 : 0);
