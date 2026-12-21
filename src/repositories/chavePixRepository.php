<?php
    declare(strict_types=1);
    namespace BankTech\Repositories;
    use PDO;

    class chavePixRepository
    {
        public function __construct(private PDO $pdo) {}

        //Cadastra uma chave pix
        public function criar(int $contaId, string $tipoChave, string $chave) : int {
            $sql = 'INSERT INTO chaves_pix (contas_id, tipo_chave, chave)
                    VALUES (:contas_id, :tipo_chave, :chave)';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':contas_id' => $contaId,
                ':tipo_chave' => $tipoChave,
                ':chave' => $chave,
            ]);

            return (int) $this->pdo->lastInsertId();
        }

        //Lista todas as chaves Pix das contas
        public function listarPorUsuarios(int $usuarioId) : array {
            $sql = 'SELECT cp.id, cp.contas_id, co.nome_banco AS conta_nome, cp.tipo_chave, cp.chave FROM chaves_pix cp
                    INNER JOIN contas co ON co.id = cp.contas_id WHERE co.usuarios_id = :usuarios_id AND co.ativa = 1
                    ORDER BY co.nome_banco ASC, cp.tipo_chave ASC, cp.chave ASC';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':usuarios_id' => $usuarioId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        //Verifica se a conta existe, está ativa e pertence ao usuário logado
        public function contaPertenceAoUsuario(int $contaId, int $usuarioId) : bool {
            $sql = 'SELECT 1 FROM contas WHERE id = :conta_id AND usuarios_id = :usuarios_id
                    AND ativa = 1 LIMIT 1';
        
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':conta_id' => $contaId,
                ':usuarios_id' => $usuarioId,
            ]);

            return $stmt->fetchColumn() !== false;
        }

        //Verifica se uma chave Pix já está cadastrada no sistema
        public function chaveJaExiste(string $chave) : bool {
            $sql = 'SELECT 1 FROM chaves_pix WHERE chave = :chave LIMIT 1';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':chave' => $chave]);

            return $stmt->fetchColumn() !== false;
        }

        //Remove uma chave Pix garantindo que ela pertença a uma conta do usuário
        public function excluir(int $chavePixId, int $usuarioId) : bool {
            $sql = 'DELETE cp FROM chaves_pix cp INNER JOIN contas co ON co.id = cp.contas_id
                    WHERE cp.id = :id AND co.usuarios_id = :usuarios_id';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $chavePixId,
                ':usuarios_id' => $usuarioId,
            ]);

            return $stmt->rowCount() > 0;
        }
    }