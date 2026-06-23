@extends('layouts.herbguard')

@section('title', 'Medicine History')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/Intake_History.css') }}">
@endpush

@section('content')
    @include('components.sidebar')

    <main class="dashboard-main">
        <div class="medicine-history-container">
            <header class="medicine-history-header">
                <div>
                    <p class="page-kicker">Track Herbal Medicine</p>
                    <h1>Medicine History</h1>
                    <p>Review active, upcoming, and completed herbal medicine intake records.</p>
                </div>
                <a href="{{ route('herbal-intake') }}" class="btn-fill">Add intake</a>
            </header>

            <section class="medicine-summary-grid">
                <a href="{{ route('herbal-intake-history') }}" class="medicine-summary-card{{ $status === 'all' ? ' active' : '' }}">
                    <span>All records</span>
                    <strong>{{ number_format($summary['all']) }}</strong>
                </a>
                <a href="{{ route('herbal-intake-history', ['status' => 'active']) }}" class="medicine-summary-card{{ $status === 'active' ? ' active' : '' }}">
                    <span>Active</span>
                    <strong>{{ number_format($summary['active']) }}</strong>
                </a>
                <a href="{{ route('herbal-intake-history', ['status' => 'upcoming']) }}" class="medicine-summary-card{{ $status === 'upcoming' ? ' active' : '' }}">
                    <span>Upcoming</span>
                    <strong>{{ number_format($summary['upcoming']) }}</strong>
                </a>
                <a href="{{ route('herbal-intake-history', ['status' => 'completed']) }}" class="medicine-summary-card{{ $status === 'completed' ? ' active' : '' }}">
                    <span>Completed</span>
                    <strong>{{ number_format($summary['completed']) }}</strong>
                </a>
            </section>

            <form method="GET" action="{{ route('herbal-intake-history') }}" class="medicine-history-filters">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search herb, condition, or frequency">
                <button type="submit" class="btn-fill">Search</button>
                @if($search !== '' || $status !== 'all')
                    <a href="{{ route('herbal-intake-history') }}" class="btn-ghost">Clear</a>
                @endif
            </form>

            <section class="medicine-timeline">
                @forelse($intakes as $intake)
                    @php
                        $endDate = $intake->end_date;
                        $today = now()->startOfDay();
                        $recordStatus = $intake->start_date->gt($today)
                            ? 'Upcoming'
                            : ($endDate->lt($today) ? 'Completed' : 'Active');
                    @endphp
                    <article class="medicine-history-item">
                        <div class="medicine-history-date">
                            <span>{{ $intake->start_date->format('M') }}</span>
                            <strong>{{ $intake->start_date->format('d') }}</strong>
                        </div>
                        <div class="medicine-history-body">
                            <div class="medicine-history-top">
                                <div>
                                    <h2>{{ $intake->herb_name }}</h2>
                                    <p>{{ $intake->medicinal_use }}</p>
                                </div>
                                <span class="medicine-status medicine-status-{{ strtolower($recordStatus) }}">{{ $recordStatus }}</span>
                            </div>
                            <dl class="medicine-history-meta">
                                <div>
                                    <dt>Frequency</dt>
                                    <dd>{{ ucwords(str_replace('_', ' ', $intake->frequency)) }}</dd>
                                </div>
                                <div>
                                    <dt>Duration</dt>
                                    <dd>{{ $intake->duration_days }} days</dd>
                                </div>
                                <div>
                                    <dt>Schedule</dt>
                                    <dd>{{ $intake->start_date->format('M d, Y') }} - {{ $endDate->format('M d, Y') }}</dd>
                                </div>
                            </dl>
                            @if($intake->preparation || $intake->direction || $intake->notes)
                                <div class="medicine-history-notes">
                                    @if($intake->preparation)<p><strong>Preparation:</strong> {{ $intake->preparation }}</p>@endif
                                    @if($intake->direction)<p><strong>Direction:</strong> {{ $intake->direction }}</p>@endif
                                    @if($intake->notes)<p><strong>Notes:</strong> {{ $intake->notes }}</p>@endif
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="medicine-empty">
                        <h2>No medicine history found</h2>
                        <p>Add an intake record or clear your filters to see more history.</p>
                        <a href="{{ route('herbal-intake') }}" class="btn-fill">Add intake</a>
                    </div>
                @endforelse
            </section>
        </div>
    </main>
@endsection
