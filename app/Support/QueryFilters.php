<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * O Spring Data faz binding de parâmetros repetidos (`?nomes=A&nomes=B`) em
 * List<String>. O PHP colapsa chaves repetidas para o último valor, então este
 * helper reconstrói as listas a partir da query string bruta para preservar o
 * contrato dos filtros.
 */
class QueryFilters
{
    /**
     * @return array<string, mixed>
     */
    public static function from(Request $request): array
    {
        $raw = (string) $request->server('QUERY_STRING', '');

        if ($raw === '') {
            return $request->query();
        }

        $resultado = [];

        foreach (explode('&', $raw) as $parte) {
            if ($parte === '') {
                continue;
            }

            $posicao = strpos($parte, '=');

            if ($posicao === false) {
                $chave = urldecode($parte);
                $valor = '';
            } else {
                $chave = urldecode(substr($parte, 0, $posicao));
                $valor = urldecode(substr($parte, $posicao + 1));
            }

            // Normaliza chaves no formato `nomes[]`.
            $chave = rtrim($chave, '[]');

            if (array_key_exists($chave, $resultado)) {
                if (! is_array($resultado[$chave])) {
                    $resultado[$chave] = [$resultado[$chave]];
                }

                $resultado[$chave][] = $valor;
            } else {
                $resultado[$chave] = $valor;
            }
        }

        return $resultado;
    }
}
