<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    private const DEFAULTS = [
        'school_name' => 'AL BADIL ATTARBAOUI',
        'school_subtitle' => 'Maternelle-Primaire',
        'academic_year' => '2026/2027',
        'address' => '',
        'phone' => '',
        'email' => '',
        'primary_color' => '#4F46E5',
        'logo_path' => '',
    ];

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->settings()]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'school_name' => ['sometimes', 'required', 'string', 'max:150'],
            'school_subtitle' => ['sometimes', 'nullable', 'string', 'max:150'],
            'academic_year' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'email' => ['sometimes', 'nullable', 'email', 'max:100'],
            'primary_color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['sometimes', 'nullable', 'image', 'max:2048'],
            'remove_logo' => ['sometimes', 'boolean'],
        ]);

        foreach ($data as $key => $value) {
            if (in_array($key, ['logo', 'remove_logo'], true)) {
                continue;
            }
            Setting::set($key, $value);
        }

        if (! empty($data['remove_logo'])) {
            $this->deleteLogo();
            Setting::set('logo_path', '');
        }

        if ($request->hasFile('logo')) {
            $this->deleteLogo();
            $file = $request->file('logo');
            $path = Storage::disk('public')->putFileAs('branding', $file, 'logo.'.$file->getClientOriginalExtension());
            Setting::set('logo_path', $path);
        }

        return response()->json(['data' => $this->settings(), 'message' => 'Paramètres enregistrés.']);
    }

    public static function logoAbsolutePath(): ?string
    {
        $path = Setting::get('logo_path');

        return $path && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->path($path)
            : null;
    }

    private function deleteLogo(): void
    {
        $current = Setting::get('logo_path');
        if ($current) {
            Storage::disk('public')->delete($current);
        }
    }

    private function settings(): array
    {
        $settings = [];
        foreach (self::DEFAULTS as $key => $default) {
            $settings[$key] = Setting::get($key, $default);
        }
        $settings['logo_url'] = $settings['logo_path']
            ? '/storage/'.$settings['logo_path'].'?v='.time()
            : null;

        return $settings;
    }
}
