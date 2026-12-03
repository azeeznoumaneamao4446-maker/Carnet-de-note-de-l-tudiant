// Dev C — Interface : formulaire, tableau, couleurs, appels fetch.
const API = 'api/notes.php';
const $ = (s) => document.querySelector(s);
let etat = null;

const couleur = (n) => (n >= 14 ? '#1f7a5c' : n >= 10 ? '#e07a2f' : '#c0392b');
const classeNote = (n) => (n >= 14 ? 'note-bonne' : n >= 10 ? 'note-moy' : 'note-faible');
const fmt = (n) => (n === null || n === undefined ? '–' : Number(n).toFixed(2).replace('.', ','));
const echapper = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

async function charger() {
  const r = await fetch(API);
  etat = await r.json();
  afficher();
}

function afficher() {
  $('#moyenne').textContent = fmt(etat.moyenne);
  $('#mention').textContent = etat.mention;
  $('#nb').textContent = etat.nbNotes;
  $('#extremes').textContent = etat.nbNotes ? `Meilleure ${fmt(etat.meilleure)} · Pire ${fmt(etat.pire)}` : '–';
  const t = etat.tendance;
  const el = $('#tendance');
  el.textContent = t === null ? '–' : (t > 0 ? '▲ +' : t < 0 ? '▼ ' : '■ ') + fmt(t);
  el.style.color = t === null ? '' : t > 0 ? '#1f7a5c' : t < 0 ? '#c0392b' : '';

  const notes = [...etat.notes].sort((a, b) => b.date.localeCompare(a.date));
  $('#tableau').innerHTML = notes.length
    ? notes.map((n) => `<tr><td>${n.date.split('-').reverse().join('/')}</td><td>${echapper(n.matiere)}</td><td>${echapper(n.intitule)}</td>
        <td class="${classeNote(n.note)}">${fmt(n.note)}</td><td>${n.coefficient}</td>
        <td><button class="suppr" data-id="${echapper(n.id)}" title="Supprimer">✕</button></td></tr>`).join('')
    : '<tr><td colspan="6" class="vide">Aucune note pour l\'instant.</td></tr>';

  $('#matieres').innerHTML = etat.matieres.length
    ? etat.matieres.map((m) => `<div class="matiere"><div class="haut"><strong>${echapper(m.matiere)}</strong>
        <span>${fmt(m.moyenne)} · ${m.mention} · ${m.nb} note(s)</span></div>
        <div class="barre"><span style="width:${(m.moyenne / 20) * 100}%;background:${couleur(m.moyenne)}"></span></div></div>`).join('')
    : '<p class="vide">Ajoutez des notes pour voir le détail.</p>';

  $('#liste-matieres').innerHTML = etat.matieres.map((m) => `<option value="${echapper(m.matiere)}">`).join('');
  dessiner(etat.progression);
  objectif();
}

function dessiner(points) {
  const c = $('#graphique'), ctx = c.getContext('2d');
  const W = c.width, H = c.height, p = { g: 36, d: 16, h: 16, b: 30 };
  ctx.clearRect(0, 0, W, H);
  ctx.font = '12px system-ui'; ctx.fillStyle = '#6b7a76';
  const y = (v) => p.h + (1 - v / 20) * (H - p.h - p.b);
  for (let v = 0; v <= 20; v += 5) {
    ctx.strokeStyle = v === 10 ? '#c9bfa9' : '#eee6d6';
    ctx.setLineDash(v === 10 ? [4, 4] : []);
    ctx.beginPath(); ctx.moveTo(p.g, y(v)); ctx.lineTo(W - p.d, y(v)); ctx.stroke();
    ctx.fillText(v, 8, y(v) + 4);
  }
  ctx.setLineDash([]);
  if (!points.length) { ctx.fillText('Pas encore de données', W / 2 - 60, H / 2); return; }
  const x = (i) => p.g + (points.length === 1 ? (W - p.g - p.d) / 2 : (i / (points.length - 1)) * (W - p.g - p.d));
  points.forEach((pt, i) => { ctx.fillStyle = '#e07a2f'; ctx.beginPath(); ctx.arc(x(i), y(pt.note), 4, 0, 7); ctx.fill(); });
  ctx.strokeStyle = '#1f7a5c'; ctx.lineWidth = 3; ctx.beginPath();
  points.forEach((pt, i) => (i ? ctx.lineTo(x(i), y(pt.moyenne)) : ctx.moveTo(x(i), y(pt.moyenne))));
  ctx.stroke(); ctx.lineWidth = 1;
  points.forEach((pt, i) => {
    ctx.fillStyle = '#1f7a5c'; ctx.beginPath(); ctx.arc(x(i), y(pt.moyenne), 5, 0, 7); ctx.fill();
    if (points.length <= 12) { ctx.fillStyle = '#6b7a76'; ctx.fillText(pt.date.slice(5).split('-').reverse().join('/'), x(i) - 14, H - 10); }
  });
}

function objectif() {
  const f = $('#form-objectif');
  const obj = parseFloat(f.objectif.value), coef = parseFloat(f.coef.value) || 1;
  const out = $('#resultat-objectif');
  if (!etat || !etat.nbNotes || isNaN(obj)) { out.textContent = 'Saisissez des notes pour calculer votre objectif.'; return; }
  const somme = etat.notes.reduce((s, n) => s + n.note * n.coefficient, 0);
  const coefs = etat.notes.reduce((s, n) => s + n.coefficient, 0);
  const besoin = (obj * (coefs + coef) - somme) / coef;
  if (besoin <= 0) out.innerHTML = `🎉 Objectif <strong>${fmt(obj)}</strong> déjà atteint quelle que soit la prochaine note.`;
  else if (besoin > 20) out.innerHTML = `Il faudrait <strong>${fmt(besoin)}/20</strong> : objectif hors de portée sur un seul devoir de coef. ${coef}.`;
  else out.innerHTML = `Il vous faut au moins <strong style="color:${couleur(besoin)}">${fmt(besoin)}/20</strong> au prochain devoir (coef. ${coef}) pour atteindre ${fmt(obj)} de moyenne.`;
}

$('#formulaire').addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.target, err = $('#erreurs');
  const data = Object.fromEntries(new FormData(f));
  const erreurs = [];
  if (!data.matiere.trim()) erreurs.push('Matière obligatoire.');
  const n = parseFloat(data.note);
  if (isNaN(n) || n < 0 || n > 20) erreurs.push('Note entre 0 et 20.');
  if (erreurs.length) { err.textContent = erreurs.join(' '); return; }
  const r = await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
  const res = await r.json();
  if (!r.ok) { err.textContent = (res.erreurs || ['Erreur.']).join(' '); return; }
  err.textContent = '';
  f.note.value = ''; f.intitule.value = '';
  charger();
});

$('#tableau').addEventListener('click', async (e) => {
  const b = e.target.closest('.suppr');
  if (!b || !confirm('Supprimer cette note ?')) return;
  await fetch(`${API}?id=${encodeURIComponent(b.dataset.id)}`, { method: 'DELETE' });
  charger();
});

$('#btn-vider').addEventListener('click', async () => {
  if (!confirm('Effacer toutes les notes ?')) return;
  await fetch(`${API}?id=all`, { method: 'DELETE' });
  charger();
});

$('#form-objectif').addEventListener('input', objectif);
document.querySelector('input[name=date]').value = new Date().toISOString().slice(0, 10);
charger();
