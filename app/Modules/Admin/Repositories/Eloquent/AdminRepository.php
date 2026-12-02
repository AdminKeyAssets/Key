<?php


namespace App\Modules\Admin\Repositories\Eloquent;

use App\Utilities\PublicUploads;
use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Repositories\Contracts\IAdminRepository;
use App\Repositories\Eloquent\BaseRepository;
use Illuminate\Http\Request;
use DB;
use Illuminate\Support\Facades\Storage;

class AdminRepository extends BaseRepository implements IAdminRepository
{

    /**
     * @var Admin
     */
    protected $admin;

    /**
     * @var Request
     */
    protected $request;

    /**
     * AdminRepository constructor.
     * @param Admin $model
     */
    public function __construct(Admin $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $request
     * @param $user
     * @throws \Exception
     * @throws \Throwable
     */
    public function updateProfile($request, $user)
    {
        try {
            DB::beginTransaction();

            /**
             * Set request.
             */
            $this->request = $request;

            $data = $request->only(['name', 'email', 'phone']);

            if ($this->request->get('password')) {
                $data['password'] = bcrypt($this->request->get('password'));
            }

            $this->admin = $user;
            $this->admin->update($data);

            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new \Exception($ex->getMessage(), 500);
        }

    }

    /**
     * @param $request Request
     * @throws \Exception
     */
    public function saveData(Request $request)
    {
        try {
            DB::beginTransaction();

            /**
             * Set request.
             */
            $this->request = $request;

            $data = $request->only(['name', 'full_name', 'surname', 'email', 'prefix', 'phone', 'pid']);

            if ($this->request->get('password')) {
                $data['password'] = bcrypt($this->request->get('password'));
            }

            $profilePicture = null;
            if (!empty($request->get('id'))) {
                $this->admin = $this->find($request->get('id'));

                if ($request->hasFile('profile_picture')) {
                    app(PublicUploads::class)->discard($this->admin->profile_picture);

                    $profilePictureFile = $request->file('profile_picture');
                    $profilePicture = $profilePictureFile->store('uploads', 'public');
                    $data['profile_picture'] = Storage::url($profilePicture);

                } else if ($request->input('profile_picture') === null) {
                    app(PublicUploads::class)->discard($this->admin->profile_picture);
                    $data['profile_picture'] = null;
                }
                $this->admin->update($data);

            } else {
                if ($request->hasFile('profile_picture')) {
                    $profilePictureFile = $request->file('profile_picture');
                    $profilePicture = $profilePictureFile->store('uploads', 'public');
                    $profilePicture = Storage::url($profilePicture);
                }
                $data['profile_picture'] = $profilePicture;
                $this->admin = $this->create($data);
            }

            if (!empty($request->get('roles'))) {
                $this->admin->roles()->sync($request->get('roles'));
            } else {
                $this->admin->roles()->detach();
            }

            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new \Exception($ex->getMessage(), 500);
        }

    }

}
