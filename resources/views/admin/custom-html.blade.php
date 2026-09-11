@extends('layouts.admin')
@section('title', 'Custom HTML')
@section('content')
<div id="admin-custom-html" data-init="initAdminCustomHtml"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminCustomHtml(); });</script>
@endsection
