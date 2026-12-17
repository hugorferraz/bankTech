<?php

declare(strict_types=1);

use BankTech\Security\Seguranca;
use BankTech\Security\ValidadorPix;

$nomeUsuario = $_SESSION['usuario_nome'] ?? 'Usuário';
$erro        = $_SESSION['flash_erro'] ?? null;
$sucesso     = $_SESSION['flash_sucesso'] ?? null;
unset($_SESSION['flash_erro'], $_SESSION['flash_sucesso']);

$tokenCsrf = Seguranca::gerarTokenCsrf();

// As variáveis abaixo são fornecidas pelo roteador (public/index.php)
$contas     = $contas ?? [];
$saldoTotal = $saldoTotal ?? 0.0;
$categorias = $categorias ?? [];
$transacoes = $transacoes ?? [];
$hojeIso    = date('Y-m-d');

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
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert" data-auto-dismiss="6000">
            <?= Seguranca::escapar($erro) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <?php if ($sucesso !== null): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert" data-auto-dismiss="4000">
            <?= Seguranca::escapar($sucesso) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Fechar"></button>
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

        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <span class="text-muted small text-uppercase fw-semibold">Lançamentos Recentes</span>
                    <h2 class="h3 fw-bold mt-1 mb-0 text-primary">
                        <?= count($transacoes) ?>
                    </h2>
                    <small class="text-muted"><?= count($categorias) ?> categoria(s) ativa(s)</small>
                </div>
            </div>
        </div>
    </div>

    <!-- SEÇÃO 1: CONTAS BANCÁRIAS -->
    <div class="row g-4 mb-5">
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
                                            $idConta        = (int) $conta['id'];
                                            $saldoAtual     = (float) $conta['saldo_atual'];
                                            $tipoTexto      = $rotulosTipos[$conta['tipo']] ?? $conta['tipo'];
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

    <!-- SEÇÃO 2: LANÇAMENTOS (RECEITAS, DESPESAS E TRANSFERÊNCIAS) -->
    <div class="row g-4 mb-5">
        <!-- Formulário de Novo Lançamento -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">
                    Novo Lançamento
                </div>
                <div class="card-body">
                    <form action="/?rota=transacao_criar" method="POST" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                        <div class="mb-3">
                            <label for="tipo_transacao" class="form-label small fw-semibold">Tipo</label>
                            <select class="form-select" id="tipo_transacao" name="tipo" required>
                                <option value="despesa">Despesa (-)</option>
                                <option value="receita">Receita (+)</option>
                                <option value="transferencia">Transferência entre contas (⇄)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="contas_id" class="form-label small fw-semibold" id="label_conta_origem">Conta</label>
                            <select class="form-select" id="contas_id" name="contas_id" required>
                                <option value="">Selecione uma conta...</option>
                                <?php foreach ($contas as $conta): ?>
                                    <option value="<?= (int) $conta['id'] ?>">
                                        <?= Seguranca::escapar($conta['nome_banco']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3 d-none" id="bloco-conta-destino">
                            <label for="conta_destino_id" class="form-label small fw-semibold">Conta de Destino</label>
                            <select class="form-select" id="conta_destino_id" name="conta_destino_id">
                                <option value="">Selecione a conta de destino...</option>
                                <?php foreach ($contas as $conta): ?>
                                    <option value="<?= (int) $conta['id'] ?>">
                                        <?= Seguranca::escapar($conta['nome_banco']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3" id="bloco-categoria">
                            <label for="categorias_id" class="form-label small fw-semibold">Categoria</label>
                            <select class="form-select" id="categorias_id" name="categorias_id" required>
                                <option value="">Selecione uma categoria...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>" data-tipo="<?= Seguranca::escapar($cat['tipo']) ?>">
                                        <?= Seguranca::escapar($cat['descricao']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="descricao_transacao" class="form-label small fw-semibold">Descrição</label>
                            <input type="text" class="form-control" id="descricao_transacao" name="descricao" placeholder="Ex.: Almoço, Salário, Combustível" maxlength="150" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="valor_transacao" class="form-label small fw-semibold">Valor (R$)</label>
                                <input type="text" class="form-control" id="valor_transacao" name="valor" placeholder="0,00" required>
                            </div>
                            <div class="col-6">
                                <label for="data_competencia" class="form-label small fw-semibold">Data</label>
                                <input type="date" class="form-control" id="data_competencia" name="data_competencia" value="<?= $hojeIso ?>" required>
                            </div>
                        </div>

                        <div class="mb-3" id="bloco-status">
                            <label for="status_transacao" class="form-label small fw-semibold">Situação</label>
                            <select class="form-select" id="status_transacao" name="status" required>
                                <option value="pago">Pago / Recebido</option>
                                <option value="pendente">Pendente / Agendado</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-success w-100 fw-semibold" id="btn-submit-transacao">Registrar Lançamento</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Listagem de Lançamentos Recentes -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span>Últimos Lançamentos</span>
                </div>
                <div class="card-body">
                    <?php if (empty($transacoes)): ?>
                        <p class="text-muted small mb-0">Nenhum lançamento registrado ainda. Cadastre suas categorias abaixo e faça sua primeira movimentação ao lado.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Data</th>
                                        <th>Descrição</th>
                                        <th>Categoria</th>
                                        <th>Conta</th>
                                        <th>Status</th>
                                        <th class="text-end">Valor</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transacoes as $t): ?>
                                        <?php
                                            $idTransacao            = (int) $t['id'];
                                            $ehTransferenciaSaida   = $t['tipo'] === 'transferencia_saida';
                                            $ehTransferenciaEntrada = $t['tipo'] === 'transferencia_entrada';
                                            $ehReceita              = $t['tipo'] === 'receita';
                                            $ehEntrada              = $ehReceita || $ehTransferenciaEntrada;
                                            $valorT                 = (float) $t['valor'];
                                        ?>
                                        <tr>
                                            <td class="small text-muted"><?= date('d/m/Y', strtotime($t['data_competencia'])) ?></td>
                                            <td class="fw-semibold"><?= Seguranca::escapar($t['descricao']) ?></td>
                                            <td>
                                                <?php if ($ehTransferenciaSaida): ?>
                                                    <span class="badge bg-secondary-subtle text-secondary border">Transf. Saída</span>
                                                <?php elseif ($ehTransferenciaEntrada): ?>
                                                    <span class="badge bg-info-subtle text-info-emphasis border">Transf. Entrada</span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-dark border"><?= Seguranca::escapar($t['categoria_nome'] ?? '—') ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small"><?= Seguranca::escapar($t['conta_nome']) ?></td>
                                            <td>
                                                <?php if ($t['status'] === 'pago'): ?>
                                                    <span class="badge bg-success-subtle text-success border">Pago</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border">Pendente</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end fw-bold <?= $ehEntrada ? 'text-success' : 'text-danger' ?>">
                                                <?= $ehEntrada ? '+' : '-' ?> R$ <?= number_format($valorT, 2, ',', '.') ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($t['status'] === 'pendente'): ?>
                                                    <form action="/?rota=transacao_efetivar" method="POST" class="d-inline">
                                                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                                        <input type="hidden" name="transacao_id" value="<?= $idTransacao ?>">
                                                        <button type="submit" class="btn btn-outline-success btn-sm">Pagar</button>
                                                    </form>
                                                <?php endif; ?>

                                                <form action="/?rota=transacao_excluir" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Excluir este lançamento? Se já estiver pago, o valor será estornado na conta.');">
                                                    <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                                    <input type="hidden" name="transacao_id" value="<?= $idTransacao ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Excluir</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- SEÇÃO 3: CATEGORIAS -->
    <div class="row g-4">
        <!-- Formulário de Nova Categoria -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span>Nova Categoria</span>
                    <form action="/?rota=categoria_padrao" method="POST" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                        <button type="submit" class="btn btn-outline-secondary btn-sm">+ Gerar Padrão</button>
                    </form>
                </div>
                <div class="card-body">
                    <form action="/?rota=categoria_criar" method="POST" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                        <div class="mb-3">
                            <label for="descricao_categoria" class="form-label small fw-semibold">Nome da Categoria</label>
                            <input type="text" class="form-control" id="descricao_categoria" name="descricao" placeholder="Ex.: Alimentação, Salário" maxlength="100" required>
                        </div>

                        <div class="mb-3">
                            <label for="tipo_categoria" class="form-label small fw-semibold">Tipo</label>
                            <select class="form-select" id="tipo_categoria" name="tipo" required>
                                <option value="despesa">Despesa</option>
                                <option value="receita">Receita</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Cadastrar Categoria</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Listagem de Categorias Ativas -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">
                    <span>Minhas Categorias</span>
                </div>
                <div class="card-body">
                    <?php if (empty($categorias)): ?>
                        <p class="text-muted small mb-0">Nenhuma categoria cadastrada. Clique em <strong>+ Gerar Padrão</strong> ao lado para criar categorias iniciais automaticamente.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Categoria</th>
                                        <th>Tipo</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categorias as $cat): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= Seguranca::escapar($cat['descricao']) ?></td>
                                            <td>
                                                <?php if ($cat['tipo'] === 'receita'): ?>
                                                    <span class="badge bg-success-subtle text-success border">Receita</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-subtle text-danger border">Despesa</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <form action="/?rota=categoria_arquivar" method="POST" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                                    <input type="hidden" name="categoria_id" value="<?= (int) $cat['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Arquivar</button>
                                                </form>
                                            </td>
                                        </tr>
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
<script>
document.addEventListener('DOMContentLoaded', () => {
    const selectTipo         = document.getElementById('tipo_transacao');
    const selectContaOrigem  = document.getElementById('contas_id');
    const labelContaOrigem   = document.getElementById('label_conta_origem');
    const blocoContaDestino  = document.getElementById('bloco-conta-destino');
    const selectContaDestino = document.getElementById('conta_destino_id');
    const blocoCategoria     = document.getElementById('bloco-categoria');
    const selectCat          = document.getElementById('categorias_id');
    const inputDescricao     = document.getElementById('descricao_transacao');
    const blocoStatus        = document.getElementById('bloco-status');
    const btnSubmit          = document.getElementById('btn-submit-transacao');

    const filtrarContaDestino = () => {
        if (!selectContaOrigem || !selectContaDestino) return;
        const origemId = selectContaOrigem.value;

        Array.from(selectContaDestino.options).forEach((opt) => {
            if (!opt.value) return;
            const mesmaConta = opt.value === origemId;
            opt.hidden   = mesmaConta;
            opt.disabled = mesmaConta;
            if (mesmaConta && selectContaDestino.value === origemId) {
                selectContaDestino.value = '';
            }
        });
    };

    const atualizarCamposTipo = () => {
        if (!selectTipo) return;
        const tipoSelecionado = selectTipo.value;
        const ehTransferencia = tipoSelecionado === 'transferencia';

        if (labelContaOrigem) {
            labelContaOrigem.textContent = ehTransferencia ? 'Conta de Origem' : 'Conta';
        }

        if (blocoContaDestino) {
            blocoContaDestino.classList.toggle('d-none', !ehTransferencia);
        }
        if (selectContaDestino) {
            selectContaDestino.required = ehTransferencia;
        }

        if (blocoCategoria) {
            blocoCategoria.classList.toggle('d-none', ehTransferencia);
        }
        if (selectCat) {
            selectCat.required = !ehTransferencia;
            selectCat.value    = '';
            Array.from(selectCat.options).forEach((opt) => {
                if (!opt.value) return;
                opt.hidden = opt.dataset.tipo !== tipoSelecionado;
            });
        }

        if (inputDescricao) {
            inputDescricao.required = !ehTransferencia;
            inputDescricao.placeholder = ehTransferencia
                ? 'Opcional (ex.: Reserva mensal)'
                : 'Ex.: Almoço, Salário, Combustível';
        }

        if (blocoStatus) {
            blocoStatus.classList.toggle('d-none', ehTransferencia);
        }

        if (btnSubmit) {
            btnSubmit.textContent = ehTransferencia
                ? 'Transferir Valor'
                : 'Registrar Lançamento';
        }

        filtrarContaDestino();
    };

    if (selectTipo) {
        selectTipo.addEventListener('change', atualizarCamposTipo);
        atualizarCamposTipo();
    }

    if (selectContaOrigem) {
        selectContaOrigem.addEventListener('change', filtrarContaDestino);
    }

    // Fecha automaticamente qualquer alerta flash com o atributo data-auto-dismiss
    document.querySelectorAll('.alert[data-auto-dismiss]').forEach((alerta) => {
        const tempo = parseInt(alerta.dataset.autoDismiss, 10) || 4000;
        setTimeout(() => {
            const instancia = bootstrap.Alert.getOrCreateInstance(alerta);
            instancia.close();
        }, tempo);
    });
});
</script>
</body>
</html>