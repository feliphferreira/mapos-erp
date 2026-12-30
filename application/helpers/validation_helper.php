<?php

use Piggly\Pix\Parser;

if (! function_exists('multiplica_cnpj')) {
    function multiplica_cnpj($cnpj, $posicao = 5)
    {
        $calculo = 0;
        $cnpj = strtoupper((string) $cnpj);

        for ($i = 0; $i < strlen($cnpj); $i++) {
            $calculo += (ord($cnpj[$i]) - 48) * $posicao;
            $posicao--;
            if ($posicao < 2) {
                $posicao = 9;
            }
        }

        return $calculo;
    }
}

if (! function_exists('valid_cnpj')) {
    function valid_cnpj($cnpj)
    {
        $cnpj_original = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', (string) $cnpj));

        if (! preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $cnpj_original)) {
            return false;
        }
        if (preg_match('/^([0-9A-Z])\1{13}$/', $cnpj_original)) {
            return false;
        }

        $primeiros_numeros_cnpj = substr($cnpj_original, 0, 12);
        $primeiro_calculo = multiplica_cnpj($primeiros_numeros_cnpj);
        $primeiro_digito = ($primeiro_calculo % 11) < 2 ? 0 : 11 - ($primeiro_calculo % 11);
        $primeiros_numeros_cnpj .= $primeiro_digito;

        $segundo_calculo = multiplica_cnpj($primeiros_numeros_cnpj, 6);
        $segundo_digito = ($segundo_calculo % 11) < 2 ? 0 : 11 - ($segundo_calculo % 11);
        $cnpjGerado = $primeiros_numeros_cnpj . $segundo_digito;

        return $cnpjGerado === $cnpj_original;
    }
}

if (! function_exists('valid_cpf')) {
    function valid_cpf($cpf)
    {
        // Extrai somente os números
        $cpf = preg_replace('/[^0-9]/is', '', $cpf);

        // Verifica se foi informado todos os digitos corretamente
        if (strlen($cpf) != 11) {
            return false;
        }

        // Verifica se foi informada uma sequência de digitos repetidos. Ex: 111.111.111-11
        if (preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }

        // Faz o calculo para validar o CPF
        for ($t = 9; $t < 11; $t++) {
            for ($d = 0, $c = 0; $c < $t; $c++) {
                $d += $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % 11) % 10;
            if ($cpf[$c] != $d) {
                return false;
            }
        }

        return true;
    }
}

if (! function_exists('verific_cpf_cnpj')) {
    function verific_cpf_cnpj($cpfCnpjValor)
    {
        $alnum = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', (string) $cpfCnpjValor));

        if (strlen($alnum) === 11 && ctype_digit($alnum)) {
            return valid_cpf($alnum);
        }

        if (strlen($alnum) === 14) {
            return valid_cnpj($alnum);
        }

        return false;
    }
}

if (! function_exists('unique')) {
    function unique($value, $params)
    {
        $CI = &get_instance();
        $CI->load->database();

        $CI->form_validation->set_message('unique', 'O campo %s já está cadastrado.');

        [$table, $field, $current_id, $key] = explode('.', $params);

        $query = $CI->db->select()->from($table)->where($field, $value)->limit(1)->get();

        if ($query->row() && $query->row()->{$key} != $current_id) {
            return false;
        } else {
            return true;
        }
    }
}

if (! function_exists('valid_pix_key')) {
    function valid_pix_key($value)
    {
        if (Parser::validateDocument($value)) {
            return true;
        }

        if (Parser::validateEmail($value)) {
            return true;
        }

        if (Parser::validatePhone($value)) {
            return true;
        }

        if (Parser::validateRandom($value)) {
            return true;
        }

        return false;
    }
}
