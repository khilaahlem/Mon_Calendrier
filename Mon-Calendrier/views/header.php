<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? h($title): 'Mon calendrier'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="./css/calendar.css?v=<?= time() ?>">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Theme toggle functionality
        function initThemeToggle() {
            const themeToggle = document.getElementById('theme-toggle');
            if (!themeToggle) {
                console.error('Theme toggle button not found');
                return;
            }
            const html = document.documentElement;
            const icon = themeToggle.querySelector('i');
            if (!icon) {
                console.error('Icon not found in theme toggle button');
                return;
            }

            // Load saved theme
            const savedTheme = localStorage.getItem('theme') || 'light';
            console.log('Loading saved theme:', savedTheme);

            if (savedTheme === 'dark') {
                html.setAttribute('data-theme', 'dark');
                icon.className = 'fas fa-sun';
                console.log('Applied dark theme');
            } else {
                html.removeAttribute('data-theme'); // Ensure light theme
                icon.className = 'fas fa-moon';
                console.log('Applied light theme');
            }

            // Toggle theme on button click
            themeToggle.addEventListener('click', function() {
                const currentTheme = html.getAttribute('data-theme');
                console.log('Current theme before toggle:', currentTheme);

                if (currentTheme === 'dark') {
                    html.removeAttribute('data-theme');
                    localStorage.setItem('theme', 'light');
                    icon.className = 'fas fa-moon';
                    console.log('Switched to light theme');
                } else {
                    html.setAttribute('data-theme', 'dark');
                    localStorage.setItem('theme', 'dark');
                    icon.className = 'fas fa-sun';
                    console.log('Switched to dark theme');
                }

                // Force style recalculation
                html.style.display = 'none';
                html.offsetHeight; // Trigger reflow
                html.style.display = '';

                // Force CSS variable update
                const computedStyle = getComputedStyle(html);
                const bgPrimary = computedStyle.getPropertyValue('--bg-primary');
                console.log('Background primary after toggle:', bgPrimary);

                // If theme didn't change properly, force page reload
                setTimeout(() => {
                    const currentBgPrimary = getComputedStyle(html).getPropertyValue('--bg-primary').trim();
                    const newTheme = html.getAttribute('data-theme');
                    const expectedBgPrimary = newTheme === 'dark' ? '#0f1419' : '#f0f9f4';
                    console.log('Expected background:', expectedBgPrimary, 'Current:', currentBgPrimary);
                    if (currentBgPrimary !== expectedBgPrimary) {
                        console.log('Theme change failed, reloading page...');
                        window.location.reload();
                    }
                }, 100);
            });
        }

        // Try to initialize immediately, then after a delay in case DOM isn't ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initThemeToggle);
        } else {
            initThemeToggle();
        }

        // Also try after a short delay to ensure Bootstrap has initialized
        setTimeout(initThemeToggle, 100);
    </script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-3 sticky-top">
        <div class="container-fluid">
            <a href="index.php" class="navbar-brand">
                <i class="fas fa-calendar-alt me-2"></i>Mon Calendrier
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto align-items-center">
                    <button id="theme-toggle" class="theme-toggle me-3" title="Basculer le thème">
                        <i class="fas fa-moon"></i>
                    </button>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <span class="navbar-text me-3">
                            <i class="fas fa-user me-1"></i> Bienvenue, <?= htmlspecialchars($_SESSION['username']); ?>
                        </span>
                        <a href="user_requests.php" class="nav-link">
                            <i class="fas fa-list me-1"></i>Mes demandes
                        </a>
                        <?php if (($_SESSION['role'] ?? 'user') === 'admin'): ?>
                            <a href="manage.php" class="nav-link">
                                <i class="fas fa-cog me-1"></i>Gérer
                            </a>
                        <?php endif; ?>
                        <a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt me-1"></i>Se déconnecter
                        </a>
                    <?php else: ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-light dropdown-toggle" type="button" id="authDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-sign-in-alt me-1"></i>Connexion / Inscription
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="authDropdown">
                                <li><a class="dropdown-item" href="login.php">
                                    <i class="fas fa-sign-in-alt me-2"></i>Se connecter (Utilisateur)
                                </a></li>
                                <li><a class="dropdown-item" href="admin_login.php">
                                    <i class="fas fa-user-shield me-2"></i>Se connecter (Admin)
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="signup.php">
                                    <i class="fas fa-user-plus me-2"></i>S'inscrire (Utilisateur)
                                </a></li>
                                <li><a class="dropdown-item" href="admin_signup.php">
                                    <i class="fas fa-user-cog me-2"></i>S'inscrire (Admin)
                                </a></li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
