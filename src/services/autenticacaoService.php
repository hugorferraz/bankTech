<?php
    declare(strict_types=1);
    namespace BankTech\Services;
    use BankTech\Repositories\UsuarioRepository;
    use BankTech\Security\Seguranca;
    use InvalidArgumentException;
    use RuntimeException;

    final class AutenticacaoService
    {
        private UsuarioRepository $usuarioRepository;

        public function __construct(UsuarioRepository $usuarioRepository){
            $this->usuarioRepository = $usuarioRepository;
        }

        //Valida os dados, gera o hash criptográfico da senha e cria um novo usuário.
        public function cadastrar(string $nome, string $email, string $senha) : int{
            $nomeLimpo = trim($nome);
            $emailLimpo = mb_strtoLower(trim($email));

            //Validação do nome
            if (mb_strlen($nomeLimpo) < 3 || mb_strlen($nomeLimpo) > 150) {
                throw new InvalidArgumentException('O nome deve conter de 3 até 150 caracteres!');
            }

            //Validação do formato de e-mail
            if (!filter_var($emailLimpo, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Informe um endereço de e-mail válido!');
            }

            //Política mínima de senha forte
            if (mb_strlen($senha) < 8){
                throw new InvalidArgumentException('A senha deve conter no mínimo 8 caracteres.');
            }

            //Verifica se o e-mail já está em uso de tentar inserir
            if ($this->usuarioRepository->buscarPorEmail($emailLimpo) !== null){
                throw new RuntimeException('Não foi possível concluir o cadastro com este e-mail');
            }

            //Gera o hash seguro
            $algoritmo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
            $senhaHash = password_hash($senha, $algoritmo);

            return $this->usuarioRepository->criar($nomeLimpo, $emailLimpo, $senhaHash);
        }

        //Autentica o usuário e inicia a sessão protegida
        public function login(string $email, string $senha) : void {
            $emailLimpo = mb_strtolower(trim($email));

            //Validação básica para evitar consultas desnecessárias
            if (!filter_var($emailLimpo, FILTER_VALIDATE_EMAIL) || $senha === ''){
                throw new  RuntimeException('E-mail ou senha inválidos!');
            }

            $usuario = $this->usuarioRepository->buscarPorEmail($emailLimpo);

            //Defesa contra Timing Attack: mesmo se o e-mail não existir, executa password_verify()
            //Com um hash fictício para que o tempo resposta seja idêntico ao de uma senha errada
            $hashParaComparar = $usuario['senha'] ?? '$argon2id$v=19$m=65536,t=4,p=1$c2FsdGZpY3RpY2lvMTIzNA$hashficticioparatimingattack00000000000';
            $senhaValida = password_verify($senha, $hashParaComparar);

            if ($usuario === null || !$senhaValida){
                throw new RuntimeException('E-mail ou senha inválidos!');
            }

            //Re-hash automático caso o PHP atualize o custo padrão do algoritmo no futuro
            $algoritmo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
            if (password_needs_rehash($usuario['senha'], $algoritmo)) {
                //Espaço para atualizar o hash
            }

            //CRÍTICO: Troca o ID do cookie de sessão imediatamente após autenticar
            Seguranca::regenerarSessao();

            //Armazena apenas o essencial na sessão do servidor
            $_SESSION['usuario_id'] = (int) $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
        }

        //Encerra a sessão completamente (limpa memória, invalida cookie e destrói arquivo no servidor)
        public function logout() : void {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();
        }

        //Verifica se existe um usuário autenticado na sessão atual.
        public static function estaAutenticado() : bool{
            return isset($_SESSION['usuario_id']) && is_int($_SESSION['usuario_id']) && $_SESSION['usuario_id'] > 0;
        }

        //Retorna o ID do usuário logado ou lança exceção se não houver sessão ativa.
        //Usado por todos os módulos financeiros para evitar acesso indevido (IDOR).
        public static function getUsuarioIdLogado() : int{
            if (!self::estaAutenticado()) {
                throw new RuntimeException('Acesso negado. Faça login para continuar.');
            }

            return $_SESSION['usuario_id'];
        }
    }