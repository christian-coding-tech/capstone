<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../auth/password_reset_service.php';

final class PasswordResetServiceTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec(
            "CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id TEXT NOT NULL,
                email TEXT,
                password TEXT NOT NULL,
                status TEXT NOT NULL
            )"
        );
        $this->pdo->exec(
            "CREATE TABLE password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token TEXT NOT NULL,
                expires_at TEXT NOT NULL,
                used INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            )"
        );
        $this->pdo->exec(
            "INSERT INTO users (user_id, email, password, status)
             VALUES ('STU001', 'student@example.test', 'legacy-password', 'active')"
        );
    }

    public function testLegacyPlaintextIsUpgradedAndHashedPasswordsVerify(): void
    {
        $legacy = verifyAccountPassword('legacy-password', 'legacy-password');
        self::assertTrue($legacy['valid']);
        self::assertNotSame('legacy-password', $legacy['replacement']);
        self::assertTrue(password_verify('legacy-password', $legacy['replacement']));

        $hash = hashAccountPassword('a-secure-password');
        $modern = verifyAccountPassword('a-secure-password', $hash);
        self::assertTrue($modern['valid']);
        self::assertNull($modern['replacement']);
        self::assertFalse(verifyAccountPassword('wrong-password', $hash)['valid']);
    }

    public function testResetRequestRequiresActiveUserAndMatchingEmailAndHashesToken(): void
    {
        $now = new DateTimeImmutable('2026-12-22 10:00:00');
        self::assertNull(createPasswordResetRequest($this->pdo, 'STU001', 'wrong@example.test', $now));
        self::assertNull(createPasswordResetRequest($this->pdo, 'MISSING', 'student@example.test', $now));

        $request = createPasswordResetRequest($this->pdo, 'STU001', 'STUDENT@example.test', $now);
        self::assertNotNull($request);
        self::assertSame('student@example.test', $request['email']);
        self::assertSame(64, strlen($request['token']));
        self::assertNotSame($request['token'], $request['token_hash']);

        $storedToken = $this->pdo->query('SELECT token FROM password_resets')->fetchColumn();
        self::assertSame(hash('sha256', $request['token']), $storedToken);
        self::assertTrue(isPasswordResetTokenValid($this->pdo, $request['token'], $now));

        $this->pdo->exec("UPDATE users SET status = 'inactive' WHERE user_id = 'STU001'");
        self::assertNull(createPasswordResetRequest($this->pdo, 'STU001', 'student@example.test', $now));
    }

    public function testResetRequestsAreLimitedToThreePerHour(): void
    {
        $now = new DateTimeImmutable('2026-12-22 10:00:00');
        for ($attempt = 0; $attempt < 3; $attempt++) {
            self::assertNotNull(createPasswordResetRequest($this->pdo, 'STU001', 'student@example.test', $now));
        }

        self::assertNull(createPasswordResetRequest(
            $this->pdo,
            'STU001',
            'student@example.test',
            $now->modify('+30 minutes')
        ));
        self::assertSame(3, (int) $this->pdo->query('SELECT COUNT(*) FROM password_resets')->fetchColumn());
    }

    public function testResetExpiresAndCanOnlyBeUsedOnce(): void
    {
        $now = new DateTimeImmutable('2026-12-22 10:00:00');
        $request = createPasswordResetRequest($this->pdo, 'STU001', 'student@example.test', $now);
        self::assertNotNull($request);
        self::assertFalse(isPasswordResetTokenValid($this->pdo, $request['token'], $now->modify('+1 hour')));
        self::assertFalse(completePasswordReset($this->pdo, $request['token'], 'new-password-123', $now->modify('+1 hour')));

        self::assertFalse(completePasswordReset($this->pdo, $request['token'], 'short', $now));
        self::assertTrue(completePasswordReset($this->pdo, $request['token'], 'new-password-123', $now));
        self::assertFalse(completePasswordReset($this->pdo, $request['token'], 'another-password-123', $now));

        $storedPassword = $this->pdo->query("SELECT password FROM users WHERE user_id = 'STU001'")->fetchColumn();
        self::assertNotSame('new-password-123', $storedPassword);
        self::assertTrue(password_verify('new-password-123', $storedPassword));
        self::assertSame(1, (int) $this->pdo->query('SELECT used FROM password_resets')->fetchColumn());
    }

    public function testResetUrlRequiresHttpsExceptForLocalDevelopment(): void
    {
        $token = str_repeat('a', 64);
        self::assertSame(
            'https://campus.example/capstone/password_reset.php?token=' . $token,
            buildPasswordResetUrl('https://campus.example/capstone', $token)
        );
        self::assertSame(
            'http://localhost/capstone/password_reset.php?token=' . $token,
            buildPasswordResetUrl('http://localhost/capstone', $token)
        );
        $this->expectException(InvalidArgumentException::class);
        buildPasswordResetUrl('http://campus.example', $token);
    }

    public function testResetPasswordMustMeetLengthAndByteLimits(): void
    {
        self::assertFalse(isValidResetPassword('too-short'));
        self::assertTrue(isValidResetPassword('a-valid-passphrase'));
        self::assertFalse(isValidResetPassword(str_repeat('a', 73)));
    }
}
