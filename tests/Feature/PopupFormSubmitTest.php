<?php

declare(strict_types=1);

namespace Tests\Feature;

use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Mocks\FakeVtigerCrm;
use Tests\Mocks\FakeVtigerServer;
use Tests\TestCase;
use App\Contracts\VtigerCrmInterface;
use App\Exceptions\VtigerCrmException;
use App\Services\CRM\VtigerCrmAdapter;
use Tests\Mocks\MockVtigerAdapter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Override;

class PopupFormSubmitTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();
        $this->app->bind(VtigerCrmInterface::class, MockVtigerAdapter::class);

        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function ($table): void {
                $table->id();
                $table->string('group');
                $table->string('name');
                $table->boolean('locked')->default(false);
                $table->json('payload');
                $table->timestamps();
                $table->unique(['group', 'name']);
            });
        }

        DB::table('settings')->insertOrIgnore([
            [
                'group' => 'general',
                'name' => 'phone',
                'payload' => json_encode('+7 (927) 997-888-44'),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'group' => 'general',
                'name' => 'email',
                'payload' => json_encode('admin@gm1lp.ru'),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function incompletePhones(): iterable
    {
        yield 'letters' => ['abc'];
        yield 'two digits' => ['12'];
        yield 'number without its end' => ['+7 903 123'];
    }

    /**
     * @return iterable<string, array{Response|GuzzleException, string}>
     */
    public static function failuresOfTheCrm(): iterable
    {
        yield 'no answer' => [FakeVtigerCrm::timeout(), 'CURL_28'];
        yield 'error of the web server' => [new Response(502), 'HTTP_502'];
        yield 'refusal' => [FakeVtigerServer::error('ACCESS_DENIED'), 'ACCESS_DENIED'];
        yield 'page instead of the saved lead' => [new Response(200, body: '<html>'), 'INVALID_RESPONSE'];
    }

    public function test_submit_form_route_disallows_get_method(): void
    {
        $response = $this->get('/submit-form');
        $response->assertStatus(405);
    }

    public function test_form_submit_successfully_creates_lead(): void
    {
        $response = $this->post('/submit-form', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '1234567890',
            'region' => 'TestCity',
            'agree' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Заявка отправлена!');
    }

    public function test_crm_gets_everything_that_the_form_sends(): void
    {
        $server = $this->connectTo(FakeVtigerServer::success(['id' => '10x1']));

        $this->post('/submit-form', $this->formInput(['phone' => '8 (903) 123-45-67', 'region' => 'Тверская область']))
            ->assertSessionHas('success', 'Заявка отправлена!');

        $element = $server->parameters()['element'];
        $this->assertIsString($element);
        $lead = json_decode($element, true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($lead);
        $this->assertSame(['ООО «Ромашка»', 'lead@example.com', '+79031234567', 'Тверская область'], [
            $lead['lastname'], $lead['email'], $lead['phone'], $lead['city'],
        ]);
    }

    public function test_phone_and_region_may_be_empty(): void
    {
        $server = $this->connectTo(FakeVtigerServer::success(['id' => '10x1']));

        $this->post('/submit-form', $this->formInput(['phone' => null, 'region' => null]))
            ->assertSessionHas('success', 'Заявка отправлена!');

        $this->assertCount(1, $server->requests);
    }

    #[DataProvider('incompletePhones')]
    public function test_incomplete_phone_is_rejected(string $phone): void
    {
        $server = $this->connectTo(FakeVtigerServer::success(['id' => '10x1']));

        $this->post('/submit-form', $this->formInput(['phone' => $phone]))
            ->assertSessionHasErrors(['phone' => 'Укажите телефон полностью, например +7 (903) 123-45-67.'])
            ->assertSessionMissing('success');

        $this->assertSame([], $server->requests);
    }

    #[DataProvider('failuresOfTheCrm')]
    public function test_failure_of_the_crm_is_shown_in_the_form_and_reported(Response|GuzzleException $answer, string $code): void
    {
        Exceptions::fake();
        $this->connectTo($answer);

        $this->from('/business-landing')
            ->post('/submit-form', $this->formInput())
            ->assertRedirect('/business-landing')
            ->assertSessionHasErrors(['crm' => 'Не удалось отправить заявку. Попробуйте ещё раз через несколько минут.'])
            ->assertSessionMissing('success');

        Exceptions::assertReportedCount(1);
        Exceptions::assertReported(static fn (VtigerCrmException $e): bool => $e->errorCode() === $code);
    }

    /**
     * @param  array<string, string|null>  $changes
     * @return array<string, string|bool|null>
     */
    private function formInput(array $changes = []): array
    {
        return [
            'name' => 'ООО «Ромашка»',
            'email' => 'lead@example.com',
            'phone' => '+7 (903) 123-45-67',
            'region' => 'Тверь',
            'agree' => true,
            ...$changes,
        ];
    }

    private function connectTo(Response|GuzzleException $answer): FakeVtigerServer
    {
        $server = new FakeVtigerServer($answer);
        $this->app->instance(VtigerCrmInterface::class, new VtigerCrmAdapter($server->client));

        return $server;
    }
}
