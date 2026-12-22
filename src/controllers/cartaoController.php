<?php

declare(strict_types=1);

namespace BankTech\Controllers;

use BankTech\Security\Seguranca;
use BankTech\Services\CartaoService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class CartaoController
{
    public function __construct(private CartaoService $cartaoService) {}

    // Recebe os dados do formulário, valida CSRF e cadastra um novo cartão
    public function criar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('/?rota=dashboard#cartoes');
        }

        try {
            $tokenCsrf = $_POST['csrf_token'] ?? null;
            Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

            $contaId        = filter_input(INPUT_POST, 'contas_id', FILTER_VALIDATE_INT);
            $tipo           = is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : '';
            $nomeCartao     = is_string($_POST['nome_cartao'] ?? null) ? $_POST['nome_cartao'] : '';
            $ultimosDigitos = is_string($_POST['ultimos_digitos'] ?? null) ? $_POST['ultimos_digitos'] : '';
            $limiteTotal    = is_string($_POST['limite_total'] ?? null) ? $_POST['limite_total'] : '';
            $diaFechamento  = $this->lerDiaOpcional('dia_fechamento');
            $diaVencimento  = $this->lerDiaOpcional('dia_vencimento');

            if ($contaId === false || $contaId === null) {
                throw new InvalidArgumentException('Selecione uma conta válida.');
            }

            $this->cartaoService->cadastrarCartao(
                $contaId,
                $tipo,
                $nomeCartao,
                $ultimosDigitos,
                $limiteTotal,
                $diaFechamento,
                $diaVencimento
            );

            $_SESSION['flash_sucesso'] = 'Cartão cadastrado com sucesso!';
            $this->redirecionar('/?rota=dashboard#cartoes');

        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['flash_erro'] = $e->getMessage();
            $this->redirecionar('/?rota=dashboard#cartoes');

        } catch (Throwable $e) {
            $this->registrarLogErro('Erro ao cadastrar cartão.', $e);
            $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao cadastrar o cartão.';
            $this->redirecionar('/?rota=dashboard#cartoes');
        }
    }

    // Recebe o novo limite via POST, valida CSRF e atualiza o cartão
    public function atualizarLimite(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('/?rota=dashboard#cartoes');
        }

        try {
            $tokenCsrf = $_POST['csrf_token'] ?? null;
            Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

            $cartaoId    = filter_input(INPUT_POST, 'cartao_id', FILTER_VALIDATE_INT);
            $limiteTotal = is_string($_POST['limite_total'] ?? null) ? $_POST['limite_total'] : '';

            if ($cartaoId === false || $cartaoId === null) {
                throw new InvalidArgumentException('Cartão inválido.');
            }

            $this->cartaoService->atualizarLimiteCartao($cartaoId, $limiteTotal);

            $_SESSION['flash_sucesso'] = 'Limite do cartão atualizado com sucesso!';
            $this->redirecionar('/?rota=dashboard#cartoes');

        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['flash_erro'] = $e->getMessage();
            $this->redirecionar('/?rota=dashboard#cartoes');

        } catch (Throwable $e) {
            $this->registrarLogErro('Erro ao atualizar limite do cartão.', $e);
            $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao atualizar o limite do cartão.';
            $this->redirecionar('/?rota=dashboard#cartoes');
        }
    }

    // Recebe limite, dia de fechamento e dia de vencimento via POST e atualiza o cartão
    public function atualizarConfiguracao(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('/?rota=dashboard#cartoes');
        }

        try {
            $tokenCsrf = $_POST['csrf_token'] ?? null;
            Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

            $cartaoId      = filter_input(INPUT_POST, 'cartao_id', FILTER_VALIDATE_INT);
            $limiteTotal   = is_string($_POST['limite_total'] ?? null) ? $_POST['limite_total'] : '';
            $diaFechamento = $this->lerDiaOpcional('dia_fechamento');
            $diaVencimento = $this->lerDiaOpcional('dia_vencimento');

            if ($cartaoId === false || $cartaoId === null) {
                throw new InvalidArgumentException('Cartão inválido.');
            }

            $this->cartaoService->atualizarConfiguracaoCartao(
                $cartaoId,
                $limiteTotal,
                $diaFechamento,
                $diaVencimento
            );

            $_SESSION['flash_sucesso'] = 'Configurações do cartão atualizadas com sucesso!';
            $this->redirecionar('/?rota=dashboard#cartoes');

        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['flash_erro'] = $e->getMessage();
            $this->redirecionar('/?rota=dashboard#cartoes');

        } catch (Throwable $e) {
            $this->registrarLogErro('Erro ao atualizar configurações do cartão.', $e);
            $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao atualizar o cartão.';
            $this->redirecionar('/?rota=dashboard#cartoes');
        }
    }

    // Arquiva um cartão
    public function arquivar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('/?rota=dashboard#cartoes');
        }

        try {
            $tokenCsrf = $_POST['csrf_token'] ?? null;
            Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

            $cartaoId = filter_input(INPUT_POST, 'cartao_id', FILTER_VALIDATE_INT);

            if ($cartaoId === false || $cartaoId === null) {
                throw new InvalidArgumentException('Cartão inválido.');
            }

            $this->cartaoService->arquivarCartao($cartaoId);

            $_SESSION['flash_sucesso'] = 'Cartão arquivado com sucesso!';
            $this->redirecionar('/?rota=dashboard#cartoes');

        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['flash_erro'] = $e->getMessage();
            $this->redirecionar('/?rota=dashboard#cartoes');

        } catch (Throwable $e) {
            $this->registrarLogErro('Erro ao arquivar o cartão.', $e);
            $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao arquivar o cartão.';
            $this->redirecionar('/?rota=dashboard#cartoes');
        }
    }

    // Lê um dia do mês opcional (1–31) enviado via POST
    private function lerDiaOpcional(string $campo): ?int
    {
        $valor = $_POST[$campo] ?? null;
        if (!is_string($valor) && !is_int($valor)) {
            return null;
        }

        $limpo = trim((string) $valor);
        if ($limpo === '') {
            return null;
        }

        $numero = filter_var($limpo, FILTER_VALIDATE_INT);
        if ($numero === false) {
            throw new InvalidArgumentException('Informe um número inteiro válido para o dia.');
        }

        return $numero;
    }

    // Registra erros inesperados no log
    private function registrarLogErro(string $contexto, Throwable $e): void
    {
        $mensagem = sprintf(
            "[%s] %s: %s em %s:%d\n",
            date('Y-m-d H:i:s'),
            $contexto,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        error_log($mensagem);
    }

    // Envia o cabeçalho HTTP Location e encerra a execução
    private function redirecionar(string $destino): never
    {
        header("Location: {$destino}");
        exit;
    }
}