<?php

namespace App\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

abstract class Controller
{
    /** Phone numbers: digits, spaces, + ( ) / . - (6–25 characters). */
    public const PHONE = 'regex:/^\+?[0-9 ()\/.\-]{6,25}$/';

    public const SLUG = 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * Validates and returns the data. On failure: JSON 422 for AJAX, otherwise back to the
     * form with errors, old input and a short summary message (German site / English admin).
     */
    protected function check(Request $r, array $rules, array $messages = []): array
    {
        $v = Validator::make($r->all(), $rules, $messages);
        if ($v->fails()) {
            $msg = $r->is('admin', 'admin/*') ? 'Please correct the highlighted fields.' : 'Bitte prüfen Sie die markierten Felder.';
            throw new HttpResponseException($r->expectsJson()
                ? response()->json(['message' => $msg, 'errors' => $v->errors()], 422)
                : back()->withErrors($v)->withInput($r->except(['password', 'password_confirmation', '_token']))->with('error', $msg));
        }

        return $v->validated();
    }

    /** Field error raised by a business rule after validation. */
    protected function fail(Request $r, string $field, string $message): never
    {
        $this->check($r, [$field => [fn ($a, $v, $fail) => $fail($message)]]);
        throw new \LogicException('unreachable');
    }
}
