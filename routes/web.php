<?php

use Core\Router;

/** @var Router $router */

$router->add('GET', '/', ['HomeController', 'index']);

// Auth Routes
$router->add('GET', '/login', ['AuthController', 'showLogin']);
$router->add('POST', '/login', ['AuthController', 'login']);
$router->add('POST', '/logout', ['AuthController', 'logout']);
$router->add('GET', '/register', ['AuthController', 'showRegister']);
$router->add('POST', '/register', ['AuthController', 'register']);
$router->add('GET', '/auth/google-link', ['AuthController', 'showGoogleLink']);
$router->add('POST', '/auth/google-link', ['AuthController', 'confirmGoogleLink']);
$router->add('GET', '/auth/profile', ['LegacyRouterController', 'profile'], ['AuthMiddleware']);
$router->add('POST', '/auth/profile', ['LegacyRouterController', 'profile'], ['AuthMiddleware']);
$router->add('GET', '/auth/forgot-password', ['LegacyRouterController', 'forgotPassword']);
$router->add('POST', '/auth/forgot-password', ['LegacyRouterController', 'forgotPassword']);
$router->add('GET', '/auth/reset-password', ['LegacyRouterController', 'resetPassword']);
$router->add('POST', '/auth/reset-password', ['LegacyRouterController', 'resetPassword']);
$router->add('GET', '/auth/verify-email', ['LegacyRouterController', 'verifyEmail']);
$router->add('GET', '/auth/google-callback', ['LegacyRouterController', 'googleCallback']);

// Public Utility Routes
$router->add('GET', '/quick-links', ['LegacyRouterController', 'quickLinks']);
$router->add('GET', '/export-pdf', ['LegacyRouterController', 'exportPdf']);
$router->add('GET', '/sitemap.xml', ['LegacyRouterController', 'sitemap']);
$router->add('GET', '/privacy', ['HomeController', 'privacy']);
$router->add('GET', '/privacidade', ['HomeController', 'privacy']);

// Public Routes
$router->add('GET', '/article/{slugOrId}', ['ArticleController', 'show']);
$router->add('GET', '/page/{slug}', ['PageController', 'show']);
$router->add('GET', '/form/{slug}', ['FormController', 'show']);
$router->add('POST', '/form/{slug}', ['FormController', 'submit']);

// Admin Routes
$router->add('GET', '/admin/dashboard', ['DashboardController', 'index'], ['EditorMiddleware']);
$router->add('GET', '/admin/users', ['UserController', 'index'], ['EditorMiddleware']);
$router->add('GET', '/admin/users/create', ['UserController', 'create'], ['EditorMiddleware']);
$router->add('POST', '/admin/users/create', ['UserController', 'store'], ['EditorMiddleware']);
$router->add('GET', '/admin/users/edit', ['UserController', 'edit'], ['EditorMiddleware']);
$router->add('POST', '/admin/users/edit', ['UserController', 'update'], ['EditorMiddleware']);
$router->add('POST', '/admin/users/delete', ['UserController', 'delete'], ['EditorMiddleware']);

// Article Management
$router->add('GET', '/admin/articles', ['ArticleController', 'index'], ['EditorMiddleware']);
$router->add('GET', '/admin/articles/create', ['ArticleController', 'create'], ['EditorMiddleware']);
$router->add('POST', '/admin/articles/create', ['ArticleController', 'store'], ['EditorMiddleware']);
$router->add('GET', '/admin/articles/edit', ['ArticleController', 'edit'], ['EditorMiddleware']);
$router->add('POST', '/admin/articles/edit', ['ArticleController', 'update'], ['EditorMiddleware']);
$router->add('POST', '/admin/articles/delete', ['ArticleController', 'delete'], ['EditorMiddleware']);
$router->add('GET', '/admin/articles/history', ['ArticleController', 'history'], ['EditorMiddleware']);
$router->add('GET', '/admin/history', ['ArticleController', 'history'], ['EditorMiddleware']);
$router->add('POST', '/admin/articles/history/restore', ['ArticleController', 'restoreVersion'], ['EditorMiddleware']);
$router->add('GET', '/admin/articles/reviews', ['ArticleController', 'pendingReviews'], ['AdminMiddleware']);
$router->add('POST', '/admin/articles/approve', ['ArticleController', 'approve'], ['AdminMiddleware']);
$router->add('POST', '/admin/articles/reject', ['ArticleController', 'reject'], ['AdminMiddleware']);
$router->add('POST', '/admin/articles/attachments/delete', ['ArticleController', 'deleteAttachment'], ['EditorMiddleware']);

// Page Management
$router->add('GET', '/admin/pages', ['PageController', 'index'], ['EditorMiddleware']);
$router->add('GET', '/admin/pages/create', ['PageController', 'create'], ['EditorMiddleware']);
$router->add('POST', '/admin/pages/create', ['PageController', 'store'], ['EditorMiddleware']);
$router->add('GET', '/admin/pages/edit', ['PageController', 'edit'], ['EditorMiddleware']);
$router->add('POST', '/admin/pages/edit', ['PageController', 'update'], ['EditorMiddleware']);
$router->add('POST', '/admin/pages/delete', ['PageController', 'delete'], ['EditorMiddleware']);

