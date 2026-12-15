<?php

class ServiceController extends Controller
{
    private Service $services;

    public function __construct()
    {
        $this->services = new Service();
    }

    public function index(): void
    {
        $filters = [
            'q' => $this->str($_GET, 'q'),
            'category' => $this->str($_GET, 'category'),
            'status' => $this->str($_GET, 'status') ?: 'active',
        ];
        $this->render('services/index', [
            'pageTitle' => 'Servicios',
            'services' => $this->services->search($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): void
    {
        $this->render('services/form', $this->formVars(['active' => '1', 'modality' => 'presencial'], [], null));
    }

    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->collect($_POST);
        $errors = $this->validate($data, null);
        if ($errors) {
            http_response_code(422);
            $this->render('services/form', $this->formVars($data, $errors, null));
            return;
        }
        $this->services->create($data);
        $this->redirect('service', 'index', ['success' => 'created']);
    }

    public function edit(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $service = $id ? $this->services->getById($id) : null;
        if (!$service) {
            $this->redirect('service', 'index', ['error' => 'not_found']);
        }
        $service['active'] = $service['active'] ? '1' : '';
        $this->render('services/form', $this->formVars($service, [], $id));
    }

    public function update(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        if (!$id || !$this->services->getById($id)) {
            $this->redirect('service', 'index', ['error' => 'not_found']);
        }
        $data = $this->collect($_POST);
        $errors = $this->validate($data, $id);
        if ($errors) {
            http_response_code(422);
            $this->render('services/form', $this->formVars($data, $errors, $id));
            return;
        }
        $this->services->update($id, $data);
        $this->redirect('service', 'index', ['success' => 'updated']);
    }

    public function toggle(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $service = $id ? $this->services->getById($id) : null;
        if (!$service) {
            $this->redirect('service', 'index', ['error' => 'not_found']);
        }
        $this->services->setActive($id, !$service['active']);
        $this->redirect('service', 'index', ['success' => 'updated', 'status' => 'all']);
    }

    /** @param array<string, mixed> $post @return array<string, mixed> */
    private function collect(array $post): array
    {
        return [
            'name' => $this->str($post, 'name'),
            'description' => $this->str($post, 'description'),
            'category' => $this->str($post, 'category'),
            'price' => str_replace(',', '.', $this->str($post, 'price')),
            'duration_minutes' => $this->str($post, 'duration_minutes'),
            'modality' => $this->str($post, 'modality'),
            'active' => $this->str($post, 'active') === '1' ? '1' : '',
        ];
    }

    /** @param array<string, mixed> $d @return array<string, string> */
    private function validate(array $d, ?int $id): array
    {
        $e = [];
        if ($d['name'] === '' || mb_strlen($d['name']) > 100) {
            $e['name'] = 'El nombre es obligatorio (máx. 100 caracteres).';
        } elseif ($this->services->nameExists($d['name'], $id)) {
            $e['name'] = 'Ya existe un servicio con ese nombre.';
        }
        if (!in_array($d['category'], Service::CATEGORIES, true)) {
            $e['category'] = 'Selecciona una categoría válida.';
        }
        if (!is_numeric($d['price']) || (float) $d['price'] < 0 || (float) $d['price'] > 99999999.99) {
            $e['price'] = 'El precio debe ser un número mayor o igual a 0.';
        }
        if (
            $d['duration_minutes'] !== '' && (!ctype_digit($d['duration_minutes']) || (int) $d['duration_minutes'] < 1
            || (int) $d['duration_minutes'] > 1440)
        ) {
            $e['duration_minutes'] = 'La duración debe ser un entero entre 1 y 1440 minutos.';
        }
        if (!array_key_exists($d['modality'], Service::MODALITIES)) {
            $e['modality'] = 'Selecciona una modalidad válida.';
        }
        return $e;
    }

    /** @param array<string, mixed> $old @param array<string, string> $errors */
    private function formVars(array $old, array $errors, ?int $id): array
    {
        return ['pageTitle' => $id ? 'Editar servicio' : 'Nuevo servicio', 'old' => $old, 'errors' => $errors, 'id' => $id];
    }
}
