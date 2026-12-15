<?php

/** Página pública de bienvenida. */
class HomeController extends Controller
{
    public function index(): void
    {
        if (Auth::user() !== null) {
            $this->redirect('dashboard', 'index');
        }
        $services = [];
        try {
            $services = array_slice((new Service())->listAvailable(), 0, 4);
        } catch (Throwable $e) {
            error_log('Home sin servicios: ' . $e->getMessage()); // la home debe cargar aunque la BD falle
        }
        $this->render('home/index', ['pageTitle' => 'Bienvenido', 'bodyClass' => 'home', 'services' => $services]);
    }
}
