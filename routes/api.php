<?php

use Core\Router;

/** @var Router $router */

$router->add('GET', '/api/search', ['ApiController', 'search']);
$router->add('GET', '/api/ai-search', ['ApiController', 'searchAI']);
$router->add('POST', '/api/generate-summary', ['ApiController', 'generateSummary'], ['EditorMiddleware']);
$router->add('POST', '/api/suggest-tags', ['ApiController', 'suggestTags'], ['EditorMiddleware']);
$router->add('POST', '/api/generate-content', ['ApiController', 'generateContent'], ['EditorMiddleware']);
$router->add('POST', '/api/feedback', ['ApiController', 'feedback']);
$router->add('POST', '/api/comments/save', ['ApiController', 'saveComment']);
$router->add('POST', '/api/comments/delete', ['ApiController', 'deleteComment']);
$router->add('POST', '/api/menus/reorder', ['ApiController', 'reorderMenus'], ['EditorMiddleware']);
$router->add('POST', '/api/pages/reorder', ['ApiController', 'reorderPages'], ['EditorMiddleware']);
$router->add('POST', '/api/track-click', ['ApiController', 'trackClick']);
$router->add('POST', '/api/translate-ai', ['ApiController', 'translateAI'], ['EditorMiddleware']);
$router->add('POST', '/api/upload-image', ['ApiController', 'uploadImage'], ['EditorMiddleware']);
$router->add('POST', '/api/generate-form', ['ApiController', 'generateForm'], ['EditorMiddleware']);
$router->add('POST', '/api/ai-feedback', ['ApiController', 'aiFeedback']);
$router->add('POST', '/api/external-data', ['LegacyRouterController', 'externalData']);
$router->add('POST', '/api/external_data.php', ['LegacyRouterController', 'externalData']);
