<div>
<x-docs-demo>
    <div class="avatar-upload">
        <img class="avatar-lg" src="{{ $url }}" wire:optimistic.preview="photo"
             wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed" data-test="avatar">
        <input type="file" wire:model="photo" data-test="avatar-input">
        <p class="error" wire:optimistic.show.failed x-text="$optimistic.error()"></p>
    </div>
</x-docs-demo>
</div>
