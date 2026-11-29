import { fetchTrainers, createTrainer, updateTrainer, deleteTrainer } from './api.js';
import { validateTrainerPayload, timeToMinutes } from './validators.js';

const ALL_DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const initial = window.__INITIAL_STATE__ || {};

const state = {
    trainers: Array.isArray(initial.trainers) ? initial.trainers : [],
    stats: initial.stats || {},
    specialisations: Array.isArray(initial.specialisations) ? initial.specialisations : [],
    defaultSpecialisations: Array.isArray(initial.defaultSpecialisations) ? initial.defaultSpecialisations : [],
    filters: {
        search: '',
        specialisation: 'all',
        experience_range: 'all',
        min_experience: '',
        sort: 'name_asc',
    },
    viewMode: 'table',
    activeViewTrainerId: null,
    pendingDeleteTrainerId: null,
    isSubmitting: false,
};

// DOM References
const els = {
    statTotal: document.getElementById('stat-total-trainers'),
    statActiveSub: document.getElementById('stat-active-sub'),
    statSpecs: document.getElementById('stat-specialisations'),
    statAvgExp: document.getElementById('stat-avg-exp'),
    statPayroll: document.getElementById('stat-monthly-payroll'),
    statCompBreakdown: document.getElementById('stat-comp-breakdown'),

    searchInput: document.getElementById('search-name'),
    clearSearchBtn: document.getElementById('btn-clear-search'),
    filterSpec: document.getElementById('filter-specialisation'),
    filterExp: document.getElementById('filter-experience'),
    filterMinExp: document.getElementById('filter-min-exp'),
    sortBy: document.getElementById('sort-by'),
    resetFiltersBtn: document.getElementById('btn-reset-filters'),
    resultsSummary: document.getElementById('results-summary'),

    viewTableBtn: document.getElementById('view-table-btn'),
    viewCardsBtn: document.getElementById('view-cards-btn'),
    tableViewWrap: document.getElementById('table-view-wrap'),
    tableBody: document.getElementById('trainer-table-body'),
    cardsViewWrap: document.getElementById('cards-view-wrap'),
    emptyState: document.getElementById('empty-state'),
    emptyTitle: document.getElementById('empty-state-title'),
    emptyDesc: document.getElementById('empty-state-desc'),
    emptyResetBtn: document.getElementById('btn-empty-reset'),
    emptyAddBtn: document.getElementById('btn-empty-add'),
    loadingBar: document.getElementById('loading-bar'),

    addTrainerBtn: document.getElementById('btn-add-trainer'),

    // Form Modal
    formModal: document.getElementById('trainer-form-modal'),
    form: document.getElementById('trainer-form'),
    formTitle: document.getElementById('form-modal-title'),
    formSubtitle: document.getElementById('form-modal-subtitle'),
    formAlert: document.getElementById('form-alert-banner'),
    trainerIdInput: document.getElementById('trainer-id'),
    fullNameInput: document.getElementById('field-full-name'),
    statusInput: document.getElementById('field-status'),
    phoneInput: document.getElementById('field-phone'),
    emailInput: document.getElementById('field-email'),
    specSelect: document.getElementById('field-specialisation-select'),
    specCustomInput: document.getElementById('field-specialisation-custom'),
    expInput: document.getElementById('field-experience'),
    certInput: document.getElementById('field-certifications'),
    shiftStartInput: document.getElementById('field-shift-start'),
    shiftEndInput: document.getElementById('field-shift-end'),
    daysSelector: document.getElementById('days-selector'),
    shiftPreviewPill: document.getElementById('shift-preview-pill'),
    amountInput: document.getElementById('field-monthly-amount'),
    notesInput: document.getElementById('field-notes'),
    saveBtn: document.getElementById('btn-save-trainer'),

    // View Modal
    viewModal: document.getElementById('trainer-view-modal'),
    viewAvatar: document.getElementById('view-avatar'),
    viewName: document.getElementById('view-modal-name'),
    viewStatusBadge: document.getElementById('view-status-badge'),
    viewSpec: document.getElementById('view-specialisation'),
    viewBody: document.getElementById('view-modal-body'),
    viewEditBtn: document.getElementById('btn-view-edit'),
    viewDeleteBtn: document.getElementById('btn-view-delete'),

    // Delete Modal
    deleteModal: document.getElementById('delete-confirm-modal'),
    deleteTrainerName: document.getElementById('delete-trainer-name'),
    confirmDeleteBtn: document.getElementById('btn-confirm-delete'),

    toastContainer: document.getElementById('toast-container'),
};

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(amount || 0));
}

