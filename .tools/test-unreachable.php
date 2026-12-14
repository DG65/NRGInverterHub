<?php
/**
 * Pruefstand "Geraet nicht erreichbar": echter ReadFast() gegen einen geschlossenen Port und gegen einen
 * kleinen Modbus-Server (dieselbe Datei mit Argument "server").
 *   php .tools/test-unreachable.php    # 0 = bestanden
 */
if (($argv[1] ?? '') === 'server') {
    $s = stream_socket_server('tcp://127.0.0.1:' . $argv[2]);
    while ($c = @stream_socket_accept($s, 60)) {
        while (($h = fread($c, 12)) !== false && strlen($h) === 12) {
            $q = unpack('ntid/npid/nlen/Cunit/Cfc/naddr/ncount', $h);
            $n = $q['count'] * 2;
            fwrite($c, pack('nnnCCC', $q['tid'], 0, $n + 3, $q['unit'], $q['fc'], $n) . str_repeat("\x00", $n));
        }
        fclose($c);
    }
    exit(0);
}
class IPSModule
{
    public $InstanceID = 0, $props = [], $attrs = [], $buf = [], $log = [], $status = 102;
    public function __construct($id = 0) { $this->InstanceID = $id; }
    public function ReadPropertyString($n) { return (string)($this->props[$n] ?? ''); }
    public function ReadPropertyBoolean($n) { return (bool)($this->props[$n] ?? false); }
    public function ReadPropertyInteger($n) { return (int)($this->props[$n] ?? 0); }
    public function ReadPropertyFloat($n) { return (float)($this->props[$n] ?? 0); }
    public function ReadAttributeString($n) { return (string)($this->attrs[$n] ?? ''); }
    public function ReadAttributeBoolean($n) { return (bool)($this->attrs[$n] ?? false); }
    public function ReadAttributeInteger($n) { return (int)($this->attrs[$n] ?? 0); }
    public function WriteAttributeString($n, $v) { $this->attrs[$n] = $v; }
    public function WriteAttributeBoolean($n, $v) { $this->attrs[$n] = $v; }
    public function WriteAttributeInteger($n, $v) { $this->attrs[$n] = $v; }
    public function GetBuffer($k) { return $this->buf[$k] ?? ''; }
    public function SetBuffer($k, $v) { $this->buf[$k] = $v; }
    public function LogMessage($m, $l) { $this->log[] = $m; }
    public function SendDebug($a, $b, $c) { }
    public function SetStatus($s) { $this->status = $s; }
    public function SetTimerInterval($n, $v) { }
}
foreach (['KL_MESSAGE' => 10201, 'KL_WARNING' => 10204, 'KL_ERROR' => 10206, 'KL_NOTIFY' => 10203, 'KR_READY' => 10103] as $c => $v) { define($c, $v); }
function IPS_GetChildrenIDs($p) { return []; }
function IPS_SemaphoreEnter($n, $ms) { return true; }
function IPS_SemaphoreLeave($n) { return true; }
require_once dirname(__DIR__) . '/InverterHub/module.php';

$fails = 0;
function check($label, $cond) { global $fails; echo ($cond ? '  ok    ' : '  FEHLT ') . $label . "\n"; if (!$cond) { $fails++; } }
function freePort() { $s = stream_socket_server('tcp://127.0.0.1:0'); $p = (int)substr(strrchr(stream_socket_get_name($s, false), ':'), 1); fclose($s); return $p; }
$count = fn($h, $needle) => count(array_filter($h->log, fn($m) => strpos($m, $needle) !== false));

$port = freePort();
$h = new InverterHub(1);
$h->props = ['Active' => true, 'Manufacturer' => 'goodwe', 'ConnectionType' => 'tcp', 'Host' => '127.0.0.1', 'Port' => $port, 'UnitID' => 247, 'UnitId' => 247, 'IntervalFast' => 5];
$r = $h->ReadFast(); $h->ReadFast();
check('Fehlschlag wird nicht mehr als "ok" gemeldet', mb_strpos($r, '✅') !== 0);
check('zwei Fehlzyklen: Status bleibt 102', $h->status === 102);
$h->ReadFast();
check('dritter Fehlzyklus: Status 201', $h->status === 201);
$h->ReadFast(); $h->ReadFast();
check('nur eine Meldung mit Adresse', $count($h, 'reachable') === 1 && $count($h, '127.0.0.1') >= 1);

$p = proc_open([PHP_BINARY, __FILE__, 'server', (string)$port], [], $pipes);
for ($i = 0; $i < 50 && !($c = @fsockopen('127.0.0.1', $port)); $i++) { usleep(100000); }
if ($c) { fclose($c); }
$r = $h->ReadFast();
check('erster Erfolg: Status zurueck auf 102', $h->status === 102);
check('Rueckkehr einmal gemeldet', $count($h, 'answers again') === 1);
proc_terminate($p); proc_close($p);
$h->ReadFast(); $h->ReadFast();
check('danach zaehlt es wieder von vorn', $h->status === 102);
$h->ReadFast();
check('und erreicht erneut 201', $h->status === 201);
exit($fails ? 1 : 0);
