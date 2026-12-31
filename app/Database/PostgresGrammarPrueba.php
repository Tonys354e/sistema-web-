<?php

namespace App\Database;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\PostgresGrammar;

/**
 * Solo para la publicación de prueba en PostgreSQL. Reproduce lo que en MySQL da el cotejamiento
 * utf8mb4_spanish_ci: las búsquedas y el nombre de usuario no distinguen mayúsculas ni tildes.
 */
class PostgresGrammarPrueba extends PostgresGrammar
{
    protected function whereBasic(Builder $query, $where)
    {
        $operador = strtolower($where['operator']);

        if ($operador === 'like') {
            return "unaccent({$this->wrap($where['column'])}::text) ilike unaccent({$this->parameter($where['value'])})";
        }

        if ($operador === '=' && is_string($where['column']) && str_ends_with($where['column'], 'nombre_usuario')) {
            return "lower({$this->wrap($where['column'])}) = lower({$this->parameter($where['value'])})";
        }

        return parent::whereBasic($query, $where);
    }

    /** Traduce la consulta booleana de MySQL («+agua* +riego*») a la de PostgreSQL («agua:* & riego:*»). */
    public function whereFullText(Builder $query, $where)
    {
        if (($where['options']['mode'] ?? null) !== 'boolean') {
            return parent::whereFullText($query, $where);
        }

        $columnas = collect($where['columns'])->map(fn ($c) => "coalesce({$this->wrap($c)}, '')")->implode(" || ' ' || ");
        $valor = $this->parameter($where['value']);

        return "to_tsvector('simple', unaccent({$columnas})) @@ to_tsquery('simple', unaccent(replace(replace(replace({$valor}, '+', ''), '*', ':*'), ' ', ' & ')))";
    }
}