function formatExperience(years) {
    const num = Number(years || 0);
    const display = Number.isInteger(num) ? String(num) : num.toFixed(1).replace(/\.0$/, '');
    return `${display} ${num === 1 ? 'yr' : 'yrs'}`;
}

function getExperienceLevel(years) {
    const num = Number(years || 0);
    if (num <= 2) return 'Junior';
    if (num <= 5) return 'Mid-Level';
    if (num <= 10) return 'Senior';
    return 'Master';
}

function getStatusLabel(status) {
    if (status === 'on_leave') return 'On Leave';
    if (status === 'inactive') return 'Inactive';
    return 'Active';
}

function getInitials(name) {
    const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'TR';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

function hasActiveFilters() {
    return (
        state.filters.search.trim() !== '' ||
        state.filters.specialisation !== 'all' ||
        state.filters.experience_range !== 'all' ||
        String(state.filters.min_experience).trim() !== ''
    );
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<span>${escapeHtml(message)}</span>`;
    els.toastContainer.appendChild(toast);

    setTimeout(() => {
        toast.remove();
    }, 3600);
}

function renderStats() {
    const s = state.stats || {};
    els.statTotal.textContent = String(s.total_trainers ?? 0);
    els.statActiveSub.textContent = `${s.active_trainers ?? 0} active on roster`;
    els.statSpecs.textContent = String(s.specialisations_count ?? 0);
    els.statAvgExp.textContent = `${Number(s.avg_experience ?? 0).toFixed(1).replace(/\.0$/, '')} yrs`;
    els.statPayroll.textContent = formatCurrency(s.total_monthly_payroll ?? 0);
    els.statCompBreakdown.textContent = `${s.salaried_count ?? 0} salaried · ${s.fee_based_count ?? 0} fee-based`;
}

function renderSpecialisationOptions() {
    const specs = state.specialisations || [];
    const currentFilter = state.filters.specialisation;

    els.filterSpec.innerHTML = '<option value="all">All Specialisations</option>';
    specs.forEach((spec) => {
        const opt = document.createElement('option');
        opt.value = spec;
        opt.textContent = spec;
        els.filterSpec.appendChild(opt);
    });
    if (currentFilter !== 'all' && specs.includes(currentFilter)) {
        els.filterSpec.value = currentFilter;
    } else {
        els.filterSpec.value = 'all';
    }

    const prevFormVal = els.specSelect.value;
    els.specSelect.innerHTML = '<option value="">Select specialisation...</option>';
    specs.forEach((spec) => {
        const opt = document.createElement('option');
        opt.value = spec;
        opt.textContent = spec;
        els.specSelect.appendChild(opt);
    });
    const otherOpt = document.createElement('option');
    otherOpt.value = '__custom__';
    otherOpt.textContent = 'Other (Specify custom)...';
    els.specSelect.appendChild(otherOpt);

    if (prevFormVal && (specs.includes(prevFormVal) || prevFormVal === '__custom__')) {
        els.specSelect.value = prevFormVal;
    }
}

function renderDirectory() {
    const list = state.trainers;
    const totalCount = Number(state.stats.total_trainers ?? list.length);
    const filtersOn = hasActiveFilters();

    els.resetFiltersBtn.classList.toggle('hidden', !filtersOn);
    els.clearSearchBtn.classList.toggle('hidden', state.filters.search.trim() === '');

    if (filtersOn) {
        els.resultsSummary.textContent = `Showing ${list.length} of ${totalCount} trainers`;
    } else {
        els.resultsSummary.textContent = `Showing ${list.length} ${list.length === 1 ? 'trainer' : 'trainers'}`;
    }

    if (list.length === 0) {
        els.tableViewWrap.classList.add('hidden');
        els.cardsViewWrap.classList.add('hidden');
        els.emptyState.classList.remove('hidden');

        if (totalCount === 0) {
            els.emptyTitle.textContent = 'No trainers on the roster yet';
            els.emptyDesc.textContent = 'Add your first gym trainer to track their contact details, specialisation, working hours, and monthly pay.';
            els.emptyResetBtn.classList.add('hidden');
            els.emptyAddBtn.classList.remove('hidden');
        } else {
            els.emptyTitle.textContent = 'No matching trainers found';
            els.emptyDesc.textContent = 'Try adjusting the name search, specialisation filter, or experience criteria.';
            els.emptyResetBtn.classList.remove('hidden');
            els.emptyAddBtn.classList.add('hidden');
        }
        return;
    }

    els.emptyState.classList.add('hidden');
    els.tableViewWrap.classList.toggle('hidden', state.viewMode !== 'table');
    els.cardsViewWrap.classList.toggle('hidden', state.viewMode !== 'cards');

    renderTableRows(list);
    renderCards(list);
}

function renderTableRows(list) {
    els.tableBody.innerHTML = list.map((t) => {
        const compLabel = t.compensation_type === 'fee' ? 'Monthly Fee' : 'Monthly Salary';
        const compClass = t.compensation_type === 'fee' ? 'comp-fee' : 'comp-salary';
        const statusClass = `status-${escapeHtml(t.status)}`;

        return `
            <tr data-trainer-id="${t.id}">
                <td>
                    <div class="trainer-cell">
                        <div class="avatar-sm" aria-hidden="true">${escapeHtml(getInitials(t.full_name))}</div>
                        <div>
                            <button type="button" class="trainer-name-link" data-action="view" data-id="${t.id}">
                                ${escapeHtml(t.full_name)}
                            </button>
                            <div class="cell-sub">
                                <span class="status-badge ${statusClass}">${escapeHtml(getStatusLabel(t.status))}</span>
                            </div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="contact-stack">
                        <a class="contact-link" href="tel:${escapeHtml(t.phone)}">${escapeHtml(t.phone)}</a>
                        <a class="contact-link contact-email" href="mailto:${escapeHtml(t.email)}">${escapeHtml(t.email)}</a>
                    </div>
                </td>
                <td>
                    <span class="spec-pill">${escapeHtml(t.specialisation)}</span>
                    ${t.certifications ? `<div class="cell-sub">${escapeHtml(t.certifications)}</div>` : ''}
                </td>
                <td>
                    <div class="tabular-main">${escapeHtml(formatExperience(t.experience_years))}</div>
                    <div class="cell-sub">${escapeHtml(getExperienceLevel(t.experience_years))}</div>
                </td>
                <td>
                    <div class="tabular-main">${escapeHtml(t.working_hours_display)}</div>
                    <div class="cell-sub">${escapeHtml(t.working_days_label)} · ${escapeHtml(String(t.weekly_hours))} hrs/wk</div>
                </td>
                <td>
                    <div class="tabular-main">${escapeHtml(formatCurrency(t.monthly_amount))}</div>
                    <span class="comp-pill ${compClass}">${escapeHtml(compLabel)}</span>
                </td>
                <td class="text-right">
                    <div class="row-actions">
                        <button type="button" class="action-btn" data-action="view" data-id="${t.id}">View</button>
                        <button type="button" class="action-btn" data-action="edit" data-id="${t.id}">Edit</button>
                        <button type="button" class="action-btn action-btn-danger" data-action="delete" data-id="${t.id}">Delete</button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function renderCards(list) {
    els.cardsViewWrap.innerHTML = list.map((t) => {
        const compLabel = t.compensation_type === 'fee' ? 'Monthly Fee' : 'Monthly Salary';
        const compClass = t.compensation_type === 'fee' ? 'comp-fee' : 'comp-salary';
        const statusClass = `status-${escapeHtml(t.status)}`;

        return `
            <article class="trainer-card" data-trainer-id="${t.id}">
                <div class="trainer-card-head">
                    <div class="trainer-cell">
                        <div class="avatar-sm" aria-hidden="true">${escapeHtml(getInitials(t.full_name))}</div>
                        <div>
                            <button type="button" class="trainer-name-link" data-action="view" data-id="${t.id}">
                                ${escapeHtml(t.full_name)}
                            </button>
                            <div class="cell-sub">${escapeHtml(t.specialisation)}</div>
                        </div>
                    </div>
                    <span class="status-badge ${statusClass}">${escapeHtml(getStatusLabel(t.status))}</span>
                </div>

                <div class="trainer-card-details">
                    <div>
                        <div class="card-kv-label">Experience</div>
                        <div class="card-kv-value">${escapeHtml(formatExperience(t.experience_years))} (${escapeHtml(getExperienceLevel(t.experience_years))})</div>
                    </div>
                    <div>
                        <div class="card-kv-label">${escapeHtml(compLabel)}</div>
                        <div class="card-kv-value">${escapeHtml(formatCurrency(t.monthly_amount))}</div>
                    </div>
                    <div>
                        <div class="card-kv-label">Working Hours</div>
                        <div class="card-kv-value">${escapeHtml(t.working_hours_display)}</div>
                        <div class="cell-sub">${escapeHtml(t.working_days_label)} (${escapeHtml(String(t.weekly_hours))}h/wk)</div>
                    </div>
                    <div>
                        <div class="card-kv-label">Contact</div>
                        <div class="card-kv-value">${escapeHtml(t.phone)}</div>
                        <div class="cell-sub">${escapeHtml(t.email)}</div>
                    </div>
                </div>

                <div class="trainer-card-foot">
                    <span class="comp-pill ${compClass}">${escapeHtml(compLabel)}</span>
                    <div class="row-actions">
                        <button type="button" class="action-btn" data-action="view" data-id="${t.id}">View</button>
                        <button type="button" class="action-btn" data-action="edit" data-id="${t.id}">Edit</button>
                        <button type="button" class="action-btn action-btn-danger" data-action="delete" data-id="${t.id}">Delete</button>
                    </div>
                </div>
            </article>
        `;
    }).join('');
}

async function refreshTrainers() {
    els.loadingBar.classList.remove('hidden');
    try {
        const data = await fetchTrainers(state.filters);
        state.trainers = data.trainers || [];
        state.stats = data.stats || state.stats;
        state.specialisations = data.specialisations || state.specialisations;
        renderStats();
        renderSpecialisationOptions();
        renderDirectory();
    } catch (err) {
        showToast(err.message || 'Failed to load trainer records.', 'error');
    } finally {
        els.loadingBar.classList.add('hidden');
    }
}

function openModal(modalEl) {
    modalEl.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalEl) {
    modalEl.classList.add('hidden');
    const anyOpen = !els.formModal.classList.contains('hidden') ||
        !els.viewModal.classList.contains('hidden') ||
        !els.deleteModal.classList.contains('hidden');
    if (!anyOpen) {
        document.body.style.overflow = '';
    }
}

function clearFormErrors() {
    els.formAlert.classList.add('hidden');
    els.formAlert.textContent = '';

    const errorFields = els.form.querySelectorAll('.field-error');
    errorFields.forEach((el) => {
        el.textContent = '';
    });

    const invalidControls = els.form.querySelectorAll('[aria-invalid="true"]');
    invalidControls.forEach((el) => {
        el.removeAttribute('aria-invalid');
    });
}

function applyFieldErrors(errors) {
    const fieldMap = {
        full_name: els.fullNameInput,
        status: els.statusInput,
        phone: els.phoneInput,
        email: els.emailInput,
        specialisation: els.specSelect.value === '__custom__' ? els.specCustomInput : els.specSelect,
        experience_years: els.expInput,
        certifications: els.certInput,
        shift_start: els.shiftStartInput,
        shift_end: els.shiftEndInput,
        working_days: els.daysSelector.querySelector('input[type="checkbox"]'),
        compensation_type: els.form.querySelector('input[name="compensation_type"]'),
        monthly_amount: els.amountInput,
        notes: els.notesInput,
    };

    let firstInvalidControl = null;

    Object.entries(errors).forEach(([field, msg]) => {
        const errEl = document.getElementById(`error-${field}`);
        if (errEl) {
            errEl.textContent = msg;
        }
        const control = fieldMap[field];
        if (control) {
            control.setAttribute('aria-invalid', 'true');
            if (!firstInvalidControl) {
                firstInvalidControl = control;
            }
        }
    });

    if (firstInvalidControl) {
        firstInvalidControl.focus();
    }
}

function getSelectedDays() {
    return Array.from(els.daysSelector.querySelectorAll('input[type="checkbox"]:checked')).map((cb) => cb.value);
}

function setSelectedDays(days) {
    const daySet = new Set(days);
    els.daysSelector.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
        cb.checked = daySet.has(cb.value);
    });
    updateShiftPreview();
}

