<?php
    declare(strict_types=1);
    namespace BankTech\Controllers;
    use BankTech\Security\Seguranca;
    use BankTech\Services\ChavePixService;
    use InvalidArgumentException;
    use RuntimeException;
    use Throwable;

    class ChavePixController
    {
        public function __construct(private ChavePixService $chavePixService) {}

        //Recebe os dados do formulário, valida CSRF e cadastra nova chave Pix
        public function criar() : void {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirecionar('/?rota=dashboard');
            }

            try {
                //Valida token CSRF enviado pelo formulário
                $tokenCsrf = $_POST['csrf_token'] ?? null;
                Seguranca::validarTokenCsrf(is_string($tokenCsrf) ? $tokenCsrf : null);

                //Lê os campos enviados via POST
                $contaId = filter_input(INPUT_POST, 'contas_id', FILTER_VALIDATE_INT);
                $tipoChave = is_string($_POST['tipo_chave'] ?? null) ? $_POST['tipo_chave'] : '';
                $chave = is_string($_POST['chave'] ?? null) ? $_POST['chave'] : '';

                if ($contaId === false || $contaId === null) {
                    throw new InvalidArgumentException('Selecione uma conta válida para vincular a chave Pix.');
                }

                //Encaminha para o Service validar e salvar no banco
                $this->chavePixService->cadastrarChavePix($contaId, $tipoChave, $chave);

                $_SESSION['flash_sucesso'] = 'Chave Pix cadastrada com sucesso!';
                $this->redirecionar('/?rota=dashboard#pix');

            } catch (InvalidArgumentException | RuntimeException $e) {
                $_SESSION['flash_erro'] = $e->getMessage();
                $this->redirecionar('/?rota=dashboard#pix');

            } catch (Throwable $e) {
                $this->registrarLogErro('Erro ao cadastrar a chave Pix', $e);
                $_SESSION['flash_erro'] = 'Ocorreu um erro interno ao cadastrar a chave Pix.';
                $this->redirecionar('/?rota=dashboard#pix');
            }
        }
    }