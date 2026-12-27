<?php

declare(strict_types=1);

namespace Tests\Unit\Deploy;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use Tests\DeploySandbox;

/**
 * The single move of the server from one checkout to releases, and the way back.
 */
final class DeployLayoutTest extends TestCase
{
    private DeploySandbox $server;

    private string $live;

    private string $current;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->server = new DeploySandbox();
        $this->live = $this->server->commit('first');
        $this->server->createCheckout();
        $this->current = "{$this->server->site}/current";
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->server->destroy();

        parent::tearDown();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function interruptedMoves(): array
    {
        $release = 'releases/20260101T000000000Z-000000000000';
        $checkout = "mkdir releases shared; mv current {$release}";

        return [
            'the checkout is moved' => [$checkout],
            'a file is moved without a link' => ["{$checkout}; mv {$release}/.env shared/.env"],
            'a part of the data is moved' => ["{$checkout}; mv {$release}/.env shared/.env; ln -s ../../shared/.env {$release}/.env"],
            'the way back was interrupted as well' => ['mkdir shared; mv current/storage shared/storage; ln -s ../../shared/storage current/storage'],
        ];
    }

    public function test_moves_the_checkout_and_its_data_and_starts_the_site_again(): void
    {
        $process = $this->server->run(['init']);

        $this->assertSame(0, $process->getExitCode(), $process->getOutput());
        $this->assertSame(['shared/.env', 'shared/rr', 'shared/storage/app/public/photo.jpg'], $this->placesOfData());
        $this->assertStringEqualsFile("{$this->current}/public/storage/photo.jpg", 'photo');
        $this->assertSame($this->live, $this->server->currentRevision());
        $this->assertSame($this->live, $this->server->runningRevision('octane'));
        $this->assertSame($this->live, $this->server->runningRevision('worker'));
        $this->assertTrue($this->server->isVerified($this->live));
        // Without them nginx cannot reach the pages and the uploads.
        $this->assertSame(
            ["setfacl -m u:www-data:--x {$this->server->site}/releases", "setfacl -m u:www-data:--x {$this->server->site}/shared"],
            $this->server->calls(),
        );
    }

    public function test_brings_the_checkout_back_if_the_site_does_not_work_after_the_move(): void
    {
        $this->server->breakRelease('page-is-empty', $this->live);

        $process = $this->server->run(['init']);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('the home page has no expected content', $process->getOutput());
        $this->assertSingleCheckout();
    }

    public function test_brings_the_checkout_back_although_the_disk_is_full(): void
    {
        $this->server->breakRelease('page-is-empty', $this->live);
        $this->server->fillDiskOfLogs();

        $process = $this->server->run(['init']);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('The single checkout is back and checked', $process->getOutput());
        $this->assertSingleCheckout();
    }

    public function test_a_site_that_does_not_work_before_the_move_is_not_stopped(): void
    {
        $this->server->breakRelease('page-is-empty', '');
        $octane = $this->server->pid('octane');

        $process = $this->server->run(['init']);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('The site does not pass the checks before the move', $process->getOutput());
        $this->assertSame($octane, $this->server->pid('octane'));
        $this->assertSingleCheckout();
    }

    public function test_a_checkout_with_local_changes_is_not_moved(): void
    {
        file_put_contents("{$this->current}/artisan", 'changed on the server');

        $process = $this->server->run(['init']);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('The checkout has local changes', $process->getOutput());
        $this->assertSingleCheckout();
        $this->assertStringEqualsFile("{$this->current}/artisan", 'changed on the server');
    }

    public function test_a_second_move_is_refused(): void
    {
        $this->assertSame(0, $this->server->run(['init'])->getExitCode());
        $this->server->forgetCalls();

        $process = $this->server->run(['init']);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('is not a single checkout', $process->getOutput());
        $this->assertSame($this->live, $this->server->runningRevision('octane'));
        $this->assertSame([], $this->server->calls());
    }

    public function test_a_deploy_before_the_move_is_refused(): void
    {
        $process = $this->server->deploy($this->server->commit('second'));

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('run "deploy-gmcard.sh init" there first', $process->getOutput());
        $this->assertSingleCheckout();
        $this->assertSame([], $this->server->calls());
    }

    public function test_the_operator_can_undo_the_move(): void
    {
        $this->assertSame(0, $this->server->run(['init'])->getExitCode());

        $process = $this->server->run(['init-undo']);

        $this->assertSame(0, $process->getExitCode(), $process->getOutput());
        $this->assertSingleCheckout();
    }

    #[DataProvider('interruptedMoves')]
    public function test_the_operator_can_undo_a_move_killed_half_way(string $moved): void
    {
        new Process(['bash', '-c', $moved], $this->server->site)->mustRun();

        $process = $this->server->run(['init-undo']);

        $this->assertSame(0, $process->getExitCode(), $process->getOutput());
        $this->assertSingleCheckout();
    }

    public function test_an_undo_without_a_move_does_not_replace_the_data_of_the_site(): void
    {
        mkdir("{$this->server->site}/shared");
        file_put_contents("{$this->server->site}/shared/.env", 'APP_ENV=old');

        $process = $this->server->run(['init-undo']);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('there is nothing to undo', $process->getOutput());
        $this->assertStringEqualsFile("{$this->current}/.env", 'APP_ENV=production');
        $this->assertSame($this->current, $this->server->directoryOf('octane'));
    }

    public function test_check_describes_the_server_before_the_move(): void
    {
        $process = $this->server->run(['check']);

        $this->assertSame(0, $process->getExitCode());
        $this->assertStringContainsString('single checkout, run init', $process->getOutput());
        $this->assertStringContainsString("live:     {$this->live}\n", $process->getOutput());
        $this->assertStringContainsString("site:     ok\n", $process->getOutput());
        $this->assertSingleCheckout();
    }

    public function test_the_move_is_not_undone_while_a_new_release_is_live(): void
    {
        $this->assertSame(0, $this->server->run(['init'])->getExitCode());
        $revision = $this->server->commit('second');
        $this->server->deploy($revision);

        $process = $this->server->run(['init-undo']);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('there is nothing to undo', $process->getOutput());
        $this->assertSame($revision, $this->server->runningRevision('octane'));
    }

    private function assertSingleCheckout(): void
    {
        $this->assertFalse(is_link($this->current));
        $this->assertSame(['current/.env', 'current/rr', 'current/storage/app/public/photo.jpg'], $this->placesOfData());
        $this->assertSame([], $this->server->releases());
        $this->assertSame($this->live, $this->git('rev-parse', 'HEAD'));

        foreach (['octane', 'worker'] as $process) {
            $this->assertSame($this->current, $this->server->directoryOf($process));
        }
    }

    /**
     * @return list<string> Real files with the data of the site, links are not counted
     */
    private function placesOfData(): array
    {
        $command = ['find', '.', '-type', 'f', '(', '-name', '.env', '-o', '-name', 'rr', '-o', '-name', 'photo.jpg', ')', '-printf', '%P\n'];
        $places = array_filter(explode("\n", new Process($command, $this->server->site)->mustRun()->getOutput()));
        sort($places);

        return $places;
    }

    private function git(string ...$arguments): string
    {
        return mb_trim(new Process(['git', ...$arguments], $this->current, $this->server->environment())->mustRun()->getOutput());
    }
}