function updateShiftPreview() {
    const startMins = timeToMinutes(els.shiftStartInput.value);
    const endMins = timeToMinutes(els.shiftEndInput.value);
    const daysCount = getSelectedDays().length;

    if (startMins !== null && endMins !== null && endMins > startMins && daysCount > 0) {
        const dailyHrs = (endMins - startMins) / 60;
        const weeklyHrs = Math.round(dailyHrs * daysCount * 10) / 10;
        els.shiftPreviewPill.textContent = `${dailyHrs.toFixed(1).replace(/\.0$/, '')} hrs/day · ${weeklyHrs} hrs/week`;
    } else {
        els.shiftPreviewPill.textContent = `${daysCount} ${daysCount === 1 ? 'day' : 'days'} selected`;
    }
}

function handleSpecSelectChange() {
    const isCustom = els.specSelect.value === '__custom__';
    els.specCustomInput.classList.toggle('hidden', !isCustom);
    if (isCustom) {
        els.specCustomInput.focus();
    } else {
        els.specCustomInput.value = '';
    }
}

function openAddModal() {
    clearFormErrors();
    els.form.reset();
    els.trainerIdInput.value = '';
    els.formTitle.textContent = 'Add New Trainer';
    els.formSubtitle.textContent = 'Enter the trainer\'s profile, working schedule, and monthly compensation.';
    els.saveBtn.textContent = 'Add Trainer';

    els.statusInput.value = 'active';
    els.shiftStartInput.value = '07:00';
    els.shiftEndInput.value = '15:00';
    setSelectedDays(['Mon', 'Tue', 'Wed', 'Thu', 'Fri']);
    els.specCustomInput.classList.add('hidden');
    els.form.querySelector('input[name="compensation_type"][value="salary"]').checked = true;

    updateShiftPreview();
    openModal(els.formModal);
    els.fullNameInput.focus();
}

