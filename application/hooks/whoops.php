<?php

class WhoopsHook
{
    public function bootWhoops()
    {
        if (! defined('ENVIRONMENT') || ENVIRONMENT !== 'development') {
            return;
        }
        if (! class_exists('\Whoops\Run')) {
            return;
        }

        $whoops = new \Whoops\Run();
        $whoops->silenceErrorsInPaths('/Session|Unknown/i', E_WARNING | E_NOTICE | E_DEPRECATED);

        $handler = new \Whoops\Handler\PrettyPageHandler();
        foreach (array_merge($_ENV, $_SERVER) as $key => $val) {
            if (preg_match('/(DB_|PASS|SECRET|TOKEN|KEY|SMTP|API_|AUTH|COOKIE)/i', (string) $key)) {
                $handler->blacklist('_ENV', (string) $key);
                $handler->blacklist('_SERVER', (string) $key);
            }
        }

        $whoops->pushHandler($handler);
        $whoops->register();
    }
}
