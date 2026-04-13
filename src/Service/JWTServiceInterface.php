<?php
namespace App\Service;

interface JWTServiceInterface
{
    public function decodeToken(string $token, string $publicKey): array;
    public function getUserId(string $token, string $publicKey): int;
    public function getUserRoles(string $token, string $publicKey): array;
}