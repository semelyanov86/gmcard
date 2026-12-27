<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeployPageMarkerTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_has_the_marker_that_the_deploy_script_looks_for(): void
    {
        $script = (string) file_get_contents(base_path('.github/scripts/deploy-gmcard.sh'));
        $marker = Str::match("/^readonly PAGE_MARKER='(.+)'$/m", $script);

        $response = $this->get('/');

        $this->assertNotSame('', $marker);
        $response->assertOk();
        $response->assertSeeHtml($marker);
    }
}
