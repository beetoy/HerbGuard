// Track Herbal Intake JavaScript

let intakeRecords = [];
let currentMonth = new Date();
let currentEditingId = null;
let herbList = [];
let plantList = [];
let currentPlantUses = [];
let plantCache = {}; // Cache for plant data from API
let currentViewMode = 'chronological'; // 'chronological' or 'by-illness'
let pendingDeleteRecordId = null;
let pendingDoseCompletion = null;
let pendingReplaceData = null;
let pendingReplaceDuplicateId = null;

// Retry utility function
async function fetchWithRetry(url, options = {}, maxRetries = 3, delayMs = 1000) {
    let lastError;
    
    for (let attempt = 1; attempt <= maxRetries; attempt++) {
        try {
            const response = await fetch(url, options);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            return response;
        } catch (error) {
            lastError = error;
            console.warn(`Fetch attempt ${attempt}/${maxRetries} failed for ${url}:`, error.message);
            
            if (attempt < maxRetries) {
                // Wait before retrying (exponential backoff)
                const waitTime = delayMs * Math.pow(2, attempt - 1);
                console.log(`Retrying in ${waitTime}ms...`);
                await new Promise(resolve => setTimeout(resolve, waitTime));
            }
        }
    }
    
    throw lastError;
}

document.addEventListener('DOMContentLoaded', function() {
    initializeForm();
    initializeViewToggle();
    loadIntakeRecords();
    renderCalendar();
    setInitialDate();
    loadPlantList();
    
    // Check if plant name was passed from Herbal Plants page
    const plantName = sessionStorage.getItem('intakePlantName');
    const transferredGuidance = readTransferredIntakeGuidance();
    let preFillMedicinalUse = null;
    
    if (plantName) {
        document.getElementById('intake-herb').value = plantName;
        sessionStorage.removeItem('intakePlantName');
        
        // Check if medicinal use was passed from herbal plants page
        const medicinalUse = sessionStorage.getItem('intakeUse') || sessionStorage.getItem('intakeMedicinalUse');
        if (medicinalUse) {
            console.log('Pre-filling medicinal use from sessionStorage:', medicinalUse);
            document.getElementById('intake-medicinal-use').value = medicinalUse;
            preFillMedicinalUse = medicinalUse; // Store for later
            sessionStorage.removeItem('intakeUse');
            sessionStorage.removeItem('intakeMedicinalUse');
        }
        
        // Fetch and update plant usage data
        fetchAndFillHerbData(plantName, preFillMedicinalUse).then(() => {
            applyTransferredIntakeGuidance(transferredGuidance);
            if (preFillMedicinalUse && !document.getElementById('intake-notes')?.value.trim()) {
                generateAndFillIntakeSuggestions(plantName, preFillMedicinalUse);
            }
            setTimeout(() => {
                openIntakeModal();
            }, 100);
        });
    }
});

function readTransferredIntakeGuidance() {
    const rawGuidance = sessionStorage.getItem('intakeAiGuidance');
    sessionStorage.removeItem('intakeAiGuidance');

    if (!rawGuidance) {
        return null;
    }

    try {
        return JSON.parse(rawGuidance);
    } catch (error) {
        console.warn('Invalid transferred intake guidance:', error);
        return null;
    }
}

function applyTransferredIntakeGuidance(guidance) {
    if (!guidance) {
        return;
    }

    const prepField = document.getElementById('intake-preparation');
    const directionField = document.getElementById('intake-direction');
    const notesField = document.getElementById('intake-notes');

    if (prepField && guidance.preparation) {
        prepField.value = guidance.preparation;
    }

    if (directionField && guidance.direction) {
        directionField.value = guidance.direction;
    }

    if (notesField && guidance.notes) {
        notesField.value = guidance.notes;
    }
}

// Initialize form listeners
function initializeForm() {
    const intakeForm = document.getElementById('intake-form');
    const herbInput = document.getElementById('intake-herb');
    const frequencySelect = document.getElementById('intake-frequency');
    const openModalButton = document.getElementById('btn-open-intake-modal');

    intakeForm.addEventListener('submit', saveIntakeRecord);
    herbInput.addEventListener('input', handleHerbInput);
    herbInput.addEventListener('focus', showHerbSuggestions);
    herbInput.addEventListener('blur', function() {
        clearHerbSuggestions();
        if (this.value.trim()) {
            fetchAndFillHerbData(this.value.trim());
        }
    });
    document.getElementById('intake-medicinal-use')?.addEventListener('blur', function() {
        if (this.value.trim()) {
            fetchPreparationAndDirection();
        }
    });

    if (openModalButton) {
        openModalButton.addEventListener('click', function () {
            resetIntakeForm();
            openIntakeModal();
        });
    }

    const confirmDeleteButton = document.getElementById('btn-confirm-delete-intake');
    if (confirmDeleteButton) {
        confirmDeleteButton.addEventListener('click', confirmDeleteIntakeRecord);
    }

    const confirmDoseButton = document.getElementById('btn-confirm-dose-completion');
    if (confirmDoseButton) {
        confirmDoseButton.addEventListener('click', confirmDoseCompletion);
    }

    const confirmReplaceButton = document.getElementById('btn-confirm-replace-intake');
    if (confirmReplaceButton) {
        confirmReplaceButton.addEventListener('click', confirmReplaceIntakeRecord);
    }

    // Set today's date as default
    setInitialDate();
}

