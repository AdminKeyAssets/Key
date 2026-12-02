@php($newsEnabled = \App\Modules\Admin\Models\Setting::isEnabled('news'))
<ul class="sidebar-nav">
    @can ( getPermissionKey('user', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'admin.user.') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('admin.user.index')}}"><i class="el-icon-user sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Users</span></a>
        </li>
    @endif

    @can ( getPermissionKey('role', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'admin.role.') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('admin.role.index')}}"><i class="el-icon-thumb sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Roles</span></a>
        </li>
    @endif

    @can ( getPermissionKey('investor', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'admin.investor.') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('admin.investor.index')}}"><i class="el-icon-user sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Investors</span></a>
        </li>
    @endif

    @can ( getPermissionKey('developer', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'admin.developer.') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('admin.developer.index')}}"><i class="el-icon-user-solid sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Developers</span></a>
        </li>
    @endif

    @can ( getPermissionKey('asset', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'asset.index') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('asset.index')}}"><i class="el-icon-house sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Assets</span></a>
        </li>
    @endif

    @can ( getPermissionKey('revenue', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'asset.revenue.index') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('asset.revenue.index')}}"><i class="el-icon-house sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Revenues</span></a>
        </li>
    @endif

    @if(Auth::guard('investor')->check() || Auth::guard('developer')->check())
        <li
            {!! strpos(request()->route()->getName(), 'asset.myassets') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('asset.myassets')}}"><i class="el-icon-house sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Assets</span></a>
        </li>
        @if(Auth::guard('investor')->check())
            <li
                {!! strpos(request()->route()->getName(), 'asset.revenue.investor') !== false ? ' class="active"' : '' !!}>
                <a href="{{route('asset.revenue.investor')}}"><i class="el-icon-house sidebar-nav-icon"></i>
                    <span class="sidebar-nav-mini-hide">Revenues</span></a>
            </li>
            @if($newsEnabled)
            <li class="news-menu-item {{ strpos(request()->route()->getName(), 'investor.news.') !== false ? 'active' : '' }}">
                <a href="{{route('investor.news.index')}}">
                    <i class="el-icon-news sidebar-nav-icon"></i>
                    <span class="sidebar-nav-mini-hide">News</span>
                    @if(Auth::guard('investor')->check())
                        <investor-news-notification></investor-news-notification>
                    @endif
                </a>
            </li>
            @endif
        @endif
            @if(Auth::guard('developer')->check())
                <li
                    {!! strpos(request()->route()->getName(), 'assets.developer.managers') !== false ? ' class="active"' : '' !!}>
                    <a href="{{route('assets.developer.managers')}}"><i class="el-icon-s-custom sidebar-nav-icon"></i>
                        <span class="sidebar-nav-mini-hide">Managers</span></a>
                </li>
                @if($newsEnabled)
                <li
                    {!! strpos(request()->route()->getName(), 'developer.news.') !== false ? ' class="active"' : '' !!}>
                    <a href="{{route('developer.news.index')}}"><i class="el-icon-news sidebar-nav-icon"></i>
                        <span class="sidebar-nav-mini-hide">News</span></a>
                </li>
                @endif
            @endif
    @endif

    @can ( getPermissionKey('lead', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'lead.index') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('lead.index')}}"><i class="el-icon-attract sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Leads</span></a>
        </li>
    @endif

    @can ( getPermissionKey('sale', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'sale.index') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('sale.index')}}"><i class="el-icon-odometer sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Sales</span></a>
        </li>
    @endif

    @can ( getPermissionKey('template', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'admin.template.') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('template.index')}}"><i class="el-icon-user sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Email Templates</span></a>
        </li>
    @endif

    @if($newsEnabled)
    @can ( getPermissionKey('news', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'admin.news.') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('admin.news.index')}}"><i class="el-icon-news sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">News</span></a>
        </li>
    @endif
    @endif

    @can ( getPermissionKey('setting', 'index', true))
        <li
            {!! strpos(request()->route()->getName(), 'admin.setting.') !== false ? ' class="active"' : '' !!}>
            <a href="{{route('admin.setting.index')}}"><i class="el-icon-setting sidebar-nav-icon"></i>
                <span class="sidebar-nav-mini-hide">Settings</span></a>
        </li>
    @endif
</ul>
