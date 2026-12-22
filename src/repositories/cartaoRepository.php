<?php

declare(strict_types=1);

namespace BankTech\Repositories;

use PDO;

class CartaoRepository
{
    public function __construct(private PDO $pdo) {}

    public function criar(
        int $usuarioId,
        int $contaId,
        string $tipo,
        string $nomeCartao,
        string $ultimosDigitos,
        ?string $limiteTotal,
        ?int $diaFechamento,
        ?int $diaVencimento
    ): int {
        $sql = 'INSERT INTO cartoes (
                    usuarios_id,
                    contas_id,
                    tipo,
                    nome_cartao,
                    ultimos_digitos,
                    limite_total,
                    dia_fechamento,
                    dia_vencimento,
                    ativa
                ) VALUES (
                    :usuarios_id,
                    :contas_id,
                    :tipo,
                    :nome_cartao,
                    :ultimos_digitos,
                    :limite_total,
                    :dia_fechamento,
                    :dia_vencimento,
                    1
                )';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':usuarios_id'     => $usuarioId,
            ':contas_id'       => $contaId,
            ':tipo'            => $tipo,
            ':nome_cartao'     => $nomeCartao,
            ':ultimos_digitos' => $ultimosDigitos,
            ':limite_total'    => $limiteTotal,
            ':dia_fechamento'  => $diaFechamento,
            ':dia_vencimento'  => $diaVencimento,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // Atualiza o limite total de um cartão pertencente ao usuário logado.
    public function atualizarLimite(int $cartaoId, int $usuarioId, ?string $limiteTotal): bool
    {
        $sql = 'UPDATE cartoes
                SET limite_total = :limite_total
                WHERE id = :id
                  AND usuarios_id = :usuarios_id
                  AND ativa = 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':limite_total' => $limiteTotal,
            ':id'           => $cartaoId,
            ':usuarios_id'  => $usuarioId,
        ]);

        return $stmt->rowCount() > 0;
    }

    // Atualiza limite, dia de fechamento e dia de vencimento do cartão.
    public function atualizarConfiguracao(
        int $cartaoId,
        int $usuarioId,
        ?string $limiteTotal,
        ?int $diaFechamento,
        ?int $diaVencimento
    ): bool {
        $sql = 'UPDATE cartoes
                SET limite_total = :limite_total,
                    dia_fechamento = :dia_fechamento,
                    dia_vencimento = :dia_vencimento
                WHERE id = :id
                  AND usuarios_id = :usuarios_id
                  AND ativa = 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':limite_total'   => $limiteTotal,
            ':dia_fechamento' => $diaFechamento,
            ':dia_vencimento' => $diaVencimento,
            ':id'             => $cartaoId,
            ':usuarios_id'    => $usuarioId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function listarAtivosPorUsuario(int $usuarioId): array
    {
        $sql = 'SELECT c.id,
                       c.contas_id,
                       co.nome_banco AS conta_nome,
                       c.tipo,
                       c.nome_cartao,
                       c.ultimos_digitos,
                       c.limite_total,
                       c.dia_fechamento,
                       c.dia_vencimento
                FROM cartoes c
                INNER JOIN contas co ON co.id = c.contas_id
                WHERE c.usuarios_id = :usuarios_id
                  AND c.ativa = 1
                ORDER BY co.nome_banco ASC, c.nome_cartao ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':usuarios_id' => $usuarioId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarPorIdEUsuario(int $cartaoId, int $usuarioId): ?array
    {
        $sql = 'SELECT id,
                       contas_id,
                       tipo,
                       nome_cartao,
                       ultimos_digitos,
                       limite_total,
                       dia_fechamento,
                       dia_vencimento,
                       ativa
                FROM cartoes
                WHERE id = :id
                  AND usuarios_id = :usuarios_id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id'          => $cartaoId,
            ':usuarios_id' => $usuarioId,
        ]);

        $cartao = $stmt->fetch(PDO::FETCH_ASSOC);
        return $cartao ?: null;
    }

    public function arquivar(int $cartaoId, int $usuarioId): bool
    {
        $sql = 'UPDATE cartoes
                SET ativa = 0
                WHERE id = :id
                  AND usuarios_id = :usuarios_id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id'          => $cartaoId,
            ':usuarios_id' => $usuarioId,
        ]);

        return $stmt->rowCount() > 0;
    }
}