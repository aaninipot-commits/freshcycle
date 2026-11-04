<a href="{{ route('notifications.open', $n) }}" class="nrow {{ $n->read_at ? '' : 'unread' }}">
    <span class="n-ico {{ $n->iconClass() }}"><i class="bi {{ $n->icon() }}"></i></span>
    <span class="nr-body">
        <span class="nr-msg">{{ $n->message }}</span>
        <span class="nr-time">{{ $n->created_at->diffForHumans() }} · {{ $n->created_at->format('M j, g:i A') }}</span>
    </span>
    @unless ($n->read_at)<span class="nr-dot" title="Unread"></span>@endunless
</a>
