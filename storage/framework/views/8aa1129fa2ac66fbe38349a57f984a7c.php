<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'HerbGuard'); ?> | AI-Powered Herbal Plant Identification</title>
    <meta name="theme-color" content="#7BBD5E">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="HerbGuard">
    <meta name="description" content="AI-Powered Herbal Plant Identification & Health Guide">

    <link rel="manifest" href="<?php echo e(asset('manifest.json')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('css/HerbGuard.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/Components.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/Auth_HerbGuard.css')); ?>">

    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body class="<?php echo e((isset($user) ? ($user->theme ?? 'dark') : (auth()->check() ? (auth()->user()->theme ?? 'dark') : 'dark'))); ?>">
    <?php echo $__env->yieldContent('content'); ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Logout Modal Handling
            const logoutBtn = document.getElementById('logout-btn');
            const logoutForm = document.getElementById('logout-form');
            const logoutModal = document.getElementById('logout-modal');
            const modalCancelBtn = document.getElementById('modal-cancel-btn');
            const modalCloseBtn = document.getElementById('modal-close-btn');
            const modalConfirmLogoutBtn = document.getElementById('modal-confirm-logout-btn');

            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(event) {
                    event.preventDefault();
                    logoutModal.style.display = 'flex';
                });
            }

            if (modalCancelBtn) {
                modalCancelBtn.addEventListener('click', function() {
                    logoutModal.style.display = 'none';
                });
            }

            if (modalCloseBtn) {
                modalCloseBtn.addEventListener('click', function() {
                    logoutModal.style.display = 'none';
                });
            }

            if (modalConfirmLogoutBtn) {
                modalConfirmLogoutBtn.addEventListener('click', function() {
                    logoutForm.submit();
                });
            }

            if (logoutModal) {
                logoutModal.addEventListener('click', function(event) {
                    if (event.target === logoutModal) {
                        logoutModal.style.display = 'none';
                    }
                });
            }
        });
    </script>
    <?php echo $__env->yieldPushContent('scripts'); ?>
    <script src="<?php echo e(asset('js/Auth_HerbGuard.js')); ?>"></script>
</body>
</html>
<?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/layouts/herbguard.blade.php ENDPATH**/ ?>