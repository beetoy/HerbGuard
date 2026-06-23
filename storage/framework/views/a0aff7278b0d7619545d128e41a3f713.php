<nav class="navbar">
    <div class="navbar-inner">
        <a href="<?php echo e(route('welcome')); ?>" class="nav-logo">
            <div class="nav-logo-mark">
                <img src="<?php echo e(asset('images/herb_logo.png')); ?>" alt="HerbGuard" style="width:18px; height:18px; border-radius:50%; object-fit:contain;">
            </div>
            <span class="nav-logo-name">HerbGuard</span>
        </a>

        <div class="nav-actions">
            <?php if(auth()->guard()->check()): ?>
                <a href="<?php echo e(route(auth()->user()->homeRoute())); ?>" class="btn-fill">Open app</a>
            <?php else: ?>
                <a href="<?php echo e(route('login')); ?>" class="btn-ghost">Sign in</a>
                <a href="<?php echo e(route('register')); ?>" class="btn-fill">Get started</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/components/navbar.blade.php ENDPATH**/ ?>