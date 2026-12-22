<?php

declare(strict_types=1);

namespace BankTech\Services;

use BankTech\Repositories\CartaoRepository;
use InvalidArgumentException;
use RuntimeException;

class CartaoService
{
    private const TIPOS_PERMITIDOS = ['debito', 'credito', 'ambos'];

    public function __construct(private CartaoRepository $cartaoRepository) {}

    // Valida os dados do cartão e realiza o cadastro vinculado à conta e ao usuário
    public function cadastrarCartao(
        int $contaId,
        string $tipo,
        string $nomeCartao,
        string $ultimosDigitos,
        string $limiteBruto = '',
        ?int $diaFechamento = null,
        ?int $diaVencimento = null
    ): int {
        $usuarioId = AutenticacaoService::getUsuarioIdLogado();

        // Verifica se uma conta válida foi selecionada
        if ($contaId <= 0) {
            throw new InvalidArgumentException('Selecione uma conta válida para vincular o cartão.');
        }

        // Normaliza e valida o tipo do cartão (debito, credito ou ambos)
        $tipo = trim($tipo);
        if (!in_array($tipo, self::TIPOS_PERMITIDOS, true)) {
            throw new InvalidArgumentException('Tipo de cartão inválido.');
        }

        // Garante que o nome no cartão não esteja vazio e respeite o VARCHAR(100) do banco
        $nomeCartao = trim($nomeCartao);
        if ($nomeCartao === '' || mb_strlen($nomeCartao) > 100) {
            throw new InvalidArgumentException('Informe um nome no cartão válido.');
        }

        // Remove qualquer caractere que não seja número e exige exatamente 4 dígitos
        $ultimosDigitos = preg_replace('/\D/', '', $ultimosDigitos) ?? '';
        if (strlen($ultimosDigitos) !== 4) {
            throw new InvalidArgumentException('Informe exatamente os 4 últimos dígitos do cartão.');
        }

        // Converte o limite opcional de formato brasileiro (1.500,00) para formato SQL (1500.00)
        $limiteTotal = $this->normalizarLimiteOpcional($limiteBruto);

        // Valida os dias de fechamento e vencimento (1 a 31), quando informados
        $diaFechamentoValidado = $this->validarDiaOpcional($diaFechamento, 'fechamento');
        $diaVencimentoValidado = $this->validarDiaOpcional($diaVencimento, 'vencimento');

        // Envia os dados já validados e tratados para o Repository salvar no banco
        return $this->cartaoRepository->criar(
            $usuarioId,
            $contaId,
            $tipo,
            $nomeCartao,
            $ultimosDigitos,
            $limiteTotal,
            $diaFechamentoValidado,
            $diaVencimentoValidado
        );
    }

    // Atualiza o limite total de um cartão pertencente ao usuário logado
    public function atualizarLimiteCartao(int $cartaoId, string $limiteBruto): void
    {
        $usuarioId = AutenticacaoService::getUsuarioIdLogado();

        if ($cartaoId <= 0) {
            throw new InvalidArgumentException('Cartão inválido.');
        }

        $cartao = $this->cartaoRepository->buscarPorIdEUsuario($cartaoId, $usuarioId);
        if ($cartao === null) {
            throw new RuntimeException('Cartão não encontrado.');
        }

        $limiteTotal = $this->normalizarLimiteOpcional($limiteBruto);
        $this->cartaoRepository->atualizarLimite($cartaoId, $usuarioId, $limiteTotal);
    }

    // Atualiza limite, dia de fechamento e dia de vencimento de um cartão do usuário logado
    public function atualizarConfiguracaoCartao(
        int $cartaoId,
        string $limiteBruto,
        ?int $diaFechamento = null,
        ?int $diaVencimento = null
    ): void {
        $usuarioId = AutenticacaoService::getUsuarioIdLogado();

        if ($cartaoId <= 0) {
            throw new InvalidArgumentException('Cartão inválido.');
        }

        $cartao = $this->cartaoRepository->buscarPorIdEUsuario($cartaoId, $usuarioId);
        if ($cartao === null) {
            throw new RuntimeException('Cartão não encontrado.');
        }

        $limiteTotal           = $this->normalizarLimiteOpcional($limiteBruto);
        $diaFechamentoValidado = $this->validarDiaOpcional($diaFechamento, 'fechamento');
        $diaVencimentoValidado = $this->validarDiaOpcional($diaVencimento, 'vencimento');

        $this->cartaoRepository->atualizarConfiguracao(
            $cartaoId,
            $usuarioId,
            $limiteTotal,
            $diaFechamentoValidado,
            $diaVencimentoValidado
        );
    }

    // Retorna todos os cartões ativos pertencentes ao usuário logado.
    public function listarMeusCartoes(): array
    {
        $usuarioId = AutenticacaoService::getUsuarioIdLogado();
        return $this->cartaoRepository->listarAtivosPorUsuario($usuarioId);
    }

    // Arquiva um cartão pertencente ao usuário logado
    public function arquivarCartao(int $cartaoId): void
    {
        $usuarioId = AutenticacaoService::getUsuarioIdLogado();

        if ($cartaoId <= 0) {
            throw new InvalidArgumentException('Cartão inválido.');
        }

        $arquivado = $this->cartaoRepository->arquivar($cartaoId, $usuarioId);
        if (!$arquivado) {
            throw new RuntimeException('Cartão não encontrado ou já arquivado.');
        }
    }

    // Trata o campo de limite total
    private function normalizarLimiteOpcional(string $valorBruto): ?string
    {
        $valorLimpo = trim($valorBruto);
        if ($valorLimpo === '') {
            return null;
        }

        $valorLimpo = str_replace('.', '', $valorLimpo);
        $valorLimpo = str_replace(',', '.', $valorLimpo);

        if (!is_numeric($valorLimpo)) {
            throw new InvalidArgumentException('O limite total informado não é válido.');
        }

        $numero = (float) $valorLimpo;
        if ($numero < 0) {
            throw new InvalidArgumentException('O limite total não pode ser negativo.');
        }

        return number_format($numero, 2, '.', '');
    }

    // Valida um dia do mês opcional (entre 1 e 31)
    private function validarDiaOpcional(?int $dia, string $rotulo): ?int
    {
        if ($dia === null) {
            return null;
        }

        if ($dia < 1 || $dia > 31) {
            throw new InvalidArgumentException("O dia de {$rotulo} deve estar entre 1 e 31.");
        }

        return $dia;
    }
}