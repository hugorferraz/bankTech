<?php
    declare(strict_types=1);

    //Importa as classes respeitando os nomes exatos das pastas e arquivos
    require_once dirname(__DIR__) . '/src/config/envLoader.php';
    require_once dirname(__DIR__) . '/src/dataBase/conexao.php';
    require_once dirname(__DIR__) . '/src/security/seguranca.php';
    require_once dirname(__DIR__) . '/src/repositories/usuarioRepository.php';
    require_once dirname(__DIR__) . '/src/services/autenticacaoService.php';
    require_once dirname(__DIR__) . '/src/controllers/autenticacaoController.php';

    use BankTech\Config\EnvLoader;
    use BankTech\DataBase\Conexao;
    use BankTech\Security\Seguranca;
    use BankTech\Repositories\UsuarioRepository;
    use BankTech\Services\AutenticacaoService;
    use BankTech\Controllers\AutenticacaoController;

    try{
        //Ativa cabeçalhos HTTP e sessão blindada antes de tudo
        Seguranca::inicializar();

        //Carrega as credenciais isoladas e testa a instância única do PDO
        envLoader::load(dirname(__DIR__) . '/config/.env');

        //Captura a rota solicitada via query string (padrão: login ou dashboard se já logado)
        $rotaPadrao = AutenticacaoService::estaAutenticado() ? 'dashboard' : 'login';
        $rota = is_string($_GET['rota'] ?? null) ? $_GET['rota'] : $rotaPadrao;

        //Lista branca de rotas permitidas - bloqueia tentativa de inclusão arbitrária de arquivos
        switch ($rota) {
            case 'login':
                if (AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=dashboard');
                    exit;
                }
                require dirname(__DIR__) . '/src/views/login.php';
                break;
            
            case 'cadastro':
                if (AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=dashboard');
                    exit;
                }
                require dirname(__DIR__) . '/src/views/cadastro.php';
                break;
            
            case 'registrar':
                $pdo = Conexao::getInstancia();
                $repo = new UsuarioRepository($pdo);
                $service = new AutenticacaoService($repo);
                $controller = new AutenticacaoController($service);
                $controller->registrar();
                break;
                
            case 'autenticar':
                $pdo = Conexao::getInstancia();
                $repo = new UsuarioRepository($pdo);
                $service = new AutenticacaoService($repo);
                $controller = new AutenticacaoController($service);
                $controller->autenticar();
                break;
                
            case 'sair':
                $pdo = Conexao::getInstancia();
                $repo = new UsuarioRepository($pdo);
                $service = new AutenticacaoService($repo);
                $controller = new AutenticacaoController($service);
                $controller->sair();
                break;
                
            case 'dashboard':
                //Barreira de autenticação: impede acesso direto pela URL sem estar logado
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                require dirname(__DIR__) . '/src/views/dashboard.php';
                break;
                
            default:
                http_response_code(404);
                echo 'Página não encontrada.';
                break;
        }
    } catch (Throwable $e) {
        http_response_code(500);
        echo 'Erro interno no servidor: ' . Seguranca::escapar($e->getMessage());
    }