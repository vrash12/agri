<?php

namespace Tests\Feature;

use App\Models\Municipality;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PresentationProvinceSchema;
use Tests\TestCase;

class DashboardPresentationTest extends TestCase
{
    use PresentationProvinceSchema;

    protected function setUp(): void
    {
        parent::setUp();

        // Presentation checks use unsaved models and cannot touch operational data.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createPresentationScope();
    }

    #[DataProvider('dashboardRoles')]
    public function test_dashboard_preserves_role_specific_actions(string $role, bool $canWrite, bool $canManageStaff): void
    {
        $this->signInForView($role);

        $view = $this->view('dashboard');
        $view->assertSee('Operations dashboard');

        if ($canWrite) {
            $view->assertSee('Add farmer')->assertSee('Record assistance')->assertSee('Manage backups');
        } else {
            $view->assertDontSee('Add farmer')->assertDontSee('Record assistance')->assertDontSee('Manage backups');
        }

        if ($canManageStaff) {
            $view->assertSee('Manage staff');
        } else {
            $view->assertDontSee('Manage staff');
        }

        if ($role === User::ROLE_SUPER_ADMIN) {
            $view->assertSee('Municipality performance')->assertSee('Review audit trail');
        } else {
            $view->assertDontSee('Municipality performance')->assertDontSee('Review audit trail');
        }
    }

    public static function dashboardRoles(): array
    {
        return [
            'municipal staff' => [User::ROLE_MUNICIPAL_STAFF, true, false],
            'municipal head' => [User::ROLE_MUNICIPAL_HEAD, true, true],
            'provincial staff' => [User::ROLE_PROVINCIAL_STAFF, true, false],
            'super admin' => [User::ROLE_SUPER_ADMIN, false, true],
        ];
    }

    public function test_attention_links_and_monthly_figures_are_available_without_a_chart(): void
    {
        $this->signInForView(User::ROLE_MUNICIPAL_STAFF);

        $view = $this->view('dashboard', [
            'stats' => ['unmapped_farmers' => 4, 'farmers_missing_ffrs' => 2],
            'charts' => ['months' => ['Jan', 'Feb'], 'rice_monthly' => [125.5, 0]],
        ]);

        $view->assertSee('2 areas')->assertSee('Monthly figures')->assertSee('125.50 kg');
        foreach (['mapping=unmapped', 'quality=missing_ffrs', 'quality=missing_location', 'maintenance=attention'] as $filter) {
            $view->assertSee($filter, false);
        }
        $view->assertSee('aria-label="Farmers with mapped parcels"', false);
        $view->assertDontSee('No outstanding items in these four checks.');
    }

    public function test_empty_dashboard_and_all_time_office_totals_are_labeled_separately(): void
    {
        $this->signInForView(User::ROLE_MUNICIPAL_STAFF);

        $html = (string) $this->view('dashboard', [
            'stats' => ['total_cooperatives' => 12, 'total_backup_files' => 37],
        ]);

        $this->assertStringContainsString('No outstanding items in these four checks.', $html);
        $this->assertStringContainsString('No distribution activity', $html);
        $this->assertStringContainsString('Registered cooperatives', $html);
        $this->assertStringContainsString('Stored backup files', $html);
        preg_match('/<section class="ops-month-strip".*?<\/section>/s', $html, $monthlySection);
        $this->assertArrayHasKey(0, $monthlySection);
        $this->assertStringNotContainsString('cooperatives', $monthlySection[0]);
        $this->assertStringNotContainsString('backup', $monthlySection[0]);
    }

