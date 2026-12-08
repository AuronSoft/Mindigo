<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mindigo\Auth\Models\MindigoIdToken;
use Mindigo\Auth\Services\MindigoIdService;
use Tests\TestCase;

class MindigoIdTokenConsumptionTest extends TestCase
{
    use RefreshDatabase;

    private function makeToken(): MindigoIdToken
    {
        return MindigoIdToken::create([
            'email' => 'student@example.com',
            'token' => hash('sha256', 'plain'),
            'type' => 'magic_link',
            'expires_at' => now()->addMinutes(15),
        ]);
    }

    public function test_token_can_be_consumed_only_once_even_with_stale_copies(): void
    {
        $service = app(MindigoIdService::class);
        $token = $this->makeToken();

        // Hai request đồng thời cùng đọc được bản ghi chưa dùng.
        $firstCopy = MindigoIdToken::find($token->id);
        $secondCopy = MindigoIdToken::find($token->id);

        $this->assertTrue($service->consumeToken($firstCopy));
        $this->assertFalse($service->consumeToken($secondCopy));
        $this->assertTrue($token->fresh()->used);
    }
}
