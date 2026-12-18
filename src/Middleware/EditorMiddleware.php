<?php

namespace App\Middleware;

use App\Middleware\MiddlewareInterface;

class EditorMiddleware implements MiddlewareInterface
{
    public function handle()
    {
        if (!isset($_SESSION['usuario_nivel']) || !in_array($_SESSION['usuario_nivel'], ['admin', 'editor'])) {
            header("Location: " . BASE_URL . "login");
            exit;
        }
    }
}
