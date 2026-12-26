
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | EL MANASSA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fb;
            font-family: Arial, sans-serif;
            color: #1e293b;
        }

        .navbar {
            background: #172554;
            padding: 18px 0;
        }

        .brand {
            color: white;
            font-size: 23px;
            font-weight: bold;
            text-decoration: none;
        }

        .page-title {
            font-weight: 700;
            color: #172554;
        }

        .notification-card {
            background: white;
            border: 1px solid #e8edf5;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            transition: .2s;
        }

        .notification-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,.05);
        }

        .notification-card.unread {
            border-left: 4px solid #2563eb;
            background: #f8fbff;
        }

        .notification-title {
            font-weight: 700;
            margin-bottom: 7px;
        }

        .notification-message {
            color: #64748b;
            margin-bottom: 8px;
        }

        .notification-date {
            font-size: 12px;
            color: #94a3b8;
        }

        .empty-state {
            background: white;
            border-radius: 16px;
            padding: 60px 20px;
            text-align: center;
        }

        @media(max-width: 576px) {
            .notification-card {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="container">
        <a href="/" class="brand">EL MANASSA</a>
    </div>
</nav>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="page-title">Notifications</h2>
            <p class="text-secondary mb-0">Stay updated with your learning activity.</p>
        </div>

        @if(auth()->user()->unreadNotifications->count() > 0)
            <form action="{{ route('notifications.readAll') }}" method="POST">
                @csrf
                <button class="btn btn-outline-primary">
                    Mark all as read
                </button>
            </form>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @forelse($notifications as $notification)

        <div class="notification-card {{ $notification->read_at ? '' : 'unread' }}">

            <div>
                <h6 class="notification-title">
                    {{ $notification->data['title'] ?? 'Notification' }}
                </h6>

                <p class="notification-message">
                    {{ $notification->data['message'] ?? '' }}
                </p>

                <span class="notification-date">
                    {{ $notification->created_at->diffForHumans() }}
                </span>

                @if(!$notification->read_at)
                    <span class="badge bg-primary ms-2">New</span>
                @endif
            </div>

            <div class="d-flex gap-2">

                @if(!$notification->read_at)
                    <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                        @csrf
                        <button class="btn btn-sm btn-outline-success">
                            Mark as read
                        </button>
                    </form>
                @endif

                @if(!empty($notification->data['url']))
                    <a href="{{ $notification->data['url'] }}"
                       class="btn btn-sm btn-primary">
                        View
                    </a>
                @endif

            </div>

        </div>

    @empty

        <div class="empty-state">
            <h4>No notifications yet</h4>
            <p class="text-secondary mb-0">
                When you receive notifications, they will appear here.
            </p>
        </div>

    @endforelse

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>

</div>

</body>
</html>
