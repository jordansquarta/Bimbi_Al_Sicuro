<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

// Solo admin
if (!isset($_SESSION['logged']) || $_SESSION['ruolo'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Accesso negato']);
    exit;
}

$pdo    = getPDO();
$azione = trim($_POST['azione'] ?? '');

// ─── CREA ─────────────────────────────────────────────────────────────────────
if ($azione === 'crea') {
    $nome     = trim($_POST['nome']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $ruolo    = $_POST['ruolo']         ?? 'utente';

    if (strlen($nome) < 2)               { echo json_encode(['success'=>false,'error'=>'Nome troppo corto']); exit; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['success'=>false,'error'=>'Email non valida']); exit; }
    if (strlen($password) < 8)           { echo json_encode(['success'=>false,'error'=>'Password min. 8 caratteri']); exit; }
    if (!in_array($ruolo, ['admin','utente'])) $ruolo = 'utente';

    $stmt = $pdo->prepare("SELECT id FROM utenti WHERE email = :email");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) { echo json_encode(['success'=>false,'error'=>'Email già esistente']); exit; }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare("INSERT INTO utenti (nome, email, password, ruolo) VALUES (:nome,:email,:password,:ruolo)");
    $stmt->execute([':nome'=>$nome, ':email'=>$email, ':password'=>$hash, ':ruolo'=>$ruolo]);

    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    exit;
}

// ─── AGGIORNA ─────────────────────────────────────────────────────────────────
if ($azione === 'aggiorna') {
    $id       = (int) ($_POST['id']       ?? 0);
    $nome     = trim($_POST['nome']       ?? '');
    $email    = trim($_POST['email']      ?? '');
    $ruolo    = $_POST['ruolo']           ?? 'utente';
    $password = $_POST['password']        ?? '';

    if (!$id)                            { echo json_encode(['success'=>false,'error'=>'ID non valido']); exit; }
    if (strlen($nome) < 2)               { echo json_encode(['success'=>false,'error'=>'Nome troppo corto']); exit; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['success'=>false,'error'=>'Email non valida']); exit; }
    if (!in_array($ruolo, ['admin','utente'])) $ruolo = 'utente';

    // Email duplicata su altro utente
    $stmt = $pdo->prepare("SELECT id FROM utenti WHERE email = :email AND id != :id");
    $stmt->execute([':email' => $email, ':id' => $id]);
    if ($stmt->fetch()) { echo json_encode(['success'=>false,'error'=>'Email già usata da altro utente']); exit; }

    if ($password !== '') {
        if (strlen($password) < 8) { echo json_encode(['success'=>false,'error'=>'Password min. 8 caratteri']); exit; }
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare("UPDATE utenti SET nome=:nome, email=:email, ruolo=:ruolo, password=:password WHERE id=:id");
        $stmt->execute([':nome'=>$nome,':email'=>$email,':ruolo'=>$ruolo,':password'=>$hash,':id'=>$id]);
    } else {
        $stmt = $pdo->prepare("UPDATE utenti SET nome=:nome, email=:email, ruolo=:ruolo WHERE id=:id");
        $stmt->execute([':nome'=>$nome,':email'=>$email,':ruolo'=>$ruolo,':id'=>$id]);
    }

    echo json_encode(['success' => true]);
    exit;
}

// ─── TOGGLE ATTIVO ────────────────────────────────────────────────────────────
if ($azione === 'toggle_attivo') {
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'error'=>'ID non valido']); exit; }

    // Non disattivare se stesso
    if ($id === (int) $_SESSION['utente_id']) {
        echo json_encode(['success'=>false,'error'=>'Non puoi disattivare te stesso']); exit;
    }

    $stmt = $pdo->prepare("UPDATE utenti SET attivo = NOT attivo WHERE id = :id");
    $stmt->execute([':id' => $id]);
    echo json_encode(['success' => true]);
    exit;
}

// ─── ELIMINA ──────────────────────────────────────────────────────────────────
if ($azione === 'elimina') {
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'error'=>'ID non valido']); exit; }

    if ($id === (int) $_SESSION['utente_id']) {
        echo json_encode(['success'=>false,'error'=>'Non puoi eliminare te stesso']); exit;
    }

    // Le donazioni restano nel DB (utente_id → SET NULL via FK)
    $stmt = $pdo->prepare("DELETE FROM utenti WHERE id = :id");
    $stmt->execute([':id' => $id]);
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Azione non riconosciuta']);
