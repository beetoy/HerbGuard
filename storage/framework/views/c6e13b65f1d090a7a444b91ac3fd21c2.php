<div class="admin-toast-container" id="admin-toast-container" aria-live="polite" aria-atomic="true">
    <?php if(session('status')): ?>
        <div class="admin-toast admin-toast-success" data-admin-toast>
            <span><?php echo e(session('status')); ?></span>
            <button type="button" aria-label="Dismiss notification">&times;</button>
        </div>
    <?php endif; ?>

    <?php if($errors->any()): ?>
        <div class="admin-toast admin-toast-error" data-admin-toast>
            <span>Please review the highlighted fields.</span>
            <button type="button" aria-label="Dismiss notification">&times;</button>
        </div>
    <?php endif; ?>
</div>

<?php if (! $__env->hasRenderedOnce('20b30421-92dc-4930-b73f-aa07fb4b9d4c')): $__env->markAsRenderedOnce('20b30421-92dc-4930-b73f-aa07fb4b9d4c'); ?>
    <?php $__env->startPush('scripts'); ?>
        <script>
            (function () {
                const icons = { success: '✓', error: '!', warning: '!', info: 'i' };

                window.adminToast = function (message, type = 'success', duration = 4000) {
                    const container = document.getElementById('admin-toast-container');
                    if (!container) return;

                    const toast = document.createElement('div');
                    toast.className = `admin-toast admin-toast-${type}`;
                    toast.innerHTML = `<strong aria-hidden="true">${icons[type] || icons.info}</strong><span></span><button type="button" aria-label="Dismiss notification">&times;</button>`;
                    toast.querySelector('span').textContent = message;
                    container.prepend(toast);
                    requestAnimationFrame(() => toast.classList.add('admin-toast-visible'));

                    const dismiss = () => {
                        toast.classList.remove('admin-toast-visible');
                        setTimeout(() => toast.remove(), 220);
                    };
                    toast.querySelector('button').addEventListener('click', dismiss);
                    if (duration > 0) setTimeout(dismiss, duration);
                };

                document.addEventListener('DOMContentLoaded', function () {
                    document.querySelectorAll('[data-admin-toast]').forEach(toast => {
                        requestAnimationFrame(() => toast.classList.add('admin-toast-visible'));
                        const dismiss = () => {
                            toast.classList.remove('admin-toast-visible');
                            setTimeout(() => toast.remove(), 220);
                        };
                        toast.querySelector('button').addEventListener('click', dismiss);
                        setTimeout(dismiss, 5000);
                    });
                });
            })();
        </script>
    <?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/components/admin-toasts.blade.php ENDPATH**/ ?>