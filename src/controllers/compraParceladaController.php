<?php
    declare(strict_types=1);
    namespace BankTech\Controllers;

    use BankTech\Security\Seguranca;
    use BankTech\Services\CompraParceladaService;
    use InvalidArgumentException;
    use RuntimeException;
    use Throwable;

    final class CompraParceladaController
    {
        public function __construct(private CompraParceladaService $compraParceladaService) {}

        //Processa o formulário de nova compra parcelada no cartão de crédito
        public function criar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard#cartoes');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $cartaoId = filter_input(INPUT_POST, 'cartoes_credito_id', FILTER_VALIDATE_INT);
                $categoriaId = filter_input(INPUT_POST, 'categorias_id', FILTER_VALIDATE_INT);
                $qtdParcelas = filter_input(INPUT_POST, 'qtd_parcelas', FILTER_VALIDATE_INT);
                $descricao = is_string($_POST['descricao'] ?? null) ? $_POST['descricao'] : '';
                $valorTotal = is_string($_POST['valor_total'] ?? null) ? $_POST['valor_total'] : '';
                $dataCompra = is_string($_POST['data_compra'] ?? null) ? $_POST['data_compra'] : '';

                if ($cartaoId === false || $cartaoId === null) {
                    throw new InvalidArgumentException('Selecione um cartão de crédito válido.');
                }

                if ($qtdParcelas === false || $qtdParcelas === null) {
                    throw new InvalidArgumentException('Informe uma quantidade de parcelas válida');
                }

                $categoriaFinal = ($categoriaId !== false && $categoriaId !== null) ? $categoriaId : null;

                $this->compraParceladaService->registrarCompra($cartaoId, $categoriaFinal, $descricao, $valorTotal, $qtdParcelas, $dataCompra);

                $_SESSION['flash_sucesso'] = 'Compra parcelada registrada e parcelas geradas com sucesso!';
                $this->redirecionar('/?rota=dashboard#parcelas');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard#parcelas');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao registrar compra parcelada.', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao registrar a compra parcelada.';
                $this->redirecionar('/?dashboard#parcelas');
            }
        }

        //Marca uma parcela como paga
        public function pagarParcela() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard#parcelas');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $parcelaId = filter_input(INPUT_POST, 'parcela_id' , FILTER_VALIDATE_INT);

                if ($parcelaId === false || $parcelaId === null) {
                    throw new InvalidArgumenException('Parcela selecionada inválida.');
                }

                $this->compraParceladaService->pagarParcela($parcelaId);

                $_SESSION['flash_sucesso'] = 'Parcela paga! Limite foi atualizado.';
                $this->redirecionar('/?rota=dashboard#parcelas');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rpta=dashboard#parcelas');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao pagar parcela.', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao dar baixa na parcela.';
                $this->redirecionar('/?rota=dashboard#parcelas');

            }
        }

        //Exclui uma compra parcelada e todas as suas parcelas
        public function excluir() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard#parcelas');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $compraId = filter_input(INPUT_POST, 'compra_id', FILTER_VALIDATE_INT);

                if ($compraId === false | $compraId === null) {
                    throw new InvalidArgumentException('Compra selecionada inválida.');
                }

                $this->compraParceladaService->excluirCompra($compraId);

                $_SESSION['flash_sucesso'] = 'Compra parcelada excluída com sucesso!';
                $this->redirecionar('/?rota=dashboard#parcelas');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard#parcelas');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao excluir compra parcelada.', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao excluir a compra parcelada.';
                $this->redirecionar('/?rota=dashboard#parcelas');
            }
        }

        private function registrarLogErro(string $contexto, Throwable $e) : void {
            $logDir = dirname(__DIR__, 2) . '/logs';
            if (is_dir($logDir)) {
                error_log(sprintf("[%s] %s: %s em %s:%d\n", date('Y-m-d H:i:s'), $contexto, $e->getMessage(), $e->getFile(), $e->getLine()), 3, $logDir . '/app.log');
            }
        }

        private function redirecionar(string $destino) : never {
            header("Location: {$destino}");
            exit;
        }
    }