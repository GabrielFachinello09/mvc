<?php
declare(strict_types=1);

namespace App\controller;

use App\models\Chamado;

class ChamadoController extends BaseController
{
    private function validarCsrf(): void
    {
        $tokenSessao = (string) ($_SESSION['csrf_token'] ?? '');
        $tokenEnviado = (string) ($_POST['csrf_token'] ?? '');

        if ($tokenSessao === '' || $tokenEnviado === '' || !hash_equals($tokenSessao, $tokenEnviado)) {
            http_response_code(403);
            exit('403 Forbidden: Token CSRF inválido ou ausente.');
        }
    }

    private function validarDadosChamado(string $titulo, string $descricao, string $prioridade, string $status = 'Aberto'): array
    {
        $erros = [];
        $prioridadesPermitidas = ['Baixa', 'Media', 'Alta'];
        $statusPermitidos = ['Aberto', 'Em Andamento', 'Fechado'];

        if (mb_strlen($titulo) < 5 || mb_strlen($titulo) > 120) {
            $erros[] = 'O título deve conter entre 5 e 120 caracteres';
        }

        if (mb_strlen($descricao) < 10) {
            $erros[] = 'A descrição deve conter no mínimo 10 caracteres';
        }

        if (!in_array($prioridade, $prioridadesPermitidas, true)) {
            $erros[] = 'Essa não é uma prioridade permitida';
        }

        if (!in_array($status, $statusPermitidos, true)) {
            $erros[] = 'Esse não é um status permitido';
        }

        return $erros;
    }

    public function index(): void
    {
        $chamadoModel = new Chamado();

        $statusPermitidos = ['Aberto', 'Em Andamento', 'Fechado'];
        $statusFiltro = trim((string) ($_GET['status'] ?? ''));

        if (in_array($statusFiltro, $statusPermitidos, true)) {
            $chamados = $chamadoModel->listarPorStatus($statusFiltro);
        } else {
            $statusFiltro = '';
            $chamados = $chamadoModel->listarTodos();
        }

        $mensagem = $_SESSION['flash_mensagem'] ?? null;
        unset($_SESSION['flash_mensagem']);

        $this->render('chamados/listar', [
            'chamados' => $chamados,
            'mensagem' => $mensagem,
            'statusFiltro' => $statusFiltro,
        ]);
    }

    public function criar(): void
    {
        $erros = $_SESSION['flash_erros'] ?? [];
        $dadosAntigos = $_SESSION['flash_old'] ?? [];

        unset($_SESSION['flash_erros'], $_SESSION['flash_old']);

        $this->render('chamados/criar', [
            'erros' => $erros,
            'dadosAntigos' => $dadosAntigos,
        ]);
    }

    public function salvar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método HTTP não permitido.');
        }

        $this->validarCsrf();

        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $descricao = trim((string) ($_POST['descricao'] ?? ''));
        $prioridade = trim((string) ($_POST['prioridade'] ?? 'Media'));

        $erros = $this->validarDadosChamado($titulo, $descricao, $prioridade);

        if (!empty($erros)) {
            $_SESSION['flash_erros'] = $erros;
            $_SESSION['flash_old'] = [
                'titulo' => $titulo,
                'descricao' => $descricao,
                'prioridade' => $prioridade,
            ];

            $this->redirect('?url=chamado/criar');
        }

        $chamadoModel = new Chamado();
        $sucesso = $chamadoModel->criar($titulo, $descricao, $prioridade);

        if ($sucesso) {
            $_SESSION['flash_mensagem'] = 'Chamado técnico aberto com sucesso';
        } else {
            $_SESSION['flash_mensagem'] = 'Erro interno ao registrar chamado';
        }

        $this->redirect('?url=chamado/index');
    }

    public function editar(string $id = '0'): void
    {
        $chamadoModel = new Chamado();
        $chamado = $chamadoModel->buscarPorId((int) $id);

        if ($chamado === null) {
            $_SESSION['flash_mensagem'] = "Chamado #{$id} não encontrado";
            $this->redirect('?url=chamado/index');
        }

        $erros = $_SESSION['flash_erros'] ?? [];
        $dadosAntigos = $_SESSION['flash_old'] ?? [];
        unset($_SESSION['flash_erros'], $_SESSION['flash_old']);

        $this->render('chamados/editar', [
            'chamado' => array_merge($chamado, $dadosAntigos),
            'erros' => $erros,
        ]);
    }

    public function atualizar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método HTTP não permitido');
        }

        $this->validarCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION['flash_mensagem'] = 'ID de chamado inválido';
            $this->redirect('?url=chamado/index');
        }

        $chamadoModel = new Chamado();
        $chamadoAtual = $chamadoModel->buscarPorId($id);

        if ($chamadoAtual === null) {
            $_SESSION['flash_mensagem'] = "Chamado #{$id} não encontrado";
            $this->redirect('?url=chamado/index');
        }

        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $descricao = trim((string) ($_POST['descricao'] ?? ''));
        $prioridade = trim((string) ($_POST['prioridade'] ?? 'Media'));
        $status = trim((string) ($_POST['status'] ?? 'Aberto'));

        $erros = $this->validarDadosChamado($titulo, $descricao, $prioridade, $status);

        if ($chamadoAtual['status'] === 'Fechado' && $chamadoAtual['prioridade'] !== $prioridade) {
            $erros[] = 'Chamados fechados/concluídos não podem ter sua prioridade alterada';
        }

        if (!empty($erros)) {
            $_SESSION['flash_erros'] = $erros;
            $_SESSION['flash_old'] = compact('titulo', 'descricao', 'prioridade', 'status');
            $this->redirect("?url=chamado/editar/{$id}");
        }

        $chamadoModel->atualizar($id, $titulo, $descricao, $prioridade, $status);
        $_SESSION['flash_mensagem'] = "Chamado #{$id} atualizado com sucesso";
        $this->redirect('?url=chamado/index');
    }

    public function excluir(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método HTTP não permitido');
        }

        $this->validarCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION['flash_mensagem'] = 'ID de chamado inválido';
            $this->redirect('?url=chamado/index');
        }

        $chamadoModel = new Chamado();
        $chamadoAtual = $chamadoModel->buscarPorId($id);
        if ($chamadoAtual === null || $chamadoAtual['status'] === 'Fechado') {
            $_SESSION['flash_mensagem'] = 'Não é possível excluir um chamado inexistente ou com status Fechado';
            $this->redirect('?url=chamado/index');
        }

        $chamadoModel->excluir($id);
        $_SESSION['flash_mensagem'] = "Chamado #{$id} removido com sucesso";
        $this->redirect('?url=chamado/index');
    }

    public function apiListar(): void
    {
        $chamadoModel = new Chamado();
        $chamados = $chamadoModel->listarTodos();

        $this->jsonResponse($chamados, 200);
    }

    public function listar(): void
    {
        $chamadoModel = new Chamado();
        $lista = $chamadoModel->listarTodos();

        $this->jsonResponse($lista, 200);
    }

    public function filtrar(string $status): void
    {
        $chamadoModel = new Chamado();
        $filtro = $chamadoModel->listarPorStatus($status);

        $this->jsonResponse($filtro, 200);
    }
}