<?php

class RoutineController extends Controller
{
    private Routine $routines;

    public function __construct()
    {
        $this->routines = new Routine();
    }

    public function index(): void
    {
        $filters = [
            'q' => $this->str($_GET, 'q'),
            'level' => $this->str($_GET, 'level'),
            'status' => $this->str($_GET, 'status') ?: 'active',
        ];
        $this->render('routines/index', [
            'pageTitle' => 'Rutinas', 'routines' => $this->routines->search($filters), 'filters' => $filters,
        ]);
    }

    public function create(): void
    {
        $this->render('routines/form', $this->vars(['level' => 'beginner', 'status' => 'active'], [], null));
    }

    public function store(): void
    {
        $this->requireCsrf();
        $d = $this->collect($_POST);
        $errors = $this->validate($d, null);
        if ($errors) {
            http_response_code(422);
            $this->render('routines/form', $this->vars($d, $errors, null));
            return;
        }
        $id = $this->routines->create($d);
        $this->redirect('routine', 'show', ['id' => $id, 'success' => 'created']);
    }

    public function show(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $routine = $id ? $this->routines->getById($id) : null;
        if (!$routine) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $this->showView($routine, null, null);
    }

    public function edit(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $row = $id ? $this->routines->getById($id) : null;
        if (!$row) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $this->render('routines/form', $this->vars($row, [], $id));
    }

    public function update(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        if (!$id || !$this->routines->getById($id)) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $d = $this->collect($_POST);
        $errors = $this->validate($d, $id);
        if ($errors) {
            http_response_code(422);
            $this->render('routines/form', $this->vars($d, $errors, $id));
            return;
        }
        $this->routines->update($id, $d);
        $this->redirect('routine', 'show', ['id' => $id, 'success' => 'updated']);
    }

    public function addExercise(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $routine = $id ? $this->routines->getById($id) : null;
        if (!$routine) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $d = [
            'exercise_id' => $this->intId($_POST['exercise_id'] ?? null),
            'day_of_week' => $this->range($_POST['day_of_week'] ?? '', 1, 7),
            'sets' => $this->range($_POST['sets'] ?? '', 1, 50),
            'reps' => $this->range($_POST['reps'] ?? '', 1, 200),
            'rest_seconds' => $this->range($_POST['rest_seconds'] ?? '60', 0, 1800),
            'duration_seconds' => $this->str($_POST, 'duration_seconds'),
        ];
        $err = null;
        if (in_array(null, [$d['exercise_id'], $d['day_of_week'], $d['sets'], $d['reps'], $d['rest_seconds']], true)) {
            $err = 'Revisa día, ejercicio, series (1-50), repeticiones (1-200) y descanso (0-1800 s).';
        } elseif ($d['duration_seconds'] !== '' && $this->range($d['duration_seconds'], 1, 7200) === null) {
            $err = 'La duración debe estar entre 1 y 7200 segundos.';
        }
        if (!$err) {
            try {
                $this->routines->addExercise($id, $d);
                $this->redirect('routine', 'show', ['id' => $id, 'success' => 'updated']);
            } catch (DomainException $e) {
                $err = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->showView($routine, $err, null);
    }

    public function removeExercise(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $row = $this->intId($_POST['row_id'] ?? null);
        if (!$id || !$row) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $this->routines->removeExercise($id, $row);
        $this->redirect('routine', 'show', ['id' => $id, 'success' => 'updated']);
    }

    public function assign(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $routine = $id ? $this->routines->getById($id) : null;
        if (!$routine) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $memberId = $this->intId($_POST['member_id'] ?? null);
        $start = $this->str($_POST, 'start_date') ?: date('Y-m-d');
        $err = null;
        $date = DateTime::createFromFormat('Y-m-d', $start);
        if (!$memberId) {
            $err = 'Selecciona un miembro.';
        } elseif (!$date || $date->format('Y-m-d') !== $start) {
            $err = 'La fecha de inicio no es válida.';
        } else {
            try {
                $this->routines->assign($id, $memberId, $start);
                $this->redirect('routine', 'show', ['id' => $id, 'success' => 'updated']);
            } catch (DomainException $e) {
                $err = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->showView($routine, null, $err);
    }

    public function finish(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $aid = $this->intId($_POST['assignment_id'] ?? null);
        if ($aid) {
            $this->routines->finishAssignment($aid);
        }
        $this->redirect('routine', 'show', ['id' => $id ?? 0, 'success' => 'updated']);
    }

    /** @param array<string, mixed> $routine */
    private function showView(array $routine, ?string $exError, ?string $assignError): void
    {
        $this->render('routines/show', [
            'pageTitle' => $routine['name'],
            'routine' => $routine,
            'plan' => $this->routines->plan((int) $routine['id']),
            'exercises' => (new Exercise())->search(['status' => 'active']),
            'members' => array_values(array_filter((new Member())->getAll(), fn ($m) => $m['status'] === 'active')),
            'assignments' => $this->routines->assignments((int) $routine['id']),
            'exError' => $exError,
            'assignError' => $assignError,
        ]);
    }

    private function range($value, int $min, int $max): ?int
    {
        $v = filter_var(is_string($value) ? trim($value) : $value, FILTER_VALIDATE_INT);
        return ($v === false || $v < $min || $v > $max) ? null : $v;
    }

    /** @param array<string, mixed> $p @return array<string, mixed> */
    private function collect(array $p): array
    {
        return [
            'name' => $this->str($p, 'name'), 'description' => $this->str($p, 'description'),
            'level' => $this->str($p, 'level'), 'status' => $this->str($p, 'status'),
            'instructor_id' => $this->str($p, 'instructor_id'),
        ];
    }

    /** @param array<string, mixed> $d @return array<string, string> */
    private function validate(array $d, ?int $id): array
    {
        $e = [];
        if ($d['name'] === '' || mb_strlen($d['name']) > 100) {
            $e['name'] = 'El nombre es obligatorio (máx. 100).';
        } elseif ($this->routines->nameExists($d['name'], $id)) {
            $e['name'] = 'Ya existe una rutina con ese nombre.';
        }
        if (!isset(Exercise::LEVELS[$d['level']])) {
            $e['level'] = 'Selecciona un nivel.';
        }
        if (!in_array($d['status'], ['active', 'archived'], true)) {
            $e['status'] = 'Estado no válido.';
        }
        if ($d['instructor_id'] !== '' && !$this->instructorExists((int) $d['instructor_id'])) {
            $e['instructor_id'] = 'El instructor no existe.';
        }
        return $e;
    }

    private function instructorExists(int $id): bool
    {
        return $id > 0 && (new Instructor())->getById($id) !== false;
    }

    /** @param array<string, mixed> $old @param array<string, string> $errors */
    private function vars(array $old, array $errors, ?int $id): array
    {
        return [
            'pageTitle' => $id ? 'Editar rutina' : 'Nueva rutina', 'old' => $old, 'errors' => $errors, 'id' => $id,
            'instructors' => array_values(array_filter((new Instructor())->getAll(), fn ($i) => $i['status'] === 'active')),
        ];
    }
}
