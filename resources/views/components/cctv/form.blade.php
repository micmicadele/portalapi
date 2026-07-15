<div class="py-xs text-sm px-sm">
    <table class="w-full border-spacing-none">
        <tr>
            <td width="20%">Requestor's Name</td>
            <td width="60%"> : {{ $data->requestorName }}</td>
            <td width="30%" rowspan="3">
                <table class="w-full">
                    <tr>
                        <td width="50%" class="border bg-black text-white text-center font-bold">Reference<br />Number
                        </td>
                        <td width="50%" class="border text-center">{{ $data->cctvreqID }}</td>
                    </tr>
                    <tr>
                        <td class="border bg-black text-white text-center font-bold">Request<br />Date</td>
                        <td class="border text-center">{{ date_format(date_create($data->requestDate), 'd-M Y') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td>Contract Number</td>
            <td>: {{ $data->contactNumber }}</td>
        </tr>
        <tr>
            <td>E-Mail Address</td>
            <td>: {{ $data->email }}</td>
        </tr>
    </table>

    <table class="w-full border-spacing-none mt-sm">
        <tr>
            <td>Requestor's Address</td>
            <td colspan="3">: {{ $data->requestorAddress }}</td>
        </tr>
        <tr>
            <td width="22%">ID PRESENTED</td>
            <td width="40%">: {{ $data->IDName }}</td>
            <td width="13%">ID NUMBER</td>
            <td wdith="25%">: {{ $data->IDNumber }}</td>
        </tr>
    </table>

    <table class="w-full border-spacing-none mt-sm">
        <tr>
            <td colspan="2" class="sub-header text-center border">Details of the Incident</td>
        </tr>
        <tr>
            <td width="50%" class="text-center border">Incident Date and Time:
                {{ date_format(date_create($data->incidentDate), 'm/d/Y h:i:s A') }}
            </td>
            <td width="50%" class="text-center border">Location of Incident:
                {{ $data->incidentLocation }}
            </td>
        </tr>
        <tr>
            <td class="text-center border">Request:
                {{ $data->requestType }}
            </td>
            <td class="text-center border">Attachment:
                {{ $data->attachmentType }}
            </td>
        </tr>
    </table>
    <div class="mt-md font-bold uppercase">{{ $data->preparedBy }}</div>
    <div class="mt-xs text-xs">Name and Signature of Requester</div>
    <table class="w-full mb-sm" style="margin-top: 15px">
        <tr>
            <td class="text-center font-bold align-top" height="50px" width="50%">Noted By</td>
            <td class="text-center font-bold align-top" height="50px" width="50%">Approved By</td>
        </tr>
        <tr>
            <td class="text-center align-top" height="30px">
                <span class="font-bold uppercase">{{ $data->notedBy }}</span>
                <br />
                <span class="text-xs">{{ $data->notedPos }}</span>
            </td>
            <td class="text-center align-top" height="30px">
                <span class="font-bold uppercase">{{ $data->approvedBy }}</span>
                <br />
                <span class="text-xs">{{ $data->approvedPos }}</span>
            </td>
        </tr>
    </table>
</div>