function openEditModal(trainerId) {
    const trainer = state.trainers.find((t) => t.id === trainerId);
    if (!trainer) return;

    clearFormErrors();
    els.form.reset();
    els.trainerIdInput.value = String(trainer.id);
    els.formTitle.textContent = `Edit Trainer — ${trainer.full_name}`;
    els.formSubtitle.textContent = 'Update trainer details, schedule, or monthly compensation.';
    els.saveBtn.textContent = 'Save Changes';

    els.fullNameInput.value = trainer.full_name;
    els.statusInput.value = trainer.status;
    els.phoneInput.value = trainer.phone;
    els.emailInput.value = trainer.email;
    els.expInput.value = String(trainer.experience_years);
    els.certInput.value = trainer.certifications || '';
    els.shiftStartInput.value = trainer.shift_start;
    els.shiftEndInput.value = trainer.shift_end;
    els.amountInput.value = String(trainer.monthly_amount);
    els.notesInput.value = trainer.notes || '';

    const hasPreset = Array.from(els.specSelect.options).some(
        (opt) => opt.value === trainer.specialisation
    );
    if (hasPreset) {
        els.specSelect.value = trainer.specialisation;
        els.specCustomInput.classList.add('hidden');
        els.specCustomInput.value = '';
    } else {
        els.specSelect.value = '__custom__';
        els.specCustomInput.classList.remove('hidden');
        els.specCustomInput.value = trainer.specialisation;
    }

    const compRadio = els.form.querySelector(`input[name="compensation_type"][value="${trainer.compensation_type}"]`);
    if (compRadio) compRadio.checked = true;

    setSelectedDays(trainer.working_days_list || []);
    updateShiftPreview();
    openModal(els.formModal);
    els.fullNameInput.focus();
}

