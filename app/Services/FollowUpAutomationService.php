<?php

namespace App\Services;

use App\Services\AutomatedFollowUpService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Carbon\Carbon;

class FollowUpAutomationService
{
    protected AutomatedFollowUpService $followUpService;

    // Cache keys for automation state
    const AUTOMATION_STATUS_KEY = 'followup_automation_status';
    const AUTOMATION_PID_KEY = 'followup_automation_pid';
    const AUTOMATION_STARTED_AT_KEY = 'followup_automation_started_at';
    const AUTOMATION_LAST_CHECK_KEY = 'followup_automation_last_check';

    public function __construct(AutomatedFollowUpService $followUpService)
    {
        $this->followUpService = $followUpService;
    }

        /**
     * Start the automated follow-up processing
     */
    public function startAutomation(): array
    {
        try {
            // Always kill any existing processes first to prevent duplicates
            $this->killAllFollowUpProcesses();

            // Clear any cached state
            Cache::forget(self::AUTOMATION_STATUS_KEY);
            Cache::forget(self::AUTOMATION_PID_KEY);
            Cache::forget(self::AUTOMATION_STARTED_AT_KEY);
            Cache::forget(self::AUTOMATION_LAST_CHECK_KEY);
            Cache::forget('followup_middleware_enabled');

            // Wait a moment for processes to be killed
            sleep(2);

            // Check if any processes are still running after cleanup
            if ($this->hasRunningProcesses()) {
                return [
                    'success' => false,
                    'message' => 'Unable to clean up existing processes. Please try again.',
                    'status' => 'error'
                ];
            }

            // Try to start the continuous processing
            $pid = $this->startContinuousProcess();

            if ($pid) {
                // Store automation state
                Cache::forever(self::AUTOMATION_STATUS_KEY, 'running');
                Cache::forever(self::AUTOMATION_PID_KEY, $pid);
                Cache::forever(self::AUTOMATION_STARTED_AT_KEY, now()->toDateTimeString());
                Cache::put(self::AUTOMATION_LAST_CHECK_KEY, now()->toDateTimeString(), 300);

                Log::info('Follow-up automation started', ['pid' => $pid]);

                return [
                    'success' => true,
                    'message' => 'Automation started successfully',
                    'status' => 'running',
                    'pid' => $pid,
                    'started_at' => now()->toDateTimeString()
                ];
            } else {
                // Fallback to middleware-based processing
                Log::info('Background process failed, falling back to middleware-based automation');

                Cache::forever(self::AUTOMATION_STATUS_KEY, 'running');
                Cache::put('followup_middleware_enabled', true, now()->addDays(30));
                Cache::forever(self::AUTOMATION_STARTED_AT_KEY, now()->toDateTimeString());
                Cache::put(self::AUTOMATION_LAST_CHECK_KEY, now()->toDateTimeString(), 300);

                return [
                    'success' => true,
                    'message' => 'Automation started (middleware-based processing)',
                    'status' => 'running',
                    'pid' => 'middleware',
                    'started_at' => now()->toDateTimeString()
                ];
            }

        } catch (\Exception $e) {
            Log::error('Error starting follow-up automation: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Error starting automation: ' . $e->getMessage(),
                'status' => 'error'
            ];
        }
    }

        /**
     * Stop the automated follow-up processing
     */
    public function stopAutomation(): array
    {
        try {
            $pid = Cache::get(self::AUTOMATION_PID_KEY);

            Log::info('Stopping follow-up automation', [
                'cached_pid' => $pid,
                'running_processes_count' => $this->getRunningProcessCount()
            ]);

            // Always kill ALL follow-up processes for a clean stop
            $this->killAllFollowUpProcesses();

            // Wait a moment for processes to be killed
            sleep(2);

            // Verify all processes are stopped
            $remainingCount = $this->getRunningProcessCount();

            if ($remainingCount > 0) {
                Log::warning('Some processes still running after stop attempt', [
                    'remaining_count' => $remainingCount
                ]);

                // Try force kill
                $this->forceKillAllProcesses();
                sleep(1);
                $remainingCount = $this->getRunningProcessCount();
            }

            // Clear automation state
            Cache::forget(self::AUTOMATION_STATUS_KEY);
            Cache::forget(self::AUTOMATION_PID_KEY);
            Cache::forget(self::AUTOMATION_STARTED_AT_KEY);
            Cache::forget(self::AUTOMATION_LAST_CHECK_KEY);
            Cache::forget('followup_middleware_enabled');

            if ($remainingCount === 0) {
                Log::info('Follow-up automation stopped successfully', [
                    'original_pid' => $pid
                ]);

                return [
                    'success' => true,
                    'message' => 'Automation stopped successfully',
                    'status' => 'stopped'
                ];
            } else {
                Log::error('Failed to stop all follow-up processes', [
                    'remaining_count' => $remainingCount
                ]);

                return [
                    'success' => false,
                    'message' => "Failed to stop all processes ({$remainingCount} still running)",
                    'status' => 'error'
                ];
            }

        } catch (\Exception $e) {
            Log::error('Error stopping follow-up automation: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Error stopping automation: ' . $e->getMessage(),
                'status' => 'error'
            ];
        }
    }

