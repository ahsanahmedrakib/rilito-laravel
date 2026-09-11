@extends('layouts.admin')
@section('title', 'Steadfasts')
@section('content')
<div id="admin-steadfasts" data-init="initAdminSteadfasts"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminSteadfasts(); });</script>
@endsection