    public function test_zero_key_figures_explain_themselves_and_offer_actions_only_to_writers(): void
    {
        $this->signInForView(User::ROLE_MUNICIPAL_STAFF);
        $html = (string) $this->view('dashboard', ['stats' => ['total_farmers' => 0, 'monthly_distribution_records' => 0, 'total_machineries' => 0, 'available_machineries' => 0]]);
        $this->assertStringContainsString('No farmers are registered in this area yet.', $html);
        $this->assertStringContainsString('Add the first farmer', $html);
        $this->assertStringContainsString('No releases are recorded for', $html);
        $this->assertStringContainsString('Record a release', $html);
        $this->assertStringContainsString('No machinery is registered yet.', $html);
        $this->assertStringContainsString(route('machinery-inventory.create'), $html);

        // Assets exist but none is available; farmers exist but none is mapped.
        $html = (string) $this->view('dashboard', ['stats' => ['total_farmers' => 12, 'mapped_farmers' => 0, 'monthly_distribution_records' => 3, 'total_machineries' => 4, 'available_machineries' => 0]]);
        $this->assertStringContainsString('None of the 4 registered assets is marked available right now.', $html);
        $this->assertStringContainsString('No parcels are mapped yet.', $html);
        $this->assertStringNotContainsString('No releases are recorded for', $html);
        $this->assertStringNotContainsString('No farmers are registered', $html);

        // Read-only oversight sees the explanation but no write shortcut.
        $this->signInForView(User::ROLE_SUPER_ADMIN);
        $html = (string) $this->view('dashboard', ['stats' => ['total_farmers' => 0, 'monthly_distribution_records' => 0, 'total_machineries' => 0]]);
        $this->assertStringContainsString('No machinery is registered yet.', $html);
        $this->assertStringNotContainsString('Add the first farmer', $html);
        $this->assertStringNotContainsString('Record a release', $html);
        $this->assertStringNotContainsString(route('machinery-inventory.create'), $html);
    }

    public function test_default_dashboard_has_four_metrics_and_three_actions_with_reports_closed(): void
    {
        $this->signInForView(User::ROLE_MUNICIPAL_STAFF);
        $html = (string) $this->view('dashboard');
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);

