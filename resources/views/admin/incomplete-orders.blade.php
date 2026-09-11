@extends('layouts.admin')
@section('title', 'Incomplete Orders')
@section('content')
<div id="admin-incomplete-orders" data-init="initAdminIncompleteOrders"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminIncompleteOrders(); });</script>
@endsection
