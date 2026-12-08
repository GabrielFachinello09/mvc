<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Tecnico;

class TecnicoController{

    // Rota: ?url=tecnico/index
    public function index(): void {
        $tecnicoModel = new Tecnico();
        $tecnico = tecnicoModel->listarTodos();

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($tecnico, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    // Rota: ?url=tecnico/perfil/5
    public function perfil(string $id): void {
        $tecnicoModel = new Tecnico();
        $tecnico = $tecnicoModel->buscarPorId($id);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($tecnico, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}