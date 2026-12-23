<?php

namespace App\Fachlogik;

/** Suche in Titeln kommunaler Dokumente mit den Suchmustern der Redaktion (Knoten, Themen, Pflichtkatalog). */
final class Titelsuche
{
    /** Beschlüsse, Protokolle und Ankündigungen gelten nicht als Erlass … */
    private const DECISION = 'beschluss|beschluesse|protokoll|verhandlungsbericht|traktand|abnahme|einladung|ankuendigung|praesentation|beleuchtend|formularsatz|wahl|konstituierung|interessenbindung';

    /** … ausser der Titel nennt selbst einen Erlass. */
    private const ACT = 'reglement|verordnung|statut|ordnung|vertrag';

    /** Kleinschreibung, Umlaute aufgelöst, Trenn- und Unterstriche als Leerzeichen. */
    public static function normalize(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'é' => 'e', '_' => ' ', '-' => ' ']);

        return (string) preg_replace('/\s+/u', ' ', $text);
    }

    public static function isDecision(string $normalized): bool
    {
        return self::found(self::DECISION, $normalized) && ! self::found(self::ACT, $normalized);
    }

    public static function found(?string $pattern, string $normalized): bool
    {
        return $pattern !== null && $pattern !== '' && preg_match(self::regex($pattern), $normalized) === 1;
    }

    public static function valid(string $pattern): bool
    {
        return @preg_match(self::regex($pattern), '') !== false;
    }

    private static function regex(string $pattern): string
    {
        return '~'.str_replace('~', '\~', $pattern).'~u';
    }
}
