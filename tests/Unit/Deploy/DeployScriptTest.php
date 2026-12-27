<?php

declare(strict_types=1);

namespace Tests\Unit\Deploy;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use Tests\DeploySandbox;

/**
 * The server script of the production deploy, run against a disposable directory.
 */
final class DeployScriptTest extends TestCase
{
    private DeploySandbox $server;

    /**
     * The release that is live before the deploy under test.
     */
    private string $live;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->server = new DeploySandbox();
        $this->live = $this->server->commit('first');
        $this->server->createCheckout();
        $this->assertSucceeds($this->server->run(['init']));
        $this->server->forgetCalls();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->server->destroy();

        parent::tearDown();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidRequests(): array
    {
        $revision = str_repeat('a', 40);

        return [
            'nothing, as the workflow before the protocol' => ['', 'No revision was sent'],
            'no protocol' => ["{$revision}\n", 'No revision was sent'],
            'another protocol' => ["gmcard-deploy/3 {$revision}\n", 'The workflow uses another protocol'],
            'no revision' => ["gmcard-deploy/2 \n", 'not a full SHA'],
            'a short revision' => ["gmcard-deploy/2 abc1234\n", 'not a full SHA'],
            'a branch' => ["gmcard-deploy/2 main\n", 'not a full SHA'],
            'a command after the revision' => ["gmcard-deploy/2 {$revision}; touch injected\n", 'not a full SHA'],
            'a substitution' => ["gmcard-deploy/2 \$(touch injected)\n", 'not a full SHA'],
            'a longer line' => ["gmcard-deploy/2 {$revision}" . str_repeat('a', 200) . "\n", 'not a full SHA'],
            'an unknown commit' => ["gmcard-deploy/2 {$revision}\n", 'is not in main of the repository'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function troublesBeforeTheSwitch(): array
    {
        return [
            'composer fails' => ['composer'],
            'npm ci fails' => ['npm-ci'],
            'the build fails' => ['build'],
            'the manifest names a missing file' => ['incomplete-build'],
            'the configuration is not of production' => ['configuration'],
            'a migration fails' => ['migration'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function troublesAfterTheSwitch(): array
    {
        return [
            'the page is an error with the usual markup' => ['page-is-an-error', 'the home page does not open'],
            'the page is empty with status 200' => ['page-is-empty', 'the home page has no expected content'],
            'the page uses the script of another release' => ['page-has-other-script', 'the home page does not use the script of the release'],
            'the script of the page is missing' => ['asset-is-missing', 'the script of the home page does not load'],
            'the script of the page has other content' => ['asset-has-other-content', 'the script of the home page does not load'],
            'the cache is not cleared' => ['cache-clear', 'artisan cache:clear failed'],
            'Octane keeps the code of the previous release' => ['octane-keeps-old-release', 'Octane does not run from the release'],
            'the queue worker does not start' => ['worker-does-not-start', 'the queue worker does not run'],
        ];
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function interruptedReleases(): array
    {
        return ['the release works' => [true], 'the release is broken' => [false]];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function services(): array
    {
        return ['Octane' => ['systemctl'], 'the queue worker' => ['supervisorctl']];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function moments(): array
    {
        return [
            'leading zeros' => ['1766827691.005123', '20251227T092811005Z'],
            'a locale with a comma' => ['1766827691,050123', '20251227T092811050Z'],
        ];
    }

    public function test_deploys_the_tested_commit_although_main_has_moved_on(): void
    {
        $tested = $this->server->commit('second');
        $this->server->commit('merged while the tests were running');

        $process = $this->server->deploy($tested);

        $this->assertSucceeds($process);
        $this->assertStringEndsWith("gmcard-deploy/2 deployed {$tested}\n", $process->getOutput());
        $this->assertLive($tested);
    }

    public function test_a_new_release_uses_the_shared_data_and_keeps_only_what_the_site_needs(): void
    {
        $revision = $this->server->commit('second');

        $this->assertSucceeds($this->server->deploy($revision));

        $current = "{$this->server->site}/current";
        $this->assertStringEqualsFile("{$current}/.env", 'APP_ENV=production');
        $this->assertStringEqualsFile("{$current}/public/storage/photo.jpg", 'photo');
        $this->assertStringEqualsFile("{$current}/public/sitemap.xml", '<urlset/>');
        $this->assertFileExists("{$current}/rr");
        $this->assertDirectoryDoesNotExist("{$current}/node_modules");
        // Without it nginx cannot reach the files of the release.
        $this->assertContains('setfacl -m u:www-data:--x ' . realpath($current), $this->server->calls());
        $this->assertContains('setfacl -R -m u:www-data:rX,d:u:www-data:rX ' . realpath("{$current}/public"), $this->server->calls());
    }

    public function test_migrations_run_before_the_switch_and_the_caches_are_cleared_after_it(): void
    {
        $revision = $this->server->commit('second');

        $this->assertSucceeds($this->server->deploy($revision));

        $this->assertSame(
            [
                "migrate {$revision} while live {$this->live}",
                "octane restart {$revision}",
                "cache:clear {$revision}",
                "view:clear {$revision}",
            ],
            $this->callsOf('migrate', 'octane', 'cache:clear', 'view:clear'),
        );
    }

    #[DataProvider('invalidRequests')]
    public function test_rejects_an_invalid_request_and_changes_nothing(string $request, string $reason): void
    {
        $this->server->commit('second');

        $process = $this->server->run([], $request);

        $this->assertFails($process, $reason);
        $this->assertUntouched();
        $this->assertFileDoesNotExist("{$this->server->root}/injected");
        $this->assertFileDoesNotExist("{$this->server->site}/injected");
    }

    public function test_rejects_a_commit_of_an_unmerged_branch(): void
    {
        $this->server->git('switch', '--quiet', '--create', 'feature');
        $revision = $this->server->commit('not reviewed');

        $process = $this->server->deploy($revision);

        $this->assertFails($process, "The commit {$revision} is not in main");
        $this->assertUntouched();
    }

    public function test_a_late_run_does_not_replace_a_newer_release(): void
    {
        $late = $this->server->commit('second');
        $newer = $this->server->commit('third');
        $this->assertSucceeds($this->server->deploy($newer));
        $this->server->forgetCalls();

        $process = $this->server->deploy($late);

        $this->assertFails($process, "The live release {$newer} is newer");
        $this->assertLive($newer);
        $this->assertSame([], $this->server->calls());
    }

    #[DataProvider('troublesBeforeTheSwitch')]
    public function test_a_failure_before_the_switch_leaves_the_live_release_as_it_was(string $trouble): void
    {
        $compiledView = "{$this->server->site}/shared/storage/framework/views/live.php";
        file_put_contents($compiledView, 'compiled');
        $before = $this->contentOfLiveRelease();
        $revision = $this->server->commit('second');
        $this->server->breakRelease($trouble, $revision);

        $process = $this->server->deploy($revision);

        $this->assertFails($process, 'The release was not switched');
        $this->assertLive($this->live);
        $this->assertSame($before, $this->contentOfLiveRelease());
        $this->assertFileExists($compiledView);
        $this->assertSame([mb_substr($this->live, 0, 12)], $this->server->releases());
        $this->assertSame([], $this->callsOf('octane'));
    }

    #[DataProvider('troublesAfterTheSwitch')]
    public function test_a_failure_after_the_switch_brings_the_previous_release_back(string $trouble, string $reason): void
    {
        $revision = $this->server->commit('second');
        $this->server->breakRelease($trouble, $revision);

        $process = $this->server->deploy($revision);

        $this->assertFails($process, "ERROR: {$reason}");
        $this->assertStringContainsString('The previous release is active and checked', $process->getOutput());
        $this->assertLive($this->live);
        $this->assertFalse($this->server->isVerified($revision));
        $this->assertCount(1, $this->callsOf('migrate'));
    }

    public function test_waits_until_octane_answers(): void
    {
        $revision = $this->server->commit('second');
        $this->server->breakRelease('octane-is-slow', $revision);

        $process = $this->server->deploy($revision);

        $this->assertSucceeds($process);
        $this->assertLive($revision);
    }

    public function test_reports_that_the_previous_release_does_not_work_either(): void
    {
        $revision = $this->server->commit('second');
        $this->server->breakRelease('page-is-empty', $revision);
        $this->server->breakRelease('page-is-an-error', $this->live);

        $process = $this->server->deploy($revision);

        $this->assertFails($process, 'the server needs the operator');
        $this->assertStringNotContainsString('active and checked', $process->getOutput());
        $this->assertSame($this->live, $this->server->currentRevision());
    }

    public function test_a_failed_commit_can_be_deployed_again(): void
    {
        $revision = $this->server->commit('second');
        $this->server->breakRelease('page-is-empty', $revision);
        $this->assertFails($this->server->deploy($revision), 'no expected content');
        $this->server->repairRelease('page-is-empty');

        $process = $this->server->deploy($revision);

        $this->assertSucceeds($process);
        $this->assertLive($revision);
    }

    public function test_a_repeated_deploy_of_the_live_commit_changes_nothing(): void
    {
        $revision = $this->server->commit('second');
        $this->assertSucceeds($this->server->deploy($revision));
        $releases = $this->server->releases();
        $this->server->forgetCalls();

        $process = $this->server->deploy($revision);

        $this->assertSucceeds($process);
        $this->assertStringEndsWith("gmcard-deploy/2 deployed {$revision}\n", $process->getOutput());
        $this->assertSame($releases, $this->server->releases());
        $this->assertSame([], $this->server->calls());
    }

    #[DataProvider('services')]
    public function test_a_repeated_deploy_of_the_live_commit_starts_what_does_not_run(string $service): void
    {
        $revision = $this->server->commit('second');
        $this->assertSucceeds($this->server->deploy($revision));
        $this->server->stopService($service);
        $this->server->forgetCalls();

        $process = $this->server->deploy($revision);

        $this->assertSucceeds($process);
        $this->assertLive($revision);
        $this->assertSame(["octane restart {$revision}"], $this->callsOf('octane', 'migrate'));
    }

    public function test_a_process_left_by_the_build_does_not_block_the_next_deploy(): void
    {
        $revision = $this->server->commit('second');
        $this->server->breakRelease('process-is-left', $revision);
        $this->assertSucceeds($this->server->deploy($revision));
        $next = $this->server->commit('third');

        $process = $this->server->deploy($next);

        $this->assertNotNull($this->server->pid('left'));
        $this->assertSucceeds($process);
        $this->assertLive($next);
    }

    public function test_a_second_deploy_is_refused_while_the_first_one_is_running(): void
    {
        $revision = $this->server->commit('second');
        $this->server->pauseAt('build');
        $first = $this->server->start([], "gmcard-deploy/2 {$revision}\n");
        $this->server->waitForPause();

        $second = $this->server->deploy($revision);

        $this->assertFails($second, 'Another deploy is already running');
        $this->server->resume('build');
        $first->wait();
        $this->assertSucceeds($first);
        $this->assertLive($revision);
    }

    public function test_a_terminated_deploy_brings_the_previous_release_back(): void
    {
        $revision = $this->server->commit('second');
        $this->server->pauseAt('page');
        $process = $this->server->start([], "gmcard-deploy/2 {$revision}\n");
        $this->server->waitForPause();

        $process->signal(SIGTERM);
        $this->server->resume('page');
        $process->wait();

        $this->assertFails($process, 'The previous release is active and checked');
        $this->assertLive($this->live);
        $this->assertFalse($this->server->isVerified($revision));
    }

    #[DataProvider('interruptedReleases')]
    public function test_the_next_run_finishes_a_deploy_killed_before_the_checks(bool $works): void
    {
        $revision = $this->server->commit('second');
        $this->killAfterTheSwitch($revision);
        $works ?: $this->server->breakRelease('page-is-empty', $revision);

        $process = $this->server->deploy($revision);

        $works ? $this->assertSucceeds($process) : $this->assertFails($process, 'no expected content');
        $this->assertLive($works ? $revision : $this->live);
    }

    public function test_a_broken_release_is_replaced_by_the_last_checked_one_and_not_by_an_unchecked_one(): void
    {
        $this->killAfterTheSwitch($this->server->commit('second'));
        $broken = $this->server->commit('third');
        $this->server->breakRelease('page-is-empty', $broken);

        $process = $this->server->deploy($broken);

        $this->assertFails($process, 'no expected content');
        $this->assertLive($this->live);
    }

    public function test_a_lost_connection_does_not_stop_the_deploy(): void
    {
        $revision = $this->server->commit('second');
        // PHP ignores the signal of a closed pipe and its processes inherit that, sshd does not.
        $command = 'printf "gmcard-deploy/2 %s\n" "$1" | { env --default-signal=PIPE "$2"; echo $? >"$3"; } | true';
        $status = "{$this->server->root}/status";

        new Process(['bash', '-c', $command, '_', $revision, $this->server->script(), $status], null, $this->server->environment())->mustRun();

        $this->assertStringEqualsFile($status, "0\n");
        $this->assertLive($revision);
        $this->assertTrue($this->server->isVerified($revision));
    }

    public function test_the_public_log_has_no_output_of_the_commands(): void
    {
        $revision = $this->server->commit('second');
        $this->server->breakRelease('incomplete-build', $revision);

        $process = $this->server->deploy($revision);

        $this->assertFails($process, 'The build is incomplete');
        $this->assertStringNotContainsString('names a missing file', $process->getOutput() . $process->getErrorOutput());
        $this->assertStringContainsString('names a missing file', $this->serverLog());
    }

    public function test_a_replaced_revision_file_does_not_get_into_the_public_log(): void
    {
        $secret = "{$this->server->root}/secret";
        file_put_contents($secret, 'root:secret');
        new Process(['ln', '-sf', $secret, "{$this->server->site}/current/REVISION"])->mustRun();

        $process = $this->server->deploy($this->server->commit('second'));

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringNotContainsString('secret', $process->getOutput() . $process->getErrorOutput());
    }

    public function test_the_files_of_earlier_builds_stay_available_to_open_pages(): void
    {
        $assets = "{$this->server->site}/current/public/build/assets";
        $first = glob("{$assets}/app-*.js") ?: [];

        foreach (['second', 'third'] as $content) {
            $this->assertSucceeds($this->server->deploy($this->server->commit($content)));
        }

        $this->assertCount(1, $first);
        $this->assertFileExists($first[0]);
        $this->assertCount(3, glob("{$assets}/app-*.js") ?: []);
    }

    public function test_keeps_five_releases_and_only_their_builds(): void
    {
        $revisions = [$this->live];

        foreach (['2', '3', '4', '5', '6', '7'] as $content) {
            $revisions[] = $this->server->commit($content);
            $this->assertSucceeds($this->server->deploy(end($revisions)));
        }

        $kept = array_map(static fn (string $revision): string => mb_substr($revision, 0, 12), array_slice($revisions, -5));
        $this->assertSame($kept, $this->server->releases());
        // The build of the sixth release was carried from the release removed after the deploy.
        $this->assertCount(6, glob("{$this->server->site}/current/public/build/assets/app-*.js") ?: []);
        $this->assertStringEqualsFile("{$this->server->site}/shared/storage/app/public/photo.jpg", 'photo');
    }

    public function test_keeps_the_release_to_return_to_however_many_have_failed_since(): void
    {
        foreach (['2', '3', '4', '5', '6'] as $content) {
            $broken = $this->server->commit($content);
            $this->server->breakRelease('page-is-empty', $broken);
            $this->assertFails($this->server->deploy($broken), 'no expected content');
        }
        $this->assertSucceeds($this->server->deploy($this->server->commit('7')));

        $process = $this->server->run(['rollback']);

        $this->assertSucceeds($process);
        $this->assertLive($this->live);
    }

    public function test_a_worker_busy_with_a_job_does_not_fail_the_deploy(): void
    {
        $revision = $this->server->commit('second');
        $this->server->breakRelease('worker-is-busy', $revision);

        $process = $this->server->deploy($revision);

        $this->assertSucceeds($process);
        $this->assertStringContainsString('WARNING: the queue worker is still busy', $process->getOutput());
        $this->assertSame($revision, $this->server->currentRevision());
        $this->assertSame($this->live, $this->server->runningRevision('worker'));
    }

    public function test_the_operator_returns_to_the_previous_release_without_touching_the_database(): void
    {
        $this->assertSucceeds($this->server->deploy($this->server->commit('second')));
        $this->server->forgetCalls();

        $process = $this->server->run(['rollback']);

        $this->assertSucceeds($process);
        $this->assertStringContainsString("rolled back to {$this->live}", $process->getOutput());
        $this->assertLive($this->live);
        $this->assertSame([], $this->callsOf('migrate'));
    }

    #[DataProvider('moments')]
    public function test_names_of_releases_sort_by_age(string $now, string $expected): void
    {
        $command = 'eval "$(sed -n "/^timestamp() {/,/^}/p" "$1")"; unset EPOCHREALTIME; EPOCHREALTIME=$2; timestamp';

        $process = new Process(['bash', '-c', $command, '_', $this->server->script(), $now], null, ['TZ' => 'Asia/Tokyo'])->mustRun();

        $this->assertSame($expected, $process->getOutput());
    }

    public function test_a_second_rollback_goes_further_back(): void
    {
        $this->assertSucceeds($this->server->deploy($this->server->commit('second')));
        $this->assertSucceeds($this->server->deploy($this->server->commit('third')));
        $this->assertSucceeds($this->server->run(['rollback']));

        $process = $this->server->run(['rollback']);

        $this->assertSucceeds($process);
        $this->assertLive($this->live);
    }

    public function test_a_rollback_skips_releases_that_did_not_pass_the_checks(): void
    {
        $broken = $this->server->commit('second');
        $this->server->breakRelease('page-is-empty', $broken);
        $this->assertFails($this->server->deploy($broken), 'no expected content');
        $this->assertSucceeds($this->server->deploy($this->server->commit('third')));

        $process = $this->server->run(['rollback']);

        $this->assertSucceeds($process);
        $this->assertLive($this->live);
    }

    public function test_a_rollback_does_not_return_to_a_release_that_was_rolled_back(): void
    {
        $this->assertSucceeds($this->server->deploy($this->server->commit('rejected by the operator')));
        $this->assertSucceeds($this->server->run(['rollback']));
        $this->assertSucceeds($this->server->deploy($this->server->commit('third')));

        $process = $this->server->run(['rollback']);

        $this->assertSucceeds($process);
        $this->assertLive($this->live);
    }

    public function test_a_rollback_keeps_the_files_of_pages_opened_before_it(): void
    {
        $assets = "{$this->server->site}/current/public/build/assets";
        $before = glob("{$assets}/app-*.js") ?: [];
        $this->assertSucceeds($this->server->deploy($this->server->commit('second')));
        $opened = array_diff(glob("{$assets}/app-*.js") ?: [], $before);

        $process = $this->server->run(['rollback']);

        $this->assertSucceeds($process);
        $this->assertCount(1, $opened);
        $this->assertFileExists(reset($opened) ?: '');
    }

    public function test_an_automatic_rollback_keeps_the_files_of_pages_opened_before_it(): void
    {
        $revision = $this->server->commit('second');
        $this->server->breakRelease('worker-does-not-start', $revision);

        $this->assertFails($this->server->deploy($revision), 'the queue worker does not run');

        $this->assertLive($this->live);
        $this->assertCount(2, glob("{$this->server->site}/current/public/build/assets/app-*.js") ?: []);
    }

    public function test_a_rollback_never_ends_at_another_release_of_the_same_commit(): void
    {
        $revision = $this->server->commit('second');
        $this->assertSucceeds($this->server->deploy($revision));
        $this->assertSucceeds($this->server->run(['rollback']));
        $this->assertSucceeds($this->server->deploy($revision));

        $process = $this->server->run(['rollback']);

        $this->assertSucceeds($process);
        $this->assertLive($this->live);
    }

    public function test_a_rollback_without_an_earlier_release_is_refused(): void
    {
        $process = $this->server->run(['rollback']);

        $this->assertFails($process, 'There is no earlier verified release');
        $this->assertUntouched();
    }

    public function test_check_describes_the_server_and_changes_nothing(): void
    {
        $next = $this->server->commit('second');

        $process = $this->server->run(['check']);

        $this->assertSucceeds($process);
        $this->assertStringContainsString('gmcard-deploy/2, sha256 ' . hash_file('sha256', $this->server->script()), $process->getOutput());
        $this->assertStringContainsString("live:     {$this->live}\n", $process->getOutput());
        $this->assertStringContainsString("origin:   {$next}\n", $process->getOutput());
        $this->assertStringContainsString("site:     ok\n", $process->getOutput());
        $this->assertUntouched();
    }

    private function killAfterTheSwitch(string $revision): void
    {
        $this->server->pauseAt('octane-restart');
        $process = $this->server->start([], "gmcard-deploy/2 {$revision}\n");
        $this->server->waitForPause();
        $process->signal(SIGKILL);
        $this->server->resume('octane-restart');
        $this->server->waitForLock();
    }

    private function assertSucceeds(Process $process): void
    {
        $this->assertSame(0, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput() . $this->serverLog());
    }

    private function assertFails(Process $process, string $reason): void
    {
        $this->assertSame(1, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());
        $this->assertStringContainsString($reason, $process->getOutput());
        $this->assertStringNotContainsString('gmcard-deploy/2 deployed', $process->getOutput());
    }

    private function assertLive(string $revision): void
    {
        $this->assertSame(
            ['current' => $revision, 'octane' => $revision, 'worker' => $revision],
            [
                'current' => $this->server->currentRevision(),
                'octane' => $this->server->runningRevision('octane'),
                'worker' => $this->server->runningRevision('worker'),
            ],
        );
        $this->assertStringEqualsFile(
            "{$this->server->site}/current/resources/js/app.ts",
            $this->server->git('show', "{$revision}:resources/js/app.ts"),
        );
    }

    private function assertUntouched(): void
    {
        $this->assertLive($this->live);
        $this->assertSame([mb_substr($this->live, 0, 12)], $this->server->releases());
        $this->assertSame([], $this->server->calls());
    }

    /**
     * @return list<string>
     */
    private function callsOf(string ...$commands): array
    {
        return array_values(array_filter(
            $this->server->calls(),
            static fn (string $call): bool => in_array(explode(' ', $call)[0], $commands, true),
        ));
    }

    private function contentOfLiveRelease(): string
    {
        return new Process(['bash', '-c', 'find -L . -path ./.git -prune -o -type f -print0 | sort -z | xargs -0 sha1sum'], "{$this->server->site}/current")
            ->mustRun()
            ->getOutput();
    }

    private function serverLog(): string
    {
        return implode('', array_map(static fn (string $file): string => (string) file_get_contents($file), glob("{$this->server->root}/logs/*.log") ?: []));
    }
}
