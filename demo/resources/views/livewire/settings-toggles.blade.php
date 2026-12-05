<div>
<x-demo-card n="18" title="Settings toggles" teaches="If the change goes through a method (authorization, side effects), a one-line JS patch keyed by the parameter does the job. Plain properties with wire:model.live are already instant.">

    <x-slot:blade>
        @foreach ($definitions as $key => $label)
            <label class="toggle" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                <input type="checkbox" @checked($settings[$key]) wire:bind:checked="settings.{{ $key }}" wire:click="setSetting('{{ $key }}', $event.target.checked)">
                {{ $label }}
            </label>
        @endforeach
    </x-slot:blade>

    <x-slot:alpine>
        <template x-for="[key, label] in Object.entries(@js($definitions))" :key="key">
            <label class="toggle" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                <input type="checkbox" :checked="$wire.settings[key]" @click="$wire.setSetting(key, $el.checked)">
                <span x-text="label"></span>
            </label>
        </template>
    </x-slot:alpine>

    <x-truth :paths="['settings' => 'settings']" />
</x-demo-card>
</div>