        $this->assertSame(4, $xpath->query('//section[contains(@class,"ops-kpi-grid")]/article')->length);
        $this->assertSame(3, $xpath->query('//div[contains(@class,"ops-actions")]/a')->length);
        $this->assertSame(1, $xpath->query('//details[@id="dashboardReports" and not(@open)]')->length);
        $this->assertSame(0, $xpath->query('//script[contains(@src,"chart.js")]')->length);
        $this->assertSame(1, $xpath->query('//details[@id="dashboardReports"]//canvas')->length);
        $this->assertStringContainsString('availability_status=available', $html);
    }

    public function test_new_graphs_keep_real_zeros_null_gaps_and_units_visible_in_figures(): void
    {
        $this->signInForView(User::ROLE_SUPER_ADMIN);
        $metric = ['title' => 'Test production', 'labels' => ['Recorded zero', 'Missing harvest'],
            'series' => [['name' => 'Rice', 'unit' => 'kg', 'decimals' => 3, 'values' => [0, null]]],
            'not_recorded' => null, 'has_data' => true];
        $html = (string) $this->view('dashboard', ['reportYear' => 2024, 'reportYears' => [2026, 2024],
            'dashboardMetrics' => [
                'production_by_commodity' => $metric, 'municipality_comparison' => $metric,
                'machinery_condition_by_type' => $metric, 'machinery_availability_by_type' => $metric,
                'animal_health_by_month' => $metric, 'fingerlings_by_municipality' => $metric,
            ]]);
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        foreach (['chartMachineryCondition', 'chartMachineryAvailability', 'chartAnimalHealthMonthly', 'chartFingerlingsByMunicipality', 'chartProductionByCommodity'] as $id) {
            $this->assertSame(1, $xpath->query('//canvas[@id="'.$id.'"]')->length);
        }
        $this->assertSame(1, $xpath->query('//select[@id="productionIndicatorPicker"]')->length);
        $this->assertSame('2024', $xpath->query('//select[@name="report_year"]/option[@selected]')->item(0)->textContent);
        $this->assertGreaterThan(0, $xpath->query('//td[text()="0.000"]')->length);
        $this->assertGreaterThan(0, $xpath->query('//td[text()="Not recorded"]')->length);
        $this->assertStringContainsString('Rice (kg)', $html);
        $this->assertStringContainsString('Apply year', $html);
    }

    public function test_large_municipality_reports_keep_all_figures_inside_closed_accessible_disclosures(): void
    {
        $this->signInForView(User::ROLE_SUPER_ADMIN);
        $metric = ['title' => 'Municipality comparison',
            'labels' => array_map(fn ($index) => sprintf('Municipality %03d', $index), range(1, 305)),
            'series' => [['name' => 'Farmers', 'unit' => 'farmers', 'values' => array_fill(0, 305, 1)]],
            'has_data' => true];
        $html = (string) $this->view('dashboard', ['dashboardMetrics' => [
            'municipality_comparison' => $metric, 'farmers_by_municipality' => $metric,
            'assistance_by_municipality' => $metric, 'fingerlings_by_municipality' => $metric,
        ]]);
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);

        $this->assertSame(4, $xpath->query('//div[@data-chart-pages and @hidden]')->length);
        $this->assertSame(4, $xpath->query('//input[@data-chart-search and @type="search" and @aria-controls]')->length);
        $this->assertSame(4, $xpath->query('//p[@data-chart-range and @role="status"]')->length);
        $this->assertSame(0, $xpath->query('//details[@class="ops-metric-figures" and @open]')->length);
        $this->assertSame(4, $xpath->query('//details[@class="ops-metric-figures" and not(@open)]//div[@class="ops-figure-scroll" and @tabindex="0" and @role="region" and @aria-label]//th[text()="Municipality 305"]')->length);
        $this->assertSame(1, $xpath->query('//script[contains(@src,"dashboard-chart-pages.js")]')->length);
    }

    public function test_reporting_year_submission_leaves_reports_open_without_javascript(): void
    {
        $this->signInForView(User::ROLE_MUNICIPAL_STAFF);
        request()->query->set('report_year', '2024');
        $html = (string) $this->view('dashboard', ['reportYear' => 2024]);
        $this->assertMatchesRegularExpression('/<details[^>]+id="dashboardReports"[^>]+open/', $html);
        $this->assertStringContainsString('method="GET"', $html);
    }

    public function test_lgu_insights_are_visible_without_scripts_and_keep_periods_units_and_figures_distinct(): void
    {
        $this->signInForView(User::ROLE_MUNICIPAL_STAFF);
        $html = (string) $this->view('dashboard', [
            'currentYear' => 2026, 'reportYear' => 2025,
            'stats' => ['total_farmers' => 10, 'mapped_farmers' => 4],
            'coverageStats' => ['assistance' => [
                'registered' => 10, 'beneficiaries' => 3, 'without_release' => 7,
                'reach_percent' => 30, 'releases' => 5, 'unlinked_releases' => 2, 'undated_releases' => 1,
            ]],
            'charts' => [
                'months' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                'rice_monthly' => [125.5, 0, 25, 0, 0, 0, 0, 0, 0, 0, 0, 0],
            ],
        ]);
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $insights = $xpath->query('//section[@id="lguInsights"]')->item(0);

        $this->assertNotNull($insights);
        $this->assertSame(0, $xpath->query('ancestor::details', $insights)->length);
        $this->assertSame(0, $xpath->query('.//canvas', $insights)->length);
        $this->assertSame(12, $xpath->query('.//table/tbody/tr', $insights)->length);
        foreach (['40.0%', '30.0%', 'Assistance · 2025', 'Monthly input weight · 2026', '150.50', '125.50', '0.00', 'kg', 'not harvest or yield', 'farmer link in 2025: 2', 'excluded from annual totals: 1'] as $text) {
            $this->assertStringContainsString($text, $insights->textContent);
        }
        $this->assertStringContainsString('received_from=2025-01-01', $document->saveHTML($insights));
        $this->assertStringContainsString('received_from=2026-01-01', $document->saveHTML($insights));
    }

    public function test_lgu_insights_do_not_turn_missing_aggregates_or_empty_denominators_into_zero_percent(): void
    {
        $this->signInForView(User::ROLE_MUNICIPAL_STAFF);
        foreach ([[], ['total_farmers' => 0, 'mapped_farmers' => 0]] as $stats) {
            $html = (string) $this->view('dashboard', ['stats' => $stats]);
            $document = new \DOMDocument;
            @$document->loadHTML($html);
            $xpath = new \DOMXPath($document);
            $insights = $xpath->query('//section[@id="lguInsights"]')->item(0);
            $this->assertSame(3, substr_count($insights->textContent, 'Not available'));
            $this->assertStringNotContainsString('0.0%', $insights->textContent);
            $this->assertSame(0, $xpath->query('.//div[contains(@class,"ops-insight-bar")]', $insights)->length);
        }
    }

    private function signInForView(string $role): void
    {
        $user = new User([
            'name' => 'Preview Staff', 'role' => $role, 'municipality_id' => 1,
            // Oversight roles resolve their scope through the province.
            'province_id' => $this->presentationProvinceId, 'is_active' => true,
        ]);
        $user->id = 1;
        $user->setRelation('municipality', new Municipality(['name' => 'Sample Municipality']));
        $this->actingAs($user);
    }
}
