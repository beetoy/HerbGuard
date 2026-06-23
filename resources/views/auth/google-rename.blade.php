@extends('layouts.auth')

@section('title', 'Choose a username')

@section('auth-content')
    <h1 class="auth-title">Choose your username</h1>
    <p class="auth-sub">Username is invalid or unavailable. Please enter a different one to finish signing in with Google.</p>

    @if ($errors->any())
        <div class="alert alert-danger">Please fix the error below to continue.</div>
    @endif

    <form method="POST" action="{{ url('/auth/google/rename') }}" novalidate>
        @csrf

        <div class="field @error('name') field-has-error @enderror">
            <label for="name">Username</label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $suggestedName) }}"
                placeholder="Choose a username"
                autocomplete="name"
                autofocus
                required
            >
            @error('name')
                <span class="field-error show">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="btn-primary">Continue</button>
    </form>
@endsection
