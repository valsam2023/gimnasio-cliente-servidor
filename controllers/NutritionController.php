<?php

class NutritionController extends Controller
{
    private MealPlan $plans;

    public function __construct()
    {
        $this->plans = new MealPlan();
    }

    public function index(): void
    {
        $filters = ['q' => $this->str($_GET, 'q'), 'status' => $this->str($_GET, 'status') ?: 'active'];
        $this->render('nutrition/index', ['pageTitle' => 'Alimentación', 'plans' => $this->plans->search($filters), 'filters' => $filters]);
    }

    public function create(): void
    {
        $this->render('nutrition/form', $this->vars(['status' => 'active'], [], null));
    }

    public function store(): void
    {
        $this->requireCsrf();
        $d = $this->collect($_POST);
        $errors = $this->validate($d, null);
        if ($errors) {
            http_response_code(422);
            $this->render('nutrition/form', $this->vars($d, $errors, null));
            return;
        }
        $id = $this->plans->create($d);
        $this->redirect('nutrition', 'show', ['id' => $id, 'success' => 'created']);
    }

    public function show(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $plan = $id ? $this->plans->getById($id) : null;
        if (!$plan) {
            $this->redirect('nutrition', 'index', ['error' => 'not_found']);
        }
        $this->showView($plan, null, null);
    }

    public function edit(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $row = $id ? $this->plans->getById($id) : null;
        if (!$row) {
            $this->redirect('nutrition', 'index', ['error' => 'not_found']);
        }
        $this->render('nutrition/form', $this->vars($row, [], $id));
    }

    public function update(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        if (!$id || !$this->plans->getById($id)) {
            $this->redirect('nutrition', 'index', ['error' => 'not_found']);
        }
        $d = $this->collect($_POST);
        $errors = $this->validate($d, $id);
        if ($errors) {
            http_response_code(422);
            $this->render('nutrition/form', $this->vars($d, $errors, $id));
            return;
        }
        $this->plans->update($id, $d);
        $this->redirect('nutrition', 'show', ['id' => $id, 'success' => 'updated']);
    }

    public function addMeal(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $plan = $id ? $this->plans->getById($id) : null;
        if (!$plan) {
            $this->redirect('nutrition', 'index', ['error' => 'not_found']);
        }
        $day = filter_var($_POST['day_of_week'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 7]]);
        $d = [
            'day_of_week' => $day,
            'meal_name' => $this->str($_POST, 'meal_name'),
            'foods' => $this->str($_POST, 'foods'),
            'portions' => $this->str($_POST, 'portions'),
            'meal_time' => $this->str($_POST, 'meal_time'),
            'notes' => $this->str($_POST, 'notes'),
        ];
        $err = null;
        if ($day === false) {
            $err = 'Selecciona un día válido.';
        } elseif ($d['meal_name'] === '' || mb_strlen($d['meal_name']) > 100) {
            $err = 'El nombre de la comida es obligatorio (máx. 100).';
        } elseif ($d['foods'] === '') {
            $err = 'Indica los alimentos de la comida.';
        } elseif (mb_strlen($d['portions']) > 100) {
            $err = 'Las porciones admiten hasta 100 caracteres.';
        } elseif ($d['meal_time'] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $d['meal_time'])) {
            $err = 'El horario debe tener formato HH:MM.';
        }
        if (!$err) {
            try {
                $this->plans->addMeal($id, $d);
                $this->redirect('nutrition', 'show', ['id' => $id, 'success' => 'updated']);
            } catch (DomainException $e) {
                $err = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->showView($plan, $err, null);
    }

    public function removeMeal(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $item = $this->intId($_POST['item_id'] ?? null);
        if (!$id || !$item) {
            $this->redirect('nutrition', 'index', ['error' => 'not_found']);
        }
        $this->plans->removeMeal($id, $item);
        $this->redirect('nutrition', 'show', ['id' => $id, 'success' => 'updated']);
    }

    public function assign(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $plan = $id ? $this->plans->getById($id) : null;
        if (!$plan) {
            $this->redirect('nutrition', 'index', ['error' => 'not_found']);
        }
        $memberId = $this->intId($_POST['member_id'] ?? null);
        $start = $this->str($_POST, 'start_date') ?: date('Y-m-d');
        $date = DateTime::createFromFormat('Y-m-d', $start);
        $err = null;
        if (!$memberId) {
            $err = 'Selecciona un miembro.';
        } elseif (!$date || $date->format('Y-m-d') !== $start) {
            $err = 'La fecha de inicio no es válida.';
        } else {
            try {
                $this->plans->assign($id, $memberId, $start);
                $this->redirect('nutrition', 'show', ['id' => $id, 'success' => 'updated']);
            } catch (DomainException $e) {
                $err = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->showView($plan, null, $err);
    }

    public function finish(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $aid = $this->intId($_POST['assignment_id'] ?? null);
        if ($aid) {
            $this->plans->finishAssignment($aid);
        }
        $this->redirect('nutrition', 'show', ['id' => $id ?? 0, 'success' => 'updated']);
    }

    /** @param array<string, mixed> $plan */
    private function showView(array $plan, ?string $mealError, ?string $assignError): void
    {
        $this->render('nutrition/show', [
            'pageTitle' => $plan['name'], 'plan' => $plan,
            'week' => $this->plans->week((int) $plan['id']),
            'members' => array_values(array_filter((new Member())->getAll(), fn ($m) => $m['status'] === 'active')),
            'assignments' => $this->plans->assignments((int) $plan['id']),
            'mealError' => $mealError, 'assignError' => $assignError,
        ]);
    }

    /** @param array<string, mixed> $p @return array<string, mixed> */
    private function collect(array $p): array
    {
        return [
            'name' => $this->str($p, 'name'), 'description' => $this->str($p, 'description'),
            'notes' => $this->str($p, 'notes'), 'status' => $this->str($p, 'status'),
        ];
    }

    /** @param array<string, mixed> $d @return array<string, string> */
    private function validate(array $d, ?int $id): array
    {
        $e = [];
        if ($d['name'] === '' || mb_strlen($d['name']) > 100) {
            $e['name'] = 'El nombre es obligatorio (máx. 100).';
        } elseif ($this->plans->nameExists($d['name'], $id)) {
            $e['name'] = 'Ya existe un plan con ese nombre.';
        }
        if (!in_array($d['status'], ['active', 'archived'], true)) {
            $e['status'] = 'Estado no válido.';
        }
        return $e;
    }

    /** @param array<string, mixed> $old @param array<string, string> $errors */
    private function vars(array $old, array $errors, ?int $id): array
    {
        return ['pageTitle' => $id ? 'Editar plan' : 'Nuevo plan', 'old' => $old, 'errors' => $errors, 'id' => $id];
    }
}
