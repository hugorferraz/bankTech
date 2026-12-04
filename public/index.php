<?php
    declare(strict_types=1);

    //Importa as classes respeitando os nomes exatos das pastas e arquivos
    require_once dirname(__DIR__) . '/src/config/envLoader.php';
    require_once dirname(__DIR__) . '/src/dataBase/conexao.php';
    require_once dirname(__DIR__) . '/src/security/seguranca.php';

    use BankTech\Config\EnvLoader;
    use BankTech\DataBase\Conexao;
    use BankTech\Security\Seguranca;

    try{
        //Ativa cabeçalhos HTTP e sessão blindada antes de tudo
        Seguranca::inicializar();

        //Carrega as credenciais isoladas e testa a instância única do PDO
        envLoader::load(dirname(__DIR__) . '/config/.env');
        $pdo = Conexao::getInstancia();

        //Gera token CSRF de teste
        $token = Seguranca::gerarTokenCsrf();

        echo "Ambiente blindado ativo!<br>";
        echo "Token CSRF da sessão: " . Seguranca::escapar($token);
    } catch (Throwable $e) {
        http_response_code(500);
        echo "Erro: " . Seguranca::escapar($e->getMessage());
    }
    