<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['logged'])) {
    echo json_encode([
        'logged' => true,
        'nome'   => $_SESSION['nome']      ?? '',
        'email'  => $_SESSION['email']     ?? '',
        'ruolo'  => $_SESSION['ruolo']     ?? 'utente',
    ]);
} else {
    echo json_encode(['logged' => false]);
}