function openIntakeModal() {
    const modal = document.getElementById('intake-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    document.body.classList.add('modal-open');
}

function closeIntakeModal() {
    const modal = document.getElementById('intake-modal');
    if (!modal) return;
    modal.classList.add('hidden');
    document.body.classList.remove('modal-open');
}

function handleModalBackdropClick(event) {
    if (event.target.id === 'intake-modal') {
        closeIntakeModal();
    }
}

// Initialize view toggle buttons
function initializeViewToggle() {
    const chronologicalBtn = document.getElementById('view-chronological-btn');
    const byIllnessBtn = document.getElementById('view-by-illness-btn');
    const searchInput = document.getElementById('records-search');

    if (chronologicalBtn) {
        chronologicalBtn.addEventListener('click', function () {
            switchViewMode('chronological');
        });
    }

    if (byIllnessBtn) {
        byIllnessBtn.addEventListener('click', function () {
            switchViewMode('by-illness');
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', loadIntakeRecords);
    }
}

// Handle herb input with autocomplete
function handleHerbInput(e) {
    const value = e.target.value.toLowerCase().trim();
    const suggestionsDiv = document.getElementById('herb-suggestions');
    if (!suggestionsDiv) return;

    if (value.length < 1) {
        showHerbSuggestions();
        return;
    }

    const herbs = plantList.length > 0
        ? [...new Set(plantList.map(p => p.name).filter(Boolean))]
        : [...new Set((JSON.parse(localStorage.getItem('herbguard_scans') || '[]')).map(s => s.plant).filter(Boolean))];

    const matches = herbs
        .filter(herb => herb.toLowerCase().includes(value))
        .sort((a, b) => a.toLowerCase().localeCompare(b.toLowerCase()));

    if (matches.length === 0) {
        suggestionsDiv.style.display = 'none';
        return;
    }

    suggestionsDiv.innerHTML = matches
        .sort((a, b) => a.toLowerCase().localeCompare(b.toLowerCase()))
        .map(herb => `<div class="suggestion-item" data-herb-name="${escapeAttr(herb)}">${escapeHtml(herb)}</div>`)
        .join('');
    suggestionsDiv.style.display = 'block';
    bindHerbSuggestionClicks();
}

function clearHerbSuggestions() {
    setTimeout(() => {
        const suggestions = document.getElementById('herb-suggestions');
        if (suggestions) {
            suggestions.style.display = 'none';
        }
    }, 200);
}

function showHerbSuggestions() {
    const input = document.getElementById('intake-herb');
    const suggestionsDiv = document.getElementById('herb-suggestions');
    if (!input || !suggestionsDiv) return;

    const value = input.value.toLowerCase().trim();
    const herbs = plantList.length > 0
        ? [...new Set(plantList.map(p => p.name).filter(Boolean))]
        : [...new Set((JSON.parse(localStorage.getItem('herbguard_scans') || '[]')).map(s => s.plant).filter(Boolean))];

    const matches = value.length > 0
        ? herbs.filter(herb => herb.toLowerCase().includes(value))
        : herbs;

    if (matches.length === 0) {
        suggestionsDiv.style.display = 'none';
        return;
    }

    suggestionsDiv.innerHTML = matches
        .sort((a, b) => a.toLowerCase().localeCompare(b.toLowerCase()))
        .map(herb => `<div class="suggestion-item" data-herb-name="${escapeAttr(herb)}">${escapeHtml(herb)}</div>`)
        .join('');
    suggestionsDiv.style.display = 'block';
    bindHerbSuggestionClicks();
}

function loadPlantList() {
    fetchWithRetry('/api/plants/list')
        .then(response => response.json())
        .then(data => {
            if (data.success && Array.isArray(data.plants)) {
                plantList = data.plants.map(plant => ({
                    id: plant.id,
                    name: plant.name || plant.common_name || plant.local_name || plant.scientific_name,
                    uses: plant.uses || []
                })).filter(plant => plant.name);
            }
        })
        .catch(error => {
            console.error('Unable to load plant list after retries:', error);
        });
}

function selectHerb(herbName) {
    document.getElementById('intake-herb').value = herbName;
    document.getElementById('herb-suggestions').style.display = 'none';

    // Fetch plant data from API
    fetchAndFillHerbData(herbName);
}

// Fetch herb data from API and fill form fields
async function fetchAndFillHerbData(herbName, preFillMedicinalUse = null) {
    console.log('Fetching herb data for:', herbName, 'with pre-fill medicinal use:', preFillMedicinalUse);
    
    // Check cache first
    if (plantCache[herbName]) {
        console.log('Found in cache:', herbName);
        fillHerbFields(plantCache[herbName], preFillMedicinalUse);
        return;
    }

    try {
        const url = `/api/plants/usage?name=${encodeURIComponent(herbName)}`;
        console.log('Fetching from:', url);
        
        const response = await fetchWithRetry(url);
        console.log('Response status:', response.status);
        
        const data = await response.json();
        console.log('Plant data response:', data);

        if (data.success && data.data) {
            // Cache the data
            plantCache[herbName] = data.data;
            console.log('Plant data found, filling fields');
            fillHerbFields(data.data, preFillMedicinalUse);
            renderTreatmentSuggestions(data.data);
        } else {
            console.warn('No plant data found for:', herbName, 'Response:', data);
            // Clear the medicinal use field and show message
            document.getElementById('intake-medicinal-use').placeholder = 'No medicinal uses found for this plant';
        }
    } catch (error) {
        console.error('Error fetching plant data after retries:', error);
        document.getElementById('intake-medicinal-use').placeholder = 'Error loading medicinal uses';
    }
}

// Fill form fields with herb data
function fillHerbFields(herbData, preFillMedicinalUse = null) {
    console.log('=== FILLING HERB FIELDS ===');
    console.log('Herb data received:', herbData);
    console.log('Pre-filled medicinal use:', preFillMedicinalUse);
    
    const notesField = document.getElementById('intake-notes');
    
    // Always set notes if available
    if (herbData.notes) {
        console.log('✓ Setting notes to:', herbData.notes);
        notesField.value = herbData.notes;
    }
    
    if (herbData.uses && herbData.uses.length > 0 && preFillMedicinalUse) {
        const prepField = document.getElementById('intake-preparation');
        const dirField = document.getElementById('intake-direction');
        const medicinalUseField = document.getElementById('intake-medicinal-use');
        const matchingUse = herbData.uses.find(u => (u.medicinal_use || '').toLowerCase().trim() === preFillMedicinalUse.toLowerCase().trim());

        medicinalUseField.value = preFillMedicinalUse;

        if (matchingUse) {
            if (matchingUse.preparation) {
                prepField.value = matchingUse.preparation;
            }
            if (matchingUse.direction) {
                dirField.value = matchingUse.direction;
            }
        } else {
            setTimeout(() => fetchPreparationAndDirection(), 100);
        }
        
        // Generate AI suggestions for duration, frequency, and notes
        setTimeout(() => generateAndFillIntakeSuggestions(herbData.name || document.getElementById('intake-herb').value, preFillMedicinalUse), 200);
    }
    
    console.log('=== FILLING COMPLETE ===');
}

// Generate and fill intake suggestions (duration, frequency, notes) using AI
async function generateAndFillIntakeSuggestions(herbName, medicinalUse) {
    try {
        // Show loading indicator
        const loadingIndicator = document.getElementById('ai-loading-indicator');
        if (loadingIndicator) {
            loadingIndicator.style.display = 'flex';
        }
        
        console.log('🔄 Requesting AI suggestions for:', herbName, 'use:', medicinalUse);
        const response = await fetchWithRetry(`/api/plants/intake-suggestions?plant=${encodeURIComponent(herbName)}&use=${encodeURIComponent(medicinalUse)}`);
        
        const data = await response.json();
        console.log('📊 AI Response:', data);
        
        if (data.success) {
            const durationField = document.getElementById('intake-duration');
            const frequencyField = document.getElementById('intake-frequency');
            const notesField = document.getElementById('intake-notes');
            
            console.log('Current field values:');
            console.log('  Duration:', durationField.value);
            console.log('  Frequency:', frequencyField.value);
            console.log('  Notes:', notesField.value);
            
            // Always replace with new suggestions
            if (data.duration) {
                durationField.value = data.duration;
                console.log('✓ AI-filled duration:', data.duration);
            }
            
            if (data.frequency) {
                frequencyField.value = data.frequency;
                console.log('✓ AI-filled frequency:', data.frequency);
            }
            
            if (data.notes) {
                notesField.value = data.notes;
                console.log('✓ AI-filled notes:', data.notes);
            }
        } else {
            console.warn('AI response unsuccessful:', data);
        }
    } catch (error) {
        console.error('Error generating intake suggestions after retries:', error);
    } finally {
        // Hide loading indicator
        const loadingIndicator = document.getElementById('ai-loading-indicator');
        if (loadingIndicator) {
            loadingIndicator.style.display = 'none';
        }
    }
}

// Fetch preparation and direction for the selected herb and medicinal use
async function renderTreatmentSuggestions(herbData) {
    const suggestionsContainer = document.getElementById('treatment-suggestions');
    if (!suggestionsContainer) return;

    if (!herbData.uses || herbData.uses.length === 0) {
        suggestionsContainer.style.display = 'none';
        suggestionsContainer.innerHTML = '';
        return;
    }

    currentPlantUses = herbData.uses;

    suggestionsContainer.innerHTML = herbData.uses
        .map(use => {
            const title = use.medicinal_use || 'Untitled treatment';
            return `
                <div class="treatment-item" data-use-name="${escapeAttr(title)}">
                    <strong>${escapeHtml(title)}</strong>
                    ${use.preparation ? `<div>${escapeHtml(use.preparation)}</div>` : ''}
                    ${use.direction ? `<div>${escapeHtml(use.direction)}</div>` : ''}
                </div>
            `;
        })
        .join('');
    suggestionsContainer.style.display = 'grid';
    bindTreatmentSuggestionClicks();
}

function selectTreatment(useName) {
    const use = currentPlantUses.find(u => (u.medicinal_use || '').toLowerCase().trim() === useName.toLowerCase().trim());
    if (!use) return;

    document.getElementById('intake-medicinal-use').value = use.medicinal_use || useName;
    document.getElementById('intake-preparation').value = use.preparation || '';
    document.getElementById('intake-direction').value = use.direction || '';
    document.getElementById('intake-notes').value = document.getElementById('intake-notes').value || '';
    showNotification(`Selected "${use.medicinal_use || useName}"`, 'success');
    
    // Generate AI suggestions for duration, frequency, and notes
    const herbName = document.getElementById('intake-herb').value.trim();
    if (herbName) {
        generateAndFillIntakeSuggestions(herbName, use.medicinal_use || useName);
    }
}

async function fetchPreparationAndDirection() {
    const herbName = document.getElementById('intake-herb').value.trim();
    const medicinalUse = document.getElementById('intake-medicinal-use').value.trim();

    if (!herbName || !medicinalUse) {
        return;
    }

    // Show loading state and clear existing values
    const prepField = document.getElementById('intake-preparation');
    const dirField = document.getElementById('intake-direction');
    const prepHint = document.getElementById('preparation-hint');
    const dirHint = document.getElementById('direction-hint');

    if (prepField) {
        prepField.disabled = true;
        prepField.value = '';  // Clear field
    }
    if (dirField) {
        dirField.disabled = true;
        dirField.value = '';  // Clear field
    }
    if (prepHint) prepHint.textContent = 'Loading preparation details...';
    if (dirHint) dirHint.textContent = 'Loading direction details...';

    try {
        const response = await fetchWithRetry(
            `/api/plants/preparation-direction?plant=${encodeURIComponent(herbName)}&use=${encodeURIComponent(medicinalUse)}`
        );

        const data = await response.json();
        console.log('Preparation/Direction API response:', data);

        if (data.success) {
            if (prepField) {
                prepField.value = data.preparation || '';
                prepField.disabled = false;
            }
            if (dirField) {
                dirField.value = data.direction || '';
                dirField.disabled = false;
            }
            if (prepHint) {
                prepHint.textContent = data.source === 'database'
                    ? '📦 From database'
                    : data.source === 'default'
                    ? 'ℹ️ Default guidance'
                    : '';
            }
            if (dirHint) {
                dirHint.textContent = data.source === 'database'
                    ? '📦 From database'
                    : data.source === 'default'
                    ? 'ℹ️ Default guidance'
                    : '';
            }
        } else {
            console.error('API returned error:', data.error);
            if (prepHint) prepHint.textContent = 'Could not load preparation details';
            if (dirHint) dirHint.textContent = 'Could not load direction details';
            if (prepField) prepField.disabled = false;
            if (dirField) dirField.disabled = false;
        }
    } catch (error) {
        console.error('Error fetching preparation and direction after retries:', error);
        if (prepHint) prepHint.textContent = 'Error loading preparation details';
        if (dirHint) dirHint.textContent = 'Error loading direction details';
        if (prepField) prepField.disabled = false;
        if (dirField) dirField.disabled = false;
    }
}

// Update duration hint
// Validate form inputs
function validateIntakeForm() {
    const errors = {};
    const herb = document.getElementById('intake-herb').value.trim();
    const medicinalUse = document.getElementById('intake-medicinal-use').value.trim();
    const startDate = document.getElementById('intake-start-date').value;
    const duration = document.getElementById('intake-duration').value;
    const frequency = document.getElementById('intake-frequency').value;

    // Clear previous errors
    document.querySelectorAll('.form-error').forEach(el => el.textContent = '');

    if (!herb) {
        errors.herb = 'Please select a herbal plant';
    }
    if (!medicinalUse) {
        errors.medicinalUse = 'Please select what you are treating';
    }
    if (!startDate) {
        errors.startDate = 'Start date must not be empty';
    } else if (!currentEditingId && startDate < getTodayDateString()) {
        // Only enforce future date for new records, not when editing existing ones
        errors.startDate = 'Start date must be today or later';
    }
    if (!duration || parseInt(duration) <= 0) {
        errors.duration = 'Duration must be a positive number';
    }
    if (!frequency) {
        errors.frequency = 'Frequency must be selected';
    }

    // Display errors
    Object.keys(errors).forEach(key => {
        const errorEl = document.getElementById(`error-${key === 'startDate' ? 'start-date' : key === 'medicinalUse' ? 'medicinal-use' : key}`);
        if (errorEl) {
            errorEl.textContent = errors[key];
        }
    });

    return Object.keys(errors).length === 0;
}

// Save intake record
async function saveIntakeRecord(e) {
    e.preventDefault();

    if (!validateIntakeForm()) {
        return;
    }

    const herb = document.getElementById('intake-herb').value.trim();
    const medicinalUse = document.getElementById('intake-medicinal-use').value.trim();
    const startDate = document.getElementById('intake-start-date').value;
    const duration = parseInt(document.getElementById('intake-duration').value);
    const frequency = document.getElementById('intake-frequency').value;
    const notes = document.getElementById('intake-notes').value.trim();
    const preparation = document.getElementById('intake-preparation')?.value.trim() || '';
    const direction = document.getElementById('intake-direction')?.value.trim() || '';
    const recordId = document.getElementById('intake-id').value;

    // Check if duplicate exists for the same herb (medicinal plant)
    const duplicate = intakeRecords.find(r => r.herb.toLowerCase().trim() === herb.toLowerCase().trim() && r.id !== recordId);
    
    if (duplicate) {
        const message = `An intake record for "${duplicate.herb}" (treating ${duplicate.medicinalUse || 'unspecified illness'}) already exists. Replacing it will delete the existing record. Do you want to proceed?`;
        openReplaceIntakeModal(message, duplicate.id, {
            herb_name: herb,
            medicinal_use: medicinalUse,
            start_date: startDate,
            duration_days: duration,
            frequency: frequency,
            preparation: preparation,
            direction: direction,
            notes: notes
        });
        return;
    }

    const endDate = new Date(startDate);
    endDate.setDate(endDate.getDate() + duration - 1);

    // Get existing completed dates if editing
    // Only preserve completed dates if start date and duration haven't changed
    let completedDates = [];
    if (recordId) {
        const existingRecord = intakeRecords.find(r => r.id === recordId);
        // Clear completed dates if dates changed to avoid stale markings
        if (existingRecord && existingRecord.startDate === startDate && existingRecord.duration === duration) {
            completedDates = existingRecord.completedDates || [];
        }
    }

    const record = {
        id: recordId || Date.now().toString(),
        herb: herb,
        medicinalUse: medicinalUse,
        startDate: startDate,
        endDate: addDaysToDate(startDate, duration - 1),
        duration: duration,
        frequency: frequency,
        notes: notes,
        preparation: preparation,
        direction: direction,
        completedDates: completedDates,
        createdAt: recordId ? intakeRecords.find(r => r.id === recordId)?.createdAt : new Date().toISOString(),
        updatedAt: new Date().toISOString()
    };

    const saveButton = document.getElementById('btn-save-intake');
    const originalText = saveButton.textContent;
    setButtonLoading(saveButton, recordId ? 'Updating...' : 'Saving...');

    try {
        await saveIntakeToDatabase({
            herb_name: herb,
            medicinal_use: medicinalUse,
            start_date: startDate,
            duration_days: duration,
            frequency: frequency,
            preparation: preparation,
            direction: direction,
            notes: notes
        }, recordId);

        showNotification(recordId ? 'Intake record updated successfully!' : 'Intake record added successfully!');
        resetIntakeForm();
        await loadIntakeRecords();
    } catch (error) {
        console.error('Error saving intake after retries:', error);
        showNotification('Unable to save intake record. Please try again.', 'error');
    } finally {
        setButtonLoading(saveButton, originalText, false);
    }
}

// Save intake to database
async function saveIntakeToDatabase(data, recordId = null) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const url = recordId ? `/api/intakes/${recordId}` : '/api/intakes';
    const method = recordId ? 'PUT' : 'POST';

    const response = await fetchWithRetry(url, {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token
        },
        body: JSON.stringify(data)
    });

    const result = await response.json();
    if (!result.success) {
        throw new Error(result.message || 'Error saving intake');
    }

    return result;
}

// Reset form
function resetIntakeForm() {
    document.getElementById('intake-form').reset();
    document.getElementById('intake-id').value = '';
    document.getElementById('form-title').textContent = 'Add New Intake Record';
    document.getElementById('btn-save-intake').textContent = 'Save Intake Record';
    currentEditingId = null;

    document.querySelectorAll('.form-error').forEach(el => el.textContent = '');

    setInitialDate();
    closeIntakeModal();
}

// Set initial date to today
function setInitialDate() {
    const startDateInput = document.getElementById('intake-start-date');
    const today = getTodayDateString();

    // Only enforce min=today for new records
    if (!currentEditingId) {
        startDateInput.min = today;
        if (!startDateInput.value || startDateInput.value < today) {
            startDateInput.value = today;
        }
    } else {
        // Allow any date when editing
        startDateInput.removeAttribute('min');
    }
}

// Load intake records from database
async function loadIntakeRecords() {
    try {
        const response = await fetchWithRetry('/api/intakes');
        const dbRecords = await response.json();
        const convertedRecords = dbRecords.map(record => ({
            id: record.id.toString(),
            herb: record.herb_name,
            medicinalUse: record.medicinal_use,
            startDate: normalizeDateForInput(record.start_date) || getTodayDateString(),
            endDate: addDaysToDate(normalizeDateForInput(record.start_date) || getTodayDateString(), record.duration_days - 1),
            duration: record.duration_days,
            frequency: record.frequency,
            preparation: record.preparation,
            direction: record.direction,
            notes: record.notes,
            completedDates: Array.isArray(record.completed_dates) ? record.completed_dates : [],
            createdAt: record.created_at,
            updatedAt: record.updated_at
        }));

        intakeRecords = convertedRecords;
        localStorage.removeItem('herbguard_intakes');
        renderIntakeList();
        renderCalendar();
    } catch (error) {
        console.error('Error loading intakes from database after retries:', error);
        showNotification('Unable to load intake records. Please check your connection and try again.', 'error');
    }

    return;
}

// Render intake records list
function renderIntakeList() {
    const recordsList = document.getElementById('records-list');
    const searchTerm = document.getElementById('records-search').value.toLowerCase();

    let filtered = intakeRecords.filter(record =>
        record.herb.toLowerCase().includes(searchTerm) ||
        (record.medicinalUse && record.medicinalUse.toLowerCase().includes(searchTerm))
    );

    if (filtered.length === 0) {
        recordsList.innerHTML = '<p class="empty-state">No intake records found</p>';
        return;
    }

    // Render based on view mode
    if (currentViewMode === 'by-illness') {
        renderByIllness(filtered);
    } else {
        renderChronological(filtered);
    }
}

// Render records in chronological order
function renderChronological(records) {
    const recordsList = document.getElementById('records-list');
    
    recordsList.className = 'records-list';  
    recordsList.innerHTML = records.map(record => generateRecordHTML(record)).join('');
}

// Render records grouped by illness/medicinal use
function renderByIllness(records) {
    const recordsList = document.getElementById('records-list');
    
    // Group records by medicinal use
    const groupedByIllness = {};
    records.forEach(record => {
        const illness = record.medicinalUse || 'Not Specified';
        if (!groupedByIllness[illness]) {
            groupedByIllness[illness] = [];
        }
        groupedByIllness[illness].push(record);
    });

    // Sort illness groups by number of records (descending)
    const sortedGroups = Object.entries(groupedByIllness).sort((a, b) => b[1].length - a[1].length);

    recordsList.className = 'records-by-illness';
    recordsList.innerHTML = sortedGroups.map(([illness, illnessRecords]) => `
        <div class="illness-group">
            <div class="illness-group-header">
                <h4 class="illness-group-title">${escapeHtml(illness)}</h4>
                <span class="illness-group-count">${illnessRecords.length}</span>
            </div>
            <div class="illness-group-records">
                ${illnessRecords.map(record => generateRecordHTML(record)).join('')}
            </div>
        </div>
    `).join('');
}

// Generate HTML for a single record
function generateRecordHTML(record) {
    const progressPercentage = record.completedDates ? 
        Math.round((record.completedDates.length / record.duration) * 100) : 0;
    
    const preparationDirectionHTML = (record.preparation || record.direction) ? `
        <div class="preparation-direction-section">
            ${record.preparation ? `
                <div class="prep-item">
                    <div class="prep-header">🔧 Preparation</div>
                    <div class="prep-content">${escapeHtml(record.preparation)}</div>
                </div>
            ` : ''}
            ${record.direction ? `
                <div class="prep-item">
                    <div class="prep-header">💊 Direction</div>
                    <div class="prep-content">${escapeHtml(record.direction)}</div>
                </div>
            ` : ''}
        </div>
    ` : '';
    
    return `
    <div class="record-item">
        <div class="record-info">
            <div class="record-herb">${record.herb}</div>
            ${record.medicinalUse ? `<div class="record-medicinal-use">For: <strong>${escapeHtml(record.medicinalUse)}</strong></div>` : ''}
            <div class="record-dates">
                <span class="date-range">
                    📅 ${formatDate(record.startDate)} to ${formatDate(record.endDate)}
                </span>
                <span class="frequency-badge">${getFrequencyLabel(record.frequency)}</span>
            </div>
            <div class="record-meta">
                <span class="duration">Duration: ${record.duration} days</span>
                <span class="completion-progress">Completed: ${record.completedDates?.length || 0}/${record.duration}</span>
                ${record.notes ? `<span class="notes-indicator">📝 Has notes</span>` : ''}
            </div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: ${progressPercentage}%"></div>
            </div>
            ${record.notes ? `<div class="record-notes">${escapeHtml(record.notes)}</div>` : ''}
            ${preparationDirectionHTML}
            <div class="record-daily-tracker">
                <div class="tracker-title">Mark doses as completed:</div>
                <div class="daily-buttons">
                    ${generateDailyDoneButtons(record)}
                </div>
            </div>
        </div>
        <div class="record-actions">
            <button class="action-btn edit-btn" onclick="editIntakeRecord('${record.id}')">Edit</button>
            <button class="action-btn delete-btn" onclick="deleteIntakeRecord('${record.id}')">Delete</button>
        </div>
    </div>
    `;
}

// Switch between view modes
function switchViewMode(mode) {
    currentViewMode = mode;
    
    // Update button states
    const chronologicalBtn = document.getElementById('view-chronological-btn');
    const byIllnessBtn = document.getElementById('view-by-illness-btn');
    
    if (chronologicalBtn) {
        chronologicalBtn.classList.toggle('active', mode === 'chronological');
    }
    if (byIllnessBtn) {
        byIllnessBtn.classList.toggle('active', mode === 'by-illness');
    }
    
    // Re-render records
    loadIntakeRecords();
}

// Generate "Done" buttons for each day in the duration
function generateDailyDoneButtons(record) {
    const completedDates = record.completedDates || [];
    const todayStr = getTodayDateString();
    const today = new Date(`${todayStr}T00:00:00`);
    const start = new Date(`${normalizeDateForInput(record.startDate)}T00:00:00`);
    const end = new Date(`${normalizeDateForInput(record.endDate)}T00:00:00`);

    if (today < start) {
        return '<p class="today-dose-note">This intake has not started yet.</p>';
    }

    if (today > end) {
        return '<p class="today-dose-note">This intake schedule has ended.</p>';
    }

    if (!isRecordScheduledOnDate(record, todayStr)) {
        return '<p class="today-dose-note">No dose is scheduled for today.</p>';
    }

    const isCompleted = completedDates.includes(todayStr);
    const dayNumber = getDayNumber(record, todayStr);

    return `
        <button 
            class="day-done-btn today-dose-btn ${isCompleted ? 'completed' : ''}" 
            title="${formatDate(todayStr)}"
            onclick="toggleDayCompletion('${record.id}', '${todayStr}')">
            Today's Dose (Day ${dayNumber})
        </button>
    `;
}

// Toggle completion status for a specific day
function toggleDayCompletion(recordId, dateStr) {
    if (dateStr !== getTodayDateString()) {
        showNotification("Only today's dose can be marked.", 'warning');
        return;
    }

    openDoseCompletionModal(recordId, dateStr);
}

function openDoseCompletionModal(recordId, dateStr) {
    const record = intakeRecords.find(r => r.id === recordId);
    if (!record) return;

    if (!record.completedDates) {
        record.completedDates = [];
    }

    const alreadyCompleted = record.completedDates.includes(dateStr);
    pendingDoseCompletion = { recordId, dateStr };

    const dayNumber = getDayNumber(record, dateStr);
    const title = document.getElementById('dose-completion-title');
    const message = document.getElementById('dose-completion-message');
    const confirmButton = document.getElementById('btn-confirm-dose-completion');

    if (title) {
        title.textContent = alreadyCompleted ? 'Mark dose incomplete?' : 'Mark dose completed?';
    }
    if (message) {
        message.textContent = alreadyCompleted
            ? `Mark Day ${dayNumber} of ${record.herb} as incomplete?`
            : `Mark Day ${dayNumber} of ${record.herb} as completed?`;
    }
    if (confirmButton) {
        confirmButton.textContent = alreadyCompleted ? 'Mark Incomplete' : 'Mark Completed';
        confirmButton.classList.toggle('dose-modal-btn-warning', alreadyCompleted);
        confirmButton.classList.toggle('dose-modal-btn-confirm', !alreadyCompleted);
    }

    const modal = document.getElementById('dose-completion-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    document.body.classList.add('modal-open');
}

function closeDoseCompletionModal() {
    const modal = document.getElementById('dose-completion-modal');
    if (!modal) return;
    modal.classList.add('hidden');
    document.body.classList.remove('modal-open');
    pendingDoseCompletion = null;
}

function handleDoseModalBackdropClick(event) {
    if (event.target.id === 'dose-completion-modal') {
        closeDoseCompletionModal();
    }
}

async function confirmDoseCompletion() {
    if (!pendingDoseCompletion) return;

    const { recordId, dateStr } = pendingDoseCompletion;
    const record = intakeRecords.find(r => r.id === recordId);
    if (!record) return;

    if (!record.completedDates) {
        record.completedDates = [];
    }

    const index = record.completedDates.indexOf(dateStr);
    let isCompleted = false;
    
    if (index > -1) {
        // Remove from completed
        record.completedDates.splice(index, 1);
        isCompleted = false;
    } else {
        // Add to completed
        record.completedDates.push(dateStr);
        isCompleted = true;
    }

    // Save to localStorage
    localStorage.setItem('herbguard_intakes', JSON.stringify(intakeRecords));
    try {
        await saveCompletedDates(record.id, record.completedDates);
    } catch (error) {
        console.error('Error saving completed dose:', error);
        showNotification('Unable to save dose completion. Please try again.', 'error');
        return;
    }
    
    // Show notification
    showNotification(isCompleted ? `Day ${getDayNumber(record, dateStr)} marked as done! ✓` : `Day ${getDayNumber(record, dateStr)} marked as incomplete.`);
    
    // Re-render
    closeDoseCompletionModal();
    renderIntakeList();
    renderCalendar();
}

async function saveCompletedDates(recordId, completedDates) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const response = await fetchWithRetry(`/api/intakes/${recordId}/completed-dates`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json',
        },
        body: JSON.stringify({
            completed_dates: completedDates,
        }),
    });

    const result = await response.json();
    if (!result.success) {
        throw new Error(result.message || 'Unable to save completed dates');
    }

    return result;
}

