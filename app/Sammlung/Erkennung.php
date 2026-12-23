<?php

namespace App\Sammlung;

use App\Fachlogik\Titelsuche;
use App\Models\Erlass;
use App\Models\Publisher;
use App\Models\Rubrik;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Erkennt, was ein eingeliefertes PDF ist: neue Fassung oder neuer Erlass, Titel, Nummer, Daten, Organ, Rubrik (CX14, CX15).
 * Regeln statt KI: nachvollziehbar, ohne Dienst von aussen. Was nicht genau passt, bleibt ein Vorschlag.
 */
final class Erkennung
{
    private const MONTHS = ['januar' => 1, 'februar' => 2, 'märz' => 3, 'maerz' => 3, 'april' => 4, 'mai' => 5, 'juni' => 6, 'juli' => 7, 'august' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'dezember' => 12];

    private const DATE = '(\d{1,2})\.\s?(?:(\d{1,2})\.\s?|(\p{L}+)\s)((?:19|20)\d\d)';

    private const ISSUERS = ['Gemeindeversammlung', 'Schulgemeindeversammlung', 'Urnenabstimmung', 'Schulpflege', 'Gemeinderat', 'Stadtrat', 'Gemeindeparlament', 'Verbandsvorstand', 'Schulleitungskonferenz', 'Schulkonferenz', 'Schulleitung'];

    /** @var Collection<int, Erlass> */
    private readonly Collection $acts;

    public function __construct(private readonly Publisher $publisher)
    {
        $this->acts = Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->get();
    }

    /** @return array{sicher: bool, reason: string, title: string, order_number: string|null, section_id: string|null, act_type: string, document_class: string, valid_from: string|null, resolved_on: string|null, issuer: string|null, template_entry_id: string|null, legal_act_id: string|null} */
    public function detect(string $fileName, ?string $markdown): array
    {
        $name = self::baseName($fileName);
        $number = self::number($name);
        $title = self::title($name, $markdown);
        $entry = Muster::exact($name);
        $exact = $entry !== null;
        [$act, $reason] = $this->known($name, $title, $number, $entry);
        $sure = $act !== null && $reason !== 'aehnlich';
        $entry ??= Muster::similar($title) ?? Muster::similar($name);
        $section = $act !== null ? $act->section_id : $this->section($title, $number, $entry);
        [$type, $class] = $act !== null
            ? [(string) $act->getAttribute('act_type'), (string) ($act->getAttribute('document_class') ?? 'unclear')]
            : self::kind($title, $entry);

        return [
            'sicher' => $sure || ($exact && $act === null && $section !== null),
            'reason' => match (true) {
                $act !== null => match ($reason) {
                    'nummer' => "Nummer {$number} gehört zu «{$act->title}»", 'muster' => "entspricht dem Muster und damit «{$act->title}»",
                    'titel' => "gleicher Titel wie «{$act->title}»", default => "ähnlicher Titel wie «{$act->title}»",
                },
                $exact => "entspricht dem Muster «{$entry?->number} {$entry?->title}»",
                default => $section === null ? 'Rubrik bitte wählen' : 'Rubrik nach ähnlichen Erlassen vorgeschlagen',
            },
            'title' => $act !== null ? $act->title : ($exact && $entry !== null ? $entry->title : $title),
            'order_number' => $act !== null ? $act->getAttribute('order_number') : ($number ?? ($exact ? $entry?->number : null)),
            'section_id' => $section, 'act_type' => $type, 'document_class' => $class,
            'valid_from' => self::validFrom($markdown ?? '') ?? self::fileDate($name), 'resolved_on' => self::resolvedOn($markdown ?? ''), 'issuer' => self::issuer($markdown ?? ''),
            'template_entry_id' => $act !== null ? ($act->getAttribute('template_entry_id') ?? $entry?->id) : $entry?->id, 'legal_act_id' => $act?->id,
        ];
    }

