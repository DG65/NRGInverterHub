<?php

// ---------------------------------------------------------------------------
// IHUB_DeyeDriver — Deye Hybrid-Wechselrichter (SG04LP3-Serie). Direkte
// Registeradressierung, ausschließlich Einzelregister (FC 0x03).
// Register 2026-07-16 gegen eine community-getestete Deye-Modbus-Vorlage
// aus dem IP-Symcon-Forum übernommen (getestet an einem Deye 8K-SG04LP3).
// ---------------------------------------------------------------------------

class IHUB_DeyeDriver implements IHUB_InverterDriverInterface
{
    public function getBaseVars()
    {
        return [
            ['connected', 'Connection',        'B', '~Alert.Reversed', false, 'errors', ''],
            ['status',    'Operating status',    'I', '',                true,  'device', 'RO 500'],
            ['pv_total',  'PV total power', 'F', 'DYE.Watt',        true,  'pv',     'Σ RO 672+673'],
            ['bat_power', 'Bat. power',     'F', 'DYE.Watt',        true,  'bat',    'RO 590'],
        ];
    }

    public function getOptionalGroups()
    {
        return [
            'GroupPV' => ['caption' => 'PV details (string 1+2)', 'vars' => [
                ['pv1_power', 'PV1 power', 'F', 'DYE.Watt',   true,  'pv', 'RO 672'],
                ['pv1_volt',  'PV1 voltage', 'F', 'DYE.Volt',   false, 'pv', 'RO 676'],
                ['pv1_curr',  'PV1 current',    'F', 'DYE.Ampere', false, 'pv', 'RO 677'],
                ['pv2_power', 'PV2 power', 'F', 'DYE.Watt',   true,  'pv', 'RO 673'],
                ['pv2_volt',  'PV2 voltage', 'F', 'DYE.Volt',   false, 'pv', 'RO 678'],
                ['pv2_curr',  'PV2 current',    'F', 'DYE.Ampere', false, 'pv', 'RO 679'],
            ]],
            'GroupGrid' => ['caption' => 'Grid (voltage, current per phase, frequency)', 'vars' => [
                ['grid_l1_volt', 'Grid L1 voltage', 'F', 'DYE.Volt',   false, 'grid', 'RO 598'],
                ['grid_l2_volt', 'Grid L2 voltage', 'F', 'DYE.Volt',   false, 'grid', 'RO 599'],
                ['grid_l3_volt', 'Grid L3 voltage', 'F', 'DYE.Volt',   false, 'grid', 'RO 600'],
                ['grid_l1_curr', 'Grid L1 current',    'F', 'DYE.Ampere', false, 'grid', 'RO 613'],
                ['grid_l2_curr', 'Grid L2 current',    'F', 'DYE.Ampere', false, 'grid', 'RO 614'],
                ['grid_l3_curr', 'Grid L3 current',    'F', 'DYE.Ampere', false, 'grid', 'RO 615'],
                ['grid_total',   'Grid import total',  'F', 'DYE.Watt',   true,  'grid', 'RO 619'],
                ['grid_freq',    'Grid frequency',      'F', 'DYE.Hertz',  false, 'grid', 'RO 638'],
                // Netzanschlusspunkt im Vertragsvorzeichen (+ = Einspeisung), seit 0.97.4. Register 625 = netzseitige Gesamtleistung (folgt der Einstellung
                // interner/externer Wandler, Doku V104.1/V105.1). Das Vorzeichen am Gerät (+ = Bezug angenommen) ist NICHT belegt; "Zähler invertieren" gilt.
                ['meter_total',  'Grid power (meter)',  'F', 'TEMPLATE:POWER', true,  'grid', 'RO 625'],
            ]],
            'GroupBat' => ['caption' => 'Battery (voltage, current, SOC, temperature)', 'vars' => [
                ['bat_volt', 'Bat. voltage',   'F', 'DYE.Volt',     false, 'bat', 'RO 587'],
                ['bat_soc',  'Bat. SOC',        'I', '~Battery.100', true,  'bat', 'RO 588'],
                ['bat_curr', 'Bat. current',      'F', 'DYE.Ampere',   false, 'bat', 'RO 591'],
                ['bat_temp', 'Bat. temperature', 'F', '~Temperature', true,  'bat', 'RO 586'],
            ]],
            'GroupLoad' => ['caption' => 'House consumption (load)', 'vars' => [
                ['load_l1',    'Load L1',      'F', 'DYE.Watt', true, 'device', 'RO 650'],
                ['load_l2',    'Load L2',      'F', 'DYE.Watt', true, 'device', 'RO 651'],
                ['load_l3',    'Load L3',      'F', 'DYE.Watt', true, 'device', 'RO 652'],
                ['load_total', 'Load total',  'F', 'DYE.Watt', true, 'device', 'RO 653'],
            ]],
            'GroupEnergy' => ['caption' => 'Energy meters (day/total)', 'vars' => [
                ['e_charge_day',    'Bat. charge today',    'F', '~Electricity', true, 'energy', 'RO 514'],
                ['e_disch_day',     'Bat. discharge today', 'F', '~Electricity', true, 'energy', 'RO 515'],
                ['e_charge_total',  'Bat. charge total',   'F', '~Electricity', true, 'energy', 'RO 516'],
                ['e_disch_total',   'Bat. discharge total','F', '~Electricity', true, 'energy', 'RO 518'],
                ['e_buy_day',       'Grid import today',     'F', '~Electricity', true, 'energy', 'RO 520'],
                ['e_sell_day',      'Feed-in today',   'F', '~Electricity', true, 'energy', 'RO 521'],
                ['e_buy_total',     'Grid import total',    'F', '~Electricity', true, 'energy', 'RO 522'],
                ['e_sell_total',    'Feed-in total',  'F', '~Electricity', true, 'energy', 'RO 524'],
                ['e_load_day',      'House consumption today', 'F', '~Electricity', true, 'energy', 'RO 526'],
                ['e_load_total',    'House consumption total','F', '~Electricity', true, 'energy', 'RO 527'],
                ['e_pv_day',        'PV today',            'F', '~Electricity', true, 'energy', 'RO 529'],
                ['e_pv_total',      'PV total',           'F', '~Electricity', true, 'energy', 'RO 534'],
            ]],
            'GroupControl' => ['caption' => 'Control', 'vars' => array_merge([
                ['ctl_onoff', 'Inverter on/off', 'B', '~Switch', false, 'control', 'RW 80'],
                ['deye_write_count', 'Write operations on the Deye (registers)', 'I', '', true, 'device', 'every register sent, counted since 0.99.4; a dry run does not count'],
                ['rc_discharge', 'Remote control: discharging possible', 'B', '~Switch', false, 'device', 'false = grid charging only (time of use), no discharge or feed-in setpoint'],
            ], IHUB_RemoteControl::vars())],
        ];
    }

