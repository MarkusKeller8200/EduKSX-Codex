<?php

namespace App\Pflege;

use App\Bestand\Felder;
use App\Bestand\Importer;
use App\Models\Elternthema;
use App\Models\Inhaltsaenderung;
use App\Models\Mustereintrag;
use App\Models\Normenhierarchie;
use App\Models\Pflichtdokument;
use App\Models\Rechtsgrundlage;
use App\Models\User;
use App\Support\Bereiche;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Veröffentlicht Entwürfe oder lehnt sie ab (CDX-F-23): nur durch einen Menschen mit dem Recht «shared_content.edit». Jede
 * Freigabe einer Normenhierarchie legt eine unveränderliche Fassung ab (CDX-F-30).
 */
final class Freigabe
{
    public function publish(Inhaltsaenderung $item, User $user, ?string $note = null): void
    {
        DB::transaction(function () use ($item, $user, $note): void {
            $item = $this->draft($item);
            $this->assertCurrent($item);
            $list = $item->listKey();
            if ($item->action === 'delete') {
                $this->archive($list, $item, $user);
            } else {
                $payload = Format::canonical($list, $item->payload ?? []);
                $result = (new Pruefung)->check($list, $payload);
                if ($result['outcome'] === 'error') {
                    throw ValidationException::withMessages(['item' => $result['messages']]);
                }
                match ($list) {
                    'norm_hierarchies' => $this->hierarchy($payload, $item, $user, $note),
                    'parent_guide_topics' => $this->topic($payload, $item, $user),
                    'mandatory_documents' => $this->mandatory($payload, $item, $user),
                    'template_entries' => $this->template($payload, $item, $user),
                    default => $this->basis($payload, $item, $user),
                };
            }
            $this->decide($item, 'published', $user);
        });
        Bereiche::flush();
    }

    public function reject(Inhaltsaenderung $item, User $user): void
    {
        DB::transaction(fn () => $this->decide($this->draft($item), 'rejected', $user));
    }

    private function draft(Inhaltsaenderung $item): Inhaltsaenderung
    {
        $locked = Inhaltsaenderung::query()->lockForUpdate()->findOrFail($item->id);
        if ($locked->publication_status !== 'draft') {
            throw ValidationException::withMessages(['item' => 'Über diesen Entwurf wurde schon entschieden.']);
        }

        return $locked;
    }

    /** Ein Entwurf ersetzt den ganzen Eintrag; wurde seither etwas anderes veröffentlicht, ginge das verloren. */
    private function assertCurrent(Inhaltsaenderung $item): void
    {
        $since = $item->import()->firstOrFail()->created_at;
        $newer = Inhaltsaenderung::query()->where('content_type', $item->content_type)->where('content_key', $item->content_key)
            ->where('publication_status', 'published')->where('decided_at', '>', $since)->exists();
        if ($newer) {
            throw ValidationException::withMessages(['item' => "«{$item->content_key}» wurde seit diesem Entwurf geändert. Bitte den Entwurf ablehnen und auf dem neuen Stand nochmals einreichen."]);
        }
    }

    private function decide(Inhaltsaenderung $item, string $status, User $user): void
    {
        $item->update(['publication_status' => $status, 'decided_at' => now(), 'decided_by_id' => $user->id]);
    }

    private function archive(string $list, Inhaltsaenderung $item, User $user): void
    {
        $model = $this->find($list, $item->content_key);
        $model?->update(['content_status' => 'archived', 'deleted_at' => now(), 'deleted_by_id' => $user->id, 'updated_by_id' => $user->id, 'content_import_id' => $item->content_import_id]);
        if ($model instanceof Normenhierarchie) {
            $model->versions()->whereNull('valid_until')->update(['valid_until' => now()]);
        }
    }

    private function find(string $list, string $key): Normenhierarchie|Elternthema|Pflichtdokument|Rechtsgrundlage|Mustereintrag|null
    {
        $class = match ($list) {
            'norm_hierarchies' => Normenhierarchie::class,
            'parent_guide_topics' => Elternthema::class,
            'mandatory_documents' => Pflichtdokument::class,
            'template_entries' => Mustereintrag::class,
            default => Rechtsgrundlage::class,
        };

        return $class::query()->where(Format::TYPES[$list]['key'], $list === 'legal_bases' ? (int) $key : $key)->first();
    }

