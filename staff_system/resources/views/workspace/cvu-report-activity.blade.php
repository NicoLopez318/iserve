<div class="cvu-record-table cvu-report-activity" role="region" aria-label="Unit report activity" tabindex="0">
    <table>
        <thead><tr><th scope="col">Service</th><th scope="col">Period activity</th><th scope="col">Pending at period end</th></tr></thead>
        <tbody>
            @foreach($activity as $row)
                <tr><th scope="row">{{ $row['service'] }}</th><td>{{ number_format($row['completed']) }} {{ $row['completed_label'] }}</td><td>{{ number_format($row['pending']) }} {{ $row['pending_label'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
</div>
