<?php

namespace App\Models;

use Core\Database;

class ArticleModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Retorna itens com paginação e filtro de tipo (tabela).
     */
    public function paginate($page = 1, $perPage = 15, $table = 'artigos')
    {
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM $table ORDER BY data_criacao DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function countAll($table = 'artigos')
    {
        return $this->db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }

    /**
     * Busca artigos com paginação, filtros e pesquisa.
     */
    public function search($query = '', $status = '', $categoriaId = '', $page = 1, $perPage = 15)
    {
        $where = [];
        $params = [];

        if ($query !== '') {
            $where[] = "(a.titulo LIKE :q OR a.conteudo LIKE :q2)";
            $params[':q'] = "%{$query}%";
            $params[':q2'] = "%{$query}%";
        }

        if ($status !== '') {
            $where[] = "a.status = :status";
            $params[':status'] = $status;
        }

        if ($categoriaId !== '') {
            $where[] = "a.categoria_id = :cat";
            $params[':cat'] = $categoriaId;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM artigos a {$whereSql}");
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare("SELECT a.*, c.nome as categoria_nome FROM artigos a LEFT JOIN categorias c ON a.categoria_id = c.id {$whereSql} ORDER BY a.data_criacao DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $articles = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'articles' => $articles,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => max(1, (int) ceil($total / $perPage))
        ];
    }

    /**
     * Retorna todas as categorias para filtro.
     */
    public function allCategories()
    {
        return $this->db->query("SELECT id, nome FROM categorias ORDER BY nome ASC")->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function findById($id, $table = 'artigos')
    {
        $stmt = $this->db->prepare("SELECT * FROM $table WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function delete($id, $table = 'artigos')
    {
        $stmt = $this->db->prepare("DELETE FROM $table WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function create($data, $table = 'artigos')
    {
        $fields = array_keys($data);
        $placeholders = array_map(function($f) { return ":$f"; }, $fields);
        
        $sql = "INSERT INTO $table (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function update($id, $data, $table = 'artigos')
    {
        $fields = [];
        $params = [':id' => $id];

        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
            $params[":$key"] = $value;
        }

        $sql = "UPDATE $table SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function isSlugUnique($slug, $id = null, $table = 'artigos')
    {
        $sql = "SELECT COUNT(*) FROM $table WHERE slug = :s";
        $params = [':s' => $slug];
        if ($id) {
            $sql .= " AND id != :id";
            $params[':id'] = $id;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() == 0;
    }
}
