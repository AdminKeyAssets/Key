<?php

namespace App\Modules\Asset\Http\Controllers;

use App\Modules\Asset\Http\Controllers\Concerns\LocksAsset;
use App\Modules\Admin\Exports\DeptStatementExport;
use App\Modules\Admin\Exports\PaymentHistoryExport;
use App\Modules\Admin\Exports\PaymentScheduleExport;
use App\Modules\Admin\Http\Controllers\BaseController;
use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Models\User\Investor;
use App\Modules\Asset\Helpers\UpdatePaymentsHelper;
use App\Modules\Asset\Http\Requests\PaymentRequest;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\Payment;
use App\Modules\Asset\Models\PaymentsHistory;
use App\Modules\Asset\Models\DeveloperAsset;
use App\Modules\Admin\Models\User\Developer;
use App\Utilities\ServiceResponse;
use DB;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Exception;
use PDF;

class PaymentsHistoryController extends BaseController
{
    use LocksAsset;


    /**
     * @var string
     */
    protected $baseModuleName = 'asset::';
    /**
     * @var string
     */
    public $viewFolderName = 'payment';

    /**
     * @var string
     */
    public $baseName = 'payments.';
    /**
     * @var UpdatePaymentsHelper
     */
    protected $paymentsHelper;

    public function __construct(
        UpdatePaymentsHelper $paymentsHelper
    )
    {
        parent::__construct();
        $this->paymentsHelper = $paymentsHelper;
        $this->baseData['moduleKey'] = 'asset';
        $this->baseData['baseRouteName'] = $this->baseData['baseRouteName'] . '.' . $this->baseData['moduleKey'] . '.';
    }


