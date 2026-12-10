<?php
    declare(strict_types=1);

    use BankTech\Security\Seguranca;

    //Captura e limpa as mensagens temporárias da sessão (Flash Messages)
    $erro = $_SESSION['flash_erro'] ?? null;
    $sucesso = $_SESSION['flash_sucesso'] ?? null;
    unset($_SESSION['flash_erro'], $_SESSION['flash_sucesso']);

    //Gera o token CSRF para proteger o envio do formulário
    $tokenCsrf = Seguranca::gerarTokenCsrf();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BankTech - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h1 class="h4 text-center mb-1 fw-bold text-primary">BankTech</h1>
                        <p class="text-center text-muted small mb-4">Controle Financeiro Pessoal</p>

                        <?php if ($erro !== null): ?>
                            <div class="alert alert-danger py-2 small" role="alert">
                                <?= Seguranca::escapar($erro) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($sucesso !== null): ?>
                            <div class="alert alert-success py-2 small" role="alert">
                                <?= Seguranca::escapar($sucesso) ?>
                            </div>
                        <?php endif; ?>

                        <form action="/?rota=autenticar" method="POST" autocomplete="off">
                            <!--Token CSRF obrigatório validado pelo AuthenticacaoController -->
                            <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">E-mail</label>
                                <input type="email" class="form-control" id="email" name="email" required autofocus>
                            </div>

                            <div class="mb-3">
                                <label for="senha" class="form-label small fw-semibold">Senha</label>
                                <input type="password" class="form-control" id="senha" name="senha" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 fw-semibold">Entrar</button>
                        </form>

                        <hr class="my-4">
                        <p class="text-center small mb-0">
                            Registre-se aqui <a href="/?rota=cadastro" class="text-decoration-none">Criar conta</a>
                        </p>
                    </div>
                </div>
            </div>   
        </div>    
    </div>    
    
</body>
</html>