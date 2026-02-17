<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require '../src/calendar/bootstrap.php';
require '../src/calendar/Requests.php';

$title = 'Nouvelle demande';
require '../views/header.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titleReq = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';

    if (empty($titleReq)) {
        $errors[] = 'Le titre est requis.';
    }
    if (empty($description)) {
        $errors[] = 'La description est requise.';
    }
    if (empty($startDate)) {
        $errors[] = 'La date de début est requise.';
    }
    if (!empty($startDate) && !strtotime($startDate)) {
        $errors[] = 'La date de début n\'est pas valide.';
    }
    if (!empty($startDate) && strtotime($startDate) < time()) {
        $errors[] = 'La date de début ne peut pas être antérieure à la date et l\'heure actuelles.';
    }
    if (!empty($endDate) && !strtotime($endDate)) {
        $errors[] = 'La date de fin n\'est pas valide.';
    }
    if (!empty($startDate) && !empty($endDate) && strtotime($startDate) > strtotime($endDate)) {
        $errors[] = 'La date de fin doit être après la date de début.';
    }

    if (empty($errors)) {
        $pdo = get_pdo();
        $requestsManager = new calendar\Requests($pdo);
        if ($requestsManager->createRequest($_SESSION['user_id'], $titleReq, $description, $startDate, $endDate ?: null)) {
            $success = true;
        } else {
            $errors[] = 'Erreur lors de la création de la demande.';
        }
    }
}
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h2 class="text-center mb-4">Soumettre une demande de travail</h2>
            <?php if ($success): ?>
                <div class="alert alert-success">Votre demande a été soumise avec succès !</div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= h($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <form method="post" class="request-form">
                <div class="mb-3">
                    <label for="title" class="form-label">Titre de la demande</label>
                    <input type="text" class="form-control" id="title" name="title" required>
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                </div>
                <div class="mb-3">
                    <label for="start_date" class="form-label">Date de début</label>
                    <input type="datetime-local" class="form-control" id="start_date" name="start_date" required min="<?= date('Y-m-d\TH:i') ?>">
                    <small class="form-text text-muted">La date et l'heure ne peuvent pas être dans le passé.</small>
                </div>
                <div class="mb-3">
                    <label for="end_date" class="form-label">Date de fin (optionnel)</label>
                    <input type="datetime-local" class="form-control" id="end_date" name="end_date" min="<?= date('Y-m-d\TH:i') ?>">
                </div>
                <button type="submit" class="btn btn-primary w-100">Soumettre la demande</button>
            </form>
        </div>
    </div>
</div>

<?php require '../views/footer.php'; ?>