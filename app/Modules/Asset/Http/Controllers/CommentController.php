<?php

namespace App\Modules\Asset\Http\Controllers;

use App\Utilities\PublicUploads;
use App\Modules\Admin\Http\Controllers\BaseController;
use App\Modules\Admin\Models\User\Admin;
use App\Modules\Asset\Http\Requests\PaymentRequest;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\Comment;
use App\Utilities\ServiceResponse;
use DB;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Exception;

class CommentController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @param Request $request
     * @param $assetId
     * @return JsonResponse
     */
    public function index(Request $request, $assetId)
    {
        $comments = Comment::query()
            ->with(['admin' => function ($query) {
                $query->select('id', 'name');
            }])
            ->with(['investor' => function ($query) {
                $query->select('id', 'name', 'surname');
            }])
            ->where('asset_id', $assetId)
            ->where('status', '!=', 2)
            ->orderBy('id', 'desc')
            ->get();

        return ServiceResponse::jsonNotification('', 200, $comments);
    }


    /**
     * @param Request $request
     * @param $assetId
     * @return JsonResponse
     */
    public function store(Request $request, $assetId)
    {
        $path = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $originalFilename = app(PublicUploads::class)->fileName($file);
            $path = $file->storeAs('uploads', $originalFilename, 'public');
        }

        $user = Auth::user();
        Comment::create([
            'comment' => $request->comment,
            'asset_id' => $assetId,
            'admin_id' => $user->getAuthIdentifier(),
            'investor_id' => null,
            'attachment' => $path ? Storage::url($path) : null,
            'author_name' => $user->name . ' ' . $user->surname,
        ]);

        $comments = Comment::query()
            ->with(['admin' => function ($query) {
                $query->select('id', 'name');
            }])
            ->with(['investor' => function ($query) {
                $query->select('id', 'name', 'surname');
            }])
            ->where('asset_id', $assetId)
            ->where('status', '!=', 2)
            ->orderBy('id', 'desc')
            ->get();

        return ServiceResponse::jsonNotification('Comment Added successfully', 200, $comments);
    }


    /**
     * @param Request $request
     * @param $assetId
     * @return JsonResponse
     */
    public function investorStore(Request $request, $assetId)
    {
        $path = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $originalFilename = app(PublicUploads::class)->fileName($file);
            $path = $file->storeAs('uploads', $originalFilename, 'public');
        }

        $user = Auth::user();
        Comment::create([
            'comment' => $request->comment,
            'asset_id' => $assetId,
            'admin_id' => null,
            'investor_id' => $user->getAuthIdentifier(),
            'attachment' => $path ? Storage::url($path) : null,
            'author_name' => $user->name . ' ' . $user->surname,

        ]);

        $comments = Comment::query()
            ->with(['admin' => function ($query) {
                $query->select('id', 'name');
            }])
            ->with(['investor' => function ($query) {
                $query->select('id', 'name', 'surname');
            }])
            ->where('asset_id', $assetId)
            ->orderBy('id', 'desc')
            ->get();

        return ServiceResponse::jsonNotification('Comment Added successfully', 200, $comments);
    }


    /**
     * @param Request $request
     * @param $assetId
     * @return JsonResponse
     */
    public function developerStore(Request $request, $assetId)
    {
        $path = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $originalFilename = app(PublicUploads::class)->fileName($file);
            $path = $file->storeAs('uploads', $originalFilename, 'public');
        }

        $user = Auth::user();
        Comment::create([
            'comment' => $request->comment,
            'asset_id' => $assetId,
            'admin_id' => null,
            'investor_id' => null,
            'attachment' => $path ? Storage::url($path) : null,
            'author_name' => $user->representative,

        ]);

        $comments = Comment::query()
            ->with(['admin' => function ($query) {
                $query->select('id', 'name');
            }])
            ->with(['investor' => function ($query) {
                $query->select('id', 'name', 'surname');
            }])
            ->where('asset_id', $assetId)
            ->orderBy('id', 'desc')
            ->get();

        return ServiceResponse::jsonNotification('Comment Added successfully', 200, $comments);
    }

    /**
     * @param Request $request
     * @param $assetId
     * @param $commentId
     * @return JsonResponse
     */
    public function destroy(Request $request, $assetId, $commentId)
    {
        try {
            Comment::where('asset_id', $assetId)->findOrFail($commentId)->delete();


        } catch (\Exception $ex) {
            throw new Exception($ex->getMessage(), 0, $ex);
        }
        $comments = Comment::query()
            ->with(['admin' => function ($query) {
                $query->select('id', 'name');
            }])
            ->with(['investor' => function ($query) {
                $query->select('id', 'name', 'surname');
            }])
            ->where('asset_id', $assetId)
            ->orderBy('id', 'desc')
            ->get();

        return ServiceResponse::jsonNotification('Deleted successfully', 200, $comments);
    }

    /**
     * @param $commentId
     * @return Application|RedirectResponse|Redirector
     */
    public function read($commentId)
    {
        $comment = Comment::findOrFail($commentId);
        $assetId = $comment->asset_id;
        $user = auth('investor')->user();

        if (!$user) {
            $user = auth('admin')->user();
        }

        abort_unless(Asset::accessibleBy($user)->whereKey($assetId)->exists(), 404);

        $comments = Comment::where('asset_id', $assetId);
        $route = route('asset.view', [$assetId]);
        if (Auth::guard('investor')->check()) {
            $comments = $comments->where('investor_id', '!=', $user->getAuthIdentifier())
                ->orWhereNull('investor_id');
            $route = route('asset.details', [$assetId]);
        } elseif (Auth::guard('admin')->check()) {
            $comments = $comments->where('admin_id', '!=', $user->getAuthIdentifier())
                ->orWhereNull('admin_id');
        }

        $comments->update([
            'read' => 1
        ]);

        return redirect($route . '#comments');
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function unread(Request $request)
    {
        $user = auth('investor')->user();

        if (!$user) {
            $user = auth('admin')->user();
        }

        $managers = ['Asset Manager', 'AssetManager', 'Sales Manager', 'SalesManager'];
        $assets = null;

        if (Auth::guard('investor')->check()) {
            $assets = Asset::where('investor_id', $user->getAuthIdentifier())->get();
        } elseif (Auth::guard('admin')->check()) {
            if (in_array($user->getRolesNameAttribute(), $managers)) {
                $assets = Asset::visibleTo($user->getAuthIdentifier())->get();
            } else if ($user->getRolesNameAttribute() === 'administrator') {
                $assets = Asset::all();
            }
        }

        $assetIds = [];
        foreach ($assets as $asset) {
            $assetIds[] = $asset->id;
        }

        $comments = Comment::query()->where('read', '=', 0)
            ->with(['admin' => function ($query) {
                $query->select('id', 'name', 'surname');
            }])
            ->with(['investor' => function ($query) {
                $query->select('id', 'name', 'surname');
            }])
            ->whereIn('asset_id', $assetIds);


        if (Auth::guard('admin')->check()) {
            $comments = $comments->where(function ($query) use ($user) {
                $query->where('admin_id', '!=', $user->getAuthIdentifier())
                    ->orWhereNull('admin_id');
            });
        } else if (Auth::guard('investor')->check()) {
            $comments = $comments->where(function ($query) use ($user) {
                $query->where('investor_id', '!=', $user->getAuthIdentifier())
                    ->orWhereNull('investor_id');
            });

        }

        $comments->orderBy('id', 'desc')->get();
        return ServiceResponse::jsonNotification('', 200, $comments);
    }
}
