<?php

declare(strict_types=1);

namespace App\Jwt;

use DateInterval;
use DateTimeImmutable;
use Lcobucci\JWT\Encoding\ChainedFormatter;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token;
use Lcobucci\JWT\Token\Builder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\RegisteredClaims;
use Lcobucci\JWT\Validation\Constraint;
use Lcobucci\JWT\Validation\Validator;

readonly class JwtProvider
{
    private const int TTL_MINUTES = 15;

    private const int REFRESH_TTL_DAYS = 30;

    public function __construct(
        private string $secret,
        private string $issuer = 'auth-service',
    ) {}

    public function generateAccessToken(string $userId, string $role): string
    {
        $now = new DateTimeImmutable();

        $token = (new Builder(new JoseEncoder(), ChainedFormatter::default()))
            ->issuedBy($this->issuer)
            ->relatedTo($userId)
            ->identifiedBy(bin2hex(random_bytes(16)))
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($now->add(new DateInterval('PT' . self::TTL_MINUTES . 'M')))
            ->withClaim('role', $role)
            ->getToken(new Sha256(), $this->signingKey())
        ;

        return $token->toString();
    }

    public function generateRefreshToken(string $userId): string
    {
        $now = new DateTimeImmutable();

        $token = (new Builder(new JoseEncoder(), ChainedFormatter::default()))
            ->issuedBy($this->issuer)
            ->relatedTo($userId)
            ->identifiedBy(bin2hex(random_bytes(16)))
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($now->add(new DateInterval('P' . self::REFRESH_TTL_DAYS . 'D')))
            ->withClaim('type', 'refresh')
            ->getToken(new Sha256(), $this->signingKey())
        ;

        return $token->toString();
    }

    public function parse(string $jwt): Token
    {
        $token = (new Parser(new JoseEncoder()))->parse($jwt);

        $this->validate($token);

        return $token;
    }

    public function getSubject(Token $token): string
    {
        return $token->claims()->get(RegisteredClaims::SUBJECT);
    }

    public function getRole(Token $token): string
    {
        return $token->claims()->get('role', '');
    }

    private function validate(Token $token): void
    {
        $validator = new Validator();
        $algorithm = new Constraint\SignedWith(new Sha256(), $this->signingKey());

        if (! $validator->validate($token, $algorithm, new Constraint\StrictValidAt())) {
            throw new \InvalidArgumentException('Invalid token');
        }
    }

    private function signingKey(): InMemory
    {
        return InMemory::plainText($this->secret);
    }
}
