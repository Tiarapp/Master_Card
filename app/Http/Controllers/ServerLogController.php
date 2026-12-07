<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServerLogController extends Controller
{
    /**
     * Display server logs (IT role only)
     */
    public function index(Request $request)
    {
        // Check if user has IT role
        if (!Auth::user() || !Auth::user()->hasRole('IT')) {
            abort(403, 'Unauthorized. Only IT role can access server logs.');
        }

        $logType = $request->get('type', 'laravel'); // laravel, php, nginx, mysql, etc
        $lines = (int) $request->get('lines', 100);
        $lines = max(1, min($lines, 1000)); // Min 1, Max 1000

        $logPath = $this->getLogPath($logType);
        $logs = $this->readLogs($logPath, $lines);

        return view('admin.logs.server-logs', [
            'logs' => $logs,
            'logType' => $logType,
            'lines' => $lines,
            'availableTypes' => $this->getAvailableLogTypes(),
            'logPath' => $logPath,
        ]);
    }

    /**
     * Get available log types
     */
    private function getAvailableLogTypes()
    {
        return [
            'laravel' => 'Laravel Application Logs',
            'apache2' => 'Apache2 Access & Error Logs',
            'nginx' => 'Nginx Access & Error Logs',
            'php-fpm' => 'PHP-FPM Logs',
            'mysql' => 'MySQL Logs',
            'syslog' => 'System Log',
        ];
    }

    /**
     * Get log file path based on type
     */
    private function getLogPath($type)
    {
        $paths = [
            'laravel' => storage_path('logs'),
            'apache2' => '/var/log/apache2',
            'nginx' => '/var/log/nginx',
            'php-fpm' => '/var/log/php-fpm',
            'mysql' => '/var/log/mysql',
            'syslog' => '/var/log/syslog',
        ];

        return $paths[$type] ?? storage_path('logs');
    }

    /**
     * Read log files and return content
     */
    private function readLogs($logPath, $lines = 100)
    {
        $logs = [];

        try {
            if (!is_dir($logPath)) {
                return ['error' => "Log directory not found: {$logPath}"];
            }

            $files = $this->getLogFiles($logPath);

            if (empty($files)) {
                return ['info' => 'No log files found in ' . $logPath];
            }

            // Get the most recent log file
            $latestFile = end($files);
            $filePath = $logPath . '/' . $latestFile;

            if (!is_readable($filePath)) {
                return ['error' => "Log file is not readable: {$filePath}"];
            }

            // Read last N lines using tail command for efficiency
            $content = $this->tailFile($filePath, $lines);
            $logLines = explode("\n", trim($content));

            foreach (array_reverse($logLines) as $line) {
                if (trim($line)) {
                    $logs[] = [
                        'timestamp' => $this->extractTimestamp($line),
                        'level' => $this->extractLogLevel($line),
                        'message' => htmlspecialchars($line),
                    ];
                }
            }
        } catch (\Exception $e) {
            return ['error' => 'Error reading logs: ' . $e->getMessage()];
        }

        return $logs;
    }

    /**
     * Get log files from directory, sorted by date
     */
    private function getLogFiles($directory)
    {
        $files = [];

        try {
            foreach (scandir($directory, SCANDIR_SORT_DESCENDING) as $file) {
                if ($file !== '.' && $file !== '..' && is_file($directory . '/' . $file)) {
                    if (preg_match('/\.(log|txt)$/i', $file)) {
                        $files[] = $file;
                    }
                }
            }
        } catch (\Exception $e) {
            // Directory not accessible
        }

        return array_slice($files, 0, 10); // Limit to 10 most recent files
    }

    /**
     * Extract last N lines from a file efficiently
     */
    private function tailFile($file, $lines = 100)
    {
        $size = @filesize($file);
        
        if ($size === false || $size === 0) {
            return '';
        }

        $f = @fopen($file, 'r');
        if ($f === false) {
            return '';
        }

        $output = '';
        $chunk = 4096;
        $pos = -2;
        $t = '';
        $line = 0;

        while ($line < $lines && fseek($f, $pos, SEEK_END) >= 0) {
            $t = fread($f, (-1 * $pos));
            $pos *= 2;
            $line = substr_count($t, "\n");
        }

        fclose($f);

        $a = explode("\n", $t);
        
        // Return last $lines
        return implode("\n", array_slice($a, -($lines + 1), $lines));
    }

    /**
     * Extract timestamp from log line
     */
    private function extractTimestamp($line)
    {
        // Laravel format: [2023-12-07 15:30:45]
        if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $matches)) {
            return $matches[1];
        }

        // Apache/Nginx format: 07/Dec/2023:15:30:45
        if (preg_match('/(\d{2}\/\w{3}\/\d{4}:\d{2}:\d{2}:\d{2})/', $line, $matches)) {
            return $matches[1];
        }

        // Syslog format: Dec  7 15:30:45
        if (preg_match('/(\w{3}\s+\d{1,2} \d{2}:\d{2}:\d{2})/', $line, $matches)) {
            return $matches[1];
        }

        return '';
    }

    /**
     * Extract log level from log line
     */
    private function extractLogLevel($line)
    {
        $line = strtoupper($line);

        if (strpos($line, '[ERROR]') !== false || strpos($line, 'ERROR') !== false) {
            return 'error';
        } elseif (strpos($line, '[WARNING]') !== false || strpos($line, 'WARNING') !== false) {
            return 'warning';
        } elseif (strpos($line, '[NOTICE]') !== false || strpos($line, 'NOTICE') !== false) {
            return 'notice';
        } elseif (strpos($line, '[DEBUG]') !== false || strpos($line, 'DEBUG') !== false) {
            return 'debug';
        } elseif (strpos($line, '[INFO]') !== false || strpos($line, 'INFO') !== false) {
            return 'info';
        }

        return 'info';
    }

    /**
     * Download log file
     */
    public function download(Request $request)
    {
        // Check if user has IT role
        if (!Auth::user() || !Auth::user()->hasRole('IT')) {
            abort(403, 'Unauthorized');
        }

        $logType = $request->get('type', 'laravel');
        $logPath = $this->getLogPath($logType);

        if (!is_dir($logPath)) {
            abort(404, 'Log directory not found');
        }

        $files = $this->getLogFiles($logPath);
        if (empty($files)) {
            abort(404, 'No log files found');
        }

        $latestFile = end($files);
        $filePath = $logPath . '/' . $latestFile;

        if (!is_readable($filePath)) {
            abort(403, 'Log file is not readable');
        }

        return response()->download($filePath, "server-log-{$logType}-" . date('Y-m-d-His') . '.log');
    }
}
