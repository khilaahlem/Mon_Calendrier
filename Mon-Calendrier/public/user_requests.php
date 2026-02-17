<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require '../src/calendar/bootstrap.php';
require '../src/calendar/Requests.php';

$title = 'Mes demandes';


$pdo = get_pdo();
$requestsManager = new calendar\Requests($pdo);

// Initialize variables
$errors = [];
$success = false;

$errors = [];
$success = false;

// Handle edit request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_request_id'])) {
    $id = $_POST['edit_request_id'];
    $titleReq = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : null;

    if (empty($titleReq) || empty($description) || empty($startDate)) {
        $errors[] = 'Tous les champs sont requis.';
    } elseif (!strtotime($startDate)) {
        $errors[] = 'La date de début n\'est pas valide.';
    } elseif (strtotime($startDate) < time()) {
        $errors[] = 'La date de début ne peut pas être antérieure à la date et l\'heure actuelles.';
    } elseif ($endDate && !strtotime($endDate)) {
        $errors[] = 'La date de fin n\'est pas valide.';
    } elseif ($endDate && strtotime($startDate) > strtotime($endDate)) {
        $errors[] = 'La date de fin doit être après la date de début.';
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE requests SET title = ?, description = ?, start_date = ?, end_date = ? WHERE id = ? AND user_id = ?');
            $result = $stmt->execute([$titleReq, $description, $startDate, $endDate, $id, $_SESSION['user_id']]);
            if ($result && $stmt->rowCount() > 0) {
                $success = 'Demande mise à jour avec succès.';
                // Redirect to refresh the page
                header("Location: http://localhost/Mon-Calendrier/public/user_requests.php?success=1", true, 301);
                exit;
            } else {
                $errors[] = 'Erreur lors de la mise à jour de la demande.';
            }
        } catch (Exception $e) {
            $errors[] = 'Erreur système lors de la mise à jour.';
        }
    }
}

// Handle success message from redirect
if (isset($_GET['success'])) {
    $success = 'Demande mise à jour avec succès.';
}

// Get user's requests
$stmt = $pdo->prepare('SELECT * FROM requests WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$_SESSION['user_id']]);
$requests = $stmt->fetchAll();

require '../views/header.php';
?>

<div class="container mt-5">
    <h2 class="mb-4">Mes demandes de travail</h2>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= h($success); ?></div>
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

    <?php if (empty($requests)): ?>
        <p>Vous n'avez pas encore soumis de demandes.</p>
        <a href="request.php" class="btn btn-primary">Soumettre une nouvelle demande</a>
    <?php else: ?>
        <div class="row">
            <?php foreach ($requests as $request): 
                $color = '';
                switch ($request['status']) {
                    case 'validé': $color = 'green'; break;
                    case 'refusé': $color = 'red'; break;
                    case 'en cours': $color = 'orange'; break;
                }
            ?>
                <div class="col-md-6 mb-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header text-white <?php 
                            switch ($request['status']) {
                                case 'validé': echo 'bg-success'; break;
                                case 'refusé': echo 'bg-danger'; break;
                                case 'en cours': echo 'bg-warning'; break;
                            }
                        ?>">
                            <h6 class="mb-0"><i class="fas fa-calendar-check"></i> <?= htmlspecialchars($request['title']) ?> - <?= ucfirst($request['status']) ?></h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-2"><strong>Description:</strong> <?= htmlspecialchars($request['description']) ?></p>
                            <p class="mb-2"><strong>Date de début:</strong> <?= date('d/m/Y H:i', strtotime($request['start_date'])) ?></p>
                            <?php if ($request['end_date']): ?>
                                <p class="mb-2"><strong>Date de fin:</strong> <?= date('d/m/Y H:i', strtotime($request['end_date'])) ?></p>
                            <?php endif; ?>
                            <?php if ($request['status'] === 'refusé' && $request['refusal_reason']): ?>
                                <div class="alert alert-danger mt-3">
                                    <strong>Raison du refus:</strong> <?= htmlspecialchars($request['refusal_reason']) ?>
                                </div>
                            <?php endif; ?>
                            <button class="btn btn-outline-primary btn-sm" onclick="toggleEdit(<?= $request['id'] ?>)">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                        </div>
                        <div id="edit-form-<?= $request['id'] ?>" style="display: none;" class="card-footer">
                            <form method="post">
                                <input type="hidden" name="edit_request_id" value="<?= $request['id'] ?>">
                                <div class="mb-2">
                                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($request['title']) ?>" required>
                                </div>
                                <div class="mb-2">
                                    <textarea name="description" class="form-control" rows="3" required><?= htmlspecialchars($request['description']) ?></textarea>
                                </div>
                                <div class="mb-2">
                                    <input type="datetime-local" name="start_date" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($request['start_date'])) ?>" required min="<?= date('Y-m-d\TH:i') ?>">
                                    <small class="form-text text-muted">La date ne peut pas être dans le passé.</small>
                                </div>
                                <div class="mb-2">
                                    <input type="datetime-local" name="end_date" class="form-control" value="<?= $request['end_date'] ? date('Y-m-d\TH:i', strtotime($request['end_date'])) : '' ?>" min="<?= date('Y-m-d\TH:i') ?>">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Sauvegarder</button>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleEdit(<?= $request['id'] ?>)">Annuler</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleEdit(id) {
    var form = document.getElementById('edit-form-' + id);
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php require '../views/footer.php'; ?>