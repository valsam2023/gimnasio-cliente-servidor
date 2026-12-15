<?php

class DashboardController extends Controller
{
    public function index(): void
    {
        $this->render('dashboard/index', ['pageTitle' => 'Panel', 'stats' => (new Dashboard())->stats()]);
    }
}
