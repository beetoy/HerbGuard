@extends('layouts.herbguard')

@section('title', 'Profile')

@section('content')
    @include('components.sidebar')

    <main class="dashboard-main">
        <div class="container mx-auto px-4 py-8">
            <div class="profile-header">
                <h1 class="profile-title">My Profile</h1>
                <p class="profile-subtitle">Manage your account settings and preferences</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="profile-card">
                <div class="card-header">
                    <h2 class="card-title">Theme Preference</h2>
                </div>
                <div class="card-body">
                    <form id="theme-form">
                        @csrf
                        <label class="switch">
                            <input type="checkbox" id="theme-toggle" name="theme" value="dark" {{ $user->theme === 'dark' ? 'checked' : '' }}>
                            <span class="slider round"></span>
                        </label>
                        <span id="theme-label">{{ $user->theme === 'dark' ? 'Dark Mode' : 'Light Mode' }}</span>
                    </form>
                </div>
            </div>

            <div class="profile-grid">
                <!-- Profile Photo Section -->
                <div class="profile-card">
                    <div class="card-header">
                        <h2 class="card-title">Profile Photo</h2>
                    </div>
                    <div class="card-body">
                        <div class="photo-section">
                            <div class="profile-photo-display">
                                @if($user->profile_photo)
                                    <img src="{{ $user->profile_photo_url }}" alt="Profile Photo" class="photo-img">
                                @else
                                    <div class="photo-placeholder">
                                        <span class="placeholder-text">{{ substr($user->name, 0, 1) }}</span>
                                    </div>
                                @endif
                            </div>
                            <div class="photo-actions">
                                <form action="{{ route('profile.uploadPhoto') }}" method="POST" enctype="multipart/form-data" class="upload-form">
                                    @csrf
                                    <input type="file" name="photo" id="photo-input" accept="image/*" class="file-input" required>
                                    <label for="photo-input" class="btn btn-ghost">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="17 8 12 3 7 8"></polyline>
                                            <line x1="12" y1="3" x2="12" y2="15"></line>
                                        </svg>
                                        Upload Photo
                                    </label>
                                </form>
                                @if($user->profile_photo)
                                    <form action="{{ route('profile.removePhoto') }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-danger">Remove Photo</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Personal Information Section -->
                <div class="profile-card">
                    <div class="card-header">
                        <h2 class="card-title">Personal Information</h2>
                    </div>
                    <div class="card-body">
                        <div class="info-display">
                            <div class="info-item">
                                <label class="info-label">Name</label>
                                <p class="info-value">{{ $user->name }}</p>
                            </div>
                            <div class="info-item">
                                <label class="info-label">Email</label>
                                <p class="info-value">{{ $user->email }}</p>
                            </div>
                            <div class="info-item">
                                <label class="info-label">Member Since</label>
                                <p class="info-value">{{ $user->created_at->format('M d, Y') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Name Section -->
            <div class="profile-card edit-name">
                <div class="card-header">
                    <h2 class="card-title">Edit Personal Information</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('profile.updateName') }}" method="POST" class="form" id="name-form">
                        @csrf
                        <div class="form-group">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-input" required disabled>
                            @error('name')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-input" placeholder="Your email address" required disabled>
                            @error('email')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="form-actions">
                            <button type="button" class="btn btn-primary" id="edit-name-btn">Edit</button>
                            <button type="submit" class="btn btn-primary" id="save-name-btn" style="display:none;">Save</button>
                            <button type="button" class="btn btn-secondary" id="cancel-name-btn" style="display:none;">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
    </main>

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('[data-toggle-modal]').forEach(btn => {
                btn.addEventListener('click', function() {
                    const modalId = this.getAttribute('data-toggle-modal');
                    document.getElementById(modalId).classList.add('modal-active');
                });
            });

            document.querySelectorAll('[data-close-modal]').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    if (e.target === this || this.classList.contains('modal-close')) {
                        const modalId = this.getAttribute('data-close-modal');
                        document.getElementById(modalId).classList.remove('modal-active');
                    }
                });
            });

            // Password visibility toggle
            document.querySelectorAll('.password-toggle').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    const eyeIcon = this.querySelector('.eye-icon');
                    const eyeOffIcon = this.querySelector('.eye-off-icon');

                    if (input.type === 'password') {
                        input.type = 'text';
                        eyeIcon.style.display = 'none';
                        eyeOffIcon.style.display = 'block';
                    } else {
                        input.type = 'password';
                        eyeIcon.style.display = 'block';
                        eyeOffIcon.style.display = 'none';
                    }
                });
            });

            const photoInput = document.getElementById('photo-input');
            if (photoInput) {
                photoInput.addEventListener('change', function(e) {
                    if (this.files && this.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            const preview = document.querySelector('.profile-photo-display');
                            preview.innerHTML = `<img src="${event.target.result}" alt="Preview" class="photo-img">`;
                        };
                        reader.readAsDataURL(this.files[0]);
                        this.form.submit();
                    }
                });
            }

            // Profile name and email edit toggle
            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');
            const editNameBtn = document.getElementById('edit-name-btn');
            const saveNameBtn = document.getElementById('save-name-btn');
            const cancelNameBtn = document.getElementById('cancel-name-btn');
            let originalName = nameInput ? nameInput.value : '';
            let originalEmail = emailInput ? emailInput.value : '';

            const setProfileEditState = (isEditing) => {
                if (!nameInput || !emailInput || !editNameBtn || !saveNameBtn || !cancelNameBtn) {
                    return;
                }

                nameInput.disabled = !isEditing;
                emailInput.disabled = !isEditing;
                editNameBtn.style.display = isEditing ? 'none' : 'inline-flex';
                saveNameBtn.style.display = isEditing ? 'inline-flex' : 'none';
                cancelNameBtn.style.display = isEditing ? 'inline-flex' : 'none';

                if (isEditing) {
                    nameInput.focus();
                    nameInput.setSelectionRange(nameInput.value.length, nameInput.value.length);
                }
            };

            if (editNameBtn) {
                editNameBtn.addEventListener('click', function() {
                    originalName = nameInput.value;
                    originalEmail = emailInput.value;
                    setProfileEditState(true);
                });
            }

            if (cancelNameBtn) {
                cancelNameBtn.addEventListener('click', function() {
                    nameInput.value = originalName;
                    emailInput.value = originalEmail;
                    setProfileEditState(false);
                });
            }

            setProfileEditState(false);
            // Theme toggle
            const themeToggle = document.getElementById('theme-toggle');
            const themeLabel = document.getElementById('theme-label');
            if (themeToggle) {
                themeToggle.addEventListener('change', function() {
                    const newTheme = this.checked ? 'dark' : 'light';
                    themeLabel.textContent = this.checked ? 'Dark Mode' : 'Light Mode';
                    fetch("{{ route('profile.updateTheme') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        },
                        body: JSON.stringify({ theme: newTheme })
                    }).then(response => response.json()).then(data => {
                        if (data.success) {
                            document.body.classList.remove('dark', 'light');
                            document.body.classList.add(newTheme);
                        }
                    });
                });
            }
        });
    </script>
@endsection
