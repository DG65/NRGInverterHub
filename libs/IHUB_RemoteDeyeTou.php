<?php

// ---------------------------------------------------------------------------
// IHUB_RemoteDeyeTou — Deye dreiphasig OHNE Fernmodus 1100: Steuerung über die sechs Zeitfenster ("Time of Use"), seit 0.99.0.
// Nur wenn der Nutzer "Zeitfenster durch EMS verwalten" einschaltet (er verliert damit seinen eigenen Zeitplan; er wird gesichert und beim
// Ausschalten zurückgeschrieben). UNGETESTET: nur nach Deye MODBUS-RTU 3P V104.1/V105.4 gebaut (rc_tested = false).
//
//   0 Gerätetyp (NV 0x0500, HV 0x0600; am Gerät auch 0x0005, gemeldet 12.12.2026) 62-64 Geräteuhr (Stunde = Low-Byte von 63)
//   111 Batterie nach Spannung 0 / Kapazität 1       115 Abschalt-SOC     117 Low-Batt-SOC     128 Netzladestrom A     130 Netzladen frei
//   146 TOU: Bit0 an, Bit1-7 Wochentage              148-153 Zeiten HHMM  154-159 Leistung (NV 1 W, HV 10 W)
//   166-171 SOC je Fenster                           172-177 Bit0 Netzladen (übrige Bits bleiben)
//   587 Batteriespannung (NV 0,01 V, HV 0,1 V)       588 SOC
//
// Diese Register liegen dauerhaft im Gerät (EEPROM): geschrieben wird nur, was vom gelesenen Stand abweicht, die Zeiten nur beim Einrichten.
// Probelauf (seit 0.99.3, Wunsch boni127): liest wie sonst, sendet nichts, jeder geplante Befehl steht in den Meldungen. Zustand und
// Sicherung bleiben dabei unverändert.
//
// 154-159 werden nur gesetzt, wenn dort nichts Plausibles steht (0 oder über Nennleistung/8000): ein Gerät läuft mit 12000 (power1625),
// das Dokument nennt 0-8000. Register 178 (Sonderfunktionen) wird nie beschrieben. Es gibt keinen Totmann: fällt Symcon aus, bleibt ein gesetztes Netzladen stehen und
// wirkt jeden Tag im selben Fenster.
// ---------------------------------------------------------------------------
class IHUB_RemoteDeyeTou implements IHUB_RemoteAdapter, IHUB_RemotePreparing
{
    const VERSION = 2;                 // rc_version: 1 = Fernmodus 1100, 2 = Zeitfenster
    const TYPE_LV = 0x0500;
    const TYPE_HV = 0x0600;
    const TIMES = [0, 400, 800, 1200, 1600, 2000];
    const DECLARED_FAILSAFE_S = 14400; // Fensterlänge, KEIN Totmann des Geräts (failsafeMode 'tou_window')
    const CURRENT_MAX_A = 185;
    const CURRENT_STEP_A = 2;          // 128 erst bei größerer Abweichung neu schreiben
    const SOC_FALLBACK = 10;
    const RESTORE_TRIES = 3;           // danach nicht weiter schreiben (EEPROM), die Sicherung bleibt

    public static $gapUs = 300000;
    public static $readbackUs = 400000;
    public static $retryPauseUs = 1500000;

    private $hub;

    public function __construct($hub)
    {
        $this->hub = $hub;
    }

    public function info(): array
    {
        return [
            'vendor' => 'Deye (time of use)', 'source' => 'Deye MODBUS-RTU 3P V104.1/V105.4, registers 128-177',
            'tested' => false, 'modes' => [0, 1, 2], 'gridCharge' => false, 'socWindow' => true,
            'failsafeMinSec' => self::DECLARED_FAILSAFE_S, 'failsafeMaxSec' => self::DECLARED_FAILSAFE_S, 'failsafeDefaultSec' => self::DECLARED_FAILSAFE_S,
            'pitfalls' => [
                'untested: built from the manufacturer document only',
                'no failsafe in the device: a set grid charge stays and repeats every day while Symcon is down',
                'persistent registers: written only when the value differs',
                'charging only, no discharge or feed-in setpoint',
            ],
        ];
    }

