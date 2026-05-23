<?php

namespace App\Services;

use App\Exceptions\AiServiceException;
use App\Models\Note;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiService
{
    public function generateSummary(string $title, string $content): string
    {
        $this->ensureApiKeyConfigured();

        $text = trim($title."\n\n".$content);
        if ($text === '') {
            throw new AiServiceException('Note content is empty. Cannot generate summary.', 422);
        }

        $maxLength = config('gemini.summary_max_length', 500);

        $prompt = "Summarize the following note in a concise paragraph. "
            ."Keep the summary under {$maxLength} characters. "
            ."Do not use markdown or bullet points.\n\n{$text}";

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'maxOutputTokens' => 256,
                'temperature' => 0.3,
            ],
        ];

        $lastException = null;

        foreach ($this->summaryModels() as $model) {
            try {
                $response = $this->post("models/{$model}:generateContent", $payload, $model);
                $summary = Str::limit(trim($this->extractGeneratedText($response)), $maxLength, '');

                if ($summary === '') {
                    throw new AiServiceException('AI returned an empty summary.', 502, retryable: true);
                }

                return $summary;
            } catch (AiServiceException $exception) {
                $lastException = $exception;

                if ($exception->retryable) {
                    Log::warning('Gemini summary model unavailable, trying fallback', [
                        'model' => $model,
                        'message' => $exception->getMessage(),
                    ]);

                    continue;
                }

                throw $exception;
            }
        }

        throw $lastException ?? new AiServiceException(
            'All configured summary models failed. Check GEMINI_SUMMARY_MODEL in .env.',
            502
        );
    }

    public function generateEmbedding(string $text): array
    {
        $this->ensureApiKeyConfigured();

        $text = trim($text);
        if ($text === '') {
            throw new AiServiceException('Text is empty. Cannot generate embedding.', 422);
        }

        $payload = [
            'content' => [
                'parts' => [
                    ['text' => $text],
                ],
            ],
        ];

        $lastException = null;

        foreach ($this->embeddingModels() as $model) {
            try {
                $response = $this->post("models/{$model}:embedContent", $payload, $model);

                return $this->extractEmbeddingValues($response);
            } catch (AiServiceException $exception) {
                $lastException = $exception;

                if ($exception->retryable) {
                    Log::warning('Gemini embedding model unavailable, trying fallback', [
                        'model' => $model,
                        'message' => $exception->getMessage(),
                    ]);

                    continue;
                }

                throw $exception;
            }
        }

        throw $lastException ?? new AiServiceException(
            'All configured embedding models failed. Set GEMINI_EMBEDDING_MODEL=gemini-embedding-001 in .env.',
            502
        );
    }

    public function cosineSimilarity(array $vectorA, array $vectorB): float
    {
        $vectorA = $this->normalizeVector($vectorA);
        $vectorB = $this->normalizeVector($vectorB);

        if ($vectorA === null || $vectorB === null) {
            return 0.0;
        }

        if (count($vectorA) !== count($vectorB)) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($vectorA as $index => $value) {
            $dotProduct += $value * $vectorB[$index];
            $normA += $value ** 2;
            $normB += $vectorB[$index] ** 2;
        }

        if ($normA === 0.0 || $normB === 0.0) {
            return 0.0;
        }

        return $dotProduct / (sqrt($normA) * sqrt($normB));
    }

    /**
     * @return array<int, array{note: Note, similarity_score: float}>
     */
    public function semanticSearch(string $query, Collection $notes): array
    {
        $queryEmbedding = $this->generateEmbedding($query);
        $minSimilarity = config('gemini.semantic_search.min_similarity', 0.3);
        $maxResults = config('gemini.semantic_search.max_results', 10);

        $ranked = [];

        foreach ($notes as $note) {
            if (! is_array($note->embedding) || $note->embedding === []) {
                continue;
            }

            $similarity = $this->cosineSimilarity($queryEmbedding, $note->embedding);

            if ($similarity < $minSimilarity) {
                continue;
            }

            $ranked[] = [
                'note' => $note,
                'similarity_score' => round($similarity, 4),
            ];
        }

        usort($ranked, fn (array $a, array $b) => $b['similarity_score'] <=> $a['similarity_score']);

        return array_slice($ranked, 0, $maxResults);
    }

    private function post(string $endpoint, array $payload, string $model): array
    {
        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => config('gemini.api_key'),
            ])
                ->timeout(config('gemini.timeout', 30))
                ->acceptJson()
                ->post($this->buildUrl($endpoint), $payload);

            if ($response->failed()) {
                $this->throwForFailedResponse($response, $model);
            }

            return $response->json() ?? [];
        } catch (ConnectionException $exception) {
            Log::error('Gemini API connection error', ['message' => $exception->getMessage()]);

            throw new AiServiceException('AI service timed out or is unreachable.', 504);
        } catch (RequestException $exception) {
            Log::error('Gemini API request exception', ['message' => $exception->getMessage()]);

            throw new AiServiceException('AI service request failed.', 502);
        } catch (AiServiceException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Unexpected Gemini API error', ['message' => $exception->getMessage()]);

            throw new AiServiceException('An unexpected AI service error occurred.', 503);
        }
    }

    private function throwForFailedResponse(Response $response, string $model): void
    {
        $status = $response->status();
        $apiMessage = (string) data_get($response->json(), 'error.message', 'Unknown Gemini API error');

        Log::error('Gemini API request failed', [
            'model' => $model,
            'status' => $status,
            'body' => $response->json(),
        ]);

        if ($status === 401 || $status === 403) {
            throw new AiServiceException('AI service authentication failed. Check GEMINI_API_KEY.', 503);
        }

        if ($status === 404) {
            throw new AiServiceException(
                "Gemini model \"{$model}\" was not found. Update GEMINI_SUMMARY_MODEL or GEMINI_EMBEDDING_MODEL in .env.",
                404,
                retryable: true
            );
        }

        if ($status === 429) {
            $retryable = str_contains(strtolower($apiMessage), 'quota')
                || str_contains(strtolower($apiMessage), 'limit: 0');

            $message = $retryable
                ? "Gemini quota exceeded for model \"{$model}\". Trying fallback model if configured."
                : 'AI service rate limit exceeded. Please try again in a moment.';

            throw new AiServiceException($message, 429, retryable: $retryable);
        }

        if ($status === 503) {
            throw new AiServiceException(
                "Gemini model \"{$model}\" is temporarily unavailable.",
                503,
                retryable: true
            );
        }

        throw new AiServiceException('AI service request failed: '.$apiMessage, 502);
    }

    /**
     * @return list<string>
     */
    private function summaryModels(): array
    {
        return $this->uniqueModels(
            config('gemini.summary_model'),
            config('gemini.summary_model_fallbacks', [])
        );
    }

    /**
     * @return list<string>
     */
    private function embeddingModels(): array
    {
        return $this->uniqueModels(
            config('gemini.embedding_model'),
            config('gemini.embedding_model_fallbacks', [])
        );
    }

    /**
     * @param  list<string>  $fallbacks
     * @return list<string>
     */
    private function uniqueModels(?string $primary, array $fallbacks): array
    {
        $models = array_filter([$primary, ...$fallbacks], fn ($model) => is_string($model) && $model !== '');

        return array_values(array_unique($models));
    }

    private function buildUrl(string $endpoint): string
    {
        return rtrim(config('gemini.base_url'), '/').'/'.ltrim($endpoint, '/');
    }

    private function ensureApiKeyConfigured(): void
    {
        if (empty(config('gemini.api_key'))) {
            throw new AiServiceException('GEMINI_API_KEY is not configured.', 503);
        }
    }

    private function extractGeneratedText(array $response): string
    {
        $text = data_get($response, 'candidates.0.content.parts.0.text');

        return is_string($text) ? $text : '';
    }

    private function extractEmbeddingValues(array $response): array
    {
        $values = data_get($response, 'embedding.values');

        if (! is_array($values) || $values === []) {
            Log::error('Invalid Gemini embedding response', ['response' => $response]);

            throw new AiServiceException('AI returned an invalid embedding response.', 502, retryable: true);
        }

        return $this->normalizeVector($values) ?? [];
    }

    private function normalizeVector(mixed $vector): ?array
    {
        if (! is_array($vector)) {
            return null;
        }

        $normalized = [];

        foreach ($vector as $value) {
            if (! is_numeric($value)) {
                return null;
            }

            $normalized[] = (float) $value;
        }

        return $normalized === [] ? null : $normalized;
    }
}
