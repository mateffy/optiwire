<div>
<x-demo-card n="20" title="Timer start/stop (a value that keeps changing)" teaches="The client's timestamp ($now) is a guess. The server's own timestamp corrects it through the snapshot diff; because patches are written through, an agreeing server value causes no re-render at all.">

    <x-slot:blade>
        <div class="timer" x-data="{
            now: Date.now(),
            get seconds() {
                if (! this.$wire.startedAt) return '—'
                let seconds = (this.now - Date.parse(this.$wire.startedAt)) / 1000
                return Math.max(0, seconds).toFixed(1) + 's'
            },
        }" x-init="setInterval(() => now = Date.now(), 250)">
            <span class="clock" x-text="seconds"></span>
            <button class="btn" wire:click="start" wire:show="! startedAt" wire:optimistic.class="opt-pending">Start</button>
            <button class="btn" wire:click="stop" wire:show="startedAt" wire:optimistic.class="opt-pending">Stop</button>
        </div>
    </x-slot:blade>

    <x-slot:alpine>
        <div class="timer" x-data="{
            now: Date.now(),
            get seconds() {
                if (! this.$wire.startedAt) return '—'
                let seconds = (this.now - Date.parse(this.$wire.startedAt)) / 1000
                return Math.max(0, seconds).toFixed(1) + 's'
            },
        }" x-init="setInterval(() => now = Date.now(), 250)">
            <span class="clock" x-text="seconds"></span>
            <button class="btn" x-show="! $wire.startedAt" @click="$wire.start()" wire:optimistic.class="opt-pending">Start</button>
            <button class="btn" x-show="$wire.startedAt" @click="$wire.stop()" wire:optimistic.class="opt-pending">Stop</button>
        </div>
    </x-slot:alpine>

    <x-truth :paths="['startedAt' => 'startedAt']" />
</x-demo-card>
</div>
