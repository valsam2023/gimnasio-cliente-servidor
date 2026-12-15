<?php

class AccessController extends Controller
{
    private Access $access;

    public function __construct()
    {
        $this->access = new Access();
    }

    /** Pantalla de recepción: búsqueda rápida, personas dentro y contadores del día. */
    public function index(): void
    {
        $q = $this->str($_GET, 'q');
        $this->render('access/index', [
            'pageTitle' => 'Accesos',
            'q' => $q,
            'results' => $q !== '' ? $this->access->findMembers($q) : [],
            'inside' => $this->access->inside(),
            'today' => $this->access->todayCounts(),
        ]);
    }

    public function checkIn(): void
    {
        $this->requireCsrf();
        $memberId = $this->intId($_POST['member_id'] ?? null);
        if (!$memberId) {
            $this->flash('error', 'Selecciona un miembro.');
            $this->redirect('access', 'index');
        }
        try {
            $r = $this->access->checkIn($memberId, Auth::user()['id'] ?? null);
            $this->flash(
                $r['result'] === 'allowed' ? 'success' : 'error',
                $r['result'] === 'allowed' ? 'Ingreso permitido.' : 'Ingreso DENEGADO: ' . $r['reason']
            );
        } catch (DomainException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('access', 'index');
    }

    public function checkOut(): void
    {
        $this->requireCsrf();
        $memberId = $this->intId($_POST['member_id'] ?? null);
        if (!$memberId) {
            $this->flash('error', 'Selecciona un miembro.');
            $this->redirect('access', 'index');
        }
        try {
            $this->access->checkOut($memberId);
            $this->flash('success', 'Salida registrada.');
        } catch (DomainException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('access', 'index');
    }

    public function history(): void
    {
        $f = [
            'from' => $this->date($this->str($_GET, 'from')),
            'to' => $this->date($this->str($_GET, 'to')),
            'q' => $this->str($_GET, 'q'),
            'result' => $this->str($_GET, 'result'),
        ];
        $this->render('access/history', ['pageTitle' => 'Historial de accesos', 'rows' => $this->access->history($f), 'f' => $f]);
    }

    private function date(string $v): string
    {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : '';
    }
}
