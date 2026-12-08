<?php
declare(strict_types=1);

namespace App\Controllers;

class TecnicoController {

    // Rota: ?url=tecnico/index
    public function index(): void {
        $tecnicos = ['Ana Silva', 'Carlos Souza', 'Mariana Costa'];
        
        echo "<h2>LogiTech Sistemas - Listagem de Técnicos</h2>";
        echo "<ul>";
        foreach ($tecnicos as $tecnico) {
            echo "<li>" . htmlspecialchars($tecnico) . "</li>";
        }
        echo "</ul>";
    }

    // Rota: ?url=tecnico/perfil/5
    public function perfil(string $id = '0'): void {
        echo "<h2>LogiTech Sistemas - Perfil do Técnico</h2>";
        echo "<p>Exibindo perfil do técnico com ID: " . htmlspecialchars($id) . "</p>";
    }
}