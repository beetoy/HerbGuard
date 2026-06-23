/**
 * Herbal Scanner - Main JavaScript
 * Handles image upload, scanning, and result display
 */

// DOM Elements
const uploadSection = document.getElementById('upload-section');
const loadingSection = document.getElementById('loading-section');
const resultsSection = document.getElementById('results-section');
const errorSection = document.getElementById('error-section');

const uploadGalleryBtn = document.getElementById('upload-gallery');
const uploadCameraBtn = document.getElementById('upload-camera');
const galleryInput = document.getElementById('image-gallery-input');
const cameraSection = document.getElementById('camera-section');
const cameraPreview = document.getElementById('camera-preview');
const capturePhotoBtn = document.getElementById('capture-photo-btn');
const cancelCameraBtn = document.getElementById('cancel-camera-btn');
const scanAgainBtn = document.getElementById('scan-again-btn');

// Data storage
let currentPlant = null;
let currentImagePath = null;
let selectedTrackUse = null;
let selectedTrackUseDetails = null;
let cameraStream = null;

/**
 * Initialize event listeners
 */
document.addEventListener('DOMContentLoaded', function () {
    initializeEventListeners();
    setupScanAgainButton();
    setupTrackMedicineButton();
});

/**
 * Set up event listeners
 */
function initializeEventListeners() {
    uploadGalleryBtn.addEventListener('click', handleGalleryClick);
    uploadCameraBtn.addEventListener('click', openCamera);
    galleryInput.addEventListener('change', handleImageSelection);
    capturePhotoBtn.addEventListener('click', capturePhotoFromCamera);
    cancelCameraBtn.addEventListener('click', closeCamera);

    const errorRetryBtn = document.getElementById('error-retry-btn');
    if (errorRetryBtn) {
        errorRetryBtn.addEventListener('click', resetScanner);
    }
}

/**
 * Handle gallery upload button click
 */
function handleGalleryClick() {
    galleryInput.click();
}

/**
 * Open the live camera preview section
 */
async function openCamera() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        showError('Camera access is not supported in this browser. Please use gallery upload instead.');
        return;
    }

    try {
        cameraStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment' },
            audio: false,
        });

        cameraPreview.srcObject = cameraStream;
        cameraPreview.play();
        transitionToSection(cameraSection);
    } catch (error) {
        console.error('Camera error:', error);
        showError('Unable to access the camera. Please check permissions and try again.');
    }
}

/**
 * Capture a photo from the live camera stream
 */
async function capturePhotoFromCamera() {
    if (!cameraPreview || !cameraStream) {
        showError('Camera is not ready. Please try again.');
        return;
    }

    const width = cameraPreview.videoWidth || cameraPreview.clientWidth;
    const height = cameraPreview.videoHeight || cameraPreview.clientHeight;

    if (!width || !height) {
        showError('Unable to capture image. Please wait for the camera preview to load.');
        return;
    }

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d');
    context.drawImage(cameraPreview, 0, 0, width, height);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.95));
    if (!blob) {
        showError('Failed to capture photo. Please try again.');
        return;
    }

    const file = new File([blob], 'camera-photo.jpg', { type: 'image/jpeg' });
    const preview = canvas.toDataURL('image/jpeg');

    closeCamera();
    await scanImage(file, preview);
}

/**
 * Close the camera preview and stop the stream
 */
function closeCamera() {
    stopCameraStream();
    transitionToSection(uploadSection);
}

/**
 * Stop the active camera stream
 */
function stopCameraStream() {
    if (!cameraStream) return;
    cameraStream.getTracks().forEach((track) => track.stop());
    cameraStream = null;
    if (cameraPreview) {
        cameraPreview.srcObject = null;
    }
}

/**
 * Handle image file selection
 */
async function handleImageSelection(event) {
    const file = event.target.files[0];

    if (!file) return;

    // Validate file
    const validationError = validateImageFile(file);
    if (validationError) {
        showError(validationError);
        event.target.value = ''; // Reset the specific file input
        return;
    }

    // Show image preview
    const preview = await createImagePreview(file);

    // Start scanning process
    await scanImage(file, preview);

    // Reset the specific file input that was used
    event.target.value = '';
}

