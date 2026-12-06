<?php ($isAdmin = auth()->user()->isAdmin()); ?>

<nav class="sidebar" id="sidebar">
    <div class="sidebar-inner">
        <div class="sidebar-top">
            <div class="sidebar-header">
                <a class="bar-logo" href="<?php echo e($isAdmin ? route('admin.plants.index') : route('dashboard')); ?>">
                    <div class="bar-logo-mark">
                        <img src="<?php echo e(asset('images/herb_logo.png')); ?>" alt="HerbGuard" style="width:18px; height:18px; border-radius:50%; object-fit:contain;">
                    </div>
                    <span class="nav-logo-name">HerbGuard</span>
                </a>
            </div>
        </div>

        <div class="sidebar-links">
            <?php if($isAdmin): ?>
                <a href="<?php echo e(route('admin.plants.index')); ?>" class="sidebar-link<?php echo e(request()->routeIs('admin.*') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16v16H4z"></path>
                        <path d="M8 8h8"></path>
                        <path d="M8 12h8"></path>
                        <path d="M8 16h5"></path>
                    </svg>
                    <span class="nav-label">Dataset</span>
                </a>
            <?php else: ?>
                <a href="<?php echo e(route('dashboard')); ?>" class="sidebar-link<?php echo e(request()->routeIs('dashboard') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 10h7V3H3v7z"></path>
                        <path d="M14 3h7v7h-7V3z"></path>
                        <path d="M3 14h7v7H3v-7z"></path>
                        <path d="M14 14h7v7h-7v-7z"></path>
                    </svg>
                    <span class="nav-label">Dashboard</span>
                </a>
                <a href="<?php echo e(route('plants.index')); ?>" class="sidebar-link<?php echo e(request()->routeIs('plants.index') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2c-4.97 0-9 4.03-9 9 0 5.25 5 11 9 11s9-5.75 9-11c0-4.97-4.03-9-9-9z"></path>
                        <path d="M12 11a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"></path>
                    </svg>
                    <span class="nav-label">Herbal Plants</span>
                </a>
                <a href="<?php echo e(route('herb-suggestion')); ?>" class="sidebar-link<?php echo e(request()->routeIs('herb-suggestion') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2c-4.97 0-9 4.03-9 9 0 5.25 5 11 9 11s9-5.75 9-11c0-4.97-4.03-9-9-9z"></path>
                        <path d="M16 11c0 2.21-1.79 4-4 4s-4-1.79-4-4 1.79-4 4-4 4 1.79 4 4z"></path>
                    </svg>
                    <span class="nav-label">Herb Suggestion</span>
                </a>
                <a href="<?php echo e(route('herbal-scanner')); ?>" class="sidebar-link<?php echo e(request()->routeIs('herbal-scanner') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 7h20"></path>
                        <path d="M4 7v13h16V7"></path>
                        <path d="M8 11l4-4 4 4"></path>
                    </svg>
                    <span class="nav-label">Herbal Scanner</span>
                </a>
                <a href="<?php echo e(route('herbal-intake')); ?>" class="sidebar-link<?php echo e(request()->routeIs('herbal-intake') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9v11h18V9"></path>
                        <path d="M7 9V5h10v4"></path>
                        <path d="M16 19l-4-4-4 4"></path>
                    </svg>
                    <span class="nav-label">Track Herbal Intake</span>
                </a>
                <a href="<?php echo e(route('herbal-intake-history')); ?>" class="sidebar-link<?php echo e(request()->routeIs('herbal-intake-history') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 4h18"></path>
                        <path d="M5 8h14"></path>
                        <path d="M7 12h10"></path>
                        <path d="M9 16h6"></path>
                        <path d="M12 20v-4"></path>
                    </svg>
                    <span class="nav-label">Medicine History</span>
                </a>
                <a href="<?php echo e(route('herbal-scan-history')); ?>" class="sidebar-link<?php echo e(request()->routeIs('herbal-scan-history') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M12 6v6l4 2"></path>
                    </svg>
                    <span class="nav-label">Herbal Scan History</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="sidebar-bottom">
            <?php if(request()->routeIs('profile.*')): ?>
                <a href="<?php echo e(route('profile.show')); ?>" class="sidebar-link<?php echo e(request()->routeIs('profile.show') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span class="nav-label">My Profile</span>
                </a>
                <a href="<?php echo e(route('profile.settings')); ?>" class="sidebar-link<?php echo e(request()->routeIs('profile.settings') ? ' active' : ''); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 8 4.6 1.65 1.65 0 0 0 9.51 3H9a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1 1.51H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                    </svg>
                    <span class="nav-label">Account Settings</span>
                </a>
            <?php endif; ?>
            <?php if (! (request()->routeIs('profile.*'))): ?>
                <a href="<?php echo e(route('profile.show')); ?>" class="profile-preview">
                    <div class="profile-avatar">
                        <?php if(auth()->user()->profile_photo): ?>
                            <img src="<?php echo e(auth()->user()->profile_photo_url); ?>" alt="Profile" class="avatar-image">
                        <?php else: ?>
                            <div class="avatar-placeholder"><?php echo e(substr(auth()->user()->name, 0, 1)); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="profile-info">
                        <div class="profile-name"><?php echo e(auth()->user()->name); ?></div>
                        <div class="profile-email"><?php echo e(auth()->user()->email); ?></div>
                    </div>
                    <svg class="profile-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>
            <?php endif; ?>
            <form method="POST" action="<?php echo e(route('logout')); ?>" class="logout-form" id="logout-form">
                <?php echo csrf_field(); ?>
                <button type="button" class="btn-logout" id="logout-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span class="logout-label">Logout</span>
                </button>
            </form>
        </div>
    </div>
