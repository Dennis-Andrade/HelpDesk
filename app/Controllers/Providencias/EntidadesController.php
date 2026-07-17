<?php
declare(strict_types=1);

namespace App\Controllers\Providencias;

use App\Controllers\Comercial\EntidadesController as ComercialEntidadesController;

final class EntidadesController
{
    private $comercialController;

    public function __construct()
    {
        $this->comercialController = new ComercialEntidadesController();
    }

    public function index()
    {
        return $this->comercialController->index();
    }

    public function suggest(): void
    {
        $this->comercialController->suggest();
    }

    public function show(): void
    {
        $this->comercialController->show();
    }

    public function showJson($id): void
    {
        $this->comercialController->showJson($id);
    }

    public function createForm(): void
    {
        $this->comercialController->createForm();
    }

    public function create(): void
    {
        $this->comercialController->create();
    }

    public function editForm(): void
    {
        $this->comercialController->editForm();
    }

    public function update($id): void
    {
        $this->comercialController->update($id);
    }

    public function delete(): void
    {
        $this->comercialController->delete();
    }
}
