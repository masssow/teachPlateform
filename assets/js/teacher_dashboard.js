import 'bootstrap/dist/js/bootstrap.bundle';
import * as bootstrap from 'bootstrap';

// Utilitaires
const qs  = (s, el=document) => el.querySelector(s);
const qsa = (s, el=document) => [...el.querySelectorAll(s)];
const csrf = () => (qs('meta[name="csrf-token"]')?.content || '').toString();

function euroToCents(str) {
  const n = parseFloat((str || '').replace(',', '.').trim());
  return Number.isFinite(n) ? Math.round(n * 100) : 0;
}
function ok(res) {
  return res.ok
    ? res.json().catch(() => ({}))
    : res.json().then(j => Promise.reject(j)).catch(() => Promise.reject({ message: 'Erreur réseau' }));
}
function toast(el, msg, isOk = true) {
  if (!el) return;
  el.textContent = msg;
  el.classList.remove('text-danger','text-success');
  el.classList.add(isOk ? 'text-success' : 'text-danger');
  setTimeout(() => { el.textContent = ''; }, 3500);
}

// ------- Profil (PATCH /teacher/profile)
function bindProfile() {
  const btn = qs('#saveProfileBtn');
  if (!btn) return;
  btn.addEventListener('click', async () => {
    const f = qs('#profileForm');
    const status = qs('#profileStatus');
    const payload = {
      bio: f.bio.value || '',
      languages: qsa('select[name="languages"] option:checked').map(o => o.value),
      subjects:  qsa('select[name="subjects"]  option:checked').map(o => o.value),
      pricePerHour: euroToCents(f.pricePerHourEuro.value),
      timezone: f.timezone.value
    };

    btn.disabled = true;
    try {
      const res = await fetch('/teacher/profile', {
        method: 'PATCH',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrf()},
        body: JSON.stringify(payload)
      }).then(ok);
      toast(status, 'Profil mis à jour.');
    } catch (e) {
      toast(status, e?.message || 'Erreur mise à jour', false);
    } finally {
      btn.disabled = false;
    }
  });
}

// ------- Disponibilités (POST/DELETE /teacher/availability)
function toUtcIso(localStr) {
  // suppose "YYYY-MM-DDTHH:mm" — interprété en local navigateur, renvoyé en UTC ISO
  if (!localStr) return null;
  const d = new Date(localStr);
  return isNaN(d) ? null : d.toISOString();
}

function bindAvailability() {
  const btn = qs('#addSlotBtn');
  const form = qs('#slotForm');
  const status = qs('#slotStatus');
  const tableBody = qs('#slotsTable tbody');

  if (btn && form) {
    btn.addEventListener('click', async () => {
      const startUtc = toUtcIso(form.startLocal.value);
      const endUtc   = toUtcIso(form.endLocal.value);

      // Validation rapide côté client
      if (!startUtc || !endUtc) {
        toast(status, 'Dates invalides.', false);
        return;
      }
      if (new Date(startUtc) >= new Date(endUtc)) {
        toast(status, 'Le début doit précéder la fin.', false);
        return;
      }

      btn.disabled = true;
      try {
        const { slot, warning } = await fetch('/teacher/availability', {
          method: 'POST',
          headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrf()},
          body: JSON.stringify({ startUtc, endUtc })
        }).then(ok);

        if (!tableBody) return;

        // insérer la ligne dans #slotsTable
        const tr = document.createElement('tr');
        tr.dataset.id = slot.id;
        tr.innerHTML = `
          <td>${slot.startLocal}</td>
          <td>${slot.endLocal}</td>
          <td><span class="badge ${slot.isBooked ? 'bg-secondary':'bg-success'}">${slot.isBooked ? 'Réservé':'Libre'}</span></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-danger js-delete-slot" data-id="${slot.id}" ${slot.isBooked ? 'disabled':''}>Supprimer</button>
          </td>`;
        if (tableBody.querySelector('.text-muted')) tableBody.innerHTML = '';
        tableBody.prepend(tr);

        toast(status, warning || 'Créneau ajouté.');
        form.reset();
      } catch (e) {
        toast(status, e?.message || 'Erreur ajout', false);
      } finally {
        btn.disabled = false;
      }
    });
  }

  // Délégation pour supprimer (couvre les lignes chargées ET ajoutées dynamiquement)
  if (tableBody) {
    tableBody.addEventListener('click', async (e) => {
      const target = e.target.closest('.js-delete-slot');
      if (!target) return;

      const id = target.dataset.id;
      target.disabled = true;
      try {
        await fetch(`/teacher/availability?id=${encodeURIComponent(id)}`, {
          method: 'DELETE',
          headers: {'X-CSRF-TOKEN': csrf()}
        }).then(ok);
        target.closest('tr')?.remove();
        if (!tableBody.children.length) {
          const empty = document.createElement('tr');
          empty.innerHTML = `<td colspan="4" class="text-muted">Aucun créneau pour le moment.</td>`;
          tableBody.appendChild(empty);
        }
      } catch (e2) {
        alert('Suppression impossible (réservé ou conflit).');
        target.disabled = false;
      }
    });
  }
}

