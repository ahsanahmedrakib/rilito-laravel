@extends('layouts.admin')
@section('title', 'Live Chat')
@section('content')
<div id="admin-live-chat" data-init="initAdminLiveChat"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminLiveChat(); });</script>
@endsection
