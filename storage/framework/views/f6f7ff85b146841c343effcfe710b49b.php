

<?php $__env->startSection('title', 'Dashboard'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/Dashboard.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="dashboard-main">
        <div class="dashboard-container">
            <header class="dashboard-header">
                <h1 class="dashboard-welcome">Hello, <?php echo e(auth()->user()->name); ?></h1>
                <p class="dashboard-subtitle">Here’s a summary of your herbal library, scan activity, and quick actions.</p>
                <?php if(!empty($unreadNotificationsCount) && $unreadNotificationsCount > 0): ?>
                    <div class="dashboard-notification-summary">
                        <span class="notification-summary-label"><?php echo e($unreadNotificationsCount); ?> new</span>
                        <p>You have unread in-app notifications waiting.</p>
                    </div>
                <?php endif; ?>
            </header>

            <section class="stats-grid">
                <div class="stat-card">
                    <p>Total scans recorded</p>
                    <strong class="stat-value"><?php echo e(number_format($totalScans)); ?></strong>
                </div>
                <div class="stat-card">
                    <p>Identified plants</p>
                    <strong class="stat-value"><?php echo e(number_format($foundScans)); ?></strong>
                </div>
                <div class="stat-card">
                    <p>Scans needing review</p>
                    <strong class="stat-value"><?php echo e(number_format($totalScans - $foundScans)); ?></strong>
                </div>
                <div class="stat-card">
                    <p>Active intakes</p>
                    <strong class="stat-value"><?php echo e(number_format($activeIntakes)); ?></strong>
                </div>
            </section>

            <section class="dashboard-grid">
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div>
                            <h2>Recent scans</h2>
                            <p>Latest identification activity from your account.</p>
                        </div>
                        <a href="<?php echo e(route('herbal-scan-history')); ?>" class="btn-ghost">View all</a>
                    </div>
                    <div class="dashboard-card-body">
                        <?php if($recentScans->isEmpty()): ?>
                            <div class="empty-state-panel">
                                <h3>No scans yet</h3>
                                <p>Start scanning herbs today, and your recent activity will appear here.</p>
                                <a href="<?php echo e(route('herbal-scanner')); ?>" class="btn-fill">Open scanner</a>
                            </div>
                        <?php else: ?>
                            <div class="recent-scans-list">
                                <?php $__currentLoopData = $recentScans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $scan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="scan-item">
                                        <div class="scan-thumbnail">
                                            <?php if($scan->image_url): ?>
                                                <img src="<?php echo e($scan->image_url); ?>" alt="Scan image">
                                            <?php else: ?>
                                                <span class="scan-pill">No image</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="scan-meta">
                                            <p class="scan-title"><?php echo e($scan->scanned_name ?: 'Unknown plant'); ?></p>
                                            <p class="scan-description"><?php echo e($scan->plant?->common_name ?? 'Unknown in database'); ?> · <?php echo e($scan->scientific_name ?? 'No scientific name'); ?></p>
                                            <div class="scan-stats">
                                                <span class="scan-pill"><?php echo e($scan->found_in_database ? 'Found' : 'Not found'); ?></span>
                                                <span><?php echo e($scan->created_at->format('M d, Y')); ?></span>
                                                <span><?php echo e($scan->confidence <= 1 ? round($scan->confidence * 100) . '%' : round($scan->confidence) . '%'); ?> confidence</span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div>
                            <h2>Recent intake</h2>
                            <p>Your herbal medicine tracking records.</p>
                        </div>
                        <a href="<?php echo e(route('herbal-intake-history')); ?>" class="btn-ghost">View history</a>
                    </div>
                    <div class="dashboard-card-body">
                        <?php if($recentIntakes->isEmpty()): ?>
                            <div class="empty-state-panel">
                                <h3>No intake records yet</h3>
                                <p>Start tracking your herbal medicine intake, and your records will appear here.</p>
                                <a href="<?php echo e(route('herbal-intake')); ?>" class="btn-fill">Start tracking</a>
                            </div>
                        <?php else: ?>
                            <div class="recent-intakes-list">
                                <?php $__currentLoopData = $recentIntakes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $intake): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="intake-item">
                                        <div class="intake-meta">
                                            <p class="intake-title"><?php echo e($intake->herb_name); ?></p>
                                            <p class="intake-description"><?php echo e($intake->medicinal_use); ?></p>
                                            <div class="intake-stats">
                                                <span class="intake-pill"><?php echo e(ucfirst(str_replace('_', ' ', $intake->frequency))); ?></span>
                                                <span><?php echo e($intake->start_date->format('M d, Y')); ?> - <?php echo e($intake->getEndDateAttribute()->format('M d, Y')); ?></span>
                                                <?php if($intake->getIsActiveAttribute()): ?>
                                                    <span class="intake-active">Active</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div>
                            <h2>Recent notifications</h2>
                            <p>Your latest in-app alerts for herbal intake activity.</p>
                        </div>
                    </div>
                    <div class="dashboard-card-body">
                        <?php if($notifications->isEmpty()): ?>
                            <div class="empty-state-panel">
                                <h3>No notifications yet</h3>
                                <p>Notifications will appear here when your intake schedule sends reminders or when your intake is ending.</p>
                            </div>
                        <?php else: ?>
                            <div class="notification-list">
                                <?php $__currentLoopData = $notifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="notification-item <?php echo e($notification->read_at ? 'notification-read' : 'notification-unread'); ?>">
                                        <div class="notification-top">
                                            <p class="notification-item-title"><?php echo e($notification->title); ?></p>
                                            <?php if(!$notification->read_at): ?>
                                                <span class="notification-unread-pill">New</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="notification-item-message"><?php echo e($notification->message); ?></p>
                                        <div class="notification-item-meta">
                                            <span><?php echo e($notification->created_at->diffForHumans()); ?></span>
                                            <span class="notification-type"><?php echo e(str_replace('_', ' ', ucfirst($notification->type))); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div>
                            <h2>Quick actions</h2>
                            <p>Jump straight to the tools you use most.</p>
                        </div>
                    </div>
                    <div class="dashboard-card-body quick-actions">
                        <div class="quick-action">
                            <h3>Scan a new herb</h3>
                            <p>Use the herbal scanner to identify plants from photos and save the result to your history.</p>
                            <div class="quick-action-links">
                                <a href="<?php echo e(route('herbal-scanner')); ?>" class="btn-fill">Start scanning</a>
                            </div>
                        </div>
                        <div class="quick-action">
                            <h3>Browse herb library</h3>
                            <p>Explore the database for preparation tips, medicinal uses, and botanical details.</p>
                            <div class="quick-action-links">
                                <a href="<?php echo e(route('plants.index')); ?>" class="btn-ghost">Browse plants</a>
                            </div>
                        </div>
                        <div class="quick-action">
                            <h3>Track intake</h3>
                            <p>Record your herbal usage and organize your treatment schedule.</p>
                            <div class="quick-action-links">
                                <a href="<?php echo e(route('herbal-intake')); ?>" class="btn-ghost">Open tracker</a>
                                <a href="<?php echo e(route('herbal-intake-history')); ?>" class="btn-ghost">View history</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/dashboard.blade.php ENDPATH**/ ?>