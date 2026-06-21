<div class="space-y-5" x-data="{ driving: {{ old('willing_to_drive', $user->willing_to_drive ?? false) ? 'true' : 'false' }} }">

    <div class="grid grid-cols-2 gap-5">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
            <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}"
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('name') border-red-400 @enderror" required>
            @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}"
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('email') border-red-400 @enderror" required>
            @error('email')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    @isset($isCreate)
    <div class="grid grid-cols-2 gap-5">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <input type="password" name="password"
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('password') border-red-400 @enderror" required>
            @error('password')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
            <input type="password" name="password_confirmation"
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" required>
        </div>
    </div>
    @endisset

    <div class="grid grid-cols-2 gap-5">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Group</label>
            <select name="group_id" class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('group_id') border-red-400 @enderror">
                <option value="">— No Group (Admin/Super Admin) —</option>
                @foreach($groups as $group)
                <option value="{{ $group->id }}" {{ old('group_id', $user->group_id ?? '') == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>
                @endforeach
            </select>
            @error('group_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
            <select name="role" class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('role') border-red-400 @enderror" required>
                <option value="">— Select Role —</option>
                @foreach($roles as $role)
                <option value="{{ $role->name }}" {{ old('role', $currentRole ?? '') === $role->name ? 'selected' : '' }}>{{ $role->name }}</option>
                @endforeach
            </select>
            @error('role')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="border-t border-gray-100 pt-5 space-y-4">
        <h3 class="text-sm font-semibold text-gray-700">Driving Details</h3>

        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
            <input type="hidden" name="willing_to_drive" value="0">
            <input type="checkbox" name="willing_to_drive" value="1"
                   x-model="driving"
                   {{ old('willing_to_drive', $user->willing_to_drive ?? false) ? 'checked' : '' }}
                   class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
            Willing to drive
        </label>

        <div x-show="driving" class="grid grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Car Seats (passengers)</label>
                <input type="number" name="car_seats" value="{{ old('car_seats', $user->car_seats ?? '') }}" min="1" max="9"
                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('car_seats') border-red-400 @enderror">
                @error('car_seats')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Average MPG</label>
                <input type="number" name="mpg" value="{{ old('mpg', $user->mpg ?? '') }}" min="10" max="150" step="0.1"
                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('mpg') border-red-400 @enderror">
                @error('mpg')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    @isset($user)
    <div>
        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1"
                   {{ old('is_active', $user->is_active) ? 'checked' : '' }}
                   class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
            Active
        </label>
    </div>
    @endisset

    <div class="flex items-center gap-3 pt-2">
        <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded hover:bg-indigo-700 transition">
            Save User
        </button>
        <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
    </div>

</div>
