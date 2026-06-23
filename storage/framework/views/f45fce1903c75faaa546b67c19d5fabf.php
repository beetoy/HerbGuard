

<?php $__env->startSection('title', 'Herb Suggestion'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/Herb_Suggestion.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="dashboard-main">
        <div class="content-wrapper">
            <div class="content-header">
                <h1>Herb Suggestion</h1>
                <p>Type or choose a symptom, condition, or medicinal benefit to find herbs that may help.</p>
            </div>

            <div class="filters-section">
                <div class="search-container">
                    <input type="text" list="symptoms-list" id="symptom-search" placeholder="Search by symptom, ailment, or use..." class="search-input">
                    <datalist id="symptoms-list"></datalist>
                    <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                </div>

                <div class="filters-container">
                    <button type="button" id="clear-search" class="btn-clear">Clear</button>
                </div>
            </div>

            <div id="results-summary" class="results-summary"></div>
            <div id="suggestion-results" class="suggestion-results"></div>

            <div class="disclaimer-box">
                <strong>Disclaimer:</strong> Herbal suggestions are for educational purposes only. Always consult a qualified healthcare professional before using herbs, especially if you are pregnant, nursing, taking medication, or have a medical condition.
            </div>
        </div>
    </main>

    <div id="track-confirm-modal" class="modal">
        <div class="modal-overlay" id="track-confirm-overlay"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Confirm tracking</h2>
                <button type="button" class="modal-close" id="track-confirm-close" aria-label="Close confirmation modal">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <p class="modal-text" id="track-confirm-message">You are about to open the intake tracker for this herbal plant.</p>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" id="track-confirm-cancel">Cancel</button>
                <button type="button" class="btn btn-primary" id="track-confirm-continue">Continue</button>
            </div>
        </div>
    </div>

    <script>
        const allPlants = <?php echo json_encode($plants, 15, 512) ?>;
        const symptomSearch = document.getElementById('symptom-search');
        const suggestionsContainer = document.getElementById('suggestion-results');
        const resultsSummary = document.getElementById('results-summary');
        const symptomsList = document.getElementById('symptoms-list');

        function normalizeText(value) {
            return (value || '').toString().trim().toLowerCase();
        }

        function getDisplayName(plant) {
            const common = plant.common_name || '';
            const local = plant.local_name || '';
            const scientific = plant.scientific_name || '';
            return common || local || scientific || 'Unknown Herb';
        }

        function escapeAttribute(value) {
            return (value || '').toString()
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function buildSymptomOptions() {
            const uniqueSymptoms = new Set();
            allPlants.forEach(plant => {
                (plant.uses || []).forEach(use => {
                    const text = (use.medicinal_use || '').trim();
                    if (text) {
                        uniqueSymptoms.add(text);
                    }
                });
            });

            [...uniqueSymptoms].sort((a, b) => a.localeCompare(b, undefined, { sensitivity: 'base' })).forEach(symptom => {
                const option = document.createElement('option');
                option.value = symptom;
                symptomsList.appendChild(option);
            });
        }

        function filterHerbSuggestions() {
            const query = normalizeText(symptomSearch.value);
            if (!query) {
                renderInstructions();
                return;
            }

            const results = allPlants.map(plant => {
                const matchingUses = (plant.uses || []).filter(use => normalizeText(use.medicinal_use).includes(query));
                if (matchingUses.length === 0) {
                    return null;
                }
                return {
                    plant,
                    matchingUses
                };
            }).filter(Boolean);

            renderSuggestions(results, query);
        }

        function renderInstructions() {
            resultsSummary.innerHTML = '<p class="summary-text">Enter a symptom or select a condition above to see matching herbs and their details.</p>';
            suggestionsContainer.innerHTML = `
                <div class="no-results">
                    <p>Start by typing a symptom such as <strong>inflammation</strong>, <strong>stress</strong>, <strong>digestion</strong>, or <strong>skin irritation</strong>.</p>
                </div>
            `;
        }

        function renderSuggestions(results, query) {
            if (results.length === 0) {
                resultsSummary.innerHTML = `<p class="summary-text">No herbal matches found for "<strong>${escapeHtml(query)}</strong>".</p>`;
                suggestionsContainer.innerHTML = `
                    <div class="no-results">
                        <p>No matching herbs were found. Try another symptom or broaden the description.</p>
                    </div>
                `;
                return;
            }

            resultsSummary.innerHTML = `<p class="summary-text">Found ${results.length} herb${results.length !== 1 ? 's' : ''} matching "<strong>${escapeHtml(query)}</strong>".</p>`;

            suggestionsContainer.innerHTML = results.map(item => {
                const plant = item.plant;
                const name = escapeHtml(getDisplayName(plant));
                const escapedPlantName = name.replace(/'/g, "\\'");
                const scientific = escapeHtml(plant.scientific_name || '');
                const family = escapeHtml(plant.family || '');
                const region = escapeHtml(plant.regions || '');
                const province = escapeHtml(plant.provinces || '');
                const habit = escapeHtml(plant.habit || '');
                const notes = escapeHtml(plant.usage_notes || 'No additional notes available.');

                const useItems = item.matchingUses.map(use => {
                    const medicinalUse = escapeHtml(use.medicinal_use || '');
                    const escapedUse = escapeAttribute(use.medicinal_use || '');
                    const part = escapeHtml(use.part_used || '');
                    const preparation = escapeHtml(use.preparation || '');
                    const direction = escapeHtml(use.direction || '');

                    return `
                        <li class="use-item">
                            <div class="use-item-header">
                                <strong>${medicinalUse}</strong>
                                <button type="button" class="btn-track-use" data-plant-name="${escapedPlantName}" data-use="${escapedUse}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 5v14"></path>
                                        <path d="M5 12h14"></path>
                                    </svg>
                                    Track Intake
                                </button>
                            </div>
                            ${part ? `<p class="use-meta"><strong>Part Used:</strong> ${part}</p>` : ''}
                            ${preparation ? `<p class="use-meta"><strong>Preparation:</strong> ${preparation}</p>` : ''}
                            ${direction ? `<p class="use-meta"><strong>Direction:</strong> ${direction}</p>` : ''}
                        </li>
                    `;
                }).join('');

                return `
                    <article class="suggestion-card">
                        <header class="suggestion-card-header">
                            <div>
                                <h2>${name}</h2>
                                ${scientific ? `<p class="scientific-name">${scientific}</p>` : ''}
                                <p class="plant-summary">${item.matchingUses.length} matching use${item.matchingUses.length !== 1 ? 's' : ''}</p>
                            </div>
                        </header>
                        <div class="suggestion-card-body">
                            ${family ? `<p><strong>Family:</strong> ${family}</p>` : ''}
                            ${habit ? `<p><strong>Habit:</strong> ${habit}</p>` : ''}
                            ${region ? `<p><strong>Regions:</strong> ${region}</p>` : ''}
                            ${province ? `<p><strong>Provinces:</strong> ${province}</p>` : ''}
                            <p><strong>Details:</strong> ${notes}</p>
                            <div class="use-list">
                                <h3>Relevant Uses</h3>
                                <ul>${useItems}</ul>
                            </div>
                        </div>
                    </article>
                `;
            }).join('');
        }

        function initializeSuggestionTracking() {
            suggestionsContainer.addEventListener('click', function(event) {
                const button = event.target.closest('.btn-track-use');
                if (!button) {
                    return;
                }

                const plantName = button.dataset.plantName || '';
                const medicinalUse = (button.dataset.use || '').trim() || symptomSearch.value.trim();
                if (plantName) {
                    trackIntakeForUse(plantName, medicinalUse);
                }
            });
        }

        let pendingTrackIntent = null;

        function openTrackConfirmation(plantName, medicinalUse) {
            const herb = (plantName || '').trim();
            const useValue = (medicinalUse || '').trim() || symptomSearch.value.trim();

            if (!herb) {
                return;
            }

            pendingTrackIntent = { herb, useValue };
            const question = useValue
                ? `Start tracking ${herb} for “${useValue}” in your intake record?`
                : `Start tracking ${herb} in your intake record?`;

            document.getElementById('track-confirm-message').textContent = question;
            document.getElementById('track-confirm-modal').classList.add('modal-active');
            document.body.style.overflow = 'hidden';
        }

        function closeTrackConfirmation() {
            document.getElementById('track-confirm-modal').classList.remove('modal-active');
            document.body.style.overflow = '';
            pendingTrackIntent = null;
        }

        function confirmTrackIntent() {
            if (!pendingTrackIntent) {
                return;
            }

            sessionStorage.setItem('intakePlantName', pendingTrackIntent.herb);
            if (pendingTrackIntent.useValue) {
                sessionStorage.setItem('intakeUse', pendingTrackIntent.useValue);
            }

            closeTrackConfirmation();
            window.location.href = '<?php echo e(route("herbal-intake")); ?>';
        }

        function trackIntakeForUse(plantName, medicinalUse) {
            openTrackConfirmation(plantName, medicinalUse);
        }

        function escapeHtml(text) {
            return text.replace(/[&<>"']/g, char => {
                const escapeMap = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return escapeMap[char] || char;
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            buildSymptomOptions();
            renderInstructions();
            initializeSuggestionTracking();

            const trackConfirmModal = document.getElementById('track-confirm-modal');
            const trackConfirmOverlay = document.getElementById('track-confirm-overlay');
            const trackConfirmCancel = document.getElementById('track-confirm-cancel');
            const trackConfirmContinue = document.getElementById('track-confirm-continue');
            const trackConfirmClose = document.getElementById('track-confirm-close');

            if (trackConfirmCancel) {
                trackConfirmCancel.addEventListener('click', closeTrackConfirmation);
            }
            if (trackConfirmContinue) {
                trackConfirmContinue.addEventListener('click', confirmTrackIntent);
            }
            if (trackConfirmClose) {
                trackConfirmClose.addEventListener('click', closeTrackConfirmation);
            }
            if (trackConfirmOverlay) {
                trackConfirmOverlay.addEventListener('click', closeTrackConfirmation);
            }
            if (trackConfirmModal) {
                trackConfirmModal.addEventListener('click', function(event) {
                    if (event.target === trackConfirmModal) {
                        closeTrackConfirmation();
                    }
                });
            }

            symptomSearch.addEventListener('input', filterHerbSuggestions);
            document.getElementById('clear-search').addEventListener('click', function() {
                symptomSearch.value = '';
                symptomSearch.focus();
                renderInstructions();
            });
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\Desktop\HerbGuard\resources\views/herb-suggestion.blade.php ENDPATH**/ ?>