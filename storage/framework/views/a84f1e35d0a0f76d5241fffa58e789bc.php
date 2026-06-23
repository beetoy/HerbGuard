<?php if($paginator->hasPages()): ?>
    <nav class="admin-pagination-nav" role="navigation" aria-label="Dataset pagination">
        <p class="admin-pagination-summary">
            Showing <strong><?php echo e($paginator->firstItem()); ?></strong>–<strong><?php echo e($paginator->lastItem()); ?></strong>
            of <strong><?php echo e($paginator->total()); ?></strong> plants
        </p>

        <div class="admin-pagination-controls">
            <?php if($paginator->onFirstPage()): ?>
                <span class="admin-page-link admin-page-disabled" aria-disabled="true">&larr; Previous</span>
            <?php else: ?>
                <a class="admin-page-link" href="<?php echo e($paginator->previousPageUrl()); ?>" rel="prev">&larr; Previous</a>
            <?php endif; ?>

            <div class="admin-page-numbers">
                <?php $__currentLoopData = $elements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $element): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if(is_string($element)): ?>
                        <span class="admin-page-ellipsis" aria-hidden="true"><?php echo e($element); ?></span>
                    <?php endif; ?>

                    <?php if(is_array($element)): ?>
                        <?php $__currentLoopData = $element; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if($page == $paginator->currentPage()): ?>
                                <span class="admin-page-link admin-page-active" aria-current="page"><?php echo e($page); ?></span>
                            <?php else: ?>
                                <a class="admin-page-link" href="<?php echo e($url); ?>" aria-label="Go to page <?php echo e($page); ?>"><?php echo e($page); ?></a>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <?php if($paginator->hasMorePages()): ?>
                <a class="admin-page-link" href="<?php echo e($paginator->nextPageUrl()); ?>" rel="next">Next &rarr;</a>
            <?php else: ?>
                <span class="admin-page-link admin-page-disabled" aria-disabled="true">Next &rarr;</span>
            <?php endif; ?>
        </div>
    </nav>
<?php endif; ?>
<?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/components/admin-pagination.blade.php ENDPATH**/ ?>