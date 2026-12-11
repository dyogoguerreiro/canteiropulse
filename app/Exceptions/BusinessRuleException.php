<?php

namespace App\Exceptions;

use DomainException;

/**
 * Regra de negócio violada (ex.: arquivar obra em andamento, remover o último administrador).
 * Nas telas vira um aviso de erro e o usuário volta ao formulário (bootstrap/app.php).
 */
class BusinessRuleException extends DomainException {}