    /** Register 0: laut Dokument steht der Typ im oberen Byte, ein Gerät (LV 12 kW) meldet ihn als 0x0005. null = nicht dreiphasig. */
    public static function deviceType(int $reg0): ?int
    {
        $code = ($reg0 & 0xFF00) !== 0 ? $reg0 >> 8 : $reg0;
        return $code === 5 ? self::TYPE_LV : ($code === 6 ? self::TYPE_HV : null);
    }

    /** Zuletzt endgueltig nicht gelesenes Register (fuer die Meldung), -1 = keines (Register 0 ist gueltig). */
    private $failedReg = -1;
    /** Pause zwischen den Wiederholungen in Mikrosekunden (Pruefstand setzt 0). */
    public static $readRetryPauseUs = 250000;

    /** Der LAN-Stick verliert gelegentlich eine Antwort (Detlev, 15.12.2026): bis zu 3 Versuche je Leseblock. */
    private function rd($mb, int $addr, int $count): ?array
    {
        for ($try = 0; $try < 3; $try++) {
            if ($try > 0 && self::$readRetryPauseUs > 0) {
                usleep(self::$readRetryPauseUs);
            }
            $r = $mb->readHolding($addr, $count);
            if ($r !== null) {
                return $r;
            }
        }
        $this->failedReg = $addr;
        return null;
    }

    public function capability($mb): ?array
    {
        $this->failedReg = -1;
        $t = $this->rd($mb, 0, 1);
        if ($t === null) {
            return null;
        }
        $raw = $mb->u16($t, 0);
        $type = self::deviceType($raw);
        if ($type === null) {
            return ['available' => false, 'version' => 0, 'status' => 0, 'reg0' => $raw];
        }
        $rated = 0;
        $p = $this->rd($mb, 20, 2);
        if ($p !== null) {
            $rated = (int)round((($mb->u16($p, 1) << 16) | $mb->u16($p, 0)) / 10);
        }
        $tou = $this->rd($mb, 146, 1);
        if ($tou === null) {
            return null;
        }
        return ['available' => true, 'version' => self::VERSION, 'status' => $mb->u16($tou, 0) & 1, 'ratedW' => $rated, 'type' => $type];
    }

    public function capabilityError(?array $cap): string
    {
        if ($cap === null) {
            return $this->failedReg >= 0
                ? IHUB_Text::t('Deye time of use: the device did not answer (register %s).', $this->failedReg)
                : IHUB_Text::t('Deye time of use: the device did not answer.');
        }
        return $cap['available'] ? '' : IHUB_Text::t('Deye time of use: only three-phase hybrid inverters are supported (register 0 reads %s).', sprintf('0x%04X', (int)($cap['reg0'] ?? 0)));
    }

    private function readBlock($mb): ?array
    {
        $a = $this->rd($mb, 128, 3);     // 128-130
        $b = $this->rd($mb, 146, 32);    // 146-177
        if ($a === null || $b === null || count($a) < 3 || count($b) < 32) {
            return null;
        }
        $out = [128 => $mb->u16($a, 0), 130 => $mb->u16($a, 2), 146 => $mb->u16($b, 0)];
        for ($r = 148; $r <= 177; $r++) {
            $out[$r] = $mb->u16($b, $r - 146);
        }
        return $out;
    }

    public function prepare($mb, array $cap): array
    {
        $full = $this->capability($mb);
        if ($full === null || !$full['available']) {
            if ($full === null && $this->failedReg >= 0) {
                $cap['failedReg'] = $this->failedReg;
            }
            return $cap;
        }
        $cap = $full + $cap;
        $regs = $this->readBlock($mb);
        $mode = $this->rd($mb, 111, 1);
        $low = $this->rd($mb, 117, 1);
        $clock = $this->rd($mb, 63, 1);
        $bat = $this->rd($mb, 587, 2);
        if ($regs === null || $mode === null || $low === null || $clock === null || $bat === null) {
            if ($this->failedReg >= 0) {
                $cap['failedReg'] = $this->failedReg;
            }
            return $cap;
        }
        $hour = $mb->u16($clock, 0) & 0xFF;
        $cap['regs'] = $regs;
        $cap['byCapacity'] = $mb->u16($mode, 0) === 1;
        $cap['lowBatt'] = $mb->u16($low, 0);
        $off = $this->rd($mb, 115, 1);
        $cap['shutdown'] = $off === null ? 0 : $mb->u16($off, 0);
        $cap['slot'] = $hour <= 23 ? intdiv($hour, 4) : -1;
        $cap['volt'] = $mb->u16($bat, 0) / ($cap['type'] === self::TYPE_HV ? 10 : 100);
        $cap['soc'] = $mb->u16($bat, 1);
        $cap['state'] = $this->dryRun() ? [] : $this->state();   // Probelauf: wie beim ersten Einrichten
        return $cap;
    }

