<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as Middleware;

/**
 * Laravel CSRF protection, also accepting the token under the field name the
 * DARIS forms and scripts send ("csrf_token") alongside Laravel's "_token"
 * and the X-CSRF-TOKEN / X-XSRF-TOKEN headers. The token itself is Laravel's
 * session token.
 */
class ValidateCsrfToken extends Middleware
{
    protected function getTokenFromRequest($request)
    {
        $token = $request->input('csrf_token');

        if (is_string($token) && $token !== '') {
            return $token;
        }

        $json = $request->isJson() ? $request->json('csrf_token') : null;
        if (is_string($json) && $json !== '') {
            return $json;
        }

        return parent::getTokenFromRequest($request);
    }
}
