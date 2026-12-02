<?php

namespace App\Modules\Asset\Http\Controllers;

use App\Utilities\PublicUploads;
use App\Modules\Admin\Http\Controllers\BaseController;
use App\Modules\Asset\Http\Controllers\Concerns\LocksAsset;
use App\Modules\Admin\Models\User\Investor;
use App\Modules\Asset\Http\Requests\InvestmentRequest;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\CurrentValue;
use App\Modules\Asset\Models\Investment;
use App\Utilities\ServiceResponse;
use DB;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Exception;

class InvestmentController extends BaseController
{
    use LocksAsset;


    /**
     * @var string
     */
    protected $baseModuleName = 'asset::';
    /**
     * @var string
     */
    public $viewFolderName = 'investment';

    public $baseName = 'investment.';

    public function __construct()
    {
        parent::__construct();
        $this->baseData['moduleKey'] = 'asset';
        $this->baseData['baseRouteName'] = $this->baseData['baseRouteName'] . '.' . $this->baseData['moduleKey'] . '.';
    }

    /**
     * @param Request $request
     * @return Application|Factory|View
     */
    public function index(Request $request, $assetId)
    {
        $this->baseData['allData'] = Investment::where('asset_id', $assetId)->orderByDesc('id')->paginate(25);
        $this->baseData['assetId'] = $assetId;

        $asset = Asset::where('id', $assetId)->first();
//        $investor = Investor::where('id', $asset->investor_id)->first();
        $investors = $asset->investors;
        $investorNames = [];
        foreach ($investors as $investor) {
            $investorNames[] = $investor->name . ' ' . $investor->surname;
        }
        $investorNames = implode(' / ', $investorNames);
        $this->baseData['extra'] = [
            'asset_name' => $asset->project_name,
            'asset_route' => route('asset.view', [$asset->id]),
            'investor_name' => $investorNames,
        ];

        return view($this->baseModuleName . $this->baseAdminViewName . $this->viewFolderName . '.index', $this->baseData);
    }

    /**
     * @param $assetId
     * @return Application|Factory|View
     */
    public function create($assetId)
    {
        $this->baseData['assetId'] = $assetId;

        $asset = Asset::where('id', $assetId)->first();
//        $investor = Investor::where('id', $asset->investor_id)->first();
        $investors = $asset->investors;
        $investorNames = [];
        foreach ($investors as $investor) {
            $investorNames[] = $investor->name . ' ' . $investor->surname;
        }
        $investorNames = implode(' / ', $investorNames);

        $this->baseData['extra'] = [
            'asset_name' => $asset->project_name,
            'asset_route' => route('asset.view', [$asset->id]),
            'investor_name' => $investorNames,
        ];

        return view($this->baseModuleName . $this->baseAdminViewName . $this->viewFolderName . '.create', $this->baseData);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function createData(Request $request, $assetId)
    {
        try {
            $this->baseData['routes'] = [
                'create' => route('asset.investment.create', $assetId),
                'create_data' => route('asset.investment.create_data', $assetId),
                'save' => route('asset.investment.store', $assetId),
                'edit' => route('asset.investment.edit', $assetId, []),
            ];
            $this->baseData['assets'] = Asset::visibleTo(auth()->user()->getAuthIdentifier())->get();
            if ($request->get('id')) {
                $rental = Investment::where('asset_id', $assetId)->findOrFail($request->get('id'));

                $this->baseData['item'] = $rental;
            }
        } catch (\Exception $ex) {
            throw new Exception($ex->getMessage(), 0, $ex);
        }

        return ServiceResponse::jsonNotification('', 200, $this->baseData);
    }

    /**
     * @param InvestmentRequest $request
     * @param $assetId
     * @return JsonResponse
     */
    public function store(InvestmentRequest $request, $assetId)
    {
        return $this->withAssetLock($assetId, fn () => $this->saveInvestment($request, $assetId));
    }

    private function saveInvestment(InvestmentRequest $request, $assetId)
    {
        $path = null;

        $currentValue = CurrentValue::where('asset_id', $assetId)->orderBy('id', 'desc')->first();

        if ($currentValue) {
            $currentValueAmount = (float)$currentValue->value;
        } else {
            $asset = Asset::where('id', $assetId)->first();
            $currentValueAmount = $asset->total_price;

            $currentValue = CurrentValue::create([
                'asset_id' => $assetId,
                'value' => $currentValueAmount,
                'date' => $request->date
            ]);
        }

        if (isset($request->id)) {
            $investment = Investment::where('id', $request->id)->where('asset_id', $assetId)->firstOrFail();

            if ($request->hasFile('attachment')) {
                app(PublicUploads::class)->discard($investment->attachment);

                $file = $request->file('attachment');
                $originalFileName = app(PublicUploads::class)->fileName($file);
                $path = $file->storeAs('uploads', $originalFileName, 'public');
                $path = Storage::url($path);

            } else if ($request->input('attachment') === null) {
                app(PublicUploads::class)->discard($investment->attachment);
            } else {
                $path = $investment->attachment;
            }

            $valueChange = ($request->status === 'Renovation' ? (float)$request->amount : 0)
                - ($investment->status === 'Renovation' ? (float)$investment->amount : 0);

            if ($valueChange != 0) {
                $currentValue->update([
                    'value' => $currentValueAmount + $valueChange,
                ]);
                Asset::where('id', $assetId)->update(['current_value' => $currentValueAmount + $valueChange]);
            }

            $investment->update([
                'asset_id' => $assetId,
                'date' => $request->date,
                'status' => $request->status,
                'amount' => $request->amount,
                'description' => $request->description,
                'currency' => $request->currency,
                'attachment' => $path
            ]);

        } else {
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $originalFileName = app(PublicUploads::class)->fileName($file);
                $path = $file->storeAs('uploads', $originalFileName, 'public');
                $path = Storage::url($path);
            }

            if ($request->status === 'Renovation') {
//                $currentValue = CurrentValue::where('asset_id', $assetId)->orderByDesc('id')->first();
                $currentValue->update([
                    'value' => $currentValueAmount + $request->amount,
                ]);

                Asset::where('id', $assetId)->update(['current_value' => $currentValueAmount + $request->amount]);
            }

            $investment = Investment::create([
                'asset_id' => $assetId,
                'date' => $request->date,
                'status' => $request->status,
                'amount' => $request->amount,
                'currency' => $request->currency,
                'description' => $request->description,
                'attachment' => $path,
            ]);

        }
        $this->baseData['item'] = $investment;

        return ServiceResponse::jsonNotification('Investment Added successfully', 200, $this->baseData);
    }

