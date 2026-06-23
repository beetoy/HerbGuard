

<?php $__env->startSection('title', 'Herbal Scanner'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/Herbal_Scanner.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="dashboard-main">

        <div class="scanner-container">
            <!-- Header -->
            <div class="scanner-header">
                <h1>Herbal Scanner</h1>
                <p class="scanner-subtitle">Upload a photo of an herb to identify it and learn about its uses</p>
            </div>

            <!-- Upload Section -->
            <section id="upload-section" class="scanner-section upload-section active">
                <div class="upload-card">
                    <div class="upload-icon">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                    </div>
                    <h2>Upload Herb Photo</h2>
                    <p>Choose from gallery or take a photo with your camera</p>

                    <div class="upload-options">
                        <button id="upload-gallery" class="upload-btn gallery-btn">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                            Upload from Gallery
                        </button>

                        <button id="upload-camera" class="upload-btn camera-btn">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="23 19 23 5 1 5 1 19 23 19"></polyline>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            Take a Photo
                        </button>
                    </div>

                    <input type="file" id="image-gallery-input" accept="image/*" hidden />
                    <input type="file" id="image-camera-input" accept="image/*" capture="environment" hidden />
                </div>

                <!-- Accepted formats and size info -->
                <div class="upload-info">
                    <p><strong>Accepted formats:</strong> JPG, PNG, GIF</p>
                    <p><strong>Maximum size:</strong> 50 MB</p>
                </div>
            </section>

            <!-- Camera Section -->
            <section id="camera-section" class="scanner-section camera-section" style="display: none;">
                <div class="camera-card">
                    <div class="camera-header">
                        <h2>Take a Photo</h2>
                        <p>Use your device camera to capture a clear herb image.</p>
                    </div>
                    <video id="camera-preview" class="camera-preview" autoplay playsinline muted></video>
                    <div class="camera-controls">
                        <button id="capture-photo-btn" class="btn btn-primary" type="button">Capture Photo</button>
                        <button id="cancel-camera-btn" class="btn btn-secondary" type="button">Cancel</button>
                    </div>
                    <p class="camera-note">Make sure the herb is well-lit and centered in the frame.</p>
                </div>
            </section>

            <!-- Loading Section -->
            <section id="loading-section" class="scanner-section loading-section" style="display: none;">
                <div class="loading-card">
                    <div class="spinner"></div>
                    <h2>Analyzing Image</h2>
                    <p id="loading-text">Processing image... Please wait.</p>
                </div>
            </section>

            <!-- Results Section -->
            <section id="results-section" class="scanner-section results-section" style="display: none;">
                <div class="results-container">
                    <!-- Scanned Image Preview -->
                    <div class="image-container">
                        <div id="scan-preview" class="scan-preview"></div>
                        <div class="confidence-badge">
                            <span id="confidence-text">Confidence: --</span>
                        </div>
                    </div>

                    <!-- Plant Details -->
                    <div class="plant-details-wrapper">
                        <div id="plant-not-found" class="plant-not-found" style="display: none;">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                            <h3>Guidance Unavailable</h3>
                            <p>We detected "<span id="detected-name-not-found"></span>", but could not generate guidance for it.</p>
                            <p>Please try another clear photo or consult a healthcare professional before using the herb.</p>
                        </div>

                        <div id="plant-found" class="plant-found" style="display: none;">
                            <div class="plant-header">
                                <div class="plant-info">
                                    <h2 id="plant-name">--</h2>
                                    <p id="plant-scientific" class="scientific-name">--</p>
                                    <div class="plant-meta">
                                        <span id="plant-family" class="meta-item">Family: --</span>
                                        <span id="plant-local-name" class="meta-item">Local: --</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Additional Plant Info -->
                            <div class="plant-extra-info">
                                <div class="info-item">
                                    <strong>Habit:</strong>
                                    <p id="plant-habit">--</p>
                                </div>
                                <div class="info-item">
                                    <strong>Regions:</strong>
                                    <p id="plant-regions">--</p>
                                </div>
                                <div class="info-item">
                                    <strong>Provinces:</strong>
                                    <p id="plant-provinces">--</p>
                                </div>
                            </div>

                            <!-- Medicinal Uses -->
                            <div class="uses-section">
                                <h3>Medicinal Uses & Benefits</h3>
                                <div id="medicinal-uses-list" class="uses-list">
                                    <!-- Dynamically populated -->
                                </div>
                            </div>

                            <!-- Select Medicinal Use for Tracking -->
                            <div class="select-use-section" id="select-use-section" style="display: none;">
                                <h3>What are you treating?</h3>
                                <p class="section-subtitle">Select the health condition you want to track this herb for</p>
                                <div id="medicinal-uses-selector" class="uses-selector">
                                    <!-- Dynamically populated -->
                                </div>
                                <div class="track-medicine-action" id="track-medicine-action" style="display: none; margin-top: 18px;">
                                    <button id="track-medicine-btn" class="btn btn-primary" type="button">
                                        Track Medicine
                                    </button>
                                </div>
                            </div>

                            <!-- Usage Instructions -->
                            <div class="instructions-section">
                                <h3>How to Use</h3>
                                <div id="instructions-list" class="instructions-list">
                                    <!-- Dynamically populated -->
                                </div>
                            </div>

                            <!-- Precautions -->
                            <div class="precautions-section">
                                <div class="precautions-box">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3.05h16.94a2 2 0 0 0 1.71-3.05L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                        <line x1="12" y1="9" x2="12" y2="13"></line>
                                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                                    </svg>
                                    <div>
                                        <h4>Important Precautions</h4>
                                        <p>Consult with a healthcare professional before using any herbal remedy, especially if you are pregnant, nursing, or taking medications.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Error Section -->
            <section id="error-section" class="scanner-section error-section" style="display: none;">
                <div class="error-card">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                    <div class="error-suggestions">
                        <p><strong>Suggestions:</strong></p>
                        <ul id="error-suggestions-list">
                            <li>Make sure the image is clear and well-lit</li>
                            <li>Try uploading a different photo</li>
                            <li>Check your internet connection</li>
                        </ul>
                    </div>
                    <button id="error-retry-btn" class="btn btn-primary">Try Again</button>
                </div>
            </section>

            <!-- Action Buttons (visible in upload/results) -->
            <div id="action-buttons-footer" class="action-buttons-footer">
                <button id="scan-again-btn" class="btn btn-secondary" style="display: none;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <polyline points="1 20 1 14 7 14"></polyline>
                        <path d="M3.51 9a9 9 0 0 1 14.85-3.36M20.49 15a9 9 0 0 1-14.85 3.36"></path>
                    </svg>
                    Scan Again
                </button>
                <a href="<?php echo e(route('herbal-scan-history')); ?>" class="btn btn-link">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    View History
                </a>
            </div>
        </div>
    </main>

    <script>
        // Define routes as global variables for use in Herbal_Scanner.js
        window.scannerRoutes = {
            upload: '<?php echo e(route("herbal-scanner.upload")); ?>',
            plant: '<?php echo e(route("herbal-scanner.plant", [":plant"])); ?>',
            herbalIntake: '<?php echo e(route("herbal-intake")); ?>'
        };
    </script>
    <script src="<?php echo e(asset('js/Herbal_Scanner.js')); ?>"></script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views/herbal-scanner.blade.php ENDPATH**/ ?>