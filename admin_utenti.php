<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['logged']) || $_SESSION['ruolo'] !== 'admin') {
    header('Location: login.html');
    exit;
}

require 'db.php';
$pdo = getPDO();

// Recupera utenti con conteggio donazioni
$utenti = $pdo->query("
    SELECT u.id, u.nome, u.email, u.ruolo, u.attivo, u.creato_il,
           COUNT(d.id) AS num_donazioni,
           COALESCE(SUM(d.importo), 0) AS totale_donato
    FROM utenti u
    LEFT JOIN donazioni d ON d.utente_id = u.id
    GROUP BY u.id
    ORDER BY u.creato_il DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestione Utenti - Bimbi al Sicuro</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .navbar-custom { background-color: #e65c00; }
    .btn-custom { background-color: #e65c00; border-color: #e65c00; color: #fff; }
    .btn-custom:hover { background-color: #cc5200; color: #fff; }
    .text-custom { color: #e65c00; }
  </style>
</head>
<body>
  <nav class="navbar navbar-custom">
    <div class="container-fluid">
      <span class="navbar-brand text-white fw-bold">Admin – Gestione Utenti</span>
      <div>
        <a href="dashboard.php" class="btn btn-light btn-sm me-2">← Dashboard</a>
        <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
      </div>
    </div>
  </nav>

  <div class="container mt-4">

    <div id="globalAlert" class="alert d-none"></div>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="text-custom mb-0">Utenti registrati (<?= count($utenti) ?>)</h4>
      <button class="btn btn-custom" data-bs-toggle="modal" data-bs-target="#modalCrea">
        + Nuovo Utente
      </button>
    </div>

    <div class="card shadow-sm">
      <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Nome</th>
              <th>Email</th>
              <th>Ruolo</th>
              <th>Stato</th>
              <th>Donazioni</th>
              <th>Totale donato</th>
              <th>Iscritto</th>
              <th>Azioni</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($utenti as $u): ?>
            <tr id="row-<?= $u['id'] ?>">
              <td><?= $u['id'] ?></td>
              <td><?= htmlspecialchars($u['nome']) ?></td>
              <td><?= htmlspecialchars($u['email']) ?></td>
              <td>
                <span class="badge <?= $u['ruolo'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?>">
                  <?= $u['ruolo'] ?>
                </span>
              </td>
              <td>
                <span class="badge <?= $u['attivo'] ? 'bg-success' : 'bg-warning text-dark' ?>">
                  <?= $u['attivo'] ? 'Attivo' : 'Disattivo' ?>
                </span>
              </td>
              <td><?= $u['num_donazioni'] ?></td>
              <td>€ <?= number_format($u['totale_donato'], 2, ',', '.') ?></td>
              <td><?= date('d/m/Y', strtotime($u['creato_il'])) ?></td>
              <td>
                <button class="btn btn-sm btn-outline-primary me-1"
                        onclick="apriModifica(<?= htmlspecialchars(json_encode($u)) ?>)">
                  Modifica
                </button>
                <button class="btn btn-sm btn-outline-<?= $u['attivo'] ? 'warning' : 'success' ?> me-1"
                        onclick="toggleAttivo(<?= $u['id'] ?>, <?= $u['attivo'] ?>)">
                  <?= $u['attivo'] ? 'Disattiva' : 'Attiva' ?>
                </button>
                <button class="btn btn-sm btn-outline-danger"
                        onclick="eliminaUtente(<?= $u['id'] ?>, '<?= htmlspecialchars($u['nome']) ?>')">
                  Elimina
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal CREA utente -->
  <div class="modal fade" id="modalCrea" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title text-custom">Nuovo Utente</h5>
          <button class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="alertCrea" class="alert d-none"></div>
          <div class="mb-3">
            <label class="form-label">Nome</label>
            <input type="text" id="creaNome" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" id="creaEmail" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" id="creaPassword" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Ruolo</label>
            <select id="creaRuolo" class="form-select">
              <option value="utente">utente</option>
              <option value="admin">admin</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
          <button class="btn btn-custom" onclick="creaUtente()">Crea</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal MODIFICA utente -->
  <div class="modal fade" id="modalModifica" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title text-custom">Modifica Utente</h5>
          <button class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="alertModifica" class="alert d-none"></div>
          <input type="hidden" id="modId">
          <div class="mb-3">
            <label class="form-label">Nome</label>
            <input type="text" id="modNome" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" id="modEmail" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Ruolo</label>
            <select id="modRuolo" class="form-select">
              <option value="utente">utente</option>
              <option value="admin">admin</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Nuova Password <small class="text-muted">(lascia vuoto per non cambiare)</small></label>
            <input type="password" id="modPassword" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
          <button class="btn btn-custom" onclick="salvaModifica()">Salva</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
  <script>
    function showAlert(id, msg, type = 'danger') {
      const el = document.getElementById(id);
      el.textContent = msg;
      el.className = 'alert alert-' + type;
    }

    function apiCall(body) {
      return fetch('admin_utenti_api.php', {
        method: 'POST',
        body: new URLSearchParams(body)
      }).then(r => r.json());
    }

    // ── Crea ──────────────────────────────────────────────────
    function creaUtente() {
      const nome     = document.getElementById('creaNome').value.trim();
      const email    = document.getElementById('creaEmail').value.trim();
      const password = document.getElementById('creaPassword').value;
      const ruolo    = document.getElementById('creaRuolo').value;

      if (!nome || !email || !password) {
        showAlert('alertCrea', 'Compila tutti i campi obbligatori.'); return;
      }

      apiCall({ azione: 'crea', nome, email, password, ruolo })
        .then(d => {
          if (d.success) {
            showAlert('alertCrea', 'Utente creato!', 'success');
            setTimeout(() => location.reload(), 900);
          } else {
            showAlert('alertCrea', d.error || 'Errore.');
          }
        });
    }

    // ── Modifica ──────────────────────────────────────────────
    function apriModifica(u) {
      document.getElementById('modId').value    = u.id;
      document.getElementById('modNome').value  = u.nome;
      document.getElementById('modEmail').value = u.email;
      document.getElementById('modRuolo').value = u.ruolo;
      document.getElementById('modPassword').value = '';
      document.getElementById('alertModifica').className = 'alert d-none';
      new bootstrap.Modal(document.getElementById('modalModifica')).show();
    }

    function salvaModifica() {
      const id       = document.getElementById('modId').value;
      const nome     = document.getElementById('modNome').value.trim();
      const email    = document.getElementById('modEmail').value.trim();
      const ruolo    = document.getElementById('modRuolo').value;
      const password = document.getElementById('modPassword').value;

      if (!nome || !email) {
        showAlert('alertModifica', 'Nome ed email obbligatori.'); return;
      }

      apiCall({ azione: 'aggiorna', id, nome, email, ruolo, password })
        .then(d => {
          if (d.success) {
            showAlert('alertModifica', 'Salvato!', 'success');
            setTimeout(() => location.reload(), 900);
          } else {
            showAlert('alertModifica', d.error || 'Errore.');
          }
        });
    }

    // ── Toggle attivo ─────────────────────────────────────────
    function toggleAttivo(id, attivo) {
      const azione = attivo ? 'disattiva' : 'attiva';
      if (!confirm(`Confermi di voler ${azione}re questo utente?`)) return;

      apiCall({ azione: 'toggle_attivo', id })
        .then(d => {
          if (d.success) location.reload();
          else alert(d.error || 'Errore.');
        });
    }

    // ── Elimina ───────────────────────────────────────────────
    function eliminaUtente(id, nome) {
      if (!confirm(`Eliminare definitivamente l'utente "${nome}"?\nLe sue donazioni rimarranno nel DB.`)) return;

      apiCall({ azione: 'elimina', id })
        .then(d => {
          if (d.success) {
            document.getElementById('row-' + id)?.remove();
            showAlert('globalAlert', `Utente "${nome}" eliminato.`, 'warning');
          } else {
            alert(d.error || 'Errore.');
          }
        });
    }
  </script>
</body>
</html>
