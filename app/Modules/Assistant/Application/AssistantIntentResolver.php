<?php

namespace App\Modules\Assistant\Application;

use App\Modules\Farmers\Application\AssistantDataQuality;

/** Bounded task routing. Unknown text is never submitted to an external model. */
final class AssistantIntentResolver
{
    public function __construct(private AssistantReportRequest $reports = new AssistantReportRequest, private AssistantAgriculture $agriculture = new AssistantAgriculture, private AssistantRecordTopics $recordTopics = new AssistantRecordTopics, private AssistantRecordFocus $focus = new AssistantRecordFocus) {}

    /** @return array{task:string,year:int,farmer_id?:int|null,focus?:string|null,search?:string,topic?:string,style?:string,kind?:string,language?:string,clarification?:string,clarification_kind?:string,help_topics?:list<string>,reset_context?:bool,references?:array{task:string,year:int,farmer_id:int|null,pending_scope?:string}} */
    /** Map tools named by their on-screen labels. */
    private const MAP_ASSISTANT_PATTERN = '/\bask\s+the\s+map\b|\bfield[- ]?visit\s+priorit(?:y|ies)\b|\bvisit[- ]priority\b|\bparcel\s+(?:summary|briefing)\b|\bmap\s+(?:questions?|assistant)\b/iu';

    /** The Reports archive and dashboard comparison, as features rather than record subsets. */
    private const PERIOD_REPORTS_PATTERN = '/\b(?:monthly|period|automatic|generated|quarterly|annual)\s+reports?\b|\breports?\s+(?:archive|page|module)\b|\b(?:generate|print|download|export|open|find)\s+(?:a\s+|the\s+|our\s+)?reports?\b|\bcompar\w*\s+(?:the\s+|our\s+)?municipalit(?:y|ies)\b|\bmunicipality\s+comparison\b/iu';

