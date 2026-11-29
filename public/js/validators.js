const NAME_REGEX = /^[\p{L}\p{M}\s.'-]+$/u;
const PHONE_CHAR_REGEX = /^[+\d\s().-]{7,25}$/;
const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const TIME_REGEX = /^([01]\d|2[0-3]):[0-5]\d$/;

export function timeToMinutes(timeStr) {
    if (!TIME_REGEX.test(timeStr || '')) {
        return null;
    }
    const [hours, mins] = timeStr.split(':').map(Number);
    return (hours * 60) + mins;
}

export function validateTrainerPayload(payload) {
    const errors = {};

    const fullName = String(payload.full_name || '').trim().replace(/\s+/g, ' ');
    if (!fullName) {
        errors.full_name = 'Trainer name is required.';
    } else if (fullName.length < 2 || fullName.length > 100) {
        errors.full_name = 'Trainer name must be between 2 and 100 characters.';
    } else if (!NAME_REGEX.test(fullName)) {
        errors.full_name = 'Trainer name may only contain letters, spaces, periods, hyphens, and apostrophes.';
    }

    const phone = String(payload.phone || '').trim().replace(/\s+/g, ' ');
    const phoneDigits = phone.replace(/\D+/g, '');
    if (!phone) {
        errors.phone = 'Phone number is required.';
    } else if (!PHONE_CHAR_REGEX.test(phone) || phoneDigits.length < 7 || phoneDigits.length > 15) {
        errors.phone = 'Enter a valid phone number (7 to 15 digits).';
    }

    const email = String(payload.email || '').trim().toLowerCase();
    if (!email) {
        errors.email = 'Email address is required.';
    } else if (email.length > 150 || !EMAIL_REGEX.test(email)) {
        errors.email = 'Enter a valid email address.';
    }

    const specialisation = String(payload.specialisation || '').trim().replace(/\s+/g, ' ');
    if (!specialisation) {
        errors.specialisation = 'Specialisation is required.';
    } else if (specialisation.length < 2 || specialisation.length > 80) {
        errors.specialisation = 'Specialisation must be between 2 and 80 characters.';
    }

    const expStr = String(payload.experience_years ?? '').trim();
    if (expStr === '') {
        errors.experience_years = 'Experience (in years) is required.';
    } else {
        const expNum = Number(expStr);
        if (Number.isNaN(expNum) || expNum < 0 || expNum > 60) {
            errors.experience_years = 'Experience must be between 0 and 60 years.';
        }
    }

    const shiftStart = String(payload.shift_start || '').trim();
    const shiftEnd = String(payload.shift_end || '').trim();
    const startMins = timeToMinutes(shiftStart);
    const endMins = timeToMinutes(shiftEnd);

    if (!shiftStart) {
        errors.shift_start = 'Shift start time is required.';
    } else if (startMins === null) {
        errors.shift_start = 'Enter a valid start time.';
    }

    if (!shiftEnd) {
        errors.shift_end = 'Shift end time is required.';
    } else if (endMins === null) {
        errors.shift_end = 'Enter a valid end time.';
    }

    if (startMins !== null && endMins !== null) {
        if (endMins <= startMins) {
            errors.shift_end = 'Shift end time must be later than start time.';
        } else if (endMins - startMins > 16 * 60) {
            errors.shift_end = 'Daily shift duration cannot exceed 16 hours.';
        }
    }

    const days = Array.isArray(payload.working_days) ? payload.working_days : [];
    if (days.length === 0) {
        errors.working_days = 'Select at least one working day.';
    }

    if (!['salary', 'fee'].includes(payload.compensation_type)) {
        errors.compensation_type = 'Select Monthly Salary or Monthly Fee.';
    }

    const amountStr = String(payload.monthly_amount ?? '').trim();
    if (amountStr === '') {
        errors.monthly_amount = 'Monthly salary or fee amount is required.';
    } else {
        const amount = Number(amountStr);
        if (Number.isNaN(amount) || amount <= 0 || amount > 10000000) {
            errors.monthly_amount = 'Monthly amount must be greater than 0 and up to ₹1,00,00,000.';
        }
    }

    if ((payload.certifications || '').length > 255) {
        errors.certifications = 'Certifications cannot exceed 255 characters.';
    }

    if ((payload.notes || '').length > 1000) {
        errors.notes = 'Notes cannot exceed 1000 characters.';
    }

    return {
        valid: Object.keys(errors).length === 0,
        errors,
    };
}
