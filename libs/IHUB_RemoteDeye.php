<?php

// ---------------------------------------------------------------------------
// IHUB_RemoteDeye — Deye dreiphasige Hybrid-Wechselrichter, "Remote mode" 1100-1121 (Deye MODBUS-RTU 3P V105.4, 13.08.2024, S. 41 f.)
// als Adapter der gemeinsamen Fernsteuerung. UNGETESTET: nur nach dem Herstellerdokument gebaut, an keinem Gerät geprüft (rc_tested = false).
//
//   1100 Fernmodus (0 aus, 1/2/3 an; V105.1 kennt nur 0/1; ein Gerät ohne die Funktion liefert 0x0500)
//        Seit 0.99.8: 0xFFFF (65535) bedeutet "Funktion vorhanden, noch nie eingeschaltet" (Akkudoktor-Forum, trilobyte, SUN-12K-SG04LP3-EU:
//        LV-Firmware 1151 und 1172 und HV 1077 liefern 0xFFFF, LV 1135 und 1147 liefern 0x0500). Vorher galt 0xFFFF als "nicht vorhanden".
//   1101 Watchdog in s [10, 18000], 0xFFFF = AUS (Werkseinstellung!): wird immer gesetzt und zurückgelesen
//   1104 Regelziel (0 AC-seitig, 1 akkuseitig, 2 netzseitig), 1105 Akku-Regelung (2 = Leistung)
//   1109 Akkuleistung in 0,1 % der Nennleistung [−1200, +1200] (NICHT in W; Nennleistung aus Register 20/21, 0,1 W)
// Nur FC03 und FC16 (FC06 ist nicht freigegeben): alles mit FC16.
//
// Vorzeichen 1109: negativ = Akku laden, positiv = Entladen. Quellen: PR #978 von ha-solarman ("doc-derived, not hardware-verified"), die
// KI-Übersetzung der Herstellerbeschreibung "EMS控制" (Akkudoktor-Thread, Beitrag 2: "negativer Wert bedeutet Laden") und der Bericht des
// Autors, dass ein Entladen mit 20 % der Nennleistung funktioniert. Einheitlich + = Laden: Gerät = −Leistung. Laden am Gerät bestätigt (power1625, 19.12.2026, von Hand: 1109 = −100 lud mit 1,19 kW, Einheit 0,1 % der Nennleistung); Entladen ebenfalls (1109 = +100 entlud mit 1,2 kW, power1625 20.12.2026). Akku-Regelung 1105 = 3 (Ziel-SOC aus 1110, Leistung aus den Grenzen 108/109) und 5 (Leistung 1109 bis Ziel-SOC 1110) von Hand bestätigt, im Modul nicht gebaut.
//
// Bewusst NICHT angeboten:
//  - Modus 3 (Netzanschlusspunkt): die Beschreibung "EMS控制" nennt 1104 = 2 (netzseitig), 1106 = 0 (drei Phasen zusammen) und 1111 als Netzsollwert
//    (0,1 % der Nennleistung, + = Bezug, − = Einspeisung); ungetestet, und der Autor des Threads rät, 1115 (PV-Grenze) auf 999 zu stellen, weil das
//    Gerät sonst im Netz- und AC-Modus die PV drosselt (bei 1000 und mehr regelt es auf 0). Deshalb noch nicht gebaut.
//  - Netzladen. Akku-Regelung 1105 = 3 (nur Ziel-SOC, Leistung aus den Grenzen 108/109) ist von Hand belegt, wird aber nicht geschrieben.
//  - Ziel-SOC (seit 0.99.10): 1110 ist KEIN Fenster, sondern ein Ziel. Mit Modus 2 und gemerktem SOC wird 1105 = 5 geschrieben: beim Laden gilt die
//    obere Grenze (ctl_rc_soc_max, 1 bis 99), beim Entladen die untere (ctl_rc_soc_min, 1 bis 100); ohne passende Grenze bleibt es bei 1105 = 2.
// Die Doku widerspricht sich bei 1104: Bereich [0,1], beschrieben sind drei Werte. Schreibreihenfolge (unbelegt): Watchdog, Regelziel
// und -art, Leistung, zuletzt der Fernmodus; das Rücklesen prüft, ob das Gerät die Werte angenommen hat.
// Einphasige Geräte (SG01/03/05LP1): kein Beleg für 1100 ff., Fähigkeit wird über Register 1100 erkannt (0x0500 oder Ausnahme = nicht verfügbar).
// ---------------------------------------------------------------------------
class IHUB_RemoteDeye implements IHUB_RemoteAdapter
{
    const REG_MODE = 1100;
    const REG_WATCHDOG = 1101;
    const REG_TARGET = 1104;
    const REG_BATTERY = 1105;
    const REG_POWER = 1109;
    const REG_SOC = 1110;         // Ziel-SOC in 0,1 % (Akku-Regelung 5; 870 = 87 %, power1625 20.12.2026)
    const STRATEGY_POWER = 2;     // Leistung aus 1109
    const STRATEGY_POWER_SOC = 5; // Leistung aus 1109 bis zum Ziel-SOC aus 1110, Laden und Entladen (power1625 20.12.2026)
    const REG_RATED_LO = 20;
    const NOT_AVAILABLE = 0x0500;
    const UNSET = 0xFFFF;         // Register 1100 nie beschrieben: Funktion vorhanden, Fernmodus aus
    const WATCHDOG_DEFAULT_S = 60;
    const WATCHDOG_MIN_S = 10;
    const WATCHDOG_MAX_S = 18000;
    const POWER_LIMIT = 1200;     // 0,1 % Pn

