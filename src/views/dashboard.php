<?php
    declare(strict_types=1);

    use BankTech\Security\Seguranca;

    $nomeUsuario = $_SESSION['usuario_nome'] ?? 'Usuário';
    $tokenCsrf = Seguranca::gerarTokenCsrf();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BankTech - Painel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container">
            <span class="navbar-brand fw-bold">BankTech</span>

            <!-- Logout via POST + CSRF para impedir desconexão forçada por links externos -->
            <form action="/?rota=sair" method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                <button type="submit" class="btn btn-outline-light btn-sm">Sair</button>
            </form>
        </div>
    </nav>

    <main class="container py-4">
        <div class="alert alert-sucess border-0 shadow-sm">
            Bem vindo, <strong><?= Seguranca::escapar($nomeUsuario) ?></strong>! Sessão autenticada.
        </div>

        <p class="text-muted">Aqui construiremos os módulos de Contas, Lançamentos, Compras parceladas e Cofrinhos.</p>
    </main>
    
</body>
</html>