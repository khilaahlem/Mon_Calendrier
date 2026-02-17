<?php
require '../src/calendar/bootstrap.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    die('Token manquant.');
}

$pdo = get_pdo();
$stmt = $pdo->prepare('UPDATE users SET email_verified = TRUE, verification_token = NULL WHERE verification_token = ?');
if ($stmt->execute([$token])) {
    if ($stmt->rowCount() > 0) {
        echo 'Votre compte a été vérifié avec succès ! Vous pouvez maintenant vous connecter.';
    } else {
        echo 'Token invalide ou déjà utilisé.';
    }
} else {
    echo 'Erreur lors de la vérification.';
}
?>