<?php
    declare(strict_types=1);
    namespace BankTech\Repositories;
    use PDO;

    final class CompraParceladaRepository
    {
        public function __construct(private PDO $pdo) {}

        public function criarCompraComParcelas(int $usuarioId, int $cartaoId, ?int $categoriaId, string $descricao, string $valorTotal, int $qtdParcelas, string $dataCompra,
        array $parcelas) : int {
            $this->pdo->beginTransaction();

            try {
                $sqlCompra = 'INSERT INTO compras_parceladas (usuarios_id, cartoes_credito_id, categorias_id, descricao, valor_total, qtd_parcelas, data_compra)
                              VALUES (:usuarios_id, :cartoes_credito_id, :categorias_id, :descricao, :valor_total, :qtd_parcelas, :data_compra)';
                
                $stmtCompra = $this->pdo->prepare($sqlCompra);
                $stmtCompra->execute([
                    ':usuarios_id' => $usuarioId,
                    ':cartoes_credito_id' => $cartaoId,
                    ':categorias_id' => $categoriaId,
                    ':descricao' => $descricao,
                    ':valor_total' => $valorTotal,
                    ':qtd_parcelas' => $qtdParcelas,
                    ':data_compra' => $dataCompra,
                ]);

                $compraId = (int) $this->pdo->lastInsertId();

                $sqlParcela = 'INSERT INTO parcelas (compras_parceladas_id, numero_parcela, valor, data_vencimento, status)
                               VALUES (:compras_parceladas_id, :numero_parcela, :valor, :data_vencimento, \'pendente\')';

                $stmtParcela = $this->pdo->prepare($sqlParcela);

                foreach ($parcelas as $parcela) {
                    $stmtParcela->execute([
                        ':compras_parceladas_id' => $compraId,
                        ':numero_parcela' => $parcela['numero_parcela'],
                        ':valor' => $parcela['valor'],
                        ':data_vencimento' => $parcela['data_vencimento'],
                    ]);
                }

                $this->pdo->commit();

                return $compraId;

            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $e;
            }
        }

        //Soma o valor de todas as parcelas pendentes de um cartão
        public function somarParcelasPendentesPorCartao(int $cartaoId, int $usuarioId) : float {
            $sql = 'SELECT COALESCE (SUM(p.valor), 0) AS total FROM parcelas p INNER JOIN compras_parceladas cp ON cp.id = p.compras_parceladas_id
                    WHERE cp.cartoes_credito_id = :cartao_id AND cp.usuarios_id = :usuarios_id AND p.status = \'pendente\'';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':cartao_id' => $cartaoId,
                ':usuarios_id' => $usuarioId,
            ]);

            return (float) $stmt->fetchColumn();
        }

        //Lista todas as compras parceladas do usuário com resumo das parcelas
        public function listarPorUsuario(int $usuarioId) : array {
            $sql = 'SELECT cp.id, cp.cartoes_credito_id, c.nome_cartao, c.ultimos_digitos, cp.categorias_id, cat.descricao AS categoria_nome, cp.descricao,
                    cp.valor_total, cp.qtd_parcelas, cp.data_compra, COUNT(p.id)AS total_parcelas, SUM(CASE WHEN p.status = \'paga\' THEN 1 ELSE 0 END)
                    AS parcelas_pagas, SUM(CASE WHEN p.status = \'pendente\' THEN p.valor ELSE 0 END) AS saldo_restante FROM compras_parceladas cp 
                    LEFT JOIN cartoes c ON c.id = cp.cartoes_credito_id LEFT JOIN categorias cat ON cat.id = cp.categorias_id LEFT JOIN parcelas p
                    ON p.compras_parceladas_id = cp.id WHERE cp.usuarios_id = :usuarios_id GROUP BY cp.id, c.nome_cartao, c.ultimos_digitos, cat.descricao
                    ORDER BY cp.data_compra DESC, cp.id DESC';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':usuarios_id' => $usuarioId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        //Lista as parcelas de um usuário, podendo filtrar apenas as pendentes
        public function listarParcelasPorUsuario(int $usuarioId, ?string $status = null) : array {
            $sql = 'SELECT p.id, p.compras_parceladas_id, cp.descricao AS compra_descricao, cp.qtd_parcelas, cp.cartoes_credito_id,
                    c.nome_cartao, c.ultimos_digitos, p.numero_parcela, p.valor, p.data_vencimento, p.status, p.pago_em FROM parcelas p
                    INNER JOIN compras_parceladas cp ON cp.id = p.compras_parceladas_id LEFT JOIN cartoes c ON c.id = cp.cartoes_credito_id
                    WHERE cp.usuarios_id = :usuarios_id';
            
            $params = [':usuarios_id' => $usuarioId];

            if ($status !== null) {
                $sql .= ' AND p.status = :status';
                $params[':status'] = $status;
            }

            $sql .= ' ORDER BY p.data_vencimento ASC, cp.id ASC, p.numero_parcela ASC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        //Marca uma parcela como paga
        public function marcarParcelaComoPaga(int $parcelaId, int $usuarioId) : bool {
            $sql = 'UPDATE parcelas p INNER JOIN compras_parceladas cp ON cp.id = p.compras_parceladas_id SET p.status = \'paga\', p.pago_em = NOW()
                    WHERE p.id = :parcela_id AND cp.usuarios_id = :usuarios_id AND p.status = \'pendente\'';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':parcela_id' => $parcelaId,
                ':usuarios_id' => $usuarioId,
            ]);

            return $stmt->rowCount() > 0;
        }

        //Exclui uma compra parcelada
        public function excluirCompra(int $compraId, int $usuarioId) : bool {
            $sql = 'DELETE FROM compras_parceladas WHERE id = :id AND usuarios_id = :usuarios_id';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $compraId,
                ':usuarios_id' => $usuarioId,
            ]);

            return $stmt->rowCount() > 0;
        }
    }