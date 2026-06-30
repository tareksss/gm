<?php

declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

use Controllers\AdminController;
use Controllers\AIBuilderController;
use Controllers\AuthController;
use Controllers\DashboardController;
use Controllers\HomeController;
use Controllers\OrderController;
use Controllers\RequestController;
use Core\Router;

$basePath = '/xweb';
$router = new Router($basePath);

// Public routes
$router->get('', [HomeController::class, 'index']);
$router->get('/locale', [HomeController::class, 'setLang']);
$router->post('/contact', [HomeController::class, 'contact']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/logout', [AuthController::class, 'logout']);

// Admin login
$router->get('/admin', [AuthController::class, 'adminLoginForm']);
$router->post('/admin', [AuthController::class, 'adminLogin']);

// Client dashboard
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/profile', [DashboardController::class, 'profile']);
$router->post('/profile', [DashboardController::class, 'updateProfile']);
$router->get('/support', [DashboardController::class, 'support']);

// Orders
$router->get('/orders', [OrderController::class, 'index']);
$router->get('/orders/create', [OrderController::class, 'create']);
$router->post('/orders/create', [OrderController::class, 'store']);
$router->get('/orders/{id}', [OrderController::class, 'show']);

// Modification requests
$router->get('/requests', [RequestController::class, 'index']);
$router->get('/requests/create', [RequestController::class, 'create']);
$router->post('/requests/create', [RequestController::class, 'store']);

// AI Builder
$router->get('/ai-builder', [AIBuilderController::class, 'index']);
$router->get('/ai-builder/create', [AIBuilderController::class, 'create']);
$router->post('/ai-builder/generate', [AIBuilderController::class, 'generate']);
$router->get('/ai-builder/{id}', [AIBuilderController::class, 'show']);

// Admin panel
$router->get('/admin/dashboard', [AdminController::class, 'index']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->post('/admin/users/create', [AdminController::class, 'storeUser']);
$router->get('/admin/users/{id}', [AdminController::class, 'editUser']);
$router->post('/admin/users/{id}', [AdminController::class, 'updateUser']);
$router->get('/admin/projects', [AdminController::class, 'projects']);
$router->post('/admin/projects/{id}', [AdminController::class, 'updateProject']);
$router->get('/admin/orders', [AdminController::class, 'orders']);
$router->post('/admin/orders/create', [AdminController::class, 'storeOrderForClient']);
$router->post('/admin/requests/create', [AdminController::class, 'storeRequestForClient']);
$router->post('/admin/orders/{id}', [AdminController::class, 'updateOrder']);
$router->get('/admin/payments', [AdminController::class, 'payments']);
$router->post('/admin/payments/add', [AdminController::class, 'addPayment']);
$router->get('/admin/requests', [AdminController::class, 'requests']);
$router->post('/admin/requests/{id}', [AdminController::class, 'updateRequest']);
$router->get('/admin/invoices', [AdminController::class, 'invoices']);
$router->post('/admin/invoices/create', [AdminController::class, 'storeInvoice']);
$router->get('/admin/invoices/{id}/pdf', [AdminController::class, 'downloadInvoicePdf']);
$router->get('/admin/invoices/{id}', [AdminController::class, 'showInvoice']);
$router->get('/admin/pricing', [AdminController::class, 'pricing']);
$router->post('/admin/pricing', [AdminController::class, 'updatePricing']);
$router->get('/admin/search', [AdminController::class, 'search']);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
