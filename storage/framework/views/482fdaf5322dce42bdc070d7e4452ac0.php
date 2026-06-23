<?php $__env->startSection('title', 'Forgot Password'); ?>

<?php $__env->startSection('auth-content'); ?>
    <a href="<?php echo e(route('login')); ?>" class="back-btn">
        <svg viewBox="0 0 14 14" fill="none"><path d="M9 2L4 7l5 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Sign in
    </a>

    <h1 class="auth-title">Forgot password</h1>

    
    <?php if(session('status')): ?>
        <div class="alert alert-success">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M2 7l4 4 6-6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?php echo e(session('status')); ?>

        </div>
    <?php endif; ?>

    <?php if(!session('status')): ?>
        <div class="alert alert-info">
            <svg width="13" height="13" viewBox="0 0 13 13" fill="none"><circle cx="6.5" cy="6.5" r="6" stroke="currentColor" stroke-width="1.2"/><path d="M6.5 4v3M6.5 9h.01" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/></svg>
            Enter your email address and we'll send you a link to reset your password, if an account exists with that email.
        </div>

        <form method="POST" action="<?php echo e(route('password.email')); ?>" id="forgot-form" novalidate>
            <?php echo csrf_field(); ?>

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
                    autofocus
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

            <button type="submit" class="btn-primary" id="forgot-btn">
                <span class="btn-text">Send reset link</span>
                <span class="spinner"></span>
            </button>
        </form>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views\auth\forgot.blade.php ENDPATH**/ ?>