    /** @return array{Erlass|null, string} Erlass und Grund: nummer, muster, titel oder aehnlich */
    private function known(string $name, string $title, ?string $number, ?stdClass $entry): array
    {
        $only = fn (Collection $found): ?Erlass => $found->count() === 1 ? $found->first() : null;
        $core = Erlasse::core($name);
        if ($entry !== null && ($act = $only($this->acts->where('template_entry_id', $entry->id))) !== null) {
            return [$act, 'muster'];
        }
        // Nummer allein genügt nur, wenn der Titel nicht widerspricht
        if ($number !== null && ($act = $only($this->acts->filter(fn (Erlass $a): bool => $a->getAttribute('order_number') === $number || self::number($a->title) === $number))) !== null) {
            return [$act, self::words($name) === [] || self::overlap($name, $act->title) > 0 || self::overlap($title, $act->title) > 0 ? 'nummer' : 'aehnlich'];
        }
        if ($core !== '' && ($act = $only($this->acts->filter(fn (Erlass $a): bool => Erlasse::core($a->title) === $core))) !== null) {
            // «Jahresrechnung 2025» ist nicht einfach die neue Fassung der «Jahresrechnung 2024»
            return [$act, self::years($name) === self::years($act->title) ? 'titel' : 'aehnlich'];
        }
        $wanted = Erlasse::core($title);
        if ($wanted !== '' && ($act = $only($this->acts->filter(fn (Erlass $a): bool => Erlasse::core($a->title) === $wanted))) !== null) {
            return [$act, 'aehnlich'];   // Titel aus dem PDF gelesen: bestätigen lassen
        }

        return [null, ''];
    }

    /** Rubrik mit den ähnlichsten Erlassen: gleicher Anfang der Nummer, sonst gemeinsame Wörter, sonst Sachgebiet des Musters. */
    private function section(string $title, ?string $number, ?stdClass $entry): ?string
    {
        $inSection = $this->acts->whereNotNull('section_id');
        if ($number !== null) {
            for ($prefix = $number; str_contains($prefix, '.'); $prefix = substr($prefix, 0, (int) strrpos($prefix, '.'))) {
                $start = substr($prefix, 0, (int) strrpos($prefix, '.')).'.';
                $same = $inSection->filter(fn (Erlass $a): bool => str_starts_with((string) ($a->getAttribute('order_number') ?? self::number($a->title)), $start));
                if ($same->isNotEmpty()) {
                    return self::most($same);
                }
            }
        }
        $scores = $inSection->map(fn (Erlass $a): int => self::overlap($title, $a->title));
        $best = (int) $scores->max();
        if ($best > 0) {
            return self::most($inSection->filter(fn (Erlass $a, int $k): bool => $scores[$k] === $best));
        }
        if ($entry === null) {
            return null;
        }
        $area = Muster::entries()->where('area_number', $entry->area_number)->pluck('id')->all();
        $same = $inSection->whereIn('template_entry_id', $area);

        return $same->isNotEmpty() ? self::most($same) : Rubrik::query()->where('publisher_id', $this->publisher->id)->get()->first(fn (Rubrik $s): bool => self::overlap($s->title, (string) $entry->area_title) > 0)?->id;
    }

    /** @param  Collection<int, Erlass>  $acts */
    private static function most(Collection $acts): string
    {
        return (string) $acts->countBy('section_id')->sortDesc()->keys()->first();
    }

    /** @return array{string, string} Art und Dokumenttyp */
    private static function kind(string $title, ?stdClass $entry): array
    {
        if ($entry?->act_type !== null) {
            return [$entry->act_type, $entry->document_class ?? 'unclear'];
        }
        $t = Titelsuche::normalize($title);

        return match (true) {
            preg_match('/vertrag|vereinbarung|statuten/', $t) === 1 => ['contract', 'A'],
            preg_match('/geschaeftsordnung|reglement|tarif|hausordnung|schulordnung/', $t) === 1 => ['authority_act', 'A'],
            preg_match('/verordnung|gemeindeordnung|satzung/', $t) === 1 => ['municipal_act', 'A'],
            preg_match('/zonenplan|zonenordnung|gestaltungsplan|richtplan/', $t) === 1 => ['zoning_plan', 'A'],
            preg_match('/konzept|leitbild|richtlinie|weisung|programm/', $t) === 1 => ['non_legislative', 'B'],
            preg_match('/merkblatt|formular|wegleitung|broschuere|flyer/', $t) === 1 => ['non_legislative', 'C'],
            default => ['unclear', 'unclear'],
        };
    }

    public static function baseName(string $fileName): string
    {
        return trim((string) preg_replace(['/\.(pdf|md|markdown)$/i', '/[_\s]+/u'], ['', ' '], basename(str_replace('\\', '/', $fileName))));
    }

    /** Ordnungsnummer am Anfang: «500.1», «2.8», «732.1.2»; nie ein Datum. */
    private static function number(string $name): ?string
    {
        return preg_match('/^(?:SR\s*)?(\d{1,3}(?:\.\d{1,3}){0,4})(?=$|[\s_-])/u', $name, $m) === 1 && preg_match('/^\d{1,2}\.\d{1,2}\.(?:19|20)?\d\d\b/', $name) !== 1 ? $m[1] : null;
    }

