<?php
    declare(strict_types=1);
    namespace BankTech\Config;
    use RuntimeException;

    final class envLoader
    {
        /**
        * Lê o arquivo .env linha por linha e carrega as variáveis na memória do PHP.
        * Não utiliza eval() nem execução dinâmica para evitar injeção de código.
        */

        public static function load(string $caminhoArquivo): void
        {
            if (!is_file($caminhoArquivo) || !is_readable($caminhoArquivo)){
                throw new RuntimeException("Arquivo de configuração de ambiente não encontrado ou ilegível.");
            }

            //Lê o arquivo ignorando quebras de linha e linhas em branco
            $linhas = file($caminhoArquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            foreach ($linhas as $linha){
                $linhaLimpa = trim($linha);

                //Ignora linhas vazias, comentários (#) ou linhas malformadas sem '='
                if ($linhaLimpa === '' || str_starts_with($linhaLimpa, '#') || !str_contains($linhaLimpa, '=')){
                    continue;
                }

                //Separa apenas no primeiro '=' encontrado (permite senhas que contenham '=')
                [$chave, $valor] = explode('=', $linhaLimpa, 2);
                $chave = trim($chave);
                $valor = trim($valor, " \t\n\r\0\x0B\"'");

                //Registra a variável apenas se ainda não existir no ambiente do servidor
                if ($chave !== '' && !array_key_exists($chave, $_ENV)) {
                    $_ENV[$chave] = $valor;
                    putenv("{$chave}={$valor}");
                }
            }
        }
        
        /**
        * Recupera o valor de uma variável carregada do .env ou retorna um valor padrão.
        */
        public static function get(string $chave, mixed $padrao = null): mixed
        {
            return $_ENV[$chave] ?? getenv($chave) ?: $padrao;
        }

    }