<dialog id="parcelMapInsights" class="map-insights" aria-labelledby="parcelMapInsightsTitle" aria-describedby="parcelMapInsightsPurpose">
  <header class="map-insights-header">
    <div><p class="map-insights-label">Parcel evidence &amp; AI guidance</p><h2 id="parcelMapInsightsTitle">Explain this parcel</h2></div>
    <button type="button" id="parcelMapInsightsClose" aria-label="Close parcel explanation">Close</button>
  </header>
  <div class="map-insights-body">
    <p id="parcelMapInsightsPurpose" class="map-insights-note">Review saved evidence first, then optionally ask AI for crop-care checks, a field-visit checklist or an explanation of saved signals. Nothing here changes your parcel or its boundary.</p>
    <p id="parcelMapInsightsStatus" class="map-insights-state" role="status" aria-live="polite"></p>
    <button type="button" id="parcelMapInsightsRetry" hidden>Retry parcel summary</button>
    <div id="parcelMapInsightsContent" aria-busy="false"></div>
    <details id="parcelMapInsightsCompare" class="map-insights-compare" hidden>
      <summary>Compare with another parcel</summary>
      <p id="parcelMapInsightsCompareHelp" class="map-insights-note"></p>
      <label for="parcelMapInsightsCompareSelect">Another parcel for this farmer</label>
      <div class="map-insights-controls">
        <select id="parcelMapInsightsCompareSelect" aria-describedby="parcelMapInsightsCompareHelp"><option value="">Choose another parcel</option></select>
        <button type="button" id="parcelMapInsightsCompareButton" disabled>Compare saved evidence</button>
      </div>
      <p id="parcelMapInsightsCompareStatus" class="map-insights-state" role="status" aria-live="polite"></p>
      <div id="parcelMapInsightsCompareResult" aria-busy="false" hidden></div>
    </details>
    <section id="parcelMapInsightsAi" class="map-insights-ai" aria-labelledby="parcelMapInsightsAiTitle" hidden>
      <h3 id="parcelMapInsightsAiTitle">AI tools for this parcel</h3>
      <label for="parcelMapInsightsTask">Choose an AI task</label>
      <select id="parcelMapInsightsTask" aria-describedby="parcelMapInsightsTaskHelp parcelMapInsightsDisclosure">
        <option value="crop_care">General crop-care checks</option>
        <option value="field_visit">Field-visit checklist</option>
        <option value="explain_signals">Explain satellite and rainfall signals</option>
      </select>
      <p id="parcelMapInsightsTaskHelp" class="map-insights-note"></p>
      <p id="parcelMapInsightsAiContext" class="map-insights-context"></p>
      <p id="parcelMapInsightsDisclosure" class="map-insights-note">Optional AI request. Sends only crop, season, growth stage, field condition, water supply, satellite trend and municipality-level rainfall categories. No names, IDs, places, coordinates or notes leave AgriLGU.</p>
      <button type="button" id="parcelMapInsightsAsk" class="map-insights-primary" aria-describedby="parcelMapInsightsDisclosure">Ask AI for suggested checks</button>
      <p id="parcelMapInsightsUnavailable" class="map-insights-note" hidden></p>
      <div id="parcelMapInsightsResult" class="map-insights-ai-result" aria-live="polite" aria-busy="false" hidden></div>
      <p class="map-insights-note">General guidance from reviewed references, not a diagnosis, prescription or official decision. Verify conditions in the field and with your agriculture office.</p>
    </section>
  </div>
  <footer class="map-insights-footer"><a id="parcelMapInsightsFallback" href="#" hidden>Open full crop guidance &amp; field checks</a></footer>
</dialog>