    /**
     * @param Request $request
     * @param $assetId
     * @return Application|Factory|View
     */
    public function index(Request $request, $assetId)
    {
        $this->baseData['allData'] = PaymentsHistory::where('asset_id', $assetId)->orderByDesc('id')->paginate(25);
        $this->baseData['assetId'] = $assetId;

        $asset = Asset::where('id', $assetId)->first();
//        $investor = Investor::where('id', $asset->investor_id)->first();
        $investors = $asset->investors;
        $investorNames = [];
        foreach ($investors as $investor) {
            $investorNames[] = $investor->full_name ?? ($investor->name . ' ' . $investor->surname);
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
            $investorNames[] = $investor->full_name ?? ($investor->name . ' ' . $investor->surname);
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
     * @param $assetId
     * @return JsonResponse
     */
    public function createData(Request $request, $assetId)
    {
        try {
            $this->baseData['routes'] = [
                'create' => route('asset.payments.create', $assetId),
                'create_data' => route('asset.payments.create_data', $assetId),
                'save' => route('asset.payments.store', $assetId),
                'edit' => route('asset.payments.edit', $assetId, []),
            ];

//            $assetPayments = Payment::where('asset_id', $assetId)->where('status', 0)->orderByDesc('id')->first();
            $this->baseData['nextPayment'] = 0;
            if(Payment::where('asset_id', $assetId)->where('status', 0)->first() && strtotime(Payment::where('asset_id', $assetId)->where('status', 0)->first()->payment_date) < time()){
                $payments = Payment::where('asset_id', $assetId)
                    ->where('status', 0)
                    ->where('payment_date', '<', date('Y/m/d'));
                $this->baseData['nextPayment'] = $payments->count() ? $payments->sum('left_amount') : 0;
            }else{
                $payment = Payment::where('asset_id', $assetId)
                    ->where('status', 0)->orderBy('id')->first();

                $this->baseData['nextPayment'] = $payment ? $payment->left_amount : 0;
            }

            if ($request->get('id')) {
                $payment = PaymentsHistory::where('id', $request->get('id'))->where('asset_id', $assetId)->first();

                $this->baseData['item'] = $payment;
            }


        } catch (\Exception $ex) {
            throw new Exception($ex->getMessage(), 0, $ex);
        }

        return ServiceResponse::jsonNotification('', 200, $this->baseData);
    }

    /**
     * @param PaymentRequest $request
     * @param $assetId
     * @return JsonResponse
     */
    public function store(PaymentRequest $request, $assetId)
    {
        return $this->withAssetLock($assetId, fn () => $this->savePayment($request, $assetId));
    }

    private function savePayment(PaymentRequest $request, $assetId)
    {
        // Calculate the total scheduled payment amount from the Payment model.
        $totalScheduledPayments = Payment::where('asset_id', $assetId)->sum('amount');
        $message = 'Payment Added successfully';
        // Calculate the current sum of payment histories and check for overpayment.
        if (isset($request->id)) {
            // If updating an existing payment, subtract its current amount.
            $paymentHistory = PaymentsHistory::where('id', $request->id)->where('asset_id', $assetId)->firstOrFail();
            $existingPayments = PaymentsHistory::where('asset_id', $assetId)->sum('amount') - $paymentHistory->amount;
            $sumPayments = $existingPayments + $request->amount;

            if (abs($sumPayments - $totalScheduledPayments) < 0.00001) {
                $asset = Asset::where('id', $assetId)->first();
                $asset->update([
                    'agreement_status' => 'Complete',
                ]);

                $this->baseData['redirect_to'] = route('asset.index');
                $message = 'Installment completed.';
            }
            if (($existingPayments + $request->amount) > $totalScheduledPayments) {
                return response()->json([
                    'errors' => [
                        'amount' => ['Payment Exceeds the Sum of the Installments Schedule. Please correct the amount, or alter the schedule']
                    ]
                ], 422);
            }
        } else {
            // New payment case.
            $existingPayments = PaymentsHistory::where('asset_id', $assetId)->sum('amount');
            $sumPayments = $existingPayments + $request->amount;

            if (abs($sumPayments - $totalScheduledPayments) < 0.00001) {
                $asset = Asset::where('id', $assetId)->first();
                $asset->update([
                    'agreement_status' => 'Complete',
                ]);

                $this->baseData['redirect_to'] = route('asset.index');

                $message = 'Installment completed.';
            }
            if (($existingPayments + $request->amount) > $totalScheduledPayments) {
                return response()->json([
                    'errors' => [
                        'amount' => ['Payment Exceeds the Sum of the Installments Schedule. Please correct the amount, or alter the schedule']
                    ]
                ], 422);
            }
        }

        $path = null;

        if (isset($request->id)) {
            $paymentHistory = PaymentsHistory::where('id', $request->id)->where('asset_id', $assetId)->firstOrFail();
            $oldAmount = $paymentHistory->amount;

            if ($request->hasFile('attachment')) {
                if ($paymentHistory->attachment && Storage::disk('public')->exists($paymentHistory->attachment)) {
                    Storage::disk('public')->delete($paymentHistory->attachment);
                }

                $file = $request->file('attachment');
                $originalFileName = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('uploads', $originalFileName, 'public');
                $path = Storage::url($path);
            } else if ($request->input('attachment') === null) {
                if ($paymentHistory->attachment && Storage::disk('public')->exists($paymentHistory->attachment)) {
                    Storage::disk('public')->delete($paymentHistory->attachment);
                }
            } else {
                $path = $paymentHistory->attachment;
            }

            $paymentHistory->update([
                'asset_id' => $assetId,
                'date' => $request->date,
                'amount' => $request->amount,
                'currency' => $request->currency,
                'attachment' => $path
            ]);

            $this->paymentsHelper->recalculatePaymentsAfterEdit($paymentHistory->asset, $oldAmount, $request->amount);
        } else {
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $originalFileName = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('uploads', $originalFileName, 'public');
                $path = Storage::url($path);
            }

            $paymentHistory = PaymentsHistory::create([
                'asset_id' => $assetId,
                'date' => $request->date,
                'amount' => $request->amount,
                'currency' => $request->currency,
                'attachment' => $path
            ]);

            $this->paymentsHelper->updatePayments($paymentHistory->asset, $paymentHistory->amount);
        }

        $this->baseData['item'] = $paymentHistory;

        return ServiceResponse::jsonNotification($message, 200, $this->baseData);
    }

    /**
     * @param $assetId
     * @param $id
     * @return Application|Factory|View
     */
    public function edit($assetId, $id = '')
    {
        try {
            $this->baseData['routes']['create_form_data'] = route('asset.payments.create_data', $assetId);

            $this->baseData['assetId'] = $assetId;
            $this->baseData['id'] = $id;

            $asset = Asset::where('id', $assetId)->first();
//            $investor = Investor::where('id', $asset->investor_id)->first();
            $investors = $asset->investors;
            $investorNames = [];
            foreach ($investors as $investor) {
                $investorNames[] = $investor->full_name ?? ($investor->name . ' ' . $investor->surname);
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
     * @param $assetId
     * @param $id
     * @return Application|Factory|View
     */
    public function view($assetId, $id = '')
    {
        try {
            $this->baseData['routes']['create_form_data'] = route('asset.payments.create_data', $assetId);

            $this->baseData['assetId'] = $assetId;
            $this->baseData['id'] = $id;

            $asset = Asset::where('id', $assetId)->first();
//            $investor = Investor::where('id', $asset->investor_id)->first();

            $investors = $asset->investors;
            $investorNames = [];
            foreach ($investors as $investor) {
                $investorNames[] = $investor->full_name ?? ($investor->name . ' ' . $investor->surname);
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
     * @param $assetId
     * @return JsonResponse
     */
    public function destroy(Request $request, $assetId)
    {
        return $this->withAssetLock($assetId, fn () => $this->deletePayment($request, $assetId));
    }

    private function deletePayment(Request $request, $assetId)
    {
        try {
            $paymentHistory = PaymentsHistory::where('asset_id', $assetId)->findOrFail($request->get('id'));
            $amount = $paymentHistory->amount;
            $asset = $paymentHistory->asset;
            $paymentHistory->delete();

            $this->paymentsHelper->recalculatePaymentsAfterDeletion($asset, (float)$amount);

            if ($asset->paymentsHistories()->count() == 0) {
                $asset->agreement_status = 'Installments';
                $asset->save();
            }
        } catch (\Exception $ex) {
            throw new Exception($ex->getMessage(), 0, $ex);
        }
        return ServiceResponse::jsonNotification('Deleted successfully', 200, $this->baseData);
    }


    public function export(Request $request, $assetId)
    {
        $filters = ['asset_id' => $assetId];

        return Excel::download(new PaymentScheduleExport($filters), 'payments_schedule.xlsx');
    }

    public function exportHistory(Request $request, $assetId)
    {

        $filters = ['asset_id' => $assetId];

        return Excel::download(new PaymentHistoryExport($filters), 'payments_history.xlsx');
    }

    public function deptStatement(Request $request, $assetId)
    {
        try {
            // Get asset information
            $asset = Asset::with(['investors', 'admin', 'manager'])->findOrFail($assetId);
            
            // Get overdue payments
            $overduePayments = Payment::where('asset_id', $assetId)
                ->where('status', 0)
                ->where('payment_date', '<=', now()->format('Y/m/d'))
                ->select('payment_date', 'amount', 'left_amount')
                ->get()
                ->map(function ($payment) {
                    return [
                        'payment_date' => $payment->payment_date,
                        'amount' => $payment->amount,
                        'paid_amount' => $payment->amount - $payment->left_amount,
                        'left_amount' => $payment->left_amount,
                    ];
                });

            // Calculate total outstanding
            $totalOutstanding = $overduePayments->sum('left_amount');

            // Get investor names
            $investors = $asset->investors;
            $investorNames = [];
            foreach ($investors as $investor) {
                $investorNames[] = $investor->full_name ?? ($investor->name . ' ' . $investor->surname);
            }
            $investorNames = implode(' / ', $investorNames);

            // Get developer information (who owns this asset)
            $developerAsset = DeveloperAsset::where('asset_name', $asset->project_name)->first();
            $developer = $developerAsset ? $developerAsset->developer : null;
            
            $developerName = 'N/A';
            $developerContact = '';
            
            if ($developer) {
                $developerName = $developer->name ?? 'N/A';
                $developerContact = '';
                
                if ($developer->tel) {
                    $developerContact .= $developer->tel;
                }
                
                // Add representative info if available
                if ($developer->representative) {
                    $representativeInfo = $developer->representative;
                    if ($developer->representative_position) {
                        $representativeInfo .= ' (' . $developer->representative_position . ')';
                    }
                    if ($developerContact) {
                        $developerContact .= ' - ' . $representativeInfo;
                    } else {
                        $developerContact = $representativeInfo;
                    }
                }
            }

            // Get manager information (for asset manager details)
            $manager = $asset->manager;
            $managerName = $manager ? ($manager->full_name ?? ($manager->name . ' ' . $manager->surname)) : '';
            $managerContact = $manager ? ($manager->email . ($manager->phone ? ' - ' . $manager->prefix . $manager->phone : '')) : '';

            // Prepare data for PDF
            $data = [
                'investorNames' => $investorNames,
                'assetName' => $asset->project_name,
                'flatNumber' => $asset->flat_number,
                'developerName' => $developerName,
                'projectName' => $asset->project_name,
                'currentDate' => now()->format('F j, Y'),
                'overduePayments' => $overduePayments,
                'totalOutstanding' => $totalOutstanding,
                'developerContact' => $developerContact,
                'managerName' => $managerName,
                'managerContact' => $managerContact,
            ];

            // Generate PDF
            $pdf = PDF::loadView('asset::admin.payment.debt_statement_pdf', $data);

            // Set PDF options
            $pdf->setPaper('a4', 'portrait');

            // Generate filename
            $filename = 'debt_statement_' . $assetId . '_' . date('Y-m-d_H-i-s') . '.pdf';

            // Return the PDF for download
            return $pdf->download($filename);

        } catch (\Exception $ex) {
            throw new Exception($ex->getMessage(), 0, $ex);
        }
    }
}
