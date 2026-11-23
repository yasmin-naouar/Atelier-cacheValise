<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * An operation refused by a business rule. The message is shown to the user.
 */
class BusinessRuleException extends RuntimeException
{
    public function render(): RedirectResponse
    {
        return back()->with('error', $this->getMessage());
    }

    public function report(): bool
    {
        return true; // expected: nothing to log
    }
}
