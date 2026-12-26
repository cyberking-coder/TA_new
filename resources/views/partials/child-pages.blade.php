{{-- Sub-pages added in the admin under this page (Parent page = this page). --}}
@if ($children->isNotEmpty())
    <section class="frame child-pages" aria-labelledby="child-pages-title">
        <h2 id="child-pages-title">More in {{ $page->menu_label ?: $page->title }}</h2>
        <ul>
            @foreach ($children as $c)
                <li>
                    <a href="{{ url('/pages/'.$c->slug) }}">
                        <span>{{ $c->menu_label ?: $c->title }}
                            @if ($c->new_until && $c->new_until->isFuture())<span class="nav-new" aria-label="New"><i>N</i><i>E</i><i>W</i></span>@endif
                        </span>
                        <span aria-hidden="true">→</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
