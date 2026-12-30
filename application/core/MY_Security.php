<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Mantém apenas o cookie do CSRF (double-submit) acessível via JS (assets/js/csrf.js),
 * enquanto todos os demais cookies e sessão usam HttpOnly = true.
 */
class MY_Security extends CI_Security
{
    public function csrf_set_cookie()
    {
        $secure = (bool) config_item('cookie_secure');

        if ($secure && ! is_https()) {
            return false;
        }

        setcookie(
            $this->_csrf_cookie_name,
            $this->_csrf_hash,
            [
                'expires' => time() + $this->_csrf_expire,
                'path' => config_item('cookie_path'),
                'domain' => config_item('cookie_domain'),
                'secure' => $secure,
                'httponly' => false,
                'samesite' => 'Strict',
            ]
        );

        log_message('info', 'CSRF cookie sent');

        return $this;
    }
}
