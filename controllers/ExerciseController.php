<?php

class ExerciseController extends Controller
{
    private Exercise $exercises;

    public function __construct()
    {
        $this->exercises = new Exercise();
    }

    public function index(): void
    {
        $filters = [
            'q' => $this->str($_GET, 'q'),
            'group' => $this->str($_GET, 'group'),
            'status' => $this->str($_GET, 'status') ?: 'active',
        ];
        $this->render('exercises/index', [
            'pageTitle' => 'Catálogo de ejercicios',
            'exercises' => $this->exercises->search($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): void
    {
        $this->render('exercises/form', $this->vars(['active' => '1', 'level' => 'beginner'], [], null));
    }

    public function store(): void
    {
        $this->requireCsrf();
        $d = $this->collect($_POST);
        $errors = $this->validate($d, null);
        if ($errors) {
            http_response_code(422);
            $this->render('exercises/form', $this->vars($d, $errors, null));
            return;
        }
        $this->exercises->create($d);
        $this->redirect('exercise', 'index', ['success' => 'created']);
    }

    public function edit(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $row = $id ? $this->exercises->getById($id) : null;
        if (!$row) {
            $this->redirect('exercise', 'index', ['error' => 'not_found']);
        }
        $row['active'] = $row['active'] ? '1' : '';
        $this->render('exercises/form', $this->vars($row, [], $id));
    }

    public function update(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        if (!$id || !$this->exercises->getById($id)) {
            $this->redirect('exercise', 'index', ['error' => 'not_found']);
        }
        $d = $this->collect($_POST);
        $errors = $this->validate($d, $id);
        if ($errors) {
            http_response_code(422);
            $this->render('exercises/form', $this->vars($d, $errors, $id));
            return;
        }
        $this->exercises->update($id, $d);
        $this->redirect('exercise', 'index', ['success' => 'updated']);
    }

    public function toggle(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $row = $id ? $this->exercises->getById($id) : null;
        if (!$row) {
            $this->redirect('exercise', 'index', ['error' => 'not_found']);
        }
        $this->exercises->setActive($id, !$row['active']);
        $this->redirect('exercise', 'index', ['success' => 'updated', 'status' => 'all']);
    }

    /** @param array<string, mixed> $p @return array<string, mixed> */
    private function collect(array $p): array
    {
        return [
            'name' => $this->str($p, 'name'), 'description' => $this->str($p, 'description'),
            'muscle_group' => $this->str($p, 'muscle_group'), 'level' => $this->str($p, 'level'),
            'active' => $this->str($p, 'active') === '1' ? '1' : '',
        ];
    }

    /** @param array<string, mixed> $d @return array<string, string> */
    private function validate(array $d, ?int $id): array
    {
        $e = [];
        if ($d['name'] === '' || mb_strlen($d['name']) > 100) {
            $e['name'] = 'El nombre es obligatorio (máx. 100).';
        } elseif ($this->exercises->nameExists($d['name'], $id)) {
            $e['name'] = 'Ya existe un ejercicio con ese nombre.';
        }
        if (!in_array($d['muscle_group'], Exercise::GROUPS, true)) {
            $e['muscle_group'] = 'Selecciona un grupo muscular.';
        }
        if (!isset(Exercise::LEVELS[$d['level']])) {
            $e['level'] = 'Selecciona un nivel.';
        }
        return $e;
    }

    /** @param array<string, mixed> $old @param array<string, string> $errors */
    private function vars(array $old, array $errors, ?int $id): array
    {
        return ['pageTitle' => $id ? 'Editar ejercicio' : 'Nuevo ejercicio', 'old' => $old, 'errors' => $errors, 'id' => $id];
    }
}
