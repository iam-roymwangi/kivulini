{{-- Key/value summary table. Expects $rows: array<string, string|null> --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3ead8; border-radius:12px; margin:0 0 22px;">
    @foreach ($rows as $label => $value)
        @continue(blank($value))
        <tr>
            <td style="padding:10px 16px; font-size:11px; font-weight:bold; letter-spacing:1.5px; text-transform:uppercase; color:#8a7a5e; {{ $loop->first ? '' : 'border-top:1px solid #e6d9bf;' }}" width="40%">{{ $label }}</td>
            <td style="padding:10px 16px; font-size:14px; font-weight:bold; color:#0f2e25; text-align:right; {{ $loop->first ? '' : 'border-top:1px solid #e6d9bf;' }}">{{ $value }}</td>
        </tr>
    @endforeach
</table>