    public static $gapUs = 500000;
    public static $readbackUs = 400000;
    public static $retryPauseUs = 1500000;

    private $hub;

    public function __construct($hub = null)   // nur für den Probelauf nötig
    {
        $this->hub = $hub;
    }

    public function info(): array
    {
        return [
            'vendor' => 'Deye', 'source' => 'Deye MODBUS-RTU 3P V105.4 (13.08.2024), registers 1100-1121',
            'tested' => false, 'modes' => [0, 1, 2], 'gridCharge' => false, 'socWindow' => true,
            'failsafeMinSec' => self::WATCHDOG_MIN_S, 'failsafeMaxSec' => self::WATCHDOG_MAX_S, 'failsafeDefaultSec' => self::WATCHDOG_DEFAULT_S,
            'pitfalls' => [
                'untested: built from the manufacturer document only',
                'the watchdog (1101) is off from the factory (0xFFFF): it is always set and read back',
                'setpoints are in 0.1 % of the rated power, not in W',
                'sign of register 1109: negative = charging, from the pull request of ha-solarman and a translation of the manufacturer description; charging confirmed by hand on a device (power1625, 19.12.2026: -100 charged with 1.19 kW), discharging confirmed too (+100 = 1.2 kW, 20.12.2026); battery control 1105 = 3 and 5 with target SOC in 1110 confirmed by hand, not built',
                'register 1100 reads 0xFFFF on devices that have the function but never switched it on, 0x0500 means the function is missing',
                'no grid connection point mode yet: the setpoint is register 1111, but register 1115 (PV limit) must be below 1000 or the device throttles PV',
                'registers 1104, 1105 and 1109 keep their values after remote mode ends (Stefan, 19.12.2026): every switch-on writes all of them again, watchdog first and register 1100 last',
                'document inconsistent for register 1104 (range 0..1, three values described)',
                'target SOC (since 0.99.10): with mode 2 and a stored SOC limit register 1105 = 5 is written and the target goes to register 1110 in 0.1 %; charging uses the upper limit, discharging the lower one; not yet tested through the module, and what the device does when the target lies on the wrong side of the current SOC is not known',
                'only FC03 and FC16 are released',
                'single-phase devices have no evidence for registers 1100 ff.',
            ],
        ];
    }

