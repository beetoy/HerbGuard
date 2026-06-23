<?php $__env->startSection('title', 'Medicine History'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/Intake_History.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="dashboard-main">
        <div class="medicine-history-container">
            <header class="medicine-history-header">
                <div>
                    <p class="page-kicker">Track Herbal Medicine</p>
                    <h1>Medicine History</h1>
                    <p>Review active, upcoming, and completed herbal medicine intake records.</p>
                </div>
                <a href="<?php echo e(route('herbal-intake')); ?>" class="btn-fill">Add intake</a>
            </header>

            <section class="medicine-summary-grid">
                <a href="<?php echo e(route('herbal-intake-history')); ?>" class="medicine-summary-card<?php echo e($status === 'all' ? ' active' : ''); ?>">
                    <span>All records</span>
                    <strong><?php echo e(number_format($summary['all'])); ?></strong>
                </a>
                <a href="<?php echo e(route('herbal-intake-history', ['status' => 'active'])); ?>" class="medicine-summary-card<?php echo e($status === 'active' ? ' active' : ''); ?>">
                    <span>Active</span>
                    <strong><?php echo e(number_format($summary['active'])); ?></strong>
                </a>
                <a href="<?php echo e(route('herbal-intake-history', ['status' => 'upcoming'])); ?>" class="medicine-summary-card<?php echo e($status === 'upcoming' ? ' active' : ''); ?>">
                    <span>Upcoming</span>
                    <strong><?php echo e(number_format($summary['upcoming'])); ?></strong>
                </a>
                <a href="<?php echo e(route('herbal-intake-history', ['status' => 'completed'])); ?>" class="medicine-summary-card<?php echo e($status === 'completed' ? ' active' : ''); ?>">
                    <span>Completed</span>
                    <strong><?php echo e(number_format($summary['completed'])); ?></strong>
                </a>
            </section>

            <form method="GET" action="<?php echo e(route('herbal-intake-history')); ?>" class="medicine-history-filters">
                <input type="hidden" name="status" value="<?php echo e($status); ?>">
                <input type="search" name="search" value="<?php echo e($search); ?>" placeholder="Search herb, condition, or frequency">
                <button type="submit" class="btn-fill">Search</button>
                <?php if($search !== '' || $status !== 'all'): ?>
                    <a href="<?php echo e(route('herbal-intake-history')); ?>" class="btn-ghost">Clear</a>
                <?php endif; ?>
            </form>

            <section class="medicine-timeline">
                <?php $__empty_1 = true; $__currentLoopData = $intakes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $intake): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $endDate = $intake->end_date;
                        $today = now()->startOfDay();
                        $recordStatus = $intake->start_date->gt($today)
                            ? 'Upcoming'
                            : ($endDate->lt($today) ? 'Completed' : 'Active');
                    ?>
                    <article class="medicine-history-item">
                        <div class="medicine-history-date">
                            <span><?php echo e($intake->start_date->format('M')); ?></span>
                            <strong><?php echo e($intake->start_date->format('d')); ?></strong>
                        </div>
                        <div class="medicine-history-body">
                            <div class="medicine-history-top">
                                <div>
                                    <h2><?php echo e($intake->herb_name); ?></h2>
                                    <p><?php echo e($intake->medicinal_use); ?></p>
                                </div>
                                <span class="medicine-status medicine-status-<?php echo e(strtolower($recordStatus)); ?>"><?php echo e($recordStatus); ?></span>
                            </div>
                            <dl class="medicine-history-meta">
                                <div>
                                    <dt>Frequency</dt>
                                    <dd><?php echo e(ucwords(str_replace('_', ' ', $intake->frequency))); ?></dd>
                                </div>
                                <div>
                                    <dt>Duration</dt>
                                    <dd><?php echo e($intake->duration_days); ?> days</dd>
                                </div>
                                <div>
                                    <dt>Schedule</dt>
                                    <dd><?php echo e($intake->start_date->format('M d, Y')); ?> - <?php echo e($endDate->format('M d, Y')); ?></dd>
                                </div>
                            </dl>
                            <?php if($intake->preparation || $intake->direction || $intake->notes): ?>
                                <div class="medicine-history-notes">
                                    <?php if($intake->preparation): ?><p><strong>Preparation:</strong> <?php echo e($intake->preparation); ?></p><?php endif; ?>
                                    <?php if($intake->direction): ?><p><strong>Direction:</strong> <?php echo e($intake->direction); ?></p><?php endif; ?>
                                    <?php if($intake->notes): ?><p><strong>Notes:</strong> <?php echo e($intake->notes); ?></p><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="medicine-empty">
                        <h2>No medicine history found</h2>
                        <p>Add an intake record or clear your filters to see more history.</p>
                        <a href="<?php echo e(route('herbal-intake')); ?>" class="btn-fill">Add intake</a>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views/herbal-intake-history.blade.php ENDPATH**/ ?>