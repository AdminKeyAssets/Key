<?php

namespace App\Repositories;

interface IBaseRepository
{

    /**
     * @return mixed
     */
    public function getModel();

    /**
     * @param $model
     * @return mixed
     */
    public function setModel($model);

}