    public function getExtraBooleanProperties()
    {
        return [];
    }

    public function getProfiles()
    {
        return [
            'DYE.Watt'   => [VARIABLETYPE_FLOAT, ' W',  -40000.0, 40000.0, 1.0,  0],
            'DYE.Volt'   => [VARIABLETYPE_FLOAT, ' V',       0.0,  1000.0, 0.1,  1],
            'DYE.Ampere' => [VARIABLETYPE_FLOAT, ' A',    -200.0,   200.0, 0.1,  1],
            'DYE.Hertz'  => [VARIABLETYPE_FLOAT, ' Hz',     45.0,    65.0, 0.01, 2],
        ] + IHUB_RemoteControl::profiles();
    }

    public function getEnumProfiles()
    {
        return IHUB_RemoteControl::enumProfiles();
    }

    public function readFast($mb, $hub)
    {
        $status = $mb->readHolding(500, 1);
        $pv     = $mb->readHolding(672, 8);   // 672-679: PV1/2 power,volt,curr interleaved
        $bat    = $mb->readHolding(586, 6);   // 586-591: temp,volt,soc,-,power,current
        $grid   = $mb->readHolding(598, 3);   // 598-600: L1-L3 Spannung
        $gcurr  = $mb->readHolding(613, 7);   // 613-615: L1-L3 Strom (externer Wandler, 0,01 A), 616-618: Leistung je Phase, 619: Gesamtleistung
        $gside  = $mb->readHolding(625, 1);   // 625: netzseitige Gesamtleistung (interner/externer Wandler nach Einstellung)
        $freq   = $mb->readHolding(638, 1);
        $load   = $mb->readHolding(650, 4);   // 650-653

        // Hochvoltgeräte (Register 0 = HV) liefern Leistungen in 10 W und die Batteriespannung in 0,1 V (Fund slawa, SUN-15K-SG01HP3).
        // Antwortet Register 0 nicht, bleiben diese Werte stehen, statt falsch skaliert zu werden.
        $reg0 = $mb->readHolding(0, 1);
        $hv = $reg0 !== null && IHUB_RemoteDeyeTou::deviceType($mb->u16($reg0, 0)) === IHUB_RemoteDeyeTou::TYPE_HV;
        $unit = $hv ? 10 : 1;
        if ($reg0 === null) {
            $pv = null;
        }

        $ok = ($status !== null);
        $hub->SetVarBool('connected', $ok);
        if (!$ok) {
            return false;
        }

        $hub->SetVarInt('status', $mb->u16($status, 0));

        $pv1w = ($pv !== null) ? $mb->s16($pv, 0) * $unit : 0;
        $pv2w = ($pv !== null) ? $mb->s16($pv, 1) * $unit : 0;
        if ($reg0 !== null) {
            $hub->SetVarFloat('pv_total', (float)($pv1w + $pv2w));
        }

        if ($bat !== null && $reg0 !== null) {
            $hub->SetVarFloat('bat_power', (float)($mb->s16($bat, 4) * $unit));
        }

        if ($hub->GetPropBool('GroupPV') && $pv !== null) {
            $hub->SetVarFloat('pv1_power', (float)$pv1w);
            $hub->SetVarFloat('pv1_volt',  $mb->u16($pv, 4) / 10.0);
            $hub->SetVarFloat('pv1_curr',  $mb->u16($pv, 5) / 10.0);
            $hub->SetVarFloat('pv2_power', (float)$pv2w);
            $hub->SetVarFloat('pv2_volt',  $mb->u16($pv, 6) / 10.0);
            $hub->SetVarFloat('pv2_curr',  $mb->u16($pv, 7) / 10.0);
        }

        if ($hub->GetPropBool('GroupGrid')) {
            if ($grid !== null) {
                $hub->SetVarFloat('grid_l1_volt', $mb->u16($grid, 0) / 10.0);
                $hub->SetVarFloat('grid_l2_volt', $mb->u16($grid, 1) / 10.0);
                $hub->SetVarFloat('grid_l3_volt', $mb->u16($grid, 2) / 10.0);
            }
            if ($gcurr !== null) {
                $hub->SetVarFloat('grid_l1_curr', $mb->s16($gcurr, 0) / 100.0);
                $hub->SetVarFloat('grid_l2_curr', $mb->s16($gcurr, 1) / 100.0);
                $hub->SetVarFloat('grid_l3_curr', $mb->s16($gcurr, 2) / 100.0);
                $hub->SetVarFloat('grid_total',   (float)$mb->s16($gcurr, 6));
            }
            if ($gside !== null) {
                $hub->SetVarFloat('meter_total', -(float)$mb->s16($gside, 0));   // Gerät + = Bezug (angenommen) -> + = Einspeisung
            }
            if ($freq !== null) {
                $hub->SetVarFloat('grid_freq', $mb->u16($freq, 0) / 100.0);
            }
        }

        if ($hub->GetPropBool('GroupBat') && $bat !== null) {
            // Register 586: 0,1 °C mit Offset 1000 (Bereich 0..3000, 1000 = 0 °C; Fund boni127 20.12.2026: 1190 war als 119 °C angekommen)
            $hub->SetVarFloat('bat_temp', ($mb->u16($bat, 0) - 1000) / 10.0);
            if ($reg0 !== null) {
                $hub->SetVarFloat('bat_volt', $mb->u16($bat, 1) / ($hv ? 10.0 : 100.0));
            }
            $hub->SetVarInt('bat_soc',    $mb->u16($bat, 2));
            $hub->SetVarFloat('bat_curr', $mb->s16($bat, 5) / 100.0);
        }

        if ($hub->GetPropBool('GroupLoad') && $load !== null) {
            $hub->SetVarFloat('load_l1',    (float)$mb->s16($load, 0));
            $hub->SetVarFloat('load_l2',    (float)$mb->s16($load, 1));
            $hub->SetVarFloat('load_l3',    (float)$mb->s16($load, 2));
            $hub->SetVarFloat('load_total', (float)$mb->s16($load, 3));
        }

        return true;
    }

