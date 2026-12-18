<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid article ID.');
}

$stmt = $pdo->prepare("SELECT a.*, c.nome as categoria_nome FROM artigos a LEFT JOIN categorias c ON a.categoria_id = c.id WHERE a.id = :id AND a.status = 'publicado'");
$stmt->execute([':id' => $id]);
$artigo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$artigo) {
    http_response_code(404);
    exit('Article not found.');
}

$titulo = htmlspecialchars($artigo['titulo']);
$categoria = htmlspecialchars($artigo['categoria_nome'] ?? '');
$data = formatarData($artigo['data_criacao']);
$conteudo = $artigo['conteudo'];
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'pt'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: #1a1a1a;
            line-height: 1.7;
            padding: 40px;
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 800;
            color: #111827;
            margin-bottom: 12px;
            line-height: 1.3;
        }

        .meta {
            display: flex;
            gap: 20px;
            font-size: 13px;
            color: #64748b;
        }

        .content {
            font-size: 15px;
        }

        .content h2 {
            font-size: 22px;
            font-weight: 700;
            margin: 28px 0 12px;
            color: #111827;
        }

        .content h3 {
            font-size: 18px;
            font-weight: 600;
            margin: 22px 0 10px;
            color: #1e293b;
        }

        .content p {
            margin-bottom: 14px;
        }

        .content ul, .content ol {
            margin: 10px 0 14px 24px;
        }

        .content li {
            margin-bottom: 6px;
        }

        .content img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            margin: 16px 0;
        }

        .content pre {
            background: #f1f5f9;
            padding: 16px;
            border-radius: 8px;
            overflow-x: auto;
            font-size: 13px;
            margin: 14px 0;
        }

        .content code {
            background: #f1f5f9;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 13px;
        }

        .content pre code {
            background: none;
            padding: 0;
        }

        .content table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0;
        }

        .content th, .content td {
            border: 1px solid #e2e8f0;
            padding: 8px 12px;
            text-align: left;
            font-size: 14px;
        }

        .content th {
            background: #f8fafc;
            font-weight: 600;
        }

        .content blockquote {
            border-left: 4px solid #6366f1;
            padding: 10px 16px;
            margin: 14px 0;
            background: #f8fafc;
            color: #475569;
        }

        .content a {
            color: #4f46e5;
            text-decoration: underline;
        }

        .loading-msg {
            text-align: center;
            padding: 40px;
            color: #64748b;
            font-size: 14px;
        }

        @media print {
            body {
                padding: 0;
                font-size: 12pt;
            }

            .header {
                border-bottom: 1px solid #ccc;
            }

            .loading-msg {
                display: none;
            }

            .content img {
                max-width: 100%;
                page-break-inside: avoid;
            }

            .content pre {
                white-space: pre-wrap;
                word-wrap: break-word;
            }

            h2, h3 {
                page-break-after: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><?php echo $titulo; ?></h1>
        <div class="meta">
            <?php if ($categoria): ?>
                <span><?php echo $categoria; ?></span>
            <?php endif; ?>
            <span><?php echo $data; ?></span>
        </div>
    </div>

    <div class="content">
        <?php echo sanitizeHtml($conteudo); ?>
    </div>

    <p class="loading-msg"><?php echo __('view_export_pdf') ?? 'Generating PDF...'; ?></p>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                window.print();
            }, 500);
        });
    </script>
</body>
</html>
