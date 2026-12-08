<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Tests\TestCase;

class MindigoIdRateLimitMessageTest extends TestCase
{
    private function limitResponseBody(string $limiter, string $locale): array
    {
        app()->setLocale($locale);

        $limit = RateLimiter::limiter($limiter)(Request::create('/', 'POST', ['email' => 'a@example.com']));

        return json_decode(($limit->responseCallback)(Request::create('/'), [])->getContent(), true);
    }

    public function test_messages_follow_the_current_locale(): void
    {
        $this->assertSame(
            __('Mindigo-auth::app.auth.too_many_requests', [], 'en'),
            $this->limitResponseBody('mindigo-id-send', 'en')['message']
        );

        $this->assertSame(
            'Quá nhiều lần thử. Vui lòng thử lại sau.',
            $this->limitResponseBody('mindigo-id-otp', 'vi')['message']
        );
    }

    public function test_english_message_is_translated(): void
    {
        $this->assertSame('Too many requests. Please try again later.', $this->limitResponseBody('mindigo-id-send', 'en')['message']);
    }
}