    public function readSlow($mb, $hub)
    {
        if ($hub->GetPropBool('GroupControl')) {
            $this->refreshRemote($mb, $hub);
        }
        $this->maintainTou($mb, $hub);
        if (!$hub->GetPropBool('GroupEnergy')) {
            return;
        }
        // Hochvolt ab Firmware 1098 (Register 15, BCD-artig: 0x1098) zählt in ganzen kWh, sonst 0,1 kWh (Fund slawa, so auch kbialek).
        // Ist Gerätetyp oder Firmware nicht lesbar, bleiben die Zähler stehen: ein falscher Faktor verfälscht das Archiv.
        $reg0 = $mb->readHolding(0, 1);
        if ($reg0 === null) {
            return;
        }
        $div = 10.0;
        if (IHUB_RemoteDeyeTou::deviceType($mb->u16($reg0, 0)) === IHUB_RemoteDeyeTou::TYPE_HV) {
            $fw = $mb->readHolding(15, 1);
            if ($fw === null) {
                return;
            }
            if ($mb->u16($fw, 0) >= 0x1098) {
                $div = 1.0;
            }
        }
        // Gesamtzähler: niederes Wort zuerst. Nur 16 Bit gelesen liefen sie bei 6553,5 kWh über.
        $total = function ($blk, $off) use ($mb) {
            return $mb->u16($blk, $off) + 65536 * $mb->u16($blk, $off + 1);
        };
        $e1 = $mb->readHolding(514, 12); // 514-525, Gesamtzähler 32 Bit (niederes Wort zuerst)
        if ($e1 !== null) {
            $hub->SetVarFloat('e_charge_day',   $mb->u16($e1, 0) / $div);
            $hub->SetVarFloat('e_disch_day',    $mb->u16($e1, 1) / $div);
            $hub->SetVarFloat('e_charge_total', $total($e1, 2) / $div);
            $hub->SetVarFloat('e_disch_total',  $total($e1, 4) / $div);
            $hub->SetVarFloat('e_buy_day',      $mb->u16($e1, 6) / $div);
            $hub->SetVarFloat('e_sell_day',     $mb->u16($e1, 7) / $div);
            $hub->SetVarFloat('e_buy_total',    $total($e1, 8) / $div);
            $hub->SetVarFloat('e_sell_total',   $total($e1, 10) / $div);
        }
        $e2 = $mb->readHolding(526, 10); // 526-535
        if ($e2 !== null) {
            $hub->SetVarFloat('e_load_day',   $mb->u16($e2, 0) / $div);
            $hub->SetVarFloat('e_load_total', $total($e2, 1) / $div);
            $hub->SetVarFloat('e_pv_day',     $mb->u16($e2, 3) / $div);
            $hub->SetVarFloat('e_pv_total',   $total($e2, 8) / $div);
        }
    }

