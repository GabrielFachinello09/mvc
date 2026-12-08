<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Chamado;

class ChamadoController {

    // Rota: ?url=chamado/index
    public function index(): void {
        echo "<h2>LogiTech Sistemas - Listagem de Chamados</h2>";
        echo "<p>Rota padrão adicionada com sucesso.</p>";
    }
    public function listar(): void {
        $chamadoModel = new Chamado();
        $lista = $chamadoModel->listarTodos();
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($lista,JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    }

    // Rota: ?url=chamado/criar
    public function criar(): void {
        echo "<h2>LogiTech Sistemas - Formulário de Novo Chamado</h2>";
        echo "<p>Rota para criar chamado.</p>";
    }

    // Rota: ?url=chamado/exibir/5
    public function exibir(string $id = '0'): void {
        echo "<h2>LogiTech Sistemas - Detalhes do Chamado</h2>";
        echo "<p>Exibindo detalhes do chamado com ID: " . htmlspecialchars($id) . "</p>";
    }
}