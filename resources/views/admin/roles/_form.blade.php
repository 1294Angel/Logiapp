<div class="space-y-6 max-w-2xl">

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Role Name</label>
        <input type="text" name="name" value="{{ old('name', $role->name ?? '') }}"
               class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('name') border-red-400 @enderror"
               required>
        @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-3">Permissions</label>
        <div class="space-y-4">
            @foreach($permissionGroups as $group => $permissions)
            <div class="bg-gray-50 rounded border border-gray-200 p-4">
                <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">{{ $group }}</div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach($permissions as $permission)
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="permissions[]" value="{{ $permission }}"
                               {{ $rolePermissions->contains($permission) ? 'checked' : '' }}
                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        {{ $permission }}
                    </label>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
        @error('permissions.*')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
    </div>

    <div class="bg-amber-50 border border-amber-200 rounded p-4">
        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="exclude_from_sort" value="1"
                   {{ old('exclude_from_sort', $role->exclude_from_sort ?? false) ? 'checked' : '' }}
                   class="mt-0.5 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
            <div>
                <span class="text-sm font-medium text-gray-800">Skip when sorting users into cars</span>
                <p class="text-xs text-gray-500 mt-0.5">Users with this role will never appear as drivers or passengers in the sort engine.</p>
            </div>
        </label>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded hover:bg-indigo-700 transition">
            Save Role
        </button>
        <a href="{{ route('admin.roles.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
    </div>

</div>
