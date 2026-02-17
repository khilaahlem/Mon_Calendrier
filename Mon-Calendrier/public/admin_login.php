<?php
session_start();
require '../src/calendar/bootstrap.php';

$title = 'Connexion Administrateur';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Une adresse email valide est requise.';
    }
    if (empty($password)) {
        $errors[] = 'Le mot de passe est requis.';
    }

    if (empty($errors)) {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('SELECT id, username, password, email_verified, role FROM users WHERE email = ? AND role = ?');
        $stmt->execute([$email, 'admin']);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header('Location: manage.php');
            exit();
        } else {
            $errors[] = 'Email ou mot de passe incorrect, ou vous n\'êtes pas administrateur.';
        }
    }
}
require '../views/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h2 class="text-center mb-4">Connexion Administrateur</h2>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= h($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <form method="post" class="login-form">
                <div class="mb-3">
                    <label for="email" class="form-label">Adresse email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Mot de passe</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Se connecter en tant qu'admin</button>
            </form>
            <p class="text-center mt-3"><a href="login.php">Connexion utilisateur</a></p>
        </div>
    </div>
</div>

<?php require '../views/footer.php'; ?>