<?php
session_start();
require 'vendor/autoload.php';
require 'db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo non consentito']);
    exit;
}

$nome      = trim($_POST['nome']    ?? '');
$email     = trim($_POST['email']   ?? '');
$importo   = trim($_POST['importo'] ?? '');
$metodo    = trim($_POST['metodo']  ?? '');

// utente_id solo se loggato
$utente_id = isset($_SESSION['logged']) ? (int) $_SESSION['utente_id'] : null;

// Salva donazione nel DB, collegata all'utente se autenticato
try {
    $pdo  = getPDO();
    $stmt = $pdo->prepare("
        INSERT INTO donazioni (nome, email, importo, metodo, utente_id)
        VALUES (:nome, :email, :importo, :metodo, :utente_id)
    ");
    $stmt->execute([
        ':nome'      => $nome,
        ':email'     => $email,
        ':importo'   => (float) $importo,
        ':metodo'    => $metodo,
        ':utente_id' => $utente_id,
    ]);
    $idDonazione = $pdo->lastInsertId();

} catch (PDOException $e) {
    error_log('Errore salvataggio donazione: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Errore nel salvataggio della donazione']);
    exit;
}

// Invio email di ringraziamento
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'bimbialsicuro26@gmail.com';
    $mail->Password   = 'hjzp ouhz rrrh oqdc';
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom('bimbialsicuro26@gmail.com', 'Bimbi al Sicuro');
    $mail->addAddress($email, $nome);

    $mail->isHTML(true);
    $mail->Subject = 'Grazie per la tua donazione!';
    $mail->Body    = "
        <h2>Grazie $nome!</h2>
        <p>Donazione ricevuta: <strong>€ $importo</strong></p>
        <p>Metodo: $metodo</p>
        <p>Data: " . date('d/m/Y H:i') . "</p>
        <p>Riferimento: <strong>#$idDonazione</strong></p>
        <hr>
        <p>Grazie per il tuo supporto a <strong>Bimbi al Sicuro</strong>!</p>
    ";

    $mail->send();

    echo json_encode([
        'success'      => true,
        'id_donazione' => $idDonazione
    ]);

} catch (Exception $e) {
    // La donazione è già salvata anche se l'email fallisce
    error_log('Errore invio email: ' . $mail->ErrorInfo);
    echo json_encode([
        'success'      => true,
        'id_donazione' => $idDonazione,
        'warning'      => 'Donazione registrata, errore email: ' . $mail->ErrorInfo
    ]);
}
