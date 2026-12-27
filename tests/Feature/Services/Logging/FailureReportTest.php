<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Logging;

use App\Contracts\VtigerCrmInterface;
use App\Exceptions\VtigerCrmException;
use App\Models\Address;
use App\Models\Promo;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use Override;
use PDOException;
use RuntimeException;
use Salaros\Vtiger\VTWSCLib\WSException;
use Tests\PromoDatabaseTestCase;

class FailureReportTest extends PromoDatabaseTestCase
{
    private const string ADDRESS = 'МАРКЕР-АДРЕС, 17';

    private const string PHONE = '+79031234567';

    private const string EMAIL = 'marker@example.com';

    private TestHandler $log;

    #[Override]
    protected function setUp(): void
    {
        // The log must be safe even where PHP keeps the arguments in stack traces.
        ini_set('zend.exception_ignore_args', '0');
        ini_set('zend.exception_string_param_max_len', '15');

        parent::setUp();

        $this->log = new TestHandler();
        $this->app->bind(TestHandler::class, fn (): TestHandler => $this->log);
        config([
            'logging.default' => 'captured',
            'logging.channels.captured' => ['driver' => 'monolog', 'handler' => TestHandler::class],
        ]);
    }

    public function test_failed_query_is_logged_once_without_the_content_of_the_form(): void
    {
        Address::creating(static fn (Address $address): Address => $address->forceFill(['missing_column' => 'x']));

        $this->actingAs($owner = $this->createOwner())
            ->post(route('promos.store'), [
                ...$this->validInput(),
                'addresses' => [['address' => self::ADDRESS, 'phone' => self::PHONE, 'schedule' => 'МАРКЕР-ЧАСЫ']],
            ])
            ->assertInternalServerError();

        $record = $this->loggedOnce();
        $operationId = Context::get('operation_id');
        $this->assertIsString($operationId);
        $this->assertStringContainsString('"operation_id":"' . $operationId . '"', $record);
        $this->assertStringContainsString('Database query failed', $record);
        $this->assertStringContainsString('"failure":"database"', $record);
        $this->assertStringContainsString('"userId":' . $owner->id, $record);
        $this->assertStringContainsString('missing_column', $record);
        $this->assertStringContainsString('SyncPromoAddressesAction', $record);
        $this->assertWithoutMarkers($record);
        $this->assertDatabaseCount('promos', 0);
    }

    public function test_values_that_the_database_quotes_are_not_logged(): void
    {
        $driverError = new PDOException("SQLSTATE[23000]: Duplicate entry '" . self::EMAIL . "' for key 'users_email_unique'");
        $driverError->errorInfo = ['23000', 1062, 'Duplicate entry'];
        $failedQuery = new QueryException('mysql', 'insert into `users` (`email`) values (?)', [self::EMAIL], $driverError);

        report(new RuntimeException('Rendering failed: ' . $failedQuery->getMessage(), previous: $failedQuery));

        $record = $this->loggedOnce();
        $this->assertStringContainsString('"driver_code":1062', $record);
        $this->assertStringContainsString('insert into `users` (`email`) values (?)', $record);
        $this->assertWithoutMarkers($record);
    }

    public function test_answer_of_the_crm_and_the_sent_contacts_are_not_logged(): void
    {
        $request = new Request('GET', 'https://crm.example/webservice.php?query=' . self::EMAIL);
        $answer = new RequestException('Server error: ' . $request->getUri() . ' МАРКЕР-ОТВЕТ', $request, new Response(502, body: 'МАРКЕР-ОТВЕТ'));
        $this->mock(VtigerCrmInterface::class, static fn (MockInterface $crm) => $crm
            ->shouldReceive('createLead')
            ->andThrow(VtigerCrmException::failedToCreateLead(self::EMAIL, new WSException('МАРКЕР-ОТВЕТ', 'FAILED_SENDING_REQUEST', $answer))));

        $this->post('/submit-form', ['name' => 'МАРКЕР-ИМЯ', 'email' => self::EMAIL, 'phone' => self::PHONE, 'agree' => true])
            ->assertSessionHasErrors('crm');

        $record = $this->loggedOnce();
        $this->assertStringContainsString('Failed to create lead in Vtiger CRM', $record);
        $this->assertStringContainsString('"failure":"integration"', $record);
        $this->assertStringContainsString('"code":"FAILED_SENDING_REQUEST"', $record);
        $this->assertStringContainsString('"host":"crm.example"', $record);
        $this->assertStringContainsString('"status":502', $record);
        $this->assertWithoutMarkers($record);
    }

    public function test_failed_connection_to_the_crm_keeps_its_reason_without_the_address_of_the_request(): void
    {
        $url = 'https://crm.example/webservice.php?query=' . self::EMAIL;
        $context = ['errno' => 28, 'error' => 'МАРКЕР-ОТВЕТ', 'url' => $url];

        report(new ConnectException("cURL error 28: Operation timed out for {$url}", new Request('GET', $url), null, $context));

        $record = $this->loggedOnce();
        $this->assertStringContainsString('Request to an external service failed', $record);
        $this->assertStringContainsString('"host":"crm.example"', $record);
        $this->assertStringContainsString('"curl_code":28', $record);
        $this->assertWithoutMarkers($record);
    }

    public function test_other_failure_keeps_its_message_and_stack_trace(): void
    {
        Promo::creating(static function (): void {
            (static fn (string $phone): never => throw new RuntimeException('Тариф не найден'))(self::PHONE);
        });

        $this->actingAs($this->createOwner())
            ->post(route('promos.store'), [
                ...$this->validInput(),
                'addresses' => [['address' => self::ADDRESS, 'phone' => self::PHONE]],
            ])
            ->assertInternalServerError();

        $record = $this->loggedOnce();
        $this->assertStringContainsString('Тариф не найден', $record);
        $this->assertStringContainsString('"failure":"unexpected"', $record);
        $this->assertStringContainsString('SavePromoFormAction', $record);
        $this->assertStringContainsString('operation_id', $record);
        $this->assertWithoutMarkers($record);
    }

    public function test_refused_form_returns_its_errors_and_logs_nothing(): void
    {
        $input = [...$this->validInput(), 'is_draft' => false, 'expected_money' => 12345, 'expected_bonuses' => 0];

        $this->actingAs($this->createOwner())
            ->post(route('promos.store'), $input)
            ->assertSessionHasErrors('placement');

        $this->assertSame([], $this->logged());
    }

    /**
     * Records in the format of the log file.
     *
     * @return list<string>
     */
    private function logged(): array
    {
        return array_values(array_map(static function (LogRecord $record): string {
            assert(is_string($record->formatted));

            return $record->formatted;
        }, $this->log->getRecords()));
    }

    private function loggedOnce(): string
    {
        $records = $this->logged();
        $this->assertCount(1, $records);

        return $records[0];
    }

    private function assertWithoutMarkers(string $record): void
    {
        // JSON may write Cyrillic letters by their codes.
        $record .= Str::of($record)->replaceMatches('/\\\\+u([0-9a-f]{4})/', static fn (array $code): string => mb_chr((int) hexdec($code[1])));

        foreach (['МАРКЕР', '9031234567', self::EMAIL] as $marker) {
            $this->assertStringNotContainsString($marker, $record);
        }
    }
}