function openViewModal(trainerId) {
    const trainer = state.trainers.find((t) => t.id === trainerId);
    if (!trainer) return;

    state.activeViewTrainerId = trainer.id;
    els.viewAvatar.textContent = getInitials(trainer.full_name);
    els.viewName.textContent = trainer.full_name;
    els.viewSpec.textContent = trainer.specialisation;
    els.viewStatusBadge.textContent = getStatusLabel(trainer.status);
    els.viewStatusBadge.className = `status-badge status-${trainer.status}`;

    const compLabel = trainer.compensation_type === 'fee' ? 'Monthly Retainer / Fee' : 'Monthly Salary';
    const activeDays = new Set(trainer.working_days_list || []);
    const dayChips = ALL_DAYS.map(
        (day) => `<span class="view-day-chip ${activeDays.has(day) ? 'active' : ''}">${day}</span>`
    ).join('');

    els.viewBody.innerHTML = `
        <div class="view-detail-grid">
            <div class="detail-box">
                <div class="detail-box-label">Phone Number</div>
                <div class="detail-box-value"><a class="contact-link" href="tel:${escapeHtml(trainer.phone)}">${escapeHtml(trainer.phone)}</a></div>
            </div>
            <div class="detail-box">
                <div class="detail-box-label">Email Address</div>
                <div class="detail-box-value"><a class="contact-link" href="mailto:${escapeHtml(trainer.email)}">${escapeHtml(trainer.email)}</a></div>
            </div>
            <div class="detail-box">
                <div class="detail-box-label">Experience</div>
                <div class="detail-box-value">${escapeHtml(formatExperience(trainer.experience_years))} (${escapeHtml(getExperienceLevel(trainer.experience_years))})</div>
            </div>
            <div class="detail-box">
                <div class="detail-box-label">${escapeHtml(compLabel)}</div>
                <div class="detail-box-value">${escapeHtml(formatCurrency(trainer.monthly_amount))}</div>
            </div>
            <div class="detail-box detail-box-full">
                <div class="detail-box-label">Working Hours &amp; Weekly Schedule</div>
                <div class="detail-box-value">${escapeHtml(trainer.working_hours_display)} · ${escapeHtml(String(trainer.weekly_hours))} hrs/week</div>
                <div class="view-days-row">${dayChips}</div>
            </div>
            <div class="detail-box detail-box-full">
                <div class="detail-box-label">Certifications</div>
                <div class="detail-box-value">${trainer.certifications ? escapeHtml(trainer.certifications) : '<span class="cell-sub">None listed</span>'}</div>
            </div>
            <div class="detail-box detail-box-full">
                <div class="detail-box-label">Notes</div>
                <div class="detail-box-value">${trainer.notes ? escapeHtml(trainer.notes) : '<span class="cell-sub">No additional notes</span>'}</div>
            </div>
        </div>
    `;

    openModal(els.viewModal);
}

