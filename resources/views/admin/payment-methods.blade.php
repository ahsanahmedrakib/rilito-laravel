@extends('layouts.admin')
@section('title', 'Payment Methods')
@section('content')
<div id="admin-payment-methods" data-init="initAdminPaymentMethods"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminPaymentMethods(); });</script>
@endsection
