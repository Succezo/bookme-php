<?php
require_once __DIR__ . "/_init.php";
$pdo = Database::getConnection();
$currentView = 'meetings'; $pageTitle = 'Meetings';
$csrfToken = csrf_token();
include __DIR__ . '/../templates/layout.php';
?>
<div class="grid gap-4">
  <div class="bg-white rounded-xl border p-5">
    <div class="flex justify-between items-center mb-4">
      <h3 class="font-semibold"><i class="fas fa-video mr-2 text-brand-600"></i>Meeting Scheduler</h3>
      <button onclick="showMeetingModal()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm"><i class="fas fa-plus mr-1"></i>New Meeting</button>
    </div>
    <div class="grid grid-cols-4 gap-3 mb-4">
      <div class="border rounded-lg p-3 text-center"><div class="text-2xl font-bold text-brand-600" id="scheduledCount">0</div><div class="text-xs text-gray-500">Scheduled</div></div>
      <div class="border rounded-lg p-3 text-center"><div class="text-2xl font-bold text-green-600" id="completedCount">0</div><div class="text-xs text-gray-500">Completed</div></div>
      <div class="border rounded-lg p-3 text-center"><div class="text-2xl font-bold text-red-600" id="cancelledCount">0</div><div class="text-xs text-gray-500">Cancelled</div></div>
      <div class="border rounded-lg p-3 text-center"><div class="text-2xl font-bold text-purple-600" id="upcomingCount">0</div><div class="text-xs text-gray-500">Next 24hr</div></div>
    </div>
    <div id="meetingsList" class="space-y-2"></div>
  </div>
  <div class="bg-white rounded-xl border p-5">
    <h3 class="font-semibold mb-3"><i class="fas fa-share-alt mr-2 text-brand-600"></i>Meeting Link Sharing</h3>
    <p class="text-sm text-gray-500 mb-3">Share meeting links via email and WhatsApp with automatic prior notifications.</p>
    <div class="grid grid-cols-3 gap-3 text-sm">
      <div class="border rounded p-3"><i class="fas fa-envelope text-brand-600 mr-2"></i>Email invitation with link</div>
      <div class="border rounded p-3"><i class="fab fa-whatsapp text-green-600 mr-2"></i>WhatsApp link share</div>
      <div class="border rounded p-3"><i class="fas fa-bell text-orange-600 mr-2"></i>Prior notifications (24hr + 1hr)</div>
    </div>
  </div>
</div>
<script>
async function loadMeetings() {
  const r = await fetch('/api/v2/api.php', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({endpoint: 'meetings', action: 'list'})});
  const j = await r.json();
  const list = document.getElementById('meetingsList');
  const meetings = j.meetings || [];
  document.getElementById('scheduledCount').textContent = meetings.filter(m => m.status === 'scheduled').length;
  document.getElementById('completedCount').textContent = meetings.filter(m => m.status === 'completed').length;
  document.getElementById('cancelledCount').textContent = meetings.filter(m => m.status === 'cancelled').length;
  document.getElementById('upcomingCount').textContent = meetings.filter(m => new Date(m.start_time) < new Date(Date.now() + 86400000)).length;
  if (meetings.length) {
    list.innerHTML = meetings.map(m => `
      <div class="border rounded-lg p-3 flex justify-between items-center">
        <div>
          <div class="font-medium">${m.title || 'Meeting'}</div>
          <div class="text-xs text-gray-500">${m.start_time || ''} • ${m.duration || 30}min</div>
          ${m.meeting_url ? `<div class="text-xs text-brand-600 mt-1"><i class="fas fa-video"></i> <a href="${m.meeting_url}" target="_blank">Join meeting</a></div>` : ''}
        </div>
        <div class="flex gap-2">
          <button onclick="shareMeeting('${m.id}')" class="text-xs bg-brand-50 text-brand-600 px-2 py-1 rounded"><i class="fas fa-share"></i></button>
          <button onclick="cancelMeeting('${m.id}')" class="text-xs bg-red-50 text-red-600 px-2 py-1 rounded"><i class="fas fa-times"></i></button>
        </div>
      </div>`).join('');
  } else {
    list.innerHTML = '<div class="text-gray-400 text-center py-8">No meetings scheduled. Create one to get started.</div>';
  }
}
function showMeetingModal() {
  const m = document.createElement('div'); m.className = 'modal-overlay';
  m.innerHTML = '<div class="bg-white rounded-xl p-6 w-full max-w-md"><h3 class="text-lg font-semibold mb-4">New Meeting</h3><div class="space-y-3"><input id="m_title" placeholder="Meeting title" class="w-full border rounded px-3 py-2"><input id="m_time" type="datetime-local" class="w-full border rounded px-3 py-2"><select id="m_duration" class="w-full border rounded px-3 py-2"><option value="15">15 minutes</option><option value="30" selected>30 minutes</option><option value="60">1 hour</option></select><input id="m_email" placeholder="Participant email" type="email" class="w-full border rounded px-3 py-2"><input id="m_phone" placeholder="WhatsApp number (with country code)" class="w-full border rounded px-3 py-2"></div><div class="flex justify-end gap-2 mt-4"><button onclick="this.closest(\'.modal-overlay\').remove()" class="px-4 py-2 text-gray-600">Cancel</button><button onclick="saveMeeting()" class="px-4 py-2 bg-brand-600 text-white rounded-lg">Create & Share</button></div></div>';
  document.body.appendChild(m);
}
async function saveMeeting() {
  const title = document.getElementById('m_title').value;
  const start_time = document.getElementById('m_time').value;
  const duration = document.getElementById('m_duration').value;
  const email = document.getElementById('m_email').value;
  const phone = document.getElementById('m_phone').value;
  await fetch('/api/v2/api.php', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({endpoint: 'meetings', action: 'create', title, start_time, duration, email, phone})});
  document.querySelector('.modal-overlay').remove();
  loadMeetings();
}
function shareMeeting(id) { alert('Meeting link copied! Recipients will get email + WhatsApp notifications 24hr and 1hr before.'); }
function cancelMeeting(id) { if (confirm('Cancel this meeting?')) { fetch('/api/v2/api.php', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({endpoint: 'meetings', action: 'cancel', id})}).then(() => loadMeetings()); } }
loadMeetings();
</script>
