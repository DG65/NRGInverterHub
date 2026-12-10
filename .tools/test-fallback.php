<?php
/**
 * Prüfstand Steuerhoheit „Extern, EMS als Rückfall“ (Auftrag EMS, 06.12.2026):
 *  1) reine Logik (IHUB_Fallback): Prüfung der Anforderung, Schreiberlaubnis, Protokollliste
 *  2) Modul mit nachgebildetem IPS: Anfordern, Ablauf, vorzeitiges Beenden, geänderte Steuerhoheit, Obergrenze,
 *     Vertragsfelder, Variablen, Ablehnungszähler
 *  3) Quelltext: RequestAction prüft über WriteAllowed(), nie mehr direkt auf 'ems'
 *
 *   php .tools/test-fallback.php    # 0 = alle Prüfungen bestanden
 */

if (!class_exists('IPSModule')) {
    class IPSModule
    {
        public $InstanceID = 0;
        public $props = [];
        public $attrs = [];
        public $log = [];
        public $buf = [];
        public function __construct($id = 0) { $this->InstanceID = $id; }
        public function ReadPropertyString($n) { return (string)($this->props[$n] ?? ''); }
        public function ReadPropertyBoolean($n) { return (bool)($this->props[$n] ?? false); }
        public function ReadPropertyInteger($n) { return (int)($this->props[$n] ?? 0); }
        public function ReadAttributeString($n) { return (string)($this->attrs[$n] ?? ''); }
        public function WriteAttributeString($n, $v) { $this->attrs[$n] = $v; }
        public function GetBuffer($k) { return $this->buf[$k] ?? ''; }
        public function SetBuffer($k, $v) { $this->buf[$k] = $v; }
        public function LogMessage($m, $l) { $this->log[] = [$m, $l]; }
        public function SendDebug($a, $b, $c) { }
    }
}
foreach (['VARIABLETYPE_BOOLEAN' => 0, 'VARIABLETYPE_INTEGER' => 1, 'VARIABLETYPE_FLOAT' => 2, 'VARIABLETYPE_STRING' => 3, 'KR_READY' => 10103, 'KL_NOTIFY' => 10203, 'KL_WARNING' => 10204] as $c => $v) {
    if (!defined($c)) { define($c, $v); }
}
$GLOBALS['VARS'] = [];   // id => [ident, value]
function IPS_GetChildrenIDs($p) { return array_keys($GLOBALS['VARS']); }
function IPS_GetObject($id) { return ['ObjectIdent' => $GLOBALS['VARS'][$id][0], 'ObjectType' => 2]; }
function GetValueInteger($id) { return $GLOBALS['VARS'][$id][1]; }
function SetValueInteger($id, $v) { $GLOBALS['VARS'][$id][1] = $v; }
function GetValueBoolean($id) { return $GLOBALS['VARS'][$id][1]; }
function SetValueBoolean($id, $v) { $GLOBALS['VARS'][$id][1] = $v; }
function SetValueString($id, $v) { $GLOBALS['VARS'][$id][1] = $v; }
function IPS_SemaphoreEnter($n, $ms) { return true; }
function IPS_SemaphoreLeave($n) { return true; }

require_once dirname(__DIR__) . '/InverterHub/module.php';

$fails = 0;
function check($label, $cond, $detail = '')
{
    global $fails;
    if ($cond) { echo "  ok    $label\n"; }
    else { $fails++; echo "  FEHLT $label" . ($detail !== '' ? "  ($detail)" : '') . "\n"; }
}

