@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full bg-gray-800 border border-white/10 text-white placeholder-gray-500 focus:border-amber-500 focus:ring-amber-500 rounded-lg shadow-sm text-sm px-3 py-2.5']) }}>
