@extends('layouts.herbguard')

@section('title', 'Dataset Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/Admin.css') }}">
@endpush

@section('content')
    @include('components.sidebar')
    @include('components.admin-toasts')

    <main class="admin-main">
        <div class="admin-container">
            <header class="admin-header">
                <div>
                    <p class="admin-kicker">Admin</p>
                    <h1>Herbal Plants Dataset</h1>
                    <p>Manage the plant records and medicinal-use details used across HerbGuard.</p>
                </div>
                <div class="admin-header-actions">
                    <a href="{{ route('admin.plants.create') }}" class="admin-button admin-button-primary">Add plant</a>
                    <form method="GET" action="{{ route('admin.plants.export') }}" class="admin-export-form">
                        <select name="format" aria-label="Export format">
                            <option value="xlsx">Excel (.xlsx)</option>
                            <option value="csv">CSV (.csv)</option>
                            <option value="json">JSON (.json)</option>
                        </select>
                        <button type="submit" class="admin-button">Export</button>
                    </form>
                </div>
            </header>

            <section class="admin-panel admin-import-panel">
                <div>
                    <h2>Import plant data</h2>
                    <p>Upload CSV or Excel (.xlsx). Existing plants are updated by scientific name; new plants are added.</p>
                </div>
                <form method="POST" action="{{ route('admin.plants.import') }}" enctype="multipart/form-data" class="admin-import-form">
                    @csrf
                    <input type="file" name="dataset_file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                    <button type="submit" class="admin-button">Import</button>
                </form>
                @error('dataset_file')
                    <span class="admin-field-error">{{ $message }}</span>
                @enderror
                <p class="admin-import-help">Required column: <code>scientific_name</code>. Repeat a plant on multiple rows to add multiple medicinal uses.</p>
            </section>

            <form method="GET" action="{{ route('admin.plants.index') }}" class="admin-toolbar admin-filter-toolbar">
                <div class="admin-filter-search">
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search plant, scientific name, family, or local name">
                    <button type="submit" class="admin-button">Apply</button>
                </div>

                <div class="admin-filter-grid">
                    <label>
                        Family
                        <select name="family">
                            <option value="">All families</option>
                            @foreach($filterOptions['families'] as $family)
                                <option value="{{ $family }}" @selected($filters['family'] === $family)>{{ $family }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Habit
                        <select name="habit">
                            <option value="">All habits</option>
                            @foreach($filterOptions['habits'] as $habit)
                                <option value="{{ $habit }}" @selected($filters['habit'] === $habit)>{{ $habit }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Region
                        <select name="region">
                            <option value="">All regions</option>
                            @foreach($filterOptions['regions'] as $region)
                                <option value="{{ $region }}" @selected($filters['region'] === $region)>{{ $region }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Province
                        <select name="province">
                            <option value="">All provinces</option>
                            @foreach($filterOptions['provinces'] as $province)
                                <option value="{{ $province }}" @selected($filters['province'] === $province)>{{ $province }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="admin-filter-wide">
                        Medicinal use
                        <select name="use">
                            <option value="">All medicinal uses</option>
                            @foreach($filterOptions['uses'] as $use)
                                <option value="{{ $use }}" @selected($filters['use'] === $use)>{{ $use }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                @if($search !== '' || collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('admin.plants.index') }}" class="admin-button admin-button-muted">Clear filters</a>
                @endif
            </form>

            <section class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Plant</th>
                            <th>Scientific name</th>
                            <th>Family</th>
                            <th>Uses</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plants as $plant)
                            <tr>
                                <td data-label="Plant">
                                    <strong>{{ $plant->common_name ?: 'Unnamed plant' }}</strong>
                                    <span>{{ $plant->local_name ?: 'No local name' }}</span>
                                </td>
                                <td data-label="Scientific name">{{ $plant->scientific_name }}</td>
                                <td data-label="Family">{{ $plant->family ?: 'N/A' }}</td>
                                <td data-label="Uses">{{ $plant->uses_count }}</td>
                                <td class="admin-actions" data-label="Actions">
                                    <div class="admin-action-buttons">
                                        <a href="{{ route('admin.plants.edit', $plant) }}" class="admin-button admin-button-small">Edit</a>
                                        <form method="POST" action="{{ route('admin.plants.destroy', $plant) }}" onsubmit="return confirm('Delete this plant and all its medicinal uses?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="admin-button admin-button-small admin-button-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="admin-empty">No plants found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <div class="admin-pagination">
                {{ $plants->onEachSide(1)->links('components.admin-pagination') }}
            </div>
        </div>
    </main>
@endsection
