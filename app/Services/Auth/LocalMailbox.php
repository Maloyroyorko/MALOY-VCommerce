<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Auth;

final class LocalMailbox
{
    public function __construct(private readonly string $directory) {}

    public function deliver(string $recipient, string $purpose, string $token): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Local mailbox unavailable.');
        }
        $file = $this->directory . '/' . bin2hex(random_bytes(16)) . '.json';
        $temporary = $file . '.tmp';
        $previous = umask(0077);
        try {
            $handle = fopen($temporary, 'xb');
            if ($handle === false) {
                throw new \RuntimeException('Local mailbox unavailable.');
            }
            try {
                $message = json_encode(['to' => $recipient, 'purpose' => $purpose, 'token' => $token,
                    'created_at' => gmdate(DATE_ATOM)], JSON_THROW_ON_ERROR);
                if (fwrite($handle, $message) !== strlen($message)) {
                    throw new \RuntimeException('Local mailbox write failed.');
                }
            } finally {
                fclose($handle);
            }
            if (!rename($temporary, $file)) throw new \RuntimeException('Local mailbox publish failed.');
        } finally {
            if (is_file($temporary)) unlink($temporary);
            umask($previous);
        }
    }
}