    /**
     * Get automation status
     */
    public function getStatus(): array
    {
        $status = Cache::get(self::AUTOMATION_STATUS_KEY, 'stopped');
        $pid = Cache::get(self::AUTOMATION_PID_KEY);
        $startedAt = Cache::get(self::AUTOMATION_STARTED_AT_KEY);
        $lastCheck = Cache::get(self::AUTOMATION_LAST_CHECK_KEY);

        // Verify if process is actually running
        if ($status === 'running' && $pid && !$this->isProcessRunning($pid)) {
            // Process died, update status
            $this->stopAutomation();
            $status = 'stopped';
            $pid = null;
            $startedAt = null;
            $lastCheck = null;
        }

        return [
            'status' => $status,
            'is_running' => $status === 'running',
            'pid' => $pid,
            'started_at' => $startedAt,
            'last_check' => $lastCheck,
            'uptime' => $startedAt ? now()->diffForHumans(Carbon::parse($startedAt), true) : null,
            'can_process' => $status === 'running'
        ];
    }

    /**
     * Check if automation is currently running
     */
    public function isRunning(): bool
    {
        $status = Cache::get(self::AUTOMATION_STATUS_KEY, 'stopped');
        $pid = Cache::get(self::AUTOMATION_PID_KEY);

        if ($status === 'running' && $pid) {
            return $this->isProcessRunning($pid);
        }

        return false;
    }

