<?php

namespace App\Core;

/** Pengelola & Admin: pilih view mobile/ atau desktop/ dari User-Agent (tablet -> desktop). */
final class DeviceDetector
{
    public static function isMobile(string $userAgent): bool
    {
        if (isset($_COOKIE['uncal_view'])) {
            return $_COOKIE['uncal_view'] === 'mobile';
        }
        if (preg_match('/iPad|Tablet/i', $userAgent)) {
            return false;
        }
        return (bool) preg_match('/Mobile|Android|iPhone/i', $userAgent);
    }
}
