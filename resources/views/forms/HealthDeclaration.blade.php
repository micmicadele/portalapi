<!DOCTYPE html>
<html lang="en">

<head>
    <title>Health Declaration</title>

    <style>
        @page {
            margin: 15px 35px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
        }
    </style>
</head>

<body>
    @php
        use Carbon\Carbon;

        function getCheckBoxValue($value)
        {
            echo $value == 0 ? '' : 'checked';
        }
    @endphp

    <div style="text-align: center;">
        <img src="{{ public_path('assets/logo/hrmd_logo.png') }}" width=320 height=105>
        <div style="background: rgb(226, 226, 226); text-align: center; font-weight: bold; font-size: 15px;">
            EMPLOYEE CHECKLIST FOR COVID-19 INFECTION</div>
    </div>

    <table style="width: 100%; border-spacing: 0; margin: 15px 5px 20px;">
        <tr>
            <td width="12%">Form Number</td>
            <td width="1%">:</td>
            <td width="20%" style="border-bottom: 1px solid black; font-family: Courier; font-weight: bold;">
                {{ $data->uid }}
            </td>
            <td width="67%"></td>
        </tr>
        <tr>
            <td>Date</td>
            <td>:</td>
            <td style="border-bottom: 1px solid black; font-family: Courier; font-weight: bold;">
                {{ Carbon::parse($data->TrDate)->format('F d, Y') }}
            </td>
            <td></td>
        </tr>
    </table>

    <table style="margin: 20px 40px; width: 100%;">
        <td width="20px">1.</td>
        <td>Do you have any of the following?</td>
    </table>

    <table style="width: 100%; border-spacing: 0; margin: 15px 5px 20px;">
        <tr>
            <td width="12%"></td>
            <td width="18%">a. Cough</td>
            <td width="1%">:</td>
            <td><input type="checkbox" {{ getCheckBoxValue($data->Cough) }} disabled readonly></td>
        </tr>
        <tr>
            <td></td>
            <td>b. Colds</td>
            <td>:</td>
            <td><input type="checkbox" {{ getCheckBoxValue($data->Colds) }} disabled></td>
        </tr>
        <tr>
            <td></td>
            <td>c. Sore Throat</td>
            <td>:</td>
            <td><input type="checkbox" {{ getCheckBoxValue($data->SoreThroat) }} disabled></td>
        </tr>
        <tr>
            <td></td>
            <td>d. Shortness of breath</td>
            <td>:</td>
            <td><input type="checkbox" {{ getCheckBoxValue($data->ShortnessofBreath) }} disabled></td>
        </tr>
        <tr>
            <td></td>
            <td>e. Diarrhea</td>
            <td>:</td>
            <td><input type="checkbox" {{ getCheckBoxValue($data->Diarrhea) }} disabled></td>
        </tr>
        <tr>
            <td></td>
            <td>f. Loss of smell</td>
            <td>:</td>
            <td><input type="checkbox" {{ getCheckBoxValue($data->LossofSmell) }} disabled></td>
        </tr>
        <tr>
            <td></td>
            <td>g. Loss of taste</td>
            <td>:</td>
            <td><input type="checkbox" {{ getCheckBoxValue($data->LossofTaste) }} disabled></td>
        </tr>
        <tr>
            <td></td>
            <td>h. Chills</td>
            <td>:</td>
            <td><input type="checkbox" {{ getCheckBoxValue($data->Chills) }} disabled></td>
        </tr>
    </table>

    <div style="margin: 20px 0; text-indent: 40px;">
        I authorize Eternal Gardens group to collect this data as measure to control COVID-19 infection. I Understand
        that my personal information is protected under RA 10173 Data Privacy Act of 2012 and that this is a requirement
        under RA 11469 Bayanihan to Heal as One Act.
    </div>
    <div style="margin: 20px 0; text-indent: 40px;">
        I, <span style="font-weight: bold; text-transform: uppercase;">{{ $data->wname }}</span> hereby declare that
        all information stated in this checklist is factual and true.
    </div>
</body>

</html>
