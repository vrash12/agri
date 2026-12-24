{{-- One rule per row: what it measures, the live value(s), its source and a plain-language limit. --}}
<div class="module-table-scroll">
  <table class="module-table module-table-cards methods-table" role="table" aria-label="{{ $caption }}">
    <thead role="rowgroup">
      <tr role="row">
        <th role="columnheader" scope="col">Rule</th>
        <th role="columnheader" scope="col">What it measures</th>
        <th role="columnheader" scope="col">Value(s) used</th>
        <th role="columnheader" scope="col">Source</th>
        <th role="columnheader" scope="col">Limit</th>
      </tr>
    </thead>
    <tbody role="rowgroup">
      @foreach($rules as $rule)
        <tr role="row">
          <td role="cell"><span class="module-cell-label" aria-hidden="true">Rule</span><strong>{{ $rule['rule'] }}</strong></td>
          <td role="cell"><span class="module-cell-label" aria-hidden="true">What it measures</span>{{ $rule['measures'] }}</td>
          <td role="cell" class="methods-values"><span class="module-cell-label" aria-hidden="true">Value(s) used</span>{{ $rule['values'] }}</td>
          <td role="cell"><span class="module-cell-label" aria-hidden="true">Source</span>
            @if($rule['source'])
              <a href="{{ $rule['source']['url'] }}" target="_blank" rel="noopener noreferrer">{{ $rule['source']['label'] }}</a>
            @else
              AgriLGU office rule
            @endif
          </td>
          <td role="cell"><span class="module-cell-label" aria-hidden="true">Limit</span>{{ $rule['limit'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