    private function dryRun(): bool
    {
        return (bool)$this->hub->GetPropBool('DeyeTouDryRun');
    }

    /** Geplante Befehle melden statt senden; nur wenn sich die Liste gegenüber der letzten Meldung ändert. */
    private function report(array $steps, array $cur, string $what): void
    {
        $lines = [];
        foreach ($steps as $s) {
            $lines[] = IHUB_Text::t('Deye dry run, not sent: function 16, register %s = %s (device now %s)', $s['addr'], $s['words'][0], $cur[$s['addr']]);
        }
        if ($lines === []) {
            $lines[] = IHUB_Text::t('Deye dry run: nothing to send, the device already matches.');
        }
        array_unshift($lines, IHUB_Text::t('Deye dry run for %s: %s command(s)', $what, count($steps)));
        $this->hub->LogDryRun($lines);
    }

    private function state(): array
    {
        $s = json_decode($this->hub->GetDeyeTouState(), true);
        return is_array($s) ? $s : [];
    }

    public function validate(array $req, ?array $cap): string
    {
        $mode = (int)$req['mode'];
        if (!in_array($mode, [0, 1, 2], true)) {
            return IHUB_Text::t('Deye time of use: mode %s is not offered (0 automatic, 1 hold, 2 grid charging).', $mode);
        }
        if (!isset($cap['regs'])) {
            return isset($cap['failedReg'])
                ? IHUB_Text::t('Deye time of use: the settings could not be read (register %s), nothing was written.', $cap['failedReg'])
                : IHUB_Text::t('Deye time of use: the settings could not be read, nothing was written.');
        }
        if (!$cap['byCapacity']) {
            return IHUB_Text::t('Deye time of use: the inverter runs the battery by voltage (register 111). Set it to capacity (SOC) on the device.');
        }
        if ($cap['slot'] < 0) {
            return IHUB_Text::t('Deye time of use: the device clock is invalid.');
        }
        if (!empty($cap['state']['setup'])) {
            foreach (self::TIMES as $i => $time) {
                if ($cap['regs'][148 + $i] !== $time) {
                    return IHUB_Text::t('Deye time of use: the time windows were changed on the device. Switch the option off and on again to set them up.');
                }
            }
        }
        if ($mode === 2) {
            if ((int)$req['watts'] <= 0) {
                return IHUB_Text::t('Deye time of use: only charging is possible, the power must be positive.');
            }
            if ($cap['volt'] <= 0) {
                return IHUB_Text::t('Deye time of use: the battery voltage is unknown, the charge current cannot be calculated.');
            }
        }
        return '';
    }

    private function neutralSoc(array $req, array $cap): int
    {
        $s = (int)($req['socMin'] ?? 0);
        if ($s <= 0) {
            $s = (int)$cap['lowBatt'];
        }
        $s = min(100, $s > 0 ? $s : self::SOC_FALLBACK);
        $off = (int)($cap['shutdown'] ?? 0);
        return $off > 0 && $off < 100 ? max($s, $off + 1) : $s;   // nie bis zur Abschaltung entladen
    }

