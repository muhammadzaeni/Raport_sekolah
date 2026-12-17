<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function resolvePerPage(Request $request, int $total): int
    {
        $param = $request->string('per_page', '10')->toString();

        if ($param === 'all') {
            return max(1, $total);
        }

        if (in_array($param, ['10', '30'], true)) {
            return (int) $param;
        }

        return 10;
    }
}
