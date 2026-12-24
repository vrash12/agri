@php
  $assistantRoute = request()->route()?->getName() ?? '';
  $assistantModule = match(true) {
    str_starts_with($assistantRoute, 'farmers.') => 'farmers',
    str_starts_with($assistantRoute, 'farm-plots.satellite.') => 'satellite',
    str_starts_with($assistantRoute, 'farm-plots.') => 'crops',
    str_starts_with($assistantRoute, 'assistance-coverage.') => 'coverage',
    str_starts_with($assistantRoute, 'climate-risk.') => 'climate-risk',
    str_starts_with($assistantRoute, 'rice-') => 'assistance',
    str_starts_with($assistantRoute, 'harvest') => 'harvests',
    str_starts_with($assistantRoute, 'anti-rabies') => 'animal-health',
    str_starts_with($assistantRoute, 'farmers-cooperatives') => 'cooperatives',
    str_starts_with($assistantRoute, 'machinery-inventory.') => 'machinery',
    str_starts_with($assistantRoute, 'admins.') => 'accounts',
    str_starts_with($assistantRoute, 'municipality-boundaries') => 'geofences',
    str_starts_with($assistantRoute, 'backups.') => 'backups',
    str_starts_with($assistantRoute, 'audit-logs.') => 'audit',
    $assistantRoute === 'dashboard' => 'dashboard',
    default => 'other',
  };
  $assistantVeterinary = auth()->user()->isProvincialVeterinaryOffice();
  $assistantGuides = \App\Modules\Assistant\Application\AssistantGuide::all();
  $assistantGuide = \App\Modules\Assistant\Application\AssistantGuide::get();
  $assistantMascot = asset($assistantGuide['avatar']);
  $assistantPortrait = asset($assistantGuide['portrait']);
  $assistantRecordsPrompt = match ($assistantModule) {
    'farmers' => ['Summarize registry sections', 'Review active, outside-LGU and delisted source rows.'],
    'crops' => ['Summarize crops', 'Check saved seasonal crop records.'],
    'assistance', 'coverage' => ['Summarize assistance this year', 'Review recorded releases for the current year.'],
    'harvests' => ['Summarize harvests this year', 'Check recorded harvest totals and their period.'],
    'animal-health' => ['Summarize Animal Health services', 'Review permitted animal-health service records.'],
    'cooperatives' => ['Summarize cooperatives', 'Review registered cooperatives and memberships.'],
    'machinery' => ['Summarize machinery', 'Check recorded equipment and maintenance.'],
    default => ['Summarize our LGU records', 'See a summary across your permitted office records.'],
  };
  $assistantSuggestions = $assistantVeterinary
    ? [
      ['label' => 'Check service records', 'question' => 'Summarize Animal Health services', 'detail' => 'Review records within your veterinary account’s scope.'],
      ['label' => 'Record an animal-health service', 'question' => 'How do I record multiple animals for one owner?', 'detail' => 'Get the steps for an authorized workflow.'],
      ['label' => 'Understand my access', 'question' => 'What can my veterinary account access?', 'detail' => 'See what this account can view and manage.'],
    ]
    : [
      ['label' => 'Check office records', 'question' => $assistantRecordsPrompt[0], 'detail' => $assistantRecordsPrompt[1]],
      ['label' => 'Find records that need review', 'question' => 'What needs attention in our registry?', 'detail' => 'Check missing references, farm locations and parcels.'],
      ['label' => 'Guide me through this page', 'question' => 'How do I use this page?', 'detail' => 'Get steps based on reviewed AgriLGU guidance.'],
    ];
  $assistantAgricultureTopics = $assistantVeterinary
    ? [['label' => 'Livestock care', 'question' => 'Explain livestock biosecurity.']]
    : [
      ['label' => 'Agriculture basics', 'question' => 'What is agriculture?'],
      ['label' => 'Soil & compost', 'question' => 'How does compost improve soil health?'],
      ['label' => 'Crop rotation', 'question' => 'Explain crop rotation.'],
      ['label' => 'Crop nutrition', 'question' => 'Explain crop nutrition.'],
      ['label' => 'Seed selection', 'question' => 'What should I check for seed quality?'],
      ['label' => 'Planting crops', 'question' => 'Explain the steps for planting rice.'],
      ['label' => 'Irrigation', 'question' => 'Explain irrigation step by step.'],
      ['label' => 'Pest management', 'question' => 'What is integrated pest management?'],
      ['label' => 'Livestock care', 'question' => 'Explain livestock biosecurity.'],
      ['label' => 'Fish farming', 'question' => 'Explain aquaculture.'],
    ];
