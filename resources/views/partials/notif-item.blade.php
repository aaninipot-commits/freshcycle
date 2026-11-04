<a href="{{ route('notifications.open', $n) }}" class="notif {{ $n->read_at ? '' : 'unread' }}">
    <span class="n-ico {{ $n->iconClass() }}"><i class="bi {{ $n->icon() }}"></i></span>
    <span><span class="t">{{ $n->message }}</span><br><span class="when">{{ $n->created_at->diffForHumans() }}</span></span>
</a>