    /** Titel aus dem PDF, wenn er wie einer aussieht, sonst der Dateiname ohne Nummer und Datum. */
    private static function title(string $name, ?string $markdown): string
    {
        $fromFile = trim((string) preg_replace(['/^(?:SR\s*)?\d{1,3}(?:\.\d{1,3}){0,4}[\s_-]+/u', '/^(?:19|20)\d\d[-. ]?\d\d[-. ]?\d\d[\s_-]*/', '/[\s_-]*(?:\b(?:ab|vom|stand|per)\s+)?(?:(?:19|20)\d\d[-. ]?\d\d[-. ]?\d\d|\d{1,2}\.\d{1,2}\.(?:19|20)\d\d)$/iu', '/[\s_-]+(?:def|definitiv|final|v\d+)$/iu'], '', $name));
        if ($markdown !== null && preg_match('/^# (.{6,160})$/mu', mb_substr($markdown, 0, 1500), $m) === 1 && preg_match('/\p{Ll}/u', $m[1]) === 1 && self::kind($m[1], null)[0] !== 'unclear') {
            return $m[1];
        }

        return $fromFile !== '' ? mb_strtoupper(mb_substr($fromFile, 0, 1)).mb_substr($fromFile, 1, 299) : $name;
    }

    private static function validFrom(string $text): ?string
    {
        $patterns = [
            '/(?:tritt|treten|trat)\b[^.§]{0,160}?\b(?:am|per|auf|ab)\s+(?:den\s+)?'.self::DATE.'/iu',
            '/in\s+Kraft\s+(?:seit|ab|per|am|gesetzt\s+(?:per|auf|am))\s*:?\s*(?:dem\s+|den\s+)?'.self::DATE.'/iu',
            '/(?:Inkraftsetzung|Inkrafttreten|gültig\s+ab|gilt\s+ab)\b[^.§]{0,60}?'.self::DATE.'/iu',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m) === 1 && ($date = self::date(array_slice($m, 1))) !== null) {
                return $date;
            }
        }

        return null;
    }

    private static function resolvedOn(string $text): ?string
    {
        foreach (['/(?:beschlossen|genehmigt|erlassen|verabschiedet|festgesetzt)\b[^.§]{0,100}?\b(?:am|vom)\s+'.self::DATE.'/iu', '/\bvom\s+'.self::DATE.'/iu'] as $i => $pattern) {
            if (preg_match($pattern, $i === 0 ? $text : mb_substr($text, 0, 1500), $m) === 1 && ($date = self::date(array_slice($m, 1))) !== null) {
                return $date;
            }
        }

        return null;
    }

    private static function issuer(string $text): ?string
    {
        $head = mb_substr($text, 0, 2500);
        if (preg_match('/\b(?:Die|Der)\s+('.implode('|', self::ISSUERS).')\b[^.]{0,120}?\b(?:erlässt|beschliesst|verordnet|gestützt)/u', $head, $m) === 1) {
            return $m[1];
        }

        return preg_match('/(?:von|durch|an)\s+(?:der|die|dem)\s+('.implode('|', self::ISSUERS).')\b/u', $text, $m) === 1 ? $m[1] : null;
    }

    /** «…_2024-08-01» oder «20240801_…» im Dateinamen */
    private static function fileDate(string $name): ?string
    {
        return preg_match('/(?<!\d)((?:19|20)\d\d)[-. ]?(0\d|1[0-2])[-. ]?([0-2]\d|3[01])(?!\d)/', $name, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? "{$m[1]}-{$m[2]}-{$m[3]}" : null;
    }

    /** @param  array<array-key, string>  $m  Tag, Monat als Zahl, Monat als Wort, Jahr */
    private static function date(array $m): ?string
    {
        $month = $m[1] !== '' ? (int) $m[1] : (self::MONTHS[mb_strtolower($m[2])] ?? 0);

        return checkdate($month, (int) $m[0], (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $month, $m[0]) : null;
    }

    /** @return list<string> Jahrzahlen, die nicht zu einem Datum gehören */
    private static function years(string $title): array
    {
        preg_match_all('/(?<![\d.])(?:19|20)\d\d(?![\d.-]\d|\d)/', str_replace('_', ' ', $title), $m);

        return array_values(array_unique($m[0]));
    }

    private static function overlap(string $a, string $b): int
    {
        return count(array_intersect(self::words($a), self::words($b)));
    }

    /** @return list<string> kennzeichnende Wörter eines Titels */
    private static function words(string $title): array
    {
        $words = preg_split('/[^a-z]+/', Titelsuche::normalize($title)) ?: [];

        return array_values(array_unique(array_filter($words, fn (string $w): bool => strlen($w) > 4 && ! in_array($w, ['reglement', 'verordnung', 'konzept', 'gemeinde', 'schule', 'schulgemeinde', 'ueber', 'version', 'fassung', 'stand', 'vertrag', 'betreffend'], true))));
    }
}