    public function capability($mb): ?array
    {
        $r = $mb->readHolding(self::REG_MODE, 1);
        if ($r === null) {
            // Wurde der Fernmodus schon erkannt, ist ein einzelner Lesefehler kein Beleg dafür, dass er fehlt.
            if ($this->hub !== null && $this->hub->GetVarInt('rc_version') === 1) {
                return null;
            }
            // Ausnahme 2 (Register gibt es nicht) kommt wie "keine Antwort" an: antwortet Register 0, fehlt nur der Fernmodus.
            return $mb->readHolding(0, 1) === null ? null : ['available' => false, 'version' => 0, 'status' => 0];
        }
        $v = $mb->u16($r, 0);
        $unset = $v === self::UNSET;
        if ($v === self::NOT_AVAILABLE || ($v > 3 && !$unset)) {
            return ['available' => false, 'version' => 0, 'status' => 0];
        }
        if ($unset) {
            $v = 0;   // vorhanden, nie eingeschaltet: Status "aus"
        }
        $rated = 0;
        $p = $mb->readHolding(self::REG_RATED_LO, 2);   // Nennleistung, 0,1 W, niederwertiges Wort zuerst
        if ($p !== null) {
            $rated = (int)round((($mb->u16($p, 1) << 16) | $mb->u16($p, 0)) / 10);
        }
        return ['available' => true, 'version' => 1, 'status' => $v, 'ratedW' => $rated, 'unset' => $unset];
    }

    public function capabilityError(?array $cap): string
    {
        if ($cap === null) {
            return IHUB_Text::t('Deye remote control: the device did not answer register 1100.');
        }
        return $cap['available'] ? '' : IHUB_Text::t('Deye remote control: this device does not offer remote mode (register 1100 reads 0x0500 or is not valid).');
    }

    public function validate(array $req, ?array $cap): string
    {
        $mode = (int)$req['mode'];
        if (!in_array($mode, [0, 1, 2], true)) {
            return IHUB_Text::t('Deye remote control: mode %s is not offered (0 off, 1 hold, 2 battery).', $mode);
        }
        if ($mode === 2 && (int)($cap['ratedW'] ?? 0) <= 0) {
            return IHUB_Text::t('Deye remote control: the rated power (registers 20 and 21) is unknown, the power cannot be converted to 0.1 % of it.');
        }
        return '';
    }

    private function watchdog(array $req): int
    {
        $s = (int)($req['failsafeSec'] ?? 0);
        return $s <= 0 ? self::WATCHDOG_DEFAULT_S : max(self::WATCHDOG_MIN_S, min(self::WATCHDOG_MAX_S, $s));
    }

    /** Leistung für 1109: 0,1 % der Nennleistung, einheitlich + Laden -> Gerät negativ, als 16 Bit (Zweierkomplement). */
    public static function devicePower(int $mode, int $watts, int $ratedW): int
    {
        if ($mode !== 2 || $ratedW <= 0) {
            return 0;
        }
        $v = (int)round(-$watts / $ratedW * 1000);
        $v = max(-self::POWER_LIMIT, min(self::POWER_LIMIT, $v));
        return $v & 0xFFFF;
    }

    public function plan(array $req, array $cap, int $last): array
    {
        $plan = $this->steps($req, $cap);
        if ($this->hub === null || !$this->hub->GetPropBool('DeyeTouDryRun')) {
            return $plan;
        }
        // Probelauf (seit 0.99.5): melden statt senden
        $lines = [IHUB_Text::t('Deye dry run for %s: %s command(s)', IHUB_Text::t('mode %s', (int)$req['mode']), count($plan['steps']))];
        foreach ($plan['steps'] as $s) {
            foreach ($s['words'] as $i => $v) {
                $lines[] = IHUB_Text::t('Deye dry run, not sent: function 16, register %s = %s', $s['addr'] + $i, $v);
            }
        }
        $this->hub->LogDryRun($lines);
        return ['steps' => []];
    }

