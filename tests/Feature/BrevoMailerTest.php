<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BrevoMailerTest extends TestCase
{
    public function test_the_brevo_mailer_uses_brevos_web_api(): void
    {
        config(['services.brevo.key' => 'test-key']);

        $transport = Mail::mailer('brevo')->getSymfonyTransport();

        $this->assertSame('brevo+api://api.brevo.com', (string) $transport);
    }
}