    /**
     * Zeile anlegen oder ändern. Angaben in `extra`, die eine geänderte Spalte überdecken, fallen weg.
     *
     * @template T of Model
     *
     * @param  T|null  $model
     * @param  T  $new
     * @param  array<string, mixed>  $values
     * @return T
     */
    private function save(?Model $model, Model $new, array $values, Inhaltsaenderung $item, User $user): Model
    {
        $model ??= $new;
        $extra = Felder::json($model->getAttribute('extra'));
        foreach (Felder::TABELLEN[$model->getTable()] ?? [] as $shown => [$column]) {
            if (array_key_exists($column, $values)) {
                unset($extra[$shown]);
            }
        }
        $values['extra'] = json_encode((object) [...$extra, ...$values['extra'] ?? []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $model->fill([
            ...$values, 'content_status' => 'published', 'review_status' => 'reviewed', 'reviewed_by_id' => $user->id, 'reviewed_at' => now(), 'published_at' => now(),
            'content_import_id' => $item->content_import_id, 'updated_by_id' => $user->id, 'deleted_at' => null, 'deleted_by_id' => null,
            'lock_version' => ((int) $model->getAttribute('lock_version')) + 1,
        ]);
        if (! $model->exists) {
            $model->fill(['created_by_id' => $user->id]);
        }
        $model->save();

        return $model;
    }

    /** @param  array<string, mixed>  $h */
    private function hierarchy(array $h, Inhaltsaenderung $item, User $user, ?string $note): void
    {
        $before = Paket::entry('norm_hierarchies', $h['hierarchy_key']);
        $old = $this->find('norm_hierarchies', $h['hierarchy_key']);
        $model = $this->save($old instanceof Normenhierarchie ? $old : null, new Normenhierarchie, [
            'hierarchy_key' => $h['hierarchy_key'], 'title' => $h['title'], 'short_title' => $h['short_title'] ?? null, 'hierarchy_group' => $h['hierarchy_group'],
            'levels' => Felder::pgArray($h['levels']), 'note' => $h['note'] ?? null, 'position' => $h['position'] ?? (int) DB::table('norm_hierarchies')->max('position') + 1,
        ], $item, $user);
        // Der bisherige Stand wird zur ersten Fassung, wenn es noch keine gibt
        if ($before !== null && $model->versions()->doesntExist()) {
            $model->versions()->create(['version_number' => 1, 'valid_from' => $model->created_at, 'snapshot' => $before, 'change_note' => 'Übernahme aus der Recherche', 'created_by_id' => $user->id]);
        }
        $nodes = $this->nodes($model->id, $h['nodes'] ?? []);
        $this->edges($model->id, $h['edges'] ?? [], $nodes);

        $number = (int) $model->versions()->max('version_number') + 1;
        $model->versions()->whereNull('valid_until')->update(['valid_until' => now()]);
        $model->versions()->create([
            'version_number' => $number, 'valid_from' => now(), 'snapshot' => Paket::entry('norm_hierarchies', $h['hierarchy_key']), 'change_summary' => $item->changes,
            'change_note' => $note, 'content_import_id' => $item->content_import_id, 'published_by_id' => $user->id, 'created_by_id' => $user->id,
        ]);
        $model->update(['current_version_number' => $number]);
    }

    /**
     * Knoten abgleichen; gleiche Schlüssel behalten ihre ID, damit Prüfaufträge und Verbindungen bestehen bleiben.
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return array<string, string> Schlüssel → ID
     */
    private function nodes(string $hierarchy, array $nodes): array
    {
        $existing = DB::table('hierarchy_nodes')->where('norm_hierarchy_id', $hierarchy)->get(['id', 'node_key', 'extra'])->keyBy('node_key');
        $ids = [];
        foreach ($nodes as $position => $node) {
            $old = $existing->get($node['node_key']);
            $id = $ids[$node['node_key']] = $old->id ?? (string) Str::uuid7();
            DB::table('hierarchy_nodes')->upsert([
                'id' => $id, 'norm_hierarchy_id' => $hierarchy, 'node_key' => $node['node_key'], 'level_index' => $node['level_index'], 'citation' => $node['citation'] ?? null,
                'legal_act_id' => $this->act($node['citation'] ?? null), 'title' => $node['title'], 'act_kind' => $node['act_kind'] ?? null, 'note' => $node['note'] ?? null,
                'external_url' => $node['external_url'] ?? null, 'match_pattern' => $node['match_pattern'] ?? null, 'exclusion_pattern' => $node['exclusion_pattern'] ?? null,
                'position' => $position, 'extra' => '{}',
            ], ['id']);
            DB::table('hierarchy_node_links')->where('hierarchy_node_id', $id)->delete();
            foreach ($node['links'] ?? [] as $n => $link) {
                DB::table('hierarchy_node_links')->insert(['id' => (string) Str::uuid7(), 'hierarchy_node_id' => $id, 'title' => $link['title'], 'url' => $link['url'] ?? null, 'note' => $link['note'] ?? null, 'position' => $n]);
            }
        }
        DB::table('hierarchy_nodes')->where('norm_hierarchy_id', $hierarchy)->whereNotIn('id', array_values($ids))->delete();

        return $ids;
    }

    /**
     * @param  list<array<string, mixed>>  $edges
     * @param  array<string, string>  $nodes
     */
    private function edges(string $hierarchy, array $edges, array $nodes): void
    {
        $existing = DB::table('hierarchy_edges')->where('norm_hierarchy_id', $hierarchy)->get()->keyBy(fn ($e): string => "{$e->from_node_id}>{$e->to_node_id}");
        $kept = [];
        foreach ($edges as $position => $edge) {
            [$from, $to] = [$nodes[$edge['from_node_key']], $nodes[$edge['to_node_key']]];
            $old = $existing->get("{$from}>{$to}");
            $kept[] = $id = $old->id ?? (string) Str::uuid7();
            DB::table('hierarchy_edges')->upsert([
                'id' => $id, 'norm_hierarchy_id' => $hierarchy, 'from_node_id' => $from, 'to_node_id' => $to, 'relation' => $edge['relation'],
                'relation_type' => $edge['relation_type'] ?? 'reference', 'status' => $old === null || $old->status === 'rejected' ? 'manual' : $old->status, 'position' => $position, 'extra' => $old->extra ?? '{}',
            ], ['id'], ['relation', 'relation_type', 'status', 'position']);
            DB::table('hierarchy_edge_evidences')->where('hierarchy_edge_id', $id)->delete();
            foreach ($edge['evidences'] ?? [] as $n => $evidence) {
                DB::table('hierarchy_edge_evidences')->insert([
                    'id' => (string) Str::uuid7(), 'hierarchy_edge_id' => $id, 'legal_act_id' => $this->act($evidence['citation']), 'location' => $evidence['location'],
                    'side' => $evidence['side'] ?? 'from', 'position' => $n,
                ]);
            }
        }
        DB::table('hierarchy_edges')->where('norm_hierarchy_id', $hierarchy)->whereNotIn('id', $kept)->where('status', '<>', 'rejected')->delete();
    }

    /** @param  array<string, mixed>  $t */
    private function topic(array $t, Inhaltsaenderung $item, User $user): void
    {
        $old = $this->find('parent_guide_topics', $t['topic_key']);
        $id = $this->save($old instanceof Elternthema ? $old : null, new Elternthema, [
            'topic_key' => $t['topic_key'], 'title' => $t['title'], 'audience' => $t['audience'] ?? 'parents', 'questions' => Felder::pgArray($t['questions']),
            'match_pattern' => $t['match_pattern'] ?? null, 'exclusion_pattern' => $t['exclusion_pattern'] ?? null,
            'position' => $t['position'] ?? (int) DB::table('parent_guide_topics')->max('position') + 1,
        ], $item, $user)->id;
        foreach (['parent_guide_topic_hierarchies', 'parent_guide_provisions', 'guide_topic_notes'] as $table) {
            DB::table($table)->where('parent_guide_topic_id', $id)->delete();
        }
        $hierarchies = DB::table('norm_hierarchies')->pluck('id', 'hierarchy_key');
        foreach ($t['hierarchy_keys'] ?? [] as $n => $key) {
            DB::table('parent_guide_topic_hierarchies')->insert(['parent_guide_topic_id' => $id, 'norm_hierarchy_id' => $hierarchies[$key], 'position' => $n]);
        }
        foreach ($t['provisions'] ?? [] as $n => $provision) {
            DB::table('parent_guide_provisions')->insert(['id' => (string) Str::uuid7(), 'parent_guide_topic_id' => $id, 'legal_act_id' => $this->act($provision['citation']), 'location' => $provision['location'], 'position' => $n]);
        }
        foreach ($t['notes'] ?? [] as $n => $note) {
            DB::table('guide_topic_notes')->insert(['id' => (string) Str::uuid7(), 'parent_guide_topic_id' => $id, 'position' => $n, 'title' => $note['title'],
                'publisher_name' => $note['publisher_name'], 'url' => $note['url'], 'note' => $note['note'], 'retrieved_at' => $note['retrieved_at'] ?? now()->toDateString()]);
        }
    }

    /** @param  array<string, mixed>  $d */
    private function mandatory(array $d, Inhaltsaenderung $item, User $user): void
    {
        $category = DB::table('mandatory_document_categories')->where('number', $d['category_number'])->value('id');
        if ($category === null) {
            DB::table('mandatory_document_categories')->insert(['id' => $category = (string) Str::uuid7(), 'number' => $d['category_number'], 'title' => $d['category_title']]);
        }
        $old = $this->find('mandatory_documents', $d['document_key']);
        $values = ['category_id' => $category];
        foreach (['document_key', 'document', 'obligation', 'intake', 'document_class', 'source', 'source_url', 'match_pattern', 'uncertain_pattern', 'exclusion_pattern', 'remark'] as $field) {
            $values[$field] = $d[$field] ?? null;
        }
        if ($old === null) {
            $values['position'] = (int) DB::table('mandatory_documents')->where('category_id', $category)->max('position') + 1;
        }
        $this->save($old instanceof Pflichtdokument ? $old : null, new Pflichtdokument, $values, $item, $user);
    }

    /** @param  array<string, mixed>  $e */
    private function template(array $e, Inhaltsaenderung $item, User $user): void
    {
        $old = $this->find('template_entries', $e['entry_key']);
        $values = array_replace(array_fill_keys(array_keys(Format::FIELDS['template_entries']), null), $e);
        $values['position'] ??= (int) DB::table('template_entries')->where('area_number', $e['area_number'])->max('position') + 1;
        $this->save($old instanceof Mustereintrag ? $old : null, new Mustereintrag, $values, $item, $user);
    }

    /** @param  array<string, mixed>  $b */
    private function basis(array $b, Inhaltsaenderung $item, User $user): void
    {
        $old = $this->find('legal_bases', (string) $b['number']);
        $values = ['legal_area_id' => DB::table('legal_areas')->where('number', $b['legal_area_number'])->value('id'), 'legal_act_id' => $this->act($b['citation']), 'extra' => Herkunft::of($b)];
        foreach (['number', 'title', 'citation', 'location', 'relevance'] as $field) {
            $values[$field] = $b[$field] ?? null;
        }
        if ($values['citation'] === 'Bildungsratsbeschlüsse') {
            $values['citation'] = null;
        }
        $this->save($old instanceof Rechtsgrundlage ? $old : null, new Rechtsgrundlage, $values, $item, $user);
    }

    private function act(?string $citation): ?string
    {
        $first = $citation === null ? null : Importer::firstCitation($citation);

        return $first === null ? null : DB::table('legal_acts')->where('act_key', Importer::actKey($first))->value('id');
    }
}
