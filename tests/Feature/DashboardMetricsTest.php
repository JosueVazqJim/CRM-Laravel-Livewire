<?php

use App\Livewire\Dash;
use App\Livewire\Dashboard\ConversionCard;
use App\Livewire\Dashboard\OpenQuotesCard;
use App\Livewire\Dashboard\PipelineBySellerChart;
use App\Livewire\Dashboard\PipelineCard;
use App\Livewire\Dashboard\SalesPerMonthChart;
use App\Livewire\Dashboard\SellerRanking;
use App\Models\Companies\Company;
use App\Models\Leads\Lead;
use App\Models\Quotes\Quote;
use App\Models\Quotes\QuoteVersion;
use App\Models\Users\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->company = Company::factory()->create(['active' => true]);

    $this->admin = User::factory()->create();
    $this->admin->syncRoles(['admin']);
    $this->admin->companies()->attach($this->company->id);

    $this->seller = User::factory()->create();
    $this->seller->syncRoles(['vendedor']);
    $this->seller->companies()->attach($this->company->id);
});

function dashVersion(User $user, Company $company, array $attributes = [], ?QuoteVersion $source = null): QuoteVersion
{
    $quote = $source?->quote ?? Quote::factory()->create([
        'user_id' => $user->id,
        'company_id' => $company->id,
        'lead_id' => Lead::factory()->for($company)->create()->id,
    ]);

    return QuoteVersion::create(array_merge([
        'quote_id' => $quote->id,
        'version_letter' => $source ? 'B' : 'A',
        'folio' => 'F-'.str()->random(8),
        'total' => 100,
        'status' => QuoteVersion::STATUS_EN_PROCESO,
        'source_version_id' => $source?->id,
    ], $attributes));
}

/**
 * Props que Dash pasa a cada widget. userId null = vista general del admin.
 */
function dashFilters(Company $company, ?User $user = null): array
{
    return ['companyId' => $company->id, 'userId' => $user?->id];
}

test('conversion rate counts won and lost quotes inside the window and the modal lists the same ones', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 300]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 100]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO]);

    $outsideWindow = dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO]);
    QuoteVersion::query()->whereKey($outsideWindow->id)->update(['updated_at' => now()->subDays(ConversionCard::METRICS_WINDOW_DAYS + 1)]);

    $component = Livewire::actingAs($this->admin)->test(ConversionCard::class, dashFilters($this->company));

    expect($component->instance()->stats)->toBe([
        'won' => 2,
        'lost' => 1,
        'rate' => 66.7,
    ]);

    $component->call('openModal', 'all')->assertSet('showModal', true);
    expect($component->instance()->modalList())->toHaveCount(3);

    $component->call('openModal', QuoteVersion::STATUS_SIN_EXITO);
    expect($component->instance()->modalList())->toHaveCount(1);

    $component->call('openModal', 'invalid');
    expect($component->get('modalFilter'))->toBe('all');

    expect(Livewire::actingAs($this->admin)->test(OpenQuotesCard::class, dashFilters($this->company))->instance()->avgWonTicket)
        ->toBe(200.0);
});

test('open quotes only count the current version of each revision tree', function () {
    $root = dashVersion($this->seller, $this->company, ['total' => 500]);
    dashVersion($this->seller, $this->company, ['total' => 400], source: $root);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EN_VALIDACION, 'total' => 50]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_CANCELADA]);

    $component = Livewire::actingAs($this->admin)->test(OpenQuotesCard::class, dashFilters($this->company));

    expect($component->instance()->stats)->toBe(['count' => 2, 'amount' => 450.0])
        ->and($component->instance()->modalList())->toHaveCount(2);
});

test('metrics filtered by user only include that user quotes', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA]);
    dashVersion($this->admin, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO]);

    $stats = Livewire::actingAs($this->seller)
        ->test(ConversionCard::class, dashFilters($this->company, $this->seller))
        ->instance()->stats;

    expect($stats['won'])->toBe(1)
        ->and($stats['lost'])->toBe(0);
});

