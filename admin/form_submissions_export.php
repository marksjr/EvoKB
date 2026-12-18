<?php
require_once '../includes/auth.php';
exigirPermissao('respostas');
require_once '../config/db.php';
require_once '../includes/functions.php';

$form_id = (int)($_GET['form_id'] ?? 0);

$stmtForm = $pdo->prepare("SELECT title, structure_json FROM forms WHERE id = :id");
$stmtForm->execute([':id' => $form_id]);
$form = $stmtForm->fetch(PDO::FETCH_ASSOC);

if (!$form) { showError("Formulário não encontrado."); }

$query = "
    SELECT fs.data_json, fs.created_at, u.nome as user_name, u.nome_completo, u.external_id 
    FROM form_submissions fs 
    LEFT JOIN usuarios u ON fs.user_id = u.id 
    WHERE fs.form_id = :form_id 
    ORDER BY fs.created_at DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute([':form_id' => $form_id]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$submissions) { showError("Nenhuma resposta para exportar."); }

// Cabeçalhos do CSV
$filename = "export_form_" . $form_id . "_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

// Adicionar BOM para Excel reconhecer UTF-8 corretamente
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Extrair nomes das colunas da estrutura do formulário
$structure = json_decode($form['structure_json'], true);
$headers = ['Data de Envio', 'Usuário', 'Nome Completo', 'ID Externo'];
foreach ($structure as $field) {
    $headers[] = $field['label'];
}
fputcsv($output, $headers, ';');

// Adicionar as linhas
foreach ($submissions as $s) {
    $data = json_decode($s['data_json'], true);
    $row = [
        $s['created_at'],
        $s['user_name'] ?? 'Visitante',
        $s['nome_completo'] ?? '-',
        $s['external_id'] ?? '-'
    ];
    
    foreach ($structure as $field) {
        $val = $data[$field['label']] ?? '';
        // Se for um link de arquivo, colocar a URL completa para facilitar no Excel
        if (strpos($val, 'uploads/form/') !== false) {
            $baseUrl = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI'], 2) . '/';
            $filePaths = array_map('trim', explode(',', $val));
            $fullUrls = array_map(function($p) use ($baseUrl) { return $baseUrl . $p; }, $filePaths);
            $val = implode(' | ', $fullUrls);
        }
        $row[] = $val;
    }
    fputcsv($output, $row, ';');
}

fclose($output);
exit;
