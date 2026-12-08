<?php

use App\Livewire\Dash;
use App\Livewire\Dashboard\ConversionCard;
use App\Livewire\Dashboard\NewLeadsCard;
use App\Livewire\Dashboard\OpenQuotesCard;
use App\Livewire\Dashboard\PipelineBySellerChart;
use App\Livewire\Dashboard\PipelineCard;
use App\Livewire\Dashboard\RevenueChart;
use App\Livewire\Dashboard\SellerRanking;
use App\Livewire\Dashboard\StaleQuotes;
use App\Models\Companies\Company;
use App\Models\Leads\Lead;
use App\Models\Quotes\Quote;
use App\Models\Quotes\QuoteVersion;
use App\Models\Users\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-11-15 12:00:00');

    $this->seed(RolesAndPermissionsSeeder::class);

    $this->company = Company::factory()->create(['active' => true]);

    $this->admin = User::factory()->create();
    $this->admin->syncRoles(['admin']);
    $this->admin->companies()->attach($this->company->id);

    $this->seller = User::factory()->create();
    $this->seller->syncRoles(['vendedor']);
    $this->seller->companies()->attach($this->company->id);
});

afterEach(function () {
    Carbon::setTestNow();
});

function dashVersion(User $user, Company $company, array $attributes = [], ?QuoteVersion $source = null): QuoteVersion
{
    $quote = $source?->quote ?? Quote::factory()->create([
        'user_id' => $user->id,
        'company_id' => $company->id,
        'lead_id' => Lead::factory()->for($company)->create()->id,
    ]);

    $version = QuoteVersion::create(array_merge([
        'quote_id' => $quote->id,
        'version_letter' => $source ? 'B' : 'A',
        'folio' => 'F-'.str()->random(8),
        'total' => 100,
        'status' => QuoteVersion::STATUS_EN_PROCESO,
        'source_version_id' => $source?->id,
    ], $attributes));

    // Permite fijar created_at / updated_at sin que Eloquent los sobrescriba
    $timestamps = array_intersect_key($attributes, array_flip(['created_at', 'updated_at']));
    if ($timestamps) {
        QuoteVersion::query()->whereKey($version->id)->update($timestamps);
    }

    return $version->fresh();
}

/**
 * Props que Dash pasa a cada widget. userId null = vista general del admin.
 * Periodo por defecto: noviembre de 2026 (hasta el "hoy" congelado, 15 nov).
 */
function dashFilters(Company $company, ?User $user = null, string $from = '2026-11-01', string $to = '2026-11-15'): array
{
    return ['companyId' => $company->id, 'userId' => $user?->id, 'from' => $from, 'to' => $to];
}

// ─── Selector de periodo (Dash) ─────────────────────────────────────────────

test('the dashboard starts on the current month and presets fill the dates', function () {
    $dash = Livewire::actingAs($this->admin)->test(Dash::class)
        ->assertSet('periodPreset', 'this_month')
        ->assertSet('dateFrom', '2026-11-01')
        ->assertSet('dateTo', '2026-11-15');

    $dash->set('periodPreset', 'last_month')
        ->assertSet('dateFrom', '2026-10-01')
        ->assertSet('dateTo', '2026-10-31');

    $dash->set('periodPreset', 'last_30_days')
        ->assertSet('dateFrom', '2026-10-17')
        ->assertSet('dateTo', '2026-11-15');
});

test('editing the dates switches to custom, orders the range and rejects invalid dates', function () {
    $dash = Livewire::actingAs($this->admin)->test(Dash::class);

    $dash->set('dateFrom', '2026-09-30')
        ->assertSet('periodPreset', 'custom')
        ->assertSet('dateFrom', '2026-09-30');

    // Desde posterior a hasta: se intercambian
    $dash->set('dateFrom', '2026-12-20')
        ->assertSet('dateFrom', '2026-11-15')
        ->assertSet('dateTo', '2026-12-20');

    // Fecha imposible: regresa a "Este mes"
    $dash->set('dateTo', '2026-02-31')
        ->assertSet('periodPreset', 'this_month')
        ->assertSet('dateFrom', '2026-11-01')
        ->assertSet('dateTo', '2026-11-15');
});

test('the dashboard renders the period bar and every widget', function () {
    Livewire::actingAs($this->admin)->test(Dash::class)
        ->assertOk()
        ->assertSee('Periodo')
        ->assertSee('Pipeline del periodo')
        ->assertSee('Leads nuevos en el periodo')
        ->assertSee('Tasa de conversión')
        ->assertSee('Cotizaciones abiertas')
        ->assertSee('Leads por etapa')
        ->assertSee('Pipeline por vendedor')
        ->assertSee('Ingresos')
        ->assertSee('Leads por canal')
        ->assertSee('Productos más vendidos')
        ->assertSee('Cotizaciones sin movimiento')
        ->assertSee('Ranking de vendedores');
});

