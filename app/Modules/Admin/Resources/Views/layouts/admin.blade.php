@extends('admin::layouts.layout')
<?php
$user = auth('investor')->user();

if (!$user) {
    $user = auth('admin')->user();
}
if (!$user) {
    $user = auth('developer')->user();
}
?>
@section('content')
    @include('admin::includes.actions.icon-sprite')
    <div id="admin">
        <div id="page-wrapper">
            <div id="page-container" class="sidebar-partial sidebar-visible-lg sidebar-no-animations">

                <!-- Main Sidebar -->
                <div id="sidebar" style="background-image: url('{{ config('admin.sidebar_background') }}')">
                    <!-- Wrapper for scrolling functionality -->
                    <div id="sidebar-scroll">
                        <!-- Sidebar Content -->
                        <div class="sidebar-content">
                            <!-- Brand -->
                            <a href="" class="sidebar-brand">
                                <img class="sidebar-logo" src="{{ config('admin.sidebar_logo') }}">
                            </a>
                            <!-- END Brand -->

                            <!-- User Info -->
                            <div class="sidebar-section sidebar-user clearfix sidebar-nav-mini-hide">
                                <div class="sidebar-user-avatar">
                                    @if(\Auth::guard('investor')->check())
                                        @if(!$user->is_demo)
                                            <a href="{{ route('investor.profile.index') }}">
                                                @if($user->profile_picture)
                                                    <img src="{{ $user->profile_picture }}" alt="avatar">
                                                @else
                                                    <img src="{{ config('admin.user_avatar') }}" alt="avatar">
                                                @endif
                                            </a>
                                        @else
                                            <span>
                                                @if($user->profile_picture)
                                                    <img src="{{ $user->profile_picture }}" alt="avatar">
                                                @else
                                                    <img src="{{ config('admin.user_avatar') }}" alt="avatar">
                                                @endif
                                            </span>
                                        @endif
                                    @elseif(\Auth::guard('developer')->check())
                                        @if($user->logo)
                                            <img src="{{ $user->logo }}" alt="avatar">
                                        @else
                                            <img src="{{ config('admin.user_avatar') }}" alt="avatar">
                                        @endif
                                    @else
                                        <a href="{{ route('admin.profile.index') }}">
                                            @if(isset($user->profile_picture))
                                                <img src="{{ $user->profile_picture }}" alt="avatar">
                                            @else
                                                <img src="{{ config('admin.user_avatar') }}" alt="avatar">
                                            @endif
                                        </a>
                                    @endif
                                </div>
                                <div class="sidebar-user-name">{{ $user->name }}</div>
                                <div class="sidebar-user-links">
                                    @if(!Auth::guard('developer')->check())
                                        @if(\Auth::guard('investor')->check())
                                            @if(!$user->is_demo)
                                                <a href="{{ route('investor.profile.index') }}" data-toggle="tooltip"
                                                   data-placement="bottom" title="Profile">
                                                    <i class="el-icon-user"></i>
                                                </a>
                                            @endif
                                        @else
                                            <a href="{{ route('admin.profile.index') }}" data-toggle="tooltip"
                                               data-placement="bottom" title="Profile">
                                                <i class="el-icon-user"></i>
                                            </a>
                                        @endif
                                    @endif
                                    @if(\Auth::guard('admin')->check())
                                        <a href="{{ route('admin.logout') }}" class="logout-link" data-toggle="tooltip"
                                           data-placement="bottom" title="Log Out">
                                            <i class="el-icon-switch-button"></i>
                                        </a>
                                    @elseif(\Auth::guard('investor')->check() || Auth::guard('developer')->check())
                                        <a href="{{ route('investor.logout') }}" class="logout-link"
                                           data-toggle="tooltip" data-placement="bottom" title="Log Out">
                                            <i class="el-icon-switch-button"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                            <!-- END User Info -->

                            @include('admin::partials.layout.aside')

                            <!-- END Sidebar Navigation -->
                        </div>
                        <!-- END Sidebar Content -->
                    </div>
                    <!-- END Wrapper for scrolling functionality -->
                </div>
                <!-- END Main Sidebar -->

                <!-- Main Container -->
                <div id="main-container">
                    <header class="navbar navbar-inverse">
                        <!-- Left Header Navigation -->
                        <ul class="nav navbar-nav-custom">
                            <!-- Main Sidebar Toggle Button -->
                            <li>
                                <a href="javascript:void(0)" onclick="toggleClass();this.blur();">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                         xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12 4.5H3" stroke="white" stroke-width="1.5" stroke-linecap="round"
                                              stroke-linejoin="round"/>
                                        <path d="M12 9.5H3" stroke="white" stroke-width="1.5" stroke-linecap="round"
                                              stroke-linejoin="round"/>
                                        <path d="M21 14.5H3" stroke="white" stroke-width="1.5" stroke-linecap="round"
                                              stroke-linejoin="round"/>
                                        <path d="M21 19.5H3" stroke="white" stroke-width="1.5" stroke-linecap="round"
                                              stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            </li>
                            <!-- END Main Sidebar Toggle Button -->
                        </ul>
                        <!-- END Left Header Navigation -->

                        @if(!Auth::guard('developer')->check())
                            <!-- Right Header Navigation -->
                            <ul class="nav navbar-nav-custom pull-right">
                                <!-- User Dropdown -->
                                <li>
                                    <div id="header">
                                        @include('asset::admin.notifications.reminders')
                                        @include('asset::admin.notifications.rentals')
                                        @include('asset::admin.notifications.payments')
                                        @include('asset::admin.comment.unread')
                                    </div>
                                </li>
                                <!-- END User Dropdown -->
                            </ul>
                        @endif
                        <!-- END Right Header Navigation -->
                    </header>
                    <!-- END Header -->

                    <div class="admin">
                        @yield('main')
                    </div>
                </div>
                <!-- END Main Container -->
            </div>
            <!-- END Page Container -->
        </div>
        <!-- END Page Wrapper -->
    </div>
@endsection

<script>
    function toggleClass() {
        var element = document.getElementById("sidebar");
        element.classList.toggle("sidebar-show");
    }

    function closeSidebar() {
        var element = document.getElementById("sidebar");
        element.classList.remove("sidebar-show");
    }

    // Close sidebar when clicking outside of it
    document.addEventListener('click', function (event) {
        var sidebar = document.getElementById("sidebar");
        var toggleBtn = document.querySelector('[onclick="toggleClass();this.blur();"]');
        if (sidebar.classList.contains("sidebar-show")
            && !sidebar.contains(event.target)
            && (!toggleBtn || !toggleBtn.contains(event.target))) {
            sidebar.classList.remove("sidebar-show");
        }
    });
</script>
