

<?php $__env->startSection('title', 'Herbal Scan History'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/Herbal_Scan_History.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="dashboard-main">

        <div class="scan-history-container">
            <!-- Header -->
            <div class="history-header">
                <h1>Scan History</h1>
                <p class="history-subtitle">View all your previous herb scans</p>
            </div>

            <!-- Filters and Search -->
            <div class="history-filters">
                <div class="filter-card">
                    <div class="filter-controls">
                        <div class="search-group">
                            <input 
                                type="text" 
                                id="scan-search" 
                                class="search-input" 
                                placeholder="Search by plant name, scientific name, or medicinal use..."
                            >
                        </div>
                        <div class="filter-group">
                            <select id="scan-filter" class="filter-select">
                                <option value="all">All Scans</option>
                                <option value="found">Found in Database</option>
                                <option value="not-found">Not in Database</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Loading State -->
            <div id="scan-history-loading" class="loading-container" style="display: none;">
                <div class="spinner"></div>
                <p>Loading scan history...</p>
            </div>

            <!-- Scans Grid -->
            <div id="scan-history-container" class="scans-grid">
                <div class="empty-state">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <polyline points="1 20 1 14 7 14"></polyline>
                        <path d="M3.51 9a9 9 0 0 1 14.85-3.36M20.49 15a9 9 0 0 1-14.85 3.36"></path>
                    </svg>
                    <h3>No Scans Yet</h3>
                    <p>Start by scanning an herb to build your history</p>
                    <a href="<?php echo e(route('herbal-scanner')); ?>" class="btn-link">Go to Scanner</a>
                </div>
            </div>

            <!-- Pagination -->
            <div class="pagination-container" style="display: none;">
                <div class="pagination-info">
                    <p id="page-info">Page 1 of 1</p>
                </div>
                <div class="pagination-controls">
                    <button id="prev-page-btn" class="btn-pagination">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 18 9 12 15 6"></polyline>
                        </svg>
                        Previous
                    </button>
                    <button id="next-page-btn" class="btn-pagination">
                        Next
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Scan Details Modal -->
            <div id="scan-details-modal" class="modal">
                <div class="modal-overlay"></div>
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 id="modal-scan-name">Scan Details</h2>
                        <button class="modal-close" onclick="closeScanModal()">&times;</button>
                    </div>
                    <div class="modal-body" id="modal-scan-details">
                        <!-- Scan details will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Delete Scan Confirmation Modal -->
            <div id="delete-scan-modal" class="modal">
                <div class="modal-overlay"></div>
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title">Delete scan?</h2>
                        <button type="button" class="modal-close" id="delete-scan-close-btn" aria-label="Close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p class="modal-text" id="delete-scan-message">This scan will be permanently removed from your history.</p>
                    </div>
                    <div class="scan-delete-actions">
                        <button type="button" class="scan-delete-btn scan-delete-btn-cancel" id="delete-scan-cancel-btn">Cancel</button>
                        <button type="button" class="scan-delete-btn scan-delete-btn-danger" id="delete-scan-confirm-btn">Delete Scan</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        window.herbalIntakeRoute = "<?php echo e(route('herbal-intake')); ?>";
    </script>
    <script src="<?php echo e(asset('js/Herbal_Scan_History.js')); ?>"></script>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views/herbal-scan-history.blade.php ENDPATH**/ ?>