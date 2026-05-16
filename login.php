<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

$email    = trim($_POST['email']    ?? '');
$password = trim($_POST['password'] ?? '');

try {
    $pdo  = getPDO();
    $stmt = $pdo->prepare("SELECT id, nome, email, password, ruolo, attivo FROM utenti WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $utente = $stmt->fetch();

    if ($utente && $utente['attivo'] && password_verify($password, $utente['password'])) {
        $_SESSION['logged']    = true;
        $_SESSION['utente_id'] = $utente['id'];
        $_SESSION['nome']      = $utente['nome'];
        $_SESSION['email']     = $utente['email'];
        $_SESSION['ruolo']     = $utente['ruolo'];

        if ($utente['ruolo'] === 'admin') {
            header('Location: dashboard.php');
        } else {
            header('Location: profilo.php');
        }
        exit;
    }

} catch (PDOException $e) {
    error_log('Errore login: ' . $e->getMessage());
}

// Credenziali errate o utente disattivato
header('Location: login.html?error=1');
exit;
