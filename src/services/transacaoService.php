<?php
    declare(strict_types=1);
    namespace BankTech\Services;
    use BankTech\Repositories\CategoriaRepository;
    use BankTech\Repositories\ContaRepository;
    use BankTech\Repositories\TransacaoRepository;
    use DateTimeImmutable;
    use InvalidArgumentException;
    use RuntimeException;

    final class TransacaoService 
    {
        private TransacaoRepository $transacaoRepository;
        private ContaRepository $contaRepository;
        private CategoriaRepository $categoriaRepository;

        private const TIPOS_PERMITIDOS = ['receita', 'despesa'];
        private const STATUS_PERMITIDOS = ['pago', 'pendente'];

        public function __construct(TransacaoRepository $transacaoRepository, ContaRepository $contaRepository, CategoriaRepository $categoriaRepository) {
            $this->transacaoRepository = $transacaoRepository;
            $this->contaRepository = $contaRepository;
            $this->categoriaRepository = $categoriaRepository;
        }


        //Lista os lançamentos mais recentes do usuário logado, limitando o teto entre 1 e 200 registros.
        public function listarMinhasTransacoes(int $limite = 25) : array {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            $limiteSeguro = max(1, min(200, $limite));

            return $this->transacaoRepository->listarRecentesPorUsuario($usuarioId, $limiteSeguro);
        }

        public function transferirEntreContas(int $contaOrigemId, int $contaDestinoId, string $valorBruto, string $dataCompetencia, string $descricao = '') : int {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($contaOrigemId <= 0 || $contaDestinoId <= 0) {
                throw new InvalidArgumentException('Selecione a conta de origem e a conta de destino.');
            }

            if ($contaOrigemId === $contaDestinoId) {
                throw new InvalidArgumentException('A conta de origem e a conta de destino devem ser diferentes.');
            }

            //Garante que ambas as contas pertencem ao usuário logado
            $contaOrigem = $this->contaRepository->buscarPorIdEUsuario($contaOrigemId, $usuarioId);
            if ($contaOrigem === null) {
                throw new InvalidArgumentException('Conta origem não encontrada.');
            }

            $contaDestino = $this->contaRepository->buscarPorIdEUsuario($contaDestinoId, $usuarioId);
            if ($contaDestino === null) {
                throw new InvalidArgumentException('Conta de destino não encontrada.');
            }

            //Normaliza o valor
            $valorFormatado = $this->validarValor($valorBruto);

            //Valida a data
            $dataCompetencia = trim($dataCompetencia);
            if ($dataCompetencia === '') {
                $dataCompetencia = date('Y-m-d');
            }
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $dataCompetencia);
            if ($dt === false || $dt->format('Y-m-d') !== $dataCompetencia) {
                throw new InvalidArgumentException('Data da transferência inválida.');
            }

            //Se a descrição vier vazia, gera uma legível automaticamente
            $descricao = trim($descricao);
            if ($descricao === '') {
                $descricao = "Tranferência: {$contaOrigem['nome_banco']} → {$contaDestino['nome_banco']}";
            }

            return $this->transacaoRepository->transferir(
                $usuarioId,
                $contaOrigemId,
                $contaDestinoId,
                $descricao,
                $valorFormatado,
                $dataCompetencia
            );
        }

        //Valida os dados de entrada, garante que a conta e categoria pertencem ao usuário e são compatíveis, e registra uma nova receita ou despesa
        public function registrarTransacao(int $contaId, int $categoriaId, string $descricao, string $valorBruto, string $tipo, string $dataCompetenciaBruta, 
        string $status = 'pago') : int {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            $descricaoLimpa = $this->validarDescricao($descricao);
            $valorFormatado = $this->validarValor($valorBruto);
            $tipoLimpo = trim($tipo);
            $statusLimpo = trim($status);

            if (!in_array($tipoLimpo, self::TIPOS_PERMITIDOS, true)) {
                throw new InvalidArgumentException('Tipo de transação inválido!');
            }

            if (!in_array($statusLimpo, self::STATUS_PERMITIDOS, true)) {
                throw new InvalidArgumentException('Situação da transação inválida!');
            }

            $dataCompetencia = $this->validarData($dataCompetenciaBruta, 'competência');

            if ($contaId <= 0) {
                throw new InvalidArgumentException('Selecione uma conta bancária válida!');
            }

            $conta = $this->contaRepository->buscarPorIdEUsuario($contaId, $usuarioId);
            if ($conta === null || (int) $conta['ativa'] !== 1) {
                throw new RuntimeException('Conta bancária não encontrada ou arquivada!');
            }

            if ($categoriaId <= 0) {
                throw new InvalidArgumentException('Selecione uma categoria válida!');
            }

            $categoria = $this->categoriaRepository->buscarPorIdEUsuario($categoriaId, $usuarioId);
            if ($categoria === null || (int) $categoria['ativa'] !== 1) {
                throw new RuntimeException('Categoria não encontrada ou arquivada!');
            }

            if ($categoria['tipo'] !== $tipoLimpo) {
                throw new InvalidArgumentException(sprintf('A categoria "%s" pertence ao tipo %s.', $categoria['descricao'], $categoria['tipo']));
            }

            $dataCompetenciaSql = $dataCompetencia->format('Y-m-d 12:00:00');
            $dataPagamentoSql = $statusLimpo === 'pago' ? $dataCompetenciaSql : null;

            return $this->transacaoRepository->criar(
                $usuarioId, $contaId, $categoriaId, $descricaoLimpa, $valorFormatado, $tipoLimpo, $dataCompetenciaSql, $dataPagamentoSql, $statusLimpo
            );
        }

        //Efetiva o pagamento de um lançamento pendente do usuário e aplica o impacto no saldo da conta
        public function efetivarPagamento(int $transacaoId) : void {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($transacaoId <= 0) {
                throw new InvalidArgumentException('Identificador de lançamento inválido.');
            }

            $transacao = $this->transacaoRepository->buscarPorIdEUsuario($transacaoId, $usuarioId);
            if ($transacao === null) {
                throw new RuntimeException('Lançamento não encontrado ou acesso não permitido.');
            }

            if ($transacao['status'] === 'pago') {
                throw new RuntimeException('Este lançamento já está marcado como pago.');
            }

            $agora = date('Y-m-d H:i:s');
            if (!$this->transacaoRepository->efetivarPagamento($transacaoId, $usuarioId, $agora)) {
                throw new RuntimeException('Não foi possível efetivar o pagamento deste lançamento.');
            }
        }

        //Exclui um lançamento do usuário e estorna o valor no saldo da conta caso ele já estivesse pago
        public function excluirTransacao(int $transacaoId) : void {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if($transacaoId <= 0) {
                throw new InvalidArgumentException('Identificador de lançamento inválido.');
            }

            $transacao = $this->transacaoRepository->buscarPorIdEUsuario($transacaoId, $usuarioId);
            if ($transacao === null) {
                throw new RuntimeException('Lançamento não encontrado ou acesso não permitido.');
            }

            if (!$this->transacaoRepository->excluirComEstorno($transacaoId, $usuarioId)) {
                throw new RuntimeException('Não foi possível excluir o lançamento selecionado.');
            }
        }

        //Limpa e valida o tamanho da descrição (entre 2 e 150 caracteres)
        private function validarDescricao(string $descricao) : string {
            $limpa = trim($descricao);
            if (mb_strlen($limpa) < 2 || mb_strlen($limpa) > 150) {
                throw new InvalidArgumentException('A descrição do lançamento deve ter entre 2 e 150 caracteres.');
            }
            return $limpa;
        }

        //Normaliza o valor monetário para formato numérico do banco.
        private function validarValor(string $valorBruto) : string {
            $limpo = str_replace(['R$', ' '], '', trim($valorBruto));

            if (str_contains($limpo, ',')) {
                $limpo = str_replace('.', '', $limpo);
                $limpo = str_replace(',', '.', $limpo);
            }

            if ($limpo === '' || !is_numeric($limpo)) {
                throw new InvalidArgumentException('Informe um valor numérico válido.');
            }

            $valor = (float) $limpo;
            if ($valor <= 0 || $valor > 99999999.99) {
                throw new InvalidArgumentException('O valor do lançamento deve ser maior que R$ 0,00');
            }

            return number_format($valor, 2, '.', '');
        }

        //Valida se a data informada segue estritamente o formato YYYY-MM-DD do calendário.
        private function validarData(string $dataBruta, string $campo) : DateTimeImmutable {
            $limpa = trim($dataBruta);
            $data = DateTimeImmutable::createFromFormat('Y-m-d', $limpa);

            if ($data === false || $data->format('Y-m-d') !== $limpa) {
                throw new InvalidArgumentException("Data de {$campo} inválida.");
            }

            return $data;
        }
    }