// Helper function to get day number
function getDayNumber(record, dateStr) {
    const recordStart = new Date(`${normalizeDateForInput(record.startDate)}T00:00:00`);
    const targetDate = new Date(`${normalizeDateForInput(dateStr)}T00:00:00`);
    const dayDiff = Math.floor((targetDate - recordStart) / (1000 * 60 * 60 * 24));
    return dayDiff + 1;
}

// Edit intake record
function editIntakeRecord(recordId) {
    const record = intakeRecords.find(r => r.id === recordId);
    if (!record) return;

    currentEditingId = recordId;

    document.getElementById('intake-herb').value = record.herb;
    document.getElementById('intake-medicinal-use').value = record.medicinalUse || '';
    document.getElementById('intake-start-date').value = normalizeDateForInput(record.startDate) || getTodayDateString();
    document.getElementById('intake-duration').value = record.duration;
    document.getElementById('intake-frequency').value = record.frequency;
    document.getElementById('intake-notes').value = record.notes;
    
    // Populate preparation and direction if available
    const prepField = document.getElementById('intake-preparation');
    const dirField = document.getElementById('intake-direction');
    if (prepField) prepField.value = record.preparation || '';
    if (dirField) dirField.value = record.direction || '';
    
    document.getElementById('intake-id').value = record.id;

    document.getElementById('form-title').textContent = `Edit Intake Record: ${record.herb}`;
    document.getElementById('btn-save-intake').textContent = 'Update Intake Record';

    openIntakeModal();
}

