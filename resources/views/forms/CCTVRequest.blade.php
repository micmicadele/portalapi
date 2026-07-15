<!DOCTYPE html>
<html lang="en">

<head>
    <title>CCTV Footage Request</title>
    <x-page-css />

    <style>
        @page {
            margin: 25px;
        }
    </style>
</head>

<body>
    @for ($count = 0; $count <= 1; $count++)
        <x-page-header :header="$header" />

        @include('components/cctv/form', ['data' => $cctv])

        @if ($count == 0)
            <table class="w-full border-top-dashed mb-sm"></table>
        @endif
    @endfor
</body>
