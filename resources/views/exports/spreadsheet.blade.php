{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
{!! '<'.'?mso-application progid="Excel.Sheet"?'.'>' !!}
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
<Worksheet ss:Name="{{ $sheet }}"><Table>
<Row>@foreach ($header as $h)<Cell><Data ss:Type="String">{{ $h }}</Data></Cell>@endforeach</Row>
@foreach ($rows as $row)
<Row>@foreach ($row as $v)<Cell><Data ss:Type="String">{{ $v }}</Data></Cell>@endforeach</Row>
@endforeach
</Table></Worksheet>
</Workbook>
