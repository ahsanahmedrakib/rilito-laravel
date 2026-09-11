@extends('layouts.admin')
@section('title', 'Custom CSS')
@section('content')
<div id="admin-custom-css" data-init="initAdminCustomCss"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminCustomCss(); });</script>
@endsection
