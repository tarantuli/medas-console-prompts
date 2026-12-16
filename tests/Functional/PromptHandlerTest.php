<?php

declare(strict_types=1);

namespace Medas\ConsolePromptsTest\Functional;

use Medas\ConsolePrompts\{OptionsPrompt, PasswordPrompt, PromptHandler};
use PHPUnit\Framework\TestCase;

class PromptHandlerTest extends TestCase
{
    public function testOptionsPrompt(): void
    {
        $prompt = new OptionsPrompt(['a', 'b', 'c']);
        $result = service(PromptHandler::class)->handleTest($prompt, ['', 'd', 'a', 'z']);

        self::assertTrue($result->gotResponse);
        self::assertEquals('a', $result->response);
        self::assertEquals(['', 'd'], $result->invalidResponses);
    }

    public function testAPasswordIsNotTrimmed(): void
    {
        $prompt = new PasswordPrompt(fn(string $value) => strlen($value) >= 8);
        $result = service(PromptHandler::class)->handleTest($prompt, ['short', ' with spaces ']);

        self::assertSame(' with spaces ', $result->response);
        self::assertSame(['short'], $result->invalidResponses);
    }
}
