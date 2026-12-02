@extends('admin::layouts.admin')

@section('main')
    <!-- Page content -->
    <div id="page-content">
        <!-- Statistics Widgets Header -->
        @include('admin::includes.header-section', ['name' => 'News Management'])
        <!-- END Statistics Widgets Header -->

        <!-- Responsive Full Block -->
        <div class="block">

            @include('admin::includes.success')

            <div class="row">
                @can(getPermissionKey($moduleKey, 'create', true))
                    <div class="col-md-6">
                        <a href="{{ route($baseRouteName . 'create_form') }}" class="btn btn-primary">
                            <i class="fa fa-plus"></i> Create News
                        </a>
                    </div>
                @endcan
            </div>
            <br>

            <div class="row">
                @if(\Auth::user()->getRolesNameAttribute() == 'administrator')
                    <admin-news-filter-component
                        :is-admin="{{ true }}">
                    </admin-news-filter-component>
                @elseif(\Auth::user()->getRolesNameAttribute() == 'developer')
                    <admin-news-filter-component
                        :is-developer="{{ true }}">
                    </admin-news-filter-component>
                @else
                    <admin-news-filter-component>
                    </admin-news-filter-component>
                @endif
            </div>
            <br>

            <!-- Responsive Full Content -->
            @if(count($allData) == 0)
                <br><h3 class="text-center">@lang('No News Found')</h3><br>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter table-striped">
                        <thead>
                        <tr>
                            <th>Thumbnail</th>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Assigned To</th>
                            <th>Investors</th>
                            <th width="15%" class="text-center">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php
                            $canView = Gate::check(getPermissionKey($moduleKey, 'view', true));
                            $canUpdate = Gate::check(getPermissionKey($moduleKey, 'update', true));
                            $canDelete = Gate::check(getPermissionKey($moduleKey, 'delete', true));
                        @endphp
                        @foreach($allData as $item)
                            <tr>
                                <td>
                                    @if($item->thumbnail)
                                        <image-modal thumbnail="{{ $item->thumbnail }}"
                                                   image-path="{{ $item->thumbnail }}"
                                                   :rounded="false"
                                                   :width="60"
                                                   :height="40"></image-modal>
                                    @else
                                        <div class="text-muted">No Image</div>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ \Illuminate\Support\Str::limit($item->title, 50) }}</strong>
                                    <br>
                                    <small class="text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($item->content), 100) }}</small>
                                </td>
                                <td>
                                    @if($item->status == 'published')
                                        <span class="badge badge-success">Published</span>
                                    @else
                                        <span class="badge badge-warning">Draft</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->manager)
                                        <span class="badge badge-primary">Manager</span><br>
                                        <small>{{ $item->manager->full_name ?? ($item->manager->name . ' ' . $item->manager->surname) }}</small>
                                    @elseif($item->developer)
                                        <span class="badge badge-info">Developer</span><br>
                                        <small>{{ $item->developer->name }}</small>
                                    @else
                                        <span class="text-muted">Not assigned</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->investors->count() > 0)
                                        <span class="badge badge-info">{{ $item->investors->count() }} investor(s)</span>
                                        <br>
                                        <small class="text-muted">
                                            {{ $item->investors->take(2)->pluck('full_name')->join(', ') }}
                                            @if($item->investors->count() > 2)
                                                <br>and {{ $item->investors->count() - 2 }} more...
                                            @endif
                                        </small>
                                    @else
                                        <span class="text-muted">No investors</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($canView)
                                        @include('admin::includes.actions.view', ['route' => route($baseRouteName . 'view', $item->id)])
                                    @endif

                                    @if($canUpdate)
                                        @include('admin::includes.actions.edit', ['route' => route($baseRouteName . 'edit', $item->id)])
                                    @endif

                                    @if($canDelete)
                                        <delete-component
                                            :url="'{{ route($baseRouteName . 'delete') }}'"
                                            :id="{{ $item->id }}"
                                        ></delete-component>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @include('admin::includes.paginate', ['data' => $allData])

            <br>
            <!-- END Responsive Full Content -->
        </div>
        <!-- END Responsive Full Block -->

        <form action="{{ route($baseRouteName . 'delete', ['']) }}" method="GET" class="delete-item">
        </form>

    </div>
    <!-- END Page Content -->
@endsection

<style>
    th, td {
        text-align: center !important;
    }
    td:nth-child(2) {
        text-align: left !important;
    }
    td:nth-child(4) {
        text-align: center !important;
    }
</style>
