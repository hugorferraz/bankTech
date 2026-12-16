<?php
    declare(strict_types=1);
    namespace BankTech\Repositories;
    use PDO;

    final class CategoriaRepository
    {
        private PDO $pdo;

        public function __construct(PDO $pdo) {
            $this->pdo = $pdo;
        }

        //Lista todas as categorias ativas do usuário logado
        public function listarAtivasPorUsuarios(int $usuarioId) : array {
            $sql = 'SELECT id, usuarios_id, descricao, tipo, ativa FROM categorias
                    WHERE usuarios_id = :usuarios_id AND ativa = 1 ORDER BY tipo ASC, descricao ASC';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['usuarios_id' => $usuarioId]);

            return $stmt->fetchAll();
        }

        //Busca uma categoria específica garantindo que pertence ao usuário logado
        public function buscarPorIdEUsuario(int $categoriaId, int $usuarioId) : array {
            $sql = 'SELECT id, usuarios_id, descricao, tipo, ativa FROM categorias
                    WHERE id = :id AND usuarios_id = :usuarios_id LIMIT 1';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $categoriaId,
                ':usuarios_id' => $usuarioId,
            ]);

            $categoria = $stmt->fetch();

            return $categoria !== false ? $categoria : null;
        }

        //Verifica se o usuário já possui uma categoria ativa com a mesma descrição e tipo
        public function existeDuplicada(int $usuarioId, string $descricao, string $tipo) : bool {
            $sql = 'SELECT 1 FROM categorias WHERE usuarios_id = :usuarios_id AND LOWER(descricao) = LOWER(:descricao)
                    AND tipo = :tipo AND ativa = 1 LIMIT 1';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':usuarios_id' => $usuarioId,
                ':descricao' => $descricao,
                ':tipo' => $tipo,
            ]);

            return $stmt->fetchColumn() !== false;
        }

        //Insere uma nova categoria ativa no banco e retorna o ID gerado
        public function criar(int $usuarioId, string $descricao, string $tipo) : int {
            $sql = 'INSERT INTO categorias (usuarios_id, descricao, tipo, ativa)
                    VALUES (:usuarios_id, :descricao, :tipo, 1)';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':usuarios_id' => $usuarioId,
                ':descricao' => $descricao,
                ':tipo' => $tipo,
            ]);

            return (int) $this->pdo->lastInsertId();
        }

        //Arquiva uma categoria para preservar o histórico de lançamentos
        public function arquivar(int $categoriaId, int $usuarioId) : bool {
            $sql = 'UPDATE categorias SET ativa = 0 WHERE id = :id
                    AND usuarios_id = :usuarios_id';
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $categoriaid,
                ':usuarios_id' => $usuariosId,
            ]);

            return $stmt->rowCount() > 0;
        }
    }