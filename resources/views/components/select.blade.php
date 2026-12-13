@props(['disabled' => false])

<select @disabled($disabled)
    {{ $attributes->merge(['class' => 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm w-full text-sm']) }}>
    {{ $slot }}
</select>
