<?php

class LockerController extends Controller
{
    private Locker $lockers;

    public function __construct()
    {
        $this->lockers = new Locker();
    }

    public function index(): void
    {
        $filters = [
            'q' => $this->str($_GET, 'q'),
            'zone' => $this->str($_GET, 'zone'),
            'status' => $this->str($_GET, 'status'),
        ];
        $this->render('lockers/index', [
            'pageTitle' => 'Casilleros',
            'lockers' => $this->lockers->search($filters),
            'zones' => $this->lockers->zones(),
            'filters' => $filters,
            'occupancy' => $this->lockers->occupancy(),
            'flash' => $this->str($_GET, 'msg'),
        ]);
    }

    public function create(): void
    {
        $this->render('lockers/form', $this->formVars(['status' => 'available'], [], null));
    }

    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->collect($_POST);
        $errors = $this->validate($data, null);
        if (!$errors && $data['status'] === 'occupied') {
            $errors['status'] = 'Un casillero nuevo no puede nacer ocupado.';
        }
        if ($errors) {
            http_response_code(422);
            $this->render('lockers/form', $this->formVars($data, $errors, null));
            return;
        }
        $this->lockers->create($data);
        $this->redirect('locker', 'index', ['success' => 'created']);
    }

    public function edit(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $locker = $id ? $this->lockers->getById($id) : null;
        if (!$locker) {
            $this->redirect('locker', 'index', ['error' => 'not_found']);
        }
        $this->render('lockers/form', $this->formVars($locker, [], $id));
    }

    public function update(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        if (!$id || !$this->lockers->getById($id)) {
            $this->redirect('locker', 'index', ['error' => 'not_found']);
        }
        $data = $this->collect($_POST);
        $errors = $this->validate($data, $id);
        if (!$errors) {
            try {
                $this->lockers->update($id, $data);
                $this->redirect('locker', 'index', ['success' => 'updated']);
            } catch (DomainException $e) {
                $errors['status'] = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->render('lockers/form', $this->formVars($data, $errors, $id));
    }

    public function assignForm(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $locker = $id ? $this->lockers->getById($id) : null;
        if (!$locker) {
            $this->redirect('locker', 'index', ['error' => 'not_found']);
        }
        $this->render('lockers/assign', [
            'pageTitle' => 'Asignar casillero', 'locker' => $locker, 'members' => $this->activeMembers(), 'error' => null,
        ]);
    }

    public function assign(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $memberId = $this->intId($_POST['member_id'] ?? null);
        $locker = $id ? $this->lockers->getById($id) : null;
        if (!$locker) {
            $this->redirect('locker', 'index', ['error' => 'not_found']);
        }
        $error = null;
        if (!$memberId) {
            $error = 'Selecciona un miembro.';
        } else {
            try {
                $this->lockers->assign($id, $memberId, $this->str($_POST, 'notes'));
                $this->redirect('locker', 'index', ['success' => 'updated', 'msg' => 'assigned']);
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->render('lockers/assign', [
            'pageTitle' => 'Asignar casillero', 'locker' => $locker, 'members' => $this->activeMembers(), 'error' => $error,
        ]);
    }

    public function release(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        if (!$id) {
            $this->redirect('locker', 'index', ['error' => 'not_found']);
        }
        try {
            $this->lockers->release($id);
            $this->redirect('locker', 'index', ['success' => 'updated', 'msg' => 'released']);
        } catch (DomainException $e) {
            $this->redirect('locker', 'index', ['error' => 'delete_failed']);
        }
    }

    public function history(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $this->render('lockers/history', [
            'pageTitle' => 'Historial de casilleros',
            'rows' => $this->lockers->history($id),
            'locker' => $id ? $this->lockers->getById($id) : null,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function activeMembers(): array
    {
        return array_values(array_filter((new Member())->getAll(), fn ($m) => $m['status'] === 'active'));
    }

    /** @param array<string, mixed> $post @return array<string, mixed> */
    private function collect(array $post): array
    {
        return [
            'code' => strtoupper($this->str($post, 'code')),
            'zone' => $this->str($post, 'zone'),
            'status' => $this->str($post, 'status'),
            'notes' => $this->str($post, 'notes'),
        ];
    }

    /** @param array<string, mixed> $d @return array<string, string> */
    private function validate(array $d, ?int $id): array
    {
        $e = [];
        if (!preg_match('/^[A-Z0-9\-]{1,20}$/', $d['code'])) {
            $e['code'] = 'El código usa letras, números o guiones (máx. 20).';
        } elseif ($this->lockers->codeExists($d['code'], $id)) {
            $e['code'] = 'Ya existe un casillero con ese código.';
        }
        if ($d['zone'] === '' || mb_strlen($d['zone']) > 50) {
            $e['zone'] = 'La zona o vestuario es obligatoria (máx. 50).';
        }
        if (!array_key_exists($d['status'], Locker::STATUSES)) {
            $e['status'] = 'Estado no válido.';
        }
        return $e;
    }

    /** @param array<string, mixed> $old @param array<string, string> $errors */
    private function formVars(array $old, array $errors, ?int $id): array
    {
        return ['pageTitle' => $id ? 'Editar casillero' : 'Nuevo casillero', 'old' => $old, 'errors' => $errors, 'id' => $id];
    }
}
