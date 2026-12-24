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
$contas            = $contas ?? [];
$saldoTotal        = $saldoTotal ?? 0.0;
$categorias        = $categorias ?? [];
$transacoes        = $transacoes ?? [];
$cartoes           = $cartoes ?? [];
$chavesPix         = $chavesPix ?? [];
$comprasParceladas = $comprasParceladas ?? [];
$parcelasPendentes = $parcelasPendentes ?? [];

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

$rotulosTiposCartao = [
    'debito'  => 'Débito',
    'credito' => 'Crédito',
    'ambos'   => 'Débito / Crédito',
];

$inicialUsuario = mb_strtoupper(mb_substr((string) $nomeUsuario, 0, 1));

// Quantidade de cartões por conta (usa contas_id; se não vier na consulta, usa o nome da conta)
$cartoesPorConta = [];
foreach ($cartoes as $c) {
    $chave = isset($c['contas_id']) ? 'id:' . (int) $c['contas_id'] : 'nome:' . ($c['conta_nome'] ?? '');
    $cartoesPorConta[$chave] = ($cartoesPorConta[$chave] ?? 0) + 1;
}

// Chaves Pix agrupadas por conta (usa contas_id; se não vier na consulta, usa o nome da conta)
$chavesPorConta = [];
foreach ($chavesPix as $p) {
    $chave = isset($p['contas_id']) ? 'id:' . (int) $p['contas_id'] : 'nome:' . ($p['conta_nome'] ?? '');
    $chavesPorConta[$chave][] = $p;
}

// Limite utilizado por cartão (soma das parcelas pendentes)
$limiteUsadoPorCartao = [];
foreach ($parcelasPendentes as $pp) {
    $idC = (int) ($pp['cartoes_credito_id'] ?? 0);
    if ($idC > 0) {
        $limiteUsadoPorCartao[$idC] = ($limiteUsadoPorCartao[$idC] ?? 0.0) + (float) $pp['valor'];
    }
}

// Apenas cartões que aceitam crédito (para o select de nova compra parcelada)
$cartoesCredito = array_filter(
    $cartoes,
    static fn(array $c): bool => in_array($c['tipo'] ?? '', ['credito', 'ambos'], true)
);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0E3B36">
    <title>BankTech - Painel Financeiro</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="/css/dashboard.css" rel="stylesheet">
</head>
<body>

<!-- Ícones -->
<svg class="sprite" width="0" height="0" aria-hidden="true">
    <defs>
        <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11.5 12 4l9 7.5M5.5 10v9.5h13V10"/></symbol>
        <symbol id="i-wallet" viewBox="0 0 24 24"><path d="M4 7.5h14a2 2 0 0 1 2 2V18a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7.5Zm0 0V6a2 2 0 0 1 2-2h10M16 14h2"/></symbol>
        <symbol id="i-list" viewBox="0 0 24 24"><path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/></symbol>
        <symbol id="i-tag" viewBox="0 0 24 24"><path d="M3 12V4h8l9.5 9.5a1.5 1.5 0 0 1 0 2.1l-5.4 5.4a1.5 1.5 0 0 1-2.1 0L3 12Zm4.5-4.5h.01"/></symbol>
        <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="i-in" viewBox="0 0 24 24"><path d="M17 7 7 17M7 8v9h9"/></symbol>
        <symbol id="i-out" viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"/></symbol>
        <symbol id="i-swap" viewBox="0 0 24 24"><path d="M7 4 3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/></symbol>
        <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
        <symbol id="i-card" viewBox="0 0 24 24"><path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Zm0 3.5h18M7 15h3"/></symbol>
    </defs>
</svg>

<header class="topbar">
    <div class="page topbar-inner">
        <a class="brand" href="#resumo">
            <svg class="brand-mark" viewBox="0 0 28 28" aria-hidden="true">
                <rect width="28" height="28" rx="7" fill="#fff" fill-opacity=".14"/>
                <path d="M7 20V8h7a3.5 3.5 0 0 1 0 7H7m7 0h1.5a3 3 0 0 1 0 5H7" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            BankTech
        </a>

        <nav class="topnav" aria-label="Seções">
            <a href="#contas">Contas</a>
            <a href="#cartoes">Cartões</a>
            <a href="#parcelas">Parcelas</a>
            <a href="#lancamentos">Lançamentos</a>
            <a href="#categorias">Categorias</a>
        </nav>

        <div class="user-area">
            <span class="user-name">Olá, <strong><?= Seguranca::escapar($nomeUsuario) ?></strong></span>
            <span class="avatar d-sm-none" aria-hidden="true"><?= Seguranca::escapar($inicialUsuario) ?></span>
            <form action="/?rota=sair" method="POST" class="d-inline m-0">
                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                <button type="submit" class="btn-sair">Sair</button>
            </form>
        </div>
    </div>
</header>

