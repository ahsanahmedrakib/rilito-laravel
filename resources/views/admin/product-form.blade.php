@extends('layouts.admin')
@section('title', 'Manage Product')
@section('content')
<div class="max-w-3xl">
    <a href="/admin/products" class="text-xs font-bold text-ink-400 hover:text-brand-600">← Back to products</a>
    <h2 class="font-display text-2xl font-black tracking-tight mt-4">Product</h2>

    <div class="mt-6 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        @include('admin.partials.product-form-fields')
    </div>
</div>
@endsection
