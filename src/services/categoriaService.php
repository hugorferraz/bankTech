<?php
    declare(strict_types=1);
    namespace BankTech\Services;
    use BankTech\Services;

    use BankTech\Repositories\CategoriaRepository;
    use InvalidArgumentException;
    use RuntimeException;

    final class CategoriaService 
    {
        private CategoriaRepository $categoriaRepository;

        private const TIPOS_PERMITIDOS = ['receita', 'despesa'];

        private const CATEGORIAS_PADRAO = [
            ['descricao' => 'Salário', 'tipo' => 'receita'],
            ['descricao' => 'Rendimentos', 'tipo' => 'receita'],
            ['descricao' => 'Reembolso', 'tipo' => 'receita'],
            ['descricao' => 'Bonificações', 'tipo' => 'receita'],

            ['descricao' => 'Aluguel/Prestaçãodo Imóvel', 'tipo' => 'despesa'],
            ['descricao' => 'Condomínio/IPTU', 'tipo' => 'despesa'],
            ['descricao' => 'Energia Elétrica, Água e Gás', 'tipo' => 'despesa'],
            ['descricao' => 'Internet e Telefonia', 'tipo' => 'despesa'],

            ['descricao' => 'Supermercado', 'tipo' => 'despesa'],
            ['descricao' => 'Delivery', 'tipo' => 'despesa'],

            ['descricao' => 'Combustível', 'tipo' => 'despesa'],
            ['descricao' => 'Transporte Público', 'tipo' => 'despesa'],
            ['descricao' => 'Uber/99/Indrive', 'tipo' => 'despesa'],
            ['descricao' => 'Manutenção Veicular', 'tipo' => 'despesa'],
            ['descricao' => 'IPVA, Licenciamento e Seguros', 'tipo' => 'despesa'],
            ['descricao' => 'Estacionamento e Pedágio', 'tipo' => 'despesa'],

            ['descricao' => 'Plano de Saúde e Odontológico', 'tipo' => 'despesa'],
            ['descricao' => 'Farmácia e Medicamentos', 'tipo' => 'despesa'],
            ['descricao' => 'Consultas e Exames particulares', 'tipo' => 'despesa'],
            ['descricao' => 'Academia', 'tipo' => 'despesa'],

            ['descricao' => 'Streaming', 'tipo' => 'despesa'],
            ['descricao' => 'Cinema, shows e Eventos', 'tipo' => 'despesa'],
            ['descricao' => 'Viagens e Hospedagem', 'tipo' => 'despesa'],
            ['descricao' => 'Jogos', 'tipo' => 'despesa'],

            ['descricao' => 'Mensalidade Escolar/Faculdade', 'tipo' => 'despesa'],
            ['descricao' => 'Cursos', 'tipo' => 'despesa'],
            ['descricao' => 'Livros', 'tipo' => 'despesa'],

            ['descricao' => 'Tarifas Bancárias', 'tipo' => 'despesa'],
            ['descricao' => 'Impostos e Taxas', 'tipo' => 'despesa'],

            ['descricao' => 'Doação', 'tipo' => 'despesa'],
        ];

        public function __construct(CategoriaRepository $categoriaRepository) {
            $this->categoriaRepository = $categoriaRepository;
        }

        //Lista todas as categorias ativas do usuário logado
        public function listarMinhasCategorias() : array {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            return $this->categoriaRepository->listarAtivasPorUsuario($usuarioId);
        }

        //Valida os dados de entrada, impede duplicidade e cria uma nova categoria para o usuário logado.
        public function criarCategoria(string $descricao, string $tipo) : int {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            $descricaoLimpa = $this->validarDescricao($descricao);
            $tipoLimpo = $this->validarTipo($tipo);

            if ($this->categoriaRepository->existeDuplicada($usuarioId, $descricaoLimpa, $tipoLimpo)) {
                throw new InvalidArgumentException("Já possui uma categoria ativa chamada \"{$descricaoLimpa}\" para esse tipo.");
            }

            return $this->categoriaRepository->criar($usuarioId, $descricaoLimpa, $tipoLimpo);
        }

        public function gerarCategoriasPadrao() : int {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            $criadas = 0;

            foreach (self::CATEGORIAS_PADRAO as $item) {
                if (!$this->categoriaRepository->existeDuplicada($usuarioId, $item['descricao'], $item['tipo'])) {
                    $this->categoriaRepository->criar($usuarioId, $item['descricao'], $item['tipo']);
                    $criadas++;
                }
            }

            if ($criadas === 0) {
                throw new RuntimeException("Todas as categorias padrão já estão cadastradas na sua conta.");
            }

            return $criadas;
        }

        //Arquiva uma categoria do usuário após validar a propriedade do registro
        public function arquivarCategoria(int $categoriaId) : void {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($categoriaId <= 0) {
                throw new InvalidArgumentException('Identificador de categoria inválido.');
            }

            $categoria = $this->categoriaRepository->buscarPorIdEUsuario($categoriaId, $usuarioId);
            if ($categoria === null || (int) $categoria['ativa'] !== 1) {
                throw new RuntimeException('Categoria não encontrada ou já arquivada.');
            }

            if (!$this->categoriaRepository->arquivar($categoriaId, $usuarioId)) {
                throw new RuntimeException('Não foi possível arquivar a categoria selecionada');
            }
        }

        //Limpa e valida o tamanho da descrição da categoria (entre 2 e 100 caracteres)
        private function validarDescricao(string $descricao) : string {
            $limpa = trim($descricao);
            if (mb_strlen($limpa) < 2 || mb_strlen($limpa) > 100) {
                throw new InvalidArgumentException('O nome da categoria deve ter entre 2 e 100 caracteres.');
            }
            return $limpa;
        }

        //Garante que o tipo informado é estritamente 'receita' ou 'despesa'
        private function validarTipo(string $tipo) : string {
            $limpo = trim($tipo);
            if(!in_array($limpo, self::TIPOS_PERMITIDOS, true)) {
                throw new InvalidArgumentException('Tipo de categoria inválido.');
            }
            return $limpo;  
        }
    }
    