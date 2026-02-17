<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}
require '../src/calendar/bootstrap.php';
require '../src/calendar/Requests.php';

$title = 'Gérer les demandes';
require '../views/header.php';

$pdo = get_pdo();
$requestsManager = new calendar\Requests($pdo);

// Initialize variables
$errors = [];
$success = false;

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['status'])) {
    $reason = $_POST['refusal_reason'] ?? null;
    $requestId = (int)$_POST['request_id'];
    $status = trim($_POST['status']);

    // Validate status
    $validStatuses = ['en cours', 'validé', 'refusé'];
    if (!in_array($status, $validStatuses)) {
        $errors[] = 'Statut invalide.';
    } else {
        try {
            $result = $requestsManager->updateStatus($requestId, $status, $reason);
            if ($result) {
                $success = 'Statut mis à jour avec succès.';
            } else {
                $errors[] = 'Erreur lors de la mise à jour du statut.';
            }
        } catch (Exception $e) {
            $errors[] = 'Erreur système lors de la mise à jour.';
        }
    }

    // No redirect - show message on same page
}


// Handle new admin creation
$adminErrors = [];
$adminSuccess = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_admin_username'])) {
    $adminUsername = trim($_POST['new_admin_username'] ?? '');
    $adminEmail = trim($_POST['new_admin_email'] ?? '');
    $adminPassword = $_POST['new_admin_password'] ?? '';

    if (empty($adminUsername) || empty($adminEmail) || empty($adminPassword)) {
        $adminErrors[] = 'Tous les champs sont requis.';
    } elseif (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $adminErrors[] = 'Email invalide.';
    } elseif (strlen($adminPassword) < 6) {
        $adminErrors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$adminEmail]);
        if ($stmt->fetch()) {
            $adminErrors[] = 'Cet email est déjà utilisé.';
        } else {
            $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (username, email, password, role, email_verified) VALUES (?, ?, ?, ?, ?)');
            if ($stmt->execute([$adminUsername, $adminEmail, $hashedPassword, 'admin', 1])) {
                $adminSuccess = true;
            } else {
                $adminErrors[] = 'Erreur lors de la création de l\'admin.';
            }
        }
    }
}

// Get all requests
$stmt = $pdo->prepare('SELECT r.*, u.username FROM requests r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC');
$stmt->execute();
$requests = $stmt->fetchAll();
?>

<div class="container mt-5">
    <h2 class="mb-4">Gérer les demandes de travail</h2>

    <h3>Ajouter un nouvel administrateur</h3>
    <?php if ($adminSuccess): ?>
        <div class="alert alert-success">Administrateur créé avec succès !</div>
    <?php endif; ?>
    <?php if (!empty($adminErrors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($adminErrors as $error): ?>
                    <li><?= h($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post" class="mb-4">
        <div class="row">
            <div class="col-md-4">
                <input type="text" name="new_admin_username" class="form-control" placeholder="Nom d'utilisateur" required>
            </div>
            <div class="col-md-4">
                <input type="email" name="new_admin_email" class="form-control" placeholder="Email" required>
            </div>
            <div class="col-md-3">
                <input type="password" name="new_admin_password" class="form-control" placeholder="Mot de passe" required>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary">Ajouter</button>
            </div>
        </div>
    </form>

    <h3 class="mb-4">Les demandes</h3>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="table-responsive">
        <table class="table manage-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Utilisateur</th>
                    <th>Titre</th>
                    <th>Description</th>
                    <th>Date de début</th>
                    <th class="status-column">Statut</th>
                    <th class="actions-column">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($requests as $request): 
                $statusClass = '';
                switch ($request['status']) {
                    case 'validé': $statusClass = 'status-validé'; break;
                    case 'refusé': $statusClass = 'status-refusé'; break;
                    case 'en cours': $statusClass = 'status-en-cours'; break;
                }
            ?>
                <tr>
                    <td><strong><?= $request['id'] ?></strong></td>
                    <td><?= htmlspecialchars($request['username']) ?></td>
                    <td><strong><?= htmlspecialchars($request['title']) ?></strong></td>
                    <td><?= htmlspecialchars(mb_substr($request['description'], 0, 50)) . (mb_strlen($request['description']) > 50 ? '...' : '') ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($request['start_date'])) ?></td>
                    <td class="status-column">
                        <div class="status-display">
                            <span class="status-badge <?= $statusClass ?>">
                                <?= htmlspecialchars(ucfirst($request['status'])) ?>
                            </span>
                        </div>
                        <form method="post" class="table-form">
                            <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                            <div class="status-select-wrapper">
                                <select name="status" class="form-select" onchange="toggleRefusalReason(this, <?= $request['id'] ?>)">
                                    <option value="en cours" <?= $request['status'] === 'en cours' ? 'selected' : '' ?>>En cours</option>
                                    <option value="validé" <?= $request['status'] === 'validé' ? 'selected' : '' ?>>Validé</option>
                                    <option value="refusé" <?= $request['status'] === 'refusé' ? 'selected' : '' ?>>Refusé</option>
                                </select>
                            </div>
                            <div class="refusal-reason-wrapper" id="refusal-wrapper-<?= $request['id'] ?>" style="display: <?= $request['status'] === 'refusé' ? 'block' : 'none' ?>;">
                                <textarea name="refusal_reason" class="form-control" placeholder="Raison du refus..." rows="2"><?= htmlspecialchars($request['refusal_reason'] ?? '') ?></textarea>
                            </div>
                            <button type="submit" class="btn-action btn-update">
                                <i class="fas fa-save"></i>
                                <span>Mettre à jour</span>
                            </button>
                        </form>
                    </td>
                    <td class="actions-column">
                        <div class="action-buttons">
                            <a href="index.php?month=<?= date('n', strtotime($request['start_date'])) ?>&year=<?= date('Y', strtotime($request['start_date'])) ?>" class="btn-action btn-edit" title="Voir dans le calendrier">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Voir</span>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function toggleRefusalReason(selectElement, requestId) {
    const refusalWrapper = document.getElementById('refusal-wrapper-' + requestId);
    if (selectElement.value === 'refusé') {
        refusalWrapper.style.display = 'block';
    } else {
        refusalWrapper.style.display = 'none';
    }
}
</script>

<?php require '../views/footer.php'; ?>