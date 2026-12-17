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

    // Confirmação de exclusão sem usar onsubmit inline
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    // Fecha automaticamente qualquer alerta flash com o atributo data-auto-dismiss
    document.querySelectorAll('.alert[data-auto-dismiss]').forEach((alerta) => {
        const tempo = parseInt(alerta.dataset.autoDismiss, 10) || 4000;
        setTimeout(() => {
            const instancia = bootstrap.Alert.getOrCreateInstance(alerta);
            instancia.close();
        }, tempo);
    });
});