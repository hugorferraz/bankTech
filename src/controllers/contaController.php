<?php
    declare(strict_types=1);
    namespace BankTech\Controllers;
    use BankTech\Security\Seguranca;
    use BankTech\Services\ContaService;
    use InvalidArgumentException;
    use RuntimeException;
    use Throwable;

    final class ContaController 
    {
        private ContaService $contaService;

        public function __construct(ContaService $contaService) {
            $this->contaService = $contaService;
        }

        //Processa o formulário de criação de nova conta bancária.
        public function criar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $nomeBanco = is_string($_POST['nome_banco'] ?? null) ? $_POST['nome_banco'] : '';
                $tipo = is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : '';
                $chaveBanco = is_string($_POST['chave_banco'] ?? null) ? $_POST['chave_banco'] : null;
                $saldoInicial = is_string($_POST['saldo_inicial'] ?? null) ? $_POST['saldo_inicial'] : '';

                $this->contaService->criarConta($nomeBanco, $tipo, $chaveBanco, $saldoInicial);

                $_SESSION['flash_sucesso'] = 'Conta cadastrada com sucesso!';
                $this->redirecionar('/?rota=dashboard');
                
            } catch
        }
    }