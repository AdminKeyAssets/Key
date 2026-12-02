<?php

namespace App\Modules\Asset\Http\Controllers;

use App\Utilities\PublicUploads;
use App\Modules\Admin\Http\Controllers\BaseController;
use App\Modules\Admin\Models\User\Investor;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\CurrentValue;
use App\Modules\Asset\Models\Payment;
use App\Modules\Asset\Models\Rental;
use App\Utilities\ServiceResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CurrentValueController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function update(Request $request, $id)
    {
        $currentValue = $this->findAccessible($id);

        $validatedData = $request->validate([
            'value' => ['required', 'numeric', 'gt:0'],
            'attachment' => is_string($request->attachment)
                ? ['nullable', 'string']
                : ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:20480'],
        ]);
        unset($validatedData['attachment']);

        if ($request->hasFile('attachment')) {
            app(PublicUploads::class)->discard($currentValue->attachment);
            $originalFileName = app(PublicUploads::class)->fileName($request->attachment);
            $path = $request->attachment->storeAs('uploads', $originalFileName, 'public');
            $validatedData['attachment'] = Storage::url($path);
        }

        $currentValue->update($validatedData);
        $this->syncAssetValue($currentValue->asset_id);

        return response()->json(['message' => 'Current Value updated successfully', 'data' => $currentValue->toArray()], 200);
    }

    // Delete a current value
    public function destroy($id)
    {
        $currentValue = $this->findAccessible($id);
        if ($currentValue->attachment) {
            app(PublicUploads::class)->discard($currentValue->attachment);
        }

        $currentValue->delete();
        $this->syncAssetValue($currentValue->asset_id);

        return response()->json(['message' => 'Current Value deleted successfully'], 200);
    }

    private function syncAssetValue($assetId): void
    {
        Asset::whereKey($assetId)->update([
            'current_value' => CurrentValue::where('asset_id', $assetId)->orderByDesc('id')->value('value'),
        ]);
    }

    private function findAccessible($id): CurrentValue
    {
        $currentValue = CurrentValue::findOrFail($id);
        abort_unless(Asset::accessibleBy(auth()->user())->whereKey($currentValue->asset_id)->exists(), 404);

        return $currentValue;
    }
}
