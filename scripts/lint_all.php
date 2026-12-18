<?php
/**
 * Lint PHP (`php -l`) em todos os arquivos PHP do projeto (excluindo vendor/node_modules/.agent/.claude/skills-unificadas).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = realpath(__DIR__ . '/..');
$excludedDirs = ['.agent', '.claude', '.git', 'node_modules', 'skills-unificadas', 'vendor', 'storage', 'releases'];

$it = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        static function (SplFileInfo $current) use ($excludedDirs): bool {
            if ($current->isDir()) {
                return !in_array($current->getFilename(), $excludedDirs, true);
            }
            return true;
        }
    )
);

$checked = 0;
$failed = 0;

foreach ($it as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $checked++;
    $cmd = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1';
    $out = [];
    $code = 0;
    exec($cmd, $out, $code);
    if ($code !== 0) {
        $failed++;
        fwrite(STDERR, implode("\n", $out) . "\n");
    }
}

echo "php -l concluído: {$checked} arquivos verificados, {$failed} erro(s).\n";
exit($failed > 0 ? 1 : 0);
