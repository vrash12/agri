<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Assistant\Application\AssistantIntentResolver;
use App\Modules\Assistant\Application\AssistantNextSteps;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AssistantFarmerDossierIntentTest extends TestCase
{
    #[DataProvider('namedRequests')]
    public function test_full_record_request_uses_the_existing_scoped_name_or_identifier_lookup(string $message, string $name, int $year = 2026): void
    {
        $actual = (new AssistantIntentResolver)->resolve($message, [], 'farmers', 2026);
        $this->assertSame(['task' => 'farmer-search', 'search' => $name, 'year' => $year], $actual);
    }

    public static function namedRequests(): array
    {
        return [
            ['Tell me everything about farmer Juan Dela Cruz', 'Juan Dela Cruz'],
            ['Tell me about farmer Juan Dela Cruz', 'Juan Dela Cruz'],
            ['Show all records for farmer Juan Dela Cruz', 'Juan Dela Cruz'],
            ['Show farmer details for Juan Dela Cruz', 'Juan Dela Cruz'],
            ['Could you tell me all records about farmer Maria Santos?', 'Maria Santos'],
            ['Tell me all information about farmer Juan Dela Cruz for 2025', 'Juan Dela Cruz', 2025],
            ['Show the full record of farmer AGRI-F-000123', 'AGRI-F-000123'],
            ['Show me the complete profile for farmer PAIS-FRM-000123 for 2024', 'PAIS-FRM-000123', 2024],
            ['Ipakita ang buong tala ni Juan Dela Cruz', 'Juan Dela Cruz'],
            ['Paki ipakita ang buong tala ni Maria Santos sa 2025', 'Maria Santos', 2025],
            ['Tell me everything about farmer May English', 'May English'],
            ['Show the full record of farmer Maria O’Neil', 'Maria O’Neil'],
            ['Tell me everything about farmer Kiko', 'Kiko'],
        ];
    }

    #[DataProvider('selectedRequests')]
    public function test_selected_farmer_sources_use_the_full_local_dossier_and_need_a_selected_id(string $message, int $year = 2026): void
    {
        $resolver = new AssistantIntentResolver;
        $actual = $resolver->resolve($message, ['task' => 'farmer-parcels', 'year' => 2026, 'farmer_id' => 17], 'farmers', 2026);
        $this->assertSame(['task' => 'farmer', 'year' => $year, 'farmer_id' => 17], $actual, $message);
        $this->assertSame('clarification', $resolver->resolve($message, [], 'farmers', 2026)['task']);
    }

    public static function selectedRequests(): array
    {
        return [
            ['Show all their records'], ['Read their complete records'], ['Show their workbook records'],
            ['Show her cooperative memberships'], ['Show their cooperatives'], ['Their machinery assignments'],
            ['Show his field checks'], ['Show the selected farmer’s registry sources'],
            ['Tell me everything about this farmer'], ['Show the full record of the selected farmer'],
            ['Show all their records for 2025', 2025], ['Show their field checks last year', 2025],
            ['Ipakita ang buong tala niya'], ['Basahin ang lahat ng tala ng napiling magsasaka'],
        ];
    }

    #[DataProvider('scopeRequests')]
    public function test_account_relative_data_requests_use_local_overview_and_clear_farmer_selection(string $message, int $year = 2026): void
    {
        $actual = (new AssistantIntentResolver)->resolve($message, ['task' => 'farmer', 'year' => 2026, 'farmer_id' => 17], 'farmers', 2026);
        $this->assertSame(['task' => 'summary', 'year' => $year, 'farmer_id' => null], $actual);
    }

    public static function scopeRequests(): array
    {
        return [
            ['Read all our LGU records'], ['Show all our data'], ['Summarize all records in my scope'],
            ['Show all our LGU records'],
            ['What data is available in our LGU?'], ['Read all records in my scope'],
            ['Read all our office records for 2025', 2025], ['What data is available in my scope?'],
            ['Ipakita ang lahat ng datos sa ating LGU'], ['Basahin ang lahat ng tala sa aking saklaw'],
        ];
    }

    #[DataProvider('unsupportedRequests')]
    public function test_extra_qualifiers_private_fields_mutations_and_unknown_database_requests_do_not_gain_record_access(string $message): void
    {
        $actual = (new AssistantIntentResolver)->resolve($message, ['task' => 'farmer', 'year' => 2026, 'farmer_id' => 17], 'farmers', 2026);
        $this->assertSame('clarification', $actual['task'], $message);
        $this->assertArrayNotHasKey('search', $actual);
    }

    public static function unsupportedRequests(): array
    {
        return array_map(fn (string $message) => [$message], [
            'Tell me everything about farmer Juan and show all farmers',
            'Show the full record of farmer Juan Dela Cruz in Ramos',
            'Tell me everything about farmer Juan address',
            'Ipakita ang buong tala ni Juan contact numbers',
            'Show the full record of farmer AGRI-F-000123 and credentials',
            'Tell me everything about farmer Juan for January 2026',
            'Tell me everything about farmer Juan for 2025 and 2026',
            'Show their workbook records with phone numbers', 'Show their cooperative memberships in another LGU',
            'Show all their records for January 2026', 'Show all their records for 2025 and 2026',
            'Show all their records excluding 2025', 'Show all their records and update their address',
            'Show their cooperative memberships for 2025', 'Show their workbook records for 2025',
            'Show their machinery assignments last year',
            'Show all our data and passwords', 'Read all our LGU records in another municipality',
            'Read all our LGU records for January 2026', 'Read the entire database',
            'Read all users and API keys', 'Read all tables',
        ]);
    }

    public function test_full_record_followup_prompts_remain_executable_without_private_values(): void
    {
        $user = new User(['role' => User::ROLE_MUNICIPAL_STAFF]);
        foreach (['farmer-parcels', 'farmer-assistance', 'farmer-harvests'] as $task) {
            $references = ['task' => $task, 'year' => 2025, 'farmer_id' => 17];
            $suggestions = (new AssistantNextSteps)->forReply($user, ['source' => 'records', 'report' => $task, 'year' => 2025], $references);
            $full = array_values(array_filter($suggestions, fn (array $item) => $item['label'] === 'Full farmer record'));
            $this->assertCount(1, $full);
            $this->assertSame(['task' => 'farmer', 'year' => 2025, 'farmer_id' => 17], (new AssistantIntentResolver)->resolve($full[0]['message'], $references, 'farmers', 2026));
            $this->assertLessThanOrEqual(3, count($suggestions));
        }
    }
}
