<table class="w-full border-spacing-sm text-xs">
    @foreach ($data as $index => $signatories)
        <tr>
            @foreach ($signatories as $value)
                <td @if ($index == 1) style="height: 2.5rem; font-style: 8px;" @else style="background: #e2e2e2;" @endif
                    class="text-center uppercase border align-bottom" width="25%">{{ $value }}</td>
            @endforeach
        </tr>
    @endforeach
</table>
