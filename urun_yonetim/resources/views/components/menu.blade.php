@php
    use App\Services\MenuService;
    $menuItems = MenuService::generateMenuFromFiles();
@endphp

<ul class="navbar-nav ms-auto">
    @foreach($menuItems as $item)
        @if(count($item['children']) > 0)
            <!-- Dropdown menü -->
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                    @if(isset($item['icon']) && $item['icon'])
                        <i class="{{ $item['icon'] }}"></i>
                    @endif
                    {{ $item['name'] }}
                </a>
                <ul class="dropdown-menu">
                    @foreach($item['children'] as $child)
                        <li>
                            <a class="dropdown-item" href="javascript:void(0)" 
                               onclick="window.livewire.emit('loadPage', '{{ trim($child['url'], '/') }}')">
                                {{ $child['name'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </li>
        @else
            <!-- Normal menü öğesi -->
            <li class="nav-item">
                <a class="nav-link" href="javascript:void(0)" 
                   onclick="window.livewire.emit('loadPage', '{{ $item['url'] === '/' ? 'anasayfa' : trim($item['url'], '/') }}')">
                    @if(isset($item['icon']) && $item['icon'])
                        <i class="{{ $item['icon'] }}"></i>
                    @endif
                    {{ $item['name'] }}
                </a>
            </li>
        @endif
    @endforeach
</ul>