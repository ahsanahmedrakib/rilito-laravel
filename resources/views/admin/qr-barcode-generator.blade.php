@extends('layouts.admin')
@section('title', 'QR Barcode Generator')
@section('content')
<div id="admin-qr-barcode-generator" data-init="initAdminQrBarcodeGenerator"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminQrBarcodeGenerator(); });</script>
@endsection
