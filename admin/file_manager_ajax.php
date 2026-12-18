<?php
// Previne qualquer saída antes do JSON
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../includes/functions.php';

    if (!isset($_SESSION['usuario_nivel']) || !in_array($_SESSION['usuario_nivel'], ['admin', 'editor'])) {
        throw new Exception('Acesso negado');
    }

    // Verificar permissão granular de media
    require_once __DIR__ . '/../includes/auth.php';
    if (!temPermissao('media')) {
        throw new Exception('Acesso negado. Sem permissão para gerenciar mídia.');
    }

    $action = $_GET['action'] ?? '';
    // Usa a raiz do projeto (onde o Apache serve), não ROOT_PATH (que aponta para public/)
    $projectRoot = realpath(__DIR__ . '/..');
    $uploadBase = $projectRoot . DIRECTORY_SEPARATOR . 'uploads';

    // Cria o diretório se não existir
    if (!is_dir($uploadBase)) {
        mkdir($uploadBase, 0755, true);
    }

    $uploadBase = realpath($uploadBase);
    if (!$uploadBase) {
        throw new Exception('Diretório de uploads não encontrado');
    }

    switch ($action) {
        case 'list':
            $requestedDir = isset($_GET['dir']) ? trim($_GET['dir'], '/\\') : '';
            $targetPath = $requestedDir ? $uploadBase . DIRECTORY_SEPARATOR . $requestedDir : $uploadBase;
            $realTargetPath = realpath($targetPath);

            if (!$realTargetPath || strpos($realTargetPath, $uploadBase) !== 0) {
                throw new Exception('Caminho inválido');
            }

            $files = [];
            // Verifica se o diretório existe antes de escanear
            if (is_dir($realTargetPath)) {
                $dirEntries = scandir($realTargetPath);

                // Buscar nomes originais do banco
                $originalNamesMap = [];
                try {
                    $stmtNames = $pdo->query("SELECT filename, nome_original FROM uploads_info");
                    if ($stmtNames) {
                        $originalNamesMap = $stmtNames->fetchAll(PDO::FETCH_KEY_PAIR);
                    }
                } catch (Exception $e) {
                    // Ignora erro se a tabela não existir
                }

                foreach ($dirEntries as $file) {
                    if ($file === '.' || $file === '..' || $file[0] === '.')
                        continue;

                    $fullPath = $realTargetPath . DIRECTORY_SEPARATOR . $file;
                    if (is_dir($fullPath))
                        continue;

                    $relativePath = str_replace($uploadBase . DIRECTORY_SEPARATOR, '', $fullPath);
                    $urlPath = str_replace('\\', '/', $relativePath);

                    // Ensure UTF-8 for JSON
                    $fileUtf8 = mb_convert_encoding($file, 'UTF-8', 'auto');

                    $displayName = isset($originalNamesMap[$file]) && !empty($originalNamesMap[$file])
                        ? $originalNamesMap[$file] . '.' . pathinfo($file, PATHINFO_EXTENSION)
                        : $fileUtf8;

                    $files[] = [
                        'name' => $displayName,
                        'real_name' => $fileUtf8,
                        'path' => $urlPath,
                        'size' => filesize($fullPath),
                        'url' => BASE_URL . 'uploads/' . $urlPath,
                        'type' => strtolower(pathinfo($file, PATHINFO_EXTENSION))
                    ];
                }
            }

            $folders = [];
            $it = new RecursiveDirectoryIterator($uploadBase, RecursiveDirectoryIterator::SKIP_DOTS);
            $itFiles = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::SELF_FIRST);
            foreach ($itFiles as $file) {
                if ($file->isDir()) {
                    $path = str_replace($uploadBase . DIRECTORY_SEPARATOR, '', $file->getRealPath());
                    $folders[] = [
                        'name' => mb_convert_encoding($file->getBasename(), 'UTF-8', 'auto'),
                        'path' => str_replace('\\', '/', $path)
                    ];
                }
            }

            // Limpa qualquer saída anterior (notices, warnings)
            ob_clean();
            echo json_encode(['success' => true, 'folders' => $folders, 'files' => $files, 'current' => str_replace('\\', '/', $requestedDir)]);
            break;

        case 'upload':
            verificarCsrfToken($_POST['csrf_token'] ?? '');
            // Se exceder post_max_size, $_POST e $_FILES podem vir vazios
            if (empty($_FILES) && empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 0) {
                throw new Exception('Arquivo muito grande para o servidor.');
            }

            $dir = $_POST['dir'] ?? '';
            $targetPath = $dir ? $uploadBase . DIRECTORY_SEPARATOR . $dir : $uploadBase;
            $realTargetPath = realpath($targetPath);

            if (!$realTargetPath || strpos($realTargetPath, $uploadBase) !== 0) {
                throw new Exception('Destino inválido');
            }

            if (!empty($_FILES['files'])) {
                $filesData = $_FILES['files'];
                $count = count($filesData['name']);
                $uploadedCount = 0;
                $errors = [];

                $maxSize = (int) getConfig('max_upload_size', 100) * 1024 * 1024;
                $allowedExts = explode(',', strtolower(getConfig('allowed_extensions', 'jpg,jpeg,png,gif,webp,svg,mp4,webm,ogg,pdf,doc,docx,xls,xlsx,zip')));

                for ($i = 0; $i < $count; $i++) {
                    if ($filesData['error'][$i] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($filesData['name'][$i], PATHINFO_EXTENSION));

                        // Validação de Extensão
                        if (!in_array($ext, $allowedExts)) {
                            $errors[] = "Formato não permitido: " . $filesData['name'][$i];
                            continue;
                        }

                        // Validação de Tamanho
                        if ($filesData['size'][$i] > $maxSize) {
                            $errors[] = "Arquivo muito grande (" . getConfig('max_upload_size', 100) . "MB): " . $filesData['name'][$i];
                            continue;
                        }

                        // Validação MIME type
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $detectedMime = finfo_file($finfo, $filesData['tmp_name'][$i]);
                        finfo_close($finfo);
                        $dangerousMimes = ['application/x-httpd-php', 'application/x-php', 'text/x-php', 'application/x-executable', 'application/x-sharedlib'];
                        if (in_array($detectedMime, $dangerousMimes)) {
                            $errors[] = "Tipo de arquivo bloqueado: " . $filesData['name'][$i];
                            continue;
                        }

                        $newName = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
                        $dest = $realTargetPath . DIRECTORY_SEPARATOR . $newName;

                        if (move_uploaded_file($filesData['tmp_name'][$i], $dest)) {
                            $uploadedCount++;
                            // Registrar nome original
                            $origName = pathinfo($filesData['name'][$i], PATHINFO_FILENAME);
                            try {
                                $stmtReg = $pdo->prepare("INSERT INTO uploads_info (filename, nome_original) VALUES (:file, :orig) ON DUPLICATE KEY UPDATE nome_original = :orig2");
                                $stmtReg->execute([':file' => $newName, ':orig' => $origName, ':orig2' => $origName]);
                            } catch (Exception $e) {
                            }
                        } else {
                            $errors[] = "Erro ao mover: " . $filesData['name'][$i];
                        }
                    } else {
                        $errors[] = "Erro código " . $filesData['error'][$i] . " no arquivo " . $filesData['name'][$i];
                    }
                }

                ob_clean();
                if ($uploadedCount > 0) {
                    echo json_encode(['success' => true, 'count' => $uploadedCount, 'errors' => $errors]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Nenhum arquivo enviado.', 'errors' => $errors]);
                }
            } else {
                ob_clean();
                echo json_encode(['success' => false, 'message' => 'Nenhum arquivo recebido pelo servidor.']);
            }
            break;

        case 'create_folder':
            verificarCsrfToken($_POST['csrf_token'] ?? '');
            $dir = $_POST['dir'] ?? '';
            $name = trim($_POST['name']);
            if (empty($name))
                throw new Exception('Nome da pasta vazio');

            $targetPath = $dir ? $uploadBase . DIRECTORY_SEPARATOR . $dir : $uploadBase;
            $realTargetPath = realpath($targetPath);

            if (!$realTargetPath || strpos($realTargetPath, $uploadBase) !== 0)
                throw new Exception('Caminho inválido');

            $newDir = $realTargetPath . DIRECTORY_SEPARATOR . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
            if (!is_dir($newDir)) {
                if (mkdir($newDir, 0755, true)) {
                    ob_clean();
                    echo json_encode(['success' => true]);
                } else {
                    throw new Exception('Erro ao criar diretório físico');
                }
            } else {
                throw new Exception('Pasta já existe');
            }
            break;

        case 'delete':
            verificarCsrfToken($_POST['csrf_token'] ?? '');
            $items = $_POST['items'] ?? [];

            foreach ($items as $item) {
                $path = realpath($uploadBase . DIRECTORY_SEPARATOR . $item);
                if ($path && strpos($path, $uploadBase) === 0 && file_exists($path)) {
                    if (is_dir($path)) {
                        $it = new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS);
                        $filesIterator = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
                        foreach ($filesIterator as $file) {
                            if ($file->isDir())
                                rmdir($file->getRealPath());
                            else
                                unlink($file->getRealPath());
                        }
                        rmdir($path);
                    } else {
                        unlink($path);
                    }
                }
            }
            ob_clean();
            echo json_encode(['success' => true]);
            break;

        default:
            throw new Exception('Ação inválida');
    }

} catch (Exception $e) {
    ob_clean();
    http_response_code(400); // Bad Request or Internal Error
    error_log("Erro no file manager: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro ao processar operação.']);
}
?>