test('sellers get their own user as filter and never see the ranking', function () {
    $dash = Livewire::actingAs($this->seller)->test(Dash::class);

    expect($dash->instance()->effectiveUserId)->toBe($this->seller->id);

    $dash->assertDontSeeHtml('wire:name="dashboard.seller-ranking"')
        ->assertDontSee('Ranking de vendedores');

    // Aunque reciba la vista general, el ranking no devuelve datos a un vendedor
    expect(Livewire::actingAs($this->seller)->test(SellerRanking::class, dashFilters($this->company))->instance()->sellers)
        ->toBeEmpty();
});

test('admin general view shows the seller ranking', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 1000]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO]);

    Livewire::actingAs($this->admin)->test(Dash::class)
        ->call('setViewMode', 'general')
        ->assertSeeHtml('wire:name="dashboard.seller-ranking"')
        ->call('setViewMode', 'mine')
        ->assertDontSeeHtml('wire:name="dashboard.seller-ranking"');

    $ranking = Livewire::actingAs($this->admin)->test(SellerRanking::class, dashFilters($this->company))->instance()->sellers;

    expect($ranking)->toHaveCount(1)
        ->and($ranking->first()['user']->id)->toBe($this->seller->id)
        ->and($ranking->first()['won'])->toBe(1)
        ->and($ranking->first()['rate'])->toEqual(50);
});

test('admin view modes resolve the effective user', function () {
    $dash = Livewire::actingAs($this->admin)->test(Dash::class);

    expect($dash->instance()->effectiveUserId)->toBeNull();

    $dash->call('setViewMode', 'mine');
    expect($dash->instance()->effectiveUserId)->toBe($this->admin->id);

    $dash->set('viewAsUserId', $this->seller->id)->assertSet('adminViewMode', 'user');
    expect($dash->instance()->effectiveUserId)->toBe($this->seller->id);
});

test('pipeline card sums this month won quotes and compares with last month', function () {
    Carbon::setTestNow('2026-11-15 12:00:00');

    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 300, 'closed_at' => '2026-11-05']);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 200, 'closed_at' => '2026-10-10']);

    $component = Livewire::actingAs($this->admin)->test(PipelineCard::class, dashFilters($this->company));

    expect($component->instance()->totalThisMonth)->toBe(300.0)
        ->and($component->instance()->changeVsLastMonth)->toEqual(50)
        ->and($component->instance()->modalList())->toHaveCount(1);

    Carbon::setTestNow();
});

test('sales per month always returns six months and fills empty ones with zero', function () {
    Carbon::setTestNow('2026-11-15 12:00:00');

    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 250, 'closed_at' => '2026-09-10']);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 150, 'closed_at' => '2026-09-20']);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 999, 'closed_at' => '2026-04-01']);

    $chart = Livewire::actingAs($this->admin)->test(SalesPerMonthChart::class, dashFilters($this->company))->get('chart');

    expect($chart['data']['labels'])->toBe(['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11'])
        ->and($chart['data']['datasets'][0]['data'])->toBe([0, 0, 0, 400, 0, 0]);

    Carbon::setTestNow();
});

test('pipeline by seller uses its own selector only in the general view', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA]);
    dashVersion($this->admin, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO]);

    $general = Livewire::actingAs($this->admin)->test(PipelineBySellerChart::class, dashFilters($this->company))
        ->set('sellerId', $this->seller->id);

    expect($general->get('chart')['data']['labels'])->toBe([QuoteVersion::STATUS_EXITOSA]);

    $filtered = Livewire::actingAs($this->admin)->test(PipelineBySellerChart::class, dashFilters($this->company, $this->admin));

    expect($filtered->get('chart')['data']['labels'])->toBe([QuoteVersion::STATUS_SIN_EXITO]);
});

test('the dashboard renders every widget', function () {
    Livewire::actingAs($this->admin)->test(Dash::class)
        ->assertOk()
        ->assertSee('Pipeline del mes')
        ->assertSee('Leads nuevos esta semana')
        ->assertSee('Tasa de conversión')
        ->assertSee('Cotizaciones abiertas')
        ->assertSee('Leads por etapa')
        ->assertSee('Pipeline por vendedor')
        ->assertSee('Ingresos mensuales')
        ->assertSee('Leads por canal')
        ->assertSee('Productos más vendidos')
        ->assertSee('Cotizaciones sin movimiento')
        ->assertSee('Ranking de vendedores');
});
