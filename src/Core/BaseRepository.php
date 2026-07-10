<?php

namespace App\Core;

use PDO;

abstract class BaseRepository
{
    protected PDO $db;
    protected string $table;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAll(string $orderBy = "id DESC"): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY $orderBy";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    public function count(): int
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $stmt = $this->db->query($sql);
        return (int) $stmt->fetch()['total'];
    }

    public function countWhere(string $condition, array $params = []): int
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE $condition";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetch()['total'];
    }

    public function sum(string $column, string $condition = '', array $params = []): float
    {
        $sql = "SELECT COALESCE(SUM($column), 0) as total FROM {$this->table}";
        if ($condition) {
            $sql .= " WHERE $condition";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (float) $stmt->fetch()['total'];
    }

    public function findBy(string $column, string $value): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE $column = :value LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['value' => $value]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    public function create(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $setPart = [];
        foreach (array_keys($data) as $col) {
            $setPart[] = "$col = :$col";
        }
        $setStr = implode(', ', $setPart);
        $data['id'] = $id;
        $sql = "UPDATE {$this->table} SET $setStr WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Recherche avancée avec filtres, tri et pagination
     */
     /**
     * Recherche avancée avec filtres, tri et pagination
     */
    public function search(
        array $filters = [],
        string $sort = 'id',
        string $order = 'DESC',
        int $page = 1,
        int $perPage = 10,
        array $searchableColumns = []
    ): array {
        $whereClauses = [];
        $params = [];

        // Recherche textuelle
        if (!empty($filters['search']) && !empty($searchableColumns)) {
            $search = '%' . $filters['search'] . '%';
            $orConditions = [];
            foreach ($searchableColumns as $col) {
                $orConditions[] = "$col LIKE :search_term";
            }
            $whereClauses[] = '(' . implode(' OR ', $orConditions) . ')';
            $params['search_term'] = $search;
        }

        // Filtres supplémentaires
        foreach ($filters as $key => $value) {
            if ($key !== 'search' && !empty($value)) {
                if ($key === 'id_in' && is_array($value) && !empty($value)) {
                    // Traiter le filtre IN avec des paramètres nommés
                    $placeholders = [];
                    foreach ($value as $index => $val) {
                        $paramName = ":id_in_$index";
                        $placeholders[] = $paramName;
                        $params[$paramName] = $val;
                    }
                    $whereClauses[] = "id IN (" . implode(',', $placeholders) . ")";
                } else {
                    $whereClauses[] = "$key = :$key";
                    $params[$key] = $value;
                }
            }
        }

        $whereSql = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

        // Comptage total
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} $whereSql";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetch()['total'];

        // Pagination
        $offset = ($page - 1) * $perPage;
        $orderSql = "ORDER BY $sort $order";
        $limitSql = "LIMIT $offset, $perPage";

        $sql = "SELECT * FROM {$this->table} $whereSql $orderSql $limitSql";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'lastPage' => ceil($total / $perPage)
        ];
    }
}