/**
 * Validate image file
 */
function validateImageFile(file) {
    const maxSize = 50 * 1024 * 1024; // 50MB
    const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];

    if (!validTypes.includes(file.type)) {
        return 'Invalid file type. Please upload a JPG, PNG, or GIF image.';
    }

    if (file.size > maxSize) {
        return 'File is too large. Maximum size is 50MB.';
    }

    return null;
}

/**
 * Create image preview from file
 */
function createImagePreview(file) {
    return new Promise((resolve) => {
        const reader = new FileReader();

        reader.onload = function (event) {
            const preview = event.target.result;
            resolve(preview);
        };

        reader.readAsDataURL(file);
    });
}

/**
 * Send image to backend for scanning
 */
async function scanImage(file, preview) {
    try {
        // Show loading section
        transitionToSection(loadingSection);
        updateLoadingText('Processing your image using AI... Please wait.');

        const formData = new FormData();
        formData.append('image', file);
        formData.append('_token', getCSRFToken());

        // Upload and scan image
        const response = await fetch(window.scannerRoutes.upload, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
            },
            body: formData,
        });

        const data = await response.json();

        if (!response.ok) {
            if (response.status === 429) {
                throw {
                    message: 'rate limit exceeded',
                    status: response.status,
                };
            }

            throw {
                message: data.debug || data.message || 'Image scanning failed',
                status: response.status,
                debug: data.debug
            };
        }

        // Process successful scan result
        displayScanResults(data, preview);

    } catch (error) {
        console.error('Scan error:', error);
        showError(
            error.message || 'An error occurred while scanning your image. Please try again.'
        );
    }
}

/**
 * Display scan results
 */
function displayScanResults(scanData, imagePreview) {
    if (!scanData.plant && scanData.ai_guidance) {
        scanData = normalizeAiGuidedScan(scanData);
    }

    currentImagePath = scanData.image_path;
    currentPlant = scanData.plant;

    // Update preview image
    const previewElement = document.getElementById('scan-preview');
    previewElement.innerHTML = `<img src="${imagePreview}" alt="Scanned herb" />`;

    // Update confidence badge
    const confidenceText = document.getElementById('confidence-text');
    const confidence = Math.round(scanData.confidence * 100);
    confidenceText.textContent = `Confidence: ${confidence}%`;

    if (scanData.plant) {
        displayPlantDetails(scanData);
    } else {
        displayPlantNotFound(scanData);
    }

    // Show results section
    transitionToSection(resultsSection);

    // Show scan again button
    document.getElementById('scan-again-btn').style.display = 'flex';
}

/**
 * Convert an identified-but-not-in-database scan into a displayable guided result.
 */
function normalizeAiGuidedScan(scanData) {
    const guidance = scanData.ai_guidance || {};
    const duration = Math.max(7, Math.min(30, parseInt(guidance.duration || 7, 10)));
    const frequency = humanizeFrequency(guidance.frequency || 'once_daily');
    const notes = guidance.notes || 'Consult a healthcare professional before using this herb.';
    const fallbackUse = {
        medicinal_use: 'AI-assisted general guidance',
        part_used: 'Verify before use',
        preparation: 'Confirm the plant identity and avoid self-treatment without professional guidance.',
        direction: `If appropriate, track conservatively for ${duration} days, ${frequency}. ${notes}`,
    };

    return {
        ...scanData,
        plant: {
            id: null,
            common_name: scanData.scanned_name || 'Identified herb',
            scientific_name: scanData.scientific_name || '',
            family: 'Not available',
            local_name: '',
            habit: 'Not available',
            regions: 'Not available',
            provinces: 'Not available',
            usage_notes: notes,
            uses: [fallbackUse],
        },
        medicinal_uses: [fallbackUse.medicinal_use],
        message: scanData.message || 'Showing AI-assisted guidance for this identified herb.',
    };
}

function humanizeFrequency(frequency) {
    const labels = {
        once_daily: 'once daily',
        twice_daily: 'twice daily',
        thrice_daily: 'three times daily',
        every_other_day: 'every other day',
        alternate_days: 'every other day',
    };

    return labels[frequency] || 'once daily';
}

