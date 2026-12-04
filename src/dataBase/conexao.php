<?php
    declare(strict_types=1);
    namespace BankTech\DataBase;
    use BankTech\config\envLoader;
    use PDO;
    use PDOException;
    use RuntimeException;

    final class Conexao
    {
        private static ?PDO $instancia = null;

        //Construtor privado (Padrão Singleton): Impede criar múltiplas conexões com 'new Conexão()'
        private function __construct() {}

        /**
        * Abre e reutiliza uma única conexão PDO blindada com o MySQL.
        */
        public static function getInstancia(): PDO
        {
            if (self::$instancia == null){
                $host = envLoader::get('DB_HOST', '127.0.0.1');
                $porta = envLoader::get('DB_PORT', '3306');
                $banco = envLoader::get('DB_NAME');
                $usuario = envLoader::get('DB_USER');
                $senha = envLoader::get('DB_PASS');
                $charset = envLoader::get('DB_CHARSET', 'utf8mb4');

                $dsn = "mysql:host={$host};port={$porta};dbname={$banco};charset{$charset}";

                $opcoes = [
                    //Lança exceções em erros SQL para tratamento controlado
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    //Devolve registros apenas como array associativo (economiza memória)
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    //Desativa emulação de Prepared Statements: força o MySQL a separar query e parâmetros (anti-SQL Injection)
                    PDO::ATTR_EMULATE_PREPARES => false,
                    //Evita conexões persistentes que podem vazar estado de sessão entre requisições
                    PDO::ATTR_PERSISTENT => false,
                ];

                try {
                    self::$instancia = new PDO($dsn, $usuario, $senha, $opcoes);
                } catch (PDOException $e) {
                    //Registra os detalhes técnicos apenas no arquivo interno logs/database.log
                    $logDir = dirname(__DIR__, 2) . '/logs';
                    if (is_dir($logDir)) {
                        $mensagemLog = sprintf(
                            "[%s] Erro de conexão PDO: %s\n",
                            date('Y-m-d H:i:s'),
                            $e->getMessage()
                        );
                        error_log($mensagemLog, 3, $logDir . '/database.log');
                    }

                    //Lança mensagem neutra para não expor o usuário, senha ou IP do banco na tela
                    throw new RuntimeException('Falha interna ao conectar com a base de dados.');
                }
            }

            return self::$instancia;
        }
    }   