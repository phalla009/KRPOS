<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

/**
 * Same job as AiQueryService, but for any "OpenAI-compatible" chat API:
 * Google Gemini, Groq, OpenRouter, Ollama (local) ...
 * Selected with AI_PROVIDER=openai in .env
 */
class OpenAiCompatService
{
    private const MAX_TOOL_RESULT_BYTES = 20000;
    private const TRANSIENT_STATUSES    = [429, 500, 502, 503, 504];
    private const MAX_ATTEMPTS          = 4;

    public function __construct(private AiTools $tools, private AiQueryService $prompts) {}

    /** @return array{answer:string,tools_used:array,input_tokens:int,output_tokens:int} */
    public function ask(string $question, array $history = []): array
    {
        $cfg = config('ai.openai');
        if (empty($cfg['api_key']) && ! $this->isLocalUrl((string) $cfg['base_url'])) {
            throw new RuntimeException('AI_OPENAI_API_KEY is not configured.');
        }

        $messages = array_merge(
            [['role' => 'system', 'content' => $this->prompts->systemPrompt()]],
            $history,
            [['role' => 'user', 'content' => $question]]
        );

        $toolsUsed = [];
        $tokensIn  = 0;
        $tokensOut = 0;
        $maxSteps  = max(1, (int) config('ai.max_steps'));

        for ($step = 0; $step < $maxSteps; $step++) {
            $res = $this->call($cfg, $messages);

            $tokensIn  += (int) ($res['usage']['prompt_tokens'] ?? 0);
            $tokensOut += (int) ($res['usage']['completion_tokens'] ?? 0);

            $msg   = $res['choices'][0]['message'] ?? [];
            $calls = $msg['tool_calls'] ?? [];

            if (empty($calls)) {
                $text = trim((string) ($msg['content'] ?? ''));

                return [
                    'answer'        => $text !== '' ? $text : 'សូមអភ័យទោស ខ្ញុំមិនអាចបង្កើតចម្លើយបានទេ។',
                    'tools_used'    => $toolsUsed,
                    'input_tokens'  => $tokensIn,
                    'output_tokens' => $tokensOut,
                ];
            }

            // make sure every call has an id, then echo the assistant turn back
            foreach ($calls as $i => $c) {
                $calls[$i]['id']   = $c['id'] ?? ('call_' . $step . '_' . $i);
                $calls[$i]['type'] = 'function';
            }
            $messages[] = ['role' => 'assistant', 'content' => (string) ($msg['content'] ?? ''), 'tool_calls' => $calls];

            foreach ($calls as $c) {
                $name  = (string) ($c['function']['name'] ?? '');
                $args  = $c['function']['arguments'] ?? [];
                $input = is_array($args) ? $args : (json_decode((string) $args, true) ?: []);
                $toolsUsed[] = ['name' => $name, 'input' => $input];

                $messages[] = ['role' => 'tool', 'tool_call_id' => $c['id'], 'content' => $this->runTool($name, $input)];
            }
        }

        return [
            'answer'        => 'សំណួរនេះស្មុគស្មាញពេក សូមសួរឱ្យខ្លី និងជាក់លាក់ជាងនេះ។',
            'tools_used'    => $toolsUsed,
            'input_tokens'  => $tokensIn,
            'output_tokens' => $tokensOut,
        ];
    }

    private function runTool(string $name, array $input): string
    {
        try {
            $json = json_encode(
                $this->tools->run($name, $input),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
            );

            // mb_strcut cuts on a byte limit without splitting a multibyte (Khmer) character.
            return strlen($json) > self::MAX_TOOL_RESULT_BYTES
                ? mb_strcut($json, 0, self::MAX_TOOL_RESULT_BYTES, 'UTF-8') . '…[truncated]'
                : $json;
        } catch (InvalidArgumentException $e) {
            return 'ERROR: ' . $e->getMessage();
        } catch (\Throwable $e) {
            Log::error('AI tool failed', ['tool' => $name, 'error' => $e->getMessage()]);

            return 'ERROR: Database error. Tell the user the data is temporarily unavailable.';
        }
    }

    private function call(array $cfg, array $messages): array
    {
        $tools = array_map(fn ($t) => [
            'type' => 'function',
            'function' => [
                'name'        => $t['name'],
                'description' => $t['description'],
                'parameters'  => $t['input_schema'],
            ],
        ], AiTools::definitions());

        $payload = [
            'messages'    => $messages,
            'tools'       => $tools,
            'tool_choice' => 'auto',
            'max_tokens'  => (int) config('ai.max_tokens'),
        ];

        // Primary model first, then the optional fallback (AI_OPENAI_FALLBACK_MODEL).
        $models   = array_values(array_unique(array_filter([$cfg['model'] ?? null, $cfg['fallback_model'] ?? null])));
        $url      = rtrim((string) $cfg['base_url'], '/') . '/chat/completions';
        $response = null;

        foreach ($models as $model) {
            $payload['model'] = $model;

            for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
                try {
                    $req = Http::timeout((int) config('ai.timeout'));
                    if (! empty($cfg['api_key'])) {
                        $req = $req->withToken($cfg['api_key']);
                    }
                    $response = $req->post($url, $payload);
                } catch (ConnectionException $e) {
                    $response = null;
                    Log::warning('AI connection error', ['model' => $model, 'error' => $e->getMessage()]);
                    if ($attempt < self::MAX_ATTEMPTS - 1) {
                        sleep(2);
                    }
                    continue;
                }

                // success or a non-retryable error (400, 401, 404 ...): stop trying
                if (! in_array($response->status(), self::TRANSIENT_STATUSES, true)) {
                    break 2;
                }

                Log::warning('AI transient error', ['model' => $model, 'status' => $response->status(), 'attempt' => $attempt + 1]);

                // exponential backoff: 2s, 4s, 8s (no sleep after the last attempt)
                if ($attempt < self::MAX_ATTEMPTS - 1) {
                    sleep(2 ** ($attempt + 1));
                }
            }
            // all attempts for this model failed transiently -> try the next model
        }

        if (! $response) {
            throw new RuntimeException('AI service unreachable.');
        }

        if ($response->failed()) {
            Log::error('AI API error', ['status' => $response->status(), 'body' => $response->body()]);
            $why = $response->json('error.message') ?? $response->json('0.error.message') ?? mb_substr($response->body(), 0, 300);
            throw new RuntimeException('AI service error (HTTP ' . $response->status() . '): ' . $why);
        }

        return $response->json();
    }

    private function isLocalUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true);
    }
}