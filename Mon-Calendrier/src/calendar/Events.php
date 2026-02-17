<?php
namespace calendar;

use Exception;

class events {
    private $pdo;

    public function __construct(\PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère les événements entre deux dates
     */
    public function getEventsbetween(\DateTime $start, \DateTime $end): array {
        $sql = "SELECT * FROM Events WHERE start BETWEEN ? AND ?";
        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            $start->format('Y-m-d 00:00:00'),
            $end->format('Y-m-d 23:59:59')
        ]);
        return $statement->fetchAll();
    }

    /**
     * Récupère les événements indexés par jour (Y-m-d)
     */
    public function getEventsBetweenByDay(\DateTime $start, \DateTime $end): array {
        $events = $this->getEventsbetween($start, $end);
        $days = [];
        foreach($events as $event) {
            $date = explode(' ', $event['start'])[0];
            if (!isset($days[$date])) {
                $days[$date] = [];
            }
            $days[$date][] = $event;
        }
        return $days;
    }
    // Dans la classe events
public function find(int $id): \calendar\Event 
{   
    // Utilisation d'une requête préparée pour la sécurité
    $statement = $this->pdo->prepare("SELECT * FROM Events WHERE id = ? LIMIT 1");
    $statement->execute([$id]);
    
    // FETCH_CLASS doit cibler l'objet Event (le modèle)
    $statement->setFetchMode(\PDO::FETCH_CLASS, \calendar\Event::class);
    $result = $statement->fetch();
    
    if ($result === false) {
        throw new \Exception('Aucun résultat trouvé');
    }   
    return $result;
}
// Dans src/calendar/Events.php

/**
 * Crée un événement dans la base de données
 */
public function create(array $data) {
    $statement = $this->pdo->prepare('INSERT INTO Events (name, description, start, end) VALUES (?, ?, ?, ?)');
    return $statement->execute([
        $data['name'],
        $data['description'],
        $data['start'],
        $data['end']
    ]);
}

/**
 * Met à jour un événement dans la base de données
 */
public function update(int $id, array $data) {
    try {
        $statement = $this->pdo->prepare('UPDATE Events SET name = ?, description = ?, start = ?, end = ? WHERE id = ?');
        $result = $statement->execute([
            $data['name'],
            $data['description'],
            $data['start'],
            $data['end'],
            $id
        ]);
        return $result && $statement->rowCount() > 0;
    } catch (Exception $e) {
        error_log('Error updating event: ' . $e->getMessage());
        return false;
    }
}

/**
 * Supprime un événement de la base de données
 */
public function delete(int $id) {
    $statement = $this->pdo->prepare('DELETE FROM Events WHERE id = ?');
    return $statement->execute([$id]); 
}
}