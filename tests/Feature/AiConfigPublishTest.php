<?php

namespace SecondBrain\AI\Tests\Feature;

use Illuminate\Support\Facades\File;
use SecondBrain\AI\Tests\TestCase;

class AiConfigPublishTest extends TestCase
{
    public function test_the_application_config_is_published_with_profiles_and_catalog(): void
    {
        $path = config_path('ai.php');
        File::delete($path);

        try {
            $this->artisan('vendor:publish', ['--tag' => 'ai-config'])->assertSuccessful();

            $this->assertSame(['profiles', 'catalog'], array_keys(require $path));
        } finally {
            File::delete($path);
        }
    }
}