// ---------------------------------------------------------------- 1) Logik
echo "1) Logik\n";
$now = 1000000;
$A = IHUB_Fallback::AUTHORITY;
check('Anforderung bei passender Steuerhoheit, Grund, Zukunft, innerhalb der Grenze: erlaubt', IHUB_Fallback::validate($A, true, 'Tibber lädt nicht', $now + 3600, $now, 12) === [true, '']);
check('Obergrenze selbst ist erlaubt', IHUB_Fallback::validate($A, true, 'x', $now + 12 * 3600, $now, 12)[0] === true);
check('eine Sekunde über der Obergrenze: abgelehnt', IHUB_Fallback::validate($A, true, 'x', $now + 12 * 3600 + 1, $now, 12)[0] === false);
check('Endzeit jetzt oder früher: abgelehnt', IHUB_Fallback::validate($A, true, 'x', $now, $now, 12)[0] === false && IHUB_Fallback::validate($A, true, 'x', $now - 5, $now, 12)[0] === false);
check('leerer oder nur aus Leerraum bestehender Grund: abgelehnt', IHUB_Fallback::validate($A, true, '   ', $now + 60, $now, 12)[0] === false && IHUB_Fallback::validate($A, true, '', $now + 60, $now, 12)[0] === false);
foreach (['ems', 'external', 'none'] as $other) {
    check("Steuerhoheit '$other': abgelehnt", IHUB_Fallback::validate($other, true, 'x', $now + 60, $now, 12)[0] === false);
}
check('ohne Steuerpunkte: abgelehnt', IHUB_Fallback::validate($A, false, 'x', $now + 60, $now, 12)[0] === false);
check('Obergrenze 0 oder negativ gilt als 1 Stunde', IHUB_Fallback::validate($A, true, 'x', $now + 3600, $now, 0)[0] === true && IHUB_Fallback::validate($A, true, 'x', $now + 3601, $now, -4)[0] === false);
$st = ['since' => $now, 'until' => $now + 100, 'reason' => 'r'];
check('ems schreibt immer', IHUB_Fallback::writeAllowed('ems', [], $now) === true);
check('external und none schreiben nie, auch nicht mit Zustand', IHUB_Fallback::writeAllowed('external', $st, $now + 1) === false && IHUB_Fallback::writeAllowed('none', $st, $now + 1) === false);
check('external_fallback ohne Zustand: gesperrt', IHUB_Fallback::writeAllowed($A, [], $now) === false);
check('external_fallback im Fenster: erlaubt', IHUB_Fallback::writeAllowed($A, $st, $now + 50) === true);
check('external_fallback genau am Ende: gesperrt', IHUB_Fallback::writeAllowed($A, $st, $now + 100) === false);
check('external_fallback vor Beginn: gesperrt', IHUB_Fallback::writeAllowed($A, $st, $now - 1) === false);
check('defekter Zustand wird zu leer', IHUB_Fallback::parse('{kaputt') === [] && IHUB_Fallback::parse('') === [] && IHUB_Fallback::parse('{"since":1}') === []);
check('Grund wird bereinigt und auf 200 Zeichen gekürzt', IHUB_Fallback::cleanReason("  a \n\t b  ") === 'a b' && mb_strlen(IHUB_Fallback::cleanReason(str_repeat('ä', 500))) === 200);
$log = '';
for ($i = 1; $i <= 14; $i++) { $log = IHUB_Fallback::appendLog($log, ['n' => $i]); }
$rl = IHUB_Fallback::readLog($log);
check('Protokoll behält die letzten 10, neueste zuletzt', count($rl) === 10 && $rl[0]['n'] === 5 && $rl[9]['n'] === 14);
$idents = array_column(IHUB_Fallback::vars(), 0);
check('sechs Variablen mit festen Idents', $idents === ['fb_active', 'fb_since', 'fb_until', 'fb_reason', 'ctl_write_denied_count', 'ctl_write_denied_time'], implode(',', $idents));
check('alle Gruppe diag, keine archiviert, keine ein Steuerpunkt', count(array_filter(IHUB_Fallback::vars(), function ($v) { return $v[5] !== 'diag' || $v[4] !== false; })) === 0);

