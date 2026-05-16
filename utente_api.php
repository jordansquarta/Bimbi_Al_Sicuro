<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autenticato']);
    exit;
}

$id     = (int) $_SESSION['utente_id'];
$azione = trim($_POST['azione'] ?? '');
$pdo    = getPDO();

// ─── Aggiorna nome / email ────────────────────────────────────────────────────
if ($azione === 'aggiorna_profilo') {
    $nome  = trim($_POST['nome']  ?? '');
    $email = trim($_POST['email'] ?? '');

    if (strlen($nome) < 2 || strlen($nome) > 100) {
        echo json_encode(['success' => false, 'error' => 'Nome non valido']); exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'error' => 'Email non valida']); exit;
    }

    // Verifica email non già usata da un altro utente
    $stmt = $pdo->prepare("SELECT id FROM utenti WHERE email = :email AND id != :id");
    $stmt->execute([':email' => $email, ':id' => $id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Email già in uso da un altro account']); exit;
    }

    $stmt = $pdo->prepare("UPDATE utenti SET nome = :nome, email = :email WHERE id = :id");
    $stmt->execute([':nome' => $nome, ':email' => $email, ':id' => $id]);

    $_SESSION['nome']  = $nome;
    $_SESSION['email'] = $email;

    echo json_encode(['success' => true]);
    exit;
}

// ─── Cambia password ──────────────────────────────────────────────────────────
if ($azione === 'cambia_password') {
    $attuale  = $_POST['attuale']  ?? '';
    $nuova    = $_POST['nuova']    ?? '';
    $conferma = $_POST['conferma'] ?? '';

    if ($nuova !== $conferma) {
        echo json_encode(['success' => false, 'error' => 'Le password non coincidono']); exit;
    }
    if (strlen($nuova) < 8) {
        echo json_encode(['success' => false, 'error' => 'Minimo 8 caratteri']); exit;
    }

    $stmt = $pdo->prepare("SELECT password FROM utenti WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($attuale, $row['password'])) {
        echo json_encode(['success' => false, 'error' => 'Password attuale errata']); exit;
    }

    $hash = password_hash($nuova, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare("UPDATE utenti SET password = :password WHERE id = :id");
    $stmt->execute([':password' => $hash, ':id' => $id]);

    echo json_encode(['success' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Azione non riconosciuta']);
