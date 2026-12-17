<?php
    declare(strict_types=1);
    namespace BankTech\Controllers;

    use BankTech\Security\Seguranca;
    use BankTech\Services\CartaoService;
    use InvalidArgumentException;
    use RuntimeException;
    use Throwable;

    class CartaoController
    {
        public function __construct(private CartaoService $cartaoService) {}

        //Recebe os dados do formulário, valida CSRF e cadastra um novo cartão
        public function criar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                //Valida o token CSRF
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                $contaId = filter_input(INPUT_POST, 'contas_id', FILTER_VALIDATE_INT);
                $tipo = is_string($_POST['tipo'] ?? null) ? $_POST['tipo'] : '';
                $nomeCartao = is_string($_POST['nome_cartao'] ?? null) ? $_POST['nome_cartao'] : '';
                $ultimosDigitos = is_string($_POST['ultimos_digitos'] ?? null) ? $_POST['ultimos_digitos'] : '';
                $limiteTotal = is_string($_POST['limite_total'] ?? null) ? $_POST['limite_total'] : '';

                if ($contaId === false || $contaId === null) {
                    throw new InvalidArgumentException('Selecione uma conta válida.');
                }

                
            }
        }
    }