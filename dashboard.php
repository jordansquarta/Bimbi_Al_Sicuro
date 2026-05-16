<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['logged']) || $_SESSION['ruolo'] !== 'admin') {
    header('Location: login.html');
    exit;
}

require 'db.php';

try {
    $pdo = getPDO();

    $stmt = $pdo->query("SELECT COALESCE(SUM(importo), 0) AS totale FROM donazioni");
    $totale = $stmt->fetch()['totale'];

    $stmt = $pdo->query("SELECT COUNT(*) AS conteggio FROM donazioni");
    $numeroDonazioni = $stmt->fetch()['conteggio'];

    $stmt = $pdo->query("SELECT COUNT(*) AS conteggio FROM utenti");
    $numeroUtenti = $stmt->fetch()['conteggio'];

    $stmt = $pdo->query("
        SELECT d.nome, d.email, d.importo, d.metodo, d.data, u.id AS utente_id
        FROM donazioni d
        LEFT JOIN utenti u ON u.id = d.utente_id
        ORDER BY d.data DESC LIMIT 5
    ");
    $ultimeDonazioni = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('Errore lettura dashboard: ' . $e->getMessage());
    $totale          = 0;
    $numeroDonazioni = 0;
    $numeroUtenti    = 0;
    $ultimeDonazioni = [];
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - Bimbi al Sicuro</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar" style="background-color: #e65c00;">
    <div class="container-fluid">
      <span class="navbar-brand text-white fw-bold">Dashboard - Bimbi al Sicuro</span>
      <div>
        <span class="text-white me-3">Ciao, <?= htmlspecialchars($_SESSION['nome']) ?>!</span>
        <a href="admin_utenti.php" class="btn btn-light btn-sm me-2">Gestione Utenti</a>
        <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
      </div>
    </div>
  </nav>

  <div class="container mt-4">

    <!-- Statistiche -->
    <div class="row mb-4">
      <div class="col-md-3">
        <div class="card text-center shadow-sm">
          <div class="card-body">
            <h6 class="text-muted">Totale Raccolto</h6>
            <h2 class="text-success">€ <?= number_format($totale, 2, ',', '.') ?></h2>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center shadow-sm">
          <div class="card-body">
            <h6 class="text-muted">Numero Donazioni</h6>
            <h2 style="color: #e65c00;"><?= $numeroDonazioni ?></h2>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center shadow-sm">
          <div class="card-body">
            <h6 class="text-muted">Utenti Registrati</h6>
            <h2 style="color: #e65c00;"><?= $numeroUtenti ?></h2>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center shadow-sm">
          <div class="card-body">
            <h6 class="text-muted">Progetti Attivi</h6>
            <h2>4</h2>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabella ultime donazioni -->
    <div class="card shadow-sm">
      <div class="card-header" style="background-color: #e65c00; color: white;">
        <strong>Ultime 5 Donazioni</strong>
      </div>
      <div class="card-body p-0">
        <?php if (empty($ultimeDonazioni)): ?>
          <p class="text-muted text-center py-4">Nessuna donazione ancora registrata.</p>
        <?php else: ?>
          <table class="table table-striped table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th>Nome</th>
                <th>Email</th>
                <th>Importo</th>
                <th>Metodo</th>
                <th>Utente registrato</th>
                <th>Data</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($ultimeDonazioni as $d): ?>
              <tr>
                <td><?= htmlspecialchars($d['nome']) ?></td>
                <td><?= htmlspecialchars($d['email']) ?></td>
                <td><strong>€ <?= number_format($d['importo'], 2, ',', '.') ?></strong></td>
                <td><?= htmlspecialchars($d['metodo']) ?></td>
                <td>
                  <?php if ($d['utente_id']): ?>
                    <span class="badge bg-success">Sì (ID <?= $d['utente_id'] ?>)</span>
                  <?php else: ?>
                    <span class="badge bg-secondary">Anonima</span>
                  <?php endif; ?>
                </td>
                <td><?= date('d/m/Y H:i', strtotime($d['data'])) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>

    <div class="text-center mt-4 mb-4">
      <a href="admin_utenti.php" class="btn me-2" style="background-color:#e65c00;color:white;">Gestisci Utenti</a>
      <a href="index.html" class="btn btn-secondary">← Torna al sito</a>
    </div>

  </div>
</body>
</html>
