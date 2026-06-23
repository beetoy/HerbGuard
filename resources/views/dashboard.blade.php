@extends('layouts.herbguard')

@section('title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/Dashboard.css') }}">
@endpush

@section('content')
    @include('components.sidebar')

    <main class="dashboard-main">
        <div class="dashboard-container">
            <header class="dashboard-header">
                <h1 class="dashboard-welcome">Hello, {{ auth()->user()->name }}</h1>
                <p class="dashboard-subtitle">Here’s a summary of your herbal library, scan activity, and quick actions.</p>
                @if(!empty($unreadNotificationsCount) && $unreadNotificationsCount > 0)
                    <div class="dashboard-notification-summary">
                        <span class="notification-summary-label">{{ $unreadNotificationsCount }} new</span>
                        <p>You have unread in-app notifications waiting.</p>
                    </div>
                @endif
            </header>

            <section class="stats-grid">
                <div class="stat-card">
                    <p>Total scans recorded</p>
                    <strong class="stat-value">{{ number_format($totalScans) }}</strong>
                </div>
                <div class="stat-card">
                    <p>Identified plants</p>
                    <strong class="stat-value">{{ number_format($foundScans) }}</strong>
                </div>
                <div class="stat-card">
                    <p>Scans needing review</p>
                    <strong class="stat-value">{{ number_format($totalScans - $foundScans) }}</strong>
                </div>
                <div class="stat-card">
                    <p>Active intakes</p>
                    <strong class="stat-value">{{ number_format($activeIntakes) }}</strong>
                </div>
            </section>

            <section class="dashboard-grid">
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div>
                            <h2>Recent scans</h2>
                            <p>Latest identification activity from your account.</p>
                        </div>
                        <a href="{{ route('herbal-scan-history') }}" class="btn-ghost">View all</a>
                    </div>
                    <div class="dashboard-card-body">
                        @if($recentScans->isEmpty())
                            <div class="empty-state-panel">
                                <h3>No scans yet</h3>
                                <p>Start scanning herbs today, and your recent activity will appear here.</p>
                                <a href="{{ route('herbal-scanner') }}" class="btn-fill">Open scanner</a>
                            </div>
                        @else
                            <div class="recent-scans-list">
                                @foreach($recentScans as $scan)
                                    <div class="scan-item">
                                        <div class="scan-thumbnail">
                                            @if($scan->image_url)
                                                <img src="{{ $scan->image_url }}" alt="Scan image">
                                            @else
                                                <span class="scan-pill">No image</span>
                                            @endif
                                        </div>
                                        <div class="scan-meta">
                                            <p class="scan-title">{{ $scan->scanned_name ?: 'Unknown plant' }}</p>
                                            <p class="scan-description">{{ $scan->plant?->common_name ?? 'Unknown in database' }} · {{ $scan->scientific_name ?? 'No scientific name' }}</p>
                                            <div class="scan-stats">
                                                <span class="scan-pill">{{ $scan->found_in_database ? 'Found' : 'Not found' }}</span>
                                                <span>{{ $scan->created_at->format('M d, Y') }}</span>
                                                <span>{{ $scan->confidence <= 1 ? round($scan->confidence * 100) . '%' : round($scan->confidence) . '%' }} confidence</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div>
                            <h2>Recent intake</h2>
                            <p>Your herbal medicine tracking records.</p>
                        </div>
                        <a href="{{ route('herbal-intake-history') }}" class="btn-ghost">View history</a>
                    </div>
                    <div class="dashboard-card-body">
                        @if($recentIntakes->isEmpty())
                            <div class="empty-state-panel">
                                <h3>No intake records yet</h3>
                                <p>Start tracking your herbal medicine intake, and your records will appear here.</p>
                                <a href="{{ route('herbal-intake') }}" class="btn-fill">Start tracking</a>
                            </div>
                        @else
                            <div class="recent-intakes-list">
                                @foreach($recentIntakes as $intake)
                                    <div class="intake-item">
                                        <div class="intake-meta">
                                            <p class="intake-title">{{ $intake->herb_name }}</p>
                                            <p class="intake-description">{{ $intake->medicinal_use }}</p>
                                            <div class="intake-stats">
                                                <span class="intake-pill">{{ ucfirst(str_replace('_', ' ', $intake->frequency)) }}</span>
                                                <span>{{ $intake->start_date->format('M d, Y') }} - {{ $intake->getEndDateAttribute()->format('M d, Y') }}</span>
                                                @if($intake->getIsActiveAttribute())
                                                    <span class="intake-active">Active</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div>
                            <h2>Recent notifications</h2>
                            <p>Your latest in-app alerts for herbal intake activity.</p>
                        </div>
                    </div>
                    <div class="dashboard-card-body">
                        @if($notifications->isEmpty())
                            <div class="empty-state-panel">
                                <h3>No notifications yet</h3>
                                <p>Notifications will appear here when your intake schedule sends reminders or when your intake is ending.</p>
                            </div>
                        @else
                            <div class="notification-list">
                                @foreach($notifications as $notification)
                                    <div class="notification-item {{ $notification->read_at ? 'notification-read' : 'notification-unread' }}">
                                        <div class="notification-top">
                                            <p class="notification-item-title">{{ $notification->title }}</p>
                                            @if(!$notification->read_at)
                                                <span class="notification-unread-pill">New</span>
                                            @endif
                                        </div>
                                        <p class="notification-item-message">{{ $notification->message }}</p>
                                        <div class="notification-item-meta">
                                            <span>{{ $notification->created_at->diffForHumans() }}</span>
                                            <span class="notification-type">{{ str_replace('_', ' ', ucfirst($notification->type)) }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div>
                            <h2>Quick actions</h2>
                            <p>Jump straight to the tools you use most.</p>
                        </div>
                    </div>
                    <div class="dashboard-card-body quick-actions">
                        <div class="quick-action">
                            <h3>Scan a new herb</h3>
                            <p>Use the herbal scanner to identify plants from photos and save the result to your history.</p>
                            <div class="quick-action-links">
                                <a href="{{ route('herbal-scanner') }}" class="btn-fill">Start scanning</a>
                            </div>
                        </div>
                        <div class="quick-action">
                            <h3>Browse herb library</h3>
                            <p>Explore the database for preparation tips, medicinal uses, and botanical details.</p>
                            <div class="quick-action-links">
                                <a href="{{ route('plants.index') }}" class="btn-ghost">Browse plants</a>
                            </div>
                        </div>
                        <div class="quick-action">
                            <h3>Track intake</h3>
                            <p>Record your herbal usage and organize your treatment schedule.</p>
                            <div class="quick-action-links">
                                <a href="{{ route('herbal-intake') }}" class="btn-ghost">Open tracker</a>
                                <a href="{{ route('herbal-intake-history') }}" class="btn-ghost">View history</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>
@endsection
