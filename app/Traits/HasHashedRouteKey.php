<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasHashedRouteKey
{
    public function getRouteKey(): mixed
    {
        $key = (int) $this->getKey();

        return $key > 0 ? self::encodeRouteHash($key, $this->getTable()) : null;
    }

    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        if (! is_string($value)) {
            return null;
        }

        $decodedId = self::decodeRouteHash($value, $this->getTable());
        if ($decodedId === null) {
            return null;
        }

        return $this->where($this->getRouteKeyName(), $decodedId)->first();
    }

    public static function encodeRouteHash(int $id, string $domain = 'model'): string
    {
        $secret = (string) config('app.key');
        $nonce = substr(hash_hmac('sha256', "nonce:{$domain}:{$id}", $secret, true), 0, 4);
        $mask = substr(hash_hmac('sha256', "mask:{$domain}:".$nonce, $secret, true), 0, 8);
        $maskedId = pack('J', $id) ^ $mask;
        $mac = substr(hash_hmac('sha256', "mac:{$domain}:".$nonce.$maskedId, $secret, true), 0, 4);

        return bin2hex($nonce.$maskedId.$mac);
    }

    public static function decodeRouteHash(string $token, string $domain = 'model'): ?int
    {
        if (! preg_match('/^[0-9a-f]{32}$/', $token)) {
            return null;
        }

        $binary = hex2bin($token);
        if ($binary === false || strlen($binary) !== 16) {
            return null;
        }

        $secret = (string) config('app.key');
        $nonce = substr($binary, 0, 4);
        $maskedId = substr($binary, 4, 8);
        $mac = substr($binary, 12, 4);

        $expectedMac = substr(hash_hmac('sha256', "mac:{$domain}:".$nonce.$maskedId, $secret, true), 0, 4);
        if (! hash_equals($expectedMac, $mac)) {
            return null;
        }

        $mask = substr(hash_hmac('sha256', "mask:{$domain}:".$nonce, $secret, true), 0, 8);
        $unpacked = unpack('J', $maskedId ^ $mask);
        $id = (int) ($unpacked[1] ?? 0);

        if ($id <= 0) {
            return null;
        }

        $expectedNonce = substr(hash_hmac('sha256', "nonce:{$domain}:{$id}", $secret, true), 0, 4);

        return hash_equals($expectedNonce, $nonce) ? $id : null;
    }
}
