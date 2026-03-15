<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class QuizSessionController extends Controller
{
    private const SESSIONS_DIR = 'quiz-sessions';
    private const LOG_FILENAME = 'quiz-sessions/save-session-log.json';

    /**
     * POST /api/save-session - Save quiz session to storage/app/quiz-sessions/.
     */
    public function save(Request $request): JsonResponse
    {
        $payload = $request->all();
        if (!is_array($payload) || empty($payload)) {
            return response()->json(['ok' => false, 'error' => 'Invalid JSON body'], 400);
        }

        $events = $payload['events'] ?? [];
        $sessionId = isset($events[0]['sessionId'])
            ? $events[0]['sessionId']
            : 'session';
        $exportedAt = $payload['exportedAt'] ?? now()->toIso8601String();
        $timestamp = substr(str_replace([':', '.'], '-', $exportedAt), 0, 19);
        $safeId = preg_replace('/[^a-zA-Z0-9_]/', '_', $sessionId);
        $filename = self::SESSIONS_DIR . '/session-' . $safeId . '-' . $timestamp . '.json';
        $savedAt = now()->toIso8601String();

        $toSave = array_merge($payload, ['savedAt' => $savedAt]);

        try {
            Storage::disk('local')->makeDirectory(self::SESSIONS_DIR);
            Storage::disk('local')->put(
                $filename,
                json_encode($toSave, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );
            $this->appendSaveLog($savedAt, basename($filename), $sessionId);
            $path = storage_path('app/' . $filename);
            return response()->json(['ok' => true, 'path' => $path, 'filename' => basename($filename)]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/sessions - List saved session files.
     */
    public function list(): JsonResponse
    {
        try {
            $all = Storage::disk('local')->files(self::SESSIONS_DIR);
            $list = [];
            foreach ($all as $path) {
                $filename = basename($path);
                if (!str_ends_with($filename, '.json') || $filename === 'save-session-log.json') {
                    continue;
                }
                $fullPath = Storage::disk('local')->path($path);
                $list[] = [
                    'filename' => $filename,
                    'savedAt'  => date('c', filemtime($fullPath)),
                ];
            }
            usort($list, fn ($a, $b) => strcmp($b['savedAt'], $a['savedAt']));
            return response()->json($list);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/session/{filename} - Get one session JSON for replay.
     */
    public function show(string $filename): JsonResponse
    {
        $safe = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', basename($filename));
        if (!str_ends_with($safe, '.json')) {
            return response()->json(['error' => 'Invalid file'], 400);
        }
        $path = self::SESSIONS_DIR . '/' . $safe;
        if (!Storage::disk('local')->exists($path)) {
            return response()->json(['error' => 'Session not found'], 404);
        }
        try {
            $content = Storage::disk('local')->get($path);
            $data = json_decode($content, true);
            return response()->json($data);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function appendSaveLog(string $savedAt, string $filename, string $sessionId): void
    {
        $list = [];
        if (Storage::disk('local')->exists(self::LOG_FILENAME)) {
            $raw = Storage::disk('local')->get(self::LOG_FILENAME);
            $list = json_decode($raw, true) ?: [];
        }
        $list[] = ['savedAt' => $savedAt, 'filename' => $filename, 'sessionId' => $sessionId];
        Storage::disk('local')->put(
            self::LOG_FILENAME,
            json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
