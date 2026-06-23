

<?php $__env->startSection('title', 'Profile'); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="dashboard-main">
        <div class="container mx-auto px-4 py-8">
            <div class="profile-header">
                <h1 class="profile-title">My Profile</h1>
                <p class="profile-subtitle">Manage your account settings and preferences</p>
            </div>

            <?php if(session('success')): ?>
                <div class="alert alert-success">
                    <?php echo e(session('success')); ?>

                </div>
            <?php endif; ?>

            <?php if($errors->any()): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="profile-card">
                <div class="card-header">
                    <h2 class="card-title">Theme Preference</h2>
                </div>
                <div class="card-body">
                    <form id="theme-form">
                        <?php echo csrf_field(); ?>
                        <label class="switch">
                            <input type="checkbox" id="theme-toggle" name="theme" value="dark" <?php echo e($user->theme === 'dark' ? 'checked' : ''); ?>>
                            <span class="slider round"></span>
                        </label>
                        <span id="theme-label"><?php echo e($user->theme === 'dark' ? 'Dark Mode' : 'Light Mode'); ?></span>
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
                                <?php if($user->profile_photo): ?>
                                    <img src="<?php echo e($user->profile_photo_url); ?>" alt="Profile Photo" class="photo-img">
                                <?php else: ?>
                                    <div class="photo-placeholder">
                                        <span class="placeholder-text"><?php echo e(substr($user->name, 0, 1)); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="photo-actions">
                                <form action="<?php echo e(route('profile.uploadPhoto')); ?>" method="POST" enctype="multipart/form-data" class="upload-form">
                                    <?php echo csrf_field(); ?>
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
                                <?php if($user->profile_photo): ?>
                                    <form action="<?php echo e(route('profile.removePhoto')); ?>" method="POST" style="display: inline;">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn btn-danger">Remove Photo</button>
                                    </form>
                                <?php endif; ?>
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
                                <p class="info-value"><?php echo e($user->name); ?></p>
                            </div>
                            <div class="info-item">
                                <label class="info-label">Email</label>
                                <p class="info-value"><?php echo e($user->email); ?></p>
                            </div>
                            <div class="info-item">
                                <label class="info-label">Member Since</label>
                                <p class="info-value"><?php echo e($user->created_at->format('M d, Y')); ?></p>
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
                    <form action="<?php echo e(route('profile.updateName')); ?>" method="POST" class="form" id="name-form">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" id="name" name="name" value="<?php echo e(old('name', $user->name)); ?>" class="form-input" required disabled>
                            <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="form-error"><?php echo e($message); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo e(old('email', $user->email)); ?>" class="form-input" placeholder="Your email address" required disabled>
                            <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="form-error"><?php echo e($message); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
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

    <script>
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
                    fetch("<?php echo e(route('profile.updateTheme')); ?>", {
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/profile.blade.php ENDPATH**/ ?>