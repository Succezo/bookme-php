// Toast notifications
function toast(message, type = 'success') {
    const colors = { success: 'bg-green-500', error: 'bg-red-500', info: 'bg-blue-500', warning: 'bg-yellow-500' };
    const t = document.createElement('div');
    t.className = 'toast ' + (colors[type] || colors.success);
    t.textContent = message;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 3000);
}

// Modal helpers
function openModal(id) { document.getElementById(id)?.classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id)?.classList.add('hidden'); }

// Fetch API helper
async function api(url, options = {}) {
    try {
        const res = await fetch(url, {
            ...options,
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) }
        });
        return await res.json();
    } catch (e) {
        console.error('API Error:', e);
        toast('Network error', 'error');
        return null;
    }
}

// Form helper
async function submitForm(form, url) {
    const formData = new FormData(form);
    const data = {};
    formData.forEach((v, k) => data[k] = v);
    const result = await api(url, { method: 'POST', body: JSON.stringify(data) });
    if (result?.success) {
        toast(result.message || 'Saved');
        if (result.reload) setTimeout(() => location.reload(), 500);
        if (result.redirect) setTimeout(() => location.href = result.redirect, 500);
    } else {
        toast(result?.message || 'Error', 'error');
    }
    return result;
}

// Tab switching
document.addEventListener('click', (e) => {
    if (e.target.matches('.tab-btn') || e.target.closest('.tab-btn')) {
        const btn = e.target.matches('.tab-btn') ? e.target : e.target.closest('.tab-btn');
        const target = btn.dataset.target;
        if (!target) return;
        const group = btn.closest('[data-tab-group]') || document;
        group.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        group.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
        btn.classList.add('active');
        const panel = document.getElementById(target);
        if (panel) panel.classList.remove('hidden');
    }
});

// Auto-dismiss flash messages
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-flash]').forEach(el => {
        setTimeout(() => el.style.opacity = '0', 3000);
        setTimeout(() => el.remove(), 3500);
    });
});
