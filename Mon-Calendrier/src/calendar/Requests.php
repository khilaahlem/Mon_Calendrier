<?php
namespace calendar;

use Exception;

class Requests {
    private $pdo;

    public function __construct(\PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère les demandes entre deux dates
     */
    public function getRequestsBetween(\DateTime $start, \DateTime $end, $userId = null, $isAdmin = false): array {
        $sql = "SELECT r.*, u.username FROM requests r JOIN users u ON r.user_id = u.id WHERE r.start_date BETWEEN ? AND ?";
        $params = [$start->format('Y-m-d 00:00:00'), $end->format('Y-m-d 23:59:59')];
        if (!$isAdmin) {
            $sql .= " AND r.user_id = ?";
            $params[] = $userId;
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    /**
     * Récupère les demandes indexées par jour (Y-m-d)
     */
    public function getRequestsBetweenByDay(\DateTime $start, \DateTime $end, $userId = null, $isAdmin = false): array {
        $requests = $this->getRequestsBetween($start, $end, $userId, $isAdmin);
        $days = [];
        foreach($requests as $request) {
            $date = explode(' ', $request['start_date'])[0];
            if (!isset($days[$date])) {
                $days[$date] = [];
            }
            $days[$date][] = $request;
        }
        return $days;
    }

    public function createRequest($userId, $title, $description, $startDate, $endDate = null) {
        $stmt = $this->pdo->prepare('INSERT INTO requests (user_id, title, description, start_date, end_date) VALUES (?, ?, ?, ?, ?)');
        return $stmt->execute([$userId, $title, $description, $startDate, $endDate]);
    }

    public function updateStatus($id, $status, $reason = null) {
        try {
            $stmt = $this->pdo->prepare('UPDATE requests SET status = ?, refusal_reason = ? WHERE id = ?');
            $result = $stmt->execute([$status, $reason, $id]);
            return $result && $stmt->rowCount() > 0;
        } catch (Exception $e) {
            // Log error if needed
            error_log('Error updating request status: ' . $e->getMessage());
            return false;
        }
    }
}
?>