// Form Management
$router->add('GET', '/admin/forms', ['FormController', 'index'], ['EditorMiddleware']);
$router->add('GET', '/admin/forms/create', ['FormController', 'create'], ['EditorMiddleware']);
$router->add('POST', '/admin/forms/create', ['FormController', 'store'], ['EditorMiddleware']);
$router->add('GET', '/admin/forms/edit', ['FormController', 'edit'], ['EditorMiddleware']);
$router->add('POST', '/admin/forms/edit', ['FormController', 'update'], ['EditorMiddleware']);
$router->add('POST', '/admin/forms/delete', ['FormController', 'delete'], ['EditorMiddleware']);
$router->add('GET', '/admin/submissions', ['FormController', 'submissions'], ['EditorMiddleware']);
$router->add('GET', '/admin/submissions/view', ['FormController', 'viewSubmission'], ['EditorMiddleware']);
$router->add('POST', '/admin/submissions/view', ['FormController', 'viewSubmission'], ['EditorMiddleware']);
$router->add('POST', '/admin/submissions/delete', ['FormController', 'deleteSubmission'], ['EditorMiddleware']);
$router->add('GET', '/admin/submissions/download', ['FormController', 'downloadSubmissionFile'], ['EditorMiddleware']);

// Category Management
$router->add('GET', '/admin/categories', ['CategoryController', 'index'], ['EditorMiddleware']);
$router->add('POST', '/admin/categories', ['CategoryController', 'index'], ['EditorMiddleware']);
$router->add('POST', '/admin/categories/delete', ['CategoryController', 'delete'], ['EditorMiddleware']);

// Language Management
$router->add('GET', '/admin/languages', ['LanguageController', 'index'], ['EditorMiddleware']);
$router->add('POST', '/admin/languages/set-default', ['LanguageController', 'setDefault'], ['EditorMiddleware']);
$router->add('POST', '/admin/languages/create', ['LanguageController', 'store'], ['EditorMiddleware']);
$router->add('POST', '/admin/languages/delete', ['LanguageController', 'delete'], ['EditorMiddleware']);
$router->add('GET', '/admin/languages/translate', ['LanguageController', 'translate'], ['EditorMiddleware']);
$router->add('POST', '/admin/languages/translate', ['LanguageController', 'translate'], ['EditorMiddleware']);

// Update Management (Admin only)
$router->add('GET', '/admin/updates', ['UpdateController', 'index'], ['AdminMiddleware']);
$router->add('GET', '/admin/updates/check', ['UpdateController', 'check'], ['AdminMiddleware']);
$router->add('POST', '/admin/updates/apply', ['UpdateController', 'apply'], ['AdminMiddleware']);
$router->add('POST', '/admin/updates/upload', ['UpdateController', 'upload'], ['AdminMiddleware']);
$router->add('POST', '/admin/updates/rollback', ['UpdateController', 'rollback'], ['AdminMiddleware']);

// Unified Admin Modules (P1-01 — all routed through Router + Middleware)
$router->add('GET', '/admin/settings', ['LegacyRouterController', 'settings'], ['AdminMiddleware']);
$router->add('POST', '/admin/settings', ['LegacyRouterController', 'settings'], ['AdminMiddleware']);
$router->add('GET', '/admin/menu-manager', ['LegacyRouterController', 'menuManager'], ['EditorMiddleware']);
$router->add('POST', '/admin/menu-manager', ['LegacyRouterController', 'menuManager'], ['EditorMiddleware']);
$router->add('GET', '/admin/file-manager', ['LegacyRouterController', 'fileManager'], ['EditorMiddleware']);
$router->add('GET', '/admin/file-manager/api', ['LegacyRouterController', 'fileManagerApi'], ['EditorMiddleware']);
$router->add('POST', '/admin/file-manager/api', ['LegacyRouterController', 'fileManagerApi'], ['EditorMiddleware']);
$router->add('GET', '/admin/comments', ['LegacyRouterController', 'comments'], ['EditorMiddleware']);
$router->add('GET', '/admin/api-logs', ['LegacyRouterController', 'apiLogs'], ['AdminMiddleware']);
$router->add('GET', '/admin/logs', ['LegacyRouterController', 'adminLogs'], ['AdminMiddleware']);
$router->add('GET', '/admin/form-categories', ['LegacyRouterController', 'formCategories'], ['EditorMiddleware']);
$router->add('POST', '/admin/form-categories', ['LegacyRouterController', 'formCategories'], ['EditorMiddleware']);
$router->add('GET', '/admin/submissions/export', ['LegacyRouterController', 'submissionsExport'], ['EditorMiddleware']);
