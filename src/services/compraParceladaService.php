<?php
    declare(strict_types=1);
    namespace BankTech\Services;
    use BankTech\Repositories\CartaoRepository;
    use BankTech\Repositories\CompraParceladaRepository;
    use DateTimeImmutable;
    use InvalidArgumentException;
    use RuntimeException;

    final class CompraParceladaService
    {
        public function __construct(private CompraParceladaRepository $compraParceladaRepository, private CartaoRepository $cartaoRepository) {}

        //Registra uma compra parcelada no cartão de crédito e gara todas as parcelas.
        public function registrarCompra(int $cartaoId, ?int $categoriaId, string $descricao, string $valorTotalBruto, int $qtdParcelas, string $dataCompra) : int {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($cartaoId <= 0) {
                throw new InvalidArgumentException('Selecione um cartão de crédito válido.');
            }

            $cartao = $this->cartaoRepository->buscarPorIdEUsuario($cartaoId, $usuarioId);
            if ($cartao === null || (int) $cartao['ativa'] !== 1) {
                throw new RuntimeException('Cartão não encontrado ou inativo.');
            }

            if (!in_array($cartao['tipo'], ['credito', 'ambos'], true)) {
                throw new InvalidArgumentException('Compras parceladas só podem ser lançadas em cartões de crédito.');
            }

            $descricaoLimpa = trim($descricao);
            if ($descricaoLimpa === '' || mb_strlen($descricaoLimpa) > 150) {
                throw new InvalidArgumentException('Informe uma descrição válida.');
            }

            if ($qtdParcelas < 1 || $qtdParcelas > 120) {
                throw new InvalidArgumentException('A quantidade de parcelas deve estar entre 1 e 120.');
            }

            $valorTotalCentavos = $this->converterParaCentavos($valorTotalBruto);
            if ($valorTotalBruto <= 0) {
                throw new InvalidArgumentException('O valor total da compra deve ser maior que R$0.00');
            }

            $dataCompraObj = $this->validarDataIso($dataCompra);

            //Valida limite disponível caso o cartão possua limite configurado.
            if ($cartao['limite_total'] !== null && (float) $cartao['limite_total'] > 0) {
                $limiteTotalCentavos = (int) round(((float) $cartao['limite_total']) * 100);
                $comprometido = $this->compraParceladaRepository->somarParcelasPendentesPorCartao($cartaoId, $usuarioId);
                $comprometidoCent = (int) round($comprometido * 100);
                $disponivelCent = $limiteTotalCentavos - $comprometidoCent;

                if ($valorTotalCentavos > $disponivelCent) {
                    $disponivelFormatado = number_format(max(0, $disponivelCent) / 100, 2, ',', '.');
                    throw new InvalidArgumentException("Limite insuficiente neste cartão. Limite disponível: R$ {$disponivelFormatado}.");
                }
            }

            $diaFechamento = $cartao['dia_fechamento'] !== null ? (int) $cartao['dia_fechamento'] : null;
            $diaVencimento = $cartao['dia_vencimento'] !== null ? (int) $cartao['dia_vencimento'] : null;

            $parcelas = $this->gerarParcelas($valorTotalCentavos, $qtdParcelas, $dataCompraObj, $diaFechamento, $diaVencimento);

            $valorTotalSql = number_format($valorTotalCentavos / 100, 2, '.', '');
            $categoriaFinal = ($categoriaId !== null && $categoriaId > 0) ? $categoriaId : null;

            return $this->compraParceladaRepository->criarCompraComParcelas($usuarioId, $cartaoId, $categoriaFinal, $descricaoLimpa, $valorTotalSql,
                                                                            $qtdParcelas, $dataCompraObj->format('Y-m-d'), $parcelas);
        }

        public function listarMinhasCompras() : array {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            return $this->compraParceladaRepository->listarPorUsuario($usuarioId);
        }

        public function listarMinhasParcelas(?string $status = null) : array {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($status !== null && !in_array($status, ['pendente', 'paga'], true)) {
                throw new InvalidArgumentException('Filtro de status de parcela inválido.');
            }

            return $this->compraParceladaRepository->listarParcelasPorUsuario($usuarioId, $status);
        }

        //Calcula quanto de limite ainda está disponível no cartão
        public function calcularLimiteDisponivel(int $cartaoId) : ?float {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            $cartao = $this->cartaoRepository->buscarPorIdEUsuario($cartaoId, $usuarioId);

            if ($cartao === null || $cartao['limite_total'] === null || (float) $cartao['limite_total'] <= 0) {
                return null;
            }

            $limiteTotal = (float) $cartao['limite_total'];
            $comprometido = $this->compraParceladaRepository->somarParcelasPendentesPorCartao($cartaoId, $usuarioId);

            return max(0.0, round($limiteTotal - $comprometido, 2));
        }

        public function pagarParcela(int $parcelaId) : void {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($parcelaId <= 0) {
                throw new InvalidArgumentException('Parcela inválida.');
            }

            if (!$this->compraParceladaRepository->marcarParcelaComoPaga($parcelaId, $usuarioId)) {
                throw new RuntimeException('Parcela não encontrada ou já paga.');
            }
        }

        public function excluirCompra(int $compraId) : void {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($compraId <= 0) {
                throw new InvalidArgumentException('Compra inválida.');
            }

            if (!$this->compraParceladaRepository->excluirCompra($compraId, $usuarioId)) {
                throw new RuntimeException('Compra não encontrada.');
            }
        }

        //Gera o array de parcelas com divisão exata de centavos e datas de vencimento ajustadas
        private function gerarParcelas(int $valorTotalCentavos, int $qtdParcelas, DateTimeImmutable $dataCompra, ?int $diaFechamento, ?int $diaVencimento) : array {
            $valorBaseCent = intdiv($valorTotalCentavos, $qtdParcelas);
            $restoCent = $valorTotalCentavos % $qtdParcelas;

            $primeiroVencimento = $this->calcularPrimeiroVencimento($dataCompra, $diaFechamento, $diaVencimento);
            $diaAlvo = $diaVencimento ?? (int) $primeiroVencimento->format('d');

            $anoBase = (int) $primeiroVencimento->format('Y');
            $mesBase = (int) $primeiroVencimento->format('m');

            $parcelas = [];
            for ($i = 0; $i < $qtdParcelas; $i++) {
                $valorParcelaCent = $valorBaseCent + ($i === 0 ? $restoCent : 0);
                $vencimento = $this->montarDataAjustada($anoBase, $mesBase + $i, $diaAlvo);

                $parcelas[] = [
                    'numero_parcela' => $i + 1,
                    'valor' => number_format($valorParcelaCent / 100, 2, '.', ''),
                    'data_vencimento' => $vencimento->format('Y-m-d'),
                ];
            }

            return $parcelas;
        }

        //Define o mês/dia da 1ª fatura com base no dia de fechamento e vencimento do cartão
        private function calcularPrimeiroVencimento(DateTimeImmutable $dataCompra, ?int $diaFechamento, ?int $diaVencimento) : DateTimeImmutable {
            $ano = (int) $dataCompra->format('Y');
            $mes = (int) $dataCompra->format('m');
            $dia = (int) $dataCompra->format('d');

            //Se o cartão não tiver vencimento configurado, usa +1 mês a partir da data da compra
            if ($diaVencimento === null) {
                return $this->montarDataAjustada($ano, $mes + 1, $dia);
            }

            //Se comprou no dia do fechamento ou depois, já entra na fatura do próximo mês
            $mesesAdicionar = ($diaFechamento !== null && $dia >= $diaFechamento) ? 1 : 0;

            //Se o vencimento for menor ou igual ao fechamento (ex.: fecha dia 25, vence dia 5), o vencimento cai sempre no mês seguinte ao fechamento
            if ($diaFechamento !== null && $diaVencimento <= $diaFechamento) {
                $mesesAdicionar++;
            }

            return $this->montarDataAjustada($ano, $mes + $mesesAdicionar, $diaVencimento);
        }

        //Ajusta ano/mês e limita o dia do último dia válido do mês (ex.: 31 em fevereiro -> 28/29)
        private function montarDataAjustada(int $ano, int $mes, int $diaDesejado) : DateTimeImmutable {
            $anoAjustado = $ano + intdiv($mes - 1, 12);
            $mesAjustado = (($mes - 1) % 12) + 1;

            $primeiroDia = DateTimeImmutable::createFromFormat('Y-m-d', sprintf('%04d-%02d-01', $anoAjustado, $mesAjustado));

            $ultimoDiaMes = (int) $primeiroDia->format('t');
            $diaFinal = min($diaDesejado, $ultimoDiaMes);

            return DateTimeImmutable::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $anoAjustado, $mesAjustado, $diaFinal));
        }

        private function converterParaCentavos(string $valorBruto) : int {
            $limpo = str_replace(['R$', ' '], '', trim($valorBruto));

            if ($limpo === '') {
                return 0;
            }

            if (str_contains($limpo, ',')) {
                $limpo = str_replace('.', '', $limpo);
                $limpo = str_replace(',', '.', $limpo);
            }

            if (!is_numeric($limpo)) {
                throw new InvalidArgumentException('Informe um valor total válido.');
            }

            return (int) round(((float) $limpo) * 100);
        }

        private function validarDataIso(string $data) : DateTimeImmutable {
            $obj = DateTimeImmutable::createFromFormat('Y-m-d', trim($data));
            if ($obj === false || $obj->format('Y-m-d') !== trim($data)) {
                throw new InvalidArgumentException('Informe uma data de compra válido.');
            }

            return $obj;
        }
    }
