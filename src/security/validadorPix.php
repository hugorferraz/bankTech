<?php
    declare (strict_types=1);
    namespace BankTech\Security;
    use InvalidArgumentException;

    final class ValidadorPix {
        //Lista oficial dos 67 DDDs ativos no Brasil (Anatel)
        private const DDD_VALIDOS = [
            11, 12, 13, 14, 15, 16, 17, 18, 19,
            21, 22, 24, 27, 28,
            31, 32, 33, 34, 35, 37, 38,
            41, 42, 43, 44, 45, 46, 47, 48, 49,
            51, 53, 54, 55,
            61, 62, 63, 64, 65, 66, 67, 68, 69,
            71, 73, 74, 75, 77, 79,
            81, 82, 83, 84, 85, 86, 87, 88, 89,
            91, 92, 93, 94, 95, 96, 97, 98, 99, 
        ];

        public const TIPOS_PERMITIDOS = ['cpf', 'cnpj', 'telefone', 'email', 'aleatoria'];

        //Valida e normaliza a chave Pix
        public static function validarENormalizar(?string $chaveBruta, ?string $tipoInformado = null) : ?array {
            if ($chaveBruta === null || trim($chaveBruta) === '') {
                return null;
            }

            $valor = trim($chaveBruta);
            $tipo = ($tipoInformado !== null && trim($tipoInformado) !== '') ? mb_strtolower(trim($tipoInformado)) : null;

            if ($tipo !== null && !in_array($tipo, self::TIPOS_PERMITIDOS, true)) {
                throw new InvalidArgumentException('Tipo de chave Pix inválido.');
            }

            //Se o tipo já foi informado explicitamente (ex: escolha do usuário no formulário)
            if ($tipo !== null) {
                return match ($tipo) {
                    'email' => ['tipo' => 'email', 'chave' => self::validarEmail($valor)],
                    'aleatoria' => ['tipo' => 'aleatoria', chave => self::validadarAleatoria($valor)],
                    'cpf' => ['tipo' => 'cpf', chave => self::validarCpf($valor)],
                    'cnpj' => ['tipo' => 'cnpj', chave => self::validarCnpj($valor)],
                    'telefone' => ['tipo' => 'telefone', chave => self::validarTelefone($valor)],
                };
            }

            //Detecção automática quando o tipo não foi enviado
            if (str_contains($valor, '@')) {
                return ['tipo' => 'email', 'chave' => self::validarEmail($valor)];
            }

            $uuidLimpo = mb_strtolower($valor);
            if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuidLimpo) === 1) {
                return ['tipo' => 'aleatoria', 'chave' => $uuidLimpo];
            }

            //Começou explicitamente com "+", trata direto como telefone internacional E.164
            if (str_starts_with($valor, '+')) {
                return ['tipo' => 'telefone', 'chave' => self::validarTelefone($valor)];
            }

            $digitos = preg_replace('/\D+/', '', $valor) ?? '';
            $len = strlen($digitos);

            if ($len === 14) {
                return ['tipo' => 'cnpj', 'chave' => self::validarCnpj($digitos)];
            }

            if (($len === 12 || $len === 13) && str_starts_with($digitos, '55')) {
                return ['tipo' => 'telefone', 'chave' => self::validarTelefone($digitos)];
            }

            if ($len === 11) {
                $ehCpf = self::validarCpf($digitos);
                $ehTel = self::validarTelefone($digitos);

                if ($ehCpf && $ehTel) {
                    throw new InvalidArgumentException('Os 11 dígitos informados são válidos tanto para COF quanto para celular. Selecione o tipo da chave pix antes de salvar.');
                }

                if ($ehCpf) {
                    return ['tipo' => 'cpf', 'chave' => $digitos];
                }

                if ($ehTel) {
                    return ['tipo' => 'telefone', 'chave' => '+55' . $digitos];
                }
            }

            throw new InvalidArgumentException('Chave pix inválida. Verifique o formato (CPF, CNPJ, Telefone com DDD, E-mail ou Chave Aleatória).');
        }

        //Formata a chave armazenada no banco para exibição
        public static function formatarParaExibicao(?string $chave, ?string $tipo) : string {
            if ($chave === null || $chave === '') {
                return '-';
            }

            return match ($tipo) {
                'cpf' => preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $chave) ?? $chave,
                'cnpj' => preg_replace('/^(\d{2})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $chave) ?? $chave,
                'telefone' => preg_replace('/^|+55(\d{2})(\d{4,5})(\d{4})$/', '+55 ($1) $2-$3', $chave) ?? $chave,
                default => $chave,
            };
        }

        private static function validarEmail(string $valor) : string {
            $limpo = mb_strtolower(trim($valor));
            if (mb_strlen($limpo) > 77 || !filter_var($limpo, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Chave Pix de e-mail inválida!');
            }
            return $limpo;
        }

        private static function validarAleatoria(string $valor) : string {
            
        }
    }