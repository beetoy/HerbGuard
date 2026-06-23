<?php $__env->startSection('title', 'Sign Up'); ?>

<?php $__env->startSection('auth-tabs'); ?>
    <a href="<?php echo e(route('login')); ?>" class="auth-tab">Sign in</a>
    <a href="<?php echo e(route('register')); ?>" class="auth-tab active">Sign up</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('auth-content'); ?>
    <h1 class="auth-title">Create an account</h1>
    <p class="auth-sub">Get started!</p>

    <?php if($errors->any()): ?>
        <div class="alert alert-danger">
            Please fix the errors below to continue.
        </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo e(route('register')); ?>" id="signup-form" novalidate>
        <?php echo csrf_field(); ?>

        
        <div class="field <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> field-has-error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
            <label for="name">Username</label>
            <input
                type="text"
                id="name"
                name="name"
                value="<?php echo e(old('name')); ?>"
                placeholder="Your username"
                autocomplete="name"
                autofocus
                oninput="validateName()"
                onblur="validateName(true)"
            >
            <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <span class="field-error show"><?php echo e($message); ?></span>
            <?php else: ?>
                <span class="field-error" id="name-err"></span>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        
        <div class="field <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> field-has-error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
            <label for="email">Email address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?php echo e(old('email')); ?>"
                placeholder="you@example.com"
                autocomplete="email"
                oninput="validateEmail()"
                onblur="validateEmail(true)"
            >
            <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <span class="field-error show"><?php echo e($message); ?></span>
            <?php else: ?>
                <span class="field-error" id="email-err"></span>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        
        <div class="field <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> field-has-error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
            <label for="password">Password</label>
            <div class="field-wrap">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Your password"
                    autocomplete="new-password"
                    style="padding-right:42px"
                    oninput="validatePassword()"
                    onblur="validatePassword(true)"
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
            <label for="password_confirmation">Confirm password</label>
            <div class="field-wrap">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Repeat your password"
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

        <button type="submit" class="btn-primary" id="signup-btn">
            <span class="btn-text">Create account</span>
            <span class="spinner"></span>
        </button>
    </form>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/auth/register.blade.php ENDPATH**/ ?>