// Delete intake record
function deleteIntakeRecord(recordId) {
    const record = intakeRecords.find(r => r.id === recordId);
    pendingDeleteRecordId = recordId;

    const message = document.getElementById('delete-intake-message');
    if (message && record) {
        message.textContent = `Delete ${record.herb} for ${record.medicinalUse || 'this intake'}? This cannot be undone.`;
    }

    openDeleteIntakeModal();
}

function openDeleteIntakeModal() {
    const modal = document.getElementById('delete-intake-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    document.body.classList.add('modal-open');
}

function closeDeleteIntakeModal() {
    const modal = document.getElementById('delete-intake-modal');
    if (!modal) return;
    modal.classList.add('hidden');
    document.body.classList.remove('modal-open');
    pendingDeleteRecordId = null;
}

function handleDeleteModalBackdropClick(event) {
    if (event.target.id === 'delete-intake-modal') {
        closeDeleteIntakeModal();
    }
}

async function confirmDeleteIntakeRecord() {
    if (!pendingDeleteRecordId) return;

    const deleteButton = document.getElementById('btn-confirm-delete-intake');
    const originalText = deleteButton.textContent;
    setButtonLoading(deleteButton, 'Deleting...');

    try {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const response = await fetchWithRetry(`/api/intakes/${pendingDeleteRecordId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token
            }
        });
        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Failed to delete intake record');
        }

        showNotification('Intake record deleted successfully!');
        closeDeleteIntakeModal();
        await loadIntakeRecords();
    } catch (error) {
        console.error('Error deleting intake after retries:', error);
        showNotification('Failed to delete intake record', 'error');
    } finally {
        setButtonLoading(deleteButton, originalText, false);
    }
}

function openReplaceIntakeModal(message, duplicateId, saveRecordData) {
    pendingReplaceDuplicateId = duplicateId;
    pendingReplaceData = saveRecordData;
    
    const messageEl = document.getElementById('replace-intake-message');
    if (messageEl) {
        messageEl.textContent = message;
    }
    
    const modal = document.getElementById('replace-intake-modal');
    if (modal) {
        modal.classList.remove('hidden');
    }
    document.body.classList.add('modal-open');
}

function closeReplaceIntakeModal() {
    const modal = document.getElementById('replace-intake-modal');
    if (modal) {
        modal.classList.add('hidden');
    }
    document.body.classList.remove('modal-open');
    pendingReplaceDuplicateId = null;
    pendingReplaceData = null;
}

function handleReplaceModalBackdropClick(event) {
    if (event.target.id === 'replace-intake-modal') {
        closeReplaceIntakeModal();
    }
}

async function confirmReplaceIntakeRecord() {
    if (!pendingReplaceDuplicateId || !pendingReplaceData) return;
    
    const replaceButton = document.getElementById('btn-confirm-replace-intake');
    const originalText = replaceButton ? replaceButton.textContent : 'Replace';
    if (replaceButton) {
        setButtonLoading(replaceButton, 'Replacing...');
    }
    
    try {
        // 1. Delete the duplicate record
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const deleteResponse = await fetchWithRetry(`/api/intakes/${pendingReplaceDuplicateId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token
            }
        });
        const deleteResult = await deleteResponse.json();
        if (!deleteResult.success) {
            throw new Error(deleteResult.message || 'Failed to delete existing intake record');
        }
        
        // 2. Save the new/updated record
        await saveIntakeToDatabase(pendingReplaceData, null); // recordId is null since we're creating a new one to replace the old one
        
        showNotification('Intake record replaced successfully!');
        closeReplaceIntakeModal();
        resetIntakeForm();
        await loadIntakeRecords();
    } catch (error) {
        console.error('Error replacing intake record:', error);
        showNotification('Unable to replace intake record. Please try again.', 'error');
    } finally {
        if (replaceButton) {
            setButtonLoading(replaceButton, originalText, false);
        }
    }
}

