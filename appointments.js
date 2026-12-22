
document.addEventListener('DOMContentLoaded', () => {
    const config = window.GABAY_APPOINTMENTS || {};
    const baseUrl = (config.baseUrl || '').replace(/\/$/, '');
    const appointments = Array.isArray(config.appointments)
        ? config.appointments
        : [];

    const modal = document.getElementById('appointmentModal');
    if (!modal) return;

    const closeButton = document.getElementById('closeAppointmentModal');
    const message = document.getElementById('appointmentMessage');
    const actions = document.getElementById('appointmentActions');
    const details = document.getElementById('appointmentDetails');
    const rescheduleForm = document.getElementById('rescheduleForm');
    const followUpForm = document.getElementById('followUpForm');

    let currentAppointment = null;
    let busy = false;

    const byId = id => document.getElementById(id);

    function apiUrl(action) {
        return `${baseUrl}/appointment/${action}`;
    }

    function showMessage(text, isError = false) {
        message.textContent = text;
        message.style.color = isError ? '#b42318' : '#217a45';
    }

    function hideForms() {
        rescheduleForm.hidden = true;
        followUpForm.hidden = true;
        actions.hidden = false;
    }

    function openModal() {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        closeButton.focus();
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        currentAppointment = null;
        hideForms();
        showMessage('');
    }

    function getValue(data, ...keys) {
        for (const key of keys) {
            if (data[key] !== undefined && data[key] !== null) {
                return data[key];
            }
        }
        return '';
    }

    function statusKey(status) {
        return String(status || '').trim().toLowerCase();
    }

    function toLocalInput(value) {
        if (!value) return '';

        const date = new Date(String(value).replace(' ', 'T'));

        if (Number.isNaN(date.getTime())) {
            return String(value).replace(' ', 'T').slice(0, 16);
        }

        const pad = number => String(number).padStart(2, '0');

        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
    }

    function formatDate(value) {
        if (!value) return 'Not provided';

        const date = new Date(String(value).replace(' ', 'T'));

        if (Number.isNaN(date.getTime())) return String(value);

        return date.toLocaleString([], {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit'
        });
    }

    function populateModal(appointment) {
        currentAppointment = appointment;

        byId('detailMother').textContent =
            getValue(appointment, 'full_name', 'mother_name') || 'Unknown';

        byId('detailDate').textContent =
            formatDate(getValue(appointment, 'appointment_datetime', 'appointment_date'));

        byId('detailType').textContent =
            getValue(appointment, 'visit_type', 'appointment_type') || 'Appointment';

        byId('detailStatus').textContent =
            getValue(appointment, 'status') || 'Scheduled';

        byId('detailNotes').textContent =
            getValue(appointment, 'notes', 'reason') || 'No notes';

        const status = statusKey(appointment.status);
        const active = ['scheduled', 'confirmed'].includes(status);
        const missed = status === 'missed';

        byId('rescheduleButton').hidden = !active;
        byId('completeButton').hidden = !active;
        byId('missedButton').hidden = !active;
        byId('followUpButton').hidden = !missed;

        details.hidden = false;
        hideForms();
        showMessage('');
        openModal();
    }

    async function request(action, options = {}) {
        const response = await fetch(apiUrl(action), {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                ...(options.body
                    ? { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }
                    : {}),
                ...(options.headers || {})
            }
        });

        const text = await response.text();
        let result;

        try {
            result = JSON.parse(text);
        } catch {
            throw new Error(
                `The server returned an invalid response (${response.status}). Check the PHP controller and server logs.`
            );
        }

        if (!response.ok || result.success === false) {
            throw new Error(result.message || 'The request failed.');
        }

        return result;
    }

   
async function loadAppointment(id) {
    if (!id || busy) return;

    busy = true;
    currentAppointment = null;

    details.hidden = true;
    hideForms();
    showMessage('Loading appointment...');
    openModal();

    try {
        const result = await request(
            `details?id=${encodeURIComponent(id)}`
        );

        const appointment = result.appointment || result.data || result;

        if (!appointment.appointment_id) {
            throw new Error('The appointment was not found in the response.');
        }

        populateModal(appointment);
    } catch (error) {
        showMessage(error.message, true);
    } finally {
        busy = false;
    }
}

    async function postAction(action, fields = {}) {
        if (!currentAppointment || busy) return;

        busy = true;
        showMessage('Saving changes...');

        try {
            const body = new URLSearchParams({
                appointment_id: String(currentAppointment.appointment_id),
                ...fields
            });

            const result = await request(action, {
                method: 'POST',
                body
            });

            showMessage(result.message || 'Appointment updated successfully.');
            window.location.reload();
        } catch (error) {
            showMessage(error.message, true);
        } finally {
            busy = false;
        }
    }

    document.querySelectorAll('[data-appointment-id]').forEach(item => {
        item.addEventListener('click', event => {
            if (event.target.closest('[data-schedule-follow-up]')) return;
            loadAppointment(item.dataset.appointmentId);
        });

        item.addEventListener('keydown', event => {
            if (event.target !== item) return;

            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                loadAppointment(item.dataset.appointmentId);
            }
        });
    });

    closeButton.addEventListener('click', closeModal);

    modal.addEventListener('click', event => {
        if (event.target === modal) closeModal();
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    byId('rescheduleButton').addEventListener('click', () => {
        if (!currentAppointment) return;

        byId('rescheduleDate').value = toLocalInput(
            getValue(currentAppointment, 'appointment_datetime', 'appointment_date')
        );

        actions.hidden = true;
        rescheduleForm.hidden = false;
        followUpForm.hidden = true;
    });

    byId('cancelReschedule').addEventListener('click', hideForms);
    byId('cancelFollowUp').addEventListener('click', hideForms);

    byId('completeButton').addEventListener('click', () => {
        if (confirm('Mark this appointment as completed?')) {
            postAction('complete');
        }
    });

    byId('missedButton').addEventListener('click', () => {
        if (confirm('Mark this appointment as missed?')) {
            postAction('missed');
        }
    });

    byId('followUpButton').addEventListener('click', () => {
        if (!currentAppointment) return;

        actions.hidden = true;
        rescheduleForm.hidden = true;
        followUpForm.hidden = false;

        byId('followUpDate').value = '';
        byId('followUpNotes').value = '';
    });

    rescheduleForm.addEventListener('submit', event => {
        event.preventDefault();

        const date = byId('rescheduleDate').value;

        if (!date) {
            showMessage('Select a new date and time.', true);
            return;
        }

        postAction('reschedule', {
            appointment_date: date
        });
    });

    followUpForm.addEventListener('submit', event => {
        event.preventDefault();

        if (!currentAppointment) return;

        if (statusKey(currentAppointment.status) !== 'missed') {
            showMessage('Only a missed appointment can be followed up using this action.', true);
            return;
        }

        const date = byId('followUpDate').value;
        const notes = byId('followUpNotes').value.trim();

        if (!date) {
            showMessage('Select a follow-up date and time.', true);
            return;
        }

        if (new Date(date) <= new Date()) {
            showMessage('The follow-up must be scheduled in the future.', true);
            return;
        }

        postAction('follow-up', {
            appointment_date: date,
            notes
        });
    });

    document.querySelectorAll('[data-schedule-follow-up]').forEach(button => {
        button.addEventListener('click', event => {
            event.stopPropagation();
            loadAppointment(button.dataset.scheduleFollowUp).then(() => {
                if (currentAppointment && statusKey(currentAppointment.status) === 'missed') {
                    actions.hidden = true;
                    followUpForm.hidden = false;
                    byId('followUpDate').value = '';
                    byId('followUpNotes').value = '';
                }
            });
        });
    });

    const dayPanel = byId('calendarDayAppointments');
    const dayTitle = byId('calendarDayTitle');
    const dayList = byId('calendarDayList');

    function showAppointmentsForDate(date) {
        const matches = appointments.filter(appointment => {
            const value = getValue(appointment, 'appointment_date', 'appointment_datetime');
            return value && String(value).slice(0, 10) === date;
        });

        dayTitle.textContent = `Appointments on ${date}`;
        dayList.replaceChildren();

        if (matches.length === 0) {
            const empty = document.createElement('p');
            empty.textContent = 'No appointments for this day.';
            dayList.appendChild(empty);
        } else {
            matches.forEach(appointment => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'calendar-appointment-link';

                const name = getValue(appointment, 'full_name') || 'Unknown';
                const type = getValue(appointment, 'visit_type') || 'Appointment';
                const status = getValue(appointment, 'status') || 'Scheduled';
                const timeValue = getValue(appointment, 'appointment_date', 'appointment_datetime');

                button.textContent = `${name} · ${formatDate(timeValue)} · ${type} · ${status}`;

                button.addEventListener('click', () => {
                    loadAppointment(appointment.appointment_id);
                });

                dayList.appendChild(button);
            });
        }

        dayPanel.hidden = false;
    }

    document.querySelectorAll('[data-calendar-date]').forEach(day => {
        if (!day.hasAttribute('role')) return;

        day.addEventListener('click', () => {
            showAppointmentsForDate(day.dataset.calendarDate);
        });

        day.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                showAppointmentsForDate(day.dataset.calendarDate);
            }
        });
    });
});