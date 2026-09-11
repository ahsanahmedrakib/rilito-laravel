@extends('layouts.admin')
@section('title', 'WhatsApp Button')
@section('content')
<div id="admin-whatsapp-button" data-init="initAdminWhatsappButton"></div>
<script>document.addEventListener('DOMContentLoaded', function() { initAdminWhatsappButton(); });</script>
@endsection
