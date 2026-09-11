@extends('layouts.admin')
@section('title', 'Plugins Installed')
@section('content')
<div id="admin-plugins-installed" data-init="initAdminPluginsInstalled"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminPluginsInstalled(); });</script>
@endsection
