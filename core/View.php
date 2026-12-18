<?php

namespace Core;

class View
{
    /**
     * Renderiza uma view dentro de um layout (opcional).
     * 
     * @param string $view Caminho da view dentro de /views/
     * @param array $data Dados a serem extraídos na view
     * @param string|null $layout Nome do layout em /views/layouts/
     */
    public static function render($view, $data = [], $layout = 'main')
    {
        extract($data);
        
        $viewFile = __DIR__ . "/../views/$view.php";
        if (!file_exists($viewFile)) {
            error_log("View não encontrada: $viewFile");
            http_response_code(500);
            echo "Erro interno do servidor.";
            exit;
        }
        
        if ($layout) {
            // Captura o conteúdo da view
            ob_start();
            require $viewFile;
            $content = ob_get_clean();
            
            $layoutFile = __DIR__ . "/../views/layouts/$layout.php";
            if (!file_exists($layoutFile)) {
                error_log("Layout não encontrado: $layoutFile");
                http_response_code(500);
                echo "Erro interno do servidor.";
                exit;
            }
            
            require $layoutFile;
        } else {
            require $viewFile;
        }
    }

    /**
     * Renderiza uma partial (componente reutilizável).
     * 
     * @param string $name Nome da partial em /views/partials/
     * @param array $data Dados a serem extraídos na partial
     */
    public static function partial($name, $data = [])
    {
        extract($data);
        $file = __DIR__ . "/../views/partials/$name.php";
        if (file_exists($file)) {
            require $file;
        } else {
            error_log("Partial não encontrada: $file");
        }
    }
}