// ─── Filtros de usuario ─────────────────────────────────────────────────────

test('admin view modes resolve the effective user', function () {
    $dash = Livewire::actingAs($this->admin)->test(Dash::class);

    expect($dash->instance()->effectiveUserId)->toBeNull();

    $dash->call('setViewMode', 'mine');
    expect($dash->instance()->effectiveUserId)->toBe($this->admin->id);

    $dash->set('viewAsUserId', $this->seller->id)->assertSet('adminViewMode', 'user');
    expect($dash->instance()->effectiveUserId)->toBe($this->seller->id);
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

test('metrics filtered by user only include that user quotes', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA]);
    dashVersion($this->admin, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO]);

    $stats = Livewire::actingAs($this->seller)
        ->test(ConversionCard::class, dashFilters($this->company, $this->seller))
        ->instance()->stats;

    expect($stats['won'])->toBe(1)
        ->and($stats['lost'])->toBe(0);
});

// ─── Widgets con periodo ────────────────────────────────────────────────────

test('conversion rate only counts quotes closed inside the period and the modal lists the same ones', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 300]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 100]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO, 'updated_at' => '2026-10-20 10:00:00']);

    $component = Livewire::actingAs($this->admin)->test(ConversionCard::class, dashFilters($this->company));

    expect($component->instance()->stats)->toBe(['won' => 2, 'lost' => 1, 'rate' => 66.7]);

    $component->call('openModal', 'all')->assertSet('showModal', true);
    expect($component->instance()->modalList())->toHaveCount(3);

    $component->call('openModal', QuoteVersion::STATUS_SIN_EXITO);
    expect($component->instance()->modalList())->toHaveCount(1);

    $component->call('openModal', 'invalid');
    expect($component->get('modalFilter'))->toBe('all');

    expect(Livewire::actingAs($this->admin)->test(OpenQuotesCard::class, dashFilters($this->company))->instance()->avgWonTicket)
        ->toBe(200.0);

    // El mismo widget con octubre como periodo solo ve la perdida de octubre
    expect(Livewire::actingAs($this->admin)->test(ConversionCard::class, dashFilters($this->company, from: '2026-10-01', to: '2026-10-31'))->instance()->stats)
        ->toBe(['won' => 0, 'lost' => 1, 'rate' => 0.0]);
});

test('open quotes count the current version of each tree created inside the period', function () {
    $root = dashVersion($this->seller, $this->company, ['total' => 500]);
    dashVersion($this->seller, $this->company, ['total' => 400], source: $root);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EN_VALIDACION, 'total' => 50]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_CANCELADA]);
    dashVersion($this->seller, $this->company, ['total' => 999, 'created_at' => '2026-10-05 10:00:00']);

    $component = Livewire::actingAs($this->admin)->test(OpenQuotesCard::class, dashFilters($this->company));

    expect($component->instance()->stats)->toBe(['count' => 2, 'amount' => 450.0])
        ->and($component->instance()->modalList())->toHaveCount(2);
});

test('pipeline card sums won quotes in the period and compares with the previous period of the same length', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 300, 'closed_at' => '2026-11-10']);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 200, 'closed_at' => '2026-11-03']);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 999, 'closed_at' => '2026-10-15']);

    // 8–14 nov contra el periodo anterior de 7 días: 1–7 nov
    $component = Livewire::actingAs($this->admin)
        ->test(PipelineCard::class, dashFilters($this->company, from: '2026-11-08', to: '2026-11-14'));

    expect($component->instance()->total)->toBe(300.0)
        ->and($component->instance()->changeVsPreviousPeriod)->toEqual(50)
        ->and($component->instance()->modalList())->toHaveCount(1);
});

test('new leads count the period and only show the today line when the period includes today', function () {
    $meta = User::factory()->create(['first_name' => 'system_meta']);

    Lead::factory()->for($this->company)->create(['user_id' => $this->seller->id, 'creat_at' => '2026-11-15 09:00:00']);
    Lead::factory()->for($this->company)->create(['user_id' => $this->seller->id, 'creat_at' => '2026-11-03 09:00:00']);
    Lead::factory()->for($this->company)->create(['user_id' => $this->seller->id, 'creat_at' => '2026-10-03 09:00:00']);
    Lead::factory()->for($this->company)->create(['user_id' => $meta->id, 'creat_at' => '2026-11-04 09:00:00']);

    $sellerView = Livewire::actingAs($this->seller)->test(NewLeadsCard::class, dashFilters($this->company, $this->seller));

    expect($sellerView->instance()->countInPeriod)->toBe(2)
        ->and($sellerView->instance()->countToday)->toBe(1);
    $sellerView->assertSee('llegaron hoy');

    // Vista general del admin: solo leads automáticos (system_meta)
    expect(Livewire::actingAs($this->admin)->test(NewLeadsCard::class, dashFilters($this->company))->instance()->countInPeriod)
        ->toBe(1);

    Livewire::actingAs($this->seller)
        ->test(NewLeadsCard::class, dashFilters($this->company, $this->seller, '2026-10-01', '2026-10-31'))
        ->assertDontSee('llegaron hoy');
});

