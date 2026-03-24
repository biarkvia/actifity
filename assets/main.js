import 'bootstrap/dist/css/bootstrap.min.css';
import './main.scss';

const isDirty = (form) => {
    const query = form.querySelector('#frm-eventSearchForm-query');
    const sport = form.querySelector('#frm-eventSearchForm-sport');
    const location = form.querySelector('#frm-eventSearchForm-location');
    const datetime = form.querySelector('#frm-eventSearchForm-datetime');

    return ((query && query.value.trim() !== '') || (sport && sport.value !== '') || (location && location.value !== '') || (datetime && datetime.value !== ''));
};

const updateResetButton = (form) => {
    const resetBtn = form.querySelector('.reset-filters') || form.querySelector('button[title="Reset filters"]');
    if (!resetBtn) return;
    resetBtn.hidden = !isDirty(form);
};

document.addEventListener('click', (e) => {
    if (e.target.closest('.reset-filters')) {
        e.stopPropagation();
        return;
    }

    document.querySelectorAll('.user-menu details[open]').forEach(d => {
        if (!d.contains(e.target)) d.removeAttribute('open');
    });
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.user-menu details[open]').forEach(d => d.removeAttribute('open'));
    }
});

document.addEventListener("click", e => {
    if (e.target.matches("a[data-value]")) {
        e.preventDefault();

        const hidden = document.getElementById(e.target.dataset.target);
        const details = e.target.closest("details");
        const form = e.target.closest("form");

        if (hidden) hidden.value = e.target.dataset.value;

        const label = details.querySelector(".summary-label");
        if (label) label.textContent = e.target.textContent;

        details.removeAttribute("open");

        if (form) setTimeout(() => updateResetButton(form), 0);
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('.search-form-wrapper form');
    if (!form) return;

    const resetBtn = form.querySelector('.reset-filters') || form.querySelector('button[title="Reset filters"]');

    const resetFilters = () => {
        const query = form.querySelector('#frm-eventSearchForm-query');
        const sport = form.querySelector('#frm-eventSearchForm-sport');
        const location = form.querySelector('#frm-eventSearchForm-location');
        const datetime = form.querySelector('#frm-eventSearchForm-datetime');

        if (query) query.value = '';
        if (sport) sport.value = '';
        if (location) location.value = '';
        if (datetime) datetime.value = '';

        form.querySelectorAll('.summary-label').forEach(lbl => {
            lbl.textContent = lbl.dataset.default || 'Select';
        });

        form.querySelectorAll('[aria-current="true"]').forEach(el => {
            el.setAttribute('aria-current', 'false');
        });

        updateResetButton(form);
    };

    if (resetBtn) {
        resetBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            resetFilters();
        });
    }

    form.addEventListener('input', () => updateResetButton(form));

    updateResetButton(form);
});