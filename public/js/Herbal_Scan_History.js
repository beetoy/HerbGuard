/**
 * Herbal Scan History - Displays past plant scans
 * Fetches data from the database via API
 */

let allScans = [];
let currentPage = 1;
let totalPages = 1;
const itemsPerPage = 20;
let currentFilterType = 'all'; // 'all', 'found', 'not-found'
let pendingDeleteScanId = null;

/**
 * Initialize the scan history page
 */
document.addEventListener('DOMContentLoaded', function () {
    initializeEventListeners();
    loadScanHistory();
});

/**
 * Set up event listeners
 */
function initializeEventListeners() {
    const searchInput = document.getElementById('scan-search');
    const filterSelect = document.getElementById('scan-filter');
    const prevBtn = document.getElementById('prev-page-btn');
    const nextBtn = document.getElementById('next-page-btn');

    if (searchInput) {
        searchInput.addEventListener('input', handleSearch);
    }

    if (filterSelect) {
        filterSelect.addEventListener('change', handleFilterChange);
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', previousPage);
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', nextPage);
    }

    const deleteCancelBtn = document.getElementById('delete-scan-cancel-btn');
    const deleteCloseBtn = document.getElementById('delete-scan-close-btn');
    const deleteConfirmBtn = document.getElementById('delete-scan-confirm-btn');
    const deleteModal = document.getElementById('delete-scan-modal');

    if (deleteCancelBtn) deleteCancelBtn.addEventListener('click', closeDeleteScanModal);
    if (deleteCloseBtn) deleteCloseBtn.addEventListener('click', closeDeleteScanModal);
    if (deleteConfirmBtn) deleteConfirmBtn.addEventListener('click', confirmDeleteScan);
    if (deleteModal) {
        deleteModal.addEventListener('click', function (event) {
            if (event.target === deleteModal || event.target.classList.contains('modal-overlay')) {
                closeDeleteScanModal();
            }
        });
    }
}

/**
 * Load scan history from API
 */
