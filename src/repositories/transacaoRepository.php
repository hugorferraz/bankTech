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
                    LEFT JOIN categorias cat ON cat.id = t.categorias_id WHERE c.usuarios_id = :usuarios_id ORDER BY t.data_competencia DESC, t.id DESC
                    LIMIT :limite';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':usuarios_id', $usuarioId, PDO::PARAM_INT);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();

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

        public function transferir(
            int $usuarioId,
            int $contaOrigemId,
            int $contaDestinoId,
            string $descricao,
            string $valor,
            string $dataCompetencia
        ): int {
            $this->pdo->beginTransaction();

            try {
                // Insere a SAÍDA na conta origem
                $sql = 'INSERT INTO transacoes (contas_id, categorias_id, compras_parceladas_id, transacao_par_id, descricao, valor, tipo, data_competencia, data_pagamento, status)
                        VALUES (:contas_id, NULL, NULL, :transacao_par_id, :descricao, :valor, :tipo, :data_competencia, :data_pagamento, :status)';

                $stmtSaida = $this->pdo->prepare($sql);
                $stmtSaida->execute([
                    ':contas_id'        => $contaOrigemId,
                    ':transacao_par_id' => null,
                    ':descricao'        => $descricao,
                    ':valor'            => $valor,
                    ':tipo'             => 'transferencia_saida',
                    ':data_competencia' => $dataCompetencia,
                    ':data_pagamento'   => $dataCompetencia,
                    ':status'           => 'pago',
                ]);
                $saidaId = (int) $this->pdo->lastInsertId();

                // Insere a ENTRADA na conta de destino já apontando para a saída
                $stmtEntrada = $this->pdo->prepare($sql);
                $stmtEntrada->execute([
                    ':contas_id'        => $contaDestinoId,
                    ':transacao_par_id' => $saidaId,
                    ':descricao'        => $descricao,
                    ':valor'            => $valor,
                    ':tipo'             => 'transferencia_entrada',
                    ':data_competencia' => $dataCompetencia,
                    ':data_pagamento'   => $dataCompetencia,
                    ':status'           => 'pago',
                ]);
                $entradaId = (int) $this->pdo->lastInsertId();

                // Atualiza a saída para apontar de volta para a entrada
                $stmtLink = $this->pdo->prepare('UPDATE transacoes SET transacao_par_id = :par_id WHERE id = :id');
                $stmtLink->execute([
                    ':par_id' => $entradaId,
                    ':id'     => $saidaId,
                ]);

                // Ajusta o saldo das duas contas
                $this->ajustarSaldoConta($contaOrigemId, $usuarioId, $valor, 'despesa');
                $this->ajustarSaldoConta($contaDestinoId, $usuarioId, $valor, 'receita');

                $this->pdo->commit();

                return $saidaId;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $e;
            }
        }

        //Insere a transação e, caso já esteja como "pago", atualiza o saldo_atual da conta
        public function criar(int $usuarioId, int $contaId, int $categoriaId, string $descricao, string $valor, string $tipo, string $dataCompetencia, ?string $dataPagamento, string $status) : int {
            $this->pdo->beginTransaction();

            try {
                $sql = 'INSERT INTO transacoes (contas_id, categorias_id, compras_parceladas_id, descricao, valor, tipo, data_competencia, data_pagamento, status) 
                        VALUES (:contas_id, :categorias_id, NULL, :descricao, :valor, :tipo, :data_competencia, :data_pagamento, :status)';
                
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([
                    ':contas_id' => $contaId,
                    ':categorias_id' => $categoriaId,
                    ':descricao' => $descricao,
                    ':valor' => $valor,
                    ':tipo' => $tipo,
                    'data_competencia' => $dataCompetencia,
                    'data_pagamento' => $dataPagamento,
                    ':status' => $status,
                ]);
                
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

                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([
                    ':data_pagamento' => $dataPagamento,
                    ':id' => $transacaoId,
                ]);

                $this->ajustarSaldoConta((int) $transacao['contas_id'], $usuarioId, (string) $transacao['valor'], (string) $transacao['tipo']);

                $this->pdo->commit();

                return true;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $e;
            }
        }

        //Exclui a transação e, se ela já estava paga, estorna o valor no saldo_atual da conta.
        public function excluirComEstorno(int $transacaoId, int $usuarioId) : bool {
            $this->pdo->beginTransaction();

            try {
                $transacao = $this->buscarPorIdEUsuario($transacaoId, $usuarioId);

                if ($transacao === null) {
                    $this->pdo->rollback();
                    return false;
                }

                if ($transacao['status'] === 'pago') {
                    $tipoEstorno = $transacao['tipo'] === 'receita' ? 'despesa' : 'receita';
                    $this->ajustarSaldoConta((int) $transacao['contas_id'], $usuarioId, (string) $transacao['valor'], $tipoEstorno);
                }

                $stmt = $this->pdo->prepare('DELETE FROM transacoes WHERE id = :id');
                $stmt->execute([':id' => $transacaoId]);
                
                $this->pdo->commit();

                return $stmt->rowCount() > 0;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $e;
            }
        }

        //Soma ou subtrai o valor no saldo_atual dentro da transação
        private function ajustarSaldoConta(int $contaId, int $usuarioId, string $valor, string $tipo) : void {
            $operador = $tipo === 'receita' ? '+' : '-';

            $sql = "UPDATE contas SET saldo_atual = saldo_atual {$operador} :valor WHERE id = :id AND usuarios_id = :usuarios_id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':valor' => $valor,
                ':id' => $contaId,
                ':usuarios_id' => $usuarioId, 
            ]);

            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Não foi possível atualizar o saldo da conta');
            }
        }
    }