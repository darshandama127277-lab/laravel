const API_ENDPOINT = '/api/trainers';

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

async function request(url, options = {}) {
    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        ...(options.headers || {}),
    };

    const response = await fetch(url, {
        ...options,
        headers,
    });

    const data = await response.json().catch(() => ({
        ok: false,
        message: 'Unexpected response from server.',
    }));

    if (!response.ok || data.ok === false) {
        const error = new Error(data.message || 'Request failed.');
        error.status = response.status;
        error.fieldErrors = data.errors || {};
        throw error;
    }

    return data;
}

export async function fetchTrainers(filters = {}) {
    const params = new URLSearchParams();

    if (filters.search && filters.search.trim() !== '') {
        params.set('search', filters.search.trim());
    }
    if (filters.specialisation && filters.specialisation !== 'all') {
        params.set('specialisation', filters.specialisation);
    }
    if (filters.experience_range && filters.experience_range !== 'all') {
        params.set('experience_range', filters.experience_range);
    }
    if (filters.min_experience !== '' && filters.min_experience !== null && filters.min_experience !== undefined) {
        params.set('min_experience', String(filters.min_experience));
    }
    if (filters.sort) {
        params.set('sort', filters.sort);
    }

    const query = params.toString();
    const url = query ? `${API_ENDPOINT}?${query}` : API_ENDPOINT;
    return request(url, { method: 'GET' });
}

export async function createTrainer(payload) {
    return request(API_ENDPOINT, {
        method: 'POST',
        body: JSON.stringify(payload),
    });
}

export async function updateTrainer(id, payload) {
    return request(`${API_ENDPOINT}/${encodeURIComponent(id)}`, {
        method: 'PUT',
        body: JSON.stringify(payload),
    });
}

export async function deleteTrainer(id) {
    return request(`${API_ENDPOINT}/${encodeURIComponent(id)}`, {
        method: 'DELETE',
    });
}
