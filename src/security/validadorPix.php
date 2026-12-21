<?php
    declare (strict_types=1);
    namespace BankTech\Security;
    use InvalidArgumentException;

    final class ValidadorPix {
        //Lista oficial dos 67 DDDs ativos no Brasil (Anatel)
        private const DDDS_VALIDOS = [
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
                    'aleatoria' => ['tipo' => 'aleatoria', 'chave' => self::validarAleatoria($valor)],
                    'cpf' => ['tipo' => 'cpf', 'chave' => self::validarCpf($valor)],
                    'cnpj' => ['tipo' => 'cnpj', 'chave' => self::validarCnpj($valor)],
                    'telefone' => ['tipo' => 'telefone', 'chave' => self::validarTelefone($valor)],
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
                $ehCpf = self::isCpfValido($digitos);
                $ehTel = self::isTelefoneBrSemDdiValido($digitos);

                if ($ehCpf && $ehTel) {
                    throw new InvalidArgumentException('Os 11 dígitos informados são válidos tanto para CPF quanto para celular. Selecione o tipo da chave Pix antes de salvar.');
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
                'telefone' => preg_replace('/^\+55(\d{2})(\d{4,5})(\d{4})$/', '+55 ($1) $2-$3', $chave) ?? $chave,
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
            $limpo = mb_strtolower(trim($valor));
            if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $limpo) !== 1) {
                throw new InvalidArgumentException('Chave Pix aleatória inválida!');
            }
            return $limpo;
        }


        private static function validarCpf(string $valor): string
        {
            // Remove tudo que não for número
            $cpf = preg_replace('/\D/', '', $valor) ?? '';

            // Precisa ter 11 dígitos e não pode ser uma sequência repetida (ex: 11111111111)
            if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
                throw new InvalidArgumentException('CPF informado na chave Pix inválido!');
            }

            // Cálculo dos dois dígitos verificadores (posições 9 e 10)
            for ($t = 9; $t < 11; $t++) {
                $soma = 0;
                for ($c = 0; $c < $t; $c++) {
                    $soma += (int) $cpf[$c] * (($t + 1) - $c);
                }
                $digito = ((10 * $soma) % 11) % 10;
                if ((int) $cpf[$t] !== $digito) {
                    throw new InvalidArgumentException('CPF informado na chave Pix inválido!');
                }
            }

            return $cpf;
        }

        private static function validarCnpj(string $valor) : string {
            $digitos = preg_replace('/\D+/', '', $valor) ?? '';
            if (!self::isCnpjValido($digitos)) {
                throw new InvalidArgumentException('CNPJ informado na chave Pix inválido!');
            }
            return $digitos;
        }

        private static function validarTelefone(string $valor): string
        {
            $digitos = preg_replace('/\D/', '', $valor) ?? '';

            // Se já vier com o DDI 55 (12 dígitos para fixo ou 13 para celular), remove antes de validar
            if ((strlen($digitos) === 12 || strlen($digitos) === 13) && str_starts_with($digitos, '55')) {
                $digitos = substr($digitos, 2);
            }

            // Valida DDD (2 dígitos) + número (8 ou 9 dígitos)
            if (strlen($digitos) !== 10 && strlen($digitos) !== 11) {
                throw new InvalidArgumentException('Telefone informado na chave Pix inválido!');
            }

            return '+55' . $digitos;
        }

        private static function isCpfValido(string $digits) : bool {
            if (strlen($digits) !== 11 || preg_match('/^(\d)\1{10}$/', $digits) === 1) {
                return false;
            }

            for ($t = 9; $t < 11; $t++) {
                $soma = 0;
                for ($i = 0; $i < $t; $i++) {
                    $soma += (int) $digits[$i] * (($t + 1) - $i);
                }
                $resto = ($soma * 10) % 11;
                $digito = ($resto === 10) ? 0 : $resto;

                if ((int) $digits[$t] !== $digito) {
                    return false;
                }
            }

            return true;
        }

        private static function isCnpjValido(string $digits) : bool {
            if (strlen($digits) !== 14 || preg_match('/^(\d)\1{13}$/', $digits) === 1) {
                return false;
            }

            $pesos1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
            $pesos2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

            $soma = 0;
            for($i = 0; $i < 12; $i++) {
                $soma += (int) $digits[$i] * $pesos1[$i];
            }
            $resto = $soma % 11;
            $digito1 = $resto < 2 ? 0 : 11 - $resto;

            if ((int) $digits[12] !== $digito1) {
                return false;
            }

            $soma = 0;
            for($i = 0; $i < 13; $i++) {
                $soma += (int) $digits[$i] * $pesos2[$i];
            }
            $resto = $soma % 11;
            $digito2 = $resto < 2 ? 0 : 11 - $resto;

            return (int) $digits[13] === $digito2;
        }

        private static function isTelefoneBrSemDdiValido(string $digits) : bool {
            $len = strlen($digits);
            if ($len !== 10 && $len !== 11) {
                return false;
            }

            $ddd = (int) substr($digits, 0, 2);
            if (!in_array($ddd, self::DDDS_VALIDOS, true)) {
                return false;
            }

            if ($len === 11) {
                return $digits[2] === '9';
            }

            //Telefone fixo (10 dígitos): primeiro código após o DDD entre 2 e 5
            return in_array($digits[2], ['2', '3', '4', '5'], true);
        }
    }