    /**
     * Start continuous processing in background
     */
    protected function startContinuousProcess(): ?int
    {
        try {
            $logFile = storage_path('logs/followup-automation.log');

            // Create log file if it doesn't exist
            if (!file_exists($logFile)) {
                touch($logFile);
                chmod($logFile, 0666);
            }

            // Use proc_open to start the process directly without shell wrapper
            $descriptorspec = [
                0 => ['pipe', 'r'],  // stdin
                1 => ['file', $logFile, 'a'],  // stdout
                2 => ['file', $logFile, 'a']   // stderr
            ];

            $cmd = sprintf('php %s/artisan followups:process --continuous', base_path());

            Log::info('Starting follow-up automation with direct process: ' . $cmd);

            $process = proc_open($cmd, $descriptorspec, $pipes, base_path());

            if (is_resource($process)) {
                $status = proc_get_status($process);
                $pid = $status['pid'];

                // Close stdin pipe (we don't need it)
                fclose($pipes[0]);

                Log::info('Process started with PID: ' . $pid);

                // Wait a moment for the process to initialize
                sleep(2);

                // Verify the process is actually running
                if ($this->isProcessRunning($pid)) {
                    Log::info('Process verified running with PID: ' . $pid);

                    // Double check that we only have one PHP process
                    $processCount = $this->getRunningProcessCount();
                    if ($processCount > 1) {
                        Log::warning('Multiple PHP processes detected after start, cleaning up duplicates');
                        $this->killDuplicateProcesses();
                    }

                    return (int) $pid;
                } else {
                    Log::warning('Process not running after start, PID: ' . $pid);
                    proc_close($process);
                }
            } else {
                Log::error('Failed to start process with proc_open');
            }

            Log::error('Failed to start background process');
            return null;

        } catch (\Exception $e) {
            Log::error('Error starting continuous process: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if a process is running
     */
    protected function isProcessRunning(int $pid): bool
    {
        try {
            $result = shell_exec("ps -p {$pid} -o pid= 2>/dev/null");
            return !empty(trim($result ?? ''));
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Kill a process
     */
    protected function killProcess(int $pid): bool
    {
        try {
            $result = shell_exec("kill {$pid} 2>/dev/null");

            // Wait a moment and verify the process is dead
            sleep(1);
            return !$this->isProcessRunning($pid);

        } catch (\Exception $e) {
            Log::error('Error killing process: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update last check time (called by the continuous process)
     */
    public function updateLastCheck(): void
    {
        Cache::put(self::AUTOMATION_LAST_CHECK_KEY, now()->toDateTimeString(), 300);
    }

    /**
     * Get automation logs
     */
    public function getAutomationLogs(int $lines = 50): array
    {
        try {
            $logFile = storage_path('logs/followup-automation.log');

            if (!file_exists($logFile)) {
                return [];
            }

            $output = shell_exec("tail -n {$lines} {$logFile}");

            if ($output) {
                return array_filter(explode("\n", $output));
            }

            return [];

        } catch (\Exception $e) {
            Log::error('Error reading automation logs: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Restart automation (stop then start)
     */
    public function restartAutomation(): array
    {
        $stopResult = $this->stopAutomation();

        if ($stopResult['success']) {
            // Wait a moment before starting
            sleep(2);
            return $this->startAutomation();
        }

        return $stopResult;
    }

    /**
     * Kill ALL follow-up processes (used when starting fresh)
     */
    protected function killAllFollowUpProcesses(): void
    {
        try {
            // Find all followups:process processes (including shell commands and PHP processes)
            $result = shell_exec("ps aux | grep 'followups:process' | grep -v grep | awk '{print $2}'");

            if ($result) {
                $pids = array_filter(explode("\n", trim($result)));

                if (count($pids) > 0) {
                    Log::info('Killing all follow-up processes', [
                        'process_count' => count($pids),
                        'pids' => $pids
                    ]);

                    foreach ($pids as $pid) {
                        if (is_numeric($pid)) {
                            shell_exec("kill {$pid} 2>/dev/null");
                            // Try force kill if normal kill doesn't work
                            sleep(1);
                            if ($this->isProcessRunning((int)$pid)) {
                                shell_exec("kill -9 {$pid} 2>/dev/null");
                            }
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Error killing all follow-up processes: ' . $e->getMessage());
        }
    }

    /**
     * Force kill ALL follow-up processes (used as last resort)
     */
    protected function forceKillAllProcesses(): void
    {
        try {
            // Find all followups:process processes
            $result = shell_exec("ps aux | grep 'followups:process' | grep -v grep | awk '{print $2}'");

            if ($result) {
                $pids = array_filter(explode("\n", trim($result)));

                if (count($pids) > 0) {
                    Log::warning('Force killing all follow-up processes', [
                        'process_count' => count($pids),
                        'pids' => $pids
                    ]);

                    foreach ($pids as $pid) {
                        if (is_numeric($pid)) {
                            shell_exec("kill -9 {$pid} 2>/dev/null");
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Error force killing all follow-up processes: ' . $e->getMessage());
        }
    }

    /**
     * Kill any duplicate/orphaned follow-up processes (keeps one)
     */
    protected function killDuplicateProcesses(): void
    {
        try {
            // Find all PHP followups:process processes (exclude shell commands)
            $result = shell_exec("ps aux | grep 'php artisan followups:process' | grep -v grep | awk '{print $2}'");

            if ($result) {
                $pids = array_filter(explode("\n", trim($result)));

                if (count($pids) > 1) {
                    Log::warning('Multiple follow-up processes detected, killing duplicates', [
                        'process_count' => count($pids),
                        'pids' => $pids
                    ]);

                    // Keep only the newest process, kill the rest
                    array_pop($pids); // Remove the last (newest) PID

                    foreach ($pids as $pid) {
                        if (is_numeric($pid)) {
                            shell_exec("kill {$pid} 2>/dev/null");
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Error killing duplicate processes: ' . $e->getMessage());
        }
    }

    /**
     * Check if any follow-up processes are running
     */
    protected function hasRunningProcesses(): bool
    {
        try {
            $result = shell_exec("ps aux | grep 'php artisan followups:process' | grep -v grep | wc -l");
            return (int) trim($result) > 0;
        } catch (\Exception $e) {
            Log::error('Error checking running processes: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get count of running follow-up processes
     */
    protected function getRunningProcessCount(): int
    {
        try {
            $result = shell_exec("ps aux | grep 'php artisan followups:process' | grep -v grep | wc -l");
            return (int) trim($result);
        } catch (\Exception $e) {
            Log::error('Error getting process count: ' . $e->getMessage());
            return 0;
        }
    }
}
