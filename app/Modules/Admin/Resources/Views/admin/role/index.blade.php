@extends('admin::layouts.admin')

@section('main')
    <!-- Page content -->
    <div id="page-content">
        <!-- Statistics Widgets Header -->
        @include('admin::includes.header-section', ['name'   => $trans_text['index'] ])
        <!-- END Statistics Widgets Header -->

        <!-- Responsive Full Block -->
        <div class="block">

        @include('admin::includes.success')

            <div class="row">
                @can(getPermissionKey($moduleKey, 'create', true))
                    <div class="col-md-6">
                        <a href="{{ route($baseRouteName . 'create_form') }}" class="btn btn-primary"><i class="fa fa-plus"></i>Create Role</a>
                    </div>
                @endcan

            </div>
            <br>

            <!-- Responsive Full Content -->
            @if(count($allData) == 0)
                <br><h3 class="text-center">@lang('Role Not Found')</h3><br>
            @else
                <div class="table-responsive table-roles">
                    <table class="table table-vcenter table-striped">
                        <thead>
                        <tr>
                            <th> {{ $trans_text['name'] }}</th>
                            <th>{{ $trans_text['permissions_name'] }}</th>
                            <th>{{ $trans_text['created_at'] }}</th>
                            <th width="10%" class="text-center">{{ $trans_text['actions'] }}</th>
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
                                <td>{{ $item->permissionsName }}</td>
                                <td>{{ $item->created_at->toDateString() }}</td>
                                <td class="text-center">

                                    @if($canUpdate)
                                        @include('admin::includes.actions.edit',['route' => route($baseRouteName . 'create_form', [ $item->id ])])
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

            @include('admin::includes.paginate', ['data' => $allData ])

            <br>
            <!-- END Responsive Full Content -->
        </div>
        <!-- END Responsive Full Block -->

        <form action="{{route($baseRouteName . 'delete', [''])}}" method="GET" class="delete-item">
        </form>

    </div>
    <!-- END Page Content -->
@endsection

<style>
    th, td{
        text-align: center !important;
    }
</style>