function openDeleteModal(trainerId) {
    const trainer = state.trainers.find((t) => t.id === trainerId);
    if (!trainer) return;

    state.pendingDeleteTrainerId = trainer.id;
    els.deleteTrainerName.textContent = trainer.full_name;
    openModal(els.deleteModal);
}

function collectFormPayload() {
    const specValue = els.specSelect.value === '__custom__'
        ? els.specCustomInput.value.trim()
        : els.specSelect.value.trim();

    const compInput = els.form.querySelector('input[name="compensation_type"]:checked');

    return {
        full_name: els.fullNameInput.value.trim(),
        status: els.statusInput.value,
        phone: els.phoneInput.value.trim(),
        email: els.emailInput.value.trim(),
        specialisation: specValue,
        experience_years: els.expInput.value.trim(),
        certifications: els.certInput.value.trim(),
        shift_start: els.shiftStartInput.value,
        shift_end: els.shiftEndInput.value,
        working_days: getSelectedDays(),
        compensation_type: compInput ? compInput.value : 'salary',
        monthly_amount: els.amountInput.value.trim(),
        notes: els.notesInput.value.trim(),
    };
}

async function handleFormSubmit(event) {
    event.preventDefault();
    if (state.isSubmitting) return;

    clearFormErrors();
    const payload = collectFormPayload();
    const check = validateTrainerPayload(payload);

    if (!check.valid) {
        els.formAlert.textContent = 'Please correct the highlighted fields before saving.';
        els.formAlert.classList.remove('hidden');
        applyFieldErrors(check.errors);
        return;
    }

    const editId = els.trainerIdInput.value ? Number(els.trainerIdInput.value) : null;
    state.isSubmitting = true;
    els.saveBtn.disabled = true;
    const prevBtnText = els.saveBtn.textContent;
    els.saveBtn.textContent = 'Saving...';

    try {
        if (editId) {
            await updateTrainer(editId, payload);
            showToast(`Updated ${payload.full_name}'s record.`);
        } else {
            await createTrainer(payload);
            showToast(`Added ${payload.full_name} to the gym roster.`);
        }

        closeModal(els.formModal);
        await refreshTrainers();
    } catch (err) {
        els.formAlert.textContent = err.message || 'Unable to save trainer record.';
        els.formAlert.classList.remove('hidden');
        if (err.fieldErrors && Object.keys(err.fieldErrors).length > 0) {
            applyFieldErrors(err.fieldErrors);
        }
    } finally {
        state.isSubmitting = false;
        els.saveBtn.disabled = false;
        els.saveBtn.textContent = prevBtnText;
    }
}

