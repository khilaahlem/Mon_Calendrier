    <?php
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
    require '../src/calendar/Month.php';
    require '../src/calendar/Requests.php';
    require '../src/calendar/bootstrap.php';
    
    $pdo=get_pdo();
    $isAdmin = ($_SESSION['role'] ?? 'user') === 'admin';

    // Instanciation correcte
    $requestsManager = new calendar\Requests($pdo);
    $month = new calendar\Month($_GET['month'] ?? null, $_GET['year'] ?? null);
    
    // Calcul des dates
    $start = $month->getStartingDay();
    $start = $start->format('N') === '1' ? $start : (clone $start)->modify('last monday');
    $weeks = $month->getWeeks();
    $end = (clone $start)->modify('+' . (7 * $weeks - 1) . ' days');

    // Récupération des demandes groupés par jour
    $eventsForDays = $requestsManager->getRequestsBetweenByDay($start, $end, $_SESSION['user_id'], $isAdmin);

    $dayLabels = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
    require '../views/header.php';
    ?>

    <div class="d-flex flex-row align-items-center justify-content-between mx-sm-3">
        <h1><?= $month->toString(); ?></h1>
        <div>
            <a href="index.php?month=<?= $month->previousMonth()->month; ?>&year=<?= $month->previousMonth()->year; ?>" class="btn btn-primary">&lt;</a>
            <a href="index.php?month=<?= $month->nextMonth()->month; ?>&year=<?= $month->nextMonth()->year; ?>" class="btn btn-primary">&gt;</a>
            <a href="request.php" class="btn btn-primary">Nouvelle demande</a>
        </div>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">La demande a été enregistrée avec succès !</div>
    <?php endif; ?>

    <table class="calendar__table calendar__table--<?= $weeks; ?>weeks table">
        <thead>
            <tr>
                <?php foreach ($dayLabels as $label): ?>
                    <th><div class="calendar__weekday"><?= $label; ?></div></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php for ($i = 0; $i < $weeks; $i++): ?>
                <tr>
                    <?php foreach ($dayLabels as $k => $label): 
                        $currentDate = (clone $start)->modify("+" . ($k + $i * 7) . " days");
                        $dateKey = $currentDate->format('Y-m-d');
                        ?>
                        <td class="<?= $month->withinMonth($currentDate) ? '' : 'calendar__othermonth'; ?> calendar__cell" data-date="<?= $dateKey ?>"> 
                            <a href="day.php?date=<?= $dateKey ?>" class="calendar__day-link" title="Ouvrir ce jour">
                                <span class="calendar__day"><?= $currentDate->format('d'); ?></span>
                            </a>
                            
                            <?php if (isset($eventsForDays[$dateKey])): ?>
                                <?php foreach ($eventsForDays[$dateKey] as $request): 
                                    $statusClass = '';
                                    switch ($request['status']) {
                                        case 'validé': $statusClass = 'status-validé'; break;
                                        case 'refusé': $statusClass = 'status-refusé'; break;
                                        case 'en cours': $statusClass = 'status-en-cours'; break;
                                    }
                                    ?>
                                    <div class="calendar__event <?= $statusClass ?>" style="font-size: 0.8rem; color: white; padding: 6px 8px; margin-bottom: 4px; border-radius: 6px;">
                                        <strong><?= (new DateTime($request['start_date']))->format('H:i') ?> - <?= htmlspecialchars($request['title']) ?></strong>
                                        <?php if ($isAdmin): ?>
                                            <br><small>(<?= htmlspecialchars($request['username']) ?>)</small>
                                        <?php elseif ($request['user_id'] == $_SESSION['user_id']): ?>
                                            <br><small><a href="user_requests.php" style="color: rgba(255,255,255,0.8); text-decoration: underline;">Éditer</a></small>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>
    <?php  require '../views/footer.php';  ?>
