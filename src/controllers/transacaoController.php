<?php
    declare(strict_types=1);
    namespace BankTech\Controllers;
    use BankTech\Security\Seguranca;
    use BankTech\Services\TransacaoService;
    use InvalidArgumentException;
    use RuntimeException;
    use Throwable;

    final class TransacaoController
    {
        private TransacaoService $transacaoService;

        public function __construct(TransacaoService $transacaoService) {
            $this->transacaoService = $transacaoService;
        }

        //Recebe os dados do formulário, valida CSRF e registra uma nova receita ou desoesa
        public function criar(): void
        {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $contaId         = filter_input(INPUT_POST, 'contas_id', FILTER_VALIDATE_INT);
                $descricao       = is_string($_POST['descricao'] ?? null) ? $_POST['descricao'] : '';
                $valor           = is_string($_POST['valor'] ?? null) ? $_POST['valor'] : '';
                $tipo            = is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : '';
                $dataCompetencia = is_string($_POST['data_competencia'] ?? null) ? $_POST['data_competencia'] : '';

                // Fluxo de transferência entre contas
                if ($tipo === 'transferencia') {
                    $contaDestinoId = filter_input(INPUT_POST, 'conta_destino_id', FILTER_VALIDATE_INT);

                    if ($contaId === false || $contaId === null || $contaDestinoId === false || $contaDestinoId === null) {
                        throw new InvalidArgumentException('Selecione a conta de origem e a conta de destino válidas.');
                    }

                    $this->transacaoService->transferirEntreContas(
                        $contaId,
                        $contaDestinoId,
                        $valor,
                        $dataCompetencia,
                        $descricao
                    );

                    $_SESSION['flash_sucesso'] = 'Transferência realizada com sucesso!';
                    $this->redirecionar('/?rota=dashboard');
                }

                // Fluxo normal (receita ou despesa)
                $categoriaId = filter_input(INPUT_POST, 'categorias_id', FILTER_VALIDATE_INT);
                $status      = is_string($_POST['status'] ?? null) ? $_POST['status'] : 'pago';

                if ($contaId === false || $contaId === null || $categoriaId === false || $categoriaId === null) {
                    throw new InvalidArgumentException('Selecione uma conta e uma categoria válida.');
                }

                $this->transacaoService->registrarTransacao(
                    $contaId,
                    $categoriaId,
                    $descricao,
                    $valor,
                    $tipo,
                    $dataCompetencia,
                    $status
                );

                $_SESSION['flash_sucesso'] = 'Lançamento registrado com sucesso!';
                $this->redirecionar('/?rota=dashboard');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao registrar transação', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao registrar o lançamento.';
                $this->redirecionar('/?rota=dashboard');
            }
        }

        //Marca um lançamento pendente como pago e atualiza o saldo da conta
        public function efetivar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $transacaoId = filter_input(INPUT_POST, 'transacao_id', FILTER_VALIDATE_INT);
                if ($transacaoId === false || $transacaoId === null) {
                    throw new InvalidArgumentException('Lançamento selecionado inválido!');
                }

                $this->transacaoService->efetivarPagamento($transacaoId);

                $_SESSION['flash_sucesso'] = 'Pagamento efetivado e saldo atualizado!';
                $this->redirecionar('/?rota=dashboard');

            } catch (InvalidArgumentException | RuntimeException $e) {
                    $_SESSION['flash_erro'] = $e->getMessage();
                    $this->redirecionar('/?rota=dashboard');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao efetivar pagamento', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao efetivar o pagamento.';
                $this->redirecionar('/?rota=dashboard');
            }
        }

        //Exclui um lançamento e estorna o valor no saldo da conta caso ele já estivesse pago.
        public function excluir() : void 
        {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['token_csrf'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $transacaoId = filter_input(INPUT_POST, 'transacao_id', FILTER_VALIDATE_INT);
                if ($transacaoId === false || $transacaoId === null) {
                    throw new InvalidArgumentException('Lançamento selecionado inválido.');
                }

                $this->transacaoService->excluirTransacao($transacaoId);

                $_SESSION['flash_sucesso'] = 'Lançamento excluído com sucesso!';
                $this->redirecionar('/?rota=dashboard');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao excluir transação.', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao excluir o lançamento.';
                $this->redirecionar('/?rota=dashboard');
            }
        }

        //Registra exceções inesperadas no arquivo logs/app.log sem expor detalhes técnicos
        private function registrarLogErro(string $contexto, Throwable $e) : void {
            $logDir = dirname(__DIR__, 2) . '/logs';
            if (is_dir($logDir)) {
                error_log (sprintf("[%s] %s: %s em %s:%d\n", date('Y-m-d H:i:s'), $contexto, $e->getMessage(), $e->getFile(), $e->getLine()),
                3, $logDir . '/app.log');
            }
        }

        //Envia o cabeçalho HTTP Location e encerra a execução
        private function redirecionar(string $destino) : never {
            header("Location: {$destino}");
            exit;
        }
    }   