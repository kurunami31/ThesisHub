@php
// Default filter configuration
$filters = $filters ?? [];
$searchPlaceholder = $searchPlaceholder ?? 'Search...';
$searchValue = $searchValue ?? request('search');
$filterAction = $filterAction ?? request()->url();
$filterMethod = $filterMethod ?? 'GET';
$showClear = $showClear ?? true;
$clearUrl = $clearUrl ?? request()->url();
$columns = $columns ?? [];
@endphp

<form method="{{ $filterMethod }}" action="{{ $filterAction }}" class="table-filters p-4 border-b space-y-4" role="search" aria-label="Table filters">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        @if (!empty($columns['search']))
            <div class="{{ $columns['search']['col'] ?? 'lg:col-span-2' }}">
                <label for="{{ $columns['search']['id'] ?? 'search' }}" class="sr-only">{{ $columns['search']['label'] ?? 'Search' }}</label>
                <div class="relative">
                    <x-icon name="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted" :size="18" />
                    <input type="search"
                           id="{{ $columns['search']['id'] ?? 'search' }}"
                           name="{{ $columns['search']['name'] ?? 'search' }}"
                           class="input pl-10"
                           placeholder="{{ $searchPlaceholder }}"
                           value="{{ $searchValue }}">
                </div>
            </div>
        @endif

        @foreach ($filters as $key => $filter)
            <div class="{{ $filter['col'] ?? '' }}">
                <label for="{{ $filter['id'] ?? $key }}" class="sr-only">{{ $filter['label'] ?? ucfirst($key) }}</label>
                @if ($filter['type'] === 'select')
                    <select id="{{ $filter['id'] ?? $key }}" name="{{ $filter['name'] ?? $key }}" class="input">
                        <option value="">{{ $filter['placeholder'] ?? 'All ' . ucfirst($key) }}</option>
                        @foreach ($filter['options'] as $value => $label)
                            <option value="{{ $value }}" {{ request($filter['name'] ?? $key) === (string)$value ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                @elseif ($filter['type'] === 'date')
                    <input type="date"
                           id="{{ $filter['id'] ?? $key }}"
                           name="{{ $filter['name'] ?? $key }}"
                           class="input"
                           value="{{ request($filter['name'] ?? $key) }}">
                @elseif ($filter['type'] === 'number')
                    <input type="number"
                           id="{{ $filter['id'] ?? $key }}"
                           name="{{ $filter['name'] ?? $key }}"
                           class="input"
                           placeholder="{{ $filter['placeholder'] ?? '' }}"
                           value="{{ request($filter['name'] ?? $key) }}">
                @endif
            </div>
        @endforeach

        <div class="flex flex-wrap gap-2 lg:col-span-1">
            <button type="submit" class="btn btn--primary">{{ $filterButtonText ?? 'Filter' }}</button>
            @if ($showClear)
                <a href="{{ $clearUrl }}" class="btn btn--secondary">Clear</a>
            @endif
        </div>
    </div>

    @if (!empty($columns['advanced']) && $showAdvanced ?? false)
        <details class="table-filters__advanced">
            <summary class="text-sm text-muted cursor-pointer">Advanced filters</summary>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4 pt-4 border-t">
                @foreach ($columns['advanced'] as $key => $filter)
                    <div class="{{ $filter['col'] ?? '' }}">
                        <label for="{{ $filter['id'] ?? $key }}" class="label">{{ $filter['label'] ?? ucfirst($key) }}</label>
                        @if ($filter['type'] === 'select')
                            <select id="{{ $filter['id'] ?? $key }}" name="{{ $filter['name'] ?? $key }}" class="input">
                                <option value="">{{ $filter['placeholder'] ?? 'All' }}</option>
                                @foreach ($filter['options'] as $value => $label)
                                    <option value="{{ $value }}" {{ request($filter['name'] ?? $key) === (string)$value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        @elseif ($filter['type'] === 'date')
                            <input type="date"
                                   id="{{ $filter['id'] ?? $key }}"
                                   name="{{ $filter['name'] ?? $key }}"
                                   class="input"
                                   value="{{ request($filter['name'] ?? $key) }}">
                        @endif
                    </div>
                @endforeach
            </div>
        </details>
    @endif
</form>