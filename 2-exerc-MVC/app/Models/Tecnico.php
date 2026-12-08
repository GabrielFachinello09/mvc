<?php 
declare(strict_types=1);

namespace App\models;

use Config\Database;
use PDO;

class Tecnico extends BaseModel{
    protected string $tabela = 'tecnicos';

    //Buscar todos os tecnicos

    public function listarTodos(): array{
        $sql = "SELECT * FROM tecnicos ORDER BY id DESC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    //Buscar tecnico por ID

    //Criar tecnico
    public function criar(string $nome, string $especialidade):bool{
        $sql = "INSERT INTO tecnicos(nome,especialidade) VALUES(:nome,:especialidade)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':nome',$nome,PDO::PARAM_STR);
        $stmt->bindParam(':especialidade',$especialidade,PDO::PARAM_STR);

        return $stmt->execute();
    }

    //Atualizar tecnico
    public function atualizar(string $id, string $nome, string $especialidade):bool{
        $sql = "UPDATE tecnicos SET nome = :nome, especialidade = :especialidade WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id',$id,PDO::PARAM_STR);
        $stmt->bindParam(':nome',$nome,PDO::PARAM_STR);
        $stmt->bindParam(':especialidade',$especialidade,PDO::PARAM_STR);

        return $stmt->execute();
    }



    // 03 - MVC - S2_R1_AT1
    public function listarPorStatus(string $status): array{
        $sql = "SELECT * FROM tecnicos WHERE status = :status ORDER BY id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(":status",$status,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

?>