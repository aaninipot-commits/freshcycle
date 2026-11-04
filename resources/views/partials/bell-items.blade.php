@forelse ($bellItems as $n)
    @include('partials.notif-item', ['n' => $n])
@empty
    <div class="notif"><span class="muted">You have no notifications yet.</span></div>
@endforelse
