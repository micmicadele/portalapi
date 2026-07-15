<div class="py-sm">
    <table class="w-full border-spacing-none">
        <td width="22%" class="border empty-header font-bold uppercase text-center pa-xs">{{ $title }}</td>
        <td></td>
    </table>
    <div class="border w-full" style="margin-top: 2px;">
        <table class="w-full" style="padding: 1rem 3.5rem">
            @foreach ($data as $index => $obj)
                @if ($index > 0)
                    <tr>
                        <td style="height: 15px;" colspan="2"></td>
                    </tr>
                @endif
                <tr>
                    <td class="font-bold" width="30%">{{ $obj['title'] }}</td>
                    <td class="uppercase">: <span @if ($obj['type'] == 'number') style="padding-left: 3rem;" @endif>
                            {{ $obj['value'] }}
                        </span>
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
</div>