// ------- KPIs (GET /teacher/kpis)
function bindKpis() {
  const form = qs('#kpiFilter');
  if (!form) return;
  const rangeSel = form.range;
  const customFields = qsa('.custom-range', form);

  rangeSel.addEventListener('change', () => {
    const custom = rangeSel.value === 'custom';
    customFields.forEach(div => div.classList.toggle('d-none', !custom));
  });

  qs('#applyKpi')?.addEventListener('click', async () => {
    const params = new URLSearchParams({ range: rangeSel.value });
    if (rangeSel.value === 'custom') {
      if (form.from.value) params.set('from', form.from.value);
      if (form.to.value)   params.set('to',   form.to.value);
    }
    try {
      const {hours, revenueEuro, newRequests} = await fetch(`/teacher/kpis?${params.toString()}`, {
        headers: {'X-CSRF-TOKEN': csrf()}
      }).then(ok);
      qs('#kpi-hours').textContent = hours ?? '0';
      qs('#kpi-revenue').textContent = typeof revenueEuro === 'number'
        ? revenueEuro.toFixed(2) + ' €'
        : ((Number(revenueEuro) || 0).toFixed(2) + ' €');
      qs('#kpi-requests').textContent = newRequests ?? '0';
    } catch (e) {
      // Optionnel: afficher un toast si tu as un conteneur
      console.warn('Erreur KPIs:', e);
    }
  });
}

// ------- Demandes / réservations (confirm/cancel)
function bindRequests() {
  qs('#applyRequests')?.addEventListener('click', async () => {
    const f = qs('#requestsFilter');
    const p = new URLSearchParams({ status: f.status.value, limit: f.limit.value });
    try {
      const {items} = await fetch(`/teacher/requests?${p.toString()}`, {
        headers: {'X-CSRF-TOKEN': csrf()}
      }).then(ok);
      const tbody = qs('#requestsTable tbody');
      if (!tbody) return;
      tbody.innerHTML = items.map(b => `
        <tr data-id="${b.id}">
          <td>${b.studentName}</td>
          <td>${b.startLocal}</td>
          <td>${b.duration} min</td>
          <td><span class="badge ${b.status==='pending'?'bg-warning':(b.status==='confirmed'?'bg-success':'bg-secondary')}">${b.status}</span></td>
          <td class="text-end">
            <div class="btn-group">
              <button class="btn btn-sm btn-success js-booking-confirm" data-id="${b.id}" ${b.status!=='pending'?'disabled':''}>Confirmer</button>
              <button class="btn btn-sm btn-outline-danger js-booking-cancel" data-id="${b.id}" ${b.status==='cancelled'?'disabled':''}>Annuler</button>
            </div>
          </td>
        </tr>`).join('') || `<tr><td colspan="5" class="text-muted">Aucune demande.</td></tr>`;
      wireBookingButtons();
    } catch (e) {
      console.warn('Erreur chargement demandes:', e);
    }
  });

  wireBookingButtons();
}

