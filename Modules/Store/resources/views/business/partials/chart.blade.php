@php
    $ticks = array_reverse($report->ticks());
    $highest = max(array_column($report->days, 'revenue'));
    $third = $report->period / 3;
@endphp
<figure class="chart" aria-label="{{ __('store::messages.daily_revenue') }}">
    <div class="chart__plot">
        <div class="chart__lines" aria-hidden="true">@foreach($ticks as $tick)<span></span>@endforeach</div>
        <div class="chart__columns" role="group" aria-label="{{ __('store::messages.daily_revenue') }}" data-chart-columns>
            @foreach($report->days as $day)
                @php
                    $amount = $report->money($day['revenue']);
                    $caption = $day['date']->isoFormat('D MMMM dddd').' · '.trans_choice('store::messages.orders_count', $day['orders'], ['count' => $day['orders']]);
                    $edge = $loop->index < $third ? 'chart__column--start' : ($loop->index >= 2 * $third ? 'chart__column--end' : '');
                    $isHighest = $day['revenue'] === $highest;
                    $highest = $isHighest ? -1 : $highest;
                @endphp
                <div class="chart__column {{ $edge }}" role="img" aria-label="{{ $amount }}, {{ $caption }}" tabindex="{{ $loop->last ? 0 : -1 }}">
                    <span class="chart__bar" style="height: {{ $report->heightOf($day) }}%">@if($isHighest)<span class="chart__value">{{ $amount }}</span>@endif</span>
                    <span class="chart__tip"><strong>{{ $amount }}</strong><span>{{ $caption }}</span></span>
                </div>
            @endforeach
        </div>
    </div>
    <div class="chart__scale" aria-hidden="true">@foreach($ticks as $tick)<span>{{ $report->money($tick) }}</span>@endforeach</div>
    <div class="chart__axis" aria-hidden="true">
        @foreach($report->days as $day)
            <span>{{ match (true) { $report->period <= 7 => $day['date']->isoFormat('ddd'), $loop->remaining % 7 === 0 => $day['date']->isoFormat('D MMM'), default => '' } }}</span>
        @endforeach
    </div>
</figure>

<details class="chart-table">
    <summary class="text-link">{{ __('store::messages.show_table') }}</summary>
    <table class="data-table">
        <thead>
            <tr>
                <th scope="col">{{ __('store::messages.day') }}</th>
                <th scope="col">{{ __('store::messages.orders_total') }}</th>
                <th scope="col">{{ __('store::messages.cancelled_total') }}</th>
                <th scope="col">{{ __('store::messages.revenue') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach(array_reverse($report->days) as $day)
                <tr>
                    <th scope="row">{{ $day['date']->isoFormat('D MMMM dddd') }}</th>
                    <td>{{ $day['orders'] }}</td>
                    <td>{{ $day['cancelled'] }}</td>
                    <td>{{ $report->money($day['revenue']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</details>