    /** Sollstand der Register, Reihenfolge = Schreibreihenfolge. Nur das laufende Fenster weicht von neutral ab. */
    public function desired(array $req, array $cap): array
    {
        $cur = $cap['regs'];
        $mode = (int)$req['mode'];
        $slot = $cap['slot'];
        $neutral = $this->neutralSoc($req, $cap);
        $setup = empty($cap['state']['setup']);
        $want = [];
        if ($setup) {
            $unit = $cap['type'] === self::TYPE_HV ? 10 : 1;
            $rated = (int)round(((int)($cap['ratedW'] ?? 0)) / $unit);
            $power = min(8000, $rated);
            foreach (self::TIMES as $i => $time) {
                $want[148 + $i] = $time;
                $have = $cur[154 + $i];
                if ($power > 0 && ($have <= 0 || $have > max(8000, $rated))) {
                    $want[154 + $i] = $power;
                }
            }
        }
        for ($i = 0; $i < 6; $i++) {
            $soc = $neutral;
            $charge = 0;
            if ($i === $slot && $mode === 1) {
                // einmal beim Eintritt, nicht nachführen
                $st = $cap['state'];
                $soc = (($st['mode'] ?? 0) === 1 && ($st['slot'] ?? -1) === $slot && isset($st['holdSoc']))
                    ? (int)$st['holdSoc'] : max($neutral, min(100, (int)$cap['soc']));
            } elseif ($i === $slot && $mode === 2) {
                $max = (int)($req['socMax'] ?? 0);
                $soc = $max > 0 ? min(100, $max) : 100;
                $charge = 1;
            }
            $want[166 + $i] = $soc;
            $want[172 + $i] = ($cur[172 + $i] & ~1) | $charge;
        }
        if ($mode === 2) {
            $amp = max(1, min(self::CURRENT_MAX_A, (int)round((int)$req['watts'] / $cap['volt'])));
            if (abs($amp - $cur[128]) > self::CURRENT_STEP_A) {
                $want[128] = $amp;
            }
        }
        if ($setup) {
            $want[130] = 1;
            $want[146] = $cur[146] | 0x00FF;
        } elseif ($mode === 2) {
            $want[130] = 1;
        }
        return $want;
    }

    private static function steps(array $want, array $cur): array
    {
        $steps = [];
        foreach ($want as $reg => $value) {
            if ($cur[$reg] !== $value) {
                $steps[] = ['fc' => 16, 'addr' => $reg, 'words' => [$value], 'afterUs' => self::$gapUs];
            }
        }
        return $steps;
    }

    public function plan(array $req, array $cap, int $last): array
    {
        $want = $this->desired($req, $cap);
        $old = $cap['state'];
        $mode = (int)$req['mode'];
        $state = [
            'backup'  => $old['backup'] ?? $cap['regs'],   // Stand VOR dem ersten Schreiben
            // Was wir selbst gesetzt haben (letzter Sollwert je Register): nur das schreibt restore() zurück, Fremdes bleibt stehen.
            'written' => array_replace($old['written'] ?? [], $want),
            'setup'   => true,
            'mode'    => $mode,
            'slot'    => $cap['slot'],
            'socMin'  => (int)($req['socMin'] ?? 0),
        ];
        if ($mode === 1) {
            $state['holdSoc'] = $want[166 + $cap['slot']];
        }
        if ($this->dryRun()) {
            $this->report(self::steps($want, $cap['regs']), $cap['regs'], IHUB_Text::t('mode %s', $mode));
            return ['steps' => []];
        }
        // Vor dem Schreiben merken: auch nach einem halb gelungenen Schreiben sind Sicherung und Fenster bekannt.
        $this->hub->SetDeyeTouState((string)json_encode($state));
        return ['steps' => self::steps($want, $cap['regs'])];
    }

    public function readback($mb, array $req, array $cap): ?array
    {
        $regs = $this->readBlock($mb);
        return $regs === null ? null : ['regs' => $regs, 'status' => $regs[146] & 1];
    }

    public function verify(array $back, array $req, array $cap): string
    {
        foreach ($this->desired($req, $cap) as $reg => $value) {
            if ($back['regs'][$reg] !== $value) {
                return IHUB_Text::t('device acknowledged, but stored %s instead of %s (register %s)', $back['regs'][$reg], $value, $reg);
            }
        }
        return '';
    }

    public function readbackWaitUs(): int
    {
        return self::$readbackUs;
    }

    public function retryPauseUs(): int
    {
        return self::$retryPauseUs;
    }

    public function isActive(int $status): bool
    {
        return $status === 1;
    }

    public function effectiveFailsafeSec(array $req): int
    {
        return self::DECLARED_FAILSAFE_S;
    }

