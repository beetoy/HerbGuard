

<?php $__env->startSection('title', 'MFA Verification'); ?>

<?php $__env->startSection('auth-content'); ?>
    <a href="<?php echo e(route('login')); ?>" class="back-btn">
        <svg viewBox="0 0 14 14" fill="none"><path d="M9 2L4 7l5 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Cancel
    </a>

    <h1 class="auth-title">Multi-Factor Authentication</h1>
    <p class="auth-sub">Enter the OTP sent to your email to complete login.</p>

    <?php if($errors->any()): ?>
        <div class="alert alert-danger">
            <ul>
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($error); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <form id="mfa-login-verify-form" action="<?php echo e(route('login.mfa.verify')); ?>" method="POST" class="form" novalidate>
        <?php echo csrf_field(); ?>
        <div class="field <?php $__errorArgs = ['otp'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> field-has-error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
            <label for="otp">One-Time Password (OTP)</label>
            <input type="text" id="otp" name="otp" maxlength="6" autocomplete="one-time-code" autofocus required>
            <?php $__errorArgs = ['otp'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <span class="field-error show"><?php echo e($message); ?></span>
            <?php else: ?>
                <span class="field-error" id="otp-err"></span>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
            <div class="form-actions" style="display: flex; justify-content: space-between; align-items: center; margin-top: 1em;">
                <button type="submit" class="btn-primary">Verify</button>
                <button type="button" id="resend-otp" class="resend-otp-btn">Resend OTP</button>
            </div>
        <div id="mfa-login-message" class="mfa-login-message"></div>
    </form>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const resendBtn = document.getElementById('resend-otp');
            const mfaMessage = document.getElementById('mfa-login-message');
            resendBtn.addEventListener('click', function() {
                fetch("<?php echo e(route('login.mfa.sendOtp')); ?>", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('[name=_token]').value,
                        'Accept': 'application/json',
                    },
                })
                .then(res => res.json())
                .then(data => {
                    mfaMessage.textContent = data.message;
                })
                .catch(() => {
                    mfaMessage.textContent = 'Failed to send OTP.';
                });
            });
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views\auth\mfa_verify.blade.php ENDPATH**/ ?>