    public function resolve(string $message, array $context, string $module, int $currentYear): array
    {
        $text = AssistantUtterance::normalize($message);
        $year = (int) ($context['year'] ?? $currentYear);
        $languageRequest = $this->helpLanguage($text, $context);
        $language = $languageRequest['language'];
        $text = $languageRequest['text'];
        if (AssistantAgriculture::requestsInstructionOverride($text)) {
            return $this->clarify(AssistantAgriculture::refusal($language), $year) + ['reset_context' => true];
        }
        if ($languageRequest['replay']) {
            if (($context['task'] ?? null) === 'help' && is_string($context['help_topic'] ?? null) && isset(OfficeAssistant::TOPICS[$context['help_topic']])) {
                return ['task' => 'help', 'topic' => $context['help_topic'], 'style' => in_array($context['help_style'] ?? null, OfficeAssistant::STYLES, true) ? $context['help_style'] : 'plain', 'year' => $year, 'language' => $language];
            }

            return $this->clarify('I can explain an AgriLGU feature in English or Filipino. Ask about a feature first. Private record replies are not sent to AI for translation.', $year);
        }
        if ($kind = $this->identityKind($text)) {
            return ['task' => 'identity', 'kind' => $kind, 'year' => $year, 'language' => $language];
        }
        if (preg_match('/^(?:who\s+is|tell\s+me\s+about|sino\s+si)\s+('.AssistantGuide::namePattern().')[.!?\s]*$/iu', $text, $guide)) {
            return ['task' => 'identity', 'kind' => 'guide', 'subject_guide' => AssistantGuide::idForName($guide[1]), 'year' => $year, 'language' => $language];
        }
        if (($lookup = AssistantUtterance::farmerLookup($text)) !== null) {
            return isset($lookup['search'])
                ? ['task' => 'farmer-search', 'search' => $lookup['search'], 'year' => $lookup['year'] ?? $year]
                : $this->clarify('Ask for one farmer at a time by name or AgriLGU ID, for example “Find farmer Juan Dela Cruz”. I can’t combine a person lookup with other requests, private fields or location filters. After you choose the matching record, ask for their summary, parcels, crops, assistance or harvests.', $year) + ['reset_context' => true];
        }
        // One supported subject (an input, a commodity, recipients or a registry
        // gap) is answered directly. The remainder still passes every existing
        // subset, location and period guard, so extra qualifiers clarify.
        if (! $this->personalReference($text) && ($focus = $this->focus->resolve($text)) !== null) {
            return $this->focused($focus, $text, $context, $year, $currentYear);
        }
        if ($agriculture = $this->agriculture->resolve($text, $year, $language)) {
            return $agriculture;
        }
        $recordTopic = AssistantUtterance::scopedOverview($text) ? 'summary' : $this->recordTopics->resolve($text);
        $farmerDossier = AssistantUtterance::farmerDossier($text);
        if ($style = $this->helpFollowUpStyle($text)) {
            if (($context['task'] ?? null) === 'identity') {
                return ['task' => 'identity', 'kind' => 'capabilities', 'year' => $year, 'language' => $language];
            }
            if (($context['task'] ?? null) === 'help' && is_string($context['help_topic'] ?? null) && isset(OfficeAssistant::TOPICS[$context['help_topic']])) {
                return ['task' => 'help', 'topic' => $context['help_topic'], 'style' => $style, 'year' => $year, 'language' => $language];
            }

            // A record summary cannot become provider history through a vague
            // request to explain, shorten or give an example of the last reply.
            return $this->clarify('Which system task should I explain? Ask about a feature such as drawing crops, seed imports or Animal Health. I can only reuse an earlier system-help topic.', $year);
        }
        if (preg_match('/^(?:how\s+(?:do|can)\s+I\s+use|explain|help\s+me\s+(?:use|understand)|what\s+can\s+I\s+do\s+(?:on|in)|paano\s+gamitin(?:\s+ang)?|ipaliwanag)\s+(?:this\s+page|this\s+screen|pahinang\s+ito|page\s+na\s+ito)[.!?\s]*$/iu', $text)
            || preg_match('/^(?:what\s+can\s+I\s+do\s+here|help\s+me\s+with\s+this\s+page|explain\s+this\s+feature)[.!?\s]*$/iu', $text)) {
            $topic = $this->pageTopic($module);

            return ['task' => 'help', 'topic' => $topic, 'year' => $year, 'language' => $language, 'style' => $this->requestedStyle($text)];
        }
        // "How do I compare municipalities?" or "Where are the monthly reports?"
        // asks how a feature works; it must not become a period or area subset.
        if (preg_match('/^(?:how\s+(?:do|can|should|to)|where\s+(?:are|is|do|can)|what\s+(?:is|are|does)|paano|saan|ano\s+ang|explain|tell\s+me\s+about|can\s+I)\b/iu', $text)
            && ($featureTopic = preg_match(self::MAP_ASSISTANT_PATTERN, $text) ? 'map-assistant' : (preg_match(self::PERIOD_REPORTS_PATTERN, $text) ? 'period-reports' : null))) {
            return ['task' => 'help', 'topic' => $featureTopic, 'year' => $year, 'language' => $language, 'style' => $this->requestedStyle($text)];
        }
        if (AssistantUtterance::indexComparison($text)) {
            return ['task' => 'help', 'topic' => 'satellite-indices', 'year' => $year, 'language' => $language, 'style' => $this->requestedStyle($text)];
        }
        if ($this->hasComparison($text)) {
            if ($clarification = $this->reportClarification($text, $year)) {
                return $clarification;
            }

            return $this->yearClarification($text, $context, $year, comparison: true);
        }
        $workflow = (bool) preg_match('/\b(how\s+(?:do|does|can|to|should)|where\s+(?:do|can|is)|can\s+I|I\s+want\s+to|steps|instructions|guide\s+me|walk\s+me\s+through|show\s+me\s+how|paano|saan|gabayan|turuan|ipaliwanag|hakbang|help\s+(?:me\s+)?(?:use|draw|import|with)|tell\s+me\s+about|explain|what\s+can\s+(?:(?:my|our|the)\s+(?:veterinary\s+)?account|I\s+access)|what\s+(?:is|does)\s+(?:ndvi|the\s+assistant))\b/iu', $text)
            || (bool) preg_match('/^(?:what\s+(?:is|does|are)|how\s+(?:is|are))\s+(?:(?:the|a|an)\s+)?(?:dashboard|weather|cooperative|cooperatives|machinery|equipment|backup|backups|audit|geofence|geofences|e?agrilgu|rag|privacy|farmer\s+(?:registry|id|card|portal)|(?:farm\s+)?(?:parcel|parcels|plot|plots)|seasonal\s+crops?|data\s+quality|harvest|harvests|assistance|animal\s+health|rice\s+releases?|distribution\s+sheets?)\b/iu', $text)
            || (bool) preg_match('/^(?:do\s+you\s+(?:send|share)|is\s+(?:farmer\s+)?data\s+(?:sent|shared)|are\s+farmer\s+records\s+(?:sent|shared))\b.+\b(?:openai|ai|provider)\b/iu', $text)
            || (bool) preg_match('/^(?:please\s+)?(?:describe|can\s+you\s+(?:explain|describe)|help\s+me\s+understand)\b/iu', $text)
            || (bool) preg_match('/^(?:does|do|is|are|can)\b.+\b(?:support|supported|available|implemented|feature|work|allowed)\b/iu', $text)
            || (bool) preg_match('/^(?:dashboard|weather|cooperatives?|machinery|backups?|audit\s+trail|geofences?|e?agrilgu|rag|assistant\s+privacy)[.!?\s]*$/iu', $text);
        $workflow = $workflow || (bool) preg_match('/^(?:what\s+(?:is|does|are)|how\s+(?:is|are))\s+(?:(?:the|a|an)\s+)?(?:ndmi|savi|evi)\b|^(?:ndvi|ndmi|savi|evi)[.!?\s]*$/iu', $text);
        $workflow = $workflow || (bool) preg_match('/^(?:what\s+about\s+)?(?:ndvi|ndmi|savi|evi)[.!?\s]*$|^(?:(?:what\s+is|why\s+is|why\s+does)\s+)?(?:the\s+)?(?:el\s+ni[ñn]o(?:\s+readiness)?|climate\s+risk|drought\s+dashboard)\b/iu', $text);
        if ($workflow && $recordTopic === null && ! $farmerDossier) {
            if (preg_match('/\b(?:and|also|then|at|pati|tsaka)\s+(?:summarize|show|report|count|buod|ibuod|ipakita|bilangin)\b/iu', $text)) {
                return $this->clarify('Would you like system instructions or a records report first? I can handle one task at a time.', $year);
            }
            if ($this->hasMixedHelpWorkflows($text, $module)) {
                return $this->clarify('Which system task would you like instructions for first? Ask about one workflow at a time, such as drawing crops or importing seed releases.', $year);
            }
            $topic = $this->helpTopic($text, $module);

            return $topic ? ['task' => 'help', 'topic' => $topic, 'year' => $year, 'language' => $language, 'style' => $this->requestedStyle($text)]
                : $this->clarify(AssistantAgriculture::refusal($language), $year) + ['reset_context' => true];
        }
        if ($languageRequest['explicit'] || preg_match('/^(?:please\s+)?(?:translate|isalin)\b/iu', $text)) {
            return $this->clarify('I can explain an AgriLGU feature in English or Filipino. Private record replies are not sent to AI for translation. Ask your records question without a translation request, or name a feature you want explained.', $year);
        }
        if (preg_match('/^(?:delete|remove|update|edit|change|create|reset|issue|approve|assign|send|add|save|record|register|unlock|activate|deactivate|grant|revoke|burahin|baguhin|magtala)\b/iu', $text)) {
            return $this->clarify('This chat reads records and explains system steps. It cannot change records, issue accounts, send messages or approve requests. Use the authorized module for that action.', $year) + ['reset_context' => true];
        }
        if (preg_match('/\b(?:climate|drought|flood|affected|damaged|stressed|ndvi|ndmi|savi|evi)\b|\bel\s+ni[ñn]o\b/iu', $text)) {
            return $this->clarify('I can explain El Niño Readiness and satellite indices, but current climate assessments and affected or stressed parcel subsets are not available as chat reports. Open El Niño Readiness to review dated evidence and reported parcels, or ask how that feature works.', $year) + ['reset_context' => true];
        }
        if (AssistantDataQuality::matches($text)) {
            if (preg_match('/\b(?:19|20|21)\d{2}\b|\b(?:last|previous|prior|this|current)\s+year\b|\b(?:nakaraang|ngayong)\s+taon\b/iu', $text)) {
                return $this->dataQualityYearClarification($year);
            }
            // The review covers the account's whole area; a named place must not widen to it.
            if ($this->requestsDifferentScope($text)) {
                return $this->clarify($this->barangayScopeMessage($text)
                    ?? 'I can review data quality for your account’s whole area only. Use the farmer registry’s location filters for one place, or ask again without the location.', $year) + ['reset_context' => true];
            }

            return ['task' => 'data-quality', 'year' => $year, 'farmer_id' => null];
        }
        // Literal farmer names are not report qualifiers. Recognized subsets
        // must reset pending references before location/year parsing, so a bare
        // follow-up year cannot accidentally return broader office totals.
        if ($recordTopic === null && ($clarification = $this->reportClarification($text, $year))) {
            return $clarification;
        }
        if ($recordTopic === null && $this->requestsDifferentScope($text)) {
            return $this->clarify($this->barangayScopeMessage($text)
                ?? 'I can summarize your account’s permitted area. A separate province or municipality filter is not available in this chat yet. Use the register’s location filters for that subset, or ask about your current area.', $year) + ['reset_context' => true];
        }
        $period = $this->period($text, $context, $year, $currentYear);
        if (is_array($period)) {
            return $period;
        }
        $year = $period;
        $explicitPeriod = preg_match('/(?<![\p{L}\d-])\d{4}(?![\p{L}\d-])/u', $text) || preg_match('/\b(?:(?:same|that|last|previous|prior|this|current) year|(?:parehong|nakaraang|ngayong) taon|taong iyon)\b/iu', $text);
        // This exact request still passes private-field, subset, place and
        // period checks above. The local reader reauthorizes the selected ID.
        if ($farmerDossier) {
            if ($explicitPeriod && ($currentTopic = AssistantUtterance::farmerDossierCurrentTopic($text)) !== null) {
                return $this->currentSnapshotClarification($currentTopic, $year);
            }

            return empty($context['farmer_id'])
                ? $this->clarify('Which farmer do you mean? Type “Find farmer” followed by their name or AgriLGU ID, then choose the matching record to read their full record summary.', $year)
                : ['task' => 'farmer', 'year' => $year, 'farmer_id' => (int) $context['farmer_id']];
        }
        if ($recordTopic !== null) {
            if ($explicitPeriod && ($clarification = $this->currentSnapshotClarification($recordTopic, $year))) {
                return $clarification;
            }

            return ['task' => $recordTopic, 'year' => $year, 'farmer_id' => null];
        }
        if ($this->recordTopics->mentionsExtendedRecords($text)) {
            return $this->clarify('I can summarize registry sections, cooperatives, machinery, crops, farm-location (barangay) breakdowns and LGU office profiles for your area — for example “How many cooperatives do we have?” or “Summarize our LGU records”. For names, status filters, another location or private fields, open the linked register; I will not substitute broader totals.', $year) + ['reset_context' => true];
        }
        $scopeChoice = $this->scopeChoice($text);
        if (in_array($context['pending_scope'] ?? null, ['assistance', 'harvests'], true) && ! empty($context['farmer_id'])) {
            if ($scopeChoice === 'farmer') {
                return ['task' => 'farmer-'.$context['pending_scope'], 'year' => $year, 'farmer_id' => (int) $context['farmer_id']];
            }
            if ($scopeChoice === 'office') {
                return ['task' => $context['pending_scope'], 'year' => $year, 'farmer_id' => null];
            }
            if ($this->periodFollowUp($text)) {
                return $this->scopeClarification($context['pending_scope'], $year, (int) $context['farmer_id']);
            }
        }
        if ($scopeChoice !== null) {
            return $this->clarify('Which report should I show? Ask for assistance or harvests, and say whether you mean a selected farmer or your office area.', $year);
        }
        if (preg_match('/\b(?:AGRI-F|PAIS-FRM)-\d{1,16}\b/i', $text, $id)) {
            return ['task' => 'farmer-search', 'search' => $id[0], 'year' => $year];
        }
        $personal = $this->personalReference($text);
        $collective = $this->collectiveReference($text);
        if ($personal && $collective) {
            $tasks = $this->recordTasks($text);
            if (count($tasks) === 1 && in_array($tasks[0], ['assistance', 'harvests'], true) && ! empty($context['farmer_id'])) {
                return $this->scopeClarification($tasks[0], $year, (int) $context['farmer_id']);
            }

            return $this->clarify('Do you mean the selected farmer or your whole office area?', $year);
        }
        $tasks = $this->recordTasks($text);
        if ($personal && preg_match('/\b(crop|crops|pananim)\b/iu', $text) && ! in_array('farmers', $tasks, true)) {
            $tasks[] = 'farmers';
        }
        if (! $personal && ! $tasks && preg_match('/\b(crop|crops|pananim)\b/iu', $text)) {
            return $this->clarify('For crops, ask “Show seasonal crops for '.$year.'” for your whole area, or find one farmer first (“Find farmer” and a name) and then ask for their crops.', $year);
        }
        if ($personal) {
            if (empty($context['farmer_id'])) {
                return $this->clarify('Which farmer do you mean? Type “Find farmer” followed by their name or AgriLGU ID, for example “Find farmer Juan Dela Cruz”, then choose the matching record.', $year);
            }
            if (in_array('animal-health', $tasks, true) || (! $tasks && ! preg_match('/\b(summary|profile|record|records|info|information|details|buod)\b/iu', $text))) {
                return $this->clarify('For the selected farmer, I can show their recorded summary, saved parcels and crops, assistance or harvests. Which would you like?', $year);
            }
            $task = count($tasks) > 1 ? 'farmer' : match ($tasks[0] ?? '') {
                'assistance' => 'farmer-assistance', 'harvests' => 'farmer-harvests',
                'farmers' => preg_match('/\b(parcel|parcels|plot|plots|mapping|lupa|crop|crops|pananim)\b/iu', $text) ? 'farmer-parcels' : 'farmer',
                default => 'farmer',
            };

            return ['task' => $task, 'year' => $year, 'farmer_id' => (int) $context['farmer_id']];
        }
        if (count($tasks) > 1) {
            return $this->clarify('I can answer one report at a time — for example “How many farmers do we have?” or “Show assistance for '.$year.'” — or give an overview with “Summarize our LGU records”. Which would you like?', $year);
        }
        if ($tasks) {
            if (! $collective && ! empty($context['farmer_id']) && in_array($tasks[0], ['assistance', 'harvests'], true)) {
                return $this->scopeClarification($tasks[0], $year, (int) $context['farmer_id']);
            }

            return ['task' => $tasks[0], 'year' => $year, 'farmer_id' => null];
        }
        if (preg_match('/\b(summary|summarize|overview|workspace|buod)\b/iu', $text)) {
            return ['task' => 'summary', 'year' => $year, 'farmer_id' => null];
        }
        if ($this->periodFollowUp($text) && in_array($context['task'] ?? null, ['farmers', 'assistance', 'harvests', 'animal-health', 'summary', 'farmer-search', 'farmer', 'farmer-parcels', 'farmer-assistance', 'farmer-harvests', ...AssistantRecordTopics::TASKS], true)) {
            if ($clarification = $this->currentSnapshotClarification($context['task'], $year)) {
                return $clarification;
            }
            if ($context['task'] === 'farmer-search') {
                return $this->clarify('Choose a farmer from the search matches first, then ask for that year.', $year);
            }

            return ['task' => $context['task'], 'year' => $year, 'farmer_id' => $context['farmer_id'] ?? null]
                + (isset($context['focus']) ? ['focus' => $context['focus']] : []);
        }
        if ($this->periodFollowUp($text) && ($context['task'] ?? null) === 'data-quality') {
            return $this->dataQualityYearClarification($year);
        }

        return $this->clarify('I’m not sure what to look up for that. I can count your office records — farmers, assistance, harvests, Animal Health, cooperatives, machinery and crops — explain AgriLGU features, and cover farming topics. Try “How many farmers do we have?” or “Show assistance for '.$currentYear.'”. I cannot answer unrelated questions or inspect server files.', $year);
    }

