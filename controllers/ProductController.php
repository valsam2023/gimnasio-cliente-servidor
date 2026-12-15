<?php

class ProductController extends Controller
{
    private Product $products;

    public function __construct()
    {
        $this->products = new Product();
    }

    public function index(): void
    {
        $f = [
            'q' => $this->str($_GET, 'q'), 'category' => $this->str($_GET, 'category'),
            'status' => $this->str($_GET, 'status') ?: 'active', 'low' => $this->str($_GET, 'low') === '1' ? '1' : '',
        ];
        $this->render('products/index', [
            'pageTitle' => 'Productos', 'products' => $this->products->search($f), 'filters' => $f,
            'lowCount' => $this->products->lowStockCount(),
        ]);
    }

    public function create(): void
    {
        $this->render('products/form', $this->vars(['active' => '1', 'stock' => '0', 'min_stock' => '0'], [], null));
    }

    public function store(): void
    {
        $this->requireCsrf();
        $d = $this->collect($_POST, true);
        $errors = $this->validate($d, null, true);
        if ($errors) {
            http_response_code(422);
            $this->render('products/form', $this->vars($d, $errors, null));
            return;
        }
        $this->products->create($d, Auth::user()['id'] ?? null);
        $this->redirect('product', 'index', ['success' => 'created']);
    }

    public function edit(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $row = $id ? $this->products->getById($id) : null;
        if (!$row) {
            $this->redirect('product', 'index', ['error' => 'not_found']);
        }
        $row['active'] = $row['active'] ? '1' : '';
        $this->render('products/form', $this->vars($row, [], $id));
    }

    public function update(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        if (!$id || !$this->products->getById($id)) {
            $this->redirect('product', 'index', ['error' => 'not_found']);
        }
        $d = $this->collect($_POST, false);
        $errors = $this->validate($d, $id, false);
        if ($errors) {
            http_response_code(422);
            $this->render('products/form', $this->vars($d, $errors, $id));
            return;
        }
        $this->products->update($id, $d);
        $this->redirect('product', 'index', ['success' => 'updated']);
    }

    public function toggle(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $row = $id ? $this->products->getById($id) : null;
        if (!$row) {
            $this->redirect('product', 'index', ['error' => 'not_found']);
        }
        $this->products->setActive($id, !$row['active']);
        $this->redirect('product', 'index', ['success' => 'updated', 'status' => 'all']);
    }

    public function moveForm(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $row = $id ? $this->products->getById($id) : null;
        if (!$row) {
            $this->redirect('product', 'index', ['error' => 'not_found']);
        }
        $this->render('products/move', [
            'pageTitle' => 'Movimiento de inventario', 'product' => $row, 'error' => null, 'old' => ['type' => 'in'],
        ]);
    }

    public function move(): void
    {
        $this->requireCsrf();
        $id = $this->intId($_POST['id'] ?? null);
        $row = $id ? $this->products->getById($id) : null;
        if (!$row) {
            $this->redirect('product', 'index', ['error' => 'not_found']);
        }
        $type = $this->str($_POST, 'type');
        $qtyRaw = $this->str($_POST, 'quantity');
        $qty = filter_var($qtyRaw, FILTER_VALIDATE_INT);
        $error = null;
        if ($qty === false) {
            $error = 'La cantidad debe ser un número entero.';
        } else {
            try {
                $this->products->move($id, $type, $qty, $this->str($_POST, 'reason'), Auth::user()['id'] ?? null);
                $this->redirect('product', 'movements', ['id' => $id, 'success' => 'created']);
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->render('products/move', [
            'pageTitle' => 'Movimiento de inventario', 'product' => $row, 'error' => $error,
            'old' => ['type' => $type, 'quantity' => $qtyRaw, 'reason' => $this->str($_POST, 'reason')],
        ]);
    }

    public function movements(): void
    {
        $id = $this->intId($_GET['id'] ?? null);
        $this->render('products/movements', [
            'pageTitle' => 'Movimientos de inventario', 'rows' => $this->products->movements($id),
            'product' => $id ? $this->products->getById($id) : null,
        ]);
    }

    /** @param array<string, mixed> $p @return array<string, mixed> */
    private function collect(array $p, bool $withStock): array
    {
        return [
            'sku' => strtoupper($this->str($p, 'sku')), 'name' => $this->str($p, 'name'),
            'description' => $this->str($p, 'description'), 'category' => $this->str($p, 'category'),
            'price' => str_replace(',', '.', $this->str($p, 'price')), 'min_stock' => $this->str($p, 'min_stock'),
            'stock' => $withStock ? $this->str($p, 'stock') : '0',
            'active' => $this->str($p, 'active') === '1' ? '1' : '',
        ];
    }

    /** @param array<string, mixed> $d @return array<string, string> */
    private function validate(array $d, ?int $id, bool $withStock): array
    {
        $e = [];
        if (!preg_match('/^[A-Z0-9\-_.]{2,40}$/', $d['sku'])) {
            $e['sku'] = 'El SKU usa 2-40 letras, números, guiones o puntos.';
        } elseif ($this->products->skuExists($d['sku'], $id)) {
            $e['sku'] = 'Ya existe un producto con ese SKU.';
        }
        if ($d['name'] === '' || mb_strlen($d['name']) > 120) {
            $e['name'] = 'El nombre es obligatorio (máx. 120).';
        }
        if (!in_array($d['category'], Product::CATEGORIES, true)) {
            $e['category'] = 'Selecciona una categoría.';
        }
        if (!is_numeric($d['price']) || (float) $d['price'] < 0 || (float) $d['price'] > 99999999.99) {
            $e['price'] = 'El precio debe ser un número mayor o igual a 0.';
        }
        if (!ctype_digit($d['min_stock']) || (int) $d['min_stock'] > 1000000) {
            $e['min_stock'] = 'El stock mínimo debe ser un entero ≥ 0.';
        }
        if ($withStock && (!ctype_digit($d['stock']) || (int) $d['stock'] > 1000000)) {
            $e['stock'] = 'Las existencias iniciales deben ser un entero ≥ 0.';
        }
        return $e;
    }

    /** @param array<string, mixed> $old @param array<string, string> $errors */
    private function vars(array $old, array $errors, ?int $id): array
    {
        return ['pageTitle' => $id ? 'Editar producto' : 'Nuevo producto', 'old' => $old, 'errors' => $errors, 'id' => $id];
    }
}
