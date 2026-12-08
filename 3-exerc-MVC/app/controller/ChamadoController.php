<?php 
declare(strict_types=1);

namespace App\controller;

use App\models\Chamado;

class ChamadoController extends BaseController {

    private Chamado $chamadoModel;

    public function __construct() {
        $this->chamadoModel = new Chamado();
    }

    private function validarDadosChamado(string $titulo, string $descricao, string $prioridade): array {
        $erros = [];
        $prioridadePermitidas = ['Baixa', 'Media', 'Alta']; 
        if (mb_strlen($titulo) < 5 || mb_strlen($titulo) > 120) {
            $erros[] = 'O título deve conter entre 5 e 120 caracteres';
        }
        if (mb_strlen($descricao) < 10) {
            $erros[] = 'A descrição deve conter no minimo 10 caracteres';
        }
        if (!in_array($prioridade, $prioridadePermitidas, true)) {
            $erros[] = 'Essa não é uma prioridade permitida';
        }
        return $erros;
    }

    public function index(): void {
        $chamados = $this->chamadoModel->listarTodos();
        $mensagem = $_SESSION['flash_mensagem'] ?? null;
        unset($_SESSION['flash_mensagem']);

        $this->render('chamados/listar', [
            'chamados' => $chamados,
            'mensagem' => $mensagem
        ]);
    }

    public function criar(): void {
        $erros = $_SESSION['flash_erros'] ?? [];
        $dadosAntigos = $_SESSION['flash_old'] ?? [];
        unset($_SESSION['flash_erros'], $_SESSION['flash_old']);

        $this->render('chamados/criar', [
            'erros' => $erros,
            'dadosAntigos' => $dadosAntigos
        ]);
    }

    public function salvar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit("Método HTTP não permitido.");
        }

        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $descricao = trim((string) ($_POST['descricao'] ?? ''));
        $prioridade = trim((string) ($_POST['prioridade'] ?? 'Media'));

        $erros = $this->validarDadosChamado($titulo, $descricao, $prioridade);

        if (!empty($erros)) {
            $_SESSION['flash_erros'] = $erros;
            $_SESSION['flash_old'] = [
                'titulo' => $titulo,
                'descricao' => $descricao,
                'prioridade' => $prioridade
            ];
            $this->redirect('?url=chamado/criar');
        }

        $sucesso = $this->chamadoModel->criar($titulo, $descricao, $prioridade);
        $_SESSION['flash_mensagem'] = $sucesso ? 'Chamado técnico aberto com sucesso' : 'Erro interno ao registrar chamado';
        $this->redirect('?url=chamado/index');
    }

    public function editar(string $id = '0'): void {
        $chamado = $this->chamadoModel->buscarPorId((int) $id);
        if ($chamado === null) {
            $_SESSION['flash_mensagem'] = "Chamado #{$id} não encontrado";
            $this->redirect('?url=chamado/index');
        }

        $erros = $_SESSION['flash_erros'] ?? [];
        unset($_SESSION['flash_erros']);

        $this->render('chamados/editar', [
            'chamado' => $chamado,
            'erros' => $erros
        ]);
    }

    public function atualizar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método HTTP não permitido');
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION['flash_mensagem'] = 'ID de chamado inválido';
            $this->redirect('?url=chamado/index');
        }

        $chamadoAtual = $this->chamadoModel->buscarPorId($id);
        if ($chamadoAtual === null) {
            $_SESSION['flash_mensagem'] = "Chamado #{$id} não encontrado";
            $this->redirect('?url=chamado/index');
        }

        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $descricao = trim((string) ($_POST['descricao'] ?? ''));
        $prioridade = trim((string) ($_POST['prioridade'] ?? 'Media'));
        $status = trim((string) ($_POST['status'] ?? 'Aberto'));

        if ($chamadoAtual['status'] === 'Concluido' && $prioridade !== $chamadoAtual['prioridade']) {
            $_SESSION['flash_erros'] = ['Alerta: Um chamado com status Concluído não pode ter sua prioridade alterada.'];
            $this->redirect("?url=chamado/editar/{$id}");
        }

        $erros = $this->validarDadosChamado($titulo, $descricao, $prioridade);
        if (!empty($erros)) {
            $_SESSION['flash_erros'] = $erros;
            $this->redirect("?url=chamado/editar/{$id}");
        }

        $this->chamadoModel->atualizar($id, $titulo, $descricao, $prioridade, $status);
        $_SESSION['flash_mensagem'] = "Chamado #{$id} atualizado com sucesso";
        $this->redirect('?url=chamado/index');
    }

    public function excluir(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método HTTP não permitido');
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION['flash_mensagem'] = 'ID de chamado inválido';
            $this->redirect('?url=chamado/index');
        }

        $chamado = $this->chamadoModel->buscarPorId($id);
        if ($chamado !== null && $chamado['status'] === 'Concluido') {
            $_SESSION['flash_mensagem'] = "Alerta: O chamado #{$id} está Concluído e não pode ser excluído para fins de auditoria.";
            $this->redirect('?url=chamado/index');
        }

        $this->chamadoModel->excluir($id);
        $_SESSION['flash_mensagem'] = "Chamado #{$id} removido com sucesso";
        $this->redirect('?url=chamado/index');
    }

    public function apiListar(): void {
        $lista = $this->chamadoModel->listarTodos();
        $this->jsonResponse([
            'sucesso' => true,
            'total' => count($lista),
            'dados' => $lista
        ], 200);
    }

    public function listar(): void {
        $this->jsonResponse($this->chamadoModel->listarTodos(), 200);
    }

    public function filtrar(string $status): void {
        $this->jsonResponse($this->chamadoModel->listarPorStatus($status), 200);
    }
}