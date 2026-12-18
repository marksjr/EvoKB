<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\LanguageModel;

class LanguageController extends Controller
{
    private $model;

    public function __construct()
    {
        $this->model = new LanguageModel();
    }

    public function index()
    {
        exigirPermissao('traducoes');
        $idiomas = $this->model->all();
        $this->render('admin/languages/list', [
            'title' => __('lang_title'),
            'idiomas' => $idiomas
        ]);
    }

    public function setDefault()
    {
        exigirPermissao('traducoes');
        $code = $_POST['code'] ?? $_GET['code'] ?? null;
        verificarCsrfToken($_POST['csrf_token'] ?? '');

        if ($code && validarCodigoIdioma($code)) {
            $this->model->setAsDefault($code);
            registrarLog('LANGUAGE UPDATED', __('log_lang_set_default', ['code' => $code]));
        }
        $this->redirect('/admin/languages?msg=padrao_atualizado');
    }

    public function store()
    {
        exigirPermissao('traducoes');
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $nome = trim($_POST['nome']);
        $codigo = strtolower(trim($_POST['codigo']));

        if (!validarCodigoIdioma($codigo)) {
            $this->redirect('/admin/languages?erro=codigo_invalido');
        }

        if (!empty($nome) && !empty($codigo)) {
            if ($this->model->create(['nome' => $nome, 'codigo' => $codigo])) {
                registrarLog('LANGUAGE CREATED', __('log_lang_created', ['name' => $nome, 'code' => $codigo]));
                $this->redirect('/admin/languages?msg=criado');
            } else {
                $this->redirect('/admin/languages?erro=erro_ao_criar');
            }
        }
    }

    public function delete()
    {
        exigirPermissao('traducoes');
        $code = $_POST['code'] ?? $_GET['code'] ?? null;
        verificarCsrfToken($_POST['csrf_token'] ?? '');

        if ($code && validarCodigoIdioma($code)) {
            if ($this->model->isDefault($code)) {
                $this->redirect('/admin/languages?erro=nao_pode_excluir_padrao');
            }

            if ($this->model->delete($code)) {
                registrarLog('LANGUAGE DELETED', __('log_lang_deleted', ['code' => $code]));
                $this->redirect('/admin/languages?msg=idioma_excluido');
            }
        }
        $this->redirect('/admin/languages');
    }

    public function translate()
    {
        exigirPermissao('traducoes');
        global $pdo;
        $rawCode = $_GET['code'] ?? 'pt';
        if (!is_string($rawCode) || !validarCodigoIdioma(strtolower(trim($rawCode)))) {
            http_response_code(400);
            showError('Código de idioma inválido.');
        }
        $langCode = strtolower(trim($rawCode));
        // Só aceita idioma existente no banco (ou pt fallback)
        $stmtCheckLang = $pdo->prepare("SELECT COUNT(*) FROM idiomas WHERE codigo = :c");
        $stmtCheckLang->execute([':c' => $langCode]);
        if ((int) $stmtCheckLang->fetchColumn() === 0 && $langCode !== 'pt') {
            http_response_code(400);
            showError('Idioma não cadastrado.');
        }
        $msg = '';

        // 1. Sincronizar apenas chaves novas de lang/pt.php em lote (evita queries repetidas a cada GET)
        $baseLangFile = __DIR__ . '/../../lang/pt.php';
        $baseTranslations = file_exists($baseLangFile) ? require $baseLangFile : [];
        if (is_array($baseTranslations) && !empty($baseTranslations)) {
            $existingKeys = $pdo->query("SELECT chave FROM traducao_chaves")->fetchAll(\PDO::FETCH_COLUMN);
            $existingSet = array_flip($existingKeys ?: []);
            $missingKeys = array_diff_key($baseTranslations, $existingSet);
            if (!empty($missingKeys)) {
                $pdo->beginTransaction();
                try {
                    $stmtKey = $pdo->prepare("INSERT IGNORE INTO traducao_chaves (chave) VALUES (:k)");
                    $stmtValue = $pdo->prepare("INSERT IGNORE INTO traducao_valores (chave_id, idioma_codigo, valor)
                        SELECT id, 'pt', :v FROM traducao_chaves WHERE chave = :k");
                    foreach ($missingKeys as $key => $value) {
                        $stmtKey->execute([':k' => $key]);
                        $stmtValue->execute([':k' => $key, ':v' => $value]);
                    }
                    $pdo->commit();
                } catch (\Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Erro ao sincronizar chaves de tradução: ' . $e->getMessage());
                }
            }
        }

        // 1.1 Garantir que o idioma tenha todas as chaves do banco
        $stmtSync = $pdo->prepare("INSERT IGNORE INTO traducao_valores (chave_id, idioma_codigo, valor)
                    SELECT id, :lang, NULL FROM traducao_chaves");
        $stmtSync->execute([':lang' => $langCode]);

        // 2. Pré-preencher campos vazios com a base em Português (para facilitar a tradução)
        if ($langCode !== 'pt') {
            $stmtFill = $pdo->prepare("UPDATE traducao_valores v1
                        JOIN traducao_valores v2 ON v1.chave_id = v2.chave_id
                        SET v1.valor = v2.valor
                        WHERE v1.idioma_codigo = :lang
                        AND (v1.valor IS NULL OR v1.valor = '')
                        AND v2.idioma_codigo = 'pt'");
            $stmtFill->execute([':lang' => $langCode]);
        }

        // 3. Salvar Traduções
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['t'])) {
            verificarCsrfToken($_POST['csrf_token'] ?? '');
            foreach ($_POST['t'] as $kid => $valor) {
                $stmt = $pdo->prepare("UPDATE traducao_valores SET valor = :v WHERE chave_id = :kid AND idioma_codigo = :lang");
                $stmt->execute([':v' => trim($valor), ':kid' => $kid, ':lang' => $langCode]);
            }

            // Gerar Cache em Arquivo para performance
            $stmtCache = $pdo->prepare("SELECT c.chave, v.valor FROM traducao_chaves c
                                        JOIN traducao_valores v ON c.id = v.chave_id
                                        WHERE v.idioma_codigo = :lang");
            $stmtCache->execute([':lang' => $langCode]);
            $trads = $stmtCache->fetchAll(\PDO::FETCH_KEY_PAIR);

            $content = "<?php\nreturn " . var_export($trads, true) . ";";
            file_put_contents(caminhoArquivoIdioma($langCode), $content);

            registrarLog('LANGUAGE TRANSLATED', "Language: $langCode updated");
            $msg = __('trans_msg_saved');
        }

        // 4. Buscar Chaves e Valores para editar
        $search = $_GET['search'] ?? '';
        $sql = "SELECT c.id, c.chave, v.valor FROM traducao_chaves c
                JOIN traducao_valores v ON c.id = v.chave_id
                WHERE v.idioma_codigo = :lang";
        if (!empty($search))
            $sql .= " AND (c.chave LIKE :s OR v.valor LIKE :s)";
        $sql .= " ORDER BY c.chave ASC";

        $stmt = $pdo->prepare($sql);
        $params = [':lang' => $langCode];
        if (!empty($search))
            $params[':s'] = "%$search%";
        $stmt->execute($params);
        $chaves = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $this->render('admin/languages/translate', [
            'langCode' => $langCode,
            'msg' => $msg,
            'chaves' => $chaves,
            'search' => $search
        ]);
    }
}
