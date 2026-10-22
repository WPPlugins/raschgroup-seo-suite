<?php


namespace Raschgroup\SeoSuite\traits;

trait Encrypt
{
    private const ENCRYPTION_PREFIX = 'rso:v2:';

    public static function encryptString($string)
    {
        if (!function_exists('sodium_crypto_secretbox')) {
            return false;
        }

        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox((string)$string, $nonce, self::encryptionKey());

        return self::ENCRYPTION_PREFIX . base64_encode($nonce . $ciphertext);
    }

    public static function decryptString($encryption)
    {
        $encryption = (string)$encryption;
        if (str_starts_with($encryption, self::ENCRYPTION_PREFIX)) {
            if (!function_exists('sodium_crypto_secretbox_open')) {
                return false;
            }
            $packed = base64_decode(substr($encryption, strlen(self::ENCRYPTION_PREFIX)), true);
            if (!is_string($packed) || strlen($packed) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
                return false;
            }

            $nonce = substr($packed, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $ciphertext = substr($packed, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return sodium_crypto_secretbox_open($ciphertext, $nonce, self::encryptionKey());
        }

        // Read the former AES-CBC format once so existing installations can be
        // migrated without asking customers to upload their credentials again.
        $iv = base64_decode((string)self::getOption('encryption_iv'), true);
        $key = base64_decode((string)self::getOption('encryption_key'), true);
        if (!is_string($iv) || !is_string($key) || $iv === '' || $key === '') {
            return false;
        }

        return openssl_decrypt($encryption, 'aes-256-cbc', $key, 0, $iv);
    }

    public static function migrateStoredCredentials(): void
    {
        $options = get_option('rsosesu_options');
        if (!is_array($options)) {
            return;
        }

        $stored = (string)($options['rsosesu_google_indexing_json'] ?? '');
        if ($stored === '') {
            unset($options['rsosesu_encryption_iv'], $options['rsosesu_encryption_key']);
            update_option('rsosesu_options', $options);
            return;
        }
        if (str_starts_with($stored, self::ENCRYPTION_PREFIX)) {
            unset($options['rsosesu_encryption_iv'], $options['rsosesu_encryption_key']);
            update_option('rsosesu_options', $options);
            return;
        }

        // Keep the legacy ciphertext and keys untouched unless decryption and
        // authenticated re-encryption both succeed.
        $plaintext = self::decryptString($stored);
        $reencrypted = is_string($plaintext) && $plaintext !== '' ? self::encryptString($plaintext) : false;
        if (!is_string($reencrypted) || $reencrypted === '') {
            return;
        }

        $options['rsosesu_google_indexing_json'] = $reencrypted;
        unset($options['rsosesu_encryption_iv'], $options['rsosesu_encryption_key']);
        update_option('rsosesu_options', $options);
    }

    public static function recryptString($encryption)
    {
        $decryption = self::decryptString($encryption);
        return is_string($decryption) ? self::encryptString($decryption) : false;
    }

    private static function encryptionKey(): string
    {
        return hash_hkdf('sha256', wp_salt('auth'), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'rsosesu-google-indexing-v2');
    }
}