<main class="page">

    <?php if ($erro !== null): ?>
        <div class="notice notice-erro alert alert-dismissible fade show" role="alert" data-auto-dismiss="6000">
            <span><?= Seguranca::escapar($erro) ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <?php if ($sucesso !== null): ?>
        <div class="notice notice-ok alert alert-dismissible fade show" role="alert" data-auto-dismiss="4000">
            <span><?= Seguranca::escapar($sucesso) ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <!-- Resumo Consolidado -->
    <section id="resumo" aria-label="Resumo">
        <div class="summary">
            <div>
                <div class="summary-label">Saldo Total Consolidado</div>
                <div class="summary-value <?= $saldoTotal < 0 ? 'is-negative' : '' ?>">
                    R$ <?= number_format($saldoTotal, 2, ',', '.') ?>
                </div>
                <div class="summary-sub"><?= count($contas) ?> conta(s) ativa(s)</div>
            </div>
            <div class="summary-stats">
                <div>
                    <div class="stat-value"><?= count($transacoes) ?></div>
                    <div class="stat-label">Lançamentos recentes</div>
                </div>
                <div>
                    <div class="stat-value"><?= count($categorias) ?></div>
                    <div class="stat-label">Categoria(s) ativa(s)</div>
                </div>
            </div>
        </div>
    </section>

    <!-- SEÇÃO 1: CONTAS BANCÁRIAS -->
    <section id="contas" class="section">
        <div class="row g-4">
            <!-- Listagem de Contas Ativas -->
            <div class="col-lg-8">
                <div class="section-head">
                    <h2>Minhas Contas</h2>
                    <button type="button" class="btn btn-pine btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sheetConta">
                        <svg class="ico ico-sm"><use href="#i-plus"/></svg> Nova conta
                    </button>
                </div>

                <div class="panel">
                    <?php if (empty($contas)): ?>
                        <div class="empty">
                            <svg viewBox="0 0 72 72" fill="none" stroke="#9FB0AA" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="10" y="20" width="52" height="38" rx="6"/>
                                <path d="M10 28V18a4 4 0 0 1 4-4h34M46 39h16v10H46a5 5 0 0 1 0-10Z"/>
                                <circle cx="50" cy="44" r="1" fill="#9FB0AA"/>
                            </svg>
                            <p>Você ainda não possui contas cadastradas. Use o formulário ao lado para adicionar sua primeira conta.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($contas as $conta): ?>
                            <?php
                                $idConta        = (int) $conta['id'];
                                $saldoAtual     = (float) $conta['saldo_atual'];
                                $tipoTexto      = $rotulosTipos[$conta['tipo']] ?? $conta['tipo'];
                                $qtdCartoes     = $cartoesPorConta['id:' . $idConta]
                                    ?? $cartoesPorConta['nome:' . $conta['nome_banco']]
                                    ?? 0;
                                $chavesConta    = $chavesPorConta['id:' . $idConta]
                                    ?? $chavesPorConta['nome:' . $conta['nome_banco']]
                                    ?? [];
                            ?>
                            <div class="item acc">
                                <div>
                                    <div class="item-title"><?= Seguranca::escapar($conta['nome_banco']) ?></div>
                                </div>
                                <div class="money acc-money <?= $saldoAtual < 0 ? 'neg' : 'pos' ?>">
                                    R$ <?= number_format($saldoAtual, 2, ',', '.') ?>
                                </div>

                                <div class="item-meta d-flex flex-wrap align-items-center gap-2">
                                    <span class="tag"><?= Seguranca::escapar($tipoTexto) ?></span>
                                    <?php if ($qtdCartoes > 0): ?>
                                        <a href="#cartoes" class="card-link"
                                           title="Ver cartões desta conta"
                                           aria-label="<?= $qtdCartoes ?> cartão(ões) vinculado(s). Ir para Cartões">
                                            <svg class="ico ico-sm"><use href="#i-card"/></svg><?= $qtdCartoes ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div></div>

                                <div class="acc-pix">
                                    <span class="acc-pix-label">Chaves Pix</span>
                                    <ul class="pix-list">
                                        <?php foreach ($chavesConta as $pix): ?>
                                            <?php
                                                $idPix       = (int) $pix['id'];
                                                $tipoPixRot  = $rotulosTiposChavePix[$pix['tipo_chave']] ?? $pix['tipo_chave'];
                                                $chavePixFmt = ValidadorPix::formatarParaExibicao($pix['chave'], $pix['tipo_chave']);
                                            ?>
                                            <li class="pix-chip">
                                                <span class="pix-chip-tipo"><?= Seguranca::escapar($tipoPixRot) ?></span>
                                                <span class="pix-chip-chave"><?= Seguranca::escapar($chavePixFmt) ?></span>
                                                <form action="/?rota=pix_excluir" method="POST" data-confirm="Excluir esta chave Pix?">
                                                    <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                                    <input type="hidden" name="chave_pix_id" value="<?= $idPix ?>">
                                                    <button type="submit" class="pix-remove" aria-label="Excluir chave Pix <?= Seguranca::escapar($chavePixFmt) ?>">
                                                        <svg class="ico ico-sm"><use href="#i-x"/></svg>
                                                    </button>
                                                </form>
                                            </li>
                                        <?php endforeach; ?>

                                        <li>
                                            <button type="button" class="pix-add" data-bs-toggle="modal" data-bs-target="#modalPix<?= $idConta ?>">
                                                <svg class="ico ico-sm"><use href="#i-plus"/></svg> Chave
                                            </button>
                                        </li>
                                    </ul>
                                </div>

                                <div class="item-actions">
                                    <button
                                        type="button"
                                        class="btn btn-quiet btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditarConta<?= $idConta ?>"
                                    >
                                        Editar
                                    </button>

                                    <form action="/?rota=conta_arquivar" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                        <input type="hidden" name="conta_id" value="<?= $idConta ?>">
                                        <button type="submit" class="btn btn-quiet-out btn-sm">Arquivar</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Formulário de Nova Conta -->
            <div class="col-lg-4">
                <div class="sticky-lg-col">
                    <div class="sheet offcanvas-lg offcanvas-bottom" tabindex="-1" id="sheetConta" aria-labelledby="sheetContaTitulo">
                        <div class="offcanvas-header">
                            <h5 class="offcanvas-title" id="sheetContaTitulo">Nova Conta Bancária</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sheetConta" aria-label="Fechar"></button>
                        </div>
                        <div class="offcanvas-body sheet-body">
                            <h3 class="panel-title d-none d-lg-block">Nova Conta Bancária</h3>

                            <form action="/?rota=conta_criar" method="POST" autocomplete="off">
                                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                                <div class="mb-3">
                                    <label for="nome_banco" class="form-label">Banco ou Nome da Conta</label>
                                    <input type="text" class="form-control" id="nome_banco" name="nome_banco" placeholder="Ex.: Nubank, Itaú, Carteira" maxlength="150" required>
                                </div>

                                <div class="mb-3">
                                    <label for="tipo" class="form-label">Tipo de Conta</label>
                                    <select class="form-select" id="tipo" name="tipo" required>
                                        <option value="corrente">Conta Corrente</option>
                                        <option value="poupanca">Poupança</option>
                                        <option value="carteira">Carteira / Espécie</option>
                                        <option value="investimento">Investimento</option>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label for="saldo_inicial" class="form-label">Saldo Inicial (R$)</label>
                                    <input type="text" class="form-control" id="saldo_inicial" name="saldo_inicial" placeholder="0,00" value="0,00" inputmode="decimal">
                                </div>

                                <button type="submit" class="btn btn-pine btn-lg-touch w-100">Cadastrar Conta</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modais de edição de conta -->
        <?php foreach ($contas as $conta): ?>
            <?php
                $idConta = (int) $conta['id'];
            ?>
            <div class="modal fade" id="modalEditarConta<?= $idConta ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
                    <div class="modal-content">
                        <form action="/?rota=conta_editar" method="POST" autocomplete="off" class="d-flex flex-column h-100">
                            <div class="modal-header">
                                <h5 class="modal-title">Editar Conta</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                <input type="hidden" name="conta_id" value="<?= $idConta ?>">

                                <div class="mb-3">
                                    <label class="form-label">Banco ou Nome da Conta</label>
                                    <input type="text" class="form-control" name="nome_banco" value="<?= Seguranca::escapar($conta['nome_banco']) ?>" maxlength="150" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Tipo de Conta</label>
                                    <select class="form-select" name="tipo" required>
                                        <?php foreach ($rotulosTipos as $valorTipo => $labelTipo): ?>
                                            <option value="<?= Seguranca::escapar($valorTipo) ?>" <?= $conta['tipo'] === $valorTipo ? 'selected' : '' ?>>
                                                <?= Seguranca::escapar($labelTipo) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                            </div>
                            <div class="modal-footer mt-auto">
                                <button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-pine">Salvar Alterações</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Modal de nova chave Pix da conta -->
            <div class="modal fade" id="modalPix<?= $idConta ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form action="/?rota=pix_criar" method="POST" autocomplete="off">
                            <div class="modal-header">
                                <h5 class="modal-title">Nova chave Pix <span class="optional">· <?= Seguranca::escapar($conta['nome_banco']) ?></span></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                <input type="hidden" name="contas_id" value="<?= $idConta ?>">

                                <div data-pix-group>
                                    <label for="pix_chave_<?= $idConta ?>" class="form-label">Chave Pix</label>
                                    <div class="input-group">
                                        <select class="form-select" name="tipo_chave" data-pix-tipo aria-label="Tipo de chave Pix" required>
                                            <?php foreach ($rotulosTiposChavePix as $valorChave => $labelChave): ?>
                                                <option value="<?= Seguranca::escapar($valorChave) ?>"><?= Seguranca::escapar($labelChave) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="text" class="form-control" id="pix_chave_<?= $idConta ?>" name="chave" data-pix-input placeholder="Digite a chave Pix" maxlength="150" required>
                                    </div>
                                    <div class="form-text text-warning-emphasis d-none" data-pix-aviso>
                                        Estes 11 dígitos são válidos como CPF e Celular. Selecione o tipo ao lado para confirmar.
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-pine">Cadastrar chave</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- SEÇÃO 2: CARTÕES -->
    <section id="cartoes" class="section">
        <div class="row g-4">
            <!-- Listagem de Cartões Ativos -->
            <div class="col-lg-8">
                <div class="section-head">
                    <h2>Meus Cartões</h2>
                    <button type="button" class="btn btn-pine btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sheetCartao">
                        <svg class="ico ico-sm"><use href="#i-plus"/></svg> Novo cartão
                    </button>
                </div>

                <div class="panel">
                    <?php if (empty($cartoes)): ?>
                        <div class="empty">
                            <svg viewBox="0 0 72 72" fill="none" stroke="#9FB0AA" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="10" y="18" width="52" height="36" rx="6"/>
                                <path d="M10 29h52M20 42h12"/>
                            </svg>
                            <p>Nenhum cartão cadastrado ainda. Use o formulário ao lado para vincular seus cartões de débito ou crédito às suas contas.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($cartoes as $cartao): ?>
                            <?php
                                $idCartao        = (int) $cartao['id'];
                                $tipoCartao      = (string) $cartao['tipo'];
                                $tipoCartaoLabel = $rotulosTiposCartao[$tipoCartao] ?? $tipoCartao;
                                $temCredito      = in_array($tipoCartao, ['credito', 'ambos'], true);
                                $classeTagTipo   = match ($tipoCartao) {
                                    'credito' => 'tag-brand',
                                    'ambos'   => 'tag-in',
                                    default   => '',
                                };

                                $limiteTotal   = $cartao['limite_total'] !== null ? (float) $cartao['limite_total'] : null;
                                $temLimite     = $limiteTotal !== null && $limiteTotal > 0;
                                $diaFechamento = !empty($cartao['dia_fechamento']) ? (int) $cartao['dia_fechamento'] : null;
                                $diaVencimento = !empty($cartao['dia_vencimento']) ? (int) $cartao['dia_vencimento'] : null;

                                $limiteUsado = $limiteUsadoPorCartao[$idCartao] ?? (isset($cartao['limite_utilizado']) ? (float) $cartao['limite_utilizado'] : null);
                                $faturaAtual = isset($cartao['fatura_atual']) ? (float) $cartao['fatura_atual'] : null;
                                $qtdCompras  = isset($cartao['qtd_compras']) ? (int) $cartao['qtd_compras'] : null;

                                $mostrarUso = $temLimite && $limiteUsado !== null;
                                if ($mostrarUso) {
                                    $pctUso     = min(100.0, max(0.0, $limiteUsado / $limiteTotal * 100));
                                    $disponivel = max(0.0, $limiteTotal - $limiteUsado);
                                    $estadoUso  = $pctUso >= 90 ? 'is-danger' : ($pctUso >= 70 ? 'is-warn' : '');
                                }
                            ?>
                            <div class="item acc">
                                <div>
                                    <div class="item-title">
                                        <?= Seguranca::escapar($cartao['nome_cartao']) ?>
                                        <span class="optional ms-1">•••• <?= Seguranca::escapar($cartao['ultimos_digitos']) ?></span>
                                    </div>
                                </div>

                                <div class="money acc-money">
                                    <?php if ($temLimite): ?>
                                        Limite: R$ <?= number_format($limiteTotal, 2, ',', '.') ?>
                                    <?php elseif ($temCredito): ?>
                                        <span class="optional">Sem limite</span>
                                    <?php endif; ?>
                                </div>

                                <div class="item-meta d-flex flex-wrap align-items-center gap-2">
                                    <span class="tag <?= $classeTagTipo ?>"><?= Seguranca::escapar($tipoCartaoLabel) ?></span>
                                    <span><?= Seguranca::escapar($cartao['conta_nome']) ?></span>
                                </div>
                                <div></div>

                                <?php if ($mostrarUso): ?>
                                    <div class="card-limit">
                                        <div class="card-limit-head">
                                            <span>Usado <strong>R$ <?= number_format($limiteUsado, 2, ',', '.') ?></strong></span>
                                            <span>Disponível <strong>R$ <?= number_format($disponivel, 2, ',', '.') ?></strong></span>
                                        </div>
                                        <progress class="limit-bar <?= $estadoUso ?>" max="100" value="<?= round($pctUso, 1) ?>" aria-label="Limite utilizado"><?= round($pctUso) ?>%</progress>
                                    </div>
                                <?php endif; ?>

                                <?php if ($temCredito || $faturaAtual !== null || $qtdCompras !== null): ?>
                                    <div class="card-info">
                                        <dl class="kv-grid">
                                            <?php if ($temCredito): ?>
                                                <div class="kv">
                                                    <dt>Fechamento da fatura</dt>
                                                    <dd><?= $diaFechamento !== null ? 'Dia ' . $diaFechamento : '<span class="optional">Não informado</span>' ?></dd>
                                                </div>
                                                <div class="kv">
                                                    <dt>Vencimento da fatura</dt>
                                                    <dd><?= $diaVencimento !== null ? 'Dia ' . $diaVencimento : '<span class="optional">Não informado</span>' ?></dd>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($faturaAtual !== null): ?>
                                                <div class="kv">
                                                    <dt>Fatura atual</dt>
                                                    <dd>R$ <?= number_format($faturaAtual, 2, ',', '.') ?></dd>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($qtdCompras !== null): ?>
                                                <div class="kv">
                                                    <dt>Compras na fatura</dt>
                                                    <dd><?= $qtdCompras ?></dd>
                                                </div>
                                            <?php endif; ?>
                                        </dl>
                                    </div>
                                <?php endif; ?>

                                <div class="item-actions">
                                    <button type="button"
                                            class="btn btn-quiet btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalLimiteCartao<?= $idCartao ?>">
                                        Configurar
                                    </button>

                                    <form action="/?rota=cartao_arquivar" method="POST"
                                          data-confirm="Arquivar este cartão?">
                                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                        <input type="hidden" name="cartao_id" value="<?= $idCartao ?>">
                                        <button type="submit" class="btn btn-quiet-out btn-sm">Arquivar</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Formulário de Novo Cartão -->
            <div class="col-lg-4">
                <div class="sticky-lg-col">
                    <div class="sheet offcanvas-lg offcanvas-bottom" tabindex="-1" id="sheetCartao" aria-labelledby="sheetCartaoTitulo">
                        <div class="offcanvas-header">
                            <h5 class="offcanvas-title" id="sheetCartaoTitulo">Novo Cartão</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sheetCartao" aria-label="Fechar"></button>
                        </div>
                        <div class="offcanvas-body sheet-body">
                            <h3 class="panel-title d-none d-lg-block">Novo Cartão</h3>

                            <form action="/?rota=cartao_criar" method="POST" autocomplete="off">
                                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                                <div class="mb-3">
                                    <label for="cartao_contas_id" class="form-label">Conta Vinculada</label>
                                    <select class="form-select" id="cartao_contas_id" name="contas_id" required>
                                        <option value="">Selecione uma conta...</option>
                                        <?php foreach ($contas as $conta): ?>
                                            <option value="<?= (int) $conta['id'] ?>">
                                                <?= Seguranca::escapar($conta['nome_banco']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="cartao_tipo" class="form-label">Tipo do Cartão</label>
                                    <select class="form-select" id="cartao_tipo" name="tipo" required>
                                        <option value="debito">Débito</option>
                                        <option value="credito">Crédito</option>
                                        <option value="ambos">Ambos (Débito e Crédito)</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="nome_cartao" class="form-label">Nome no Cartão</label>
                                    <input type="text" class="form-control" id="nome_cartao" name="nome_cartao" placeholder="Ex.: Hugo Ferraz" maxlength="100" required>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-5">
                                        <label for="ultimos_digitos" class="form-label">4 dígitos finais</label>
                                        <input type="text" class="form-control" id="ultimos_digitos" name="ultimos_digitos" placeholder="1234" maxlength="4" inputmode="numeric" pattern="\d{4}" required>
                                    </div>
                                    <div class="col-7">
                                        <label for="limite_total" class="form-label">Limite <span class="optional">(opcional)</span></label>
                                        <input type="text" class="form-control" id="limite_total" name="limite_total" placeholder="0,00" inputmode="decimal">
                                    </div>
                                </div>
                                <div class="row g-3 mb-4">
                                    <div class="col-6">
                                        <label for="dia_fechamento" class="form-label">Dia de fechamento <span class="optional">(opc.)</span></label>
                                        <input type="number" class="form-control" id="dia_fechamento" name="dia_fechamento" min="1" max="31" placeholder="Ex.: 25" inputmode="numeric">
                                    </div>
                                    <div class="col-6">
                                        <label for="dia_vencimento" class="form-label">Dia de vencimento <span class="optional">(opc.)</span></label>
                                        <input type="number" class="form-control" id="dia_vencimento" name="dia_vencimento" min="1" max="31" placeholder="Ex.: 5" inputmode="numeric">
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-pine btn-lg-touch w-100">Cadastrar Cartão</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modais de configuração dos cartões -->
        <?php foreach ($cartoes as $cartao): ?>
            <?php
                $idCartao    = (int) $cartao['id'];
                $limiteTotal = $cartao['limite_total'] !== null ? (float) $cartao['limite_total'] : null;
            ?>
            <div class="modal fade" id="modalLimiteCartao<?= $idCartao ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form action="/?rota=cartao_atualizar_configuracao" method="POST" autocomplete="off">
                            <div class="modal-header">
                                <h5 class="modal-title">
                                    Configurar cartão <span class="optional">· <?= Seguranca::escapar($cartao['nome_cartao']) ?> •••• <?= Seguranca::escapar($cartao['ultimos_digitos']) ?></span>
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                <input type="hidden" name="cartao_id" value="<?= $idCartao ?>">

                                <div class="mb-3">
                                    <label for="limite_cartao_<?= $idCartao ?>" class="form-label">
                                        Limite total <span class="optional">(deixe vazio para sem limite)</span>
                                    </label>
                                    <input type="text"
                                           class="form-control"
                                           id="limite_cartao_<?= $idCartao ?>"
                                           name="limite_total"
                                           inputmode="decimal"
                                           placeholder="0,00"
                                           value="<?= $limiteTotal !== null ? number_format($limiteTotal, 2, ',', '.') : '' ?>">
                                </div>

                                <div class="row g-3">
                                    <div class="col-6">
                                        <label for="fechamento_cartao_<?= $idCartao ?>" class="form-label">
                                            Dia de fechamento <span class="optional">(opcional)</span>
                                        </label>
                                        <input type="number"
                                               class="form-control"
                                               id="fechamento_cartao_<?= $idCartao ?>"
                                               name="dia_fechamento"
                                               min="1"
                                               max="31"
                                               inputmode="numeric"
                                               placeholder="Ex.: 25"
                                               value="<?= !empty($cartao['dia_fechamento']) ? (int) $cartao['dia_fechamento'] : '' ?>">
                                    </div>
                                    <div class="col-6">
                                        <label for="vencimento_cartao_<?= $idCartao ?>" class="form-label">
                                            Dia de vencimento <span class="optional">(opcional)</span>
                                        </label>
                                        <input type="number"
                                               class="form-control"
                                               id="vencimento_cartao_<?= $idCartao ?>"
                                               name="dia_vencimento"
                                               min="1"
                                               max="31"
                                               inputmode="numeric"
                                               placeholder="Ex.: 5"
                                               value="<?= !empty($cartao['dia_vencimento']) ? (int) $cartao['dia_vencimento'] : '' ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-pine">Salvar alterações</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- SEÇÃO 3: COMPRAS PARCELADAS E PARCELAS PENDENTES -->
    <section id="parcelas" class="section">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="section-head">
                    <h2>Compras Parceladas</h2>
                    <button type="button" class="btn btn-pine btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sheetParcela">
                        <svg class="ico ico-sm"><use href="#i-plus"/></svg> Nova compra
                    </button>
                </div>

                <!-- Parcelas pendentes -->
                <div class="panel mb-4">
                    <h3 class="panel-title">Parcelas Pendentes</h3>
                    <?php if (empty($parcelasPendentes)): ?>
                        <div class="empty">
                            <p>Nenhuma parcela pendente no momento.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($parcelasPendentes as $parcela): ?>
                            <?php $idParcela = (int) $parcela['id']; ?>
                            <div class="item tx">
                                <span class="tx-mark is-out" aria-hidden="true">
                                    <svg class="ico"><use href="#i-card"/></svg>
                                </span>

                                <div class="item-title">
                                    <?= Seguranca::escapar($parcela['compra_descricao']) ?>
                                    <span class="optional ms-1">(<?= (int) $parcela['numero_parcela'] ?>/<?= (int) $parcela['qtd_parcelas'] ?>)</span>
                                </div>

                                <div class="tx-money money neg">
                                    - R$ <?= number_format((float) $parcela['valor'], 2, ',', '.') ?>
                                </div>

                                <div class="item-meta tx-meta">
                                    <span class="tag tag-brand">
                                        <?= Seguranca::escapar($parcela['nome_cartao'] ?? 'Cartão') ?>
                                        <?= !empty($parcela['ultimos_digitos']) ? '•••• ' . Seguranca::escapar($parcela['ultimos_digitos']) : '' ?>
                                    </span>
                                    <span>Vence <?= date('d/m/Y', strtotime($parcela['data_vencimento'])) ?></span>
                                </div>

                                <div class="tx-status">
                                    <span class="tag tag-warn">Pendente</span>
                                </div>

                                <div class="item-actions">
                                    <form action="/?rota=parcela_pagar" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                        <input type="hidden" name="parcela_id" value="<?= $idParcela ?>">
                                        <button type="submit" class="btn btn-quiet-in btn-sm">Pagar</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Resumo das compras parceladas -->
                <div class="panel">
                    <h3 class="panel-title">Compras Registradas</h3>
                    <?php if (empty($comprasParceladas)): ?>
                        <div class="empty">
                            <p>Nenhuma compra parcelada cadastrada. Use o formulário ao lado para lançar sua primeira compra no cartão.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($comprasParceladas as $compra): ?>
                            <?php
                                $idCompra       = (int) $compra['id'];
                                $pagas          = (int) ($compra['parcelas_pagas'] ?? 0);
                                $totalParcelas  = (int) ($compra['qtd_parcelas'] ?? 1);
                                $saldoRestante  = (float) ($compra['saldo_restante'] ?? 0.0);
                            ?>
                            <div class="item acc">
                                <div>
                                    <div class="item-title"><?= Seguranca::escapar($compra['descricao']) ?></div>
                                </div>

                                <div class="money acc-money neg">
                                    R$ <?= number_format((float) $compra['valor_total'], 2, ',', '.') ?>
                                </div>

                                <div class="item-meta d-flex flex-wrap align-items-center gap-2">
                                    <span class="tag tag-brand">
                                        <?= Seguranca::escapar($compra['nome_cartao'] ?? 'Cartão') ?>
                                        <?= !empty($compra['ultimos_digitos']) ? '•••• ' . Seguranca::escapar($compra['ultimos_digitos']) : '' ?>
                                    </span>
                                    <?php if (!empty($compra['categoria_nome'])): ?>
                                        <span class="tag"><?= Seguranca::escapar($compra['categoria_nome']) ?></span>
                                    <?php endif; ?>
                                    <span><?= date('d/m/Y', strtotime($compra['data_compra'])) ?></span>
                                    <span><?= $pagas ?>/<?= $totalParcelas ?> paga(s)</span>
                                    <span>Restante: R$ <?= number_format($saldoRestante, 2, ',', '.') ?></span>
                                </div>
                                <div></div>

                                <div class="item-actions">
                                    <form action="/?rota=compra_parcelada_excluir" method="POST"
                                          data-confirm="Excluir esta compra parcelada e todas as suas parcelas?">
                                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                        <input type="hidden" name="compra_id" value="<?= $idCompra ?>">
                                        <button type="submit" class="btn btn-quiet-out btn-sm">Excluir</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Formulário de Nova Compra Parcelada -->
            <div class="col-lg-4">
                <div class="sticky-lg-col">
                    <div class="sheet offcanvas-lg offcanvas-bottom" tabindex="-1" id="sheetParcela" aria-labelledby="sheetParcelaTitulo">
                        <div class="offcanvas-header">
                            <h5 class="offcanvas-title" id="sheetParcelaTitulo">Nova Compra Parcelada</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sheetParcela" aria-label="Fechar"></button>
                        </div>
                        <div class="offcanvas-body sheet-body">
                            <h3 class="panel-title d-none d-lg-block">Nova Compra Parcelada</h3>

                            <form action="/?rota=compra_parcelada_criar" method="POST" autocomplete="off">
                                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                                <div class="mb-3">
                                    <label for="parcela_cartao_id" class="form-label">Cartão de Crédito</label>
                                    <select class="form-select" id="parcela_cartao_id" name="cartoes_credito_id" required>
                                        <option value="">Selecione um cartão...</option>
                                        <?php foreach ($cartoesCredito as $cartao): ?>
                                            <option value="<?= (int) $cartao['id'] ?>">
                                                <?= Seguranca::escapar($cartao['nome_cartao']) ?> •••• <?= Seguranca::escapar($cartao['ultimos_digitos']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="parcela_categoria_id" class="form-label">Categoria <span class="optional">(opcional)</span></label>
                                    <select class="form-select" id="parcela_categoria_id" name="categorias_id">
                                        <option value="">Sem categoria</option>
                                        <?php foreach ($categorias as $cat): ?>
                                            <?php if ($cat['tipo'] === 'despesa'): ?>
                                                <option value="<?= (int) $cat['id'] ?>">
                                                    <?= Seguranca::escapar($cat['descricao']) ?>
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="parcela_descricao" class="form-label">Descrição</label>
                                    <input type="text" class="form-control" id="parcela_descricao" name="descricao" placeholder="Ex.: Notebook, Geladeira, Curso" maxlength="150" required>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-7">
                                        <label for="parcela_valor_total" class="form-label">Valor Total (R$)</label>
                                        <input type="text" class="form-control" id="parcela_valor_total" name="valor_total" placeholder="0,00" inputmode="decimal" required>
                                    </div>
                                    <div class="col-5">
                                        <label for="parcela_qtd" class="form-label">Parcelas</label>
                                        <input type="number" class="form-control" id="parcela_qtd" name="qtd_parcelas" min="1" max="120" value="2" inputmode="numeric" required>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="parcela_data_compra" class="form-label">Data da Compra</label>
                                    <input type="date" class="form-control" id="parcela_data_compra" name="data_compra" value="<?= $hojeIso ?>" required>
                                </div>

                                <button type="submit" class="btn btn-pine btn-lg-touch w-100">Registrar Compra</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SEÇÃO 4: LANÇAMENTOS (RECEITAS, DESPESAS E TRANSFERÊNCIAS) -->
    <section id="lancamentos" class="section">
        <div class="row g-4">
            <!-- Listagem de Lançamentos Recentes -->
            <div class="col-lg-8">
                <div class="section-head">
                    <h2>Últimos Lançamentos</h2>
                    <button type="button" class="btn btn-pine btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sheetLancamento">
                        <svg class="ico ico-sm"><use href="#i-plus"/></svg> Novo
                    </button>
                </div>

                <div class="panel">
                    <?php if (empty($transacoes)): ?>
                        <div class="empty">
                            <svg viewBox="0 0 72 72" fill="none" stroke="#9FB0AA" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="14" y="10" width="44" height="52" rx="6"/>
                                <path d="M24 24h24M24 34h24M24 44h14"/>
                            </svg>
                            <p>Nenhum lançamento registrado ainda. Cadastre suas categorias abaixo e faça sua primeira movimentação ao lado.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($transacoes as $t): ?>
                            <?php
                                $idTransacao            = (int) $t['id'];
                                $ehTransferenciaSaida   = $t['tipo'] === 'transferencia_saida';
                                $ehTransferenciaEntrada = $t['tipo'] === 'transferencia_entrada';
                                $ehReceita              = $t['tipo'] === 'receita';
                                $ehEntrada              = $ehReceita || $ehTransferenciaEntrada;
                                $ehTransferencia        = $ehTransferenciaSaida || $ehTransferenciaEntrada;
                                $valorT                 = (float) $t['valor'];

                                $classeMarca = $ehTransferencia ? 'is-transfer' : ($ehReceita ? 'is-in' : 'is-out');
                                $iconeMarca  = $ehTransferencia ? 'i-swap' : ($ehReceita ? 'i-in' : 'i-out');
                            ?>
                            <div class="item tx">
                                <span class="tx-mark <?= $classeMarca ?>" aria-hidden="true">
                                    <svg class="ico"><use href="#<?= $iconeMarca ?>"/></svg>
                                </span>

                                <div class="item-title"><?= Seguranca::escapar($t['descricao']) ?></div>

                                <div class="tx-money money <?= $ehEntrada ? 'pos' : 'neg' ?>">
                                    <?= $ehEntrada ? '+' : '-' ?> R$ <?= number_format($valorT, 2, ',', '.') ?>
                                </div>

                                <div class="item-meta tx-meta">
                                    <?php if ($ehTransferenciaSaida): ?>
                                        <span class="tag">Transf. Saída</span>
                                    <?php elseif ($ehTransferenciaEntrada): ?>
                                        <span class="tag tag-brand">Transf. Entrada</span>
                                    <?php else: ?>
                                        <span class="tag"><?= Seguranca::escapar($t['categoria_nome'] ?? '—') ?></span>
                                    <?php endif; ?>
                                    <span><?= Seguranca::escapar($t['conta_nome']) ?></span>
                                    <span><?= date('d/m/Y', strtotime($t['data_competencia'])) ?></span>
                                </div>

                                <div class="tx-status">
                                    <?php if ($t['status'] === 'pago'): ?>
                                        <span class="tag tag-in">Pago</span>
                                    <?php else: ?>
                                        <span class="tag tag-warn">Pendente</span>
                                    <?php endif; ?>
                                </div>

                                <div class="item-actions">
                                    <?php if ($t['status'] === 'pendente'): ?>
                                        <form action="/?rota=transacao_efetivar" method="POST">
                                            <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                            <input type="hidden" name="transacao_id" value="<?= $idTransacao ?>">
                                            <button type="submit" class="btn btn-quiet-in btn-sm">Pagar</button>
                                        </form>
                                    <?php endif; ?>

                                    <form action="/?rota=transacao_excluir" method="POST"
                                          data-confirm="Excluir este lançamento? Se já estiver pago, o valor será estornado na conta.">
                                        <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                        <input type="hidden" name="transacao_id" value="<?= $idTransacao ?>">
                                        <button type="submit" class="btn btn-quiet-out btn-sm">Excluir</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Formulário de Novo Lançamento -->
            <div class="col-lg-4">
                <div class="sticky-lg-col">
                    <div class="sheet offcanvas-lg offcanvas-bottom" tabindex="-1" id="sheetLancamento" aria-labelledby="sheetLancamentoTitulo">
                        <div class="offcanvas-header">
                            <h5 class="offcanvas-title" id="sheetLancamentoTitulo">Novo Lançamento</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sheetLancamento" aria-label="Fechar"></button>
                        </div>
                        <div class="offcanvas-body sheet-body">
                            <h3 class="panel-title d-none d-lg-block">Novo Lançamento</h3>

                            <form action="/?rota=transacao_criar" method="POST" autocomplete="off">
                                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                                <div class="mb-3">
                                    <label for="tipo_transacao" class="form-label">Tipo</label>
                                    <select class="form-select" id="tipo_transacao" name="tipo" required>
                                        <option value="despesa">Despesa (-)</option>
                                        <option value="receita">Receita (+)</option>
                                        <option value="transferencia">Transferência entre contas (⇄)</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="contas_id" class="form-label" id="label_conta_origem">Conta</label>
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
                                    <label for="conta_destino_id" class="form-label">Conta de Destino</label>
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
                                    <label for="categorias_id" class="form-label">Categoria</label>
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
                                    <label for="descricao_transacao" class="form-label">Descrição</label>
                                    <input type="text" class="form-control" id="descricao_transacao" name="descricao" placeholder="Ex.: Almoço, Salário, Combustível" maxlength="150" required>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-6">
                                        <label for="valor_transacao" class="form-label">Valor (R$)</label>
                                        <input type="text" class="form-control" id="valor_transacao" name="valor" placeholder="0,00" inputmode="decimal" required>
                                    </div>
                                    <div class="col-6">
                                        <label for="data_competencia" class="form-label">Data</label>
                                        <input type="date" class="form-control" id="data_competencia" name="data_competencia" value="<?= $hojeIso ?>" required>
                                    </div>
                                </div>

                                <div class="mb-4" id="bloco-status">
                                    <label for="status_transacao" class="form-label">Situação</label>
                                    <select class="form-select" id="status_transacao" name="status" required>
                                        <option value="pago">Pago / Recebido</option>
                                        <option value="pendente">Pendente / Agendado</option>
                                    </select>
                                </div>

                                <button type="submit" class="btn btn-pine btn-lg-touch w-100" id="btn-submit-transacao">Registrar Lançamento</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SEÇÃO 5: CATEGORIAS -->
    <section id="categorias" class="section">
        <div class="row g-4">
            <!-- Listagem de Categorias Ativas -->
            <div class="col-lg-8">
                <div class="section-head">
                    <h2>Minhas Categorias</h2>
                    <button type="button" class="btn btn-pine btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sheetCategoria">
                        <svg class="ico ico-sm"><use href="#i-plus"/></svg> Nova
                    </button>
                </div>

                <div class="panel">
                    <?php if (empty($categorias)): ?>
                        <div class="empty">
                            <svg viewBox="0 0 72 72" fill="none" stroke="#9FB0AA" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 36V14h22l26 26a4 4 0 0 1 0 5.6L45.600 60a4 4 0 0 1-5.600 0L12 36Z"/>
                                <circle cx="24" cy="26" r="2" fill="#9FB0AA"/>
                            </svg>
                            <p>Nenhuma categoria cadastrada. Toque em <strong>+ Gerar Padrão</strong> para criar categorias iniciais automaticamente.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($categorias as $cat): ?>
                            <div class="item cat">
                                <span class="cat-dot <?= $cat['tipo'] === 'receita' ? 'is-in' : 'is-out' ?>" aria-hidden="true"></span>
                                <span class="item-title"><?= Seguranca::escapar($cat['descricao']) ?></span>
                                <?php if ($cat['tipo'] === 'receita'): ?>
                                    <span class="tag tag-in">Receita</span>
                                <?php else: ?>
                                    <span class="tag tag-out">Despesa</span>
                                <?php endif; ?>
                                <form action="/?rota=categoria_arquivar" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                    <input type="hidden" name="categoria_id" value="<?= (int) $cat['id'] ?>">
                                    <button type="submit" class="btn btn-quiet-out btn-sm">Arquivar</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Formulário de Nova Categoria -->
            <div class="col-lg-4">
                <div class="sticky-lg-col">
                    <div class="sheet offcanvas-lg offcanvas-bottom" tabindex="-1" id="sheetCategoria" aria-labelledby="sheetCategoriaTitulo">
                        <div class="offcanvas-header">
                            <h5 class="offcanvas-title" id="sheetCategoriaTitulo">Nova Categoria</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sheetCategoria" aria-label="Fechar"></button>
                        </div>
                        <div class="offcanvas-body sheet-body">
                            <div class="sheet-actions">
                                <h3 class="panel-title d-none d-lg-block">Nova Categoria</h3>
                                <form action="/?rota=categoria_padrao" method="POST" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">
                                    <button type="submit" class="btn btn-quiet btn-sm">+ Gerar Padrão</button>
                                </form>
                            </div>

                            <form action="/?rota=categoria_criar" method="POST" autocomplete="off">
                                <input type="hidden" name="csrf_token" value="<?= Seguranca::escapar($tokenCsrf) ?>">

                                <div class="mb-3">
                                    <label for="descricao_categoria" class="form-label">Nome da Categoria</label>
                                    <input type="text" class="form-control" id="descricao_categoria" name="descricao" placeholder="Ex.: Alimentação, Salário" maxlength="100" required>
                                </div>

                                <div class="mb-4">
                                    <label for="tipo_categoria" class="form-label">Tipo</label>
                                    <select class="form-select" id="tipo_categoria" name="tipo" required>
                                        <option value="despesa">Despesa</option>
                                        <option value="receita">Receita</option>
                                    </select>
                                </div>

                                <button type="submit" class="btn btn-pine btn-lg-touch w-100">Cadastrar Categoria</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <p class="foot">BankTech</p>
</main>

<!-- Navegação inferior (mobile) -->
<nav class="tabbar d-lg-none" aria-label="Navegação principal">
    <div class="tabbar-inner">
        <a class="tab" href="#resumo">
            <svg class="ico"><use href="#i-home"/></svg>
            Início
        </a>
        <a class="tab" href="#contas">
            <svg class="ico"><use href="#i-wallet"/></svg>
            Contas
        </a>
        <button type="button" class="tab tab-add" data-bs-toggle="offcanvas" data-bs-target="#sheetLancamento" aria-label="Novo lançamento">
            <span class="tab-add-btn"><svg class="ico"><use href="#i-plus"/></svg></span>
        </button>
        <a class="tab" href="#lancamentos">
            <svg class="ico"><use href="#i-list"/></svg>
            Lançamentos
        </a>
        <a class="tab" href="#categorias">
            <svg class="ico"><use href="#i-tag"/></svg>
            Categorias
        </a>
    </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/pix-mask.js"></script>
<script src="/js/dashboard.js"></script>
</body>
</html>