// ---------------------------------------------------------------- 2) Modul
echo "2) Modul\n";
$rc = new ReflectionClass('InverterHub');
$mk = function (string $authority, string $maker = 'goodwe') use ($rc) {
    $GLOBALS['VARS'] = [
        201 => ['fb_active', false], 202 => ['fb_since', 0], 203 => ['fb_until', 0], 204 => ['fb_reason', ''],
        205 => ['ctl_write_denied_count', 0], 206 => ['ctl_write_denied_time', 0],
    ];
    $o = $rc->newInstanceWithoutConstructor();
    $o->InstanceID = 9000;
    $o->props = ['Active' => true, 'Manufacturer' => $maker, 'ControlAuthority' => $authority, 'FallbackMaxHours' => 12];
    return $o;
};
$call = function ($o, string $m, ...$args) use ($rc) { return $rc->getMethod($m)->invoke($o, ...$args); };
$logHas = function ($o, string $needle) { foreach ($o->log as $l) { if (strpos($l[0], $needle) !== false) { return true; } } return false; };

$o = $mk('ems');
check('ems: CanWrite', $o->CanWrite() === true);
$r = $o->RequestFallback('Test', time() + 600);
check('ems: Anforderung abgelehnt, kein Zustand', $r['ok'] === false && ($o->attrs['FallbackState'] ?? '') === '');
check('ems: Ablehnung im Protokoll als Warnung', $logHas($o, 'refused') && $o->log[count($o->log) - 1][1] === KL_WARNING);
$o->props['Active'] = false;
check('ems, aber Instanz deaktiviert: CanWrite false', $o->CanWrite() === false);
$o = $mk('external');
check('external: CanWrite gesperrt, Anforderung abgelehnt', $o->CanWrite() === false && $o->RequestFallback('Test', time() + 600)['ok'] === false);
check('external: wirksame Steuerhoheit bleibt external', $call($o, 'EffectiveAuthority') === 'external');
$o = $mk('external_fallback', 'rct_power');
check('Treiber ohne Steuerpunkte: Anforderung abgelehnt', $o->RequestFallback('Test', time() + 600)['ok'] === false);

$o = $mk('external_fallback');
check('external_fallback ohne Übernahme: CanWrite gesperrt, wirksam external', $o->CanWrite() === false && $call($o, 'EffectiveAuthority') === 'external');
check('Info ohne Übernahme: unterstützt, nicht aktiv', ($i = $call($o, 'FallbackInfo', true))['supported'] === true && $i['active'] === false && $i['until'] === 0 && $i['maxHours'] === 12);
check('leerer Grund abgelehnt', $o->RequestFallback('  ', time() + 600)['ok'] === false);
check('Endzeit in der Vergangenheit abgelehnt', $o->RequestFallback('x', time() - 5)['ok'] === false);
check('13 Stunden bei Obergrenze 12 abgelehnt', $o->RequestFallback('x', time() + 13 * 3600)['ok'] === false);
check('nach allen Ablehnungen keine Übernahme', $o->CanWrite() === false && ($o->attrs['FallbackState'] ?? '') === '');
$o->props['Active'] = false;
check('deaktivierte Instanz: Anforderung abgelehnt, CanWrite false', $o->RequestFallback('x', time() + 600)['ok'] === false && $o->CanWrite() === false);
$o->props['Active'] = true;

