<?php

namespace App\Schnittstelle;

use App\Bestand\Felder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/** Die OpenAPI-Beschreibung ist der Vertrag: aus ihr folgen Felder, Typen und Bezeichnungen der Antworten. */
final class Beschreibung
{
    public const FILE = 'openapi/codex-v1.json';

    /** @var array<string, array<string, array{type: string, format: string|null, labels: array<string, string>|null}>>|null */
    private static ?array $fields = null;

    /** @return array<string, mixed> */
    public static function spec(): array
    {
        return json_decode((string) file_get_contents(base_path(self::FILE)), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Zeile der Datenbank als Antwort: nur beschriebene Felder, Werte im beschriebenen Typ, mit Bezeichnung zu festen Werten.
     *
     * @param  array<string, mixed>  $more  berechnete Felder
     * @return array<string, mixed>
     */
    public static function resource(string $schema, object $row, array $more = []): array
    {
        $values = (array) $row;
        $out = [];
        foreach (self::fields()[$schema] ?? [] as $name => $field) {
            if (array_key_exists($name, $more)) {
                $out[$name] = $more[$name];
            } elseif (array_key_exists($name, $values)) {
                $out[$name] = self::value($field, $values[$name]);
                if ($field['labels'] !== null && $values[$name] !== null) {
                    $out["{$name}_label"] = $field['labels'][$values[$name]] ?? (string) $values[$name];
                }
            }
        }

        return $out;
    }

    /** @return array<string, array<string, array{type: string, format: string|null, labels: array<string, string>|null}>> */
    private static function fields(): array
    {
        return self::$fields ??= Cache::rememberForever('codex:api-felder:'.filemtime(base_path(self::FILE)), function (): array {
            $out = [];
            foreach (self::spec()['components']['schemas'] as $schema => $definition) {
                $properties = $definition['properties'] ?? [];
                foreach ($properties as $name => $property) {
                    if (str_ends_with($name, '_label') && isset($properties[substr($name, 0, -6)])) {
                        continue;
                    }
                    $types = array_diff((array) ($property['type'] ?? 'object'), ['null']);
                    $out[$schema][$name] = [
                        'type' => (string) reset($types), 'format' => $property['format'] ?? null,
                        'labels' => isset($properties["{$name}_label"]) ? ($property['x-eduksx-labels'] ?? null) : null,
                    ];
                }
            }

            return $out;
        });
    }

    /** @param  array{type: string, format: string|null, labels: array<string, string>|null}  $field */
    private static function value(array $field, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($field['type']) {
            'array' => is_string($value) ? (str_starts_with($value, '{') ? Felder::phpArray($value) : Felder::json($value)) : $value,
            'object' => (object) Felder::json($value),
            'integer' => (int) $value,
            'number' => (float) $value,
            'boolean' => (bool) $value,
            default => $field['format'] === 'date-time' ? CarbonImmutable::parse((string) $value)->toIso8601ZuluString() : (string) $value,
        };
    }
}
