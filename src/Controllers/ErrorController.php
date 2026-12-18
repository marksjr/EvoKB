<?php

namespace App\Controllers;

use Core\Controller;

class ErrorController extends Controller
{
    public function notFound()
    {
        http_response_code(404);
        $this->render('errors/404', [
            'title' => '404 - ' . (__('error_404_title') ?? 'Página não encontrada')
        ]);
    }
}