// Calendar functions
function renderCalendar() {
    const year = currentMonth.getFullYear();
    const month = currentMonth.getMonth();

    // Update month/year display
    const monthNames = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];
    document.getElementById('current-month').textContent = `${monthNames[month]} ${year}`;

    // Get the first day of the month and total days
    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    const calendarDays = document.getElementById('calendar-days');
    calendarDays.innerHTML = '';

    // Add empty cells for days before the first day of month
    for (let i = 0; i < firstDay; i++) {
        const emptyCell = document.createElement('div');
        emptyCell.className = 'calendar-day empty';
        calendarDays.appendChild(emptyCell);
    }

    // Add days of the month
    for (let day = 1; day <= daysInMonth; day++) {
        const dayCell = document.createElement('div');
        dayCell.className = 'calendar-day';

        const currentDate = new Date(year, month, day);
        const dateString = formatDateKey(currentDate);

        // Check if today
        const today = new Date();
        if (currentDate.toDateString() === today.toDateString()) {
            dayCell.classList.add('today');
        }

        const scheduledCount = countScheduledRecordsOnDay(dateString);
        const completedCount = countCompletedRecordsOnDay(dateString);

        if (completedCount > 0) {
            dayCell.classList.add('completed');
            const badge = completedCount === scheduledCount ? '✓' : `${completedCount}/${scheduledCount}`;
            dayCell.innerHTML = `<div class="day-number">${day}</div><div class="day-indicator">${badge}</div>`;
        } else if (scheduledCount > 0) {
            dayCell.classList.add('scheduled');
            const badge = scheduledCount > 1 ? scheduledCount : '•';
            dayCell.innerHTML = `<div class="day-number">${day}</div><div class="day-indicator">${badge}</div>`;
        } else {
            dayCell.innerHTML = `<div class="day-number">${day}</div>`;
        }

        calendarDays.appendChild(dayCell);
    }
}

