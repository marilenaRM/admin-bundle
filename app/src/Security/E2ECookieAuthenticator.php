<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

final class E2ECookieAuthenticator extends AbstractAuthenticator
{
    public function supports(Request $request): ?bool
    {
        return $request->cookies->has('AUTH');
    }

    public function authenticate(Request $request): Passport
    {
        try {
            $data = json_decode((string) $request->cookies->get('AUTH'), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new AuthenticationException('Malformed AUTH cookie.', 0, $exception);
        }

        $identifier = \is_array($data) ? ($data['id'] ?? null) : null;
        if (!\is_string($identifier) || '' === $identifier) {
            throw new AuthenticationException('AUTH cookie is missing a user identifier.');
        }

        return new SelfValidatingPassport(new UserBadge($identifier));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new Response('Authentication failed.', Response::HTTP_UNAUTHORIZED);
    }
}