function loadScanHistory(page = 1) {
    const loadingEl = document.getElementById('scan-history-loading');
    const historyContainer = document.getElementById('scan-history-container');
    const paginationContainer = document.querySelector('.pagination-container');

    if (loadingEl) {
        loadingEl.style.display = 'flex';
    }
    if (historyContainer) {
        historyContainer.style.opacity = '0.6';
        historyContainer.style.pointerEvents = 'none';
    }

    fetch(`/api/herbal-scanner/scans?page=${page}&limit=${itemsPerPage}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                allScans = dedupeScans(data.data);
                currentPage = data.pagination.current_page;
                totalPages = data.pagination.last_page;

                renderScanHistory(allScans);
                updatePaginationInfo();
            } else {
                showEmptyState('Failed to load scan history');
            }

            if (loadingEl) {
                loadingEl.style.display = 'none';
            }
            if (historyContainer) {
                historyContainer.style.opacity = '1';
                historyContainer.style.pointerEvents = 'auto';
            }
        })
        .catch(error => {
            console.error('Error loading scan history:', error);
            showEmptyState('Error loading scan history. Please try again.');

            if (loadingEl) {
                loadingEl.style.display = 'none';
            }
            if (historyContainer) {
                historyContainer.style.opacity = '1';
                historyContainer.style.pointerEvents = 'auto';
            }
        });
}

/**
 * Render scan history
 */
function renderScanHistory(scans) {
    const historyContainer = document.getElementById('scan-history-container');
    const paginationContainer = document.querySelector('.pagination-container');

    if (!historyContainer) return;

    if (scans.length === 0) {
        showEmptyState('No scans found');
        if (paginationContainer) {
            paginationContainer.style.display = 'none';
        }
        return;
    }

    // Apply current filters
    let filteredScans = applyFilters(scans);

    if (filteredScans.length === 0) {
        showEmptyState('No scans match your filters');
        if (paginationContainer) {
            paginationContainer.style.display = 'none';
        }
        return;
    }

    historyContainer.innerHTML = filteredScans.map(scan => generateScanItemHTML(scan)).join('');
    
    // Show pagination if there are multiple pages
    if (paginationContainer && totalPages > 1) {
        paginationContainer.style.display = 'flex';
    }
}

/**
 * Apply current filters to scans
 */
function applyFilters(scans) {
    let filtered = scans;

    // Apply found/not-found filter
    if (currentFilterType === 'found') {
        filtered = filtered.filter(scan => scan.found_in_database);
    } else if (currentFilterType === 'not-found') {
        filtered = filtered.filter(scan => !scan.found_in_database);
    }

    // Apply search filter
    const searchTerm = document.getElementById('scan-search')?.value.toLowerCase() || '';
    if (searchTerm) {
        filtered = filtered.filter(scan =>
            scan.scanned_name.toLowerCase().includes(searchTerm) ||
            (scan.scientific_name && scan.scientific_name.toLowerCase().includes(searchTerm)) ||
            (scan.medicinal_use && scan.medicinal_use.toLowerCase().includes(searchTerm))
        );
    }

    return filtered;
}

function dedupeScans(scans) {
    const seen = new Set();
    return scans.filter(scan => {
        const plantId = scan.scan_data?.plant?.id || '';
        const plantName = scan.scan_data?.plant?.common_name || '';
        const key = [
            scan.image_path || '',
            scan.scanned_name || '',
            scan.scientific_name || '',
            scan.medicinal_use || '',
            plantId,
            plantName,
            scan.created_at || ''
        ].join('|');

        if (seen.has(key)) {
            return false;
        }

        seen.add(key);
        return true;
    });
}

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

/**
 * Generate HTML for a single scan item
 */
function generateScanItemHTML(scan) {
    const formattedDate = formatDate(scan.created_at);
    const foundStatus = scan.found_in_database
        ? '<span class="status-badge found">✓ Found in Database</span>'
        : '<span class="status-badge not-found">✗ Not in Database</span>';

    const placeholderImage = '/images/herb_logo.png';
    const imageUrl = scan.image_url || (scan.image_path ? `/${scan.image_path}` : placeholderImage);
    const confidencePercent = Math.round((scan.confidence || 0) * 100);

    let medicinalUseHTML = '';
    if (scan.medicinal_use) {
        medicinalUseHTML = `<div class="scan-medicinal-use">For: <strong>${escapeHtml(scan.medicinal_use)}</strong></div>`;
    }

    return `
        <div class="scan-item">
            <div class="scan-preview">
                <img src="${imageUrl}" alt="${escapeHtml(scan.scanned_name)}" class="scan-image" onerror="if (this.src !== '${placeholderImage}') this.src='${placeholderImage}'">
                <div class="confidence-badge">${confidencePercent}%</div>
            </div>
            <div class="scan-content">
                <div class="scan-header">
                    <h3 class="scan-name">${escapeHtml(scan.scanned_name)}</h3>
                    ${foundStatus}
                </div>
                ${scan.scientific_name ? `<p class="scan-scientific">${escapeHtml(scan.scientific_name)}</p>` : ''}
                ${medicinalUseHTML}
                <div class="scan-meta">
                    <span class="scan-date">📅 ${formattedDate}</span>
                    <span class="scan-confidence">Confidence: ${confidencePercent}%</span>
                </div>
                ${scan.scan_data && scan.scan_data.plant && scan.scan_data.plant.common_name ? `
                    <div class="scan-plant-info">
                        <p><strong>Identified as:</strong> ${escapeHtml(scan.scan_data.plant.common_name)}</p>
                        ${scan.scan_data.plant.family ? `<p><strong>Family:</strong> ${escapeHtml(scan.scan_data.plant.family)}</p>` : ''}
                    </div>
                ` : ''}
            </div>
            <div class="scan-actions">
                <button class="action-btn view-btn" onclick="viewScanDetails('${scan.id}')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    View Details
                </button>
                <button class="action-btn add-btn" onclick="addIntakeFromScan('${scan.id}')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14"></path>
                        <path d="M5 12h14"></path>
                    </svg>
                    Add Intake
                </button>
                <button class="action-btn delete-btn" onclick="deleteScan('${scan.id}')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                    Delete
                </button>
            </div>
        </div>
    `;
}

/**
 * Handle search input
 */
function handleSearch() {
    currentPage = 1;
    renderScanHistory(allScans);
}

/**
 * Handle filter change
 */
function handleFilterChange(e) {
    currentFilterType = e.target.value;
    currentPage = 1;
    renderScanHistory(allScans);
}

/**
 * Show empty state message
 */
function showEmptyState(message) {
    const historyContainer = document.getElementById('scan-history-container');
    if (historyContainer) {
        historyContainer.innerHTML = `
            <div class="empty-state">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="23 4 23 10 17 10"></polyline>
                    <polyline points="1 20 1 14 7 14"></polyline>
                    <path d="M3.51 9a9 9 0 0 1 14.85-3.36M20.49 15a9 9 0 0 1-14.85 3.36"></path>
                </svg>
                <h3>No Scans Yet</h3>
                <p>${message}</p>
                <a href="/herbal-scanner" class="btn-link">Start Scanning</a>
            </div>
        `;
    }
}

/**
 * View scan details (open in modal or new page)
 */
function viewScanDetails(scanId) {
    const scan = allScans.find(s => s.id == scanId);
    if (!scan) return;

    const modal = document.getElementById('scan-details-modal');
    if (!modal) {
        console.log('Scan details:', scan);
        showNotification('Scan details displayed in console');
        return;
    }

    const placeholderImage = '/images/herb_logo.png';
    const imageUrl = scan.image_url || (scan.image_path ? (scan.image_path.startsWith('images/') ? `/${scan.image_path}` : `/scan-images/${scan.id}`) : placeholderImage);
    const confidencePercent = Math.round((scan.confidence || 0) * 100);
    const foundStatus = scan.found_in_database ? 'Found in Database' : 'Not Found in Database';
    const plantInfo = scan.scan_data?.plant || {};

    let detailsHtml = '';
    detailsHtml += `<div class="scan-details-grid">`;
    detailsHtml += `<div class="scan-details-image"><img src="${imageUrl}" alt="${escapeHtml(scan.scanned_name)}" onerror="this.src='${placeholderImage}'"></div>`;
    detailsHtml += `<div class="scan-details-meta">`;
    detailsHtml += `<p><strong>Identified Name:</strong> ${escapeHtml(scan.scanned_name)}</p>`;
    if (scan.scientific_name) {
        detailsHtml += `<p><strong>Scientific Name:</strong> <em>${escapeHtml(scan.scientific_name)}</em></p>`;
    }
    detailsHtml += `<p><strong>Status:</strong> <span class="status-badge ${scan.found_in_database ? 'found' : 'not-found'}">${foundStatus}</span></p>`;
    detailsHtml += `<p><strong>Confidence:</strong> ${confidencePercent}%</p>`;
    detailsHtml += `<p><strong>Date:</strong> ${formatDate(scan.created_at)}</p>`;
    if (scan.medicinal_use) {
        detailsHtml += `<p><strong>Medicinal Use:</strong> ${escapeHtml(scan.medicinal_use)}</p>`;
    }
    if (plantInfo.common_name) {
        detailsHtml += `<p><strong>Plant DB Name:</strong> ${escapeHtml(plantInfo.common_name)}</p>`;
    }
    if (plantInfo.family) {
        detailsHtml += `<p><strong>Family:</strong> ${escapeHtml(plantInfo.family)}</p>`;
    }
    detailsHtml += `</div></div>`;

    const scanData = scan.scan_data || {};
    const plantUses = Array.isArray(plantInfo.uses) ? plantInfo.uses : [];
    const medicinalUses = Array.isArray(scanData.medicinal_uses) ? scanData.medicinal_uses : [];

    if (plantInfo.habit || plantInfo.regions || plantInfo.provinces) {
        detailsHtml += `<div class="scan-details-section"><h3>Plant Details</h3>`;
        if (plantInfo.habit) {
            detailsHtml += `<p><strong>Habit:</strong> ${escapeHtml(plantInfo.habit)}</p>`;
        }
        if (plantInfo.regions) {
            detailsHtml += `<p><strong>Regions:</strong> ${escapeHtml(plantInfo.regions)}</p>`;
        }
        if (plantInfo.provinces) {
            detailsHtml += `<p><strong>Provinces:</strong> ${escapeHtml(plantInfo.provinces)}</p>`;
        }
        detailsHtml += `</div>`;
    }

    if (plantUses.length > 0) {
        const groupedUses = groupUsesByIllness(plantUses);
        const groupKeys = Object.keys(groupedUses);

        detailsHtml += `<div class="scan-details-section"><h3>Medicinal Uses</h3>`;
        detailsHtml += `<div class="uses-accordion">`;
        detailsHtml += `<p class="use-summary">📋 ${plantUses.length} medicinal use${plantUses.length > 1 ? 's' : ''} across ${groupKeys.length} condition${groupKeys.length > 1 ? 's' : ''}</p>`;

        groupKeys.forEach((key, index) => {
            const group = groupedUses[key];
            detailsHtml += `
                <div class="use-category">
                    <button type="button" class="use-category-header" aria-expanded="${index === 0 ? 'true' : 'false'}">
                        <span>${escapeHtml(group.illness)}</span>
                        <span class="category-count">${group.items.length} use${group.items.length > 1 ? 's' : ''}</span>
                    </button>
                    <div class="use-category-panel${index === 0 ? ' expanded' : ''}">
                        <ul>
            `;

            group.items.forEach(use => {
                detailsHtml += `<li>`;
                detailsHtml += `<strong>🌿 ${escapeHtml(use.medicinal_use || group.illness)}</strong>`;
                if (use.part_used) detailsHtml += `<br><small><strong>Part Used:</strong> ${escapeHtml(use.part_used)}</small>`;
                if (use.preparation) detailsHtml += `<br><small><strong>Preparation:</strong> ${escapeHtml(use.preparation)}</small>`;
                if (use.direction) detailsHtml += `<br><small><strong>Direction:</strong> ${escapeHtml(use.direction)}</small>`;
                detailsHtml += `</li>`;
            });

            detailsHtml += `
                        </ul>
                    </div>
                </div>
            `;
        });

        detailsHtml += `</div></div>`;
    }

    if (medicinalUses.length > 0) {
        detailsHtml += `<div class="scan-details-section"><h3>Medicinal Uses Summary</h3><ul class="scan-use-summary">`;
        medicinalUses.forEach(use => {
            detailsHtml += `<li>${escapeHtml(use)}</li>`;
        });
        detailsHtml += `</ul></div>`;
    }

    document.getElementById('modal-scan-name').textContent = scan.scanned_name || 'Scan Details';
    document.getElementById('modal-scan-details').innerHTML = detailsHtml;

    // Setup accordion functionality
    document.querySelectorAll('.use-category-header').forEach(header => {
        header.addEventListener('click', () => {
            const panel = header.nextElementSibling;
            const expanded = header.getAttribute('aria-expanded') === 'true';
            header.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            panel.classList.toggle('expanded', !expanded);
        });
    });

    // Show modal
    modal.classList.add('modal-active');
    document.body.style.overflow = 'hidden';
}

function addIntakeFromScan(scanId) {
    const scan = allScans.find(s => s.id == scanId);
    if (!scan) return;

    const plantName = scan.scan_data?.plant?.common_name || scan.scanned_name || '';
    const medicinalUse = scan.medicinal_use || scan.scan_data?.plant?.uses?.[0]?.medicinal_use || '';

    if (plantName) {
        sessionStorage.setItem('intakePlantName', plantName);
    }

    if (window.herbalIntakeRoute) {
        window.location.href = window.herbalIntakeRoute;
    } else {
        console.error('Herbal intake route not defined');
    }
}

function closeScanModal() {
    const modal = document.getElementById('scan-details-modal');
    if (!modal) return;
    modal.classList.remove('modal-active');
    document.body.style.overflow = 'auto';
}

window.addEventListener('click', function (event) {
    const modal = document.getElementById('scan-details-modal');
    if (!modal) return;
    if (event.target === modal || event.target.classList.contains('modal-overlay')) {
        closeScanModal();
    }
});

window.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        closeScanModal();
    }
});

/**
 * Delete a scan
 */
function deleteScan(scanId) {
    const scan = allScans.find(s => String(s.id) === String(scanId));
    pendingDeleteScanId = scanId;

    const message = document.getElementById('delete-scan-message');
    if (message) {
        const scanName = scan?.scanned_name || 'this scan';
        message.textContent = `Delete ${scanName} from your scan history? This cannot be undone.`;
    }

    openDeleteScanModal();
}

function openDeleteScanModal() {
    const modal = document.getElementById('delete-scan-modal');
    if (!modal) return;
    modal.classList.add('modal-active');
    document.body.style.overflow = 'hidden';
}

function closeDeleteScanModal() {
    const modal = document.getElementById('delete-scan-modal');
    if (!modal) return;
    modal.classList.remove('modal-active');
    document.body.style.overflow = 'auto';
    pendingDeleteScanId = null;
}

function setButtonLoading(button, text, isLoading = true) {
    if (!button) return;
    button.disabled = isLoading;
    button.textContent = text;
}

function confirmDeleteScan() {
    if (!pendingDeleteScanId) return;

    const scanId = pendingDeleteScanId;
    const confirmButton = document.getElementById('delete-scan-confirm-btn');
    const originalText = confirmButton?.textContent || 'Delete Scan';
    setButtonLoading(confirmButton, 'Deleting...');

    fetch(`/api/herbal-scanner/scans/${scanId}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': getCSRFToken(),
            'Accept': 'application/json'
        }
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Scan deleted successfully');
                closeDeleteScanModal();
                // Remove from allScans array
                allScans = allScans.filter(s => s.id != scanId);
                renderScanHistory(allScans);
                updatePaginationInfo();
            } else {
                showNotification('Failed to delete scan', 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting scan:', error);
            showNotification('Error deleting scan', 'error');
        })
        .finally(() => {
            setButtonLoading(confirmButton, originalText, false);
        });
}

/**
 * Update pagination info and buttons
 */
function updatePaginationInfo() {
    const pageInfo = document.getElementById('page-info');
    const prevBtn = document.getElementById('prev-page-btn');
    const nextBtn = document.getElementById('next-page-btn');

    if (pageInfo) {
        pageInfo.textContent = `Page ${currentPage} of ${totalPages}`;
    }

    if (prevBtn) {
        prevBtn.disabled = currentPage === 1;
    }

    if (nextBtn) {
        nextBtn.disabled = currentPage === totalPages;
    }
}

/**
 * Go to previous page
 */
function previousPage() {
    if (currentPage > 1) {
        loadScanHistory(currentPage - 1);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

/**
 * Go to next page
 */
function nextPage() {
    if (currentPage < totalPages) {
        loadScanHistory(currentPage + 1);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

/**
 * Format date string
 */
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

/**
 * Escape HTML special characters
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
 * Get CSRF token
 */
function getCSRFToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

/**
 * Show notification
 */
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <p>${message}</p>
        </div>
    `;

    document.body.appendChild(notification);

    setTimeout(() => notification.classList.add('show'), 10);

    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}
