<?php
// Zu kurze Modbus-Antwort = Lesefehler (null), nicht "fehlende Register sind 0". Fund ArchivDoktor 25.12.2026.
$src = file_get_contents(__DIR__ . '/../libs/IHUB_ModbusTcpClient.php');
$ok = preg_match_all('/return \$this->complete\(\$this->sync\(\$this->reader\)->read(Holding|Input)\(/', $src) === 2;
require_once __DIR__ . '/../libs/IHUB_ModbusTcpClient.php';
$m = new ReflectionMethod('IHUB_ModbusTcpClient', 'complete');
$m->setAccessible(true);
$c = (new ReflectionClass('IHUB_ModbusTcpClient'))->newInstanceWithoutConstructor();
$ok = $ok && $m->invoke($c, [1, 2], 3) === null && $m->invoke($c, [1, 2, 3], 3) === [1, 2, 3] && $m->invoke($c, null, 3) === null;
echo $ok ? "ALLES OK\n" : "FAIL\n";
exit($ok ? 0 : 1);
