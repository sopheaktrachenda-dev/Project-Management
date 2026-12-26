@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Notifications</h1>
            <p class="page-subtitle">Bug alerts routed to you by TrackFlow.</p>
        </div>
        @if(auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="card" style="padding:0;">
        @if($notifications->isEmpty())
            <div class="empty-state">No notifications yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Severity</th>
                            <th>Message</th>
                            <th>Environment</th>
                            <th>Received</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($notifications as $notification)
                            <tr>
                                <td><span class="badge badge-{{ $notification->data['severity'] ?? 's3' }}">{{ $notification->data['severity_code'] ?? 'INFO' }}</span></td>
                                <td class="font-semibold">{{ $notification->data['message'] ?? 'Alert' }}</td>
                                <td>{{ $notification->data['environment'] ?? '—' }}</td>
                                <td class="text-soft text-sm">{{ $notification->created_at->diffForHumans() }}</td>
                                <td>
                                    @if($notification->read_at)
                                        <span class="badge">Read</span>
                                    @else
                                        <span class="badge badge-primary">Unread</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="padding:12px 16px;">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