</nav>

<script>
    (function () {
        const sidebar = document.getElementById('sidebar');
        const body = document.body;
        const sidebarStateKey = 'herbguard-sidebar-collapsed';

        if (!sidebar || !body) return;

        try {
            const isCollapsed = localStorage.getItem(sidebarStateKey) === 'true';
            sidebar.classList.toggle('sidebar-collapsed', isCollapsed);
            body.classList.toggle('sidebar-collapsed', isCollapsed);
            body.classList.toggle('sidebar-expanded', !isCollapsed);
        } catch (error) {
            // Ignore storage access errors and keep the default layout.
        }
    })();
</script>

<!-- Logout Confirmation Modal -->
<div id="logout-modal" class="modal">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Confirm Logout</h2>
            <button type="button" class="modal-close" id="modal-close-btn" aria-label="Close">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="modal-body">
            <p class="modal-text">Are you sure you want to logout? You'll need to log in again to access your account.</p>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" id="modal-cancel-btn">Cancel</button>
            <button type="button" class="btn btn-danger" id="modal-confirm-logout-btn">Logout</button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const logoutBtn = document.getElementById('logout-btn');
        const logoutForm = document.getElementById('logout-form');
        const logoutModal = document.getElementById('logout-modal');
        const cancelLogoutBtn = document.getElementById('modal-cancel-btn');
        const confirmLogoutBtn = document.getElementById('modal-confirm-logout-btn');
        const modalCloseBtn = document.getElementById('modal-close-btn');

        // Open modal on logout button click
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            logoutModal.classList.add('modal-active');
        });

        // Close modal on cancel
        cancelLogoutBtn.addEventListener('click', function() {
            logoutModal.classList.remove('modal-active');
        });

        // Close modal on close button
        modalCloseBtn.addEventListener('click', function() {
            logoutModal.classList.remove('modal-active');
        });

        // Close modal when clicking outside
        logoutModal.addEventListener('click', function(e) {
            if (e.target === this) {
                logoutModal.classList.remove('modal-active');
            }
        });

        // Submit form on confirm
        confirmLogoutBtn.addEventListener('click', function() {
            logoutForm.submit();
        });

        // Navigation bar follow active item (on mobile scrollable bottom bar)
        function scrollActiveNavLinkIntoView() {
            const activeLink = document.querySelector('.sidebar-link.active');
            if (activeLink && window.innerWidth <= 900) {
                activeLink.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }
        }
        
        // Run on load with a tiny delay to ensure layouts are stable
        setTimeout(scrollActiveNavLinkIntoView, 150);

        // Run on window resize dynamically
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(scrollActiveNavLinkIntoView, 150);
        });
    });
</script>
<?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views/components/sidebar.blade.php ENDPATH**/ ?>