<?php

namespace App\Middleware;

use App\Middleware\MiddlewareInterface;

class AdminMiddleware implements MiddlewareInterface
{
    public function handle()
    {
        if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] !== 'admin') {
            http_response_code(403);
            showError("Acesso negado. Apenas administradores.");
        }
    }
}
