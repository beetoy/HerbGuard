<?php $__env->startSection('title', 'Account Settings'); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="dashboard-main">

        <div class="container mx-auto px-4 py-8">
            <div class="profile-header">
                <h1 class="profile-title">Account Settings</h1>
                <p class="profile-subtitle">Keep your account secure.</p>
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

            <div class="profile-grid">
                <?php if(auth()->user()->password): ?>
                <div class="profile-card change-password">
                    <div class="card-header">
                        <h2 class="card-title">Change Password</h2>
                    </div>
                    <div class="card-body">
                        <form id="change-password-form" action="<?php echo e(route('profile.updatePassword')); ?>" method="POST" class="form">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label for="current_password" class="form-label">Current Password</label>
                                <div class="password-input-wrapper">
                                    <input type="password" id="current_password" name="current_password" class="form-input" required>
                                    <button type="button" class="password-toggle" data-target="current_password" aria-label="Show/hide password">
                                        <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <svg class="eye-off-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;">
                                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                            <line x1="1" y1="1" x2="23" y2="23"></line>
                                        </svg>
                                    </button>
                                </div>
                                <?php $__errorArgs = ['current_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <span class="form-error"><?php echo e($message); ?></span>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                <span class="field-error" id="current-password-err"></span>
                            </div>

                            <div class="form-group">
                                <label for="password" class="form-label">New Password</label>
                                <div class="password-input-wrapper">
                                    <input type="password" id="password" name="password" class="form-input" required>
                                    <button type="button" class="password-toggle" data-target="password" aria-label="Show/hide password">
                                        <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <svg class="eye-off-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;">
                                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                            <line x1="1" y1="1" x2="23" y2="23"></line>
                                        </svg>
                                    </button>
                                </div>
                                <div class="strength-bar" id="strength-bar">
                                    <div id="strength-fill" class="strength-fill"></div>
                                </div>
                                <p id="strength-label" class="strength-label"></p>
                                <div id="pw-checks" class="pw-checks">
                                    <div id="chk-len" class="check-item">
                                        <span class="check-dot"></span>At least 8 characters
                                    </div>
                                    <div id="chk-upper" class="check-item">
                                        <span class="check-dot"></span>Uppercase letter
                                    </div>
                                    <div id="chk-lower" class="check-item">
                                        <span class="check-dot"></span>Lowercase letter
                                    </div>
                                    <div id="chk-num" class="check-item">
                                        <span class="check-dot"></span>Number
                                    </div>
                                    <div id="chk-sym" class="check-item">
                                        <span class="check-dot"></span>Symbol
                                    </div>
                                    <div id="chk-common" class="check-item">
                                        <span class="check-dot"></span>Not a common password
                                    </div>
                                </div>
                                <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <span class="form-error"><?php echo e($message); ?></span>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                <span class="field-error" id="pw-err"></span>
                            </div>

                            <div class="form-group">
                                <label for="password_confirmation" class="form-label">Confirm Password</label>
                                <div class="password-input-wrapper">
                                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-input" required>
                                    <button type="button" class="password-toggle" data-target="password_confirmation" aria-label="Show/hide password">
                                        <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <svg class="eye-off-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;">
                                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                            <line x1="1" y1="1" x2="23" y2="23"></line>
                                        </svg>
                                    </button>
                                </div>
                                <span class="field-error" id="confirm-err"></span>
                                <?php $__errorArgs = ['password_confirmation'];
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
                                <button type="submit" id="update-password-btn" class="btn btn-primary">
                                    <span class="btn-text">Update Password</span>
                                    <span class="spinner"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <?php if(!(auth()->user()->google_id && !auth()->user()->password)): ?>
                    <!-- MFA Email OTP Section -->
                <div class="profile-card mfa-section">
                    <div class="card-header">
                        <h2 class="card-title">Multi-Factor Authentication (MFA)</h2>
                    </div>
                    <div class="card-body">
                        <?php if(auth()->user()->mfa_enabled): ?>
                            <div class="mfa-status">
                                <span class="badge">MFA Enabled</span>
                                <p class="mfa-desc">Your account is protected with email-based MFA.</p>
                            </div>
                            <form id="mfa-disable-form" action="<?php echo e(route('mfa.disable')); ?>" method="POST">
                                <?php echo csrf_field(); ?>
                                <button type="submit" id="mfa-disable-btn" class="btn btn-danger">
                                    <span class="btn-text">Disable MFA</span>
                                    <span class="spinner"></span>
                                </button>
                            </form>
                        <?php else: ?>
                            <form id="mfa-send-otp-form" action="<?php echo e(route('mfa.sendOtp')); ?>" method="POST">
                                <?php echo csrf_field(); ?>
                                <button type="submit" id="mfa-send-otp-btn" class="btn btn-primary">
                                    <span class="btn-text">Enable MFA (Send OTP to Email)</span>
                                    <span class="spinner"></span>
                                </button>
                            </form>
                            <form id="mfa-verify-otp-form" action="<?php echo e(route('mfa.verifyOtp')); ?>" method="POST" class="mfa-verify-form">
                                <?php echo csrf_field(); ?>
                                <div class="form-group">
                                    <label for="otp" class="form-label">Enter OTP from your email</label>
                                    <input type="text" id="otp" name="otp" class="form-input" maxlength="6" required>
                                </div>
                                <button type="submit" id="mfa-verify-otp-btn" class="btn btn-secondary">
                                    <span class="btn-text">Verify OTP & Enable MFA</span>
                                    <span class="spinner"></span>
                                </button>
                            </form>
                        <?php endif; ?>
                        <div id="mfa-message" class="mfa-message"></div>
                    </div>
                </div>
                <?php endif; ?>

                    <!-- Caution -->
                    <div class="profile-card danger-zone">
                        <div class="card-body">
                            <div class="danger-section">
                                <div class="danger-info">
                                    <h3 class="danger-action-title">Delete Account</h3>
                                    <p class="danger-action-desc">Permanently delete your account and all associated data. This action cannot be undone.</p>
                                </div>
                                <button type="button" class="btn btn-danger" data-toggle-modal="deleteAccountModal">
                                    Delete Account
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            <!-- Delete Account Modal -->
            <div class="modal" id="deleteAccountModal">
                <div class="modal-overlay" data-close-modal="deleteAccountModal"></div>
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title">Delete Account</h2>
                        <button type="button" class="modal-close" data-close-modal="deleteAccountModal">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="modal-warning">!!! Are you sure you want to delete your account? !!!</p>
                        <p class="modal-text">All your data will be permanently deleted, including profile information and photos.</p>
                        
                        <form action="<?php echo e(route('profile.deleteAccount')); ?>" method="POST" class="form">
                            <?php echo csrf_field(); ?>
                            
                            <?php if($user->google_id && !$user->password): ?>
                                <!-- OAuth-only user: Show confirmation checkbox -->
                                <div class="form-group">
                                    <label class="checkbox-wrapper">
                                        <input type="checkbox" name="confirmation" value="1" required class="checkbox-input">
                                        <span class="checkbox-text">I understand this action cannot be undone</span>
                                    </label>
                                    <?php $__errorArgs = ['confirmation'];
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

                                <!-- Text confirmation field -->
                                <div class="form-group">
                                    <label for="delete_confirmation_text" class="form-label">Type "Delete my Account" to confirm</label>
                                    <input type="text" id="delete_confirmation_text" name="confirmation_text" class="form-input" placeholder="Delete my Account" required>
                                    <?php $__errorArgs = ['confirmation_text'];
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
                            <?php else: ?>
                                <!-- Show password confirmation -->
                                <div class="form-group">
                                    <label for="delete_password" class="form-label">Confirm your password</label>
                                    <div class="password-input-wrapper">
                                        <input type="password" id="delete_password" name="password" class="form-input password-field" required>
                                        <button type="button" class="password-toggle" data-target="delete_password" aria-label="Show/hide password">
                                            <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                            <svg class="eye-off-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;">
                                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                                <line x1="1" y1="1" x2="23" y2="23"></line>
                                            </svg>
                                        </button>
                                    </div>
                                    <?php $__errorArgs = ['password'];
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
                            <?php endif; ?>

                            <div class="modal-actions">
                                <button type="button" class="btn btn-ghost" data-close-modal="deleteAccountModal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Delete My Account</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php $__env->startPush('scripts'); ?>
        <script src="<?php echo e(asset('js/Settings_HerbGuard.js')); ?>"></script>
    <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/settings.blade.php ENDPATH**/ ?>