$until = time() + 3600;
$r = $o->RequestFallback("Tibber lädt\nnicht", $until);
check('Anforderung erlaubt', $r['ok'] === true && $r['until'] === $until);
check('CanWrite im Fenster', $o->CanWrite() === true);
check('wirksame Steuerhoheit ems, eingestellte bleibt external_fallback', $call($o, 'EffectiveAuthority') === 'ems' && $o->props['ControlAuthority'] === 'external_fallback');
$i = $call($o, 'FallbackInfo', true);
check('Info aktiv mit Beginn, Ende, Grund (Zeilenumbruch bereinigt)', $i['active'] === true && $i['until'] === $until && $i['reason'] === 'Tibber lädt nicht' && $i['since'] > 0);
check('Variablen gesetzt', $GLOBALS['VARS'][201][1] === true && $GLOBALS['VARS'][203][1] === $until && $GLOBALS['VARS'][204][1] === 'Tibber lädt nicht' && $GLOBALS['VARS'][202][1] > 0);
check('Beginn im Protokoll als Hinweis', $logHas($o, 'granted') && $o->log[count($o->log) - 1][1] === KL_NOTIFY);
check('Formulartext nennt die aktive Übernahme', strpos($call($o, 'FallbackStatusText'), 'Tibber lädt nicht') !== false);
$since1 = time() - 100;   // Beginn zurückdatieren, damit eine Neusetzung des Beginns sichtbar wird
$o->attrs['FallbackState'] = json_encode(['since' => $since1, 'until' => $until, 'reason' => 'Tibber lädt nicht']);
$r = $o->RequestFallback('verlängert', $until + 600);
check('erneute Anforderung verlängert, Beginn bleibt', $r['ok'] === true && $GLOBALS['VARS'][202][1] === $since1 && $GLOBALS['VARS'][203][1] === $until + 600);
check('Verlängerung erzeugt noch keinen Protokolleintrag', IHUB_Fallback::readLog($o->attrs['FallbackLog'] ?? '') === []);

// vorzeitig beenden
check('ReleaseFallback beendet', $o->ReleaseFallback() === true && $o->CanWrite() === false && $GLOBALS['VARS'][201][1] === false);
$lg = IHUB_Fallback::readLog($o->attrs['FallbackLog']);
check('Protokolleintrag mit Grund und Ende', count($lg) === 1 && $lg[0]['why'] === 'released' && $lg[0]['reason'] === 'verlängert' && $lg[0]['ended'] > 0);
check('zweites Release: nichts zu beenden', $o->ReleaseFallback() === false);
check('Formulartext zeigt den Eintrag', strpos($call($o, 'FallbackStatusText'), 'verlängert') !== false);

// Ablauf
$o->attrs['FallbackState'] = json_encode(['since' => time() - 200, 'until' => time() - 1, 'reason' => 'alt']);
$GLOBALS['VARS'][201][1] = true;
check('abgelaufen: CanWrite gesperrt', $o->CanWrite() === false);
$lg = IHUB_Fallback::readLog($o->attrs['FallbackLog']);
check('Ablauf: Zustand leer, fb_active aus, Eintrag expired', ($o->attrs['FallbackState'] ?? 'x') === '' && $GLOBALS['VARS'][201][1] === false && end($lg)['why'] === 'expired');
check('Ablauf im Protokoll', $logHas($o, 'ended'));

// Steuerhoheit vom Nutzer geändert, während eine Übernahme läuft
$o = $mk('external_fallback');
$o->RequestFallback('x', time() + 600);
$o->props['ControlAuthority'] = 'external';
check('Nutzer wechselt auf external: sofort gesperrt', $o->CanWrite() === false);
$lg = IHUB_Fallback::readLog($o->attrs['FallbackLog']);
check('Eintrag "authority changed"', end($lg)['why'] === 'authority changed');
$o = $mk('external_fallback');
$o->RequestFallback('x', time() + 600);
$o->props['ControlAuthority'] = 'ems';
check('Nutzer wechselt auf ems: Zustand beendet, Schreiben bleibt als ems erlaubt', $o->CanWrite() === true && ($o->attrs['FallbackState'] ?? 'x') === '');
$o->props['ControlAuthority'] = 'external_fallback';
check('zurück auf external_fallback: nicht wieder aktiv', $o->CanWrite() === false);

// Neustart-Sicherheit: Zustand im Attribut, Ende in der Zukunft gilt weiter
$o = $mk('external_fallback');
$o->attrs['FallbackState'] = json_encode(['since' => time() - 10, 'until' => time() + 100, 'reason' => 'vor Neustart']);
check('Zustand aus dem Attribut gilt nach Neustart weiter', $o->CanWrite() === true);

