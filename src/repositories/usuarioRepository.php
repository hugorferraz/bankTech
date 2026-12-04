<?php
    declare(strict_types=1);
    namespace BankTech\Repositories;
    use PDO;

    final class UsuarioRepository
    {
        private PDO $pdo;

        //Recebe a conexão PDO pronta por Injeção de Dependência
        public function __construct(PDO $pdo){
            $this->pdo = $pdo;
        }

        //Busca um usuário pelo e-mail.
        //Usado tanto no login quanto para impedir cadastro com e-mail duplicado.
        public function buscarPorEmail(string $email) : ?array{
            $sql = 'SELECT id, nome, email, senha FROM usuarios WHERE email = :email LIMIT 1';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':email' => $email]);

            $usuario = $stmt->fetch();

            //Se não encontrar nenhum registro, fetch() retorna false; convertemos para null
            return $usuario !== false ? $usuario : null;
        }

        //Busca dados públicos de um usuário pelo ID (nunca retorna a coluna senha).
        public function buscarPorId(int $id) : ?array{
            $sql = 'SELECT id, nome, email FROM usuarios WHERE id = :id LIMIT 1';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);

            $usuario = $stmt->fetch();

            return $usuario !== false ? $usuario : null;
        }

        //Insere um novo usuário no banco e retorna o ID gerado.
        //A senha recebida aqui já deve estar criptografada pela camada Service.
        public function criar(string $nome, string $email, string $senhaHash) : int{
            $sql = 'INSERT INTO usuarios (nome, email, senha) VALUES (:nome, :email, :senha)';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':nome' => $nome,
                ':email' => $email,
                ':senha' => $senhaHash,
            ]);

            return (int) $this->pdo->lastInsertId();
        }
    }