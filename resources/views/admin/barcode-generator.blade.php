@extends('layouts.admin')
@section('title', 'Barcode Generator')
@section('content')
<div id="admin-barcode-generator" data-init="initAdminBarcodeGenerator"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminBarcodeGenerator(); });</script>
@endsection