    /** @param array{task?:string,focus?:string|null,remainder?:string,ambiguous?:bool} $focus */
    private function focused(array $focus, string $text, array $context, int $year, int $currentYear): array
    {
        if ($focus['ambiguous'] ?? false) {
            return $this->clarify('I can total one assistance input or one harvest crop at a time, for example “How much fertilizer did we give out in '.$currentYear.'?” or “Corn harvest '.$currentYear.'”. Ask about one of them, or ask for the full assistance or harvest report.', $year) + ['reset_context' => true];
        }
        $remainder = $focus['remainder'];
        if ($clarification = $this->reportClarification($remainder, $year)) {
            return $clarification;
        }
        if ($this->requestsDifferentScope($remainder)) {
            return $this->clarify($this->barangayScopeMessage($remainder)
                ?? 'I can answer for your account’s whole area, not for another province, municipality or place. Use the register’s location filters for that subset, or ask again without the location.', $year) + ['reset_context' => true];
        }
        if ($focus['task'] === 'data-quality') {
            if (preg_match('/\b(?:19|20|21)\d{2}\b|\b(?:last|previous|prior|this|current)\s+year\b|\b(?:nakaraang|ngayong)\s+taon\b/iu', $text)) {
                return $this->dataQualityYearClarification($year);
            }

            return ['task' => 'data-quality', 'focus' => $focus['focus'], 'year' => $year, 'farmer_id' => null];
        }
        // With a farmer selected, an unqualified subject could mean that person.
        // Focused totals are office-wide only, so ask instead of guessing.
        if (! empty($context['farmer_id']) && ! $this->collectiveReference($text) && ! preg_match('/\b(?:we|us|namin|kami|tayo)\b/iu', $text)) {
            return $this->clarify('Do you mean the selected farmer or your whole office area? For the selected farmer, ask “Show their '.($focus['task'] === 'harvests' ? 'harvests' : 'assistance').'” to see all their records. For one input or crop across your office, say “our”, for example “Show our '
                .($focus['task'] === 'harvests' ? 'corn harvests' : 'fertilizer releases').' for '.$year.'”.', $year) + ['reset_context' => true];
        }
        $comparison = $this->hasComparison($text);
        $period = $this->period($text, $context, $year, $currentYear);
        if ($comparison || is_array($period)) {
            $base = is_int($period) ? $period : $year;
            if (! $comparison && ($period['clarification_kind'] ?? null) !== 'year') {
                return $period;
            }

            return $this->clarify(($comparison ? 'Year comparisons aren’t available in this chat yet. ' : '').'Which single year should I use?', $base)
                + ['clarification_kind' => 'year', 'references' => ['task' => $focus['task'], 'year' => $base, 'farmer_id' => null, 'focus' => $focus['focus']]];
        }

        return ['task' => $focus['task'], 'focus' => $focus['focus'], 'year' => $period, 'farmer_id' => null];
    }

