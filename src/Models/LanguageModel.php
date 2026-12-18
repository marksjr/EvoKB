<?php

namespace App\Models;

use Core\Database;

class LanguageModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function all()
    {
        return $this->db->query("SELECT * FROM idiomas ORDER BY padrao DESC, nome ASC")->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function setAsDefault($code)
    {
        try {
            $this->db->beginTransaction();
            $this->db->exec("UPDATE idiomas SET padrao = 0");
            $stmt = $this->db->prepare("UPDATE idiomas SET padrao = 1 WHERE codigo = :c");
            $stmt->execute([':c' => $code]);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function isDefault($code)
    {
        $stmt = $this->db->prepare("SELECT padrao FROM idiomas WHERE codigo = :c");
        $stmt->execute([':c' => $code]);
        return (bool) $stmt->fetchColumn();
    }

    public function delete($code)
    {
        try {
            $this->db->beginTransaction();
            
            // 1. Apagar valores de tradução do banco
            $stmtVal = $this->db->prepare("DELETE FROM traducao_valores WHERE idioma_codigo = :c");
            $stmtVal->execute([':c' => $code]);

            // 2. Apagar o idioma da tabela
            $stmtLang = $this->db->prepare("DELETE FROM idiomas WHERE codigo = :c");
            $stmtLang->execute([':c' => $code]);

            $this->db->commit();

            // 3. Apagar o arquivo físico de cache
            $file = __DIR__ . "/../../lang/$code.php";
            if (file_exists($file)) {
                unlink($file);
            }

            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function create($data)
    {
        try {
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("INSERT INTO idiomas (nome, codigo, padrao) VALUES (:n, :c, 0)");
            $stmt->execute([':n' => $data['nome'], ':c' => $data['codigo']]);

            // Sincronizar chaves de tradução imediatamente
            $stmtSync = $this->db->prepare("INSERT IGNORE INTO traducao_valores (chave_id, idioma_codigo, valor) 
                        SELECT id, :c, NULL FROM traducao_chaves");
            $stmtSync->execute([':c' => $data['codigo']]);

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
}
