

<?php $__env->startSection('title', 'Reset Password'); ?>

<?php $__env->startSection('auth-content'); ?>
    <a href="<?php echo e(route('login')); ?>" class="back-btn">
        <svg viewBox="0 0 14 14" fill="none"><path d="M9 2L4 7l5 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Cancel
    </a>

    <h1 class="auth-title">Reset Password</h1>

    
    <div class="alert alert-info" style="margin-bottom:1.5rem">
        <svg width="13" height="13" viewBox="0 0 13 13" fill="none"><circle cx="6.5" cy="6.5" r="6" stroke="currentColor" stroke-width="1.2"/><path d="M6.5 4v3M6.5 9h.01" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/></svg>
        Remember your new password.
    </div>

    <?php if($errors->any()): ?>
        <div class="alert alert-danger">
            <?php echo e($errors->first()); ?>

        </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo e(route('password.update')); ?>" id="reset-form" novalidate>
        <?php echo csrf_field(); ?>

        <input type="hidden" name="token" value="<?php echo e($token); ?>">
        <input type="hidden" name="email" value="<?php echo e($email); ?>">

        
        <div class="field <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> field-has-error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
            <label for="password">New Password</label>
            <div class="field-wrap">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="New password"
                    autocomplete="new-password"
                    style="padding-right:42px"
                    oninput="validatePassword()"
                    onblur="validatePassword(true)"
                    autofocus
                >
                <button type="button" class="toggle-pw" onclick="togglePw('password', this)" aria-label="Toggle password visibility">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.2"/><circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.2"/></svg>
                </button>
            </div>

            
            <div class="strength-bar" id="strength-bar">
                <div class="strength-fill" id="strength-fill"></div>
            </div>
            <div class="strength-label" id="strength-label"></div>

            
            <div class="pw-checks" id="pw-checks">
                <div class="check-item" id="chk-len"><span class="check-dot"></span>8+ characters</div>
                <div class="check-item" id="chk-upper"><span class="check-dot"></span>Uppercase letter</div>
                <div class="check-item" id="chk-lower"><span class="check-dot"></span>Lowercase letter</div>
                <div class="check-item" id="chk-num"><span class="check-dot"></span>Number</div>
                <div class="check-item" id="chk-sym"><span class="check-dot"></span>Symbol</div>
                <div class="check-item" id="chk-common"><span class="check-dot"></span>Not common</div>
            </div>

            <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <span class="field-error show"><?php echo e($message); ?></span>
            <?php else: ?>
                <span class="field-error" id="pw-err"></span>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        
        <div class="field">
            <label for="password_confirmation">Confirm Password</label>
            <div class="field-wrap">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Repeat your new password"
                    autocomplete="new-password"
                    style="padding-right:42px"
                    oninput="validateConfirm()"
                    onblur="validateConfirm(true)"
                >
                <button type="button" class="toggle-pw" onclick="togglePw('password_confirmation', this)" aria-label="Toggle password visibility">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.2"/><circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.2"/></svg>
                </button>
            </div>
            <span class="field-error" id="confirm-err"></span>
        </div>

        <button type="submit" class="btn-primary" id="reset-btn">
            <span class="btn-text">Reset password</span>
            <span class="spinner"></span>
        </button>
    </form>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views/auth/reset.blade.php ENDPATH**/ ?>