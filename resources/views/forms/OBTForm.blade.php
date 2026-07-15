<!DOCTYPE html>
<html lang="en">

<head>
    <title>Official Business Trip</title>
    <x-page-css />

    <style>
        @page {
            margin: 120px 25px 90px;
        }

        header {
            position: fixed;
            top: -100px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -70px;
            left: 0px;
            right: 0px;
        }
    </style>
</head>

<body>
    @php
        $first_form = [
            ['title' => 'Place / Origin', 'value' => $obl->Origin, 'type' => 'string'],
            ['title' => 'Desitination', 'value' => $obl->Destination, 'type' => 'string'],
            [
                'title' => 'Departure Date and Time',
                'value' => date_format(date_create($obl->DepDate), 'n/j/Y g:i:s A'),
                'type' => 'string',
            ],
            ['title' => 'Estimated No. of Days', 'value' => round($obl->EstNoDays, 2), 'type' => 'string'],
        ];

        $second_form = [
            ['title' => 'Per Diem', 'value' => number_format($obl->PerDiem, 2), 'type' => 'number'],
            ['title' => 'Transportation', 'value' => number_format($obl->Transpo, 2), 'type' => 'number'],
            ['title' => 'Others', 'value' => number_format($obl->Others, 2), 'type' => 'number'],
            [
                'title' => 'Total',
                'value' => number_format(floatval($obl->PerDiem + $obl->Transpo + $obl->Others), 2),
                'type' => 'number',
            ],
        ];

        $signatories = [
            ['Prepared By', 'Noted By', 'Approved By', 'Acknowledged By'],
            [$obl->Wname, $obl->Noteby, $obl->Apprvby, $obl->ContactName],
            [$obl->Position, $obl->Notepos, $obl->Apprvpos, 'Contact Person'],
        ];
    @endphp
    <header>
        <x-page-header :header="$header" />
    </header>
    <footer>
        @include('components/obform/signatories', ['data' => $signatories])
        <x-page-footer form="OBT Form" />
    </footer>

    <div class="px-md text-md py-sm">
        <table class="w-full border-spacing-md">
            <tr>
                <td width="15%" class="font-bold">Name</td>
                <td>: {{ $obl->Wname }}</td>
            </tr>
            <tr>
                <td class="font-bold">Department</td>
                <td>: {{ $obl->Department }}</td>
            </tr>
            <tr>
                <td class="font-bold">Division</td>
                <td>: {{ $obl->Division }}</td>
            </tr>
        </table>

        @include('components/obform/form', ['title' => 'Travel Details', 'data' => $first_form])
        @include('components/obform/form', ['title' => 'Travel Expense/s', 'data' => $second_form])

        <div class="py-sm">
            <div class="border empty-header font-bold uppercase text-center pa-xs">Purpose</div>
            <div class="border pa-sm">{{ $obl->Purpose }}</div>
        </div>
    </div>
</body>

</html>
