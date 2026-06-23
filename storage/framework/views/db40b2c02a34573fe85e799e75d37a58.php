

<?php $__env->startSection('title', 'Herbal Plants'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/Plants.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="dashboard-main">
        <div class="content-wrapper">
            <div class="content-header">
                <h1>Herbal Plants</h1>
                <p>Explore the herbal plant library with botanical details, local names, preparation notes, and medicinal uses.</p>
            </div>

            <!-- Search and Filters -->
            <div class="filters-section">
                <div class="search-container">
                    <input type="text" id="plant-search" placeholder="Search plants by name, scientific name, or family..." class="search-input">
                    <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                </div>

                <div class="filters-container">
                    <select id="family-filter" class="filter-select">
                        <option value="">All Families</option>
                    </select>

                    <select id="region-filter" class="filter-select">
                        <option value="">All Regions</option>
                    </select>

                    <select id="province-filter" class="filter-select">
                        <option value="">All Provinces</option>
                    </select>

                    <select id="sort-filter" class="filter-select">
                        <option value="">Sort: None</option>
                        <option value="name_asc">Name A - Z</option>
                        <option value="name_desc">Name Z - A</option>
                        <option value="uses_asc">Uses ↑</option>
                        <option value="uses_desc">Uses ↓</option>
                    </select>

                    <button type="button" id="clear-filters" class="btn-clear">Clear Filters</button>
                </div>
            </div>

            <div class="results-header">
                <div class="results-info">
                    <span id="results-count">Showing 0 plants</span>
                </div>
                <div class="pagination-size">
                    <label for="per-page">Show:</label>
                    <select id="per-page" class="filter-select">
                        <option value="10" selected>10</option>
                        <option value="20">20</option>
                        <option value="30">30</option>
                        <option value="40">40</option>
                        <option value="all">All</option>
                    </select>
                </div>
            </div>

            <div class="plants-grid" id="plants-grid"></div>

            <div class="pagination-controls" id="pagination-controls"></div>
        </div>
    </main>

    <!-- Plant Modal -->
    <div id="plant-modal" class="modal">
        <div class="modal-overlay"></div>
        <div class="modal-content">
                <div class="modal-header">
                <h2 id="modal-plant-name"></h2>
                <button type="button" class="modal-close" onclick="closePlantModal()">&times;</button>
            </div>
            <div class="modal-body" id="modal-plant-details">
                <!-- Plant details will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        let allPlants = <?php echo json_encode($plants, 15, 512) ?>;
        let filteredPlants = [...allPlants];
        let currentPage = 1;
        let perPage = 20;

        function groupUsesByIllness(uses) {
            return uses.reduce((groups, use) => {
                const illness = (use.medicinal_use || 'Other').trim() || 'Other';
                const key = illness.toLowerCase();
                if (!groups[key]) {
                    groups[key] = { illness, items: [] };
                }
                groups[key].items.push(use);
                return groups;
            }, {});
        }

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            populateFilters();
            document.getElementById('per-page').addEventListener('change', function() {
                const value = this.value;
                perPage = value === 'all' ? filteredPlants.length : Number(value);
                currentPage = 1;
                renderPlants(filteredPlants);
                updatePagination();
                updateResultsCount();
            });

            renderPlants(filteredPlants);
            updateResultsCount();
            updatePagination();

            // Add event listeners
            document.getElementById('plant-search').addEventListener('input', filterPlants);
            document.getElementById('family-filter').addEventListener('change', filterPlants);
            document.getElementById('region-filter').addEventListener('change', filterPlants);
            document.getElementById('province-filter').addEventListener('change', filterPlants);
            document.getElementById('sort-filter').addEventListener('change', filterPlants);
            document.getElementById('clear-filters').addEventListener('click', clearFilters);
        });

        function normalizeName(value) {
            if (!value) return '';
            const cleaned = value.toString().trim();
            const invalidValues = ['\\N', '\\n', 'N', 'n', 'null', 'NULL', 'None', '-'];
            if (invalidValues.includes(cleaned)) return '';
            return cleaned;
        }

        function getDisplayName(plant) {
            return normalizeName(plant.common_name) || normalizeName(plant.local_name) || normalizeName(plant.scientific_name);
        }

        function populateFilters() {
            // Populate family filter
            const families = [...new Set(allPlants.map(p => normalizeName(p.family)).filter(f => f))].sort();
            const familySelect = document.getElementById('family-filter');
            families.forEach(family => {
                const option = document.createElement('option');
                option.value = family;
                option.textContent = family;
                familySelect.appendChild(option);
            });

            // Populate region filter
            const regions = [...new Set(allPlants.flatMap(p => p.regions ? p.regions.split(',').map(r => normalizeName(r)).filter(r => r) : []).filter(r => r))].sort();
            const regionSelect = document.getElementById('region-filter');
            regions.forEach(region => {
                const option = document.createElement('option');
                option.value = region;
                option.textContent = region;
                regionSelect.appendChild(option);
            });

            // Populate province filter
            const provinces = [...new Set(allPlants.flatMap(p => p.provinces ? p.provinces.split(',').map(r => normalizeName(r)).filter(r => r) : []).filter(r => r))].sort();
            const provinceSelect = document.getElementById('province-filter');
            provinces.forEach(province => {
                const option = document.createElement('option');
                option.value = province;
                option.textContent = province;
                provinceSelect.appendChild(option);
            });
        }

        function filterPlants() {
            const searchTerm = document.getElementById('plant-search').value.toLowerCase();
            const familyFilter = document.getElementById('family-filter').value;
            const regionFilter = document.getElementById('region-filter').value;
            const provinceFilter = document.getElementById('province-filter').value;

            filteredPlants = allPlants.filter(plant => {
                // Search filter
                const searchableText = [
                    normalizeName(plant.common_name),
                    normalizeName(plant.scientific_name),
                    normalizeName(plant.family),
                    normalizeName(plant.local_name),
                    normalizeName(plant.habit),
                    getDisplayName(plant)
                ].filter(Boolean).join(' ').toLowerCase();

                if (searchTerm && !searchableText.includes(searchTerm)) {
                    return false;
                }

                // Family filter
                if (familyFilter && normalizeName(plant.family) !== familyFilter) {
                    return false;
                }

                // Region filter
                if (regionFilter) {
                    const plantRegions = normalizeName(plant.regions).toLowerCase();
                    if (!plantRegions.includes(regionFilter.toLowerCase())) {
                        return false;
                    }
                }

                // Province filter
                if (provinceFilter) {
                    const plantProvinces = normalizeName(plant.provinces).toLowerCase();
                    if (!plantProvinces.includes(provinceFilter.toLowerCase())) {
                        return false;
                    }
                }

                return true;
            });

            // Sort filtered results
            const sortFilter = document.getElementById('sort-filter').value;
            const normalizeNameSort = (plant) => getDisplayName(plant).toLowerCase();

            filteredPlants.sort((a, b) => {
                switch (sortFilter) {
                    case 'name_asc':
                        return normalizeNameSort(a).localeCompare(normalizeNameSort(b), undefined, { numeric: true, sensitivity: 'base' });
                    case 'name_desc':
                        return normalizeNameSort(b).localeCompare(normalizeNameSort(a), undefined, { numeric: true, sensitivity: 'base' });
                    case 'uses_asc':
                        return a.uses.length - b.uses.length;
                    case 'uses_desc':
                        return b.uses.length - a.uses.length;
                    default:
                        return 0;
                }
            });

            currentPage = 1;
            const perPageValue = document.getElementById('per-page').value;
            perPage = perPageValue === 'all' ? filteredPlants.length : Number(perPageValue);

            renderPlants(filteredPlants);
            updateResultsCount();
            updatePagination();
        }

        function renderPlants(plants) {
            const grid = document.getElementById('plants-grid');
            grid.innerHTML = '';

            if (plants.length === 0) {
                grid.innerHTML = `
                    <div class="no-results">
                                <p>No plants found matching your criteria.</p>
                                <button type="button" onclick="clearFilters()" class="btn-clear">Clear Filters</button>
                            </div>
                `;
                return;
            }

            const startIndex = (currentPage - 1) * perPage;
            const pagedPlants = perPage === filteredPlants.length ? plants : plants.slice(startIndex, startIndex + perPage);

            pagedPlants.forEach(plant => {
                const card = document.createElement('div');
                card.className = 'plant-card';
                card.setAttribute('data-plant-id', plant.id);
                card.onclick = () => openPlantModal(plant.id);

                card.innerHTML = `
                    <div class="plant-header">
                        <h3>${getDisplayName(plant)}</h3>
                        ${normalizeName(plant.scientific_name) && getDisplayName(plant) !== normalizeName(plant.scientific_name) ? `<p class="scientific-name">${normalizeName(plant.scientific_name)}</p>` : ''}
                    </div>
                    ${plant.family ? `<p class="plant-family">${normalizeName(plant.family)}</p>` : ''}
                    ${plant.uses && plant.uses.length > 0 ? `<p class="plant-uses-count">${plant.uses.length} medicinal use${plant.uses.length > 1 ? 's' : ''}</p>` : ''}
                `;

                grid.appendChild(card);
            });

            updatePagination();
        }

        function updateResultsCount() {
            const countElement = document.getElementById('results-count');
            const totalItems = filteredPlants.length;
            const totalPages = perPage === 0 || perPage >= totalItems ? 1 : Math.ceil(totalItems / perPage);
            const start = totalItems === 0 ? 0 : (currentPage - 1) * perPage + 1;
            const end = perPage === filteredPlants.length ? totalItems : Math.min(totalItems, currentPage * perPage);
            countElement.textContent = `Showing ${start}-${end} of ${totalItems} plants (Page ${currentPage} of ${totalPages})`;
        }

        function updatePagination() {
            const pagination = document.getElementById('pagination-controls');
            const totalItems = filteredPlants.length;
            const totalPages = perPage === filteredPlants.length ? 1 : Math.max(1, Math.ceil(totalItems / perPage));

            if (totalPages <= 1) {
                pagination.innerHTML = '';
                return;
            }

            let controls = `
                <button type="button" class="btn-page-nav" ${currentPage === 1 ? 'disabled' : ''} onclick="goToPage(${currentPage - 1})">← Previous</button>
            `;

            for (let i = 1; i <= totalPages; i++) {
                controls += `
                    <button type="button" class="${i === currentPage ? 'active-page' : ''}" onclick="goToPage(${i})">${i}</button>
                `;
            }

            controls += `<button type="button" class="btn-page-nav" ${currentPage === totalPages ? 'disabled' : ''} onclick="goToPage(${currentPage + 1})">Next →</button>`;

            pagination.innerHTML = controls;
        }

        function goToPage(page) {
            const totalItems = filteredPlants.length;
            const totalPages = perPage === filteredPlants.length ? 1 : Math.max(1, Math.ceil(totalItems / perPage));
            if (page < 1 || page > totalPages) {
                return;
            }
            currentPage = page;
            renderPlants(filteredPlants);
            updateResultsCount();
        }

        function clearFilters() {
            document.getElementById('plant-search').value = '';
            document.getElementById('family-filter').value = '';
            document.getElementById('region-filter').value = '';
            document.getElementById('province-filter').value = '';
            document.getElementById('sort-filter').value = '';
            document.getElementById('per-page').value = '10';
            perPage = 10;
            currentPage = 1;
            filterPlants();
        }

        function openPlantModal(plantId) {
            const plant = allPlants.find(p => p.id == plantId);
            if (!plant) return;

            // Update modal content
            document.getElementById('modal-plant-name').textContent = getDisplayName(plant);

            let detailsHtml = '';

            // --- PLANT IDENTIFICATION SECTION ---
            if (plant.scientific_name) {
                detailsHtml += `<p><strong>Scientific Name:</strong> <em>${plant.scientific_name}</em></p>`;
            }

            if (plant.family) {
                detailsHtml += `<p><strong>Family:</strong> ${plant.family}</p>`;
            }

            if (plant.local_name && plant.local_name !== getDisplayName(plant)) {
                detailsHtml += `<p><strong>Local Name:</strong> ${plant.local_name}</p>`;
            }

            if (plant.habit) {
                detailsHtml += `<p><strong>Habit:</strong> ${plant.habit}</p>`;
            }

            if (plant.regions) {
                detailsHtml += `<p><strong>Regions:</strong> ${plant.regions}</p>`;
            }

            if (plant.provinces) {
                detailsHtml += `<p><strong>Provinces:</strong> ${plant.provinces}</p>`;
            }

            // --- MEDICINAL USES SECTION ---
            if (plant.uses && plant.uses.length > 0) {
                const groupedUses = groupUsesByIllness(plant.uses);
                const groupKeys = Object.keys(groupedUses);

                detailsHtml += `<h3>Medicinal Uses & Benefits</h3>`;
                detailsHtml += `<div class="uses-accordion">`;
                detailsHtml += `<p class="use-summary">📋 ${plant.uses.length} medicinal use${plant.uses.length > 1 ? 's' : ''} across ${groupKeys.length} condition${groupKeys.length > 1 ? 's' : ''}</p>`;

                groupKeys.forEach((key, index) => {
                    const group = groupedUses[key];
                    detailsHtml += `
                        <div class="use-category">
                            <button type="button" class="use-category-header" aria-expanded="${index === 0 ? 'true' : 'false'}">
                                <span>${group.illness}</span>
                                <span class="category-count">${group.items.length} use${group.items.length > 1 ? 's' : ''}</span>
                            </button>
                            <div class="use-category-panel${index === 0 ? ' expanded' : ''}">
                                <ul>
                    `;

                    group.items.forEach(use => {
                        const useDescription = `For ${group.illness}: ${use.medicinal_use}`;
                        detailsHtml += `<li>`;
                        detailsHtml += `<strong>🌿 ${use.medicinal_use}</strong>`;
                        if (use.part_used) detailsHtml += `<br><small><strong>Part Used:</strong> ${use.part_used}</small>`;
                        if (use.preparation) detailsHtml += `<br><small><strong>Preparation:</strong> ${use.preparation}</small>`;
                        if (use.direction) detailsHtml += `<br><small><strong>Direction/Dosage:</strong> ${use.direction}</small>`;
                        const escapedPlantName = getDisplayName(plant).replace(/'/g, "\\'");
                        const escapedIllness = group.illness.replace(/'/g, "\\'");
                        const escapedUse = use.medicinal_use.replace(/'/g, "\\'");
                        detailsHtml += `<br><button type="button" class="btn-track-use" onclick="trackIntakeForUse('${escapedPlantName}', '${escapedIllness}', '${escapedUse}')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 5v14"></path>
                                <path d="M5 12h14"></path>
                            </svg>
                            Track for ${group.illness}
                        </button>`;
                        detailsHtml += `</li>`;
                    });

                    detailsHtml += `
                                </ul>
                            </div>
                        </div>
                    `;
                });

                detailsHtml += `</div>`;
            }

            // Add action buttons
            detailsHtml += `
                <div class="modal-actions">
                </div>
            `;

            document.getElementById('modal-plant-details').innerHTML = detailsHtml;

            document.querySelectorAll('.use-category-header').forEach(header => {
                header.addEventListener('click', () => {
                    const panel = header.nextElementSibling;
                    const expanded = header.getAttribute('aria-expanded') === 'true';
                    header.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                    panel.classList.toggle('expanded', !expanded);
                });
            });

            // Show modal
            document.getElementById('plant-modal').classList.add('modal-active');
            document.body.style.overflow = 'hidden';
        }

        function closePlantModal() {
            document.getElementById('plant-modal').classList.remove('modal-active');
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('plant-modal');
            if (event.target === modal || event.target.classList.contains('modal-overlay')) {
                closePlantModal();
            }
        }

        // Close modal on escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closePlantModal();
            }
        });

        let pendingTrackIntent = null;

        function openTrackConfirmation(plantName, illness, use) {
            const herb = (plantName || '').trim();
            const useValue = (use || '').trim();
            const illnessValue = (illness || '').trim();

            if (!herb) {
                return;
            }

            pendingTrackIntent = { herb, illnessValue, useValue };
            const message = illnessValue
                ? `Start tracking ${herb} for “${illnessValue}” in your intake record?`
                : `Start tracking ${herb} in your intake record?`;

            document.getElementById('track-confirm-message').textContent = message;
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
            if (pendingTrackIntent.illnessValue) {
                sessionStorage.setItem('intakeIllness', pendingTrackIntent.illnessValue);
            }
            if (pendingTrackIntent.useValue) {
                sessionStorage.setItem('intakeUse', pendingTrackIntent.useValue);
            }

            closeTrackConfirmation();
            window.location.href = '<?php echo e(route("herbal-intake")); ?>';
        }

        // Track intake for specific use/illness
        function trackIntakeForUse(plantName, illness, use) {
            openTrackConfirmation(plantName, illness, use);
        }

        // Helper to escape HTML special characters
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }

    </script>

    <div id="track-confirm-modal" class="modal">
        <div class="modal-overlay" id="track-confirm-overlay" onclick="closeTrackConfirmation()"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Confirm tracking</h2>
                <button type="button" class="modal-close" id="track-confirm-close" aria-label="Close confirmation modal" onclick="closeTrackConfirmation()">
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
                <button type="button" class="btn btn-ghost" id="track-confirm-cancel" onclick="closeTrackConfirmation()">Cancel</button>
                <button type="button" class="btn btn-primary" id="track-confirm-continue" onclick="confirmTrackIntent()">Continue</button>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.herbguard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/plants/index.blade.php ENDPATH**/ ?>