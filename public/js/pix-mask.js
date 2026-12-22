document.addEventListener('DOMContentLoaded', () => {
    const gruposPix = document.querySelectorAll('[data-pix-group]');

    gruposPix.forEach((grupo) => {
        const selectTipo = grupo.querySelector('[data-pix-tipo]');
        const inputChave = grupo.querySelector('[data-pix-input]');
        const avisoAmbiguo = grupo.querySelector('[data-pix-aviso]');

        if (!selectTipo || !inputChave) return;

        const apenasDigitos = (v) => v.replace(/\D/g, '');

        const validarDigitosCpf = (d) => {
            if (d.length !== 11 || /^(\d)\1{10}$/.test(d)) return false;
            for (let t = 9; t < 11; t++) {
                let soma = 0;
                for (let i = 0; i < t; i++) {
                    soma += parseInt(d[i], 10) * (t + 1 - i);
                }
                const resto = (soma * 10) % 11;
                const digito = resto === 10 ? 0 : resto;
                if (parseInt(d[t], 10) !== digito) return false;
            }
            return true;
        };

        const pareceCelular = (d) => /^[1-9][1-9]9\d{8}$/.test(d);

        const formatarCpf = (d) => {
            d = d.slice(0, 11);
            return d
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        };

        const formatarCnpj = (d) => {
            d = d.slice(0, 14);
            return d
                .replace(/^(\d{2})(\d)/, '$1.$2')
                .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
                .replace(/\.(\d{3})(\d)/, '.$1/$2')
                .replace(/(\d{4})(\d)/, '$1-$2');
        };

        const formatarTelefone = (bruto) => {
            // Remove o "+55" que a própria máscara inseriu no campo antes de extrair os dígitos
            let d = apenasDigitos(bruto.replace(/^\+55\s*/, ''));

            // Se o usuário colou 12 ou 13 dígitos começando com 55 (sem o "+"), remove o DDI
            if ((d.length === 12 || d.length === 13) && d.startsWith('55')) {
                d = d.slice(2);
            }

            d = d.slice(0, 11);
            if (d.length === 0) return '';
            if (d.length <= 2) return `+55 (${d}`;
            if (d.length <= 6) return `+55 (${d.slice(0, 2)}) ${d.slice(2)}`;
            if (d.length <= 10) return `+55 (${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
            return `+55 (${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
        };

        const formatarUuid = (v) => {
            const hex = v.replace(/[^0-9a-fA-F]/g, '').toLowerCase().slice(0, 32);
            const partes = [];
            if (hex.length > 0) partes.push(hex.slice(0, 8));
            if (hex.length > 8) partes.push(hex.slice(8, 12));
            if (hex.length > 12) partes.push(hex.slice(12, 16));
            if (hex.length > 16) partes.push(hex.slice(16, 20));
            if (hex.length > 20) partes.push(hex.slice(20, 32));
            return partes.join('-');
        };

        const aplicarMascara = () => {
            const tipo = selectTipo.value;
            const bruto = inputChave.value;

            if (avisoAmbiguo) avisoAmbiguo.classList.add('d-none');

            if (tipo === 'cpf') {
                inputChave.value = formatarCpf(apenasDigitos(bruto));
                return;
            }
            if (tipo === 'cnpj') {
                inputChave.value = formatarCnpj(apenasDigitos(bruto));
                return;
            }
            if (tipo === 'telefone') {
                inputChave.value = formatarTelefone(bruto);
                return;
            }
            if (tipo === 'aleatoria') {
                inputChave.value = formatarUuid(bruto);
                return;
            }
            if (tipo === 'email') {
                inputChave.value = bruto.trim().toLowerCase();
                return;
            }

            // Modo automático ('')
            if (bruto.includes('@')) return;

            // Se contém letras hexadecimais (a-f) e não tem '@', formata como chave aleatória UUID
            if (/[a-fA-F]/.test(bruto)) {
                inputChave.value = formatarUuid(bruto);
                return;
            }

            const digitos = apenasDigitos(bruto);
            if (digitos.length === 0) return;

            if (digitos.length > 11 && digitos.length <= 14) {
                inputChave.value = formatarCnpj(digitos);
            } else if (digitos.length === 11) {
                const ehCpf = validarDigitosCpf(digitos);
                const ehTel = pareceCelular(digitos);

                if (ehCpf && ehTel) {
                    if (avisoAmbiguo) avisoAmbiguo.classList.remove('d-none');
                } else if (ehTel && !ehCpf) {
                    inputChave.value = formatarTelefone(bruto);
                } else {
                    inputChave.value = formatarCpf(digitos);
                }
            } else if (digitos.length <= 10) {
                inputChave.value = formatarCpf(digitos);
            }
        };

        inputChave.addEventListener('input', aplicarMascara);
        selectTipo.addEventListener('change', aplicarMascara);
    });
});