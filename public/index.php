<?php
    declare(strict_types=1);

    //Importa as classes respeitando os nomes exatos das pastas e arquivos
    require_once dirname(__DIR__) . '/src/config/envLoader.php';
    require_once dirname(__DIR__) . '/src/dataBase/conexao.php';
    require_once dirname(__DIR__) . '/src/security/seguranca.php';
    require_once dirname(__DIR__) . '/src/security/validadorPix.php';

    require_once dirname(__DIR__) . '/src/repositories/usuarioRepository.php';
    require_once dirname(__DIR__) . '/src/services/autenticacaoService.php';
    require_once dirname(__DIR__) . '/src/controllers/autenticacaoController.php';

    require_once dirname(__DIR__) . '/src/repositories/contaRepository.php';
    require_once dirname(__DIR__) . '/src/services/contaService.php';
    require_once dirname(__DIR__) . '/src/controllers/contaController.php';

    require_once dirname(__DIR__) . '/src/repositories/categoriaRepository.php';
    require_once dirname(__DIR__) . '/src/services/categoriaService.php';
    require_once dirname(__DIR__) . '/src/controllers/categoriaController.php';

    require_once dirname(__DIR__) . '/src/repositories/transacaoRepository.php';
    require_once dirname(__DIR__) . '/src/services/transacaoService.php';
    require_once dirname(__DIR__) . '/src/controllers/transacaoController.php';

    require_once dirname(__DIR__) . '/src/repositories/cartaoRepository.php';
    require_once dirname(__DIR__) . '/src/services/cartaoService.php';
    require_once dirname(__DIR__) . '/src/controllers/cartaoController.php';

    require_once dirname(__DIR__) . '/src/repositories/chavePixRepository.php';
    require_once dirname(__DIR__) . '/src/services/chavePixService.php';
    require_once dirname(__DIR__) . '/src/controllers/chavePixController.php';

    require_once dirname(__DIR__) . '/src/repositories/compraParceladaRepository.php';
    require_once dirname(__DIR__) . '/src/services/compraParceladaService.php';
    require_once dirname(__DIR__) . '/src/controllers/compraParceladaController.php';

    use BankTech\Config\EnvLoader;
    use BankTech\DataBase\Conexao;
    use BankTech\Security\Seguranca;

    use BankTech\Repositories\UsuarioRepository;
    use BankTech\Services\AutenticacaoService;
    use BankTech\Controllers\AutenticacaoController;

    use BankTech\Repositories\ContaRepository;
    use BankTech\Services\ContaService;
    use BankTech\Controllers\ContaController;

    use BankTech\Repositories\CategoriaRepository;
    use BankTech\Services\CategoriaService;
    use BankTech\Controllers\CategoriaController;

    use BankTech\Repositories\TransacaoRepository;
    use BankTech\Services\TransacaoService;
    use BankTech\Controllers\TransacaoController;

    use BankTech\Repositories\CartaoRepository;
    use BankTech\Services\CartaoService;
    use BankTech\Controllers\CartaoController;

    use BankTech\Repositories\ChavePixRepository;
    use BankTech\Services\ChavePixService;
    use BankTech\Controllers\ChavePixController;

    use BankTech\Repositories\CompraParceladaRepository;
    use BankTech\Services\CompraParceladaService;
    use BankTech\Controllers\CompraParceladaController;

    try{
        //Ativa cabeçalhos HTTP e sessão blindada antes de tudo
        Seguranca::inicializar();

        //Carrega as credenciais isoladas e testa a instância única do PDO
        EnvLoader::load(dirname(__DIR__) . '/config/.env');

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
                $pdo = Conexao::getInstancia();

                $contaRepo = new ContaRepository($pdo);
                $categoriaRepo = new CategoriaRepository($pdo);
                $transacaoRepo = new TransacaoRepository($pdo);
                $cartaoRepo = new CartaoRepository($pdo);
                $chavePixRepo = new ChavePixRepository($pdo);
                $compraParceladaRepo = new CompraParceladaRepository($pdo);

                $contaService = new ContaService($contaRepo);
                $categoriaService = new CategoriaService($categoriaRepo);
                $transacaoService = new TransacaoService($transacaoRepo, $contaRepo, $categoriaRepo);
                $cartaoService = new CartaoService($cartaoRepo);
                $chavePixService = new ChavePixService($chavePixRepo);
                $compraParceladaService = new CompraParceladaService($compraParceladaRepo, $cartaoRepo);

                $contas = $contaService->listarMinhasContas();
                $saldoTotal = $contaService->calcularSaldoTotal();
                $categorias = $categoriaService->listarMinhasCategorias();
                $transacoes = $transacaoService->listarMinhasTransacoes(25);
                $cartoes = $cartaoService->listarMeusCartoes();
                $chavesPix = $chavePixService->listarMinhasChaves();
                $comprasParceladas = $compraParceladaService->listarMinhasCompras();
                $parcelasPendentes = $compraParceladaService->listarMinhasParcelas('pendente');

                require dirname(__DIR__) . '/src/views/dashboard.php';
                break;
            
            case 'conta_criar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $contaRepo = new ContaRepository($pdo);
                $contaService = new ContaService($contaRepo);
                $contaController = new ContaController($contaService);
                $contaController->criar();
                break;
            
            case 'conta_editar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $contaRepo = new ContaRepository($pdo);
                $contaService = new ContaService($contaRepo);
                $contaController = new ContaController($contaService);
                $contaController->editar();
                break;
            
            case 'conta_arquivar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header ('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $contaRepo = new ContaRepository($pdo);
                $contaService = new ContaService($contaRepo);
                $contaController = new ContaController($contaService);
                $contaController->arquivar();
                break;
            
            //Rotas de categorias
            case 'categoria_criar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $categoriaRepo = new CategoriaRepository($pdo);
                $categoriaService = new CategoriaService($categoriaRepo);
                $categoriaController = new CategoriaController($categoriaService);
                $categoriaController->criar();
                break;
            
            case 'categoria_padrao':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $categoriaRepo = new CategoriaRepository($pdo);
                $categoriaService = new CategoriaService($categoriaRepo);
                $categoriaController = new CategoriaController($categoriaService);
                $categoriaController->gerarPadrao();
                break;

            case 'categoria_arquivar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $categoriaRepo = new CategoriaRepository($pdo);
                $categoriaService = new CategoriaService($categoriaRepo);
                $categoriaController = new CategoriaController($categoriaService);
                $categoriaController->arquivar();
                break;

            //Rotas de transações
            case 'transacao_criar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $contaRepo = new ContaRepository($pdo);
                $categoriaRepo = new CategoriaRepository($pdo);
                $transacaoRepo = new TransacaoRepository($pdo);
                $transacaoService = new TransacaoService($transacaoRepo, $contaRepo, $categoriaRepo);
                $transacaoController = new TransacaoController($transacaoService);
                $transacaoController->criar();
                break;
            
            case 'transacao_efetivar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $contaRepo = new ContaRepository($pdo);
                $categoriaRepo = new CategoriaRepository($pdo);
                $transacaoRepo = new TransacaoRepository($pdo);
                $transacaoService = new TransacaoService($transacaoRepo, $contaRepo, $categoriaRepo);
                $transacaoController = new TransacaoController($transacaoService);
                $transacaoController->efetivar();
                break;

            case 'transacao_excluir':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $contaRepo = new ContaRepository($pdo);
                $categoriaRepo = new CategoriaRepository($pdo);
                $transacaoRepo = new TransacaoRepository($pdo);
                $transacaoService = new TransacaoService($transacaoRepo, $contaRepo, $categoriaRepo);
                $transacaoController = new TransacaoController($transacaoService);
                $transacaoController->excluir();
                break;

            case 'cartao_criar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $cartaoRepo = new CartaoRepository($pdo);
                $cartaoService = new CartaoService($cartaoRepo);
                $cartaoController = new CartaoController($cartaoService);
                $cartaoController->criar();
                break;
            
            case 'cartao_atualizar_limite':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $cartaoRepo = new CartaoRepository($pdo);
                $cartaoService = new CartaoService($cartaoRepo);
                $cartaoController = new CartaoController($cartaoService);
                $cartaoController->atualizarLimite();
                break;
            
            case 'cartao_atualizar_configuracao':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $cartaoRepo = new CartaoRepository($pdo);
                $cartaoService = new CartaoService($cartaoRepo);
                $cartaoController = new CartaoController($cartaoService);
                $cartaoController->atualizarConfiguracao();
                break;
                
            case 'cartao_arquivar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $cartaoRepo = new CartaoRepository($pdo);
                $cartaoService = new CartaoService($cartaoRepo);
                $cartaoController = new CartaoController($cartaoService);
                $cartaoController->arquivar();
                break;
            
            case 'compra_parcelada_criar':
                 if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $cartaoRepo = new CartaoRepository($pdo);
                $compraParceladaRepo = new CompraParceladaRepository($pdo);
                $compraParceladaService = new CompraParceladaService($compraParceladaRepo, $cartaoRepo);
                $compraParceladaController = new CompraParceladaController($compraParceladaService);
                $compraParceladaController->criar();
                break;
            
            case 'parcela_pagar':
                 if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $cartaoRepo = new CartaoRepository($pdo);
                $compraParceladaRepo = new CompraParceladaRepository($pdo);
                $compraParceladaService = new CompraParceladaService($compraParceladaRepo, $cartaoRepo);
                $compraParceladaController = new CompraParceladaController($compraParceladaService);
                $compraParceladaController->pagarParcela();
                break;
            
            case 'compra_parcelada_excluir':
                 if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $cartaoRepo = new CartaoRepository($pdo);
                $compraParceladaRepo = new CompraParceladaRepository($pdo);
                $compraParceladaService = new CompraParceladaService($compraParceladaRepo, $cartaoRepo);
                $compraParceladaController = new CompraParceladaController($compraParceladaService);
                $compraParceladaController->excluir();
                break;

            case 'pix_criar':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $chavePixRepo = new ChavePixRepository($pdo);
                $chavePixService = new ChavePixService($chavePixRepo);
                $chavePixController = new ChavePixController($chavePixService);
                $chavePixController->criar();
                break;

            case 'pix_excluir':
                if (!AutenticacaoService::estaAutenticado()) {
                    header('Location: /?rota=login');
                    exit;
                }
                $pdo = Conexao::getInstancia();
                $chavePixRepo = new ChavePixRepository($pdo);
                $chavePixService = new ChavePixService($chavePixRepo);
                $chavePixController = new ChavePixController($chavePixService);
                $chavePixController->excluir();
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