/**
 * Display plant details when found
 */
function displayPlantDetails(scanData) {
    const plant = scanData.plant;
    const medicinalUses = scanData.medicinal_uses || [];
    const foundInDatabase = scanData.found_in_database !== false;

    // Hide not found section
    document.getElementById('plant-not-found').style.display = 'none';
    document.getElementById('plant-found').style.display = 'block';

    // Update plant header info
    document.getElementById('plant-name').textContent = plant.common_name || '--';
    document.getElementById('plant-scientific').textContent = plant.scientific_name || '--';
    document.getElementById('plant-family').textContent = `Family: ${plant.family || '--'}`;
    document.getElementById('plant-local-name').textContent = `Local: ${plant.local_name || '--'}`;

    // Update additional info
    document.getElementById('plant-habit').textContent = plant.habit || 'Not available';
    document.getElementById('plant-regions').textContent = plant.regions || 'Not available';
    document.getElementById('plant-provinces').textContent = plant.provinces || 'Not available';

    // Display medicinal uses
    displayMedicinalUses(medicinalUses, plant.uses || [], foundInDatabase, scanData.message);

    // Setup medicinal use selector for tracking
    setupMedicinalUseSelector(plant.uses || [], foundInDatabase);

    // Display usage instructions
    displayInstructions(plant.uses || [], foundInDatabase);
}

/**
 * Display medicinal uses list
 */
function displayMedicinalUses(uses, plantUses, foundInDatabase, message) {
    const usesList = document.getElementById('medicinal-uses-list');
    usesList.innerHTML = '';

    if (uses.length === 0 && (!plantUses || plantUses.length === 0)) {
        let noDataMessage = 'No medicinal uses recorded.';
        
        if (!foundInDatabase) {
            noDataMessage = '<div style="padding: 12px; background-color: rgba(255, 193, 7, 0.1); border-left: 4px solid #ffc107; margin-bottom: 16px;">' +
                '<p style="margin: 0; font-size: 14px; color: #856404;">' +
                '<strong>⚠️ Medicinal Uses Not Available</strong><br/>' +
                'This plant was identified by AI but medicinal uses have not yet been added to our system. ' +
                'Please consult with a healthcare professional for medicinal guidance.' +
                '</p>' +
                '</div>';
        }
        
        usesList.innerHTML = noDataMessage;
        return;
    }

    uses.forEach((use) => {
        const useItem = document.createElement('div');
        useItem.className = 'use-item';
        useItem.innerHTML = `
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
            <span>${escapeHtml(use)}</span>
        `;
        usesList.appendChild(useItem);
    });
}

/**
 * Display usage instructions
 */
function displayInstructions(plantUses, foundInDatabase) {
    const instructionsList = document.getElementById('instructions-list');
    instructionsList.innerHTML = '';

    if (!plantUses || plantUses.length === 0) {
        let noDataMessage = 'No usage instructions available.';
        
        if (!foundInDatabase) {
            noDataMessage = '<p class="no-data" style="padding: 12px; background-color: rgba(255, 193, 7, 0.1); border-left: 4px solid #ffc107;">' +
                '<strong>⚠️ Usage Instructions Not Available</strong><br/>' +
                'This plant was identified by AI but detailed usage instructions have not yet been added to our system.' +
                '</p>';
        }
        
        instructionsList.innerHTML = noDataMessage;
        return;
    }

    plantUses.slice(0, 5).forEach((use) => {
        const instruction = document.createElement('div');
        instruction.className = 'instruction-item';
        instruction.innerHTML = `
            <div class="instruction-header">
                <h4>${escapeHtml(use.medicinal_use)}</h4>
                <span class="part-used">${escapeHtml(use.part_used)}</span>
            </div>
            <div class="instruction-details">
                <p><strong>Preparation:</strong> ${escapeHtml(use.preparation) || 'Not specified'}</p>
                <p><strong>Direction:</strong> ${escapeHtml(use.direction) || 'Not specified'}</p>
            </div>
        `;
        instructionsList.appendChild(instruction);
    });
}

/**
 * Escape HTML special characters for security
 */
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}

