<?php

namespace App\Security;

use App\Enum\UserRole;
use App\Security\ApiUser;
use App\Service\JWTServiceInterface;
use App\Service\RedisServiceInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class JwtAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private JWTServiceInterface $jwtService,
        private string $projectDir,
        private string $jwtPublicKey,
        private string $jwtAlgorithm,
        private RedisServiceInterface $redis
    ) {}

    public function supports(Request $request): ?bool
    {
        return $request->headers->has('Authorization')
            && str_starts_with($request->headers->get('Authorization'), 'Bearer ');
    }

    public function authenticate(Request $request): Passport
    {
        $authHeader = $request->headers->get('Authorization');

        if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            throw new AuthenticationException('Missing or invalid Authorization header');
        }

        $token = $matches[1];

        try {
            $publicKeyPath = $this->projectDir . '/' . $this->jwtPublicKey;

            $payload = $this->jwtService->decodeToken(
                $token,
                $publicKeyPath,
                $this->jwtAlgorithm
            );

            /**
             * USER ID (from gateway JWT)
             */
            $userId = $payload['nameid'] ?? null;

            if (!$userId) {
                throw new AuthenticationException('Invalid token: missing userId');
            }

            /**
             * ROLE MAPPING (FIXED FLATTENING)
             */
            $roleNumbers = $payload['role'] ?? [];
            $roles = [];

            foreach ($roleNumbers as $roleNumber) {
                $enum = UserRole::tryFrom($roleNumber);

                if ($enum) {
                    // flatten roles (IMPORTANT FIX)
                    $roles = array_merge($roles, $enum->toRoles());
                }
            }

            $roles = array_values(array_unique($roles));

            /**
             * REDIS CACHE
             */
            $redisKey = "user:$userId:roles";

            $redisData = $this->redis->get($redisKey);

            if ($redisData !== false && $redisData !== null && $redisData !== '[]') {
                $decoded = json_decode($redisData, true);

                if (is_array($decoded)) {
                    $roles = $decoded;
                }
            } else {
                $this->redis->set($redisKey, json_encode($roles));
            }

            /**
             * SAFETY FALLBACK
             */
            if (empty($roles)) {
                $roles = [];
            }

        } catch (\Exception $e) {
            throw new AuthenticationException('Invalid token: ' . $e->getMessage());
        }

        return new SelfValidatingPassport(
            new UserBadge($userId, fn($id) => new ApiUser($id, $roles))
        );
    }

    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token,
        string $firewallName
    ): ?Response {
        return null;
    }

    public function onAuthenticationFailure(
        Request $request,
        AuthenticationException $exception
    ): ?Response {
        return new JsonResponse([
            'error' => $exception->getMessage()
        ], Response::HTTP_UNAUTHORIZED);
    }
}