<?php $__env->startSection('title', 'Dataset Admin'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/Admin.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('components.admin-toasts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="admin-main">
        <div class="admin-container">
            <header class="admin-header">
                <div>
                    <p class="admin-kicker">Admin</p>
                    <h1>Herbal Plants Dataset</h1>
                    <p>Manage the plant records and medicinal-use details used across HerbGuard.</p>
                </div>
                <div class="admin-header-actions">
                    <a href="<?php echo e(route('admin.plants.create')); ?>" class="admin-button admin-button-primary">Add plant</a>
                    <form method="GET" action="<?php echo e(route('admin.plants.export')); ?>" class="admin-export-form">
                        <select name="format" aria-label="Export format">
                            <option value="xlsx">Excel (.xlsx)</option>
                            <option value="csv">CSV (.csv)</option>
                            <option value="json">JSON (.json)</option>
                        </select>
                        <button type="submit" class="admin-button">Export</button>
                    </form>
                </div>
            </header>

            <section class="admin-panel admin-import-panel">
                <div>
                    <h2>Import plant data</h2>
                    <p>Upload CSV or Excel (.xlsx). Existing plants are updated by scientific name; new plants are added.</p>
                </div>
                <form method="POST" action="<?php echo e(route('admin.plants.import')); ?>" enctype="multipart/form-data" class="admin-import-form">
                    <?php echo csrf_field(); ?>
                    <input type="file" name="dataset_file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                    <button type="submit" class="admin-button">Import</button>
                </form>
                <?php $__errorArgs = ['dataset_file'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <span class="admin-field-error"><?php echo e($message); ?></span>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <p class="admin-import-help">Required column: <code>scientific_name</code>. Repeat a plant on multiple rows to add multiple medicinal uses.</p>
            </section>

            <form method="GET" action="<?php echo e(route('admin.plants.index')); ?>" class="admin-toolbar admin-filter-toolbar">
                <div class="admin-filter-search">
                    <input type="search" name="search" value="<?php echo e($search); ?>" placeholder="Search plant, scientific name, family, or local name">
                    <button type="submit" class="admin-button">Apply</button>
                </div>

                <div class="admin-filter-grid">
                    <label>
                        Family
                        <select name="family">
                            <option value="">All families</option>
                            <?php $__currentLoopData = $filterOptions['families']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $family): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($family); ?>" <?php if($filters['family'] === $family): echo 'selected'; endif; ?>><?php echo e($family); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>
                    <label>
                        Habit
                        <select name="habit">
                            <option value="">All habits</option>
                            <?php $__currentLoopData = $filterOptions['habits']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $habit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($habit); ?>" <?php if($filters['habit'] === $habit): echo 'selected'; endif; ?>><?php echo e($habit); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>
                    <label>
                        Region
                        <select name="region">
                            <option value="">All regions</option>
                            <?php $__currentLoopData = $filterOptions['regions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $region): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($region); ?>" <?php if($filters['region'] === $region): echo 'selected'; endif; ?>><?php echo e($region); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>
                    <label>
                        Province
                        <select name="province">
                            <option value="">All provinces</option>
                            <?php $__currentLoopData = $filterOptions['provinces']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $province): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($province); ?>" <?php if($filters['province'] === $province): echo 'selected'; endif; ?>><?php echo e($province); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>
                    <label class="admin-filter-wide">
                        Medicinal use
                        <select name="use">
                            <option value="">All medicinal uses</option>
                            <?php $__currentLoopData = $filterOptions['uses']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $use): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($use); ?>" <?php if($filters['use'] === $use): echo 'selected'; endif; ?>><?php echo e($use); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>
                </div>

                <?php if($search !== '' || collect($filters)->filter()->isNotEmpty()): ?>
                    <a href="<?php echo e(route('admin.plants.index')); ?>" class="admin-button admin-button-muted">Clear filters</a>
                <?php endif; ?>
            </form>

            <section class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Plant</th>
                            <th>Scientific name</th>
                            <th>Family</th>
                            <th>Uses</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $plants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plant): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td data-label="Plant">
                                    <strong><?php echo e($plant->common_name ?: 'Unnamed plant'); ?></strong>
                                    <span><?php echo e($plant->local_name ?: 'No local name'); ?></span>
                                </td>
                                <td data-label="Scientific name"><?php echo e($plant->scientific_name); ?></td>
                                <td data-label="Family"><?php echo e($plant->family ?: 'N/A'); ?></td>
                                <td data-label="Uses"><?php echo e($plant->uses_count); ?></td>
                                <td class="admin-actions" data-label="Actions">
                                    <div class="admin-action-buttons">
                                        <a href="<?php echo e(route('admin.plants.edit', $plant)); ?>" class="admin-button admin-button-small">Edit</a>
                                        <form method="POST" action="<?php echo e(route('admin.plants.destroy', $plant)); ?>" onsubmit="return confirm('Delete this plant and all its medicinal uses?')">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('DELETE'); ?>
                                            <button type="submit" class="admin-button admin-button-small admin-button-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="5" class="admin-empty">No plants found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>

            <div class="admin-pagination">
                <?php echo e($plants->onEachSide(1)->links('components.admin-pagination')); ?>

            </div>
        </div>
    </main>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/admin/plants/index.blade.php ENDPATH**/ ?>