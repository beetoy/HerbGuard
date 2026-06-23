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
    <link rel="stylesheet" href="<?php echo e(asset('css/Welcome.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/Components.css')); ?>">

    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body>
    <?php echo $__env->yieldContent('content'); ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const dashboardMain = document.querySelector('.dashboard-main');
            const body = document.body;
        });
    </script>

    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/layouts/welcome.blade.php ENDPATH**/ ?>