    // Fernmodus 1100, wenn das Gerät ihn hat; sonst, nur mit der Option "Zeitfenster durch EMS verwalten", die Zeitfenster.
    private function remoteAdapter($mb, $hub): IHUB_RemoteAdapter
    {
        $known = $hub->GetVarInt('rc_version');
        if (!$hub->GetPropBool('DeyeTouManage')) {
            if ($known === IHUB_RemoteDeyeTou::VERSION) {
                $hub->SetVarInt('rc_version', 0);   // nie mit der Zeitfenster-Fähigkeit nach 1100 schreiben
            }
            return new IHUB_RemoteDeye($hub);
        }
        if ($known === 1) {
            return new IHUB_RemoteDeye($hub);
        }
        if ($known !== IHUB_RemoteDeyeTou::VERSION) {
            $cap = (new IHUB_RemoteDeye())->capability($mb);
            if ($cap === null || !empty($cap['available'])) {
                return new IHUB_RemoteDeye($hub);   // keine Antwort: nicht auf die Zeitfenster ausweichen
            }
        }
        return new IHUB_RemoteDeyeTou($hub);
    }

    private function refreshRemote($mb, $hub): void
    {
        $adapter = new IHUB_RemoteDeye($hub);
        $cap = $adapter->capability($mb);
        if ($cap === null) {
            return;
        }
        // 0xFFFF in 1100 (Funktion da, nie eingeschaltet) ist kein Grund, von einem laufenden Zeitfensterweg abzuspringen
        $stayTou = !empty($cap['unset']) && $hub->GetVarInt('rc_version') === IHUB_RemoteDeyeTou::VERSION;
        if ((empty($cap['available']) || $stayTou) && $hub->GetPropBool('DeyeTouManage')) {
            $adapter = new IHUB_RemoteDeyeTou($hub);
            $cap = $adapter->capability($mb);
            if ($cap !== null && empty($cap['available'])) {
                $hub->WarnOnce('DeyeTouType', $adapter->capabilityError($cap));   // nicht still ablehnen
            }
        }
        IHUB_RemoteControl::refresh($adapter, $mb, $hub, $cap, false);
        $hub->SetVarBool('rc_discharge', !($adapter instanceof IHUB_RemoteDeyeTou));
    }

