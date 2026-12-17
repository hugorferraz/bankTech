<?php
    declare(strict_types=1);
    namespace BankTech\Repositories;
    use PDO;

    final class ContaRepository
    {
        private PDO $pdo;

        public function __Construct(PDO $pdo) {
            $this ->pdo = $pdo;
        }

        //Lista todas as contas ativas do usuário
        public function listarAtivasPorUsuario(int $usuarioId) : array {
            $sql = 'SELECT id, usuarios_id, nome_banco, tipo, tipo_chave, chave_banco, saldo_inicial, saldo_atual, ativa
                    FROM contas WHERE usuarios_id = :usuarios_id AND ativa = 1
                    ORDER BY nome_banco ASC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':usuarios_id' => $usuarioId]);

            return $stmt->fetchAll();   
        }

        //Busca uma conta específica pertencente ao usuário
        public function buscarPorIdEUsuario(int $contaId, int $usuarioId) : ?array {
            $sql = 'SELECT id, usuarios_id, nome_banco, tipo, tipo_chave, chave_banco, saldo_inicial, saldo_atual, ativa
                    FROM contas WHERE id = :id AND usuarios_id = :usuarios_id LIMIT 1';
                
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $contaId,
                ':usuarios_id' => $usuarioId,
            ]);

            $conta = $stmt->fetch();

            return $conta !== false ? $conta : null;
        }

        //Busca uma conta ativa do usuário que já possui a chave Pix informada.
        public function buscarPorChavePixEUsuario(string $chaveBanco, int $usuarioId, ?int $ignorarContaId = null) : ?array {
            $sql = 'SELECT id, nome_banco FROM contas
                    WHERE usuarios_id = :usuarios_id AND chave_banco = :chave_banco AND ativa = 1';
            
            $params = [
                ':usuarios_id' => $usuarioId,
                ':chave_banco' => $chaveBanco,
            ];

            if ($ignorarContaId !== null) {
                $sql .= ' AND id != :ignorar_id';
                $params[':ignorar_id'] = $ignorarContaId;
            }

            $sql .= ' LIMIT 1';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            $conta = $stmt->fetch();

            return $conta !== false ? $conta : null;
        }

        //Cria uma nova conta bancária.
        public function criar(int $usuarioId, string $nomeBanco, string $tipo, ?string $tipoChave, ?string $chaveBanco, string $saldoInicial) : int {
            $sql = 'INSERT INTO contas (usuarios_id, nome_banco, tipo, tipo_chave, chave_banco, saldo_inicial, saldo_atual, ativa)
                    VALUES (:usuarios_id, :nome_banco, :tipo, :tipo_chave, :chave_banco, :saldo_inicial, :saldo_atual, 1)';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':usuarios_id' => $usuarioId,
                ':nome_banco' => $nomeBanco,
                ':tipo' => $tipo,
                ':tipo_chave' => $tipoChave,
                ':chave_banco' => $chaveBanco,
                ':saldo_inicial' => $saldoInicial,
                ':saldo_atual' => $saldoInicial,
            ]);

            return (int) $this->pdo->lastInsertId();
        }

        //Atualiza dados cadastrais da conta pertencente
        public function atualizar(int $contaId, int $usuarioId, string $nomeBanco, string $tipo, ?string $tipoChave, ?string $chaveBanco) : bool {
            $sql = 'UPDATE contas SET nome_banco = :nome_banco, tipo = :tipo, tipo_chave = :tipo_chave, chave_banco = :chave_banco
                    WHERE id = :id AND usuarios_id = :usuarios_id';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':nome_banco' => $nomeBanco,
                ':tipo' => $tipo,
                ':tipo_chave' => $tipoChave,
                ':chave_banco' => $chaveBanco,
                ':id' => $contaId,
                ':usuarios_id' => $usuario_id,
            ]);

            return $stmt->rowCount() > 0;
        }

        //Arquiva (inativa) a conta sem apagar o histórico financeiro
        public function arquivar(int $contaId, int $usuarioId) : bool {
            $sql = 'UPDATE contas SET ativa = 0
                    WHERE id = :id AND usuarios_id = :usuarios_id';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $contaId,
                ':usuarios_id' => $usuarioId,
            ]);

            return $stmt->rowCount() > 0;
        }
    }