<div>
<x-docs-demo>
    <form x-data="{ text: '' }" @submit.prevent="if (text.trim()) { $wire.post(text); text = '' }" class="add" data-test="comment-form">
        <input x-model="text" placeholder="Write a comment, then press 💥 first" data-test="comment-input">
        <button class="btn">Post</button>
    </form>

    <x-slot:blade>
        <ul class="list" wire:optimistic.list="comments" data-test="blade-list">
            @foreach ($this->comments as $comment)
                <li @optirow($comment) class="row column-row">{{ $comment->text }}</li>
            @endforeach

            <template wire:optimistic.create>
                <li class="row column-row" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <span class="grow" wire:optimistic.text="text"></span>
                    <span class="status" wire:optimistic.show.pending>sending…</span>
                    <span class="status error" wire:optimistic.show.failed>
                        not sent · <button class="link" wire:optimistic.retry data-test="retry">retry</button>
                        · <button class="link" wire:optimistic.dismiss>discard</button>
                    </span>
                </li>
            </template>
        </ul>
    </x-slot:blade>

    <x-slot:alpine>
        <ul class="list" data-test="alpine-list">
            <template x-for="comment in $wire.comments" :key="comment.id">
                <li wire:optimistic.key="comment.id" class="row column-row" wire:optimistic.class="opt-pending" wire:optimistic.class.failed="opt-failed">
                    <span class="grow" x-text="comment.text"></span>
                    <span class="status" wire:optimistic.show.pending>sending…</span>
                    <span class="status error" wire:optimistic.show.failed>
                        not sent · <button class="link" wire:optimistic.retry>retry</button>
                        · <button class="link" wire:optimistic.dismiss>discard</button>
                    </span>
                </li>
            </template>
        </ul>
    </x-slot:alpine>
</x-docs-demo>
</div>