    // Zeitfenster pflegen oder, nach dem Ausschalten, den gesicherten Zeitplan zurückschreiben. Nur mit Steuerhoheit.
    private function maintainTou($mb, $hub): void
    {
        $on = $hub->GetPropBool('DeyeTouManage') && $hub->GetPropBool('GroupControl');
        if (!$on && $hub->GetDeyeTouState() === '') {
            return;
        }
        if (!$hub->CanWrite()) {
            return;
        }
        $mb = new IHUB_DeyeWriteCounter($mb, $hub);
        $tou = new IHUB_RemoteDeyeTou($hub);
        if (!$on) {
            if (!$tou->restore($mb, $err)) {
                $hub->WarnUser(IHUB_Text::t('Deye time of use: the previous schedule could not be restored: %s', $err));
            }
            return;
        }
        if ($hub->GetVarInt('rc_version') !== IHUB_RemoteDeyeTou::VERSION) {
            return;
        }
        $cap = IHUB_RemoteControl::knownCapability($hub);
        if (!$tou->maintain($mb, $cap, $err)) {
            $hub->WarnUser(IHUB_Text::t('Remote control could not be applied: %s', $err));
        }
    }

    public function readDeviceInfo($mb, $hub)
    {
        // Kein separates Geräteinfo-Register in der ersten Ausbaustufe gelesen.
    }

    public function writeControl($mb, $hub, $ident, $value)
    {
        $mb = new IHUB_DeyeWriteCounter($mb, $hub);
        if (strpos($ident, 'ctl_rc_') === 0 && IHUB_RemoteControl::control($this->remoteAdapter($mb, $hub), $mb, $hub, $ident, $value)) {
            return;
        }
        if ($ident === 'ctl_onoff') {
            $val = (bool)$value ? 1 : 0;
            if ($hub->GetPropBool('DeyeTouDryRun')) {
                $hub->LogDryRun([IHUB_Text::t('Deye dry run, not sent: function 6, register %s = %s', 80, $val)]);
                return;
            }
            if ($mb->writeSingle(80, $val)) {
                $hub->SetVarBool('ctl_onoff', (bool)$value);
            }
        }
    }
}

// Zählt jedes an den Deye gesendete Register (auch Wiederholungen und abgelehnte), Wunsch boni127: wie oft der Speicher im Gerät
// beschrieben wird. Alles andere geht unverändert an den Modbus-Client.
class IHUB_DeyeWriteCounter
{
    private $mb;
    private $hub;

    public function __construct($mb, $hub)
    {
        $this->mb = $mb;
        $this->hub = $hub;
    }

    public function writeSingle($reg, $value)
    {
        $this->add(1);
        return $this->mb->writeSingle($reg, $value);
    }

    public function writeMultiple($start, $values)
    {
        $this->add(count($values));
        return $this->mb->writeMultiple($start, $values);
    }

    private function add(int $n): void
    {
        $this->hub->SetVarInt('deye_write_count', max(0, (int)$this->hub->GetVarInt('deye_write_count')) + $n);
    }

    public function __call($name, $args)
    {
        return $this->mb->$name(...$args);
    }

    public function __get($name)
    {
        return $this->mb->$name;
    }

    public function __isset($name)
    {
        return isset($this->mb->$name);
    }
}
