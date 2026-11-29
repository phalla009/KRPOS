<?php

namespace App\Http\Controllers;

use App\Models\AiChatLog;
use App\Services\Ai\AiQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AiChatController extends Controller
{
    private const SESSION_KEY = 'ai_chat_history';

    public function __construct(private AiQueryService $ai) {}

    public function index()
    {
        $this->authorizeUser();

        return view('ai.chat');
    }

    public function ask(Request $request): JsonResponse
    {
        $this->authorizeUser();

        $data = $request->validate([
            'question' => 'required|string|min:2|max:500',
        ]);
        $question = trim($data['question']);

        // Read history, then release the session lock so other tabs
        // are not blocked during the (slow) AI call.
        $history = $request->session()->get(self::SESSION_KEY, []);
        $request->session()->save();

        $started = microtime(true);
        $log = new AiChatLog(['user_id' => Auth::id(), 'question' => $question]);

        try {
            $result = $this->ai->ask($question, $history);

            // Remember text-only turns (server-side, so the browser can't forge history).
            $history[] = ['role' => 'user', 'content' => $question];
            $history[] = ['role' => 'assistant', 'content' => $result['answer']];

            $keep = max(2, (int) config('ai.history_messages', 10));
            $history = array_slice($history, -$keep);

            // History must start with a user turn.
            while (! empty($history) && $history[0]['role'] !== 'user') {
                array_shift($history);
            }

            // Reopen the session to write (it was saved/closed above).
            $request->session()->start();
            $request->session()->put(self::SESSION_KEY, $history);
            $request->session()->save();

            $log->fill([
                'answer'        => $result['answer'],
                'tools_used'    => $result['tools_used'],
                'input_tokens'  => $result['input_tokens'],
                'output_tokens' => $result['output_tokens'],
            ]);

            return response()->json(['answer' => $result['answer']]);
        } catch (\Throwable $e) {
            Log::error('AI chat failed', ['user' => Auth::id(), 'error' => $e->getMessage()]);
            $log->error = mb_substr($e->getMessage(), 0, 500);

            $answer = str_contains($e->getMessage(), 'credit balance')
                ? 'សេវា AI អស់ credit។ សូមទាក់ទងអ្នកគ្រប់គ្រង។'
                : 'សូមអភ័យទោស ប្រព័ន្ធ AI មានបញ្ហាបណ្តោះអាសន្ន។ សូមព្យាយាមម្តងទៀត។';

            return response()->json(['answer' => $answer, 'error' => true], 500);
        } finally {
            $log->duration_ms = (int) ((microtime(true) - $started) * 1000);
            try {
                $log->save();
            } catch (\Throwable $e) {
                Log::warning('AI chat log save failed: ' . $e->getMessage());
            }
        }
    }

    public function reset(Request $request): JsonResponse
    {
        $this->authorizeUser();
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['ok' => true]);
    }

    private function authorizeUser(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->hasPermission(config('ai.permission'))) {
            abort(403, 'You do not have permission to use the AI assistant.');
        }
    }
}