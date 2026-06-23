<nav class="navbar">
    <div class="navbar-inner">
        <a href="{{ route('welcome') }}" class="nav-logo">
            <div class="nav-logo-mark">
                <img src="{{ asset('images/herb_logo.png') }}" alt="HerbGuard" style="width:18px; height:18px; border-radius:50%; object-fit:contain;">
            </div>
            <span class="nav-logo-name">HerbGuard</span>
        </a>

        <div class="nav-actions">
            @auth
                <a href="{{ route(auth()->user()->homeRoute()) }}" class="btn-fill">Open app</a>
            @else
                <a href="{{ route('login') }}" class="btn-ghost">Sign in</a>
                <a href="{{ route('register') }}" class="btn-fill">Get started</a>
            @endauth
        </div>
    </div>
</nav>
