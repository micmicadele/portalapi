<table class="w-full">
    <td width="8%" class="empty-header"></td>
    <td class="sub-header uppercase font-bold text-header" style="padding: 5px 15px;">{{ $header->title }}</td>
</table>

<table class="w-full border-spacing-none" style="margin-top: -10px;">
    <td width=2%></td>
    <td>
        <img src="{{ public_path('assets/logo/eglogo.png') }}" width=250 height=70>
    </td>
    <td class="align-center" width="30%">
        <div class="text-sm uppercase font-bold">{{ $header->BrName }}</div>
        <div class="text-xs uppercase">{{ $header->BrAddress }}</div>
    </td>
</table>
