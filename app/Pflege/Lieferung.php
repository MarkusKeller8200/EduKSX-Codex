<?php

namespace App\Pflege;

use App\Bestand\Felder;
use App\Models\Inhaltsimport;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Nimmt Inhaltspakete entgegen (CDX-F-20 bis 24): prüft jeden Eintrag und vergleicht ihn mit dem veröffentlichten Stand. Ein
 * Probelauf hält nur den Bericht fest, eine Übernahme legt Entwürfe an. Öffentlich wird erst, was {@see Freigabe} freigibt.
 */
final class Lieferung
{
    /** Höchstens so viele Einträge je Lieferung (CDX-NF-08) */
    public const MAX_ENTRIES = 10000;

    /**
     * @param  array<array-key, mixed>  $bundle
     * @param  array{source_kind: string, file_name?: string|null, file_sha256?: string|null, research_note?: string|null, based_on_import_id?: string|null}  $origin
     *
     * @throws ValidationException wenn das Paket als Ganzes nicht lesbar ist
     */
    public function submit(array $bundle, bool $apply, array $origin, ?string $userId = null): Inhaltsimport
    {
        $this->assertReadable($bundle);
        $items = $this->compare($bundle);
        $failed = in_array('error', array_column($items, 'outcome'), true);
        $summary = [];
        foreach ($items as $item) {
            $summary[$item['content_type']][$item['action']] = ($summary[$item['content_type']][$item['action']] ?? 0) + 1;
            if ($item['outcome'] !== 'ok') {
                $summary[$item['content_type']][$item['outcome']] = ($summary[$item['content_type']][$item['outcome']] ?? 0) + 1;
            }
        }
        $applied = $apply && ! $failed;
        $sources = array_values(array_filter((array) ($bundle['sources'] ?? []), is_string(...)));

        return DB::transaction(function () use ($bundle, $origin, $userId, $items, $failed, $summary, $apply, $applied, $sources): Inhaltsimport {
            $import = Inhaltsimport::query()->create([
                ...$origin,
                'mode' => $apply ? 'apply' : 'dry_run',
                'status' => $failed ? 'failed' : ($applied ? 'applied' : 'validated'),
                'format_version' => Format::VERSION,
                'research_note' => $origin['research_note'] ?? (is_string($bundle['research_note'] ?? null) ? $bundle['research_note'] : null),
                'sources' => Felder::pgArray($sources),
                'summary' => $summary,
                'applied_at' => $applied ? now() : null, 'applied_by_id' => $applied ? $userId : null,
                'created_by_id' => $userId, 'updated_by_id' => $userId,
            ]);
            foreach ($items as $position => $item) {
                $import->items()->create([
                    ...$item, 'position' => $position, 'messages' => Felder::pgArray($item['messages']),
                    'publication_status' => $applied && $item['action'] !== 'unchanged' ? 'draft' : 'none',
                ]);
            }

            return $import;
        });
    }

    /** Fehlerfreien Probelauf als Entwurf übernehmen: dieselben Einträge, neu geprüft. */
    public function applyDryRun(Inhaltsimport $import, ?string $userId = null): Inhaltsimport
    {
        if ($import->mode !== 'dry_run' || $import->status !== 'validated') {
            throw ValidationException::withMessages(['import' => 'Nur ein fehlerfreier Probelauf lässt sich übernehmen.']);
        }
        /** @var array<string, list<string>> $delete */
        $delete = [];
        $entries = [];
        $bundle = ['format_version' => Format::VERSION, 'research_note' => $import->research_note, 'sources' => Felder::phpArray($import->sources)];
        foreach ($import->items as $item) {
            if ($item->action === 'delete') {
                $delete[$item->listKey()][] = $item->content_key;
            } elseif ($item->payload !== null) {
                $entries[$item->listKey()][] = $item->payload;
            }
        }

        return $this->submit([...$bundle, ...$entries, 'delete_keys' => $delete], true, [
            'source_kind' => $import->source_kind, 'file_name' => $import->file_name, 'file_sha256' => $import->file_sha256, 'based_on_import_id' => $import->id,
        ], $userId);
    }