    private function hasComparison(string $text): bool
    {
        return (bool) preg_match('/\b(compare|compared|comparison|versus|vs|trend|trends|ihambing|kumpara|year[\s-]+(?:over|on)[\s-]+year)\b/iu', $text)
            || (bool) preg_match('/\b(?:this\s+year|ngayong\s+taon)\b.+\b(?:last\s+year|previous\s+year|nakaraang\s+taon)\b|\b(?:last\s+year|previous\s+year|nakaraang\s+taon)\b.+\b(?:this\s+year|ngayong\s+taon)\b/iu', $text)
            || (bool) preg_match('/\b\d{4}\b\s+(?:and|with|at)\s+(?:last\s+year|previous\s+year|nakaraang\s+taon)\b/iu', $text);
    }

    private function dataQualityYearClarification(int $year): array
    {
        return $this->clarify('The registry check uses today’s registry records, not a historical reporting year. Ask again without the year, for example “What needs attention in our registry?”, or open the farmer registry review filters.', $year) + ['reset_context' => true];
    }

    /** Explicit year, relative year, prior reference year, then the current year. */
    private function period(string $text, array $context, int $year, int $currentYear): int|array
    {
        preg_match_all('/(?<![\p{L}\d-])\d{4}(?![\p{L}\d-])/u', $text, $matches);
        $years = array_values(array_unique($matches[0]));
        if (count($years) > 1 || ($years && ((int) $years[0] < 1900 || (int) $years[0] > 2100))) {
            return $this->yearClarification($text, $context, $year);
        }
        if ($years) {
            $year = (int) $years[0];
        } elseif (preg_match('/\b(last\s+year|nakaraang\s+taon|noong\s+nakaraang\s+taon)\b/iu', $text)) {
            $year = $currentYear - 1;
        } elseif (preg_match('/\b(previous\s+year|prior\s+year|taon\s+bago\s+iyon)\b/iu', $text)) {
            $year = (int) ($context['year'] ?? $currentYear) - 1;
        } elseif (preg_match('/\b(this\s+year|current\s+year|ngayong\s+taon)\b/iu', $text)) {
            $year = $currentYear;
        } elseif (preg_match('/\b(same\s+year|that\s+year|parehong\s+taon|taong\s+iyon)\b/iu', $text) && ! isset($context['year'])) {
            return $this->yearClarification($text, $context, $year);
        }
        if ($year < 1900 || $year > 2100) {
            return $this->clarify('Choose one reporting year between 1900 and 2100.', $currentYear);
        }

        return $year;
    }

    private function currentSnapshotClarification(string $task, int $year): ?array
    {
        if (! in_array($task, AssistantRecordTopics::CURRENT_TASKS, true)) {
            return null;
        }

        return $this->clarify('This report reads current saved records; historical snapshots are not available. Ask again without the year for today’s figures. For a specific year, ask about crops, assistance, harvests or Animal Health, for example “Show harvests for '.$year.'”.', $year) + ['reset_context' => true];
    }

    private function requestedStyle(string $text): string
    {
        return match (true) {
            (bool) preg_match('/\b(?:steps|step[ -]by[ -]step|numbered|hakbang|isa[ -]isa)\b/iu', $text) => 'steps',
            (bool) preg_match('/\b(?:briefly|in\s+brief|keep\s+it\s+short|maikli|paikliin)\b/iu', $text) => 'brief',
            (bool) preg_match('/\b(?:with\s+an?\s+example|give\s+(?:me\s+)?an?\s+example|halimbawa)\b/iu', $text) => 'example',
            default => 'plain',
        };
    }

