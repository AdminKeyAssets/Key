@extends('admin::layouts.admin')

@section('main')
    <div id="page-content">
        @include('admin::includes.header-section', ['name' => 'Settings'])

        <div class="row">
            <div class="col-xs-12">
                <admin-settings-form
                    :data-route="'{{ route('admin.setting.data') }}'"
                    :save-route="'{{ route('admin.setting.save') }}'">
                </admin-settings-form>
            </div>
        </div>
    </div>
@endsection
