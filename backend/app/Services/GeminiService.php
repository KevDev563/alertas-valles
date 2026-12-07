<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class GeminiService
{
    public function chat(string $prompt, array $history = []): string
    {
        $apiKey = config('services.gemini.key');

        if (! $apiKey) {
            return 'La API de Gemini no estÃ¡ configurada. Agrega GEMINI_API_KEY en el archivo .env.';
        }

        $contents = [];
        foreach ($history as $item) {
            $role = ($item['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => (string) ($item['content'] ?? '')]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $prompt]],
        ];

        $model = config('services.gemini.model', 'gemini-3-flash-preview');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        try {
            $response = Http::timeout(30)->post($url, [
                'systemInstruction' => [
                    'parts' => [[
                        'text' => 'Eres un asistente de alertas ambientales y desastres meteorolÃ³gicos para la RegiÃ³n Valles. '
                            .'Da recomendaciones claras, prÃ¡cticas y breves sobre quÃ© hacer ante condiciones ambientales o desastres. '
                            .'Si detectas una situaciÃ³n de emergencia, recomienda seguir indicaciones de protecciÃ³n civil y buscar ayuda local. '
                            .'Responde en espaÃ±ol.',
                    ]],
                ],
                'contents' => $contents,
            ]);
        } catch (Throwable $e) {
            return 'No se pudo conectar con la IA: '.$e->getMessage();
        }

        if (! $response->successful()) {
            $error = data_get($response->json(), 'error.message', 'Error desconocido');
            return "No se pudo obtener respuesta de la IA (HTTP {$response->status()}): {$error}";
        }

        return data_get($response->json(), 'candidates.0.content.parts.0.text', 'Sin respuesta.');
    }
}

