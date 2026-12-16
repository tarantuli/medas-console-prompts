<?php

declare(strict_types=1);

namespace Medas\ConsolePrompts;

use Medas\Core\Attributes\Service;

/**
 * Reads a line from the terminal without showing it. PHP cannot do that itself, so another program reads the line: the
 * shell with `stty` on Linux and macOS, PowerShell on Windows. It shares the terminal, and puts it back in its normal
 * state when it ends, also after Ctrl+C.
 */
#[Service]
readonly class HiddenInput
{
    private const string SHELL_SCRIPT = <<<'SH'
        state=$(stty -g) || exit 2
        trap 'stty "$state"' EXIT
        trap 'exit 130' INT TERM
        stty -echo
        IFS= read -r line || exit 1
        printf '%s' "$line" | base64
        SH;

    // Reads key by key, as Read-Host would show an asterisk per character on the output this reads
    private const string POWERSHELL_SCRIPT = <<<'PS'
        $ErrorActionPreference = 'Stop'
        $line = New-Object Text.StringBuilder
        while (($key = [Console]::ReadKey($true)).Key -ne 'Enter') {
            if ($key.Key -eq 'Backspace') {
                if ($line.Length -gt 0) { [void]$line.Remove($line.Length - 1, 1) }
            }
            elseif ($key.KeyChar -ne [char]0) { [void]$line.Append($key.KeyChar) }
        }
        [Console]::Out.Write([Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($line.ToString())))
        PS;

    /**
     * @return string|null Null when the input cannot be hidden here, or was ended without a line.
     */
    public function readLine(): string|null
    {
        $process = popen(PHP_OS_FAMILY === 'Windows' ? $this->windowsCommand() : $this->shellCommand(), 'r');

        if ($process === false) {
            return null;
        }

        $output = stream_get_contents($process);

        if (pclose($process) !== 0 || $output === false) {
            return null;
        }

        // Base64 on the way here, so no code page or line ending on either side can change it
        $line = base64_decode(preg_replace('/\s+/', '', $output), true);

        return $line === false ? null : $line;
    }

    private function shellCommand(): string
    {
        return 'sh -c ' . escapeshellarg(self::SHELL_SCRIPT) . ' 2>/dev/null';
    }

    private function windowsCommand(): string
    {
        // -EncodedCommand takes UTF-16LE, which for this ASCII script is a zero after every byte
        $encoded = base64_encode(implode("\0", str_split(self::POWERSHELL_SCRIPT)) . "\0");

        return 'powershell -NoProfile -ExecutionPolicy Bypass -EncodedCommand ' . $encoded . ' 2>NUL';
    }
}
