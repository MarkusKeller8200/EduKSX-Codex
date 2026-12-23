<?php

namespace App\Fachlogik;

use App\Bestand\Felder;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Neueste Textfassung je Erlass (Grundlage für Belegstellen und Auszüge), je Aufruf einmal geladen. */
final class Texte
{
    /** @var array<string, array{nummer: string, text: string, key: string, fundstelle: string, titel: string}|null> */
    private array $latest = [];

    /** @return array{nummer: string, text: string, key: string, fundstelle: string, titel: string}|null */
    public function latest(string $actId): ?array
    {
        if (! array_key_exists($actId, $this->latest)) {
            $row = DB::table('act_versions')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->where('legal_act_id', $actId)->whereNotNull('text_markdown')
                ->where('act_versions.status', '<>', 'draft')->get(['supplement_number', 'text_markdown', 'act_key', 'citation', 'legal_acts.title', 'act_versions.extra', 'valid_from'])
                ->sortBy(fn (stdClass $v): string => sprintf('%s:%05d', $v->valid_from ?? '0000-00-00', Felder::json($v->extra)['text']['position'] ?? 99999))->last();
            $this->latest[$actId] = $row === null ? null : [
                'nummer' => (string) $row->supplement_number, 'text' => (string) $row->text_markdown, 'key' => $row->act_key, 'fundstelle' => (string) $row->citation, 'titel' => $row->title,
            ];
        }

        return $this->latest[$actId];
    }
}
