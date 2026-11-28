@extends('layouts.public')
@section('title', 'إشعارات الإدارة')
@section('content')
<section class="section"><div class="container">
    <h1>صندوق الإشعارات</h1>
    @include('operations.messages')
    <p>الإشعارات غير المقروءة {{ $unread }}</p>
    <form method="POST" action="{{ route('admin.notifications.read-all') }}">
        @csrf
        <button class="btn btn-outline" @disabled(!$unread)>تعليم جميع الإشعارات كمقروءة</button>
    </form>
    @forelse($notifications as $notification)
        <article class="card ops-card" style="padding:1.5rem;margin-block:1rem">
            <h2>{{ is_string($notification->data['title'] ?? null) ? $notification->data['title'] : 'إشعار' }}</h2>
            <p>{{ is_string($notification->data['body'] ?? null) ? $notification->data['body'] : '' }}</p>
            <time datetime="{{ $notification->created_at->toAtomString() }}" dir="ltr">{{ $notification->created_at->format('Y-m-d H:i') }}</time>
            @if(!$notification->read_at)
                <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}">
                    @csrf
                    <button class="btn btn-outline">تعليم كمقروء</button>
                </form>
            @endif
        </article>
    @empty
        <p>لا توجد إشعارات في صندوقك.</p>
    @endforelse
    {{ $notifications->links() }}
</div></section>
@endsection
