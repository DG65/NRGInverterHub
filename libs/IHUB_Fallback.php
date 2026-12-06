<?php

// ---------------------------------------------------------------------------
// IHUB_Fallback — Steuerhoheit „Extern, EMS als Rückfall“ (Auftrag EMS, 06.12.2026).
// Reine Logik ohne IPS-Aufrufe, damit sie im Prüfstand ohne Kern läuft (.tools/test-fallback.php).
//
// Regeln: Im Normalfall verhält sich 'external_fallback' wie 'external' (alle Schreibzugriffe gesperrt).
// Ein Aufrufer (vorgesehen: das EMS) kann über IHUB_RequestFallback() eine zeitlich begrenzte Übernahme anfordern;
// danach gilt automatisch wieder 'external'. Die Steuerhoheit selbst ist Eigentum des Nutzers und wird nie verändert,
// die Übernahme ist ein Laufzeitzustand. In Symcon ist der Aufrufer nicht erkennbar: Schutz sind die vom Nutzer gewählte
// Steuerhoheit, die Obergrenze der Dauer und das sichtbare Protokoll mit Grund.
// ---------------------------------------------------------------------------
class IHUB_Fallback
{
    public const AUTHORITY = 'external_fallback';
    public const DEFAULT_MAX_HOURS = 12;
    public const LOG_KEEP = 10;
    public const REASON_MAX = 200;

    // Variablen (Gruppe 'diag', nur bei Instanzen mit Steuerpunkten, nie ein Steuerpunkt, nie archiviert).
    public static function vars(): array
    {
        return [
            ['fb_active',             'Fallback takeover active', 'B', '~Switch',        false, 'diag', 'The EMS has taken over write access for a limited time (control authority "External, EMS as fallback")'],
            ['fb_since',              'Takeover since',           'I', '~UnixTimestamp', false, 'diag', 'Start of the current or last takeover'],
            ['fb_until',              'Takeover until',           'I', '~UnixTimestamp', false, 'diag', 'End of the current or last takeover'],
            ['fb_reason',             'Takeover reason',          'S', '',               false, 'diag', 'Reason given by the caller for the current or last takeover'],
            ['ctl_write_denied_count', 'Refused commands (count)', 'I', '',              false, 'diag', 'Counts the write commands that were refused because of the control authority, since the variable was created'],
            ['ctl_write_denied_time', 'Last refused command',     'I', '~UnixTimestamp', false, 'diag', 'Time of the last write command that was refused because of the control authority'],
        ];
    }

    // Gespeicherter Zustand (JSON im Attribut). Leer oder defekt = keine Übernahme.
    public static function parse(string $json): array
    {
        $d = json_decode($json, true);
        if (!is_array($d) || !isset($d['until']) || !isset($d['since'])) {
            return [];
        }
        return ['since' => (int)$d['since'], 'until' => (int)$d['until'], 'reason' => (string)($d['reason'] ?? '')];
    }

    public static function isActive(array $state, string $authority, int $now): bool
    {
        return $authority === self::AUTHORITY && $state !== [] && $now >= $state['since'] && $now < $state['until'];
    }

    // Darf geschrieben werden? 'ems' immer, 'external_fallback' nur bei aktiver Übernahme, sonst nie.
    public static function writeAllowed(string $authority, array $state, int $now): bool
    {
        if ($authority === 'ems') {
            return true;
        }
        return self::isActive($state, $authority, $now);
    }

    // Prüft eine Anforderung. Rückgabe [true, ''] oder [false, Grund der Ablehnung (englischer Schlüssel für IHUB_Text)].
    public static function validate(string $authority, bool $hasControl, string $reason, int $until, int $now, int $maxHours): array
    {
        if (!$hasControl) {
            return [false, 'This instance has no control points.'];
        }
        if ($authority !== self::AUTHORITY) {
            return [false, 'The control authority of this instance is not "External, EMS as fallback".'];
        }
        if (trim($reason) === '') {
            return [false, 'A reason is required.'];
        }
        if ($until <= $now) {
            return [false, 'The end time lies in the past.'];
        }
        $max = max(1, $maxHours);
        if ($until > $now + $max * 3600) {
            return [false, 'The end time is beyond the maximum duration of this instance.'];
        }
        return [true, ''];
    }

    public static function cleanReason(string $reason): string
    {
        $r = trim(preg_replace('/\s+/u', ' ', $reason));
        return function_exists('mb_substr') ? mb_substr($r, 0, self::REASON_MAX) : substr($r, 0, self::REASON_MAX);
    }

    // Protokoll der letzten Übernahmen (JSON-Liste, neueste zuletzt).
    public static function appendLog(string $logJson, array $entry): string
    {
        $list = json_decode($logJson, true);
        if (!is_array($list)) {
            $list = [];
        }
        $list[] = $entry;
        return (string)json_encode(array_slice($list, -self::LOG_KEEP));
    }

    public static function readLog(string $logJson): array
    {
        $list = json_decode($logJson, true);
        return is_array($list) ? $list : [];
    }
}
