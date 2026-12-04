<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Pages that show another site in a frame (resources/views/about/framed-site.blade.php). */
class FramedSitePagesTest extends TestCase
{
    public function test_service_helper_frames_the_configured_site(): void
    {
        config(['services.service_helper.url' => 'https://www.avarewase.org/eftekadguide']);

        $this->get('/service-helper')->assertOk()
            ->assertSee('id="cw-frame" src="https://www.avarewase.org/eftekadguide"', false)
            ->assertSee(__('ui.fg.service_helper.title'))
            ->assertSee('eftkad_service_helper_zoom', false);
    }

    public function test_about_church_still_frames_the_church_site(): void
    {
        config(['services.about_church.url' => 'https://www.avarewase.org/eftekadnews/']);

        $this->get('/about-church')->assertOk()
            ->assertSee('id="cw-frame" src="https://www.avarewase.org/eftekadnews/"', false)
            ->assertSee(__('ui.fg.about_church.title'))
            // Keeps the zoom key users already have saved.
            ->assertSee('eftkad_church_week_zoom', false);

        $this->get('/church-week')->assertRedirect('/about-church');
    }

    public function test_site_url_cannot_break_out_of_the_inline_script(): void
    {
        config(['services.service_helper.url' => "https://x.test/'\"</script><script>alert(1)</script>"]);

        $html = $this->get('/service-helper')->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString("x.test/'", $html);
        // Still handed to the script, just encoded as unicode escapes.
        $this->assertStringContainsString('u003Cscriptu003Ealert(1)', str_replace('\\', '', $html));
    }

    public function test_both_pages_are_in_the_more_sheet(): void
    {
        $html = $this->get('/visits')->assertOk()->getContent();

        $this->assertStringContainsString('href="/about-church"', $html);
        $this->assertStringContainsString('href="/service-helper"', $html);
    }
}