    /** Ziel-SOC in 0,1 % für 1110 oder null (dann Akku-Regelung 2 ohne Ziel). Nur Modus 2 mit Leistung; Laden: obere, Entladen: untere Grenze. */
    public static function targetSoc(array $req): ?int
    {
        if ((int)$req['mode'] !== 2) {
            return null;
        }
        $w = (int)($req['watts'] ?? 0);
        if ($w > 0) {
            $p = (int)($req['socMax'] ?? 0);
            return ($p >= 1 && $p <= 99) ? $p * 10 : null;
        }
        if ($w < 0) {
            $p = (int)($req['socMin'] ?? 0);
            return ($p >= 1 && $p <= 100) ? $p * 10 : null;
        }
        return null;
    }

    private function steps(array $req, array $cap): array
    {
        $mode = (int)$req['mode'];
        if ($mode === 0) {
            return ['steps' => [['fc' => 16, 'addr' => self::REG_MODE, 'words' => [0], 'afterUs' => 0]]];
        }
        $p = self::devicePower($mode, (int)($req['watts'] ?? 0), (int)($cap['ratedW'] ?? 0));
        $soc = self::targetSoc($req);
        $steps = [['fc' => 16, 'addr' => self::REG_WATCHDOG, 'words' => [$this->watchdog($req)], 'afterUs' => self::$gapUs]];
        if ($soc !== null) {
            // Ziel vor der Regelart schreiben, damit 1105 = 5 nie mit einem alten Ziel läuft
            $steps[] = ['fc' => 16, 'addr' => self::REG_SOC, 'words' => [$soc], 'afterUs' => self::$gapUs];
        }
        $steps[] = ['fc' => 16, 'addr' => self::REG_TARGET, 'words' => [1, $soc === null ? self::STRATEGY_POWER : self::STRATEGY_POWER_SOC], 'afterUs' => self::$gapUs];
        $steps[] = ['fc' => 16, 'addr' => self::REG_POWER, 'words' => [$p], 'afterUs' => self::$gapUs];
        $steps[] = ['fc' => 16, 'addr' => self::REG_MODE, 'words' => [1], 'afterUs' => 0];
        return ['steps' => $steps];
    }

    public function readback($mb, array $req, array $cap): ?array
    {
        $r = $mb->readHolding(self::REG_MODE, 11);   // 1100-1110
        if ($r === null || count($r) < 11) {
            return null;
        }
        $r = array_values($r);
        return ['regs' => $r, 'status' => $r[0]];
    }

    public function verify(array $back, array $req, array $cap): string
    {
        $r = $back['regs'];
        $mode = (int)$req['mode'];
        $msg = 'device acknowledged, but stored %s instead of %s (register %s)';
        if ($mode === 0) {
            return $r[0] !== 0 ? IHUB_Text::t($msg, $r[0], 0, self::REG_MODE) : '';
        }
        $soc = self::targetSoc($req);
        $checks = [
            [self::REG_WATCHDOG, $r[1], $this->watchdog($req)],
            [self::REG_TARGET, $r[4], 1],
            [self::REG_BATTERY, $r[5], $soc === null ? self::STRATEGY_POWER : self::STRATEGY_POWER_SOC],
            [self::REG_POWER, $r[9], self::devicePower($mode, (int)($req['watts'] ?? 0), (int)($cap['ratedW'] ?? 0))],
        ];
        if ($soc !== null) {
            $checks[] = [self::REG_SOC, $r[10], $soc];
        }
        foreach ($checks as [$reg, $got, $want]) {
            if ($got !== $want) {
                return IHUB_Text::t($msg, $got, $want, $reg);
            }
        }
        if ($r[0] < 1 || $r[0] > 3) {
            return IHUB_Text::t($msg, $r[0], 1, self::REG_MODE);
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
        return $status >= 1 && $status <= 3;
    }

    public function effectiveFailsafeSec(array $req): int
    {
        return $this->watchdog($req);
    }
}
