<?php
    declare(strict_types=1);

    use BankTech\Security\Seguranca;

    $erro = $_SESSION['flash_erro'] ?? null;
    unset($_SESSION['flash_erro']);

    $tokenCsrf = Seguranca::gerarTokenCsrf();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BankTech - Criar Conta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center win-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h1 class="h4 text-center mb-1 fw-bold text-primary">Criar Conta </h1>
                        <p class="text-center text-muted small mb-4">Cadastre-se no BankTech</p>

                        <?php if ($erro !== null): ?>
                            <div class="alert alert-danger py-2 small" role="alert">
                                <?= Seguranca::escapar($erro) ?>
                            </div>
                        <?php endif; ?>

                        <form action="/?rota=registrar" method="POST" autocomplete="off">
                            <!-- Proteção CSRF -->
                             <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                             <div class="mb-3">
                                <label for="nome" class="form-label small fw-semibold">Nome Completo:</label>
                                <input type="text" class="form-control" id="nome" name="nome" minLenght="3" maxLenght="150" required autofocus>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">E-mail:</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>

                            <div class="mb-3">
                                <label for="senha" class="form-label small fw-semibold">Senha:</label>
                                <input type="password" class="form-control" id="senha" name="senha" minLenght="8" required>
                            </div>

                            <button type="submit" class="btn btn-success w-100 fw-semibold">Cadastrar</button>
                        </form>

                        <hr class="my-4">
                        <p class="text-center small mb-0">
                            Já possui conta? <a href="/?rota=login" class="text-decoration-none">Fazer login</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
</body>
</html>