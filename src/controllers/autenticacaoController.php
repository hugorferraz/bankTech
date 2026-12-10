<?php
    declare(strict_types=1);
    namespace BankTech\Controllers;
    use BankTech\Security\Seguranca;
    use BankTech\Services\AutenticacaoService;
    use InvalidArgumentException;
    use RuntimeException;
    use Throwable;

    final class AutenticacaoController
    {
        private AutenticacaoService $autenticacaoService;

        //Recebe o Service por injeção de dependência
        public function __construct(AutenticacaoService $autenticacaoService) {
            $this->autenticacaoService = $autenticacaoService;
        }

        //Processa o formulário de cadastro de novo usuário.
        public function registrar() : void {
            //Aceita exclusivamente requisições POST
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=cadastro');
            }

            try {
                //Valida o token CSRF antes de tocar nos dados do formulário
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                //Captura os campos garantindo que sejam strings
                $nome = is_string($_POST['nome'] ?? null) ? $_POST['nome'] : '';
                $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
                $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';

                //Delega validação e criação para a camada Service
                $this->autenticacaoService->cadastrar($nome, $email, $senha);

                //Define mensagem de sucesso e redireciona para o login 
                $_SESSION['flash_sucesso'] = 'Conta criada com sucesso! Faça login para acessar.';
                $this->redirecionar('/?rota=login');
            } catch (InvalidArgumentException | RuntimeException $e) {
                //Erros previstos de validação ou regra de negócio são exibidos ao usuário
                $_SESSION['flash_erro'] = $e->getMessage();
                this->redirecionar('/?rota=cadastro');

            } catch (Throwable $e){
                //Grava a exceção real no log
                $logDir = dirname(__DIR__, 2) . '/logs';
                if(is_dir($logDir)) {
                    error_log(
                        sprintf("[%s] Erro no cadastro: %s em %s:%d\n", date('Y-m-d H:i:s'), $e->getMessage(), $e->getFile(), $e->getLine()),
                        3, $logDir . '/app.log'
                    );
                }

                //Erros inesperados (como falha de banco) são ocultados com mensagem genérica
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao processar seu cadastro.';
                $this->redirecionar('/?rota=cadastro');
            }
        }

        //Processa o formulário de login e inicia a sessão autenticada.
        public function autenticar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=login');
            }

            try {
                //Validação CSRF obrigatória
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                //Captura credenciais
                $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
                $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';

                //Autentica e regenera o ID da sessão
                $this->autenticacaoService->login($email, $senha);

                //Redireciona para o painel principal do sistema
                $this->redirecionar('/?rota=dashboard');

            } catch (RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=login');

            } catch (Throwable $e) {
            $logDir = dirname(__DIR__, 2) . '/logs';
            if (is_dir($logDir)) {
                error_log(
                    sprintf("[%s] Erro no login: %s em %s:%d\n", date('Y-m-d H:i:s'), $e->getMessage(), $e->getFile(), $e->getLine()),
                    3,
                    $logDir . '/app.log'
                );
            }
                $_SESSION['flash_erro'] = 'Não foi possível validar seu acesso no momento.';
                $this->redirecionar('/?rota=login');
            }
        }

        //Encerra a sessão do usuário de forma segura.
        public function sair() : void {
            //Logout também exige POST + CSRF para impedir que links maliciosos desconectem o usuário
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);
                $this->autenticacaoService->logout();
            }

            $this->redirecionar('/?rota=login');
        }

        //Auxiliar centralizado para redirecionamento HTTP seguro e encerramento da execução.
        private function redirecionar(string $destino) : never {
            header("Location: {$destino}");
            exit;
        }
    }