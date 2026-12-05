<div class="nav-badge" data-test="inbox-badge">
    <span>🔔 Inbox</span>
    <span class="badge-count" wire:text="unread" wire:show="unread > 0" data-test="unread">{{ $unread }}</span>
</div>