    /**
     * @param $id
     * @return Application|Factory|View
     */
    public function edit($assetId, $id = '')
    {
        try {
            $this->baseData['routes']['create_form_data'] = route('asset.investment.create_data', [$assetId]);

            $this->baseData['id'] = $id;

            $asset = Asset::where('id', $assetId)->first();
//            $investor = Investor::where('id', $asset->investor_id)->first();
            $investors = $asset->investors;
            $investorNames = [];
            foreach ($investors as $investor) {
                $investorNames[] = $investor->name . ' ' . $investor->surname;
            }
            $investorNames = implode(' / ', $investorNames);

            $this->baseData['extra'] = [
                'asset_name' => $asset->project_name,
                'asset_route' => route('asset.view', [$asset->id]),
                'investor_name' => $investorNames,
            ];
        } catch (\Exception $ex) {
            return view($this->baseModuleName . $this->baseAdminViewName . $this->viewFolderName . '.edit', ServiceResponse::error($ex->getMessage()));
        }

        return view($this->baseModuleName . $this->baseAdminViewName . $this->viewFolderName . '.edit', ServiceResponse::success($this->baseData));
    }

    /**
     * @param $id
     * @return Application|Factory|View
     */
    public function view($assetId, $id = '')
    {
        try {
            $this->baseData['routes']['create_form_data'] = route('asset.investment.create_data', $assetId);

            $this->baseData['assetId'] = $assetId;
            $this->baseData['id'] = $id;

            $asset = Asset::where('id', $assetId)->first();
//            $investor = Investor::where('id', $asset->investor_id)->first();
            $investors = $asset->investors;
            $investorNames = [];
            foreach ($investors as $investor) {
                $investorNames[] = $investor->name . ' ' . $investor->surname;
            }
            $investorNames = implode(' / ', $investorNames);

            $this->baseData['extra'] = [
                'asset_name' => $asset->project_name,
                'asset_route' => route('asset.view', [$asset->id]),
                'investor_name' => $investorNames,
            ];

        } catch (\Exception $ex) {
            return view($this->baseModuleName . $this->baseAdminViewName . $this->viewFolderName . '.view', ServiceResponse::error($ex->getMessage()));
        }

        return view($this->baseModuleName . $this->baseAdminViewName . $this->viewFolderName . '.view', ServiceResponse::success($this->baseData));
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function destroy(Request $request)
    {
        return $this->withAssetLock($request->route('asset'), fn () => $this->deleteInvestment($request));
    }

    private function deleteInvestment(Request $request)
    {
        try {
            $investment = Investment::where('asset_id', $request->route('asset'))->findOrFail($request->get('id'));

            if ($investment->status == 'Renovation') {
                $currentValue = CurrentValue::where('asset_id', $investment->asset_id)->orderBy('id', 'desc')->first();
                if ($currentValue) {
                    Asset::where('id', $investment->asset_id)->first()->update([
                        'current_value' => (float)$currentValue->value - (float)$investment->amount
                    ]);

                    $currentValue->update([
                        'value' => (float)$currentValue->value - (float)$investment->amount,
                    ]);
                }
            }

            $investment->delete();

        } catch (\Exception $ex) {
            throw new Exception($ex->getMessage(), 0, $ex);
        }

        return ServiceResponse::jsonNotification('Deleted successfully', 200, $this->baseData);
    }
}
