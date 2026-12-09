<?php
// RCT Turm 2: Variablen werden erst ab zwei Türmen angelegt (RegisterVariables / EnsureDriverVars), Vorhandenes bleibt.
$root = dirname(__DIR__);
$src = file_get_contents("$root/InverterHub/module.php");
$src = str_replace(['private function FindVarByIdent', 'private function RegisterVar(', 'private function RegisterVariables', 'private function PruneForeignObjects', 'private function GetDriver', "__DIR__ . '/", "public function GetVarInt"],
    ['protected function FindVarByIdent', 'protected function RegisterVar(', 'protected function RegisterVariables', 'protected function PruneForeignObjects', 'protected function GetDriver', "'$root/InverterHub/", "public function GetVarInt"], $src);
if (!class_exists('IPSModule')) { class IPSModule { public $InstanceID = 1; } }
eval('?>' . $src);
// private Methoden der Basisklasse sind aus ihr heraus an die Attrappe gebunden, sobald sie protected sind.
class T2Hub extends InverterHub
{
    public $have = []; public $count = -1; public $towers = true;
    public function __construct() { $this->InstanceID = 1; }
    protected function GetDriver() { return new IHUB_RctPowerDriver(); }
    protected function FindVarByIdent($ident) { return isset($this->have[$ident]) ? 100 : 0; }
    protected function RegisterVar(array $def, int $pos) { $this->have[$def[0]] = $pos; }
    protected function PruneForeignObjects(array $valid) { foreach (array_keys($this->have) as $i) { if (!isset($valid[$i])) { unset($this->have[$i]); } } }
    public function GetVarInt(string $ident) { return $ident === 'bat_tower_count' ? $this->count : -1; }
    public function ReadPropertyBoolean($n) { return $n === 'GroupBatTowers' && $this->towers; }
    public function ReadPropertyInteger($n) { return 0; }
    public function ReadPropertyString($n) { return $n === 'Manufacturer' ? 'rct_power' : ''; }
    public function register() { $this->RegisterVariables(); }
}
$fail = 0;
function ok($c, $m) { global $fail; echo ($c ? '  ok   ' : '  FAIL ') . "$m\n"; if (!$c) { $fail++; } }
$t2 = IHUB_RctPowerDriver::TOWER2_IDENTS;
$has = fn($h) => count(array_intersect($t2, array_keys($h->have)));

$h = new T2Hub(); $h->register();
ok($has($h) === 0 && isset($h->have['bat_tower_count'], $h->have['bat_soh'], $h->have['bat1_power']), 'neue Instanz: Turm 1 und Anzahl ja, Turm 2 nein');
$h->count = 1; $h->register();
ok($has($h) === 0, 'ein Turm: weiter keine Turm-2-Variablen');
$h->count = 2; $h->EnsureDriverVars(implode(',', $t2));
ok($has($h) === 5, 'zwei Türme: alle fünf werden nachträglich angelegt');
$full = new T2Hub(); $full->count = 2; $full->register();
$same = true; foreach ($t2 as $i) { $same = $same && $full->have[$i] === $h->have[$i]; }
ok($same, 'nachträglich angelegt an derselben Position wie beim Anwenden');
$h->count = 1; $h->register();
ok($has($h) === 5, 'vorhandene Variablen werden nie gelöscht');
$off = new T2Hub(); $off->towers = false; $off->EnsureDriverVars(implode(',', $t2));
ok($off->have === [], 'Gruppe aus: nichts angelegt');
echo $fail ? "\n$fail FEHLER\n" : "\nALLE BESTANDEN\n";
exit($fail ? 1 : 0);
