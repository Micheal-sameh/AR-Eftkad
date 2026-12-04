<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccountDeletionPageTest extends TestCase
{
    public function test_support_email_is_linked_and_escaped(): void
    {
        config(['app.support_email' => 'help@example.test"><script>alert(1)</script>']);

        $html = $this->get('/account-deletion')->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('href="mailto:help@example.test&quot;&gt;&lt;script&gt;', $html);
    }

    public function test_falls_back_to_the_administrator_without_an_email(): void
    {
        config(['app.support_email' => null]);

        $this->get('/account-deletion')->assertOk()
            ->assertSee('your service administrator')
            ->assertDontSee('mailto:', false);
    }
}