/**
 * Display plant not found message
 */
function displayPlantNotFound(scanData) {
    // Show not found section
    document.getElementById('plant-not-found').style.display = 'block';
    document.getElementById('plant-found').style.display = 'none';

    // Update detected name
    document.getElementById('detected-name-not-found').textContent =
        scanData.scanned_name || 'Unknown';
}

/**
 * Setup medicinal use selector for tracking
 */
function setupMedicinalUseSelector(plantUses, foundInDatabase) {
    const selectorSection = document.getElementById('select-use-section');
    const selectorDiv = document.getElementById('medicinal-uses-selector');

    if (!plantUses || plantUses.length === 0) {
        selectorSection.style.display = 'none';
        selectedTrackUse = null;
        updateTrackMedicineButton();
        return;
    }

    selectorSection.style.display = 'block';
    selectorDiv.innerHTML = '';
    selectedTrackUse = null;
    updateTrackMedicineButton();

    // Create selector buttons for each medicinal use
    plantUses.forEach((use, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'use-selector-btn';
        button.innerHTML = `
            <div class="use-selector-content">
                <div class="use-name">${escapeHtml(use.medicinal_use)}</div>
                <div class="use-details">${escapeHtml(use.part_used || '')} • ${escapeHtml(use.preparation || '')}</div>
            </div>
        `;
        
        button.addEventListener('click', function (e) {
            e.preventDefault();
            selectMedicinalUse(use.medicinal_use, index);
        });

        selectorDiv.appendChild(button);
    });
}

/**
 * Select a medicinal use for tracking
 */
function selectMedicinalUse(medicinalUseName, index) {
    // Remove previous selection
    document.querySelectorAll('.use-selector-btn').forEach(btn => {
        btn.classList.remove('selected');
    });

    // Mark as selected
    const buttons = document.querySelectorAll('.use-selector-btn');
    if (buttons[index]) {
        buttons[index].classList.add('selected');
    }

    // Store the selected use
    selectedTrackUse = medicinalUseName;
    selectedTrackUseDetails = (currentPlant?.uses || [])[index] || null;
    sessionStorage.setItem('intakeMedicinalUse', medicinalUseName);
    updateTrackMedicineButton();
}

/**
 * Setup track medicine button
 */
function setupTrackMedicineButton() {
    const trackButton = document.getElementById('track-medicine-btn');
    if (!trackButton) return;

    trackButton.addEventListener('click', function () {
        openTrackMedicinePage();
    });

    updateTrackMedicineButton();
}

/**
 * Update the state of the track medicine button
 */
function updateTrackMedicineButton() {
    const actionContainer = document.getElementById('track-medicine-action');
    const trackButton = document.getElementById('track-medicine-btn');

    if (!trackButton || !actionContainer) return;

    if (selectedTrackUse) {
        actionContainer.style.display = 'flex';
        trackButton.disabled = false;
        trackButton.textContent = `Track Medicine for "${selectedTrackUse}"`;
    } else {
        actionContainer.style.display = 'none';
        trackButton.disabled = true;
        trackButton.textContent = 'Track Medicine';
    }
}

/**
 * Open the herbal intake page and prefill with the selected plant and use
 */
function openTrackMedicinePage() {
    if (!currentPlant || !selectedTrackUse) {
        showNotification('Please choose a medicinal use before tracking this medicine.', 'warning');
        return;
    }

    const plantName = currentPlant.common_name || currentPlant.scientific_name || '';
    sessionStorage.setItem('intakePlantName', plantName);
    sessionStorage.setItem('intakeMedicinalUse', selectedTrackUse);

    if (selectedTrackUseDetails) {
        const guidance = {};

        if (selectedTrackUseDetails.preparation) {
            guidance.preparation = selectedTrackUseDetails.preparation;
        }

        if (selectedTrackUseDetails.direction) {
            guidance.direction = selectedTrackUseDetails.direction;
        }

        if (currentPlant.usage_notes) {
            guidance.notes = currentPlant.usage_notes;
        }

        if (Object.keys(guidance).length > 0) {
            sessionStorage.setItem('intakeAiGuidance', JSON.stringify(guidance));
        }
    }

    window.location.href = window.scannerRoutes.herbalIntake;
}

