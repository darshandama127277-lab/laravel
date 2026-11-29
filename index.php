<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Database.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'TrainerValidator.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'TrainerRepository.php';

use App\Database;
use App\TrainerRepository;
use App\TrainerValidator;

$initialState = [
    'trainers' => [],
    'stats' => [
        'total_trainers' => 0,
        'active_trainers' => 0,
        'specialisations_count' => 0,
        'avg_experience' => 0,
        'total_monthly_payroll' => 0,
        'salaried_count' => 0,
        'fee_based_count' => 0,
    ],
    'specialisations' => TrainerValidator::DEFAULT_SPECIALISATIONS,
    'defaultSpecialisations' => TrainerValidator::DEFAULT_SPECIALISATIONS,
    'bootError' => null,
];

try {
    $pdo = Database::connect();
    $repo = new TrainerRepository($pdo);
    $listed = $repo->list([]);
    $initialState['trainers'] = $listed['trainers'];
    $initialState['stats'] = $listed['stats'];
    $initialState['specialisations'] = $listed['specialisations'];
} catch (Throwable $e) {
    error_log('Portal bootstrap error: ' . $e->getMessage());
    $initialState['bootError'] = 'Unable to connect to the trainer database.';
}

$encodedState = json_encode(
    $initialState,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IronPulse Gym — Trainer Management Portal</title>
    <link rel="stylesheet" href="./assets/css/styles.css">
</head>
<body>
    <div class="app-shell">
        <!-- Top Header -->
        <header class="portal-header">
            <div class="container header-inner">
                <div class="brand-group">
                    <div class="brand-mark" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6.5 6.5v11M17.5 6.5v11M3 9v6M21 9v6M6.5 12h11"/>
                        </svg>
                    </div>
                    <div>
                        <div class="brand-eyebrow">IronPulse Athletic Club</div>
                        <h1 class="brand-title">Gym Trainer Management Portal</h1>
                    </div>
                </div>
                <div class="header-actions">
                    <button type="button" id="btn-add-trainer" class="btn btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                        <span>Add Trainer</span>
                    </button>
                </div>
            </div>
        </header>

        <main class="container main-content">
            <!-- Summary Metrics -->
            <section class="stats-grid" aria-label="Gym trainer overview metrics">
                <article class="stat-card">
                    <div class="stat-label">Total Trainers</div>
                    <div class="stat-value" id="stat-total-trainers">0</div>
                    <div class="stat-sub" id="stat-active-sub">0 active on roster</div>
                </article>
                <article class="stat-card">
                    <div class="stat-label">Specialisations</div>
                    <div class="stat-value" id="stat-specialisations">0</div>
                    <div class="stat-sub">Coaching disciplines</div>
                </article>
                <article class="stat-card">
                    <div class="stat-label">Avg. Experience</div>
                    <div class="stat-value" id="stat-avg-exp">0 yrs</div>
                    <div class="stat-sub">Combined floor tenure</div>
                </article>
                <article class="stat-card">
                    <div class="stat-label">Monthly Payroll &amp; Fees</div>
                    <div class="stat-value" id="stat-monthly-payroll">₹0</div>
                    <div class="stat-sub" id="stat-comp-breakdown">0 salaried · 0 fee-based</div>
                </article>
            </section>

            <!-- Search & Filter Bar -->
            <section class="toolbar-card" aria-label="Search and filter trainers">
                <div class="toolbar-row">
                    <div class="search-field-wrap">
                        <label for="search-name" class="sr-only">Search by trainer name</label>
                        <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input
                            type="search"
                            id="search-name"
                            class="form-control search-input"
                            placeholder="Search trainers by name..."
                            autocomplete="off"
                        >
                        <button type="button" id="btn-clear-search" class="clear-search-btn hidden" aria-label="Clear search">&times;</button>
                    </div>

                    <div class="filter-controls">
                        <div class="filter-group">
                            <label for="filter-specialisation" class="filter-label">Specialisation</label>
                            <select id="filter-specialisation" class="form-control">
                                <option value="all">All Specialisations</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="filter-experience" class="filter-label">Experience</label>
                            <select id="filter-experience" class="form-control">
                                <option value="all">All Experience</option>
                                <option value="0-2">0 – 2 Years (Junior)</option>
                                <option value="3-5">3 – 5 Years (Mid-Level)</option>
                                <option value="6-10">6 – 10 Years (Senior)</option>
                                <option value="10+">10+ Years (Master)</option>
                            </select>
                        </div>

                        <div class="filter-group filter-group-compact">
                            <label for="filter-min-exp" class="filter-label">Min Yrs</label>
                            <input
                                type="number"
                                id="filter-min-exp"
                                class="form-control"
                                min="0"
                                max="60"
                                step="0.5"
                                placeholder="Any"
                            >
                        </div>

                        <div class="filter-group">
                            <label for="sort-by" class="filter-label">Sort By</label>
                            <select id="sort-by" class="form-control">
                                <option value="name_asc">Name (A – Z)</option>
                                <option value="name_desc">Name (Z – A)</option>
                                <option value="exp_desc">Experience (High – Low)</option>
                                <option value="exp_asc">Experience (Low – High)</option>
                                <option value="amount_desc">Monthly Pay (High – Low)</option>
                                <option value="amount_asc">Monthly Pay (Low – High)</option>
                                <option value="recent">Recently Added</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="toolbar-meta">
                    <div class="results-summary" id="results-summary">Showing 0 trainers</div>
                    <div class="toolbar-right-actions">
                        <button type="button" id="btn-reset-filters" class="btn btn-ghost btn-sm hidden">Reset Filters</button>
                        <div class="view-toggle" role="group" aria-label="Directory layout view">
                            <button type="button" id="view-table-btn" class="view-toggle-btn active" aria-pressed="true" title="Table View">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18M3 12h18M3 18h18"/>
                                </svg>
                                <span>Table</span>
                            </button>
                            <button type="button" id="view-cards-btn" class="view-toggle-btn" aria-pressed="false" title="Card View">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                                </svg>
                                <span>Cards</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Trainer Directory Container -->
            <section class="directory-section" aria-label="Trainer records">
                <div id="loading-bar" class="loading-bar hidden" aria-hidden="true"></div>

                <!-- Table View -->
                <div id="table-view-wrap" class="table-card">
                    <div class="table-responsive">
                        <table class="trainer-table">
                            <thead>
                                <tr>
                                    <th>Trainer</th>
                                    <th>Contact Details</th>
                                    <th>Specialisation</th>
                                    <th>Experience</th>
                                    <th>Working Hours</th>
                                    <th>Monthly Salary / Fee</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="trainer-table-body"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Card Grid View -->
                <div id="cards-view-wrap" class="cards-grid hidden"></div>

                <!-- Empty State -->
                <div id="empty-state" class="empty-state hidden">
                    <div class="empty-state-icon" aria-hidden="true">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <h2 id="empty-state-title">No trainers found</h2>
                    <p id="empty-state-desc">Try adjusting your search query or filters to find matching trainers.</p>
                    <div class="empty-state-actions">
                        <button type="button" id="btn-empty-reset" class="btn btn-secondary">Clear Search &amp; Filters</button>
                        <button type="button" id="btn-empty-add" class="btn btn-primary">Add New Trainer</button>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Add / Edit Trainer Modal -->
    <div id="trainer-form-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="form-modal-title">
        <div class="modal-panel modal-lg">
            <div class="modal-header">
                <div>
                    <h2 id="form-modal-title" class="modal-title">Add New Trainer</h2>
                    <p id="form-modal-subtitle" class="modal-subtitle">Enter the trainer's profile, working schedule, and monthly compensation.</p>
                </div>
                <button type="button" class="icon-close-btn" data-close-modal="trainer-form-modal" aria-label="Close modal">&times;</button>
            </div>

            <form id="trainer-form" novalidate>
                <input type="hidden" id="trainer-id" name="id" value="">

                <div class="modal-body">
                    <div id="form-alert-banner" class="form-alert hidden" role="alert"></div>

                    <div class="form-section">
                        <h3 class="form-section-title">1. Identity &amp; Status</h3>
                        <div class="form-grid-2">
                            <div class="field-wrap">
                                <label for="field-full-name" class="field-label">Trainer Name <span class="req">*</span></label>
                                <input type="text" id="field-full-name" name="full_name" class="form-control" maxlength="100" placeholder="e.g. Marcus Vance" required>
                                <div class="field-error" id="error-full_name"></div>
                            </div>

                            <div class="field-wrap">
                                <label for="field-status" class="field-label">Roster Status <span class="req">*</span></label>
                                <select id="field-status" name="status" class="form-control">
                                    <option value="active">Active</option>
                                    <option value="on_leave">On Leave</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                                <div class="field-error" id="error-status"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title">2. Contact Details</h3>
                        <div class="form-grid-2">
                            <div class="field-wrap">
                                <label for="field-phone" class="field-label">Phone Number <span class="req">*</span></label>
                                <input type="tel" id="field-phone" name="phone" class="form-control" maxlength="25" placeholder="e.g. +1 (555) 234-8910" required>
                                <div class="field-error" id="error-phone"></div>
                            </div>

                            <div class="field-wrap">
                                <label for="field-email" class="field-label">Email Address <span class="req">*</span></label>
                                <input type="email" id="field-email" name="email" class="form-control" maxlength="150" placeholder="e.g. marcus@ironpulse.gym" required>
                                <div class="field-error" id="error-email"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title">3. Specialisation &amp; Experience</h3>
                        <div class="form-grid-2">
                            <div class="field-wrap">
                                <label for="field-specialisation-select" class="field-label">Specialisation <span class="req">*</span></label>
                                <select id="field-specialisation-select" class="form-control" required>
                                    <option value="">Select specialisation...</option>
                                </select>
                                <input
                                    type="text"
                                    id="field-specialisation-custom"
                                    class="form-control custom-spec-input hidden"
                                    maxlength="80"
                                    placeholder="Enter custom specialisation..."
                                >
                                <div class="field-error" id="error-specialisation"></div>
                            </div>

                            <div class="field-wrap">
                                <label for="field-experience" class="field-label">Experience (Years) <span class="req">*</span></label>
                                <input type="number" id="field-experience" name="experience_years" class="form-control" min="0" max="60" step="0.5" placeholder="e.g. 5 or 4.5" required>
                                <div class="field-error" id="error-experience_years"></div>
                            </div>
                        </div>

                        <div class="field-wrap mt-sm">
                            <label for="field-certifications" class="field-label">Certifications <span class="optional-tag">(Optional)</span></label>
                            <input type="text" id="field-certifications" name="certifications" class="form-control" maxlength="255" placeholder="e.g. NSCA-CSCS, NASM-CPT, CPR/AED">
                            <div class="field-error" id="error-certifications"></div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="section-header-inline">
                            <h3 class="form-section-title">4. Working Hours</h3>
                            <span id="shift-preview-pill" class="shift-preview-pill">0 hrs/week</span>
                        </div>
                        <div class="form-grid-2">
                            <div class="field-wrap">
                                <label for="field-shift-start" class="field-label">Shift Start Time <span class="req">*</span></label>
                                <input type="time" id="field-shift-start" name="shift_start" class="form-control" required>
                                <div class="field-error" id="error-shift_start"></div>
                            </div>

                            <div class="field-wrap">
                                <label for="field-shift-end" class="field-label">Shift End Time <span class="req">*</span></label>
                                <input type="time" id="field-shift-end" name="shift_end" class="form-control" required>
                                <div class="field-error" id="error-shift_end"></div>
                            </div>
                        </div>

                        <div class="field-wrap mt-sm">
                            <div class="days-header-row">
                                <span class="field-label">Working Days <span class="req">*</span></span>
                                <div class="day-presets">
                                    <button type="button" class="preset-chip" data-days="Mon,Tue,Wed,Thu,Fri">Mon–Fri</button>
                                    <button type="button" class="preset-chip" data-days="Mon,Tue,Wed,Thu,Fri,Sat">Mon–Sat</button>
                                    <button type="button" class="preset-chip" data-days="Tue,Wed,Thu,Fri,Sat,Sun">Tue–Sun</button>
                                    <button type="button" class="preset-chip" data-days="Sat,Sun">Weekends</button>
                                </div>
                            </div>
                            <div class="days-selector" id="days-selector" role="group" aria-label="Working days">
                                <label class="day-pill"><input type="checkbox" name="working_days[]" value="Mon"><span>Mon</span></label>
                                <label class="day-pill"><input type="checkbox" name="working_days[]" value="Tue"><span>Tue</span></label>
                                <label class="day-pill"><input type="checkbox" name="working_days[]" value="Wed"><span>Wed</span></label>
                                <label class="day-pill"><input type="checkbox" name="working_days[]" value="Thu"><span>Thu</span></label>
                                <label class="day-pill"><input type="checkbox" name="working_days[]" value="Fri"><span>Fri</span></label>
                                <label class="day-pill"><input type="checkbox" name="working_days[]" value="Sat"><span>Sat</span></label>
                                <label class="day-pill"><input type="checkbox" name="working_days[]" value="Sun"><span>Sun</span></label>
                            </div>
                            <div class="field-error" id="error-working_days"></div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title">5. Monthly Salary or Fee</h3>
                        <div class="form-grid-2">
                            <div class="field-wrap">
                                <span class="field-label">Compensation Model <span class="req">*</span></span>
                                <div class="segmented-control" role="radiogroup" aria-label="Compensation model">
                                    <label class="segment-option">
                                        <input type="radio" name="compensation_type" value="salary" checked>
                                        <span>Monthly Salary</span>
                                    </label>
                                    <label class="segment-option">
                                        <input type="radio" name="compensation_type" value="fee">
                                        <span>Monthly Fee</span>
                                    </label>
                                </div>
                                <div class="field-error" id="error-compensation_type"></div>
                            </div>

                            <div class="field-wrap">
                                <label for="field-monthly-amount" class="field-label">Monthly Amount (INR) <span class="req">*</span></label>
                                <div class="currency-input-wrap">
                                    <span class="currency-prefix">₹</span>
                                    <input type="number" id="field-monthly-amount" name="monthly_amount" class="form-control currency-input" min="1" max="10000000" step="0.01" placeholder="e.g. 38000" required>
                                </div>
                                <div class="field-error" id="error-monthly_amount"></div>
                            </div>
                        </div>

                        <div class="field-wrap mt-sm">
                            <label for="field-notes" class="field-label">Notes <span class="optional-tag">(Optional)</span></label>
                            <textarea id="field-notes" name="notes" class="form-control" rows="2" maxlength="1000" placeholder="Floor responsibilities, assigned classes, or scheduling preferences..."></textarea>
                            <div class="field-error" id="error-notes"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-close-modal="trainer-form-modal">Cancel</button>
                    <button type="submit" id="btn-save-trainer" class="btn btn-primary">Save Trainer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Trainer Profile Modal -->
    <div id="trainer-view-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="view-modal-name">
        <div class="modal-panel modal-md">
            <div class="modal-header">
                <div class="view-header-identity">
                    <div id="view-avatar" class="avatar-lg">MV</div>
                    <div>
                        <div class="view-title-row">
                            <h2 id="view-modal-name" class="modal-title">Trainer Name</h2>
                            <span id="view-status-badge" class="status-badge">Active</span>
                        </div>
                        <p id="view-specialisation" class="modal-subtitle">Specialisation</p>
                    </div>
                </div>
                <button type="button" class="icon-close-btn" data-close-modal="trainer-view-modal" aria-label="Close modal">&times;</button>
            </div>

            <div class="modal-body" id="view-modal-body"></div>

            <div class="modal-footer modal-footer-split">
                <button type="button" id="btn-view-delete" class="btn btn-danger-outline">Delete</button>
                <div class="footer-right-group">
                    <button type="button" class="btn btn-secondary" data-close-modal="trainer-view-modal">Close</button>
                    <button type="button" id="btn-view-edit" class="btn btn-primary">Edit Trainer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-confirm-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
        <div class="modal-panel modal-sm">
            <div class="modal-header">
                <h2 id="delete-modal-title" class="modal-title">Delete Trainer Record</h2>
                <button type="button" class="icon-close-btn" data-close-modal="delete-confirm-modal" aria-label="Close modal">&times;</button>
            </div>
            <div class="modal-body">
                <p class="delete-warning-text">
                    Are you sure you want to remove <strong id="delete-trainer-name">this trainer</strong> from the gym roster? This action cannot be undone.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="delete-confirm-modal">Cancel</button>
                <button type="button" id="btn-confirm-delete" class="btn btn-danger">Delete Trainer</button>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

    <script>
        window.__INITIAL_STATE__ = <?php echo $encodedState ?: '{}'; ?>;
    </script>
    <script type="module" src="./assets/js/app.js"></script>
</body>
</html>
