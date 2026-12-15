<?php
namespace App\Core;

use App\Config\Database;
use PDO;

abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    protected function lastInsertIdFor(string $table): int
    {
        if (Database::isPgsql()) {
            return (int)$this->db->lastInsertId($table . '_id_seq');
        }
        return (int)$this->db->lastInsertId();
    }
}
