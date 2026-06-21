@extends('layouts.admin')
@section('title', 'Create Group')

@section('content')
<div class="space-y-4">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.groups.index') }}" class="hover:text-gray-700">Groups</a>
        <span>/</span>
        <span class="text-gray-900">New Group</span>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-6 max-w-xl">
        <h2 class="text-lg font-semibold text-gray-900 mb-6">Create New Group</h2>
        <form method="POST" action="{{ route('admin.groups.store') }}">
            @csrf
            @include('admin.groups._form')
        </form>
    </div>
</div>
@endsection
