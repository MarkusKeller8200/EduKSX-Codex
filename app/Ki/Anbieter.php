<?php

namespace App\Ki;

use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use GuzzleHttp\Client as Guzzle;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Psr\Http\Client\ClientInterface;
use Throwable;

/** Aufruf des gewählten Anbieters mit dem Schlüssel der Person. Prompt, Antwort und Schlüssel werden nie protokolliert (KW11 h). */
final class Anbieter
{
    /** @return list<string> Modelle, die der Schlüssel nutzen darf; prüft damit auch den Schlüssel */
    public function models(Zugang $access): array
    {
        return $this->guarded($access, function () use ($access): array {
            if ($this->config($access)['art'] === 'anthropic') {
                $found = [];
                foreach ($this->claude($access)->models->list(limit: 1000)->pagingEachItem() as $model) {
                    $found[] = $model->id;
                }

                return array_values(array_intersect($this->config($access)['modelle'], $found));
            }
            $found = self::success($this->http($access)->get('/models'))->json('data');
            $names = array_filter(is_array($found) ? array_map(fn (mixed $m): mixed => is_array($m) ? ($m['id'] ?? null) : null, $found) : [], fn (mixed $id): bool => is_string($id) && $id !== '' && strlen($id) <= 120);
            $names = array_values(array_unique(array_filter($names, fn (string $id): bool => preg_match((string) config('ki.ohne_chat'), $id) !== 1)));
            sort($names, SORT_NATURAL);

            return $names;
        });
    }

    /**
     * @param  array<string, mixed>  $schema  erwartetes Format; nur Anthropic erzwingt es, geprüft wird die Antwort immer
     * @return array<string, mixed>
     */
    public function ask(Zugang $access, string $system, string $prompt, array $schema): array
    {
        $text = $this->guarded($access, fn (): string => $this->config($access)['art'] === 'anthropic'
            ? $this->askClaude($access, $system, $prompt, $schema)
            : $this->askCompatible($access, $system, $prompt));
        // Manche Modelle setzen einen Rahmen um das JSON
        $from = strpos($text, '{');
        $to = strrpos($text, '}');
        $data = $from === false || $to === false ? null : json_decode(substr($text, $from, $to - $from + 1), true, 12);

        return is_array($data) ? $data : throw new KiFehler('Das Modell hat nicht im verlangten Format geantwortet. Bitte nochmals versuchen oder ein anderes Modell wählen.');
    }

    /** @param  array<string, mixed>  $schema */
    private function askClaude(Zugang $access, string $system, string $prompt, array $schema): string
    {
        $answer = $this->claude($access)->beta->messages->create(
            maxTokens: 16000, model: $access->model, system: $system, messages: [['role' => 'user', 'content' => $prompt]],
            outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
            // Lehnt das Modell ab, antwortet ein anderes; Haiku kennt das nicht
            fallbacks: str_contains($access->model, 'haiku') ? null : 'default',
            betas: str_contains($access->model, 'haiku') ? null : ['server-side-fallback-2026-07-01'],
        );
        if ($answer->stopReason !== 'end_turn') {
            throw new KiFehler($answer->stopReason === 'refusal' ? 'Das Modell beantwortet diese Frage nicht.' : 'Die Antwort ist unvollständig. Bitte die Frage enger stellen.');
        }
        $text = '';
        foreach ($answer->content as $block) {
            $text .= $block instanceof BetaTextBlock ? $block->text : '';
        }

        return $text;
    }

    private function askCompatible(Zugang $access, string $system, string $prompt): string
    {
        $config = $this->config($access);
        $choice = self::success($this->http($access)->post('/chat/completions', [
            'model' => $access->model, 'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]], ...$config['laenge'], ...($config['zusatz'] ?? []),
        ]))->json('choices.0');
        if (($choice['finish_reason'] ?? null) === 'length') {
            throw new KiFehler('Die Antwort ist unvollständig. Bitte die Frage enger stellen oder ein anderes Modell wählen.');
        }
        $content = $choice['message']['content'] ?? '';

        // Mistral liefert bei denkenden Modellen Teile statt Text
        return is_array($content) ? implode('', array_map(fn (mixed $p): string => is_array($p) && ($p['type'] ?? '') === 'text' ? (string) ($p['text'] ?? '') : '', $content)) : (string) $content;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $call
     * @return T
     */
    private function guarded(Zugang $access, callable $call): mixed
    {
        try {
            return $call();
        } catch (ConnectionException|APIConnectionException) {
            $status = 0;
        } catch (RequestException $e) {
            $status = $e->response->status();
        } catch (APIStatusException $e) {
            $status = (int) $e->status;
        } catch (KiFehler $e) {
            throw $e;
        } catch (Throwable $e) {
            // Meldung nicht protokollieren: Sie kann Teile von Frage oder Antwort enthalten
            Log::error('KI-Anbieter: unerwartete Antwort', ['anbieter' => $access->provider, 'art' => $e::class]);

            throw new KiFehler('Der Anbieter hat unerwartet geantwortet. Bitte nochmals versuchen.');
        }
        Log::warning('KI-Anbieter: Aufruf fehlgeschlagen', ['anbieter' => $access->provider, 'status' => $status]);

        throw new KiFehler(match (true) {
            $status === 0 => 'Der Anbieter antwortet nicht. Bitte später nochmals versuchen.',
            in_array($status, [401, 403], true) => 'Der Anbieter lehnt den Schlüssel ab. Bitte Schlüssel und Berechtigung prüfen.',
            $status === 402 => 'Beim Anbieter fehlt Guthaben.',
            $status === 404 => 'Der Anbieter kennt dieses Modell oder dieses Produkt nicht.',
            $status === 429 => 'Beim Anbieter ist die Begrenzung erreicht oder das Guthaben aufgebraucht.',
            $status >= 500 => 'Beim Anbieter ist eine Störung. Bitte später nochmals versuchen.',
            default => 'Der Anbieter hat die Anfrage abgelehnt. Vielleicht passt das Modell nicht; bitte ein anderes wählen.',
        });
    }

    /** Auch eine Umleitung ist ein Fehler: Der Schlüssel geht nur an die feste Adresse. */
    private static function success(Response $response): Response
    {
        return $response->successful() ? $response : throw new RequestException($response);
    }

    private function http(Zugang $access): PendingRequest
    {
        return Http::baseUrl(str_replace('{produkt}', (string) $access->product, $this->config($access)['adresse']))->withToken($access->key)->acceptJson()
            ->connectTimeout(10)->timeout((int) config('ki.sekunden'))->withOptions(['allow_redirects' => false]);
    }

    private function claude(Zugang $access): Client
    {
        $transport = app()->bound('ki.transport') ? app('ki.transport') : new Guzzle(['timeout' => (int) config('ki.sekunden'), 'connect_timeout' => 10, 'allow_redirects' => false]);
        assert($transport instanceof ClientInterface);

        // Adresse fest, damit Umgebungsvariablen des Servers nichts umleiten
        return new Client(apiKey: $access->key, baseUrl: 'https://api.anthropic.com', openTelemetry: false, requestOptions: ['transporter' => $transport, 'maxRetries' => 0]);
    }

    /** @return array<string, mixed> */
    private function config(Zugang $access): array
    {
        return (array) config("ki.providers.{$access->provider}");
    }
}
