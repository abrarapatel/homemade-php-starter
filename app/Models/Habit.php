<?php
// app/Models/Habit.php

namespace App\Models;

use App\Core\Database;
use PDO;

class Habit
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /**
     * Fetch all habit tracker entries ordered from newest to oldest.
     */
    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, `date`, `hour`, `value`, created_at FROM habit_tracker ORDER BY `date` DESC, `hour` DESC, id DESC'
        );

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'formatRow'], $rows);
    }

    /**
     * Insert a new habit tracker entry and return the created record.
     */
    public function create(string $date, int $hour, string $value): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO habit_tracker (`date`, `hour`, `value`) VALUES (:date, :hour, :value)'
        );
        $stmt->execute([
            ':date'  => $date,
            ':hour'  => $hour,
            ':value' => $value,
        ]);

        $id = (int) $this->db->lastInsertId();
        $fetchStmt = $this->db->prepare(
            'SELECT id, `date`, `hour`, `value`, created_at FROM habit_tracker WHERE id = :id LIMIT 1'
        );
        $fetchStmt->execute([':id' => $id]);
        $row = $fetchStmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return [
                'id'         => $id,
                'date'       => $date,
                'hour'       => $hour,
                'value'      => $value,
                'created_at' => null,
            ];
        }

        return $this->formatRow($row);
    }

    private function formatRow(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'date'       => (string) $row['date'],
            'hour'       => (int) $row['hour'],
            'value'      => (string) $row['value'],
            'created_at' => isset($row['created_at']) ? (string) $row['created_at'] : null,
        ];
    }
}
