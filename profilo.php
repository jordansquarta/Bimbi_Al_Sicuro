<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['logged'])) {
    header('Location: login.html');
    exit;
}

require 'db.php';

$id    = (int) $_SESSION['utente_id'];
$pdo   = getPDO();

// Carica dati aggiornati dell'utente
$stmt = $pdo->prepare("SELECT nome, email, ruolo, creato_il FROM utenti WHERE id = :id");
$stmt->execute([':id' => $id]);
$utente = $stmt->fetch();

if (!$utente) {
    session_destroy();
    header('Location: login.html');
    exit;
}

// Donazioni dell'utente
$stmt = $pdo->prepare("
    SELECT importo, metodo, data
    FROM donazioni
    WHERE utente_id = :id
    ORDER BY data DESC
");
$stmt->execute([':id' => $id]);
$donazioni = $stmt->fetchAll();

// Totale personale
$stmt = $pdo->prepare("SELECT COALESCE(SUM(importo), 0) AS tot FROM donazioni WHERE utente_id = :id");
$stmt->execute([':id' => $id]);
$totalePersonale = $stmt->fetch()['tot'];
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Il mio Profilo - Bimbi al Sicuro</title>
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
      <span class="navbar-brand text-white fw-bold">Bimbi al Sicuro</span>
      <div>
        <span class="text-white me-3">Ciao, <?= htmlspecialchars($utente['nome']) ?>!</span>
        <?php if ($_SESSION['ruolo'] === 'admin'): ?>
          <a href="dashboard.php" class="btn btn-light btn-sm me-2">Dashboard Admin</a>
        <?php endif; ?>
        <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
      </div>
    </div>
  </nav>

  <div class="container mt-4">

    <div class="row">
      <!-- Info profilo -->
      <div class="col-md-4 mb-4">
        <div class="card shadow-sm h-100">
          <div class="card-header" style="background-color:#e65c00; color:white;">
            <strong>Il mio Profilo</strong>
          </div>
          <div class="card-body">
            <p><strong>Nome:</strong> <?= htmlspecialchars($utente['nome']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($utente['email']) ?></p>
            <p><strong>Ruolo:</strong>
              <span class="badge <?= $utente['ruolo'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?>">
                <?= htmlspecialchars($utente['ruolo']) ?>
              </span>
            </p>
            <p><strong>Iscritto dal:</strong> <?= date('d/m/Y', strtotime($utente['creato_il'])) ?></p>
            <hr>
            <button class="btn btn-custom w-100 mb-2" data-bs-toggle="modal" data-bs-target="#modalModifica">
              Modifica Profilo
            </button>
            <button class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#modalPassword">
              Cambia Password
            </button>
          </div>
        </div>
      </div>

      <!-- Donazioni -->
      <div class="col-md-8 mb-4">
        <div class="card shadow-sm mb-3">
          <div class="card-body text-center">
            <h6 class="text-muted">Totale donato</h6>
            <h2 class="text-success">€ <?= number_format($totalePersonale, 2, ',', '.') ?></h2>
          </div>
        </div>

        <div class="card shadow-sm">
          <div class="card-header" style="background-color:#e65c00; color:white;">
            <strong>Le mie Donazioni</strong>
          </div>
          <div class="card-body p-0">
            <?php if (empty($donazioni)): ?>
              <p class="text-muted text-center py-4">Non hai ancora effettuato donazioni.</p>
            <?php else: ?>
              <table class="table table-striped table-hover mb-0">
                <thead class="table-light">
                  <tr><th>Importo</th><th>Metodo</th><th>Data</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($donazioni as $d): ?>
                  <tr>
                    <td><strong>€ <?= number_format($d['importo'], 2, ',', '.') ?></strong></td>
                    <td><?= htmlspecialchars($d['metodo']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($d['data'])) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="text-center mt-2 mb-4">
      <a href="index.html" class="btn btn-secondary">← Torna al sito</a>
    </div>
  </div>

  <!-- Modal modifica profilo -->
  <div class="modal fade" id="modalModifica" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title text-custom">Modifica Profilo</h5>
          <button class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="alertModifica" class="alert d-none"></div>
          <div class="mb-3">
            <label class="form-label">Nome</label>
            <input type="text" id="nuovoNome" class="form-control"
                   value="<?= htmlspecialchars($utente['nome']) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" id="nuovaEmail" class="form-control"
                   value="<?= htmlspecialchars($utente['email']) ?>">
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
          <button class="btn btn-custom" onclick="salvaModifica()">Salva</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal cambio password -->
  <div class="modal fade" id="modalPassword" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title text-custom">Cambia Password</h5>
          <button class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="alertPassword" class="alert d-none"></div>
          <div class="mb-3">
            <label class="form-label">Password attuale</label>
            <input type="password" id="passAttuale" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Nuova password</label>
            <input type="password" id="passNuova" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Conferma nuova password</label>
            <input type="password" id="passConferma" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
          <button class="btn btn-custom" onclick="cambiaPassword()">Aggiorna</button>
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

    function salvaModifica() {
      const nome  = document.getElementById('nuovoNome').value.trim();
      const email = document.getElementById('nuovaEmail').value.trim();
      if (!nome || !email) { showAlert('alertModifica', 'Compila tutti i campi.'); return; }

      fetch('utente_api.php', {
        method: 'POST',
        body: new URLSearchParams({ azione: 'aggiorna_profilo', nome, email })
      })
      .then(r => r.json())
      .then(d => {
        if (d.success) {
          showAlert('alertModifica', 'Profilo aggiornato!', 'success');
          setTimeout(() => location.reload(), 1000);
        } else {
          showAlert('alertModifica', d.error || 'Errore.');
        }
      });
    }

    function cambiaPassword() {
      const attuale  = document.getElementById('passAttuale').value;
      const nuova    = document.getElementById('passNuova').value;
      const conferma = document.getElementById('passConferma').value;
      if (nuova.length < 8) { showAlert('alertPassword', 'Minimo 8 caratteri.'); return; }
      if (nuova !== conferma) { showAlert('alertPassword', 'Le password non coincidono.'); return; }

      fetch('utente_api.php', {
        method: 'POST',
        body: new URLSearchParams({ azione: 'cambia_password', attuale, nuova, conferma })
      })
      .then(r => r.json())
      .then(d => {
        if (d.success) {
          showAlert('alertPassword', 'Password aggiornata!', 'success');
          setTimeout(() => bootstrap.Modal.getInstance(document.getElementById('modalPassword')).hide(), 1200);
        } else {
          showAlert('alertPassword', d.error || 'Errore.');
        }
      });
    }
  </script>
</body>
</html>
