<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Build full base URL (compatível com APP_URL e proxy reverso HTTPS / Easypanel)
$fullBase = getBaseUrl();

header('Content-Type: application/xml; charset=UTF-8');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- Homepage -->
    <url>
        <loc><?php echo htmlspecialchars($fullBase); ?></loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>

<?php
// Published articles
try {
    $stmt = $pdo->query("SELECT slug, data_criacao FROM artigos WHERE status = 'publicado' ORDER BY data_criacao DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $loc = $fullBase . 'article/' . $row['slug'];
        $lastmod = date('Y-m-d', strtotime($row['data_criacao']));
        echo "    <url>\n";
        echo "        <loc>" . htmlspecialchars($loc) . "</loc>\n";
        echo "        <lastmod>" . $lastmod . "</lastmod>\n";
        echo "        <changefreq>weekly</changefreq>\n";
        echo "        <priority>0.8</priority>\n";
        echo "    </url>\n";
    }
} catch (Exception $e) {
    // Silently skip if table doesn't exist
}

// Published pages
try {
    $stmt = $pdo->query("SELECT slug, data_atualizacao, data_criacao FROM paginas WHERE ativa = 1 AND status = 'publicado' ORDER BY data_criacao DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $loc = $fullBase . 'page/' . $row['slug'];
        $dateField = !empty($row['data_atualizacao']) ? $row['data_atualizacao'] : $row['data_criacao'];
        $lastmod = date('Y-m-d', strtotime($dateField));
        echo "    <url>\n";
        echo "        <loc>" . htmlspecialchars($loc) . "</loc>\n";
        echo "        <lastmod>" . $lastmod . "</lastmod>\n";
        echo "        <changefreq>monthly</changefreq>\n";
        echo "        <priority>0.6</priority>\n";
        echo "    </url>\n";
    }
} catch (Exception $e) {
    // Silently skip if table doesn't exist
}
?>
</urlset>
