<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SystemLogController extends Controller
{
    private function authorizeSuperAdmin(): void
    {
        $role = Auth::user()?->role;
        if (!in_array($role, ['super-admin', 'super_admin', 'superadmin'], true)) {
            abort(403, 'Hanya Super Admin yang dapat melihat Log Error Sistem.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();

        $logFile = storage_path('logs/laravel.log');
        $fileSize = (file_exists($logFile) && is_readable($logFile)) ? (filesize($logFile) ?: 0) : 0;
        $entries = [];

        if ($fileSize > 0) {
            $maxBytes = 131072; // 128 KB terakhir agar cepat & ringan
            $readBytes = min($maxBytes, $fileSize);
            $fp = @fopen($logFile, 'rb');
            $raw = '';
            if ($fp) {
                fseek($fp, -$readBytes, SEEK_END);
                $raw = fread($fp, $readBytes) ?: '';
                fclose($fp);
            }

            if ($raw !== '') {
                $chunks = preg_split('/(?=\[\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}[^\]]*\]\s+[a-zA-Z0-9_-]+\.[A-Z]+:)/', $raw) ?: [];
                $basePath = str_replace('\\', '/', base_path()) . '/';

                foreach ($chunks as $chunk) {
                    $chunk = trim($chunk);
                    if (!preg_match('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}[^\]]*)\]\s+[a-zA-Z0-9_-]+\.([A-Z]+):\s*(.+)$/s', $chunk, $m)) {
                        continue;
                    }

                    $timestamp = $m[1];
                    $level = strtoupper($m[2]);
                    $body = trim($m[3]);

                    $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];
                    $headline = trim($lines[0] ?? '');
                    $trace = count($lines) > 1 ? implode("\n", array_slice($lines, 1)) : '';

                    // Ekstrak lokasi file & baris error (prioritaskan file di app/ atau resources/)
                    $location = null;
                    $normalizedBody = str_replace('\\', '/', $body);
                    if (preg_match('/(?:at\s+|in\s+)([^\s\)\(]+?\.(?:php|blade\.php))(?::|\s+on\s+line\s+)(\d+)/i', $normalizedBody, $locMatch)) {
                        $path = str_replace($basePath, '', $locMatch[1]);
                        $location = $path . ' : baris ' . $locMatch[2];
                    } elseif (preg_match('/((?:app|resources|routes|database|config)\/[^\s\)\(:]+?\.php)(?::|\((\d+)\))/i', $normalizedBody, $locMatch)) {
                        $location = $locMatch[1] . (!empty($locMatch[2]) ? ' : baris ' . $locMatch[2] : '');
                    }

                    $entries[] = [
                        'timestamp' => $timestamp,
                        'level'     => $level,
                        'headline'  => $headline,
                        'location'  => $location,
                        'trace'     => $trace,
                    ];
                }

                $entries = array_slice(array_reverse($entries), 0, 30);
            }
        }

        return view('system_logs.index', [
            'entries'  => $entries,
            'fileSize' => $fileSize,
            'appEnv'   => config('app.env'),
            'appDebug' => config('app.debug'),
        ]);
    }

    public function clear()
    {
        $this->authorizeSuperAdmin();

        $logFile = storage_path('logs/laravel.log');
        if (file_exists($logFile) && is_writable($logFile)) {
            file_put_contents($logFile, '');
        }

        return redirect()->route('system-logs.index')->with('success', 'File log error (laravel.log) berhasil dibersihkan.');
    }
}
