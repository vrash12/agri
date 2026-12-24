<?php

namespace Tests\Feature;

use App\Models\FarmPlot;
use App\Models\ParcelFieldAssessment;
use App\Models\SoilReferenceFeature;
use App\Models\SoilReferenceLayer;
use App\Models\User;
use App\Modules\Climate\Application\ClimateEvidenceContext;
use App\Modules\Land\Application\SoilReferenceLayers;
use App\Modules\Land\Application\SoilReferenceLookup;
use App\Support\ConcurrentWrite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Once;
use Tests\TestCase;
use ZipArchive;

class SoilReferenceLayersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array',
            'session.driver' => 'array', 'session.idle_timeout' => 120, 'auth.defaults.guard' => 'web',
            'app.url' => 'http://localhost', 'lgu_websites.domain' => null, 'services.google_maps.key' => '']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        Http::fake();
        Http::preventStrayRequests();
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 0));
        $this->fixtures();
    }

    public function test_geojson_upload_imports_polygons_detects_mapping_and_audits_metadata_only(): void
    {
        $response = $this->actingAs(User::findOrFail(1))->post(route('soil-reference-layers.store'),
            $this->form($this->geojson(withJunk: true), 'secret-bswm-tarlac.geojson'));
        $layer = SoilReferenceLayer::sole();
        $response->assertRedirect(route('soil-reference-layers.show', $layer->id))
            ->assertSessionHas('success', fn (string $message) => str_contains($message, '2 map areas')
                && str_contains($message, '1 not polygons') && str_contains($message, '1 outside the Philippines'));

        $this->assertSame([1, 2, 2, true, 1], [$layer->province_id, $layer->feature_count, $layer->skipped_count, $layer->is_active, $layer->uploaded_by]);
        $this->assertSame(['soil_series' => 'SOIL_SERIES', 'soil_texture' => 'Texture', 'soil_ph' => 'pH', 'drainage' => 'DRAINAGE',
            'suitability_rice' => 'SUIT_RICE', 'suitability_corn' => 'SUIT_CORN', 'suitability_mungbean' => 'Mungbean', 'suitability' => null], $layer->mapping);
        $this->assertSame(['key' => 'SOIL_SERIES', 'samples' => ['Bantog clay', 'San Manuel loam']], $layer->detected_properties[0]);
        $this->assertSame(64, strlen($layer->checksum));
        $feature = SoilReferenceFeature::query()->orderBy('id')->firstOrFail();
        $this->assertEqualsWithDelta(15.60, $feature->min_lat, 0.0000001);
        $this->assertEqualsWithDelta(120.70, $feature->max_lng, 0.0000001);
        $this->assertSame('5.8', $feature->properties['pH']);

        $this->get(route('soil-reference-layers.show', $layer->id))->assertOk()->assertSee('Bantog clay')->assertSee('SUIT_RICE');
        $this->get(route('soil-reference-layers.index'))->assertOk()->assertSee('Synthetic soil map')->assertSee('Active');

        $audit = DB::table('audit_logs')->where('event', 'soil_layer_uploaded')->sole();
        $this->assertSame(1, (int) $audit->province_id);
        $this->assertSame(2, json_decode($audit->metadata, true)['feature_count']);
        $this->assertStringNotContainsString('secret-bswm-tarlac', DB::table('audit_logs')->get()->toJson());
        $this->assertStringNotContainsString('Bantog', DB::table('audit_logs')->get()->toJson());
    }

    public function test_kml_and_kmz_read_extended_and_schema_data_and_duplicates_are_refused_per_province(): void
    {
        $owner = User::findOrFail(1);
        $this->actingAs($owner)->post(route('soil-reference-layers.store'), $this->form($this->kml(), 'map.kml'))->assertRedirect();
        $layer = SoilReferenceLayer::sole();
        $this->assertSame([1, 1], [$layer->feature_count, $layer->skipped_count]);
        $this->assertSame('Maligaya silty clay', $layer->mapping['soil_series'] ? SoilReferenceFeature::sole()->properties[$layer->mapping['soil_series']] : null);
        $properties = SoilReferenceFeature::sole()->properties;
        $this->assertSame(['SERIES' => 'Maligaya silty clay', 'SUIT_RICE' => 'S1', 'ph' => '6.1', 'name' => 'Unit 7'], $properties);
        $this->assertSame('MultiPolygon', SoilReferenceFeature::sole()->geometry['type']);

        // The same map as KMZ normalizes to the same checksum: refused while active in that province.
        $kmz = $this->kmz($this->kml());
        $this->post(route('soil-reference-layers.store'), $this->form($kmz, 'map.kmz'))->assertSessionHasErrors('file');
        $this->assertSame(1, SoilReferenceLayer::count());
        $this->post(route('soil-reference-layers.store'), ['province_id' => 2] + $this->form($kmz, 'map.kmz'))->assertRedirect();
        $this->assertSame(2, SoilReferenceLayer::count());
        $this->assertSame($layer->checksum, SoilReferenceLayer::query()->where('province_id', 2)->sole()->checksum);

        // After deactivation the same file may be uploaded again; reactivating the old copy is then refused.
        $this->post(route('soil-reference-layers.deactivate', $layer->id))->assertRedirect();
        $this->post(route('soil-reference-layers.store'), $this->form($kmz, 'map.kmz'))->assertRedirect();
        $this->post(route('soil-reference-layers.activate', $layer->id))->assertSessionHasErrors('layer');
        $this->assertFalse($layer->fresh()->is_active);
    }

    public function test_invalid_files_are_rejected_without_creating_layers(): void
    {
        $owner = User::findOrFail(1);
        $point = fn (float $lng, float $lat) => ['type' => 'Feature', 'properties' => [], 'geometry' => ['type' => 'Point', 'coordinates' => [$lng, $lat]]];
        $cases = [
            'invalid json' => ['{"type":', 'bad.geojson'],
            'only points' => [json_encode(['type' => 'FeatureCollection', 'features' => [$point(120.6, 15.6)]]), 'p.geojson'],
            'outside the Philippines' => [json_encode(['type' => 'FeatureCollection', 'features' => [$this->feature([], $this->square(140.0, 35.0))]]), 'o.geojson'],
            'non-numeric coordinates' => [json_encode(['type' => 'FeatureCollection', 'features' => [$this->feature([], [[['x', 15.6], [120.7, 15.6], [120.7, 15.7], ['x', 15.6]]])]]), 'n.geojson'],
            'projected crs' => [json_encode(['type' => 'FeatureCollection', 'crs' => ['type' => 'name', 'properties' => ['name' => 'urn:ogc:def:crs:EPSG::32651']], 'features' => [$this->feature([], $this->square(120.6, 15.6))]]), 'c.geojson'],
            'too many features' => [json_encode(['type' => 'FeatureCollection', 'features' => array_fill(0, 5001, $point(120.6, 15.6))]), 'm.geojson'],
            'entity declaration' => ['<?xml version="1.0"?><!DOCTYPE kml [<!ENTITY x SYSTEM "file:///etc/hosts">]><kml><Placemark><name>&x;</name></Placemark></kml>', 'x.kml'],
            'entity hidden in UTF-16' => [mb_convert_encoding('<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE kml [<!ENTITY x "y">]><kml><Placemark><name>&x;</name></Placemark></kml>', 'UTF-16'), 'u.kml'],
            'undeclared unusual encoding' => ['<?xml version="1.0" encoding="UTF-7"?><kml><Placemark/></kml>', 'v.kml'],
            'wrong extension' => [$this->geojson(), 'map.txt'],
        ];
        foreach ($cases as $label => [$contents, $name]) {
            Cache::flush(); // stay under the upload throttle (6 per minute)
            $this->actingAs($owner)->post(route('soil-reference-layers.store'), $this->form($contents, $name))->assertSessionHasErrors('file');
            $this->assertSame(0, SoilReferenceLayer::count(), $label);
        }
        Cache::flush();
        $this->post(route('soil-reference-layers.store'), ['file' => UploadedFile::fake()->create('big.geojson', 20481)] + $this->form($this->geojson()))->assertSessionHasErrors('file');
        $this->assertSame(0, SoilReferenceFeature::count());
    }

    public function test_only_the_system_owner_and_a_province_super_admin_manage_maps(): void
    {
        // Super Administrator: own province only; another province is refused.
        $this->actingAs(User::findOrFail(2))->post(route('soil-reference-layers.store'), ['province_id' => 2] + $this->form($this->geojson()))->assertSessionHasErrors('province_id');
        $this->assertSame(0, SoilReferenceLayer::count());
        $form = $this->form($this->geojson());
        unset($form['province_id']);
        $this->post(route('soil-reference-layers.store'), $form)->assertRedirect();
        $own = SoilReferenceLayer::sole();
        $this->assertSame(1, $own->province_id);
        $this->actingAs(User::findOrFail(1))->post(route('soil-reference-layers.store'), ['province_id' => 2] + $this->form($this->geojson(seriesSuffix: ' B')))->assertRedirect();
        $foreign = SoilReferenceLayer::query()->where('province_id', 2)->sole();
        $this->actingAs(User::findOrFail(2))->get(route('soil-reference-layers.show', $foreign->id))->assertForbidden();
        $this->post(route('soil-reference-layers.deactivate', $foreign->id))->assertForbidden();
        $this->delete(route('soil-reference-layers.destroy', $foreign->id))->assertForbidden();
        $this->get(route('soil-reference-layers.index'))->assertOk()->assertSee($own->name)->assertDontSee('Foreign soil map');

        // Everyone else is denied, including the restricted visitor and an inactive Super Administrator.
        foreach ([4, 5, 6, 7, 8, 9, 10] as $id) {
            $user = User::findOrFail($id);
            $this->actingAs($user);
            $this->assertContains($this->get(route('soil-reference-layers.index'))->getStatusCode(), [302, 403], 'index for '.$id);
            $this->post(route('soil-reference-layers.store'), $this->form($this->geojson(seriesSuffix: ' X'.$id)));
            $this->assertContains($this->get(route('soil-reference-layers.show', $own->id))->getStatusCode(), [302, 403], 'show for '.$id);
            $this->delete(route('soil-reference-layers.destroy', $own->id));
        }
        $this->assertSame(2, SoilReferenceLayer::count());
        $this->assertTrue($own->fresh()->is_active);
    }

    public function test_lookup_uses_the_parcel_provinces_active_layers_and_compares_clear_values(): void
    {
        $owner = User::findOrFail(1);
        $this->actingAs($owner)->post(route('soil-reference-layers.store'), $this->form($this->geojson()))->assertRedirect();
        $layer = SoilReferenceLayer::sole();
        $lookup = app(SoilReferenceLookup::class);
        $staff = User::findOrFail(4);

        $field = ['context_current' => true, 'soil_ph' => 6.0, 'soil_texture' => 'loamy', 'drainage' => 'poor', 'soil_observed_on' => '2026-12-01'];
        $inside = $lookup->forPlot($staff, FarmPlot::findOrFail(1), $field);
        $this->assertSame('matched', $inside['status']);
        $values = collect($inside['matches'][0]['soil'])->keyBy('key');
        $this->assertSame('Bantog clay', $values['soil_series']['value']);
        $this->assertSame('matches', $values['soil_ph']['comparison']['status']);
        $this->assertSame('differs', $values['soil_texture']['comparison']['status']);
        $this->assertSame('matches', $values['drainage']['comparison']['status']);
        $this->assertSame('S1', collect($inside['matches'][0]['suitability'])->firstWhere('key', 'suitability_rice')['value']);
        // A stale-context field reading is never compared.
        $this->assertNull(collect($lookup->forPlot($staff, FarmPlot::findOrFail(1), ['context_current' => false] + $field)['matches'][0]['soil'])->keyBy('key')['soil_ph']['comparison']);

        $this->assertSame('no_match', $lookup->forPlot($staff, FarmPlot::findOrFail(2))['status']);
        // Plot 3 lies inside the same shape but in province 2, which has no layer.
        $this->assertNull($lookup->forPlot($owner, FarmPlot::findOrFail(3)));
        // Another province's layer never answers for this parcel.
        $this->actingAs($owner)->post(route('soil-reference-layers.store'), ['province_id' => 2] + $this->form($this->geojson(seriesSuffix: ' P2')))->assertRedirect();
        $this->assertSame('Bantog clay', collect($lookup->forPlot($staff, FarmPlot::findOrFail(1))['matches'][0]['soil'])->firstWhere('key', 'soil_series')['value']);
        $this->assertCount(1, $lookup->forPlot($staff, FarmPlot::findOrFail(1))['matches']);
        $this->assertSame('Bantog clay P2', collect($lookup->forPlot($owner, FarmPlot::findOrFail(3))['matches'][0]['soil'])->firstWhere('key', 'soil_series')['value']);

        // Inactive layers are ignored; a user who cannot view the parcel gets nothing.
        $this->post(route('soil-reference-layers.deactivate', $layer->id))->assertRedirect();
        $this->assertNull($lookup->forPlot($staff, FarmPlot::findOrFail(1)));
        $this->assertNull($lookup->forPlot(User::findOrFail(11), FarmPlot::findOrFail(3)));

        $this->assertSame('clayey', SoilReferenceLookup::normalizeTexture('Maligaya silty clay'));
        $this->assertNull(SoilReferenceLookup::normalizeTexture('Clay loam'));
        $this->assertNull(SoilReferenceLookup::normalizePh('5.5-6.0'));
        $this->assertNull(SoilReferenceLookup::normalizeDrainage('Somewhat poorly drained'));
    }

    public function test_mapping_update_uses_the_version_token_and_detected_properties(): void
    {
        $this->actingAs(User::findOrFail(1))->post(route('soil-reference-layers.store'), $this->form($this->geojson()))->assertRedirect();
        $layer = SoilReferenceLayer::sole();
        $version = ConcurrentWrite::version($layer);
        $mapping = ['soil_series' => 'SOIL_SERIES', 'suitability' => 'SUIT_RICE'];

        $this->put(route('soil-reference-layers.mapping', $layer->id), ['_record_version' => $version, 'mapping' => ['soil_series' => 'NOT_THERE']])
            ->assertSessionHasErrors('mapping.soil_series');
        $this->put(route('soil-reference-layers.mapping', $layer->id), ['_record_version' => $version, 'mapping' => $mapping])->assertRedirect();
        $this->assertSame(['soil_series' => 'SOIL_SERIES', 'suitability' => 'SUIT_RICE'], array_filter($layer->fresh()->mapping));
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'soil_layer_mapping_updated')->count());

        // The old version is now stale.
        $this->put(route('soil-reference-layers.mapping', $layer->id), ['_record_version' => $version, 'mapping' => ['soil_ph' => 'pH']])
            ->assertSessionHasErrors('_record_version');
        $this->assertNull($layer->fresh()->mapping['soil_ph']);
    }

    public function test_agronomy_page_shows_the_escaped_panel_and_lifecycle_is_audited(): void
    {
        $this->actingAs(User::findOrFail(1))->post(route('soil-reference-layers.store'),
            $this->form($this->geojson(seriesSuffix: '<script>alert(1)</script>')))->assertRedirect();
        $layer = SoilReferenceLayer::sole();
        $plot = FarmPlot::with('farmer')->findOrFail(1);
        DB::table('parcel_field_assessments')->insert(['farm_plot_id' => 1, 'farmer_id' => 1, 'municipality_id' => 1, 'crop_year' => 2026,
            'season' => 'dry', 'crop' => 'rice', 'observed_on' => '2026-12-05', 'context_fingerprint' => ClimateEvidenceContext::plot($plot),
            'evidence' => json_encode(array_replace(array_fill_keys(ParcelFieldAssessment::EVIDENCE_FIELDS, null), ['soil_ph' => 7.4, 'soil_source' => 'Kit', 'soil_observed_on' => '2026-12-05'])), 'created_at' => now(), 'updated_at' => now()]);

        $page = $this->actingAs(User::findOrFail(4))->get(route('farm-plots.agronomy.show', ['plot' => 1, 'year' => 2026, 'season' => 'dry']))->assertOk();
        $page->assertSee('Mapped soil reference — not a field measurement')->assertSee('Synthetic soil map')
            ->assertSee('Differs from field reading — verify in the field')->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('farm-plots.agronomy.show', 2))->assertOk()->assertSee('No soil map covers this parcel yet');

        $this->actingAs(User::findOrFail(1));
        $this->post(route('soil-reference-layers.deactivate', $layer->id))->assertRedirect();
        $this->post(route('soil-reference-layers.activate', $layer->id))->assertRedirect();
        $this->delete(route('soil-reference-layers.destroy', $layer->id))->assertRedirect(route('soil-reference-layers.index'));
        $this->assertSame([0, 0], [SoilReferenceLayer::count(), SoilReferenceFeature::count()]);
        $this->actingAs(User::findOrFail(4))->get(route('farm-plots.agronomy.show', 1))->assertOk()->assertDontSee('Mapped soil reference');
        $events = DB::table('audit_logs')->where('module', SoilReferenceLayers::AUDIT_MODULE)->orderBy('id')->pluck('event')->all();
        $this->assertSame(['soil_layer_uploaded', 'soil_layer_deactivated', 'soil_layer_activated', 'soil_layer_deleted'], $events);
        $this->assertStringNotContainsString('soil.geojson', DB::table('audit_logs')->get()->toJson());
    }

    public function test_the_feature_stays_hidden_until_its_migration_is_applied(): void
    {
        $this->actingAs(User::findOrFail(1))->get(route('soil-reference-layers.index'))->assertOk()->assertSee('Soil &amp; suitability maps', false);
        Schema::drop('soil_reference_features');
        Schema::drop('soil_reference_layers');
        Once::flush();
        $this->assertFalse(SoilReferenceLayers::installed());

        $this->get(route('soil-reference-layers.index'))->assertNotFound();
        $this->get(route('soil-reference-layers.show', 1))->assertNotFound();
        $this->get(route('farm-plots.agronomy.show', 1))->assertOk()->assertDontSee('Mapped soil reference')->assertDontSee('Soil &amp; suitability maps', false);
    }

    private function form(string $contents, string $name = 'soil.geojson'): array
    {
        return ['file' => UploadedFile::fake()->createWithContent($name, $contents), 'province_id' => 1, 'name' => 'Synthetic soil map',
            'kind' => 'soil_map', 'source_agency' => 'BSWM', 'source_title' => 'Synthetic soil survey', 'source_date' => '2025-06-30',
            'license_note' => 'Test data only'];
    }

    private function geojson(bool $withJunk = false, string $seriesSuffix = ''): string
    {
        $features = [
            $this->feature(['SOIL_SERIES' => 'Bantog clay'.$seriesSuffix, 'Texture' => 'Clay', 'pH' => 5.8, 'DRAINAGE' => 'Poorly drained',
                'SUIT_RICE' => 'S1', 'SUIT_CORN' => 'S3', 'Mungbean' => 'N', 'NOTES' => ['nested' => 'dropped']], $this->square(120.6, 15.6)),
            $this->feature(['SOIL_SERIES' => 'San Manuel loam', 'Texture' => 'Loam', 'pH' => '6.5'], $this->square(120.8, 15.6)),
        ];
        if ($withJunk) {
            $features[] = ['type' => 'Feature', 'properties' => [], 'geometry' => ['type' => 'LineString', 'coordinates' => [[120.6, 15.6], [120.7, 15.7]]]];
            $features[] = $this->feature([], $this->square(140.0, 35.0));
        }

        return json_encode(['type' => 'FeatureCollection', 'features' => $features]);
    }

    private function feature(array $properties, array $coordinates): array
    {
        return ['type' => 'Feature', 'properties' => $properties, 'geometry' => ['type' => 'Polygon', 'coordinates' => $coordinates]];
    }

    private function square(float $lng, float $lat): array
    {
        return [[[$lng, $lat], [$lng + 0.1, $lat], [$lng + 0.1, $lat + 0.1], [$lng, $lat + 0.1], [$lng, $lat]]];
    }

    private function kml(): string
    {
        $ring = fn (float $lng, float $lat) => implode(' ', array_map(fn ($p) => $p[0].','.$p[1].',0', $this->square($lng, $lat)[0]));

        return '<?xml version="1.0" encoding="UTF-8"?><kml xmlns="http://www.opengis.net/kml/2.2"><Document>'
            .'<Placemark><name>Unit 7</name><ExtendedData><Data name="SERIES"><value>Maligaya silty clay</value></Data>'
            .'<SchemaData schemaUrl="#s"><SimpleData name="SUIT_RICE">S1</SimpleData><SimpleData name="ph">6.1</SimpleData></SchemaData></ExtendedData>'
            .'<MultiGeometry><Polygon><outerBoundaryIs><LinearRing><coordinates>'.$ring(120.6, 15.6).'</coordinates></LinearRing></outerBoundaryIs></Polygon>'
            .'<Polygon><outerBoundaryIs><LinearRing><coordinates>'.$ring(121.0, 15.6).'</coordinates></LinearRing></outerBoundaryIs></Polygon></MultiGeometry></Placemark>'
            .'<Placemark><name>Well</name><Point><coordinates>120.6,15.6,0</coordinates></Point></Placemark>'
            .'</Document></kml>';
    }

    private function kmz(string $kml): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kmz');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('doc.kml', $kml);
        $zip->close();
        $contents = (string) file_get_contents($path);
        @unlink($path);

        return $contents;
    }

    private function fixtures(): void
    {
        DB::table('provinces')->insert([['id' => 1, 'name' => 'Synthetic province', 'is_active' => true], ['id' => 2, 'name' => 'Foreign province', 'is_active' => true]]);
        DB::table('municipalities')->insert([['id' => 1, 'name' => 'Town A', 'province_id' => 1, 'is_active' => true], ['id' => 2, 'name' => 'Town B', 'province_id' => 2, 'is_active' => true]]);
        DB::table('farmers')->insert([['id' => 1, 'municipality_id' => 1, 'first_name' => 'Synthetic', 'last_name' => 'Farmer'],
            ['id' => 2, 'municipality_id' => 2, 'first_name' => 'Foreign', 'last_name' => 'Farmer']]);
        $ring = fn (float $lat, float $lng) => [['lat' => $lat, 'lng' => $lng], ['lat' => $lat, 'lng' => $lng + 0.01], ['lat' => $lat + 0.01, 'lng' => $lng + 0.01], ['lat' => $lat + 0.01, 'lng' => $lng]];
        FarmPlot::create(['farmer_id' => 1, 'name' => 'Inside parcel', 'color' => '#123456', 'area_ha' => 1, 'polygon_json' => $ring(15.64, 120.64)]);
        FarmPlot::create(['farmer_id' => 1, 'name' => 'Outside parcel', 'color' => '#123456', 'area_ha' => 1, 'polygon_json' => $ring(16.5, 121.5)]);
        FarmPlot::create(['farmer_id' => 2, 'name' => 'Other province parcel', 'color' => '#123456', 'area_ha' => 1, 'polygon_json' => $ring(15.64, 120.64)]);
        $users = [
            1 => [User::ROLE_SYSTEM_OWNER, null, null], 2 => [User::ROLE_SUPER_ADMIN, null, 1], 3 => [User::ROLE_SUPER_ADMIN, null, 2],
            4 => [User::ROLE_MUNICIPAL_STAFF, 1, null], 5 => [User::ROLE_MUNICIPAL_HEAD, 1, null], 6 => [User::ROLE_PROVINCIAL_STAFF, null, 1],
            7 => [User::ROLE_PROVINCIAL_VET, null, 1], 8 => [User::ROLE_GIS_EVALUATOR, null, null], 9 => [User::ROLE_SUPER_ADMIN, null, null],
            10 => [User::ROLE_SUPER_ADMIN, null, 1], 11 => [User::ROLE_MUNICIPAL_STAFF, 1, null],
        ];
        foreach ($users as $id => [$role, $municipality, $province]) {
            DB::table('users')->insert(['id' => $id, 'name' => 'Synthetic office '.$id, 'email' => 'office'.$id.'@example.test',
                'password' => Hash::make('unused-'.$id), 'role' => $role, 'municipality_id' => $municipality, 'province_id' => $province,
                'visitor_mode' => $id === 9, 'evaluation_expires_at' => $id === 8 ? now()->addDay() : null, 'is_active' => $id !== 10]);
        }
    }
}
