

<?php $__env->startSection('title', 'Choose a username'); ?>

<?php $__env->startSection('auth-content'); ?>
    <h1 class="auth-title">Choose your username</h1>
    <p class="auth-sub">Username is invalid or unavailable. Please enter a different one to finish signing in with Google.</p>

    <?php if($errors->any()): ?>
        <div class="alert alert-danger">Please fix the error below to continue.</div>
    <?php endif; ?>

    <form method="POST" action="<?php echo e(url('/auth/google/rename')); ?>" novalidate>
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
                value="<?php echo e(old('name', $suggestedName)); ?>"
                placeholder="Choose a username"
                autocomplete="name"
                autofocus
                required
            >
            <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <span class="field-error show"><?php echo e($message); ?></span>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <button type="submit" class="btn-primary">Continue</button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views\auth\google-rename.blade.php ENDPATH**/ ?>