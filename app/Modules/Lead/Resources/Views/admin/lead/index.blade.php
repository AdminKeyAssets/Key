@extends('admin::layouts.admin')

@section('main')
    <!-- Page content -->
    <div id="page-content">
        <!-- Statistics Widgets Header -->
        @include('admin::includes.header-section', ['name'   => 'Leads' ])
        <!-- END Statistics Widgets Header -->

        <!-- Responsive Full Block -->
        <div class="row">
            @can(getPermissionKey($moduleKey, 'create', true))
                <div class="col-md-4">
                    <a href="{{ route($moduleKey . '.create') }}" class="btn btn-primary"><i
                            class="el-icon-plus"></i> Add Lead</a>
                </div>
            @endcan

            <div class="export-row">
                @can(getPermissionKey($moduleKey, 'export', false))
                    <leads-export-component>
                    </leads-export-component>
                @endcan
                @can(getPermissionKey($moduleKey, 'import', false))
                    <leads-import-component>
                    </leads-import-component>

                    <leads-import-status-component>
                    </leads-import-status-component>

                    <leads-import-manager-component>
                    </leads-import-manager-component>
                @endcan
            </div>
        </div>
        <br>

        <div class="row">
            @if(\Auth::user()->getRolesNameAttribute() == 'administrator')
                <lead-filter-component
                    :is-admin="{{true}}">
                </lead-filter-component>
            @else
                <lead-filter-component>
                </lead-filter-component>
            @endif
        </div>
        <br>


        <div class="block">

            @include('admin::includes.success')

            <!-- Responsive Full Content -->
            @if(count($allData) == 0)
                <br><h3 class="text-center">@lang('Leads Not Found')</h3><br>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter table-striped">
                        <thead>
                        <tr>
                            <th> Name</th>
                            <th> Surname</th>
                            <th> Email</th>
                            <th> Cell</th>
                            @if(auth()->user()->getRolesNameAttribute() == 'administrator')
                                <th> Sales Manager</th>
                            @endif
                            <th> Status</th>
                            <th> Created At</th>
                            <th> Marketing Channel</th>
                            <th width="10%" class="text-center">@lang('Action')</th>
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
                                    <a href="{{route($moduleKey . '.view', [ $item->id ])}}">
                                        {{ $item->name }}
                                    </a>
                                </td>
                                <td>
                                    <a href="{{route($moduleKey . '.view', [ $item->id ])}}">
                                        {{ $item->surname }}
                                    </a>
                                </td>
                                <td>{{ $item->email }}</td>
                                <td>{{ $item->prefix }}{{ $item->phone }}</td>
                                @if(auth()->user()->getRolesNameAttribute() == 'administrator')
                                    <td>
                                        <update-lead-manager
                                            :manager-name="'{{ $item->manager_name && $item->manager_surname ? $item->manager_name . ' ' . $item->manager_surname : 'Assign Manager' }}'"
                                            :lead-id="{{ $item->id }}">
                                        </update-lead-manager>
                                    </td>
                                @endif
                                <td>
                                    <update-lead-status
                                        :lead-id="{{ $item->id }}"
                                        status="{{ $item->status }}">
                                    </update-lead-status>
                                </td>
                                <td>{{ $item->created_at->toDateString() }}</td>
                                <td>{{ $item->marketing_channel }}</td>

                                <td class="text-center">
                                    @if($canView)
                                        @include('admin::includes.actions.view',['route' => route($moduleKey . '.view',  [$item->id, ])])
                                    @endif
                                    @if($canUpdate)
                                        @include('admin::includes.actions.edit',['route' => route($moduleKey . '.edit',  [$item->id, ])])
                                    @endif
                                    @if($canDelete)
                                        <delete-component
                                            :url="'{{ route($moduleKey . '.delete', [$item->id ]) }}'"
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

            @include('admin::includes.paginate', ['data' => $allData ])

            <br>
            <!-- END Responsive Full Content -->
        </div>
        <!-- END Responsive Full Block -->

    </div>
    <!-- END Page Content -->
@endsection

<style>
    th, td {
        text-align: center !important;
    }
</style>
