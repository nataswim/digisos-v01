<?php

namespace App\Services\WebPush;

use RuntimeException;

/**
 * Outils cryptographiques du protocole Web Push, avec la seule extension OpenSSL de PHP (pas de paquet Composer) :
 * - clés VAPID (courbe P-256) et jeton JWT ES256 (RFC 8292) ;
 * - chiffrement du contenu « aes128gcm » (RFC 8291 / RFC 8188).
 */
class WebPushCrypto
{
    /** Génère une paire de clés VAPID : ['public' => base64url(65 octets), 'private' => base64url(32 octets)]. */
    public static function generateKeys(): array
    {
        [$public, $private] = self::newKeyPair();

        return ['public' => self::b64($public), 'private' => self::b64($private)];
    }

    /** Jeton « Authorization: vapid t=…, k=… » pour l'adresse d'envoi donnée. */
    public static function vapidHeader(string $endpoint, string $publicKey, string $privateKey, string $subject, int $ttl = 43200): string
    {
        $parts = parse_url($endpoint);
        $aud = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

        $header = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64(json_encode(['aud' => $aud, 'exp' => time() + $ttl, 'sub' => $subject], JSON_UNESCAPED_SLASHES));
        $input = $header . '.' . $claims;

        $pem = self::privateKeyPem(self::unb64($privateKey), self::unb64($publicKey));
        if (! openssl_sign($input, $der, $pem, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Signature VAPID impossible (clé privée invalide ?)');
        }

        return 'vapid t=' . $input . '.' . self::b64(self::derToRaw($der)) . ', k=' . $publicKey;
    }

    /**
     * Chiffre le contenu pour un abonnement (clés p256dh et auth du navigateur, en base64url).
     * Renvoie le corps binaire à envoyer avec « Content-Encoding: aes128gcm ».
     */
    public static function encrypt(string $payload, string $userPublicKey, string $userAuth): string
    {
        $uaPublic = self::unb64($userPublicKey);
        $authSecret = self::unb64($userAuth);
        if (strlen($uaPublic) !== 65 || strlen($authSecret) < 16) {
            throw new RuntimeException('Clés d\'abonnement invalides');
        }

        [$asPublic, $asPrivate] = self::newKeyPair();
        $shared = self::ecdh($asPrivate, $asPublic, $uaPublic);

        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $asPublic, $authSecret);
        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Chiffrement impossible');
        }

        return $salt . pack('N', 4096) . chr(65) . $asPublic . $cipher . $tag;
    }

    /** Déchiffre un corps « aes128gcm » (sert aux tests : rôle du navigateur). */
    public static function decrypt(string $body, string $userPrivateKey, string $userPublicKey, string $userAuth): string
    {
        $salt = substr($body, 0, 16);
        $idLen = ord($body[20]);
        $asPublic = substr($body, 21, $idLen);
        $data = substr($body, 21 + $idLen);
        $uaPublic = self::unb64($userPublicKey);

        $shared = self::ecdh(self::unb64($userPrivateKey), $uaPublic, $asPublic);
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $asPublic, self::unb64($userAuth));
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        $plain = openssl_decrypt(substr($data, 0, -16), 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, substr($data, -16));
        if ($plain === false) {
            throw new RuntimeException('Déchiffrement impossible');
        }

        return substr(rtrim($plain, "\0"), 0, -1); // retire le délimiteur 0x02
    }

    /** Vérifie la signature d'un jeton VAPID (sert aux tests). */
    public static function verifyVapid(string $jwt, string $publicKey): bool
    {
        [$h, $c, $s] = explode('.', $jwt);
        $raw = self::unb64($s);
        $pem = self::publicKeyPem(self::unb64($publicKey));

        return openssl_verify($h . '.' . $c, self::rawToDer($raw), $pem, OPENSSL_ALGO_SHA256) === 1;
    }

    // ---------------------------------------------------------------------------------------------

    /** @return array{0: string, 1: string} [clé publique non compressée 65 octets, clé privée 32 octets] */
    public static function newKeyPair(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($key === false) {
            throw new RuntimeException('Génération de clé EC impossible');
        }
        $ec = openssl_pkey_get_details($key)['ec'];

        return ["\x04" . self::pad32($ec['x']) . self::pad32($ec['y']), self::pad32($ec['d'])];
    }

    private static function ecdh(string $privateKey, string $ownPublicKey, string $peerPublicKey): string
    {
        $secret = openssl_pkey_derive(
            openssl_pkey_get_public(self::publicKeyPem($peerPublicKey)),
            openssl_pkey_get_private(self::privateKeyPem($privateKey, $ownPublicKey)),
            32
        );
        if ($secret === false) {
            throw new RuntimeException('Échange de clés impossible');
        }

        return self::pad32($secret);
    }

    /** SubjectPublicKeyInfo P-256 → PEM. */
    private static function publicKeyPem(string $public): string
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $public;

        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    /** ECPrivateKey (SEC1) P-256 → PEM. */
    private static function privateKeyPem(string $d, string $public): string
    {
        $der = hex2bin('30770201010420') . self::pad32($d)
            . hex2bin('a00a06082a8648ce3d030107a144034200') . $public;

        return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
    }

    /** Signature ECDSA DER → r||s (64 octets), format JWT. */
    private static function derToRaw(string $der): string
    {
        $pos = 2;
        if (ord($der[1]) & 0x80) {
            $pos += ord($der[1]) & 0x7f;
        }
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$pos + 1]);
            $int = substr($der, $pos + 2, $len);
            $out .= self::pad32(ltrim($int, "\0"));
            $pos += 2 + $len;
        }

        return $out;
    }

    private static function rawToDer(string $raw): string
    {
        $ints = '';
        foreach (str_split($raw, 32) as $part) {
            $part = ltrim($part, "\0");
            if ($part === '' || ord($part[0]) & 0x80) {
                $part = "\0" . $part;
            }
            $ints .= "\x02" . chr(strlen($part)) . $part;
        }

        return "\x30" . chr(strlen($ints)) . $ints;
    }

    private static function pad32(string $bin): string
    {
        return str_pad(substr($bin, -32), 32, "\0", STR_PAD_LEFT);
    }

    public static function b64(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function unb64(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4));
    }
}
