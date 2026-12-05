<div>
<x-docs-demo>
    <form x-data="{ name: @js($name), bio: @js($bio) }" @submit.prevent="$wire.save(name, bio)" class="profile-form" data-test="profile-form">
        <label>
            <span>Username <small>(try “admin” or “no spaces”)</small></span>
            <input x-model="name" data-test="profile-name">
            <span class="error" x-text="$optimistic.errors('name')" data-test="name-error"></span>
        </label>
        <label>
            <span>Bio <small>(60 characters at most)</small></span>
            <input x-model="bio" data-test="profile-bio">
            <span class="error" x-text="$optimistic.errors('bio')" data-test="bio-error"></span>
        </label>
        <button class="btn">Save</button>
    </form>

    <x-slot:blade>
        <div class="profile-card" wire:optimistic.class="opt-pending-text">
            <b>@<span wire:text="name">{{ $name }}</span></b>
            <span wire:text="bio">{{ $bio }}</span>
        </div>
    </x-slot:blade>

    <x-slot:alpine>
        <div class="profile-card" wire:optimistic.class="opt-pending-text">
            <b>@<span x-text="$wire.name"></span></b>
            <span x-text="$wire.bio"></span>
        </div>
    </x-slot:alpine>
</x-docs-demo>
</div>
