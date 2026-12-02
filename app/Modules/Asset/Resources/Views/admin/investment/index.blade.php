@extends('admin::layouts.admin')

@section('main')
    <!-- Page content -->
    <div id="page-content">
        <!-- Statistics Widgets Header -->
        @include('admin::includes.header-section', ['name'   => 'Investment', 'extra' => $extra ])
        <!-- END Statistics Widgets Header -->

        <!-- Responsive Full Block -->
        <div class="row">
            @can(getPermissionKey($moduleKey, 'create', true))
                <div class="col-md-6">
                    <a href="{{ route($moduleKey . '.investment.create', [$assetId]) }}" class="btn btn-primary"><i
                            class="el-icon-plus"></i> Add Investment</a>
                </div>
            @endcan

        </div>
        <br>
        <div class="block">

            @include('admin::includes.success')

            <!-- Responsive Full Content -->
            @if(count($allData) == 0)
                <br><h3 class="text-center">@lang('Investment Not Found')</h3><br>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter table-striped">
                        <thead>
                        <tr>
                            <th> Payment Date</th>
                            <th> Status</th>
                            <th> Amount</th>
                            <th> Description</th>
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
                                <td>{{ $item->date }}</td>
                                <td>{{ $item->status }}</td>
                                <td>{{ number_format($item->amount,2,".",",") }}$</td>
                                <td>{{ $item->description }}</td>

                                <td class="text-center">
                                    @if($canView)
                                        @include('admin::includes.actions.view',['route' => route($moduleKey . '.investment.view',  [$assetId, $item->id, ])])
                                    @endif
                                    @if($canUpdate)
                                        @include('admin::includes.actions.edit',['route' => route($moduleKey . '.investment.edit',  [$assetId, $item->id, ])])
                                    @endif
                                    @if($canDelete)
                                        <delete-component
                                            :url="'{{ route($moduleKey . '.investment.delete', [$item->id ]) }}'"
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
    th, td{
        text-align: center !important;
    }
</style>
