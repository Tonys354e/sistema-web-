<?php

namespace App\Database;

use Illuminate\Database\PostgresConnection;

class PostgresConnectionPrueba extends PostgresConnection
{
    protected function getDefaultQueryGrammar()
    {
        return new PostgresGrammarPrueba($this);
    }
}
