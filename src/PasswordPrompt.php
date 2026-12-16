<?php

declare(strict_types=1);

namespace Medas\ConsolePrompts;

use Medas\Console\Printable;

/**
 * A `TextPrompt` whose response does not show while it is typed. The response is not trimmed: a space can be part of a
 * password.
 */
readonly class PasswordPrompt extends TextPrompt implements HidesInput
{
    public function __construct(
        \Closure|null  $validator = null,
        Printable|null $message = null,
        Printable|null $prompt = null,
        Printable|null $invalidResponseMessage = null,
    )
    {
        parent::__construct($validator, $message, $prompt, $invalidResponseMessage, doTrim: false);
    }
}
