<?php

namespace App\Middleware;

use App\Middleware\MiddlewareInterface;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle()
    {
        if (!isset($_SESSION['usuario_id'])) {
            header("Location: " . BASE_URL . "login");
            exit;
        }
    }
}
