<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

defined('BX_DOL') or die('hack attempt');

/**
 * A bounded set of simultaneous transfers per profile, shared across forms.
 * Each file starts with the SHA-256 digest of the transfer scope, then the
 * contiguous bytes already acknowledged. No client path or persisted token.
 */
class BxDolUploadChunks
{
    public const PREFIX = 'upload-part-';
    private const SLOTS = 4;
    private const HEADER = 64;

    public static function partSize(): int
    {
        $iSize = 4 * 1024 * 1024;
        $iPost = return_bytes(ini_get('post_max_size'));
        $iUpload = return_bytes(ini_get('upload_max_filesize'));
        if ($iPost > 0) {
            $iSize = min($iSize, $iPost - 65536); // Multipart overhead.
        }
        return max(0, $iUpload > 0 ? min($iSize, $iUpload) : $iSize);
    }

    // Check the inode after locking. Another request may have finished
    // the transfer and reused the same slot while we were opening it.
    private static function lock($rFile, string $sPath, bool $bNew = false): bool
    {
        // A creator waits for a racing prune. Continuations and pruning
        // never wait on an active writer.
        if (!flock($rFile, $bNew ? LOCK_EX : LOCK_EX | LOCK_NB)) {
            if ($bNew && self::sameFile($rFile, $sPath)) {
                unlink($sPath);
            }
            return false;
        }

        return self::sameFile($rFile, $sPath);
    }

    private static function sameFile($rFile, string $sPath): bool
    {
        clearstatcache(true, $sPath);
        return fstat($rFile)['ino'] === @fileinode($sPath);
    }

    public static function prune(string $sPath, int $iLifetime): bool
    {
        // Do not compete with a parallel upload between exclusive creation
        // and its first write. Recheck age under lock before deleting.
        clearstatcache(true, $sPath);
        $iModified = @filemtime($sPath);
        if ($iModified === false || $iModified >= time() - $iLifetime) {
            return false;
        }

        $rFile = @fopen($sPath, 'r+b');
        if (!$rFile) {
            return false;
        }

        try {
            return self::lock($rFile, $sPath) && fstat($rFile)['mtime'] < time() - $iLifetime && unlink($sPath);
        } finally {
            fclose($rFile);
        }
    }

    private static function openSlot(int $iProfile, string &$sId)
    {
        $sPrefix = BX_DIRECTORY_PATH_TMP . self::PREFIX . hash_hmac('sha256', 'profile:' . $iProfile, BX_DOL_SECRET) . '-';
        if ($sId === '') {
            $sNonce = bin2hex(random_bytes(16));
            for ($iSlot = 0; $iSlot < self::SLOTS; $iSlot++) {
                $sPath = $sPrefix . $iSlot;
                if (is_file($sPath)) {
                    self::prune($sPath, BxDolUploader::getUploadTokenLifetime());
                }
                if ($rFile = @fopen($sPath, 'x+b')) {
                    break;
                }
            }
            $sId = $iSlot . '-' . $sNonce;
        } else {
            if (!preg_match('/^(\d)-([a-f0-9]{32})$/D', $sId, $aMatch) || (int)$aMatch[1] >= self::SLOTS) {
                return null;
            }
            $sPath = $sPrefix . $aMatch[1];
            $rFile = @fopen($sPath, 'r+b');
        }

        return $rFile ? [$rFile, $sPath] : null;
    }

    private static function verifyHeader($rFile, string $sHeader, bool $bStart, bool &$bDiscard): bool
    {
        if ($bStart) {
            $bDiscard = true;
            return fwrite($rFile, $sHeader) === self::HEADER;
        }

        return hash_equals($sHeader, fread($rFile, self::HEADER));
    }

    private static function append($rFile, $rInput, int $iOffset, int $iLength, bool &$bDiscard): bool
    {
        if (fstat($rFile)['size'] !== self::HEADER + $iOffset || fseek($rFile, 0, SEEK_END) !== 0) {
            return false;
        }

        // A failed or short write invalidates the transfer. A request
        // arriving out of order above leaves the valid prefix intact.
        $bDiscard = true;
        return stream_copy_to_stream($rInput, $rFile, $iLength + 1) === $iLength && fflush($rFile);
    }

    /**
     * Called after token and quota checks. Only the first request can
     * reserve a slot. The server chooses a fresh nonce on each reuse.
     * The callback stores the complete file while we still own the lock.
     */
    public static function receive(int $iProfile, array $aScope, int $iTotal, int $iOffset, string $sId, $rInput, callable $fnStore)
    {
        $iPart = self::partSize();
        $bStart = $sId === '';
        if ($rInput === false || $iProfile <= 0 || !$iPart || $iTotal <= $iPart || $iOffset < 0 || $iOffset >= $iTotal
            || $iOffset % $iPart || $bStart !== ($iOffset === 0) || ($bStart && !$rInput)) {
            return false;
        }

        $aSlot = self::openSlot($iProfile, $sId);
        if (!$aSlot) {
            return false;
        }

        [$rFile, $sPath] = $aSlot;
        $bDiscard = false;
        try {
            $sHeader = hash('sha256', serialize([$aScope, $iTotal, $sId]));
            $aResult = false;
            if (self::lock($rFile, $sPath, $bStart) && self::verifyHeader($rFile, $sHeader, $bStart, $bDiscard)) {
                if (!$rInput) {
                    $bDiscard = true;
                    $aResult = ['cancelled' => true];
                } else {
                    $aResult = self::writePart($rFile, $rInput, $iTotal, $iOffset, $sId, $fnStore, $bDiscard);
                }
            }
            return $aResult;
        } finally {
            if ($bDiscard) {
                unlink($sPath);
            }
            fclose($rFile);
        }
    }

    private static function writePart($rFile, $rInput, int $iTotal, int $iOffset, string $sId, callable $fnStore, bool &$bDiscard)
    {
        $iLength = min($iTotal - $iOffset, self::partSize());
        if (!self::append($rFile, $rInput, $iOffset, $iLength, $bDiscard)) {
            return false;
        }

        $iOffset += $iLength;
        if ($iOffset === $iTotal) {
            return fseek($rFile, self::HEADER) === 0 ? $fnStore($rFile) : false;
        }

        $bDiscard = false;
        return ['transfer' => $sId, 'offset' => $iOffset];
    }
}
