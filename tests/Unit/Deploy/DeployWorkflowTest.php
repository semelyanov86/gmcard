<?php

declare(strict_types=1);

namespace Tests\Unit\Deploy;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;
use Tests\DeploySandbox;

/**
 * The steps of the deploy job with a fake connection, so the workflow and the server script cannot drift apart.
 */
final class DeployWorkflowTest extends TestCase
{
    private const string WORKFLOW = __DIR__ . '/../../../.github/workflows/deploy.yml';

    private const string SCRIPT = __DIR__ . '/../../../.github/scripts/deploy-gmcard.sh';

    private DeploySandbox $server;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->server = new DeploySandbox();
        mkdir("{$this->server->root}/bin");
        mkdir("{$this->server->root}/home");
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->server->destroy();

        parent::tearDown();
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function versionsOfTheServerScript(): array
    {
        preg_match('~^readonly PROTOCOL=gmcard-deploy/(\d+)$~m', (string) file_get_contents(self::SCRIPT), $protocol);

        return ['not set' => ['', 1], 'the previous protocol' => ['1', 1], 'the same protocol' => [$protocol[1] ?? 'none', 0]];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function wrongAnswers(): array
    {
        $other = str_repeat('b', 40);

        return [
            'the script without a protocol' => ['echo ">>> deployed bbbbbbb Merge pull request"', 'did not confirm'],
            'another commit' => ["echo 'gmcard-deploy/2 deployed {$other}'", 'did not confirm'],
            'a failed deploy' => ['echo "ERROR: the home page has no expected content"; exit 1', 'no expected content'],
        ];
    }

    #[DataProvider('versionsOfTheServerScript')]
    public function test_connects_only_to_a_server_script_of_the_same_protocol(string $version, int $exitCode): void
    {
        $process = $this->runStep('Check the version of the server script', ['vars.DEPLOY_PROTOCOL' => $version]);

        $this->assertSame($exitCode, $process->getExitCode());
        $this->assertSame($exitCode === 1, str_contains($process->getOutput(), '::error::'));
    }

    public function test_the_server_script_understands_the_workflow_and_deploys_its_commit(): void
    {
        $this->server->commit('first');
        $this->server->createCheckout();
        $this->server->run(['init']);
        $tested = $this->server->commit('second');
        $this->server->commit('merged while the tests were running');
        $this->connectTo("exec {$this->server->script()}");

        $process = $this->deployStep($tested);

        $this->assertSame(0, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());
        $this->assertSame($tested, $this->server->runningRevision('octane'));
    }

    #[DataProvider('wrongAnswers')]
    public function test_fails_if_the_server_has_not_deployed_the_commit(string $server, string $message): void
    {
        $this->connectTo("cat >/dev/null; {$server}");

        $process = $this->deployStep(str_repeat('a', 40));

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString($message, $process->getOutput());
    }

    private function deployStep(string $revision): Process
    {
        return $this->runStep('Deploy the tested commit', ['github.sha' => $revision]);
    }

    /**
     * The forced command: whatever ssh is called with, the server runs this.
     */
    private function connectTo(string $command): void
    {
        file_put_contents("{$this->server->root}/bin/ssh", "#!/usr/bin/env bash\n{$command}\n");
        chmod("{$this->server->root}/bin/ssh", 0o755);
    }

    /**
     * GitHub adds "-o pipefail" only to a step with "shell: bash". The variables come from the "env" of the step.
     *
     * @param  array<string, string>  $context  Values of the expressions, the others are empty
     */
    private function runStep(string $name, array $context): Process
    {
        /** @var array{jobs: array{deploy: array{steps: list<array{name: string, run: string, env: array<string, string>, shell?: string}>}}} $workflow */
        $workflow = Yaml::parseFile(self::WORKFLOW);
        $steps = array_column($workflow['jobs']['deploy']['steps'], null, 'name');
        $this->assertArrayHasKey($name, $steps);

        $options = isset($steps[$name]['shell']) ? ['--noprofile', '--norc', '-eo', 'pipefail'] : ['-e'];
        $environment = $this->server->environment();
        $variables = array_map(
            static fn (string $value): string => (string) preg_replace_callback('/\$\{\{ (\S+) \}\}/', static fn (array $match): string => $context[$match[1]] ?? '', $value),
            $steps[$name]['env'],
        );
        $process = new Process(['bash', ...$options, '-c', $steps[$name]['run']], "{$this->server->root}/home", [
            ...$environment,
            ...$variables,
            'HOME' => "{$this->server->root}/home",
            'PATH' => "{$this->server->root}/bin:{$environment['PATH']}",
        ]);
        $process->run();

        return $process;
    }
}