function countScheduledRecordsOnDay(dateString) {
    return intakeRecords.reduce((count, record) => {
        return count + (isRecordScheduledOnDate(record, dateString) ? 1 : 0);
    }, 0);
}

function isRecordScheduledOnDate(record, dateString) {
    const startDate = new Date(`${normalizeDateForInput(record.startDate)}T00:00:00`);
    const endDate = new Date(`${normalizeDateForInput(record.endDate)}T00:00:00`);
    const checkDate = new Date(`${normalizeDateForInput(dateString)}T00:00:00`);

    if (checkDate < startDate || checkDate > endDate) {
        return false;
    }

    const daysDiff = Math.floor((checkDate - startDate) / (1000 * 60 * 60 * 24));
    const recurring = ['once_daily', 'twice_daily', 'thrice_daily'];

    return recurring.includes(record.frequency)
        || (record.frequency === 'every_other_day' && daysDiff % 2 === 0)
        || (record.frequency === 'alternate_days' && daysDiff % 2 === 0);
}

function countCompletedRecordsOnDay(dateString) {
    return intakeRecords.reduce((count, record) => {
        if (!record.completedDates) return count;
        return count + (record.completedDates.includes(dateString) ? 1 : 0);
    }, 0);
}

function previousMonth() {
    currentMonth.setMonth(currentMonth.getMonth() - 1);
    renderCalendar();
}

