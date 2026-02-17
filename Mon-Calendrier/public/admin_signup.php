<?php
session_start();
require '../src/calendar/bootstrap.php';

$title = 'Inscription Administrateur';
require '../views/header.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $adminCode = $_POST['admin_code'] ?? '';

    if (empty($username)) {
        $errors[] = 'Le nom d\'utilisateur est requis.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Une adresse email valide est requise.';
    }
    if (empty($password)) {
        $errors[] = 'Le mot de passe est requis.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if ($adminCode !== 'ADMIN2026') {  // Secret code for admin signup
        $errors[] = 'Code administrateur incorrect.';
    }

    if (empty($errors)) {
        $pdo = get_pdo();
        // Check if email already exists
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Cette adresse email est déjà utilisée.';
        } else {
            // Hash password securely
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            // Generate verification token
            $verificationToken = bin2hex(random_bytes(32));
            // Insert admin user
            $stmt = $pdo->prepare('INSERT INTO users (username, email, password, role, email_verified, verification_token) VALUES (?, ?, ?, ?, ?, ?)');
            if ($stmt->execute([$username, $email, $hashedPassword, 'admin', 1, $verificationToken])) {
                $success = true;
            } else {
                $errors[] = 'Erreur lors de l\'inscription.';
            }
        }
    }
}
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h2 class="text-center mb-4">Inscription Administrateur</h2>
            <?php if ($success): ?>
                <div class="alert alert-success">Votre compte administrateur a été créé avec succès ! Vous pouvez maintenant vous connecter.</div>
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
            <form method="post" class="signup-form">
                <div class="mb-3">
                    <label for="username" class="form-label">Nom d'utilisateur</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Adresse email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Mot de passe</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>
                <div class="mb-3">
                    <label for="admin_code" class="form-label">Code administrateur</label>
                    <input type="text" class="form-control" id="admin_code" name="admin_code" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Créer un compte administrateur</button>
            </form>
            <p class="text-center mt-3"><a href="signup.php">Inscription utilisateur</a> | <a href="admin_login.php">Connexion admin</a></p>
        </div>
    </div>
</div>

<?php require '../views/footer.php'; ?>