@endphp
<div class="office-assistant" data-office-assistant data-endpoint="{{ route('assistant.message') }}" data-module="{{ $assistantModule }}" data-guide="{{ $assistantGuide['id'] }}">
  <button class="assistant-launcher" type="button" data-assistant-open aria-label="Chat with {{ $assistantGuide['name'] }}" aria-haspopup="dialog" aria-controls="officeAssistantDialog" aria-expanded="false" hidden>
    <img class="assistant-launcher-mascot" src="{{ $assistantMascot }}" width="64" height="64" alt="" decoding="async" data-assistant-avatar>
    <span class="assistant-launcher-label"><strong data-assistant-launcher-name>Ask {{ $assistantGuide['name'] }}</strong><span>Your farm guide</span></span>
  </button>
  <dialog class="assistant-dialog" id="officeAssistantDialog" aria-labelledby="officeAssistantTitle" aria-describedby="officeAssistantPrivacy" data-assistant-dialog>
    <header class="assistant-header">
      <details class="assistant-guide-picker" data-assistant-guide-picker>
        <summary class="assistant-brand" aria-label="Choose your farm guide" title="Choose your farm guide">
          <img src="{{ $assistantMascot }}" width="52" height="52" alt="" decoding="async" data-assistant-avatar>
          <span class="assistant-guide-chevron" aria-hidden="true">⌄</span>
        </summary>
        <div class="assistant-guide-options">
          <p>Choose your guide</p>
          <div class="assistant-guide-choices" role="group" aria-label="Farm guide appearance">
            @foreach($assistantGuides as $guide)
              <button type="button" data-assistant-guide="{{ $guide['id'] }}" data-name="{{ $guide['name'] }}" data-avatar="{{ asset($guide['avatar']) }}" data-portrait="{{ asset($guide['portrait']) }}" data-alt="{{ $guide['alt'] }}" aria-label="Use {{ $guide['name'] }} as your guide" aria-pressed="{{ $guide['id'] === $assistantGuide['id'] ? 'true' : 'false' }}">
                <img src="{{ asset($guide['avatar']) }}" width="48" height="48" alt="" decoding="async">
                <span>{{ $guide['name'] }}</span>
              </button>
            @endforeach
          </div>
          <small>Same help and access, whichever guide you choose.</small>
        </div>
      </details>
      <div class="assistant-title">
        <h2 id="officeAssistantTitle" data-assistant-guide-name>{{ $assistantGuide['name'] }}</h2>
        <span class="assistant-presence">Agriculture &amp; office records</span>
      </div>
      <button class="assistant-clear" type="button" data-assistant-clear>New chat</button>
      <button class="assistant-icon-button" type="button" data-assistant-close aria-label="Close farm guide chat">×</button>
    </header>
    <div class="assistant-scope-note"><span>Read-only</span> Records follow your account’s LGU access.</div>
    <div class="assistant-body" data-assistant-body tabindex="0" role="region" aria-label="Conversation messages">
      <div class="assistant-welcome" data-assistant-welcome>
        <img class="assistant-welcome-mascot" src="{{ $assistantPortrait }}" width="112" height="112" alt="{{ $assistantGuide['alt'] }}" decoding="async" data-assistant-portrait>
        <h3>Hi, I’m <span data-assistant-guide-name>{{ $assistantGuide['name'] }}</span>.</h3>
        <p>{{ $assistantVeterinary ? 'Check Animal Health records or get help with your next task.' : 'Ask about agriculture, check saved office data, or get steps for your next task.' }}</p>
        <div class="assistant-suggestions" role="group" aria-label="Suggested questions">
          @foreach($assistantSuggestions as $suggestion)
            <button type="button" data-assistant-suggestion data-question="{{ $suggestion['question'] }}"><span><strong>{{ $suggestion['label'] }}</strong><small>{{ $suggestion['detail'] }}</small></span><span aria-hidden="true">→</span></button>
          @endforeach
        </div>
        <p class="assistant-start-hint">Suggestions fill your message so you can review it before sending.</p>
        <details class="assistant-topics">
          <summary>Explore agriculture topics</summary>
          <p>General guidance from reviewed sources. Choose a topic to prepare your question.</p>
          <div class="assistant-topic-choices" role="group" aria-label="Agriculture topic questions">
            @foreach($assistantAgricultureTopics as $topic)
              <button type="button" data-assistant-suggestion data-question="{{ $topic['question'] }}">{{ $topic['label'] }}</button>
            @endforeach
          </div>
        </details>
      </div>
      <div class="assistant-messages" role="log" aria-label="Conversation with {{ $assistantGuide['name'] }}" aria-live="polite" aria-relevant="additions text" data-assistant-messages></div>
    </div>
    <button class="assistant-jump" type="button" data-assistant-jump hidden>New messages ↓</button>
    <div class="assistant-screen-reader" role="status" aria-live="polite" data-assistant-status></div>
    <form class="assistant-compose" data-assistant-form novalidate>
      <label for="officeAssistantQuestion">Your message</label>
      <textarea id="officeAssistantQuestion" name="message" maxlength="800" rows="2" required placeholder="Ask {{ $assistantGuide['name'] }}…" data-assistant-input aria-describedby="officeAssistantPrivacy officeAssistantCount officeAssistantCooldown"></textarea>
      <div class="assistant-actions">
        <span class="assistant-keyboard-hint">Enter to send · Shift + Enter for a new line</span>
        <span id="officeAssistantCount" class="assistant-count" data-assistant-count>0 / 800</span>
        <button class="assistant-stop" type="button" data-assistant-stop hidden>Stop checking</button>
        <button class="assistant-send" type="submit" data-assistant-send>Send <span aria-hidden="true">↑</span></button>
      </div>
      <p id="officeAssistantCooldown" class="assistant-cooldown" data-assistant-cooldown hidden></p>
      <p id="officeAssistantPrivacy" class="assistant-privacy">Digital guide · AI-assisted help. Keep passwords and keys private.</p>
      <details class="assistant-about">
        <summary>About your guide</summary>
        <p>Your chosen character is AgriLGU’s digital farm guide, not a person or an official decision-maker. Reviewed agriculture and system guidance uses AI. Unrelated questions are outside this guide’s scope. Office records stay in AgriLGU; only general help topics and reviewed guides are sent to the AI provider. Your guide cannot edit or approve records.</p>
        @unless($assistantVeterinary)
          <p>Ask “Summarize all records in my scope” for an office overview. For one person, type “Find farmer” and their name or AgriLGU ID, choose the matching record, then ask “Show all their records”. Replies show saved data, reporting periods and source links within your account’s area.</p>
        @endunless
      </details>
    </form>
  </dialog>
</div>
