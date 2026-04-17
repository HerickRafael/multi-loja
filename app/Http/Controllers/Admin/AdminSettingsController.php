<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;

class AdminSettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings', [
            'margin_percent' => (float) config('commerce.margin_percent', 0),
            'env_file_exists' => file_exists(base_path('.env')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'margin_percent' => ['required', 'numeric', 'min:0', 'max:500'],
        ]);

        $margin = (float) $request->input('margin_percent');
        $this->setEnvValue('MULTILOJA_MARGIN_PERCENT', $margin);

        Artisan::call('config:clear');

        return redirect()
            ->route('admin.settings.index')
            ->with('success', "Margem atualizada para {$margin}%.");
    }

    private function setEnvValue(string $key, mixed $value): void
    {
        $envPath = base_path('.env');
        if (! file_exists($envPath)) {
            return;
        }

        $content = file_get_contents($envPath);
        $pattern = "/^" . preg_quote($key, '/') . "=.*/m";

        if (preg_match($pattern, $content)) {
            $content = preg_replace($pattern, "{$key}={$value}", $content);
        } else {
            $content .= "\n{$key}={$value}\n";
        }

        file_put_contents($envPath, $content);
    }
}
