<?php
/**
 * Mutationsproben für die Steuerhoheit „Extern, EMS als Rückfall“: jede Mutation baut einen Fehler in eine Kopie des Moduls
 * (InverterHub/, libs/, .tools/) ein; .tools/test-fallback.php muss anschlagen.   php .tools/mutate-fallback.php   (0 = alle erkannt)
 */
$root = dirname(__DIR__);
$F = 'libs/IHUB_Fallback.php'; $M = 'InverterHub/module.php';
$X = [
    [$F, [['&& $now >= $state[\'since\'] && $now < $state[\'until\']', '&& $now >= $state[\'since\']']], 'Übernahme hat kein Ende'],
    [$F, [['$now < $state[\'until\']', '$now <= $state[\'until\']']], 'Übernahme gilt noch in der Endsekunde'],
    [$F, [['$now >= $state[\'since\']', 'true']], 'Übernahme gilt schon vor ihrem Beginn'],
    [$F, [['if ($authority === \'ems\') {', 'if ($authority !== \'none\') {']], 'external darf schreiben'],
    [$F, [['return $authority === self::AUTHORITY && $state !== []', 'return $state !== []']], 'Zustand zählt bei jeder Steuerhoheit'],
    [$F, [['if ($until > $now + $max * 3600) {', 'if (false) {']], 'Obergrenze der Dauer fehlt'],
    [$F, [['$max = max(1, $maxHours);', '$max = $maxHours;']], 'Obergrenze 0 sperrt nicht mindestens auf 1 Stunde'],
    [$F, [['if ($until <= $now) {', 'if ($until < $now - 100000) {']], 'Endzeit in der Vergangenheit erlaubt'],
    [$F, [['if (trim($reason) === \'\') {', 'if ($reason === \'\') {']], 'Grund nur aus Leerraum erlaubt'],
    [$F, [['if (!$hasControl) {', 'if (false) {']], 'Anforderung auch ohne Steuerpunkte'],
    [$F, [['if ($authority !== self::AUTHORITY) {', 'if (false) {']], 'Anforderung bei fremder Steuerhoheit'],
    [$F, [['public const LOG_KEEP = 10;', 'public const LOG_KEEP = 100;']], 'Protokoll wächst ohne Grenze'],
    [$F, [['public const REASON_MAX = 200;', 'public const REASON_MAX = 2000;']], 'Grund nicht gekürzt'],
    [$F, [['$r = trim(preg_replace(\'/\\s+/u\', \' \', $reason));', '$r = $reason;']], 'Grund nicht bereinigt'],
    [$M, [['return IHUB_Fallback::writeAllowed($this->ReadPropertyString(\'ControlAuthority\'), $this->FallbackState(), time());', 'return true;']], 'WriteAllowed erlaubt alles'],
    [$M, [['return $this->WriteAllowed() ? \'ems\' : \'external\';', 'return \'ems\';']], 'wirksame Steuerhoheit immer ems'],
    [$M, [["        \$this->FallbackTick();\n        if (!\$this->WriteAllowed()) {", "        if (!\$this->WriteAllowed()) {"]], 'RequestAction beendet Abgelaufenes nicht'],
    [$M, [["            \$this->NoteWriteDenied();\n            \$this->LogMessage(", "            \$this->LogMessage("]], 'Ablehnung wird nicht gezählt'],
    [$M, [["        \$this->SetVarInt('ctl_write_denied_time', time());\n", ""]], 'Zeitpunkt der Ablehnung fehlt'],
    [$M, [["\$this->EndFallback(\$this->ReadPropertyString('ControlAuthority') === IHUB_Fallback::AUTHORITY ? 'expired' : 'authority changed');", ""]], 'Abgelaufene Übernahme wird nicht beendet'],
    [$M, [["\$this->EndFallback(\$this->ReadPropertyString('ControlAuthority') === IHUB_Fallback::AUTHORITY ? 'expired' : 'authority changed');", "\$this->EndFallback('expired');"]], 'geänderte Steuerhoheit wird nicht erkannt'],
    [$M, [["        \$this->WriteAttributeString('FallbackState', '');\n        \$this->SetVarBool('fb_active', false);", "        \$this->SetVarBool('fb_active', false);"]], 'Zustand bleibt nach dem Ende stehen'],
    [$M, [["        \$this->WriteAttributeString('FallbackState', '');\n        \$this->SetVarBool('fb_active', false);", "        \$this->WriteAttributeString('FallbackState', '');"]], 'fb_active bleibt nach dem Ende an'],
    [$M, [["        \$this->WriteAttributeString('FallbackLog', IHUB_Fallback::appendLog(\$this->ReadAttributeString('FallbackLog'), \$entry));\n", ""]], 'Ende wird nicht protokolliert'],
    [$M, [["\$since = (\$prev !== [] && IHUB_Fallback::isActive(\$prev, IHUB_Fallback::AUTHORITY, \$now)) ? \$prev['since'] : \$now;", "\$since = \$now;"]], 'Verlängerung setzt den Beginn neu'],
    [$M, [["        if (!\$this->ReadPropertyBoolean('Active')) {\n            \$ok = false;", "        if (false) {\n            \$ok = false;"]], 'Anforderung bei deaktivierter Instanz'],
    [$M, [["        if (!\$this->ReadPropertyBoolean('Active')) {\n            return false;\n        }\n        \$this->FallbackTick();\n        return \$this->WriteAllowed();", "        \$this->FallbackTick();\n        return \$this->WriteAllowed();"]], 'CanWrite ignoriert die Deaktivierung'],
    [$M, [["        \$this->EndFallback('released');\n        return true;", "        \$this->EndFallback('released');\n        return false;"]], 'ReleaseFallback meldet falsch'],
    [$M, [["        if (\$this->FallbackState() === []) {\n            return false;\n        }\n        \$this->EndFallback('released');", "        \$this->EndFallback('released');"]], 'ReleaseFallback ohne Übernahme meldet true'],
    [$M, [['if ($vid && GetValueBoolean($vid)) {', 'if (false) {']], 'verwaistes fb_active bleibt stehen'],
    [$M, [["        \$this->SetVarInt('fb_until', \$until);\n", ""]], 'fb_until wird nicht gesetzt'],
    [$M, [["        \$this->SetVarBool('fb_active', true);\n", ""]], 'fb_active wird nicht gesetzt'],
    [$M, [["        \$this->FallbackTick();\n        \$held = \$this->LockEnter(self::LOCK_WAIT_READ_MS);", "        \$held = \$this->LockEnter(self::LOCK_WAIT_READ_MS);"]], 'Lesezyklus beendet Abgelaufenes nicht'],
    [$M, [["'contractVersion'  => '1.11',", "'contractVersion'  => '1.10',"]], 'Vertragsversion nicht erhöht'],
    [$M, [["'controlAuthority' => \$this->EffectiveAuthority(),", "'controlAuthority' => \$this->ReadPropertyString('ControlAuthority'),"]], 'Vertrag meldet die eingestellte statt der wirksamen Steuerhoheit'],
    [$M, [["array_merge(IHUB_WriteDiag::vars(), IHUB_Fallback::vars())", "IHUB_WriteDiag::vars()"]], 'Rückfall-Variablen werden nicht angelegt'],
    [$M, [["\$this->RegisterPropertyInteger('FallbackMaxHours', IHUB_Fallback::DEFAULT_MAX_HOURS);", ""]], 'Eigenschaft FallbackMaxHours fehlt'],
    [$M, [["                ['label' => 'External, EMS as fallback", "                ['label' => 'Zusatz, EMS as fallback"], ["'value' => 'external_fallback'],\n", "'value' => 'external_fallback_x'],\n"]], 'Formularoption mit falschem Wert'],
];
// die letzte Probe in $S mit Platzhaltertext 'x' entfällt, wenn der Suchtext nicht existiert
$tmp = sys_get_temp_dir() . '/ihmutf' . getmypid(); mkdir($tmp);
$jobs = [];
foreach ($X as $i => [$file, $pairs, $desc]) {
    $d = "$tmp/m$i"; mkdir($d);
    foreach (['InverterHub', 'InverterHubDiscovery', 'libs', '.tools'] as $dir) { if (is_dir("$root/$dir")) { exec('cp -R ' . escapeshellarg("$root/$dir") . ' ' . escapeshellarg("$d/$dir")); } }
    $t = file_get_contents("$d/$file"); $ok = true;
    foreach ($pairs as [$a, $b]) {
        $p = strpos($t, $a);
        if ($p === false) { $ok = false; break; }
        $t = substr($t, 0, $p) . $b . substr($t, $p + strlen($a));
    }
    if (!$ok) { $jobs[$i] = ['err' => 'Suchtext nicht gefunden']; continue; }
    file_put_contents("$d/$file", $t);
    $jobs[$i] = ['dir' => $d, 'out' => ''];
}
$queue = array_keys(array_filter($jobs, fn($j) => isset($j['dir']))); $run = [];
while ($queue || $run) {
    while ($queue && count($run) < 6) {
        $i = array_shift($queue);
        $pr = proc_open('php ' . escapeshellarg($jobs[$i]['dir'] . '/.tools/test-fallback.php') . ' 2>&1', [1 => ['pipe', 'w']], $pp);
        stream_set_blocking($pp[1], false); $run[$i] = [$pr, $pp[1]];
    }
    foreach ($run as $i => [$pr, $pipe]) {
        $jobs[$i]['out'] .= (string)stream_get_contents($pipe);
        $st = proc_get_status($pr);
        if (!$st['running']) { $jobs[$i]['out'] .= (string)stream_get_contents($pipe); $jobs[$i]['rc'] = $st['exitcode']; fclose($pipe); proc_close($pr); unset($run[$i]); }
    }
    usleep(100000);
}
$bad = 0;
foreach ($X as $i => [$file, , $desc]) {
    $j = $jobs[$i];
    if (isset($j['err'])) { $bad++; echo "  FEHLER     [$file] $desc: {$j['err']}\n"; continue; }
    $failed = [];
    foreach (explode("\n", $j['out']) as $l) { if (str_starts_with($l, '  FEHLT ')) { $failed[] = trim(substr($l, 8)); } }
    if ($j['rc'] !== 0) { echo sprintf("  erkannt    [%s] %s  -> %s\n", basename($file), $desc, $failed ? mb_substr($failed[0], 0, 70) : 'Abbruch im Lauf'); }
    else { $bad++; echo "  UNGEFANGEN [$file] $desc\n"; }
}
exec('rm -rf ' . escapeshellarg($tmp));
echo "\n" . count($X) . " Mutationen, " . (count($X) - $bad) . " erkannt, $bad ungefangen\n";
exit($bad === 0 ? 0 : 1);