async function handleConfirmDelete() {
    const id = state.pendingDeleteTrainerId;
    if (!id) return;

    els.confirmDeleteBtn.disabled = true;
    els.confirmDeleteBtn.textContent = 'Deleting...';

    try {
        const trainer = state.trainers.find((t) => t.id === id);
        await deleteTrainer(id);
        closeModal(els.deleteModal);
        closeModal(els.viewModal);
        state.pendingDeleteTrainerId = null;
        showToast(`Removed ${trainer ? trainer.full_name : 'trainer'} from the roster.`);
        await refreshTrainers();
    } catch (err) {
        showToast(err.message || 'Unable to delete trainer record.', 'error');
    } finally {
        els.confirmDeleteBtn.disabled = false;
        els.confirmDeleteBtn.textContent = 'Delete Trainer';
    }
}

function resetAllFilters() {
    state.filters = {
        search: '',
        specialisation: 'all',
        experience_range: 'all',
        min_experience: '',
        sort: 'name_asc',
    };
    els.searchInput.value = '';
    els.filterSpec.value = 'all';
    els.filterExp.value = 'all';
    els.filterMinExp.value = '';
    els.sortBy.value = 'name_asc';
    refreshTrainers();
}

function setViewMode(mode) {
    state.viewMode = mode;
    els.viewTableBtn.classList.toggle('active', mode === 'table');
    els.viewTableBtn.setAttribute('aria-pressed', String(mode === 'table'));
    els.viewCardsBtn.classList.toggle('active', mode === 'cards');
    els.viewCardsBtn.setAttribute('aria-pressed', String(mode === 'cards'));
    renderDirectory();
}