function nextMonth() {
    currentMonth.setMonth(currentMonth.getMonth() + 1);
    renderCalendar();
}

// Helper functions
function normalizeDateForInput(value) {
    if (!value) return '';
    if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return value;
    }
    if (typeof value === 'string' && value.length >= 10) {
        return value.slice(0, 10);
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return formatDateKey(date);
}

function formatDateKey(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function getTodayDateString() {
    return formatDateKey(new Date());
}

function addDaysToDate(dateString, days) {
    const normalized = normalizeDateForInput(dateString);
    if (!normalized) return '';

    const date = new Date(`${normalized}T00:00:00`);
    date.setDate(date.getDate() + Number(days || 0));
    return formatDateKey(date);
}

function formatDate(dateString) {
    const date = new Date(`${normalizeDateForInput(dateString)}T00:00:00`);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function getFrequencyLabel(frequency) {
    const labels = {
        'once_daily': 'Once daily',
        'twice_daily': 'Twice daily',
        'thrice_daily': '3x daily',
        'every_other_day': 'Every other day',
        'alternate_days': 'Alternate days'
    };
    return labels[frequency] || frequency;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function escapeAttr(text) {
    return escapeHtml(text).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function bindHerbSuggestionClicks() {
    const suggestions = document.querySelectorAll('#herb-suggestions .suggestion-item');
    suggestions.forEach(item => {
        item.removeEventListener('click', herbSuggestionClickHandler);
        item.addEventListener('click', herbSuggestionClickHandler);
    });
}

function herbSuggestionClickHandler() {
    const herbName = this.dataset.herbName;
    if (herbName) {
        selectHerb(herbName);
    }
}

function bindTreatmentSuggestionClicks() {
    const suggestions = document.querySelectorAll('#treatment-suggestions .treatment-item');
    suggestions.forEach(item => {
        item.removeEventListener('click', treatmentSuggestionClickHandler);
        item.addEventListener('click', treatmentSuggestionClickHandler);
    });
}

function treatmentSuggestionClickHandler() {
    const useName = this.dataset.useName;
    if (useName) {
        selectTreatment(useName);
    }
}

function setButtonLoading(button, text, isLoading = true) {
    if (!button) return;
    button.disabled = isLoading;
    button.textContent = text;
    button.classList.toggle('is-loading', isLoading);
}

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    const background = type === 'error'
        ? 'var(--danger)'
        : type === 'warning'
            ? '#d97706'
            : 'var(--success)';
    notification.style.cssText = `
        position: fixed;
        top: 2rem;
        right: 2rem;
        background: ${background};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: var(--radius);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        z-index: 2000;
        font-size: 14px;
        font-weight: 500;
    `;
    notification.textContent = message;
    document.body.appendChild(notification);

    // Add animation
    notification.style.animation = 'slideInRight 0.3s ease-out';
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('records-search');
    if (searchInput) {
        searchInput.addEventListener('input', renderIntakeList);
    }
});
