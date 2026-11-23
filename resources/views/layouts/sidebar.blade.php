<aside id="sidebar" class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" aria-label="Menu principal">
    <div class="sidebar-inner">
        <div class="d-flex align-items-center justify-content-between">
            <x-brand :href="route('dashboard')" />
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Fermer le menu"></button>
        </div>
        <nav>
            @foreach (config('navigation') as $group => $items)
                <div class="sidebar-title">{{ $group }}</div>
                <ul class="nav flex-column gap-1">
                    @foreach ($items as $item)
                        <li>
                            @if ($item['route'])
                                @php($active = request()->routeIs($item['active'] ?? $item['route']))
                                <a href="{{ route($item['route']) }}" @class(['nav-link', 'active' => $active]) @if ($active) aria-current="page" @endif>
                                    <i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
                                </a>
                            @else
                                <span class="nav-link disabled" aria-disabled="true">
                                    <i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
                                    <span class="soon">Bientôt</span>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
    </div>
</aside>
