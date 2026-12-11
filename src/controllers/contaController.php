<?php
    declare(strict_types=1);
    namespace BankTech\Controllers;
    use BankTech\Security\Seguranca;
    use BankTech\Services\ContaService;
    use InvalidArgumentException;
    use RuntimeException;
    use Throwable;

    final class ContaController 
    {
        private ContaService $contaService;

        public function __construct(ContaService $contaService) {
            $this->contaService = $contaService;
        }

        //Processa o formulário de criação de nova conta bancária.
        public function criar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $nomeBanco = is_string($_POST['nome_banco'] ?? null) ? $_POST['nome_banco'] : '';
                $tipo = is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : '';
                $tipoChave = is_string($_POST['tipo_chave'] ?? null) ? $_POST['tipo_chave'] : null;
                $chaveBanco = is_string($_POST['chave_banco'] ?? null) ? $_POST['chave_banco'] : null;
                $saldoInicial = is_string($_POST['saldo_inicial'] ?? null) ? $_POST['saldo_inicial'] : '';

                $this->contaService->criarConta($nomeBanco, $tipo, $tipoChave, $chaveBanco, $saldoInicial);

                $_SESSION['flash_sucesso'] = 'Conta cadastrada com sucesso!';
                $this->redirecionar('/?rota=dashboard');
                
            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao criar conta', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao cadastrar a conta.';
                $this->redirecionar('/?rota=dashboard');
            }
        }

        //Processa o formulário de edição cadastral de uma conta existente
        public function editar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $contaId = filter_input(INPUT_POST, 'conta_id', FILTER_VALIDATE_INT);
                $nomeBanco = is_string($_POST['nome_banco'] ?? null) ? $_POST['nome_banco'] : '';
                $tipo = is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : '';
                $tipoChave = is_string($_POST['tipo_chave'] ?? null) ? $_POST['tipo_chave'] : null;
                $chaveBanco = is_string($_POST['chave_banco'] ?? null) ? $_POST['chave_banco'] :null;

                if ($contaId === false || $contaId === null) {
                    throw new InvalidArgumentException('Conta selecionada inválida');
                }

                $this->contaService->atualizarConta($contaId, $nomeBanco, $tipo, $tipoChave, $chaveBanco);

                $_SESSION['flash_sucesso'] = 'Dados da conta atualizados com sucesso!';
                $this->redirecionar('/?rota=dashboard');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao editar conta.', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao atualizar a conta.';
                $this->redirecionar('/?rota=dashboard');
            }
        }

        //Processa o arquivamento (inativação) de uma conta bancária.
        public function arquivar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $contaId = filter_input(INPUT_POST, 'conta_id', FILTER_VALIDATE_INT);

                if ($contaId === false || $contaId === null) {
                    throw new InvalidArgumentException('Conta selecionada inválida.');
                }

                $this->contaService->arquivarConta($contaId);

                $_SESSION['flash_sucesso'] = 'Conta arquivada com sucesso!';
                $this->redirecionar('/?rota=dashboard');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao arquivar conta.', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao arquivar a conta.';
                $this->redirecionar('/?rota=dashboard');
            }
        }

        private function registrarLogErro(string $contexto, Throwable $e) : void {
            $logDir = dirName(__DIR__, 2) . '/logs';
            if (is_dir($logDir)) {
                error_log(
                    sprintf("[%s] %s: %s em %s:%d\n", date('Y-m-d H:i:s'), $contexto, $e->getMessage(), $e->getFile(), $e->getLine()), 3, $logDir . '/app.log'
                );
            }
        }

        private function redirecionar(string $destino) : never {
            header("Location: {$destino}");
            exit;   
        }
    }