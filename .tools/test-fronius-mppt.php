<?php
// Fronius Model 160: Speicher- und PV-Module nach IDStr zuordnen (GEN24 vs. Verto Plus).
require_once __DIR__ . '/../libs/IHUB_InverterDriverInterface.php';
require_once __DIR__ . '/../libs/IHUB_FroniusDriver.php';

$mb = new class { public function u16($r, $o) { return $r[$o] ?? 0; } };
$block = function (array $names) {
    $r = array_fill(0, 8 + 20 * count($names), 0);
    foreach ($names as $n => $name) {
        foreach (array_values(unpack('n8', str_pad($name, 16, "\0"))) as $i => $w) {
            $r[8 + $n * 20 + 1 + $i] = $w;
        }
    }
    return $r;
};
$m = new ReflectionMethod('IHUB_FroniusDriver', 'mpptLayout');
$drv = (new ReflectionClass('IHUB_FroniusDriver'))->newInstanceWithoutConstructor();

$fails = 0;
$cases = [
    'Verto Plus (Forum 144121 #319)' => [['MPPT 1', 'MPPT 2', 'MPPT 3', 'StCha 4', 'StDisCha 5'], [[0, 1, 2], 3, 4]],
    'GEN24 Hybrid'                   => [['MPPT 1', 'MPPT 2', 'StCha 3', 'StDisCha 4'], [[0, 1], 2, 3]],
    'ohne Namen, 4 Module'           => [['', '', '', ''], [[0, 1], 2, 3]],
    'ohne Speicher, 2 Module'        => [['MPPT 1', 'MPPT 2'], [[0, 1], null, null]],
];
foreach ($cases as $label => [$names, $want]) {
    $r = $block($names);
    $got = $m->invoke($drv, $mb, $r, count($r));
    $ok = $got === $want;
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok ? '' : ' ' . json_encode($got)) . "\n";
    $fails += $ok ? 0 : 1;
}
exit($fails ? 1 : 0);
