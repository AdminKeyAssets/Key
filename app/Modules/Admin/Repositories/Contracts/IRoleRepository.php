<?php


namespace App\Modules\Admin\Repositories\Contracts;

use App\Repositories\IBaseRepository;
use Illuminate\Http\Request;

interface IRoleRepository extends IBaseRepository
{

    /**
     * @param $request
     * @return mixed
     */
    public function saveData(Request $request);

}
