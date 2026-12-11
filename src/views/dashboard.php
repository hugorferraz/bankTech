<?php

declare(strict_types=1);

use BankTech\Security\Seguranca;
use BankTech\Security\ValidadorPix;

$nomeUsuario = $_SESSION['usuario_nome'] ?? 'Usuário';
$erro        = $_SESSION['flash_erro'] ?? null;
$sucesso     = $_SESSION['flash_sucesso'] ?? null;
unset($_SESSION['flash_erro'], $_SESSION['flash_sucesso']);

$tokenCsrf = Seguranca::gerarTokenCsrf();

// As variáveis $contas e $saldoTotal são fornecidas pelo roteador (public/index.php)
$contas     = $contas ?? [];
$saldoTotal = $saldoTotal ?? 0.0;

$rotulosTipos = [
    'corrente'     => 'Conta Corrente',
    'poupanca'     => 'Poupança',
    'carteira'     => 'Carteira / Espécie',
    'investimento' => 'Investimento',
];

$rotulosTiposChavePix = [
    'cpf'       => 'CPF',
    'cnpj'      => 'CNPJ',
    'telefone'  => 'Telefone',
    'email'     => 'E-mail',
    'aleatoria' => 'Aleatória',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BankTech - Painel Financeiro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary shadow-sm">
    <div class="container">
        <span class="navbar-brand fw-bold">BankTech</span>

        <div class="d-flex align-items-center gap-3">
            <span class="text-white small d-none d-sm-inline">
                Olá, <strong><?= Seguranca::escapar($nomeUsuario) ?></strong>
            </span>
            <form action="/?rota=sair" method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                <button type="submit" class="btn btn-outline-light btn-sm">Sair</button>
            </form>
        </div>
    </div>
</nav>

<main class="container py-4">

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

    <!-- Resumo Consolidado -->
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <span class="text-muted small text-uppercase fw-semibold">Saldo Total Consolidado</span>
                    <h2 class="h3 fw-bold mt-1 mb-0 <?= $saldoTotal < 0 ? 'text-danger' : 'text-success' ?>">
                        R$ <?= number_format($saldoTotal, 2, ',', '.') ?>
                    </h2>
                    <small class="text-muted"><?= count($contas) ?> conta(s) ativa(s)</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Formulário de Nova Conta -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">
                    Nova Conta Bancária
                </div>
                <div class="card-body">
                    <form action="/?rota=conta_criar" method="POST" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                        <div class="mb-3">
                            <label for="nome_banco" class="form-label small fw-semibold">Banco ou Nome da Conta</label>
                            <input type="text" class="form-control" id="nome_banco" name="nome_banco" placeholder="Ex.: Nubank, Itaú, Carteira" maxlength="150" required>
                        </div>

                        <div class="mb-3">
                            <label for="tipo" class="form-label small fw-semibold">Tipo de Conta</label>
                            <select class="form-select" id="tipo" name="tipo" required>
                                <option value="corrente">Conta Corrente</option>
                                <option value="poupanca">Poupança</option>
                                <option value="carteira">Carteira / Espécie</option>
                                <option value="investimento">Investimento</option>
                            </select>
                        </div>

                        <div class="mb-3" data-pix-group>
                            <label for="chave_banco" class="form-label small fw-semibold">
                                Chave Pix <span class="text-muted fw-normal">(opcional)</span>
                            </label>
                            <div class="input-group">
                                <select class="form-select" name="tipo_chave" data-pix-tipo style="max-width: 140px;" aria-label="Tipo de chave Pix">
                                    <option value="">Automático</option>
                                    <?php foreach ($rotulosTiposChavePix as $valorChave => $labelChave): ?>
                                        <option value="<?= Seguranca::escapar($valorChave) ?>">
                                            <?= Seguranca::escapar($labelChave) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" class="form-control" id="chave_banco" name="chave_banco" data-pix-input placeholder="CPF, CNPJ, celular, e-mail ou EVP" maxlength="150">
                            </div>
                            <div class="form-text text-warning-emphasis d-none" data-pix-aviso>
                                Estes 11 dígitos são válidos como CPF e Celular. Selecione o tipo ao lado para confirmar.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="saldo_inicial" class="form-label small fw-semibold">Saldo Inicial (R$)</label>
                            <input type="text" class="form-control" id="saldo_inicial" name="saldo_inicial" placeholder="0,00" value="0,00">
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Cadastrar Conta</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Listagem de Contas Ativas -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span>Minhas Contas</span>
                </div>
                <div class="card-body">
                    <?php if (empty($contas)): ?>
                        <p class="text-muted small mb-0">Você ainda não possui contas cadastradas. Use o formulário ao lado para adicionar sua primeira conta.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Conta / Banco</th>
                                        <th>Tipo</th>
                                        <th>Chave Pix</th>
                                        <th class="text-end">Saldo Atual</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($contas as $conta): ?>
                                        <?php
                                            $idConta       = (int) $conta['id'];
                                            $saldoAtual    = (float) $conta['saldo_atual'];
                                            $tipoTexto     = $rotulosTipos[$conta['tipo']] ?? $conta['tipo'];
                                            $tipoChaveAtual = $conta['tipo_chave'] ?? null;
                                            $chaveFormatada = ValidadorPix::formatarParaExibicao($conta['chave_banco'] ?? null, $tipoChaveAtual);
                                        ?>
                                        <tr>
                                            <td class="fw-semibold"><?= Seguranca::escapar($conta['nome_banco']) ?></td>
                                            <td><span class="badge bg-secondary-subtle text-dark"><?= Seguranca::escapar($tipoTexto) ?></span></td>
                                            <td class="small text-muted">
                                                <?php if ($tipoChaveAtual !== null && isset($rotulosTiposChavePix[$tipoChaveAtual])): ?>
                                                    <span class="badge bg-light text-secondary border me-1"><?= Seguranca::escapar($rotulosTiposChavePix[$tipoChaveAtual]) ?></span>
                                                <?php endif; ?>
                                                <?= Seguranca::escapar($chaveFormatada) ?>
                                            </td>
                                            <td class="text-end fw-bold <?= $saldoAtual < 0 ? 'text-danger' : 'text-success' ?>">
                                                R$ <?= number_format($saldoAtual, 2, ',', '.') ?>
                                            </td>
                                            <td class="text-end">
                                                <button
                                                    type="button"
                                                    class="btn btn-outline-primary btn-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalEditarConta<?= $idConta ?>"
                                                >
                                                    Editar
                                                </button>

                                                <form action="/?rota=conta_arquivar" method="POST" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                                    <input type="hidden" name="conta_id" value="<?= $idConta ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Arquivar</button>
                                                </form>
                                            </td>
                                        </tr>

                                        <!-- Modal de Edição da Conta -->
                                        <div class="modal fade" id="modalEditarConta<?= $idConta ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form action="/?rota=conta_editar" method="POST" autocomplete="off">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title h6 fw-bold">Editar Conta</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                                            <input type="hidden" name="conta_id" value="<?= $idConta ?>">

                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Banco ou Nome da Conta</label>
                                                                <input type="text" class="form-control" name="nome_banco" value="<?= Seguranca::escapar($conta['nome_banco']) ?>" maxlength="150" required>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Tipo de Conta</label>
                                                                <select class="form-select" name="tipo" required>
                                                                    <?php foreach ($rotulosTipos as $valorTipo => $labelTipo): ?>
                                                                        <option value="<?= Seguranca::escapar($valorTipo) ?>" <?= $conta['tipo'] === $valorTipo ? 'selected' : '' ?>>
                                                                            <?= Seguranca::escapar($labelTipo) ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>

                                                            <div class="mb-0" data-pix-group>
                                                                <label class="form-label small fw-semibold">Chave Pix</label>
                                                                <div class="input-group">
                                                                    <select class="form-select" name="tipo_chave" data-pix-tipo style="max-width: 140px;" aria-label="Tipo de chave Pix">
                                                                        <option value="">Automático</option>
                                                                        <?php foreach ($rotulosTiposChavePix as $valorChave => $labelChave): ?>
                                                                            <option value="<?= Seguranca::escapar($valorChave) ?>" <?= $tipoChaveAtual === $valorChave ? 'selected' : '' ?>>
                                                                                <?= Seguranca::escapar($labelChave) ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                    <input type="text" class="form-control" name="chave_banco" data-pix-input value="<?= Seguranca::escapar($chaveFormatada === '—' ? '' : $chaveFormatada) ?>" maxlength="150">
                                                                </div>
                                                                <div class="form-text text-warning-emphasis d-none" data-pix-aviso>
                                                                    Estes 11 dígitos são válidos como CPF e Celular. Selecione o tipo ao lado para confirmar.
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                                                            <button type="submit" class="btn btn-primary btn-sm">Salvar Alterações</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/pix-mask.js"></script>
</body>
</html>