    /**
     * @param  array<array-key, mixed>  $bundle
     * @return list<array{content_type: string, content_key: string, action: string, outcome: string, messages: list<string>, changes: array<string, mixed>|null, payload: array<string, mixed>|null}>
     */
    private function compare(array $bundle): array
    {
        $check = new Pruefung;
        $hierarchies = array_values(array_filter(array_column($bundle['norm_hierarchies'] ?? [], 'hierarchy_key'), is_string(...)));
        $items = [];
        foreach (Format::TYPES as $list => ['type' => $type, 'key' => $field]) {
            if (empty($bundle[$list]) && empty($bundle['delete_keys'][$list])) {
                continue;
            }
            $current = Paket::entries($list);
            $seen = [];
            foreach ($bundle[$list] ?? [] as $raw) {
                $result = $check->check($list, $raw, $hierarchies);
                $entry = Format::canonical($list, $raw);
                $key = (string) ($entry[$field] ?? '?');
                if (isset($seen[$key])) {
                    $result = ['outcome' => 'error', 'messages' => [...$result['messages'], "Schlüssel «{$key}» kommt in der Lieferung doppelt vor"]];
                }
                $seen[$key] = true;
                $old = $current[$key] ?? null;
                $changes = $old === null ? null : Unterschied::of($list, $old, $entry);
                $items[] = [
                    'content_type' => $type, 'content_key' => $key, 'action' => $old === null ? 'create' : ($changes === [] ? 'unchanged' : 'update'),
                    ...$result, 'changes' => $changes ?: null, 'payload' => $entry,
                ];
            }
            foreach ($bundle['delete_keys'][$list] ?? [] as $key) {
                $exists = isset($current[$key]);
                $used = $exists && $list === 'norm_hierarchies' ? $this->usedBy((string) $key) : [];
                $items[] = [
                    'content_type' => $type, 'content_key' => (string) $key, 'action' => $exists ? 'delete' : 'unchanged', 'outcome' => $exists && $used === [] ? 'ok' : 'warning',
                    'messages' => $exists ? $used : ['Gibt es nicht, nichts zu löschen'], 'changes' => null, 'payload' => null,
                ];
            }
        }

        return $items;
    }

    /** @return list<string> */
    private function usedBy(string $hierarchy): array
    {
        return array_values(DB::table('parent_guide_topic_hierarchies as t')->join('norm_hierarchies as h', 'h.id', '=', 't.norm_hierarchy_id')
            ->join('parent_guide_topics as g', 'g.id', '=', 't.parent_guide_topic_id')->where('h.hierarchy_key', $hierarchy)->whereNull('g.deleted_at')
            ->pluck('g.title')->map(fn (string $title): string => "Ist mit dem Thema «{$title}» verknüpft")->all());
    }

    /** @param  array<array-key, mixed>  $bundle */
    private function assertReadable(array $bundle): void
    {
        $errors = [];
        if ((string) (is_scalar($bundle['format_version'] ?? null) ? $bundle['format_version'] : '') !== Format::VERSION) {
            $errors[] = 'format_version: erwartet wird «'.Format::VERSION.'».';
        }
        $count = 0;
        foreach (array_keys($bundle) as $field) {
            if (! isset(Format::TYPES[$field]) && ! in_array($field, ['format_version', 'research_note', 'sources', 'researched_at', 'delete_keys'], true)) {
                $errors[] = "Unbekannter Teil «{$field}».";
            }
        }
        foreach (array_keys(Format::TYPES) as $list) {
            $entries = $bundle[$list] ?? [];
            if (! is_array($entries) || ! array_is_list($entries) || ! array_all($entries, fn (mixed $e): bool => is_array($e))) {
                $errors[] = "{$list}: erwartet wird eine Liste von Einträgen.";
            } else {
                $count += count($entries);
            }
        }
        $delete = $bundle['delete_keys'] ?? [];
        if (! is_array($delete) || array_diff(array_keys($delete), array_keys(Format::TYPES)) !== [] || ! array_all($delete, fn (mixed $keys): bool => is_array($keys) && array_all($keys, fn (mixed $k): bool => is_scalar($k)))) {
            $errors[] = 'delete_keys: je Teil eine Liste von Schlüsseln.';
        }
        if ($errors === [] && $count === 0 && array_filter($delete) === []) {
            $errors[] = 'Die Lieferung enthält keine Einträge.';
        }
        if ($count > self::MAX_ENTRIES) {
            $errors[] = 'Höchstens '.self::MAX_ENTRIES.' Einträge je Lieferung.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['bundle' => $errors]);
        }
    }
}