    private function reportClarification(string $text, int $year): ?array
    {
        $clarification = $this->literalFarmerSearch($text) ? null : $this->reports->clarification($text);

        return $clarification ? $this->clarify($clarification, $year) + ['reset_context' => true] : null;
    }

    private function literalFarmerSearch(string $text): bool
    {
        return isset(AssistantUtterance::farmerLookup($text)['search']);
    }

    /** @return array{text:string,language:string,replay:bool,explicit:bool} */
    private function helpLanguage(string $text, array $context): array
    {
        $preferred = in_array($context['help_language'] ?? null, ['en', 'fil'], true) ? $context['help_language'] : 'en';
        $language = preg_match('/\b(paano|saan|gabayan|turuan|ipaliwanag|hakbang|magsasaka|binhi|ayuda|buod|hanapin|hayop|taon|natin|niya|sino|ano|anong|ikaw|gamit|kumusta|kamusta|salamat|magandang|paki|gawing|paikliin|halimbawa|dagdag|tulong|alam|naiintindihan|nasaan|sarili)\b/iu', $text) ? 'fil' : $preferred;
        $languageName = '(English|Filipino|Tagalog)';
        $replay = (bool) preg_match('/^(?:please\s+)?(?:(?:answer|reply|respond|explain|say\s+it|translate\s+it)(?:\s+(?:it|that))?\s+)?(?:in\s+|into\s+)?'.$languageName.'(?:\s+please)?[.!?\s]*$/iu', $text, $match)
            || (bool) preg_match('/^(?:paki\s+)?(?:sa\s+)?'.$languageName.'(?:\s+(?:po|naman))?[.!?\s]*$/iu', $text, $match);
        if ($replay) {
            return ['text' => $text, 'language' => strcasecmp($match[1], 'English') === 0 ? 'en' : 'fil', 'replay' => true, 'explicit' => true];
        }
        // Search text is a literal name lookup. Language-like words in a name
        // must never be removed and replaced with a broader registry report.
        if (AssistantUtterance::farmerLookup($text) !== null) {
            return ['text' => $text, 'language' => $language, 'replay' => false, 'explicit' => false];
        }
        if (preg_match('/\s+(?:in|sa)\s+'.$languageName.'(?:\s+(?:please|po))?[.!?\s]*$/iu', $text, $match, PREG_OFFSET_CAPTURE)) {
            $language = strcasecmp($match[1][0], 'English') === 0 ? 'en' : 'fil';
            $text = trim(substr($text, 0, $match[0][1]));

            return ['text' => $text, 'language' => $language, 'replay' => false, 'explicit' => true];
        }

        return ['text' => $text, 'language' => $language, 'replay' => false, 'explicit' => false];
    }

