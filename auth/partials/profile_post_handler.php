<?php
if (!isset($pdo, $user, $id)) {
    http_response_code(403);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrfToken($_POST['csrf_token'] ?? '');

    // 1. Atualizar foto de perfil
    $updates = [];
    $filesToDelete = [];

    $croppedData = $_POST['cropped_avatar'] ?? '';
    $hasNewAvatar = !empty($croppedData) || (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK);

    if (!$hasNewAvatar && !empty($_POST['remove_avatar']) && !empty($user['avatar'])) {
        $updates['avatar'] = null;
        $avatarPath = ROOT_PATH . ltrim(str_replace(BASE_URL, '', $user['avatar']), '/\\');
        $filesToDelete[] = $avatarPath;
    }

    if (!empty($croppedData) && preg_match('/^data:image\/(jpeg|png|gif|webp);base64,/', $croppedData, $matches)) {
        $mimeExt = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $allowedExts = ['jpg', 'png', 'gif', 'webp'];

        if (!in_array($mimeExt, $allowedExts, true)) {
            $error = __('profile_photo_invalid');
        } else {
            $base64 = preg_replace('/^data:image\/[a-z]+;base64,/', '', $croppedData);
            $imageData = base64_decode((string) $base64, true);

            if ($imageData === false || @getimagesizefromstring($imageData) === false) {
                $error = __('profile_photo_invalid');
            } else {
                $maxSize = (int) getConfig('max_upload_size', 10) * 1024 * 1024;
                if (strlen($imageData) > $maxSize) {
                    $error = __('profile_photo_too_large', ['max' => getConfig('max_upload_size', 10) . 'MB']);
                } else {
                    $uploadRelativeDir = 'uploads/avatars/';
                    $uploadFullDir = ROOT_PATH . $uploadRelativeDir;
                    if (!is_dir($uploadFullDir)) {
                        mkdir($uploadFullDir, 0755, true);
                    }

                    $filename = bin2hex(random_bytes(8)) . '_avatar_' . $id . '_' . time() . '.' . $mimeExt;
                    $destination = $uploadFullDir . $filename;

                    if (file_put_contents($destination, $imageData) !== false) {
                        $updates['avatar'] = BASE_URL . $uploadRelativeDir . $filename;

                        if (!empty($user['avatar'])) {
                            $oldAvatarPath = ROOT_PATH . ltrim(str_replace(BASE_URL, '', $user['avatar']), '/\\');
                            $filesToDelete[] = $oldAvatarPath;
                        }
                    } else {
                        $error = __('profile_photo_upload_error');
                    }
                }
            }
        }
    } elseif (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $maxSize = (int) getConfig('max_upload_size', 10) * 1024 * 1024;
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            $imgInfo = @getimagesize($_FILES['avatar']['tmp_name']);
            $mime = is_array($imgInfo) && !empty($imgInfo['mime'])
                ? $imgInfo['mime']
                : (function_exists('mime_content_type') ? (mime_content_type($_FILES['avatar']['tmp_name']) ?: '') : '');

            if (!in_array($ext, $allowedExtensions, true) || !in_array($mime, $allowedMimeTypes, true)) {
                $error = __('profile_photo_invalid');
            } elseif ((int) $_FILES['avatar']['size'] > $maxSize) {
                $error = __('profile_photo_too_large', ['max' => getConfig('max_upload_size', 10) . 'MB']);
            } else {
                $uploadRelativeDir = 'uploads/avatars/';
                $uploadFullDir = ROOT_PATH . $uploadRelativeDir;
                if (!is_dir($uploadFullDir)) {
                    mkdir($uploadFullDir, 0755, true);
                }

                $filename = bin2hex(random_bytes(8)) . '_avatar_' . $id . '_' . time() . '.' . $ext;
                $destination = $uploadFullDir . $filename;

                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $destination)) {
                    $updates['avatar'] = BASE_URL . $uploadRelativeDir . $filename;

                    if (!empty($user['avatar'])) {
                        $oldAvatarPath = ROOT_PATH . ltrim(str_replace(BASE_URL, '', $user['avatar']), '/\\');
                        $filesToDelete[] = $oldAvatarPath;
                    }
                } else {
                    $error = __('profile_photo_upload_error');
                }
            }
        } else {
            $error = __('profile_photo_upload_error');
        }
    }

    if (!empty($updates) && empty($error)) {
        $set = [];
        $params = [':id' => $id];
        foreach ($updates as $field => $value) {
            $set[] = "$field = :$field";
            $params[":$field"] = $value;
        }
        $stmtUpdate = $pdo->prepare("UPDATE usuarios SET " . implode(', ', $set) . " WHERE id = :id");
        $stmtUpdate->execute($params);

        $avatarBasePath = realpath(ROOT_PATH . 'uploads/avatars') ?: '';
        foreach (array_unique($filesToDelete) as $fileToDelete) {
            $realFile = realpath($fileToDelete);
            if ($realFile && $avatarBasePath && strpos($realFile, $avatarBasePath) === 0 && is_file($realFile)) {
                @unlink($realFile);
            }
        }

        $msg = __('profile_update_success');
    }

    // 2. Atualizar nome completo apenas se permitido
    if ($allowChangeFullName) {
        $nome_completo = trim($_POST['nome_completo'] ?? '');
        if (!empty($nome_completo)) {
            $stmtUp = $pdo->prepare("UPDATE usuarios SET nome_completo = :nome WHERE id = :id");
            $stmtUp->execute([':nome' => $nome_completo, ':id' => $id]);
            $_SESSION['usuario_nome_completo'] = $nome_completo;
            $msg = __('profile_update_success');
        }
    }

    // 3. Atualizar senha se preenchido
    $senha_atual = $_POST['senha_atual'] ?? '';
    $nova_senha = $_POST['nova_senha'] ?? '';
    $confirma_senha = $_POST['confirma_senha'] ?? '';
    $isGoogleUser = !empty($user['google_id']);

    if (!empty($nova_senha)) {
        if ($isGoogleUser) {
            if ($nova_senha === $confirma_senha) {
                $validacao = validarSenhaForte($nova_senha);
                if ($validacao === true) {
                    $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                    $stmtPwd = $pdo->prepare("UPDATE usuarios SET senha = :senha WHERE id = :id");
                    $stmtPwd->execute([':senha' => $hash, ':id' => $id]);
                    $msg = __('profile_pwd_success');
                } else {
                    $error = $validacao;
                }
            } else {
                $error = __('reset_mismatch');
            }
        } elseif (!empty($senha_atual)) {
            if (password_verify($senha_atual, $user['senha'])) {
                if ($nova_senha === $confirma_senha) {
                    $validacao = validarSenhaForte($nova_senha);
                    if ($validacao === true) {
                        $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                        $stmtPwd = $pdo->prepare("UPDATE usuarios SET senha = :senha WHERE id = :id");
                        $stmtPwd->execute([':senha' => $hash, ':id' => $id]);
                        $msg = __('profile_pwd_success');
                    } else {
                        $error = $validacao;
                    }
                } else {
                    $error = __('reset_mismatch');
                }
            } else {
                $error = __('login_error');
            }
        }
    }

    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}
