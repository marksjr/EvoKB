<?php

namespace Core;

abstract class Controller
{
    /**
     * Renderiza uma view.
     * 
     * @param string $view Nome do arquivo em /views/
     * @param array $data Dados para a view
     * @param string $layout Nome do layout em /views/layouts/
     */
    protected function render($view, $data = [], $layout = 'main')
    {
        View::render($view, $data, $layout);
    }

    /**
     * Retorna uma resposta JSON.
     * 
     * @param mixed $data Dados a serem convertidos em JSON
     * @param int $status Código HTTP
     */
    protected function json($data, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Redireciona para uma URL.
     * 
     * @param string $url URL de destino
     */
    protected function redirect($url)
    {
        header("Location: " . BASE_URL . ltrim($url, '/'));
        exit;
    }
}
