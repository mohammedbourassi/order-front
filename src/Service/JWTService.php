<?php

namespace App\Service;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTService implements JWTServiceInterface
{
    public function decodeToken(string $token, string $publicKeyPath): array
    {
        try {
            
            $publicKey = file_get_contents($publicKeyPath);
            $result = JWT::decode($token, new Key($publicKey, 'RS256')); //RS256 size 2048 security_algorithm RSASHA256
            return (array) $result;
            

        } catch (\Exception $e) {
            throw new \InvalidArgumentException('Invalid token: ' . $e->getMessage());
        }
    }

    public function getUserId(string $token, string $publicKey): int
    {
        $decodedToken = $this->decodeToken($token, $publicKey);
        return $decodedToken['userId'];
    }

    public function getUserRoles(string $token, string $publicKey): array
    {
        $decodedToken = $this->decodeToken($token, $publicKey);

        return $decodedToken['roles'] ?? [];
    }
}