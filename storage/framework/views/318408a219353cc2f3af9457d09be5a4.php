

<?php $__env->startSection('title', 'Track Herbal Intake'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/Track_Herbal_Intake.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="dashboard-main">

        <div class="container mx-auto px-4 py-8">
            <div class="intake-header">
                <div>
                    <h1 class="intake-title">Track Herbal Medicine Intake</h1>
                    <p class="intake-subtitle">Manage your herbal medicine intake schedule and monitor your usage</p>
                </div>
                <a href="<?php echo e(route('herbal-intake-history')); ?>" class="btn btn-ghost">View medicine history</a>
            </div>

            <div class="intake-content">
                <!-- Add/Edit Intake Form Modal -->
                <div class="intake-form-section modal-overlay hidden" id="intake-modal" onclick="handleModalBackdropClick(event)">
                    <div class="modal-card" onclick="event.stopPropagation()">
                        <div class="form-card">
                            <div class="card-header">
                                <h2 class="card-title">
                                    <span id="form-title">Add New Intake Record</span>
                                </h2>
                                <div class="modal-header-actions">
                                    <button class="modal-close-btn" type="button" onclick="closeIntakeModal()" aria-label="Close form">×</button>
                                </div>
                            </div>
                            <div class="card-body">
                                <form id="intake-form">
                                    <!-- Herb Selection -->
                                    <div class="form-group herb-field-group">
                                        <label for="intake-herb" class="form-label">Herbal Plant *</label>
                                        <input type="text" id="intake-herb" class="form-input" placeholder="Select or type herb name" required autocomplete="off">
                                        <div class="herb-suggestions" id="herb-suggestions" style="display: none;"></div>
                                        <span class="form-error" id="error-herb"></span>
                                    </div>

                                    <!-- Medicinal Use / Illness -->
                                    <div class="form-group">
                                        <label for="intake-medicinal-use" class="form-label">What are you treating? *</label>
                                        <input type="text" id="intake-medicinal-use" class="form-input" placeholder="Enter the health condition" required autocomplete="off">
                                        <span class="form-error" id="error-medicinal-use"></span>
                                        <div class="treatment-suggestions" id="treatment-suggestions" style="display: none;"></div>
                                    </div>

                                    <!-- AI Loading Indicator -->
                                    <div class="ai-loading-indicator" id="ai-loading-indicator" style="display: none;">
                                        <div class="spinner"></div>
                                        <span class="loading-text">Generating AI suggestions...</span>
                                    </div>

                                    <!-- Start Date -->
                                    <div class="form-group">
                                        <label for="intake-start-date" class="form-label">Start Date *</label>
                                        <input type="date" id="intake-start-date" class="form-input" required>
                                        <span class="form-error" id="error-start-date"></span>
                                    </div>

                                    <!-- Duration -->
                                    <div class="form-group">
                                        <label for="intake-duration" class="form-label">Duration (days) *</label>
                                        <input type="number" id="intake-duration" class="form-input" placeholder="Number of days" min="1" required>
                                        <span class="form-error" id="error-duration"></span>
                                    </div>

                                    <!-- Frequency -->
                                    <div class="form-group">
                                        <label for="intake-frequency" class="form-label">Frequency *</label>
                                        <select id="intake-frequency" class="form-input" required>
                                            <option value="">Select frequency</option>
                                            <option value="once_daily">Once daily</option>
                                            <option value="twice_daily">Twice daily</option>
                                            <option value="thrice_daily">Three times daily</option>
                                            <option value="every_other_day">Every other day</option>
                                            <option value="alternate_days">Alternate days</option>
                                        </select>
                                        <span class="form-error" id="error-frequency"></span>
                                    </div>

                                    <!-- Preparation -->
                                    <div class="form-group">
                                        <label for="intake-preparation" class="form-label">Preparation</label>
                                        <textarea id="intake-preparation" class="form-input textarea" placeholder="How to prepare the herbal medicine (e.g., brew as tea, mix with water)" rows="2"></textarea>
                                    </div>

                                    <!-- Direction -->
                                    <div class="form-group">
                                        <label for="intake-direction" class="form-label">Direction / Administration</label>
                                        <textarea id="intake-direction" class="form-input textarea" placeholder="How to take the herbal medicine (e.g., take 1 cup twice daily)" rows="2"></textarea>
                                    </div>

                                    <!-- Notes -->
                                    <div class="form-group">
                                        <label for="intake-notes" class="form-label">Notes (Optional)</label>
                                        <textarea id="intake-notes" class="form-input textarea" placeholder="Add any additional notes or instructions" rows="3"></textarea>
                                    </div>

                                    <!-- Hidden ID for Edit Mode -->
                                    <input type="hidden" id="intake-id">

                                    <!-- Form Actions -->
                                    <div class="form-actions">
                                        <button type="submit" class="btn-primary" id="btn-save-intake">Save Intake Record</button>
                                        <button type="button" class="btn-secondary" onclick="resetIntakeForm()">Cancel</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-overlay hidden" id="delete-intake-modal" onclick="handleDeleteModalBackdropClick(event)">
                    <div class="delete-modal-card" onclick="event.stopPropagation()">
                        <h2>Delete intake record?</h2>
                        <p id="delete-intake-message">This intake record will be permanently removed.</p>
                        <div class="delete-modal-actions">
                            <button type="button" class="delete-modal-btn delete-modal-btn-cancel" onclick="closeDeleteIntakeModal()">Cancel</button>
                            <button type="button" class="delete-modal-btn delete-modal-btn-danger" id="btn-confirm-delete-intake">Delete Intake</button>
                        </div>
                    </div>
                </div>

                <div class="modal-overlay hidden" id="replace-intake-modal" onclick="handleReplaceModalBackdropClick(event)">
                    <div class="delete-modal-card" onclick="event.stopPropagation()">
                        <h2>Replace existing intake record?</h2>
                        <p id="replace-intake-message">An intake record for this herb already exists. Do you want to replace it with the new record or cancel?</p>
                        <div class="delete-modal-actions">
                            <button type="button" class="delete-modal-btn delete-modal-btn-cancel" onclick="closeReplaceIntakeModal()">Cancel</button>
                            <button type="button" class="delete-modal-btn delete-modal-btn-danger" id="btn-confirm-replace-intake">Replace</button>
                        </div>
                    </div>
                </div>

                <div class="modal-overlay hidden" id="dose-completion-modal" onclick="handleDoseModalBackdropClick(event)">
                    <div class="delete-modal-card" onclick="event.stopPropagation()">
                        <h2 id="dose-completion-title">Mark dose?</h2>
                        <p id="dose-completion-message">Confirm this dose status change.</p>
                        <div class="dose-modal-actions">
                            <button type="button" class="dose-modal-btn dose-modal-btn-cancel" onclick="closeDoseCompletionModal()">Cancel</button>
                            <button type="button" class="dose-modal-btn dose-modal-btn-confirm" id="btn-confirm-dose-completion">Confirm</button>
                        </div>
                    </div>
                </div>

                <!-- Calendar View -->
                <div class="intake-calendar-section">
                    <div class="calendar-card">
                        <div class="card-header">
                            <h2 class="card-title">Intake Schedule Calendar</h2>
                            <div class="calendar-controls">
                                <button class="btn-icon" id="btn-prev-month" onclick="previousMonth()">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="15 18 9 12 15 6"></polyline>
                                    </svg>
                                </button>
                                <span class="month-year" id="current-month">January 2024</span>
                                <button class="btn-icon" id="btn-next-month" onclick="nextMonth()">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="9 18 15 12 9 6"></polyline>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="calendar-container">
                                <div class="calendar-weekdays">
                                    <div class="weekday">Sun</div>
                                    <div class="weekday">Mon</div>
                                    <div class="weekday">Tue</div>
                                    <div class="weekday">Wed</div>
                                    <div class="weekday">Thu</div>
                                    <div class="weekday">Fri</div>
                                    <div class="weekday">Sat</div>
                                </div>
                                <div class="calendar-days" id="calendar-days"></div>
                            </div>
                            <div class="calendar-legend">
                                <div class="legend-item">
                                    <span class="legend-dot scheduled"></span>
                                    <span>Scheduled days</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-dot completed"></span>
                                    <span>Completed days (Optional)</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-dot today"></span>
                                    <span>Today</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Intake Records List -->
                <div class="intake-records-section">
                    <div class="records-card">
                        <div class="card-header">
                            <h2 class="card-title">Your Intake Records</h2>
                            <div class="filter-section">
                                <input type="text" id="records-search" class="search-input" placeholder="Search by herb name...">
                                <div class="view-toggle">
                                    <button id="view-chronological-btn" class="view-btn active" title="View chronological list">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="8" y1="6" x2="21" y2="6"></line>
                                            <line x1="8" y1="12" x2="21" y2="12"></line>
                                            <line x1="8" y1="18" x2="21" y2="18"></line>
                                            <line x1="3" y1="6" x2="3.01" y2="6"></line>
                                            <line x1="3" y1="12" x2="3.01" y2="12"></line>
                                            <line x1="3" y1="18" x2="3.01" y2="18"></line>
                                        </svg>
                                        Chronological
                                    </button>
                                    <button id="view-by-illness-btn" class="view-btn" title="Group by health condition">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="3" width="7" height="7"></rect>
                                            <rect x="14" y="3" width="7" height="7"></rect>
                                            <rect x="14" y="14" width="7" height="7"></rect>
                                            <rect x="3" y="14" width="7" height="7"></rect>
                                        </svg>
                                        By Illness
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="records-list" id="records-list">
                                <p class="empty-state">No intake records yet. Add one to get started!</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <button id="btn-open-intake-modal" class="floating-add-btn" aria-label="Add new intake record">
                <span class="floating-add-icon">+</span>
                <span>Add Intake</span>
            </button>
        </div>
    </main>

    <script src="<?php echo e(asset('js/Track_Herbal_Intake.js')); ?>"></script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views/herbal-intake.blade.php ENDPATH**/ ?>