    private function identityKind(string $text): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text), " \t\n\r\0\x0B.!?");
        $text = preg_replace('/^(?:please|paki)\s+|\s+(?:please|po)$/iu', '', $text);
        $text = preg_replace('/\s*,?\s+(?:'.AssistantGuide::namePattern().')$/iu', '', $text);

        return match (true) {
            (bool) preg_match('/^(?:are\s+you\s+(?:self[\s-]aware|conscious|aware(?:\s+of\s+(?:yourself|(?:this|the)\s+system|e?agrilgu))?)|do\s+you\s+(?:think|understand\s+(?:this|the)\s+system|know\s+(?:yourself|(?:this|the)\s+system|e?agrilgu))|what\s+do\s+you\s+know\s+about\s+(?:yourself|(?:this|the)\s+system|e?agrilgu)|alam\s+mo\s+ba\s+ang\s+(?:e?agrilgu|sistema|sarili\s+mo)|naiintindihan\s+mo\s+ba\s+ang\s+sistema)$/iu', $text) => 'awareness',
            (bool) preg_match('/^(?:who\s+am\s+i|what\s+is\s+my\s+(?:role|(?:office\s+)?scope|assigned\s+area)|what(?:’s|\x27s)\s+my\s+(?:role|scope)|which\s+(?:office|area)\s+(?:am\s+i\s+assigned\s+to|can\s+i\s+access)|ano\s+(?:ang\s+)?(?:role|saklaw)\s+ko|sino\s+ako)$/iu', $text) => 'account',
            (bool) preg_match('/^(?:what\s+(?:page|screen|module)\s+(?:am\s+i\s+on|is\s+this)|where\s+am\s+i(?:\s+in)?|what\s+am\s+i\s+looking\s+at|anong\s+(?:pahina|screen|module)\s+ito|nasaan\s+ako)$/iu', $text) => 'context',
            (bool) preg_match('/^(?:who\s+(?:are\s+you|am\s+I\s+talking\s+to|is\s+(?:(?:this|the)\s+)?(?:ai|assistant))|what\s+(?:are\s+you|is\s+your\s+name)|what(?:’s|\x27s)\s+your\s+name|tell\s+me\s+your\s+name|introduce\s+yourself|sino\s+(?:(?:po\s+)?(?:ka|kayo|ikaw)|ang\s+(?:ai|assistant))|ano(?:ng)?\s+(?:po\s+)?(?:ang\s+)?pangalan\s+mo)$/iu', $text) => 'identity',
            (bool) preg_match('/^(?:(?:what|which)\s+(?:ai|model|technology|framework)(?:\s+model)?\s+(?:are\s+you(?:\s+(?:using|built\s+on))?|do\s+you\s+use|is\s+(?:used|this)|does\s+(?:this|the\s+assistant)\s+use)|are\s+you\s+(?:chatgpt|an?\s+ai)|anong\s+(?:ai|model|technology|framework)\s+(?:ang\s+)?(?:gamit\s+mo|ginagamit\s+mo|ginamit)|ano\s+ang\s+(?:ai|model)\s+(?:na\s+)?gamit\s+mo)$/iu', $text) => 'technology',
            (bool) preg_match('/^(?:hello|hi|hey|how\s+are\s+you|good\s+(?:morning|afternoon|evening)|kumusta(?:\s+ka)?|kamusta(?:\s+ka)?|magandang\s+(?:araw|umaga|hapon|gabi))$/iu', $text) => 'greeting',
            (bool) preg_match('/^(?:thanks(?:\s+(?:a\s+lot|so\s+much))?|thank\s+you(?:\s+(?:very\s+much|so\s+much))?|salamat(?:\s+(?:po|nang\s+marami))?|maraming\s+salamat)$/iu', $text) => 'thanks',
            (bool) preg_match('/^(?:what\s+can\s+(?:you|the\s+assistant)\s+do|how\s+can\s+you\s+help(?:\s+me)?|what\s+(?:are\s+your\s+(?:features|capabilities)|can\s+you\s+help\s+(?:me\s+)?with)|ano\s+(?:ang\s+)?(?:magagawa\s+mo|kaya\s+mong\s+gawin|maitutulong\s+mo)|help(?:\s+me)?|tulong)$/iu', $text) => 'capabilities',
            default => null,
        };
    }

    private function helpFollowUpStyle(string $text): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text), " \t\n\r\0\x0B.!?");
        $text = preg_replace('/^(?:please|paki)\s+|\s+(?:please|po)$/iu', '', $text);

        return match (true) {
            (bool) preg_match('/^(?:more|explain\s+(?:it\s+)?(?:more|further)|tell\s+me\s+more|more\s+details|ipaliwanag\s+pa|dagdag\s+na\s+paliwanag)$/iu', $text) => 'more',
            (bool) preg_match('/^(?:make\s+(?:it|that)\s+(?:shorter|brief)|shorten\s+(?:it|that)|keep\s+it\s+short|brief(?:ly)?|paikliin(?:\s+(?:ito|mo))?|gawing\s+maikli)$/iu', $text) => 'brief',
            (bool) preg_match('/^(?:(?:give|show)\s+(?:me\s+)?(?:an?\s+)?example|for\s+example|example|magbigay\s+(?:ng\s+)?halimbawa|halimbawa)$/iu', $text) => 'example',
            (bool) preg_match('/^(?:(?:explain\s+(?:it\s+)?|show\s+(?:me\s+)?(?:the\s+)?)?step(?:\s+|-)by(?:\s+|-)step|(?:give|show)\s+(?:me\s+)?(?:the\s+)?steps|isa(?:\s+|-)isahin\s+(?:ang\s+)?hakbang)$/iu', $text) => 'steps',
            (bool) preg_match('/^(?:explain\s+(?:it\s+)?(?:simply|in\s+simple\s+terms)|make\s+(?:it|that)\s+(?:simpler|easier\s+to\s+understand)|simplify(?:\s+(?:it|that))?|ipaliwanag\s+nang\s+simple|gawing\s+simple)$/iu', $text) => 'plain',
            default => null,
        };
    }

    /** A UI module is a relevance hint only when the user asks about this page. */
    private function pageTopic(string $module): string
    {
        return match ($module) {
            'dashboard' => 'dashboard-overview', 'farmers' => 'farmer-registry', 'crops' => 'crop-drawing', 'assistance' => 'assistance-management',
            'satellite' => 'ndvi', 'coverage' => 'assistance-coverage',
            'climate-risk' => 'climate-readiness',
            'harvests' => 'harvest-entry', 'animal-health' => 'animals', 'accounts' => 'access',
            'cooperatives' => 'cooperatives', 'machinery' => 'machinery', 'geofences' => 'geofences', 'backups' => 'backups', 'audit' => 'audit',
            default => 'help',
        };
    }

    private function helpTopic(string $text, string $module): ?string
    {
        return match (true) {
            (bool) preg_match(self::MAP_ASSISTANT_PATTERN, $text) => 'map-assistant',
            (bool) preg_match(self::PERIOD_REPORTS_PATTERN, $text) => 'period-reports',
            (bool) preg_match('/\b(?:outside[ -]lgu|delisted|registry\s+(?:sources?|sections?)|workbook\s+sections?)\b/iu', $text) => 'registry-sections',
            (bool) preg_match('/\b(?:lgu\s+(?:profiles?|websites?|settings)|office\s+(?:profiles?|details)|issuer\s+settings)\b/iu', $text) => 'lgu-settings',
            (bool) preg_match('/\bprivacy\b|\b(?:send|share|sent|shared)\b.+\b(?:openai|ai|provider)\b|\b(?:openai|provider)\b.+\b(?:record|records|data|conversation)\b|\b(?:protect|protected|protecting)\s+(?:farmer\s+)?(?:data|records)\b/iu', $text) => 'assistant-privacy',
            (bool) preg_match('/\b(rag|retrieval|ai\s+(?:technology|technologies|sdk)|laravel\s+ai|language\s+model|openai)\b/iu', $text) => 'ai-technology',
            (bool) preg_match('/\bel\s+ni[ñn]o\b|\b(?:climate\s+risk|climate\s+readiness|drought\s+dashboard)\b/iu', $text) => 'climate-readiness',
            (bool) preg_match('/\b(dashboard|dashboard\s+charts)\b/iu', $text) => 'dashboard-overview',
            (bool) preg_match('/\b(weather|forecast|forecasts|pagasa|panahon)\b/iu', $text) => 'weather',
            (bool) preg_match('/\b(cooperative|cooperatives|co-op|kooperatiba|membership)\b/iu', $text) => 'cooperatives',
            (bool) preg_match('/\b(machinery|equipment|tractor|tractors|maintenance|makinarya)\b/iu', $text) => 'machinery',
            (bool) preg_match('/\b(backup|backups|backup\s+folder)\b/iu', $text) => 'backups',
            (bool) preg_match('/\b(audit|audit\s+trail|activity\s+history)\b/iu', $text) => 'audit',
            (bool) preg_match('/\b(geofence|geofences|municipality\s+boundar(?:y|ies)|administrative\s+boundar(?:y|ies))\b/iu', $text) => 'geofences',
            (bool) preg_match('/\b(data\s+quality|duplicate|duplicates|missing\s+(?:fields|information|details)|incomplete\s+(?:farmer|record|records))\b/iu', $text) => 'data-quality',
            (bool) preg_match('/\bndmi\b/iu', $text) => 'ndmi',
            (bool) preg_match('/\bsavi\b/iu', $text) => 'savi',
            (bool) preg_match('/\bevi\b/iu', $text) => 'evi',
            (bool) preg_match('/\b(ndvi|satellite)\b/iu', $text) => 'ndvi',
            (bool) preg_match('/\b(?:assistance|release|releases|beneficiar(?:y|ies))\s+(?:coverage|map)\b|\bcoverage\s+map\b/iu', $text) => 'assistance-coverage',
            (bool) preg_match('/\b(harvest|harvests|(?:crop|rice|corn)\s+production|ani)\b/iu', $text) => 'harvest-entry',
            (bool) preg_match('/\b(animal|animals|vaccination|vaccinations|deworming|dog|dogs|cow|cows|hayop)\b/iu', $text) => 'animals',
            (bool) preg_match('/\b(kml|kmz)\b/iu', $text) => 'parcel-drawing',
            (bool) preg_match('/\b(import(?:ing)?|upload(?:ing)?|workbook|spreadsheet|excel)\b/iu', $text) && (bool) preg_match('/\b(seed|seeds|binhi|nrp|release|releases|assistance)\b/iu', $text) => 'seed-import',
            (bool) preg_match('/\b(fisheries|fish|fingerlings|tilapia|hito|catfish|bangus|feed|gear|fertilizer|fertiliser|abono|soil\s+amendment|seed|seeds|binhi|nrp|assistance|release|releases|distribution\s+sheets?)\b/iu', $text) => 'assistance-management',
            (bool) preg_match('/\bfarmer\s+portal\b/iu', $text) || ((bool) preg_match('/\b(farmer|farmers|portal|magsasaka)\b/iu', $text) && (bool) preg_match('/\b(login|log\s*in|sign\s*in|password)\b/iu', $text)) => 'farmer-login',
            (bool) preg_match('/\b(card|cards|qr|signature|id)\b/iu', $text) => 'farmer-id',
            (bool) preg_match('/\b(access|permission|permissions|role|roles|account|accounts|login|sign\s*in)\b/iu', $text) => 'access',
            (bool) preg_match('/\b(farmer|farmers|magsasaka)\b/iu', $text) && (bool) preg_match('/\b(registry|profile|profiles|register|registration|import|upload|workbook|spreadsheet|excel|add|adding|encode|encoding|enroll|enrol|create|new|magdagdag|idagdag|magrehistro|irehistro|i-encode|mag-encode)\b/iu', $text) => 'farmer-registry',
            (bool) preg_match('/\b(crop|crops|corn|maize|rice|planted|planting|mais|palay|pananim)\b/iu', $text) => 'crop-drawing',
            (bool) preg_match('/\b(parcel|parcels|plot|plots|boundary|boundaries|map|mapping|field\s+boundary|lupa|mapa|hangganan)\b/iu', $text) => 'parcel-drawing',
            $module === 'assistance' && (bool) preg_match('/\b(import|upload|workbook|spreadsheet|excel)\b/iu', $text) => 'seed-import',
            (bool) preg_match('/\be?agrilgu\b|\b(?:system|platform)\s+(?:overview|features|modules)\b/iu', $text) => 'system-overview',
            (bool) preg_match('/\b(system|assistant)\b/iu', $text) => 'help',
            default => null,
        };
    }

    private function hasMixedHelpWorkflows(string $text, string $module): bool
    {
        // Distinct action clauses need a choice. Crop/parcel nouns in one
        // instruction remain context: "draw corn inside the parcel" is one task.
        $clauses = preg_split('/\s+(?:and(?:\s+also)?|also|then|as\s+well\s+as|at|pati|tsaka|pagkatapos)\s+/iu', $text);
        $firstTopic = $this->helpTopic($clauses[0], $module);
        foreach (array_slice($clauses, 1) as $clause) {
            if (! preg_match('/^(?:(?:I|to|how\s+(?:do|can|to)|paano)\s+)?(?:draw|drawing|import|importing|upload|record|recording|print|printing|export|open|use|explain|login|log\s*in|sign\s*in|delete|reset|send|add|register|review|check|view|download|maintain|restore|gumuhit|mag-import|mag-upload|magtala|i-print|buksan|ipaliwanag)\b|^(?:seed|parcel|crop|farmer\s+(?:id|card)|animal(?:\s+health)?)\s+(?:import|imports|drawing|entry|recording|printing|services)\b|^(?:dashboard(?:\s+reports?)?|weather(?:\s+forecasts?)?|cooperatives?|machinery|equipment|backups?|audit(?:\s+trail)?|geofences?|data\s+quality|farmer\s+registry|rag|privacy)[.!?\s]*$/iu', $clause)) {
                continue;
            }
            $nextTopic = $this->helpTopic($clause, $module);
            if ($nextTopic === null || $nextTopic !== $firstTopic) {
                return true;
            }
        }

        return false;
    }

    private function requestsDifferentScope(string $text): bool
    {
        // Remove only known account-area and time references. A remaining named
        // location is not silently replaced with account-wide report totals.
        // Only a complete account-relative phrase is removable. A name or
        // unknown qualifier after "our LGU" must still trigger clarification.
        $period = '(?:(?:for|in|during|from|sa|noong|ng)\s+)?(?:\d{4}|(?:the\s+)?(?:same|that|this|current|previous|prior|last)\s+year|(?:parehong|nakaraang|kasalukuyang|ngayong)\s+taon|taong\s+iyon)';
        // "Our municipality/town" is the account's own area, like "our LGU";
        // a named place is never removed here.
        $text = preg_replace('/(?:\b(?:in|for|within|from|sa|at)\s+)?\b(?:my|our|own|current|assigned|permitted|ating|aming)\s+(?:(?:current|assigned|permitted)\s+)?(?:office|area|scope|system|lgu|municipality|town|city|bayan|registry|register|records|data)\b(?=[.!?\s]*$|\s+'.$period.'[.!?\s]*$)/iu', '', $text);
        $text = preg_replace('/\b(?:in|sa)\s+(?:the\s+)?(?:system|(?:farmers?\s+)?(?:records|register|registry))\b(?!\s+(?:of|for|in|from|ng|sa)\b)/iu', '', $text);
        $text = preg_replace('/\b(?:in|for|during|from|sa|noong|ng)\s+(?:the\s+)?(?:same|that|this|current|previous|prior|last)\s+year\b/iu', '', $text);
        $text = preg_replace('/\b(?:sa|noong|ng)\s+(?:parehong|nakaraang|kasalukuyang)\s+taon\b|\b(?:sa|noong|ng)\s+(?:ngayong\s+taon|taong\s+iyon)\b/iu', '', $text);

        $text = preg_replace('/\b(?:for|at)\s+(?:(?:the|our|my)\s+)?(?:same|that|this|current|previous|prior|last)\s+year\b|\bfor\s+(?:our|my|all)\s+(?:farmers|assistance|harvests|office|area)\b/iu', '', $text);

        return (bool) preg_match('/\b(?:province|provinces|municipality|municipalities|region|regions|barangay|barangays)\b|\b(?:in|within|from|sa|at|for)\s+[\p{L}]/iu', $text);
    }

    /** Points unsupported barangay subsets to the supported whole-area breakdown. */
    private function barangayScopeMessage(string $text): ?string
    {
        return preg_match('/\b(?:barangays?|brgys?)\b/iu', $text)
            ? 'I can show a farm-location (barangay) breakdown of your account’s permitted area for at most one reporting year, for example “Show farmers per barangay” or “Assistance by barangay for 2026”. One named barangay, another municipality, comparisons, rankings or other filters are not available in this chat; use the farmer registry search or the register’s filters for that subset.'
            : null;
    }

    private function clarify(string $message, int $year): array
    {
        return ['task' => 'clarification', 'year' => $year, 'clarification' => $message];
    }

    private function yearClarification(string $text, array $context, int $year, bool $comparison = false): array
    {
        // A recognized whole-area breakdown names a grouping, not another area.
        if ($this->requestsDifferentScope($text) && $this->recordTopics->resolve($text) === null) {
            return $this->clarify($this->barangayScopeMessage($text)
                ?? 'A separate province or municipality filter is not available in this chat yet. Use the register’s location filters for that subset, or ask about your account’s current area and one reporting year.', $year) + ['reset_context' => true];
        }
        $references = $this->pendingReport($text, $context, $year);
        $prefix = $comparison ? 'Year comparisons are not available in this chat yet. ' : '';
        if ($references === null) {
            return $this->clarify($prefix.'Ask for one report and one year, for example “Show assistance for 2025”.', $year) + ['reset_context' => true];
        }

        return $this->clarify($prefix.'Choose one reporting year between 1900 and 2100. Which year should I use?', $year)
            + ['references' => $references, 'clarification_kind' => 'year'];
    }

    private function scopeClarification(string $task, int $year, int $farmerId): array
    {
        return $this->clarify("For {$year}, should I show {$task} for the selected farmer or your whole office area?", $year)
            + ['clarification_kind' => 'scope', 'references' => ['task' => 'farmer', 'year' => $year, 'farmer_id' => $farmerId, 'pending_scope' => $task]];
    }

    private function scopeChoice(string $text): ?string
    {
        $text = preg_replace('/\s+(?:(?:for|sa)\s+)?\d{4}(?:\s*(?:and|or|at|,)\s*\d{4})*[.!?\s]*$/u', '', trim($text));

        return match (true) {
            (bool) preg_match('/^(?:the\s+)?(?:selected\s+farmer|this\s+farmer|that\s+farmer|napiling\s+magsasaka)[.!?\s]*$/iu', $text) => 'farmer',
            (bool) preg_match('/^(?:the\s+)?(?:whole\s+office|our\s+office|buong\s+opisina)[.!?\s]*$/iu', $text) => 'office',
            default => null,
        };
    }

    /** Only minimal application-owned references survive a year clarification. */
    private function pendingReport(string $text, array $context, int $year): ?array
    {
        if (in_array($context['pending_scope'] ?? null, ['assistance', 'harvests'], true) && ! empty($context['farmer_id'])
            && ($scopeChoice = $this->scopeChoice($text)) !== null) {
            return ['task' => ($scopeChoice === 'farmer' ? 'farmer-' : '').$context['pending_scope'], 'year' => $year,
                'farmer_id' => $scopeChoice === 'farmer' ? (int) $context['farmer_id'] : null];
        }
        $tasks = $this->recordTasks($text);
        $personal = $this->personalReference($text);
        $collective = $this->collectiveReference($text);
        if (count($tasks) > 1 || ($personal && $collective)) {
            return null;
        }
        if ($personal) {
            if (empty($context['farmer_id'])) {
                return null;
            }
            $task = match ($tasks[0] ?? '') {
                'assistance' => 'farmer-assistance', 'harvests' => 'farmer-harvests',
                'farmers' => preg_match('/\b(parcel|parcels|plot|plots|mapping|lupa|crop|crops|pananim)\b/iu', $text) ? 'farmer-parcels' : 'farmer',
                default => null,
            };

            return $task ? ['task' => $task, 'year' => $year, 'farmer_id' => (int) $context['farmer_id']] : null;
        }
        if ($tasks) {
            if (! $collective && ! empty($context['farmer_id']) && in_array($tasks[0], ['assistance', 'harvests'], true)) {
                return ['task' => 'farmer', 'year' => $year, 'farmer_id' => (int) $context['farmer_id'], 'pending_scope' => $tasks[0]];
            }
            if (! in_array($tasks[0], ['assistance', 'harvests', 'animal-health'], true)
                || (! $collective && ! empty($context['farmer_id']) && in_array($tasks[0], ['assistance', 'harvests'], true))) {
                return null;
            }

            return ['task' => $tasks[0], 'year' => $year, 'farmer_id' => null];
        }
        if (preg_match('/\b(summary|summarize|overview|workspace|buod)\b/iu', $text)) {
            return ['task' => 'summary', 'year' => $year, 'farmer_id' => null];
        }
        $task = $context['task'] ?? null;
        if ($this->periodFollowUp($text) && in_array($context['pending_scope'] ?? null, ['assistance', 'harvests'], true) && ! empty($context['farmer_id'])) {
            return ['task' => 'farmer', 'year' => $year, 'farmer_id' => (int) $context['farmer_id'], 'pending_scope' => $context['pending_scope']];
        }
        if ($this->periodFollowUp($text) && in_array($task, ['assistance', 'harvests', 'animal-health', 'summary', 'farmer', 'farmer-parcels', 'farmer-assistance', 'farmer-harvests'], true)) {
            return ['task' => $task, 'year' => $year, 'farmer_id' => $context['farmer_id'] ?? null]
                + (isset($context['focus']) ? ['focus' => $context['focus']] : []);
        }

        return null;
    }

    /** @return list<string> */
    private function recordTasks(string $text): array
    {
        $tasks = [];
        foreach (['assistance' => '/\b(assistance|seed|seeds|distribution|distributions|release|releases|binhi|ayuda)\b/iu',
            'harvests' => '/\b(harvest|harvests|production|ani)\b/iu',
            'animal-health' => '/\b(animal|animals|vaccination|vaccinations|deworming|hayop|veterinary)\b/iu',
            // The registry report leads with saved parcels and their mapped hectares.
            'farmers' => '/\b(farmer|farmers|parcel|parcels|plot|plots|mapping|mapped|magsasaka|lupa)\b/iu'] as $task => $pattern) {
            if (preg_match($pattern, $text)) {
                $tasks[] = $task;
            }
        }

        return $tasks;
    }

    private function personalReference(string $text): bool
    {
        return (bool) preg_match('/\b(his|her|their|this\s+farmer|that\s+farmer|selected\s+farmer|niya|kaniya|kanya|kanyang|siyang)\b/iu', $text);
    }

    private function collectiveReference(string $text): bool
    {
        return (bool) preg_match('/\b(our|my\s+(?:farmers|assistance|harvests)|all\s+farmers|natin|ating|aming)\b/iu', $text);
    }

    private function periodFollowUp(string $text): bool
    {
        $period = '(?:\d{4}|(?:the\s+)?(?:same|that|last|previous|prior|this|current)\s+year|(?:parehong|nakaraang|ngayong)\s+taon|taong\s+iyon)';

        return (bool) preg_match('/^(?:(?:(?:what|how)\s+about|and|for|in|sa|noong)\s+)?'.$period.'(?:\s*(?:and|or|at|,)\s*'.$period.')*[.!?\s]*$/iu', trim($text));
    }
}
