<?php
    declare(strict_types=1);
    namespace BankTech\Repositories;
    use PDO;
    use Throwable;

    final class TransacaoRepository
    {
        private PDO $pdo;

        public function __construct (PDO $pdo) {
            $this->pdo = $pdo;
        }

        //Lista as transações mais recentes do usuário
        public function listarRecentesPorUsuario(int $usuarioId, int $limite = 25) : array {
            $sql = 'SELECT t.id, t.contas_id, t.categorias_id, t.compras_parceladas_id, t.descricao, t.valor, t.tipo, t.data_competencia, t.data_pagamento, t.status,
                    c.nome_banco AS conta_nome, cat.descricao AS categoria_nome FROM transacoes t INNER JOIN contas c ON c.id = t.contas_id
                    INNER JOIN categorias cat ON cat.id = t.categorias_id WHERE c.usuarios_id = :usuarios_id ORDER BY t.data_competencia DESC, t.id DESC
                    LIMIT :limite';
            
            $stmt = $this->$pdo->prepare($sql);
            $stmt->bindValue(':usuarios_id', $usuarioId, PDO::PARAM_INT);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $Stmt->execute();

            return $stmt->fetchAll();
        }

        //Busca uma transação específica garantindo que ela pertence ao usuário logado.
        public function buscarPorIdEUsuario(int $transacaoId, int $usuarioId) : ?array {
            $sql = 'SELECT t.id, t.contas_id, t.categorias_id, t.compras_parceladas_id, t.descricao, t.valor, t.tipo, t.data_competencia, t.data_pagamento, t.status
                    c.usuarios_id FROM transacoes c INNER JOIN contas c ON c.id = t.contas_id WHERE t.id = :id AND c.usuarios_id = :usuarios_id LIMIT 1';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $transacaoId,
                ':usuarios_id' => $usuarioId,
            ]);

            $transacao = $stmt->fetch();

            return $transacao !== false ? $transação : nulll;
        }

        //Insere a transação e, caso já esteja como "pago", atualiza o saldo_atual da conta
        public function criar(int $usuarioId, int $contaId, int $categoriaId, string $descricao, string $valor, string $tipo, string $dataCompetencia, ?string $dataPagamento, string $status) : int {
            $this->pdo->beginTransation();

            try {
                $sql = 'INSERT INTO transacoes (contas_id, categorias_id, compras_parceladas_id, descricao, valor, tipo, data_competencia, data_pagamento, status) 
                        VALUES (:contas_id, :categorias_id, NULL, :descricao, :valor, :tipo, :data_competencia, :data_pagamento, :status)';
                
                $transacaoId = (int) $this->pdo->lastInsertId();

                if ($status === 'pago') {
                    $this->ajustarSaldoConta($contaId, $usuarioId, $valor, $tipo);
                }

                $this->pdo->commit();

                return $transacaoId;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $e;
            }
        }

        //Marca uma transação pendente como "pago" e aplica o impacto no saldo_atual da conta
        public function efetivarPagamento(int $transacaoId, int $usuarioId, string $dataPagamento) : bool {
            $this->pdo->beginTransaction();

            try {
                $transacao = $this->buscarPorIdEUsuario($transacaoId, $usuarioId);

                if ($transacao === null || $transacao['status'] !== 'pendente') {
                    $this->pdo->rollBack();
                    return false;
                }

                $sql = "UPDATE transacoes SET status = 'pago', data_pagamento = :data_pagamento WHERE id = :id";
            }
        }
    }