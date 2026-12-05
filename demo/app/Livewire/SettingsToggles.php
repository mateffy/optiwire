<?php

namespace App\Livewire;

use Mateffy\Optiwire\Optimistic;
use Livewire\Component;
use App\Models\Kv;

class SettingsToggles extends Component
{
    use Concerns\ResetsDemo;

    const DEFINITIONS = [
        'email' => 'Email me about mentions',
        'digest' => 'Send a weekly digest',
        'beta' => 'Enable beta features',
    ];

    public array $settings = [];

    public function mount(): void
    {
        $this->settings = $this->stored();
    }

    #[Optimistic('$wire.settings[key] = value')]
    public function setSetting(string $key, bool $value): void
    {
        abort_unless(array_key_exists($key, self::DEFINITIONS), 422);

        $settings = $this->stored();
        $settings[$key] = $value;
        Kv::put('settings', $settings);
        $this->settings = $settings;
    }

    protected function stored(): array
    {
        $defaults = array_fill_keys(array_keys(self::DEFINITIONS), false);

        return array_merge($defaults, Kv::get('settings', []));
    }

    public function render()
    {
        return view('livewire.settings-toggles', [
            'definitions' => self::DEFINITIONS,
        ]);
    }
}
