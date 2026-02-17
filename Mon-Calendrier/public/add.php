<?php
require '../src/calendar/bootstrap.php';
require '../src/calendar/Events.php';

$errors = [];
$data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    
    // Validation simple
    if (empty($data['name'])) { $errors['name'] = "Le titre est obligatoire"; }
    if (empty($data['start'])) { $errors['start'] = "La date de début est obligatoire"; }
    if (empty($data['end'])) { $errors['end'] = "La date de fin est obligatoire"; }
    if (!empty($data['start']) && !strtotime($data['start'])) { $errors['start'] = "La date de début n'est pas valide"; }
    if (!empty($data['end']) && !strtotime($data['end'])) { $errors['end'] = "La date de fin n'est pas valide"; }
    if (!empty($data['start']) && !empty($data['end']) && strtotime($data['start']) > strtotime($data['end'])) { $errors['general'] = "La date de fin doit être après la date de début"; }
    
    if (empty($errors)) {
        $events = new calendar\events(get_pdo());
        $events->create([
            'name' => $data['name'],
            'description' => $data['description'],
            'start' => $data['start'],
            'end' => $data['end']
        ]);
        header('Location: index.php?success=1');
        exit;
    }
}

render('header', ['title' => 'Ajouter un événement']);
?>

<div class="container">
    <h1>Ajouter un événement</h1>

    <form action="" method="post" class="form">
        <div class="row">
            <div class="col-sm-6">
                <div class="form-group mb-3">
                    <label for="name">Titre</label>
                    <input id="name" type="text" name="name" class="form-control" value="<?= isset($data['name']) ? h($data['name']) : ''; ?>">
                    <?php if (isset($errors['name'])): ?>
                        <small class="text-danger"><?= $errors['name']; ?></small>
                    <?php endif; ?>
                </div><br>
            </div>
            <div class="col-sm-6">
                <div class="form-group mb-3">
                    <label for="start">Date et heure de début</label>
                    <input id="start" type="datetime-local" name="start" class="form-control" value="<?= isset($data['start']) ? h($data['start']) : ''; ?>">
                    <?php if (isset($errors['start'])): ?>
                        <small class="text-danger"><?= $errors['start']; ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="form-group mb-3">
                    <label for="end">Date et heure de fin</label>
                    <input id="end" type="datetime-local" name="end" class="form-control" value="<?= isset($data['end']) ? h($data['end']) : ''; ?>">
                    <?php if (isset($errors['end'])): ?>
                        <small class="text-danger"><?= $errors['end']; ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="form-group mb-3">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control"><?= isset($data['description']) ? h($data['description']) : ''; ?></textarea>
        </div>
        <button class="btn btn-primary">Ajouter</button>
    </form>
</div>

<?php require '../views/footer.php'; ?>