    /**
     * Langsamer Zyklus bei eingeschalteter Option: einmal einrichten; nach einem Fensterwechsel ohne neuen Befehl das alte Fenster
     * neutral setzen (sonst lädt es am nächsten Tag wieder). false = Schreiben versucht und gescheitert ($err).
     */
    public function maintain($mb, array $cap, &$err): bool
    {
        $err = '';
        $st = $this->state();
        if ($this->dryRun()) {
            if ((int)$this->hub->GetVarInt('ctl_rc_mode') !== 0) {
                return true;   // der Befehl des EMS wurde beim Setzen gemeldet
            }
            $st = [];
        }
        if (!empty($st['setup'])) {
            if (($st['mode'] ?? 0) === 0) {
                return true;
            }
            $clock = $mb->readHolding(63, 1);
            if ($clock === null || intdiv($mb->u16($clock, 0) & 0xFF, 4) === ($st['slot'] ?? -1)) {
                return true;
            }
        }
        $req = ['mode' => 0, 'watts' => 0, 'gridCharge' => 0, 'socMin' => (int)($st['socMin'] ?? $this->hub->GetVarInt('ctl_rc_soc_min')), 'socMax' => 0, 'failsafeSec' => 0, 'ext' => []];
        return IHUB_RemoteControl::apply($this, $mb, $req, $cap, 0, $err);
    }

    /** Option ausgeschaltet: den gesicherten Zeitplan zurückschreiben (nur Abweichungen). true = erledigt, Zustand gelöscht. */
    public function restore($mb, &$err): bool
    {
        $err = '';
        $st = $this->state();
        if (empty($st['backup'])) {
            $this->hub->SetDeyeTouState('');
            return true;
        }
        $backup = $st['backup'];   // nach JSON: Schlüssel wieder Zahlen
        $cur = $this->readBlock($mb);
        if ($cur === null) {
            $err = IHUB_Text::t('Deye time of use: the settings could not be read, nothing was written.');
            return false;
        }
        // Nur Register zurückschreiben, die noch auf unserem eigenen Wert stehen. Hat jemand sie seitdem am Gerät geändert (Deye-Anzeige,
        // eigenes Skript), bleibt seine Einstellung. Eine Sicherung ohne diese Angabe (vor 0.99.9) schreibt nichts zurück.
        $written = is_array($st['written'] ?? null) ? $st['written'] : [];
        $want = [];
        $kept = [];
        foreach (array_merge(range(172, 177), range(166, 171), range(148, 159), [128, 130, 146]) as $reg) {
            if (!isset($backup[$reg]) || (int)$backup[$reg] === $cur[$reg]) {
                continue;
            }
            if (isset($written[$reg]) && (int)$written[$reg] === $cur[$reg]) {
                $want[$reg] = (int)$backup[$reg];
            } else {
                $kept[] = $reg;
            }
        }
        if ($kept !== []) {
            $this->hub->LogDryRun([IHUB_Text::t('Deye time of use: register(s) %s were changed on the device after the setup and stay as they are.', implode(', ', $kept))]);
        }
        if ($this->dryRun()) {
            $this->report(self::steps($want, $cur), $cur, IHUB_Text::t('restoring the previous schedule'));
            return true;   // Sicherung bleibt
        }
        $steps = self::steps($want, $cur);
        if ($steps !== [] && (int)($st['restoreTries'] ?? 0) >= self::RESTORE_TRIES) {
            return true;   // schon gemeldet; die Sicherung bleibt, bis das Gerät passt
        }
        for ($try = 0; $try < 2 && $steps !== []; $try++) {
            if ($try > 0) {
                IHUB_RemoteControl::wait(self::$retryPauseUs);
            }
            foreach ($steps as $s) {
                if (!$mb->writeMultiple($s['addr'], $s['words'])) {
                    $err = $mb->lastError !== '' ? $mb->lastError : IHUB_Text::t('write failed');
                    return false;
                }
                IHUB_RemoteControl::wait($s['afterUs']);
            }
            IHUB_RemoteControl::wait(self::$readbackUs);
            $back = $this->readBlock($mb);
            if ($back === null) {
                $err = IHUB_Text::t('Deye time of use: the written values could not be read back.');
                return false;
            }
            $steps = self::steps($want, $back);
        }
        if ($steps !== []) {
            $reg = $steps[0]['addr'];
            $st['restoreTries'] = (int)($st['restoreTries'] ?? 0) + 1;
            $this->hub->SetDeyeTouState((string)json_encode($st));
            $err = IHUB_Text::t('device acknowledged, but stored %s instead of %s (register %s)', $back[$reg], $want[$reg], $reg);
            return false;
        }
        $this->hub->SetDeyeTouState('');
        return true;
    }
}