// Reste: fb_active steht noch an, aber es gibt keinen Zustand mehr (z. B. nach Modul-Reload)
$o = $mk('external_fallback');
$GLOBALS['VARS'][201][1] = true;
$o->CanWrite();
check('verwaistes fb_active wird zurückgesetzt', $GLOBALS['VARS'][201][1] === false);

// Ablehnungszähler (RequestAction mit gesperrter Steuerhoheit)
$o = $mk('external');
$o->RequestAction('ctl_ems_mode', 3);
$o->RequestAction('ctl_ems_mode', 3);
check('abgelehnte Befehle werden gezählt', $GLOBALS['VARS'][205][1] === 2 && $GLOBALS['VARS'][206][1] > 0);
check('Ablehnung steht als Warnung im Protokoll', $logHas($o, 'denied'));
$o = $mk('external_fallback');
$o->RequestAction('ctl_ems_mode', 3);
check('external_fallback ohne Übernahme lehnt ebenfalls ab und zählt', $GLOBALS['VARS'][205][1] === 1);

// ---------------------------------------------------------------- 3) Quelltext
echo "3) Quelltext\n";
$src = file_get_contents(dirname(__DIR__) . '/InverterHub/module.php');
$f = strpos($src, 'public function RequestAction(');
$body = substr($src, $f, 4500);
check('RequestAction prüft über WriteAllowed()', strpos($body, '!$this->WriteAllowed()') !== false);
check('RequestAction vergleicht nicht mehr direkt mit \'ems\'', strpos($body, "ReadPropertyString('ControlAuthority') !== 'ems'") === false);
check('RequestAction ruft FallbackTick() vor der Prüfung', ($a = strpos($body, '$this->FallbackTick()')) !== false && $a < strpos($body, '!$this->WriteAllowed()'));
$blk = substr($src, strpos($src, '---- Steuerhoheit "Extern'), strpos($src, 'Verfolgung endgueltig nicht angekommener') - strpos($src, '---- Steuerhoheit "Extern'));
check('der Rückfall-Block ändert keine Eigenschaft (kein IPS_SetProperty, kein IPS_ApplyChanges)', strlen($blk) > 2000 && strpos($blk, 'SetProperty') === false && strpos($blk, 'ApplyChanges') === false);
check('Vertrag 1.12 meldet wirksame und eingestellte Steuerhoheit und das Feld fallback', strpos($src, '\'contractVersion\'  => \'1.12\'') !== false && strpos($src, '\'controlAuthority\' => $this->EffectiveAuthority(),') !== false && strpos($src, '\'controlAuthorityConfigured\' => $this->ReadPropertyString(\'ControlAuthority\'),') !== false && strpos($src, '\'fallback\'         => $this->FallbackInfo($hasControl),') !== false);
check('Formular bietet external_fallback an und zeigt Einstellung und Status', strpos($src, "'value' => 'external_fallback'") !== false && strpos($src, "'name'    => 'FallbackMaxHours'") !== false && strpos($src, "'name'    => 'FallbackStatus'") !== false);
check('Fehlervariablen des Rückfalls gehören zu den Steuerpunkt-Diagnosevariablen', strpos($src, 'array_merge(IHUB_WriteDiag::vars(), IHUB_Fallback::vars())') !== false);
check('Eigenschaft FallbackMaxHours und Attribute sind registriert', strpos($src, "RegisterPropertyInteger('FallbackMaxHours'") !== false && strpos($src, "RegisterAttributeString('FallbackState'") !== false && strpos($src, "RegisterAttributeString('FallbackLog'") !== false);
$fr = strpos($src, 'public function ReadFast()');
$frBody = substr($src, $fr, strpos($src, 'return $this->ReadFastUnlocked();', $fr) - $fr);
check('FallbackTick läuft im schnellen Lesezyklus (vor dem eigentlichen Lesen)', strpos($frBody, '$this->FallbackTick();') !== false);

echo $fails ? "\n$fails FEHLER\n" : "\nALLE PRUEFUNGEN BESTANDEN\n";
exit($fails ? 1 : 0);