test('revenue groups by month on long periods and fills empty months with zero', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 250, 'closed_at' => '2026-09-10']);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 150, 'closed_at' => '2026-09-20']);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 999, 'closed_at' => '2026-04-01']);

    $chart = Livewire::actingAs($this->admin)
        ->test(RevenueChart::class, dashFilters($this->company, from: '2026-06-01', to: '2026-11-15'))
        ->get('chart');

    expect($chart['data']['labels'])->toBe(['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11'])
        ->and($chart['data']['datasets'][0]['data'])->toBe([0, 0, 0, 400, 0, 0]);
});

test('revenue groups by day on short periods', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 120, 'closed_at' => '2026-11-02 15:00:00']);

    $chart = Livewire::actingAs($this->admin)
        ->test(RevenueChart::class, dashFilters($this->company, from: '2026-11-01', to: '2026-11-04'))
        ->get('chart');

    expect($chart['data']['labels'])->toBe(['01/11', '02/11', '03/11', '04/11'])
        ->and($chart['data']['datasets'][0]['data'])->toBe([0, 120, 0, 0]);
});

test('admin general view shows the seller ranking for the period', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'total' => 1000]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO]);
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO, 'updated_at' => '2026-09-01 10:00:00']);

    Livewire::actingAs($this->admin)->test(Dash::class)
        ->call('setViewMode', 'general')
        ->assertSeeHtml('wire:name="dashboard.seller-ranking"')
        ->call('setViewMode', 'mine')
        ->assertDontSeeHtml('wire:name="dashboard.seller-ranking"');

    $ranking = Livewire::actingAs($this->admin)->test(SellerRanking::class, dashFilters($this->company))->instance()->sellers;

    expect($ranking)->toHaveCount(1)
        ->and($ranking->first()['user']->id)->toBe($this->seller->id)
        ->and($ranking->first()['won'])->toBe(1)
        ->and($ranking->first()['lost'])->toBe(1)
        ->and($ranking->first()['rate'])->toEqual(50);
});

test('stale quotes only list open quotes created in the period and idle for more than the threshold', function () {
    dashVersion($this->seller, $this->company, ['created_at' => '2026-10-20 08:00:00', 'updated_at' => '2026-10-20 08:00:00']);
    dashVersion($this->seller, $this->company, ['created_at' => '2026-09-01 08:00:00', 'updated_at' => '2026-09-01 08:00:00']);
    dashVersion($this->seller, $this->company, ['created_at' => '2026-11-10 08:00:00', 'updated_at' => '2026-11-10 08:00:00']);

    // Noviembre: la única creada este mes lleva 5 días sin cambios, no cuenta como estancada
    expect(Livewire::actingAs($this->admin)->test(StaleQuotes::class, dashFilters($this->company))->instance()->versions)
        ->toBeEmpty();

    // Septiembre a hoy: las dos con más de 14 días sin cambios
    expect(Livewire::actingAs($this->admin)->test(StaleQuotes::class, dashFilters($this->company, from: '2026-09-01'))->instance()->versions)
        ->toHaveCount(2);
});

test('pipeline by seller uses its own selector only in the general view', function () {
    dashVersion($this->seller, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA]);
    dashVersion($this->admin, $this->company, ['status' => QuoteVersion::STATUS_SIN_EXITO]);
    dashVersion($this->admin, $this->company, ['status' => QuoteVersion::STATUS_EXITOSA, 'created_at' => '2026-08-01 10:00:00']);

    $general = Livewire::actingAs($this->admin)->test(PipelineBySellerChart::class, dashFilters($this->company))
        ->set('sellerId', $this->seller->id);

    expect($general->get('chart')['data']['labels'])->toBe([QuoteVersion::STATUS_EXITOSA]);

    $filtered = Livewire::actingAs($this->admin)->test(PipelineBySellerChart::class, dashFilters($this->company, $this->admin));

    expect($filtered->get('chart')['data']['labels'])->toBe([QuoteVersion::STATUS_SIN_EXITO]);
});
