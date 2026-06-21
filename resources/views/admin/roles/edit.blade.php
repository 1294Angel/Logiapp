@extends('layouts.admin')
@section('title', 'Edit Role: ' . $role->name)

@section('content')
<div class="space-y-4">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.roles.index') }}" class="hover:text-gray-700">Roles</a>
        <span>/</span>
        <span class="text-gray-900">{{ $role->name }}</span>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-6">Edit Role: {{ $role->name }}</h2>
        <form method="POST" action="{{ route('admin.roles.update', $role) }}">
            @csrf @method('PUT')
            @include('admin.roles._form')
        </form>
    </div>
</div>
@endsection
