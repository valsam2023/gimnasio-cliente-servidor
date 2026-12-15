<?php

/**
 * Router con lista blanca de controladores y acciones.
 * resolve() es una función pura: decide qué ejecutar (o qué código HTTP devolver).
 */
class Router
{
    /** Acciones: nombre => [método HTTP, rol exigido|null, requiere sesión]. */
    private const GET = 'GET';
    private const POST = 'POST';

    public static function routes(): array
    {
        $crud = [
            'index' => [self::GET, null],
            'create' => [self::GET, null],
            'store' => [self::POST, null],
            'edit' => [self::GET, null],
            'update' => [self::POST, null],
            'delete' => [self::POST, 'admin'],
        ];
        return [
            'auth' => [
                'class' => 'AuthController',
                'public' => true,
                'actions' => [
                    'login' => [self::GET, null],
                    'authenticate' => [self::POST, null],
                    'logout' => [self::POST, null],
                ],
            ],
            'home' => ['class' => 'HomeController', 'public' => true, 'actions' => ['index' => [self::GET, null]]],
            'dashboard' => ['class' => 'DashboardController', 'actions' => ['index' => [self::GET, null]]],
            'member' => ['class' => 'MemberController', 'actions' => $crud],
            'locker' => [
                'class' => 'LockerController',
                'actions' => [
                    'index' => [self::GET, null],
                    'create' => [self::GET, null],
                    'store' => [self::POST, null],
                    'edit' => [self::GET, null],
                    'update' => [self::POST, null],
                    'assignForm' => [self::GET, null],
                    'assign' => [self::POST, null],
                    'release' => [self::POST, null],
                    'history' => [self::GET, null],
                ],
            ],
            'exercise' => [
                'class' => 'ExerciseController',
                'actions' => [
                    'index' => [self::GET, null],
                    'create' => [self::GET, null],
                    'store' => [self::POST, null],
                    'edit' => [self::GET, null],
                    'update' => [self::POST, null],
                    'toggle' => [self::POST, null],
                ],
            ],
            'routine' => [
                'class' => 'RoutineController',
                'actions' => [
                    'index' => [self::GET, null],
                    'create' => [self::GET, null],
                    'store' => [self::POST, null],
                    'edit' => [self::GET, null],
                    'update' => [self::POST, null],
                    'show' => [self::GET, null],
                    'addExercise' => [self::POST, null],
                    'removeExercise' => [self::POST, null],
                    'assign' => [self::POST, null],
                    'finish' => [self::POST, null],
                ],
            ],
            'nutrition' => [
                'class' => 'NutritionController',
                'actions' => [
                    'index' => [self::GET, null],
                    'create' => [self::GET, null],
                    'store' => [self::POST, null],
                    'edit' => [self::GET, null],
                    'update' => [self::POST, null],
                    'show' => [self::GET, null],
                    'addMeal' => [self::POST, null],
                    'removeMeal' => [self::POST, null],
                    'assign' => [self::POST, null],
                    'finish' => [self::POST, null],
                ],
            ],
            'access' => [
                'class' => 'AccessController',
                'actions' => [
                    'index' => [self::GET, null],
                    'checkIn' => [self::POST, null],
                    'checkOut' => [self::POST, null],
                    'history' => [self::GET, null],
                ],
            ],
            'product' => [
                'class' => 'ProductController',
                'actions' => [
                    'index' => [self::GET, null],
                    'create' => [self::GET, null],
                    'store' => [self::POST, null],
                    'edit' => [self::GET, null],
                    'update' => [self::POST, null],
                    'toggle' => [self::POST, null],
                    'moveForm' => [self::GET, null],
                    'move' => [self::POST, null],
                    'movements' => [self::GET, null],
                ],
            ],
            'service' => [
                'class' => 'ServiceController',
                'actions' => [
                    'index' => [self::GET, null],
                    'create' => [self::GET, null],
                    'store' => [self::POST, null],
                    'edit' => [self::GET, null],
                    'update' => [self::POST, null],
                    'toggle' => [self::POST, null],
                ],
            ],
            'instructor' => ['class' => 'InstructorController', 'actions' => $crud],
            'class' => ['class' => 'ClassController', 'actions' => $crud],
            'payment' => [
                'class' => 'PaymentController',
                'actions' => [
                    'index' => [self::GET, null],
                    'create' => [self::GET, null],
                    'store' => [self::POST, null],
                ],
            ],
        ];
    }

    /**
     * @return array{status:int,class?:string,action?:string,redirect?:string}
     */
    public static function resolve(string $controller, string $action, string $method, ?array $user): array
    {
        $routes = self::routes();
        if (!isset($routes[$controller])) {
            return ['status' => 404];
        }
        $route = $routes[$controller];
        if (!array_key_exists($action, $route['actions'])) {
            return ['status' => 404];
        }
        [$httpMethod, $role] = $route['actions'][$action];
        if ($method !== $httpMethod) {
            return ['status' => 405, 'allow' => $httpMethod];
        }
        if (empty($route['public']) && $user === null) {
            return ['status' => 302, 'redirect' => '/index.php?controller=auth&action=login'];
        }
        if ($role !== null && ($user['role'] ?? null) !== $role) {
            return ['status' => 403];
        }
        return ['status' => 200, 'class' => $route['class'], 'action' => $action];
    }
}
