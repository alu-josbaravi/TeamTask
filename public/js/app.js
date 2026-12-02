'use strict';

/* ===== Estado global de la aplicación (objeto propio) ===== */
const AppState = { deletedIds: [], createdIds: [], matrix: [], windowsOpened: 0 };

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
const $ = (selector, root = document) => root.querySelector(selector);
const isPrintView = new URLSearchParams(window.location.search).get('print') === '1';

/* ===== Cliente HTTP (fetch + JSON + CSRF) ===== */
async function api(url, options = {}) {
  const response = await fetch(url, {
    ...options,
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrf,
      ...options.headers,
    },
  });
  let data = null;
  try { data = await response.json(); } catch (_) { /* respuesta sin JSON */ }
  if (!response.ok) {
    const firstError = data?.errors ? Object.values(data.errors).flat()[0] : null;
    throw new Error(firstError || data?.message || 'No se pudo completar la operación');
  }
  return data;
}

/* ===== Avisos en pantalla (región aria-live) ===== */
let toastTimer;
function notify(message, isError = false) {
  const box = $('#toast');
  if (!box) return;
  box.textContent = message;
  box.className = isError ? 'toast show toast-error' : 'toast show';
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => box.classList.remove('show'), 3500);
}

/* ===== Utilidades del DOM ===== */
function updateEmpty() {
  const empty = $('#empty');
  if (!empty) return;
  empty.hidden = document.querySelectorAll('#taskList .card:not([hidden])').length > 0;
}

function resetStats() {
  const box = $('#stats');
  if (box) box.innerHTML = '';
  AppState.matrix = [];
}

/* Filtro en vivo por título (manipula el DOM sin recargar). */
function applyLiveFilter() {
  const input = $('input[name="q"]');
  if (!input) return;
  const term = input.value.trim().toLowerCase();
  document.querySelectorAll('#taskList .card').forEach(card => {
    card.hidden = term !== '' && !(card.dataset.title || '').includes(term);
  });
  updateEmpty();
}

/* ===== Operaciones ===== */
async function deleteTask(button) {
  if (!window.confirm('¿Eliminar esta tarea?')) return;
  const card = button.closest('.card');
  try {
    await api(button.dataset.url, { method: 'DELETE' });
    AppState.deletedIds.push(Number(card.dataset.id));
    card.remove();
    resetStats();
    updateEmpty();
    notify('Tarea eliminada');
  } catch (error) {
    notify(error.message, true);
  }
}

async function changeStatus(select) {
  const card = select.closest('.card');
  const previous = card.dataset.status;
  try {
    await api(select.dataset.url, { method: 'PATCH', body: JSON.stringify({ status: select.value }) });
    card.dataset.status = select.value;
    if (select.value === 'done') {
      card.classList.remove('overdue');
      card.querySelector('.late')?.remove();
    }
    resetStats();
    notify('Estado actualizado');
  } catch (error) {
    select.value = previous;
    notify(error.message, true);
  }
}

async function quickAdd(form) {
  const data = Object.fromEntries(new FormData(form));
  delete data._token;
  try {
    const result = await api(form.action, { method: 'POST', body: JSON.stringify(data) });
    $('#taskList').insertAdjacentHTML('afterbegin', result.html);
    AppState.createdIds.push(result.task.id);
    form.reset();
    resetStats();
    applyLiveFilter();
    notify(result.message);
  } catch (error) {
    notify(error.message, true);
  }
}

async function loadStats(button) {
  try {
    const data = await api(button.dataset.url);
    AppState.matrix = Object.values(data.matrix).map(row => Object.values(row));
    const priorityKeys = Object.keys(data.priorities);
    const header = priorityKeys.map(key => `<th>${data.priorities[key]}</th>`).join('');
    const rows = Object.entries(data.matrix).map(([status, row]) =>
      `<tr><th>${data.statuses[status]}</th>${priorityKeys.map(key => `<td>${row[key]}</td>`).join('')}</tr>`
    ).join('');
    $('#stats').innerHTML = `<p>Total: ${data.total}</p><table><thead><tr><th>Estado</th>${header}</tr></thead><tbody>${rows}</tbody></table>`;
  } catch (error) {
    notify(error.message, true);
  }
}

/* ===== Ventanas: vista de impresión en ventana nueva ===== */
function openPrintWindow() {
  const url = new URL(window.location.href);
  url.searchParams.set('print', '1');
  const printWindow = window.open(url.toString(), '_blank', 'width=900,height=700');
  if (!printWindow) {
    notify('El navegador bloqueó la ventana emergente.', true);
    return;
  }
  AppState.windowsOpened++;
}

/* ===== Eventos ===== */
document.addEventListener('click', event => {
  const del = event.target.closest('.deleteBtn');
  if (del) deleteTask(del);
  if (event.target.id === 'statsBtn') loadStats(event.target);
  if (event.target.id === 'printBtn') openPrintWindow();
});

document.addEventListener('change', event => {
  if (event.target.classList.contains('statusSelect')) changeStatus(event.target);
});

document.addEventListener('input', event => {
  if (event.target.matches('input[name="q"]')) applyLiveFilter();
});

document.addEventListener('submit', event => {
  if (event.target.id === 'quickForm') {
    event.preventDefault();
    quickAdd(event.target);
  }
});

/* Eventos de ventana */
window.addEventListener('load', () => {
  console.info('TeamTask cargada', { loadedAt: new Date(), state: AppState });
  if (isPrintView) setTimeout(() => window.print(), 300);
});
window.addEventListener('afterprint', () => { if (isPrintView) window.close(); });
window.addEventListener('offline', () => notify('Sin conexión a internet.', true));
window.addEventListener('online', () => notify('Conexión recuperada.'));
