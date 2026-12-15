@php
    $isFolder = $node->is_header || $node->childrenRecursive->isNotEmpty();
    $categoryColors = [
        'asset' => 'bg-emerald-100 text-emerald-800',
        'liability' => 'bg-amber-100 text-amber-800',
        'equity' => 'bg-sky-100 text-sky-800',
        'revenue' => 'bg-indigo-100 text-indigo-800',
        'expense' => 'bg-rose-100 text-rose-800',
    ];
    $badgeClass = $categoryColors[$node->category] ?? 'bg-slate-100 text-slate-700';
@endphp

@if ($isFolder)
    <div x-data="{ open: {{ $depth === 0 ? 'true' : 'false' }} }"
         class="{{ $depth === 0 ? 'bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden' : 'ml-3 sm:ml-6 mt-2 border-l-2 border-slate-200 pl-3' }}">
        <div class="flex items-center justify-between gap-2 {{ $depth === 0 ? 'px-4 py-3.5 bg-slate-50/80 hover:bg-slate-100/70' : 'py-2 px-3 rounded-xl hover:bg-slate-50' }} cursor-pointer transition"
             @click="open = !open">
            <div class="flex items-center gap-2.5 min-w-0">
                <x-icon name="chevron-right" class="w-4 h-4 text-slate-400 transition-transform duration-150 shrink-0" ::class="open ? 'rotate-90' : ''" />
                <x-icon name="folder" class="w-4 h-4 text-emerald-600 shrink-0" />
                <span class="font-mono text-xs text-slate-500">{{ $node->code }}</span>
                <span class="font-bold text-slate-900 truncate">{{ $node->name }}</span>
                @if ($depth === 0)
                    <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClass }}">
                        {{ ucfirst($node->category) }}
                    </span>
                @endif
            </div>
            <div class="flex items-center gap-2 shrink-0" @click.stop>
                <button type="button" title="Tambah Sub-Akun"
                        @click="$dispatch('open-add-coa', { parentId: '{{ $node->id }}' })"
                        class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 transition shrink-0">
                    <x-icon name="plus" class="w-4 h-4" />
                </button>
            </div>
        </div>

        <div x-show="open" x-cloak class="{{ $depth === 0 ? 'p-3 sm:p-4 space-y-1.5' : 'space-y-1 pt-1' }}">
            @forelse ($node->childrenRecursive as $child)
                @include('master.coa._node', ['node' => $child, 'depth' => $depth + 1])
            @empty
                <div class="text-xs text-slate-400 italic pl-8 py-1">Belum ada akun di dalam folder ini.</div>
            @endforelse
        </div>
    </div>
@else
    <div class="ml-3 sm:ml-6 flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl border border-slate-100 bg-white hover:border-emerald-200 hover:bg-emerald-50/30 transition">
        <div class="flex items-center gap-2.5 min-w-0">
            <x-icon name="file-text" class="w-4 h-4 text-slate-400 shrink-0" />
            <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $node->code }}</span>
            <span class="text-sm font-medium text-slate-800 truncate {{ ! $node->is_active ? 'line-through text-slate-400' : '' }}">{{ $node->name }}</span>
            @if ($node->is_system)
                <span class="hidden sm:inline-block text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">Bawaan</span>
            @endif
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" title="Edit Akun"
                    @click="$dispatch('open-edit-coa', { id: {{ $node->id }}, code: @js($node->code), name: @js($node->name), active: {{ $node->is_active ? 'true' : 'false' }}, system: {{ $node->is_system ? 'true' : 'false' }} })"
                    class="w-8 h-8 rounded-lg text-slate-600 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                <x-icon name="pencil" class="w-4 h-4" />
            </button>
            @if (! $node->is_system)
                <form method="POST" action="{{ route('coa.destroy', $node) }}" onsubmit="return confirm('Hapus akun {{ $node->name }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" title="Hapus Akun" class="w-8 h-8 rounded-lg text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center shrink-0">
                        <x-icon name="trash" class="w-4 h-4" />
                    </button>
                </form>
            @endif
        </div>
    </div>
@endif
