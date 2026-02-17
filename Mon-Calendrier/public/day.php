<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require '../src/calendar/bootstrap.php';
require '../src/calendar/Requests.php';

$title = 'Détail du jour';
require '../views/header.php';

$pdo = get_pdo();
$requestsManager = new calendar\Requests($pdo);
$isAdmin = ($_SESSION['role'] ?? 'user') === 'admin';

$dateParam = $_GET['date'] ?? '';
$errors = [];

if (empty($dateParam)) {
    $errors[] = 'Date non spécifiée.';
    $dateObj = null;
} else {
    $dateObj = DateTime::createFromFormat('Y-m-d', $dateParam);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $dateParam) {
        $errors[] = 'Date invalide.';
        $dateObj = null;
    }
}

$requests = [];
if ($dateObj) {
    $start = (clone $dateObj)->setTime(0, 0, 0);
    $end = (clone $dateObj)->setTime(23, 59, 59);
    $requests = $requestsManager->getRequestsBetween($start, $end, $_SESSION['user_id'], $isAdmin);
}

$month = $dateObj ? (int)$dateObj->format('n') : (int)date('n');
$year = $dateObj ? (int)$dateObj->format('Y') : (int)date('Y');
?>

<div class="container mt-5">
    <div class="d-flex flex-row align-items-center justify-content-between mb-4">
        <h2 class="mb-0">
            <?php if ($dateObj): ?>
                <i class="fas fa-calendar-day me-2"></i>
                Demandes du <?= $dateObj->format('d/m/Y') ?>
            <?php else: ?>
                Détail du jour
            <?php endif; ?>
        </h2>
        <div>
            <a href="index.php?month=<?= $month ?>&year=<?= $year ?>" class="btn btn-primary">
                <i class="fas fa-arrow-left me-1"></i> Retour au calendrier
            </a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?>
                    <li><?= h($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php elseif ($dateObj): ?>
        <?php if (empty($requests)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                Aucune demande pour ce jour.
            </div>
        <?php else: ?>
            <div class="list-group">
                <?php foreach ($requests as $request):
                    $statusClass = '';
                    switch ($request['status']) {
                        case 'validé': $statusClass = 'status-validé'; break;
                        case 'refusé': $statusClass = 'status-refusé'; break;
                        case 'en cours': $statusClass = 'status-en-cours'; break;
                    }
                ?>
                    <div class="list-group-item d-flex justify-content-between align-items-start mb-2 rounded border">
                        <div class="ms-2 me-auto">
                            <div class="fw-bold">
                                <?= (new DateTime($request['start_date']))->format('H:i') ?>
                                — <?= h($request['title']) ?>
                            </div>
                            <p class="mb-1 text-muted small"><?= h($request['description']) ?></p>
                            <?php if ($isAdmin): ?>
                                <small class="text-muted"><?= h($request['username']) ?></small>
                            <?php endif; ?>
                            <?php if ($request['status'] === 'refusé' && !empty($request['refusal_reason'])): ?>
                                <div class="alert alert-danger py-2 px-3 mt-2 small"><?= h($request['refusal_reason']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="status-badge <?= $statusClass ?> ms-2"><?= h(ucfirst($request['status'])) ?></span>
                        <div class="ms-2">
                            <?php if ($isAdmin): ?>
                                <a href="manage.php" class="btn btn-sm btn-primary">Gérer</a>
                            <?php elseif ((int)$request['user_id'] === (int)$_SESSION['user_id']): ?>
                                <a href="user_requests.php" class="btn btn-sm btn-outline-primary">Voir / Éditer</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require '../views/footer.php'; ?>
