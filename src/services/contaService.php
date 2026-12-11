<?php
    declare(strict_types=1);
    namespace BankTech\Services;
    use BankTech\Repositories\ContaRepository;
    use BankTech\Security\ValidadorPix;
    use InvalidArgumentException;
    use RuntimeException;

    final class ContaService 
    {
        private ContaRepository $contaRepository;

        //Lista branca de tipos permitidos
        private const TIPOS_PERMITIDOS = [
            'corrente', 'poupanca', 'carteira', 'investimento',
        ];

        public function __construct(ContaRepository $contaRepository) {
            $this->contaRepository = $contaRepository;
        }

        //Lista todas as contas ativas do usuário autenticado
        public function listarMinhasContas() : array {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            return $this->contaRepository->listarAtivasPorUsuario($usuarioId);
        }

        //Calcua a soma do saldo atual de todas as contas ativas do usuário
        public function calcularSaldoTotal() : float {
            $contas = $this->listarMinhasContas();
            $totalCentavos = 0;

            foreach ($contas as $conta) {
                $totalCentavos += (int) round(((float) $conta['saldo_atual']) * 100);
            }

            return $totalCentavos / 100;
        }

        public function obterMinhaConta(int $contaId) : array {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($contaId <= 0) {
                throw new InvalidArgumentException('Identificador de conta inválido.');
            }

            $conta = $this->contaRepository->buscarPorIdEUsuario($contaId, $usuarioId);

            if ($conta === null) {
                throw new RuntimeException('Conta não encontrada ou acesso não permitido.');
            }

            return $conta;
        }

        //Valida os dados e cadastra uma nova conta para o usuário
        public function criarConta(string $nomeBanco, string $tipo, ?string $tipoChave, ?string $chaveBanco, string $saldoInicialBruto) : int {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            $nomeLimpo = $this->validarNomeBanco($nomeBanco);
            $tipoLimpo = $this->validarTipo($tipo);
            $pixValidado = ValidadorPix::validarENormalizar($chaveBanco, $tipoChave);
            $saldoFormatado = $this->normalizarValorMonetario($saldoInicialBruto);

            $tipoChaveFinal = $pixValidado['tipo'] ?? null;
            $chaveBancoFinal = $pixValidado['chave'] ?? null;

            if ($chaveBancoFinal !== null) {
                $contaExistente = $this->contaRepository->buscarPorChavePixEUsuario(
                    $chaveBancoFinal,
                    $usuarioId
                );
                
                if ($chaveBancoFinal !== null) {
                    throw new InvalidArgumentException(
                        sprintf('Esta chave já está cadastrada na conta "%s".', $contaExistente['nome_banco'])
                    );
                }
            }
            
            return $this->contaRepository->criar(
                $usuarioId,
                $nomeLimpo,
                $tipoLimpo,
                $tipoChaveFinal,
                $chaveBancoFinal,
                $saldoFormatado
            );
        }

        //Atualiza os dados cadastrais de uma conta do usuário logado
        public function atualizarConta(int $contaId, string $nomeBanco, string $tipo, ?string $tipoChave, ?string $chaveBanco) : void {
            $usuarioId = AutenticacaoService::getUsuarioLogado();
            $nomeLimpo = $this->validarNomeBanco($nomeBanco);
            $tipoLimpo = $this->validarTipo($tipo);
            $pixValidado = ValidadorPix::validarENormalizar($chaveBanco, $tipoChave);

            $tipoChaveFinal = $pixValidado['tipo'] ?? null;
            $chaveBancoFinal = $pixValidado['chave'] ?? null;

            //Garante que a conta existe e pertence ao usuário antes de atualizar
            $this->obterMinhaConta($contaId);
            
            if ($chaveBancoFinal !== null) {
                $contaExistente = $this->contaRepository->buscarPorChavePixEUsuario($chaveBancoFinal, $usuarioId, $contaId);

                if ($contaExistente !== null) {
                    throw new InvalidArgumentException(
                        sprintf('Esta chave Pix já está cadastrada na conta "%s".', $contaExistente['nome_banco'])
                    );
                }
            }
            
            $this->contaRepository->atualizar(
                $contaId,
                $usuarioId,
                $nomeLimpo,
                $tipoLimpo,
                $tipoChaveFinal,
                $chaveBancoFinal
            );
        }

        //Arquiva (desativa) uma conta do usuário logado preservando o histórico
        public function arquivarConta(int $contaId) : void {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            //Verifica posse antes de executar o arquivamento
            $this->obterMinhaConta($contaId);

            if (!$this->contaRepository->arquivar($contaId, $usuarioId)) {
                throw new RuntimeException('Não foi possível arquivar a conta selecionada.');
            }
        }

        private function validarNomeBanco(string $nomeBanco) : string {
            $limpo = trim($nomeBanco);

            if (mb_strlen($limpo) < 2 || mb_strlen($limpo) > 150) {
                throw new InvalidArgumentException('O nome da conta ou banco deve ter entre 2 e 150 caracteres.');
            }

            return $limpo;
        }

        private function validarTipo(string $tipo): string
        {
            $limpo = mb_strtolower(trim($tipo));

            if (!in_array($limpo, self::TIPOS_PERMITIDOS, true)) {
                throw new InvalidArgumentException('Tipo de conta inválido.');
            }

            return $limpo;
        }

        private function normalizarChaveBanco(?string $chaveBanco) : ?string {
            if ($chaveBanco === null) {
                return null;
            }

            $limpa = trim($chaveBanco);

            if ($limpa === '') {
                return null;
            }

            if (mb_strlen($limpa) > 150) {
                throw new InvalidArgumentException('A chave Pix ou identificação deve ter no máximo 150 caracteres.');
            }

            return $limpa;
        }

        //Converte e entrada monetária
        private function normalizarValorMonetario(string $valorBruto) : string {
            $limpo = trim($valorBruto);

            if ($limpo === '') {
                return '0.00';
            }

            //Remove prefixo R$ e espaços caso existam
            $limpo = str_replace(['R$', ' '], '', $limpo);

            //Se contiver vírgula, trata como formato brasileiro
            if (str_contains($limpo, ',')) {
                $limpo = str_replace('.', '', $limpo);
                $limpo = str_replace(',', '.', $limpo);
            }

            if (!is_numeric($limpo)) {
                throw new InvalidArgumentException('Informe um saldo inicial numérico válido.');
            }

            $valorFloat = (float) $limpo;

            //Evita estouro da coluna
            if ($valorFloat < -99999999.99 || $valorFloat > 99999999.99) {
                throw new InvalidArgumentException('O saldo inicial informado está fora do limite permitido.');
            }

            return number_format($valorFloat, 2, '.', '');
        }
    }