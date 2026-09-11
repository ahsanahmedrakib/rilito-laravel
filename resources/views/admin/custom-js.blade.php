@extends('layouts.admin')
@section('title', 'Custom JS')
@section('content')
<div id="admin-custom-js" data-init="initAdminCustomJs"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminCustomJs(); });</script>
@endsection
