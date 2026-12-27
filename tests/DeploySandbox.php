<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * A disposable server for .github/scripts/deploy-gmcard.sh: its own directory, a local repository instead of GitHub
 * and the commands of tests/Fixtures/deploy instead of the system ones. Git and the script are real, only the
 * addresses and the waiting times in the constants of the script are replaced.
 */
final readonly class DeploySandbox
{
    public const string URL = 'https://gmcard.test/';

    private const string SCRIPT = __DIR__ . '/../.github/scripts/deploy-gmcard.sh';

    private const string COMMANDS = __DIR__ . '/Fixtures/deploy';

    private const int TIMEOUT_SECONDS = 30;

    public string $root;

    public string $site;

    public function __construct()
    {
        $this->root = (string) realpath(sys_get_temp_dir()) . '/gmcard-deploy-' . bin2hex(random_bytes(8));
        $this->site = $this->root . '/site';

        foreach (['origin', 'site', 'state/trouble', 'state/pause'] as $directory) {
            mkdir("{$this->root}/{$directory}", 0o755, true);
        }

        $this->installScript();
        $this->git('init', '--quiet', '--initial-branch=main');
    }

    public function destroy(): void
    {
        foreach (['octane', 'worker', 'left'] as $process) {
            $pid = $this->pid($process);
            $pid === null ?: posix_kill($pid, SIGKILL);
        }

        new Process(['rm', '-rf', $this->root])->mustRun();
    }

    /**
     * @return string SHA of a new commit of main
     */
    public function commit(string $content): string
    {
        $files = [
            '.gitignore' => ".env\nrr\n/node_modules\n/vendor\n/public/build\n/public/storage\n/public/sitemap.xml\n/storage/app/public\n",
            'artisan' => '',
            'public/index.php' => '',
            'resources/js/app.ts' => $content,
            'storage/framework/views/.gitignore' => "*\n!.gitignore\n",
        ];

        foreach ($files as $name => $text) {
            $path = "{$this->root}/origin/{$name}";
            is_dir(dirname($path)) ?: mkdir(dirname($path), 0o755, true);
            file_put_contents($path, $text);
        }

        $this->git('add', '--all');
        $this->git('commit', '--quiet', '--message', $content);

        return $this->git('rev-parse', 'HEAD');
    }

    public function git(string ...$arguments): string
    {
        return mb_trim(new Process(['git', ...$arguments], "{$this->root}/origin", $this->environment())->mustRun()->getOutput());
    }

    /**
     * The server as it was before the releases: one checkout with the data inside.
     */
    public function createCheckout(): void
    {
        $current = "{$this->site}/current";
        new Process(['git', 'clone', '--quiet', "{$this->root}/origin", $current], null, $this->environment())->mustRun();
        new Process([self::COMMANDS . '/build', $current])->mustRun();

        mkdir("{$current}/storage/app/public", 0o755, true);
        symlink('../storage/app/public', "{$current}/public/storage");
        file_put_contents("{$current}/.env", 'APP_ENV=production');
        file_put_contents("{$current}/rr", 'binary');
        file_put_contents("{$current}/public/sitemap.xml", '<urlset/>');
        file_put_contents("{$current}/storage/app/public/photo.jpg", 'photo');

        foreach (['systemctl', 'supervisorctl'] as $command) {
            new Process([self::COMMANDS . '/' . $command, 'start', 'service'], null, $this->environment())->mustRun();
        }
    }

    /**
     * What CI does: one line on stdin and no arguments.
     */
    public function deploy(string $revision): Process
    {
        return $this->run([], "gmcard-deploy/2 {$revision}\n");
    }

    /**
     * @param  list<string>  $arguments
     */
    public function run(array $arguments, string $input = ''): Process
    {
        $process = $this->start($arguments, $input);
        $process->wait();
        // PHP remembers where "current" led to.
        clearstatcache(true);

        return $process;
    }

    /**
     * @param  list<string>  $arguments
     */
    public function start(array $arguments, string $input = ''): Process
    {
        $process = new Process([$this->script(), ...$arguments], $this->root, $this->environment(), $input, self::TIMEOUT_SECONDS);
        $process->start();

        return $process;
    }

    /**
     * @return array<string, string>
     */
    public function environment(): array
    {
        return [
            'DEPLOY_PHP' => PHP_BINARY,
            'DEPLOY_SANDBOX' => $this->root,
            'GIT_AUTHOR_EMAIL' => 'test@example.com',
            'GIT_AUTHOR_NAME' => 'Test',
            'GIT_COMMITTER_EMAIL' => 'test@example.com',
            'GIT_COMMITTER_NAME' => 'Test',
            'GIT_CONFIG_GLOBAL' => '/dev/null',
            'PATH' => self::COMMANDS . ':' . getenv('PATH'),
        ];
    }

    public function script(): string
    {
        return "{$this->root}/deploy-gmcard.sh";
    }

    /**
     * The next steps of the kind fail in the release of the revision, see "trouble" in tests/Fixtures/deploy.
     */
    public function breakRelease(string $trouble, string $revision): void
    {
        file_put_contents("{$this->root}/state/trouble/{$trouble}", $revision);
    }

    public function repairRelease(string $trouble): void
    {
        new Filesystem()->delete("{$this->root}/state/trouble/{$trouble}");
    }

    public function pauseAt(string $command): void
    {
        touch("{$this->root}/state/pause/{$command}");
    }

    public function waitForPause(): void
    {
        $command = 'until [ -f "$1" ]; do sleep 0.02; done';

        new Process(['bash', '-c', $command, '_', "{$this->root}/state/paused"], timeout: self::TIMEOUT_SECONDS)->mustRun();
    }

    public function resume(string $command): void
    {
        new Filesystem()->delete("{$this->root}/state/pause/{$command}");
    }

    /**
     * A command that outlives a killed script still holds its lock.
     */
    public function waitForLock(): void
    {
        new Process(['flock', "{$this->root}/logs/lock", 'true'], timeout: self::TIMEOUT_SECONDS)->mustRun();
    }

    /**
     * @param  string  $command  "systemctl" for Octane, "supervisorctl" for the queue worker
     */
    public function stopService(string $command): void
    {
        new Process([self::COMMANDS . '/' . $command, 'stop', 'service'], null, $this->environment())->mustRun();
    }

    /**
     * The commands go on, but nothing more fits into the log.
     */
    public function fillDiskOfLogs(): void
    {
        $script = (string) file_get_contents($this->script());
        file_put_contents($this->script(), str_replace('exec 3>&1 >"$log"', 'exec 3>&1 >/dev/full', $script, $count));
        $count === 1 || throw new RuntimeException('The script does not open its log.');
    }

    /**
     * What nginx, cron and the queue see.
     */
    public function currentRevision(): string
    {
        return $this->revisionIn("{$this->site}/current");
    }

    /**
     * What a running process was started from: "octane" or "worker".
     */
    public function runningRevision(string $process): string
    {
        $directory = $this->directoryOf($process);

        return $directory === '' ? '' : $this->revisionIn($directory);
    }

    public function directoryOf(string $process): string
    {
        $pid = $this->pid($process);

        return $pid === null ? '' : (string) readlink("/proc/{$pid}/cwd");
    }

    public function pid(string $process): ?int
    {
        $file = "{$this->root}/state/{$process}.pid";

        return is_file($file) ? (int) file_get_contents($file) : null;
    }

    public function isVerified(string $revision): bool
    {
        return glob("{$this->site}/releases/*-" . mb_substr($revision, 0, 12) . '/VERIFIED') !== [];
    }

    /**
     * @return list<string> Short revisions of the kept releases, the oldest first
     */
    public function releases(): array
    {
        return array_map(static fn (string $path): string => mb_substr($path, -12), glob("{$this->site}/releases/*") ?: []);
    }

    /**
     * @return list<string> Calls that changed something outside the release directory
     */
    public function calls(): array
    {
        $file = "{$this->root}/state/calls";

        return is_file($file) ? array_values(array_filter(explode("\n", (string) file_get_contents($file)))) : [];
    }

    public function forgetCalls(): void
    {
        file_put_contents("{$this->root}/state/calls", '');
    }

    private function revisionIn(string $directory): string
    {
        clearstatcache(true);
        $file = "{$directory}/REVISION";

        return is_file($file) ? mb_trim((string) file_get_contents($file)) : '';
    }

    private function installScript(): void
    {
        $constants = [
            'BASE' => $this->site,
            'PHP' => self::COMMANDS . '/php',
            'COMPOSER' => self::COMMANDS . '/composer',
            'ORIGIN' => "{$this->root}/origin",
            'URL' => self::URL,
            'LOGS' => "{$this->root}/logs",
            'SITE_ATTEMPTS' => '2',
            'QUEUE_ATTEMPTS' => '2',
            'PAUSE' => '0.01',
        ];
        $script = (string) file_get_contents(self::SCRIPT);

        foreach ($constants as $name => $value) {
            $script = preg_replace("~^readonly {$name}=.*$~m", "readonly {$name}={$value}", (string) $script, count: $count);
            $count === 1 || throw new RuntimeException("The script has no constant {$name}.");
        }

        file_put_contents($this->script(), $script);
        chmod($this->script(), 0o755);
    }
}
