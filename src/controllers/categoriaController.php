<?php
    declare(strict_types=1);
    namespace BankTech\Controllers;
    use BankTech\Security\Seguranca;
    use BankTech\Services\CategoriaService;
    use InvalidArgumentException;
    use RuntimeException;
    use Throwable;

    final class CategoriaController 
    {
        private CategoriaService $categoriaService;

        public function __construct(CategoriaService $categoriaService) {
            $this->categoriaService = $categoriaService;
        }

        //Recebe o formulário de nova categoria, valida CSRF e cadastra no banco.
        public function criar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $descricao = is_string($_POST['descricao'] ?? null) ? $_POST['descricao'] : '';
                $tipo = is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : '';

                $this->categoriaService->criarCategoria($descricao, $tipo);

                $_SESSION['flash_sucesso'] = 'Categoria cadastrada com sucesso!';
                $this->redirecionar('/?rota=dashboard');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao cadastrar categoria', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao cadastrar a categoria.';
                $this->redirecionar('/?rota=dashboard');
            }
        }

        //Gera o conjunto padrão de categorias de receita e despesa para o usuário logado.
        public function gerarPadrao() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $qtdCriadas = $this->categoriaService->gerarCategoriasPadrao();

                $_SESSION['flash_sucesso'] = "{$qtdCriadas} categoria(s) padrão adicionada(s) com sucesso!";
                $this->redirecionar('/?rota=dashboard');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao gerar categorias padrão', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao gerar as categorias padrão.';
                $this->redirecionar('/?rota=dashboard');
            }
        }

        //Arquiva uma categoria do usuário após validar o token CSRF
        public function arquivar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $categoriaId = filter_input(INPUT_POST, 'categoria_id', FILTER_VALIDATE_INT);
                if ($categoriaId === false || $categoriaId === null) {
                    throw new InvalidArgumentException('Categoria arquivada com sucesso!');
                }

                $this->categoriaService->arquivarCategoria($categoriaId);

                $_SESSION['flash_sucesso'] = 'Categoria arquivada com sucesso!';
                $this->redirecionar('/?rota=dashboard');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao arquivar categoria', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao arquivar a categoria.';
                $this->redirecionar('/?rota=dashboard');
            }
        }

        //Registra exceções inesperadas no arquivo logs/app.log sem expor detalhes técnicos ao usuário
        private function registrarLogErro(string $contexto, Throwable $e) : void {
            $logDir = dirname(__DIR__, 2) . '/logs';
            if (is_dir($logDir)) {
                error_log(sprintf("[%s] %s: %s em %s:%d\n", date('Y-m-d H:i:s'), $contexto, $e->getMessage(), $e->getFile(), $e->getLine()), 
                3, $logDir . '/app.log');
            }
        }

        //Envia o cabeçalho HTTP Location e encerra a execução
        private function redirecionar(string $destino) : never {
            header("Location: {$destino}");
            exit;
        }
    }