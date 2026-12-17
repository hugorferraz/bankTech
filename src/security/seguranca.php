<?php
    declare(strict_types=1);
    namespace BankTech\Security;
    use RuntimeException;

    final class Seguranca 
    {
        /** Inicializa todos os cabeçalhos defensivos, deve ser chamado no início de cada requisição antes de qualquer echo/HTML */
        public static function inicializar() : void{
            self::enviarCabelhostHttp();
            self::iniciarSessaoSegura();
        }

        /** Envia cabeçalhos de segurança HTTP */
        private static function enviarCabelhostHttp() : void{
            if (headers_sent()) {
                return;
            }

            //Impede que o navegador tente adivinhar o tipo MIME de arquivos
            header('X-Content-Type-Options: nosniff');

            //Bloqueia o carregamento do sistema dentro de iframes externos
            header('X-Frame-Options: DENY');

            //Controla quais informações de origem são enviadas ao clicar em links externos
            header('Referrer-Policy: strict-origin-when-cross-origin');
                                                                                                                
            //Content Security Policy (CSP): permite recursos apenas do próprio domínio ('self') e do CDN oficial do Bootstrap para estilização e scripts
            $csp = "default-src 'self'; "
            . "script-src 'self' https://cdn.jsdelivr.net; "
            . "style-src 'self' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
            . "img-src 'self' data:; "
            . "font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com; "
            . "connect-src 'self'; "
            . "frame-ancestors 'none';";

            header("Content-Security-Policy: {$csp}");
        }

        //Configura parâmetros rígidos de cookie e inicia a seesão PHP
        private static function iniciarSessaoSegura() : void {
            if (session_status() === PHP_SESSION_ACTIVE) {
                return;
            }

            //Define nome customizado para não expor o padrão 'PHPSESSID'
            session_name('BANKTECH_SESSID');

            //Impede que o ID da sessão seja passado pela URL (?BANKTECH_SESSID=...)
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_strict_mode', '1');

            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

            session_set_cookie_params([
                'lifetime' => 0,            //Expira ao fechar o navegador
                'path' => '/',
                'domain' => '',
                'secure' => $isHttps,       //Em localhost HTTP fica false; em produção HTTPS ativa true automaticamente
                'httponly' => true,         //CRÍTICO: Impede acesso ao cookie via document.cookie (anti-XSS)
                'samesite' => 'Strict',     //CRÍTICO: Bloqueia envio do cookie em requisições cross-site (anti-CSRF)
            ]);

            session_start();
        }

        //Regenera o ID da sessão mantendo os dados.
        //Obrigatório chamar imediamente após o login bem-sucedido (anti-Session Fixation).
        public static function regenerarSessao() : void {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
        }

        //Gera ou retorna o token CSRF criptográfico da sessão atual.
        public static function gerarTokenCsrf() : string{
            if (empty($_SESSION['csrf_token'])){
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }

            return $_SESSION['csrf_token'];
        }

        //Valida o token CSRF recebido em formulários ou headers de API
        //Usa hash_equals() para prevenir ataques de temporização (Timing Attacks)
        public static function validarTokenCsrf(?string $tokenRecebido) : void{
            $tokenSessao = $_SESSION['csrf_token'] ?? '';

            if (!is_string($tokenRecebido) || $tokenSessao === '' || !hash_equals($tokenSessao, $tokenRecebido)){
                http_response_code(403);
                throw new RuntimeException('Token de segurança CSRF inválido ou expirado.');
            }
        }

        //Escapa strings para exibição segura no HTML (anti-XSS).
        public static function escapar(?string $texto) : string{
            return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
    }
