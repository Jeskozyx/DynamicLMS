<?php

namespace App\Services\Users;

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class BackgroundRemovalService
{
    /**
     * Remove the background from an uploaded portrait image using local Python rembg.
     *
     * @return array{ok: bool, error: ?string, reason_code: ?string}
     */
    public function removeBackground(string $inputAbsPath, string $outputAbsPath): array
    {
        if (! (bool) config('lms.avatar.rembg_enabled', true)) {
            return [
                'ok' => false,
                'error' => 'Fitur hapus background otomatis sedang dinonaktifkan pada konfigurasi.',
                'reason_code' => 'DISABLED',
            ];
        }

        $scriptPath = base_path('scripts/remove_bg.py');
        if (! is_file($scriptPath)) {
            return [
                'ok' => false,
                'error' => 'Skrip remove_bg.py tidak ditemukan di proyek.',
                'reason_code' => 'SCRIPT_MISSING',
            ];
        }

        $pythonBin = $this->resolvePythonBinary();
        $model = (string) config('lms.avatar.rembg_model', 'u2net_human_seg');
        $timeout = max(15, (int) config('lms.avatar.rembg_timeout', 90));
        $env = $this->buildProcessEnv($pythonBin, $model);

        try {
            $result = Process::timeout($timeout)
                ->env($env)
                ->run([
                    $pythonBin,
                    $scriptPath,
                    $inputAbsPath,
                    $outputAbsPath,
                    $model,
                ]);
        } catch (ProcessTimedOutException) {
            Log::warning('rembg background removal timed out', [
                'python' => $pythonBin,
                'model' => $model,
                'timeout' => $timeout,
            ]);

            return [
                'ok' => false,
                'error' => 'Proses hapus background melebihi batas waktu. Coba unggah foto lebih kecil atau nonaktifkan hapus background.',
                'reason_code' => 'TIMEOUT',
            ];
        } catch (\Throwable $e) {
            Log::warning('rembg process threw exception', [
                'python' => $pythonBin,
                'message' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'error' => 'Python tidak dapat dijalankan di server lokal. Jalankan setup-rembg.bat sekali terlebih dahulu.',
                'reason_code' => 'PYTHON_NOT_FOUND',
            ];
        }

        if ($result->successful() && is_file($outputAbsPath) && filesize($outputAbsPath) > 0) {
            return [
                'ok' => true,
                'error' => null,
                'reason_code' => null,
            ];
        }

        $errText = trim($result->errorOutput().' '.$result->output());
        Log::warning('rembg background removal failed', [
            'exit_code' => $result->exitCode(),
            'python' => $pythonBin,
            'model' => $model,
            'rembg_home' => $env['REMBG_HOME'] ?? null,
            'output' => mb_substr($errText, 0, 1500),
        ]);

        if (str_contains($errText, 'MISSING_REMBG') || str_contains($errText, 'MISSING_PILLOW')) {
            return [
                'ok' => false,
                'error' => 'Library rembg belum terpasang di Python lokal. Jalankan setup-rembg.bat sekali untuk memasangnya.',
                'reason_code' => 'MISSING_REMBG',
            ];
        }

        if (
            str_contains(strtolower($errText), 'not recognized')
            || str_contains(strtolower($errText), 'no such file')
            || str_contains(strtolower($errText), 'cannot find the file')
        ) {
            return [
                'ok' => false,
                'error' => 'Python belum ditemukan di PATH. Pasang Python 3.10+ lalu jalankan setup-rembg.bat.',
                'reason_code' => 'PYTHON_NOT_FOUND',
            ];
        }

        $friendly = 'Hapus background otomatis gagal diproses. Foto asli tetap disimpan dengan rapi.';
        if ((bool) config('app.debug', false) && $errText !== '') {
            $firstLine = trim(preg_replace('/\s+/', ' ', strtok($errText, "\r\n") ?: $errText) ?? '');
            if ($firstLine !== '') {
                $friendly .= ' (Detail: '.mb_substr($firstLine, 0, 180).')';
            }
        }

        return [
            'ok' => false,
            'error' => $friendly,
            'reason_code' => 'REMBG_FAILED',
        ];
    }

    public function resolvePythonBinary(): string
    {
        $configured = trim((string) config('lms.avatar.python_binary', 'python'));
        if ($configured !== '' && $configured !== 'python' && $configured !== 'python3') {
            return $configured;
        }

        $candidates = [
            base_path('.venv/Scripts/python.exe'),
            base_path('.venv/bin/python'),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return $configured !== '' ? $configured : 'python';
    }

    /**
     * Build a Windows-safe and UTF-8-safe environment for the Python rembg subprocess.
     *
     * @return array<string, string>
     */
    private function buildProcessEnv(string $pythonBin, string $model): array
    {
        $env = [
            'PYTHONUTF8' => '1',
            'PYTHONIOENCODING' => 'utf-8',
            'OMP_NUM_THREADS' => '4',
        ];

        $passthrough = [
            'SYSTEMROOT',
            'WINDIR',
            'COMSPEC',
            'PATHEXT',
            'TEMP',
            'TMP',
            'USERPROFILE',
            'HOMEDRIVE',
            'HOMEPATH',
            'HOME',
            'APPDATA',
            'LOCALAPPDATA',
            'PATH',
            'REMBG_HOME',
            'U2NET_HOME',
        ];

        foreach ($passthrough as $key) {
            $val = $this->readEnv($key);
            if ($val !== null && $val !== '') {
                $env[$key] = $val;
            }
        }

        // Ensure .venv\Scripts is on PATH so native DLLs (onnxruntime/numpy/scipy) resolve cleanly on Windows.
        $venvScripts = dirname($pythonBin);
        if (is_dir($venvScripts) && ! empty($env['PATH'])) {
            $env['PATH'] = $venvScripts.PATH_SEPARATOR.$env['PATH'];
        }

        // Point numba JIT cache into a writable Laravel storage directory.
        $numbaCache = storage_path('app/private/tmp-rembg/numba-cache');
        if (! is_dir($numbaCache)) {
            @mkdir($numbaCache, 0755, true);
        }
        $env['NUMBA_CACHE_DIR'] = $numbaCache;

        // Explicitly resolve REMBG_HOME so rembg finds the pre-downloaded model even when PHP strips USERPROFILE.
        $resolvedHome = $this->resolveRembgHome($env, $model);
        if ($resolvedHome !== null) {
            $env['REMBG_HOME'] = $resolvedHome;
        }

        return $env;
    }

    /**
     * @param  array<string, string>  $env
     */
    private function resolveRembgHome(array $env, string $model): ?string
    {
        if (! empty($env['REMBG_HOME'])) {
            return $env['REMBG_HOME'];
        }

        $homeDirs = array_filter([
            $env['USERPROFILE'] ?? null,
            (! empty($env['HOMEDRIVE']) && ! empty($env['HOMEPATH']))
                ? $env['HOMEDRIVE'].$env['HOMEPATH']
                : null,
            $env['HOME'] ?? null,
        ]);

        foreach ($homeDirs as $homeDir) {
            $rembgDir = rtrim($homeDir, '\\/').DIRECTORY_SEPARATOR.'.rembg';
            $modelFile = $rembgDir.DIRECTORY_SEPARATOR.'models'.DIRECTORY_SEPARATOR.$model.DIRECTORY_SEPARATOR.$model.'.onnx';
            if (is_file($modelFile)) {
                return $rembgDir;
            }
        }

        foreach ($homeDirs as $homeDir) {
            $rembgDir = rtrim($homeDir, '\\/').DIRECTORY_SEPARATOR.'.rembg';
            if (is_dir($rembgDir)) {
                return $rembgDir;
            }
        }

        $storageHome = storage_path('app/private/rembg');
        if (! is_dir($storageHome)) {
            @mkdir($storageHome, 0755, true);
        }

        return $storageHome;
    }

    private function readEnv(string $key): ?string
    {
        $val = getenv($key);
        if (is_string($val) && $val !== '') {
            return $val;
        }

        if (isset($_SERVER[$key]) && is_string($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }

        if (isset($_ENV[$key]) && is_string($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }

        return null;
    }
}
