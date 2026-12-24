<?php

namespace App\Modules\Assistant\Application;

/** Finite local phrasing rules; never infers permissions or sends text to AI. */
final class AssistantUtterance
{
    public static function normalize(string $text): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        $guide = AssistantGuide::namePattern();
        for ($pass = 0; $pass < 3; $pass++) {
            $previous = $text;
            // A greeting with a task may address a guide. Standalone social
            // messages remain intact so they can preserve conversation context.
            $text = preg_replace('/^(?:(?:hi|hello|hey|kumusta|kamusta)\s+)?'.$guide.'\s*[,!:]\s*(?=\S)/iu', '', $text);
            $text = preg_replace('/^(?:please|paki)\s+|^(?:can|could|would)\s+you\s+(?:please\s+)?/iu', '', $text);
            if ($previous === $text) {
                break;
            }
        }

        return trim($text);
    }

    /**
     * null: not a lookup; []: lookup-shaped but ambiguous/unsupported.
     * One parser protects both routing and literal-name language handling.
     *
     * @return array{search?:string,year?:int}|null
     */
    public static function farmerLookup(string $text): ?array
    {
        $explicitPrefix = '(?:show(?:\s+me)?\s+farmer\s+details\s+for\s+'
            .'|(?:find|search|look\s*up|show(?:\s+me)?|hanapin)\s+(?:ang\s+)?(?:farmer|magsasaka)\s+'
            .'|(?:tell\s+me\s+(?:(?:everything|all\s+(?:records|information))\s+)?about'
            .'|show(?:\s+me)?\s+(?:(?:the\s+)?(?:full|complete)\s+(?:record|profile|details)|all\s+records)\s+(?:of|for))\s+farmer\s+'
            .'|ipakita\s+ang\s+buong\s+tala\s+ni\s+)';
        $explicit = (bool) preg_match('/^'.$explicitPrefix.'(.+)$/iu', $text, $match);
        if (! $explicit && ! preg_match('/^(?:who\s+is|sino\s+si|find|search|look\s*up)\s+(.+)$/iu', $text, $match)) {
            return null;
        }
        $name = trim($match[1]);
        if (preg_match('/^(?:summary|summaries|report|records|totals)\b/iu', $name)) {
            return null;
        }
        $year = null;
        // Preserve the existing explicit lookup + reporting-year syntax.
        if ($explicit && preg_match('/\s+(?:(?:for|in|sa)\s+)?((?:19|20|21)\d{2})[.!?\s]*$/u', $name, $period, PREG_OFFSET_CAPTURE)) {
            $year = (int) $period[1][0];
            $name = trim(substr($name, 0, $period[0][1]));
            if ($year > 2100) {
                return [];
            }
        }
        $name = rtrim($name, " \t\n\r!? .");
        if (preg_match('/^(?:AGRI-F|PAIS-FRM)-\d{1,16}$/i', $name)) {
            return ['search' => $name] + ($year === null ? [] : ['year' => $year]);
        }
        // Conjunctions, request qualifiers and protected fields cannot be
        // interpreted as a name or fall through into an office-wide report.
        if (preg_match('/\b(?:and|also|then|at|pati|tsaka|show|summarize|ipakita|ibuod|harvests?|assistance|address(?:es)?|contacts?|birthdays?|birthdates?|phones?|mobile|telephone|emails?|notes?|passwords?|credentials?|coordinates?|latitude|longitude|eligibility|keys?|from|within|for|in|sa|province|municipality|region)\b/iu', $name)) {
            return [];
        }
        $part = "[\p{L}\p{M}]+(?:[’'\x{002D}][\p{L}\p{M}]+)*(?:\.)?";
        if (! preg_match('/^'.$part.'(?:\s+'.$part.'){'.($explicit ? '0' : '1').',7}$/u', $name)) {
            return [];
        }

        return ['search' => $name] + ($year === null ? [] : ['year' => $year]);
    }

    /** Fixed phrases select a local dossier, never a wider or inferred record search. */
    public static function farmerDossier(string $text): bool
    {
        $text = self::withoutFinalPeriod($text);
        $person = '(?:his|her|their|(?:the\s+)?(?:selected|this|that)\s+farmer(?:[’\x27]s)?)';
        $source = '(?:(?:(?:all|full|complete)\s+)?(?:records?|profile|details|information)|workbook\s+(?:records|rows)|registry\s+(?:sources|sections)|cooperative\s+memberships|cooperatives|machinery\s+assignments|field\s+checks)';

        return (bool) preg_match('/^(?:(?:show(?:\s+me)?|read|summarize)\s+)?(?:all\s+)?'.$person.'\s+'.$source.'$/iu', $text)
            || (bool) preg_match('/^(?:tell\s+me\s+everything\s+about|show(?:\s+me)?\s+(?:the\s+)?(?:full|complete)\s+(?:record|profile)\s+of)\s+(?:the\s+)?(?:selected|this|that)\s+farmer$/iu', $text)
            || (bool) preg_match('/^(?:ipakita|ibuod|basahin)\s+(?:ang\s+)?(?:buong\s+tala|lahat\s+ng\s+(?:tala|records))\s+(?:niya|ng\s+napiling\s+magsasaka)$/iu', $text);
    }

    /** An overview of the authenticated area, not permission to read arbitrary tables. */
    public static function scopedOverview(string $text): bool
    {
        $text = mb_strtolower(self::withoutFinalPeriod($text));

        return in_array($text, [
            'read all our lgu records', 'read all our office records', 'show all our data', 'show all our lgu records',
            'read all data in my scope', 'read all records in my scope', 'summarize all records in my scope',
            'what data is available in our lgu', 'what data is available in my scope',
            'ipakita ang lahat ng datos sa ating lgu', 'basahin ang lahat ng tala sa aking saklaw',
        ], true);
    }

    /** These dossier sections are current snapshots, not historical registers. */
    public static function farmerDossierCurrentTopic(string $text): ?string
    {
        return match (true) {
            (bool) preg_match('/\b(?:workbook|registry\s+(?:sources|sections))\b/iu', $text) => 'registry-sources',
            (bool) preg_match('/\bcooperatives?\b/iu', $text) => 'cooperatives',
            (bool) preg_match('/\bmachinery\b/iu', $text) => 'machinery',
            default => null,
        };
    }

    private static function withoutFinalPeriod(string $text): string
    {
        $text = trim($text, " \t\n\r\0\x0B.!?");

        return trim(preg_replace('/\s+(?:(?:for|in|sa|noong)\s+)?(?:\d{4}|(?:the\s+)?(?:same|that|last|previous|prior|this|current)\s+year|(?:parehong|nakaraang|ngayong)\s+taon|taong\s+iyon)$/iu', '', $text));
    }

    public static function indexComparison(string $text): bool
    {
        $index = '(?:NDVI|NDMI|SAVI|EVI)';
        $join = '(?:\s*,\s*(?:(?:and|at)\s+)?|\s+(?:and|with|versus|vs\.?|compared\s+to|at)\s+)';
        $list = $index.'(?:'.$join.$index.'){1,3}';
        $start = '(?:(?:what\s+is\s+(?:the\s+)?(?:difference\s+between\s+)?|explain\s+|compare\s+|difference\s+between\s+|how\s+do\s+I\s+(?:choose|compare)\s+))?';

        return (bool) preg_match('/^'.$start.$list.'(?:\s+(?:differ|work))?[.!?\s]*$/iu', $text)
            || (bool) preg_match('/^how\s+(?:are|do)\s+'.$list.'\s+(?:differ|different)[.!?\s]*$/iu', $text);
    }
}
