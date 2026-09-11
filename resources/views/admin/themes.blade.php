@extends('layouts.admin')
@section('title', 'Themes')
@section('content')
<div id="admin-themes" data-init="initAdminThemes"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminThemes(); });</script>
@endsection
