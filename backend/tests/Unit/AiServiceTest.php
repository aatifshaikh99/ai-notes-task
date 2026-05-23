<?php

namespace Tests\Unit;

use App\Services\AiService;
use Tests\TestCase;

class AiServiceTest extends TestCase
{
    private AiService $aiService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aiService = new AiService;
    }

    public function test_cosine_similarity_returns_one_for_identical_vectors(): void
    {
        $vector = [1.0, 0.0, 0.0];

        $this->assertEqualsWithDelta(1.0, $this->aiService->cosineSimilarity($vector, $vector), 0.0001);
    }

    public function test_cosine_similarity_returns_zero_for_mismatched_dimensions(): void
    {
        $this->assertSame(0.0, $this->aiService->cosineSimilarity([1, 0], [1, 0, 0]));
    }

    public function test_cosine_similarity_handles_malformed_vectors(): void
    {
        $this->assertSame(0.0, $this->aiService->cosineSimilarity(['invalid'], [1, 0]));
    }
}
