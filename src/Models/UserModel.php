<?php

namespace App\Models;

use Core\Database;

class UserModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Busca um usuário pelo ID.
     * 
     * @param int $id
     * @return array|false
     */
    public function findById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Verifica se um e-mail já pertence a outro usuário.
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuarios WHERE email = :email AND id != :id");
            $stmt->execute([':email' => $email, ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuarios WHERE email = :email");
            $stmt->execute([':email' => $email]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Retorna segundos restantes de bloqueio usando o relógio do MySQL (evita divergência PHP × MySQL).
     */
    public function getLockRemainingSeconds(int $id): int
    {
        $stmt = $this->db->prepare("SELECT GREATEST(0, COALESCE(TIMESTAMPDIFF(SECOND, NOW(), locked_until), 0)) FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Busca um usuário pelo e-mail ou nome de usuário.
     * 
     * @param string $identifier E-mail ou username
     * @return array|false
     */
    public function findByIdentifier($identifier)
    {
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE email = :email OR nome = :nome");
        $stmt->execute([':email' => $identifier, ':nome' => $identifier]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Verifica se um e-mail ou nome de usuário já existe.
     * 
     * @param string $email
     * @param string $username
     * @return bool
     */
    public function exists($email, $username)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuarios WHERE email = :email OR nome = :nome");
        $stmt->execute([':email' => $email, ':nome' => $username]);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Cria um novo usuário.
     * 
     * @param array $data
     * @return bool
     */
    public function create($data)
    {
        if (!empty($data['email_token_hours'])) {
            $sql = "INSERT INTO usuarios (nome, nome_completo, email, senha, nivel, external_id, permissoes, ativo, email_token, email_token_expires)
                    VALUES (:nome, :nome_completo, :email, :senha, :nivel, :external_id, :permissoes, :ativo, :email_token, DATE_ADD(NOW(), INTERVAL :hours HOUR))";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':nome' => $data['nome'],
                ':nome_completo' => $data['nome_completo'],
                ':email' => $data['email'],
                ':senha' => $data['senha'],
                ':nivel' => $data['nivel'] ?? 'usuario',
                ':external_id' => $data['external_id'] ?? null,
                ':permissoes' => $data['permissoes'] ?? null,
                ':ativo' => $data['ativo'] ?? 1,
                ':email_token' => $data['email_token'] ?? null,
                ':hours' => (int) $data['email_token_hours'],
            ]);
        }
        $sql = "INSERT INTO usuarios (nome, nome_completo, email, senha, nivel, external_id, permissoes, ativo, email_token, email_token_expires)
                VALUES (:nome, :nome_completo, :email, :senha, :nivel, :external_id, :permissoes, :ativo, :email_token, :email_token_expires)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nome' => $data['nome'],
            ':nome_completo' => $data['nome_completo'],
            ':email' => $data['email'],
            ':senha' => $data['senha'],
            ':nivel' => $data['nivel'] ?? 'usuario',
            ':external_id' => $data['external_id'] ?? null,
            ':permissoes' => $data['permissoes'] ?? null,
            ':ativo' => $data['ativo'] ?? 1,
            ':email_token' => $data['email_token'] ?? null,
            ':email_token_expires' => $data['email_token_expires'] ?? null
        ]);
    }

    /**
     * Retorna todos os usuários ordenados por nome.
     */
    public function all()
    {
        $stmt = $this->db->query("SELECT * FROM usuarios ORDER BY nome ASC");
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Busca usuários com paginação, filtro e pesquisa.
     */
    public function search($query = '', $nivel = '', $page = 1, $perPage = 20)
    {
        $where = [];
        $params = [];

        if ($query !== '') {
            $where[] = "(nome LIKE :q OR nome_completo LIKE :q2 OR email LIKE :q3)";
            $params[':q'] = "%{$query}%";
            $params[':q2'] = "%{$query}%";
            $params[':q3'] = "%{$query}%";
        }

        if ($nivel !== '') {
            $where[] = "nivel = :nivel";
            $params[':nivel'] = $nivel;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Total
        $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM usuarios {$whereSql}");
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();

        // Dados paginados
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare("SELECT * FROM usuarios {$whereSql} ORDER BY nome ASC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => (int) ceil($total / $perPage)
        ];
    }

    /**
     * Deleta um usuário por ID.
     */
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM usuarios WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Incrementa tentativas de login e bloqueia se exceder o limite.
     */
    public function incrementLoginAttempts($id, $attempts, $maxAttempts, $lockMinutes)
    {
        if ($attempts >= $maxAttempts) {
            $stmt = $this->db->prepare("UPDATE usuarios SET login_attempts = :a, locked_until = DATE_ADD(NOW(), INTERVAL :m MINUTE) WHERE id = :id");
            $stmt->execute([':a' => $attempts, ':m' => $lockMinutes, ':id' => $id]);
        } else {
            $stmt = $this->db->prepare("UPDATE usuarios SET login_attempts = :a WHERE id = :id");
            $stmt->execute([':a' => $attempts, ':id' => $id]);
        }
    }

    /**
     * Reseta tentativas de login após sucesso ou expiração do bloqueio.
     */
    public function resetLoginAttempts($id)
    {
        $stmt = $this->db->prepare("UPDATE usuarios SET login_attempts = 0, locked_until = NULL WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    /**
     * Atualiza um usuário.
     */
    public function update($id, $data)
    {
        $fields = [];
        $params = [':id' => $id];

        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
            $params[":$key"] = $value;
        }

        $sql = "UPDATE usuarios SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}
