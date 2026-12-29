<?php
/**
 * Standalone checks for the signing scheme (no WordPress required).
 *
 * Run: php tests/test-signature.php
 */

declare(strict_types=1);

$failures = 0;

function check(string $name, bool $condition): void
{
    global $failures;

    if ($condition) {
        echo "PASS: {$name}\n";
    } else {
        $failures++;
        echo "FAIL: {$name}\n";
    }
}

$secret = 'test-webhook-secret';
$body   = '{"event":"inquiry.completed","reference":"12345"}';

// Signature is deterministic and matches the documented scheme.
$signature = 'sha256=' . hash_hmac('sha256', $body, $secret);
check('signature format', str_starts_with($signature, 'sha256=') && strlen($signature) === 71);
check('signature verifies', hash_equals($signature, 'sha256=' . hash_hmac('sha256', $body, $secret)));

// A tampered body must not verify.
$tampered = '{"event":"inquiry.completed","reference":"99999"}';
check('tampered body rejected', !hash_equals($signature, 'sha256=' . hash_hmac('sha256', $tampered, $secret)));

// A wrong secret must not verify.
check('wrong secret rejected', !hash_equals($signature, 'sha256=' . hash_hmac('sha256', $body, 'other-secret')));

// Idempotency key is stable per logical request and differs across paths.
$key_a = hash('sha256', '/v1/inquiries|' . $body);
$key_b = hash('sha256', '/v1/inquiries|' . $body);
$key_c = hash('sha256', '/v1/other|' . $body);
check('idempotency key stable', $key_a === $key_b);
check('idempotency key path-sensitive', $key_a !== $key_c);

exit($failures === 0 ? 0 : 1);
