<?php

namespace Tests\Feature;

use App\Http\Controllers\SettingsController;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_settings_require_authentication(): void
    {
        $this->getJson('/api/settings')->assertUnauthorized();
        $this->postJson('/api/settings', [])->assertUnauthorized();
    }

    public function test_settings_index_returns_defaults_and_saved_values(): void
    {
        $this->authenticate();

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.school_name', 'AL BADIL ATTARBAOUI')
            ->assertJsonPath('data.academic_year', '2026/2027');

        $this->postJson('/api/settings', [
            'school_name' => 'École Test',
            'primary_color' => '#123ABC',
            'phone' => '+212600000000',
        ])->assertOk()
            ->assertJsonPath('data.school_name', 'École Test')
            ->assertJsonPath('data.primary_color', '#123ABC');

        $this->assertEquals('École Test', Setting::get('school_name'));
        $this->assertEquals('#123ABC', Setting::get('primary_color'));
    }

    public function test_settings_validation_rejects_bad_color_and_email(): void
    {
        $this->authenticate();

        $this->postJson('/api/settings', ['primary_color' => 'red'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['primary_color']);

        $this->postJson('/api/settings', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_logo_can_be_uploaded_and_removed(): void
    {
        Storage::fake('public');
        $this->authenticate();

        $uploaded = $this->post('/api/settings', [
            'school_name' => 'AL BADIL ATTARBAOUI',
            'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
        ])->assertOk()
            ->assertJsonPath('data.logo_path', 'branding/logo.png');

        $this->assertStringStartsWith('/storage/branding/logo.png?v=', $uploaded->json('data.logo_url'));

        Storage::disk('public')->assertExists('branding/logo.png');
        $this->assertEquals(
            Storage::disk('public')->path('branding/logo.png'),
            SettingsController::logoAbsolutePath(),
        );

        $this->post('/api/settings', ['remove_logo' => true])
            ->assertOk()
            ->assertJsonPath('data.logo_path', '')
            ->assertJsonPath('data.logo_url', null);

        Storage::disk('public')->assertMissing('branding/logo.png');
        $this->assertEquals('', Setting::get('logo_path'));
    }
}
