<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Usuário/organização proprietária do repositório no GitHub.
 */
$config['github_user'] = 'feliphferreira';

/**
 * Nome do repositório no GitHub.
 */
$config['github_repo'] = 'mapos-erp';

/**
 * Branch principal utilizada como referência.
 */
$config['github_branch'] = 'main';

/**
 * Canal padrão de atualizações (stable | beta | canary).
 */
$config['github_channel'] = 'stable';

/**
 * Verifica automaticamente por novas versões no GitHub em segundo plano.
 */
$config['github_auto_check'] = true;

/**
 * Tempo de cache (em segundos) entre consultas automáticas à API do GitHub.
 * Padrão: 21600 segundos (6 horas).
 */
$config['github_cache_ttl'] = 21600;

/**
 * Chave legada mantida para compatibilidade retroativa.
 */
$config['current_commit'] = '';

/**
 * Lista legada de arquivos ignorados mantida para compatibilidade.
 */
$config['ignored_files'] = [];

/**
 * Remove arquivos temporários após aplicar uma atualização.
 */
$config['clean_update_files'] = true;
