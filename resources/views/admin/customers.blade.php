@extends('layouts.admin')
@section('title', 'Customers')
@section('content')
<div id="admin-customers" data-init="initAdminCustomers"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminCustomers(); });</script>
@endsection