function wireBookingButtons() {
  qsa('.js-booking-confirm').forEach(btn => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.id;
      btn.disabled = true;
      try {
        await fetch(`/teacher/bookings/${id}/confirm`, { method: 'POST', headers: {'X-CSRF-TOKEN': csrf()} }).then(ok);
        location.reload(); // simple pour l’instant
      } catch (e) {
        btn.disabled = false;
      }
    });
  });
  qsa('.js-booking-cancel').forEach(btn => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.id;
      btn.disabled = true;
      try {
        await fetch(`/teacher/bookings/${id}/cancel`, { method: 'POST', headers: {'X-CSRF-TOKEN': csrf()} }).then(ok);
        location.reload();
      } catch (e) {
        btn.disabled = false;
      }
    });
  });
}

// Boot
document.addEventListener('DOMContentLoaded', () => {
  bindProfile();
  bindAvailability();
  bindKpis();
  bindRequests();
});


(async function () {
  // 1) Récupère meta (timezones/langues)
  let meta;
  try {
    const res = await fetch('/teacher/profile/meta', { headers: { 'Accept': 'application/json' }});
    meta = await res.json();
  } catch (e) {
    console.error('profile/meta error', e);
    meta = { languages: [], timezones: [] }; // fallback vide
  }

  // 2) Populate Timezones
  const tzSelect = document.getElementById('timezone');
  if (tzSelect && Array.isArray(meta.timezones)) {
    const currentTz = tzSelect.dataset.currentTz || (Intl.DateTimeFormat().resolvedOptions().timeZone || '');
    const fragTz = document.createDocumentFragment();
    meta.timezones.forEach(t => {
      const opt = document.createElement('option');
      opt.value = t.id;
      opt.textContent = t.label;  // (UTC+02:00) Europe/Paris — …
      if (t.id === currentTz) opt.selected = true;
      fragTz.appendChild(opt);
    });
    tzSelect.appendChild(fragTz);
  }

  // 3) Populate Languages (multi)
  const langsSelect = document.getElementById('languages');
  if (langsSelect && Array.isArray(meta.languages)) {
    let currentLangs = [];
    try { currentLangs = JSON.parse(langsSelect.dataset.currentLangs || '[]'); } catch {}
    const fragLang = document.createDocumentFragment();
    meta.languages.forEach(l => {
      const opt = document.createElement('option');
      opt.value = l.code;     // ex: 'fr'
      opt.textContent = l.label; // ex: 'français'
      if (currentLangs.includes(l.code)) opt.selected = true;
      fragLang.appendChild(opt);
    });
    langsSelect.appendChild(fragLang);
  }

  // 4) (Optionnel) Active Select2 si dispo
  if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.select2 === 'function') {
    jQuery('#timezone').select2({ width: '100%', allowClear: true, placeholder: 'Sélectionner…' });
    jQuery('#languages').select2({ width: '100%', allowClear: true, placeholder: 'Sélectionner…' });
  }
})();


// ------------------- BUTTON EREGGISTER-------------------
async function patchTeacherProfile(payload) {
  const token = document.querySelector('meta[name="csrf-token-teacher-profile"]').content;
  const res = await fetch('/teacher/profile', {
    method: 'PATCH',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': token
    },
    body: JSON.stringify(payload)
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw data;
  return data;
}

document.getElementById('saveProfileBtn')?.addEventListener('click', async (e) => {
  e.preventDefault();
  try {
    const payload = {
      timezone: document.getElementById('timezone')?.value || '',
      languages: Array.from(document.getElementById('languages')?.selectedOptions || []).map(o => o.value),
      // ajoute ici bio, subjects, pricePerHour... si présents
    };
    await patchTeacherProfile(payload);
    // TODO: toast succès + rafraîchissement UI
  } catch (err) {
    // TODO: afficher erreurs err.error / err.errors
    console.error(err);
  }
});

// ------------------- BUTTON EREGGISTER-------------------
