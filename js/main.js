/**
 * BookMe — Frontend JavaScript
 * Shared-hosting compatible, no dependencies
 */
(function() {
'use strict';

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(function(a) {
    a.addEventListener('click', function(e) {
        const t = document.querySelector(this.getAttribute('href'));
        if (t) { e.preventDefault(); t.scrollIntoView({behavior: 'smooth', block: 'start'}); }
    });
});

// Form validation helper
function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

// Show toast notification
function showToast(message, type) {
    type = type || 'info';
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(function() { toast.style.opacity = '0'; toast.style.transition = 'opacity 0.3s'; setTimeout(function() { toast.remove(); }, 300); }, 4000);
}

// Contact form submission
window.submitContact = function(e) {
    e.preventDefault();
    const f = e.target;
    const name = f.querySelector('[name=name]')?.value?.trim();
    const email = f.querySelector('[name=email]')?.value?.trim();
    const message = f.querySelector('[name=message]')?.value?.trim();
    if (!name || !email || !message) { showToast('Please fill all required fields', 'error'); return false; }
    if (!validateEmail(email)) { showToast('Invalid email address', 'error'); return false; }

    const data = { name: name, email: email, phone: f.querySelector('[name=phone]')?.value || '', message: message };
    const btn = f.querySelector('button[type=submit]');
    btn.disabled = true; btn.textContent = 'Sending...';

    fetch('/api/contacts.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    }).then(function(r) { return r.json(); }).then(function(d) {
        if (d.success) { showToast('Message sent!', 'success'); f.reset(); }
        else { showToast(d.error || 'Failed to send', 'error'); }
        btn.disabled = false; btn.textContent = 'Send Message';
    }).catch(function() {
        showToast('Network error', 'error');
        btn.disabled = false; btn.textContent = 'Send Message';
    });
    return false;
};

// Booking form submission
window.submitBooking = function(e) {
    e.preventDefault();
    const f = e.target;
    const data = {};
    f.querySelectorAll('[name]').forEach(function(el) { data[el.name] = el.value; });
    if (!data.service_id || !data.date || !data.time_slot || !data.name || !data.email) {
        showToast('Please fill all required fields', 'error'); return false;
    }
    if (!validateEmail(data.email)) { showToast('Invalid email address', 'error'); return false; }

    const btn = f.querySelector('button[type=submit]');
    btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';

    fetch('/api/bookings.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    }).then(function(r) { return r.json(); }).then(function(d) {
        const result = document.getElementById('bookingResult');
        if (d.success) {
            result.innerHTML = '<div class="bg-green-50 border border-green-200 p-4 rounded-lg text-sm"><strong>Booking confirmed!</strong><br>Check your email for details.<br><a href="/manage/' + (d.manage_token || '') + '" target="_blank">Manage booking</a></div>';
            f.reset(); window.loadSlots();
            showToast('Booking confirmed!', 'success');
        } else {
            result.innerHTML = '<div class="bg-red-50 border border-red-200 p-4 rounded-lg text-sm text-red-700">' + (d.error || 'Error') + '</div>';
            btn.disabled = false; btn.textContent = 'Confirm Booking';
        }
    }).catch(function() {
        showToast('Network error', 'error');
        btn.disabled = false; btn.textContent = 'Confirm Booking';
    });
    return false;
};

// Load available time slots
window.loadSlots = function() {
    const svc = document.getElementById('b-service');
    const date = document.getElementById('b-date');
    const slot = document.getElementById('b-slot');
    if (!svc || !date || !slot) return;
    if (!svc.value || !date.value) { slot.innerHTML = '<option value="">Select date first</option>'; return; }
    slot.innerHTML = '<option value="">Loading...</option>';

    const f = svc.closest('form');
    const staffId = f ? (f.querySelector('[name=staff_id]')?.value || '') : '';

    fetch('/api/bookings.php?service_id=' + encodeURIComponent(svc.value) + '&date=' + encodeURIComponent(date.value) + (staffId ? '&staff_id=' + encodeURIComponent(staffId) : ''))
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (d.slots && d.slots.length) {
            slot.innerHTML = d.slots.map(function(s) { return '<option value="' + s + '">' + s + '</option>'; }).join('');
        } else {
            slot.innerHTML = '<option value="">No slots available</option>';
        }
    })
    .catch(function() {
        slot.innerHTML = '<option value="">Error loading</option>';
    });
};

// Countdown timer
window.startCountdown = function() {
    const target = document.getElementById('countdown-timer');
    if (!target) return;
    const end = new Date(target.getAttribute('data-target') || '').getTime();
    if (!end) return;
    function update() {
        const diff = Math.max(0, end - Date.now());
        const d = document.getElementById('cd-days');
        const h = document.getElementById('cd-hours');
        const m = document.getElementById('cd-mins');
        const s = document.getElementById('cd-secs');
        if (d) d.textContent = String(Math.floor(diff / 86400000)).padStart(2, '0');
        if (h) h.textContent = String(Math.floor((diff % 86400000) / 3600000)).padStart(2, '0');
        if (m) m.textContent = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
        if (s) s.textContent = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
    }
    update(); setInterval(update, 1000);
};

// Chat widget
document.addEventListener('click', function(e) {
    const toggle = e.target.closest('#chat-toggle');
    if (toggle) {
        const w = document.getElementById('chat-window');
        if (w) { w.classList.toggle('hidden'); w.classList.toggle('flex'); return; }
    }
    const close = e.target.closest('#chat-close');
    if (close) {
        const w = document.getElementById('chat-window');
        if (w) { w.classList.add('hidden'); w.classList.remove('flex'); return; }
    }
});

document.addEventListener('submit', function(e) {
    if (e.target.id === 'chat-form') {
        e.preventDefault();
        const input = document.getElementById('chat-input');
        const body = document.getElementById('chat-body');
        const msg = input?.value?.trim();
        if (!msg) return;
        const color = SETTINGS?.primaryColor || '#2563eb';
        body.innerHTML += '<div class="flex justify-end"><div class="max-w-[80%] p-3 rounded-2xl text-white text-sm" style="background:' + color + '">' + msg.replace(/</g, '&lt;') + '</div></div>';
        input.value = ''; body.scrollTop = body.scrollHeight;
        setTimeout(function() {
            body.innerHTML += '<div class="flex"><div class="max-w-[80%] p-3 rounded-2xl bg-white shadow-sm text-sm">Thank you! For instant chat, use WhatsApp below.</div></div>';
            body.scrollTop = body.scrollHeight;
        }, 1200);
    }
});

// Intersection observer for animations
if ('IntersectionObserver' in window) {
    const obs = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) { entry.target.style.opacity = '1'; entry.target.style.transform = 'translateY(0)'; }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('section').forEach(function(s) {
        s.style.opacity = '0'; s.style.transform = 'translateY(20px)'; s.style.transition = 'all 0.6s ease';
        obs.observe(s);
    });
    // Show first section immediately
    const first = document.querySelector('section');
    if (first) { first.style.opacity = '1'; first.style.transform = 'translateY(0)'; }
}

// Auto-set booking form page_id
const bpi = document.getElementById('b-page-id');
if (bpi && !bpi.value) bpi.value = new URLSearchParams(window.location.search).get('page_id') || '';

window.addEventListener('load', window.startCountdown);

})();
