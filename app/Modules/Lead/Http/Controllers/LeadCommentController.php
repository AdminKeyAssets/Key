<?php

namespace App\Modules\Lead\Http\Controllers;

use App\Utilities\PublicUploads;
use App\Modules\Admin\Http\Controllers\BaseController;
use App\Modules\Asset\Models\Comment;
use App\Modules\Lead\Models\Lead;
use App\Modules\Lead\Models\LeadComment;
use App\Utilities\ServiceResponse;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LeadCommentController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @param Request $request
     * @param $leadId
     * @return JsonResponse
     */
    public function index(Request $request, $leadId)
    {
        $this->findLead($leadId);

        return ServiceResponse::jsonNotification('', 200, $this->comments($leadId));
    }

    /**
     * @param Request $request
     * @param $leadId
     * @return JsonResponse
     */
    public function store(Request $request, $leadId)
    {
        $this->findLead($leadId);

        $request->validate([
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:20480'],
        ]);

        $path = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $originalFilename = app(PublicUploads::class)->fileName($file);
            $path = $file->storeAs('uploads', $originalFilename, 'public');
        }

        $user = Auth::user();
        LeadComment::create([
            'comment' => $request->comment,
            'lead_id' => $leadId,
            'admin_id' => $user->getAuthIdentifier(),
            'attachment' => $path ? Storage::url($path) : null,
            'author_name' => $user->name . ' ' . $user->surname,
        ]);

        return ServiceResponse::jsonNotification('Comment Added successfully', 200, $this->comments($leadId));
    }

    /**
     * @param Request $request
     * @param $leadId
     * @param $commentId
     * @return JsonResponse
     */
    public function destroy(Request $request, $leadId, $commentId)
    {
        $this->findLead($leadId);

        $comment = LeadComment::where('lead_id', $leadId)->findOrFail($commentId);
        abort_unless(Auth::user()->hasRole('administrator') || (int) $comment->admin_id === (int) Auth::id(), 403);
        $comment->delete();

        return ServiceResponse::jsonNotification('Deleted successfully', 200, $this->comments($leadId));
    }

    private function findLead($leadId): Lead
    {
        return Lead::ownedBy(Auth::user())->findOrFail($leadId);
    }

    private function comments($leadId)
    {
        return LeadComment::query()
            ->with(['admin' => function ($query) {
                $query->select('id', 'name');
            }])
            ->where('lead_id', $leadId)
            ->orderBy('id', 'desc')
            ->get();
    }
}
