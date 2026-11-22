<?php

// app/Support/ServiceJobFilters.php
namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ServiceJobFilters
{
    public static function fromRequest(Request $request): array
    {
        $division = (string) $request->query('division', '');
        $status   = (string) $request->query('status', '');
        $hour     = (string) $request->query('hour', '');
        $product  = (string) $request->query('product', '');
        $sort     = (string) $request->query('sort', '');
        $view     = (string) $request->query('view', '');

        return [
            'search'   => trim((string) $request->query('q')),
            'from'     => self::date($request->query('from')),
            'to'       => self::date($request->query('to')),
            'division' => ($division === 'none' || ctype_digit($division)) ? $division : '',
            'status'   => in_array($status, ['open', 'done'], true) ? $status : '',
            'cs'       => trim((string) $request->query('cs')),
            'hour'     => (ctype_digit($hour) && (int) $hour <= 23) ? (string) (int) $hour : '',
            'product'  => ctype_digit($product) ? $product : '',
            'sort'     => in_array($sort, ['newest', 'oldest', 'longest', 'shortest'], true) ? $sort : 'newest',
            'view'     => in_array($view, ['hour', 'day', 'division', 'product'], true) ? $view : 'hour',
        ];
    }

    private static function date(?string $value): string
    {
        if (! $value) {
            return '';
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return '';
        }
    }
}