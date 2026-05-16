<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo non consentito']);
    exit;
}

$nome     = trim($_POST['nome']     ?? '');
$email    = trim($_POST['email']    ?? '');
$password = trim($_POST['password'] ?? '');
$conferma = trim($_POST['conferma'] ?? '');

// Validazione
if (strlen($nome) < 2 || strlen($nome) > 100) {
    echo json_encode(['success' => false, 'error' => 'Nome non valido (2-100 caratteri)']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Email non valida']);
    exit;
}
if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'error' => 'La password deve avere almeno 8 caratteri']);
    exit;
}
if ($password !== $conferma) {
    echo json_encode(['success' => false, 'error' => 'Le password non coincidono']);
    exit;
}

try {
    $pdo = getPDO();

    // Controlla email duplicata
    $stmt = $pdo->prepare("SELECT id FROM utenti WHERE email = :email");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Email già registrata']);
        exit;
    }

    // Hash bcrypt
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $pdo->prepare("
        INSERT INTO utenti (nome, email, password, ruolo)
        VALUES (:nome, :email, :password, 'utente')
    ");
    $stmt->execute([
        ':nome'     => $nome,
        ':email'    => $email,
        ':password' => $hash,
    ]);
    $id = $pdo->lastInsertId();

    // Login automatico dopo registrazione
    $_SESSION['logged']    = true;
    $_SESSION['utente_id'] = $id;
    $_SESSION['nome']      = $nome;
    $_SESSION['email']     = $email;
    $_SESSION['ruolo']     = 'utente';

    echo json_encode(['success' => true, 'redirect' => 'profilo.php']);

} catch (PDOException $e) {
    error_log('Errore registrazione: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Errore interno del server']);
}
