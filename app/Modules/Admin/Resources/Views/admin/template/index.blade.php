@extends('admin::layouts.admin')

@section('main')
    <!-- Page content -->
    <div id="page-content">
        <!-- Statistics Widgets Header -->
        @include('admin::includes.header-section', ['name'   => 'Email Templates' ])
        <!-- END Statistics Widgets Header -->

        <!-- Responsive Full Block -->
        <div class="row">
            @can(getPermissionKey($moduleKey, 'create', true))
                <div class="col-md-6">
                    <a href="{{ route($moduleKey . '.create') }}" class="btn btn-primary"><i
                            class="el-icon-plus"></i> Add Template</a>
                </div>
            @endcan

        </div>
        <br>

        <div class="block">

            @include('admin::includes.success')

            <!-- Responsive Full Content -->
            @if(count($allData) == 0)
                <br><h3 class="text-center">@lang('Email Templates Not Found')</h3><br>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter table-striped">
                        <thead>
                        <tr>
                            <th> Name</th>
                            <th width="10%" class="text-center">@lang('Action')</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php
                            $canUpdate = Gate::check(getPermissionKey($moduleKey, 'update', true));
                            $canDelete = Gate::check(getPermissionKey($moduleKey, 'delete', true));
                        @endphp
                        @foreach($allData as $item)
                            <tr>
                                <td>{{ $item->name }}</td>

                                <td class="text-center">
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
