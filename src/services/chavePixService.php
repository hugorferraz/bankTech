<?php
    declare(strict_types=1);
    namespace BankTech\Services;
    use BankTech\Repositories\ChavePixRepository;
    use BankTech\Security\ValidadorPix;
    use InvalidArgumentException;
    use RuntimeException;

    class ChavePixService
    {
        public function __construct(
            private ChavePixRepository $chavePixRepository
        ) {}

        // Valida, normaliza e cadastra uma nova chave Pix vinculada a uma conta do usuário logado
        public function cadastrarChavePix(int $contaId, string $tipoChave, string $chaveBruta): int
        {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($contaId <= 0) {
                throw new InvalidArgumentException('Selecione uma conta válida para vincular a chave Pix.');
            }

            if (!$this->chavePixRepository->contaPertenceAoUsuario($contaId, $usuarioId)) {
                throw new RuntimeException('Conta não encontrada ou sem permissão.');
            }

            // Usa diretamente o seu ValidadorPix (já valida e normaliza)
            $resultado = ValidadorPix::validarENormalizar($chaveBruta, $tipoChave);
            if ($resultado === null) {
                throw new InvalidArgumentException('Informe uma chave Pix válida.');
            }

            $tipoNormalizado  = $resultado['tipo'];
            $chaveNormalizada = $resultado['chave'];

            if (mb_strlen($chaveNormalizada) > 150) {
                throw new InvalidArgumentException('A chave Pix excede o tamanho máximo permitido.');
            }

            // Impede cadastro duplicado usando a chave já normalizada
            if ($this->chavePixRepository->chaveJaExiste($chaveNormalizada)) {
                throw new InvalidArgumentException('Essa chave Pix já está cadastrada.');
            }

            return $this->chavePixRepository->criar($contaId, $tipoNormalizado, $chaveNormalizada);
        }

        // Lista todas as chaves Pix das contas ativas do usuário logado
        public function listarMinhasChaves(): array
        {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();
            return $this->chavePixRepository->listarPorUsuario($usuarioId);
        }

        // Remove uma chave Pix pertencente a uma conta do usuário logado
        public function excluirChavePix(int $chavePixId): void
        {
            $usuarioId = AutenticacaoService::getUsuarioIdLogado();

            if ($chavePixId <= 0) {
                throw new InvalidArgumentException('Chave Pix inválida.');
            }

            $excluida = $this->chavePixRepository->excluir($chavePixId, $usuarioId);
            if (!$excluida) {
                throw new RuntimeException('Chave Pix não encontrada ou sem permissão para excluir.');
            }
        }
}