<div class="space-y-5">

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
        <input type="text" name="name" id="group-name" value="{{ old('name', $group->name ?? '') }}"
               class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('name') border-red-400 @enderror"
               required>
        @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
        <p class="text-xs text-gray-400 mt-1">Slug: <span id="slug-preview" class="font-mono">{{ old('name') ? \Illuminate\Support\Str::slug(old('name')) : ($group->slug ?? '') }}</span></p>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Description <span class="text-gray-400 font-normal">(optional)</span></label>
        <textarea name="description" rows="3"
                  class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('description') border-red-400 @enderror">{{ old('description', $group->description ?? '') }}</textarea>
        @error('description')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1"
                   {{ old('is_active', $group->is_active ?? true) ? 'checked' : '' }}
                   class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
            Active
        </label>
    </div>

    <div class="flex items-center gap-3 pt-2">
        <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded hover:bg-indigo-700 transition">
            Save Group
        </button>
        <a href="{{ route('admin.groups.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
    </div>

</div>

<script>
    document.getElementById('group-name')?.addEventListener('input', function() {
        document.getElementById('slug-preview').textContent = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    });
</script>