function bindEvents() {
    els.addTrainerBtn.addEventListener('click', openAddModal);
    els.emptyAddBtn.addEventListener('click', openAddModal);
    els.resetFiltersBtn.addEventListener('click', resetAllFilters);
    els.emptyResetBtn.addEventListener('click', resetAllFilters);

    let searchTimer = null;
    els.searchInput.addEventListener('input', () => {
        state.filters.search = els.searchInput.value;
        els.clearSearchBtn.classList.toggle('hidden', state.filters.search.trim() === '');
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            refreshTrainers();
        }, 200);
    });

    els.clearSearchBtn.addEventListener('click', () => {
        els.searchInput.value = '';
        state.filters.search = '';
        refreshTrainers();
        els.searchInput.focus();
    });

    els.filterSpec.addEventListener('change', () => {
        state.filters.specialisation = els.filterSpec.value;
        refreshTrainers();
    });

    els.filterExp.addEventListener('change', () => {
        state.filters.experience_range = els.filterExp.value;
        refreshTrainers();
    });

    let minExpTimer = null;
    els.filterMinExp.addEventListener('input', () => {
        state.filters.min_experience = els.filterMinExp.value;
        clearTimeout(minExpTimer);
        minExpTimer = setTimeout(() => {
            refreshTrainers();
        }, 240);
    });

    els.sortBy.addEventListener('change', () => {
        state.filters.sort = els.sortBy.value;
        refreshTrainers();
    });

    els.viewTableBtn.addEventListener('click', () => setViewMode('table'));
    els.viewCardsBtn.addEventListener('click', () => setViewMode('cards'));

    const handleActionClick = (event) => {
        const btn = event.target.closest('[data-action]');
        if (!btn) return;
        const id = Number(btn.dataset.id);
        const action = btn.dataset.action;

        if (action === 'view') openViewModal(id);
        if (action === 'edit') openEditModal(id);
        if (action === 'delete') openDeleteModal(id);
    };

    els.tableBody.addEventListener('click', handleActionClick);
    els.cardsViewWrap.addEventListener('click', handleActionClick);

    els.viewEditBtn.addEventListener('click', () => {
        const id = state.activeViewTrainerId;
        closeModal(els.viewModal);
        if (id) openEditModal(id);
    });

    els.viewDeleteBtn.addEventListener('click', () => {
        const id = state.activeViewTrainerId;
        if (id) openDeleteModal(id);
    });

    els.confirmDeleteBtn.addEventListener('click', handleConfirmDelete);
    els.form.addEventListener('submit', handleFormSubmit);

    els.specSelect.addEventListener('change', handleSpecSelectChange);
    els.shiftStartInput.addEventListener('change', updateShiftPreview);
    els.shiftEndInput.addEventListener('change', updateShiftPreview);
    els.daysSelector.addEventListener('change', updateShiftPreview);

    document.querySelectorAll('.preset-chip[data-days]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const days = chip.dataset.days.split(',').filter(Boolean);
            setSelectedDays(days);
            const errEl = document.getElementById('error-working_days');
            if (errEl) errEl.textContent = '';
        });
    });

    // Clear individual field errors as user types/changes values
    els.form.addEventListener('input', (event) => {
        const target = event.target;
        if (target.removeAttribute) target.removeAttribute('aria-invalid');
        const name = target.id === 'field-specialisation-custom' ? 'specialisation' : target.name;
        if (name) {
            const errEl = document.getElementById(`error-${name.replace('[]', '')}`);
            if (errEl) errEl.textContent = '';
        }
    });

    els.form.addEventListener('change', (event) => {
        const target = event.target;
        if (target.removeAttribute) target.removeAttribute('aria-invalid');
        let name = target.name || '';
        if (target.id === 'field-specialisation-select') name = 'specialisation';
        if (name === 'working_days[]') name = 'working_days';
        if (name) {
            const errEl = document.getElementById(`error-${name}`);
            if (errEl) errEl.textContent = '';
        }
    });

    // Modal closing buttons & backdrop/Escape
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById(btn.dataset.closeModal);
            if (modal) closeModal(modal);
        });
    });

    [els.formModal, els.viewModal, els.deleteModal].forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal(modal);
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (!els.deleteModal.classList.contains('hidden')) {
                closeModal(els.deleteModal);
            } else if (!els.formModal.classList.contains('hidden')) {
                closeModal(els.formModal);
            } else if (!els.viewModal.classList.contains('hidden')) {
                closeModal(els.viewModal);
            }
        }
    });
}

function init() {
    if (initial.bootError) {
        showToast(initial.bootError, 'error');
    }
    renderStats();
    renderSpecialisationOptions();
    renderDirectory();
    bindEvents();
}

init();