/**
 * Setup scan again button
 */
function setupScanAgainButton() {
    scanAgainBtn.addEventListener('click', function () {
        resetScanner();
    });
}

/**
 * Reset scanner to initial state
 */
function resetScanner() {
    currentPlant = null;
    currentImagePath = null;
    selectedTrackUse = null;
    selectedTrackUseDetails = null;

    // Clear session storage for medicinal use
    sessionStorage.removeItem('intakeMedicinalUse');

    // Clear all sections
    document.getElementById('scan-preview').innerHTML = '';
    document.getElementById('scan-again-btn').style.display = 'none';
    document.getElementById('plant-not-found').style.display = 'none';
    document.getElementById('plant-found').style.display = 'none';
    document.getElementById('select-use-section').style.display = 'none';
    updateTrackMedicineButton();
    stopCameraStream();

    // Transition back to upload section
    transitionToSection(uploadSection);
}

/**
 * Show error message
 */
function showError(message) {
    // Do not display raw error details in the UI.
    const isRateLimit = String(message || '').toLowerCase().includes('rate limit');
    const sanitizedMessage = isRateLimit
        ? 'You have reached the scan limit. Please wait a minute before scanning again.'
        : 'An error occurred while scanning your image. Please try again.';

    const errorMessageElement = document.getElementById('error-message');
    if (errorMessageElement) {
        errorMessageElement.textContent = sanitizedMessage;
        errorMessageElement.style.display = isRateLimit ? 'block' : 'none';
    }

    // Map error messages to suggestions
    const suggestions = getErrorSuggestions(message);
    updateErrorSuggestions(suggestions);

    transitionToSection(errorSection);
}

/**
 * Get error-specific suggestions
 */
function getErrorSuggestions(message) {
    message = String(message || '').toLowerCase();

    const suggestions = [
        'Make sure the image is clear and well-lit',
        'Try uploading a different photo',
        'Check your internet connection',
    ];

    if (message.includes('file') || message.includes('format')) {
        return [
            'Ensure the file is a valid image (JPG, PNG, GIF)',
            'Check that the file size does not exceed 50MB',
            'Try uploading a different file',
        ];
    }

    if (message.includes('network') || message.includes('connection')) {
        return [
            'Check your internet connection',
            'Try again in a moment',
            'If the problem persists, check your WiFi or mobile data',
        ];
    }

    if (message.includes('rate limit')) {
        return [
            'Wait about one minute before scanning again',
            'Review your latest scan result while the limit resets',
            'Avoid tapping scan repeatedly during upload',
        ];
    }

    return suggestions;
}

/**
 * Update error suggestions list
 */
function updateErrorSuggestions(suggestions) {
    const suggestionsList = document.getElementById('error-suggestions-list');
    suggestionsList.innerHTML = '';

    suggestions.forEach((suggestion) => {
        const li = document.createElement('li');
        li.textContent = suggestion;
        suggestionsList.appendChild(li);
    });
}

/**
 * Transition between sections with animation
 */
function transitionToSection(targetSection) {
    // Hide all sections
    [uploadSection, cameraSection, loadingSection, resultsSection, errorSection].forEach((section) => {
        section.style.display = 'none';
    });

    // Hide the action footer on error only
    const actionFooter = document.getElementById('action-buttons-footer');
    if (actionFooter) {
        actionFooter.style.display = targetSection === errorSection ? 'none' : 'flex';
    }

    // Show target section
    targetSection.style.display = 'block';
}

/**
 * Update loading text
 */
function updateLoadingText(text) {
    document.getElementById('loading-text').textContent = text;
}

/**
 * Get CSRF token from meta tag
 */
function getCSRFToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

/**
 * Show notification (toast message)
 */
function showNotification(message, type = 'success') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            ${type === 'success' ? '<svg>...</svg>' : ''}
            <p>${message}</p>
        </div>
    `;

    document.body.appendChild(notification);

    // Show notification
    setTimeout(() => notification.classList.add('show'), 10);

    // Auto remove after 3 seconds
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}
