<?php

namespace App\Models;

use Core\Database;

class FormModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAllForms($page = 1, $perPage = 100)
    {
        $page = max(1, (int) $page);
        $perPage = max(1, min(200, (int) $perPage));
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare("
            SELECT f.*, fc.name as category_name
            FROM forms f
            LEFT JOIN form_categories fc ON f.category_id = fc.id
            ORDER BY f.title ASC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getSubmissions($filters = [], $page = 1, $perPage = 25)
    {
        $where = [];
        $params = [];

        if (!empty($filters['category_id'])) {
            $where[] = "f.category_id = :category_id";
            $params[':category_id'] = $filters['category_id'];
        }

        if (!empty($filters['form_id'])) {
            $where[] = "fs.form_id = :form_id";
            $params[':form_id'] = $filters['form_id'];
        }

        $where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";
        $page = max(1, (int) $page);
        $perPage = max(1, min(100, (int) $perPage));
        $offset = ($page - 1) * $perPage;

        $query = "
            SELECT fs.*, f.title as form_title, u.nome as user_name, u.nome_completo, u.external_id
            FROM form_submissions fs
            JOIN forms f ON fs.form_id = f.id
            LEFT JOIN usuarios u ON fs.user_id = u.id
            $where_sql
            ORDER BY fs.created_at DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($query);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function countSubmissions($filters = []): int
    {
        $where = [];
        $params = [];
        if (!empty($filters['category_id'])) {
            $where[] = "f.category_id = :category_id";
            $params[':category_id'] = $filters['category_id'];
        }
        if (!empty($filters['form_id'])) {
            $where[] = "fs.form_id = :form_id";
            $params[':form_id'] = $filters['form_id'];
        }
        $where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM form_submissions fs JOIN forms f ON fs.form_id = f.id $where_sql");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getAllCategories()
    {
        return $this->db->query("SELECT * FROM form_categories ORDER BY name ASC")->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getFormsByCategory($categoryId = null)
    {
        $sql = "SELECT id, title, category_id FROM forms";
        if ($categoryId) {
            $sql .= " WHERE category_id = :cid";
        }
        $sql .= " ORDER BY title ASC";
        
        $stmt = $this->db->prepare($sql);
        if ($categoryId) {
            $stmt->execute([':cid' => $categoryId]);
        } else {
            $stmt->execute();
        }
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function deleteForm($id)
    {
        $stmt = $this->db->prepare("DELETE FROM forms WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function deleteSubmission($id)
    {
        $stmt = $this->db->prepare("DELETE FROM form_submissions WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function getSubmissionById($id)
    {
        $stmt = $this->db->prepare("
            SELECT fs.*, f.title as form_title, f.structure_json, u.nome as user_name, u.nome_completo, u.external_id 
            FROM form_submissions fs 
            JOIN forms f ON fs.form_id = f.id 
            LEFT JOIN usuarios u ON fs.user_id = u.id 
            WHERE fs.id = :id
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function updateSubmissionStatus($id, $status)
    {
        $stmt = $this->db->prepare("UPDATE form_submissions SET status = :status WHERE id = :id");
        return $stmt->execute([
            ':status' => $status,
            ':id' => $id
        ]);
    }

    public function getFormById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM forms WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function createForm($data)
    {
        $stmt = $this->db->prepare("INSERT INTO forms (title, slug, description, category_id, require_login, limit_one, notification_emails, structure_json) VALUES (:title, :slug, :description, :category_id, :require_login, :limit_one, :notification_emails, :structure_json)");
        return $stmt->execute([
            ':title' => $data['title'],
            ':slug' => $data['slug'],
            ':description' => $data['description'],
            ':category_id' => $data['category_id'],
            ':require_login' => $data['require_login'],
            ':limit_one' => $data['limit_one'],
            ':notification_emails' => $data['notification_emails'],
            ':structure_json' => $data['structure_json']
        ]);
    }

    public function updateForm($id, $data)
    {
        $stmt = $this->db->prepare("UPDATE forms SET title = :title, slug = :slug, description = :description, category_id = :category_id, require_login = :require_login, limit_one = :limit_one, notification_emails = :notification_emails, structure_json = :structure_json WHERE id = :id");
        return $stmt->execute([
            ':title' => $data['title'],
            ':slug' => $data['slug'],
            ':description' => $data['description'],
            ':category_id' => $data['category_id'],
            ':require_login' => $data['require_login'],
            ':limit_one' => $data['limit_one'],
            ':notification_emails' => $data['notification_emails'],
            ':structure_json' => $data['structure_json'],
            ':id' => $id
        ]);
    }

    public function slugExists($slug, $excludeId = null)
    {
        $sql = "SELECT id FROM forms WHERE slug = :slug";
        $params = [':slug' => $slug];
        if ($excludeId) {
            $sql .= " AND id != :id";
            $params[':id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }
}
