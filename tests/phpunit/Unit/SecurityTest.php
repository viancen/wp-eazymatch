<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Tests\Unit;

use EazyMatch\WordPress\Security\Altcha;
use EazyMatch\WordPress\Security\FormToken;
use WP_UnitTestCase;

final class SecurityTest extends WP_UnitTestCase
{
    /** @param array<string, mixed> $challenge */
    private static function solve(array $challenge): string
    {
        for ($n = 0; $n <= (int) $challenge['maxnumber']; $n++) {
            if (hash('sha256', $challenge['salt'] . $n) === $challenge['challenge']) {
                return base64_encode((string) wp_json_encode(['algorithm' => 'SHA-256', 'challenge' => $challenge['challenge'], 'number' => $n, 'salt' => $challenge['salt'], 'signature' => $challenge['signature']]));
            }
        }
        self::fail('Geen oplossing gevonden');
    }

    public function test_altcha_accepts_a_solution_once(): void
    {
        $altcha = new Altcha();
        $payload = self::solve($altcha->challenge());

        self::assertTrue($altcha->verify($payload));
        self::assertFalse($altcha->verify($payload), 'Een oplossing mag maar één keer gebruikt worden.');
    }

    public function test_altcha_rejects_tampering(): void
    {
        $altcha = new Altcha();
        $data = json_decode((string) base64_decode(self::solve($altcha->challenge())), true);
        $data['number'] = (int) $data['number'] + 1;

        self::assertFalse($altcha->verify(base64_encode((string) wp_json_encode($data))));
        self::assertFalse($altcha->verify(''));
        self::assertFalse($altcha->verify('geen-json'));
    }

    public function test_form_token_is_bound_to_its_action(): void
    {
        $token = FormToken::create('react');

        self::assertTrue(FormToken::verify('react', $token));
        self::assertFalse(FormToken::verify('apply', $token));
        self::assertFalse(FormToken::verify('react', $token . 'x'));
    }
}
