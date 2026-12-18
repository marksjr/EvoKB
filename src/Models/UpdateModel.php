<?php

namespace App\Models;

use Core\Database;
use PDO;

class UpdateModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->ensureTable();
    }

    private function ensureTable()
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS update_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                version_from VARCHAR(20) NOT NULL,
                version_to VARCHAR(20) NOT NULL,
                status ENUM('success', 'failed', 'rolled_back') NOT NULL DEFAULT 'success',
                backup_path VARCHAR(500) DEFAULT NULL,
                changelog TEXT DEFAULT NULL,
                applied_by VARCHAR(100) NOT NULL,
                applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                details TEXT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function getCurrentVersion()
    {
        return getConfig('app_version', '1.0.0');
    }

    public function getManifestUrl()
    {
        return getConfig('update_manifest_url', '');
    }

    public function setVersion($version)
    {
        $stmt = $this->db->prepare("INSERT INTO configuracoes (chave, valor) VALUES ('app_version', :v) ON DUPLICATE KEY UPDATE valor = :v2");
        $stmt->execute([':v' => $version, ':v2' => $version]);
        getConfig(null); // limpa cache
    }

    public function logUpdate($from, $to, $status, $backupPath, $changelog, $user, $details = '')
    {
        $stmt = $this->db->prepare("
            INSERT INTO update_log (version_from, version_to, status, backup_path, changelog, applied_by, details)
            VALUES (:from, :to, :status, :backup, :changelog, :user, :details)
        ");
        $stmt->execute([
            ':from' => $from,
            ':to' => $to,
            ':status' => $status,
            ':backup' => $backupPath,
            ':changelog' => $changelog,
            ':user' => $user,
            ':details' => $details
        ]);
        return $this->db->lastInsertId();
    }

    public function updateLogStatus($id, $status, $details = '')
    {
        $stmt = $this->db->prepare("UPDATE update_log SET status = :s, details = :d WHERE id = :id");
        $stmt->execute([':s' => $status, ':d' => $details, ':id' => $id]);
    }

    public function getUpdateHistory($limit = 20)
    {
        $stmt = $this->db->prepare("SELECT * FROM update_log ORDER BY applied_at DESC LIMIT :lim");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getLastSuccessfulUpdate()
    {
        $stmt = $this->db->prepare("SELECT * FROM update_log WHERE status = 'success' ORDER BY applied_at DESC LIMIT 1");
        $stmt->execute();
        return $stmt->fetch() ?: null;
    }
}
